<?php

declare(strict_types=1);

namespace App\Modules\SalonManager\Infrastructure\Services;

use App\Modules\SalonManager\Domain\Models\SalonClient;
use Illuminate\Support\Facades\DB;

/**
 * Référence client `CLI-YYYY-NNNN` — SALON-001.
 *
 * Séquence par tenant ET par année, générée côté serveur (pattern
 * HealthPatientNumberService). Race-safety : la lecture du dernier numéro de
 * l'année verrouille les lignes candidates (`lockForUpdate`) et DOIT être
 * exécutée dans la transaction qui insère le client ; en dernier recours,
 * l'unicité (company_id, reference) rejette tout doublon concurrent.
 */
class SalonClientNumberService
{
    /**
     * Prochaine référence pour le tenant (à appeler DANS une transaction).
     */
    public function nextReference(string $companyId): string
    {
        $year = now()->format('Y');
        $prefix = 'CLI-'.$year.'-';

        // Tri NUMÉRIQUE : au-delà de 4 chiffres, l'ordre lexicographique casse.
        // Postgres interdit FOR UPDATE + agrégat, d'où ORDER BY / LIMIT.
        /** @var string|null $latest */
        $latest = SalonClient::query()
            ->where('company_id', $companyId)
            ->where('reference', 'like', $prefix.'%')
            ->lockForUpdate()
            ->orderByRaw(
                "cast(substring(reference from '^CLI-\\d{4}-(\\d+)$') as integer) desc"
            )
            ->value('reference');

        $sequence = $latest === null
            ? 1
            : ((int) substr($latest, strlen($prefix))) + 1;

        return $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Crée un client avec une référence serveur, de façon atomique.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function createWithReference(string $companyId, array $attributes): SalonClient
    {
        return DB::transaction(function () use ($companyId, $attributes): SalonClient {
            /** @var SalonClient $client */
            $client = SalonClient::query()->create(array_merge($attributes, [
                'company_id' => $companyId,
                'reference' => $this->nextReference($companyId),
            ]));

            return $client;
        });
    }
}
