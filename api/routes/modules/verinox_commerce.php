<?php

declare(strict_types=1);

use App\Modules\VerinoxCommerce\Interfaces\Api\V1\Controllers\PlatformVerinoxCustomerAccountController;
use App\Modules\VerinoxCommerce\Interfaces\Api\V1\Controllers\PlatformVerinoxSupportTicketController;
use App\Modules\VerinoxCommerce\Interfaces\Api\V1\Controllers\VerinoxAccountInvitationController;
use App\Modules\VerinoxCommerce\Interfaces\Api\V1\Controllers\VerinoxAccountMemberController;
use App\Modules\VerinoxCommerce\Interfaces\Api\V1\Controllers\VerinoxCustomerAccountController;
use App\Modules\VerinoxCommerce\Interfaces\Api\V1\Controllers\VerinoxCustomerDataExportController;
use App\Modules\VerinoxCommerce\Interfaces\Api\V1\Controllers\VerinoxCustomerSupportTicketController;
use App\Modules\VerinoxCommerce\Interfaces\Api\V1\Controllers\VerinoxCustomerWorkspaceController;
use App\Modules\VerinoxCommerce\Interfaces\Api\V1\Controllers\VerinoxNotificationPreferenceController;
use Illuminate\Support\Facades\Route;

// User identity is global; customer-account membership is checked independently
// on every request. Deliberately no Leopardo employee `tenant` middleware.
Route::middleware(['throttle:api', 'auth:user_api', 'account.active'])
    ->prefix('verinox/customer-accounts')
    ->group(function (): void {
        Route::get('/', [VerinoxCustomerAccountController::class, 'index']);
        Route::post('/', [VerinoxCustomerAccountController::class, 'store']);
        Route::get('/{account}', [VerinoxCustomerAccountController::class, 'show'])
            ->whereUuid('account');
        Route::get('/{account}/workspace', [VerinoxCustomerWorkspaceController::class, 'show'])
            ->whereUuid('account');
    });

Route::middleware(['throttle:api', 'auth:user_api', 'account.active'])
    ->prefix('verinox/notification-preferences')
    ->group(function (): void {
        Route::get('/', [VerinoxNotificationPreferenceController::class, 'show']);
        Route::patch('/', [VerinoxNotificationPreferenceController::class, 'update']);
    });

Route::middleware(['throttle:api', 'auth:user_api', 'account.active', 'throttle:auth-sensitive'])
    ->post('/verinox/my-data-export', [VerinoxCustomerDataExportController::class, 'show']);

Route::middleware(['throttle:api', 'auth:user_api', 'account.active'])
    ->prefix('verinox/account-invitations')
    ->group(function (): void {
        Route::get('/', [VerinoxAccountInvitationController::class, 'index']);
        Route::post('/{invitation}/accept', [VerinoxAccountInvitationController::class, 'accept'])
            ->whereNumber('invitation')->middleware('throttle:auth-sensitive');
    });

Route::middleware(['throttle:api', 'auth:user_api', 'account.active', 'throttle:auth-sensitive'])
    ->prefix('verinox/customer-accounts/{account}/invitations')
    ->group(function (): void {
        Route::get('/', [VerinoxAccountInvitationController::class, 'outgoing'])->whereUuid('account');
        Route::post('/', [VerinoxAccountInvitationController::class, 'invite'])->whereUuid('account');
        Route::delete('/{invitation}', [VerinoxAccountInvitationController::class, 'revoke'])->whereUuid('account')->whereNumber('invitation');
    });

Route::delete('/verinox/customer-accounts/{account}/members/{member}', [VerinoxAccountMemberController::class, 'removeMember'])
    ->whereUuid('account')->whereNumber('member')
    ->middleware(['throttle:api', 'auth:user_api', 'account.active', 'throttle:auth-sensitive']);

Route::middleware(['throttle:api', 'auth:user_api', 'account.active'])
    ->prefix('verinox/customer-accounts/{account}/support-tickets')
    ->group(function (): void {
        Route::get('/', [VerinoxCustomerSupportTicketController::class, 'index'])->whereUuid('account');
        Route::post('/', [VerinoxCustomerSupportTicketController::class, 'store'])->whereUuid('account');
        Route::get('/{ticket}', [VerinoxCustomerSupportTicketController::class, 'show'])->whereUuid(['account', 'ticket']);
        Route::post('/{ticket}/reply', [VerinoxCustomerSupportTicketController::class, 'reply'])->whereUuid(['account', 'ticket']);
        Route::post('/{ticket}/close', [VerinoxCustomerSupportTicketController::class, 'close'])->whereUuid(['account', 'ticket']);
    });

// Operator directory: separate capability, active MFA/session on the platform
// guard, and an audit record for every successful directory read.
Route::middleware(['auth:super_admin_api', 'platform.mfa', 'throttle:platform-sensitive', 'platform.permission:verinox.accounts.view'])
    ->prefix('platform/verinox/customer-accounts')
    ->group(function (): void {
        Route::get('/', [PlatformVerinoxCustomerAccountController::class, 'index']);
    });

Route::middleware(['auth:super_admin_api', 'platform.mfa', 'throttle:platform-sensitive', 'platform.permission:verinox.accounts.manage'])
    ->prefix('platform/verinox/customer-accounts')
    ->group(function (): void {
        Route::post('/', [PlatformVerinoxCustomerAccountController::class, 'store']);
        Route::patch('/{account}/status', [PlatformVerinoxCustomerAccountController::class, 'updateStatus'])->whereUuid('account');
    });

Route::middleware(['auth:super_admin_api', 'platform.mfa', 'throttle:platform-sensitive', 'platform.permission:verinox.support.manage'])
    ->prefix('platform/verinox/support-tickets')
    ->group(function (): void {
        Route::get('/', [PlatformVerinoxSupportTicketController::class, 'index']);
        Route::get('/{ticket}', [PlatformVerinoxSupportTicketController::class, 'show'])->whereUuid('ticket');
        Route::post('/{ticket}/reply', [PlatformVerinoxSupportTicketController::class, 'reply'])->whereUuid('ticket');
        Route::patch('/{ticket}/triage', [PlatformVerinoxSupportTicketController::class, 'triage'])->whereUuid('ticket');
    });
