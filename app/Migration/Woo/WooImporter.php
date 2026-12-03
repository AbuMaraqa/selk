<?php

namespace App\Migration\Woo;

use App\Actions\Products\SyncProductVariants;
use App\Enums\AttributeDisplayType;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\StockStatus;
use App\Models\Attribute;
use App\Models\AttributeTerm;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductTranslation;
use App\Models\ProductVariant;
use App\Models\Redirect;
use App\Support\RichText;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Maps WooCommerce rows to our schema. Idempotent: everything is keyed by source_id (attributes and
 * terms by code), so re-running updates existing rows instead of duplicating them.
 *
 * Rows come in the public Store API shape (woo:migrate). Rows from a database dump (wp:import-dump,
 * see WpDumpSource) add `variations`, `attributes`, `status`, stock and weight fields; those products are
 * written through SyncProductVariants, the same action the admin product form uses.
 */
class WooImporter
{
    /** @var array<int, int> woo category id => local id */
    private array $categoryMap = [];

    /** @var array<string, string> sku => owner (woo product id, or "product:variation") that claimed it in this run */
    private array $claimedSkus = [];

    /** @var array<string, int> taxonomy (pa_color) => local attribute id */
    private array $attributeMap = [];

    /**
     * @param  bool  $bilingualNames  the Ovalete source kept "عربي.English" in one field; other stores do not,
     *                                and splitting their Latin words off ("شبر 1 سم Just For You") would corrupt names
     */
    public function __construct(
        private readonly bool $dryRun = false,
        private readonly bool $bilingualNames = true,
    ) {}

    /** @param list<array<string, mixed>> $categories */
    public function importCategories(array $categories): int
    {
        // Parents first so parent_id can be resolved.
        usort($categories, fn ($a, $b) => ($a['parent'] <=> $b['parent']) ?: ($a['id'] <=> $b['id']));

        foreach ($categories as $index => $row) {
            $names = $this->names((string) $row['name'], minTrailingWords: 1);

            if ($this->dryRun) {
                $this->categoryMap[(int) $row['id']] = 0;

                continue;
            }

            DB::transaction(function () use ($row, $names, $index): void {
                $category = Category::query()->firstOrNew(['source_id' => (int) $row['id']]);
                $category->fill([
                    'parent_id' => $row['parent'] ? ($this->categoryMap[(int) $row['parent']] ?? null) : null,
                    'sort_order' => isset($row['menu_order']) ? (int) $row['menu_order'] : ($category->exists ? $category->sort_order : $index),
                    'is_active' => true,
                ]);

                $ar = $category->translateOrNew('ar');
                $ar->name = $names['ar'];
                $ar->slug = rawurldecode((string) $row['slug']);
                $ar->description = RichText::clean($row['description'] ?? null);

                if ($names['en']) {
                    $en = $category->translateOrNew('en');
                    $en->name = $names['en'];
                    $en->slug ??= $names['en'];
                }

                $this->applyTranslations($category, $row['translations'] ?? []);

                $category->save();
                $this->categoryMap[(int) $row['id']] = $category->id;

                if ($names['en']) {
                    $this->redirect('/en/product-category/'.$row['slug'], '/en/product-category/'.$category->translate('en', false)?->slug);
                }
            });
        }

        return count($categories);
    }

