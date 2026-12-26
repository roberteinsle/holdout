<?php

namespace App\Registries;

use App\Models\Household;

/**
 * What a module stores for a household: for the data export, and to clean up
 * what the database cannot delete by itself (files) when a household is deleted.
 */
interface HouseholdData
{
    /** @return array<string, mixed> plain values by name, e.g. ['products' => [...]] */
    public function export(Household $household): array;

    /** Called before the household is deleted; database rows go with it (cascade). */
    public function deleteFiles(Household $household): void;
}
