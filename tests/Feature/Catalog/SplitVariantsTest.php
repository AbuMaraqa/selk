<?php

use App\Actions\Products\SaveProduct;
use App\Enums\ProductType;
use App\Models\Category;
use App\Models\Product;
use App\Models\Redirect;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** Owner's decision (2026-12-09): every variant becomes its own product (catalog:split-variants). */
function variableWithColours(string $status = 'published'): Product
{
    $colour = makeAttribute('colour', ['أبيض', 'أسود']);
    [$white, $black] = $colour->terms->pluck('id')->all();
    $category = Category::query()->create(['ar' => ['name' => 'شبر']]);

    $product = app(SaveProduct::class)->handle([
        'type' => 'variable',
        'status' => $status,
        'translations' => ['ar' => ['name' => 'شبر 2 سم', 'description' => '<p>وصف</p>']],
        'category_ids' => [$category->id],
        'attributes' => [['attribute_id' => $colour->id, 'term_ids' => [$white, $black], 'used_for_variations' => true]],
        'variants' => [
            ['term_ids' => [$white], 'regular_price' => 1500, 'stock_status' => 'in_stock', 'sku' => 'RIB-W', 'is_default' => true],
            ['term_ids' => [$black], 'regular_price' => 1700, 'stock_status' => 'in_stock', 'sku' => 'RIB-B'],
        ],
    ]);

    foreach ($product->variants as $variant) {
        $variant->addMedia(UploadedFile::fake()->image("v{$variant->id}.jpg", 600, 600))->toMediaCollection('image');
    }

    return $product->fresh();
}

it('turns each variant into its own simple product and keeps the variant row', function () {
    Storage::fake('public');
    $parent = variableWithColours();
    $variantIds = $parent->variants->pluck('id')->all();
    $oldUrl = $parent->pageUrl('ar');

    $this->artisan('catalog:split-variants')->assertSuccessful();

    expect(Product::query()->find($parent->id))->toBeNull()
        ->and(Product::withTrashed()->find($parent->id)->trashed())->toBeTrue();

    $children = Product::query()->with(['variants.terms', 'categories', 'productAttributes.terms'])->orderBy('sort_order')->get();
    expect($children)->toHaveCount(2)
        ->and($children->pluck('name')->all())->toBe(['شبر 2 سم - أبيض', 'شبر 2 سم - أسود']);

    foreach ($children as $i => $child) {
        $variant = $child->variants->sole();
        expect($child->type)->toBe(ProductType::Simple)
            ->and($variant->id)->toBe($variantIds[$i])            // same row: cart/order lines stay valid
            ->and($variant->signature)->toBe('')
            ->and($variant->is_default)->toBeTrue()
            ->and($variant->terms)->toBeEmpty()
            ->and($child->description)->toBe('<p>وصف</p>')
            ->and($child->categories->pluck('name')->all())->toBe(['شبر'])
            ->and($child->getMedia('gallery'))->toHaveCount(1)
            ->and($child->productAttributes->sole()->used_for_variations)->toBeFalse()
            ->and($child->productAttributes->sole()->terms)->toHaveCount(1);
    }
    expect($children[0]->variants->sole()->regular_price)->toBe(1500)
        ->and($children[1]->variants->sole()->sku)->toBe('RIB-B');

    $redirect = Redirect::query()->where('from_path', Redirect::normalizePath(parse_url($oldUrl, PHP_URL_PATH)))->sole();
    expect($redirect->status_code)->toBe(301)
        ->and($redirect->to_path)->toStartWith('/ar/product-category/');

    $this->get($oldUrl)->assertRedirect();
    $this->get($children[0]->pageUrl('ar'))->assertOk();
});

it('leaves draft variable products alone unless asked, and changes nothing on a dry run', function () {
    Storage::fake('public');
    variableWithColours('draft');

    $this->artisan('catalog:split-variants', ['--dry-run' => true])->assertSuccessful();
    $this->artisan('catalog:split-variants')->assertSuccessful();
    expect(Product::query()->where('type', ProductType::Variable)->count())->toBe(1);

    $this->artisan('catalog:split-variants', ['--include-drafts' => true])->assertSuccessful();
    expect(Product::query()->where('type', ProductType::Variable)->count())->toBe(0)
        ->and(Product::query()->where('status', 'draft')->count())->toBe(2);
});
