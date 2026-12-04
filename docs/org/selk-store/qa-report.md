# QA verification report: Selk store (step 3B)

Author: principal-qa-engineer. Date: 2026-12-03.
Code under test: `c:\xampp\htdocs\projects\selk` at `d4188f9` (on top of `1c12bac`), working tree clean apart from the untracked `docs/org/selk-store/*` files.
Inputs read: `CLAUDE.md`, `brief.md`, `staffing-plan.md`, `decisions.md`, `import-report.md`, `frontend-report.md`, `design-spec.md` §0. I skimmed `design-audit.md` only to avoid duplicating it. Visual and design findings belong to that audit, not to this report.

> **Superseded in part by §7 "Re-verification" (2026-12-04, code at `6a33029`).** D1–D8 and T1 are now closed. The current sign-off is in §7.6.

## Release sign-off (round 1, 2026-12-03): **CONDITIONAL**

- **Local review / CEO demo:** good to go. Every gate passes, the catalog matches the dump, and the full guest COD purchase flow works in ar and he.
- **Public launch:** blocked by **2 must-fix items**:
  - **D1:** customer-visible `OV-` order numbers.
  - **D2:** the WP template placeholders still show on the legal pages, and there is no admin screen to fix them.
- Should-fix and owner/config items are listed in section 4.

---

## 1. Acceptance criteria: verdicts

| # | Criterion (source) | Verdict | Evidence (section) |
|---|---|---|---|
| C1 | Clone works independently of Ovalete (brief) | **PASS** | §3.9 |
| C2 | 10 categories imported; "Uncategorised" skipped (D4) | **PASS** | §3.3, §3.6 |
| C3 | 49 published + 2 draft products (brief, D4) | **PASS** | §3.3, §3.4 |
| C4 | 41 chenille products kept as separate simple products (CEO Q1) | **PASS** | §3.4 |
| C5 | Product 222 stays a draft and is not reachable or buyable (CEO Q1) | **PASS** | §3.6, §3.7 |
| C6 | Prices, stock and SKUs taken as-is (D5) | **PASS** (note N1) | §3.4 |
| C7 | Images attached | **PASS** | §3.3, §3.6 |
| C8 | Legacy `/product/{slug}` and `/product-category/{slug}` resolve via 301 | **PASS** | §3.6 |
| C9 | No Ovalete branding/data left in storefront, admin, emails, PDF headers, seeders, settings | **FAIL**: D1 (must-fix); D4, D5 (should-fix) | §3.8, §3.10 |
| C10 | COD + delivery regions present (CEO Q6) | **PASS** (owner item O1) | §3.7 |
| C11 | ar + he storefront; /en hidden from the switcher (D1) | **PASS** (note N2) | §3.6, §3.7 |
| C12 | Legal pages (returns, terms, privacy) | **CONDITIONAL**: pages work; content has placeholders (D2) | §3.6, §3.11 |
| C13 | Untrusted WP HTML sanitised | **PASS** | §3.11 |
| G1 | Gates: tests, pint, phpstan, vue-tsc, build | **PASS** | §3.1 |
| G2 | Fresh install `migrate:fresh --seed` → `wp:verify-dump` matches | **PASS** | §3.2 |
| G3 | `wp:import-dump` is idempotent | **PASS** | §3.3 |
| G4 | Admin login + product list | **PASS** | §3.12 |
| R1 | Out-of-lane backend changes in `d4188f9` | **PASS** (test gap T1) | §3.13 |
| R2 | Tests overwrite the committed favicon | **FAIL**: reproduced, D3 | §3.14 |

Notes:
- **N1.** Draft #337 has no price in WP. It is stored locally as `0` agorot. It is hidden and out of stock, so this has no customer impact.
- **N2.** `/en` is still in hreflang, `og:locale:alternate` and the sitemap index. This was already reported in import-report §8.4 and is allowed by the D1 fallback.

---

## 2. Defects and findings

