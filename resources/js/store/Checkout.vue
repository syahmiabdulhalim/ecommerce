<script setup>
import Icon from '../Icon.vue';
import { ref, reactive, computed, onMounted, watch } from 'vue';
import { cart, fetchQuote, setSeenPrice, setZone, t as cartT } from './cart.js';
import { online } from '../online.js';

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
// Why checkout is blocked: a missing item, or the cart is still under the shop's minimum order.
const blockedNotice = computed(() => quote.value && !quote.value.lines.some(l => !l.available) && quote.value.min_order_remaining_minor > 0
    ? cartT('min_order_remaining', { amount: quote.value.min_order_remaining_text })
    : t('unavailable_notice'));
const blocked = computed(() => !quote.value || !quote.value.can_checkout || !online.value);
const errorList = computed(() => [...new Set(Object.values(errors.value).map((m) => m?.[0]).filter(Boolean))]);
// the summary's links move focus to the field whose error says the same thing
const focusError = (msg) => [...document.querySelectorAll('.error')].find((e) => e.textContent.trim() === msg)?.closest('label')?.querySelector('input, select, textarea')?.focus();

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

const input = 'input mt-1';
const cls = (k) => `${input} ${err(k) ? 'is-invalid' : ''}`;
</script>

<template>
    <div v-if="!cart.lines.length" class="empty">
        <p class="empty__title">{{ t('empty_cart') }}</p>
        <a :href="homeUrl" class="btn">{{ t('continue') }}</a>
    </div>

    <div v-else-if="loadFailed" class="notice notice-error" role="alert">
        <p>{{ t('network_error') }}</p>
        <button type="button" class="btn mt-3" @click="refresh">{{ t('retry') }}</button>
    </div>

    <div v-else-if="!quote" class="skeleton h-40" role="status" :aria-label="t('loading')"></div>

    <div v-else class="two-col">
        <div class="grid gap-10">
            <div v-if="err('lines') || quote.has_price_changes" class="notice" role="alert">
                <p>{{ quote.has_price_changes ? t('price_changed_notice') : (quote.can_checkout ? err('lines') : blockedNotice) }}</p>
                <button v-if="quote.has_price_changes" type="button" class="btn mt-3" @click="acceptPrices">{{ t('accept_changes') }}</button>
                <a v-else :href="cartUrl" class="link mt-2"><Icon name="chevron-left" />{{ t('back_to_cart') }}</a>
            </div>
            <div v-else-if="!quote.can_checkout" class="notice" role="alert">
                <p>{{ blockedNotice }}</p>
                <a :href="cartUrl" class="link mt-2"><Icon name="chevron-left" />{{ t('back_to_cart') }}</a>
            </div>

            <p v-if="!online" class="notice" role="status">{{ t('offline') }}</p>
            <div v-if="errorList.length" class="err-summary" role="alert">
                <p class="err-summary__title"><Icon name="alert" />{{ t('errors_title') }}</p>
                <ul><li v-for="m in errorList" :key="m"><a href="#" class="link" @click.prevent="focusError(m)">{{ m }}</a></li></ul>
            </div>
            <form v-show="step === 'form'" class="grid gap-12" novalidate @submit.prevent="review">
                <fieldset class="grid gap-5">
                    <legend class="text-2xl font-display font-bold mb-2">{{ t('your_details') }}</legend>
                    <label class="block"><span class="field-label">{{ t('buyer_name') }}</span>
                        <input v-model="f.buyer_name" :class="cls('buyer_name')" autocomplete="name" required :aria-invalid="!!err('buyer_name')">
                        <span v-if="err('buyer_name')" class="error" role="alert">{{ err('buyer_name') }}</span></label>
                    <label class="block"><span class="field-label">{{ t('buyer_phone') }}</span>
                        <input v-model="f.buyer_phone" type="tel" inputmode="tel" :class="cls('buyer_phone')" autocomplete="tel" required :aria-invalid="!!err('buyer_phone')">
                        <span class="hint">{{ t('buyer_phone_hint') }}</span>
                        <span v-if="err('buyer_phone')" class="error" role="alert">{{ err('buyer_phone') }}</span></label>
                    <label class="block"><span class="field-label">{{ t('buyer_email') }}</span>
                        <input v-model="f.buyer_email" type="email" :class="cls('buyer_email')" autocomplete="email">
                        <span v-if="err('buyer_email')" class="error" role="alert">{{ err('buyer_email') }}</span></label>
                </fieldset>

                <fieldset class="grid gap-5">
                    <legend class="text-2xl font-display font-bold mb-2">{{ t('area') }}</legend>
                    <label class="block"><span class="field-label">{{ t('area') }}</span>
                        <select :class="cls('zone_id')" :value="cart.zone ?? ''" required @change="setZone($event.target.value ? Number($event.target.value) : null)">
                            <option value="">{{ t('area_placeholder') }}</option>
                            <option v-for="z in zones" :key="z.id" :value="z.id">{{ z.name }}</option>
                        </select>
                        <span v-if="err('zone_id')" class="error" role="alert">{{ err('zone_id') }}</span></label>
                    <label v-if="isDelivery" class="block"><span class="field-label">{{ t('address') }}</span>
                        <input v-model="f.address" :class="cls('address')" autocomplete="street-address" :aria-invalid="!!err('address')">
                        <span v-if="err('address')" class="error" role="alert">{{ err('address') }}</span></label>
                    <label class="block"><span class="field-label">{{ t('landmark') }}</span>
                        <input v-model="f.landmark" :class="cls('landmark')">
                        <span class="hint">{{ t('landmark_hint') }}</span></label>
                    <label class="block"><span class="field-label">{{ t('plus_code') }}</span>
                        <input v-model="f.plus_code" :class="cls('plus_code')"></label>
                    <label class="block"><span class="field-label">{{ t('notes') }}</span>
                        <textarea v-model="f.notes" rows="2" :class="cls('notes')"></textarea></label>
                </fieldset>

                <fieldset class="grid gap-5">
                    <label class="flex min-h-11 items-center gap-3"><input v-model="f.giftOn" type="checkbox" class="check"> <span class="field-label">{{ t('recipient_toggle') }}</span></label>
                    <template v-if="f.giftOn">
                        <label class="block"><span class="field-label">{{ t('recipient_name') }}</span>
                            <input v-model="f.r_name" :class="cls('recipient.name')"><span v-if="err('recipient.name')" class="error" role="alert">{{ err('recipient.name') }}</span></label>
                        <label class="block"><span class="field-label">{{ t('recipient_phone') }}</span>
                            <input v-model="f.r_phone" type="tel" inputmode="tel" :class="cls('recipient.phone')"><span v-if="err('recipient.phone')" class="error" role="alert">{{ err('recipient.phone') }}</span></label>
                        <label class="block"><span class="field-label">{{ t('recipient_area') }}</span>
                            <input v-model="f.r_area" :class="cls('recipient.area')"><span v-if="err('recipient.area')" class="error" role="alert">{{ err('recipient.area') }}</span></label>
                        <label class="block"><span class="field-label">{{ t('landmark') }}</span><input v-model="f.r_landmark" :class="cls('recipient.landmark')"></label>
                        <label class="block"><span class="field-label">{{ t('plus_code') }}</span><input v-model="f.r_plus_code" :class="cls('recipient.plus_code')"></label>
                    </template>
                </fieldset>

                <fieldset class="grid gap-3">
                    <legend class="text-2xl font-display font-bold mb-2">{{ t('payment_method') }}</legend>
                    <label v-for="m in methods" :key="m.key" class="option">
                        <input v-model="f.payment_method_key" type="radio" name="payment" :value="m.key" class="check mt-1">
                        <span><span class="font-medium">{{ m.label }}</span><span v-if="m.instructions" class="hint">{{ m.instructions }}</span></span>
                    </label>
                    <span v-if="err('payment_method_key')" class="error" role="alert">{{ err('payment_method_key') }}</span>
                </fieldset>

                <button type="submit" :disabled="blocked" class="btn btn-wide">{{ t('review') }}</button>
            </form>

            <section v-if="step === 'confirm'" class="grid gap-6" aria-labelledby="confirm-h">
                <h2 id="confirm-h">{{ t('confirm_title') }}</h2>
                <dl class="sum">
                    <div><dt>{{ t('confirm_area') }}</dt><dd>{{ zone?.name }}</dd></div>
                    <div><dt>{{ t('confirm_payment') }}</dt><dd>{{ method?.label }}</dd></div>
                    <div class="sum__total"><dt>{{ t('confirm_total') }}</dt><dd>{{ quote.total_text }}</dd></div>
                </dl>
                <div v-if="networkError" class="notice notice-error" role="alert"><p>{{ t('network_error') }}</p></div>
                <button type="button" :disabled="busy || !online" class="btn btn-wide" :aria-busy="busy" @click="submit">
                    <span v-if="busy" class="spinner keep-motion" aria-hidden="true"></span>
                    {{ busy ? t('placing') : (networkError ? t('retry') : t('place_order')) }}
                </button>
                <button type="button" :disabled="busy" class="link justify-self-start" @click="step = 'form'"><Icon name="chevron-left" />{{ t('back') }}</button>
            </section>
        </div>

        <aside aria-labelledby="sum-h">
            <div class="well">
                <h2 id="sum-h" class="text-2xl">{{ t('summary') }}</h2>
                <ul class="rows mt-4 text-sm">
                    <li v-for="l in quote.lines" :key="l.variant_id" class="flex justify-between gap-2"><span>{{ l.qty }} x {{ l.product_name }}</span><span v-if="l.available">{{ l.line_total_text }}</span></li>
                </ul>
                <dl class="sum mt-2">
                    <div><dt>{{ t('subtotal') }}</dt><dd>{{ quote.subtotal_text }}</dd></div>
                    <div><dt>{{ t('delivery') }}</dt><dd>{{ quote.shipping_text }}</dd></div>
                    <div class="sum__total"><dt>{{ t('total') }}</dt><dd>{{ quote.total_text }}</dd></div>
                </dl>
            </div>
        </aside>
    </div>
</template>
