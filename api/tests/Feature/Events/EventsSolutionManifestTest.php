<?php

declare(strict_types=1);

namespace Tests\Feature\Events;

use App\Core\Solutions\Exceptions\SolutionNotFoundException;
use App\Core\Solutions\SolutionActivator;
use App\Core\Solutions\SolutionCatalogue;
use App\Core\Tenant\Domain\Models\Company;
use App\Modules\Events\Domain\Manifests\EventsManifest;
use Tests\RefreshTenantDatabase;
use Tests\TestCase;

/**
 * EVT-08 (#10291) — la verticale Evenements doit etre DEMANDABLE au signup
 * self-service et ACTIVABLE par le provisioning.
 *
 * Sans enregistrement au `SolutionCatalogue`, `SolutionActivator` (fail-closed)
 * refuse toute activation : un organisateur resterait sans module metier et
 * seul l'admin plateforme pourrait poser le flag a la main.
 *
 * Contrat verifie :
 *  - `events` est enregistre et resolu vers `EventsManifest` ;
 *  - le manifest respecte le contrat Core v2 (description + permissions map) ;
 *  - l'activation pose le flag de facon idempotente ;
 *  - le flag est fail-closed par defaut.
 */
class EventsSolutionManifestTest extends TestCase
{
    use RefreshTenantDatabase;

    /**
     * @param  array<string, bool>  $features
     */
    private function company(array $features = []): Company
    {
        /** @var Company $company */
        $company = Company::factory()->create([
            'country' => 'CM',
            'currency' => 'XAF',
            'features' => $features,
        ]);

        return $company;
    }

    public function test_events_manifest_is_registered_in_catalogue(): void
    {
        $catalogue = app(SolutionCatalogue::class);

        $this->assertTrue(
            $catalogue->has('events'),
            'events doit etre enregistre au SolutionCatalogue, sinon le signup self-service le refuse en 422.',
        );
        $this->assertContains('events', $catalogue->codes());

        $manifest = $catalogue->resolve('events');

        $this->assertInstanceOf(EventsManifest::class, $manifest);
        $this->assertSame('events', $manifest->code());
        $this->assertSame('pilot', $manifest->maturity());
        $this->assertContains('notifications', $manifest->requiredModules());
    }

    public function test_events_manifest_honours_core_contract(): void
    {
        $manifest = app(SolutionCatalogue::class)->resolve('events');

        $this->assertNotSame('', $manifest->name());
        $this->assertNotSame('', $manifest->description());

        $permissions = $manifest->permissions();
        $this->assertNotEmpty($permissions);
        $this->assertArrayHasKey('events.manage', $permissions);
        $this->assertArrayHasKey('events.ticketing', $permissions);
        $this->assertArrayHasKey('events.checkin', $permissions);
        $this->assertNotEmpty($permissions['events.manage']);

        foreach ($permissions as $code => $label) {
            $this->assertIsString($code);
            $this->assertIsString($label);
            $this->assertNotSame('', $label);
        }

        $this->assertNotEmpty($manifest->sensitiveData());
    }

    public function test_unknown_events_code_is_refused(): void
    {
        $this->expectException(SolutionNotFoundException::class);

        app(SolutionCatalogue::class)->resolve('events_inexistant');
    }

    public function test_events_activation_is_idempotent_and_sets_flag(): void
    {
        $company = $this->company(['rh' => true, 'documents' => true, 'notifications' => true]);
        $activator = app(SolutionActivator::class);

        $this->assertFalse($company->hasFeature('events'));

        $first = $activator->activate($company, 'events');
        $this->assertSame('activated', $first['status']);

        $company->refresh();
        $this->assertTrue($company->hasFeature('events'));

        $second = $activator->activate($company, 'events');
        $this->assertSame('already_active', $second['status']);
    }

    public function test_events_flag_is_fail_closed_by_default(): void
    {
        $company = $this->company();

        $this->assertFalse($company->hasFeature('events'));
    }
}