| ID | Severity | Finding | Repro | Expected vs actual | Owner |
|---|---|---|---|---|---|
| **D1** | **Must-fix** (branding, customer-visible) | Order numbers use Ovalete's initials `OV-`. | Place any storefront order. Code: `app/Actions/Orders/BuildOrderLines.php:64` `generateNumber(string $prefix = 'OV')`, called without a prefix from `PlaceOrder.php:96`. | Expected: a Selk prefix, ideally a setting. Actual: `OV-261203-SRVPU`, shown on the thanks page, in the email subjects (`[سلك] طلب جديد #OV-…`, `استلمنا طلبك #OV-… — سلك`), on the invoice and in admin. | senior-laravel-engineer (prefix choice: CEO/Product) |
| **D2** | **Must-fix before launch** (content) | The legal pages show WP template placeholders to customers, and they cannot be edited in admin. | GET `/ar/returns`, `/ar/terms`, `/ar/privacy-policy` (also `/he/...`). `/ar/admin/settings/pages` → 404. | Actual placeholders: returns `[بريدك الإلكتروني]`, `[رقم الواتساب]`; terms `[الجهة القانونية التي تعمل ضمنها]`; privacy `[بريدك الإلكتروني]` ×2, `[رقم الهاتف]`. The owner must supply the values. Then either backend enters them in `LegalPagesSettings`, or an admin screen is added (scope decision). | CEO/owner (values); senior-laravel-engineer (entry or screen) |
| **D3** | Should-fix (test isolation) | `php artisan test` overwrites the tracked `public/favicon.ico`. | `md5sum public/favicon.ico` → `1202f249…`. Run `php artisan test --parallel`. Then `git status` shows ` M public/favicon.ico`, md5 `f2eedc3b…`, 3323 → 2485 bytes. Cause: `SiteIcons::generate()` writes `public_path('favicon.ico')` (`app/Support/SiteIcons.php:47`). `SiteIconsTest` fakes only the `public` disk. | Expected: tests leave tracked files alone. Actual: the Selk favicon is replaced by a generated monogram in Ovalete's cocoa/gold. A careless commit would ship it. Suggested fix: in tests, point `usePublicPath()` at a temp dir, or make the target path injectable. I restored the file with `git checkout -- public/favicon.ico` and kept the overwritten copy as evidence. | senior-laravel-engineer |
| **D4** | Should-fix (branding) | The web app manifest and the fallback monogram still use Ovalete's palette. | GET `/site.webmanifest`. | Actual: `"theme_color":"#2b1d17","background_color":"#fbf7f3"`. The page `<meta name="theme-color">` is `#2B2F38` (Selk ink). The monogram draws in `COCOA [43,29,23]` / `GOLD [214,176,98]` (`SiteIcons.php:22-24, 92-93, 122-139`). The `SiteIconsTest` manifest test asserts `#2b1d17`, so that test must change too. | senior-laravel-engineer (values: Design) |
| **D5** | Should-fix (Design decision) | Order emails and the PDF letterhead hard-code Ovalete colours. | `resources/views/mail/order.blade.php:8` and `resources/views/pdf/layout.blade.php:10`: `$brand='#9a4a24'`, `$gold='#c9a24d'`, `$ink='#2b211c'`. | The text branding is correct: mail and invoice say سلك, with Selk's logo and phone. Only the colours are Ovalete's. Mail and PDF were out of the design spec's scope (§0 header). | senior-product-designer → engineer |
| D6 | Minor (robustness, inherited from the platform) | A checkout POST whose body is not valid UTF-8 gives HTTP 500 instead of a validation error. | POST `/ar/checkout` with cp1256-encoded Arabic in `customer_name`. Validation passes. `PlaceOrder` → activity log → `JsonEncodingException: Malformed UTF-8` (laravel.log 2026-12-03 07:19:48). The transaction rolled back: 0 orders and no stock change. | Browsers always send UTF-8, so only scripted clients can trigger this. I found it by accident because Git Bash's curl sent cp1256. Fix: add a UTF-8 rule or sanitise input. | senior-laravel-engineer |
| D7 | Minor | The brands page is routable and listed in the sitemaps while D2 hides brand UI. | GET `/ar/brands` → 200 with `brands: []`. `/sitemaps/he-pages.xml` lists `/he/brands`. The index also lists `ar/en/he-brands.xml` (empty). | Expected: hidden from the sitemap while there are no brands. | senior-laravel-engineer |
| D8 | Minor | The new legal routes have no analytics label. | `StoreVisits::title()` returns the raw path for `storefront.returns/terms/privacy` (it returned `/ar/x` in my probe). | Expected: a page title, like `storefront.about` → "من نحن". | senior-laravel-engineer |
| T1 | Test gap | There are no tests for the two out-of-lane backend changes: the facet `image` key and the `about_us` label. | `git grep facets -- tests` → none. | I verified both at runtime (§3.13). Regression tests are recommended. | senior-automation-engineer |

---

## 3. Evidence (all executed by me on 2026-12-03)

### 3.1 Gates (PowerShell, `c:\xampp\htdocs\projects\selk`)
- `php artisan test --parallel` → **`Tests: 281 passed (2008 assertions)`, Duration 30.49s, Parallel: 20 processes**, exit 0. Tests use in-memory SQLite (`phpunit.xml`: `DB_DATABASE=:memory:`).
- `vendor/bin/pint --test` → `{"tool":"pint","result":"passed"}`, exit 0.
- `vendor/bin/phpstan analyse --no-progress --memory-limit=1G` → `[OK] No errors`, exit 0.
- `npx vue-tsc --noEmit` → exit 0, no output.
- `npm run build` → `✓ built in 4.07s`, exit 0. `public/build` is not tracked.

### 3.2 Fresh install, isolated from the shared DB and storage
I did not touch `database/database.sqlite` or `storage/app/public`: media IDs would collide with the instance the design auditor uses on :8030. Instead I made a `git clone` of the repo into the scratchpad (`…\scratchpad\selk-fresh`, HEAD `d4188f9`) with a `vendor` junction, a copied `.env` and `DB_DATABASE=…\selk-fresh\database\fresh.sqlite`. Before running anything, I confirmed the clone resolved the right DB with `config('database.connections.sqlite.database')`.
- `php artisan migrate:fresh --seed --force` → exit 0. Output: `Catalog: 2 attributes, 10 categories, 51 products seeded; 168 images queued.` Wholesale, customer and order seeders were skipped (no files). `Super admin: admin@selk.test / …` (local dev seed).
- `php artisan queue:work --stop-when-empty` → `queue:failed`: "No failed jobs found."
- `php artisan wp:verify-dump <yazeed_wp.sqlite> <uploads>` → every row OK: Categories 10/10, Category slugs 10/10, Category images 10/10, Products 51/51 (published 49, draft 2), Variable 8/8, Variants 111/111, prices/SKUs/stock/weights 111/111, slugs/names/categories 51/51, gallery images 90/90, variant images 68/68, image files 77/77. Result: **"Dump and database match."**, exit 0.

