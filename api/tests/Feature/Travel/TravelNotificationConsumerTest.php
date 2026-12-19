<?php

declare(strict_types=1);

namespace Tests\Feature\Travel;

use App\Core\Auth\Domain\Models\Employee;
use App\Core\Tenant\Domain\Models\Company;
use App\Core\Tenant\TenantManager;
use App\Mail\CommunicationMail;
use App\Modules\Notification\Domain\Models\Notification;
use App\Modules\TravelAgency\Application\Services\TravelNotificationConsentRegistry;
use App\Modules\TravelAgency\Domain\Enums\BookingStatus;
use App\Modules\TravelAgency\Domain\Exceptions\PermanentOutboxException;
use App\Modules\TravelAgency\Domain\Models\TravelBooking;
use App\Modules\TravelAgency\Domain\Models\TravelCustomerContact;
use App\Modules\TravelAgency\Domain\Models\TravelNotificationConsent;
use App\Modules\TravelAgency\Infrastructure\Services\TravelNotificationConsumer;
use App\Shared\Contracts\Notification\TenantSmtpEmailSender;
use App\Shared\Contracts\Notification\TenantWhatsAppCredentials;
use App\Shared\Contracts\Notification\TenantWhatsAppCredentialsProvider;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\RefreshTenantDatabase;
use Tests\TestCase;

/**
 * TRAVEL-415 (#6067) — Notifications voyageur.
 *
 * Aucune notification sans canal configuré et consentement explicite :
 *  - contact absent → rien ;
 *  - contact sans consentement email → rien ;
 *  - contact avec consentement → email transactionnel ;
 *  - réservation créée par un employé du tenant → in-app BC-13.
 */
class TravelNotificationConsumerTest extends TestCase
{
    use RefreshTenantDatabase;

    private Company $company;

    private TravelNotificationConsumer $consumer;

    protected function setUp(): void
    {
        parent::setUp();

        /** @var Company $company */
        $company = Company::factory()->create(['country' => 'CM', 'currency' => 'XAF']);
        $this->company = $company;

        $this->consumer = app(TravelNotificationConsumer::class);
        Mail::fake();
    }

    private function makeBooking(array $overrides = []): TravelBooking
    {
        return app(TenantManager::class)->withinTenant($this->company, function () use ($overrides): TravelBooking {
            /** @var TravelBooking $booking */
            $booking = TravelBooking::factory()->create(array_merge([
                'status' => BookingStatus::CONFIRMED->value,
                'customer_contact_id' => null,
                'booked_by_user_id' => null,
            ], $overrides));

            return $booking;
        });
    }

    public function test_supports_only_known_event_types(): void
    {
        $this->assertTrue($this->consumer->supports('travel.booking.confirmed.v1'));
        $this->assertTrue($this->consumer->supports('travel.booking.cancelled.v1'));
        $this->assertTrue($this->consumer->supports('travel.payment.confirmed.v1'));
        $this->assertTrue($this->consumer->supports('travel.ticket.issued.v1'));
        $this->assertFalse($this->consumer->supports('travel.trip.published.v1'));
        $this->assertFalse($this->consumer->supports('travel.unknown.event'));
    }

    public function test_no_notification_without_contact(): void
    {
        $booking = $this->makeBooking();

        $this->consumer->handle('travel.booking.confirmed.v1', ['booking_reference' => $booking->reference]);

        Mail::assertNothingSent();
    }

    public function test_no_email_without_consent(): void
    {
        $contact = app(TenantManager::class)->withinTenant($this->company, fn (): TravelCustomerContact => TravelCustomerContact::factory()->create());
        $booking = $this->makeBooking(['customer_contact_id' => $contact->id]);

        $this->consumer->handle('travel.booking.confirmed.v1', ['booking_reference' => $booking->reference]);

        Mail::assertNothingSent();
    }

    public function test_email_sent_when_consent_given(): void
    {
        $contact = app(TenantManager::class)->withinTenant($this->company, fn (): TravelCustomerContact => TravelCustomerContact::factory()->withEmailConsent()->create());

        // #9098 — la source de verite du consentement (TRAVEL-415) est le
        // registre `travel_notification_consents`, par (contact, canal), et
        // revocable ; le drapeau `email_consent_given` du contact ne suffit
        // pas. Le consommateur lisait deja le registre : ce test constatait
        // donc un `skipped / no_email_consent` legitime, pas une regression.
        app(TenantManager::class)->withinTenant($this->company, fn (): TravelNotificationConsent => TravelNotificationConsent::query()->create([
            'company_id' => $this->company->id,
            'contact_identifier' => $contact->email,
            'channel' => TravelNotificationConsent::CHANNEL_MAIL,
            'source' => 'booking',
            'granted_at' => now(),
        ]));

        $booking = $this->makeBooking(['customer_contact_id' => $contact->id]);

        $this->consumer->handle('travel.booking.confirmed.v1', ['booking_reference' => $booking->reference]);

        Mail::assertSent(CommunicationMail::class, fn (CommunicationMail $mail): bool => $mail->hasTo($contact->email));
    }

