<?php

namespace App\Console\Commands;

use App\Models\Attribute;
use App\Models\AttributeTerm;
use App\Models\BrandTranslation;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductVariant;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\File;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Snapshots the migrated catalog (global attributes, categories, products with their attributes and variants,
 * translations, prices, stock, image source URLs) into database/data/catalog/*.json, which
 * Database\Seeders\CatalogSeeder loads on any fresh install — no WooCommerce access needed.
 * Keyed by the WooCommerce source id (attributes/terms by code), so re-seeding updates in place.
 */
#[Signature('catalog:export-seed {--path= : Output folder (default: database/data/catalog)}')]
#[Description('Export the current catalog (with prices and translations) as seed data for CatalogSeeder')]
class CatalogExportSeed extends Command
{
    public function handle(): int
    {
        $dir = $this->option('path') ?: database_path('data/catalog');
        File::ensureDirectoryExists($dir);
        $locales = (array) config('translatable.locales');

        $attributes = [];
        foreach (Attribute::query()->global()->with(['translations', 'terms.translations'])->orderBy('sort_order')->orderBy('id')->get() as $a) {
            $attributes[] = [
                'code' => $a->code,
                'display_type' => $a->display_type->value,
                'sort_order' => $a->sort_order,
                'translations' => $this->translations($a, $locales, ['name']),
                'terms' => $a->terms->map(fn (AttributeTerm $t) => [
                    'code' => $t->code,
                    'color_hex' => $t->color_hex,
                    'sort_order' => $t->sort_order,
                    'translations' => $this->translations($t, $locales, ['name']),
                ])->values()->all(),
            ];
        }

        $categorySourceIds = Category::query()->pluck('source_id', 'id')->all();
        $brandSlugs = BrandTranslation::query()->where('locale', 'en')->pluck('slug', 'brand_id')->all();

        $categories = [];
        foreach (Category::query()->whereNotNull('source_id')->with(['translations', 'media'])->orderBy('sort_order')->orderBy('id')->get() as $c) {
            $categories[] = [
                'source_id' => $c->source_id,
                'parent_source_id' => $c->parent_id ? ($categorySourceIds[$c->parent_id] ?? null) : null,
                'sort_order' => $c->sort_order,
                'is_active' => (bool) $c->is_active,
                'image' => $this->sourceUrls($c, 'image')[0] ?? null,
                'translations' => $this->translations($c, $locales, ['name', 'slug', 'description']),
            ];
        }

        $products = [];
        $query = Product::query()->whereNotNull('source_id')
            ->with(['translations', 'categories', 'media', 'productAttributes.attribute', 'productAttributes.terms', 'variants.terms.attribute', 'variants.media'])
            ->orderBy('source_id');
        foreach ($query->get() as $p) {
            $products[] = [
                'source_id' => $p->source_id,
                'type' => $p->getRawOriginal('type'),
                'status' => $p->getRawOriginal('status'),
                'is_featured' => (bool) $p->is_featured,
                'sort_order' => $p->sort_order,
                'brand' => $p->brand_id ? ($brandSlugs[$p->brand_id] ?? null) : null,
                'categories' => $p->categories->sortByDesc('pivot.is_primary')->pluck('source_id')->filter()->values()->all(),
                'attributes' => $p->productAttributes->filter(fn (ProductAttribute $pa) => $pa->attribute?->isGlobal())
                    ->map(fn (ProductAttribute $pa) => [
                        'attribute' => $pa->attribute->code,
                        'terms' => $pa->terms->pluck('code')->values()->all(),
                        'used_for_variations' => (bool) $pa->used_for_variations,
                        'is_visible' => (bool) $pa->is_visible,
                    ])->values()->all(),
                'variants' => $p->variants->map(fn (ProductVariant $v) => [
                    'terms' => $v->terms->mapWithKeys(fn (AttributeTerm $t) => [$t->attribute->code => $t->code])->all(),
                    'sku' => $v->sku,
                    'barcode' => $v->barcode,
                    'regular_price' => $v->regular_price, // minor units (agorot)
                    'sale_price' => $v->sale_price,
                    'sale_starts_at' => $v->sale_starts_at?->toIso8601String(),
                    'sale_ends_at' => $v->sale_ends_at?->toIso8601String(),
                    'stock_status' => $v->getRawOriginal('stock_status'),
                    'manage_stock' => (bool) $v->manage_stock,
                    'stock_quantity' => $v->stock_quantity,
                    'weight_grams' => $v->getAttribute('weight_grams'),
                    'is_active' => (bool) $v->getAttribute('is_active'),
                    'is_default' => (bool) $v->getAttribute('is_default'),
                    'image' => $this->sourceUrls($v, 'image')[0] ?? null,
                ])->values()->all(),
                'images' => $this->sourceUrls($p, 'gallery'),
                'translations' => $this->translations($p, $locales, ['name', 'slug', 'short_description', 'description']),
            ];
        }

        $flags = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR;
        File::put("{$dir}/attributes.json", json_encode($attributes, $flags)."\n");
        File::put("{$dir}/categories.json", json_encode($categories, $flags)."\n");
        File::put("{$dir}/products.json", json_encode($products, $flags)."\n");

        $this->components->info(sprintf('Exported %d attributes, %d categories and %d products to %s', count($attributes), count($categories), count($products), $dir));

        return self::SUCCESS;
    }

    /** @return list<string> original source URLs of the collection's images, in order */
    private function sourceUrls(Model&HasMedia $model, string $collection): array
    {
        return $model->getMedia($collection)->sortBy('order_column')
            ->map(fn (Media $media) => $media->getCustomProperty('source_url'))
            ->filter()->values()->all();
    }

    /**
     * @param  list<string>  $locales
     * @param  list<string>  $fields
     * @return array<string, array<string, mixed>>
     */
    private function translations(Product|Category|Attribute|AttributeTerm $model, array $locales, array $fields): array
    {
        $out = [];
        foreach ($locales as $locale) {
            if ($model->hasTranslation($locale)) {
                $row = $model->translate($locale);
                $out[$locale] = collect($fields)->mapWithKeys(fn ($f) => [$f => $row->getAttribute($f)])->all();
            }
        }

        return $out;
    }
}
