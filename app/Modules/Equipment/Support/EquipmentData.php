<?php

namespace App\Modules\Equipment\Support;

use App\Models\Household;
use App\Modules\Equipment\Models\EquipmentCheck;
use App\Modules\Equipment\Models\EquipmentItem;
use App\Registries\HouseholdData;

class EquipmentData implements HouseholdData
{
    public function export(Household $household): array
    {
        return [
            'equipment' => EquipmentItem::query()->where('household_id', $household->id)->with('checks.user')->orderBy('id')->get()
                ->map(fn (EquipmentItem $item): array => [
                    'area' => $item->area->value,
                    'name' => $item->name,
                    'available' => $item->available,
                    'quantity' => $item->quantity,
                    'location' => $item->location,
                    'expires_on' => $item->expires_on?->toDateString(),
                    'check_interval_months' => $item->check_interval_months,
                    'note' => $item->note,
                    'checks' => $item->checks->map(fn (EquipmentCheck $check): array => [
                        'at' => $check->checked_at?->toIso8601String(),
                        'person' => $check->user?->name,
                        'result' => $check->result->value,
                        'note' => $check->note,
                    ])->all(),
                ])->all(),
        ];
    }

    public function deleteFiles(Household $household): void
    {
        // Equipment has no files.
    }
}
