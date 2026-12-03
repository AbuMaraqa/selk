<?php

use App\Jobs\ImportRemoteImage;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingMethod;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\ShippingMethodSeeder;
use Illuminate\Support\Facades\Queue;

it('seeds the full catalog with attributes, variants, prices and slugs from the snapshot, idempotently', function () {
    Queue::fake();
    $snapshot = collect(json_decode(file_get_contents(database_path('data/catalog/products.json')), true));

    $this->seed(CatalogSeeder::class);
    $this->seed(CatalogSeeder::class); // re-run: updates, no duplicates

    expect(Product::query()->count())->toBe($snapshot->count())
        ->and(ProductVariant::query()->count())->toBe($snapshot->sum(fn ($p) => count($p['variants'])))
        ->and(Category::query()->count())->toBe(count(json_decode(file_get_contents(database_path('data/catalog/categories.json')), true)));

    // A variable product: one variant per colour, prices in agorot, the legacy Arabic slug.
    $sample = $snapshot->first(fn ($p) => $p['type'] === 'variable' && $p['status'] === 'published');
    $product = Product::query()->where('source_id', $sample['source_id'])->with(['translations', 'variants.terms'])->sole();

    expect($product->variants)->toHaveCount(count($sample['variants']))
        ->and($product->variants->pluck('regular_price')->sort()->values()->all())
        ->toBe(collect($sample['variants'])->pluck('regular_price')->sort()->values()->all())
        ->and($product->translate('ar')->getAttribute('slug'))->toBe($sample['translations']['ar']['slug'])
        ->and($product->variants->every(fn ($v) => $v->terms->count() === 1))->toBeTrue()
        ->and($product->categories()->count())->toBe(count($sample['categories']));

    Queue::assertPushed(ImportRemoteImage::class);
});

it('seeds the delivery regions and store pickup without overwriting edited prices', function () {
    $westBank = ShippingMethod::query()->where('code', 'west_bank')->sole();
    $westBank->update(['cost' => 3000]);

    $this->seed(ShippingMethodSeeder::class);

    expect(ShippingMethod::query()->whereIn('code', ['inside', 'west_bank', 'jerusalem', 'pickup'])->count())->toBe(4)
        ->and($westBank->fresh()->cost)->toBe(3000);
});