    public function test_whatsapp_is_sent_only_with_phone_consent_and_active_tenant_connector(): void
    {
        config(['travel.notifications.enabled_channels' => ['mail', 'whatsapp']]);
        $contact = app(TenantManager::class)->withinTenant($this->company, fn (): TravelCustomerContact => TravelCustomerContact::factory()->create([
            'phone' => '+237 6 12 34 56 78',
        ]));
        app(TenantManager::class)->withinTenant($this->company, function () use ($contact): void {
            app(TravelNotificationConsentRegistry::class)->grant(
                (string) $this->company->id,
                (string) $contact->phone,
                TravelNotificationConsent::CHANNEL_WHATSAPP,
                'booking',
            );
        });
        $booking = $this->makeBooking(['customer_contact_id' => $contact->id]);
        $credentials = \Mockery::mock(TenantWhatsAppCredentialsProvider::class);
        $credentials->shouldReceive('forCompany')
            ->once()
            ->with((string) $this->company->id)
            ->andReturn(new TenantWhatsAppCredentials('123456789', 'tenant-token', 'travel_notice', 'fr'));
        app()->instance(TenantWhatsAppCredentialsProvider::class, $credentials);
        Http::fake(['https://graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.travel']]], 200)]);
        $this->consumer = app(TravelNotificationConsumer::class);
        $this->consumer->handle('travel.booking.confirmed.v1', ['booking_reference' => $booking->reference]);

        Http::assertSent(fn ($request): bool => $request->hasHeader('Authorization', 'Bearer tenant-token')
            && $request['to'] === '237612345678'
            && $request['type'] === 'template'
            && $request['template']['name'] === 'travel_notice'
            && $request['template']['components'][0]['parameters'][0]['text'] === 'Réservation confirmée'
            && str_contains($request['template']['components'][0]['parameters'][1]['text'], $booking->reference));

        $this->assertDatabaseHas('travel_notification_logs', [
            'company_id' => $this->company->id,
            'contact_identifier' => $contact->phone,
            'channel' => TravelNotificationConsent::CHANNEL_WHATSAPP,
            'status' => 'sent',
        ]);
    }

    public function test_tenant_smtp_is_used_for_consented_traveler_email(): void
    {
        $contact = app(TenantManager::class)->withinTenant($this->company, fn (): TravelCustomerContact => TravelCustomerContact::factory()->withEmailConsent()->create());
        app(TenantManager::class)->withinTenant($this->company, fn (): TravelNotificationConsent => TravelNotificationConsent::query()->create([
            'company_id' => $this->company->id,
            'contact_identifier' => $contact->email,
            'channel' => TravelNotificationConsent::CHANNEL_MAIL,
            'source' => 'booking',
            'granted_at' => now(),
        ]));
        $booking = $this->makeBooking(['customer_contact_id' => $contact->id]);
        $sender = \Mockery::mock(TenantSmtpEmailSender::class);
        $sender->shouldReceive('sendToAddress')
            ->once()
            ->with((string) $this->company->id, $contact->email, 'Réservation confirmée', 'Réservation confirmée — '.$booking->reference)
            ->andReturn('queued');
        app()->instance(TenantSmtpEmailSender::class, $sender);
        $this->consumer = app(TravelNotificationConsumer::class);

        $this->consumer->handle('travel.booking.confirmed.v1', ['booking_reference' => $booking->reference]);

        Mail::assertNothingSent();
        $this->assertDatabaseHas('travel_notification_logs', [
            'company_id' => $this->company->id,
            'contact_identifier' => $contact->email,
            'channel' => TravelNotificationConsent::CHANNEL_MAIL,
            'status' => 'sent',
        ]);
    }

    public function test_inapp_notification_to_booker_when_present(): void
    {
        $employee = app(TenantManager::class)->withinTenant($this->company, function (): Employee {
            /** @var Employee $employee */
            $employee = Employee::factory()->create([
                'company_id' => $this->company->id,
                'role' => 'manager',
                'manager_role' => 'principal',
            ]);

            return $employee;
        });

        $booking = $this->makeBooking(['booked_by_user_id' => $employee->id]);

        $this->consumer->handle('travel.booking.confirmed.v1', ['booking_reference' => $booking->reference]);

        // #9741 — le store in-app canonique est `notifications`
        // (`Notification`, colonne `employee_id`), celui que sert
        // `GET /notifications`. `AppNotification` / `app_notifications` est
        // DÉPRÉCIÉ depuis #7481 : plus aucun code applicatif n'y écrit.
        // Le test vérifiait donc la mauvaise table et échouait alors que la
        // notification était bien créée — un faux négatif qui masquait le
        // vrai contrat.
        $this->assertTrue(
            Notification::query()->where('employee_id', $employee->id)->exists(),
            'notification in-app créée via BC-13 pour l\'employé ayant créé la réservation',
        );
    }

    public function test_unknown_booking_is_permanent(): void
    {
        $this->expectException(PermanentOutboxException::class);

        $this->consumer->handle('travel.booking.confirmed.v1', ['booking_reference' => 'GV-INCONNU0001']);
    }

    public function test_missing_reference_is_permanent(): void
    {
        $this->expectException(PermanentOutboxException::class);

        $this->consumer->handle('travel.booking.confirmed.v1', []);
    }
}
