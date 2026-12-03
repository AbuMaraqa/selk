# Selk catalog import report (step 1B)

Author: senior-laravel-engineer. Date: 2026-12-02.
Source: `c:\xampp\htdocs\projects\yazeed-source\yazeed_wp.sqlite` (the MySQL dump `yazeed_maraq.sql` parsed by `wpparse.py`) and the local `yazeed.maraqatech.com\wp-content\uploads\`. No network access to the live site was used.

## 1. What was built

The existing Woo pipeline was extended. There is no second pipeline: the dump is a new **source** that feeds the same `WooImporter`.

| Piece | File | What it does |
|---|---|---|
| Dump source | `app/Migration/Woo/WpDumpSource.php` | Opens the SQLite dump **read-only** and checks the SQLite header. Yields rows in the Store API shape `WooImporter` already maps. Adds the fields the public API never exposed: drafts, menu order, featured flag, `_manage_stock`/`_stock`/`_stock_status`/backorders, weight (converted to grams from `woocommerce_weight_unit`), `_product_attributes` (decoded with `unserialize(..., allowed_classes: false)`), variations with their own price/stock/image, `_thumbnail_id` + `_product_image_gallery`, category `order`/`thumbnail_id`, `pa_*` terms with `cfvsw_color`, and TranslatePress dictionaries. Shortcodes are stripped and plain text is wrapped in paragraphs (WordPress `wpautop`). |
| TranslatePress | `app/Migration/Woo/TranslatePressDictionary.php` | Reads `{prefix}trp_dictionary_{default}_{lang}` (e.g. `wp_trp_dictionary_ar_he_il` → `he`). Translates names exactly. HTML is translated node by node and only accepted when **every** text node has a translation. |
| Name matching | `app/Migration/Woo/TermName.php` | Comparison key for hand-typed Arabic names: hamza forms, tashkeel/shadda, tatweel, ى/ة. Example: "ابيض" = "أبيض", "بني" = "بنّي". |
| Importer | `app/Migration/Woo/WooImporter.php` | New: `importAttributes()` (global `pa_*` → global attribute keyed by code; `display_type=color` when any term has a hex; `color_hex` from `cfvsw_color`). Dump rows go through `SyncProductVariants`, the same action the admin form uses: one variant per variation, or one default variant for simple products. Also new: product attributes (visible / used-for-variations), drafts → `draft`, `sort_order`, `is_featured`, `weight_grams`, sale dates, Hebrew translations, and a `bilingualNames` switch. The Ovalete "عربي.English" splitter would have cut "شبر 1 سم **Just For You**" into an English name; the switch is off for this source. Store-API behaviour is unchanged (existing tests green). |
| Images | `app/Migration/Woo/RemoteImageDownloader.php`, `config/services.php` | New `readLocal()` plus config `services.woocommerce.uploads_path` (`WOO_UPLOADS_PATH`). When set, an uploads URL is read from the local copy and **never downloaded**. Only `/wp-content/uploads/…` resolves, `..` is rejected and the real path must stay inside the root. The bytes then go through the existing `ImportRemoteImage` job → media library (finfo/getimagesize check, WebP/AVIF conversions). The media keep the source URL (`source_url`), so `catalog:export-seed` and the seeder stay portable. |
| Import command | `app/Console/Commands/WpImportDump.php` | `php artisan wp:import-dump {sqlite} {uploads} [--prefix=wp_] [--dry-run] [--no-images]`. Idempotent (keyed by Woo ids; attributes/terms by code). Warnings go to `storage/logs/woo-migration.log`. |
| Verify command | `app/Console/Commands/WpVerifyDump.php` | `php artisan wp:verify-dump {sqlite} [uploads]`. Compares every category, product and variant with the dump: status, price, SKU, stock, weight, slug, name, categories, gallery and variant images, image files present. Exits 1 on any difference. |
| Seed snapshot | `app/Console/Commands/CatalogExportSeed.php`, `database/seeders/CatalogSeeder.php` | The snapshot format only knew simple products; it now carries `attributes.json`, product `type`, product attributes, all variants (terms by code) and category/variant images. The old format is still accepted. `CatalogSeeder::run(?string $path)` is used by the round-trip test. |

## 2. Commands (run in this order on a fresh DB)

```
php artisan migrate:fresh
php artisan wp:import-dump c:\xampp\htdocs\projects\yazeed-source\yazeed_wp.sqlite c:\xampp\htdocs\projects\yazeed-source\yazeed.maraqatech.com\wp-content\uploads
php artisan queue:work --stop-when-empty          # media conversions (QUEUE_CONVERSIONS_BY_DEFAULT=true)
php artisan wp:verify-dump <same sqlite> <same uploads>
php artisan catalog:export-seed                   # regenerates database/data/catalog/*.json
php artisan woo:import-home-assets <uploads>      # hero, logo, site icon + branding icons
```

A fresh install then needs only `php artisan migrate:fresh --seed` + `queue:work`. Set `WOO_UPLOADS_PATH` to the uploads copy so seeded images are read locally.

## 3. Real output

### 3.1 `wp:import-dump` against the real dump (fresh DB, 2026-12-02)
```
+-----------------+-------+
| Result          | Count |
+-----------------+-------+
| categories      | 10    |
| attribute terms | 58    |
| products        | 51    |
| variants        | 111   |
| images          | 168   |
| image errors    | 0     |
| warnings        | 4     |
| errors          | 0     |
+-----------------+-------+
TranslatePress dictionaries: none in the dump
```
The 4 warnings (`storage/logs/woo-migration.log`):
- #222 (draft): variable product SKU SELK-CHN-100 not imported. SKUs live on variants, and its 41 variations have none.
- #337 (draft): "variable" product with no variations, imported as a simple product (out of stock, hidden).
- #337 and #345: missing SKU.

`--dry-run` on the same dump wrote nothing and reported the same 10 / 58 / 51 / 4 warnings / 0 errors.

### 3.2 `wp:verify-dump` after the import + `queue:work`

An earlier run on the same data reported one difference ("Product Arabic slugs 51 / 50", id 340). That was the draft/published slug clash described in section 5; it is fixed, and the output below is after the fix.

```
+---------------------------------------------+--------+-----------------------------------+----------------+
| Check                                       | Source | Local                             | Status         |
+---------------------------------------------+--------+-----------------------------------+----------------+
| Categories                                  | 10     | 10                                | OK             |
| Category Arabic slugs                       | 10     | 10                                | OK             |
| Category images                             | 10     | 10                                | OK             |
| Attribute pa_color terms                    | 58     | 61                                | OK             |
| Products                                    | 51     | 51                                | OK             |
|   published                                 | 49     | 49                                | OK             |
|   draft (hidden)                            | 2      | 2                                 | OK             |
| Variable products                           | 8      | 8                                 | OK             |
| Variants (purchasable units)                | 111    | 111                               | OK             |
| Variant prices (agorot)                     | 111    | 111                               | OK             |
| Variant SKUs                                | 111    | 111                               | OK             |
| Variant stock                               | 111    | 111                               | OK             |
| Variant weights                             | 111    | 111                               | OK             |
| Product Arabic slugs                        | 51     | 51                                | OK             |
| Product names                               | 51     | 51                                | OK             |
| Product categories                          | 51     | 51                                | OK             |
| Product gallery images                      | 90     | 90                                | OK             |
| Variant images                              | 68     | 68                                | OK             |
| Image files in the uploads copy             | 77     | 77                                | OK             |
| Translations he (TranslatePress entries: 0) | -      | 0 products, 0 categories, 0 terms | none in source |
+---------------------------------------------+--------+-----------------------------------+----------------+

   INFO  Dump and database match.
