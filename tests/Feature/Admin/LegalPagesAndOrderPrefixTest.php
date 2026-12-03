<?php

use App\Models\Order;
use App\Settings\LegalPagesSettings;
use App\Settings\StoreSettings;
use Inertia\Testing\AssertableInertia as Assert;

function legalPagesPayload(array $overrides = []): array
{
    $page = fn (string $title, string $body) => ['title' => ['ar' => $title, 'he' => ''], 'body' => ['ar' => $body, 'he' => '']];

    return array_replace_recursive(['_method' => 'put', 'pages' => [
        'returns' => $page('سياسة الإرجاع', '<p>إرجاع</p>'),
        'terms' => $page('الشروط', '<p>شروط</p>'),
        'privacy' => $page('الخصوصية', '<p>خصوصية</p>'),
    ]], $overrides);
}

// ── D1: order number prefix ────────────────────────────────────────────────────────────────────

it('numbers web orders with the Selk prefix from the store settings', function () {
    expect(app(StoreSettings::class)->order_prefix)->toBe('SLK')
        ->and(placeWebOrder()->number)->toMatch('/^SLK-\d{6}-[A-Z0-9]{5}$/');
});

it('lets an admin change the order prefix and validates it', function () {
    $this->actingAs(staffUser('admin'));
    $store = ['products_per_page' => 24, 'min_order_total' => '0', 'guest_checkout' => true];

    $this->put(route('admin.settings.update', 'store'), [...$store, 'order_prefix' => 'sl k'])->assertSessionHasErrors('order_prefix');
    $this->put(route('admin.settings.update', 'store'), [...$store, 'order_prefix' => 'POS'])->assertSessionHasErrors('order_prefix');
    $this->put(route('admin.settings.update', 'store'), [...$store, 'order_prefix' => ' selk '])->assertSessionHasNoErrors(); // normalized

    expect(app(StoreSettings::class)->refresh()->order_prefix)->toBe('SELK');
    $this->get(route('admin.settings.edit', 'store'))->assertInertia(fn (Assert $page) => $page->where('values.order_prefix', 'SELK'));

    auth()->logout();
    expect(placeWebOrder()->number)->toStartWith('SELK-')
        ->and(Order::query()->where('number', 'like', 'OV-%')->exists())->toBeFalse();
});

// ── D2: legal pages admin ──────────────────────────────────────────────────────────────────────

it('ships the legal pages without template placeholders, using the published WhatsApp number', function () {
    $pages = app(LegalPagesSettings::class);
    $bodies = collect(['returns', 'terms', 'privacy'])->map(fn ($key) => $pages->{$key}['body']['ar']);

    expect($bodies->filter(fn ($body) => preg_match('/\[[^\]]+\]/u', $body)))->toBeEmpty()
        ->and($bodies->implode(''))->toContain('+972598355419')
        ->and($bodies->implode(''))->not->toContain('ملاحظة لصاحب المتجر');
});

it('lets a content manager edit the legal pages in Arabic and Hebrew, sanitized', function () {
    $this->actingAs(staffUser('content-manager'));

    $this->get(route('admin.settings.edit', 'pages'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Admin/Settings/Edit')
        ->where('group', 'pages')
        ->where('values.locales', ['ar', 'he'])
        ->has('values.pages.returns.title.ar')
        ->where('groups', fn ($groups) => collect($groups)->contains('pages')));

    $this->post(route('admin.settings.update', 'pages'), legalPagesPayload(['pages' => ['terms' => [
        'title' => ['he' => 'תנאים'],
        'body' => ['ar' => '<h2>عنوان</h2><p onclick="x()">نص <a href="javascript:alert(1)">رابط</a></p><script>alert(1)</script>', 'he' => '<p>טקסט</p>'],
    ]]]))->assertSessionHasNoErrors();

    $terms = app(LegalPagesSettings::class)->refresh()->terms;
    expect($terms['title'])->toBe(['ar' => 'الشروط', 'he' => 'תנאים'])
        ->and($terms['body']['ar'])->toBe('<h2>عنوان</h2><p>نص <a rel="noopener nofollow">رابط</a></p>')
        ->and($terms['body']['he'])->toBe('<p>טקסט</p>')
        ->and($terms['updated_at'])->toBe(now()->toDateString());

    $this->useRouteLocale('he')->get('/he/terms')->assertInertia(fn (Assert $page) => $page
        ->component('Storefront/Pages/Show', false)
        ->where('page.title', 'תנאים')
        ->where('page.body', '<p>טקסט</p>'));
});

it('requires an Arabic title for every legal page', function () {
    $this->actingAs(staffUser('admin'));

    $this->post(route('admin.settings.update', 'pages'), legalPagesPayload(['pages' => ['privacy' => ['title' => ['ar' => '']]]]))
        ->assertSessionHasErrors('pages.privacy.title.ar');
});

it('keeps the legal pages behind the settings.pages permission', function () {
    $this->actingAs(staffUser('order-manager'));

    $this->get(route('admin.settings.edit', 'pages'))->assertForbidden();
    $this->post(route('admin.settings.update', 'pages'), legalPagesPayload())->assertForbidden();
});
