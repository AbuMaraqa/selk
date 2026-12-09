<?php

namespace App\Actions\Products;

use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Models\AttributeTerm;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Redirect;
use Illuminate\Support\Facades\DB;

/**
 * Owner's decision (2026-12-09): no variable products. Turns every variant of a variable product into its own
 * simple product named "<product> - <variant label>" (per locale), with the variant's image as its photo and the
 * variant's terms kept as a visible (non-variation) attribute.
 *
 * The variant ROW is moved, not copied: its id, SKU, barcode, price, stock, trader prices, cart lines and order
 * lines stay attached to it. The emptied parent is soft-deleted (restorable) and its old URLs 301 to the
 * parent's primary category page.
 */
class SplitVariableProduct
{
    /** @return list<Product> the new simple products, in variant order */
    public function handle(Product $parent): array
    {
        if (! $parent->isVariable()) {
            return [];
        }

        return DB::transaction(function () use ($parent): array {
            $parent->load([
                'translations', 'productAttributes.terms',
                'variants.terms.translations', 'variants.media',
            ]);

            $created = [];
            foreach ($parent->variants as $index => $variant) {
                $created[] = $this->splitOff($parent, $variant, $index);
            }

            $this->redirectOldUrls($parent);
            $parent->delete(); // soft delete: restorable from the trash

            return $created;
        });
    }

    private function splitOff(Product $parent, ProductVariant $variant, int $index): Product
    {
        $child = new Product([
            'type' => ProductType::Simple,
            // a switched-off variant becomes a draft product instead of a visible one nobody can buy
            'status' => $variant->is_active ? $parent->status : ProductStatus::Draft,
            'brand_id' => $parent->brand_id,
            'is_featured' => $parent->is_featured,
            'sort_order' => $parent->sort_order + $index, // siblings keep the variant order
            'published_at' => $parent->published_at,
        ]);

        foreach ($parent->getTranslationsArray() as $locale => $fields) {
            $name = (string) ($fields['name'] ?? '');
            $label = $this->label($variant, (string) $locale);

            $row = $child->translateOrNew((string) $locale);
            $row->setAttribute('name', $label !== '' ? "{$name} - {$label}" : $name);
            $row->setAttribute('slug', null); // generated from the new name, unique per locale
            $row->setAttribute('short_description', $fields['short_description'] ?? null);
            $row->setAttribute('description', $fields['description'] ?? null);
        }
        $child->save();

        $child->categories()->sync(
            DB::table('category_product')->where('product_id', $parent->id)->pluck('is_primary', 'category_id')
                ->map(fn ($isPrimary) => ['is_primary' => (bool) $isPrimary])->all(),
        );

        $this->copyAttributes($parent, $child, $variant);

        if ($image = $variant->getFirstMedia('image')) {
            $image->move($child, 'gallery');
        } elseif ($fallback = $parent->getFirstMedia('gallery')) {
            $fallback->copy($child, 'gallery');
        }

        $variant->terms()->detach();
        $variant->forceFill([
            'product_id' => $child->id,
            'signature' => '',
            'is_default' => true,
            'is_active' => true,
            'sort_order' => 0,
        ])->save();

        return $child;
    }

    /** "أبيض" / "1 kg / Box" in the given locale (term translations fall back like the rest of the catalog). */
    private function label(ProductVariant $variant, string $locale): string
    {
        return $variant->terms
            ->sortBy(fn (AttributeTerm $term) => [$term->attribute_id, $term->sort_order])
            ->map(fn (AttributeTerm $term) => (string) $term->translate($locale, true)?->getAttribute('name'))
            ->filter()
            ->implode(' / ');
    }

    /** Visible attributes carry over; variation attributes keep only this variant's own term(s). */
    private function copyAttributes(Product $parent, Product $child, ProductVariant $variant): void
    {
        $variantTermIds = $variant->terms->pluck('id')->all();

        foreach ($parent->productAttributes as $attribute) {
            $termIds = $attribute->terms->pluck('id')->all();
            if ($attribute->used_for_variations) {
                $termIds = array_values(array_intersect($termIds, $variantTermIds));
            }
            if ($termIds === []) {
                continue;
            }

            $copy = $child->productAttributes()->create([
                'attribute_id' => $attribute->attribute_id,
                'used_for_variations' => false,
                'is_visible' => $attribute->is_visible || $attribute->used_for_variations,
                'sort_order' => $attribute->sort_order,
            ]);
            $copy->terms()->sync($termIds);
        }
    }

    private function redirectOldUrls(Product $parent): void
    {
        $categoryId = DB::table('category_product')->where('product_id', $parent->id)
            ->orderByDesc('is_primary')->orderBy('category_id')->value('category_id');
        $category = $categoryId ? Category::query()->find($categoryId) : null;

        foreach (array_keys($parent->getTranslationsArray()) as $locale) {
            $locale = (string) $locale;
            $from = Redirect::normalizePath((string) parse_url($parent->pageUrl($locale), PHP_URL_PATH));
            $to = $category
                ? (string) parse_url($category->pageUrl($locale), PHP_URL_PATH)
                : '/'.$locale.'/shop';

            Redirect::query()->updateOrCreate(['from_path' => $from], ['to_path' => rawurldecode($to), 'status_code' => 301]);
        }
    }
}
