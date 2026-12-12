<?php

declare(strict_types=1);

namespace Tests\Feature\Platform;

use App\Core\Http\Middleware\IdempotencyMiddleware;
use App\Core\Tenant\Domain\Models\Company;
use App\Exceptions\DomainException;
use Illuminate\Auth\GenericUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

class IdempotencyMiddlewareTest extends TestCase
{
    /** @var array<string, string> */
    private array $headers;

    private bool $allowed = true;

    private bool $authenticated = true;

    private string $company = 'company-a';

    private int $actor = 1;

    private int $writes = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->headers = ['Authorization' => 'Bearer test-replay-token', 'Idempotency-Key' => (string) Str::uuid()];

        Gate::define('test-replay-write', fn (GenericUser $user): bool => $this->allowed);
        Route::middleware('api')->post('/api/_test/replay', function (Request $request, IdempotencyMiddleware $replay): JsonResponse {
            abort_unless($this->authenticated, 401);
            $actor = new GenericUser(['id' => $this->actor]);
            $request->setUserResolver(fn (): GenericUser => $actor);
            $company = new Company;
            $company->setAttribute('id', $this->company);
            $request->attributes->set('company', $company);
            Gate::forUser($actor)->authorize('test-replay-write');

            return $replay->runAfterAuthorization($request, function () use ($request, $replay): JsonResponse {
                $this->writes++;
                if ($request->boolean('concurrent')) {
                    try {
                        $replay->runAfterAuthorization($request, fn (): JsonResponse => response()->json(['unexpected' => ++$this->writes]));
                        $this->fail('A duplicate entered the write callback while the first held the lock.');
                    } catch (DomainException $e) {
                        $this->assertSame('IDEMPOTENCY_IN_PROGRESS', $e->getMessage());
                    }
                }

                if ($request->boolean('abort') && $this->writes === 1) {
                    abort(422);
                }

                if ($request->boolean('reject')) {
                    return response()->json(['sequence' => $this->writes], 422);
                }

                return response()->json(['sequence' => $this->writes, '_auth' => ['token' => 'test-secret']], 201);
            });
        });
    }

    public function test_replays_only_after_current_access_checks(): void
    {
        $this->postJson('/api/_test/replay', [], $this->headers)->assertCreated()->assertJsonPath('sequence', 1);
        $this->postJson('/api/_test/replay', [], $this->headers)->assertCreated()
            ->assertHeader('Idempotent-Replayed', 'true')->assertJsonPath('sequence', 1)->assertJsonMissingPath('_auth');

        $this->allowed = false;
        $this->postJson('/api/_test/replay', [], $this->headers)->assertForbidden()->assertHeaderMissing('Idempotent-Replayed');

        $this->authenticated = false;
        $this->postJson('/api/_test/replay', [], $this->headers)->assertUnauthorized()->assertHeaderMissing('Idempotent-Replayed');
        $this->assertSame(1, $this->writes);
    }

    public function test_scopes_replay_to_resolved_company_and_actor(): void
    {
        $this->postJson('/api/_test/replay', [], $this->headers)->assertCreated()->assertJsonPath('sequence', 1);
        $this->company = 'company-b';
        $this->postJson('/api/_test/replay', [], $this->headers)->assertCreated()
            ->assertHeaderMissing('Idempotent-Replayed')->assertJsonPath('sequence', 2);
        $this->company = 'company-a';
        $this->actor = 2;
        $this->postJson('/api/_test/replay', [], $this->headers)->assertCreated()
            ->assertHeaderMissing('Idempotent-Replayed')->assertJsonPath('sequence', 3);
        $this->actor = 1;
        $this->postJson('/api/_test/replay', [], $this->headers)->assertCreated()->assertJsonPath('sequence', 1);
    }

    public function test_writes_once_while_locked_and_replays_after_release(): void
    {
        $body = ['concurrent' => true];
        $this->postJson('/api/_test/replay', $body, $this->headers)->assertCreated()->assertJsonPath('sequence', 1);
        $this->postJson('/api/_test/replay', $body, $this->headers)->assertCreated()
            ->assertHeader('Idempotent-Replayed', 'true')->assertJsonPath('sequence', 1);
        $this->assertSame(1, $this->writes);
    }

    public function test_different_body_and_failed_responses_are_processed(): void
    {
        $this->postJson('/api/_test/replay', ['value' => 1], $this->headers)->assertCreated()->assertJsonPath('sequence', 1);
        $this->postJson('/api/_test/replay', ['value' => 2], $this->headers)->assertCreated()->assertJsonPath('sequence', 2);
        $this->postJson('/api/_test/replay', ['reject' => true], $this->headers)->assertUnprocessable()->assertJsonPath('sequence', 3);
        $this->postJson('/api/_test/replay', ['reject' => true], $this->headers)->assertUnprocessable()->assertJsonPath('sequence', 4);
    }

    public function test_requests_without_a_key_continue_and_malformed_keys_are_rejected(): void
    {
        $this->postJson('/api/_test/replay')->assertCreated()->assertJsonPath('sequence', 1);
        $this->postJson('/api/_test/replay')->assertCreated()->assertJsonPath('sequence', 2);
        $this->postJson('/api/_test/replay', [], array_replace($this->headers, ['Idempotency-Key' => 'bad']))
            ->assertUnprocessable()->assertJsonPath('error', 'INVALID_IDEMPOTENCY_KEY');
        $this->assertSame(2, $this->writes);
    }

    public function test_exception_rolls_back_the_reservation(): void
    {
        $body = ['abort' => true];
        $this->postJson('/api/_test/replay', $body, $this->headers)->assertUnprocessable();
        $this->postJson('/api/_test/replay', $body, $this->headers)->assertCreated()->assertJsonPath('sequence', 2);
        $this->postJson('/api/_test/replay', $body, $this->headers)->assertHeader('Idempotent-Replayed', 'true');
    }

    public function test_key_does_not_enable_replay_on_a_route_that_has_not_opted_in(): void
    {
        Route::middleware('api')->post('/api/_test/ordinary-write', fn (): JsonResponse => response()->json(['sequence' => ++$this->writes]));
        $this->postJson('/api/_test/ordinary-write', [], $this->headers)->assertOk()->assertJsonPath('sequence', 1);
        $this->postJson('/api/_test/ordinary-write', [], $this->headers)->assertOk()->assertJsonPath('sequence', 2);
    }
}
