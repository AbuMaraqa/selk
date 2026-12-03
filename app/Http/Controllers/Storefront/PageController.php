<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Settings\ContactSettings;
use App\Settings\LegalPagesSettings;
use App\Support\RichText;
use App\Support\Seo\JsonLd;
use App\Support\Seo\SeoData;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/** Static storefront pages (about copy in lang files; contact data from ContactSettings; policies from LegalPagesSettings). */
class PageController extends Controller
{
    public function contact(ContactSettings $contact): Response
    {
        $locale = app()->getLocale();

        return Inertia::render('Storefront/Pages/Contact', [
            'contact' => [
                'phone_lines' => $contact->phoneLinesFor($locale) ?: ($contact->phone ? [['number' => $contact->phone, 'label' => null]] : []),
                'whatsapp' => $contact->whatsapp,
                'email' => $contact->email,
                'locations' => $contact->locationsFor($locale),
                'social' => array_filter($contact->social_links),
            ],
            'seo' => SeoData::make(__('storefront.contact_us'), __('storefront.contact_intro'))
                ->forCurrentRoute()
                ->withJsonLd(JsonLd::organization()),
        ]);
    }

    /** Returns / terms / privacy: title, sanitized body and last update from LegalPagesSettings. */
    public function legal(LegalPagesSettings $pages, string $page): Response
    {
        $content = $pages->page($page, app()->getLocale());
        $body = RichText::clean($content['body']);

        return Inertia::render('Storefront/Pages/Show', [
            'page' => ['title' => $content['title'], 'body' => $body, 'updated_at' => $content['updated_at']],
            'seo' => SeoData::make($content['title'], Str::limit(trim((string) preg_replace('/\s+/u', ' ', strip_tags((string) $body))), 155))
                ->forCurrentRoute(),
        ]);
    }

    public function about(): Response
    {
        return Inertia::render('Storefront/Pages/About', [
            'seo' => SeoData::make(__('storefront.about_us'), __('storefront.about_lead'))->forCurrentRoute(),
        ]);
    }
}
