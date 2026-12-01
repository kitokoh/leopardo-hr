<?php

declare(strict_types=1);

namespace Tests\Feature\AI;

use App\Core\Auth\Domain\Models\Employee;
use App\Core\Tenant\Domain\Models\Company;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\Support\CreatesMvpSchema;
use Tests\TestCase;

/**
 * Issue #5616 (P0-SEC) — TTS edge-tts : fail-closed sans binaire,
 * provider par défaut préférant le cloud, et validation `voice` stricte.
 */
class TtsExecSecurityTest extends TestCase
{
    use CreatesMvpSchema;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpMvpSchema();
        config(['ai.enabled' => true]);
    }

    protected function tearDown(): void
    {
        $this->tearDownMvpSchema();
        parent::tearDown();
    }

    public function test_tts_provider_defaults_to_elevenlabs_when_api_key_is_set(): void
    {
        $this->withEnv(['AI_TTS_PROVIDER' => null, 'ELEVENLABS_API_KEY' => 'test-key'], function (): void {
            $voice = require base_path('config/ai.php');

            $this->assertSame('elevenlabs', $voice['voice']['tts_provider']);
        });
    }

    public function test_tts_provider_defaults_to_edge_tts_without_api_key(): void
    {
        $this->withEnv(['AI_TTS_PROVIDER' => null, 'ELEVENLABS_API_KEY' => null], function (): void {
            $voice = require base_path('config/ai.php');

            $this->assertSame('edge_tts', $voice['voice']['tts_provider']);
        });
    }

    /**
     * #10077 — `putenv()` ne suffit PAS : le helper `env()` de Laravel lit
     * `$_ENV` / `$_SERVER`, que Dotenv a remplis au boot. Un `putenv()` posé
     * après le boot est donc invisible pour `env()`, et le test mesurait le
     * `.env` de la machine au lieu du code : vert en CI (pas de `.env`), rouge
     * en local (`.env` avec `ELEVENLABS_API_KEY=` vide).
     *
     * `withEnv()` (tests/TestCase.php) écrit dans les deux sources lues par
     * `env()` et restaure l'état initial dans un `finally`.
     */
    public function test_edge_tts_fails_closed_when_binary_is_missing(): void
    {
        config(['ai.voice.edge_tts_binary' => '/nonexistent/edge-tts']);

        $controller = new \App\AI\Interfaces\Api\V1\Controllers\VoiceController;
        $method = new \ReflectionMethod($controller, 'textToSpeech');

        $result = $method->invoke($controller, 'Bonjour', 'fr', null, 'edge_tts');

        $this->assertNull($result, 'edge-tts absent → fail-closed (null), pas d\'exec() silencieux');
    }

    public function test_synthesize_rejects_malicious_voice_value(): void
    {
        [$company, $employee] = $this->aiFixture();
        Sanctum::actingAs($employee);

        $response = $this->postJson('/api/v1/ai/voice/synthesize', [
            'text' => 'Bonjour',
            'voice' => '--danger --exec="rm -rf"',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('voice');
    }

    public function test_synthesize_fails_closed_instead_of_returning_null_audio(): void
    {
        // #7359 — sans fournisseur TTS opérationnel, l'endpoint répondait 200
        // avec `audio_url: null` (succès apparent). Il doit désormais échouer
        // explicitement, comme /voice/transcribe.
        config([
            'ai.voice.edge_tts_binary' => '/nonexistent/edge-tts',
            'ai.voice.tts_provider' => 'edge_tts',
            'ai.voice.elevenlabs_key' => null,
        ]);

        [$company, $employee] = $this->aiFixture();
        Sanctum::actingAs($employee);

        $response = $this->postJson('/api/v1/ai/voice/synthesize', [
            'text' => 'Bonjour',
            'language' => 'fr',
        ]);

        $response->assertStatus(503);
        $response->assertJsonPath('error', 'TTS_UNAVAILABLE');
    }

    /**
     * @return array{0: Company, 1: Employee}
     */
    private function aiFixture(): array
    {
        /** @var Company $company */
        $company = Company::factory()->create();

        $employee = Employee::query()->forceCreate([
            'company_id' => $company->id,
            'first_name' => 'AI',
            'last_name' => 'Voice',
            'email' => 'ai-voice@example.test',
            'matricule' => 'AI-VOICE-01',
            'password_hash' => Hash::make('password123'),
            'role' => 'manager',
            'status' => 'active',
        ]);

        return [$company, $employee];
    }
}