### 3.3 Idempotency (same scratch DB)
I recorded row counts with my own read-only SQLite script, ran `wp:import-dump <sqlite> <uploads>` **twice**, and recorded the counts after each run.
- Each run reported categories 10, attribute terms 58, products 51, variants 111, images 168, image errors 0, warnings 4, errors 0. Exit 0.
- Before, after run 1 and after run 2: `categories=10 category_translations=10 products=51 product_translations=51 product_variants=111 product_variant_term=68 attributes=2 attribute_terms=62 media=168 category_product=50 jobs=0 failed_jobs=0`, max media id 168. These are identical, and no new media or jobs were created.
- `wp:verify-dump` after the re-imports: "Dump and database match.", exit 0.

### 3.4 Independent data reconciliation (my own SQL, not the importer's `WpDumpSource`)
- Dump (read-only, `?mode=ro`):
  - products: `publish 49, draft 2`; variations: 68.
  - `product_cat`: 11 terms (10 + Uncategorised with count 0); `pa_color`: 58 terms.
  - Product types: simple 42, variable 9.
  - Published `chenille-*`: **41**. #222 is `draft` "أسلاك شنيل ملوّنة — ١٠٠ قطعة، ٣٠ سم" with 41 variations.
  - The dump has no `<script>`, `<iframe>`, `onerror=` or `javascript:` in product or page content.
- `compare.py`, per product, compared the multiset of (regular price in agorot, sale price, SKU, manage_stock, stock qty, stock status) against `product_variants`, in **both** the scratch DB and the served `database/database.sqlite`:
  - **111 variant rows checked, 51 products, 1 difference.** The one difference is draft #337: WP price empty → local `0` (N1).
  - All 41 chenille products have exactly one variant with their `CHN-*` SKU at 800 agorot.
- Category counts served by `/ar/categories`: 41 + 1 + 1 + 1 + 3 + 1 + 1 = **49**.

### 3.5 Server
`php artisan serve` on :8030 was already running; I did not restart it. `/` → 301 `/ar`.

### 3.6 HTTP: routing, legacy URLs, locales (curl against :8030)
- **Pages:** ar and he home, shop, categories, about, contact-us, returns, terms, privacy-policy and cart all → 200. `/ar/contact` → 301 `/ar/contact-us`. Checkout with an empty cart → 302 to cart. Unknown page, product and category → **404**, rendered by `Storefront/Error` with status 404 (ar and he).
- **Categories (10):** for each slug, `/ar/product-category/{slug}` and `/he/...` → 200. Legacy `/product-category/{slug}` and `/product-category/{slug}/` → one **301** to `/ar/product-category/{slug}`. `uncategorised` → 404.
- **Products:** I tested every product in the dump, using `post_name` exactly as WordPress percent-encodes it.
  - Legacy `/product/{slug}/` → **301**, then the target → **200**; `/he/product/{slug}` → 200. Result: **published OK = 49, BAD = 0**.
  - Draft #222 `chenille-stems-100`: 301, then **404**; he 404. #337 has no slug.
- **Shop:** 49 products, `per_page` 24, 3 pages. Facets: 7 non-empty categories, each with a URL and an image.
- **Language switcher** (`locale.available`): `ar`, `he` only, on ar and he pages (C11). The he page has `dir=rtl`, the Hebrew title "סלק | יצירות אמנות…" and Hebrew UI strings (cart "סל הקניות"). Product content is Arabic in /he, because the source has no translations (import-report §4).
- **All 307 image URLs** referenced by shop pages 1–3, the categories page, two product pages and home → **200**. These cover the WebP and AVIF thumb/card/large conversions, logo, hero 960/1920 and the branding icons.

### 3.7 Cart and checkout, guest (ar, then he)
- **Add to cart:** simple product `chenille-black` (variant 76) ×2 → 302, plus variable product 291 "شبر 2 سم Chanel" colour بيج (variant 47) ×1 → 302. The cart showed 2 lines, `variant_label` "بيج", subtotal **31.00 ₪**.
- **Update:** PATCH item to qty 3 → line 45.00 ₪, subtotal **61.00 ₪**, `cart_count` 5.
- **Negative checks:**
  - Adding draft #222's variant (id 1) → rejected, `errors.variant_id = "هذا المنتج غير متاح."`.
  - PATCH on another visitor's cart item → **404**.
  - PATCH without the CSRF header → 302 and the quantity was **unchanged**. The app maps 419 to a redirect with a flash in `bootstrap/app.php:59`.
- **Checkout:**
  - Shipping options: توصيل للداخل, توصيل للضفة الغربية, توصيل للقدس (address required) and استلام من المحل (no address). All costs are `null`/0 (O1).
  - Invalid submit → errors for phone, city and address.
  - Valid submit (UTF-8 body) → 302 to the signed thanks URL. Thanks page: `OV-261203-SRVPU`, 61.00 ₪; `cart_count` 0.
- **Stored order:** `payment_method=cod`, status pending, subtotal 6100, shipping 0, total 6100. Lines snapshot name, SKU `CHN-BLACK`, variant label بيج and unit prices 800/1500. Managed stock for variant 47 went **100 → 97**.
- **COD copy:** ar `trust_cod` "الدفع نقداً عند الاستلام", `trust_delivery` "توصيل للداخل والضفة والقدس", `payment_note` "الدفع عند الاستلام…". The he equivalents are present.
- **he flow:** add → `/he/cart` (he locale, 8.00 ₪) → `/he/checkout` 200 with Hebrew shipping names → pickup order without an address → 302 thanks `OV-261203-ZFYM1`.

