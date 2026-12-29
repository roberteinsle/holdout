<?php

namespace App\Registries;

/**
 * A module that can read photos registers here; the forms and the profile page
 * ask the registry and never a module directly. The first one registered is used.
 */
class PhotoReaderRegistry
{
    /** @var array<string, PhotoReader> module => reader */
    private array $readers = [];

    public function register(string $module, PhotoReader $reader): void
    {
        $this->readers[$module] = $reader;
    }

    public function reader(): ?PhotoReader
    {
        return array_values($this->readers)[0] ?? null;
    }
}
