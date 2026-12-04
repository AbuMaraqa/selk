# Design spec: Selk storefront (سلك)

Author: senior-product-designer (Design). Status: **for G1 approval** by the coordinator.
Inputs: `brief.md`, `staffing-plan.md`, `decisions.md`, `selk/CLAUDE.md`, and the reference sources cited in section 1.
Scope: the public storefront of `c:\xampp\htdocs\projects\selk` (ar + he; en per D1). Admin, POS, mail and PDF are out of scope, except where a shared token changes them by accident (noted in section 2).

Fidelity rule (D3): we keep his identity: palette, Tajawal, the copper rule under titles, the wire-rose mark, the card language, the section order and his copy. We rebuild it with the platform's components and quality rules. We do **not** copy Astra/Elementor quirks: placeholder social links (`href="#"`), plugin-default blue in the cart drawer, white-on-copper text that fails contrast, or empty sections.

---

## 0. Decisions that need an answer (read first)

> **Amended after CEO decisions (2026-12-02, recorded in `decisions.md`).** All six are now resolved:
> - **Q1:** chenille stays as **41 separate simple products**, as on the live site. Product 222 stays a draft and there are no redirects. The 41-swatch picker is **parked** as the chenille solution. `ColorSwatches` stays specified (3.6.1) as the generic picker for any variable product with a colour attribute. The listing gets density rules for the 41 near-identical ₪8 cards (3.4.1).
> - **Q2:** import `cfvsw_color` where present (coordinator default). No hex values are invented.
> - **Q3:** hero keeps `uploads/2026/06/hero-bg.jpg`. It can be changed later in settings.
> - **Q4 / Q5:** deferred. Phase 1 has no contact form and no full cart drawer. The contact page shows phone, WhatsApp and email when configured. Cart feedback is the "added to cart" panel only (3.9).
> - **Q6:** the store **does** offer cash on delivery and delivery to regions. Those promises stay visible on the product page, the cart and the checkout. Ovalete's shipping regions are kept, with prices set by the owner in admin.
>
> The table below is kept as history.

| # | Question | Default this spec builds | Why it matters |
|---|---|---|---|
| Q1 | **How the 41 chenille colours are sold.** The live site sells **41 separate simple products** (`/product/chenille-<colour>/`, ₪8.00 each; `floral-wire` = "عرض 1–12 من أصل 41 نتيجة", 4 pages of near-identical cards). The dump also holds a **draft** variable product, id 222 "أسلاك شنيل ملوّنة — ١٠٠ قطعة، ٣٠ سم", with 41 `pa_color` variations. D4 imports drafts as drafts, so the swatch picker would never be visible. | Design both. **Recommended** (needs CEO/coordinator OK): publish product 222 as the single chenille product with 41 swatches. Hide the 41 simple products. 301 each `/product/chenille-<colour>/` to the variable product with `?color=<code>` so the colour is preselected. | Big shopping-experience difference: one page with 41 swatches versus 4 pages of identical cards. This is a data decision (1B + CEO), not a styling one. |
| Q2 | **Swatch colours for 32 of the 41 terms are missing.** `wp_termmeta.cfvsw_color` exists only for terms 28–53. The 32 chenille-specific terms (65–96: كريمي، كريمي فاتح جداً، سكني فاتح، … أخضر غامق) have no hex. | Fallback: the swatch shows a centre crop of that variant's photo (section 3.6). **Recommended:** the owner enters 32 hex values in Admin → Attributes (the `color_hex` column exists). Design does not invent his colour values. | Without hex values, 32 swatches are photo crops. They work, but look less crisp than flat colour dots. |
| Q3 | **Hero photo.** The live hero `uploads/2026/06/hero-bg.jpg` is a stock succulent from the Astra starter template. So are `pexels-scottwebb-1931143.jpg` and `CTA-bg.jpg` (cacti). His own work exists in uploads: `2026/06/FB_IMG_1781021686475.png` (wire cherry blossom in a woven vase) and `FB_IMG_1781021670926.png` (wire narcissus). | Hero keeps `hero-bg.jpg` (his live choice; swappable in HomeSettings, no code change). The two lower bands drop their stock photos (solid ink band, ground band). **Recommended:** a real photo of his work in the hero. | Governance §5 rejects decorative stock imagery. The hero stays only because it is his approved live choice. |
| Q4 | **Contact form.** His contact page has a form ("اكتب لنا": name, email, phone, subject, message). The platform has no contact-message endpoint. | Phase 1: contact page without the form. WhatsApp is the primary channel, as on his site. The form design is specified (3.12) and is built only if backend adds an endpoint. | Needs a backend endpoint (validation, honeypot, throttle, mail). |
| Q5 | **Cart drawer.** His site uses a slide-out cart drawer (Modern Cart). The platform has a cart page, and shared props carry only `cart_count` (CLAUDE.md security rule). | Phase 1: keep the cart page and add an **"added to cart" panel** (3.9) built from client-side data. A full drawer needs a cart-summary JSON endpoint (backend). | Avoids widening shared props. |
| Q6 | **Delivery/payment promises.** Ovalete copy says "الدفع نقداً عند الاستلام" and "توصيل للداخل والضفة والقدس". His site shows no such promise. | Remove the trust tiles from the product page. Keep the payment note at checkout only if checkout really is COD for Selk. | Do not publish promises the owner hasn't made. |

---

## 1. Reference findings (only what was actually read or fetched)

### 1.1 Files read (his custom layer and theme output; treated as untrusted data, nothing executed)
- `yazeed-source/yazeed.maraqatech.com/wp-content/uploads/selk-storefront/selk-design.css`. Site-wide layer and the main source of his tokens:
  - `:root`: `--selk-ink #2b2f38`, `--selk-ink-deep #22252d`, `--selk-muted #5d6167`, `--selk-ground #f4f1ea`, `--selk-ground-soft #faf7f2`, `--selk-surface #ffffff`, `--selk-line #e5e0d8`, `--selk-accent #b87333`, `--selk-accent-deep #8e5522`, `--selk-accent-soft #d79a5b`, `--selk-r-lg 18px`, `--selk-r-md 12px`.
  - Shadows: `--selk-shadow-sm: 0 1px 2px rgba(43,47,56,.05), 0 4px 14px rgba(43,47,56,.05)`, `--selk-shadow-md: 0 2px 4px rgba(43,47,56,.04), 0 14px 34px rgba(43,47,56,.10)`. Easing: `--selk-ease cubic-bezier(.22,.61,.36,1)`.
  - Header: sticky, `rgba(255,255,255,.94)` + `backdrop-filter: saturate(160%) blur(12px)`, 1px line border-bottom, `box-shadow 0 6px 24px -18px rgba(43,47,56,.45)`. Menu links: weight 500. A 2px copper underline animates `scaleX(0→1)` in .25s on hover/current, and the text turns accent-deep. Dropdown: 1px line border, radius 14, shadow-md, padding 8, min-width 220. Items have radius 9, padding 10×14, hover background ground and accent-deep text.
  - Buttons: radius 12. Elementor CTA has padding 16×30, weight 600, copper background, shadow `0 10px 22px -12px rgba(142,85,34,.75)`. Hover goes to accent-deep and lifts 2px.
  - Hero (Elementor `qmxml9o`): min-height 600 / 500 (≤1024) / 440 (≤767). Overlay `linear-gradient(90deg, ground-soft .97 0%, .9 36%, .35 58%, 0 74%)`; on mobile `180deg …`. H1 `clamp(2rem, 1.1rem + 3.1vw, 3.5rem)`, weight 700, lh 1.3. A **56×4 copper rule above the H1** (`::before`, margin-bottom 22).
  - Feature trio (`abpiwyd`): overlaps the hero by −52px (−40 tablet, −28 mobile). Cards: white, 1px line, radius 18, shadow-sm, padding 24. Title 1.08rem, description .93rem/1.8. On mobile the icon sits beside the text.
  - Empty home product sections are **collapsed** (`:not(:has(.selk-section))`), "so visitors never see a stray heading or a blank band".
  - Custom-design band (`qkopngd`): padding 96/64. Overlay `linear-gradient(120deg, rgba(34,37,45,.94), rgba(43,47,56,.86) 55%, rgba(142,85,34,.7))`. Text `rgba(255,255,255,.84)` lh 1.95.
  - Section title gets a `::after` **44×3 copper rule**, margin-top 12. "View all" is a pill: 1px line, radius 999, padding 9×16.
  - Cards (`.selk-card`, loop products): white, 1px line, radius 18, padding 10 (10/10/16 in the loop). Hover: `translateY(-4px)`, shadow-md, border `rgba(184,115,51,.35)`. Media radius 12, **aspect 3/4, `object-fit: contain`, ground background** ("whole photo, never cropped: most product shots are 3:4"). Image scales 1.04 on hover over .45s. Loop button: full width, ink background, white text, radius 10, padding 11×14, .88rem/500; hover copper.
  - Category tiles: radius 18, padding 10, image 1:1 cover, title centred, 1rem/600, count .8rem muted.
  - Shop header: breadcrumb .86rem muted. Title `clamp(1.8rem, 1.3rem + 1.6vw, 2.6rem)`/700 with a **48×3 copper rule**. Description muted, 68ch, lh 1.9. Border-bottom line, pb 22, mb 28. Sort select: line border, radius 10, padding 10×14.
  - Pagination: 42×42, radius 12, line border. Current/hover: ink fill, white text.
  - Product page: gallery radius 18. Thumbs radius 12 with a line border; active one is copper. Title `clamp(1.5rem, 1.15rem + 1.3vw, 2.1rem)`/700 lh 1.45. Short description lh 1.95.
  - Forms: line border, radius 10. Focus: copper border + `0 0 0 3px rgba(184,115,51,.16)`.
  - Focus ring: `outline: 2px solid accent; outline-offset: 3px`. `::selection` is copper with white text.
  - Footer `.selk-footer`: ink background, text `#c4c1ba`, .94rem/1.9. Inner max 1248, padding 64/24/48. Grid `1.5fr 1fr 1fr 1.2fr`, gap 40×48. Brand: 30px mark in accent-soft + "سلك" 1.7rem/700 white. About text `#b3b0a9` 36ch. Column titles white 1rem/600. Link hover accent-soft. CTA: copper, radius 12, padding 12×20, WhatsApp icon. Bottom strip ink-deep with `border-top rgba(255,255,255,.07)`, copyright `#9a978f` .86rem. Tablet: 2 columns. Mobile: 2 columns, brand and contact span full width.
  - `prefers-reduced-motion`: all transitions and transforms removed.
- `…/selk-storefront/selk-storefront.css`. Slider sections: `.selk-section` margin-block `clamp(40px, 6vw, 72px)`. Header row: title + subtitle at start, tools (view all + arrows) at end. **Arrows sit in the header, never on top of cards**: 42px circles, line border, disabled at .35 opacity, chevrons mirrored in RTL. Mobile hides the arrows and shows 62% slides. Card stock states: sold-out badge in ink, backorder badge in muted. A sold-out card has its image at opacity .55 + `saturate(.6)` and a muted, struck-through price. The category fallback is an SVG at 42% width, copper, opacity .55; hover `rotate(-12deg) scale(1.06)`.
- `…/selk-storefront/selk-storefront.js`. Swiper bootstrap. Slides per view for categories: 2.2 → 3 @544 → 4 @768 → 5 @1024 → 6 @1200 (from the `data-selk-slider` JSON in the shop cache). Speed 420ms, keyboard on. Autoplay disabled under reduced motion. Falls back to native scroll-snap.
- `…/selk-storefront/selk-rose.svg`. The brand mark: viewBox `21.60 4.96 61.23 99.28`. A single-stroke spiral rose, then a stem and a leaf. Stroke `#B87333`, width 5.6, round caps. `aria-label="وردة منسوجة من السلك"`.
- Uploads viewed as images: `2026/08/selk-logo.png` (480×194: ink Arabic wordmark "سلك", copper spiral rose, copper "SELK" letter-spaced under it), `2026/08/selk-site-icon-300x300.png` (copper rose on an ink rounded square), `2026/06/hero-bg-768x512.jpg` (stock succulent, plant at physical right), `2026/06/CTA-bg-768x512.jpg` (stock cacti row), `2026/06/pexels-scottwebb-1931143-768x515.jpg` (stock succulent), `2026/06/FB_IMG_1781021686475-245x300.png` and `FB_IMG_1781021670926-300x300.png` (his wire flower pieces, cut-out), `2026/11/chenille-black-300x225.jpg` and `chenille-forest-green-139x300.jpg` (product shots: a bundle on a light background with the colour name printed on the photo; mixed aspect ratios 4:3, 3:4, ~1:2.2).
- `…/uploads/elementor/css/post-22.css` (kit): globals primary `#B87333`, secondary `#2B2F38`, text `#5D6167`, accent `#8E5522`. **All typography is Tajawal** (primary 600, secondary 400, text 400, accent 500). Container 1140.
- `…/elementor/css/post-7.css` (home): hero has rounded bottom corners `0 0 80px 80px` (56 tablet, 32 mobile), padding 56/24. Hero background `2026/06/hero-bg.jpg`. Text column has `margin-right: 50%`. Section backgrounds alternate `#FFFFFF` / `#F4F1EA`. CTA section backgrounds `pexels-scottwebb-1931143.jpg` and `CTA-bg.jpg`.
- `…/elementor/css/post-104.css` (about): hero band `#F4F1EA`, padding 96. Text 58% / image 34% (rose at 66% width). H1 46px/600/lh 1.15. Lead 18px/1.85 `#5D6167`. Buttons copper, radius 10, padding 14×34, hover `#8E5522`. Section H2 34/30px. Process steps: three columns with a 1px `#E5E0D8` top border, pt 26. Step number 15px/600 copper; title 21px/600; text 16px/1.85. Final band `#2B2F38`: H2 32px white, text 17px `#C6C2BA`.
- `…/elementor/css/post-153.css` (contact layout): ground header band, padding 84/44. H1 42px/600. Intro 18px/1.85. Three columns with top borders: title 18px/600, text 16px/1.8.
- Supercache HTML (`…/cache/supercache/yazeed.maraqatech.com/`):
  - `shop/index-https.html`:
    - Astra inline CSS: `--ast-global-color-0 #B87333 … -2 #2B2F38, -3 #5D6167, -4 #F4F1EA, -5 #FFFFFF, -6 #FAF7F2, -8 #1A1D1B`.
    - Body is `'Tajawal',sans-serif` 16px, lh 1.65. Headings Tajawal 700. Container `.ast-container{max-width:1240px}`. Page content background `#FFFFFF` (`ast-plain-container`).
    - Google Fonts link `Tajawal:400,500,700`.
    - Logo widths 170 / 140 (tablet) / 115 (mobile).
    - Announcement bar `.selk-bar` ("نُنفّذ تصاميم حسب الطلب"): `#2B2F38` background, `#F4F1EA` text, 13px, padding 11×24 (mobile 9×16, 12px).
    - Header: logo at start; nav (الرئيسية، المتجر، التصنيفات ▾ with 10 categories، من نحن، تواصل معنا) + three social links with `href="#"` at end.
    - Mobile header: logo plus a hamburger at end, dropdown menu.
    - Categories slider "تسوّق حسب التصنيف" above the grid. `ul.products columns-4` (tablet 3, mobile 2).
    - Result count "عرض 1–12 من أصل 49 نتيجة". Sort options verbatim.
    - Card: category label → title → price `₪8.00` → "إضافة إلى السلة".
    - Footer markup with columns تسوّق / معلومات / عندك فكرة لقطعة خاصة؟.
    - Floating WhatsApp (`.selk-wa--float`: 56px, `#25D366`, physical `right:20px; bottom:96px`).
    - Cart drawer (Modern Cart) recoloured by him: highlight/count/floating icon `#B87333`, header text `#2B2F38`, header background `#F4F1EA`, body `#5D6167`. The plugin-default primary `#0284C7` was left in place.
    - **`.selk-enq` swatch styles** (his own design for colour choice): `.selk-enq__pick` text ink .95rem; `.selk-enq__chosen` copper 600; swatches 34px circles, gap 9, border `1px #D9D2C6`, fill `var(--selk-swatch)`; hover `scale(1.08)`; active `box-shadow: 0 0 0 2px #fff, 0 0 0 4px #B87333`; focus `outline 2px #B87333 offset 3`. WhatsApp CTA pill `#25D366`.
  - `product/chenille-black/index-https.html`: same chrome. Variation-free simple product.
  - `about/index-https.html`: verbatim copy (used in 3.11).
  - `returns/index-https.html`: H1 "سياسة الإرجاع والاستبدال". H2s: مدة الإرجاع، ما لا يمكن إرجاعه، اختلاف القطع اليدوية، إذا وصلت القطعة تالفة، كيف تطلب الإرجاع، استرداد المبلغ.
  - `terms/index-https.html`: H1 "الشروط والأحكام". H2s: المنتجات والأسعار، طبيعة العمل اليدوي، الطلبات المخصصة، التوفر والإلغاء، الملكية الفكرية، حدود المسؤولية، القانون المطبّق. Both are plain prose pages.
