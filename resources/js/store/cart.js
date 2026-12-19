import { reactive, computed } from 'vue';

const body = document.body.dataset;
const KEY = body.cartKey;
const i18n = JSON.parse(body.i18n || '{}');

/** Translate a server-provided cart string; :name placeholders are replaced. */
export const t = (k, params = {}) => Object.entries(params).reduce((s, [a, b]) => s.replace(`:${a}`, b), i18n[k] ?? k);

function load() {
    try {
        const d = JSON.parse(localStorage.getItem(KEY));
        if (Array.isArray(d?.lines)) return { lines: d.lines.filter((l) => Number.isInteger(l.variant_id) && l.qty > 0), zone: d.zone ?? null };
    } catch {}
    return { lines: [], zone: null };
}

export const cart = reactive(load());
export const count = computed(() => cart.lines.reduce((n, l) => n + l.qty, 0));

const save = () => { try { localStorage.setItem(KEY, JSON.stringify({ lines: cart.lines, zone: cart.zone })); } catch {} };
const find = (id) => cart.lines.find((l) => l.variant_id === id);

export function add(variantId, priceMinor = null, qty = 1) {
    const l = find(variantId);
    if (l) l.qty = Math.min(99, l.qty + qty);
    else cart.lines.push({ variant_id: variantId, qty, seen_unit_price_minor: priceMinor });
    save();
}
export function setQty(variantId, qty) {
    const l = find(variantId);
    if (!l) return;
    if (qty < 1) return remove(variantId);
    l.qty = Math.min(99, qty);
    save();
}
export function remove(variantId) {
    cart.lines = cart.lines.filter((l) => l.variant_id !== variantId);
    save();
}
export function setSeenPrice(variantId, minor) {
    const l = find(variantId);
    if (l) { l.seen_unit_price_minor = minor; save(); }
}
export function setZone(id) { cart.zone = id; save(); }

// Another tab changed the cart: re-read so the badge stays right.
addEventListener('storage', (e) => { if (e.key === KEY) Object.assign(cart, load()); });

/** POSTs the cart; throws on network or non-2xx so callers can show a retry. */
export async function fetchQuote() {
    const r = await fetch(body.quoteUrl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json', Accept: 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
        },
        body: JSON.stringify({ lines: cart.lines, zone_id: cart.zone }),
    });
    // Expired session: reload for a fresh CSRF token instead of looping on Retry.
    if (r.status === 419) { location.reload(); return new Promise(() => {}); }
    if (!r.ok) throw new Error(r.status);
    return r.json();
}