```

### 3.3 `migrate:fresh --seed` from the committed snapshot, then `queue:work` and `wp:verify-dump` again

The seeder printed `Super admin: admin@selk.test / 123456789` (the local fixed dev password). The queue afterwards showed `{"jobs":0,"failed":0,"media":168}`. `wp:verify-dump` printed **the same table as 3.2, every row OK**, ending "INFO Dump and database match." This shows the committed `database/data/catalog/*.json` reproduces the full catalog, including variants and images.

`php artisan woo:import-home-assets`: "INFO Imported: hero (2 sizes), logo, site icon; site icons regenerated." Settings then hold `logo_path=branding/logo.png`, `favicon_path=branding/favicon.png`, `hero_image={960: home/hero-960.webp, 1920: home/hero-1920.webp}` and `site_name={ar: سلك, en: Selk, he: סלק}`.

Variants: 41 (draft #222, one per colour) + 41 simple chenille products + 27 variations of the 7 published variable products + 2 other simple products = **111**.
Images: 90 product gallery images + 68 variant images + 10 category images = 168. 77 distinct files, all present in the uploads copy.

## 4. Hebrew coverage

**0%, because the source has none.** The dump contains only `wp_trp_gettext_*` (plugin UI strings). There is **no `wp_trp_dictionary_ar_he_il` table**. The only mention of it is a TranslatePress error log in `wp_options` (`trp_db_errors`: "Error running insert_strings()"). The supercache `he/` folder is empty, and the dump contains no Hebrew characters in any post, term or meta. The importer reads TranslatePress dictionaries when they exist (covered by tests with a fixture dictionary), so a later dump that has them will fill `he` names and descriptions automatically.
Until then, Hebrew pages fall back to Arabic (fallback chain he → en → ar). The settings texts I wrote in Hebrew (store name "סלק" as used in the site's own Hebrew WhatsApp message, tagline, SEO title/description, hero title, WhatsApp label) need a native review.

## 5. Decisions (mine, within the import)

- **Local colour attributes join the global colour attribute.** 7 products use a local "اللون" attribute, and the admin product form only offers global attributes. Values are matched by normalized name ("ابيض" → أبيض/white, "بني" → بنّي/brown). 3 unmatched values became new colour terms without a hex: العاج، موف، زهري. That is why there are 61 colour terms vs 58 in `pa_color`. The local "الوزن" (كيلو) became a global attribute "الوزن".
- **The 41 chenille products stay 41 simple products** (CEO Q1). Each keeps its colour as a visible, non-variation attribute. #222 stays a draft. No redirects.
- **Swatch hex** from `cfvsw_color` for the 26 terms that have one; 32 colour terms (and the 3 new ones) have no hex. Admin → Attributes can fill them.
- **Slug order.** Products with a real WordPress slug are imported first. Otherwise draft #337 "تب فلاور" (no slug) would take the legacy URL of published #340 with the same name. The first verify run caught this, and it is fixed. #337 gets `تب-فلاور-2`.
- **Stock.** Each variation keeps its own `_manage_stock`/`_stock`. The parent-level pool of #282 (98 units, variations not managing stock) cannot be represented per variant, so those variants are unmanaged / in stock, as WooCommerce shows them.
- **Uncategorised** (default category, 0 products) is skipped. wrapping-paper, tulle and boxes (0 products) are real sections and are imported.
- **Untrusted data.** The SQLite file is opened read-only after a header check. Serialized meta is decoded without objects. Shortcodes are stripped. All HTML goes through `RichText::clean`; the fixture's `<script>` is removed (tested). Image paths cannot leave the uploads root (tested). No network calls.
- **Settings migrations were edited in place** rather than adding override migrations. This Selk database has never been deployed, and the files no longer carry Ovalete content.

## 6. Ovalete data/settings replaced (backend side)

- `database/data/catalog/*.json`: regenerated from the Selk import (`attributes.json` new). `wholesale-prices.json` deleted.
- `database/data/translations/{en,he}/*`: Ovalete product/category translations deleted (folder kept with `.gitkeep`; there is no Selk translation data).
- `CatalogAssignBrands` (hard-coded Ovalete brand list and logos) deleted; its baseline entry was removed. The brand code itself stays (D2).
- `woo:import-home-assets` now imports Selk's hero `2026/06/hero-bg.jpg` (WebP 960/1920), logo `2026/08/selk-logo.png`, favicon `2026/08/selk-site-icon.png`, then regenerates the site icons. Brand logos/spotlight are cleared.
- Settings: site name سلك / Selk / סלק; tagline "تحف فنية منسوجة يدوياً بالأسلاك"; SEO home title/description; hero title from the WP homepage and an empty subtitle (his site has none); spotlight emptied; contact = WhatsApp/phone **+972598355419** (`wp_options.selk_whatsapp_number`, the only published channel), no socials (the WP footer icons pointed at bare facebook.com/instagram.com/x.com), no locations, one phone line "واتساب: الطلبات والتصاميم الخاصة". Listing page size 24; `enabled_locales = ['ar','he']`.
- Shipping regions + pickup kept (CEO Q6); their costs are already 0 in the seeder.
- `DatabaseSeeder` admin fallback `admin@selk.test`; `config/pdf.php` title/author سلك; backup notification e-mail falls back to `MAIL_FROM_ADDRESS`; `services.woocommerce.base_url` default `https://yazeed.maraqatech.com`; `.env.example` updated (APP_NAME, APP_URL, WOO_BASE_URL, new `WOO_UPLOADS_PATH`, ADMIN_EMAIL, BACKUP_NOTIFICATION_EMAIL); migrator user agent neutral.
- Invoice header: `InvoiceSettings` are null and fall back to the site name/contact, so they now print سلك. Mail from-name: `MailSettings.from_name` null → APP_NAME (سلك in `.env`).

## 7. Backend items from the approved design spec (coordinator follow-up)

- `HomeController`: props now `hero`, `categories`, `newArrivals` (8 newest published), `featured` (only `is_featured`, no top-up), `offers`. `brands`, `spotlight` and `bestSellers` were dropped.
- `/returns`, `/terms`, `/privacy-policy` (route names `storefront.returns|terms|privacy`) render `Storefront/Pages/Show` with `page: {title, body (sanitized HTML), updated_at}` from the new `LegalPagesSettings` (group `pages`). The content was imported from the WP pages (post_modified 2026-09-05). The "ملاحظة لصاحب المتجر" note to the owner and the inline styles were removed. Added to the sitemap.
- Language switcher (`locale.available`) lists only `enabled_locales` (ar, he) plus the current locale. `/en` stays routable.
- About/contact already exist (copy in lang files, owned by frontend).

## 8. Open items

1. **Hebrew translations**: none in the source (section 4). This needs a translation task (products, categories, 61 colour terms) or a dump that includes `wp_trp_dictionary_ar_he_il`.
2. **Legal pages placeholders** written by the WP template are still in the text: `[بريدك الإلكتروني]` (×3), `[رقم الواتساب]`, `[رقم الهاتف]`, `[الجهة القانونية التي تعمل ضمنها]`. The owner must fill them in. There is no admin screen for these pages yet (settings only).
3. **Public e-mail**: the dump has only the WordPress admin/sender address, which is not published on the site. `contact.email` is left empty for the owner to decide.
4. **/en** is still in the sitemap, hreflang and og:locale:alternate (platform tests assert it). Only the switcher hides it. Removing it there means changing 3 existing tests (SeoTest, LocalizedRoutesTest, OperationsTest).
5. **Swatch hex** missing for 32 + 3 colour terms (owner, Admin → Attributes).
6. Product #282's shared parent stock (98) is not represented (see section 5).
7. Product 222's SKU `SELK-CHN-100` was not kept (draft, variable).