- `yazeed-source/yazeed_maraq.sql` (searched with Grep, not executed):
  - `wp_term_taxonomy` has 58 `pa_color` terms (28–53, 65–96).
  - `wp_terms` gives their Arabic names and codes.
  - `wp_termmeta.cfvsw_color` holds 26 hex values (terms 28–53 only).
  - Variable product 222 is `draft`, with 41 `product_variation` children ("اللون: أبيض"…).
  - Home Elementor data holds the shortcode order `[selk_categories limit="12"]`, `[selk_products type="new" limit="8"]`, `[selk_products type="on_sale" limit="8"]`, `[selk_products type="featured" limit="8"]`.
  - Verbatim feature texts, custom-design text and closing CTA text (quoted in section 6).

### 1.2 Live site, fetched read-only with WebFetch (no login, no form submitted)
- `https://yazeed.maraqatech.com/`: section order:
  1. Hero: H1 "تحف فنية منسوجة يدوياً بالأسلاك لتعكس ذوقك الفريد", button "تصفح المشغولات" → /shop/.
  2. Features: صُنع بحب وشغف / تغليف آمن ومحكم / تصاميم حسب الطلب.
  3. "تسوّق حسب التصنيف" with "عرض الكل" (10 categories with images).
  4. "وصل حديثاً" (8 products, "عرض الكل" → `/shop/?orderby=date`).
  5. "منتجات مميزة", subtitle "قطع اخترناها لأنها تُظهر الحرفة في أوضح صورة.", no cards.
  6. "هل تبحث عن تصميم خاص بك؟" → WhatsApp "تواصل معنا لتنفيذ فكرتك".
  7. "مستعد لاقتناء قطعتك الفنية؟" → "تسوق الآن".
  8. Footer.

  Contact channel is WhatsApp only (`wa.me/972598355419`). The language switcher shows العربية / עִבְרִית. The fetch could not see stylesheet links (text conversion); those facts come from the cache HTML above.
- `https://yazeed.maraqatech.com/shop/`: as in the cache. 10 category tiles, no counts, 49 results, 4-column grid, numbered pagination, no sidebar.
- `https://yazeed.maraqatech.com/product-category/floral-wire/`: H1 "اسلاك وبرية". Description "أسلاك وبرية مرنة بألوان متعددة لتشكيل الورود والأعمال اليدوية." "عرض 1–12 من أصل 41 نتيجة" across 4 pages, every card ₪8.00 "إضافة إلى السلة".
- `https://yazeed.maraqatech.com/product/chenille-black/`: breadcrumb الرئيسية / اسلاك وبرية / title. One image. Title "أسلاك وبرية أسود", `₪8.00`. Short description "ربطة ١٠٠ سلك شنيل بطول ٣٠ سم باللون أسود…". No variation selector. "إضافة إلى السلة". SKU `CHN-BLACK`. "التصنيف:". Tabs الوصف / معلومات إضافية. "منتجات ذات صلة" (4).
- `https://yazeed.maraqatech.com/he/`: chrome strings in Hebrew ("דילוג לתוכן", "הוספה לסל", "נוסף לסל", "סגירת הסל", "הסל שלך ריק", "סה״כ בסל", "חזרה למעלה", "דברו איתנו בוואטסאפ"). **Page content is still Arabic** (TranslatePress coverage is partial). No Hebrew font is visible in the fetched text.
- `https://yazeed.maraqatech.com/about/`: headings and copy (see 3.11). Hero image is `selk-storefront/selk-rose.svg`.
- `https://yazeed.maraqatech.com/contact/`: H1 "تواصل معنا"; intro (reply within one business day); H3 blocks الطلبات المخصصة / حالة طلبك / إرجاع أو استبدال; form "اكتب لنا" (الاسم*, البريد الإلكتروني*, رقم الهاتف, الموضوع, رسالتك*, "أرسل الرسالة"). WhatsApp is the only visible channel. (Text summarised by the fetch tool; paragraph copy must be taken verbatim from the WP page in the dump.)

### 1.3 Selk (Ovalete clone) code read
`resources/css/storefront.css`, `resources/css/theme.css`, `resources/views/app.blade.php`, `app/Settings/HomeSettings.php`, `app/Settings/GeneralSettings.php`, `app/Http/Controllers/Storefront/HomeController.php`, `app/Support/Csp/StorePolicy.php` (grep), `app/Support/SiteIcons.php` (grep), `routes/web.php` (grep), `resources/js/types/index.d.ts`, `Composables/useMotion.ts`, `Composables/useVariantSelection.ts`, `Layouts/StorefrontLayout.vue`, `Pages/Storefront/{Home/Index, Catalog/Index, Categories/Index, Products/Show, Cart/Index, Checkout/Index, Pages/About, Pages/Contact, Error}.vue`, `Components/Storefront/{SiteHeader, SiteFooter, MobileMenu, WhatsAppButton, SectionHeading, ProductCard, ProductGrid, ProductGallery, ProductPriceBlock, ProductTrust, StickyBuyBar, VariantPicker, ScrollRail, ScrollVelocity, Icon, Catalog/CatalogFilters, Home/*}.vue`, `Components/Common/PageLoader.vue`, `lang/ar/storefront.php` (grep).

Facts that shape the spec:
- The platform already supports `display_type: 'color'` with `terms[].color` (from `attribute_terms.color_hex`). Variants carry their own `image`.
- `select()` toggles a term **off** when it is clicked again.
- CSP: `font-src 'self' data: blob:`, `style-src 'self' + nonce`, `img-src 'self' data: blob:`. Fonts are already self-hosted through `@fontsource`. `GeneralSettings.font_family` defaults to `tajawal`. The custom OT Magnit font exists only as an optional upload; `storage/app/public` is empty in Selk.
- No routes exist yet for returns / terms / privacy.

---

## 2. Design tokens (exact values) mapped onto the existing system

### 2.1 Principle
Existing utility names (`cocoa`, `cream`, `sand`, `hairline`, `brand-*`, `gold`) are used by about 40 components, plus Account, Auth and POS. We **re-value** them and add **Selk semantic names** that all new or edited code must use. The old names stay as aliases so untouched screens keep rendering.

### 2.2 Colour (`resources/css/theme.css` @theme, shared, and `storefront.css` @theme)

| Selk token (new, use this) | Value | Source | Legacy alias kept (re-valued) | Use |
|---|---|---|---|---|
| `--color-ink` | `#2B2F38` | selk-ink / ast-2 | `--color-cocoa` | Headings, body ink, card button fill, footer background |
| `--color-ink-deep` | `#22252D` | selk-ink-deep | (none) | Footer bottom strip |
| `--color-muted` | `#5D6167` | selk-muted / ast-3 | (none) | Secondary text, descriptions, prose paragraphs (6.2:1 on white) |
| `--color-surface` | `#FFFFFF` | selk-surface / ast-5 | `--color-cream` (**now white**: his page background is white) | Page and card background |
| `--color-ground` | `#F4F1EA` | selk-ground / ast-4 | `--color-sand` | Image wells, alternate bands, hover backgrounds |
| `--color-ground-soft` | `#FAF7F2` | selk-ground-soft / ast-6 | (none) | Hero scrim, closing band |
| `--color-line` | `#E5E0D8` | selk-line | `--color-hairline` | All 1px borders and dividers |
| `--color-line-strong` | `#D9D2C6` | his swatch border | `--color-sand-deep` | Swatch outline, hover border on ghost controls |
| `--color-on-ink` | `#C4C1BA` | footer text | (none) | Text on ink (7.5:1) |
| `--color-on-ink-muted` | `#B3B0A9` | footer about | (none) | Secondary text on ink |
| `--color-on-ink-faint` | `#9A978F` | copyright | (none) | Copyright on ink-deep (5.3:1) |
| `--color-whatsapp` / `-dark` | `#25D366` / `#1DA851` | his `.selk-wa` | unchanged | WhatsApp only |
| `--color-gold` | → `var(--color-copper-soft)` | (none) | alias only | Remove from all edited code |

Copper scale (`--color-brand-*`, re-valued; `--color-copper*` aliases added):

| Step | Hex | Source | Contrast note | Use |
|---|---|---|---|---|
| 50 | `#FBF6F0` | derived | (none) | Selected radio card background, tint |
| 100 | `#F5EADD` | derived | (none) | Hover tint |
| 200 | `#EBD3BA` | derived | (none) | Tint borders |
| 300 = `copper-soft` | `#D79A5B` | selk-accent-soft | 5.5:1 on ink | Accents **on ink** (footer mark, footer link hover) |
| 400 | `#C8834A` | derived | (none) | (rare) |
| 500 = `copper` | `#B87333` | selk-accent / ast-0 | **3.8:1 on white** (non-text only) | Rules, underline indicators, focus outline, swatch selection ring, icons, borders on hover |
| 600 = `copper-strong` | `#A3622B` | derived | **4.8:1 with white text** | **Filled primary buttons**, cart badge |
| 700 = `copper-deep` | `#8E5522` | selk-accent-deep / ast-1 | 5.8:1 on white | Primary hover, copper **text** (category label, chosen colour, sale price, links) |
| 800 | `#6F421B` | derived | (none) | Pressed |
| 900 | `#523114` | derived | (none) | (rare) |
| 950 | `#36200D` | derived | (none) | (rare) |

Semantic colours, for meaning only: success `#2E7D4F` (in-stock dot, "free" shipping), danger `#B42318` (errors, unavailable). warning/info stay as they are.

Contrast decisions (computed with the WCAG relative-luminance formula; values are ±0.1):
- His white-on-`#B87333` buttons are **3.8:1, which fails AA** for 16px text. Filled buttons therefore use `copper-strong #A3622B` (4.8:1) and hover to `copper-deep #8E5522` (5.8:1). `#B87333` stays for every non-text use. The visual difference is small and keeps his warm copper.
- WhatsApp green with white text is about 2:1 and fails. WhatsApp buttons use **ink text and an ink icon on `#25D366`** (6.8:1). The green is still unmistakably WhatsApp.
- The step number "٠١" (his copper 15px) uses `copper-deep`.

Shared-token side effect: `theme.css` is imported by admin too. Re-valuing `brand-*` makes admin accents copper. That is intended for Selk; the admin auditor should only check that nothing becomes unreadable.

### 2.3 Typography
- **Family: unchanged.** Tajawal is his only typeface (Elementor kit and Astra), and the platform already self-hosts it. The stack stays `'Tajawal', 'IBM Plex Sans Hebrew', ui-sans-serif, system-ui, sans-serif`.
- **Hebrew:** Tajawal has no Hebrew glyphs. Hebrew text falls through to **IBM Plex Sans Hebrew**, already self-hosted with `@fontsource/ibm-plex-sans-hebrew` 400/500/700. `unicode-range` means an Arabic page never downloads it.
- **CSP:** nothing to change. Fonts are bundled by Vite from `node_modules` and served from `'self'`. **Never** link Google Fonts (his WP did); that would violate `font-src 'self'`. `GeneralSettings.font_family` must stay `tajawal`, with no custom font uploaded.
- **Weights: 400 / 500 / 700.** Remove `@import '@fontsource/tajawal/800.css'` from `theme.css`, and replace `font-extrabold` with `font-bold` in every storefront file. Tajawal has no 600, so his "600" already renders as 700. This is a justified deviation from governance §4 (400/500/600).
- Body (storefront only, in `storefront.css` base, **not** `theme.css`): `font-size: 1rem` (his 16px; the platform's 17px is Ovalete's), `line-height: 1.7` for ar/he.
- Scale (add as `@utility` in `storefront.css`):

| Utility | Size | lh | Weight | From his CSS | Used for |
|---|---|---|---|---|---|
| `text-display` | `clamp(2rem, 1.1rem + 3.1vw, 3.5rem)` | 1.3 | 700 | hero H1 | Home hero H1 only |
| `text-page` | `clamp(1.8rem, 1.3rem + 1.6vw, 2.6rem)` | 1.35 | 700 | shop page-title | Every page H1 (shop, category, cart, checkout, about, contact, legal, 404) |
| `text-product` | `clamp(1.5rem, 1.15rem + 1.3vw, 2.1rem)` | 1.45 | 700 | product_title | Product H1 |
| `text-band` | `clamp(1.6rem, 1.1rem + 1.8vw, 2.4rem)` | 1.4 | 700 | band headings | Ink band, closing band, about H2s |
| `text-section` | `clamp(1.25rem, 1.05rem + .9vw, 1.75rem)` | 1.35 | 700 | selk-section__title | Section headings |
| `text-lg` (TW) | 1.125rem | 1.6 | 500/700 | about lead 18px, h-title 21px→20 | Leads, step titles, panel headings (20px = `text-xl`) |
| `text-base` | 1rem | 1.7 | 400/500/700 | body, card title .98rem | Body, card titles, buttons |
| `text-sm` | .875rem | 1.5 | 500 | loop button .88rem | Card buttons, meta, sort, footer lists |
| `text-[.8125rem]` → `text-caption` | 13px | 1.45 | 500 | .78–.86rem labels | Category label, breadcrumb, counts, announcement |
| `text-xs` | 12px | 1.3 | 700 | badge .75rem | Badges only |

Rule: at most 6 sizes on one screen, excluding the 12px badge. Long prose (descriptions, legal, short description) uses `leading-[1.9]` (his 1.9–1.95). Headings use `text-wrap: balance`. Letter-spacing stays 0 for ar/he (the existing rule in `storefront.css` stays).

