<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Contact details of the Selk WordPress site. Its only published contact channel is the WhatsApp number
 * (wp_options.selk_whatsapp_number, behind every "تواصل معنا" button). The site lists no public e-mail,
 * address or social accounts (its footer icons pointed at the bare facebook.com / instagram.com / x.com).
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->update('contact.phone', fn () => '+972598355419');
        $this->migrator->update('contact.whatsapp', fn () => '972598355419');

        if (! $this->migrator->exists('contact.extra_phones')) {
            $this->migrator->add('contact.extra_phones', []);
        }

        $this->migrator->update('contact.social_links', fn () => [
            'facebook' => null,
            'instagram' => null,
            'snapchat' => null,
            'tiktok' => null,
            'telegram' => null,
        ]);
    }
};
