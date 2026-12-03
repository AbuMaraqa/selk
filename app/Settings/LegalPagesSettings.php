<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Returns / terms / privacy pages. Each page: ['title' => [locale => text], 'body' => [locale => HTML],
 * 'updated_at' => 'Y-m-d' or null]. Missing locales fall back he → en → ar. Bodies are sanitized on output.
 * Plain comments on purpose: laravel-settings derives casts from @var generics.
 */
class LegalPagesSettings extends Settings
{
    // title, body, updated_at
    public array $returns;

    // title, body, updated_at
    public array $terms;

    // title, body, updated_at
    public array $privacy;

    public static function group(): string
    {
        return 'pages';
    }

    /** @return array{title: string, body: ?string, updated_at: ?string} */
    public function page(string $key, string $locale): array
    {
        $page = $this->{$key};

        return [
            'title' => (string) self::localized((array) ($page['title'] ?? []), $locale),
            'body' => self::localized((array) ($page['body'] ?? []), $locale),
            'updated_at' => $page['updated_at'] ?? null,
        ];
    }

    private static function localized(array $values, string $locale): ?string
    {
        foreach (array_unique([$locale, ...((array) config("translatable.fallback_chain.{$locale}") ?: []), 'en', 'ar']) as $code) {
            if (filled($values[$code] ?? null)) {
                return (string) $values[$code];
            }
        }

        return null;
    }
}
