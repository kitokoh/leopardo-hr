<?php

declare(strict_types=1);

namespace App\Modules\Fundraising\Application\Actions;

use App\Modules\Fundraising\Domain\DTOs\GatewayPaymentInitiation;
use App\Modules\Fundraising\Domain\Enums\ContributionMethod;
use App\Modules\Fundraising\Domain\Enums\ContributionStatus;
use App\Modules\Fundraising\Domain\Exceptions\FundraisingException;
use App\Modules\Fundraising\Domain\Models\Fundraiser;
use App\Modules\Fundraising\Domain\Models\FundraisingContribution;
use App\Modules\Fundraising\Domain\Support\ReferenceGenerator;
use App\Modules\Fundraising\Infrastructure\Services\FundraisingGatewayFactory;
use App\Modules\Fundraising\Infrastructure\Services\FundraisingSettingsResolver;
use App\Shared\Services\PublicCommerce\IdempotentGuestWrite;

/**
 * Initiation d'une contribution publique (verticale FUNDRAISING — spec
 * §5.1) : crée la contribution `pending` puis initie le paiement via la
 * passerelle résolue par la méthode (carte / mobile money / manuel).
 *
 * Garde-fous (spec §6) :
 * - cagnotte `active` ET dans sa fenêtre de collecte, sinon
 *   FUNDRAISER_NOT_ACTIVE (la 404 anti-énumération est déjà assurée par
 *   l'annuaire public en amont) ;
 * - montant dans [min_amount, max_amount] de la cagnotte (ou défauts
 *   config) — INVALID_CONTRIBUTION_AMOUNT ;
 * - honeypot `website` : rejet silencieux côté payload, 422 côté code ;
 * - téléphone requis pour mobile money ;
 * - passerelle non configurée ⇒ 503 PAYMENT_GATEWAY_NOT_CONFIGURED
 *   (fail-closed).
 * - idempotence par UUID du client : un rejeu retourne la même contribution
 *   et les mêmes instructions sans appeler une seconde fois la passerelle.
 *
 * S'exécute DANS le contexte tenant propriétaire (withinTenant) : la
 * contribution est créée dans le schema tenant avec le scope company_id.
 * L'écriture de l'annuaire de routage paiement (schema public) est faite
 * par l'appelant APRÈS retour (hors contexte tenant).
 */
final class InitiateContributionAction
{
    public function __construct(
        private readonly FundraisingGatewayFactory $gatewayFactory,
        private readonly FundraisingSettingsResolver $settings,
        private readonly IdempotentGuestWrite $idempotentGuestWrite,
    ) {}

