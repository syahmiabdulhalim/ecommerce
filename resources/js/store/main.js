import '../../css/app.css';
import { createApp, watch } from 'vue';
import { online } from '../online.js';
import { t } from './cart.js';
import icons from '../../icons.json';
import CartBadge from './CartBadge.vue';
import Checkout from './Checkout.vue';
import CartPage from './CartPage.vue';
import QuickAdd from './QuickAdd.vue';
import VariantPicker from './VariantPicker.vue';

const islands = {
    'cart-badge': [CartBadge],
    'quick-add': [QuickAdd],
    'variant-picker': [VariantPicker],
    checkout: [Checkout, (d) => ({ zones: JSON.parse(d.zones), methods: JSON.parse(d.methods), placeUrl: d.placeUrl, i18n: JSON.parse(d.i18n), cartUrl: d.cartUrl, homeUrl: d.homeUrl })],
    'cart-page': [CartPage, (d) => ({ zones: JSON.parse(d.zones), homeUrl: d.homeUrl, checkoutUrl: d.checkoutUrl })],
};

document.querySelectorAll('[data-island]').forEach((el) => {
    const [component, props] = islands[el.dataset.island] ?? [];
    if (component) createApp(component, props?.(el.dataset)).mount(el);
});

// Loading: a submitted form's button shows a spinner (and its data-busy-label) and cannot be sent twice.
// Vue islands handle their own forms (they prevent the default), so only plain Blade forms get here.
document.addEventListener('submit', (e) => {
    const b = e.submitter;
    if (e.defaultPrevented || !b) return;
    // after the submit, so the button's own name/value still goes with the form
    setTimeout(() => {
        b.disabled = true;
        b.setAttribute('aria-busy', 'true');
        if (b.dataset.busyLabel) b.textContent = b.dataset.busyLabel;
        b.insertAdjacentHTML('afterbegin', '<span class="spinner" aria-hidden="true"></span>');
    });
});
// back/forward cache: a page shown again must not keep a busy button
addEventListener('pageshow', (e) => e.persisted && document.querySelectorAll('[aria-busy="true"]').forEach((b) => { b.disabled = false; b.removeAttribute('aria-busy'); b.querySelector('.spinner')?.remove(); }));

// Offline: a bar at the top, submit buttons off (the bar is their reason); back online, a short toast.
const bar = Object.assign(document.createElement('p'), { className: 'offline-bar', hidden: true, id: 'offline-bar', textContent: t('offline') });
bar.setAttribute('role', 'status');
document.body.prepend(bar);
watch(online, (up) => {
    bar.hidden = up;
    document.querySelectorAll('form :is(button:not([type]), [type="submit"])').forEach((b) => {
        if (!up && !b.disabled) { b.disabled = true; b.dataset.offline = '1'; b.setAttribute('aria-describedby', 'offline-bar'); }
        if (up && b.dataset.offline) { b.disabled = false; delete b.dataset.offline; b.removeAttribute('aria-describedby'); }
    });
    if (!up) return;
    const toast = Object.assign(document.createElement('p'), { className: 'toast', textContent: t('back_online') });
    toast.setAttribute('role', 'status');
    document.body.append(toast);
    setTimeout(() => toast.remove(), 4000);
}, { immediate: !navigator.onLine });

// Home's Popular row moves on by one card every AUTO_MS; never under reduced motion (the pause button then stays hidden).
const AUTO_MS = 7000;

