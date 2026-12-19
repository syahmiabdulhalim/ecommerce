import '../../css/app.css';
import { createApp } from 'vue';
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
