<script setup>
import { ref, reactive, computed, onMounted, watch } from 'vue';
import { cart, fetchQuote, setSeenPrice, setZone } from './cart.js';

const props = defineProps({ zones: Array, methods: Array, placeUrl: String, i18n: Object, cartUrl: String, homeUrl: String });
const t = (k) => props.i18n[k] ?? k;

const quote = ref(null);
const loadFailed = ref(false);
const step = ref('form'); // 'form' | 'confirm'
const busy = ref(false);
const networkError = ref(false);
const errors = ref({});
const keyOf = () => crypto.randomUUID?.() ?? `${Date.now()}-${Math.random().toString(16).slice(2)}`;
let idempotencyKey = keyOf(); // kept across retries so a lost response cannot create a second order

const f = reactive({
    buyer_name: '', buyer_phone: '', buyer_email: '', address: '', landmark: '', plus_code: '', notes: '',
    giftOn: false, r_name: '', r_phone: '', r_area: '', r_landmark: '', r_plus_code: '',
    payment_method_key: props.methods[0]?.key ?? '',
});

// Accepting records the prices now shown as the seen ones, so a later change is flagged again.
async function acceptPrices() {
    quote.value.lines.forEach((l) => setSeenPrice(l.variant_id, l.unit_price_minor));
    errors.value = {};
    await refresh();
}

async function refresh() {
    loadFailed.value = false;
    if (!cart.lines.length) return;
    try { quote.value = await fetchQuote(); } catch { loadFailed.value = true; }
}
onMounted(refresh);
watch(() => cart.zone, refresh);

const zone = computed(() => props.zones.find((z) => z.id === cart.zone));
const isDelivery = computed(() => zone.value?.type !== 'pickup');
const method = computed(() => props.methods.find((m) => m.key === f.payment_method_key));
const err = (k) => errors.value[k]?.[0];
const blocked = computed(() => !quote.value || !quote.value.can_checkout);

function body() {
    return {
        lines: cart.lines, zone_id: cart.zone, idempotency_key: idempotencyKey,
        buyer_name: f.buyer_name, buyer_phone: f.buyer_phone, buyer_email: f.buyer_email || null,
        address: isDelivery.value ? f.address : null, landmark: f.landmark || null, plus_code: f.plus_code || null, notes: f.notes || null,
        recipient: f.giftOn ? { name: f.r_name, phone: f.r_phone, area: f.r_area, landmark: f.r_landmark || null, plus_code: f.r_plus_code || null } : null,
        payment_method_key: f.payment_method_key,
    };
}

function review() {
    errors.value = {};
    if (!cart.zone) { errors.value = { zone_id: [t('area_placeholder')] }; return; }
    step.value = 'confirm';
    scrollTo(0, 0);
}

async function submit() {
    if (busy.value) return;
    busy.value = true;
    networkError.value = false;
    let r;
    try {
        r = await fetch(props.placeUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
            body: JSON.stringify(body()),
        });
    } catch {
        networkError.value = true; busy.value = false; return;
    }
    if (r.status === 419) { location.reload(); return; } // stale CSRF token
    if (r.status === 422) {
        const d = await r.json();
        errors.value = d.errors ?? {};
        if (d.quote) quote.value = d.quote;
        step.value = 'form'; busy.value = false;
        return;
    }
    if (!r.ok) { networkError.value = true; busy.value = false; return; }
    const d = await r.json();
    try { localStorage.removeItem(document.body.dataset.cartKey); } catch {}
    location.href = d.redirect_url; // busy stays true while the browser navigates
}

const input = 'mt-1 w-full rounded border px-3 py-2';
const cls = (k) => `${input} ${err(k) ? 'border-red-600' : 'border-neutral-300'}`;
</script>

