<script setup lang="ts">
import { formatDate, formatMoney } from '@/lib/money';
import type { ChartData, ChartOptions } from 'chart.js';
import { computed } from 'vue';
import { Chart } from 'vue-chartjs';
import { useChartTheme } from './chartSetup';

export interface DailyPoint {
    date: string;
    day: number;
    spent: number;
}

const props = defineProps<{
    days: DailyPoint[];
    /** Average daily allowance (total available / days in month). Drawn as a reference line. */
    dailyLimit: number | null;
}>();

const theme = useChartTheme();

const hasLimit = computed(() => props.dailyLimit !== null && props.dailyLimit > 0);

const data = computed(() => {
    const t = theme.value;
    const limit = props.dailyLimit ?? 0;
    const datasets: ChartData<'bar' | 'line'>['datasets'] = [
        {
            type: 'bar' as const,
            label: 'Spent',
            data: props.days.map((d) => d.spent),
            backgroundColor: props.days.map((d) => (hasLimit.value && d.spent > limit ? t.barOver : t.bar)),
            borderRadius: 4,
            maxBarThickness: 18,
            order: 2,
        },
    ];
    if (hasLimit.value) {
        datasets.push({
            type: 'line' as const,
            label: 'Daily limit',
            data: props.days.map(() => limit),
            borderColor: t.reference,
            borderWidth: 2,
            borderDash: [6, 4],
            pointRadius: 0,
            pointHoverRadius: 0,
            fill: false,
            order: 1,
        });
    }
    return { labels: props.days.map((d) => String(d.day)), datasets } as ChartData<'bar' | 'line'>;
});

const options = computed(() => {
    const t = theme.value;
    return {
        responsive: true,
        maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        plugins: {
            legend: { display: false },
            tooltip: {
                backgroundColor: t.tooltipBg,
                callbacks: {
                    title: (items: { dataIndex: number }[]) => (items[0] ? formatDate(props.days[items[0].dataIndex].date) : ''),
                    label: (ctx: { dataset: { label?: string }; raw: unknown }) => ` ${ctx.dataset.label}: ${formatMoney(Number(ctx.raw ?? 0))}`,
                },
            },
        },
        scales: {
            x: {
                grid: { display: false },
                ticks: { color: t.text, autoSkip: true, maxRotation: 0, font: { size: 11 } },
                border: { color: t.grid },
            },
            y: {
                beginAtZero: true,
                grid: { color: t.grid },
                border: { display: false },
                ticks: {
                    color: t.text,
                    font: { size: 11 },
                    maxTicksLimit: 6,
                    callback: (value: string | number) => formatMoney(Number(value)),
                },
            },
        },
    } as ChartOptions<'bar' | 'line'>;
});
</script>

<template>
    <div>
        <div class="h-64 w-full">
            <Chart type="bar" :data="data" :options="options" aria-label="Daily spending" />
        </div>
        <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-muted-foreground">
            <span class="flex items-center gap-1.5"> <span class="h-2.5 w-2.5 rounded-sm" :style="{ backgroundColor: theme.bar }" /> Spent </span>
            <template v-if="hasLimit">
                <span class="flex items-center gap-1.5">
                    <span class="h-2.5 w-2.5 rounded-sm" :style="{ backgroundColor: theme.barOver }" /> Above daily limit
                </span>
                <span class="flex items-center gap-1.5">
                    <span class="w-4 border-t-2 border-dashed" :style="{ borderColor: theme.reference }" />
                    Avg daily limit {{ formatMoney(dailyLimit) }}
                </span>
            </template>
        </div>
    </div>
</template>
