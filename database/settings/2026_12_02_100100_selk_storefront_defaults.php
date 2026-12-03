<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Selk storefront defaults (approved design spec): 24 products per listing page (4 columns),
 * Arabic + Hebrew as the public languages (/en stays routable but is not offered in the language switcher).
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->update('store.products_per_page', fn () => 24);
        $this->migrator->update('general.enabled_locales', fn () => ['ar', 'he']);
    }
};
