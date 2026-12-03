<?php

namespace App\Support;

use Astrotomic\Translatable\Contracts\Translatable;
use Illuminate\Database\Eloquent\Model;

/**
 * The language a translatable record's text is actually shown in for the current locale. On /he a
 * product without a Hebrew translation shows its Arabic text (fallback chain he → en → ar); resources
 * send this as `content_locale` so the storefront can mark that text with lang="ar" (screen readers, fonts).
 */
final class ContentLocale
{
    public static function of(Model $model, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        if (! $model instanceof Translatable) {
            return $locale;
        }

        return (string) ($model->getTranslation($locale, true)?->getAttribute('locale') ?? $locale);
    }
}
