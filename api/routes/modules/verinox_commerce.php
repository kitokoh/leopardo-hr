<?php

declare(strict_types=1);

use App\Modules\VerinoxCommerce\Interfaces\Api\V1\Controllers\VerinoxCustomerAccountController;
use Illuminate\Support\Facades\Route;

// User identity is global; customer-account membership is checked independently
// on every request. Deliberately no Leopardo employee `tenant` middleware.
Route::middleware(['throttle:api', 'auth:user_api', 'account.active'])
    ->prefix('verinox/customer-accounts')
    ->group(function (): void {
        Route::get('/', [VerinoxCustomerAccountController::class, 'index']);
        Route::get('/{account}', [VerinoxCustomerAccountController::class, 'show'])
            ->whereUuid('account');
    });
