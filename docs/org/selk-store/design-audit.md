# Design audit — Selk storefront (step 2, independent)

Author: design-quality-auditor (returned as its final message; saved to this file by the coordinator, condensed only for formatting).
Evidence screenshots/metrics: `screens/audit/` (+ implementer's `screens/`). Live site compared via the implementer's `reference-live-*.png` captures. No screen-reader pass.

## Verdict: PASS WITH FIXES — no blockers, 4 majors

## Major
- **M1** Body text 17px / 1.75 instead of 16px / 1.7: `resources/css/theme.css:65,69` unlayered rules beat `storefront.css` `@layer base`. Fix: layer/scope the admin body rule.
- **M2** Ragged last row on listings ≥1280px: `ProductGrid.vue:17` `xl:grid-cols-5` with 24/page. Recommended: drop xl 5 columns (his site is `columns-4`).
- **M3** Keyboard focus lost on add-to-cart: native `disabled` while adding in `ProductCard.vue:99`, `ProductBuyBox.vue:13`, `StickyBuyBar.vue:47`. Fix: `aria-disabled` + ignore repeat clicks.
- **M4** Hebrew brand "סלק" reads as "beet": footer/site name, `lang/he/storefront.php:120,147`, `lang/he/admin.php:293`. CEO decision.

## Minor
- m1 Hero text over photo at 768–1023 (`HeroSection.vue:42`) → `md:max-w-[50%] lg:max-w-[34rem]`.
- m2 Phone rail card button wraps in ar at 360 (`Home/ProductSection.vue:26`).
- m3 Rails slice the last card at the container edge (`ScrollRail.vue:53`).
- m4 "عرض 0–0 من أصل 0 نتيجة" on empty listings (`Catalog/Index.vue:59`).
- m5 Empty related section still rendered (`Products/Show.vue:147–159`).
- m6 Categories menu stays open on focusout (`CategoriesMenu.vue`).
- m7 Focused invalid field shows copper instead of danger border (`storefront.css:119`).
- m8 WhatsApp float covers "© 2026" (`WhatsAppButton.vue:30–31`).
- m9 7–9 font sizes per screen vs 6 (re-count after M1; `SiteFooter.vue:36,39`).
- m10 Price format `‏8.00 ₪` vs his `₪8.00` (shared Money helper) — Design decision.
- m11 PageLoader badge `shadow-lg`/`font-semibold`; initial read inside `role=status` → border only + `aria-hidden`.
- m12 Dense card padding `xl:p-2` not applied (`ProductCard.vue:55`).
- m13 Arabic fallback content on /he lacks `lang="ar"` — needs backend fallback flag.
- m14 Spec notes: product page at 768 stacked (consider `md:grid-cols-2`); 404 has two filled primaries.

## Chenille scannability
Acceptable once M2 is fixed (photo carries colour, titles never clipped at 360–1280 ar/he, category label hidden, sort by name, 2 pages). Uneven owner photos = content task.

## Deviation rulings
D-FE1 yes · D-FE2 yes (interim) · D-FE3 yes · D-FE4 yes · D-FE5 yes · D-FE6 yes · D-FE7 yes, deferred · **D-FE8 no (show 4 related)** · D-FE9 yes (+aria-hidden) · D-FE10 yes.

## Passed (measured)
No horizontal overflow in 60 page×width×locale combos; correct dir/lang; one H1 per page; no unlabelled controls or missing alt; no AA contrast failures in scan; header metrics per spec; tab order, focus ring, menu/drawer keyboard + focus trap; checkout inline errors with aria-describedby + focus to first invalid (ar/he); anti-generic-AI checklist passes.

## Open for CEO
- M4 Hebrew brand rendering.
- Checkout shows "مجاني" for every delivery region until the owner sets prices.
