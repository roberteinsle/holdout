<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Names of people and households appear in emails to others. Without this rule,
 * anyone could use the invitation to send links to strangers.
 */
class PlainName implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // Slashes, @ and anything that mail programs turn into a link (example.com).
        if (is_string($value) && preg_match('#[/\\\\@<>\[\]]|\bwww\.|[\p{L}\d-]\.[a-z]{2,}(?![\p{L}.])#u', $value) === 1) {
            $fail(__('Please enter a name without links or email addresses.'));
        }
    }
}
