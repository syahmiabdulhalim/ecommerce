<script setup>
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import EmptyState from '../Components/EmptyState.vue';
import { t } from '../i18n';
import CountUp from '../Components/CountUp.vue';

const props = defineProps({
    period: String, periods: Array, sales: Object, summary: Object, chart: Object, alerts: Array,
    pending: Object, lowStock: Array, bestSellers: Array, stock: Object, statuses: Array,
});

const stats = computed(() => [
    ['orders', 'dashboard.orders'], ['aov', 'dashboard.aov'], ['units', 'dashboard.units_sold'],
    ['customers', 'dashboard.new_customers'], ['cancelled', 'dashboard.cancelled'],
].filter(([k]) => props.summary[k]).map(([k, label]) => ({ key: k, label, ...props.summary[k] })));

const peak = computed(() => props.chart?.buckets.reduce((a, b) => (b.minor > a.minor ? b : a)));
const chartLabel = computed(() => (props.chart?.max ? t('dashboard.chart_summary', { total: props.sales.value, max: peak.value.value, label: peak.value.label }) : t('dashboard.chart_empty')));
// Every hour or day cannot carry a label at phone width; these do, the rest sit on wider screens only.
const tick = (i) => ({ day: i % 6 === 0, week: true, month: i === 0 || (i + 1) % 5 === 0, year: i % 3 === 0 })[props.period];
const showLabel = (i) => tick(i) || (props.period === 'day' ? i % 3 === 0 : props.period === 'year');
</script>

