// Live hints for Settings › Theme. The formulas mirror App\Support\Theme and App\Support\Contrast (WCAG 2 relative
// luminance; ratio = (lighter + 0.05) / (darker + 0.05)); the server re-checks on save and stays the source of truth.

export const TEXT = { white: '#FFFFFF', black: '#000000' };

/** '2e7d32', '#2E7D32', '#2e7' -> '#2E7D32'; anything else -> null. */
export function normHex(v) {
    const m = String(v ?? '').trim().match(/^#?([0-9a-f]{3}|[0-9a-f]{6})$/i);
    if (!m) return null;
    const h = m[1].length === 3 ? [...m[1]].map((c) => c + c).join('') : m[1];
    return '#' + h.toUpperCase();
}

const lum = (hex) => {
    const [r, g, b] = [1, 3, 5].map((i) => parseInt(hex.slice(i, i + 2), 16) / 255).map((v) => (v <= 0.03928 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4));
    return 0.2126 * r + 0.7152 * g + 0.0722 * b;
};

export function ratio(a, b) {
    const [x, y] = [lum(a), lum(b)];
    return (Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05);
}

// Ties go to white, as Theme::textFor does.
export const bestText = (hex) => (ratio(hex, TEXT.white) >= ratio(hex, TEXT.black) ? 'white' : 'black');

// Floor to one decimal, as the server's message does, so 4.49 never shows as "4.5" next to a failure.
export const shown = (r) => (Math.floor(r * 10) / 10).toFixed(1);

function hsl(hex) {
    const [r, g, b] = [1, 3, 5].map((i) => parseInt(hex.slice(i, i + 2), 16) / 255);
    const max = Math.max(r, g, b), min = Math.min(r, g, b), l = (max + min) / 2, d = max - min;
    if (!d) return [0, 0, l];
    const s = d / (1 - Math.abs(2 * l - 1));
    const h = max === r ? ((g - b) / d) % 6 : max === g ? (b - r) / d + 2 : (r - g) / d + 4;
    return [(h * 60 + 360) % 360, s, l];
}

function toHex(h, s, l) {
    const c = (1 - Math.abs(2 * l - 1)) * s, x = c * (1 - Math.abs(((h / 60) % 2) - 1)), m = l - c / 2;
    const [r, g, b] = h < 60 ? [c, x, 0] : h < 120 ? [x, c, 0] : h < 180 ? [0, c, x] : h < 240 ? [0, x, c] : h < 300 ? [x, 0, c] : [c, 0, x];
    return '#' + [r, g, b].map((v) => Math.round((v + m) * 255).toString(16).padStart(2, '0')).join('').toUpperCase();
}

/** The nearest colour with the same hue and saturation, lighter or darker in 1% steps, that reaches min against `against`. */
export function fix(hex, against, min) {
    const [h, s, l] = hsl(hex);
    for (let step = 0.01; step <= 1; step += 0.01) {
        for (const nl of [l - step, l + step]) {
            if (nl < 0 || nl > 1) continue;
            const out = toHex(h, s, nl);
            if (ratio(out, against) >= min) return out;
        }
    }
    return against === TEXT.white ? TEXT.black : TEXT.white;
}
