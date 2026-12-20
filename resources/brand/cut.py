# Removes the logo's black background: near-black regions become transparent, the white outline's
# anti-aliased fringe is un-premultiplied (alpha = brightness, colour = white) so no black halo shows.
import sys, numpy as np
from PIL import Image
from scipy import ndimage
src, outdir = sys.argv[1], sys.argv[2]
im = np.asarray(Image.open(src).convert('RGB')).astype(np.float64)
mx = im.max(axis=2)
sat0 = mx - im.min(axis=2)
bg = mx <= 12
lab, n = ndimage.label(bg)
sizes = ndimage.sum(bg, lab, range(1, n + 1))
bgmask = np.isin(lab, [i + 1 for i, s in enumerate(sizes) if s >= 1])
alpha = np.where(bgmask, 0.0, 255.0)
# fringe: 2px band next to the background, low-saturation pixels (white outline fading to black)
near = ndimage.binary_dilation(bgmask, iterations=3) & ~bgmask
sat = mx - im.min(axis=2)
fr = near & (sat < 40)
# the rings' crossing gaps are thin grey lines: above the wordmark, every near-neutral dark pixel joins the fringe
ys = np.arange(im.shape[0])[:, None] < 365
fr |= ys & (mx < 150) & (sat < 20) & ~bgmask
alpha[fr] = mx[fr]
rgb = im.copy()
rgb[fr] = 255.0
out = np.dstack([rgb, alpha]).clip(0, 255).astype(np.uint8)
full = Image.fromarray(out, 'RGBA')
bbox = full.getbbox()
logo = full.crop(bbox)
logo.save(f'{outdir}/gamaworks-logo.png', optimize=True)
# rings only: everything above the wordmark (the first fully transparent row band above the text)
a = np.asarray(full)[:, :, 3]
rows = a.max(axis=1) > 0
y = 370
while y > 0 and rows[y]: y -= 1
rings = full.crop((0, 0, 512, y)).crop(full.crop((0, 0, 512, y)).getbbox())
w, h = rings.size; side = max(w, h)
sq = Image.new('RGBA', (side, side), (0, 0, 0, 0)); sq.paste(rings, ((side - w) // 2, (side - h) // 2))
sq.resize((512, 512), Image.LANCZOS).save(f'{outdir}/gamaworks-mark-512.png', optimize=True)
sq.resize((256, 256), Image.LANCZOS).save(f'{outdir}/gamaworks-mark.png', optimize=True)
# palette: average of a 9x9 patch in each ring's band
def patch(x, y): return tuple(int(v) for v in im[y - 4:y + 5, x - 4:x + 5].reshape(-1, 3).mean(axis=0))
print('blue', '#%02X%02X%02X' % patch(140, 180), 'orange', '#%02X%02X%02X' % patch(205, 235), 'cut at y', y, 'logo', logo.size)
# favicons and apple touch icon (white rounded square)
sq.resize((180 - 36, 180 - 36), Image.LANCZOS)
touch = Image.new('RGBA', (180, 180), (0, 0, 0, 0))
from PIL import ImageDraw
ImageDraw.Draw(touch).rounded_rectangle((0, 0, 179, 179), 36, fill=(255, 255, 255, 255))
touch.alpha_composite(sq.resize((144, 144), Image.LANCZOS), (18, 18))
touch.convert('RGB').save(f'{outdir}/apple-touch-icon.png', optimize=True)
sq.save(f'{outdir}/favicon.ico', sizes=[(16, 16), (32, 32)])
