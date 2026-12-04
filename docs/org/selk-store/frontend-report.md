# Selk storefront: frontend implementation report (step 2)

Author: senior-frontend-engineer. Date: 2026-12-03.
Inputs: `CLAUDE.md`; `brief.md`, `decisions.md`, `design-spec.md` (as amended, §0; G1 approved), `import-report.md`.
Scope: the design spec's §5 checklist (items 1–36 plus 29a), the Ovalete/pastry strings listed in import-report §9, and the admin samples.

## 1. Checklist (design-spec §5)

| # | Item | Status | Notes |
|---|---|---|---|
| 1 | `theme.css` tokens | Done | Copper scale re-valued; ink/ground/line/on-ink/copper/success/danger added; `cocoa`/`cream` are aliases now; Tajawal 800 import removed. |
| 2 | `storefront.css` | Done | Radii (control 10, media 12, card 18), his shadows, `ease-selk`, the type scale as `--text-*` theme tokens (`text-display/page/product/band/section/caption`), `btn*` / `field` / `chip`, `rule-copper(-page/-hero)`, `hero-scrim`, `.rich-text` on tokens, focus outline, `::selection`, body 16px / lh 1.7. Lenis CSS import removed. |
| 3 | `theme-color` | Done | `#2B2F38`. |
| 4 | Layout | Done | Lenis no longer started (native scroll); `AddedToCartPanel` mounted; footer gap on all pages except Home/About (D-FE5). |
| 5 | AnnouncementBar | Done | New. Language links at lg+ show enabled locales only (ar, he). |
| 6 | SiteHeader + CategoriesMenu + AccountMenu | Done | Rewritten. Logo 115/140/170; five-item nav with copper underline; categories menu (click/Enter/Space, hover intent on fine pointers, Esc returns focus); cart badge pulse via `useGsap`. Top bar, currency, socials and hard-coded hex removed. |
| 7 | MobileMenu | Done | Drawer from inline-end, focus trap (`useFocusTrap`), categories disclosure, account row, WhatsApp, language segmented control. Currency/brands removed. |
| 8 | SiteFooter | Done | His `.selk-footer`: rose + name, about text, shop (6 categories), info (route-guarded returns/terms/privacy), custom-order WhatsApp CTA, ink-deep copyright. |
| 9 | WhatsAppButton | Done | `start-5`, ink icon, prefilled general message, rises above the sticky bar, hidden on phones while the panel is open. |
| 10 | PageLoader | Done | Solid copper bar (admin: solid primary); no gradient, glow or blur (D-FE9 for the badge mark). |
| 11 | FlashToast, SearchOverlay, SearchForm, LanguageSwitcher | Done | Token sweep. Toast skips the success flash that the added panel already shows; errors use `role=alert`. Search overlay is light; its direct GSAP import was removed (D-FE10). LanguageSwitcher is unused but swept. |
| 12 | SelkRose | Done | Generated from `selk-rose.svg` (paths copied by script), `currentColor`, `aria-hidden` by default, `title` for About. |
| 13 | Icon | Done | `box`, `pen` (+ `user` for the header). |
| 14 | Home page | Done | His order. Uses `newArrivals` / `offers` / `featured`; empty sections omitted; ground/white alternation computed over visible sections. |
| 15 | HeroSection | Done | Full-bleed, rounded bottom 32/56/80, physical-left scrim and text (the documented exception), copper rule, one CTA; one-time entrance via `useGsap`. |
| 16 | FeatureTrio, ProductSection, CustomOrderBand, ClosingCta | Done | New. Solid ink band and a quiet ground-soft band; no stock photos. |
| 17 | CategorySlider + CategoryTile | Done | 2.2/3/4/5/6 per view, rose fallback, current tile on category pages. |
| 18 | SectionHeading | Done | Rule, subtitle, "عرض الكل" pill, `tools` slot. |
| 19 | ScrollRail | Done | No controls of its own; exposes `prev/next/atStart/atEnd/overflowing` (RTL-aware). New `RailArrows` renders them in the heading. |
| 20 | Delete Ovalete home components | Done | BrandMarquee, SpotlightSection, UspStrip, CategoryRail, OffersSection, ProductRailSection, ScrollVelocity (no importers). `Catalog/CatalogFilters.vue` deleted too (no longer used). |
| 21 | PageHeader | Done | Plain / ground tones; shared `Breadcrumbs.vue` extracted (also used by the product page). |
| 22 | Catalog/Index | Done | No sidebar. Header, category slider, count + sort, search/sale chips, `dense` grid, pagination, empty/no-results states, `opacity-60 aria-busy` while loading. Brand route still renders (unlinked). |
| 23 | Categories/Index | Done | Tile grid with counts; search box, banner and stats removed. |
| 24 | ProductGrid, Pagination | Done | 2/3/4 (+xl 5 when `dense`); numbered 44px squares, ink current, mirrored chevrons. |
| 25 | ProductCard | Done | His card: 3:4 contained photo, label, 2-line title, price, full-width ink button with adding/added states, "اختر الخيارات" link, out-of-stock line; feeds the added panel. Backorder badge not possible (D-FE7). Title size on phones: D-FE1. |
| 26 | useAddedToCart + AddedToCartPanel | Done | Client-side state only (no new shared props); 6 s auto-dismiss paused on hover/focus; Esc and GET visits close it; polite live region, no focus steal; bottom sheet on phones. |
| 27 | Products/Show (+ ProductBuyBox) | Done | Breadcrumb, 2-column grid, sticky info column, price block, short description, picker, buy row, COD/delivery rows + WhatsApp ask, SKU/category meta, description, "معلومات إضافية" table, related with skeleton. Types moved to `types/product.ts` (page 164 lines). |
| 28 | ColorSwatches + VariantPicker | Done | Spec 3.6.1 (fill precedence, his ring, unavailable diagonal, radio-group keyboard, no toggle-off). `?color=` via `useColorQuery.ts` (term id: D-FE2). Live on 6 products (D-FE3). `useVariantSelection.ts` unchanged. |
| 29 | Gallery, PriceBlock, StickyBuyBar, QuantityInput, ProductTrust | Done | Phone swipe strip + dots; md+ main + thumbs with 200 ms crossfade; stock line with success dot; countdown on ground; sticky bar shows the chosen colour; COD + delivery rows kept (Q6). |
| 29a | `dense` / `hideCategory` | Done | Catalog passes `dense`; the category label is hidden on category pages. |
| 30 | Cart + OrderSummary | Done | One bordered list with dividers, row busy state, unavailable message, his empty state with the rose, COD line, continue link. |
| 31 | Checkout, Thanks, StoreField | Done | Flow unchanged; region radio cards (selected copper + brand-50), danger error banner, "جارٍ إرسال الطلب…", payment note under submit; Thanks with rose, number/total, and "طلباتي" for signed-in users. |
| 32 | About, Contact | Done | About verbatim (D-FE4), rose draw-in via `useRoseDraw` (useGsap, skipped under reduced motion). Contact: ground header with verbatim intro, three blocks, WhatsApp primary; phone/email/socials/branches only when configured; no form (Q4). |
| 33 | Pages/Show | Done | `Storefront/Pages/Show` against `page{title, body, updated_at}`; ground header with "آخر تحديث" (Latin digits); empty-body state. The body is rendered with `v-html`: it is the server-sanitised HTML the contract defines (`RichText::clean` in `PageController::legal`). |
| 34 | Error | Done | Rose draw (404) or status digits, search, home/shop/WhatsApp, category chips. Donut, glow and inline `<style>` removed. |
| 35 | Account/Auth sweep | Done | Tokens, radii and weights swept. AuthCard's radial-gradient panel replaced by an ink panel with the rose. Trader sign-up hidden on Register and Dashboard (D2); existing traders still see their status. OrderStatusPill uses semantic colours only for completed/cancelled. |
| 36 | Copy | Done | See §3. |
| G | Verify | Done | §4 and §5. The spec's grep (`ovalete`, `#c9a24d`, `#2b160f`, `font-extrabold` in storefront Pages/Components) returns nothing. |

