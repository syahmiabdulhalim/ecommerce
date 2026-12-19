# Design: ecommerce (demo shops for The Gambia)

The locked system. Every Hallmark run reads this first and pages share it. Change it on purpose; the file is the rule.

## System
- Genre: editorial
- Shape of the first page: Catalogue (storefront), Workbench (demo landing); the admin is an app screen in the same system
- Theme: Grid (dealt 3/3, draw ecb40c): white poster stock, blue-black ink, Radio Canada Big 700 over Radio Canada, flat fields, no strokes
- Axes: light/grotesk-sans/cool · posture: full-palette

## Tokens
`resources/css/tokens.css` is the source of truth (colours and faces are Tailwind theme names: `bg-paper-2`, `text-muted`, `font-display`; the type scale stays in `:root` so Tailwind's own `text-*` sizes do not move).
```css
@theme static {
  --color-paper: oklch(97.5% 0.005 90);  --color-paper-2: oklch(94.2% 0.006 90);  --color-paper-3: oklch(90.5% 0.008 90);
  --color-ink: oklch(19% 0.022 266);  --color-ink-2: oklch(31% 0.02 266);  --color-muted: oklch(47% 0.016 266);  --color-rule: oklch(87.5% 0.008 90);
  --color-field: var(--brand, oklch(44% 0.2 266));  --color-field-ink: var(--on-brand, oklch(97.5% 0.005 90));
  --color-mark: var(--accent, oklch(57% 0.215 29));  --color-mark-ink: var(--on-brand, oklch(97.5% 0.005 90));
  --color-focus: oklch(19% 0.022 266);
  --font-display: "Radio Canada Big", ui-sans-serif, system-ui, sans-serif;  --font-body: "Radio Canada", ui-sans-serif, system-ui, sans-serif;
  --radius-card: 0;  --radius-pill: 0;
}
```
- **Field** is the shop owner's brand colour (`--brand`, set per shop in `store/layouts/app.blade.php`), **mark** the owner's accent. Off a shop (demo landing, platform) they fall back to Grid's ultramarine and red. Never a literal colour past the token block.
- The page paper follows the owner's background setting only when it differs from the default white.
- Mark carries text only at 20px bold or larger (the sale tag): the owner's accent is only guaranteed 3:1 against its ink.
- The spacing scale, type scale (`--text-price` for GMD prices), easings and durations live in `tokens.css`.

## Controls
- Primary: `.btn`, a square block of the field colour with field-ink text, 52px, radius 0. On pages with no shop (`.btn-ink`): ink with paper text. One filled primary style a page.
- Secondary: `.link`, text with a 1px underline that thickens in the mark colour on hover, 44px hit target.
- Inputs: `.input`, square, no box, a 1px `--color-muted` line beneath, 52px, focus ring 2px `--color-focus`.
- Surfaces: no borders round boxes; a well is `--color-paper-2`; hairlines only between rows (`.rows`, `.sum`).
- Admin exception (owner's request, 2026-12-19): the sidebar, every table, row list, tab bar and the order receipt sit on `--color-surface` (white) with `--shadow-surface`, one rule in `app.css`; never a sheet inside a sheet. The storefront keeps Grid's no-shadow rule.

## Type
- Heads: Radio Canada Big 700, sentence case, tracking -0.035em; prices in the display face (`.price`), poster size on the product page.
- Body 17px Radio Canada 400; labels Radio Canada 500 a step smaller, sentence case, `--color-muted`. No capitals, no mono.

## Motion
- Character: still. State changes only (hover colours, a 1px press), `--dur-short` on `--ease-out`; no reveals. Reduced motion ends everything at once.

## Exports
`resources/css/tokens.css` (Tailwind v4 `@theme static` + `:root`), imported by `resources/css/app.css`, which the storefront, the demo pages and the admin all load.