    /**
     * @param  array<string, mixed>  $data  payload validé (InitiateContributionRequest)
     * @return array{contribution: FundraisingContribution, initiation: GatewayPaymentInitiation, created: bool}
     */
    public function execute(Fundraiser $fundraiser, array $data): array
    {
        // Honeypot anti-bot (champ leurre invisible pour les humains).
        if (! empty($data['website'])) {
            throw FundraisingException::invalidContributionAmount('requete rejetee (honeypot)');
        }

        $idempotencyKey = (string) $data['idempotency_key'];

        /** @var array{result: array{contribution: FundraisingContribution, initiation: GatewayPaymentInitiation}, created: bool} $replay */
        $replay = $this->idempotentGuestWrite->replay(
            findExisting: function () use ($fundraiser, $idempotencyKey): ?array {
                /** @var FundraisingContribution|null $existing */
                $existing = FundraisingContribution::query()
                    ->where('fundraiser_id', $fundraiser->id)
                    ->where('idempotency_key', $idempotencyKey)
                    ->first();

                return $existing === null ? null : $this->restoreInitiation($existing);
            },
            create: function () use ($fundraiser, $data, $idempotencyKey): array {
                if (
                    ! $fundraiser->status->acceptsContributions()
                    || ! $fundraiser->isWithinCollectionWindow()
                ) {
                    throw FundraisingException::fundraiserNotActive();
                }

                $amount = (float) $data['amount'];
                $this->assertAmountWithinLimits($fundraiser, $amount);

                $method = ContributionMethod::from((string) $data['payment_method']);

                // Paramétrage tenant (FUND-070) : la méthode doit être offerte par
                // le responsable (settings → PUT /fundraising/settings).
                if (! $this->settings->isMethodEnabled($method)) {
                    throw FundraisingException::contributionMethodDisabled($method->value);
                }

                if ($method === ContributionMethod::MOBILE_MONEY && empty($data['contributor_phone'])) {
                    throw FundraisingException::invalidContributionAmount('numero mobile money requis');
                }

                $settings = $this->settings->forCurrentCompany();

                if (! $settings->allow_anonymous && ! empty($data['is_anonymous'])) {
                    throw FundraisingException::contributionOptionDisabled('is_anonymous');
                }

                if (! $settings->allow_messages && ! empty($data['message'])) {
                    throw FundraisingException::contributionOptionDisabled('message');
                }

                $gateway = $this->gatewayFactory->forMethod($method);

                if (! $gateway->isConfigured()) {
                    throw FundraisingException::gatewayNotConfigured($gateway->gatewayName());
                }

                /** @var FundraisingContribution $contribution */
                $contribution = FundraisingContribution::query()->create([
                    'fundraiser_id' => $fundraiser->id,
                    'reference' => ReferenceGenerator::contribution(),
                    'idempotency_key' => $idempotencyKey,
                    'amount' => $amount,
                    'currency' => (string) $fundraiser->currency,
                    'payment_method' => $method,
                    'provider' => $gateway->gatewayName(),
                    'status' => ContributionStatus::PENDING,
                    'contributor_name' => $data['contributor_name'] ?? null,
                    'contributor_email' => $data['contributor_email'] ?? null,
                    'contributor_phone' => $data['contributor_phone'] ?? null,
                    'is_anonymous' => (bool) ($data['is_anonymous'] ?? false),
                    'message' => $data['message'] ?? null,
                ]);

                $initiation = $gateway->initiate($contribution);

                $contribution->provider_reference = $initiation->providerReference;
                $contribution->metadata = [
                    'redirect_url' => $initiation->redirectUrl,
                    'instructions' => $initiation->instructions,
                    'ussd_code' => $initiation->ussdCode,
                    'initiation_status' => $initiation->status,
                ];
                $contribution->save();

                return ['contribution' => $contribution, 'initiation' => $initiation];
            },
        );

        return [
            'contribution' => $replay['result']['contribution'],
            'initiation' => $replay['result']['initiation'],
            'created' => $replay['created'],
        ];
    }

    /**
     * @return array{contribution: FundraisingContribution, initiation: GatewayPaymentInitiation}
     */
    private function restoreInitiation(FundraisingContribution $contribution): array
    {
        $providerReference = trim((string) $contribution->provider_reference);

        if ($providerReference === '') {
            // La première requête a persisté la contribution mais n'a pas
            // encore terminé l'appel fournisseur. Ne jamais créer une autre
            // session de paiement pour la même clé.
            throw FundraisingException::contributionInitiationInProgress();
        }

        $metadata = $contribution->metadata ?? [];
        $isPending = $contribution->status === ContributionStatus::PENDING;
        $initiationStatus = $isPending && is_string($metadata['initiation_status'] ?? null)
            ? $metadata['initiation_status']
            : $contribution->status->value;

        return [
            'contribution' => $contribution,
            'initiation' => new GatewayPaymentInitiation(
                providerReference: $providerReference,
                redirectUrl: $isPending && is_string($metadata['redirect_url'] ?? null)
                    ? $metadata['redirect_url']
                    : null,
                ussdCode: is_string($metadata['ussd_code'] ?? null) ? $metadata['ussd_code'] : null,
                instructions: is_string($metadata['instructions'] ?? null) ? $metadata['instructions'] : null,
                status: $initiationStatus,
            ),
        ];
    }

    private function assertAmountWithinLimits(Fundraiser $fundraiser, float $amount): void
    {
        // Chaîne de fallback FUND-070 : cagnotte → settings tenant → config.
        $min = $this->settings->minAmount($fundraiser->min_amount !== null ? (float) $fundraiser->min_amount : null);
        $max = $this->settings->maxAmount($fundraiser->max_amount !== null ? (float) $fundraiser->max_amount : null);

        if ($amount < $min) {
            throw FundraisingException::invalidContributionAmount('minimum '.$min.' '.$fundraiser->currency);
        }

        if ($amount > $max) {
            throw FundraisingException::invalidContributionAmount('maximum '.$max.' '.$fundraiser->currency);
        }
    }
}