<template>
    <div class="adm-head">
        <h1>{{ t('dashboard.title') }}</h1>
        <nav class="adm-tabs adm-period" :aria-label="t('dashboard.period')">
            <Link v-for="p in periods" :key="p.key" :href="p.url" preserve-scroll :aria-current="p.key === period ? 'page' : undefined">{{ p.label }}</Link>
        </nav>
    </div>

    <div class="grid items-start gap-6 lg:grid-cols-12">
        <!-- The period's takings: the one figure in the owner's colour, set like a price in the shop -->
        <section v-if="sales" class="adm-sales field lg:col-span-5">
            <h2>{{ t('dashboard.sales.' + period) }}</h2>
            <p class="adm-figure"><CountUp :value="sales.value" /></p>
            <p class="adm-sales__change">{{ sales.has_sales ? sales.change : t('dashboard.sales_empty') }}</p>
        </section>

        <section class="adm-panel" :class="sales ? 'lg:col-span-7' : 'lg:col-span-12'">
            <h2>{{ t('dashboard.summary') }}</h2>
            <dl class="adm-stats">
                <div v-for="s in stats" :key="s.key">
                    <dt>{{ t(s.label) }}</dt>
                    <dd class="adm-stats__value"><CountUp :value="s.value" /></dd>
                    <dd class="meta">{{ s.change }}</dd>
                </div>
            </dl>
        </section>

        <section class="adm-panel lg:col-span-12">
            <h2>{{ t('dashboard.attention') }}</h2>
            <EmptyState v-if="!alerts.length" compact icon="check" :title="t('dashboard.all_clear')" />
            <ul v-else class="adm-alerts">
                <li v-for="a in alerts" :key="a.key"><Link :href="a.url" :class="'is-' + a.key">{{ a.label }}<span aria-hidden="true">→</span></Link></li>
            </ul>
        </section>

        <section v-if="chart" class="adm-panel lg:col-span-12">
            <h2>{{ t('dashboard.chart', { unit: t('dashboard.chart_units.' + period) }) }}</h2>
            <EmptyState v-if="!chart.max" compact icon="chart" :title="t('dashboard.chart_empty')" />
            <div v-else :key="period" class="adm-chart" role="img" :aria-label="chartLabel">
                <div v-for="(b, i) in chart.buckets" :key="i" class="adm-chart__col" :title="b.label + ': ' + b.value">
                    <span class="adm-chart__bar" :style="{ animationDelay: i * 15 + 'ms', height: chart.max ? Math.max((b.minor / chart.max) * 100, b.minor ? 2 : 0) + '%' : 0 }"></span>
                    <span class="adm-chart__label" :class="{ 'is-wide': !tick(i) }">{{ showLabel(i) ? b.label : '' }}</span>
                </div>
            </div>
            <table class="visually-hidden">
                <caption>{{ t('dashboard.chart', { unit: t('dashboard.chart_units.' + period) }) }}</caption>
                <thead><tr><th scope="col">{{ t('dashboard.when') }}</th><th scope="col">{{ t('dashboard.sales.' + period) }}</th></tr></thead>
                <tbody><tr v-for="(b, i) in chart.buckets" :key="i"><th scope="row">{{ b.label }}</th><td>{{ b.value }}</td></tr></tbody>
            </table>
        </section>

        <section class="lg:col-span-4">
            <h2 class="mb-2">{{ t('dashboard.best_sellers') }}</h2>
            <EmptyState v-if="!bestSellers.length" compact icon="chart" :title="t('dashboard.best_sellers_empty')" />
            <ol v-else class="rows text-sm">
                <li v-for="b in bestSellers" :key="b.name" class="flex justify-between gap-4">
                    <span class="min-w-0">{{ b.name }} <span class="block text-muted tabular-nums">{{ t('dashboard.units', { count: b.qty }) }}</span></span>
                    <span v-if="b.sales" class="whitespace-nowrap tabular-nums">{{ b.sales }}</span>
                </li>
            </ol>
        </section>

        <section class="lg:col-span-4">
            <h2 class="mb-2">{{ t('dashboard.stock_movement') }}</h2>
            <div class="rows text-sm">
                <p class="flex justify-between gap-4"><span>{{ t('dashboard.stock_in') }}</span><span class="font-medium tabular-nums">{{ stock.in }}</span></p>
                <p class="flex justify-between gap-4"><span>{{ t('dashboard.stock_out') }}</span><span class="font-medium tabular-nums">{{ stock.out }}</span></p>
                <EmptyState v-if="!stock.top.length" compact icon="package" :title="t('dashboard.stock_empty')" />
                <div v-else>
                    <p class="meta mb-1 font-medium">{{ t('dashboard.stock_top') }}</p>
                    <ol class="grid gap-1">
                        <li v-for="s in stock.top" :key="s.name" class="flex justify-between gap-4"><span>{{ s.name }}</span><span class="tabular-nums text-muted">{{ s.qty }}</span></li>
                    </ol>
                </div>
            </div>
        </section>

        <section class="lg:col-span-4">
            <h2 class="mb-2">{{ t('dashboard.by_status') }}</h2>
            <EmptyState v-if="!statuses.length" compact icon="receipt" :title="t('dashboard.by_status_empty')" />
            <ul v-else class="rows text-sm">
                <li v-for="s in statuses" :key="s.status"><Link :href="s.url" class="flex justify-between gap-4 underline-offset-4 hover:underline"><span>{{ s.label }}</span><span class="tabular-nums">{{ s.count }}</span></Link></li>
            </ul>
        </section>

        <section class="lg:col-span-6">
            <h2 class="mb-2">{{ t('dashboard.pending') }} <span class="tabular-nums">({{ pending.count }})</span></h2>
            <EmptyState v-if="!pending.count" compact icon="check" :title="t('dashboard.pending_empty')" />
            <ul v-else class="rows text-sm">
                <li v-for="o in pending.orders" :key="o.number" class="flex justify-between gap-4"><span><span class="font-medium tabular-nums">{{ o.number }}</span> · {{ o.buyer }}</span><span class="tabular-nums">{{ o.total }}</span></li>
            </ul>
        </section>

        <section class="lg:col-span-6">
            <h2 class="mb-2">{{ t('dashboard.low_stock') }}</h2>
            <EmptyState v-if="!lowStock.length" compact icon="package" :title="t('dashboard.low_stock_empty')" />
            <ul v-else class="rows text-sm">
                <li v-for="v in lowStock" :key="v.id" class="flex justify-between gap-4"><span>{{ v.product }} <span class="text-muted">· {{ v.variant }}</span></span><span class="tabular-nums" :class="{ 'font-medium': !v.stock }">{{ t('dashboard.left', { count: v.stock }) }}</span></li>
            </ul>
        </section>
    </div>
</template>
