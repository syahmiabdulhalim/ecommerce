# Media brief: Gambia demo shop

What media the demo uses, where each piece goes, and the prompts that generate it.

## Rules (all media)

- **It must look like sample data.** No real brands, logos or readable labels on packaging. Every product name in the app already ends in "(Sample)".
- **No people presented as customers.** No faces with reviews, no "happy customer" shots, no testimonials. People may appear as b-roll in marketing video (hands, a stall, a rider seen from behind).
- **No text inside generated images.** AI image tools garble lettering. Names and prices come from the app.
- **One look for every product photo**, so the catalogue reads as one shop:
  - square (1:1), 1600×1600 or larger;
  - the product on a plain warm off-white surface;
  - soft, even daylight from the front, a slight top-down angle (about 30°), a gentle shadow;
  - true colour, no props apart from what the product needs (a bowl for loose grains).
- Upload product photos in admin → Products → Edit → Images. The app converts them to WebP in three sizes.

## Sample photos in the template (Wikimedia Commons)

The template shop ships with one photo per product (36) and per category (10), plus one market photo on the demo landing. They are free-licensed photos from Wikimedia Commons (public domain, CC0, CC BY or CC BY-SA only), cropped square, WebP, 1200px, 200KB at most:

- files: `database/seeders/images/products/<slug>.webp`, `database/seeders/images/categories/<key>.webp`, `public/images/demo/market.webp`;
- credits: `database/seeders/images/CREDITS.json` (file, subject, title, author, licence, licence URL, Commons page). CC BY and CC BY-SA need the credit shown, so every demo shop has a **Photo credits** page (`/credits`, linked in the footer) and the landing photo carries a one-line credit;
- the seeder stores them through `ImageStore`, the same path as an owner's upload; a missing file falls back to the grey name placeholder;
- `php artisan demo:refresh-template-images` puts them on the existing template without reseeding. Shops cloned before that keep their old placeholders;
- they are stand-ins: an owner's own photos replace them, and the AI prompts below remain the way to get one matching set.

When swapping one: keep to the rules above (no brands, labels, faces or watermarks), update `CREDITS.json`, and run the command.

## Where media goes

| # | Slot | Count | Size | How to make it |
|---|---|---|---|---|
| 1 | Product photos (`TemplateStoreSeeder` products) | 36 | 1:1, ≥1600px | AI image, prompts below, or a real photoshoot |
| 2 | WhatsApp / social link preview (`public/og-demo.png`) | 1 | 1200×630 PNG | design, prompt below |
| 3 | Demo landing screenshots (`public/images/demo/*.webp`) | 3 | phone 390×844 @2x | **real screenshots** of the demo shop; never generate fake UI |
| 4 | Sample store logo (optional; the owner uploads in Settings → General) | 1 | square SVG/PNG | a plain wordmark; don't imitate a real shop |
| 5 | Marketing videos (WhatsApp Status, TikTok, Facebook) | 3 | 9:16, 1080×1920 | screen recording + AI b-roll, prompts below |

The app has no video slot, so videos are for promoting the demo outside the app. The home page hero shows the first featured product's own photo beside its price, so it needs no separate banner.

## 1. Product photos

**Style prefix.** Put this before every product line:

> Square product photograph for an online grocery shop, single subject centred, on a plain warm off-white surface and background, soft even daylight from the front, camera at a slight top-down angle, gentle natural shadow, true-to-life colour, sharp focus, generous empty space around the subject, no text, no logos, no brand names, no readable labels, no people, no hands, —

**Negative prompt** (if the tool takes one): `text, letters, logo, brand, label writing, watermark, people, hands, clutter, dark background, harsh shadows, oversaturated, illustration, 3d render`

| Product | Prompt (after the prefix) |
|---|---|
| Rice 5kg | a plain white woven polypropylene rice sack, 5 kg, tied at the top, a small ceramic bowl of long-grain white rice beside it |
| Rice 25kg | a large plain white woven polypropylene rice sack, 25 kg, standing upright, slightly bulging |
| Millet | a clear plain bag of pale golden millet grains, a small heap of millet spilled in front |
| Couscous | a plain kraft paper pouch of dry couscous, a small wooden bowl of couscous beside it |
| Maize Flour | a plain white paper flour bag of fine yellow maize flour, a little flour dusted on the surface |
| Spaghetti | a bundle of dry spaghetti in a plain clear cellophane wrap, a few strands loose beside it |
| Sunflower Oil | a plain clear plastic bottle of golden sunflower cooking oil with a blank cap, 1 litre |
| Tomato Paste | three small plain unlabelled tins of tomato paste, one open showing deep red paste |
| Seasoning Cubes | a small pile of individually wrapped plain gold-foil seasoning cubes, no printing |
| Salt | a plain clear bag of fine white salt, a small heap in front |
| Sugar | a plain clear bag of white granulated sugar, a small spoon of sugar beside it |
| Onions | a mound of red-brown onions, one cut in half showing the rings |
| Potatoes | a small pile of washed potatoes, light brown skins |
| Tomatoes | ripe red tomatoes on the vine, one sliced |
| Bananas | a bunch of ripe yellow bananas |
| Oranges | green-yellow West African oranges, one cut in half showing juicy flesh |
| Mangoes | ripe mangoes, green blushing to orange, one sliced in a hedgehog cut |
| Fresh Bonga Fish | three fresh whole bonga shad fish (ethmalosa) on a plain enamel tray, silver scales glistening |
| Chicken | a whole raw chicken on a plain white tray, clean and trimmed |
| Beef | fresh raw beef chunks for stew on a plain white tray |
| Dried Fish | smoked dried fish, golden-brown, stacked on a plain woven tray |
| Evaporated Milk | three small plain unlabelled tins of evaporated milk, silver |
| Powdered Milk | a plain unlabelled tin of powdered milk with the lid off, white powder inside, a scoop beside it |
| Eggs Tray | a full tray of 30 brown eggs in a grey pulp egg tray |
| Butter | a block of butter half unwrapped from plain white paper, a slice cut off |
| Bottled Water | three plain clear 1.5 litre water bottles with blank blue caps, no labels |
| Orange Juice | a plain clear bottle of orange juice beside a glass of juice, no label |
| Tea Bags | a plain white tea box with no printing, a few tea bags and a cup of tea beside it |
| Instant Coffee | a plain glass jar of instant coffee granules with a blank lid, a spoonful beside it |
| Laundry Detergent | a plain white bag of laundry detergent powder, a scoop of blue-speckled powder beside it |
| Dish Soap | a plain clear bottle of green dish soap with a white cap, no label, a sponge beside it |
| Shower Gel | a plain white shower gel bottle with no label, soft bubbles beside it |
| Toilet Paper | a stack of plain white toilet paper rolls in clear plastic wrap, no printing |
| Bread Loaf | a fresh tapalapa-style West African bread loaf, crusty, one slice cut |
| Biscuits | a stack of plain round biscuits, a few loose in front, no packaging |
| Groundnuts | roasted groundnuts (peanuts) in a small woven bowl, some in their shells beside it |

