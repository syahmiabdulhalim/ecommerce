<script setup>
import { t } from '../i18n';

defineProps({ sales: Object, pending: Object, lowStock: Array, bestSellers: Array });
</script>

<template>
    <h1 class="mb-8">{{ t('dashboard.title') }}</h1>
    <div class="grid items-start gap-10 lg:grid-cols-12 lg:gap-8">
        <!-- The day's takings: the one figure in the owner's colour, set like a price in the shop -->
        <section v-if="sales" class="adm-sales field lg:col-span-5">
            <h2 v-if="!sales.has_sales">{{ t('dashboard.sales_today') }}</h2>
            <p v-if="!sales.has_sales">{{ t('dashboard.sales_empty') }}</p>
            <template v-else>
                <h2>{{ t('dashboard.sales_today') }}</h2>
                <p class="adm-figure">{{ sales.today }}</p>
                <h2 class="mt-6">{{ t('dashboard.sales_month') }}</h2>
                <p class="font-display text-2xl font-bold">{{ sales.month }}</p>
            </template>
        </section>

        <div class="grid gap-10" :class="sales ? 'lg:col-span-7' : 'lg:col-span-12 lg:grid-cols-2'">
            <section>
                <h2 class="mb-2">{{ t('dashboard.pending') }} <span class="tabular-nums">({{ pending.count }})</span></h2>
                <p v-if="!pending.count" class="meta">{{ t('dashboard.pending_empty') }}</p>
                <ul v-else class="rows text-sm">
                    <li v-for="o in pending.orders" :key="o.number" class="flex justify-between gap-4"><span><span class="font-medium tabular-nums">{{ o.number }}</span> · {{ o.buyer }}</span><span class="tabular-nums">{{ o.total }}</span></li>
                </ul>
            </section>

            <section>
                <h2 class="mb-2">{{ t('dashboard.low_stock') }}</h2>
                <p v-if="!lowStock.length" class="meta">{{ t('dashboard.low_stock_empty') }}</p>
                <ul v-else class="rows text-sm">
                    <li v-for="v in lowStock" :key="v.id" class="flex justify-between gap-4"><span>{{ v.product }} <span class="text-muted">· {{ v.variant }}</span></span><span class="tabular-nums" :class="{ 'font-medium': !v.stock }">{{ t('dashboard.left', { count: v.stock }) }}</span></li>
                </ul>
            </section>

            <section>
                <h2 class="mb-2">{{ t('dashboard.best_sellers') }}</h2>
                <p v-if="!bestSellers.length" class="meta">{{ t('dashboard.best_sellers_empty') }}</p>
                <ol v-else class="rows text-sm">
                    <li v-for="b in bestSellers" :key="b.name" class="flex justify-between gap-4"><span>{{ b.name }}</span><span class="tabular-nums text-muted">{{ t('dashboard.units', { count: b.qty }) }}</span></li>
                </ol>
            </section>
        </div>
    </div>
</template>
