<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** Order numbers read "SLK-261203-AB12C"; the prefix is editable in Admin → Settings → Store. */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('store.order_prefix', 'SLK');
    }

    public function down(): void
    {
        $this->migrator->delete('store.order_prefix');
    }
};
