<?php

use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\StoreVisit;
use App\Support\Analytics\StoreVisits;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;

// ── D6: malformed UTF-8 input ──────────────────────────────────────────────────────────────────

it('rejects a checkout whose fields are not valid UTF-8 with a validation error, not a 500', function () {
    $product = makeSimpleProduct();
    $this->post(route('storefront.cart.store'), ['variant_id' => $product->defaultVariant->id, 'quantity' => 1]);
    $cp1256 = "\xE3\xCD\xE3\xCF"; // "محمد" in Windows-1256: invalid UTF-8

    $this->withHeaders(['Accept' => 'application/json'])
        ->post(route('storefront.checkout.store'), [...checkoutPayload(), 'customer_name' => $cp1256])
        ->assertStatus(422)
        ->assertJsonValidationErrors('customer_name');

    $this->withHeaders(['Accept' => 'text/html'])
        ->post(route('storefront.checkout.store'), [...checkoutPayload(), 'customer_name' => $cp1256])
        ->assertSessionHasErrors('customer_name');

    expect(Order::query()->count())->toBe(0);
});

// ── D7: brands hidden while there are none ─────────────────────────────────────────────────────

it('hides the brands page and brand sitemaps while no brand has a published product', function () {
    makeSimpleProduct();

    $this->get(route('storefront.brands'))->assertNotFound();
    expect($this->get(route('sitemap.index'))->getContent())->not->toContain('-brands.xml')
        ->and($this->get('/sitemaps/he-pages.xml')->getContent())->not->toContain('/he/brands');

    $brand = Brand::query()->create(['is_active' => true, 'ar' => ['name' => 'ماركة', 'slug' => 'ماركة']]);
    makeSimpleProduct(overrides: ['brand_id' => $brand->id]);
    cache()->flush();

    $this->get(route('storefront.brands'))->assertOk();
    expect($this->get(route('sitemap.index'))->getContent())->toContain('/sitemaps/ar-brands.xml');
});

// ── D8 + T1: analytics page names ──────────────────────────────────────────────────────────────

it('names the about and policy pages in the traffic report', function () {
    foreach (['storefront.about' => '/ar/about', 'storefront.returns' => '/ar/returns', 'storefront.terms' => '/ar/terms', 'storefront.privacy' => '/ar/privacy-policy'] as $route => $path) {
        StoreVisit::query()->create(['url' => 'http://x', 'route_name' => $route, 'browser' => 'Chrome', 'platform' => 'Windows', 'extra_attributes' => [
            'path' => $path, 'visitor_hash' => 'v1', 'session_hash' => 's1', 'device_type' => 'desktop', 'locale' => 'ar', 'channel' => 'Direct',
        ]]);
    }

    $titles = collect(app(StoreVisits::class)->report(7)['pages'])->pluck('title');

    expect($titles)->toContain(__('storefront.about_us'), __('admin.legal_returns'), __('admin.legal_terms'), __('admin.legal_privacy'))
        ->and($titles->filter(fn ($t) => str_starts_with($t, '/')))->toBeEmpty();
});

// ── T1: listing facets carry the category photo ────────────────────────────────────────────────

it('sends each listing category facet with its photo', function () {
    $category = Category::query()->create(['is_active' => true, 'ar' => ['name' => 'أسلاك']]);
    $category->addMedia(UploadedFile::fake()->image('wire.jpg', 600, 600))->toMediaCollection('image');
    makeSimpleProduct(overrides: ['category_ids' => [$category->id]]);

    $this->get(route('storefront.shop'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('facets.categories.0.id', $category->id)
        ->has('facets.categories.0.image.src')
        ->where('facets.categories.0.content_locale', 'ar'));
});

// ── m13: fallback-locale signal ────────────────────────────────────────────────────────────────

it('marks Arabic fallback content on Hebrew pages with content_locale', function () {
    $arabicOnly = makeSimpleProduct(name: 'سلك نحاسي', overrides: ['translations' => ['en' => ['name' => '']]]);
    $hebrew = makeSimpleProduct(name: 'شبر', overrides: ['translations' => ['he' => ['name' => 'סרט']]]);

    $this->useRouteLocale('he')->get('/he/shop')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('products.data', fn ($items) => collect($items)->firstWhere('id', $arabicOnly->id)['content_locale'] === 'ar'
            && collect($items)->firstWhere('id', $hebrew->id)['content_locale'] === 'he'));

    $this->get('/he/product/'.rawurlencode($arabicOnly->translate('ar')->slug))
        ->assertInertia(fn (Assert $page) => $page->where('product.content_locale', 'ar'));
});
