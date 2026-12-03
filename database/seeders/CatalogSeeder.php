<?php

namespace Database\Seeders;

use App\Actions\Products\SyncProductVariants;
use App\Enums\AttributeDisplayType;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Jobs\ImportRemoteImage;
use App\Models\Attribute;
use App\Models\AttributeTerm;
use App\Models\BrandTranslation;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\RichText;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Loads the catalog snapshot in database/data/catalog (written by `php artisan catalog:export-seed`):
 * global attributes and terms, categories, products with their attributes and variants, ar/en/he texts,
 * prices (minor units) and stock. Idempotent — keyed by the WooCommerce source id (attributes/terms by code),
 * so re-running updates instead of duplicating. Images are queued from their original URLs only for
 * records that have none yet (run the queue worker; WOO_UPLOADS_PATH reads them from a local uploads copy).
 */
class CatalogSeeder extends Seeder
{
    /** @var array<string, array{id: int, terms: array<string, int>}> attribute code => id + term code => id */
    private array $attributes = [];

    public function run(?string $path = null): void
    {
        // Bulk import: thousands of rows would bury the human audit trail.
        activity()->withoutLogging(fn () => $this->seedSnapshot($path ?? database_path('data/catalog')));
    }

    private function seedSnapshot(string $dir): void
    {
        if (! File::exists("{$dir}/products.json")) {
            $this->command?->warn('No catalog snapshot found — run `php artisan catalog:export-seed` first.');

            return;
        }

        $attributes = File::exists("{$dir}/attributes.json") ? json_decode(File::get("{$dir}/attributes.json"), true, flags: JSON_THROW_ON_ERROR) : [];
        $categories = json_decode(File::get("{$dir}/categories.json"), true, flags: JSON_THROW_ON_ERROR);
        $products = json_decode(File::get("{$dir}/products.json"), true, flags: JSON_THROW_ON_ERROR);

        DB::transaction(fn () => $this->seedAttributes($attributes));
        [$categoryIds, $queuedImages] = DB::transaction(fn () => $this->seedCategories($categories));
        $brandIds = BrandTranslation::query()->where('locale', 'en')->pluck('brand_id', 'slug')->all();

        foreach (array_chunk($products, 100) as $chunk) {
            DB::transaction(function () use ($chunk, $categoryIds, $brandIds, &$queuedImages): void {
                foreach ($chunk as $row) {
                    $queuedImages += $this->seedProduct($row, $categoryIds, $brandIds);
                }
            });
        }

        $this->command?->info(sprintf('Catalog: %d attributes, %d categories, %d products seeded; %d images queued.', count($attributes), count($categories), count($products), $queuedImages));
    }

