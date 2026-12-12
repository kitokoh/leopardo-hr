<?php

declare(strict_types=1);

namespace App\Modules\VerinoxCommerce\Interfaces\Api\V1\Controllers;

use App\Core\Auth\Domain\Models\User;
use App\Http\Controllers\Controller;
use App\Modules\VerinoxCommerce\Domain\Models\VerinoxCustomerAccountMember;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class VerinoxCustomerAccountController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user('user_api');

        $memberships = VerinoxCustomerAccountMember::query()
            ->with('account:id,display_name,legal_name,status,default_currency')
            ->where('user_id', $user->getKey())
            ->where('status', 'active')
            ->whereHas('account', static fn ($query) => $query->where('status', 'active'))
            ->orderBy('customer_account_id')
            ->get();

        return new JsonResponse([
            'data' => $memberships->map(static function (VerinoxCustomerAccountMember $membership): array {
                $account = $membership->account;

                return [
                    'id' => $account->id,
                    'display_name' => $account->display_name,
                    'legal_name' => $account->legal_name,
                    'currency' => $account->default_currency,
                    'role' => $membership->role,
                ];
            })->values(),
        ]);
    }

    public function show(Request $request, string $account): JsonResponse
    {
        /** @var User $user */
        $user = $request->user('user_api');

        $membership = VerinoxCustomerAccountMember::query()
            ->with('account:id,display_name,legal_name,status,default_currency')
            ->where('customer_account_id', $account)
            ->where('user_id', $user->getKey())
            ->where('status', 'active')
            ->whereHas('account', static fn ($query) => $query->where('status', 'active'))
            ->first();

        if (! $membership instanceof VerinoxCustomerAccountMember) {
            // Inconnu, suspendu et non-membre sont indistinguables.
            return new JsonResponse(['message' => 'Not found.'], 404);
        }

        $customerAccount = $membership->account;

        return new JsonResponse([
            'data' => [
                'id' => $customerAccount->id,
                'display_name' => $customerAccount->display_name,
                'legal_name' => $customerAccount->legal_name,
                'currency' => $customerAccount->default_currency,
                'role' => $membership->role,
            ],
        ]);
    }
}
