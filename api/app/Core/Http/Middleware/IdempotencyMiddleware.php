<?php

declare(strict_types=1);

namespace App\Core\Http\Middleware;

use App\Core\Http\Contracts\AuthorizedWriteReplay;
use App\Core\Tenant\Domain\Models\Company;
use App\Exceptions\DomainException;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Rejoue une écriture explicitement inscrite par le contrôleur après validation et autorisation.
 */
class IdempotencyMiddleware implements AuthorizedWriteReplay
{
    private const TTL_SECONDS = 86400;

    private const KEY_PATTERN = '/^[A-Za-z0-9._:-]{8,255}$/';

    /** @param Closure(): JsonResponse $write */
    public function runAfterAuthorization(Request $request, Closure $write): JsonResponse
    {
        $key = $request->header('Idempotency-Key');
        $token = $request->bearerToken();
        $actor = $request->user();
        $company = $request->attributes->get('company');

        if ($key === null || $token === null || $actor === null || ! $company instanceof Company) {
            return $write();
        }

        if (! preg_match(self::KEY_PATTERN, $key)) {
            throw new DomainException('INVALID_IDEMPOTENCY_KEY', 422, 'INVALID_IDEMPOTENCY_KEY');
        }

        $scope = 'rtmx:'.substr(hash('sha256', serialize([
            $company->getKey(),
            $actor::class,
            $actor->getAuthIdentifier(),
            hash('sha256', $token),
        ])), 0, 55);
        $requestHash = hash('sha256', serialize([
            $request->getMethod(),
            $request->getRequestUri(),
            $request->getContent() ?: $request->request->all(),
            $this->fileFingerprints($request->allFiles()),
        ]));
        $storageKey = hash('sha256', $key.'|'.$requestHash);

        return DB::transaction(function () use ($scope, $storageKey, $requestHash, $write): JsonResponse {
            $record = DB::table('public.idempotency_keys')
                ->where('scope', $scope)
                ->where('idempotency_key', $storageKey);

            (clone $record)->where('expires_at', '<=', now())->delete();

            // PostgreSQL attend le premier commit sur la contrainte unique. La
            // réservation, l'écriture et la réponse sont validées ensemble.
            $reserved = DB::table('public.idempotency_keys')->insertOrIgnore([
                'scope' => $scope,
                'idempotency_key' => $storageKey,
                'request_hash' => $requestHash,
                'status' => 'in_progress',
                'expires_at' => now()->addSeconds(self::TTL_SECONDS),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if ($reserved === 0) {
                $existing = $record->first();
                if ($existing === null || $existing->status !== 'completed') {
                    throw new DomainException('IDEMPOTENCY_IN_PROGRESS', 409, 'IDEMPOTENCY_IN_PROGRESS');
                }

                $snapshot = json_decode((string) $existing->response_body, true, flags: JSON_THROW_ON_ERROR);

                return new JsonResponse($snapshot['body'], (int) $existing->response_status, [
                    'Idempotent-Replayed' => 'true',
                ], json: true);
            }

            $response = $write();
            if (! $response->isSuccessful()) {
                $record->delete();

                return $response;
            }

            $body = (string) $response->getContent();
            if (str_contains($body, '"_auth"')) {
                $decoded = json_decode($body, true, flags: JSON_THROW_ON_ERROR);
                if (is_array($decoded) && array_key_exists('_auth', $decoded)) {
                    unset($decoded['_auth']);
                    $body = json_encode($decoded, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION);
                }
            }

            $record->update([
                'status' => 'completed',
                'response_status' => $response->getStatusCode(),
                'response_body' => json_encode(['body' => $body], JSON_THROW_ON_ERROR),
                'expires_at' => now()->addSeconds(self::TTL_SECONDS),
                'updated_at' => now(),
            ]);

            return $response;
        });
    }

    /**
     * @param  array<array-key, array<mixed>|UploadedFile|null>  $files
     * @return array<array-key, mixed>
     */
    private function fileFingerprints(array $files): array
    {
        $fingerprints = [];
        foreach ($files as $field => $file) {
            $fingerprints[$field] = is_array($file)
                ? $this->fileFingerprints($file)
                : ($file instanceof UploadedFile ? hash_file('sha256', $file->getPathname()) : null);
        }

        return $fingerprints;
    }
}
