<?php

declare(strict_types=1);

namespace App\Modules\VerinoxCommerce\Interfaces\Api\V1\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\VerinoxCommerce\Application\Contracts\VerinoxCustomerWorkspaceReader;
use App\Modules\VerinoxCommerce\Domain\Enums\VerinoxCustomerAccountRole;
use App\Modules\VerinoxCommerce\Domain\Models\VerinoxCustomerAccountMember;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

final class VerinoxCustomerWorkspaceController extends Controller
{
    public function show(Request $request, string $account, VerinoxCustomerWorkspaceReader $workspace): JsonResponse
    {
        $userId = $request->user('user_api')?->getAuthIdentifier();
        $hasAccess = $userId !== null && VerinoxCustomerAccountMember::query()
            ->where('customer_account_id', $account)
            ->where('user_id', $userId)
            ->where('role', VerinoxCustomerAccountRole::Owner->value)
            ->where('status', 'active')
            ->whereHas('account', static fn ($query) => $query->where('status', 'active'))
            ->exists();

        if (! $hasAccess) {
            return new JsonResponse(['message' => 'Not found.'], 404);
        }

        try {
            return new JsonResponse(['data' => $workspace->read($account)], 200);
        } catch (Throwable $exception) {
            Log::warning('verinox.customer_workspace.read_failed', [
                'customer_account_id' => $account,
                'exception' => $exception::class,
            ]);

            return new JsonResponse([
                'error' => [
                    'code' => 'VERINOX_WORKSPACE_UNAVAILABLE',
                    'message' => 'The customer workspace data is temporarily unavailable.',
                ],
            ], 503);
        }
    }
}
