<?php

namespace App\Registries;

/** Modules that store data for a household register here; the export and the deletion read it. */
class HouseholdDataRegistry
{
    /** @var array<string, HouseholdData> */
    private array $modules = [];

    public function register(string $module, HouseholdData $data): void
    {
        $this->modules[$module] = $data;
    }

    /** @return array<string, HouseholdData> */
    public function all(): array
    {
        return $this->modules;
    }
}
