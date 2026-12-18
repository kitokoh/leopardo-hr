<?php

declare(strict_types=1);

namespace App\Modules\Connectors\Infrastructure\Services;

use App\Modules\Connectors\Domain\Models\ConnectorConnection;
use App\Shared\Contracts\Notification\TenantSmtpCredentials;
use App\Shared\Contracts\Notification\TenantSmtpCredentialsProvider;
use RuntimeException;

/** Resolves SMTP settings from one explicitly scoped tenant connection. */
final class TenantSmtpCredentialsResolver implements TenantSmtpCredentialsProvider
{
    public function forCompany(string $companyId): ?TenantSmtpCredentials
    {
        if ($companyId === '') {
            return null;
        }

        $connections = ConnectorConnection::query()
            ->forCompany($companyId)
            ->where('catalog_key', 'smtp_transactional')
            ->where('status', 'active')
            ->orderBy('id')
            ->limit(2)
            ->get();

        if ($connections->isEmpty()) {
            return null;
        }

        if ($connections->count() > 1) {
            throw new RuntimeException('Multiple active tenant SMTP connections are not allowed.');
        }

        $connection = $connections->first();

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
            throw new RuntimeException('The active tenant SMTP connection is incomplete.');
        }

        return new TenantSmtpCredentials($host, $port, $encryption, $username, $password, $fromAddress, $fromName);
    }
}
