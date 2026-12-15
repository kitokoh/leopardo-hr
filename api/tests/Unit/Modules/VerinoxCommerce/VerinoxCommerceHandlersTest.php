<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\VerinoxCommerce;

use App\Modules\VerinoxCommerce\Interfaces\Api\V1\Controllers\PlatformVerinoxCustomerAccountController;
use App\Modules\VerinoxCommerce\Interfaces\Api\V1\Controllers\PlatformVerinoxSupportTicketController;
use App\Modules\VerinoxCommerce\Interfaces\Api\V1\Controllers\VerinoxAccountInvitationController;
use App\Modules\VerinoxCommerce\Interfaces\Api\V1\Controllers\VerinoxCustomerAccountController;
use App\Modules\VerinoxCommerce\Interfaces\Api\V1\Controllers\VerinoxCustomerDataExportController;
use App\Modules\VerinoxCommerce\Interfaces\Api\V1\Controllers\VerinoxCustomerSupportTicketController;
use Illuminate\Foundation\Http\FormRequest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use ReflectionNamedType;

final class VerinoxCommerceHandlersTest extends TestCase
{
    /**
     * @param  class-string  $controller
     * @param  class-string<FormRequest>  $request
     */
    #[DataProvider('handlers')]
    public function test_handler_is_loadable_and_uses_a_form_request(string $controller, string $method, string $request): void
    {
        self::assertTrue(class_exists($controller));
        self::assertTrue(is_subclass_of($request, FormRequest::class));
        $action = new ReflectionMethod($controller, $method);
        self::assertTrue($action->isPublic());

        $found = false;
        foreach ($action->getParameters() as $parameter) {
            $type = $parameter->getType();
            if ($type instanceof ReflectionNamedType && $type->getName() === $request) {
                $found = true;
            }
        }
        self::assertTrue($found, "{$controller}::{$method} must type-hint {$request}");
    }

    public function test_all_customer_account_controllers_are_loadable(): void
    {
        foreach ([
            VerinoxCustomerAccountController::class,
            VerinoxCustomerDataExportController::class,
            VerinoxAccountInvitationController::class,
            VerinoxCustomerSupportTicketController::class,
            PlatformVerinoxCustomerAccountController::class,
            PlatformVerinoxSupportTicketController::class,
        ] as $controller) {
            self::assertTrue(class_exists($controller), $controller);
        }
    }

    /** @return iterable<string, array{class-string, string, class-string<FormRequest>}> */
    public static function handlers(): iterable
    {
        yield 'platform accounts list' => [PlatformVerinoxCustomerAccountController::class, 'index', \App\Modules\VerinoxCommerce\Interfaces\Api\V1\Requests\ListPlatformVerinoxCustomerAccountsRequest::class];
        yield 'platform account status' => [PlatformVerinoxCustomerAccountController::class, 'updateStatus', \App\Modules\VerinoxCommerce\Interfaces\Api\V1\Requests\UpdateVerinoxCustomerAccountStatusRequest::class];
        yield 'platform tickets list' => [PlatformVerinoxSupportTicketController::class, 'index', \App\Modules\VerinoxCommerce\Interfaces\Api\V1\Requests\ListPlatformVerinoxSupportTicketsRequest::class];
        yield 'platform ticket reply' => [PlatformVerinoxSupportTicketController::class, 'reply', \App\Modules\VerinoxCommerce\Interfaces\Api\V1\Requests\ReplyPlatformVerinoxSupportTicketRequest::class];
        yield 'platform ticket triage' => [PlatformVerinoxSupportTicketController::class, 'triage', \App\Modules\VerinoxCommerce\Interfaces\Api\V1\Requests\TriagePlatformVerinoxSupportTicketRequest::class];
        yield 'invitation invite' => [VerinoxAccountInvitationController::class, 'invite', \App\Modules\VerinoxCommerce\Interfaces\Api\V1\Requests\InviteVerinoxAccountRequest::class];
        yield 'invitation revoke' => [VerinoxAccountInvitationController::class, 'revoke', \App\Modules\VerinoxCommerce\Interfaces\Api\V1\Requests\RevokeVerinoxAccountInvitationRequest::class];
        yield 'account member removal' => [VerinoxAccountInvitationController::class, 'removeMember', \App\Modules\VerinoxCommerce\Interfaces\Api\V1\Requests\RemoveVerinoxAccountMemberRequest::class];
        yield 'invitation accept' => [VerinoxAccountInvitationController::class, 'accept', \App\Modules\VerinoxCommerce\Interfaces\Api\V1\Requests\AcceptVerinoxAccountInvitationRequest::class];
        yield 'data export' => [VerinoxCustomerDataExportController::class, 'show', \App\Modules\VerinoxCommerce\Interfaces\Api\V1\Requests\ExportVerinoxCustomerDataRequest::class];
        yield 'customer tickets list' => [VerinoxCustomerSupportTicketController::class, 'index', \App\Modules\VerinoxCommerce\Interfaces\Api\V1\Requests\ListVerinoxCustomerSupportTicketsRequest::class];
        yield 'customer ticket store' => [VerinoxCustomerSupportTicketController::class, 'store', \App\Modules\VerinoxCommerce\Interfaces\Api\V1\Requests\StoreVerinoxCustomerSupportTicketRequest::class];
        yield 'customer ticket reply' => [VerinoxCustomerSupportTicketController::class, 'reply', \App\Modules\VerinoxCommerce\Interfaces\Api\V1\Requests\ReplyVerinoxCustomerSupportTicketRequest::class];
    }
}

