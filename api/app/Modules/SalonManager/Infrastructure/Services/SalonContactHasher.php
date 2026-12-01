<?php

declare(strict_types=1);

namespace App\Modules\SalonManager\Infrastructure\Services;

use App\Modules\SalonManager\Domain\Models\SalonClient;

/**
 * Empreinte de contact — SALON-001.
 *
 * Les coordonnées d'un client sont chiffrées au repos (casts `encrypted`), donc
 * NON interrogeables en SQL. Pour retrouver un client existant à la réservation
 * en ligne sans déchiffrer la table, on stocke un HMAC-SHA256 du contact
 * normalisé :
 *
 *   - normalisation : minuscules, espaces et séparateurs retirés ;
 *   - HMAC (et non SHA nu) : la clé applicative rend l'empreinte inexploitable
 *     hors de l'application, même si la base fuit ;
 *   - le hash n'est jamais exposé par l'API (`$hidden` du modèle).
 *
 * Limite assumée : deux clients partageant le même numéro de téléphone
 * partagent l'empreinte. C'est le comportement voulu (une famille qui réserve
 * avec le même numéro retombe sur la même fiche), et le salon peut toujours
 * créer une fiche distincte manuellement.
 */
class SalonContactHasher
{
    /**
     * Empreinte d'un contact (téléphone ou e-mail), ou null si vide.
     */
    public function hash(?string $contact): ?string
    {
        $normalized = $this->normalize($contact);

        if ($normalized === '') {
            return null;
        }

        return hash_hmac('sha256', $normalized, $this->key());
    }

    /**
     * Normalisation : minuscules, tout caractère non alphanumérique retiré.
     *
     * `+33 6 12 34 56 78` et `+33612345678` produisent la même empreinte.
     */
    public function normalize(?string $contact): string
    {
        if ($contact === null) {
            return '';
        }

        return (string) preg_replace('/[^a-z0-9]/', '', mb_strtolower(trim($contact)));
    }

    /**
     * Retrouve un client du tenant par son contact, sans déchiffrement.
     */
    public function findClient(string $companyId, ?string $contact): ?SalonClient
    {
        $hash = $this->hash($contact);

        if ($hash === null) {
            return null;
        }

        /** @var SalonClient|null $client */
        $client = SalonClient::query()
            ->where('company_id', $companyId)
            ->where('contact_hash', $hash)
            ->where('status', SalonClient::STATUS_ACTIVE)
            ->first();

        return $client;
    }

    /**
     * Clé HMAC : `APP_KEY` (déjà secrète et tournée avec l'application).
     */
    private function key(): string
    {
        $key = (string) config('app.key');

        // `base64:` préfixé par Laravel pour les clés générées par artisan.
        if (str_starts_with($key, 'base64:')) {
            $decoded = base64_decode(substr($key, 7), true);

            if ($decoded !== false && $decoded !== '') {
                return $decoded;
            }
        }

        return $key !== '' ? $key : 'salon-manager-contact-hash';
    }
}
