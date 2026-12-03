<?php

namespace Tests\Support;

use Illuminate\Support\Facades\File;
use PDO;

/**
 * A tiny WordPress/WooCommerce dump in the shape wpparse.py produces (SQLite, every column TEXT),
 * plus a wp-content/uploads folder with real PNG files. Mirrors the Selk catalog's cases:
 * an empty default category, a pa_color simple product, a variable product with a local "اللون"
 * attribute, a draft "variable" product without variations, and TranslatePress Hebrew strings.
 */
final class WpDumpFixture
{
    public readonly string $dir;

    public readonly string $sqlite;

    public readonly string $uploads;

    public readonly string $siteUrl;

    private PDO $pdo;

    public function __construct()
    {
        $this->dir = storage_path('framework/testing/wp-dump-'.bin2hex(random_bytes(6)));
        $this->sqlite = $this->dir.'/dump.sqlite';
        $this->uploads = $this->dir.'/uploads';
        $this->siteUrl = 'https://shop-'.bin2hex(random_bytes(4)).'.example.test';
        File::ensureDirectoryExists($this->uploads.'/2026/11');

        $this->pdo = new PDO('sqlite:'.$this->sqlite);
        $this->schema();
        $this->seed();
        unset($this->pdo);
    }

    public function exec(string $sql, array $params = []): void
    {
        $pdo = new PDO('sqlite:'.$this->sqlite);
        $pdo->prepare($sql)->execute($params);
    }

    /** Removes the folder and the image cache entries this fixture's URLs created. */
    public function cleanup(): void
    {
        foreach (['white.png', 'white-detail.png', 'ribbon-white.png', 'wire-cat.png'] as $file) {
            File::delete(glob(storage_path('app/private/woo-image-cache/'.sha1($this->siteUrl.'/wp-content/uploads/2026/11/'.$file)).'.*') ?: []);
        }
        File::deleteDirectory($this->dir);
    }

    private function schema(): void
    {
        $tables = [
            'wp_options' => ['option_id', 'option_name', 'option_value', 'autoload'],
            'wp_posts' => ['ID', 'post_author', 'post_date', 'post_content', 'post_title', 'post_excerpt', 'post_status', 'post_name', 'post_parent', 'guid', 'menu_order', 'post_type', 'post_mime_type'],
            'wp_postmeta' => ['meta_id', 'post_id', 'meta_key', 'meta_value'],
            'wp_terms' => ['term_id', 'name', 'slug', 'term_group'],
            'wp_term_taxonomy' => ['term_taxonomy_id', 'term_id', 'taxonomy', 'description', 'parent', 'count'],
            'wp_term_relationships' => ['object_id', 'term_taxonomy_id', 'term_order'],
            'wp_termmeta' => ['meta_id', 'term_id', 'meta_key', 'meta_value'],
            'wp_woocommerce_attribute_taxonomies' => ['attribute_id', 'attribute_name', 'attribute_label', 'attribute_type', 'attribute_orderby', 'attribute_public'],
            'wp_trp_dictionary_ar_he_il' => ['id', 'original', 'translated', 'status', 'block_type', 'original_id'],
        ];
        foreach ($tables as $table => $columns) {
            $this->pdo->exec("CREATE TABLE \"{$table}\" (".implode(',', array_map(fn ($c) => "\"{$c}\"", $columns)).')');
        }
    }

