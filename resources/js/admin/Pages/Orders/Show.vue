<script setup>
import Icon from '../../../Icon.vue';
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import Dialog from '../../Components/Dialog.vue';
import { ask } from '../../confirm';
import SubmitButton from '../../Components/SubmitButton.vue';
import ErrorSummary from '../../Components/ErrorSummary.vue';
import EmptyState from '../../Components/EmptyState.vue';
import { t } from '../../i18n';

const props = defineProps({ order: Object, history: Array, whatsappUrl: String, canConfirm: Boolean, canCancel: Boolean, nextStatuses: Object, isCancelled: Boolean, urls: Object });
const page = usePage();
const canManage = page.props.can['manage-orders'];
const o = props.order;
const errors = computed(() => page.props.errors);
const post = (url) => router.post(url, {}, { preserveScroll: true });
const askCancel = (run) => ask({ title: t('orders.cancel_order'), message: t('orders.confirm_cancel'), yes: t('orders.cancel_order'), no: t('orders.keep_order') }, run);
const cancel = () => askCancel(() => post(props.urls.cancel));
const status = useForm({ status: '' });
const saveStatus = () => status.patch(props.urls.status, { preserveScroll: true });
const changeStatus = () => (status.status === 'cancelled' ? askCancel(saveStatus) : saveStatus());
const tracking = useForm({ tracking_company: o.tracking_company ?? '', tracking_number: o.tracking_number ?? '' });
// tracking opens in a dialog; a full page load with its errors opens it with them
const trackingOpen = ref(false);
const trackingLoaded = Object.fromEntries(Object.entries(page.props.errors ?? {}).filter(([k]) => k in tracking.data()));
if (Object.keys(trackingLoaded).length) { tracking.setError(trackingLoaded); trackingOpen.value = true; }
const saveTracking = () => tracking.put(props.urls.tracking, { preserveScroll: true, onSuccess: () => (trackingOpen.value = false) });
const note = useForm({ internal_notes: o.internal_notes ?? '' });
</script>

