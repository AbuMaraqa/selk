<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        // Name and tagline from the Selk WordPress site (blogname / blogdescription); the Hebrew name is the
        // spelling the site uses in its Hebrew WhatsApp message. en/he taglines are translations for the owner to review.
        $this->migrator->add('general.site_name', ['ar' => 'سلك', 'en' => 'Selk', 'he' => 'סלק']);
        $this->migrator->add('general.tagline', [
            'ar' => 'تحف فنية منسوجة يدوياً بالأسلاك',
            'en' => 'Handmade wire art',
            'he' => 'יצירות אמנות בעבודת יד מחוטי מתכת',
        ]);
        $this->migrator->add('general.logo_path', null);
        $this->migrator->add('general.favicon_path', null);
        $this->migrator->add('general.default_locale', 'ar');
        $this->migrator->add('general.enabled_locales', ['ar', 'en', 'he']);

        $this->migrator->add('contact.phone', null);
        $this->migrator->add('contact.whatsapp', null);
        $this->migrator->add('contact.email', null);
        $this->migrator->add('contact.address', ['ar' => '', 'en' => '', 'he' => '']);
        $this->migrator->add('contact.social_links', ['facebook' => null, 'instagram' => null, 'tiktok' => null]);

        $this->migrator->add('store.currency', 'ILS');
        $this->migrator->add('store.products_per_page', 24);
        $this->migrator->add('store.show_out_of_stock', true);
        $this->migrator->add('store.min_order_total', 0);
        $this->migrator->add('store.shipping_fee', 0);
        $this->migrator->add('store.guest_checkout', true);

        $this->migrator->add('seo.home_title', [
            'ar' => 'سلك | تحف فنية منسوجة يدوياً بالأسلاك',
            'en' => 'Selk | Handmade wire art',
            'he' => 'סלק | יצירות אמנות בעבודת יד מחוטי מתכת',
        ]);
        $this->migrator->add('seo.home_description', [
            'ar' => 'سلك: تحف فنية تُشكَّل يدوياً بالأسلاك وتصاميم حسب الطلب، ومستلزمات تشكيل الورود من أسلاك وبرية وشبر وأدوات مساعدة.',
            'en' => 'Selk: wire art shaped by hand, custom designs, and flower-making supplies: chenille wire, ribbons and tools.',
            'he' => 'סלק: יצירות מחוטי מתכת בעבודת יד, עיצובים בהזמנה אישית וציוד להכנת פרחים: חוטי שניל, סרטים וכלים.',
        ]);
        $this->migrator->add('seo.og_image_path', null);
        $this->migrator->add('seo.allow_indexing', true);
    }
};
