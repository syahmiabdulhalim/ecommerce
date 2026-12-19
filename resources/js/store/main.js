import '../../css/app.css';
import { createApp } from 'vue';
import CartBadge from './CartBadge.vue';
import CartPage from './CartPage.vue';
import QuickAdd from './QuickAdd.vue';
import VariantPicker from './VariantPicker.vue';

const islands = {
    'cart-badge': [CartBadge],
    'quick-add': [QuickAdd],
    'variant-picker': [VariantPicker],
    'cart-page': [CartPage, (d) => ({ zones: JSON.parse(d.zones), homeUrl: d.homeUrl, checkoutUrl: d.checkoutUrl })],
};

document.querySelectorAll('[data-island]').forEach((el) => {
    const [component, props] = islands[el.dataset.island] ?? [];
    if (component) createApp(component, props?.(el.dataset)).mount(el);
});
