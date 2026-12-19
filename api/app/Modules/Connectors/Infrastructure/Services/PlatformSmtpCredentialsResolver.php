<?php

declare(strict_types=1);

namespace App\Modules\Connectors\Infrastructure\Services;

use App\Shared\Contracts\Notification\PlatformSmtpCredentialsProvider;
use App\Shared\Contracts\Notification\TenantSmtpCredentials;

/** Resolves the active, platform-owned SMTP relay. */
final class PlatformSmtpCredentialsResolver implements PlatformSmtpCredentialsProvider
{
    public function __construct(private readonly ActivePlatformConnectorSelector $selector) {}

    public function current(): ?TenantSmtpCredentials
    {
        $connection = $this->selector->forCatalogKey('smtp_transactional');

        if ($connection === null) {
            return null;
        }

        $config = $connection->config ?? [];
        $secrets = $connection->secrets ?? [];
        $host = trim((string) ($config['host'] ?? ''));
        $port = filter_var($config['port'] ?? null, FILTER_VALIDATE_INT);
        $encryption = trim((string) ($config['encryption'] ?? ''));
        $username = trim((string) ($secrets['username'] ?? ''));
        $password = (string) ($secrets['password'] ?? '');
        $fromAddress = trim((string) ($config['from_address'] ?? ''));
        $fromName = trim((string) ($config['from_name'] ?? ''));

        if ($host === '' || $port === false || ! in_array([$port, $encryption], [[465, 'ssl'], [587, 'starttls'], [2525, 'starttls']], true)
            || $username === '' || $password === ''
            || filter_var($fromAddress, FILTER_VALIDATE_EMAIL) === false
            || $fromName === '') {
            return null;
        }

        return new TenantSmtpCredentials($host, $port, $encryption, $username, $password, $fromAddress, $fromName);
    }
}
