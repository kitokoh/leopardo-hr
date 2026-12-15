<?php

declare(strict_types=1);

namespace App\Core\Auth\Infrastructure\Services;

/**
 * Normalisation et HMAC des adresses e-mail Verinox (cle derivee de APP_KEY).
 * Meme construction que les tables `verinox_pending_registrations` et
 * `verinox_email_change_requests` : aucun e-mail en clair n'est indexe.
 */
final class VerinoxIdentityHasher
{
    public function normalize(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    public function hash(string $email): string
    {
        $key = (string) config('app.key');
        if (str_starts_with($key, 'base64:')) {
            $key = base64_decode(substr($key, 7), true) ?: '';
        }
        if ($key === '') {
            throw new \RuntimeException('Application key is unavailable.');
        }

        return hash_hmac('sha256', $this->normalize($email), $key);
    }
}
