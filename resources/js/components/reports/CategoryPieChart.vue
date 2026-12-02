<script setup lang="ts">
import { formatMoney } from '@/lib/money';
import type { ChartData, ChartOptions } from 'chart.js';
import { computed } from 'vue';
import { Doughnut } from 'vue-chartjs';
import { useChartTheme } from './chartSetup';

export interface CategorySlice {
    name: string;
    color: string;
    spent: number;
}

const props = defineProps<{
    items: CategorySlice[];
    total: number;
}>();

const theme = useChartTheme();

const data = computed<ChartData<'doughnut'>>(() => ({
    labels: props.items.map((i) => i.name),
    datasets: [
        {
            data: props.items.map((i) => i.spent),
            backgroundColor: props.items.map((i) => i.color),
            borderColor: theme.value.border,
            borderWidth: 2,
            hoverOffset: 6,
        },
    ],
}));

const options = computed<ChartOptions<'doughnut'>>(() => ({
    responsive: true,
    maintainAspectRatio: false,
    cutout: '65%',
    plugins: {
        legend: { display: false },
        tooltip: {
            backgroundColor: theme.value.tooltipBg,
            callbacks: {
                label: (ctx) => {
                    const value = Number(ctx.raw ?? 0);
                    const pct = props.total > 0 ? ((value / props.total) * 100).toFixed(1) : '0';
                    return ` ${formatMoney(value)} (${pct}%)`;
                },
            },
        },
    },
}));

function percent(value: number): string {
    return props.total > 0 ? `${((value / props.total) * 100).toFixed(1)}%` : '0%';
}
</script>

<template>
    <div class="flex flex-col gap-6 sm:flex-row sm:items-center">
        <div class="relative mx-auto h-52 w-52 shrink-0">
            <Doughnut :data="data" :options="options" aria-label="Spending by category" />
            <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center">
                <span class="text-xs text-muted-foreground">Total</span>
                <span class="text-lg font-semibold tabular-nums">{{ formatMoney(total) }}</span>
            </div>
        </div>
        <ul class="min-w-0 flex-1 divide-y divide-border">
            <li v-for="item in items" :key="item.name" class="flex items-center justify-between gap-3 py-2 text-sm">
                <span class="flex min-w-0 items-center gap-2">
                    <span class="h-2.5 w-2.5 shrink-0 rounded-full" :style="{ backgroundColor: item.color }" />
                    <span class="truncate">{{ item.name }}</span>
                </span>
                <span class="flex shrink-0 items-baseline gap-2">
                    <span class="font-medium tabular-nums">{{ formatMoney(item.spent) }}</span>
                    <span class="w-12 text-right text-xs tabular-nums text-muted-foreground">{{ percent(item.spent) }}</span>
                </span>
            </li>
        </ul>
    </div>
</template>
