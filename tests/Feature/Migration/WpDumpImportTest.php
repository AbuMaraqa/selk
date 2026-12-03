<?php

use App\Enums\AttributeDisplayType;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\StockStatus;
use App\Jobs\ImportRemoteImage;
use App\Migration\Woo\RemoteImageDownloader;
use App\Migration\Woo\TermName;
use App\Migration\Woo\WpDumpSource;
use App\Models\Attribute;
use App\Models\AttributeTerm;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Database\Seeders\CatalogSeeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\PendingCommand;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\Support\WpDumpFixture;

beforeEach(function () {
    $this->dump = new WpDumpFixture;
});

afterEach(function () {
    $this->dump->cleanup();
});

function importDump(WpDumpFixture $dump, array $options = []): PendingCommand
{
    return test()->artisan('wp:import-dump', ['sqlite' => $dump->sqlite, 'uploads' => $dump->uploads, ...$options]);
}

it('reads the dump in the Store API shape with the extra dump-only fields', function () {
    $source = WpDumpSource::open($this->dump->sqlite);
    $products = collect($source->products())->keyBy('id');

    expect(collect($source->categories())->pluck('slug')->all())->toBe(['floral-wire', 'ribbon']) // empty Uncategorised skipped
        ->and($products->keys()->all())->toBe([309, 405, 337]) // products without a slug last
        ->and($products[405]['prices']['regular_price'])->toBe('800')
        ->and($products[405]['prices']['sale_price'])->toBe('650')
        ->and($products[405]['weight_grams'])->toBe(250)
        ->and($products[405]['images'][0]['src'])->toBe($this->dump->siteUrl.'/wp-content/uploads/2026/11/white.png')
        ->and($products[309]['attributes'][0])->toMatchArray(['name' => 'اللون', 'taxonomy' => null, 'variation' => true])
        ->and(array_column($products[309]['attributes'][0]['values'], 'name'))->toBe(['ابيض', 'اسود', 'موف'])
        ->and($products[309]['variations'])->toHaveCount(3)
        ->and($source->translationCoverage())->toBe(['he' => 5]);
});

