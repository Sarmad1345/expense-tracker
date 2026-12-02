<script setup lang="ts">
import { formatDate, formatMoney } from '@/lib/money';
import { useChartTheme } from '@/components/reports/chartSetup';
import type { ChartData, ChartOptions } from 'chart.js';
import { computed } from 'vue';
import { Line } from 'vue-chartjs';

export interface TrendPoint {
    date: string;
    spent: number;
}

const props = defineProps<{
    days: TrendPoint[];
}>();

const theme = useChartTheme();

const data = computed<ChartData<'line'>>(() => {
    const t = theme.value;
    return {
        labels: props.days.map((d) => formatDate(d.date).split(',')[0]),
        datasets: [
            {
                label: 'Spent',
                data: props.days.map((d) => d.spent),
                borderColor: t.bar,
                backgroundColor: t.isDark ? 'rgba(96,165,250,0.15)' : 'rgba(59,130,246,0.12)',
                fill: true,
                tension: 0.35,
                pointRadius: 3,
                pointBackgroundColor: t.bar,
                pointBorderColor: t.border,
            },
        ],
    };
});

const options = computed<ChartOptions<'line'>>(() => {
    const t = theme.value;
    return {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false },
            tooltip: {
                backgroundColor: t.tooltipBg,
                callbacks: {
                    title: (items) => (items[0] ? formatDate(props.days[items[0].dataIndex].date) : ''),
                    label: (ctx) => ` ${formatMoney(Number(ctx.raw ?? 0))}`,
                },
            },
        },
        scales: {
            x: {
                grid: { display: false },
                ticks: { color: t.text, font: { size: 11 } },
                border: { color: t.grid },
            },
            y: {
                beginAtZero: true,
                grid: { color: t.grid },
                border: { display: false },
                ticks: {
                    color: t.text,
                    font: { size: 11 },
                    maxTicksLimit: 4,
                    callback: (value) => formatMoney(Number(value)),
                },
            },
        },
    };
});
</script>

<template>
    <div class="h-40 w-full">
        <Line :data="data" :options="options" aria-label="Last 7 days spending" />
    </div>
</template>
