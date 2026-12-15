<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\VerinoxCommerce;

use App\Core\Auth\Interfaces\Api\V1\Controllers\VerinoxEmailChangeController;
use App\Core\Auth\Interfaces\Api\V1\Controllers\VerinoxRegistrationController;
use App\Core\Auth\Interfaces\Api\V1\Controllers\VerinoxUserPasswordResetController;
use App\Core\Auth\Interfaces\Api\V1\Requests\RequestVerinoxPasswordResetRequest;
use App\Core\Auth\Interfaces\Api\V1\Requests\ResetVerinoxUserPasswordRequest;
use App\Core\Auth\Interfaces\Api\V1\Requests\StartVerinoxEmailChangeRequest;
use App\Core\Auth\Interfaces\Api\V1\Requests\StartVerinoxRegistrationRequest;
use App\Core\Auth\Interfaces\Api\V1\Requests\VerifyVerinoxEmailChangeRequest;
use App\Core\Auth\Interfaces\Api\V1\Requests\VerifyVerinoxRegistrationRequest;
use Illuminate\Foundation\Http\FormRequest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use ReflectionNamedType;

final class VerinoxPublicAccountHandlersTest extends TestCase
{
    /**
     * @param  class-string  $controller
     * @param  class-string<FormRequest>  $request
     */
    #[DataProvider('handlers')]
    public function test_account_handler_and_form_request_are_loadable(string $controller, string $method, string $request): void
    {
        self::assertTrue(class_exists($controller));
        self::assertTrue(is_subclass_of($request, FormRequest::class));
        $action = new ReflectionMethod($controller, $method);
        self::assertTrue($action->isPublic());
        $parameters = $action->getParameters();
        self::assertCount(1, $parameters);
        $type = $parameters[0]->getType();
        self::assertInstanceOf(ReflectionNamedType::class, $type);
        self::assertSame($request, $type->getName());
    }

    /** @return iterable<string, array{class-string, string, class-string<FormRequest>}> */
    public static function handlers(): iterable
    {
        yield 'registration start' => [VerinoxRegistrationController::class, 'start', StartVerinoxRegistrationRequest::class];
        yield 'registration verify' => [VerinoxRegistrationController::class, 'verify', VerifyVerinoxRegistrationRequest::class];
        yield 'password reset request' => [VerinoxUserPasswordResetController::class, 'requestReset', RequestVerinoxPasswordResetRequest::class];
        yield 'password reset complete' => [VerinoxUserPasswordResetController::class, 'reset', ResetVerinoxUserPasswordRequest::class];
        yield 'email change start' => [VerinoxEmailChangeController::class, 'start', StartVerinoxEmailChangeRequest::class];
        yield 'email change verify' => [VerinoxEmailChangeController::class, 'verify', VerifyVerinoxEmailChangeRequest::class];
    }
}