## 9. Frontend/UI branding found (not changed, frontend engineer)

- `lang/{ar,en,he}/storefront.php`: `about_title`, `about_lead` (names Ovalete, pastry copy), `spotlight_eyebrow` ("مختارات أوفاليتي"), `categories_subtitle`, `trust_cod`/`trust_delivery`, plus other pastry wording. `lang/{ar,en,he}/admin.php`: `font_preview_title` ("أوفاليت ستور").
- `resources/js/Components/Admin/Settings/FontSettingsFields.vue` ("Ovalete Store" sample), `SeoSettingsFields.vue` ("@ovalete" placeholder), `SmtpSettingsFields.vue` (`mail.ovaletestore.com` preset).
- The storefront home Vue still reads the dropped props `brands`, `spotlight`, `bestSellers` (to be rewritten per spec 3.3). `Storefront/Pages/Show.vue` does not exist yet.
- Config comments ("Ovalete:" prefixes in `config/analytics.php`, `media-library.php`, `seo.php`), `README.md`, `CLAUDE.md` and `documentation/*.md` still say Ovalete (coordinator post-close item). `CLAUDE.md` should list `wp:import-dump` / `wp:verify-dump`.

## 10. Gates

Run on the final code (2026-12-03):
- `php artisan test --parallel`: **281 passed (2008 assertions)**, 20 processes, 30.37 s. The baseline was 266. New: `tests/Feature/Migration/WpDumpImportTest.php` (9 tests; fixture SQLite built by `tests/Support/WpDumpFixture.php` with real PNG files) and `tests/Feature/Storefront/SelkPagesTest.php` (6).
- Tests changed because they encoded Ovalete data or the old home props:
  - `CatalogSeederTest` (Ovalete source id 5916 / Hebrew name → a Selk variable product from the snapshot)
  - `StoreLocationsTest` "ships the original footer locations…" → Selk WhatsApp number, no locations
  - `HomePageTest` (brands/spotlight/bestSellers → newArrivals/strict featured)
