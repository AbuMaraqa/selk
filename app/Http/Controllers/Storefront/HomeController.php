<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Resources\Storefront\CategoryResource;
use App\Http\Resources\Storefront\ProductCardResource;
use App\Models\Category;
use App\Models\Product;
use App\Settings\HomeSettings;
use App\Settings\SeoSettings;
use App\Support\Seo\JsonLd;
use App\Support\Seo\SeoData;
use Illuminate\Database\Eloquent\Builder;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Homepage data for the Selk layout: hero, categories, new arrivals, offers and products the owner
 * flagged as featured. Every product list may be empty; the page then omits that section.
 */
class HomeController extends Controller
{
    private const CARD_RELATIONS = ['translations', 'activeVariants', 'media', 'categories.translations'];

    private const RAIL_SIZE = 8;

    public function __invoke(SeoSettings $seo, HomeSettings $home): Response
    {
        $locale = app()->getLocale();

        return Inertia::render('Storefront/Home/Index', [
            'hero' => [
                'title' => $home->hero_title[$locale] ?? $home->hero_title['ar'] ?? '',
                'subtitle' => $home->hero_subtitle[$locale] ?? $home->hero_subtitle['ar'] ?? '',
                'image' => $this->responsive($home->hero_image),
            ],
            'categories' => CategoryResource::collection(
                Category::query()->active()->whereNull('parent_id')->ordered()
                    ->with(['translations', 'media'])
                    ->withCount(['products' => fn ($q) => $q->published()])
                    ->get()
                    ->filter(fn (Category $c) => $c->products_count > 0)
                    ->values(),
            ),
            'newArrivals' => ProductCardResource::collection(
                $this->published()->latest('published_at')->latest('id')->limit(self::RAIL_SIZE)->get(),
            ),
            // Only what the owner marked as featured: no top-up, the section is hidden when empty.
            'featured' => ProductCardResource::collection(
                $this->published()->where('is_featured', true)->orderBy('sort_order')->latest('id')->limit(self::RAIL_SIZE)->get(),
            ),
            'offers' => ProductCardResource::collection(
                $this->published()->whereHas('activeVariants', fn (Builder $q) => $q->whereNotNull('sale_price')->whereColumn('sale_price', '<', 'regular_price'))
                    ->latest('id')->limit(self::RAIL_SIZE)->get(),
            ),
            'seo' => SeoData::make($seo->home_title[$locale] ?? $seo->home_title['ar'], $seo->home_description[$locale] ?? null)
                ->forCurrentRoute()
                ->image(($hero = end($home->hero_image)) ? asset('storage/'.$hero) : null)
                ->withJsonLd(JsonLd::organization())
                ->withJsonLd(JsonLd::website()),
        ]);
    }

    private function published(): Builder
    {
        return Product::query()->published()->with(self::CARD_RELATIONS);
    }

    /** @param array<string, string> $byWidth */
    private function responsive(array $byWidth): ?array
    {
        if ($byWidth === []) {
            return null;
        }

        ksort($byWidth, SORT_NUMERIC);

        return [
            'src' => asset('storage/'.end($byWidth)),
            'srcset' => collect($byWidth)->map(fn ($path, $width) => asset('storage/'.$path)." {$width}w")->implode(', '),
        ];
    }
}