// Product rows that scroll sideways: arrow buttons (a screen at a time, off at either end) and arrow keys (a card at a time).
const smooth = matchMedia('(prefers-reduced-motion: no-preference)').matches ? 'smooth' : 'auto';
document.querySelectorAll('[data-rail]').forEach((c) => {
    const row = c.querySelector('.shelf');
    const nav = c.querySelector('[data-rail-nav]');
    const [prev, next] = nav.querySelectorAll('button');
    const card = () => (row.querySelector('.card')?.offsetWidth ?? 200) + parseFloat(getComputedStyle(row).columnGap || 0);
    const page = () => Math.max(1, Math.floor((row.clientWidth - 2 * parseFloat(getComputedStyle(row).paddingLeft)) / card())) * card();
    const ends = () => {
        nav.hidden = row.scrollWidth <= row.clientWidth + 1;
        prev.disabled = row.scrollLeft <= 1;
        next.disabled = row.scrollLeft + row.clientWidth >= row.scrollWidth - 1;
    };
    prev.addEventListener('click', () => row.scrollBy({ left: -page(), behavior: smooth }));
    next.addEventListener('click', () => row.scrollBy({ left: page(), behavior: smooth }));
    row.addEventListener('keydown', (e) => {
        if (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight') return;
        e.preventDefault();
        row.scrollBy({ left: (e.key === 'ArrowRight' ? 1 : -1) * card(), behavior: smooth });
    });
    row.addEventListener('scroll', ends, { passive: true });
    addEventListener('resize', ends);
    ends();
    if (c.dataset.autoplay !== undefined && smooth === 'smooth') autoplay(c, row, card);
});

// Pauses while hovered, focused inside, touched or scrolled by hand (then waits a full AUTO_MS), off screen, in a
// hidden tab, or stopped with the button. At the end it scrolls back to the start; no cloned cards.
function autoplay(c, row, card) {
    const btn = c.querySelector('[data-rail-pause]');
    let stopped = false, hover = false, visible = false, timer;
    const paused = () => stopped || hover || row.contains(document.activeElement) || document.hidden || !visible;
    const advance = () => {
        const atEnd = row.scrollLeft + row.clientWidth >= row.scrollWidth - 1;
        atEnd ? row.scrollTo({ left: 0, behavior: 'smooth' }) : row.scrollBy({ left: card(), behavior: 'smooth' });
    };
    const schedule = () => { clearTimeout(timer); timer = setTimeout(() => { if (!paused()) advance(); schedule(); }, AUTO_MS); };
    btn.hidden = false;
    btn.addEventListener('click', () => {
        stopped = !stopped;
        btn.setAttribute('aria-pressed', String(stopped));
        btn.querySelector('path').setAttribute('d', stopped ? icons.play : icons.pause);
        schedule();
    });
    row.addEventListener('mouseenter', () => (hover = true));
    row.addEventListener('mouseleave', () => { hover = false; schedule(); });
    ['pointerdown', 'touchstart', 'wheel', 'keydown', 'focusout'].forEach((ev) => row.addEventListener(ev, schedule, { passive: true }));
    c.querySelectorAll('[data-rail-nav] button').forEach((b) => b.addEventListener('click', schedule));
    document.addEventListener('visibilitychange', schedule);
    new IntersectionObserver(([e]) => { visible = e.isIntersecting; schedule(); }).observe(row);
}

// Motion. Hidden start states are set here, never in the markup, so with JS off (or reduced motion) the page stays whole.
if (matchMedia('(prefers-reduced-motion: no-preference)').matches) {
    // pictures still loading fade in once they arrive
    document.querySelectorAll('.card__media img, .cat-index__img, .hero__photo, .product__media img').forEach((img) => {
        if (img.complete) return;
        img.classList.add('is-loading');
        const done = () => img.classList.replace('is-loading', 'is-loaded');
        img.addEventListener('load', done, { once: true });
        img.addEventListener('error', done, { once: true });
    });
    // sections below the first screen rise once as they come into view
    if ('IntersectionObserver' in window) {
        const io = new IntersectionObserver((entries) => entries.forEach((e) => {
            if (!e.isIntersecting) return;
            e.target.classList.add('is-in');
            io.unobserve(e.target);
        }), { rootMargin: '0px 0px -10% 0px' });
        document.querySelectorAll('main .sect, main .band').forEach((el) => {
            if (el.getBoundingClientRect().top < innerHeight) return;
            el.classList.add('reveal');
            io.observe(el);
        });
    }
}