**Category images** (categories now have an optional picture, shown beside the category on the shop's front page; upload in admin → Categories → Edit): use the same prefix with "a small arrangement of …", e.g. `a small arrangement of a rice sack, a bowl of millet and a bundle of spaghetti`.

## 2. Link preview image (`public/og-demo.png`, 1200×630)

This is what shows when the link is sent on WhatsApp. Lay it out in Figma or Canva rather than generating it, so the type is crisp. Keep it in the landing's Grid style:

- **Background:** warm off-white paper on the left. An ultramarine block fills the right ~40%, edge to edge vertically.
- **Headline:** left-aligned, Radio Canada Big Bold, dark blue-black, sentence case: "Try your own online shop in 30 seconds".
- **Sub-line:** smaller, Radio Canada: "Free demo · no sign-up". Use a comma rather than the dot if you prefer.
- **On the blue block:** a real phone screenshot of the demo shop home page, upright, no device frame, its top edge cropped by the block.
- **No other text, logos or badges.**

To generate only the background, prompt:
> Flat graphic composition, 1200×630, warm off-white paper texture on the left two thirds, a solid flat ultramarine blue rectangle filling the right third from top to bottom, no text, no objects, Swiss poster style, no gradient.

## 3. Landing screenshots

Use real screenshots only. Open a fresh demo on a phone, or in Chrome DevTools at 390×844, and capture:

1. the home page;
2. a product page;
3. a category page.

Export them as WebP. They replace `public/images/demo/shop-home.webp`, `shop-product.webp` and `shop-category.webp`, with the same names and sizes. Never use generated images of an app screen: a prospect will compare them with the real thing.

## 5. Marketing videos (9:16)

Each video is a **real screen recording** of the demo for the product moments, cut with **AI b-roll** for atmosphere. The b-roll never shows a phone screen.

### Video A: "Your shop in 30 seconds" (WhatsApp Status / TikTok, 20–30 s)

| Time | Shot | Source |
|---|---|---|
| 0–3 s | b-roll: a market stall at morning light | AI prompt A1 |
| 3–8 s | phone screen: tap "Start demo", the shop appears | screen recording |
| 8–14 s | phone screen: browse, add Rice 5kg to cart, checkout | screen recording |
| 14–18 s | phone screen: the order opens in WhatsApp | screen recording |
| 18–23 s | b-roll: hands packing groceries into a bag | AI prompt A2 |
| 23–30 s | end card: "Try it free: ecommerce.syahmilab.my" | design (Grid style) |

- **A1:** `Vertical 9:16 video, slow dolly-in on a colourful West African market stall in early morning light, sacks of rice and onions, baskets of tomatoes and mangoes, soft natural light, shallow depth of field, calm, documentary style, no readable signs, no brand logos, no faces in close-up, 5 seconds`
- **A2:** `Vertical 9:16 video, close-up of hands packing groceries into a plain woven shopping bag on a wooden counter: a bag of rice, tomatoes, a bottle of cooking oil with no label, warm daylight, documentary style, no text, no logos, 5 seconds`

### Video B: "Manage it from your phone" (for shop owners, 30–40 s)

- **Screen recordings:**
  1. the admin dashboard;
  2. adding a product with a photo;
  3. confirming an order (stock goes down);
  4. setting the status to shipped with tracking;
  5. the buyer's Track Order page.
- **B-roll B1:** `Vertical 9:16 video, a small grocery shop counter in The Gambia, a shopkeeper seen from behind arranging tins and bottles on wooden shelves, warm afternoon light through the door, documentary style, no readable labels, no faces, 6 seconds`
- **B-roll B2:** `Vertical 9:16 video, a delivery rider on a motorbike seen from behind riding down a sandy street lined with trees at golden hour, a plain box strapped to the back, documentary style, no logos, no number plates readable, 5 seconds`

### Video C: Product loop for the shop (optional, 6–8 s)

`Vertical 9:16 video, slow 360° turntable rotation of [product] on a plain warm off-white surface, soft even studio daylight, gentle shadow, no text, no logos, no labels, seamless loop`

Use it for Status posts only. The product page has no video slot.

## Before you upload

- [ ] No readable brand, label or watermark in any image.
- [ ] Every product photo is square, on the same off-white ground, with the same light.
- [ ] No face presented as a customer.
- [ ] Screenshots are real, from the current demo.
- [ ] The OG image shows correctly in a real WhatsApp chat (deploy checklist, step 4).
