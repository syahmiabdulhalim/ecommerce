<script setup>
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { t } from '../../i18n';

const props = defineProps({ order: Object, history: Array, whatsappUrl: String, canConfirm: Boolean, canCancel: Boolean, nextStatuses: Object, isCancelled: Boolean, urls: Object });
const page = usePage();
const canManage = page.props.can['manage-orders'];
const o = props.order;
const errors = computed(() => page.props.errors);
const post = (url) => router.post(url, {}, { preserveScroll: true });
const cancel = () => confirm(t('orders.confirm_cancel')) && post(props.urls.cancel);
const status = useForm({ status: '' });
const tracking = useForm({ tracking_company: o.tracking_company ?? '', tracking_number: o.tracking_number ?? '' });
const note = useForm({ internal_notes: o.internal_notes ?? '' });
</script>

<template>
    <Link :href="urls.index" class="text-sm underline">{{ t('orders.back') }}</Link>
    <h1 class="mb-1 mt-2 text-xl font-semibold">{{ t('orders.order', { number: o.number }) }}</h1>
    <p class="mb-4 text-sm text-neutral-500">{{ o.status_label }} · {{ o.created_at }}</p>

    <p v-if="errors.order" class="mb-4 rounded bg-red-50 p-3 text-red-800" role="alert">{{ errors.order }}</p>

    <div class="grid gap-4 md:grid-cols-2">
        <section class="space-y-1 rounded bg-white p-4 text-sm shadow">
            <h2 class="font-semibold">{{ t('orders.buyer') }}</h2>
            <p>{{ o.buyer_name }} · {{ o.buyer_phone }}</p>
            <p v-if="o.buyer_email">{{ o.buyer_email }}</p>
            <p v-if="o.notes"><span class="text-neutral-500">{{ t('orders.buyer_note') }}:</span> {{ o.notes }}</p>
            <h2 class="pt-2 font-semibold">{{ t('orders.delivery') }}</h2>
            <p><span class="text-neutral-500">{{ t('orders.area') }}:</span> {{ o.shipping.zone_name }}</p>
            <p v-if="o.shipping.address"><span class="text-neutral-500">{{ t('orders.address') }}:</span> {{ o.shipping.address }}</p>
            <p v-if="o.shipping.landmark"><span class="text-neutral-500">{{ t('orders.landmark') }}:</span> {{ o.shipping.landmark }}</p>
            <p v-if="o.plus_code"><span class="text-neutral-500">{{ t('orders.plus_code') }}:</span> {{ o.plus_code }}</p>
            <template v-if="o.recipient">
                <h2 class="pt-2 font-semibold">{{ t('orders.recipient') }}</h2>
                <p>{{ [o.recipient.name, o.recipient.phone, o.recipient.area, o.recipient.landmark, o.recipient.plus_code].filter(Boolean).join(', ') }}</p>
            </template>
        </section>

        <section class="space-y-1 rounded bg-white p-4 text-sm shadow">
            <h2 class="font-semibold">{{ t('orders.payment') }}</h2>
            <p>{{ o.payment_method }} · {{ o.total }}</p>
            <p v-if="o.payment">{{ t('orders.reference') }}: {{ o.payment.reference }} · {{ t('orders.payment_' + o.payment.status) }}</p>
            <h2 class="pt-2 font-semibold">{{ t('orders.tracking') }}</h2>
            <p v-if="o.tracking_number">{{ o.tracking_company }} · {{ o.tracking_number }}</p>
        </section>
    </div>

    <div class="mt-4 overflow-x-auto rounded bg-white shadow">
        <table class="w-full text-left text-sm">
            <thead class="border-b text-neutral-500"><tr><th class="p-2">{{ t('orders.items') }}</th><th class="p-2">Qty</th><th class="p-2">{{ t('common.price') }}</th><th class="p-2">{{ t('orders.total') }}</th></tr></thead>
            <tbody class="divide-y">
                <tr v-for="i in o.items" :key="i.id"><td class="p-2">{{ i.name }}<span v-if="i.variant && i.variant !== 'Default'" class="text-neutral-500"> ({{ i.variant }})</span></td><td class="p-2">{{ i.qty }}</td><td class="p-2">{{ i.unit_price }}</td><td class="p-2">{{ i.line_total }}</td></tr>
            </tbody>
            <tfoot class="border-t text-neutral-600">
                <tr><td class="p-2" colspan="3">{{ t('orders.subtotal') }}</td><td class="p-2">{{ o.subtotal }}</td></tr>
                <tr><td class="p-2" colspan="3">{{ t('orders.shipping') }}</td><td class="p-2">{{ o.shipping_cost }}</td></tr>
                <tr><td class="p-2" colspan="3">{{ t('orders.discount') }}</td><td class="p-2">{{ o.discount }}</td></tr>
                <tr class="font-semibold"><td class="p-2" colspan="3">{{ t('orders.total') }}</td><td class="p-2">{{ o.total }}</td></tr>
            </tfoot>
        </table>
    </div>

    <section v-if="canManage" class="mt-4 space-y-4 rounded bg-white p-4 text-sm shadow">
        <h2 class="font-semibold">{{ t('orders.actions') }}</h2>
        <div class="flex flex-wrap items-center gap-2">
            <button v-if="canConfirm" class="rounded bg-neutral-900 px-3 py-2 text-white" @click="post(urls.confirm)">{{ t('orders.confirm') }}</button>
            <button v-if="!isCancelled && o.payment && o.payment.status !== 'received'" class="rounded border px-3 py-2" @click="post(urls.payment)">{{ t('orders.mark_paid') }}</button>
            <a :href="whatsappUrl" target="_blank" rel="noopener" class="rounded border px-3 py-2">{{ t('orders.whatsapp') }}</a>
            <button v-if="canCancel" class="rounded border border-red-700 px-3 py-2 text-red-700" @click="cancel">{{ t('orders.cancel_order') }}</button>
        </div>

        <form v-if="Object.keys(nextStatuses).length" class="flex flex-wrap items-start gap-2" @submit.prevent="status.patch(urls.status, { preserveScroll: true })">
            <label>{{ t('orders.change_status') }}
                <select v-model="status.status" class="ml-2 rounded border px-3 py-2">
                    <option value="">{{ t('orders.choose_status') }}</option>
                    <option v-for="(l, k) in nextStatuses" :key="k" :value="k">{{ l }}</option>
                </select>
            </label>
            <button class="rounded border px-3 py-2" :disabled="status.processing">{{ t('orders.update_status') }}</button>
            <span v-if="status.errors.status || errors.status" class="text-red-700">{{ status.errors.status || errors.status }}</span>
        </form>

        <form v-if="!isCancelled" class="grid gap-2 md:grid-cols-3" @submit.prevent="tracking.put(urls.tracking, { preserveScroll: true })">
            <label>{{ t('orders.tracking_company') }}
                <input v-model="tracking.tracking_company" maxlength="60" class="mt-1 w-full rounded border px-3 py-2" />
                <span v-if="tracking.errors.tracking_company" class="text-red-700">{{ tracking.errors.tracking_company }}</span>
            </label>
            <label>{{ t('orders.tracking_number') }}
                <input v-model="tracking.tracking_number" maxlength="60" class="mt-1 w-full rounded border px-3 py-2" />
                <span v-if="tracking.errors.tracking_number" class="text-red-700">{{ tracking.errors.tracking_number }}</span>
            </label>
            <div class="self-end"><button class="rounded border px-3 py-2" :disabled="tracking.processing">{{ t('orders.save_tracking') }}</button></div>
        </form>

        <form @submit.prevent="note.put(urls.notes, { preserveScroll: true })">
            <label class="block">{{ t('orders.internal_notes') }} <span class="text-neutral-500">({{ t('orders.internal_notes_hint') }})</span>
                <textarea v-model="note.internal_notes" rows="3" maxlength="2000" class="mt-1 w-full rounded border px-3 py-2" />
                <span v-if="note.errors.internal_notes" class="text-red-700">{{ note.errors.internal_notes }}</span>
            </label>
            <button class="mt-2 rounded border px-3 py-2" :disabled="note.processing">{{ t('orders.save_note') }}</button>
        </form>
    </section>
    <p v-else class="mt-4 text-sm"><a :href="whatsappUrl" target="_blank" rel="noopener" class="underline">{{ t('orders.whatsapp') }}</a></p>

    <section class="mt-4 rounded bg-white p-4 text-sm shadow">
        <h2 class="mb-2 font-semibold">{{ t('orders.history') }}</h2>
        <p v-if="!history.length" class="text-neutral-500">{{ t('orders.history_empty') }}</p>
        <ul v-else class="divide-y">
            <li v-for="h in history" :key="h.id" class="py-2">
                {{ h.label }}
                <span class="text-neutral-500">· {{ h.at }} · {{ h.user ? t('orders.by', { user: h.user }) : t('orders.system') }}</span>
            </li>
        </ul>
    </section>
</template>
