<?php

declare(strict_types=1);

namespace App\Modules\Billing\Interfaces\Api\V1\Controllers;

use App\Core\Auth\Domain\Models\Employee;
use App\Core\Tenant\Domain\Models\Company;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\InvoiceResource;
use App\Http\Resources\Api\V1\SubscriptionResource;
use App\Modules\Billing\Domain\Enums\PlanCode;
use App\Modules\Billing\Domain\Enums\SubscriptionStatus;
use App\Modules\Billing\Domain\Models\Invoice;
use App\Modules\Billing\Domain\Models\Subscription;
use App\Modules\Billing\Infrastructure\Services\InvoicePdfRenderer;
use App\Modules\Billing\Infrastructure\Services\StripeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class BillingController extends Controller
{
    public function __construct(
        private readonly StripeService $stripeService,
        private readonly InvoicePdfRenderer $pdfRenderer,
    ) {}

    public function subscription(Request $request): JsonResponse
    {
        /** @var Employee $user */
        $user = $request->user();
        $subscription = Subscription::where('company_id', $user->company_id)
            ->latest()
            ->first();

        if (! $subscription) {
            return response()->json(['data' => null, 'message' => __('errors.NO_ACTIVE_SUBSCRIPTION')], 404);
        }

        return (new SubscriptionResource($subscription))->response();
    }

    public function upgrade(Request $request): JsonResponse
    {
        /** @var Employee $user */
        $user = $request->user();
        if (! $user->isManager()) {
            abort(403);
        }

        $validated = $request->validate([
            'plan' => ['required', Rule::in(PlanCode::values())],
            'payment_method' => 'nullable|in:stripe,bank_transfer,manual',
        ]);

        $subscription = Subscription::where('company_id', $user->company_id)
            ->latest()
            ->first();

        if (! $subscription) {
            $subscription = Subscription::create([
                'company_id' => $user->company_id,
                'plan' => $validated['plan'],
                'status' => 'active',
                'payment_method' => $validated['payment_method'] ?? 'manual',
                'current_period_start' => now(),
                'current_period_end' => now()->addMonth(),
            ]);
        } else {
            // DEP-BC21 #6246 : toute écriture de statut passe par la machine
            // à états — upgrade = transition vers active (trial, past_due,
            // expired ou cancelled inclus), avec le nouveau plan et une
            // période recalculée.
            $subscription->transitionTo(SubscriptionStatus::Active, [
                'plan' => $validated['plan'],
                'current_period_start' => now(),
                'current_period_end' => now()->addMonth(),
            ]);
        }

        return (new SubscriptionResource($subscription->fresh()))->response();
    }

    public function cancel(Request $request): JsonResponse
    {
        /** @var Employee $user */
        $user = $request->user();
        if (! $user->isManager()) {
            abort(403);
        }

        $validated = $request->validate([
            'reason' => 'nullable|string|max:1000',
        ]);

        $subscription = Subscription::where('company_id', $user->company_id)
            ->latest()
            ->firstOrFail();

        // DEP-BC21 #6246 : résiliation via la machine à états (autorise
        // trial/active/past_due/expired → cancelled ; idempotent si déjà
        // résiliée — le motif est simplement mis à jour).
        $subscription->transitionTo(SubscriptionStatus::Cancelled, [
            'cancelled_at' => now(),
            'cancel_reason' => $validated['reason'] ?? null,
        ]);

        return (new SubscriptionResource($subscription->fresh()))->response();
    }

    public function renew(Request $request): JsonResponse
    {
        /** @var Employee $user */
        $user = $request->user();
        if (! $user->isManager()) {
            abort(403);
        }

        $subscription = Subscription::where('company_id', $user->company_id)
            ->latest()
            ->firstOrFail();

        // DEP-BC21 #6246 : réactivation via la machine à états
        // (cancelled → active est une transition légale).
        $subscription->transitionTo(SubscriptionStatus::Active, [
            'cancelled_at' => null,
            'cancel_reason' => null,
            'current_period_start' => now(),
            'current_period_end' => now()->addMonth(),
        ]);

        return (new SubscriptionResource($subscription->fresh()))->response();
    }

    public function invoices(Request $request): JsonResponse
    {
        /** @var Employee $user */
        $user = $request->user();

        $invoices = Invoice::where('company_id', $user->company_id)
            ->orderByDesc('created_at')
            ->paginate(max(1, min(100, $request->integer('per_page', 20))));

        return InvoiceResource::collection($invoices)->response();
    }

    public function showInvoice(Request $request, int $id): JsonResponse
    {
        /** @var Employee $user */
        $user = $request->user();
        $invoice = Invoice::where('company_id', $user->company_id)
            ->with('payments')
            ->findOrFail($id);

        return (new InvoiceResource($invoice))->response();
    }

    public function invoicePdf(Request $request, int $id): Response
    {
        /** @var Employee $user */
        $user = $request->user();
        $invoice = Invoice::where('company_id', $user->company_id)->findOrFail($id);
        $company = Company::find($user->company_id);

        // #7763 : rendu factorisé dans InvoicePdfRenderer — le même PDF est
        // joint aux emails de facture/reçu (une seule source de rendu).
        $pdf = $this->pdfRenderer->render($invoice, $company);

        return response($pdf['content'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$pdf['filename'].'"',
        ]);
    }

    /**
     * POST /billing/checkout
     *
     * Creates a Stripe Checkout Session for the company to subscribe or upgrade.
     */
    public function createCheckoutSession(Request $request): JsonResponse
    {
        /** @var Employee $user */
        $user = $request->user();
        $company = Company::findOrFail($user->company_id);

        $validated = $request->validate([
            'plan' => ['required', Rule::in(PlanCode::values())],
            'billing' => ['sometimes', Rule::in(['monthly', 'annual'])],
            'success_url' => 'required|url|max:500',
            'cancel_url' => 'required|url|max:500',
        ]);

        if (! $this->stripeService->isConfigured()) {
            return new JsonResponse([
                'error' => 'STRIPE_NOT_CONFIGURED',
                'message' => __('errors.STRIPE_NOT_CONFIGURED'),
            ], 503);
        }

        try {
            $session = $this->stripeService->createCheckoutSession(
                company: $company,
                plan: $validated['plan'],
                successUrl: $validated['success_url'],
                cancelUrl: $validated['cancel_url'],
                billingPeriod: $validated['billing'] ?? 'monthly',
            );

            return new JsonResponse([
                'data' => [
                    'checkout_url' => $session['url'],
                    'session_id' => $session['session_id'],
                ],
            ]);
        } catch (\InvalidArgumentException $e) {
            Log::warning('Stripe checkout configuration is incomplete', [
                'company_id' => $company->id,
                'plan' => $validated['plan'],
                'billing' => $validated['billing'] ?? 'monthly',
                'error' => $e->getMessage(),
            ]);

            return new JsonResponse([
                'error' => 'STRIPE_PRICE_NOT_CONFIGURED',
                'message' => __('errors.STRIPE_NOT_CONFIGURED'),
            ], 503);
        } catch (\Throwable $e) {
            Log::error('Échec création session checkout Stripe', [
                'company_id' => $company->id,
                'error' => $e->getMessage(),
            ]);

            return new JsonResponse([
                'error' => 'CHECKOUT_FAILED',
                'message' => __('errors.PAYMENT_SESSION_FAILED'),
            ], 500);
        }
    }

    /**
     * GET /billing/portal
     *
     * Creates a Stripe Customer Portal session for the manager to manage
     * their subscription (update payment method, view invoices, cancel).
     */
    public function customerPortal(Request $request): JsonResponse
    {
        /** @var Employee $user */
        $user = $request->user();
        $company = Company::findOrFail($user->company_id);

        $stripeCustomerId = $company->metadata['stripe_customer_id'] ?? null;

        if (! $stripeCustomerId) {
            return new JsonResponse([
                'error' => 'NO_STRIPE_CUSTOMER',
                'message' => __('errors.NO_PAYMENT_ACCOUNT'),
            ], 404);
        }

        $validated = $request->validate([
            'return_url' => 'required|url|max:500',
        ]);

        try {
            $portalUrl = $this->stripeService->createPortalSession(
                stripeCustomerId: $stripeCustomerId,
                returnUrl: $validated['return_url'],
            );

            return new JsonResponse([
                'data' => [
                    'portal_url' => $portalUrl,
                ],
            ]);
        } catch (\Throwable $e) {
            Log::error('Échec ouverture portail Stripe', [
                'company_id' => $company->id,
                'error' => $e->getMessage(),
            ]);

            return new JsonResponse([
                'error' => 'PORTAL_FAILED',
                'message' => __('errors.BILLING_PORTAL_FAILED'),
            ], 500);
        }
    }
}
