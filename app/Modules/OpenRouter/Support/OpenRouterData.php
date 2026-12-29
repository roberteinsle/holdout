<?php

namespace App\Modules\OpenRouter\Support;

use App\Models\Household;
use App\Models\User;
use App\Modules\OpenRouter\Models\OpenRouterConnection;
use App\Registries\HouseholdData;

/** The connection is personal: the export only names the signed-in person's own, and never the key. */
class OpenRouterData implements HouseholdData
{
    public function export(Household $household): array
    {
        $user = auth()->user();
        $connection = $user instanceof User && $user->household_id === $household->id ? OpenRouterConnection::of($user) : null;

        return [
            'photo_assistant' => $connection === null ? null : [
                'service' => 'OpenRouter',
                'model' => $connection->model,
                'api_key' => 'stored encrypted, not part of this file',
                'consented_at' => $connection->consented_at->toIso8601String(),
            ],
        ];
    }

    public function deleteFiles(Household $household): void
    {
        // No files; the connection is deleted with the account.
    }
}
