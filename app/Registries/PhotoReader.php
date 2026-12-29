<?php

namespace App\Registries;

use App\Models\User;

/**
 * Reads product details from photos of a package, on the person's own account
 * with an AI service. Without such an account everything is typed by hand.
 */
interface PhotoReader
{
    /** Name of the service the photos are sent to, for the person to read. */
    public function service(): string;

    /** Whether this person has connected their own account. */
    public function isReadyFor(User $user): bool;

    /** The page where a person connects their account, or changes and removes it. */
    public function setupUrl(): string;

    /**
     * @param  list<string>  $jpegs  the photos as JPEG data
     *
     * @throws PhotoReadingFailed
     */
    public function read(User $user, array $jpegs): PhotoReading;
}
