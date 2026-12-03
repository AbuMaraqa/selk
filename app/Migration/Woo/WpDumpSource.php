<?php

namespace App\Migration\Woo;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use PDO;

/**
 * Reads a WooCommerce catalog from an offline WordPress database dump converted to SQLite
 * (every column TEXT) and yields rows in the Store API shape WooImporter already maps, plus the
 * fields the public Store API never exposed: status (drafts), menu order, stock quantities, weights,
 * attributes, variations with their own prices/stock/images and TranslatePress translations.
 *
 * The dump is untrusted data: it is opened read-only, PHP-serialized meta is decoded without objects,
 * HTML is sanitized later by WooImporter (RichText::clean) and image paths never leave the uploads root.
 */
final class WpDumpSource
{
    /** WooCommerce joins local attribute values with this delimiter (WC_DELIMITER). */
    private const DELIMITER = '|';

    /** Weight units WooCommerce offers => grams. */
    private const GRAMS_PER_UNIT = ['kg' => 1000, 'g' => 1, 'lbs' => 453.59237, 'oz' => 28.349523125];

    /** @var array<string, string>|null */
    private ?array $options = null;

    /** @var array<int, array{file: string, alt: ?string}>|null */
    private ?array $attachments = null;

    /** @var array<string, TranslatePressDictionary>|null locale => dictionary */
    private ?array $dictionaries = null;

    private function __construct(private readonly ConnectionInterface $db, private readonly string $prefix) {}