### 2.4 Spacing, layout, radius, elevation, motion
- **Spacing:** Tailwind 4px scale only. His 14/18/22/26 values are normalised to 12/16/20/24.
- **Container:** `container-store` becomes `mx-auto w-full max-w-[77.5rem] px-5 lg:px-6` (his Astra `.ast-container{max-width:1240px}` with 20px padding).
- **Section rhythm** (his `clamp(40px, 6vw, 72px)`): `py-12 md:py-16 lg:py-18` (48/64/72) for home bands. Headings to content: `mt-6`.
- **Radius:** three steps plus the pill.
  - `--radius-control: 10px`: inputs, selects, **all buttons**, qty stepper, card buttons. His values are 10 (loop and about buttons) and 12 (Elementor CTA); normalised to 10.
  - `--radius-media: 12px`: image wells inside cards, gallery thumbs, dropdown panels (his 14 → 12), pagination items, icon tiles.
  - `--radius-card: 18px`: cards, category tiles, gallery main, panels. Below 768px it is 14px, as in his mobile rule.
  - `rounded-full`: badges, the "view all" pill, swatches, header icon buttons, the WhatsApp float.
  - **Remove** `rounded-[2rem]`, `rounded-3xl` and `rounded-2xl` from the storefront.
- **Elevation:** `--shadow-card` = his shadow-sm; `--shadow-lift` = his shadow-md (exact rgba values in 1.1). Borders are the default surface treatment. Shadow appears **only** on hover/lift, on popovers and dropdowns, and on the feature cards that overlap the hero photo.
- **Motion:**
  - `--ease-selk: cubic-bezier(.22,.61,.36,1)`.
  - Durations: 200ms (colour, border), 250ms (lift, underline, panel), 400ms (image zoom on hover; his .45s).
  - Hover lift: −4px on cards and tiles, −2px on buttons.
  - All of it is disabled under `prefers-reduced-motion` (the existing global rule stays).
  - **No** scroll-driven or decorative animation; his site has none.
  - Lenis smooth scroll is **turned off**: remove `startSmoothScroll()` from `StorefrontLayout`. His site uses native scrolling (`scroll-behavior: smooth` for anchors only). The `useMotion` helpers stay; with no Lenis instance they are no-ops.
  - GSAP use is limited to: the hero entrance (3.2.2), the add-to-cart badge pulse, and the rose stroke draw on About and 404. All go through `useGsap`.
- **Focus:** `:focus-visible { outline: 2px solid var(--color-copper); outline-offset: 3px; }`. That is 3.8:1 on white and 3.5:1 on ink, which passes non-text contrast.
- **Selection:** `::selection { background: var(--color-copper); color: #fff; }`.
- **Icons:** keep the inline `Icon.vue` set (24px grid, stroke 1.75, round caps). Add two icons for the feature trio:
  - `box`: `M3 7.5 12 3l9 4.5v9L12 21l-9-4.5v-9ZM3 7.5l9 4.5 9-4.5M12 12v9`
  - `pen`: `M4 20h4L19 9a2.8 2.8 0 0 0-4-4L4 16v4ZM13.5 6.5l4 4`

### 2.5 Brand motifs
1. **Wire rose** (`SelkRose.vue`, new): inline SVG copied from `selk-rose.svg`. Set `stroke="currentColor"`, remove the hard-coded `#B87333`, remove `role`/`aria-label`, and default to `aria-hidden="true"` (optional `title` prop for the one meaningful use). Uses:
   - Footer brand (28px, `copper-soft`).
   - Feature trio tile 1 (24px, `copper-deep`).
   - Category image fallback (42% width, copper, 55% opacity).
   - Empty states (64px, copper, 55%).
   - About hero (illustration, about 280px tall).
   - 404 (120px).
   - Ink band (lg+, 160px, `copper-soft`).

   Nowhere else: it is a mark, not wallpaper.
2. **Copper rule** (`@utility rule-copper`): a block `::after` 44×3px, radius 3px, `bg-copper`, `mt-3`, under every section title. Page titles use 48×3 with `mt-3.5`. The hero uses 56×4 **above** the H1 with `mb-5`. This is his signature; it is not an eyebrow.
3. **Logo:** `selk-logo.png` (wordmark + rose) on light surfaces only. On ink (footer) use the rose plus "سلك" set in Tajawal 700 white, as he did.

---

## 3. Screen-by-screen spec

Breakpoints are Tailwind's: `sm 640`, `md 768`, `lg 1024`, `xl 1280`. Desktop chrome switches at `lg` (his Astra switch is at 921).

### 3.1 Header (global)

```
┌ AnnouncementBar (ink, scrolls away) ──────────────────────────────────────────────┐
│                       نُنفّذ تصاميم حسب الطلب                       العربية | עברית │  ← lang only lg+
└───────────────────────────────────────────────────────────────────────────────────┘
┌ Header (sticky, white/95 + blur, 1px line bottom, soft shadow) — RTL shown ──────┐
│ [selk-logo 170w]        الرئيسية  المتجر  التصنيفات▾  من نحن  تواصل معنا   ⌕  👤  🛒③ │
└───────────────────────────────────────────────────────────────────────────────────┘
 mobile (<lg):  [logo 115w]                                         ⌕  🛒③  ☰
```

- **AnnouncementBar** (new `AnnouncementBar.vue`):
  - Ink background, `on-ink`-coloured text `#F4F1EA`, `text-caption`, centred, `py-2.5` (mobile `py-2`, 12px).
  - Text is `t('storefront.announcement')`.
  - At lg+, the language switch sits at the inline-end: links to each **enabled** locale (`useLocale().available`), current one in bold white with `aria-current="true"`, separator `|` in `on-ink-faint`, each with a `lang` attribute. No flags.
  - Not sticky. The header below it sticks.
- **Header bar:**
  - Background `surface/95` + `backdrop-blur-md`, `border-b border-line`, shadow `0 6px 24px -18px rgb(43 47 56 / .45)`, `sticky top-0 z-40`.
  - Height: 88px lg, 64px mobile, 72px md.
- **Logo:**
  - `<img src=site.logo alt="سلك — تحف فنية منسوجة يدوياً بالأسلاك" width="480" height="194">` rendered at width 170 (lg), 140 (md), 115 (mobile); `fetchpriority="high"`.
  - Remove the Ovalete square crop (`size-16 overflow-hidden scale-[1.2]`).
  - Fallback when there is no logo: "سلك" in `text-section` bold.
- **Nav** (lg+): order الرئيسية، المتجر، التصنيفات، من نحن، تواصل معنا (his menu). No "Brands", no "About ▾" dropdown.
  - Links: `text-base font-medium text-ink`, `px-4 py-2`.
  - Hover/current: `text-copper-deep` plus a 2px copper bar 6px below the text, `scaleX 0→1`, 250ms, origin centre. Current page gets `aria-current="page"`.
- **التصنيفات ▾** (new `CategoriesMenu.vue`):
  - A button with `aria-expanded` and `aria-controls`. Opens on click, Enter or Space; for `pointer: fine` it also opens on hover with a 120ms intent delay. Closes on Esc, outside click or route change; focus returns to the button.
  - Panel: `w-60`, `p-2`, `rounded-media`, `border-line`, `shadow-lift`, white.
  - First row is "كل المنتجات" → shop. Then the 10 `nav_categories`.
  - Rows: `h-10 px-3.5 rounded-control text-sm text-ink`; hover/current `bg-ground text-copper-deep`.
- **Actions** (inline-end), each 44px round with a 22px icon:
  - Search opens `SearchOverlay`.
  - Account: `login`, or `AccountMenu` (extracted from the current header, restyled to tokens).
  - Cart → `storefront.cart`. Badge: `min-w-5 h-5 bg-copper-strong text-white text-xs font-bold ring-2 ring-white` at `-top-1 -end-1`, hidden at 0, shows "99+" above 99. The badge pulses (scale 1→1.15→1, 250ms) when `cart_count` increases; no pulse under reduced motion.
  - Hover on any action: `bg-ground`.
- **Removed:** the Ovalete dark top bar (`#2b160f`, gold dot, currency switcher, social icons), the search pill, all hard-coded hex values.
- **Mobile (<lg):** logo at start. At end: search, cart, then the menu toggle `☰` (his toggle is at the end). The drawer slides in from **inline-end**.

### 3.2 Phone menu (`MobileMenu.vue`, restyled)
- Panel: `w-[min(88vw,22.5rem)]`, white, `border-s border-line`, enters from inline-end in 250ms with `--ease-selk`. Overlay `bg-ink/40` (no blur). `role="dialog" aria-modal="true"`; focus is trapped, the first focus lands on close, Esc closes, and the drawer closes on navigation (existing).
- Top row: logo (100w) and close (44px).
- List (`divide-y divide-line`), rows `min-h-14`, `text-lg font-medium text-ink`, current `text-copper-deep font-bold` with `aria-current`:
  - الرئيسية
  - المتجر
  - **التصنيفات**: a disclosure button (`aria-expanded`, chevron rotates). It expands an indented list (`ps-4`, rows `min-h-12 text-base`) of "كل المنتجات" plus the 10 categories.
  - من نحن
  - تواصل معنا
- Below the list:
  - Account row: login / "حسابي", as a plain row with an icon.
  - WhatsApp button, full width: `h-12`, `bg-whatsapp text-ink font-bold rounded-control`, ink icon, label "راسلنا على واتساب". Shown only when `site.whatsapp` is set.
- Footer of the drawer: a language segmented control (`bg-ground p-1 rounded-full`; current option white + `shadow-card`), with **enabled** locales only.
- **Removed:** currency switcher, Brands row, phone button (unless a phone is configured), the `our_story` label.

### 3.3 Home (`Pages/Storefront/Home/Index.vue`)

Order is his. Every product section is **omitted entirely when it has 0 products** (his rule).

```
[1 Hero ─ full-bleed photo, rounded bottom corners, scrim, copper rule, H1, CTA]
   [2 Feature trio ─ 3 white cards overlapping the hero bottom]
[3 تسوّق حسب التصنيف ─ white band, category slider, view-all pill + arrows in header]
[4 وصل حديثاً ─ ground band, product rail]
[5 عروض ─ white band, product rail]                    (only if offers.length)
[6 منتجات مميزة + subtitle ─ ground band, product rail]  (only if featured.length)
[7 Custom-order band ─ ink, text + WhatsApp CTA, rose at end (lg+)]
[8 Closing CTA ─ ground-soft band, centred, "تسوق الآن"]
[Footer]
```

**3.3.1 Data contract.**
- **HomeSettings:**
  - `hero_image` (width → path; default his `hero-bg.jpg`, Q3).
  - `hero_title` (ar = "تحف فنية منسوجة يدوياً بالأسلاك لتعكس ذوقك الفريد"; he = translation from `wp_trp_*` if one exists, otherwise 1B supplies it).
  - `hero_subtitle` (empty in his site: render nothing when empty).
  - `brand_logos` = `[]`, `spotlight_*` = empty/null (unused by the design).
- **Controller props (backend change, see Handoffs):**
  - Keep `hero`, `categories`, `offers`.
  - **Add** `newArrivals` (8 newest published).
  - **Change** `featured` to products with `is_featured` **only** (no top-up with newest; his featured section is legitimately empty).
  - **Drop** `brands`, `spotlight`, `bestSellers`.
  - Interim, until the controller changes: render section 4 from `featured` (which currently equals the 8 newest when nothing is featured), and hide section 6.
- Everything else on the page is UI copy in `lang/*/storefront.php` (section 6).

**3.3.2 Hero** (`HeroSection.vue`, rewritten)
- `<section>` full-bleed (outside `container-store`), `relative isolate overflow-hidden`.
  - `min-h-[37.5rem]` (600) lg, `min-h-[31.25rem]` (500) md, `min-h-[27.5rem]` (440) mobile.
  - Bottom corners `rounded-b-[5rem]` lg (80), `[3.5rem]` md (56), `[2rem]` mobile (32). These are his values and the only place larger radii appear.
- Image: the hero `<img>` with `srcset` from HomeSettings, `sizes="100vw"`, `fetchpriority="high"`, `alt=""` (decorative), `absolute inset-0 object-cover object-center`.
- **Scrim** (one `div`, legibility only):
  - md+: `bg-linear-to-r from-ground-soft/97 via-ground-soft/90 via-36% … to-transparent to-74%`, i.e. his stops `.97 0% / .9 36% / .35 58% / 0 74%`.
  - Mobile: `bg-linear-to-b from-ground-soft/95 via-ground-soft/86 via-55% to-ground-soft/50`.
  - **Physical direction on purpose**: the scrim and the text block follow the photo (subject at physical right), not the reading direction. This is the one documented exception to logical utilities.
- Text block:
  - `container-store` grid, block aligned to the **physical left** half: `justify-items-start rtl:justify-items-end` on a 2-column grid, or `max-w-[34rem]` with `ms-auto`. Text inside is `text-start` (right-aligned in RTL), as in his site.
  - Vertical padding `py-14` lg / `py-11` md / `py-9` mobile (his 56/44/36).
  - Copper rule 56×4 `rounded` then `mb-5`; `h1.text-display text-ink`; `mt-6` CTA `btn-primary h-13 px-8 text-base` "تصفح المشغولات" → shop (arrow icon, flipped in RTL).
  - Optional subtitle (`text-lg text-muted mt-4 max-w-[30rem]`) only if set.
- Motion (`useGsap`, once): rule `scaleX 0→1` (300ms, origin inline-start), then H1 and CTA `opacity 0→1, y 12→0` (400ms, stagger 80ms). No word splitting, clip-path or parallax.
- **Removed:** split layout, search box, brands/categories stats line, eyebrow, secondary link.

**3.3.3 Feature trio** (`Home/FeatureTrio.vue`, replaces `UspStrip`)
- `container-store relative z-10 -mt-13 md:-mt-10 max-md:-mt-7`.
- Grid: `md:grid-cols-3 gap-5`; mobile 1 column, `gap-3`.
- Card: `bg-surface border border-line rounded-card shadow-card p-6` (md `p-4.5` → use `p-5`). **No hover lift** (the cards are not interactive).
- Content:
  - md+: icon tile on top, then title and text.
  - Mobile: tile **beside** the text (`flex gap-3.5 items-start`), his mobile rule.
  - Icon tile: `size-13 rounded-media bg-ground text-copper-deep`, 24px icon. Card 1 uses `SelkRose`, card 2 `box`, card 3 `pen`.
  - Title `text-base font-bold text-ink mt-4` (mobile `mt-0`). Text `text-sm leading-[1.8] text-muted mt-1`.
- Copy: section 6, verbatim his.

**3.3.4 Section heading pattern** (`SectionHeading.vue`, restyled; used by every home section and by related products)
- Row: `flex items-end justify-between gap-4 flex-wrap`; mobile `items-center flex-nowrap`.
- Start side: `h2.text-section text-ink rule-copper`; optional subtitle `text-sm text-muted mt-2 max-w-[62ch]`.
- End side, "tools":
  - "عرض الكل" pill: `inline-flex h-10 px-4 rounded-full border border-line bg-surface text-sm font-medium text-ink`; hover `border-copper text-copper-deep`. Mobile `h-9 px-3.5 text-caption`.
  - Then, at md+ and only when the rail overflows: prev/next arrow buttons (`size-10.5` → `size-11` 44px, `rounded-full border border-line bg-surface shadow-card`; hover `border-copper text-copper`; disabled at the rail ends `opacity-35 cursor-default`; chevrons mirror in RTL; aria-labels "السابق" / "التالي").
- Margin to content `mt-6` (mobile `mt-4.5` → `mt-4`).

