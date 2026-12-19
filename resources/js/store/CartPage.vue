<script setup>
import { ref, watch, onMounted, computed } from 'vue';
import { cart, count, setQty, remove, setZone, setSeenPrice, fetchQuote, t } from './cart.js';

const props = defineProps({ zones: Array, homeUrl: String, checkoutUrl: String });

const quote = ref(null);
const failed = ref(false);
let timer;
let seq = 0;

async function refresh() {
    if (!cart.lines.length) { quote.value = null; return; }
    const mine = ++seq;
    failed.value = false;
    try {
        const q = await fetchQuote();
        if (mine !== seq) return;
        // Server clamps to stock: keep the stored cart in step.
        q.lines.forEach((l) => { if (l.available) { const c = cart.lines.find((x) => x.variant_id === l.variant_id); if (c && c.qty !== l.qty) setQty(l.variant_id, l.qty); } });
        quote.value = q;
    } catch {
        if (mine === seq) failed.value = true;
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
    <div v-if="empty" class="py-10 text-center">
        <h2 class="text-xl font-bold">{{ t('empty_title') }}</h2>
        <p class="mt-1 text-neutral-600">{{ t('empty_hint') }}</p>
        <a :href="homeUrl" class="mt-4 inline-block rounded bg-brand px-5 py-3 font-medium text-on-brand">{{ t('continue') }}</a>
    </div>

    <div v-else-if="failed" class="rounded border border-red-300 bg-red-50 p-4" role="alert">
        <p>{{ t('load_error') }}</p>
        <button type="button" class="mt-2 rounded bg-brand px-4 py-2 text-on-brand" @click="refresh">{{ t('retry') }}</button>
    </div>

    <div v-else-if="!quote" class="space-y-3" role="status" :aria-label="t('loading')">
        <div v-for="n in Math.min(cart.lines.length, 3)" :key="n" class="h-20 animate-pulse rounded bg-neutral-200"></div>
    </div>

    <div v-else class="space-y-4">
        <ul class="divide-y divide-neutral-200 rounded border border-neutral-200 bg-white">
            <li v-for="l in quote.lines" :key="l.variant_id" class="flex gap-3 p-3">
                <img v-if="l.image_sm" :src="l.image_sm" alt="" width="80" height="80" class="h-20 w-20 rounded object-cover">
                <div class="min-w-0 flex-1">
                    <p class="font-medium">{{ l.product_name }}</p>
                    <p v-if="l.variant_name && l.variant_name !== 'Default'" class="text-sm text-neutral-600">{{ l.variant_name }}</p>
                    <template v-if="l.available">
                        <p class="text-sm text-neutral-600">{{ t('each', { price: l.unit_price_text }) }}</p>
                        <p v-if="l.price_changed" class="mt-1 text-sm text-amber-800">
                            {{ t('price_changed') }}
                            <button type="button" class="underline" @click="setSeenPrice(l.variant_id, l.unit_price_minor)">{{ t('accept_price') }}</button>
                        </p>
                        <p v-if="l.unavailable_reason" class="mt-1 text-sm text-amber-800">{{ l.unavailable_reason }}</p>
                        <div class="mt-2 flex items-center gap-2">
                            <button type="button" class="h-9 w-9 rounded border border-neutral-300" :aria-label="t('decrease', { name: l.product_name })" @click="setQty(l.variant_id, lineOf(l).qty - 1)">-</button>
                            <span class="w-6 text-center" aria-live="polite">{{ lineOf(l)?.qty }}</span>
                            <button type="button" class="h-9 w-9 rounded border border-neutral-300 disabled:opacity-40" :disabled="lineOf(l)?.qty >= l.max_qty" :aria-label="t('increase', { name: l.product_name })" @click="setQty(l.variant_id, lineOf(l).qty + 1)">+</button>
                        </div>
                    </template>
                    <p v-else class="mt-1 text-sm font-medium text-red-700">{{ l.unavailable_reason }}</p>
                </div>
                <div class="flex flex-col items-end justify-between">
                    <span v-if="l.available" class="font-semibold">{{ l.line_total_text }}</span>
                    <button type="button" class="text-sm text-neutral-600 underline" :aria-label="t('remove_label', { name: l.product_name || '' })" @click="remove(l.variant_id)">{{ t('remove') }}</button>
                </div>
            </li>
        </ul>

        <div v-if="quote.min_order_remaining_minor > 0" class="rounded bg-amber-50 p-3 text-sm">
            <p>{{ t('min_order_remaining', { amount: quote.min_order_remaining_text }) }}</p>
            <div class="mt-2 h-2 rounded bg-amber-200"><div class="h-2 rounded bg-amber-600" :style="{ width: progress(quote.min_order_remaining_minor, minTotal) + '%' }"></div></div>
        </div>
        <div v-if="quote.free_delivery_remaining_minor !== null" class="rounded bg-green-50 p-3 text-sm">
            <p>{{ quote.free_delivery_remaining_minor > 0 ? t('free_delivery_remaining', { amount: quote.free_delivery_remaining_text }) : t('free_delivery_reached') }}</p>
            <div class="mt-2 h-2 rounded bg-green-200"><div class="h-2 rounded bg-green-700" :style="{ width: progress(quote.free_delivery_remaining_minor, freeTotal) + '%' }"></div></div>
        </div>

        <label v-if="zones.length" class="block">
            <span class="font-medium">{{ t('area') }}</span>
            <select class="mt-1 w-full rounded border border-neutral-300 px-3 py-2" :value="cart.zone ?? ''" @change="setZone($event.target.value ? Number($event.target.value) : null)">
                <option value="">{{ t('area_placeholder') }}</option>
                <option v-for="z in zones" :key="z.id" :value="z.id">{{ z.name }}</option>
            </select>
        </label>

        <dl class="space-y-1 rounded border border-neutral-200 bg-white p-3">
            <div class="flex justify-between"><dt>{{ t('subtotal') }}</dt><dd>{{ quote.subtotal_text }}</dd></div>
            <div class="flex justify-between gap-4"><dt>{{ t('delivery') }}</dt><dd class="text-right">{{ quote.shipping_text }}</dd></div>
            <p v-if="quote.shipping?.eta_text" class="text-right text-sm text-neutral-600">{{ quote.shipping.eta_text }}</p>
            <div class="flex justify-between border-t border-neutral-200 pt-1 text-lg font-bold"><dt>{{ t('total') }}</dt><dd>{{ quote.total_text }}</dd></div>
        </dl>

        <a :href="quote.can_checkout && checkoutUrl ? checkoutUrl : null" :aria-disabled="!quote.can_checkout" class="block rounded bg-brand px-4 py-3 text-center text-lg font-medium text-on-brand aria-disabled:bg-neutral-300">{{ t('checkout') }}</a>
        <a :href="homeUrl" class="block text-center underline">{{ t('continue') }}</a>
    </div>
</template>