    /**
     * Global WooCommerce attributes (pa_*) and their terms → global attributes keyed by code.
     *
     * @param  list<array<string, mixed>>  $attributes  WpDumpSource::attributes()
     * @return int terms imported
     */
    public function importAttributes(array $attributes): int
    {
        $terms = 0;

        foreach ($attributes as $sort => $row) {
            $terms += count($row['terms']);
            if ($this->dryRun) {
                continue;
            }

            DB::transaction(function () use ($row, $sort): void {
                $hasColors = collect($row['terms'])->contains(fn ($t) => $t['color_hex'] !== null);
                $attribute = Attribute::query()->whereNull('product_id')->firstOrNew(['code' => self::code((string) $row['code'])]);
                $attribute->fill([
                    'display_type' => $hasColors ? AttributeDisplayType::Color : ($attribute->display_type ?? AttributeDisplayType::Button),
                    'sort_order' => $attribute->exists ? $attribute->sort_order : $sort,
                ]);
                $attribute->translateOrNew('ar')->setAttribute('name', $row['name']);
                $this->applyTranslations($attribute, $row['translations'] ?? []);
                $attribute->save();
                $this->attributeMap[(string) $row['taxonomy']] = $attribute->id;

                foreach ($row['terms'] as $termRow) {
                    $term = AttributeTerm::query()->firstOrNew(['attribute_id' => $attribute->id, 'code' => self::code((string) $termRow['slug'])]);
                    $term->fill(['color_hex' => $termRow['color_hex'] ?? $term->color_hex, 'sort_order' => (int) $termRow['menu_order']]);
                    $term->translateOrNew('ar')->setAttribute('name', $termRow['name']);
                    $this->applyTranslations($term, $termRow['translations'] ?? []);
                    $term->save();
                }
            });
        }

        return $terms;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array{product: ?Product, warnings: list<string>, variant_images: array<int, array<string, mixed>>}
     */
    public function importProduct(array $row): array
    {
        $warnings = [];
        $names = $this->names((string) $row['name'], minTrailingWords: 2);
        $extended = array_key_exists('variations', $row);
        $variations = $extended ? $this->importableVariations($row, $warnings) : [];
        $prices = $this->prices($row);

        if ($variations === []) {
            $sku = $this->resolveSku($row['sku'] ?? null, (string) $row['id'], (int) $row['id'], $warnings);
        } else {
            $sku = null;
            if (filled($row['sku'] ?? null)) {
                $warnings[] = "variable product SKU {$row['sku']} not imported (SKUs live on the variants)";
            }
        }

        if ($names['en'] === null && $this->bilingualNames) {
            $warnings[] = 'no English name — en falls back to ar';
        }

        if ($this->dryRun) {
            return ['product' => null, 'warnings' => $warnings, 'variant_images' => []];
        }

        $variantImages = [];
        $product = DB::transaction(function () use ($row, $names, $sku, $prices, $extended, $variations, &$variantImages): Product {
            $product = Product::withTrashed()->firstOrNew(['source_id' => (int) $row['id']]);
            $status = $this->status($row['status'] ?? 'publish');
            $product->fill([
                'type' => $variations !== [] ? ProductType::Variable : ProductType::Simple,
                'status' => $status,
                'published_at' => $status === ProductStatus::Published ? ($product->published_at ?? now()) : $product->published_at,
            ]);
            if (array_key_exists('menu_order', $row)) {
                $product->sort_order = (int) $row['menu_order'];
            }
            if (array_key_exists('featured', $row)) {
                $product->is_featured = (bool) $row['featured'];
            }

            $this->fillProductTranslations($product, $row, $names);

            $product->save();
            if ($product->trashed()) {
                $product->restore();
            }

            $categoryIds = collect($row['categories'] ?? [])
                ->map(fn ($c) => $this->categoryMap[(int) $c['id']] ?? Category::query()->where('source_id', $c['id'])->value('id'))
                ->filter()->values();
            $product->categories()->sync(
                $categoryIds->mapWithKeys(fn ($id, $i) => [$id => ['is_primary' => $i === 0]])->all(),
            );

            if ($extended) {
                $variantImages = $this->syncAttributesAndVariants($product, $row, $sku, $variations);
            } else {
                ProductVariant::query()->updateOrCreate(
                    ['product_id' => $product->id, 'signature' => ''],
                    [
                        'sku' => $sku,
                        'regular_price' => $prices['regular'],
                        'sale_price' => $prices['sale'],
                        'stock_status' => ($row['is_in_stock'] ?? true) ? StockStatus::InStock : StockStatus::OutOfStock,
                        'manage_stock' => false,
                        'is_active' => true,
                        'is_default' => true,
                    ],
                );
            }

            $this->registerLegacyRedirects($product, (string) $row['slug']);

            return $product;
        });

        return ['product' => $product, 'warnings' => $warnings, 'variant_images' => $variantImages];
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array{ar: string, en: ?string}  $names
     */
    private function fillProductTranslations(Product $product, array $row, array $names): void
    {
        // The Ovalete source kept Arabic + English in one field; give each locale its own text.
        $description = $this->bilingualNames ? BilingualHtml::split(RichText::clean($row['description'] ?? null)) : ['ar' => $row['description'] ?? null, 'en' => null];
        $short = $this->bilingualNames ? BilingualHtml::split(RichText::clean($row['short_description'] ?? null)) : ['ar' => $row['short_description'] ?? null, 'en' => null];

        $ar = $product->translateOrNew('ar');
        $ar->name = $names['ar'];
        $ar->slug = rawurldecode((string) $row['slug']);
        $ar->setAttribute('short_description', RichText::clean($short['ar']));
        $ar->setAttribute('description', RichText::clean($description['ar']));

        // English name: from the source, otherwise an existing (manually/AI translated) one is kept.
        $enName = $names['en'] ?? ($product->hasTranslation('en') ? $product->translate('en')->getAttribute('name') : null);
        if ($enName) {
            $en = $product->translateOrNew('en');
            $en->setAttribute('name', $enName);
            $en->setAttribute('slug', $en->getAttribute('slug') ?? $enName);
            $en->setAttribute('description', RichText::clean($description['en']) ?? $en->getAttribute('description'));
            $en->setAttribute('short_description', RichText::clean($short['en']) ?? $en->getAttribute('short_description'));
        }

        $this->applyTranslations($product, $row['translations'] ?? []);
    }

    /**
     * Product attributes (global ones are reused; a local "اللون" joins the global colour attribute with the
     * same name) and one variant per variation — or the single default variant of a simple product.
     *
     * @param  array<string, mixed>  $row
     * @param  list<array<string, mixed>>  $variations
     * @return array<int, array<string, mixed>> variant id => source image
     */
    private function syncAttributesAndVariants(Product $product, array $row, ?string $sku, array $variations): array
    {
        $variable = $variations !== [];
        $termIdsByKey = [];
        $keep = [];

        foreach (array_values($row['attributes'] ?? []) as $index => $source) {
            $attribute = $this->resolveAttribute($source);
            $termIds = [];
            foreach ($source['values'] as $value) {
                $termIds[TermName::key($value['slug'] ?? $value['name'])] = $this->resolveTerm($attribute, $value['slug'], $value['name'])->id;
            }
            $termIdsByKey[$source['key']] = $termIds;

            $productAttribute = $product->productAttributes()->updateOrCreate(
                ['attribute_id' => $attribute->id],
                ['used_for_variations' => $variable && $source['variation'], 'is_visible' => $source['visible'], 'sort_order' => $index],
            );
            $productAttribute->terms()->sync(array_values($termIds));
            $keep[] = $productAttribute->id;
        }
        $product->productAttributes()->whereNotIn('id', $keep)->delete();

        if (! $variable) {
            app(SyncProductVariants::class)->handle($product, [[...$this->variantPayload($row, $sku), 'term_ids' => [], 'is_default' => true]]);

            return [];
        }

        $payloads = [];
        foreach ($variations as $i => $variation) {
            $termIds = [];
            foreach ($variation['terms'] as $key => $valueKey) {
                $termIds[] = $termIdsByKey[$key][$valueKey];
            }
            $payloads[] = [...$this->variantPayload($variation, $variation['resolved_sku']), 'term_ids' => $termIds, 'is_active' => $variation['is_active'], 'is_default' => $i === 0];
        }
        app(SyncProductVariants::class)->handle($product, $payloads);

        $images = [];
        $variants = $product->variants()->get()->keyBy('signature');
        foreach ($variations as $i => $variation) {
            $variant = $variants->get(ProductVariant::signatureFor($payloads[$i]['term_ids']));
            if ($variant && $variation['image']) {
                $images[$variant->id] = $variation['image'];
            }
        }

        return $images;
    }

    /**
     * Variations that map to exactly one term per variation attribute ("any colour" rows cannot be a variant).
     *
     * @param  array<string, mixed>  $row
     * @param  list<string>  $warnings
     * @return list<array<string, mixed>>
     */
    private function importableVariations(array $row, array &$warnings): array
    {
        if (($row['type'] ?? 'simple') !== 'variable') {
            return [];
        }

        $variationAttributes = collect($row['attributes'] ?? [])->where('variation', true);
        $out = [];

        foreach ($row['variations'] ?? [] as $variation) {
            $terms = [];
            foreach ($variationAttributes as $attribute) {
                $value = (string) ($variation['attributes'][$attribute['key']] ?? '');
                $known = collect($attribute['values'])->contains(fn ($v) => TermName::key($v['slug'] ?? $v['name']) === TermName::key($value));
                if ($value === '' || ! $known) {
                    $warnings[] = "variation #{$variation['id']} skipped: no single value for {$attribute['name']}";

                    continue 2;
                }
                $terms[$attribute['key']] = TermName::key($value);
            }
            if ($terms === []) {
                $warnings[] = "variation #{$variation['id']} skipped: the product has no variation attribute";

                continue;
            }

            $variation['terms'] = $terms;
            $variation['resolved_sku'] = $this->resolveSku($variation['sku'] ?? null, $row['id'].':'.$variation['id'], (int) $row['id'], $warnings);
            $out[] = $variation;
        }

        if ($out === []) {
            $warnings[] = 'variable product without importable variations — imported as a simple product';
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $row  product or variation row
     * @return array<string, mixed> SyncProductVariants payload (without term_ids)
     */
    private function variantPayload(array $row, ?string $sku): array
    {
        $prices = $this->prices($row);
        $status = match ($row['stock_status'] ?? null) {
            'outofstock' => StockStatus::OutOfStock,
            'onbackorder' => StockStatus::OnBackorder,
            default => ($row['is_in_stock'] ?? true) ? StockStatus::InStock : StockStatus::OutOfStock,
        };

        return [
            'sku' => $sku,
            'regular_price' => $prices['regular'],
            'sale_price' => $prices['sale'],
            'sale_starts_at' => isset($row['sale_starts_at']) ? Carbon::createFromTimestamp((int) $row['sale_starts_at']) : null,
            'sale_ends_at' => isset($row['sale_ends_at']) ? Carbon::createFromTimestamp((int) $row['sale_ends_at']) : null,
            'manage_stock' => (bool) ($row['manage_stock'] ?? false),
            'stock_quantity' => $row['stock_quantity'] ?? null,
            'stock_status' => $status->value,
            'weight_grams' => $row['weight_grams'] ?? null,
            'is_active' => true,
        ];
    }

    /** @param array<string, mixed> $source a WpDumpSource product attribute */
    private function resolveAttribute(array $source): Attribute
    {
        if ($source['taxonomy']) {
            $id = $this->attributeMap[$source['taxonomy']] ?? null;
            $attribute = $id ? Attribute::query()->find($id) : Attribute::query()->whereNull('product_id')
                ->where('code', self::code(substr((string) $source['taxonomy'], 3)))->first();
            if ($attribute) {
                return $attribute;
            }
        }

        // A local attribute joins the global one with the same (normalized) name, so the admin can edit it.
        $key = TermName::key((string) $source['name']);
        $existing = Attribute::query()->whereNull('product_id')->with('translations')->get()
            ->first(fn (Attribute $a) => $a->translations->contains(fn ($t) => TermName::key((string) $t->getAttribute('name')) === $key));
        if ($existing) {
            return $existing;
        }

        $attribute = new Attribute([
            'code' => self::uniqueCode(Attribute::query()->whereNull('product_id'), (string) $source['name']),
            'display_type' => AttributeDisplayType::Button,
            'sort_order' => (int) Attribute::query()->whereNull('product_id')->max('sort_order') + 1,
        ]);
        $attribute->translateOrNew('ar')->setAttribute('name', $source['name']);
        $attribute->save();

        return $attribute;
    }

    private function resolveTerm(Attribute $attribute, ?string $slug, string $name): AttributeTerm
    {
        if ($slug !== null && ($term = $attribute->terms()->where('code', self::code($slug))->first())) {
            return $term;
        }

        $key = TermName::key($name);
        $term = $attribute->terms()->with('translations')->get()
            ->first(fn (AttributeTerm $t) => $t->translations->contains(fn ($tr) => TermName::key((string) $tr->getAttribute('name')) === $key));
        if ($term) {
            return $term;
        }

        $term = new AttributeTerm([
            'attribute_id' => $attribute->id,
            'code' => $slug !== null ? self::code($slug) : self::uniqueCode($attribute->terms()->getQuery(), $name),
            'sort_order' => (int) $attribute->terms()->max('sort_order') + 1,
        ]);
        $term->translateOrNew('ar')->setAttribute('name', $name);
        $term->save();

        return $term;
    }

    /**
     * Translations from the source for locales other than Arabic (TranslatePress); never overwrites
     * Arabic and keeps an existing slug stable (HasTranslatedSlug).
     *
     * @param  array<string, array<string, ?string>>  $translations  locale => field => text
     */
    private function applyTranslations(Category|Product|Attribute|AttributeTerm $model, array $translations): void
    {
        foreach ($translations as $locale => $fields) {
            if ($locale === 'ar' || ! in_array($locale, (array) config('translatable.locales'), true) || blank($fields['name'] ?? null)) {
                continue;
            }

            $translation = $model->translateOrNew($locale);
            foreach ($fields as $field => $value) {
                if (in_array($field, $model->translatedAttributes, true)) {
                    $translation->setAttribute($field, in_array($field, ['description', 'short_description'], true) ? RichText::clean($value) : $value);
                }
            }
        }
    }

    private function status(string $wordpressStatus): ProductStatus
    {
        // Drafts, pending reviews, private and scheduled posts stay hidden until the owner publishes them.
        return $wordpressStatus === 'publish' ? ProductStatus::Published : ProductStatus::Draft;
    }

    /** @return array{ar: string, en: ?string} */
    private function names(string $raw, int $minTrailingWords): array
    {
        if ($this->bilingualNames) {
            return BilingualName::split($raw, allowTrailingLatin: true, minTrailingWords: $minTrailingWords);
        }

        return ['ar' => trim((string) preg_replace('/\s+/u', ' ', html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8'))), 'en' => null];
    }

    /** @return array{regular:int, sale:?int} minor units */
    private function prices(array $row): array
    {
        $p = $row['prices'] ?? [];
        $factor = 10 ** (2 - (int) ($p['currency_minor_unit'] ?? 2));
        $regular = (int) ($p['regular_price'] ?? $p['price'] ?? 0) * $factor;
        $sale = (int) ($p['sale_price'] ?? 0) * $factor;

        return [
            'regular' => $regular,
            'sale' => ($row['on_sale'] ?? false) && $sale > 0 && $sale < $regular ? $sale : null,
        ];
    }

    /**
     * SKUs are unique here; duplicates in the source keep the first owner, later ones get null.
     *
     * @param  list<string>  $warnings
     */
    private function resolveSku(mixed $value, string $owner, int $productSourceId, array &$warnings): ?string
    {
        $sku = trim((string) $value) ?: null;
        if ($sku === null) {
            if (! str_contains($owner, ':')) {
                $warnings[] = 'missing SKU';
            }

            return null;
        }

        $claimedBy = $this->claimedSkus[$sku] ?? null;
        $dbOwner = ProductVariant::query()->where('sku', $sku)
            ->whereHas('product', fn ($q) => $q->withTrashed()->where('source_id', '!=', $productSourceId))
            ->exists();

        if (($claimedBy !== null && $claimedBy !== $owner) || $dbOwner) {
            $warnings[] = "duplicate SKU {$sku} — cleared";

            return null;
        }

        $this->claimedSkus[$sku] = $owner;

        return $sku;
    }

    /** TranslatePress served English at /en/product/{arabic-slug}; our English slug differs. */
    private function registerLegacyRedirects(Product $product, string $sourceSlug): void
    {
        $enSlug = $product->translate('en', false)?->slug;
        if (! $enSlug) {
            return;
        }

        $this->redirect('/en/product/'.$sourceSlug, '/en/product/'.$enSlug);
    }

    private function redirect(string $fromUrlPath, string $to): void
    {
        $from = Redirect::normalizePath($fromUrlPath);

        if ($from !== Redirect::normalizePath($to)) {
            Redirect::query()->updateOrCreate(['from_path' => $from], ['to_path' => $to, 'status_code' => 301]);
        }
    }

    /** Attribute/term codes: the source slug, URL-decoded, within the 64-character column. */
    private static function code(string $slug): string
    {
        return mb_substr(rawurldecode($slug), 0, 64);
    }

    /** @param Builder<Attribute>|Builder<AttributeTerm> $scope */
    private static function uniqueCode(Builder $scope, string $name): string
    {
        $base = mb_substr(ProductTranslation::makeSlug($name, 'ar'), 0, 60);
        $code = $base;
        for ($i = 2; (clone $scope)->where('code', $code)->exists(); $i++) {
            $code = "{$base}-{$i}";
        }

        return $code;
    }

    public function logWarning(int $sourceId, string $message): void
    {
        Log::channel('woo')->warning("[woo #{$sourceId}] {$message}");
    }
}