it('imports categories, the colour attribute, simple and variable products, drafts, stock and images', function () {
    importDump($this->dump)->assertSuccessful();

    // Categories: Uncategorised skipped, WordPress order kept, image from the local uploads copy, Hebrew from TranslatePress.
    $wire = Category::query()->where('source_id', 54)->with('translations')->sole();
    expect(Category::query()->count())->toBe(2)
        ->and($wire->sort_order)->toBe(2)
        ->and($wire->translate('ar')->slug)->toBe('floral-wire')
        ->and($wire->translate('he', false)?->name)->toBe('חוטי שניל')
        ->and($wire->getMedia('image'))->toHaveCount(1);

    // Global colour attribute with hex swatches; the local "موف" joins it as a new term.
    $color = Attribute::query()->global()->where('code', 'color')->with('terms.translations')->sole();
    expect($color->display_type)->toBe(AttributeDisplayType::Color)
        ->and($color->terms->pluck('code')->all())->toBe(['white', 'black', 'موف'])
        ->and($color->terms->firstWhere('code', 'white')->color_hex)->toBe('#FFFFFF')
        ->and($color->terms->firstWhere('code', 'white')->translate('he', false)?->name)->toBe('לבן')
        ->and(Attribute::query()->count())->toBe(1);

    // Simple product: price in agorot, sale, managed stock, grams, gallery (thumbnail first, no duplicate), featured.
    $simple = Product::query()->where('source_id', 405)->with(['defaultVariant', 'productAttributes.terms', 'translations'])->sole();
    expect($simple->type)->toBe(ProductType::Simple)
        ->and($simple->status)->toBe(ProductStatus::Published)
        ->and($simple->is_featured)->toBeTrue()
        ->and($simple->sort_order)->toBe(3)
        ->and($simple->defaultVariant->sku)->toBe('CHN-WHITE')
        ->and($simple->defaultVariant->regular_price)->toBe(800)
        ->and($simple->defaultVariant->sale_price)->toBe(650)
        ->and($simple->defaultVariant->manage_stock)->toBeTrue()
        ->and($simple->defaultVariant->stock_quantity)->toBe(12)
        ->and($simple->defaultVariant->getAttribute('weight_grams'))->toBe(250)
        ->and($simple->getMedia('gallery')->map(fn ($m) => basename((string) $m->getCustomProperty('source_url')))->all())->toBe(['white.png', 'white-detail.png'])
        ->and($simple->productAttributes->sole()->used_for_variations)->toBeFalse()
        ->and($simple->productAttributes->sole()->terms->pluck('code')->all())->toBe(['white'])
        ->and($simple->translate('he', false)?->name)->toBe('חוטי שניל לבן')
        ->and($simple->translate('he', false)?->description)->toBe('<p>חוט לבן</p>');

    // Variable product: the name is NOT split as bilingual, legacy Arabic slug kept, HTML sanitized,
    // local values matched to the global terms ("ابيض" = "أبيض"), one variant per variation.
    $variable = Product::query()->where('source_id', 309)->with(['variants.terms', 'variants.media', 'translations', 'productAttributes'])->sole();
    $byTerm = $variable->variants->keyBy(fn (ProductVariant $v) => $v->terms->sole()->code);
    expect($variable->type)->toBe(ProductType::Variable)
        ->and($variable->translate('ar')->name)->toBe('شبر 1 سم Just For You')
        ->and($variable->translate('ar')->slug)->toBe('شبر-1-سم-just-for-you')
        ->and($variable->translate('ar')->description)->toBe('<p>شبر ناعم</p>')
        ->and($variable->hasTranslation('en'))->toBeFalse()
        ->and($variable->productAttributes->sole()->used_for_variations)->toBeTrue()
        ->and($byTerm->keys()->sort()->values()->all())->toBe(['black', 'white', 'موف'])
        ->and([$byTerm['white']->regular_price, $byTerm['white']->sale_price, $byTerm['white']->manage_stock, $byTerm['white']->stock_quantity])->toBe([1000, null, true, 100])
        ->and([$byTerm['black']->regular_price, $byTerm['black']->sale_price])->toBe([1000, 900])
        ->and($byTerm['موف']->stock_status)->toBe(StockStatus::OutOfStock)
        ->and($byTerm['white']->getMedia('image'))->toHaveCount(1)
        ->and($variable->variants->where('is_default', true))->toHaveCount(1);

    // A draft "variable" product without variations: hidden, purchasable unit created, slug from its name.
    $draft = Product::query()->where('source_id', 337)->with(['variants', 'translations'])->sole();
    expect($draft->status)->toBe(ProductStatus::Draft)
        ->and($draft->type)->toBe(ProductType::Simple)
        ->and($draft->variants->sole()->stock_status)->toBe(StockStatus::OutOfStock)
        ->and($draft->translate('ar')->slug)->toBe('تب-فلاور');

    $this->get('/ar/product/'.rawurlencode('شبر-1-سم-just-for-you'))->assertOk();
    $this->get('/product/'.rawurlencode('شبر-1-سم-just-for-you').'/')->assertRedirect(url('/ar/product/'.rawurlencode('شبر-1-سم-just-for-you')));
});

it('is idempotent: a second run updates in place', function () {
    importDump($this->dump)->assertSuccessful();
    $counts = fn () => [Product::withTrashed()->count(), ProductVariant::query()->count(), Category::query()->count(), Attribute::query()->count(), AttributeTerm::query()->count(), Media::query()->count()];
    $first = $counts();

    $this->dump->exec("UPDATE wp_postmeta SET meta_value = '12' WHERE post_id = '311' AND meta_key = '_regular_price'");
    importDump($this->dump)->assertSuccessful();

    expect($counts())->toBe($first)
        ->and(ProductVariant::query()->whereHas('terms', fn ($q) => $q->where('code', 'black'))->whereHas('product', fn ($q) => $q->where('source_id', 309))->value('regular_price'))->toBe(1200);
});

