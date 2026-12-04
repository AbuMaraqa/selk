# Staffing plan: Selk store (سلك)

Author: chief-of-staff. Input: `brief.md` (facts verified by the coordinator), `selk/CLAUDE.md`, the `design-governance` skill, and a skim of `app/Console/Commands/` (see Evidence).

## Tier

**Tier 2.** This is a feature-sized engagement on a platform that already exists and is tested: a storefront restyle from an approved reference, plus a catalog data import. It needs Design because it touches UI. It is not Tier 3: there is no new product, no new domain model and no business-model question, so there are no PRD, BA, requirements, CTO or project-director phases.

The coordinator's proposed shape is **confirmed**, with four corrections:
1. **Pre-flight by the coordinator.** These are Tier 0 actions the coordinator does before anyone starts:
   - Scrub the secrets copied over from Ovalete's `.env`.
   - Move the parsed WP SQLite out of the session scratchpad.
   - Check that the Woo Store API config no longer points at Ovalete.
2. **Reuse what exists.** The importer should reuse the existing `WooImporter` mapping and `catalog:export-seed`, not build a second pipeline.
3. **Explicit owner for Ovalete branding.** Removing Ovalete branding is split between the backend and frontend steps, so each part has a named owner.
4. **Two justified deviations from design governance:** no separate ux-researcher and no design-system-architect. Reasons are below; the coordinator must accept them.

## Pre-flight (coordinator, Tier 0, before step 1)

