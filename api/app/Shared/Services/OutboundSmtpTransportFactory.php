<?php

declare(strict_types=1);

namespace App\Shared\Services;

use RuntimeException;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mailer\Transport\Smtp\Stream\SocketStream;

/** Builds an authenticated SMTP transport pinned to a public DNS answer. */
class OutboundSmtpTransportFactory
{
    public function make(string $host, int $port, string $encryption, string $username, string $password): EsmtpTransport
    {
        $host = strtolower(rtrim(trim($host), '.'));

        if (filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false
            || ! str_contains($host, '.')
            || preg_match('/\.(?:localhost|local|internal|test|invalid)$/', $host) === 1) {
            throw new RuntimeException('SMTP host must be a public DNS hostname.');
        }

        if (! in_array([$port, $encryption], [[465, 'ssl'], [587, 'starttls'], [2525, 'starttls']], true)) {
            throw new RuntimeException('SMTP port and encryption mode are not supported.');
        }

        if ($username === '' || $password === '') {
            throw new RuntimeException('SMTP authentication is required.');
        }

        $addresses = $this->resolvePublicAddresses($host);
        $address = $addresses[0];
        $socketHost = str_contains($address, ':') ? '['.$address.']' : $address;
        $stream = new SocketStream;
        $stream->setHost($socketHost);
        $stream->setPort($port);
        $stream->setTimeout(8);
        $stream->setStreamOptions([
            'ssl' => [
                'peer_name' => $host,
                'SNI_enabled' => true,
                'verify_peer' => true,
                'verify_peer_name' => true,
                'allow_self_signed' => false,
            ],
        ]);

        $transport = new EsmtpTransport($socketHost, $port, $encryption === 'ssl', stream: $stream);
        $transport->setAutoTls($encryption === 'starttls');
        $transport->setRequireTls(true);
        $transport->setUsername($username);
        $transport->setPassword($password);

        return $transport;
    }

    /**
     * @return list<string>
     */
    private function resolvePublicAddresses(string $host): array
    {
        $records = @dns_get_record($host, DNS_A | DNS_AAAA);
        $addresses = [];

        if (is_array($records)) {
            foreach ($records as $record) {
                $value = $record['ip'] ?? $record['ipv6'] ?? null;
                if (is_string($value) && $value !== '') {
                    $addresses[] = $value;
                }
            }
        }

        $addresses = array_values(array_unique($addresses));
        if ($addresses === []) {
            throw new RuntimeException('SMTP host did not resolve to a public address.');
        }

        foreach ($addresses as $address) {
            if (filter_var(
                $address,
                FILTER_VALIDATE_IP,
                FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE,
            ) === false) {
                throw new RuntimeException('SMTP host resolved to a non-public address.');
            }
        }

        return $addresses;
    }
}
