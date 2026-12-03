<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('home.hero_image', []);
        // Hero title from the Selk WordPress homepage (Elementor page "Home"); en/he are translations for the owner to review.
        $this->migrator->add('home.hero_title', [
            'ar' => 'تحف فنية منسوجة يدوياً بالأسلاك لتعكس ذوقك الفريد',
            'en' => 'Handmade wire art that reflects your unique taste',
            'he' => 'יצירות אמנות מחוטי מתכת בעבודת יד, שמשקפות את הטעם הייחודי שלך',
        ]);
        // His homepage has no subtitle under the hero title.
        $this->migrator->add('home.hero_subtitle', ['ar' => '', 'en' => '', 'he' => '']);
        $this->migrator->add('home.brand_logos', []);
        $this->migrator->add('home.spotlight_images', []);
        // Category spotlight: not used by the Selk homepage (the custom-order band is UI copy).
        $this->migrator->add('home.spotlight_title', ['ar' => '', 'en' => '', 'he' => '']);
        $this->migrator->add('home.spotlight_text', ['ar' => '', 'en' => '', 'he' => '']);
        $this->migrator->add('home.spotlight_category_id', null);
    }
};