### 3.8 Emails and PDF (rendered read-only via a bootstrap script; nothing sent)
- `OrderMail` subjects: `[سلك] طلب جديد #OV-261203-SRVPU` and `استلمنا طلبك #OV-261203-SRVPU — سلك`.
- A scan of the rendered HTML finds no Ovalete/pastry strings. `mail.from` = `{"address":"hello@example.com","name":"سلك"}` (O3).
- Invoice business header (`OrderDocuments::business('ar')`): `businessName: سلك`, phone `+972598355419`, logo `storage/app/public/branding/logo.png`. `config('pdf')` title and author are سلك. The invoice PDF rendered (98,244 bytes), but **I did not inspect it visually**: there is no PDF rasteriser on this machine.

### 3.9 Independence from Ovalete
- `git remote -v` → empty.
- No `.env` line matches `ovalete|ovaletestore`. I listed keys only and printed no values.
- `git grep` finds no path to `projects/ovalete` in tracked code. The only matches are `.pyc` caches under `.claude/skills` (dev tooling).
- `public/storage` is a junction to `C:\xampp\htdocs\projects\selk\storage\app\public`. `services.woocommerce.base_url` defaults to the yazeed site, and `.env` sets `WOO_UPLOADS_PATH` to the local uploads copy.

### 3.10 Repo-wide leftover scan
I used `git grep -i` over tracked files, excluding `docs/org`. Note that Git Bash `grep -i` crashes on multibyte patterns here, so I used `git grep` and Python instead. Patterns: ovalete, أوفاليت, اوفاليت, אובלט, magnit, pastry/pâtisserie/chocolate/cake/baking, حلويات, شوكولا, كيك, مستلزمات, OV-, and the Ovalete hex values.

| Location | Hit | Classification |
|---|---|---|
| `app/Actions/Orders/BuildOrderLines.php:64` | `'OV'` order prefix | **Must-fix (D1)** |
| `app/Support/SiteIcons.php:12,22-24,92-93,122-139` | cocoa/gold monogram, manifest `#2b1d17` / `#fbf7f3` | **Should-fix (D4)** |
| `resources/views/mail/order.blade.php:8`, `resources/views/pdf/layout.blade.php:10` | Ovalete palette hex | **Should-fix (D5)**, Design |
| `CLAUDE.md` (title "OVALETE STORE"), `README.md`, `documentation/{admin-operations,deployment-guide,source-website-analysis,ui-ux-system}.md` | Ovalete name and direction | Acceptable for this release. This is the coordinator's post-close documentation item in the staffing plan. `CLAUDE.md` should also list `wp:import-dump` / `wp:verify-dump`. |
| `config/analytics.php:36`, `config/media-library.php:248`, `config/seo.php:14` | "Ovalete:" comment prefixes | Acceptable (comments, never rendered). Cleanup with the docs item. |
| `app/Migration/Woo/WooImporter.php:43,230` | comments describing the Ovalete source format | Acceptable (accurate history). |
| `app/Settings/GeneralSettings.php:29`, `app/Support/SiteFont.php:12,63`, `database/settings/2026_11_25_120000_add_site_font_settings.php:5` | "OT Magnit Arabic" as an example in comments | Acceptable (comments). |
| `tests/Feature/{Admin/InvoicesTest,Admin/SeoAndAnalyticsTest,Admin/SiteFontTest,Admin/SiteIconsTest,Admin/SmtpSettingsTest,Migration/WooImporterTest,Security/SecurityTest,Storefront/SeoTest}.php` | Ovalete names and domains as fixture data | Acceptable (test fixtures, never shipped). `SiteIconsTest` must change with D4. |
| `package-lock.json` | package `name` field | Acceptable. Optionally rename with the docs item. |
| `.claude/skills/*` | third-party skill data | Not product code. |
| `lang/*`, `database/seeders`, `database/settings` (besides the comment above), `database/data/*`, `routes`, storefront Vue | none | Clean. The `مستلزمات` hit is Selk's own SEO copy, and the Hebrew `מאפיין` hits mean "attribute" (false positives). |

**Rendered output scan:** 36 storefront pages (16 routes × ar/he plus 404s), `sitemap.xml`, `robots.txt` and `site.webmanifest`. The only hit is the manifest `#2b1d17` (D4). The admin products, orders and general-settings HTML have no hits.

### 3.11 Sanitisation of untrusted HTML
- **Write paths:** `RichText::clean` (Symfony HtmlSanitizer allow-list) runs on import (`WooImporter.php:77,237-247,456`), on admin save (`SaveProduct.php:75-76`, `TranslationInput.php:37`) and on legal-page render (`PageController.php:40`). The `v-html` sinks are `Pages/Show.vue:35` and `Products/Show.vue:95,131`, and they only receive those fields.
- **Payload probe** (via the app container): `<script>`, `<img onerror>`, `javascript:` / `JaVaScRiPt:` / `data:` hrefs, `onclick`, `style=url(javascript:)`, `<iframe>`, `<svg><script>`, `<math xlink:href>` and `<style>` were all stripped or neutralised. `https` links get `rel="noopener nofollow"`. Escaped text stays escaped.
- **Stored HTML scan** (85 description/short_description fields in each DB): **0** disallowed tags, 0 `on*` / `style` / `src` attributes, 0 `javascript:`, 0 shortcodes.
- **Legal page bodies served:** only `h2`, `p` and `strong`, with no attributes. The placeholders are D2.
- **Residual note:** `CatalogSeeder` writes the committed JSON without re-cleaning it. The JSON is repo-controlled and was exported from cleaned data, so I consider this acceptable.