| # | Action | Why |
|---|---|---|
| P1 | Clear or neutralise the Ovalete credentials in `selk/.env`: set mail to `log`; blank the payment gateway, WooCommerce consumer key/secret, any SMS/WhatsApp/analytics keys and any `WOOCOMMERCE_URL`/Store API base URL. | `.env` was copied from Ovalete. As it stands, Selk dev could send email through Ovalete's SMTP, charge through Ovalete's gateway, or (if someone runs `woo:migrate`) pull Ovalete's live catalog. |
| P2 | Copy `yazeed_wp.sqlite` (and `wpparse.py`) from the scratchpad to `c:\xampp\htdocs\projects\yazeed-source\`. | The brief puts it in the session scratchpad, which can be cleared. The importer must read from a durable path. |
| P3 | Run `php artisan migrate` on the empty SQLite and confirm `php artisan test` is green on the untouched clone. | Gives a baseline. Later failures can then be blamed on our changes, not the clone. |

## Staffing plan

| Step | Agent | Input | Deliverable | Parallel with | Gate |
|---|---|---|---|---|---|
| 1A | **senior-product-designer** | `brief.md`; live https://yazeed.maraqatech.com (read-only: no login, no form submits); `yazeed-source/.../uploads/selk-storefront/` (`selk-design.css`, `selk-storefront.css`, `selk-storefront.js`, `selk-rose.svg`); supercache HTML for shop, product, about, returns and terms; Ovalete storefront code in `selk/resources/js/Pages/Storefront`, the storefront components and `resources/css/storefront.css`; `useMotion.ts`; `HomeSettings`. | `docs/org/selk-store/design-spec.md`, containing: (a) a **Reference findings** section that cites only what was actually fetched or read (URLs, file paths); (b) token changes to `storefront.css` (colour, type, radius, spacing), including whether Selk's fonts replace Tajawal or sit beside it; (c) a page-by-page mapping from the Selk reference to the platform's storefront pages (home, category/shop, product with colour variants, cart, checkout, about/returns/terms/contact, header/footer, mobile nav); (d) all states (empty category, out of stock, variant unavailable, loading); (e) RTL ar/he and the language switcher; (f) motion within `useMotion` rules; (g) logo, favicon and rose motif usage; (h) a list of Ovalete-specific UI to remove or hide (brands UI, Ovalete copy and imagery). | 1B | — |
| 1B | **senior-laravel-engineer** | `brief.md`; `selk/CLAUDE.md` + `documentation/`; the durable copy of the WP SQLite / SQL dump (untrusted); `yazeed-source/.../wp-content/uploads/` (local files); the existing `app/Migration/Woo/WooImporter`, `WooMigrate`, `CatalogExportSeed`, `CatalogImportTranslations`, `CatalogAssignBrands`; `database/data/catalog/*.json`. | (1) An idempotent artisan import command that reads from the dump: 11 categories (with hierarchy), 49 published + 2 draft products, 68 variations as `ProductVariant` + `pa_color` terms (58), prices converted to agorot, stock and SKUs, images attached from local upload files (no network calls to the live site), `he` translations from `wp_trp_*`, and per-locale unicode slugs. (2) `database/data/catalog/*.json` regenerated with Selk data; Ovalete seed data removed (`wholesale-prices.json`, brand assignments). (3) Ovalete branding/content removed on the data/settings side: store name, contact details, SEO defaults, `HomeSettings` content, brand names in `lang/{ar,he,en}.json`, mail templates, and static page content imported from the WP pages (about, returns, terms, privacy, contact). (4) Product/page HTML from the dump sanitised on import (shortcodes, Elementor markup, scripts). (5) Pest tests for the importer. (6) `docs/org/selk-store/import-report.md` reconciling source vs imported counts, using real command output. | 1A | **G2: import report** shows reconciled counts; `php artisan test` + `vendor/bin/pint` pass (real output). |
| G1 | coordinator | `design-spec.md` | Spec approval recorded in `docs/org/selk-store/decisions.md` | — | **G1: spec approved before any UI build.** The CEO has already approved the visual direction (his own site), so the coordinator approves the spec against the reference and governance §4-5. The CEO is consulted only if the spec departs materially from his site (e.g. changes fonts or palette, drops a page section). |
| 2 | **senior-frontend-engineer** | Approved `design-spec.md`; imported data from 1B (needed for realistic verification). | Storefront implementation per spec: tokens, layout, pages, components (each under ~200 lines, `<ResponsiveImage>`, logical RTL utilities, UI text in lang files), Ovalete UI removed or hidden per spec §h, favicon/icons regenerated (`branding:icons`). Notes on any deviation, written back to Design via `design-spec.md` "Deviations" rather than decided silently. `npx vue-tsc --noEmit` + `npm run build` output. | — | Starts after G1. Final verification after G2. |
| 3A | **design-quality-auditor** (independent) | `design-spec.md`, the live reference site, the running storefront (ar + he, desktop + mobile). | `docs/org/selk-store/design-audit.md`: pass / pass-with-fixes / fail, covering fidelity to the Selk reference, governance §5 checklist, RTL and accessibility basics. | 3B | **G3: pass or pass-with-fixes.** Fixes loop back to step 2. |
| 3B | **principal-qa-engineer** | Everything above. | `docs/org/selk-store/qa-report.md`, covering: full `php artisan test`, pint, phpstan, vue-tsc, `npm run build` (real output); an independent re-count of imported data against the dump; smoke test of browse → product with colour variant → cart → checkout (no real payment) in `/ar` and `/he`; legacy `/product/{slug}/` 301s for the WP slugs; no Ovalete strings, images or credentials left (grep + visual); imported HTML rendered safely (no script execution from WP content). | 3A | **G4: QA verified = done.** |
| 4 | **chief-of-staff** | All deliverables that actually exist. | `docs/org/selk-store/executive-report.md` | — | — |

Post-close (coordinator, Tier 0): update the project `CLAUDE.md` title and the brand references in `documentation/*.md` from Ovalete to Selk.

### Why each agent is on the plan
- **senior-product-designer:** governance requires a spec before UI build. "Make it like my site" is a design translation job (a WP/Elementor layout mapped onto a Vue component system), which belongs to Design, not Frontend.
- **senior-laravel-engineer:** the import command is Laravel and Eloquent work inside an existing migration pipeline. One engineer is enough because the mapping layer already exists.
- **senior-frontend-engineer:** implements the approved spec. One engineer is enough: this is a restyle of existing pages, not new flows.
- **design-quality-auditor:** governance requires an independent audit for UI work, and the implementer cannot audit their own work.
- **principal-qa-engineer:** "done" requires independent verification. This covers both the data migration (counts) and regression on a tested platform.

### Deliberately not staffed (with reason)
- **senior-product-manager / business-analyst / requirements-engineer:** scope is already defined by the CEO and the brief. There is nothing to discover.
- **principal-cto / architects / project-director:** no new architecture. The importer extends an existing pattern, and with 5 agents and 4 gates the plan is simple enough to run without a director.
- **senior-ux-researcher (governance deviation):** the only "research" needed is inspecting one reference the CEO built and approved. There are no users to interview and no competitive scan to run. The designer documents this inspection, with citations, in the spec's Reference findings section.
- **design-system-architect (governance deviation):** the storefront already has a token system (`storefront.css`). The work is re-valuing tokens, not designing a system. The designer specifies the token changes; the auditor checks token discipline.
- **application-security-auditor:** this work does not touch auth, payments or personal data. The one security-relevant point, untrusted WP HTML, is covered by the import sanitisation (1B) and the QA rendering check (3B). **Escalate to the auditor only if** 1B introduces a new HTML sanitiser or the frontend adds new `v-html` rendering of imported content.
- **accessibility-engineer, performance engineers, DevOps, docs:** no new interaction patterns, no deploy, and the docs edits are a coordinator post-close item.

## Sequence and parallelism

```
P1-P3 (coordinator)
  ├─ 1A designer ── G1 spec approved ─┐
  └─ 1B laravel engineer ── G2 import verified ─┤
                                      2 frontend engineer
                                      ├─ 3A design-quality-auditor ┐
                                      └─ 3B principal-qa-engineer  ┴─ G4 → 4 executive report
```

## Questions only the CEO can answer

**None are blocking.** The work proceeds on the defaults below. The CEO can override any of them at any time.

| # | Decision | Default we proceed with |
|---|---|---|
| D1 | **English storefront.** The source site has only ar + he; the platform ships ar/en/he. | Public locales are **ar + he**. `/en` is hidden from the language switcher, sitemap and hreflang, if configuration allows this without breaking the tested platform. If it doesn't, `/en` stays live with ar fallback content and this is reported. |
| D2 | **Ovalete-only features** (brands, wholesale/trader prices, sales-rep POS, extra currencies). | Keep the code, ship no data. Hide brand and wholesale UI on the storefront while it is empty. Nothing is deleted from the platform. |
| D3 | **Fidelity.** "Something like the one I built." | Faithful to his identity (palette, typography, rose motif, overall layout feel), rebuilt with the platform's components and quality rules. It is not a pixel copy of the Elementor markup. |
| D4 | **The 2 draft WP products, and the "Uncategorised" category.** | Drafts are imported as drafts (not visible on the store). Empty "Uncategorised" is not imported. |
| D5 | **Prices, stock, SKUs.** | Taken as-is from the dump (ILS → agorot). No repricing. |

## Assumptions
- The live yazeed site is the approved visual reference. It is read-only: no login, no form submissions, no write requests.
- Images are imported from the local `uploads/` copy, not downloaded from the live site.
- WP orders and customers are not migrated (per the brief).
- No git remote, push, deploy or DNS work. Any outward-facing action needs explicit CEO approval.
