<?php

namespace App\Console\Commands;

use App\Actions\Products\SplitVariableProduct;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Models\Product;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Owner's decision (2026-12-09): every variant is shown as its own product. Draft variable products are skipped
 * unless --include-drafts (Selk's draft chenille product duplicates the 41 chenille products that already exist).
 */
#[Signature('catalog:split-variants {--dry-run : List what would change, change nothing} {--include-drafts : Also split draft products}')]
#[Description('Turn every variant of every variable product into its own simple product')]
class CatalogSplitVariants extends Command
{
    public function handle(SplitVariableProduct $split): int
    {
        $products = Product::query()
            ->where('type', ProductType::Variable)
            ->when(! $this->option('include-drafts'), fn ($q) => $q->where('status', '!=', ProductStatus::Draft))
            ->with(['translations', 'variants.terms.translations'])
            ->orderBy('id')
            ->get();

        if ($products->isEmpty()) {
            $this->info('No variable products to split.');

            return self::SUCCESS;
        }

        $rows = [];
        foreach ($products as $product) {
            $name = (string) $product->translate('ar', true)?->getAttribute('name');

            if ($this->option('dry-run')) {
                $rows[] = [$product->id, $name, $product->variants->count(), $product->variants->map->label()->implode('، ')];

                continue;
            }

            $created = $split->handle($product);
            $rows[] = [$product->id, $name, count($created), collect($created)->map(fn (Product $p) => "#{$p->id}")->implode(' ')];
        }

        $this->table(['Product', 'Name', 'Variants', $this->option('dry-run') ? 'Labels' : 'New products'], $rows);
        $this->info($this->option('dry-run') ? 'Dry run: nothing changed.' : 'Split '.count($rows).' products. Old pages 301 to their category.');

        return self::SUCCESS;
    }
}