**3.3.5 Category slider** (`CategorySlider.vue` + `CategoryTile.vue`; also used on the shop page)
- Native scroll-snap rail (`ScrollRail`, controls rendered in the heading). Slides per view: 2.2 (<544, use `w-[42%]`), 3 (sm, `w-[31%]`), 4 (md, `w-[23.5%]`), 5 (lg, `w-[18.6%]`), 6 (xl, `w-[15.4%]`). Gap 14→`gap-3.5` mobile, `gap-5` md+.
- Tile (`<a>` covering the whole tile):
  - Media `aspect-square rounded-card border border-line bg-ground overflow-hidden`, `ResponsiveImage` `object-cover`.
  - Name `mt-3 text-center text-base font-bold text-ink line-clamp-2`.
  - Hover: media lifts −4px, `shadow-lift`, `border-copper/40`, `bg-ground-soft`, image `scale-105` (400ms); name turns `text-copper-deep`.
  - **No image:** `SelkRose` centred at 42% width, `text-copper opacity-55`; hover `rotate(-12deg) scale(1.06) opacity-95`.
  - Counts hidden on home (his `show_count="no"`).
  - On a category page the current tile gets `aria-current="page"`, `border-copper` and `text-copper-deep`.

**3.3.6 Product rails** (`Home/ProductSection.vue`, replaces `ProductRailSection` and `OffersSection`)
- Props: `title`, `subtitle?`, `products`, `link?`, `tone: 'surface' | 'ground'`. Renders nothing when `products.length === 0`.
- Band: `tone=ground` → `bg-ground`, otherwise surface. Content uses `container-store py-12 md:py-16 lg:py-18`.
- Rail slide widths: `w-[46%] sm:w-[31%] lg:w-[23.5%]` (2 / 3 / 4 visible), `gap-3 md:gap-5`. Cards per 3.5.
- Sections:
  - **وصل حديثاً**: `newArrivals`, ground, link `shop?sort=newest`.
  - **عروض**: `offers`, surface, link `shop?sale=1`.
  - **منتجات مميزة**: `featured`, ground, subtitle "قطع اخترناها لأنها تُظهر الحرفة في أوضح صورة.", link shop.

  Ground/surface alternate as in his Elementor (`#FFFFFF` / `#F4F1EA`). When a section is hidden, keep strict alternation by computing tone from the index of the *visible* sections.

**3.3.7 Custom-order band** (`Home/CustomOrderBand.vue`)
- Full-bleed `bg-ink text-white`, `py-24 max-md:py-16` (his 96/64). **Solid ink**: his copper gradient overlay over a stock photo is dropped (Q3); his own About page uses the same solid ink band for the same message.
- `container-store` grid `lg:grid-cols-[1fr_auto] items-center gap-12`.
  - Start: `h2.text-band text-white` "هل تبحث عن تصميم خاص بك؟"; `p.text-base leading-[1.9] text-on-ink mt-4 max-w-[60ch]`; CTA `mt-8` WhatsApp button `h-13 px-7 bg-whatsapp text-ink font-bold rounded-control`, ink WA icon, label "تواصل معنا لتنفيذ فكرتك". Link: `wa.me/<site.whatsapp>?text=<encoded custom_order_message>`, `target=_blank rel=noopener`.
  - End (lg+ only): `SelkRose` `h-40 text-copper-soft`, `aria-hidden`.

**3.3.8 Closing CTA** (`Home/ClosingCta.vue`)
- `bg-ground-soft py-18 max-md:py-14`, centred, `max-w-[45rem] mx-auto`.
- `h2.text-band text-ink` "مستعد لاقتناء قطعتك الفنية؟"; `p.text-base leading-[1.9] text-muted mt-4`; `btn-primary h-13 px-8 mt-8` "تسوق الآن" → shop.
- The stock cacti background is dropped (Q3).

**Home states:**
- Loading: SSR/Inertia page with no skeletons. Images sit on `bg-ground` while they load.
- Empty catalogue: sections 3–6 are hidden; hero, features and bands remain.
- Error: global `Error.vue`.

### 3.4 Shop / category / search listing (`Catalog/Index.vue`, rewritten without the sidebar; his layout)

```
breadcrumb: الرئيسية / اسلاك وبرية
H1 اسلاك وبرية          (text-page + 48×3 copper rule)
description (muted, 68ch, leading 1.9)
──────────────────────────── 1px line ────────────────────────────
تسوّق حسب التصنيف  [arrows]                ← CategorySlider, current tile highlighted
عرض 1–12 من أصل 41 نتيجة                         [ترتيب حسب الأحدث ▾]
[card][card][card][card]   ← 4 lg / 3 md / 2 mobile
[card][card][card][card]
            [1] [2] [3] [4] [←]
```

- **`PageHeader.vue` (new, shared):**
  - Breadcrumb `nav aria-label="مسار التصفّح"`: `text-caption text-muted`, separators `/` with `mx-2`, links hover `text-copper-deep`, current `text-ink line-clamp-1 aria-current="page"`.
  - `h1.text-page text-ink mt-2.5` + 48×3 rule.
  - Optional description: `rich-text text-muted mt-3.5 max-w-[68ch]`.
  - Wrapper `pb-5.5→pb-6 mb-7 border-b border-line`. `tone="plain"` here.
- **Titles:** shop "المتجر"; category = category name; search = `نتائج البحث عن «q»`.
- **Category slider** directly under the header, with heading "تسوّق حسب التصنيف" (his shop page). On search results it is replaced by "ربما تبحث عن" chips only when there are no results.
- **Toolbar** (`flex flex-wrap items-center justify-between gap-3 mt-10 mb-5`):
  - Count `text-sm text-muted` "عرض :from–:to من أصل :total نتيجة" with `role="status"`.
  - Sort select: `h-11 rounded-control border border-line bg-surface px-3.5 text-sm text-ink`, chevron at inline-end, label visually hidden "ترتيب المتجر". Options: الأحدث / الأدنى سعراً للأعلى / الأعلى سعراً للأدنى / الاسم.
  - Active search query: one removable chip `h-9 rounded-full bg-ground text-sm px-3.5` "«q» ✕".
- **Grid** (`ProductGrid.vue`): `grid-cols-2 gap-3 md:grid-cols-3 md:gap-4 lg:grid-cols-4 lg:gap-5`, plus `xl:grid-cols-5 xl:gap-3` with a `dense` prop on listing pages (3.4.1, amended). Drop the `wide` and `withSidebar` variants. The first 4 cards get `priority`.
- **Pagination** (`Pagination.vue`, restyled):
  - Items `min-w-10.5→min-w-11 h-11 rounded-media border border-line bg-surface text-ink text-sm`; current and hover `bg-ink border-ink text-white`; current has `aria-current="page"`.
  - Prev/next chevrons mirror in RTL. Centred, `gap-2 mt-12`.
  - On mobile, show at most 5 numbers with an ellipsis.
- **Removed:** the desktop sidebar and mobile filter drawer (`CatalogFilters`: brands per D2, price facet meaningless at ₪8), the gradient banner, and the brand header variant (D2; the brand route stays functional but unlinked).
- **States:**
  - Empty category: centred `py-20`; `SelkRose` 64px `text-copper/55`; "لا توجد منتجات في هذا التصنيف بعد." `text-base text-ink mt-4`; `btn-secondary mt-6` "تصفّح كل المنتجات".
  - Search with no results: rose, "لا توجد نتائج لـ «q»", text "جرّب كلمة أخرى أو تصفّح التصنيفات.", category chips (`chip` restyled: `h-10 rounded-full border border-line px-4 text-sm`; hover `border-copper text-copper-deep`).
  - Loading (sort/page change via Inertia): grid `opacity-60 aria-busy="true"` until it resolves, plus the top progress bar. No skeleton swap.
  - Error: toast.

**3.4.1 Many near-identical products (Amended after CEO decisions, Q1).**
`floral-wire` holds 41 simple chenille products. All cost ₪8.00, all are titled "أسلاك وبرية <colour>", and all have the same photo composition. The listing must make the **colour** the thing you scan, without inventing data and without leaving his card style.
- **The colour cue is the photo.** Each product shot is the wire bundle in its own colour with the colour name printed on it (1.1). Keep his card media rule: `aspect-[3/4]`, `object-contain` on `bg-ground`. On the listing **only**, tighten the image padding to `p-2` (was `p-3`) so the bundle fills the well. No crop: a crop would cut the printed name.
- **The colour word must always be visible.** The card title keeps `line-clamp-2` with `min-h-[3em]`. "أسلاك وبرية أخضر عشبي غامق" fits in two lines at every breakpoint down to 2 columns at 360px, so the colour word is never truncated. Do not strip the shared prefix in code; string surgery on product names is fragile across ar and he.
- **Density within his style:**
  - Grid stays `2 / 3 / 4` columns (his `columns-4`). Add **`xl:grid-cols-5`** on listing pages only (catalog, category, search). The home rails stay at 4.
  - Card padding `p-2` with `gap-3` at xl.
  - The category label row is hidden on a category page, because every card would repeat the H1. It stays on the shop page and in search results.
- **Fewer pages:** 24 products per page on listings, instead of his 12 (41 colours = 2 pages instead of 4). This is a backend parameter; see the handoffs in the report.
- **Sorting helps grouping:**
  - Keep "ترتيب حسب الاسم". In Arabic it groups the colour families: أخضر…، أزرق…، بنفسجي…
  - The default stays newest, his default. On `floral-wire`, his own newest order already runs roughly by hue (forest green → teal → blue → purple, seen live).
- **No colour dot on cards in phase 1.** Only 9 of the 41 chenille colour terms have a hex value (`cfvsw_color` covers terms 28–53). Dots on some cards and not on others would look broken. Revisit once the owner fills in all hex values; it would need a `color` field on `ProductCardResource`.
- **Product page for one chenille colour:**
  - No picker (as on his live site).
  - The colour shows as the "اللون" row in "معلومات إضافية", which comes from the non-variation `pa_color` attribute.
  - "منتجات ذات صلة" shows other chenille colours from the same category: the existing related products, 4 cards. Its heading stays "منتجات ذات صلة" (his).

**Categories index** (`Categories/Index.vue`, restyled):
- `PageHeader` "التصنيفات"; grid of `CategoryTile` `grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4 lg:gap-5`, with a count under the name (`text-caption text-muted` "٤١ منتجاً" via `products_count` pluralisation).
- Remove the search box (10 categories), the gradient banner, the offers badge, and the stats line.

### 3.5 Product card (`ProductCard.vue`, rewritten; his `.selk-card` / loop tile)

```
┌───────────────────────┐  bg surface, 1px line, rounded-card (14 mobile), p-2.5 (mobile p-2)
│┌─────────────────────┐│
││  [badge]            ││  media: aspect-[3/4] rounded-media bg-ground, img object-contain p-3
││      product        ││
││       photo         ││
│└─────────────────────┘│
│ اسلاك وبرية            │  text-caption font-medium text-copper-deep  (category, data)
│ أسلاك وبرية أخضر غامق  │  text-base font-bold text-ink line-clamp-2 min-h-[3em]
│ ₪8.00                  │  text-base font-bold text-ink, dir=ltr, mt-auto
│[  إضافة إلى السلة   ]  │  full-width h-11 rounded-control bg-ink text-white text-sm font-medium
└───────────────────────┘
```

