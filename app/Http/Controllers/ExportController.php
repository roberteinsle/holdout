<?php

namespace App\Http\Controllers;

use App\Models\Invitation;
use App\Models\Member;
use App\Models\User;
use App\Registries\HouseholdDataRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Everything Holdout stores about the signed-in person and their household, as a JSON file. */
class ExportController extends Controller
{
    public function __invoke(Request $request, HouseholdDataRegistry $registry): JsonResponse
    {
        $user = $request->user();
        $household = $user->household;

        $data = [
            'exported_at' => now()->toIso8601String(),
            'account' => [
                'name' => $user->name,
                'email' => $user->email,
                'language' => $user->locale,
                'created_at' => $user->created_at?->toIso8601String(),
                'passkeys' => $user->passkeys()->get()->map(fn ($passkey): array => [
                    'name' => $passkey->name,
                    'created_at' => $passkey->created_at?->toIso8601String(),
                    'last_used_at' => $passkey->last_used_at?->toIso8601String(),
                ])->all(),
                'authenticator_app' => $user->hasTotpEnabled(),
            ],
            'household' => [
                'name' => $household->name,
                'target_days' => $household->target_days,
                'eat_soon_days' => $household->eat_soon_days,
                'size' => $household->members->mapWithKeys(fn (Member $member): array => [$member->type->value => $member->count])->all(),
                'people' => $household->users()->orderBy('id')->get()
                    ->map(fn (User $person): array => ['name' => $person->name, 'email' => $person->email, 'role' => $person->role->value])->all(),
                // Only owners see invitations in the app.
                'invitations' => $user->isOwner()
                    ? $household->invitations()->get()->map(fn (Invitation $invitation): array => [
                        'name' => $invitation->name,
                        'email' => $invitation->email,
                        'expires_at' => $invitation->expires_at->toIso8601String(),
                    ])->all()
                    : [],
            ],
        ];

        foreach ($registry->all() as $module) {
            $data += $module->export($household);
        }

        return response()->json($data, options: JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            ->withHeaders([
                'Content-Disposition' => 'attachment; filename="holdout-'.now()->toDateString().'.json"',
                'Cache-Control' => 'no-store, private',
            ]);
    }
}
