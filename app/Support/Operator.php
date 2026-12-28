<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Who runs this installation, for the legal notice, the terms of use and the privacy policy. Edited in the
 * admin area; until something is saved there, the details come from the environment.
 * Never from the code.
 */
class Operator
{
    /** Without these, the legal pages would be incomplete, so registration stays closed. */
    public const REQUIRED = ['name', 'address', 'email', 'hosting', 'mail_provider'];

    private const SETTING = 'operator';

    /** Container key of what is saved in the admin area. */
    public const SAVED = 'operator.saved';

    public static function isComplete(): bool
    {
        foreach (self::REQUIRED as $key) {
            if (self::get($key) === null) {
                return false;
            }
        }

        return true;
    }

    public static function get(string $key): ?string
    {
        $value = self::all()[$key] ?? null;

        return blank($value) ? null : (string) $value;
    }

    /** @return array<string, mixed> */
    public static function all(): array
    {
        return self::saved() ?? [
            ...config('holdout.operator'),
            'backup_days' => config('holdout.backup_days'),
        ];
    }

    /** @param array<string, mixed> $details replaces everything, including the values from the environment */
    public static function save(array $details): void
    {
        DB::table('settings')->updateOrInsert(
            ['key' => self::SETTING],
            ['value' => json_encode($details, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)],
        );
        app()->forgetInstance(self::SAVED);
    }

    /** @return list<string> the lines of the address (in the environment: "Street 1|12345 Town") */
    public static function addressLines(): array
    {
        return self::lines('address');
    }

    /** A provider's name and address on one line, however it was entered. */
    public static function provider(string $key): string
    {
        return implode(', ', array_map(fn (string $line): string => rtrim($line, ','), self::lines($key)));
    }

    /** @return list<string> */
    private static function lines(string $key): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/[|\r\n]+/', (string) self::get($key)))));
    }

    /**
     * The operator's own text before ("intro") or after ("extra") a legal page. If it exists in one
     * language only, everyone sees that one: better than hiding it.
     */
    public static function text(string $page, string $position): ?HtmlString
    {
        $languages = app()->getLocale() === 'de' ? ['de', 'en'] : ['en', 'de'];

        foreach ($languages as $language) {
            $text = self::get("{$page}_{$position}_{$language}");

            if ($text !== null) {
                $html = Str::markdown($text, ['html_input' => 'escape', 'allow_unsafe_links' => false]);

                return new HtmlString("<div lang=\"{$language}\">{$html}</div>");
            }
        }

        return null;
    }

    /** @return ?array<string, mixed> read once per request: the footer needs it on every page */
    private static function saved(): ?array
    {
        return app(self::SAVED)->details;
    }

    /** Registered per request in the AppServiceProvider. */
    public static function load(): object
    {
        $value = DB::table('settings')->where('key', self::SETTING)->value('value');

        return (object) ['details' => $value === null ? null : json_decode($value, true)];
    }
}
