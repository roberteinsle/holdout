<?php

namespace App\Actions;

use App\Models\Household;
use App\Models\User;
use App\Registries\HouseholdDataRegistry;
use Illuminate\Support\Facades\DB;

/** Delete a household with everything in it: supply, history, photos, invitations and all accounts. */
class DeleteHousehold
{
    public function __construct(private HouseholdDataRegistry $data) {}

    public function __invoke(Household $household): void
    {
        DB::transaction(function () use ($household): void {
            foreach ($this->data->all() as $module) {
                $module->deleteFiles($household);
            }

            // One by one: the model also ends the person's sessions.
            $household->users()->get()->each(fn (User $user) => $user->delete());
            $household->delete();
        });
    }
}
