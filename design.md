# Design: ecommerce (demo shops for The Gambia)

The locked system. Every Hallmark run reads this first and pages share it. Change it on purpose; the file is the rule.

## System
- Genre: editorial
- Shape of the first page: Catalogue (storefront), Workbench (demo landing); the admin is an app screen in the same system
- Theme: Grid (dealt 3/3, draw ecb40c): white poster stock, blue-black ink, Radio Canada Big 700 over Radio Canada, flat fields, no strokes
- Axes: light/grotesk-sans/cool · posture: full-palette

## Brand layers
- Platform: GaMaWorks (the agency's product), on the demo landing, the expired-demo page and the platform pages only (`body.platform`, header `demo/_brand`). Mark `public/brand/gamaworks-mark.png` (rings, transparent; source `resources/brand/gamaworks-original.png`, cut with `resources/brand/cut.py`), the name set in the display face beside it (never the PNG wordmark on screen), favicon and apple-touch-icon, OG image `public/og-demo.png` (from `resources/brand/og.html`). Palette sampled from the ring centres: field = brand blue `#2057D3` (white on it 6.1:1, it carries text both ways), mark = brand orange `#F29C0C` (accent only, never text on white). Set in `tokens.css` as `:root:has(> body.platform)`.
- Shop: every shop keeps its own name, logo and colours (`--brand`/`--accent` from its settings). The only GaMaWorks trace in a demo shop is the quiet "Demo by GaMaWorks" link in the demo banner, demo mode only.

## Tokens
`resources/css/tokens.css` is the source of truth (colours and faces are Tailwind theme names: `bg-paper-2`, `text-muted`, `font-display`; the type scale stays in `:root` so Tailwind's own `text-*` sizes do not move).
```css
@theme static {
  --color-paper: oklch(97.5% 0.005 90);  --color-paper-2: oklch(94.2% 0.006 90);  --color-paper-3: oklch(90.5% 0.008 90);
  --color-ink: oklch(19% 0.022 266);  --color-ink-2: oklch(31% 0.02 266);  --color-muted: oklch(47% 0.016 266);  --color-rule: oklch(87.5% 0.008 90);
  --color-field: var(--brand, oklch(44% 0.2 266));  --color-field-ink: var(--on-brand, oklch(97.5% 0.005 90));
  --color-mark: var(--accent, oklch(57% 0.215 29));  --color-mark-ink: var(--on-accent, oklch(97.5% 0.005 90));
  --color-focus: oklch(19% 0.022 266);
  --font-display: "Radio Canada Big", ui-sans-serif, system-ui, sans-serif;  --font-body: "Radio Canada", ui-sans-serif, system-ui, sans-serif;
  --color-line: color-mix(in oklab, var(--color-ink) 22%, transparent);  --color-line-strong: color-mix(in oklab, var(--color-ink) 45%, transparent);
  --radius-control: 10px;  --radius-card: 14px;  --radius-pill: 999px;
}
```
- **Field** is the shop owner's brand colour (`--brand`, set per shop in `store/layouts/app.blade.php`), **mark** the owner's accent. Off a shop (demo landing, platform) they fall back to Grid's ultramarine and red. Never a literal colour past the token block.
- Each carries its own text colour, white or black, picked automatically (`App\Support\Theme`; the owner can override it): `--on-brand` (field-ink) must reach 4.5:1, `--on-accent` (mark-ink) 3:1, so the accent carries only large bold text (the 20px sale tag); smaller text on a brand surface uses field or ink (the compact card's sale tag is ink, `::selection` is field). The background must keep ink at 4.5:1. Settings › Theme checks all three live (`resources/js/admin/contrast.js`, same formula) and the server re-checks on save.
- The page paper follows the owner's background setting only when it differs from the default white.
- Mark carries text only at 20px bold or larger (the sale tag): the owner's accent is only guaranteed 3:1 against its ink.
- The spacing scale, type scale (`--text-price` for GMD prices), easings and durations live in `tokens.css`.

## Controls
Owner's decision, 2026-12-19: everything is rounded, forms are boxed and surfaces are white sheets with one soft shadow, on the storefront and the admin alike. This replaces Grid's radius-0, underline-only inputs and no-shadow rules; faces, colours, the field/mark mapping, one primary style and sentence case stand.
- Radii: `--radius-control` 10px (buttons, inputs, selects, pager and tab items, chips), `--radius-card` 14px (cards, tables, row lists, receipt, panels, the hero and sales fields), `--radius-pill` (badges, counts, the floating WhatsApp ask). Nested radius = outer less the padding, never below 4. Full-bleed bands (footer, how-to-order band, demo banner) and the admin sidebar stay square.
- Primary: `.btn`, the field colour with field-ink text, 48px, radius 10. On pages with no shop (`.btn-ink`): ink with paper text. One filled primary style a page.
- Secondary: `.btn btn-2`, a white control with a `--color-line` border (search beside its input, update status). Quiet: `.link`, text with a 1px underline that thickens in the mark colour on hover, 44px hit target. Destructive actions are `.link text-error` and always ask `confirm()` first.
- Inputs: `.input`, a white box, 1px `--color-line` border, radius 10, 48px; label above (`.field-label`/`.adm-field`, 500, a step smaller, ink-2), `.hint` below in muted, `.error` below in the error colour with an error border. Focus: border in the field colour plus a 3px ring of it at 25% (`--ring`), at once. Selects draw their chevron in `--color-muted` with gradients; checkboxes and radios take `accent-color` = field; textareas resize vertically. Fields sit 20px apart.
- Surfaces: one sheet: `--color-surface`, radius 14, `--shadow-surface` (product cards, cart lines, checkout summary and other `.well`s, admin sidebar, tables, row lists, tab bar, receipt, `.sheet`). Never a sheet inside a sheet; inner lists lose their background and shadow. `.notice` stays a paper-2 panel, rounded.
- Admin panels: every field group that stays on the page (product details, categories, variants, images; category, page and every settings form; the order's actions; login; filter bars) is an `.adm-panel`, the same white sheet, padding 24 (16 on phones), heading inside. Long forms are stacked panels; the Save row closes the last panel under a hairline. The product form goes two-column from 1200px (`.adm-edit`): details and variants (the last panel, with the Save row) on the left, a sticky 340px side column (status, categories, images) on the right; below 1200px it is one stack capped at 48rem. Inputs inside keep their own bordered box, never a shadow.
- Dialogs: short admin forms (add/edit zone, add team member, order tracking) and every destructive confirmation open in `Components/Dialog.vue` (native `<dialog>`), centred on every screen, max 32rem (phones: 16px from the edges), radius 14, `--shadow-dialog`; the head and the actions row stay visible while the content scrolls. Focus goes to the first field (the safe button in a confirmation) and back to the opener on close; Esc, Close, Cancel and the backdrop close it. A danger confirmation uses `.btn-danger`.
- Tables: header row on paper-2 with muted 500 labels, rows about 50px, hover on paper, numbers right-aligned and tabular. Status and stock states are `.adm-pill`s (active in the field colour, out of stock in ink). Pending bulk edits sit in a sticky white `.adm-savebar` under the table. On phones each row becomes its own rounded white card.

## Type
- Heads: Radio Canada Big 700, sentence case, tracking -0.035em; prices in the display face (`.price`), poster size on the product page.
- Body 17px Radio Canada 400; labels Radio Canada 500 a step smaller, sentence case, `--color-muted`. No capitals, no mono.

## Motion
Owner's decision, 2026-12-20 ("add pictures and motions"): this replaces the earlier "still" character on the landing, the shop and the admin.
- Character: small and once. Animate only `transform` and `opacity`, never `transition: all`, nothing loops. One easing, `--ease-out`; durations `--dur-short` (hover, press, toast, dialog, page fade), `--dur-long` (reveals, chart bars, picture fade) and `--dur-settle` (the landing photo only); `--dur-micro` stays for the 1px press.
- Shop: product cards lift 2px with `--shadow-raised` and their picture scales to 1.03 inside its clip (hover devices only); the cart count bumps when it grows; the added-to-cart toast rises in and out; sections below the first screen fade and rise once on entering the viewport; pictures still loading fade in.
- Landing: the headline, sentence and actions rise in turn; the market photo settles from 1.04 to 1 once. In Try an order a product's picture flies into the WhatsApp bubble on +, the total counts to its new figure (the server's text lands last); tabs and the FAQ do not animate beyond the + turning to ×.
- Admin: dashboard figures count up (the exact value stays in the DOM, the counting copy is `aria-hidden`), chart bars grow from the baseline, dialogs fade and rise, flash messages slide in, a new screen fades in after navigation (filters and tabs on the same screen do not).
- Every motion rule sits inside `prefers-reduced-motion: no-preference`, and every hidden start state is added by JS, so reduced motion and JS-off both get the whole, still page.

## States
Owner's request, 2026-12-20 ("7 screens you never designed"). One shared piece per state, the same look in the shop and the admin.
- Empty: `Components/EmptyState.vue` / `store/partials/empty-state` — a round paper-2 icon, a one-line title, a one-line hint, at most one action (Add product; Clear filters when filters emptied the list). Admin lists show it as a white sheet; inside a dashboard panel it is a quiet line (`compact`).
- Loading: every admin save is `Components/SubmitButton.vue` (spinner + "Saving...", disabled while busy); Blade forms get the same spinner from `store/main.js` (`data-busy-label` for the text). Inertia visits show a thin top bar in the field colour after 150ms.
- Error: field errors under the field plus a summary at the top of the form (`ErrorSummary.vue`, `store/partials/error-summary`, role=alert, each line focuses its field). Server or network failures in the admin become an error toast with Try again. 403/404/419/429/500/503 are branded pages (`errors/page.blade.php`, `Pages/Error.vue` for Inertia visits) with one way back; an expired admin form goes back with a message.
- Success: flash messages become toasts (`Components/Toasts.vue`): bottom right, role=status, 4s, dismissable; errors stay until dismissed. The shop's added-to-cart toast is the same ink sheet.
- Disabled: 0.55 opacity, not-allowed cursor, no hover. Say why when it is not obvious: a visible line beside the button (No changes to save, You're offline) wired with aria-describedby; viewers see a view-only note; out of stock says so on the button.
- Offline: navigator.onLine + events (`resources/js/online.js`). A sticky ink bar ("You're offline..."), submit buttons off, the cart cannot go to checkout; back online, a "Back online" toast. Nothing is queued.
- Skeleton: tone blocks in paper-2 where content is on its way: the cart and checkout islands, pictures still loading, admin tables, stats and chart while the same screen reloads (filters, paging, period). The pulse is the one loop in the system, only while loading, and static under reduced motion.

## Pictures
- Template products and categories carry licensed sample photos from Wikimedia Commons (`database/seeders/images/`, credits in `CREDITS.json`, shown on the shop's Photo credits page); an owner's own photos replace them. Rules: `docs/media-brief.md`.

## Exports
`resources/css/tokens.css` (Tailwind v4 `@theme static` + `:root`), imported by `resources/css/app.css`, which the storefront, the demo pages and the admin all load.
