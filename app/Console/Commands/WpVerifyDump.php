<?php

namespace App\Console\Commands;

use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Migration\Woo\RemoteImageDownloader;
use App\Migration\Woo\TermName;
use App\Migration\Woo\WpDumpSource;
use App\Models\Attribute;
use App\Models\AttributeTerm;
use App\Models\Category;
use App\Models\CategoryTranslation;
use App\Models\Product;
use App\Models\ProductTranslation;
use App\Models\ProductVariant;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Throwable;

/**
 * Compares a WordPress/WooCommerce dump with what wp:import-dump wrote: counts, statuses, every variant's
 * price/SKU/stock/weight, slugs, categories and images. Exit code 1 when anything differs.
 */
#[Signature('wp:verify-dump
    {sqlite : The WordPress dump as a SQLite file}
    {uploads? : Local copy of wp-content/uploads (also checks that every referenced image file exists)}
    {--prefix=wp_ : WordPress table prefix}')]
#[Description('Verify the imported catalog against the WordPress/WooCommerce dump')]
class WpVerifyDump extends Command
{
    /** @var array<string, list<string>> check => offending source ids / details */
    private array $issues = [];

    public function handle(): int
    {
        try {
            $source = WpDumpSource::open((string) $this->argument('sqlite'), (string) $this->option('prefix'));
            $siteUrl = $source->siteUrl();
        } catch (Throwable $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        $categories = collect($source->categories());
        $products = collect($source->products());
        $attributes = collect($source->attributes());

        $localCategories = Category::query()->whereIn('source_id', $categories->pluck('id'))->with(['translations', 'media'])->get()->keyBy('source_id');
        $localProducts = Product::withTrashed()->whereIn('source_id', $products->pluck('id'))
            ->with(['translations', 'categories', 'media', 'variants.terms.translations', 'variants.media'])->get()->keyBy('source_id');

        $rows = [];
        $rows[] = $this->row('Categories', $categories->count(), $localCategories->count(), $categories->pluck('id')->diff($localCategories->keys()));
        $rows[] = $this->row('Category Arabic slugs', $categories->count(), $categories->filter(fn ($c) => $localCategories->get($c['id'])?->translate('ar', false)?->getAttribute('slug') === rawurldecode($c['slug']))->count());
        $rows[] = $this->row('Category images', $categories->whereNotNull('image')->count(), $localCategories->filter(fn ($c) => $c->getMedia('image')->isNotEmpty())->count());

        foreach ($attributes as $attribute) {
            $local = Attribute::query()->whereNull('product_id')->where('code', $attribute['code'])->withCount('terms')->first();
            $rows[] = $this->row("Attribute {$attribute['taxonomy']} terms", count($attribute['terms']), $local->terms_count ?? 0, compare: 'min');
        }

        $byStatus = fn (string $status) => $products->filter(fn ($p) => ($status === 'publish') === ($p['status'] === 'publish'));
        $rows[] = $this->row('Products', $products->count(), $localProducts->count(), $products->pluck('id')->diff($localProducts->keys()));
        $rows[] = $this->row('  published', $byStatus('publish')->count(), $localProducts->filter(fn ($p) => $p->getRawOriginal('status') === ProductStatus::Published->value && ! $p->trashed())->count());
        $rows[] = $this->row('  draft (hidden)', $byStatus('draft')->count(), $localProducts->filter(fn ($p) => $p->getRawOriginal('status') === ProductStatus::Draft->value)->count());

        $expectedVariants = 0;
        $variable = 0;
        $variantImages = 0;
        $productImages = 0;
        $checks = ['price' => [], 'sku' => [], 'stock' => [], 'weight' => [], 'slug' => [], 'name' => [], 'categories' => [], 'images' => [], 'variant images' => [], 'variants' => []];

        foreach ($products as $row) {
            $expected = $this->expectedVariants($row);
            $expectedVariants += count($expected);
            $variable += count($expected) > 1 || ($expected !== [] && array_key_first($expected) !== '') ? 1 : 0;
            $productImages += count($row['images']);
            $variantImages += collect($expected)->whereNotNull('image')->count();

            $product = $localProducts->get($row['id']);
            if (! $product) {
                continue;
            }

            $id = (string) $row['id'];
            if ($row['slug'] !== '' && $product->translate('ar', false)?->getAttribute('slug') !== rawurldecode($row['slug'])) {
                $checks['slug'][] = $id;
            }
            if ($product->translate('ar', false)?->getAttribute('name') !== trim((string) preg_replace('/\s+/u', ' ', $row['name']))) {
                $checks['name'][] = $id;
            }
            $sourceCats = collect($row['categories'])->pluck('id')->intersect($localCategories->keys())->sort()->values()->all();
            if ($product->categories->pluck('source_id')->sort()->values()->all() !== $sourceCats) {
                $checks['categories'][] = $id;
            }
            if ($product->getMedia('gallery')->count() !== count($row['images'])) {
                $checks['images'][] = $id;
            }

            $local = $product->variants->keyBy(fn (ProductVariant $v) => $v->terms->map(fn ($t) => TermName::key((string) $t->translate('ar', false)?->getAttribute('name')))->sort()->implode('|'));
            if ($local->count() !== count($expected)) {
                $checks['variants'][] = $id;
            }
            foreach ($expected as $key => $variation) {
                $variant = $local->get($key);
                if (! $variant) {
                    $checks['variants'][] = "{$id}:{$key}";

                    continue;
                }
                $label = "{$id}".($key !== '' ? ":{$key}" : '');
                if ($variant->regular_price !== (int) $variation['prices']['regular_price'] || $variant->sale_price !== ($variation['on_sale'] ? (int) $variation['prices']['sale_price'] : null)) {
                    $checks['price'][] = $label;
                }
                if ($variant->sku !== $variation['expected_sku']) {
                    $checks['sku'][] = $label;
                }
                $status = ['instock' => 'in_stock', 'outofstock' => 'out_of_stock', 'onbackorder' => 'on_backorder'][$variation['stock_status']] ?? 'in_stock';
                if ($variant->manage_stock !== $variation['manage_stock'] || $variant->stock_quantity !== $variation['stock_quantity'] || $variant->stock_status->value !== $status) {
                    $checks['stock'][] = $label;
                }
                if ($variant->weight_grams !== $variation['weight_grams']) {
                    $checks['weight'][] = $label;
                }
                if ($variation['image'] && $variant->getMedia('image')->isEmpty()) {
                    $checks['variant images'][] = $label;
                }
            }
        }

        $localVariants = $localProducts->sum(fn (Product $p) => $p->variants->count());
        $rows[] = $this->row('Variable products', $variable, $localProducts->filter(fn ($p) => $p->getRawOriginal('type') === ProductType::Variable->value)->count());
        $rows[] = $this->row('Variants (purchasable units)', $expectedVariants, $localVariants, collect($checks['variants']));
        $rows[] = $this->row('Variant prices (agorot)', $expectedVariants, $expectedVariants - count($checks['price']), collect($checks['price']));
        $rows[] = $this->row('Variant SKUs', $expectedVariants, $expectedVariants - count($checks['sku']), collect($checks['sku']));
        $rows[] = $this->row('Variant stock', $expectedVariants, $expectedVariants - count($checks['stock']), collect($checks['stock']));
        $rows[] = $this->row('Variant weights', $expectedVariants, $expectedVariants - count($checks['weight']), collect($checks['weight']));
        $rows[] = $this->row('Product Arabic slugs', $products->count(), $products->count() - count($checks['slug']), collect($checks['slug']));
        $rows[] = $this->row('Product names', $products->count(), $products->count() - count($checks['name']), collect($checks['name']));
        $rows[] = $this->row('Product categories', $products->count(), $products->count() - count($checks['categories']), collect($checks['categories']));
        $rows[] = $this->row('Product gallery images', $productImages, $localProducts->sum(fn (Product $p) => $p->getMedia('gallery')->count()), collect($checks['images']));
        $rows[] = $this->row('Variant images', $variantImages, $variantImages - count($checks['variant images']), collect($checks['variant images']));

        if ($uploads = $this->argument('uploads')) {
            $rows[] = $this->filesRow($products, $categories, (string) $uploads, $siteUrl);
        }

        foreach ($source->translationCoverage() ?: ['he' => 0] as $locale => $entries) {
            $rows[] = ["Translations {$locale} (TranslatePress entries: {$entries})", '-',
                sprintf('%d products, %d categories, %d terms', ProductTranslation::query()->where('locale', $locale)->count(),
                    CategoryTranslation::query()->where('locale', $locale)->count(),
                    AttributeTerm::query()->whereHas('translations', fn ($q) => $q->where('locale', $locale))->count()),
                $entries === 0 ? 'none in source' : 'info'];
        }

        $this->table(['Check', 'Source', 'Local', 'Status'], $rows);

        foreach ($this->issues as $check => $ids) {
            $this->line("<comment>{$check}</comment>: ".implode(', ', array_slice($ids, 0, 30)).(count($ids) > 30 ? ' …' : ''));
        }

        $this->issues === [] ? $this->components->info('Dump and database match.') : $this->components->error('Differences found (see above).');

        return $this->issues === [] ? self::SUCCESS : self::FAILURE;
    }

    /**
     * What the importer must have produced for one source product: variant key (sorted normalized term names,
     * '' for a simple product) => source variation/product row with the SKU it should carry.
     *
     * @param  array<string, mixed>  $row
     * @return array<string, array<string, mixed>>
     */
    private function expectedVariants(array $row): array
    {
        $out = [];
        if ($row['type'] === 'variable') {
            $attributes = collect($row['attributes'])->where('variation', true);
            foreach ($row['variations'] as $variation) {
                $names = [];
                foreach ($attributes as $attribute) {
                    $value = (string) ($variation['attributes'][$attribute['key']] ?? '');
                    $match = collect($attribute['values'])->first(fn ($v) => $value !== '' && TermName::key($v['slug'] ?? $v['name']) === TermName::key($value));
                    if ($match === null) {
                        continue 2; // the importer skips (and logs) variations without a single value
                    }
                    $names[] = TermName::key($match['name']);
                }
                if ($names !== []) {
                    sort($names);
                    $out[implode('|', $names)] = [...$variation, 'expected_sku' => $variation['sku']];
                }
            }
        }

        if ($out === []) {
            $out[''] = [...$row, 'image' => null, 'expected_sku' => $row['sku']];
        }

        return $out;
    }

    /** @param Collection<int, mixed>|null $missing */
    private function row(string $check, int $source, int $local, ?Collection $missing = null, string $compare = 'equal'): array
    {
        $ok = ($compare === 'min' ? $local >= $source : $local === $source) && ($missing === null || $missing->isEmpty());
        if (! $ok) {
            $this->issues[$check] = $missing?->map(fn ($v) => (string) $v)->values()->all() ?: ["source {$source} / local {$local}"];
        }

        return [$check, $source, $local, $ok ? 'OK' : 'CHECK'];
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $products
     * @param  Collection<int, array<string, mixed>>  $categories
     */
    private function filesRow(Collection $products, Collection $categories, string $uploads, string $siteUrl): array
    {
        config(['services.woocommerce.base_url' => $siteUrl]);
        $urls = $categories->pluck('image.src')
            ->merge($products->flatMap(fn ($p) => [...array_column($p['images'], 'src'), ...array_column(array_filter(array_column($p['variations'], 'image')), 'src')]))
            ->filter()->unique();
        $missing = $urls->reject(function (string $url) use ($uploads) {
            try {
                RemoteImageDownloader::readLocal($url, $uploads);

                return true;
            } catch (Throwable) {
                return false;
            }
        });

        return $this->row('Image files in the uploads copy', $urls->count(), $urls->count() - $missing->count(), $missing->values());
    }
}