<template>
    <Link :href="urls.index" class="adm-back"><Icon name="chevron-left" />{{ t('orders.back') }}</Link>
    <h1 class="mb-2">{{ t('orders.order', { number: o.number }) }}</h1>
    <p class="mb-8 flex flex-wrap items-center gap-x-3 gap-y-1 text-muted"><span class="adm-pill" :class="'is-' + o.status">{{ o.status_label }}</span><span class="tabular-nums">{{ o.created_at }}</span></p>

    <p v-if="errors.order" class="notice notice-error mb-6" role="alert">{{ errors.order }}</p>

    <div class="grid items-start gap-10 lg:grid-cols-[minmax(0,1fr)_26rem] lg:gap-x-12">
        <!-- The order as the buyer sent it: a receipt, totals in the display face -->
        <section class="adm-receipt lg:sticky lg:top-6 lg:col-start-2 lg:row-span-4 lg:row-start-1">
            <h2 class="mb-2">{{ t('orders.items') }}</h2>
            <ul class="rows">
                <li v-for="i in o.items" :key="i.id" class="flex justify-between gap-4">
                    <span>{{ i.name }}<span v-if="i.variant && i.variant !== 'Default'" class="text-muted"> ({{ i.variant }})</span><br /><span class="text-sm text-muted">{{ i.qty }} × {{ i.unit_price }}</span></span>
                    <span class="whitespace-nowrap">{{ i.line_total }}</span>
                </li>
            </ul>
            <dl class="sum text-sm">
                <div><dt class="text-muted">{{ t('orders.subtotal') }}</dt><dd>{{ o.subtotal }}</dd></div>
                <div><dt class="text-muted">{{ t('orders.shipping') }}</dt><dd>{{ o.shipping_cost }}</dd></div>
                <div><dt class="text-muted">{{ t('orders.discount') }}</dt><dd>{{ o.discount }}</dd></div>
                <div class="sum__total"><dt>{{ t('orders.total') }}</dt><dd>{{ o.total }}</dd></div>
            </dl>
        </section>

        <div class="grid gap-8 sm:grid-cols-2">
            <section class="grid content-start gap-1">
                <h2 class="mb-1">{{ t('orders.buyer') }}</h2>
                <p>{{ o.buyer_name }} · <span class="tabular-nums">{{ o.buyer_phone }}</span></p>
                <p v-if="o.buyer_email">{{ o.buyer_email }}</p>
                <p v-if="o.notes"><span class="text-muted">{{ t('orders.buyer_note') }}:</span> {{ o.notes }}</p>
                <h2 class="mt-5 mb-1">{{ t('orders.delivery') }}</h2>
                <p><span class="text-muted">{{ t('orders.area') }}:</span> {{ o.shipping.zone_name }}</p>
                <p v-if="o.shipping.address"><span class="text-muted">{{ t('orders.address') }}:</span> {{ o.shipping.address }}</p>
                <p v-if="o.shipping.landmark"><span class="text-muted">{{ t('orders.landmark') }}:</span> {{ o.shipping.landmark }}</p>
                <p v-if="o.plus_code"><span class="text-muted">{{ t('orders.plus_code') }}:</span> {{ o.plus_code }}</p>
                <template v-if="o.recipient">
                    <h2 class="mt-5 mb-1">{{ t('orders.recipient') }}</h2>
                    <p>{{ [o.recipient.name, o.recipient.phone, o.recipient.area, o.recipient.landmark, o.recipient.plus_code].filter(Boolean).join(', ') }}</p>
                </template>
            </section>

            <section class="grid content-start gap-1">
                <h2 class="mb-1">{{ t('orders.payment') }}</h2>
                <p>{{ o.payment_method }} · <span class="tabular-nums">{{ o.total }}</span></p>
                <p v-if="o.payment">{{ t('orders.reference') }}: <span class="tabular-nums">{{ o.payment.reference }}</span> · <span :class="{ 'font-medium': o.payment.status !== 'received' }">{{ t('orders.payment_' + o.payment.status) }}</span></p>
                <template v-if="o.tracking_number || (canManage && !isCancelled)">
                    <h2 class="mt-5 mb-1">{{ t('orders.tracking') }}</h2>
                    <p v-if="o.tracking_number">{{ o.tracking_company }} · {{ o.tracking_number }}</p>
                    <p v-if="canManage && !isCancelled"><button type="button" class="link" @click="tracking.clearErrors(); trackingOpen = true">{{ order.tracking_number ? t('orders.edit_tracking') : t('orders.add_tracking') }}</button></p>
                </template>
            </section>
        </div>

        <section v-if="canManage" class="adm-panel">
            <h2>{{ t('orders.actions') }}</h2>
            <div class="adm-actions">
                <button v-if="canConfirm" class="btn" @click="post(urls.confirm)">{{ t('orders.confirm') }}</button>
                <button v-if="!isCancelled && o.payment && o.payment.status !== 'received'" class="btn btn-2" @click="post(urls.payment)">{{ t('orders.mark_paid') }}</button>
                <a :href="whatsappUrl" target="_blank" rel="noopener" class="link">{{ t('orders.whatsapp') }}</a>
                <button v-if="canCancel" class="link text-error" @click="cancel">{{ t('orders.cancel_order') }}</button>
            </div>

            <form v-if="Object.keys(nextStatuses).length" class="flex flex-wrap items-end gap-x-6 gap-y-2" @submit.prevent="changeStatus">
                <label class="adm-field w-full sm:w-64">{{ t('orders.change_status') }}
                    <select v-model="status.status" class="input">
                        <option value="">{{ t('orders.choose_status') }}</option>
                        <option v-for="(l, k) in nextStatuses" :key="k" :value="k">{{ l }}</option>
                    </select>
                </label>
                <SubmitButton :busy="status.processing" :label="t('orders.update_status')" :unchanged="!status.status" kind="btn btn-2" />
                <span v-if="status.errors.status || errors.status" class="error w-full">{{ status.errors.status || errors.status }}</span>
            </form>

            <Dialog :open="trackingOpen" :title="t('orders.tracking')" @close="trackingOpen = false">
            <form class="grid gap-5" @submit.prevent="saveTracking">
        <ErrorSummary :errors="tracking.errors" />
                <label class="adm-field">{{ t('orders.tracking_company') }}
                    <input v-model="tracking.tracking_company" maxlength="60" class="input" />
                    <span v-if="tracking.errors.tracking_company" class="error">{{ tracking.errors.tracking_company }}</span>
                </label>
                <label class="adm-field">{{ t('orders.tracking_number') }}
                    <input v-model="tracking.tracking_number" maxlength="60" class="input" />
                    <span v-if="tracking.errors.tracking_number" class="error">{{ tracking.errors.tracking_number }}</span>
                </label>
                <div class="adm-actions">
                    <SubmitButton :busy="tracking.processing" icon="check" :label="t('orders.save_tracking')" :unchanged="!tracking.isDirty" />
                    <button type="button" class="link" @click="trackingOpen = false">{{ t('common.cancel') }}</button>
                </div>
            </form>
            </Dialog>

            <form class="grid gap-2" @submit.prevent="note.put(urls.notes, { preserveScroll: true })">
                <label class="adm-field">
                    <span>{{ t('orders.internal_notes') }} <span class="font-normal text-muted">({{ t('orders.internal_notes_hint') }})</span></span>
                    <textarea v-model="note.internal_notes" rows="3" maxlength="2000" class="input" />
                    <span v-if="note.errors.internal_notes" class="error">{{ note.errors.internal_notes }}</span>
                </label>
                <SubmitButton :busy="note.processing" :label="t('orders.save_note')" :unchanged="!note.isDirty" kind="link justify-self-start" />
            </form>
        </section>
        <p v-else><a :href="whatsappUrl" target="_blank" rel="noopener" class="link">{{ t('orders.whatsapp') }}</a></p>

        <section class="border-t border-rule pt-8">
            <h2 class="mb-2">{{ t('orders.history') }}</h2>
            <EmptyState v-if="!history.length" compact icon="receipt" :title="t('orders.history_empty')" />
            <ul v-else class="rows text-sm">
                <li v-for="h in history" :key="h.id">
                    {{ h.label }}
                    <span class="text-muted">· <span class="tabular-nums">{{ h.at }}</span> · {{ h.user ? t('orders.by', { user: h.user }) : t('orders.system') }}</span>
                </li>
            </ul>
        </section>
    </div>
</template>
