<?php

use App\Settings\GeneralSettings;
use App\Settings\LegalPagesSettings;
use App\Settings\StoreSettings;
use Inertia\Testing\AssertableInertia as Assert;

it('serves the policy pages at the WordPress addresses with sanitized bodies', function (string $path, string $title) {
    $this->get("/ar/{$path}")->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Storefront/Pages/Show', false) // the Vue page is built by the frontend step
        ->where('page.title', $title)
        ->where('page.updated_at', '2026-09-05')
        ->where('page.body', fn (string $body) => str_contains($body, '<h2>') && ! str_contains($body, 'ملاحظة لصاحب المتجر') && ! str_contains($body, 'style=')));
})->with([
    ['returns', 'سياسة الإرجاع والاستبدال'],
    ['terms', 'الشروط والأحكام'],
    ['privacy-policy', 'سياسة الخصوصية'],
]);

it('falls back to the Arabic policy text on the Hebrew pages and strips unsafe HTML', function () {
    $pages = app(LegalPagesSettings::class);
    $pages->terms = ['title' => ['ar' => 'الشروط'], 'body' => ['ar' => '<p>نص</p><script>alert(1)</script>'], 'updated_at' => null];
    $pages->save();

    $this->useRouteLocale('he')->get('/he/terms')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Storefront/Pages/Show', false)
        ->where('page.title', 'الشروط')
        ->where('page.body', '<p>نص</p>'));
});

it('offers Arabic and Hebrew in the language switcher while /en stays reachable', function () {
    expect(app(GeneralSettings::class)->enabled_locales)->toBe(['ar', 'he']);

    $this->get('/ar')->assertInertia(fn (Assert $page) => $page
        ->where('locale.available', fn ($locales) => collect($locales)->pluck('code')->all() === ['ar', 'he']));

    $this->useRouteLocale('en')->get('/en')->assertOk();
});

it('ships the Selk store identity and listing size', function () {
    $general = app(GeneralSettings::class);

    expect($general->site_name['ar'])->toBe('سلك')
        ->and($general->tagline['ar'])->toBe('تحف فنية منسوجة يدوياً بالأسلاك')
        ->and(app(StoreSettings::class)->products_per_page)->toBe(24);
});