    private function seed(): void
    {
        foreach (['siteurl' => $this->siteUrl, 'home' => $this->siteUrl, 'default_product_cat' => '17', 'woocommerce_weight_unit' => 'kg'] as $name => $value) {
            $this->insert('wp_options', ['option_name' => $name, 'option_value' => $value]);
        }

        // Terms: [id, name, slug, taxonomy, description]
        foreach ([
            [17, 'Uncategorised', 'uncategorised', 'product_cat', ''],
            [54, 'اسلاك وبرية', 'floral-wire', 'product_cat', 'أسلاك وبرية مرنة.'],
            [60, 'شبر', 'ribbon', 'product_cat', ''],
            [28, 'أبيض', 'white', 'pa_color', ''],
            [32, 'أسود', 'black', 'pa_color', ''],
            [2, 'simple', 'simple', 'product_type', ''],
            [4, 'variable', 'variable', 'product_type', ''],
            [8, 'featured', 'featured', 'product_visibility', ''],
        ] as [$id, $name, $slug, $taxonomy, $description]) {
            $this->insert('wp_terms', ['term_id' => $id, 'name' => $name, 'slug' => $slug, 'term_group' => '0']);
            $this->insert('wp_term_taxonomy', ['term_taxonomy_id' => $id, 'term_id' => $id, 'taxonomy' => $taxonomy, 'description' => $description, 'parent' => '0', 'count' => '0']);
        }
        foreach ([[54, 'order', '2'], [54, 'thumbnail_id', '903'], [60, 'order', '1'], [28, 'cfvsw_color', '#ffffff'], [28, 'order', '1'], [32, 'cfvsw_color', '#1A1A1A'], [32, 'order', '2']] as [$term, $key, $value]) {
            $this->insert('wp_termmeta', ['term_id' => $term, 'meta_key' => $key, 'meta_value' => $value]);
        }
        $this->insert('wp_woocommerce_attribute_taxonomies', ['attribute_id' => '1', 'attribute_name' => 'color', 'attribute_label' => 'اللون', 'attribute_type' => 'select', 'attribute_orderby' => 'menu_order', 'attribute_public' => '0']);

        // Attachments with real image files.
        foreach ([900 => 'white.png', 901 => 'white-detail.png', 902 => 'ribbon-white.png', 903 => 'wire-cat.png'] as $id => $file) {
            $this->post($id, 'attachment', 'inherit', $file, '', ['_wp_attached_file' => "2026/11/{$file}"]);
            $image = imagecreatetruecolor(8, 8);
            imagepng($image, "{$this->uploads}/2026/11/{$file}");
            imagedestroy($image);
        }

        // Simple product with a global colour term, sale price, managed stock and a weight in kg.
        $this->post(405, 'product', 'publish', 'أسلاك وبرية أبيض', '<p>سلك أبيض</p>', [
            '_sku' => 'CHN-WHITE', '_regular_price' => '8', '_sale_price' => '6.5', '_price' => '6.5', '_manage_stock' => 'yes', '_stock' => '12',
            '_stock_status' => 'instock', '_weight' => '0.25', '_thumbnail_id' => '900', '_product_image_gallery' => '901,900',
            '_product_attributes' => serialize(['pa_color' => ['name' => 'pa_color', 'value' => '', 'position' => 0, 'is_visible' => 1, 'is_variation' => 0, 'is_taxonomy' => 1]]),
        ], slug: 'chenille-white', menuOrder: 3);
        $this->relate(405, [2, 54, 28, 8]);

        // Variable product whose colours are a LOCAL attribute (values typed without hamza, one new colour).
        $local = rawurlencode('اللون');
        $this->post(309, 'product', 'publish', 'شبر 1 سم Just For You', '<p>شبر ناعم</p><script>alert(1)</script>', [
            '_product_attributes' => serialize([strtolower($local) => ['name' => 'اللون', 'value' => 'ابيض | اسود | موف', 'position' => 0, 'is_visible' => 1, 'is_variation' => 1, 'is_taxonomy' => 0]]),
            '_stock_status' => 'instock', '_thumbnail_id' => '902',
        ], slug: strtolower(rawurlencode('شبر-1-سم-just-for-you')));
        $this->relate(309, [4, 60]);
        foreach ([[310, 'ابيض', '10', '', 'yes', '100', 'instock', '902'], [311, 'اسود', '10', '9', 'no', '', 'instock', ''], [312, 'موف', '10', '', 'no', '', 'outofstock', '']] as $i => [$id, $value, $regular, $sale, $manage, $stock, $status, $thumb]) {
            $this->post($id, 'product_variation', 'publish', "شبر - {$value}", '', array_filter([
                'attribute_'.strtolower($local) => $value, '_regular_price' => $regular, '_sale_price' => $sale, '_price' => $sale ?: $regular,
                '_manage_stock' => $manage, '_stock' => $stock, '_stock_status' => $status, '_thumbnail_id' => $thumb,
            ], fn ($v) => $v !== ''), parent: 309, menuOrder: $i + 1);
        }

        // Draft "variable" product without variations, no slug, no category.
        $this->post(337, 'product', 'draft', 'تب فلاور', '', ['_stock_status' => 'outofstock', '_product_attributes' => serialize([])]);
        $this->relate(337, [4]);

        foreach ([['أسلاك وبرية أبيض', 'חוטי שניל לבן'], ['سلك أبيض', 'חוט לבן'], ['اسلاك وبرية', 'חוטי שניל'], ['أبيض', 'לבן'], ['اللون', 'צבע'], ['شبر', '']] as $i => [$original, $translated]) {
            $this->insert('wp_trp_dictionary_ar_he_il', ['id' => $i + 1, 'original' => $original, 'translated' => $translated, 'status' => $translated === '' ? '0' : '2', 'block_type' => '0', 'original_id' => $i + 1]);
        }
    }

    /** @param array<string, string> $meta */
    private function post(int $id, string $type, string $status, string $title, string $content, array $meta, string $slug = '', int $parent = 0, int $menuOrder = 0): void
    {
        $this->insert('wp_posts', [
            'ID' => $id, 'post_author' => '1', 'post_date' => '2026-11-01 10:00:00', 'post_content' => $content, 'post_title' => $title,
            'post_excerpt' => '', 'post_status' => $status, 'post_name' => $slug, 'post_parent' => $parent, 'guid' => '',
            'menu_order' => $menuOrder, 'post_type' => $type, 'post_mime_type' => $type === 'attachment' ? 'image/png' : '',
        ]);
        foreach ($meta as $key => $value) {
            $this->insert('wp_postmeta', ['post_id' => $id, 'meta_key' => $key, 'meta_value' => $value]);
        }
    }

    /** @param list<int> $termIds */
    private function relate(int $objectId, array $termIds): void
    {
        foreach ($termIds as $termId) {
            $this->insert('wp_term_relationships', ['object_id' => $objectId, 'term_taxonomy_id' => $termId, 'term_order' => '0']);
        }
    }

    /** @param array<string, int|string> $row values stored as TEXT, like the real dump */
    private function insert(string $table, array $row): void
    {
        $columns = implode(',', array_map(fn ($c) => "\"{$c}\"", array_keys($row)));
        $this->pdo->prepare("INSERT INTO \"{$table}\" ({$columns}) VALUES (".implode(',', array_fill(0, count($row), '?')).')')
            ->execute(array_map('strval', array_values($row)));
    }
}
