<?php

declare(strict_types=1);

namespace App\Core\Auth\Infrastructure\Services;

use App\Core\Auth\Domain\Contracts\VerinoxMailSettings;

/**
 * Configuration d'envoi des e-mails Verinox (inscription, reinitialisation,
 * changement d'adresse). Fail-closed : sans expéditeur verifie ni URL de
 * console valide, les parcours repondent 503 au lieu d'envoyer un lien casse.
 */
final class VerinoxMailConfig implements VerinoxMailSettings
{
    public function fromAddress(): ?string
    {
        $from = trim((string) config('services.verinox.mail_from_address', ''));

        return filter_var($from, FILTER_VALIDATE_EMAIL) !== false ? $from : null;
    }

    public function consoleBaseUrl(): ?string
    {
        $url = trim((string) config('services.verinox.console_url', ''));
        $parsed = parse_url($url);
        if (! is_array($parsed) || ! isset($parsed['host'])) {
            return null;
        }

        $allowedSchemes = app()->environment('production') ? ['https'] : ['http', 'https'];
        if (! in_array($parsed['scheme'] ?? '', $allowedSchemes, true)) {
            return null;
        }

        return rtrim($url, '/');
    }

    public function ready(): bool
    {
        return $this->fromAddress() !== null && $this->consoleReady();
    }

    public function consoleReady(): bool
    {
        return $this->consoleBaseUrl() !== null;
    }

    public function link(string $path): string
    {
        return ($this->consoleBaseUrl() ?? '').'/'.ltrim($path, '/');
    }
}