    /** @param list<array<string, mixed>> $rows */
    private function seedAttributes(array $rows): void
    {
        foreach ($rows as $row) {
            $attribute = Attribute::query()->whereNull('product_id')->firstOrNew(['code' => $row['code']]);
            $attribute->fill(['display_type' => AttributeDisplayType::from($row['display_type']), 'sort_order' => $row['sort_order']]);
            $this->applyTranslations($attribute, $row['translations']);
            $attribute->save();

            $terms = [];
            foreach ($row['terms'] as $termRow) {
                $term = AttributeTerm::query()->firstOrNew(['attribute_id' => $attribute->id, 'code' => $termRow['code']]);
                $term->fill(['color_hex' => $termRow['color_hex'], 'sort_order' => $termRow['sort_order']]);
                $this->applyTranslations($term, $termRow['translations']);
                $term->save();
                $terms[$termRow['code']] = $term->id;
            }

            $this->attributes[$row['code']] = ['id' => $attribute->id, 'terms' => $terms];
        }
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return array{0: array<int, int>, 1: int} source id => local id, images queued
     */
    private function seedCategories(array $rows): array
    {
        $ids = [];
        $queued = 0;
        // Parents first.
        usort($rows, fn ($a, $b) => ($a['parent_source_id'] !== null) <=> ($b['parent_source_id'] !== null));

        foreach ($rows as $row) {
            $category = Category::query()->firstOrNew(['source_id' => $row['source_id']]);
            $category->fill([
                'parent_id' => $row['parent_source_id'] ? ($ids[$row['parent_source_id']] ?? null) : null,
                'sort_order' => $row['sort_order'],
                'is_active' => $row['is_active'],
            ]);
            $this->applyTranslations($category, $row['translations']);
            $category->save();
            $ids[$row['source_id']] = $category->id;

            if (($row['image'] ?? null) && $category->getMedia('image')->isEmpty()) {
                ImportRemoteImage::dispatch(Category::class, $category->id, $row['image'], 'image')->afterCommit();
                $queued++;
            }
        }

        return [$ids, $queued];
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<int, int>  $categoryIds
     * @param  array<string, int>  $brandIds
     * @return int images queued
     */
    private function seedProduct(array $row, array $categoryIds, array $brandIds): int
    {
        $variants = $row['variants'] ?? [self::legacyVariant($row)];
        $type = ProductType::from($row['type'] ?? ProductType::Simple->value);

        $product = Product::withTrashed()->firstOrNew(['source_id' => $row['source_id']]);
        $status = ProductStatus::from($row['status']);
        $product->fill([
            'type' => $type,
            'status' => $status,
            'is_featured' => $row['is_featured'],
            'sort_order' => $row['sort_order'],
            'brand_id' => $row['brand'] ? ($brandIds[$row['brand']] ?? $product->brand_id) : $product->brand_id,
            'published_at' => $status === ProductStatus::Published ? ($product->published_at ?? now()) : $product->published_at,
        ]);
        $this->applyTranslations($product, $row['translations']);
        $product->save();
        if ($product->trashed()) {
            $product->restore();
        }

        $product->categories()->sync(collect($row['categories'])
            ->map(fn ($sourceId) => $categoryIds[$sourceId] ?? null)->filter()->values()
            ->mapWithKeys(fn ($id, $i) => [$id => ['is_primary' => $i === 0]])->all());

        $this->syncAttributes($product, $row['attributes'] ?? []);

        app(SyncProductVariants::class)->handle($product, array_map(fn (array $v) => [
            'term_ids' => collect($v['terms'] ?? [])->map(fn ($term, $code) => $this->attributes[$code]['terms'][$term] ?? 0)->values()->all(),
            // A SKU/barcode already owned by another product (e.g. created by hand) is left out rather than failing the seed.
            'sku' => $this->freeValue('sku', $v['sku'] ?? null, $product),
            'barcode' => $this->freeValue('barcode', $v['barcode'] ?? null, $product),
            'regular_price' => (int) $v['regular_price'],
            'sale_price' => $v['sale_price'] !== null ? (int) $v['sale_price'] : null,
            'sale_starts_at' => $v['sale_starts_at'] ?? null,
            'sale_ends_at' => $v['sale_ends_at'] ?? null,
            'stock_status' => $v['stock_status'] ?? 'in_stock',
            'manage_stock' => $v['manage_stock'],
            'stock_quantity' => $v['stock_quantity'],
            'weight_grams' => $v['weight_grams'] ?? null,
            'is_active' => $v['is_active'] ?? true,
            'is_default' => $v['is_default'] ?? true,
        ], $variants));

        return $this->queueImages($product, $row, $variants);
    }

    /** @param list<array<string, mixed>> $rows */
    private function syncAttributes(Product $product, array $rows): void
    {
        $keep = [];
        foreach (array_values($rows) as $index => $row) {
            $attribute = $this->attributes[$row['attribute']] ?? null;
            if ($attribute === null) {
                continue;
            }

            $productAttribute = $product->productAttributes()->updateOrCreate(
                ['attribute_id' => $attribute['id']],
                ['used_for_variations' => $row['used_for_variations'], 'is_visible' => $row['is_visible'], 'sort_order' => $index],
            );
            $productAttribute->terms()->sync(collect($row['terms'])->map(fn ($code) => $attribute['terms'][$code] ?? null)->filter()->values()->all());
            $keep[] = $productAttribute->id;
        }

        $product->productAttributes()->whereNotIn('id', $keep)->delete();
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  list<array<string, mixed>>  $variants
     */
    private function queueImages(Product $product, array $row, array $variants): int
    {
        $queued = 0;

        if (! $product->media()->where('collection_name', 'gallery')->exists()) {
            foreach ($row['images'] as $position => $url) {
                ImportRemoteImage::dispatch(Product::class, $product->id, $url, 'gallery', $position)->afterCommit();
                $queued++;
            }
        }

        $local = $product->variants()->with(['terms.attribute', 'media'])->get()
            ->keyBy(fn (ProductVariant $v) => $v->terms->mapWithKeys(fn ($t) => [$t->attribute->code => $t->code])->sortKeys()->toJson());
        foreach ($variants as $v) {
            $variant = $local->get(collect($v['terms'] ?? [])->sortKeys()->toJson());
            if (($v['image'] ?? null) && $variant && $variant->getMedia('image')->isEmpty()) {
                ImportRemoteImage::dispatch(ProductVariant::class, $variant->id, $v['image'], 'image')->afterCommit();
                $queued++;
            }
        }

        return $queued;
    }

    /** The value when no other product's variant holds it, else null. */
    private function freeValue(string $column, ?string $value, Product $product): ?string
    {
        return $value && ProductVariant::query()->where($column, $value)->where('product_id', '!=', $product->id)->doesntExist() ? $value : null;
    }

    /**
     * Snapshots written before variants were exported kept the default variant's fields on the product.
     *
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private static function legacyVariant(array $row): array
    {
        return [
            'terms' => [], 'sku' => $row['sku'] ?? null, 'barcode' => $row['barcode'] ?? null,
            'regular_price' => $row['regular_price'], 'sale_price' => $row['sale_price'] ?? null,
            'stock_status' => $row['stock_status'] ?? 'in_stock', 'manage_stock' => $row['manage_stock'] ?? false,
            'stock_quantity' => $row['stock_quantity'] ?? null, 'is_default' => true,
        ];
    }

    /** @param array<string, array<string, mixed>> $translations */
    private function applyTranslations(Model $model, array $translations): void
    {
        foreach ($translations as $locale => $fields) {
            $translation = $model->translateOrNew($locale);
            foreach ($fields as $field => $value) {
                // Rendered with v-html on the storefront: sanitize like every other write path.
                $translation->setAttribute($field, in_array($field, ['description', 'short_description'], true)
                    ? RichText::clean(is_string($value) ? $value : null)
                    : $value);
            }
        }
    }
}