<template>
    <div v-if="!cart.lines.length" class="py-10 text-center">
        <p>{{ t('empty_cart') }}</p>
        <a :href="homeUrl" class="mt-4 inline-block rounded bg-brand px-5 py-3 font-medium text-on-brand">{{ t('continue') }}</a>
    </div>

    <div v-else-if="loadFailed" class="rounded border border-red-300 bg-red-50 p-4" role="alert">
        <p>{{ t('network_error') }}</p>
        <button type="button" class="mt-2 rounded bg-brand px-4 py-2 text-on-brand" @click="refresh">{{ t('retry') }}</button>
    </div>

    <div v-else-if="!quote" class="h-40 animate-pulse rounded bg-neutral-200" role="status" :aria-label="t('loading')"></div>

    <div v-else class="md:grid md:grid-cols-[1fr_20rem] md:gap-6">
        <div class="space-y-4">
            <div v-if="err('lines') || quote.has_price_changes" class="rounded border border-amber-400 bg-amber-50 p-3" role="alert">
                <p>{{ quote.has_price_changes ? t('price_changed_notice') : (quote.can_checkout ? err('lines') : t('unavailable_notice')) }}</p>
                <button v-if="quote.has_price_changes" type="button" class="mt-2 rounded bg-brand px-3 py-2 text-on-brand" @click="acceptPrices">{{ t('accept_changes') }}</button>
                <a v-else :href="cartUrl" class="mt-2 inline-block underline">{{ t('back_to_cart') }}</a>
            </div>
            <div v-else-if="!quote.can_checkout" class="rounded border border-amber-400 bg-amber-50 p-3" role="alert">
                <p>{{ t('unavailable_notice') }}</p>
                <a :href="cartUrl" class="mt-2 inline-block underline">{{ t('back_to_cart') }}</a>
            </div>

            <form v-show="step === 'form'" class="space-y-4" novalidate @submit.prevent="review">
                <fieldset class="space-y-3">
                    <legend class="text-lg font-bold">{{ t('your_details') }}</legend>
                    <label class="block"><span class="font-medium">{{ t('buyer_name') }}</span>
                        <input v-model="f.buyer_name" :class="cls('buyer_name')" autocomplete="name" required :aria-invalid="!!err('buyer_name')">
                        <span v-if="err('buyer_name')" class="text-sm text-red-700" role="alert">{{ err('buyer_name') }}</span></label>
                    <label class="block"><span class="font-medium">{{ t('buyer_phone') }}</span>
                        <input v-model="f.buyer_phone" type="tel" inputmode="tel" :class="cls('buyer_phone')" autocomplete="tel" required :aria-invalid="!!err('buyer_phone')">
                        <span class="block text-sm text-neutral-600">{{ t('buyer_phone_hint') }}</span>
                        <span v-if="err('buyer_phone')" class="text-sm text-red-700" role="alert">{{ err('buyer_phone') }}</span></label>
                    <label class="block"><span class="font-medium">{{ t('buyer_email') }}</span>
                        <input v-model="f.buyer_email" type="email" :class="cls('buyer_email')" autocomplete="email">
                        <span v-if="err('buyer_email')" class="text-sm text-red-700" role="alert">{{ err('buyer_email') }}</span></label>
                </fieldset>

                <fieldset class="space-y-3">
                    <legend class="text-lg font-bold">{{ t('area') }}</legend>
                    <label class="block"><span class="font-medium">{{ t('area') }}</span>
                        <select :class="cls('zone_id')" :value="cart.zone ?? ''" required @change="setZone($event.target.value ? Number($event.target.value) : null)">
                            <option value="">{{ t('area_placeholder') }}</option>
                            <option v-for="z in zones" :key="z.id" :value="z.id">{{ z.name }}</option>
                        </select>
                        <span v-if="err('zone_id')" class="text-sm text-red-700" role="alert">{{ err('zone_id') }}</span></label>
                    <label v-if="isDelivery" class="block"><span class="font-medium">{{ t('address') }}</span>
                        <input v-model="f.address" :class="cls('address')" autocomplete="street-address" :aria-invalid="!!err('address')">
                        <span v-if="err('address')" class="text-sm text-red-700" role="alert">{{ err('address') }}</span></label>
                    <label class="block"><span class="font-medium">{{ t('landmark') }}</span>
                        <input v-model="f.landmark" :class="cls('landmark')">
                        <span class="block text-sm text-neutral-600">{{ t('landmark_hint') }}</span></label>
                    <label class="block"><span class="font-medium">{{ t('plus_code') }}</span>
                        <input v-model="f.plus_code" :class="cls('plus_code')"></label>
                    <label class="block"><span class="font-medium">{{ t('notes') }}</span>
                        <textarea v-model="f.notes" rows="2" :class="cls('notes')"></textarea></label>
                </fieldset>

                <fieldset class="space-y-3">
                    <label class="flex items-center gap-2"><input v-model="f.giftOn" type="checkbox" class="h-5 w-5"> <span class="font-medium">{{ t('recipient_toggle') }}</span></label>
                    <template v-if="f.giftOn">
                        <label class="block"><span class="font-medium">{{ t('recipient_name') }}</span>
                            <input v-model="f.r_name" :class="cls('recipient.name')"><span v-if="err('recipient.name')" class="text-sm text-red-700" role="alert">{{ err('recipient.name') }}</span></label>
                        <label class="block"><span class="font-medium">{{ t('recipient_phone') }}</span>
                            <input v-model="f.r_phone" type="tel" inputmode="tel" :class="cls('recipient.phone')"><span v-if="err('recipient.phone')" class="text-sm text-red-700" role="alert">{{ err('recipient.phone') }}</span></label>
                        <label class="block"><span class="font-medium">{{ t('recipient_area') }}</span>
                            <input v-model="f.r_area" :class="cls('recipient.area')"><span v-if="err('recipient.area')" class="text-sm text-red-700" role="alert">{{ err('recipient.area') }}</span></label>
                        <label class="block"><span class="font-medium">{{ t('landmark') }}</span><input v-model="f.r_landmark" :class="cls('recipient.landmark')"></label>
                        <label class="block"><span class="font-medium">{{ t('plus_code') }}</span><input v-model="f.r_plus_code" :class="cls('recipient.plus_code')"></label>
                    </template>
                </fieldset>

                <fieldset class="space-y-2">
                    <legend class="text-lg font-bold">{{ t('payment_method') }}</legend>
                    <label v-for="m in methods" :key="m.key" class="flex items-start gap-2 rounded border border-neutral-300 p-3">
                        <input v-model="f.payment_method_key" type="radio" name="payment" :value="m.key" class="mt-1 h-5 w-5">
                        <span><span class="font-medium">{{ m.label }}</span><span v-if="m.instructions" class="block text-sm text-neutral-600">{{ m.instructions }}</span></span>
                    </label>
                    <span v-if="err('payment_method_key')" class="text-sm text-red-700" role="alert">{{ err('payment_method_key') }}</span>
                </fieldset>

                <button type="submit" :disabled="blocked" class="block w-full rounded bg-brand px-4 py-3 text-lg font-medium text-on-brand disabled:bg-neutral-300">{{ t('review') }}</button>
            </form>

            <section v-if="step === 'confirm'" class="space-y-3 rounded border border-neutral-300 bg-white p-4" aria-labelledby="confirm-h">
                <h2 id="confirm-h" class="text-lg font-bold">{{ t('confirm_title') }}</h2>
                <dl class="space-y-1">
                    <div class="flex justify-between gap-4"><dt>{{ t('confirm_area') }}</dt><dd class="text-right">{{ zone?.name }}</dd></div>
                    <div class="flex justify-between gap-4"><dt>{{ t('confirm_payment') }}</dt><dd class="text-right">{{ method?.label }}</dd></div>
                    <div class="flex justify-between gap-4 text-lg font-bold"><dt>{{ t('confirm_total') }}</dt><dd>{{ quote.total_text }}</dd></div>
                </dl>
                <div v-if="networkError" class="rounded border border-red-300 bg-red-50 p-3" role="alert"><p>{{ t('network_error') }}</p></div>
                <button type="button" :disabled="busy" class="flex w-full items-center justify-center gap-2 rounded bg-brand px-4 py-3 text-lg font-medium text-on-brand disabled:opacity-60" @click="submit">
                    <span v-if="busy" class="inline-block h-5 w-5 animate-spin rounded-full border-2 border-white border-t-transparent" aria-hidden="true"></span>
                    {{ busy ? t('placing') : (networkError ? t('retry') : t('place_order')) }}
                </button>
                <button type="button" :disabled="busy" class="block w-full underline" @click="step = 'form'">{{ t('back') }}</button>
            </section>
        </div>

        <aside class="mt-4 md:sticky md:top-4 md:mt-0 md:self-start" aria-labelledby="sum-h">
            <div class="rounded border border-neutral-200 bg-white p-3">
                <h2 id="sum-h" class="font-bold">{{ t('summary') }}</h2>
                <ul class="mt-2 space-y-1 text-sm">
                    <li v-for="l in quote.lines" :key="l.variant_id" class="flex justify-between gap-2"><span>{{ l.qty }} x {{ l.product_name }}</span><span v-if="l.available">{{ l.line_total_text }}</span></li>
                </ul>
                <dl class="mt-2 space-y-1 border-t border-neutral-200 pt-2">
                    <div class="flex justify-between"><dt>{{ t('subtotal') }}</dt><dd>{{ quote.subtotal_text }}</dd></div>
                    <div class="flex justify-between gap-3"><dt>{{ t('delivery') }}</dt><dd class="text-right">{{ quote.shipping_text }}</dd></div>
                    <div class="flex justify-between text-lg font-bold"><dt>{{ t('total') }}</dt><dd>{{ quote.total_text }}</dd></div>
                </dl>
            </div>
        </aside>
    </div>
</template>
