<?php

namespace App\Console\Commands;

use App\Migration\Woo\RemoteImageDownloader;
use App\Settings\GeneralSettings;
use App\Settings\HomeSettings;
use App\Support\SiteIcons;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Spatie\Image\Enums\Fit;
use Spatie\Image\Image;
use Throwable;

/**
 * The source site's branding and homepage visuals: hero photo (WebP, 2 widths), logo and site icon,
 * then the favicon/home-screen icons. With an uploads folder (argument or WOO_UPLOADS_PATH) the files are
 * read locally; otherwise they are downloaded from WOO_BASE_URL (HTTPS, same host only).
 */
#[Signature('woo:import-home-assets {uploads? : Local copy of wp-content/uploads (default: WOO_UPLOADS_PATH)}')]
#[Description('Import the source homepage hero, logo and site icon (optimized) and regenerate the site icons')]
class WooImportHomeAssets extends Command
{
    private const HERO = '2026/06/hero-bg.jpg';

    private const LOGO = '2026/08/selk-logo.png';

    private const SITE_ICON = '2026/08/selk-site-icon.png';

    public function handle(RemoteImageDownloader $downloader, HomeSettings $home, GeneralSettings $general): int
    {
        if ($uploads = $this->argument('uploads')) {
            config(['services.woocommerce.uploads_path' => $uploads]);
        }

        $base = rtrim((string) config('services.woocommerce.base_url'), '/').'/wp-content/uploads/';
        $disk = Storage::disk('public');
        $disk->makeDirectory('branding');

        try {
            $hero = [];
            foreach ([960, 1920] as $width) {
                $hero[(string) $width] = $this->optimize($downloader, $base.self::HERO, "home/hero-{$width}.webp", $width);
            }
            $home->hero_image = $hero;
            $home->brand_logos = [];
            $home->spotlight_images = [];
            $home->spotlight_category_id = null;
            $home->save();

            // Logo and icon kept as PNG (transparency, crisp edges), capped at 2× display size.
            Image::load($downloader->download($base.self::LOGO)['path'])->fit(Fit::Max, 512, 512)->save($disk->path('branding/logo.png'));
            Image::load($downloader->download($base.self::SITE_ICON)['path'])->fit(Fit::Max, 512, 512)->save($disk->path('branding/favicon.png'));
            $general->logo_path = 'branding/logo.png';
            $general->favicon_path = 'branding/favicon.png';
            $general->save();
        } catch (Throwable $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        SiteIcons::generate();
        $this->components->info('Imported: hero (2 sizes), logo, site icon; site icons regenerated.');

        return self::SUCCESS;
    }

    /** Writes a WebP derivative (never upscaled) of the original and returns its public path. */
    private function optimize(RemoteImageDownloader $downloader, string $url, string $target, int $width): string
    {
        $file = $downloader->download($url);
        $disk = Storage::disk('public');
        $disk->makeDirectory(dirname($target));

        Image::load($file['path'])->fit(Fit::Max, $width, $width * 2)->format('webp')->quality(82)->save($disk->path($target));

        return $target;
    }
}