it('writes nothing in dry-run mode', function () {
    importDump($this->dump, ['--dry-run' => true])->assertSuccessful();

    expect(Product::withTrashed()->count())->toBe(0)
        ->and(Category::query()->count())->toBe(0)
        ->and(Attribute::query()->count())->toBe(0);
});

it('verifies the import against the dump and reports differences', function () {
    importDump($this->dump)->assertSuccessful();

    $this->artisan('wp:verify-dump', ['sqlite' => $this->dump->sqlite, 'uploads' => $this->dump->uploads])->assertSuccessful();

    ProductVariant::query()->where('sku', 'CHN-WHITE')->update(['regular_price' => 1]);
    $this->artisan('wp:verify-dump', ['sqlite' => $this->dump->sqlite])
        ->expectsOutputToContain('Variant prices (agorot)')
        ->assertFailed();
});

it('round-trips the imported catalog through catalog:export-seed and CatalogSeeder', function () {
    importDump($this->dump)->assertSuccessful();
    $dir = $this->dump->dir.'/snapshot';
    $this->artisan('catalog:export-seed', ['--path' => $dir])->assertSuccessful();

    Product::withTrashed()->get()->each->forceDelete();
    Category::query()->delete();
    Attribute::query()->delete();

    Queue::fake();
    (new CatalogSeeder)->run($dir);

    $variable = Product::query()->where('source_id', 309)->with('variants.terms')->sole();
    expect(Product::query()->count())->toBe(3)
        ->and(ProductVariant::query()->count())->toBe(5)
        ->and($variable->type)->toBe(ProductType::Variable)
        ->and($variable->variants->sum('regular_price'))->toBe(3000)
        ->and(Attribute::query()->where('code', 'color')->sole()->terms()->count())->toBe(3)
        ->and(Product::query()->where('source_id', 337)->sole()->status)->toBe(ProductStatus::Draft);

    Queue::assertPushed(ImportRemoteImage::class, fn (ImportRemoteImage $job) => $job->modelClass === ProductVariant::class
        && $job->sourceUrl === $this->dump->siteUrl.'/wp-content/uploads/2026/11/ribbon-white.png');
    Queue::assertPushed(ImportRemoteImage::class, fn (ImportRemoteImage $job) => $job->modelClass === Category::class);
});

it('reads images only from inside the local uploads folder', function () {
    config(['services.woocommerce.base_url' => $this->dump->siteUrl]);
    File::put($this->dump->dir.'/secret.png', 'x');

    expect(RemoteImageDownloader::readLocal($this->dump->siteUrl.'/wp-content/uploads/2026/11/white.png', $this->dump->uploads))->not->toBe('')
        ->and(fn () => RemoteImageDownloader::readLocal($this->dump->siteUrl.'/wp-content/uploads/../secret.png', $this->dump->uploads))->toThrow(RuntimeException::class)
        ->and(fn () => RemoteImageDownloader::readLocal($this->dump->siteUrl.'/wp-content/uploads/%2e%2e/secret.png', $this->dump->uploads))->toThrow(RuntimeException::class)
        ->and(fn () => RemoteImageDownloader::readLocal($this->dump->siteUrl.'/other/white.png', $this->dump->uploads))->toThrow(RuntimeException::class);
});

it('rejects files that are not SQLite databases', function () {
    File::put($this->dump->dir.'/dump.sql', 'INSERT INTO wp_posts VALUES (1);');

    expect(fn () => WpDumpSource::open($this->dump->dir.'/dump.sql'))->toThrow(InvalidArgumentException::class);
    importDump($this->dump, ['sqlite' => $this->dump->dir.'/dump.sql'])->assertFailed();
});

it('matches hand-typed Arabic colour names to the same term', function () {
    expect(TermName::key('ابيض'))->toBe(TermName::key('أبيض'))
        ->and(TermName::key('بني'))->toBe(TermName::key('بنّي'))
        ->and(TermName::key('وردي فاتح'))->not->toBe(TermName::key('وردي'));
});