- `vendor/bin/pint --test`: `{"tool":"pint","result":"passed"}`.
- `vendor/bin/phpstan analyse`: `[OK] No errors`. The baseline only shrank: added relation generics removed stale entries, and the entry for the deleted `CatalogAssignBrands` was dropped. No new suppressions.
- `npx vue-tsc --noEmit`: exit 0 (no Vue files changed).

Local environment: `.env` gained `WOO_UPLOADS_PATH` pointing at the uploads copy. Without it, seeded images would be fetched from the live site. `public/favicon.ico` was regenerated from the Selk site icon by `SiteIcons`.

## 11. Fix round (2026-12-03, after QA and the design audit)

Input: `qa-report.md` (D1–D8, T1, R2), `design-audit.md` (m13), and `decisions.md` (CEO M4 plus the coordinator defaults). Frontend/storefront Vue, CSS and storefront lang files were not touched; the frontend engineer works on them in parallel.

| Item | Change | Test |
|---|---|---|
| **D1** order numbers | `BuildOrderLines::generateNumber(string $prefix)` no longer defaults to `'OV'`. Web orders use `StoreSettings::$order_prefix`, set by settings migration `2026_12_03_100000_add_order_prefix_to_store_settings` with default **SLK**. Admin → Settings → Store has a new field, validated as `^[A-Z0-9]{2,6}$` and not `POS`. POS orders keep `POS-`. | `LegalPagesAndOrderPrefixTest`: SLK format; admin edits, validates and is used by new orders. `OperationsTest` store payload now sends `order_prefix`. |
| **D2** legal pages | New settings group **`pages`** (Admin → Settings → Pages), behind a new permission `settings.pages`. Admin and super-admin get it via `Permissions::all()`, content-manager is added, and deploys get it through the existing permission-sync migration / `permissions:sync`. The form (`LegalPagesFields.vue`, reusing `FormField` and `RichTextEditor`) edits title + rich body per public locale (ar, he). Bodies go through `RichText::clean`, and `updated_at` is bumped when content changes. Seeded content: "[رقم الواتساب]" and "[رقم الهاتف]" became the store's published number +972598355419 (WhatsApp/tel links, from the contact settings). The e-mail placeholders became the WhatsApp channel, and the jurisdiction clause was removed ("أي نزاع يتعلق بهذه الشروط يُحلّ ودياً قدر الإمكان."). | Content has no `[…]` placeholders; content-manager can edit (sanitized, he served on /he); Arabic title required; order-manager gets 403. |
| **D3** favicon in tests | `SiteIcons` writes the root `/favicon.ico` copy to `config('app.root_favicon_path')` (env `ROOT_FAVICON_PATH`, default `public/favicon.ico`). `Tests\TestCase::setUp` points it at a temp file. | `SiteIconsTest` asserts the md5 of the committed `public/favicon.ico` is unchanged and the ICO went to the configured path. After the full suite, `git status public/` was clean (md5 `1202f249acc0d887bd6e1316a801ab5e`). |
| **D4** manifest/monogram | Manifest `theme_color` **#2B2F38** (ink), `background_color` **#FFFFFF**. Fallback monogram: copper **#A3622B** initial on ink, using DejaVu Sans Bold, which also covers the Arabic "س" since the brand name is now Arabic in every locale. | `SiteIconsTest` manifest assertions updated. |
| **D5** mail/PDF colours | `mail/order.blade.php`, `mail/trader-approved.blade.php`, `pdf/layout.blade.php` and `pdf/statement.blade.php` now use the Selk tokens: ink #2B2F38, copper text #8E5522, copper fill #A3622B (CTA), rule #B87333, ground #F4F1EA, ground-soft #FAF7F2, line #E5E0D8, muted #5D6167, success #2E7D4F, danger #B42318. No Ovalete hex is left in `resources/views`. | Rendered via the existing mail/invoice tests (full suite green). Not inspected visually. |
| **D6** malformed UTF-8 | New web middleware `RejectMalformedUtf8` runs after the session starts and before controllers, on every non-GET request. Any non-UTF-8 string field becomes a validation error (`validation.encoding`): **422** for JSON clients, redirect-back-with-errors for forms. It applies to all forms, not only checkout. | `SelkStorefrontFixesTest`: cp1256 `customer_name` → 422 + `customer_name` error, form post → session error, 0 orders. |
| **D7** brands | `Brand::anyListed()` checks for an active brand with a published product. Without one, `/brands` returns 404, the `*-brands.xml` sitemaps leave the index, and `/brands` leaves the pages sitemap. Everything returns automatically once the owner adds a brand. | 404 + sitemaps without brands; 200 + `ar-brands.xml` with one. `OperationsTest` smoke list no longer includes `/brands`; `StoreVisitsTest` uses `/ar/about` instead of `/ar/brands`. |
| **D8** analytics labels | `StoreVisits::title()` maps `storefront.returns/terms/privacy` to `admin.legal_*`. | Report names about/returns/terms/privacy; no raw paths. |
| **T1** | Tests for the facet category image (and its `content_locale`) and for the about-page label key. | `SelkStorefrontFixesTest`. |
| **m13** fallback signal | New prop **`content_locale`** (via `App\Support\ContentLocale::of()`): the locale of the text actually shown, e.g. `"ar"` on /he when no Hebrew translation exists. It is on `ProductCardResource`, `ProductDetailResource` (product and its `category` chip), `CategoryResource`, and the shop's `facets.categories[]`. | Arabic-only product → `ar` on /he; Hebrew-translated product → `he`. |
| **M4** brand name | Settings migration: `site_name` = **سلك** for ar/en/he. SEO home title/description start with "سلك" in every locale ("Selk"/"סלק" removed). The `lang/he/*.php` brand strings belong to the frontend engineer, whose working tree already has them. | `SelkPagesTest` (site name). |