### 3.12 Admin
- `/ar/admin` without a session → 302 `/ar/login`.
- Wrong password → 302 back to login. Correct password (`admin@selk.test`, local seed) → 302 `/ar/admin`.
- `Admin/Products/Index`: total **51** (drafts included), 3 pages, rows such as "أسلاك وبرية أخضر غامق — published — 8.00 ₪". `site.name` = سلك.
- Orders list shows `OV-261203-SRVPU`.
- These pages → 200: `/ar/admin/orders`, `/categories`, `/settings/general`, `/settings/home`, `/shipping-methods`, `/brands`, `/attributes`.

### 3.13 Out-of-lane backend changes in `d4188f9` (code review plus runtime)
- **`CatalogController::facets()`:** adds `'image' => ImageResource|null` and eager-loads `media`. It follows the Resources-only rule, has no N+1 (`with(['translations','media'])`) and is null-safe. At runtime, shop facets carry the image for all 7 categories. **OK.** No test (T1).
- **`StoreVisits::title()`:** `storefront.our_story` → `storefront.about_us`. The key exists in ar, en and he, and nothing references `our_story` any more. At runtime: `storefront.about => من نحن`. **OK.** No test (T1). Side finding D8.
- **`Admin/Settings/Edit.vue`:** the `font_name` default changed from 'OT Magnit Arabic' to `''`. `ConvertEmptyStringsToNull` plus the rule `nullable|required_if:font_family,custom|…` (`SettingsController.php:237`) accept it for Tajawal. **OK by review.** I did not exercise it over HTTP, to avoid mutating the shared settings.

### 3.14 Favicon overwrite (D3)
Reproduced as described in D3. The overwritten file is saved at `C:\Users\MOHAMA~1\AppData\Local\Temp\claude\c490a754aad75318\db9427db-e80f-4ba4-877b-29e3eac2fd0b\scratchpad\qa\favicon-after-tests.ico`. I restored the committed file, which brought the md5 back to `1202f249acc0d887bd6e1316a801ab5e`.

---

## 4. Owner / configuration items (not defects; needed before going public)
- **O1.** All delivery regions cost 0. The pickup option says "استلم طلبك من محلنا", but no store location is configured. The owner must set prices in admin and confirm pickup is real (CEO Q6).
- **O2.** No Hebrew product, category or colour content in the source (import-report §4). The Hebrew UI strings are drafts that need a native review (frontend-report §3). The design audit also raises "סלק" = "beet" (audit M4).
- **O3.** `MAIL_FROM_ADDRESS` is `hello@example.com` and `contact.email` is empty. Set both at deployment.
- **O4.** 32 + 3 colour terms have no swatch hex (import-report §8.5).

