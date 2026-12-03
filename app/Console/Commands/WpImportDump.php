<?php

namespace App\Console\Commands;

use App\Jobs\ImportRemoteImage;
use App\Migration\Woo\WooImporter;
use App\Migration\Woo\WpDumpSource;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

/**
 * Same mapping as woo:migrate (WooImporter), but the rows come from an offline WordPress database dump
 * (converted to SQLite) and the images from a local copy of wp-content/uploads — no network access.
 * Idempotent: keyed by the WooCommerce ids, so a re-run updates in place.
 */
#[Signature('wp:import-dump
    {sqlite : The WordPress dump as a SQLite file}
    {uploads : Local copy of wp-content/uploads}
    {--prefix=wp_ : WordPress table prefix}
    {--dry-run : Map everything and report, write nothing}
    {--no-images : Skip images}')]
#[Description('Import categories, attributes, products, variations and images from a WordPress/WooCommerce dump (idempotent)')]
class WpImportDump extends Command
{
    public function handle(): int
    {
        $uploads = realpath((string) $this->argument('uploads'));
        if ($uploads === false || ! is_dir($uploads)) {
            $this->components->error('Uploads folder not found: '.$this->argument('uploads'));

            return self::FAILURE;
        }

        try {
            $source = WpDumpSource::open((string) $this->argument('sqlite'), (string) $this->option('prefix'));
            $siteUrl = $source->siteUrl();
        } catch (Throwable $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        // Bulk import: thousands of rows would bury the human audit trail.
        activity()->disableLogging();
        // Images are the source site's URLs, read from the local uploads copy (RemoteImageDownloader).
        config(['services.woocommerce.uploads_path' => $uploads, 'services.woocommerce.base_url' => $siteUrl]);

        $dryRun = (bool) $this->option('dry-run');
        $withImages = ! $dryRun && ! $this->option('no-images');
        $importer = new WooImporter($dryRun, bilingualNames: false);
        $counts = ['categories' => 0, 'attribute terms' => 0, 'products' => 0, 'variants' => 0, 'images' => 0, 'image errors' => 0, 'warnings' => 0, 'errors' => 0];

        $counts['attribute terms'] = $importer->importAttributes($source->attributes());
        $categories = $source->categories();
        $counts['categories'] = $importer->importCategories($categories);

        if ($withImages) {
            foreach ($categories as $row) {
                $id = Category::query()->where('source_id', $row['id'])->value('id');
                if ($id && $row['image']) {
                    $this->attach(new ImportRemoteImage(Category::class, $id, $row['image']['src'], 'image', 0, $row['image']['alt']), $counts);
                }
            }
        }

        $products = $source->products();
        $bar = $this->output->createProgressBar(count($products));

        foreach ($products as $row) {
            try {
                $result = $importer->importProduct($row);
                $counts['products']++;
                $counts['variants'] += $result['product']?->variants()->count() ?? 0;

                foreach ($result['warnings'] as $warning) {
                    $counts['warnings']++;
                    $importer->logWarning((int) $row['id'], $warning);
                }

                if ($withImages && $result['product']) {
                    foreach (array_values($row['images']) as $position => $image) {
                        $this->attach(new ImportRemoteImage(Product::class, $result['product']->id, $image['src'], 'gallery', $position, $image['alt']), $counts);
                    }
                    foreach ($result['variant_images'] as $variantId => $image) {
                        $this->attach(new ImportRemoteImage(ProductVariant::class, $variantId, $image['src'], 'image', 0, $image['alt']), $counts);
                    }
                }
            } catch (Throwable $e) {
                $counts['errors']++;
                $importer->logWarning((int) $row['id'], 'ERROR '.$e->getMessage());
            }
            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);

        $this->table(['Result', 'Count'], collect($counts)->map(fn ($v, $k) => [$k, $v])->values()->all());
        $coverage = collect($source->translationCoverage())->map(fn ($n, $locale) => "{$locale}: {$n}")->implode(', ');
        $this->line('TranslatePress dictionaries: '.($coverage !== '' ? $coverage : 'none in the dump'));
        $this->components->info(($dryRun ? '[dry-run] nothing written. ' : '').'Details: storage/logs/woo-migration.log. Next: php artisan wp:verify-dump');

        return $counts['errors'] > 0 || $counts['image errors'] > 0 ? self::FAILURE : self::SUCCESS;
    }

    /** @param array<string, int> $counts */
    private function attach(ImportRemoteImage $job, array &$counts): void
    {
        try {
            dispatch_sync($job);
            $counts['images']++;
        } catch (Throwable $e) {
            $counts['image errors']++;
            $job->failed($e);
        }
    }
}
