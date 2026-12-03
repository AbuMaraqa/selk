<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Store locations (with map) and labelled phone numbers. They replace the single `address` and the
 * unlabelled `extra_phones`; all of it is editable in Admin → Settings → Contact.
 * Selk publishes one number (WhatsApp, for orders and custom designs) and no shop address, so no location ships.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('contact.phone_lines', [
            ['number' => '+972598355419', 'label' => [
                'ar' => 'واتساب: الطلبات والتصاميم الخاصة',
                'en' => 'WhatsApp: orders and custom designs',
                'he' => 'וואטסאפ: הזמנות ועיצובים אישיים',
            ]],
        ]);

        $this->migrator->add('contact.locations', []);

        $this->migrator->delete('contact.extra_phones');
        $this->migrator->delete('contact.address');
    }
};