Deviations are recorded with dates in `design-spec.md` → "## Deviations" (D-FE1 to D-FE10).

## 2. Small backend touches (flagged for review)

- `app/Http/Controllers/Storefront/CatalogController.php`: listing facets now carry each category's `image` (`ImageResource`, eager-loads `media`). The shop/category "تسوّق حسب التصنيف" slider (spec 3.4) needs the photos and no other listing prop had them.
- `app/Support/Analytics/StoreVisits.php`: the About page label key `storefront.our_story` (removed with the Ovalete copy) became `storefront.about_us`.
- `resources/js/Pages/Admin/Settings/Edit.vue`: the custom-font name no longer defaults to "OT Magnit Arabic" (Ovalete's font). Validation is `nullable|required_if:font_family,custom`, so an empty default is valid.

## 3. Copy and branding

- `lang/{ar,he,en}/storefront.php` rewritten. ar is the owner's verbatim copy where his site has it (home, features, bands, footer, about, contact paragraphs from the WP dump, sort labels, cart-empty), plus plain labels. Removed Ovalete/pastry keys: `hero_eyebrow/title/subtitle/secondary`, `usp_*`, `brands_*` copy, `offers_*`, `spotlight_eyebrow`, `hero_stat_*`, `best_sellers`, `picked_for_you`, the pastry `about_*`/`footer_about`/`categories_subtitle`/`contact_intro`, the filter/sidebar keys, and the trader sign-up strings. Kept as decided: `trust_cod`, `trust_delivery` (owner confirms the regions wording), `cart.payment_note`.
- `lang/{ar,he,en}/admin.php`: `font_preview_title/text` are Selk; the OT Magnit examples were removed; new `font_name_placeholder`. `lang/*/forms.php` product placeholders: chenille instead of chocolate. `lang/*/common.php` `search_placeholder` no longer mentions brands.
- Admin samples: `FontSettingsFields.vue` ("Selk · … · ₪ 8.00"), `SeoSettingsFields.vue` (`@username`), `SmtpSettingsFields.vue` (`mail.example.com`).
- `lang/*.json` holds only generic Laravel strings; no Ovalete content was found there, so nothing changed.
- Ovalete visuals removed: brand marquee, category-words marquee, spotlight, donut 404, gold top bar, all hard-coded hex values in storefront components, gradient page banners, the AuthCard gradient blobs, Lenis smooth scroll, the Tajawal 800 weight. No OT Magnit font is loaded (`font_family` stays `tajawal`).
- **Hebrew strings are DRAFTS** (mine): every value in `lang/he/storefront.php`, plus the he values for `font_preview_title`, `font_preview_text`, `font_name_help`, `font_name_placeholder`, `forms.products.name_placeholder` / `description_placeholder` and `common.search_placeholder`. Only the strings the spec marks as taken from his live /he site (הוספה לסל, נוסף לסל, הסל שלך ריק, דברו איתנו בוואטסאפ, דילוג לתוכן) are not mine. All of it needs a native review. Product and category content stays Arabic in /he (there are no translations in the source; see import-report §4).

## 4. Screenshots (`docs/org/selk-store/screens/`)

These come from the local app (`php artisan serve --port=8030`, built assets, seeded SQLite) in Chromium via Playwright, with reduced motion emulated so no frame is mid-animation. Desktop is 1280px wide and phone is 360px. Each file is the full page, captured with a viewport grown to the page height, because Chromium's stitched full-page capture dropped already-loaded images.

- Per locale (`ar`, `he`) × viewport (`desktop`, `phone`): `home`, `shop`, `category-floral-wire`, `product-chenille-black`, `cart`, `checkout`, `about`, `contact`, `returns`, `404`, `added-panel` (40 files).
- Interactions: `ar-desktop-categories-menu.png`, `he-desktop-categories-menu.png`, `ar-phone-menu-open.png`, `he-phone-menu-open.png`, `ar-desktop-product-colour-swatches.png`.
- Live reference, captured read-only (GET only, no clicks or forms): `reference-live-desktop-home.png`, `reference-live-desktop-category-floral-wire.png`, `reference-live-phone-home.png`.
- `_report.json`: HTTP status and console errors/warnings per page. Every page returned 200 with no console errors or warnings. The four 404 pages returned 404 (expected), and their only console line is the browser's own "Failed to load resource: 404" for the document.

Comparison with the live site: the section order, hero, feature trio, category rail, card language, header and footer match. Every visible difference is one the spec chose on purpose: a solid ink custom-order band instead of the stock-photo gradient, no cacti photo band, WhatsApp-green CTAs instead of white-on-copper (contrast), no placeholder social links, and cart/account icons in the header. One data difference: live shows the اوراق تغليف and تل زينة tiles, while `HomeController` hides categories that have no published products.

Interaction checks done (Playwright, `tb-فلاور`): 2 swatches, one tab stop; ArrowLeft in RTL selects the next swatch and writes `?color=54`; End and Home work; clicking the selected swatch keeps it selected; reloading with `?color=54` preselects it; no console errors. Add to cart from the product page opens the panel, and the toast no longer repeats the message.

Not checked: 768px screenshots (only 360 and 1280 were captured), and a manual screen-reader pass.

## 5. Gates (final code, 2026-12-03)

- `npx vue-tsc --noEmit`: exit 0.
- `npm run build`: "✓ built in 3.96s".
- `php artisan test --parallel`: **281 passed (2008 assertions)**, 20 processes, 31.00 s. That is the baseline, and **no tests were changed**: no test depended on the removed Ovalete UI strings.
- `vendor/bin/pint --test`: `{"tool":"pint","result":"passed"}`.
- `vendor/bin/phpstan analyse`: `[OK] No errors`.
- Spec grep: no matches. No static `style="…"` attributes, no physical `ml/mr/pl/pr/left/right` utilities and no hex values in storefront components (the hex values exist only in `SelkRose` path data). All storefront components are under 200 lines; the largest is `Products/Show.vue` at 164.

## 6. Open items

1. **Test side effect (backend):** `SiteIcons::generate()` writes `public_path('favicon.ico')`, so `php artisan test` overwrites the committed Selk favicon (`SiteIconsTest`). I restored it with `git checkout -- public/favicon.ico` after each run. A test should fake that path.
2. **Hebrew review** of all draft strings (§3).
3. **Owner wording:** `trust_delivery` ("توصيل للداخل والضفة والقدس") and the legal-page placeholders (import-report §8).
4. **Backend fields for later:** a card stock status for the backorder badge (D-FE7); a term code for `?color=` (D-FE2); a related-products limit of 4 if Design wants it (D-FE8).
5. `documentation/ui-ux-system.md` still describes the Ovalete "soft pâtisserie" direction. That is a documentation task (the coordinator's post-close list).
6. The screenshots (≈17 MB) are left uncommitted in the workspace to keep the repository light. The coordinator's planning docs (`brief.md`, `decisions.md`, `design-spec.md`, `staffing-plan.md`) were untracked before this step and are still uncommitted; the only change I made to them is the dated "## Deviations" section in `design-spec.md`.
7. Independent audit (design-quality-auditor) is still required before "done", per design governance.

## 7. Fix round (2026-12-03, after design-audit.md and the coordinator/CEO rulings in decisions.md)

| Audit item | Fix | Evidence (`screens/fix/`, `_fix-log.txt`) |
|---|---|---|
| M1 body 17px / 1.75 | The storefront body rule (16px, lh 1.7) is now unlayered in `storefront.css`, so the unlayered admin rule in `theme.css` no longer wins. The admin is untouched. | Computed body on /ar/about: `16px / 27.2px` (= 1.7). |
| M2 ragged last row | `ProductGrid` is 2 / 3 / 4 columns, never 5 (ruling: his `columns-4`). | Listing at 1280 (ar, he): 4 columns, 24 cards = 6 full rows. `*-1280-listing-floral-wire.png` |
| M3 focus lost while adding | Card, buy-box and sticky-bar buttons use `aria-disabled` + `aria-busy` while adding (native `disabled` only when not purchasable); repeat clicks are ignored. | Keyboard Enter on a card button and on the product buy button: focus is on the same button while adding and after. `ar-1280-card-add-focus.png`, `ar-1280-product-add-focus.png` |
| M4 Hebrew brand | "سلك" replaces "סלק" in `lang/he/storefront.php` (whatsapp_message_general, about_lead) and `lang/he/admin.php` (font_preview_title). Per the CEO ("Arabic in every locale"), the Latin "Selk" in `lang/en/storefront.php`, `lang/en/admin.php` and the `FontSettingsFields.vue` sample is replaced too. The settings migrations (site name/SEO) are backend files, so I did not touch them. | `grep "סלק" lang resources` → no matches. |
| m1 hero at 768–1023 | Text block `md:max-w-[50%] lg:max-w-[34rem]`. | Measured right edge ≤ 50% of the width at 768/900/1023/1280 (ar, he). `*-768-hero.png` (see the note on missing images below). |
| m2 phone rail button wraps | Phone product slides are 62% (his `selk-storefront.css` mobile value). | Rail card button at 360: 44px tall (one line). `ar-360-home.png` |
| m3 sliced card at the edge | From sm up the rail track is exactly the container width and the slides are sized with gap-aware `calc()`: categories 3 / 4 / 5 / 6, products 3 / 3 / 4. Arrows scroll one full view. Phones keep his deliberate partial-slide peek (2.2 categories, 62% products). | "0 sliced" for every rail at 1280 and 768, ar and he. `*-1280-home-rails.png` |
| m4 "عرض 0–0 من أصل 0" | The count, sort and empty toolbar are hidden when there are no results. | `ar-1280-empty-category-wrapping-paper.png`, `ar-1280-empty-search.png` (no count shown). |
| m5 empty related section | The section is hidden once the deferred prop resolves empty; the `no_related` string was removed. | n/a on current data (every product has related items). |
| D-FE8 → show 4 related | The page shows at most 4 (`slice(0, 4)`); the backend still sends 8. | 4 related cards. `ar-1280-product-related.png` |
| m6 menu stays open on focusout | CategoriesMenu (and AccountMenu) close when focus leaves the button + panel. | Code: `onFocusOut` in both. |
| m7 invalid field focus | The `field` utility keeps a danger border and ring when `aria-invalid="true"`, focused or not; StoreField no longer adds its own border class. | Checkout submitted empty: focus is on `#customer_name`, border `rgb(180, 35, 24)` (danger). `ar-1280-checkout-error-focus.png` |
| m8 float covers © | The copyright strip gets `pb-24` on phones and `md:ps-24`. | Text-range measurement: clear at 1280 and 360. `*-footer-whatsapp.png` |
| m9 font sizes | The footer uses `text-sm` body and the `text-section` brand size (instead of the 15px / 28px one-offs). | — |
| m10 price format | Unchanged (ruling). | — |
| m11 loader badge | Ring only (no `shadow-lg`), `font-medium`, the initial is `aria-hidden`. | — |
| m12 dense padding | Dense listing cards keep `p-2` at every width. | Listing captures. |
| m13 `lang="ar"` on fallback text | Uses the backend's new `content_locale` (ProductCard, CategoryCard, ProductDetail + its category, listing facets) through `Composables/useContentLang.ts`. It marks product titles (cards and H1), descriptions, the product category link, category tile names and chips, and the category page H1 and description (via the facet entry). The Hebrew UI chrome stays unmarked; /ar marks nothing. The prop is optional in the types, so the frontend also works without it. | /he: H1, description, category link, card titles and tile names carry `lang=ar`; the breadcrumb "דף הבית" has none; /ar card titles have none. |
| m14 | Product page `md:grid-cols-2` (sticky from md); the 404 WhatsApp action is now `btn-secondary` with a green icon. | 768 product columns `348px 348px`. `ar-768-product.png`, `ar-1280-404.png` |

Gates right before the commit (on top of the backend's 79e3d8e): `npx vue-tsc --noEmit` exit 0; `npm run build` "✓ built in 4.79s"; `php artisan test --parallel` **292 passed (2113 assertions)** (this includes the backend's new tests); `vendor/bin/pint --test` passed. The test run no longer rewrites `public/favicon.ico` (fixed by the backend).

Notes:
- **Local DB state during the screenshots:** the backend re-seeded the shared SQLite. `GeneralSettings.logo_path` / `favicon_path` and `HomeSettings.hero_image` are now empty (`woo:import-home-assets` has not been re-run), so the fix-round captures show the text logo fallback and a hero without its photo. That is data, not code. I did not re-import assets into the DB the backend is working on. The hero rule (m1) was verified by measurement instead.
- The rail "peek" on phones is kept on purpose (his mobile design, spec 1.1); the ruling's "no sliced card" is applied from sm up, where his site shows whole cards.
- `/brands` now 404s while no brand has products (backend). The storefront has no link to it: the header "About ▾ → Brands" entry and the mobile-menu Brands row were removed in round 1, and the footer never linked it. `Pages/Storefront/Brands/Index.vue` stays only for the route.
- The commit contains only my files, staged by explicit path after the backend committed 79e3d8e. The shared index was clean at that point.