Admin lang keys added: `admin.pages`, `legal_pages_help`, `legal_returns|terms|privacy`, `page_title`, `page_body`, `page_updated_at`, `view_page`, `order_prefix`, `order_prefix_help`, and `permissions.items.settings_pages`, in ar/en/he. Only these lines were staged; the frontend engineer's uncommitted edits in the same files were left alone.

### Local DB re-seeded (removes the 2 QA orders)
Steps: cleared the git-ignored media folders under `storage/app/public`, then ran `php artisan migrate:fresh --seed --force`, `queue:work --stop-when-empty`, `woo:import-home-assets <uploads>` and `wp:verify-dump <sqlite> <uploads>`.
- Seeder output: `Catalog: 2 attributes, 10 categories, 51 products seeded; 168 images queued.` and `Super admin: admin@selk.test / 123456789` (local dev password).
- Branding: `INFO Imported: hero (2 sizes), logo, site icon; site icons regenerated.`
- State: `{"jobs":0,"failed":0,"media":168,"orders":0,"prefix":"SLK","site":{"ar":"سلك","en":"سلك","he":"سلك"}}`.
- `wp:verify-dump`: every row OK (same table as §3.2), ending `INFO Dump and database match.`, exit 0.

### Gates (fix round, run right before the commit)
- `php artisan test --parallel`: **292 passed (2113 assertions)**, 35.32 s. New tests: `tests/Feature/Admin/LegalPagesAndOrderPrefixTest.php` (6) and `tests/Feature/Storefront/SelkStorefrontFixesTest.php` (6).
- `git status public/` was empty before and after the suite (D3).
- `vendor/bin/pint --test`: passed.
- `vendor/bin/phpstan analyse`: `[OK] No errors`.
- `npx vue-tsc --noEmit`: exit 0. Note: this ran on the shared working tree, which includes the frontend engineer's uncommitted Vue changes.
