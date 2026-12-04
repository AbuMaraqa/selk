# Design re-audit — Selk storefront (fix round 79e3d8e + 6a33029)

Author: design-quality-auditor (returned as its final message; saved by the coordinator, condensed). Evidence: `screens/reaudit/` (56 PNG + `_probe.json`), ar/he at 360/768/1280 + spot widths. No screen-reader pass.

## Verdict: PASS WITH FIXES (minor only, nothing blocking)

- M1 body 16px/1.7 — fixed (66 combos measured).
- M2 grid 2/3/4, full rows — fixed.
- M3 focus kept on add-to-cart, repeat clicks → 1 POST — fixed.
- M4 "سلك" in every locale, 0 "סלק" — fixed.
- m1, m2, m3, m4, m6, m7, m8, m12, m14, D-FE8 — fixed (measured). m5, m11 — fixed in code (not triggerable with data). m9 — improved, accepted. m10 — unchanged per ruling. m13 — partly fixed.

## New minor findings (follow-ups)
- N1 Related products 3+1 orphan at 768 (`Products/Show.vue` + `ProductGrid` md:grid-cols-3).
- N2 Rail hover shadow clipped at track edge from sm up (`ScrollRail.vue` sm:px-0).
- N3 Remaining fallback `lang="ar"`: legal pages on /he, `nav_categories` (footer, categories menu, mobile menu, 404 chips), product info-table values — needs backend flag for legal pages and nav_categories.
- Admin legal pages: inner `role="tablist"` lacks aria-controls/arrow keys (complete the pattern or use aria-pressed buttons).

## Regression checks passed
No overflow (66 combos), one H1, correct dir/lang, labels/alt, contrast scan, rails whole cards before/after navigation, product 2-col at 768/1024, footer, hero with real photo, admin legal-pages screen consistent with KTUI settings. Anti-generic-AI checklist still passes.

## Open for CEO
- Price format (m10). Hebrew legal-page content (owner can enter it in Admin → Settings → Pages).
