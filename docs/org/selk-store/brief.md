# Initiative: Selk store (سلك) — Ovalete platform clone for yazeed.maraqatech.com

## CEO request (Arabic, translated)
"I have this project (backup of yazeed.maraqatech.com). Copy the Ovalete project, make the store design like the one I built (have the design engineers make something like it), and move the categories and images into the new project."

## Facts established by the coordinator (verified)
- New project: `c:\xampp\htdocs\projects\selk` = `git clone` of `c:\xampp\htdocs\projects\ovalete` at 30e33fa (Laravel 13 + Inertia v3 + Vue 3 TS + Tailwind 4, KTUI admin). Git remote removed on purpose (Ovalete's GitHub repo must NOT receive Selk commits). `.env` copied with a NEW APP_KEY, APP_NAME="سلك", APP_URL=http://127.0.0.1:8030, SQLite at `database/database.sqlite` (empty, not migrated yet). composer + npm deps installed.
- Read `selk/CLAUDE.md` and `selk/documentation/` for the platform's conventions (money in agorot, ProductVariant is the purchasable unit, Arabic default locale with hidden prefix, /he and /en routes, HasTranslatedSlug, catalog seeders `database/data/catalog/*.json` currently contain OVALETE data and must be replaced).
- Source WordPress site: **"سلك" — "تحف فنية منسوجة يدوياً بالأسلاك"**, WooCommerce + Astra + Elementor + TranslatePress (ar default, he_IL), currency ILS. Live and reachable at https://yazeed.maraqatech.com (reference for the design; read-only, never log in or submit forms).
- Source data (untrusted, extracted, no PHP files): `c:\xampp\htdocs\projects\yazeed-source\`
  - `yazeed_maraq.sql` — full MySQL dump (wp_ prefix).
  - Same dump parsed into SQLite for easy querying: `C:\Users\MOHAMA~1\AppData\Local\Temp\claude\c490a754aad75318\db9427db-e80f-4ba4-877b-29e3eac2fd0b\scratchpad\yazeed_wp.sqlite` (all values TEXT; tables wp_posts, wp_postmeta, wp_terms, wp_term_taxonomy, wp_term_relationships, wp_termmeta, wp_options, wp_trp_* ...). Parser script beside it: `wpparse.py`.
  - `yazeed.maraqatech.com/wp-content/uploads/` — 64 MB of images (2026/06, 2026/09, 2026/10, 2026/11 …).
  - `yazeed.maraqatech.com/wp-content/uploads/selk-storefront/` — the owner's custom storefront layer: `selk-design.css`, `selk-storefront.css`, `selk-storefront.js`, `selk-rose.svg`. This is the core of "the design I built".
  - `yazeed.maraqatech.com/wp-content/cache/supercache/...` — rendered HTML of shop, product, about, returns, terms pages.
- Catalog in source: 11 product_cat terms (Uncategorised + اسلاك وبرية floral-wire(41), بذور beads, تب فلاور لاصق floral-tape, اسلاك حديد steel-wire, اوراق تغليف wrapping-paper, تل زينة tulle, شبر ribbon, فراشات butterflies, بوكس boxes, عدد مساعدة florist-tools); 49 published + 2 draft products; 68 product_variation rows (variable products with attribute pa_color, 58 color terms); 160 attachments. Pages: Home (Elementor, id 7), shop, about (من نحن), returns, terms, privacy, contact.
- Hebrew translations live in TranslatePress tables (`wp_trp_*`).

## Out of scope unless the CEO says otherwise
- Deploying, DNS, touching the live yazeed site or the Ovalete production server.
- Migrating WP orders/customers (only 1 placeholder order exists).