## 5. Side effects of this QA run on the shared environment
- I placed 2 local test orders in `database/database.sqlite`: `OV-261203-SRVPU` (ar, delivery, 61.00 ₪) and `OV-261203-ZFYM1` (he, pickup, 8.00 ₪). Both are marked "QA test order - ignore".
- These orders left 4 queued jobs (`NotifyStaffOfNewOrder` and `SendOrderEmails` ×2). `MAIL_MAILER=log`, so they only write to the log if a worker runs.
- Stock on variant 47 (291 بيج) is now 97. Because of that, `wp:verify-dump` on the shared DB reports `Variant stock: 291:بيج` (exit 1). That is the expected result of a real sale, and it confirms the verifier catches drift. Delete the orders or re-seed if a pristine catalog is needed.
- `npm run build` rewrote `public/build` (untracked, same commit).
- `public/favicon.ico` was overwritten by the test run and then restored (D3). Git status is clean apart from the untracked docs.
- The scratch clone and all QA scripts and outputs are under `C:\Users\MOHAMA~1\AppData\Local\Temp\claude\c490a754aad75318\db9427db-e80f-4ba4-877b-29e3eac2fd0b\scratchpad\` (`selk-fresh\`, `qascripts\`, `qa\`).

## 6. Not verified
- Visual rendering of the invoice PDF (no rasteriser here).
- Screen-reader and visual QA. Those belong to the design audit (`design-audit.md`).
- The SMTP path: mail is the log driver, and queued mails were not dispatched.
- POS flows.
- Performance.
- Saving admin settings over HTTP (I avoided mutating shared state).

---

## 7. Re-verification (2026-12-04)

Author: principal-qa-engineer. Code under test: `6a33029` (frontend fix round) on top of `79e3d8e` (backend fix round). The working tree had uncommitted edits to `CLAUDE.md` and `README.md` (the coordinator's documentation item), which I did not touch.
Inputs read: §1–§6 of this report, `decisions.md` (the 2026-12-03 entries), `import-report.md` §11 and `frontend-report.md` §7.
Everything below was run by me against the shared `database/database.sqlite` and the running `php artisan serve` on :8030.
Scripts and outputs are in `C:\Users\MOHAMA~1\AppData\Local\Temp\claude\c490a754aad75318\db9427db-e80f-4ba4-877b-29e3eac2fd0b\scratchpad\qa2\`. The Playwright scripts are `…\scratchpad\pw\qa2-lang*.mjs`.

### 7.1 Gates (PowerShell, `c:\xampp\htdocs\projects\selk`)
| Gate | Result |
|---|---|
| `php artisan test --parallel` | **`Tests: 292 passed (2113 assertions)`**, 37.03 s, 20 processes, exit 0 |
| `git status --short public/` after the suite (D3) | **empty**; `public/favicon.ico` MD5 `1202F249ACC0D887BD6E1316A801AB5E`, same as before |
| `vendor/bin/pint --test` | `{"tool":"pint","result":"passed"}`, exit 0 |
| `vendor/bin/phpstan analyse --no-progress --memory-limit=1G` | `[OK] No errors`, exit 0 |
| `npx vue-tsc --noEmit` | exit 0, no output |
| `npm run build` | `✓ built in 5.94s`, exit 0 |
| Fix-round files run alone (`SelkStorefrontFixesTest`, `LegalPagesAndOrderPrefixTest`, `SiteIconsTest`) | **14 passed (125 assertions)** |
| `wp:verify-dump …\yazeed_wp.sqlite`, at the start and again at the end | every row OK, `Dump and database match.`, exit 0 both times |

### 7.2 Round-1 defects: verdicts
| ID | Verdict | Evidence |
|---|---|---|
| **D1** order prefix | **PASS** | I placed a guest COD order over HTTP on :8030 (`order.py`): `شبر 2 سم Chanel` بيج (variant 47) ×2 + `CHN-BLACK` (variant 76) ×1, "توصيل للداخل", 38.00 ₪. The checkout POST returned 302 to `/ar/order/SLK-261204-IVILJ/thanks?…signature=…`, and the thanks page showed `{"number":"SLK-261204-IVILJ","total":"38.00 ₪"}`. The DB holds `payment=cod`, status pending, total 3800, and the item snapshots. Stock on variant 47 went 100 → 98. Mail subjects (`render.php`): ar `[سلك] طلب جديد #SLK-261204-IVILJ` / `استلمنا طلبك #SLK-261204-IVILJ — سلك`, he `[سلك] הזמנה חדשה #SLK-…` / `קיבלנו את הזמנתך #SLK-… — سلك`. The admin orders list shows only `SLK-261204-IVILJ`. Admin → Settings → Store shows `order_prefix: "SLK"`, and PUT with `POS`, `ov-1` or `A` → **422** with an `order_prefix` error while the stored value stays `SLK`. There is no `'OV'` / `OV-` left in `app resources database config lang routes`. |
| **D2** legal pages | **PASS** | Served `/ar` and `/he` `returns`, `terms` and `privacy-policy` all return 200 with **0** `[…]` matches. Returns and privacy contain +972598355419. The admin Pages screen (`/ar/admin/settings/pages`, also `/he/…`) renders 3 tabs, per-locale title fields and rich-text editors (screenshot `qa2\admin-pages.png`). **HTTP round trip as admin:** I PUT an extra Arabic paragraph plus `<script>` / `<img onerror>` into the Arabic returns body, and a Hebrew title and body, and got a 302. Then `/ar/returns` showed the Arabic marker, `/he/returns` showed the Hebrew title `QA מדיניות החזרות` and the Hebrew marker, and the script and `onerror` were stripped. An empty Arabic title → **422** `pages.terms.title.ar`. I then reverted over HTTP (302) and both markers were gone from the storefront. The revert left a residue (D9), so I restored the exact original values (`restore-pages.php` through `LegalPagesSettings`). `updated_at` is back to 2026-09-05 on all three pages. |
| **D3** favicon in tests | **PASS** | See §7.1. `tests/TestCase.php:17` redirects `app.root_favicon_path` to a temp file. |
| **D4** manifest / monogram | **PASS** | `GET /site.webmanifest` → `"background_color":"#FFFFFF","theme_color":"#2B2F38"`, name `سلك`. `SiteIcons.php` constants: INK `[43,47,56]` (#2B2F38) and COPPER `[163,98,43]` (#A3622B). |
| **D5** mail / PDF colours | **PASS** (one minor leftover elsewhere, D12) | I took 34 Ovalete-specific hex values from `projects/ovalete` (theme/storefront CSS, mail and PDF views, `SiteIcons`, `User`; read-only), excluding white, black and the WhatsApp greens. **0** of them appear in the rendered order mails (ar and he, both kinds), the invoice HTML or the manifest. The mail uses #2B2F38, #8E5522, #A3622B, #B87333, #F4F1EA, #FAF7F2 and greys. The invoice uses #2B2F38, #8E5522, #B87333, #E5E0D8, #FAF7F2 and #5D6167. The invoice PDF rendered (98,166 bytes); I could not inspect it visually. The built CSS/JS contains none of the Ovalete brand hex. The mail keeps Ovalete's generic status tints (#fdf0f0/#f3c9c9 error, #d7efe1/#f1f7f3/#cfe6d8/#245c3f success). These are semantic red and green, not brand colours, so I accept them. |
| **D6** malformed UTF-8 | **PASS** (cosmetic note D10) | A cp1256 `customer_name` sent to `/ar/checkout` with `Accept: application/json` → **422** `errors.customer_name`. A browser-style form post (with a cart and valid honeypot fields) → 302 back to checkout with the session error on `customer_name`, and no order was created. A cp1256 `email` on `/ar/login` → **422**. A raw JSON body with invalid bytes → 200 blank, which is the honeypot's `BlankPageResponder`. None of these produced a 500: the only `local.ERROR` today was caused by my own render script. |
| **D7** brands | **PASS** | `/ar/brands`, `/he/brands` and `/en/brands` → **404**; `/brands` → 301 → 404. `sitemap.xml` lists only pages, categories and products for ar, en and he. `ar-pages.xml` and `he-pages.xml` have no `/brands` URL. `/sitemaps/ar-brands.xml` still answers 200 with an empty `<urlset>` (`X-Robots-Tag: noindex`) but is not in the index, which is acceptable. Admin `/ar/admin/brands` → 200 (the owner can still add brands). |
| **D8** analytics labels | **PASS** | `StoreVisits::title()` via reflection (`visits.php`): ar returns/terms/privacy → `سياسة الإرجاع والاستبدال` / `الشروط والأحكام` / `سياسة الخصوصية`; he → `מדיניות החזרות והחלפות` / `תנאים והגבלות` / `מדיניות פרטיות`. Home, shop, categories, about and contact are labelled too, with no raw paths. |
| **T1** | **PASS** | `SelkStorefrontFixesTest`: "sends each listing category facet with its photo" and "names the about and policy pages in the traffic report" both pass. |
| R2 (favicon overwrite) | **PASS** | Same as D3. |
| C9 (no Ovalete branding) | **PASS for customers** (minor admin/account leftover D12) | See §7.4. |
| C12 (legal pages) | **PASS** | See D2. The owner still has to confirm the wording (O5). |

### 7.3 Regression smoke (:8030, `crawl.py` and `qa2-lang*.mjs`)
- **60 page checks, 0 failures:**
  - ar and he: home, shop, categories, about, contact-us, returns, terms, privacy-policy and cart → 200; checkout with an empty cart → 302 to cart.
  - Unknown page, product, category and `uncategorised` → **404** rendered by `Storefront/Error`.
  - All 7 non-empty and 3 empty category pages → 200 in ar and he.
  - `/` → 301 `/ar`; `/ar/contact` → 301 `/ar/contact-us`.
  - Legacy `/product-category/{slug}/` → 301 `/ar/product-category/{slug}` for all 10.
- **Products:** every dump product's legacy `/product/{post_name}/` → 301, then `/ar/...` and `/he/...` → **200 for all 49 published (0 bad)**. Draft #222 → 301 then **404** in ar and he. The shop total is **49**. `locale.available` = `ar`, `he`.
- **Admin:**
  - `/ar/admin` as a guest → 302 login. A wrong password → 302 back to login, logged as `login_failed`. The correct password → 302 `/ar/admin`.
  - `Admin/Products/Index` total **51**; `site.name` = سلك.
  - These all return 200: dashboard, orders, categories, settings general/home/store/pages/contact, shipping-methods, brands, attributes, products/create and `/he/admin/settings/pages`.
- **Browser** (system Chrome via Playwright): no JS errors apart from one expected **409** on `GET /ar/admin` right after login. That is Inertia's full-reload signal between the storefront and admin areas (`HandleInertiaRequests::version()` appends the area), not a fault.
- **`lang="ar"` marking on /he** (m13): the scope the frontend claimed is **PASS**:
  - `<html lang="he" dir="rtl">`, and the language switcher's `العربية` link carries `lang=ar`.
  - Card titles, category tile names and chips, the product H1, the description, the product category link, and the category H1 and description are marked.
  - No Hebrew text is wrongly marked `ar`. On /ar, nothing in the body is marked except the switcher.
  - Arabic fallback text **outside** that scope is still unmarked; see D11.

### 7.4 Leftover Ovalete references: second pass
I ran `git grep -I -i` for ovalete, أوفاليت, اوفاليت, אובלט, magnit, pâtisserie, patisserie and pastry, plus the 34 Ovalete hex values, `'OV'` and `OV-`. I excluded `docs/org`, `vendor`, `node_modules` and `public/build`. I also scanned `.env` (0), every text column of `database/database.sqlite` read-only (0 hits, including `activity_log`) and the built CSS/JS (0).

| Location | Hit | Classification |
|---|---|---|
| `app/Models/User.php:92` `AVATAR_COLORS` | `#9a4a24`, `#7a3d1f`, `#b4542a` (Ovalete browns) among 8 initials-avatar colours, picked by `crc32(name)` | **Minor, D12.** It shows in the admin header, activity timeline, customers and POS, and in the **storefront account menu** for logged-in customers. Design owns the palette. |
| `CLAUDE.md:3,13`, `README.md:60` (uncommitted coordinator edits) | "cloned from the Ovalete Store project", "Legacy Ovalete Woo… commands" | Acceptable: accurate history and guard-rails. |
| `documentation/{ui-ux-system,deployment-guide,source-website-analysis,admin-operations}.md` | Ovalete direction, `APP_URL=https://ovaletestore.com`, OT Magnit | Docs item, still open. `deployment-guide.md:10` should change before anyone deploys from it. |
| `config/{analytics,media-library,seo}.php` | "Ovalete:" comment prefixes | Acceptable (comments). |
| `app/Migration/Woo/WooImporter.php:43,230`; `app/Settings/GeneralSettings.php:29`; `app/Support/SiteFont.php:12,63`; `database/settings/2026_11_25_120000_add_site_font_settings.php:5` | comments (source format, "OT Magnit" example) | Acceptable. |
| `tests/Feature/**` (9 files) | fixture names and domains | Acceptable (never shipped). |
| `package-lock.json:2` | `"name": "ovalete"` | Acceptable; optional rename. |
| `.claude/skills/**` csv | third-party skill data | Not product code. |
| `resources/views/mail/order.blade.php:71,83,99` | Ovalete's semantic status tints | Acceptable (generic red and green). |
| `lang/*`, `routes`, `database/seeders`, `database/data`, storefront Vue, rendered pages, manifest, mails, invoice | none | Clean. |

### 7.5 New findings
| ID | Severity | Finding | Repro | Expected vs actual | Owner |
|---|---|---|---|---|---|
| **D9** | Minor | Saving the Pages settings rewrites the seeded HTML and bumps "last updated" on pages the admin did not edit. | Log in as admin and open Settings → Pages. Change only the returns page and save. Then save the original text back. | Expected: privacy keeps `updated_at` 2026-09-05, and an unchanged save is a no-op. Actual: returns **and privacy** went 2026-09-05 → 2026-12-04 (terms did not), and their bodies changed from `>+972…` to ` rel="noopener nofollow">&#43;972…`. The text renders the same, but customers see a wrong "last updated" date. Cause: the seed (`2026_12_02_100000_create_legal_pages_settings`) is not in `RichText::clean` canonical form, and `updatePages()` compares the cleaned new value against the raw stored value. Fix: clean the seeded bodies, or compare against `RichText::clean(current)`. | senior-laravel-engineer |
| **D10** | Cosmetic | The UTF-8 encoding error shows the raw field key instead of its label. | Send the cp1256 POST from D6. | Expected: "…الاسم…", the FormRequest attribute. Actual: "يجب أن يكون الحقل **customer name** مشفرًا بـ UTF-8." Only scripted clients can trigger this. | senior-laravel-engineer (optional) |
| **D11** | Minor (a11y) | Arabic fallback text on /he is still unmarked outside the m13 scope. | Open `/he`, `/he/product/chenille-black` and `/he/returns`, then walk the visible text nodes that contain Arabic script and have no `[lang=ar]` ancestor (`qa2-lang2.mjs`). | Unmarked: header nav and footer category names; the card category caption (`article > p.text-caption`); breadcrumb category and product names; the product attribute table (`th` اللون / `td` أسود); the **whole legal page title and body** on /he (Arabic fallback, about 23 nodes); and the brand name سلك in the logo, footer and ©. A Hebrew screen reader will read these with Hebrew rules. Fix: extend `content_locale` to `nav_categories`, breadcrumbs, attribute terms and legal pages (backend), and wrap them (frontend); mark the brand name `lang="ar"`. This becomes moot for any content that gets Hebrew text. | senior-frontend-engineer + senior-laravel-engineer; accessibility-engineer to confirm |
| **D12** | Minor (branding) | Initials avatars can use Ovalete browns. | `User::AVATAR_COLORS`: see §7.4. | Expected: a Selk palette. Actual: 3 of 8 colours are Ovalete brand browns, shown in admin and in the storefront account menu. | senior-product-designer (palette) → engineer |

### 7.6 Release sign-off (supersedes the round-1 sign-off at the top)
- **Local CEO demo: PASS.**
  - Every gate is green and the catalog matches the dump.
  - Guest COD checkout works and produces `SLK-` numbers.
  - The legal pages have no placeholders and are editable in admin.
  - No Ovalete branding is visible to customers.
  - The demo DB is clean: 0 orders, 0 jobs, stock as in the dump.
- **Future public launch: CONDITIONAL.** No code blockers remain. Before going public:
  - **Owner and configuration items:**
    - O1: delivery prices are still 0, and pickup needs a real location.
    - O2: Hebrew content and copy need a native review.
    - O3: the `MAIL_FROM_ADDRESS` / `contact.email` values are still unset.
    - O4: swatch hex values are missing.
    - **O5 (new):** the owner must read and approve the legal wording. The backend replaced the e-mail placeholders with WhatsApp and removed the jurisdiction clause, so the e-mail and the governing-law entity still have to come from the CEO.
  - **Should-fix (minor):** D9 (wrong "last updated" dates are customer-visible), D11 (a11y on /he), D12 (avatar palette).
  - **Deployment hygiene:**
    - `documentation/deployment-guide.md` still says `APP_URL=https://ovaletestore.com`.
    - Production needs `SeoSettings.allow_indexing` on with `APP_ENV=production`. Locally `robots.txt` is `Disallow: /`, which is correct for local.
    - Run `permissions:sync` on deploy (the new `settings.pages` permission).

### 7.7 Side effects of this re-verification on the shared environment
- **The test order was created and fully removed.** `SLK-261204-IVILJ` (order id 1) was deleted over HTTP as admin (`DELETE /ar/admin/orders/1` → 302). `DeleteOrder` restocked it, and variant 47 is back to **100**. The admin show page for order 1 now returns 404.
- **I removed my own leftovers:** the 2 queued listener jobs from that order (ids 337 and 338, `NotifyStaffOfNewOrder` and `SendOrderEmails`, which would fail on the deleted order) and my 4 guest carts (ids 2–5, created today by my scripts).
- **End state:** orders 0, jobs 0, failed_jobs 0. The final `wp:verify-dump` is OK, including **Variant stock 111/111**.
- **Legal pages:** restored byte-for-byte to the pre-QA values, with `updated_at` 2026-09-05 ×3.
- **Rows I left on purpose:**
  - `activity_log` ids **14–26** (order created and deleted, 2 variant stock updates, 2 settings updates, logins, 1 failed login). This is an audit trail, so I did not delete it.
  - Guest carts **6 and 7** (variant 111 ×2 + 76 ×1, created 2026-12-04 00:10–00:11). They were **not created by me**: none of my scripts add variant 111. They probably come from another session running at the same time. Guest carts do not reserve stock.
  - Cart 1 is from 2026-12-03 and predates this run.
- **Files:** `npm run build` rewrote `public/build` (untracked). `public/` git status is clean, and the favicon MD5 is unchanged. I did not edit any product code.

### 7.8 Not verified
- Visual rendering of the invoice PDF (no rasteriser).
- Actual mail delivery (queued listeners were not run).
- POS flows beyond the code review.
- Screen-reader output itself (D11 is a DOM check).
- Performance.
