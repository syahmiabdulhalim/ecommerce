<script setup>
import Icon from '../Icon.vue';
import { ref, watch, onMounted, computed } from 'vue';
import { cart, count, setQty, remove, setZone, setSeenPrice, fetchQuote, t } from './cart.js';
import { online } from '../online.js';

const props = defineProps({ zones: Array, homeUrl: String, checkoutUrl: String });

const quote = ref(null);
const failed = ref(false);
const updating = ref(false); // a newer quote is on its way: the totals dim, the lines stay
let timer;
let seq = 0;

async function refresh() {
    if (!cart.lines.length) { quote.value = null; return; }
    const mine = ++seq;
    failed.value = false;
    updating.value = true;
    try {
        const q = await fetchQuote();
        if (mine !== seq) return;
        // Server clamps to stock: keep the stored cart in step.
        q.lines.forEach((l) => { if (l.available) { const c = cart.lines.find((x) => x.variant_id === l.variant_id); if (c && c.qty !== l.qty) setQty(l.variant_id, l.qty); } });
        quote.value = q;
    } catch {
        if (mine === seq) failed.value = true;
    } finally {
        if (mine === seq) updating.value = false;
    }
}
// Debounced so tapping + a few times sends one request.
watch(() => [JSON.stringify(cart.lines), cart.zone], () => { clearTimeout(timer); timer = setTimeout(refresh, 250); });
onMounted(refresh);

const empty = computed(() => count.value === 0);
const lineOf = (l) => cart.lines.find((x) => x.variant_id === l.variant_id);
const progress = (remaining, total) => Math.min(100, Math.round(((total - remaining) / total) * 100));
const minTotal = computed(() => quote.value && quote.value.min_order_remaining_minor + quote.value.subtotal_minor);
const freeTotal = computed(() => quote.value && quote.value.free_delivery_remaining_minor !== null && quote.value.free_delivery_remaining_minor + quote.value.subtotal_minor);
</script>

<template>
    <div v-if="empty" class="empty">
        <span class="empty__icon"><Icon name="cart" /></span>
        <h2>{{ t('empty_title') }}</h2>
        <p class="lead text-muted">{{ t('empty_hint') }}</p>
        <a :href="homeUrl" class="btn justify-self-start">{{ t('continue') }}</a>
    </div>

    <div v-else-if="failed" class="notice notice-error" role="alert">
        <p>{{ t('load_error') }}</p>
        <button type="button" class="btn mt-3" @click="refresh">{{ t('retry') }}</button>
    </div>

    <div v-else-if="!quote" class="grid gap-3" role="status" :aria-label="t('loading')">
        <div v-for="n in Math.min(cart.lines.length, 3)" :key="n" class="skeleton h-20"></div>
    </div>

    <div v-else class="two-col" :aria-busy="updating || undefined">
        <ul class="line-items">
            <li v-for="l in quote.lines" :key="l.variant_id">
                <img v-if="l.image_sm" :src="l.image_sm" alt="" width="80" height="80" class="h-20 w-20 shrink-0 bg-paper-2 object-cover">
                <div class="min-w-0 flex-1">
                    <p class="font-medium">{{ l.product_name }}</p>
                    <p v-if="l.variant_name && l.variant_name !== 'Default'" class="meta">{{ l.variant_name }}</p>
                    <template v-if="l.available">
                        <p class="meta">{{ t('each', { price: l.unit_price_text }) }}</p>
                        <p v-if="l.price_changed" class="notice mt-2 text-sm">
                            {{ t('price_changed') }}
                            <button type="button" class="link" @click="setSeenPrice(l.variant_id, l.unit_price_minor)">{{ t('accept_price') }}</button>
                        </p>
                        <p v-if="l.unavailable_reason" class="notice mt-2 text-sm">{{ l.unavailable_reason }}</p>
                        <div class="stepper mt-2">
                            <button type="button" :aria-label="t('decrease', { name: l.product_name })" :title="t('decrease', { name: l.product_name })" @click="setQty(l.variant_id, lineOf(l).qty - 1)"><Icon name="minus" /></button>
                            <span class="w-8 text-center font-medium tabular-nums" aria-live="polite">{{ lineOf(l)?.qty }}</span>
                            <button type="button" :disabled="lineOf(l)?.qty >= l.max_qty" :aria-label="t('increase', { name: l.product_name })" :title="t('increase', { name: l.product_name })" @click="setQty(l.variant_id, lineOf(l).qty + 1)"><Icon name="plus" /></button>
                        </div>
                    </template>
                    <p v-else class="error font-medium">{{ l.unavailable_reason }}</p>
                </div>
                <div class="flex flex-col items-end justify-between">
                    <span v-if="l.available" class="price text-xl">{{ l.line_total_text }}</span>
                    <button type="button" class="link icon-btn" :aria-label="t('remove_label', { name: l.product_name || '' })" :title="t('remove')" @click="remove(l.variant_id)"><Icon name="delete" /></button>
                </div>
            </li>
        </ul>

        <aside class="grid gap-6 cart-sum" :class="{ 'is-updating': updating }">
        <p v-if="!online" class="notice text-sm" role="status">{{ t('offline') }}</p>
        <div v-if="quote.min_order_remaining_minor > 0 || quote.free_delivery_remaining_minor !== null" class="well grid gap-3 text-sm">
            <div v-if="quote.min_order_remaining_minor > 0" id="cart-min">
                <p>{{ t('min_order_remaining', { amount: quote.min_order_remaining_text }) }}</p>
                <div class="meter"><div :style="{ width: progress(quote.min_order_remaining_minor, minTotal) + '%' }"></div></div>
            </div>
            <div v-if="quote.free_delivery_remaining_minor !== null">
                <p>{{ quote.free_delivery_remaining_minor > 0 ? t('free_delivery_remaining', { amount: quote.free_delivery_remaining_text }) : t('free_delivery_reached') }}</p>
                <div class="meter"><div :style="{ width: progress(quote.free_delivery_remaining_minor, freeTotal) + '%' }"></div></div>
            </div>
        </div>

        <label v-if="zones.length" class="block">
            <span class="field-label">{{ t('area') }}</span>
            <select class="input" :value="cart.zone ?? ''" @change="setZone($event.target.value ? Number($event.target.value) : null)">
                <option value="">{{ t('area_placeholder') }}</option>
                <option v-for="z in zones" :key="z.id" :value="z.id">{{ z.name }}</option>
            </select>
        </label>

        <dl class="sum">
            <div><dt>{{ t('subtotal') }}</dt><dd>{{ quote.subtotal_text }}</dd></div>
            <div><dt>{{ t('delivery') }}</dt><dd>{{ quote.shipping_text }}</dd></div>
            <p v-if="quote.shipping?.eta_text" class="meta text-right">{{ quote.shipping.eta_text }}</p>
            <div class="sum__total"><dt>{{ t('total') }}</dt><dd>{{ quote.total_text }}</dd></div>
        </dl>

        <a :href="quote.can_checkout && online && checkoutUrl ? checkoutUrl : null" :aria-disabled="!quote.can_checkout || !online" :aria-describedby="quote.min_order_remaining_minor > 0 ? 'cart-min' : undefined" class="btn btn-wide">{{ t('checkout') }}</a>
        <a :href="homeUrl" class="link justify-self-start">{{ t('continue') }}</a>
        </aside>
    </div>
</template>
