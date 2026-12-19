<script setup>
import { t } from '../i18n';

defineProps({ sales: Object, pending: Object, lowStock: Array, bestSellers: Array });
</script>

<template>
    <h1 class="mb-4 text-xl font-semibold">{{ t('dashboard.title') }}</h1>
    <div class="grid gap-4 md:grid-cols-2">
        <section v-if="sales" class="rounded bg-white p-4 shadow">
            <h2 v-if="!sales.has_sales" class="mb-2 font-medium">{{ t('dashboard.sales_today') }}</h2>
            <p v-if="!sales.has_sales" class="text-neutral-500">{{ t('dashboard.sales_empty') }}</p>
            <template v-else>
                <h2 class="mb-2 font-medium">{{ t('dashboard.sales_today') }}</h2>
                <p class="text-2xl">{{ sales.today }}</p>
                <h2 class="mb-2 mt-4 font-medium">{{ t('dashboard.sales_month') }}</h2>
                <p class="text-2xl">{{ sales.month }}</p>
            </template>
        </section>

        <section class="rounded bg-white p-4 shadow">
            <h2 class="mb-2 font-medium">{{ t('dashboard.pending') }} ({{ pending.count }})</h2>
            <p v-if="!pending.count" class="text-neutral-500">{{ t('dashboard.pending_empty') }}</p>
            <ul v-else class="divide-y text-sm">
                <li v-for="o in pending.orders" :key="o.number" class="flex justify-between py-1"><span>{{ o.number }} · {{ o.buyer }}</span><span>{{ o.total }}</span></li>
            </ul>
        </section>

        <section class="rounded bg-white p-4 shadow">
            <h2 class="mb-2 font-medium">{{ t('dashboard.low_stock') }}</h2>
            <p v-if="!lowStock.length" class="text-neutral-500">{{ t('dashboard.low_stock_empty') }}</p>
            <ul v-else class="divide-y text-sm">
                <li v-for="v in lowStock" :key="v.id" class="flex justify-between py-1"><span>{{ v.product }} · {{ v.variant }}</span><span>{{ t('dashboard.left', { count: v.stock }) }}</span></li>
            </ul>
        </section>

        <section class="rounded bg-white p-4 shadow">
            <h2 class="mb-2 font-medium">{{ t('dashboard.best_sellers') }}</h2>
            <p v-if="!bestSellers.length" class="text-neutral-500">{{ t('dashboard.best_sellers_empty') }}</p>
            <ol v-else class="divide-y text-sm">
                <li v-for="b in bestSellers" :key="b.name" class="flex justify-between py-1"><span>{{ b.name }}</span><span>{{ t('dashboard.units', { count: b.qty }) }}</span></li>
            </ol>
        </section>
    </div>
</template>