    public static function open(string $path, string $prefix = 'wp_'): self
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw new InvalidArgumentException("SQLite dump not found: {$path}");
        }
        if ((string) file_get_contents($path, false, null, 0, 16) !== "SQLite format 3\0") {
            throw new InvalidArgumentException("Not a SQLite database: {$path}");
        }
        if (preg_match('/^[A-Za-z0-9_]{1,20}$/', $prefix) !== 1) {
            throw new InvalidArgumentException("Invalid table prefix: {$prefix}");
        }

        $db = DB::connectUsing('wp_dump', [
            'driver' => 'sqlite',
            'database' => (string) realpath($path),
            'prefix' => '',
            'foreign_key_constraints' => false,
            'options' => [PDO::SQLITE_ATTR_OPEN_FLAGS => PDO::SQLITE_OPEN_READONLY],
        ], force: true);

        return new self($db, $prefix);
    }

    /** The site URL the uploads were served from (https only), e.g. https://example.com */
    public function siteUrl(): string
    {
        $url = rtrim($this->option('siteurl') ?? $this->option('home') ?? '', '/');
        if (parse_url($url, PHP_URL_SCHEME) === 'http') {
            $url = 'https://'.substr($url, 7);
        }
        if (parse_url($url, PHP_URL_SCHEME) !== 'https' || ! parse_url($url, PHP_URL_HOST)) {
            throw new InvalidArgumentException('The dump has no usable siteurl option.');
        }

        return $url;
    }

    public function option(string $name): ?string
    {
        $this->options ??= $this->table('options')
            ->whereIn('option_name', ['siteurl', 'home', 'blogname', 'blogdescription', 'default_product_cat', 'woocommerce_weight_unit', 'woocommerce_currency', 'woocommerce_price_num_decimals'])
            ->pluck('option_value', 'option_name')->map(fn ($v) => (string) $v)->all();

        return $this->options[$name] ?? null;
    }

    /**
     * Product categories, parents before children. The default "Uncategorised" category is skipped while it
     * holds no products (WooCommerce creates it on install; it is not a real shop section).
     *
     * @return list<array<string, mixed>>
     */
    public function categories(): array
    {
        $default = (int) $this->option('default_product_cat');
        $meta = $this->termMeta();
        $rows = [];

        foreach ($this->terms('product_cat') as $term) {
            $id = (int) $term->term_id;
            $count = $this->productCountIn($id);
            if ($id === $default && $count === 0) {
                continue;
            }

            $name = self::decode((string) $term->name);
            $description = trim((string) $term->description);
            $rows[] = [
                'id' => $id,
                'parent' => (int) $term->parent,
                'name' => $name,
                'slug' => (string) $term->slug,
                'description' => $description === '' ? null : $description,
                'menu_order' => (int) ($meta[$id]['order'] ?? 0),
                'image' => $this->image((int) ($meta[$id]['thumbnail_id'] ?? 0)),
                'count' => $count,
                'translations' => $this->translations(['name' => $name, 'description' => $description]),
            ];
        }

        return $rows;
    }

    /**
     * Global (taxonomy) attributes with their terms, e.g. pa_color.
     *
     * @return list<array{taxonomy: string, code: string, name: string, translations: array<string, array<string, string>>, terms: list<array<string, mixed>>}>
     */
    public function attributes(): array
    {
        $meta = $this->termMeta();
        $out = [];

        foreach ($this->table('woocommerce_attribute_taxonomies')->orderByRaw('CAST(attribute_id AS INTEGER)')->get() as $attribute) {
            $taxonomy = 'pa_'.$attribute->attribute_name;
            $terms = [];
            foreach ($this->terms($taxonomy) as $term) {
                $id = (int) $term->term_id;
                $name = self::decode((string) $term->name);
                $hex = $meta[$id]['cfvsw_color'] ?? $meta[$id]['color'] ?? $meta[$id]['product_attribute_color'] ?? null;
                $terms[] = [
                    'id' => $id,
                    'slug' => rawurldecode((string) $term->slug),
                    'name' => $name,
                    'menu_order' => (int) ($meta[$id]['order'] ?? $meta[$id]["order_{$taxonomy}"] ?? 0),
                    'color_hex' => is_string($hex) && preg_match('/^#[0-9a-f]{6}$/i', $hex) ? strtoupper($hex) : null,
                    'translations' => $this->translations(['name' => $name]),
                ];
            }

            $label = self::decode((string) $attribute->attribute_label);
            $out[] = [
                'taxonomy' => $taxonomy,
                'code' => rawurldecode((string) $attribute->attribute_name),
                'name' => $label,
                'translations' => $this->translations(['name' => $label]),
                'terms' => $terms,
            ];
        }

        return $out;
    }

    /**
     * Every product that is not trashed/auto-draft, ordered by id.
     *
     * @return list<array<string, mixed>>
     */
    public function products(): array
    {
        $posts = $this->table('posts')->where('post_type', 'product')
            ->whereIn('post_status', ['publish', 'draft', 'pending', 'private', 'future'])
            ->orderByRaw('CAST(ID AS INTEGER)')->get();
        $variations = $this->table('posts')->where('post_type', 'product_variation')
            ->whereNotIn('post_status', ['trash', 'auto-draft'])
            ->orderByRaw('CAST(menu_order AS INTEGER)')->orderByRaw('CAST(ID AS INTEGER)')->get()
            ->groupBy(fn ($v) => (int) $v->post_parent);

        $ids = $posts->pluck('ID')->merge($variations->flatten(1)->pluck('ID'))->map(fn ($id) => (string) $id)->all();
        $meta = $this->postMeta($ids);
        $terms = $this->objectTerms($posts->pluck('ID')->map(fn ($id) => (string) $id)->all());

        $rows = [];
        foreach ($posts as $post) {
            $rows[] = $this->product($post, $meta, $terms, $variations->get((int) $post->ID, collect())->all());
        }

        // Products with a real URL slug first: a draft without one gets its slug from the name and must not
        // take the legacy URL of a published product with the same name ("تب فلاور").
        usort($rows, fn ($a, $b) => ($a['slug'] === '') <=> ($b['slug'] === '') ?: $a['id'] <=> $b['id']);

        return $rows;
    }

    /** @return array<string, int> locale => dictionary entries (TranslatePress) */
    public function translationCoverage(): array
    {
        return array_map(fn (TranslatePressDictionary $d) => $d->count(), $this->dictionaries());
    }

    /** Relative uploads path of an attachment (e.g. 2026/11/rose.jpg), null when unknown. */
    public function attachmentFile(int $id): ?string
    {
        return $this->attachments()[$id]['file'] ?? null;
    }

    /**
     * @param  array<int, array<string, string>>  $meta
     * @param  array<int, array<string, list<object>>>  $terms
     * @param  list<object>  $variationPosts
     * @return array<string, mixed>
     */
    private function product(object $post, array $meta, array $terms, array $variationPosts): array
    {
        $id = (int) $post->ID;
        $m = $meta[$id] ?? [];
        $t = $terms[$id] ?? [];
        $name = self::decode((string) $post->post_title);
        $description = self::autop((string) $post->post_content);
        $short = self::autop((string) $post->post_excerpt);

        $images = [];
        foreach ([(int) ($m['_thumbnail_id'] ?? 0), ...array_map('intval', explode(',', $m['_product_image_gallery'] ?? ''))] as $imageId) {
            if ($imageId > 0 && ! isset($images[$imageId]) && ($image = $this->image($imageId))) {
                $images[$imageId] = $image;
            }
        }

        $attributes = $this->productAttributes($m['_product_attributes'] ?? '', $t);
        $variations = [];
        foreach ($variationPosts as $variation) {
            $variations[] = $this->variation($variation, $meta[(int) $variation->ID] ?? [], $attributes);
        }

        $type = collect($t['product_type'] ?? [])->pluck('slug')->first() ?? 'simple';
        $visibility = collect($t['product_visibility'] ?? [])->pluck('slug')->all();

        return [
            'id' => $id,
            'type' => (string) $type,
            'status' => (string) $post->post_status,
            'name' => $name,
            'slug' => (string) $post->post_name,
            'menu_order' => (int) $post->menu_order,
            'featured' => in_array('featured', $visibility, true),
            'sku' => trim($m['_sku'] ?? '') ?: null,
            'description' => $description,
            'short_description' => $short,
            ...$this->priceAndStock($m),
            'categories' => array_map(fn ($term) => ['id' => (int) $term->term_id], $t['product_cat'] ?? []),
            'images' => array_values($images),
            'attributes' => $attributes,
            'variations' => $variations,
            'translations' => $this->translations(['name' => $name, 'description' => $description, 'short_description' => $short]),
        ];
    }

    /**
     * @param  array<string, string>  $m
     * @param  list<array<string, mixed>>  $attributes
     * @return array<string, mixed>
     */
    private function variation(object $post, array $m, array $attributes): array
    {
        $values = [];
        foreach ($attributes as $attribute) {
            $raw = $m['attribute_'.$attribute['key']] ?? '';
            // Taxonomy attributes store the term slug, local ones the value text.
            $values[$attribute['key']] = $attribute['taxonomy'] ? rawurldecode($raw) : self::decode($raw);
        }

        $imageId = (int) ($m['_thumbnail_id'] ?? 0);

        return [
            'id' => (int) $post->ID,
            'menu_order' => (int) $post->menu_order,
            'is_active' => $post->post_status === 'publish',
            'sku' => trim($m['_sku'] ?? '') ?: null,
            ...$this->priceAndStock($m),
            'attributes' => $values,
            'image' => $imageId > 0 ? $this->image($imageId) : null,
            'description' => self::autop($m['_variation_description'] ?? ''),
        ];
    }

    /**
     * @param  array<string, string>  $m
     * @return array<string, mixed>
     */
    private function priceAndStock(array $m): array
    {
        $regular = self::minor($m['_regular_price'] ?? null) ?? self::minor($m['_price'] ?? null);
        $sale = self::minor($m['_sale_price'] ?? null);
        $from = (int) ($m['_sale_price_dates_from'] ?? 0);
        $to = (int) ($m['_sale_price_dates_to'] ?? 0);
        $stockStatus = (string) ($m['_stock_status'] ?? 'instock');
        $manage = ($m['_manage_stock'] ?? 'no') === 'yes';
        $weight = is_numeric($m['_weight'] ?? null) ? (float) $m['_weight'] : null;
        $unit = self::GRAMS_PER_UNIT[$this->option('woocommerce_weight_unit') ?? 'kg'] ?? 1000;

        return [
            'prices' => [
                'regular_price' => (string) ($regular ?? 0),
                'sale_price' => (string) ($sale ?? 0),
                'price' => (string) ($regular ?? 0),
                'currency_minor_unit' => 2,
            ],
            'on_sale' => $sale !== null && $regular !== null && $sale < $regular,
            'sale_starts_at' => $from > 0 ? $from : null,
            'sale_ends_at' => $to > 0 ? $to : null,
            'is_in_stock' => $stockStatus !== 'outofstock',
            'stock_status' => $stockStatus,
            'manage_stock' => $manage,
            'stock_quantity' => $manage && is_numeric($m['_stock'] ?? null) ? (int) $m['_stock'] : null,
            'backorders' => ($m['_backorders'] ?? 'no') !== 'no',
            'weight_grams' => $weight !== null && $weight > 0 ? (int) round($weight * $unit) : null,
        ];
    }

    /**
     * Decodes _product_attributes (PHP-serialized; decoded WITHOUT objects) into a list of attributes.
     *
     * @param  array<string, list<object>>  $terms  taxonomy => terms assigned to the product
     * @return list<array{key: string, name: string, taxonomy: ?string, values: list<array{slug: ?string, name: string}>, visible: bool, variation: bool, position: int}>
     */
    private function productAttributes(string $serialized, array $terms): array
    {
        $data = $serialized === '' ? [] : @unserialize($serialized, ['allowed_classes' => false, 'max_depth' => 8]);
        if (! is_array($data)) {
            return [];
        }

        $out = [];
        foreach ($data as $key => $attribute) {
            if (! is_array($attribute)) {
                continue;
            }
            $isTaxonomy = (bool) ($attribute['is_taxonomy'] ?? false);
            $name = (string) ($attribute['name'] ?? $key);

            $values = $isTaxonomy
                ? array_map(fn ($term) => ['slug' => rawurldecode((string) $term->slug), 'name' => self::decode((string) $term->name)], $terms[$name] ?? [])
                : array_values(array_filter(array_map(
                    fn ($v) => ['slug' => null, 'name' => self::decode(trim($v))],
                    explode(self::DELIMITER, (string) ($attribute['value'] ?? '')),
                ), fn ($v) => $v['name'] !== ''));

            $out[] = [
                'key' => (string) $key,
                'name' => $isTaxonomy ? $name : self::decode($name),
                'taxonomy' => $isTaxonomy ? $name : null,
                'values' => $values,
                'visible' => (bool) ($attribute['is_visible'] ?? true),
                'variation' => (bool) ($attribute['is_variation'] ?? false),
                'position' => (int) ($attribute['position'] ?? 0),
            ];
        }

        usort($out, fn ($a, $b) => $a['position'] <=> $b['position']);

        return $out;
    }

    /**
     * Store API image shape. The URL is the file's public address on the source site: it is the stable
     * identity of the image (media custom property + seed snapshot); the bytes come from the local uploads copy.
     *
     * @return array{id: int, src: string, alt: ?string}|null
     */
    private function image(int $id): ?array
    {
        $attachment = $this->attachments()[$id] ?? null;
        if ($attachment === null) {
            return null;
        }

        $path = implode('/', array_map('rawurlencode', explode('/', $attachment['file'])));

        return ['id' => $id, 'src' => $this->siteUrl().'/wp-content/uploads/'.$path, 'alt' => $attachment['alt']];
    }

    /** @return array<int, array{file: string, alt: ?string}> */
    private function attachments(): array
    {
        if ($this->attachments !== null) {
            return $this->attachments;
        }

        $this->attachments = [];
        $rows = $this->table('postmeta')->whereIn('meta_key', ['_wp_attached_file', '_wp_attachment_image_alt'])->get(['post_id', 'meta_key', 'meta_value']);
        foreach ($rows->groupBy('post_id') as $postId => $meta) {
            $file = (string) $meta->firstWhere('meta_key', '_wp_attached_file')?->meta_value;
            // Relative path inside uploads only: no scheme, no absolute path, no parent segments.
            if ($file === '' || str_contains($file, '..') || str_contains($file, ':') || str_starts_with($file, '/') || str_contains($file, "\0")) {
                continue;
            }
            $alt = trim((string) $meta->firstWhere('meta_key', '_wp_attachment_image_alt')?->meta_value);
            $this->attachments[(int) $postId] = ['file' => $file, 'alt' => $alt === '' ? null : self::decode($alt)];
        }

        return $this->attachments;
    }

    /**
     * @param  array<string, ?string>  $fields  field => Arabic (default-language) text
     * @return array<string, array<string, string>> locale => field => translation
     */
    private function translations(array $fields): array
    {
        $out = [];
        foreach ($this->dictionaries() as $locale => $dictionary) {
            foreach ($fields as $field => $value) {
                $translated = in_array($field, ['description', 'short_description'], true)
                    ? $dictionary->html($value)
                    : $dictionary->text($value);
                if ($translated !== null) {
                    $out[$locale][$field] = $translated;
                }
            }
        }

        return $out;
    }

    /**
     * TranslatePress keeps one table per language pair: {prefix}trp_dictionary_{default}_{language}.
     * Only languages this app serves are read (he_IL => he).
     *
     * @return array<string, TranslatePressDictionary>
     */
    private function dictionaries(): array
    {
        if ($this->dictionaries !== null) {
            return $this->dictionaries;
        }

        $this->dictionaries = [];
        $locales = array_diff((array) config('translatable.locales'), ['ar']);
        $settings = @unserialize((string) $this->table('options')->where('option_name', 'trp_settings')->value('option_value'), ['allowed_classes' => false, 'max_depth' => 4]);
        $default = strtolower((string) (is_array($settings) ? ($settings['default-language'] ?? 'ar') : 'ar'));
        $tablePrefix = $this->prefix.'trp_dictionary_'.$default.'_';
        $tables = $this->db->table('sqlite_master')->where('type', 'table')->pluck('name')
            ->filter(fn ($name) => str_starts_with(strtolower((string) $name), strtolower($tablePrefix)));

        foreach ($tables as $table) {
            // e.g. wp_trp_dictionary_ar_he_il => he
            $locale = substr(strtolower(substr((string) $table, strlen($tablePrefix))), 0, 2);
            if (! in_array($locale, $locales, true)) {
                continue;
            }

            $entries = $this->db->table((string) $table)->where('translated', '!=', '')->where('status', '!=', '0')
                ->pluck('translated', 'original');
            $this->dictionaries[$locale] = new TranslatePressDictionary($entries);
        }

        return $this->dictionaries;
    }

    /** @return list<object> */
    private function terms(string $taxonomy): array
    {
        return $this->table('terms', 't')
            ->join($this->prefix.'term_taxonomy as tt', 'tt.term_id', '=', 't.term_id')
            ->where('tt.taxonomy', $taxonomy)
            ->orderByRaw('CAST(t.term_id AS INTEGER)')
            ->get(['t.term_id', 't.name', 't.slug', 'tt.parent', 'tt.description', 'tt.term_taxonomy_id'])->all();
    }

    /** @return array<int, array<string, string>> term id => meta */
    private function termMeta(): array
    {
        $out = [];
        foreach ($this->table('termmeta')->get(['term_id', 'meta_key', 'meta_value']) as $row) {
            $out[(int) $row->term_id][(string) $row->meta_key] ??= (string) $row->meta_value;
        }

        return $out;
    }

    /**
     * @param  list<string>  $ids
     * @return array<int, array<string, string>> post id => meta (first value per key)
     */
    private function postMeta(array $ids): array
    {
        $out = [];
        foreach (array_chunk($ids, 500) as $chunk) {
            foreach ($this->table('postmeta')->whereIn('post_id', $chunk)->get(['post_id', 'meta_key', 'meta_value']) as $row) {
                $out[(int) $row->post_id][(string) $row->meta_key] ??= (string) $row->meta_value;
            }
        }

        return $out;
    }

    /**
     * @param  list<string>  $ids
     * @return array<int, array<string, list<object>>> post id => taxonomy => terms
     */
    private function objectTerms(array $ids): array
    {
        $out = [];
        foreach (array_chunk($ids, 500) as $chunk) {
            $rows = $this->table('term_relationships', 'r')
                ->join($this->prefix.'term_taxonomy as tt', 'tt.term_taxonomy_id', '=', 'r.term_taxonomy_id')
                ->join($this->prefix.'terms as t', 't.term_id', '=', 'tt.term_id')
                ->whereIn('r.object_id', $chunk)
                ->orderByRaw('CAST(r.term_order AS INTEGER)')->orderByRaw('CAST(t.term_id AS INTEGER)')
                ->get(['r.object_id', 'tt.taxonomy', 't.term_id', 't.name', 't.slug']);
            foreach ($rows as $row) {
                $out[(int) $row->object_id][(string) $row->taxonomy][] = $row;
            }
        }

        return $out;
    }

    private function productCountIn(int $termId): int
    {
        return $this->table('term_relationships', 'r')
            ->join($this->prefix.'term_taxonomy as tt', 'tt.term_taxonomy_id', '=', 'r.term_taxonomy_id')
            ->join($this->prefix.'posts as p', 'p.ID', '=', 'r.object_id')
            ->where('tt.term_id', (string) $termId)->where('tt.taxonomy', 'product_cat')
            ->where('p.post_type', 'product')->whereNotIn('p.post_status', ['trash', 'auto-draft'])
            ->count();
    }

    private function table(string $name, ?string $alias = null): Builder
    {
        return $this->db->table($this->prefix.$name.($alias ? " as {$alias}" : ''));
    }

    /** "12.5" (major units, as WooCommerce stores prices) => 1250 agorot; null when empty/invalid. */
    private static function minor(?string $value): ?int
    {
        $value = trim((string) $value);

        return is_numeric($value) ? (int) round(((float) $value) * 100) : null;
    }

    private static function decode(string $value): string
    {
        return trim(html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    /**
     * WordPress stores plain-text descriptions and adds paragraphs on output (wpautop); do the same so the
     * text survives sanitizing. Shortcodes ([gallery …]) have no meaning outside WordPress and are dropped.
     */
    private static function autop(string $text): ?string
    {
        $text = trim((string) preg_replace('/\[\/?[a-z][a-z0-9_-]*(?:\s[^\]]*)?\]/i', '', str_replace("\r\n", "\n", $text)));
        if ($text === '') {
            return null;
        }
        if (preg_match('/<(p|div|ul|ol|h[1-6]|table|blockquote)\b/i', $text) === 1) {
            return $text;
        }

        $paragraphs = preg_split('/\n\s*\n/', $text) ?: [];

        return implode("\n", array_map(fn ($p) => '<p>'.nl2br(trim($p), false).'</p>', array_filter($paragraphs, fn ($p) => trim($p) !== '')));
    }
}
