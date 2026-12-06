<?php

declare(strict_types=1);

namespace App\Modules\Events\Interfaces\Api\V1\Resources;

use App\Modules\Events\Domain\Models\EventVendor;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Representation PRIVEE d'un prestataire (#10289).
 *
 * @mixin EventVendor
 */
final class VendorResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var EventVendor $vendor */
        $vendor = $this->resource;

        return [
            'id' => $vendor->id,
            'name' => $vendor->name,
            'category' => $vendor->category->value,
            'category_label' => $vendor->category->label(),
            'contact_name' => $vendor->contact_name,
            'phone' => $vendor->phone,
            'email' => $vendor->email,
            'amount_minor' => $vendor->amount_minor,
            'currency' => $vendor->currency,
            'status' => $vendor->status->value,
            'status_label' => $vendor->status->label(),
            'commits_budget' => $vendor->status->commitsBudget(),
            'notes' => $vendor->notes,
        ];
    }
}