- Body `px-1.5 pt-3 pb-1.5 flex flex-col gap-1.5 flex-1`. The card is `h-full flex flex-col` so buttons align across a row.
- Links: image (`tabindex=-1`, `aria-hidden`) and title both go to `product.url`. Title hover `text-copper-deep`.
- Hover (whole card): `-translate-y-1 shadow-lift border-copper/35`; image `scale-[1.04]` (400ms).
- **Button states:**
  - Simple and in stock: "إضافة إلى السلة" (ink → hover `copper-deep`). `aria-label` = `إضافة إلى السلة: {name}`.
  - Adding: spinner + "جارٍ الإضافة…", `disabled`, `aria-busy`.
  - Added (1.6s): check + "أُضيف إلى السلة" on `bg-copper-deep`, then the AddedToCart panel opens (3.9).
  - Variable: `<Link>` styled the same, label "اختر الخيارات" (generic; the card doesn't know the attribute).
  - Out of stock: **no button**. Instead, `text-caption text-muted text-center h-11 flex items-center justify-center` "نفدت الكمية".
- **Price:**
  - Sale: price `text-copper-deep` + `<del>` regular `text-caption text-muted me-1.5`.
  - Variable with range: "ابتداءً من ₪x".
  - Prices are always `dir="ltr"`, `tabular-nums`.
- **Badges** (`absolute top-3 start-3 rounded-full px-2.5 py-1.5 text-xs font-bold leading-none`):
  - Sale: `bg-copper-strong text-white` "‎-20%" or "تخفيض".
  - Out of stock: `bg-ink text-white` "نفدت الكمية"; the card also gets image `opacity-55 saturate-60`, title `text-muted`, price `text-muted line-through`.
  - Backorder: `bg-muted text-white` "بالطلب المسبق".
  - Trader price (D2, invisible to normal shoppers): keep the existing badge, restyled `bg-ink`.
- **Removed:** the round icon cart button, the `mix-blend-multiply` padding treatment on a square well (now 3:4 contain, his rule), the frosted OOS pill (`backdrop-blur`), and `compact` mode (no longer used).

### 3.6 Product page (`Products/Show.vue`) with colour swatches

```
breadcrumb  الرئيسية / اسلاك وبرية / أسلاك شنيل ملوّنة
┌──────────── gallery (lg col 1) ───────────┐ ┌──────────── info (lg col 2) ───────────────┐
│ main: aspect-square rounded-card bg-ground│ │ اسلاك وبرية                (caption link)  │
│       img object-contain p-6 (mob p-4)    │ │ H1 أسلاك شنيل ملوّنة — ١٠٠ قطعة، ٣٠ سم     │
│                                           │ │ ₪8.00                       ● متوفر         │
│ thumbs: 72px rounded-media border         │ │ short description (leading 1.9, muted)      │
│ [■][■][■][■]  active: border-2 copper     │ │ ─────────────── line ───────────────────    │
└───────────────────────────────────────────┘ │ اللون: أخضر غامق                    ٤١ لوناً │
                                              │ ●●●●●●●●●●●● (36px swatches, wrap, gap 8)   │
                                              │ ●●●●●●●●●●●●                                 │
                                              │ [ − 1 + ] [      إضافة إلى السلة       ]    │
                                              │ [ ☏ اسأل عن هذا المنتج على واتساب ]         │
                                              │ SKU  CHN-FOREST-GREEN · التصنيف: اسلاك وبرية │
                                              └─────────────────────────────────────────────┘
الوصف (section-title + rule) … rich-text 68ch
معلومات إضافية (table, only if info attributes)
منتجات ذات صلة (4-col grid; deferred skeleton)
```

- **Layout:** `container-store py-8 lg:py-12`; `PageHeader`-style breadcrumb only (no H1 there). Grid `lg:grid-cols-2 gap-8 lg:gap-12 mt-6`. The info column is `lg:sticky lg:top-28` when shorter than the gallery.
- **Gallery** (`ProductGallery.vue`):
  - Main `aspect-square rounded-card bg-ground overflow-hidden`, image `object-contain p-6 max-md:p-4`, `priority`.
  - Thumbs row `mt-4 flex gap-3 overflow-x-auto`: thumbs `size-18 rounded-media bg-ground border-2 border-line`, active `border-copper`, `aria-pressed`, `aria-label="{name} – صورة n"`.
  - When a colour is selected, its variant image leads (existing logic). Swap is an opacity crossfade of 200ms (none under reduced motion).
  - Mobile: the main image is full width and swipeable (scroll-snap) with dots `size-2 rounded-full bg-line`, active `bg-copper`.
- **Info column:**
  - Category: `text-caption font-medium text-copper-deep` link.
  - H1: `text-product text-ink mt-2`.
  - Price block (`ProductPriceBlock.vue`, restyled, `aria-live="polite"`):
    - Price `text-2xl font-bold text-ink dir=ltr`. Sale: price `text-copper-deep` + `<del>` `text-base text-muted` + sale badge (as on the card).
    - Stock line `text-caption mt-2`: in stock → success dot + "متوفر" (`text-muted`); out of stock → "نفدت الكمية" `text-ink font-medium`; backorder → "متوفر بالطلب المسبق".
    - Keep the real countdown but restyle it: `bg-ground text-ink rounded-control`, no ink fill. Keep "you save" as `text-copper-deep text-caption`.
    - No emerald pill, no `text-4xl`/`extrabold`.
  - Short description: `rich-text mt-5 text-muted leading-[1.9]`.
  - `hr` `border-line my-6`.
  - Variant picker (`VariantPicker.vue`): for `display_type === 'color'` render `ColorSwatches`; `button` and `select` keep their current behaviour, restyled (buttons: `h-11 rounded-control border border-line px-4`; selected `border-ink bg-ink text-white`).
  - Buy row `mt-6 flex gap-3`:
    - `QuantityInput`: `h-13 w-32 rounded-control border border-line`, ± buttons 44px, `tabular-nums`, `aria-label` "الكمية".
    - Add to cart: `btn-primary h-13 flex-1 text-base` "إضافة إلى السلة". Disabled with no variant (label "اختر اللون أولاً") or out of stock ("نفدت الكمية"). Adding: spinner + "جارٍ الإضافة…". Success: opens the AddedToCart panel.
  - Trust and WhatsApp ask (`ProductTrust.vue`, restyled). *Amended after CEO decisions (Q6): COD and delivery are kept.*
    - Two plain rows `mt-5 grid gap-2 sm:grid-cols-2`, each `flex items-center gap-2.5 rounded-control border border-line px-4 py-3 text-sm text-ink`, icon 20px `text-copper-deep`:
      - `shield`: "الدفع نقداً عند الاستلام"
      - `truck`: the delivery-regions line (existing `trust_delivery`; the owner confirms the wording)
    - No fill, no shadow.
    - Below them: `btn-secondary h-12 w-full mt-3` with a **green** WA icon on a white button, label "اسأل عن هذا المنتج على واتساب". Prefilled text `whatsapp_product_message` (product name + colour if selected + URL). Hidden when no number is set.
  - Meta `dl mt-6 pt-4 border-t border-line text-caption grid gap-2`: "رمز المنتج" (SKU, `dir=ltr font-mono`), "التصنيف:" (link).
- **Below the grid:**
  - `section mt-16 max-w-[68ch]`: `h2.text-section rule-copper` "الوصف" + `rich-text mt-5` (sanitised HTML; existing `v-html` stays — no new `v-html`).
  - "معلومات إضافية": a 2-column table, `text-sm`, rows `border-b border-line py-3`, th `text-muted font-medium`. Only shown when there are non-variation attributes.
  - Plain stacked sections replace his Woo tabs (accessible, no hidden content). Accepted deviation.
  - Related: `mt-20`, `SectionHeading` "منتجات ذات صلة", 4-column `ProductGrid`. `Deferred` fallback = 4 skeleton cards: `border border-line rounded-card p-2.5`; `aspect-[3/4] rounded-media bg-ground` plus two bars `h-3.5 bg-ground rounded`, widths 40% / 80%. `animate-pulse`, static under reduced motion.
- **Sticky buy bar** (mobile, `StickyBuyBar.vue`, restyled):
  - `bg-surface border-t border-line shadow-lift px-4 py-3` (no blur).
  - Content: price `text-lg font-bold` (dir ltr); for colour products a 16px swatch dot plus the colour name `text-caption text-muted` above the price; `btn-primary h-12 flex-1`.
  - While it shows, the WhatsApp float moves up (existing `stickyBarVisible`).

**3.6.1 Colour swatches (`ColorSwatches.vue`, new): generic colour picker for variable products**
- *Amended after CEO decisions (Q1): this is **no longer the chenille solution**.* Chenille stays as 41 simple products (3.4.1), and product 222 stays a draft. The component remains in scope as the generic picker for **any** published variable product whose variation attribute has `display_type = 'color'`. None is published at launch, so build it, unit-check it with a fixture, and expect it to be invisible on the live data. The "41" figures below are a worst-case sizing example, not a launch requirement. The ASCII mock in 3.6 shows the picker case; a simple product renders the same layout without the swatch block.
- Based on his `.selk-enq` swatch design (1.1). Data: `attribute.terms` (`id`, `name`, `color`), `variants` (`term_ids`, `image`, `purchasable`), `selected`, `isAvailable`.
- **Header row** (`flex justify-between items-baseline mb-3`):
  - Legend `id="color-legend"`: `text-sm text-ink` "اللون:" + `<span class="font-bold text-copper-deep">{selected or hovered name}</span>`. When nothing is selected: `text-muted` "اختر لوناً".
  - Count at end: `text-caption text-muted` "٤١ لوناً" (Arabic pluralisation via `trans_choice`).
- **Group:** `role="radiogroup" aria-labelledby="color-legend"`, `flex flex-wrap gap-2`. All 41 are always visible (the colour **is** the purchase decision; no "show more").
- **Swatch** (`button role="radio"`):
  - `size-9` (36px; his 34; ≥24px target AA), `rounded-full p-0 border border-line-strong` (keeps white, cream and very-light-cream visible), `aria-checked`, `aria-label` = name (+ "، نفدت الكمية" when unavailable), `title` = name.
  - **Fill precedence:**
    1. `term.color` (hex), via Vue `:style="{ backgroundColor }"` (CSSOM, CSP-safe; no static `style` attribute).
    2. Otherwise the image of the first variant containing the term: `<img>` from the smallest srcset entry, `object-cover scale-[2.4] object-center` (zooms onto the bundle; see the product photos in 1.1), `alt=""`.
    3. Otherwise a `bg-ground` dot with the name's first letter `text-xs text-muted`.

    `ColorSwatches` must log nothing and must not change layout between these three cases.
  - **Selected:** `shadow-[0_0_0_2px_#fff,0_0_0_4px_var(--color-copper)]` (his exact ring) + `scale-[1.08]`.
  - **Hover** (pointer fine): `scale-[1.08]`; the legend shows the hovered name (reverts on leave). Transition 150ms; none under reduced motion.
  - **Focus-visible:** copper outline offset 3px (global).
  - **Unavailable** (`!isAvailable`): still visible and focusable, `aria-disabled="true"`, `opacity-45`, plus a diagonal 1.5px ink line (`::after`, `rotate(-45deg)`, inset 3px). Activating it doesn't select; the legend shows "{name} — نفدت الكمية".
- **Behaviour:**
  - Clicking the **already selected** swatch keeps it selected (fix: `ColorSwatches` only emits `select` when the term differs, so the composable's toggle-off never fires for colours).
  - Selecting updates price, stock, SKU and the gallery's first image, and replaces the URL query `?color=<term code>` with `history.replaceState` (no Inertia visit), so a colour can be shared. On load, `?color=` preselects when available. This also serves the Q1 redirects.
  - Keyboard (APG radio group): roving `tabindex`. **ArrowLeft/ArrowRight follow visual order** (in RTL, ArrowLeft moves to the next DOM item), ArrowUp/ArrowDown move to the previous/next item in DOM order, Home/End jump to the first/last. Arrow keys move focus **and** select available items; unavailable items receive focus without selection.
- **Responsive:** about 12 per row in the lg info column (≈560px), 7–8 per row at 360px (about 6 rows). No horizontal scrolling.
- **States:**
  - No default variant: nothing selected, buy button disabled "اختر اللون أولاً".
  - All unavailable: legend "هذا المنتج غير متوفر حالياً", buy disabled, WhatsApp ask stays.
  - Variant without an image: the gallery keeps the product images.
- **Chenille (Q1 resolved, amended):** each of the 41 simple product pages shows no picker. The colour appears in "معلومات إضافية", and related products show sibling colours (3.4.1).

### 3.7 Cart page (`Cart/Index.vue`, restyled)
- `PageHeader` title "سلة التسوق" (`tone=plain`, no description).
- Layout `lg:grid-cols-12 gap-8 items-start`.
- **Items list** `lg:col-span-8`: `bg-surface border border-line rounded-card divide-y divide-line px-4 sm:px-6`. Each row `py-5 flex gap-4`:
  - Thumbnail `size-24 rounded-media bg-ground` (contain `p-2`).
  - Name `text-base font-bold text-ink line-clamp-2`, variant label `text-caption text-muted` (for colour: a 12px swatch dot + "اللون: أسود"), line total `text-base font-bold dir=ltr` at inline-end.
  - Bottom row: `QuantityInput` (h-11) and remove (`text-sm text-muted` + trash, hover `text-danger`, `aria-label` "إزالة {name}").
  - While a quantity patch is in flight: row `opacity-60 aria-busy`.
  - Unavailable item: `text-caption text-danger` "غير متوفر حالياً"; checkout is disabled with the reason shown under the button.
- **Summary** `lg:col-span-4 lg:sticky lg:top-28` (`OrderSummary.vue` restyled: `bg-surface border border-line rounded-card p-6`):
  - Rows `text-sm` with `justify-between`; total `text-lg font-bold`.
  - `btn-primary h-13 w-full mt-6` "إتمام الطلب".
  - Minimum-order message `bg-brand-50 text-copper-deep rounded-control px-4 py-3 text-sm`.
  - Link "متابعة التسوق" `text-sm text-ink underline-offset-4 hover:underline`, centred, `mt-4`.
  - *Amended (Q6):* keep the existing COD line under the button: `shield` icon `text-copper-deep` + "الدفع نقداً عند الاستلام", `text-sm text-muted`, centred.
- **Empty** (his drawer copy): `py-20` centred, `SelkRose` 64px, "سلتك فارغة" `text-xl font-bold`, "تصفّح المتجر للاطّلاع على القطع المتاحة" `text-muted mt-2`, `btn-primary mt-8` "تسوّق الآن".

### 3.8 Checkout (`Checkout/Index.vue`, restyled; flow unchanged)
- `PageHeader` "إتمام الطلب". Grid `lg:grid-cols-12 gap-8`, form `lg:col-span-7`, summary `lg:col-span-5 sticky`.
- **Fieldsets:** `bg-surface border border-line rounded-card p-6 sm:p-8`; heading `text-xl font-bold text-ink`; hint `text-sm text-muted`.
- **Fields** (`StoreField.vue`):
  - Label `text-sm font-medium text-ink mb-1.5`, required marker `*` in `text-copper-deep`.
  - Input `h-12 rounded-control border border-line bg-surface px-4 text-base`; focus `border-copper ring-3 ring-copper/16` (his); invalid `border-danger` + message `text-sm text-danger mt-1.5` with `aria-describedby`.
  - Phone and email are `dir=ltr`.
- **Shipping region radio cards:** `rounded-media border border-line p-4`; selected `border-2 border-copper bg-brand-50`; price `text-base font-bold`; "مجاناً" `text-success`. Native radio `accent-copper-strong`.
- Summary item list as now. Currency note restyled `bg-ground text-ink`.
- Submit `btn-primary h-13 w-full`; processing text "جارٍ إرسال الطلب…" + `aria-busy`.
- Payment note: *amended (Q6)*, always shown under the submit button (`cart.payment_note`, cash on delivery), `text-sm text-muted text-center`. The shipping-region radio cards (Ovalete's regions kept, prices set by the owner in admin) are the delivery promise in context.
- **Errors:** cart error banner `bg-danger/8 text-danger border border-danger/20 rounded-control p-4 role=alert`. Focus moves to the first invalid field (existing behaviour).
- **Thanks** (`Checkout/Thanks.vue`): centred, `SelkRose` 56px, `h1.text-page` "شكراً لطلبك", order number `dir=ltr font-bold`, next steps `text-muted`, buttons "متابعة التسوق" (primary) / "طلباتي" (secondary, if signed in). Tokens only.

### 3.9 "Added to cart" panel (`AddedToCartPanel.vue`, new; phase 1 of the drawer, Q5)
- Triggered by a successful add from `ProductCard`, `Products/Show` or `StickyBuyBar`. State lives in a small composable `useAddedToCart()` set in `onSuccess`: name, variant label, image, quantity, unit price — all client-side, no new shared props.
- **Desktop:**
  - `fixed top-[calc(var(--header-h)+8px)] end-6 w-90 z-50` (360px).
  - `bg-surface border border-line rounded-card shadow-lift p-5`.
  - Enter: `opacity` + `translateY(-6px→0)` 200ms.
- **Mobile:** bottom sheet `inset-x-0 bottom-0 rounded-t-card p-5`; the WhatsApp float is hidden while it is open.
- **Content:**
  - Row: success check (copper-deep) + "أُضيف إلى السلة" `text-sm font-bold`, and a close ✕ (44px, `aria-label` "إغلاق") at end.
  - Item: `size-16 rounded-media bg-ground` image, name `line-clamp-2 text-sm font-bold`, variant `text-caption text-muted`, "{qty} × {price}".
  - Actions `grid grid-cols-2 gap-2 mt-4`: `btn-secondary h-11` "عرض السلة" / `btn-primary h-11` "إتمام الطلب".
- **Behaviour:**
  - `role="status" aria-live="polite"`; it does **not** steal focus.
  - Auto-dismiss after 6s, paused while hovered or focused within. Esc closes. Navigating closes it.
  - Errors don't open the panel: `FlashToast` error (`role=alert`) as today.
- **Phase 2 (only if backend adds a cart-summary endpoint):** a full cart drawer from inline-end, `w-[28rem]` (his 450) / 88vw mobile, header `bg-ground text-ink`, list, subtotal and actions, reusing the cart page row component. Not built now.

### 3.10 Footer (`SiteFooter.vue`, rewritten to his `.selk-footer`)

```
┌ ink ───────────────────────────────────────────────────────────────────────────────┐
│ (rose) سلك                تسوّق              معلومات               عندك فكرة لقطعة خاصة؟ │
│ tagline 36ch             كل المنتجات         من نحن               نُنفّذ تصاميم …       │
│                          اسلاك وبرية …(6)    تواصل معنا           [WA  راسلنا على واتساب] │
│                                              الإرجاع والاستبدال                        │
│                                              الشروط والأحكام / سياسة الخصوصية          │
├ ink-deep ─────────────────────────────────────────────────────────────────────────┤
│ © 2026 سلك — تحف فنية منسوجة يدوياً بالأسلاك. جميع الحقوق محفوظة.                      │
└────────────────────────────────────────────────────────────────────────────────────┘
```

- Footer `bg-ink text-on-ink text-[.9375rem] leading-[1.9]`, `mt-0` (bands above provide spacing; non-home pages get `mt-24` on the content wrapper).
- Inner `container-store` (max 1240) `pt-16 pb-12`; grid `lg:grid-cols-[1.5fr_1fr_1fr_1.2fr] gap-x-12 gap-y-10`; md `grid-cols-2`; mobile `grid-cols-2 gap-x-5 gap-y-8`, brand and contact columns `col-span-full`.
- **Brand column:**
  - `Link` home `inline-flex items-center gap-2.5 text-[1.75rem]` (use `text-band` min size) `font-bold text-white`, with `SelkRose size-7.5→size-8 text-copper-soft` + "سلك".
  - About `mt-4 max-w-[36ch] text-on-ink-muted`.
  - Socials only if configured (none at launch): 36px icon links `text-on-ink hover:text-copper-soft`.
- **Column titles:** `h2 text-base font-bold text-white mb-4.5→mb-4`. Lists `grid gap-2`; links `text-on-ink hover:text-copper-soft`.
  - **تسوّق:** "كل المنتجات" + the first 6 `nav_categories` (his list).
  - **معلومات:** من نحن، تواصل معنا، الإرجاع والاستبدال، الشروط والأحكام، سياسة الخصوصية. A link renders only if its route exists (`route().has(...)`), so returns/terms/privacy appear once backend adds them.
  - **Custom order:** title "عندك فكرة لقطعة خاصة؟", text, then the WhatsApp CTA `mt-4 h-12 px-5 rounded-control bg-whatsapp text-ink font-bold` (accessible version of his copper CTA, 2.2) with prefilled `whatsapp_message_general`.
- **Bottom strip:** `bg-ink-deep border-t border-white/7`, `container-store py-4.5→py-4`, `text-caption text-on-ink-faint`. Copyright `© {year} {site.name} — {tagline}. {rights}`; centred on mobile. His duplicated bottom menu is not repeated.
- **Removed:** `StoreLocations` (no branches; existing condition keeps it hidden when empty), phone tiles (render only if `phone_lines` exist), the `#e4cfa3` gold hex.

**Floating WhatsApp** (`WhatsAppButton.vue`):
- `fixed start-5 bottom-5 size-14 max-md:size-13 rounded-full bg-whatsapp text-ink shadow-[0_6px_18px_rgb(43_47_56/.22)]`; hover `-translate-y-0.5`.
- His float is at physical right, which is **inline-start** in RTL, hence `start-5`.
- Rises above the sticky buy bar (existing) and is hidden while the AddedToCart sheet is open on mobile.
- `aria-label` "تواصل معنا عبر واتساب" (his label). No white ring.

### 3.11 Static pages

**About** (`Pages/About.vue`, rewritten to his page; copy in lang files, verbatim from `about/index-https.html`):
1. Hero band `bg-ground py-24 max-md:py-14`; `container-store grid lg:grid-cols-[58fr_34fr] gap-14 items-center`.
   - Text: `h1.text-page` "سلك واحد، ولا شيء غيره"; `p.text-lg leading-[1.85] text-muted mt-5`; `btn-primary h-13 px-8 mt-8` "تصفّح المشغولات".
   - Rose: `SelkRose` `h-72 max-lg:h-52 max-md:h-40 text-copper mx-auto`, `title` "وردة منسوجة يدوياً من السلك" (his alt; the one meaningful rose).
   - Motion: stroke draw-in (`stroke-dasharray`/`dashoffset`, 1.2s once, `useGsap`); none under reduced motion.
2. "لا قوالب. لا آلات.": `py-24 max-md:py-14`, `max-w-[44rem]`, `h2.text-band`, two paragraphs `text-[1.0625rem]` → use `text-lg` `leading-[1.9] text-muted mt-4`.
3. "كيف تُصنع القطعة": `pb-24`, `h2.text-section rule-copper`; `ol` grid `lg:grid-cols-3 gap-9 mt-9`. Each `li`: `border-t border-line pt-6`; number `text-caption font-bold text-copper-deep` ("٠١"/"٠٢"/"٠٣", sequence numbers, not eyebrows); `h3.text-xl font-bold text-ink mt-2.5`; `p.text-base leading-[1.85] text-muted mt-2.5`.
4. Ink band (`py-20 max-md:py-14`): `h2.text-band text-white` "هل لديك فكرة؟ نحن نشكّلها."; `p.text-lg text-on-ink mt-4 max-w-[52ch]`; buttons `mt-8 flex flex-wrap gap-3`: `btn-primary` "تصفّح المشغولات" + WhatsApp `bg-whatsapp text-ink` "راسلنا على واتساب".

The `values` USP grid and the Ovalete about copy are removed.

**Contact** (`Pages/Contact.vue`, rewritten to his layout):
1. Header band `bg-ground pt-20 pb-11 max-md:pt-13 max-md:pb-7`: `h1.text-page` "تواصل معنا" + 48×3 rule; intro `text-lg leading-[1.85] text-muted max-w-[60ch] mt-4` (verbatim from his WP contact page).
2. Three blocks `container-store grid lg:grid-cols-3 gap-9 py-11`: each `border-t border-line pt-6`, `h2.text-lg font-bold` (الطلبات المخصصة / حالة طلبك / إرجاع أو استبدال), `p.text-base leading-[1.8] text-muted mt-2`. The returns block links to the returns page when the route exists.
3. Channels `pb-20`:
   - Primary WhatsApp button `h-13 px-8 bg-whatsapp text-ink font-bold rounded-control` "راسلنا على واتساب", with the number below `text-caption text-muted dir=ltr`.
   - Phone/email rows only if configured (`text-base text-ink`, icon `text-copper-deep`).
   - Socials only if configured. Locations hidden (none).
4. Form "اكتب لنا": **deferred (Q4, amended)**. Not built in phase 1; the design is kept here for later:
   - `h2.text-section rule-copper`; `max-w-[40rem]` grid of `StoreField`s: الاسم* | البريد الإلكتروني* (2 columns md), رقم الهاتف | الموضوع, رسالتك* (textarea `min-h-40`); honeypot; `btn-primary h-13` "أرسل الرسالة".
   - States: sending (`aria-busy`), success (`bg-brand-50 text-copper-deep rounded-control p-4 role=status`, "وصلت رسالتك، نردّ عادةً خلال يوم عمل." — copy aligned with his intro), errors inline.

**Returns / Terms / Privacy** (`Pages/Show.vue`, new; **depends on a backend route and props**, see Handoffs):
- Props contract: `page: { title: string; body: string /* sanitised HTML */; updated_at: string|null }`. Routes `/returns`, `/terms`, `/privacy-policy` (his slugs).
- `PageHeader tone="ground"` (band `bg-ground py-14 max-md:py-10`, H1 + rule, "آخر تحديث: …" `text-caption text-muted`).
- Body `container-store py-12`, `.rich-text max-w-[68ch]`: h2 `text-xl font-bold text-ink mt-10 first:mt-0`, p `text-base leading-[1.9] text-muted`, lists `ps-6` with copper markers, links `text-copper-deep underline underline-offset-2`.
- Content comes from his WP pages (1B import, sanitised).
- Empty body: rose + "هذه الصفحة قيد التحديث." + link home.

### 3.12 404 and error (`Error.vue`, rewritten)
- `container-store py-20 max-md:py-14 text-center flex flex-col items-center`.
- `SelkRose h-30` (120px) `text-copper`, stroke draw-in once (reduced motion: static). For non-404 statuses, `text-display` shows the status digits (`dir=ltr`) instead of the rose.
- `h1.text-page mt-6` "الصفحة غير موجودة" (or `http-statuses.{status}`); `p.text-base text-muted mt-3 max-w-[28rem]`.
- 404 search form `mt-8 w-full max-w-md`: field + `btn-primary h-12` "بحث", with `role="search"`.
- Buttons `mt-6 gap-3`: "الرئيسية" (primary), "المتجر" (secondary), "راسلنا على واتساب" (WA style, if a number is set).
- "ربما تبحث عن": category chips (first 8).
- **Removed:** the donut SVG and its floating keyframes, the radial "glow" background, the inline `<style>` block.

### 3.13 Global components and states
- **Buttons** (`storefront.css` utilities):
  - `btn`: `inline-flex min-h-11 items-center justify-center gap-2 rounded-control px-6 text-sm font-bold transition-[background-color,color,transform,box-shadow] duration-200 ease-selk disabled:opacity-50 disabled:cursor-not-allowed`.
  - `btn-primary`: `bg-copper-strong text-white hover:bg-copper-deep hover:-translate-y-0.5 shadow-[0_10px_22px_-12px_rgb(142_85_34/.75)]` (his CTA shadow), no lift when disabled.
  - `btn-dark`: `bg-ink text-white hover:bg-copper-deep` (card buttons).
  - `btn-secondary`: `bg-surface text-ink border border-line hover:border-copper hover:text-copper-deep`.
  - `btn-whatsapp`: `bg-whatsapp text-ink hover:bg-whatsapp-dark` (note `whatsapp-dark` with ink text = 4.6:1).
  - Remove `btn-accent` and `btn-ghost` (alias `btn-ghost` → `btn-secondary` and `btn-accent` → `btn-primary` while migrating).
- **Field:** `block w-full h-12 rounded-control border border-line bg-surface px-4 text-base text-ink placeholder:text-muted/70 focus:border-copper focus:ring-3 focus:ring-copper/16 focus:outline-none`.
- **Chip:** `inline-flex h-10 items-center rounded-full border border-line bg-surface px-4 text-sm font-medium hover:border-copper hover:text-copper-deep`.
- **`.rich-text`:** colours to tokens: text `text-muted`, headings `text-ink`, markers `text-copper`, links `text-copper-deep`, images `rounded-media`, table borders `border-line`, th `bg-ground`.
- **Page loader** (`PageLoader.vue`):
  - Bar: solid `bg-copper`, 3px, **no gradient, no glow** (remove `#c9a24d` and `box-shadow`).
  - Badge: `bg-surface border border-line text-ink`, no `backdrop-blur`; mark ring `border-t-copper`.
- **Flash toast:** `bg-ink text-white rounded-control shadow-lift` (success) / `bg-danger text-white` (error, `role=alert`).
- **Search overlay:** tokens only (`bg-surface`, `border-line`, results hover `bg-ground`, highlight `text-copper-deep`).
- **Account and Auth pages:** sweep `stone-*` → `muted` / `line` / `ground`, `rounded-[2rem]`/`3xl` → `rounded-card`, `font-extrabold` → `font-bold`. Hide the trader-request block (D2).

### 3.14 Responsive and RTL rules (all screens)
- **Logical utilities only** (`ms/me/ps/pe/start/end`, `border-s/e`, `rounded-s/e`, `text-start/end`). The **single exception** is the hero scrim and text side (3.3.2), which follow the photo.
- **Directional icons:** arrow and chevron get `rtl:-scale-x-100` (or `rotate-180` pairs as in ScrollRail). Non-directional icons (cart, search, check, box) never mirror.
- **Numbers:** Western digits throughout (his site). Prices, SKUs, phone numbers, order numbers and the ‎`-20%` badge are wrapped `dir="ltr"` (or `<bdi>`) with `tabular-nums` in tables and summaries. Arabic step numbers "٠١" are content on the About page only.
- **Hebrew** (`/he`): same RTL layout. Glyphs from IBM Plex Sans Hebrew; Latin digits and `₪` from Tajawal. Hebrew labels can run about 20% longer: buttons allow two lines on mobile (`text-balance`, no `whitespace-nowrap` except on prices), and nav items must fit at lg with 5 items (verify "צרו קשר" etc.). Letter-spacing 0 (existing rule).
- **Language switcher** shows only enabled locales (D1: ar, he). Set via `GeneralSettings.enabled_locales`.
- **Touch targets:** header icons 44px, qty buttons 44px, nav rows ≥ 48px, swatches 36px (≥ 24px AA, spacing 8px).
- **Breakpoint summary:**

  | Element | <640 | md 768 | lg 1024 | xl 1280 |
  |---|---|---|---|---|
  | Header | 64px, logo 115, ☰ at end | 72px, logo 140 | 88px, logo 170, full nav | same |
  | Hero | 440, radius 32 | 500, radius 56 | 600, radius 80 | same |
  | Features | 1 col, icon beside | 3 col | 3 col | same |
  | Category slides | 2.2 | 4 | 5 | 6 |
  | Product rail | 2 | 3 | 4 | 4 |
  | Grid | 2 | 3 | 4 | 4 |
  | Footer | 2 col (brand/contact full) | 2 col | 4 col | 4 col |

---

## 4. Ovalete visuals and content to remove, and what replaces them

| # | Ovalete item (where) | Action | Replacement / asset |
|---|---|---|---|
| 1 | Brand marquee (`Home/BrandMarquee.vue`), brands title/subtitle copy | **Delete** component and usage | Nothing (D2) |
| 2 | Brands links (`SiteHeader` About▾ menu, `MobileMenu` row, `CatalogFilters` brands facet, Catalog brand header) | Remove links/UI; keep routes (D2) | (none) |
| 3 | Category-words marquee (`ScrollVelocity.vue`, home) | **Delete** | (none) |
| 4 | "World-class coffee" spotlight (`Home/SpotlightSection.vue`, HomeSettings `spotlight_*`) | **Delete** component; settings left empty | (none) |
| 5 | Split editorial hero with search + "N brands / N categories" stats + eyebrow (`HeroSection.vue`) | Rewrite | His full-bleed hero; `uploads/2026/06/hero-bg.jpg` (+ `-1536x1024`, `-1024x683`, `-768x512`) → HomeSettings `hero_image` as WebP (Q3) |
| 6 | 4 USPs global brands / quality / offers / secure payment (`UspStrip.vue`, `usp_*` copy) | Delete | `FeatureTrio.vue` with his 3 features |
| 7 | "Best sellers / picked for you" rail and Offers banner (`ProductRailSection`, `OffersSection`) | Replace | `ProductSection.vue` (new arrivals, offers, featured) |
| 8 | Ovalete logo crop hack, `#2b160f` top bar, `#c9a24d` gold, `#e4cfa3`, `#4a2216`/`#3a190f` cart button (`SiteHeader`, `SiteFooter`, `Contact`, `PageLoader`) | Remove every hard-coded hex | Tokens (section 2). Logo **`uploads/2026/08/selk-logo.png`** (480×194) → `GeneralSettings.logo_path` |
| 9 | Favicons / home-screen icons (gold-on-cocoa monogram from `SiteIcons`, `public/favicon.ico` copied from Ovalete) | Regenerate | **`uploads/2026/08/selk-site-icon.png`** (also `-300x300`, `-150x150`, `-100x100`) → `GeneralSettings.favicon_path`, then `php artisan branding:icons` (overwrites `public/favicon.ico`) |
| 10 | `<meta name="theme-color" content="#2b1d17">` (`app.blade.php`) | Change | `#2B2F38` |
| 11 | Fonts: OT Magnit custom font option; Tajawal 800 | Keep `font_family=tajawal`, no uploads; remove the 800 import | Tajawal 400/500/700 + IBM Plex Sans Hebrew (bundled) |
| 12 | 404 donut "4🍩4", radial glow, floating keyframes (`Error.vue`) | Rewrite | `SelkRose` (from **`uploads/selk-storefront/selk-rose.svg`**) |
| 13 | "Soft pâtisserie" token comments and palette (`storefront.css`, `theme.css`) | Re-value | Selk tokens |
| 14 | Gradient page banners `from-brand-50 to-cream` (Catalog, Categories, Contact) | Remove | `PageHeader` (plain or ground) |
| 15 | Ovalete copy in `lang/{ar,he,en}/storefront.php`: `hero_eyebrow`, `hero_title`, `hero_subtitle`, `usp_*`, `footer_about`, `brands_*`, `offers_*`, `spotlight_eyebrow`, `about_title`, `about_lead` ("أوفاليتي"…), `hero_stat_*` (*amended:* `trust_cod`/`trust_delivery` are **kept**, Q6), `categories_subtitle`, `contact_intro` | Replace/remove | Section 6 copy |
| 16 | Trust tiles under the buy button (`ProductTrust.vue`) | *Amended (Q6):* **keep**, restyled to plain bordered rows (3.6) | COD + delivery-regions copy (owner confirms wording) |
| 17 | Contact branch map / socials block / phone grid (`Contact.vue`, `SiteFooter.vue`) | Conditional (none configured) | His contact layout |
| 18 | Lenis smooth scroll, parallax, clip-path reveals, marquee motion | Remove from storefront | Native scroll + hover transitions |
| 19 | Admin strings: `FontSettingsFields` sample "Ovalete Store", SEO placeholder "@ovalete", SMTP preset "mail.ovaletestore.com" | Out of storefront scope: handoff | "سلك" / neutral placeholders |
| 20 | Stock template images in uploads (`2026/06/`: `logo.png`, `testimonials-image*`, `plant*`, `cactus2*`, `Decor-1.1*`, `Quality*`, `Unique-designs1*`, `instafeed-image*`, `user*-free-img*`, `testimonial-2*`, `21881818_394*`, `2981*`, `pexels-scottwebb-1931143*`, `CTA-bg*`) | **Do not import or use** | (none; Q3 for the hero) |

Assets to use (source root `c:\xampp\htdocs\projects\yazeed-source\yazeed.maraqatech.com\wp-content\uploads\`):
- `2026/08/selk-logo.png`: header logo (light surfaces).
- `2026/08/selk-site-icon.png`: favicon source.
- `selk-storefront/selk-rose.svg`: path data for `SelkRose.vue` (copy the paths; do not reference the WP URL).
- `2026/06/hero-bg.jpg`: hero (*amended:* CEO confirmed it, Q3; replaceable later in settings).
- Category thumbnails (1B imports): floral-wire `2026/11/chenille-light-orange.jpg`; beads `2026/10/images.jpg`; floral-tape `2026/10/81ErcuO2KrL._AC_UF10001000_QL80_.jpg`; steel-wire `2026/10/10c52c64-ae20-403a-9c83-5fc09df5a968.jpg`; wrapping-paper `2026/10/c1ac24a1-797d-4b7f-a05a-59d8bfced159.webp`; tulle `2026/10/images-1.jpg`; ribbon `2026/10/1732330196ee3556acf0da5289ad18f4f606fe7e10_thumbnail_405x552_thumbnail_720x.jpg`; butterflies `2026/10/17479005017da75a9eb88ce69aafa637a1ca14b94a_thumbnail_405x552.jpg`; boxes `2026/10/17725051033a098aea182653c712c21d8fb3729390_thumbnail_750x999.jpg`; florist-tools `2026/10/51gE7x5lg7L._AC_UF350350_QL80_.jpg`. These are the originals of the `-300x300`/`-600x799` sizes seen live; 1B confirms exact files via `_thumbnail_id`.

---

## 5. Implementation checklist (senior-frontend-engineer)

Rules for every item: logical RTL utilities; all text through `useTrans()`; images through `<ResponsiveImage>` (hero `<img>` with srcset is the documented exception that exists today); components under about 200 lines; GSAP only via `useGsap`/`useMotion`; no static `style="…"` attributes (Vue `:style` is OK for swatch colours); no new `v-html` (existing sanitised description/short-description only); no new UI libraries; no hard-coded hex in components (tokens only).

**A. Tokens and base**
1. `resources/css/theme.css`:
   - Re-value `--color-brand-50…950` (copper scale, 2.2).
   - `--color-cocoa: #2B2F38`, `--color-cream: #FFFFFF`.
   - Add `--color-ink`, `--color-ink-deep`, `--color-muted`, `--color-surface`, `--color-ground`, `--color-ground-soft`, `--color-line`, `--color-line-strong`, `--color-on-ink*`, `--color-copper*`, `--color-success`, `--color-danger`.
   - Remove the `@fontsource/tajawal/800.css` import.
   - Leave `body { font-size }` here untouched (admin).
2. `resources/css/storefront.css`:
   - `@theme`: `--color-sand` → ground, `--color-sand-deep` → line-strong, `--color-hairline` → line, `--color-gold` → copper-soft; `--radius-control/media/card`; `--shadow-card/lift` (his values); `--ease-selk`.
   - Base: `body { @apply bg-surface text-ink; font-size: 1rem }`, ar/he `line-height: 1.7`, focus outline (2.4), `::selection`.
   - Utilities: `container-store`, `btn*`, `field`, `chip`, `rule-copper` (+ `rule-copper-page`, `rule-copper-hero`), `text-display/page/product/band/section/caption`.
   - `.rich-text` to tokens. New header comment.
3. `resources/views/app.blade.php`: `theme-color` → `#2B2F38`.

**B. Layout and chrome**

4. `Layouts/StorefrontLayout.vue`: remove `startSmoothScroll()` / `stopSmoothScroll()` calls (keep `syncScrollWithNavigation`, harmless). Mount `AddedToCartPanel`.
5. **New** `Components/Storefront/AnnouncementBar.vue`.
6. `Components/Storefront/SiteHeader.vue`: rewrite per 3.1. **Extract** `CategoriesMenu.vue` (new) and `AccountMenu.vue` (new, moved code) to stay under 200 lines. Delete the currency, social and top-bar code.
7. `Components/Storefront/MobileMenu.vue`: per 3.2 (inline-end drawer, categories disclosure, no currency/brands).
8. `Components/Storefront/SiteFooter.vue`: per 3.10.
9. `Components/Storefront/WhatsAppButton.vue`: `start-5`, ink icon, tokens, hide while the mobile panel is open.
10. `Components/Common/PageLoader.vue`: solid copper bar, no gradient/glow/blur (shared with admin: keep the admin tone working).
11. `Components/Common/FlashToast.vue`, `Components/Storefront/SearchOverlay.vue`, `SearchForm.vue`, `LanguageSwitcher.vue` (if used): token sweep.
12. **New** `Components/Storefront/SelkRose.vue` (paths from `selk-rose.svg`, `currentColor`, `aria-hidden` default, optional `title`).
13. `Components/Storefront/Icon.vue`: add `box` and `pen` (2.4).

**C. Home**

14. `Pages/Storefront/Home/Index.vue`: new order (3.3). Props per 3.3.1 (interim mapping until the controller change). Remove the page-level `revealOnScroll`.
15. Rewrite `Components/Storefront/Home/HeroSection.vue` (3.3.2).
16. **New** `Home/FeatureTrio.vue`, `Home/ProductSection.vue`, `Home/CustomOrderBand.vue`, `Home/ClosingCta.vue`.
17. **New** `Components/Storefront/CategorySlider.vue` and `CategoryTile.vue` (replace `Home/CategoryRail.vue`).
18. `Components/Storefront/SectionHeading.vue`: rule, subtitle, view-all pill, `#tools` slot.
19. `Components/Storefront/ScrollRail.vue`: render no controls itself; `defineExpose({ prev, next, atStart, atEnd, overflowing })` from scroll/resize listeners (RTL-aware via `useLocale`). Controls are rendered in `SectionHeading`.
20. **Delete:** `Home/BrandMarquee.vue`, `Home/SpotlightSection.vue`, `Home/UspStrip.vue`, `Home/CategoryRail.vue`, `Home/OffersSection.vue`, `Home/ProductRailSection.vue`, `ScrollVelocity.vue` (grep for other importers first; none expected outside Home).

**D. Catalog and product**

21. **New** `Components/Storefront/PageHeader.vue` (breadcrumb, H1 + rule, description; `tone` plain/ground).
22. `Pages/Storefront/Catalog/Index.vue`: rewrite per 3.4. Remove the `CatalogFilters` usage and drawer. Keep the `apply()` query logic for sort, page and q.
23. `Pages/Storefront/Categories/Index.vue`: per 3.4.
24. `Components/Storefront/ProductGrid.vue` (columns) and `Pagination.vue` (3.4).
25. `Components/Storefront/ProductCard.vue`: rewrite per 3.5. Emit to `useAddedToCart()` on success.
26. **New** `Composables/useAddedToCart.ts` (reactive singleton: `show(item)`, `close()`, auto-dismiss timer) + **new** `Components/Storefront/AddedToCartPanel.vue` (3.9).
27. `Pages/Storefront/Products/Show.vue`: per 3.6. Keep under 200 lines; move the buy row into **new** `ProductBuyBox.vue` if needed.
28. **New** `Components/Storefront/ColorSwatches.vue` (3.6.1; *amended:* generic, not used by chenille at launch, so verify it with a local fixture product). `VariantPicker.vue` delegates `display_type==='color'` to it and restyles the other types. **No change** to `useVariantSelection.ts` (the no-toggle-off rule lives in `ColorSwatches`). Add the `?color=` read/write with a tiny helper in the page.
29. `ProductGallery.vue`, `ProductPriceBlock.vue`, `StickyBuyBar.vue`, `QuantityInput.vue`: restyle per 3.6. `ProductTrust.vue`: *amended (Q6):* keep the COD + delivery rows, restyled, plus the WhatsApp ask.
29a. *Amended (Q1):* `ProductGrid.vue` gets a `dense` prop (xl 5 columns, `p-2` media). `Catalog/Index.vue` passes it, and hides the card category label on category pages (3.4.1). `ProductCard.vue` gets a `hideCategory` prop.

**E. Cart, checkout, pages**

30. `Pages/Storefront/Cart/Index.vue`, `Components/Storefront/OrderSummary.vue`: per 3.7.
31. `Pages/Storefront/Checkout/Index.vue`, `Checkout/Thanks.vue`, `StoreField.vue`: per 3.8.
32. `Pages/Storefront/Pages/About.vue`: rewrite (3.11). `Pages/Contact.vue`: rewrite (3.11; form only behind `route().has('storefront.contact.send')`).
33. **New** `Pages/Storefront/Pages/Show.vue` (legal prose). Build it now against the props contract; it goes live when backend adds the routes.
34. `Pages/Storefront/Error.vue`: rewrite (3.12).
35. Account/Auth sweep (3.13): `Pages/Storefront/Account/*`, `Auth/*`, `AccountShell.vue`, `AuthCard.vue`, `OrderStatusPill.vue`.

**F. Copy**

36. `lang/ar/storefront.php`, `lang/he/storefront.php`, `lang/en/storefront.php` (+ `cart.php`, `common.php` where keys live): add/replace keys from section 6, delete the dead Ovalete keys from item 4.15. **Coordinate with 1B**: 1B owns brand names in `lang/*.json`; the frontend owns `lang/*/storefront.php` UI strings. Do not edit the same file at the same time.

**G. Verify** (report real output): `npx vue-tsc --noEmit`, `npm run build`, `php artisan test`. Then manually: `/ar` and `/he` at 360px, 768px and 1280px; keyboard through the header, the categories menu, the drawer and the swatches; reduced motion on; `grep -ri "ovalete\|#c9a24d\|#2b160f\|font-extrabold" resources/js/Pages/Storefront resources/js/Components/Storefront` returns nothing.

**Deviations:** if anything in this spec can't be built as written, add a dated entry to a `## Deviations` section at the end of this file and ask Design. Don't decide it silently.

---

## 6. Copy (UI strings)

V = verbatim from his site (source in section 1). D = new or draft. **Hebrew D strings need a native-speaker check by the CEO.**

| Key (suggested) | ar | he |
|---|---|---|
| `announcement` | نُنفّذ تصاميم حسب الطلب (V) | אנחנו מבצעים עיצובים בהזמנה אישית (D) |
| `hero_cta` | تصفح المشغولات (V) | לצפייה בעבודות (D) |
| `feature_handmade` / `_text` | صُنع بحب وشغف / كل تحفة تُنسج يدوياً بعناية فائقة لتنفرد بتفاصيل لا تتكرر (V) | נעשה באהבה ובתשוקה / כל יצירה נשזרת ביד בקפידה, עם פרטים שלא חוזרים על עצמם (D) |
| `feature_packaging` / `_text` | تغليف آمن ومحكم / نعتني بتغليف مجسماتك السلكية لضمان وصولها إليك بحالة مثالية وبدون أي تشوه (V) | אריזה בטוחה והדוקה / אנחנו אורזים בקפידה את יצירות התיל כדי שיגיעו אליכם במצב מושלם וללא עיוות (D) |
| `feature_custom` / `_text` | تصاميم حسب الطلب / نستخدم أسلاكاً متينة ومقاومة للصدأ، وننفذ أفكارك الخاصة بلمسة فنية إبداعية (V) | עיצובים בהזמנה אישית / אנחנו עובדים עם תיל חזק ועמיד לחלודה, ומגשימים את הרעיונות שלכם בנגיעה אמנותית (D) |
| `shop_by_category` | تسوّق حسب التصنيف (V) | קנייה לפי קטגוריה (D) |
| `view_all` | عرض الكل (V) | הצגת הכול (D) |
| `new_arrivals` | وصل حديثاً (V) | חדש בחנות (D) |
| `on_sale_title` | عروض (D) | מבצעים (D) |
| `featured` / `featured_subtitle` | منتجات مميزة / قطع اخترناها لأنها تُظهر الحرفة في أوضح صورة. (V) | מוצרים נבחרים / יצירות שבחרנו כי הן מציגות את המלאכה במיטבה. (D) |
| `custom_order_title` | هل تبحث عن تصميم خاص بك؟ (V) | מחפשים עיצוב משלכם? (D) |
| `custom_order_text` | لم تجد ما تبحث عنه في التشكيلة؟ يمكننا تحويل أفكارك، هداياك، أو حتى شعاراتك المفضلة إلى تحف فنية سلكية فريدة. شاركنا فكرتك وسنقوم بتشكيلها لك بكل حب. (V) | לא מצאתם את מה שחיפשתם? נוכל להפוך רעיון, מתנה או אפילו לוגו אהוב ליצירת תיל ייחודית. שתפו אותנו ברעיון ונעצב אותו בשבילכם באהבה. (D) |
| `custom_order_cta` | تواصل معنا لتنفيذ فكرتك (V) | דברו איתנו כדי להגשים את הרעיון (D) |
| `closing_title` / `closing_text` / `closing_cta` | مستعد لاقتناء قطعتك الفنية؟ / كل قطعة في متجرنا تروي قصة مختلفة، تم تشكيلها يدوياً بعناية فائقة لتضفي لمسة من الأناقة والتميز على مساحتك الخاصة. تصفح التشكيلة الآن. / تسوق الآن (V) | מוכנים לבחור את היצירה שלכם? / כל יצירה בחנות מספרת סיפור אחר, עוצבה ביד בקפידה כדי להוסיף נגיעה של אלגנטיות למרחב שלכם. גלו את הקולקציה עכשיו. / לקנייה עכשיו (D) |
| `footer_about` | تحف فنية منسوجة يدوياً بالأسلاك، بتفاصيل لا تتكرر وتغليف يحفظ كل قطعة حتى تصلك. (V) | יצירות אמנות שזורות ביד מתיל, עם פרטים שלא חוזרים ואריזה ששומרת על כל יצירה עד שהיא מגיעה אליכם. (D) |
| `footer_shop_title` / `all_products` | تسوّق / كل المنتجات (V) | חנות / כל המוצרים (D) |
| `footer_info_title` | معلومات (V) | מידע (D) |
| `footer_custom_title` / `_text` | عندك فكرة لقطعة خاصة؟ / نُنفّذ تصاميم حسب الطلب. راسلنا ونردّ عليك بالتفاصيل والسعر. (V) | יש לכם רעיון ליצירה מיוחדת? / אנחנו מבצעים עיצובים בהזמנה אישית. כתבו לנו ונחזור אליכם עם פרטים ומחיר. (D) |
| `whatsapp_us` | راسلنا على واتساب (V) | דברו איתנו בוואטסאפ (V, his he float label) |
| `whatsapp_float` | تواصل معنا عبر واتساب (V) | דברו איתנו בוואטסאפ (V) |
| `whatsapp_message_general` | مرحباً، أودّ الاستفسار عن منتجات سِلك. (V, decoded from his wa.me link) | שלום, אשמח לשאול על המוצרים של סלק. (D) |
| `ask_whatsapp` | اسأل عن هذا المنتج على واتساب (D) | שאלו על המוצר בוואטסאפ (D) |
| `rights` / copyright line | جميع الحقوق محفوظة. / © {year} سلك — تحف فنية منسوجة يدوياً بالأسلاك. جميع الحقوق محفوظة. (V) | כל הזכויות שמורות. (D) |
| `skip_to_content` | تخطي إلى المحتوى (V) | דילוג לתוכן (V) |
| `add_to_cart` / `added_to_cart` | إضافة إلى السلة / أُضيف إلى السلة (V) | הוספה לסל / נוסף לסל (V) |
| `adding` | جارٍ الإضافة… (D) | מוסיפים… (D) |
| `view_cart` / `checkout` | عرض السلة / إتمام الطلب (D) | לצפייה בסל / לתשלום (D) |
| `cart_empty` / `cart_empty_text` / `shop_now` | سلتك فارغة / تصفّح المتجر للاطّلاع على القطع المتاحة / تسوّق الآن (V) | הסל שלך ריק (V) / גלשו בחנות כדי לראות את היצירות הזמינות (D) / לקנייה עכשיו (D) |
| `choose_options` | اختر الخيارات (D) | בחירת אפשרויות (D) |
| `color_label` / `choose_color` / `colors_count` | اللون (V) / اختر لوناً / {n} لوناً (D, use plural rules) | צבע / בחרו צבע / {n} צבעים (D) |
| `choose_color_first` | اختر اللون أولاً (D) | בחרו צבע קודם (D) |
| `out_of_stock` / `in_stock` / `on_backorder` | نفدت الكمية / متوفر / متوفر بالطلب المسبق (D) | אזל מהמלאי / במלאי / זמין בהזמנה מראש (D) |
| `related_products` / `description` / `additional_info` / `category_label` | منتجات ذات صلة / الوصف / معلومات إضافية / التصنيف: (V) | מוצרים קשורים / תיאור / מידע נוסף / קטגוריה: (D) |
| `result_count` | عرض :from–:to من أصل :total نتيجة (V) | מציג :from–:to מתוך :total תוצאות (D) |
| `sort_newest` / `sort_price_asc` / `sort_price_desc` / `sort_name` | ترتيب حسب الأحدث / ترتيب حسب: الأدنى سعراً للأعلى / ترتيب حسب: الأعلى سعراً للأدنى (V) / ترتيب حسب الاسم (D) | החדשים ביותר / מחיר: מהנמוך לגבוה / מחיר: מהגבוה לנמוך / לפי שם (D) |
| `empty_category` / `browse_all` | لا توجد منتجات في هذا التصنيف بعد. / تصفّح كل المنتجات (D) | אין עדיין מוצרים בקטגוריה הזו. / לכל המוצרים (D) |
| `not_found_title` / `not_found_text` | الصفحة غير موجودة / الصفحة التي تبحث عنها غير موجودة أو تم نقلها. (existing) | (existing he) |
| About (`about_hero_title`, `about_hero_text`, `about_craft_title`, `about_craft_p1`, `about_craft_p2`, `about_process_title`, `about_step{1..3}_title/_text`, `about_cta_title`, `about_cta_text`) | Verbatim from `about/index-https.html` lines 601–665 (e.g. "سلك واحد، ولا شيء غيره"; "«سلك» ورشة صغيرة تصنع تحفاً فنية بثني الأسلاك المعدنية باليد. أشجار بونساي، ورود، وقطع تُنفّذ حسب فكرتك — كلّها تبدأ من بكرة سلك وتنتهي بشكل."; steps الرسم والقياس / التشكيل باليد / التغليف والشحن; "هل لديك فكرة؟ نحن نشكّلها.") (V) | Draft translation required (D) |
| Contact (`contact_title`, `contact_intro`, `contact_custom_*`, `contact_status_*`, `contact_returns_*`, form labels) | Headings V (تواصل معنا، الطلبات المخصصة، حالة طلبك، إرجاع أو استبدال، اكتب لنا، الاسم، البريد الإلكتروني، رقم الهاتف، الموضوع، رسالتك، أرسل الرسالة); paragraph text verbatim from the WP contact page in the dump | Draft translation required (D) |

English (`lang/en`, D1 hidden): plain equivalents with the same keys. Do not leave Ovalete text there either.

---

## 7. Anti-generic-AI checklist (governance §5) on this spec

| Check | Result | Notes |
|---|---|---|
| Purple/blue/pink gradients, gradient text/buttons, mesh/blob | **Pass** | Removed: page-banner gradients, PageLoader gold gradient and glow, the 404 radial glow, and the ink→copper gradient over stock photos. The **only** gradient left is the hero legibility scrim (ground-soft → transparent over a photo, his design). It is functional, not decorative. |
| Glassmorphism, frosted chips, glow, neon | **Pass (one justified)** | Removed: frosted OOS pill, blurred overlays, loader badge blur. Kept: the sticky header's `bg-white/95 + blur` (his CSS; keeps nav legible over scrolled content). |
| Sparkles / emoji as UI | **Pass** | The donut is gone. The rose is the brand mark, used about 7 times with a fixed role each. |
| Uppercase eyebrows above headings | **Pass** | Removed hero/spotlight/offers/about eyebrows. The category label on cards is data. "٠١…٠٣" are process sequence numbers. The copper rule is a rule, not a label. |
| Identical KPI cards | **Pass** | (none) |
| Everything in rounded-2xl cards with shadows; cards in cards | **Pass** | Cards use 1px borders. Shadows appear only on hover and on overlays. No nested cards: cart rows are dividers inside one container, checkout fieldsets are siblings. Radii come down from 5 values to 3 + pill. |
| Centred marketing hero in operational UI | N/A | Storefront. The hero is his, left-aligned with a photo, not centred. |
| Icon + title + 2 lines ×3 as filler | **Pass, with justification** | Three triads: the feature trio (his, concrete facts: handmade, packaging, custom), About process steps (sequential, no icons), Contact service blocks (routing, no icons). Only the feature trio carries icons. None is filler; all copy is his. |
| Decorative stock imagery | **Pass, CEO decision** | Bands no longer use stock photos. *Amended:* the hero keeps `hero-bg.jpg` by explicit CEO decision (Q3); it can be changed in settings. |
| Vague enthusiastic microcopy | **Pass** | All storefront copy is his own or plain functional labels. |
| Inconsistent spacing / more than 6 sizes / ad-hoc colours | **Pass** | 4px scale. Type utilities defined (≤6 per screen). Every hex lives in tokens; the checklist greps for leftover hex in components. |

Governance §4 deviations (justified): weights 400/500/700 (Tajawal has no 600); a third radius step (control 10 / media 12 / card 18, his system); the hero radius 80/56/32 (his signature, hero only); the physical-direction hero scrim (tied to the photo).

---

### Report — senior-product-designer
Summary: I wrote the Selk storefront design spec. It maps the owner's WordPress layer (`selk-design.css`, `selk-storefront.css`, the rose SVG, Elementor and Astra output, the live pages) onto the platform's existing tokens and components. It covers tokens, every storefront screen and state, ar/he RTL, the 41-colour swatch picker, the list of Ovalete removals with replacement asset paths, and a 36-item file-level build checklist. Two data facts change the work. The live site sells chenille as 41 separate simple products; the 41-variation product is a draft. And 32 of the 41 colour terms have no hex value.
Deliverables: `c:\xampp\htdocs\projects\selk\docs\org\selk-store\design-spec.md`
Decisions & rationale:
- Keep Tajawal (his only typeface, already self-hosted, CSP-safe). Hebrew uses the bundled IBM Plex Sans Hebrew. Weights are 400/500/700 and Tajawal 800 is dropped.
- His palette is kept exactly. Filled buttons use a derived `#A3622B` and copper text uses `#8E5522`, because his white-on-`#B87333` is 3.8:1 and fails AA. WhatsApp buttons use ink text for the same reason.
- His page background is white, so `cream` is re-valued to `#FFFFFF`. Legacy token names stay as aliases so untouched screens (account, auth, POS) don't break.
- The shop follows his layout: no sidebar, a category slider, 4 columns. The brand and price filters go (D2; every price is ₪8).
- No scroll animation and no Lenis, as on his site. Motion is limited to hover transitions plus three one-off moments (hero entrance, cart badge pulse, rose draw).
- The cart drawer is phased. Phase 1 is an "added to cart" panel built from client-side data, so shared props stay limited to `cart_count`.
- Stock photos are dropped from the bands. The hero keeps his current image pending Q3.
Risks / open questions:
- Q1: publish the draft 41-colour variable product and 301 the 41 simple products, or keep them. CEO/coordinator decision; it changes 1B's import.
- Q2: 32 colours have no swatch hex. The owner should enter them; the photo-crop fallback is specified.
- Q3: the hero is a stock succulent; his own wire pieces exist in uploads.
- Q4/Q5: the contact form and full cart drawer need backend endpoints.
- Q6: do not claim COD or delivery areas unless the owner confirms them.
- Hebrew copy marked D needs a native check.
- 1B and the frontend must not edit the same lang files at the same time.
- Re-valuing `brand-*` in the shared `theme.css` also tints the admin copper (intended; needs a quick check).
Handoffs needed (*amended after CEO decisions; this list supersedes the one below where they differ*):
- senior-laravel-engineer:
  - Import chenille as **41 simple products**, with `pa_color` as a non-variation attribute so the colour shows in "معلومات إضافية". Product 222 is imported as a **draft**. **No** chenille redirects beyond the standard legacy `/product/{slug}/` 301 to `/ar/…`.
  - Import `cfvsw_color` → `color_hex` where present.
  - Listing page size **24** for catalog, category and search (3.4.1), if it is currently lower.
  - Keep Ovalete's shipping regions (the owner sets prices) and the COD checkout flow.
  - Keep `trust_cod` / `trust_delivery` / `payment_note` copy; the owner confirms the regions wording.
  - Settings unchanged from the list below: logo, favicon, `enabled_locales` ar+he, tagline, `HomeSettings` with `hero-bg.jpg`.
  - HomeController props: unchanged from the list below.
  - Returns / terms / privacy routes: unchanged from the list below.
  - **No** contact-form endpoint and **no** cart-summary endpoint in phase 1 (Q4/Q5 deferred).

Original handoff list (pre-amendment, kept for history):
- senior-laravel-engineer (1B or follow-up):
  - Set `attributes.display_type='color'` for `pa_color` and import `color_hex` from `cfvsw_color`.
  - Set `GeneralSettings.logo_path` (selk-logo.png), `favicon_path` (selk-site-icon.png), `enabled_locales=['ar','he']` (D1) and `tagline`.
  - Set `HomeSettings.hero_image` (hero-bg.jpg as WebP), `hero_title` ar/he, `hero_subtitle` empty, `brand_logos` [] and `spotlight_*` null.
  - HomeController: add `newArrivals`, make `featured` strictly `is_featured`, drop `brands`/`spotlight`/`bestSellers`.
  - Add routes and props `{title, body, updated_at}` for `/returns`, `/terms`, `/privacy-policy` with the sanitised WP content.
  - Optionally: a contact-message endpoint (Q4), a cart-summary endpoint (Q5), and making `SiteIcons` use the uploaded favicon for the 180/192/512 sizes.
- senior-frontend-engineer: implement section 5 after G1.
- coordinator/CEO: answer Q1–Q6; native Hebrew review of the D strings.
- design-quality-auditor: audit against sections 2–3 and 7, in ar and he.
- admin owner (later): rebrand the admin placeholder strings (item 4.19).
Evidence:
- Files read: `docs/org/selk-store/{brief,staffing-plan,decisions}.md`; `selk/CLAUDE.md`; `yazeed-source/.../uploads/selk-storefront/{selk-design.css, selk-storefront.css, selk-storefront.js, selk-rose.svg}`; `.../uploads/elementor/css/{post-22, post-7, post-104, post-153}.css`; supercache `shop`, `about`, `returns`, `terms` HTML (read and grep); image files viewed: `2026/08/selk-logo.png`, `selk-site-icon-300x300.png`, `2026/06/hero-bg-768x512.jpg`, `CTA-bg-768x512.jpg`, `pexels-scottwebb-1931143-768x515.jpg`, `FB_IMG_1781021686475-245x300.png`, `FB_IMG_1781021670926-300x300.png`, `2026/11/chenille-black-300x225.jpg`, `chenille-forest-green-139x300.jpg`; `yazeed_maraq.sql` searched with Grep (pa_color terms, cfvsw_color, product 222 status, shortcodes, home copy); the Selk files listed in 1.3.
- URLs fetched (WebFetch, read-only): `https://yazeed.maraqatech.com/`, `/shop/`, `/product-category/floral-wire/`, `/product/chenille-black/`, `/he/`, `/about/`, `/contact/`. The text conversion did not expose stylesheet links; those facts come from the cached HTML.
- No commands were run (no shell in this role); contrast ratios were computed by hand with the WCAG formula.

---

## Deviations

Entries by senior-frontend-engineer during the build (step 2). Each one needs a Design yes/no; none changes the visual direction.

- **2026-12-03 D-FE1, card title size on phones (3.4.1 / 3.5).** The spec says "أسلاك وبرية أخضر عشبي غامق" fits two lines at `text-base` down to 360px. Screenshots at 360px proved it does not: the colour word was cut ("أخضر عشبي…"). Built as `text-sm` below md and `text-base` from md up, so the colour word stays visible (the rule the spec puts first). Evidence: `screens/ar-phone-category-floral-wire.png`.
- **2026-12-03 D-FE2, `?color=` uses the term id (3.6.1).** The storefront payload (`ProductDetailResource`) carries no term code, so the shareable query is `?color=<term id>`. Switching to codes needs one backend field.
- **2026-12-03 D-FE3, ColorSwatches is live at launch (3.6.1).** The import set `display_type = color` on the merged colour attribute, so 6 published variable products (تب فلاور، 3 × شبر، فراشات زينة، اسدية صناعية) already show swatches. Verified on real data instead of a fixture: keyboard (RTL arrows, Home/End), no toggle-off, `?color=` write and preselect. Evidence: `screens/ar-desktop-product-colour-swatches.png`.
- **2026-12-03 D-FE4, About "لا قوالب. لا آلات." (3.11).** His page has one paragraph; the spec asks for two. The verbatim text is split at the sentence boundary ("وهذا يعني…"), with no words changed.
- **2026-12-03 D-FE5, footer spacing (3.10).** The `mt-24` gap above the footer applies to every page except Home **and About**: About ends on its ink band, and a white strip between two ink blocks looked accidental.
- **2026-12-03 D-FE6, contact "إرجاع أو استبدال" block (3.11).** His text ends with "…واطلع على سياسة الإرجاع ."; the last words are rendered as a link to the returns page ("سياسة الإرجاع والاستبدال").
- **2026-12-03 D-FE7, card backorder badge (3.5) not built.** `ProductCardResource` exposes only `in_stock`, so a card cannot tell backorder from in stock. The product page does show "متوفر بالطلب المسبق". Needs a backend field.
- **2026-12-03 D-FE8, related products count (3.6).** The spec shows 4 cards; `ProductController::related()` returns 8 (backend limit), so two rows show. Not changed.
- **2026-12-03 D-FE9, page-loader badge mark (3.13).** The badge shows the store initial in copper instead of the logo: the 480×194 wordmark is illegible in a 24px circle.
- **2026-12-03 D-FE10, search overlay.** The GSAP entrance was removed (2.4 limits GSAP to three moments); the overlay keeps a CSS fade.
