<script setup lang="ts">
import MonthSwitcher from '@/components/finance/MonthSwitcher.vue';
import CategoryPieChart from '@/components/reports/CategoryPieChart.vue';
import DailyBarChart from '@/components/reports/DailyBarChart.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, formatMoney, formatMonth } from '@/lib/money';
import { type BreadcrumbItem } from '@/types';
import { PAYMENT_METHODS, type MonthSummary } from '@/types/finance';
import { Head } from '@inertiajs/vue3';
import { ArrowDownRight, ArrowUpRight, BarChart3, CalendarDays, Download, Minus, TrendingUp, Wallet } from 'lucide-vue-next';
import { computed } from 'vue';

interface CategoryRow {
    category_id: number | null;
    name: string;
    color: string;
    spent: number;
    limit: number | null;
    percent_of_limit: number | null;
    over_limit: boolean;
}

interface ComparisonCategory {
    category_id: number | null;
    name: string;
    color: string;
    current: number;
    previous: number;
    diff: number;
    diff_percent: number | null;
}

interface MonthTotals {
    month: string;
    spent: number;
    added: number;
    budget: number;
}

const props = defineProps<{
    month: string;
    summary: MonthSummary;
    by_category: CategoryRow[];
    daily: { date: string; day: number; spent: number }[];
    comparison: {
        previous: MonthTotals;
        current: MonthTotals;
        spent_diff: number;
        spent_diff_percent: number | null;
        categories: ComparisonCategory[];
    };
    insights: {
        highest_day: { date: string; spent: number } | null;
        top_category: { name: string; color: string; spent: number } | null;
        days_elapsed: number;
        average_per_day: number | null;
        expense_count: number;
        by_payment_method: { method: string; spent: number }[];
    };
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Reports', href: '/reports' }];

const hasExpenses = computed(() => props.insights.expense_count > 0);

const avgDailyLimit = computed(() =>
    props.summary.total_available > 0 && props.summary.days_in_month > 0 ? props.summary.total_available / props.summary.days_in_month : null,
);

const limitedCategories = computed(() => props.by_category.filter((c) => c.limit !== null && c.limit > 0));

const previousLabel = computed(() => formatMonth(props.comparison.previous.month));

const spentTrend = computed<'up' | 'down' | 'flat'>(() => {
    const d = props.comparison.spent_diff;
    return d > 0 ? 'up' : d < 0 ? 'down' : 'flat';
});

function methodLabel(method: string): string {
    return PAYMENT_METHODS.find((m) => m.value === method)?.label ?? method;
}

function percentOfTotal(value: number): number {
    return props.summary.spent > 0 ? (value / props.summary.spent) * 100 : 0;
}

function formatPercent(value: number | null): string {
    if (value === null) return '—';
    return `${Math.abs(value).toFixed(1)}%`;
}

function limitBarClass(c: CategoryRow): string {
    if (c.over_limit) return 'bg-red-500';
    if ((c.percent_of_limit ?? 0) >= 80) return 'bg-amber-500';
    return 'bg-emerald-500';
}

function diffClass(diff: number): string {
    if (diff > 0) return 'text-red-600 dark:text-red-400';
    if (diff < 0) return 'text-emerald-600 dark:text-emerald-400';
    return 'text-muted-foreground';
}
</script>

<template>
    <Head title="Reports" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 p-4">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-xl font-semibold tracking-tight">Reports</h1>
                    <p class="text-sm text-muted-foreground">Where your money went in {{ summary.label }}</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <MonthSwitcher :month="month" route-name="reports.index" />
                    <Button as-child variant="outline">
                        <a :href="route('reports.pdf', { month })"><Download /> Download PDF</a>
                    </Button>
                </div>
            </div>

            <!-- Empty state -->
            <Card v-if="!hasExpenses">
                <CardContent class="flex flex-col items-center gap-3 py-16 text-center">
                    <div class="rounded-full bg-muted p-3">
                        <BarChart3 class="h-6 w-6 text-muted-foreground" />
                    </div>
                    <p class="font-medium">No expenses in {{ summary.label }}</p>
                    <p class="max-w-sm text-sm text-muted-foreground">
                        Once you record expenses for this month, charts and insights will show up here.
                    </p>
                    <p v-if="comparison.previous.spent > 0" class="text-sm text-muted-foreground">
                        You spent {{ formatMoney(comparison.previous.spent) }} in {{ previousLabel }}.
                    </p>
                </CardContent>
            </Card>

            <template v-else>
                <!-- KPI cards -->
                <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                    <Card>
                        <CardContent class="p-4">
                            <div class="flex items-center justify-between text-xs text-muted-foreground">
                                <span>Spent</span>
                                <Wallet class="h-4 w-4" />
                            </div>
                            <p class="mt-1 text-lg font-semibold tabular-nums sm:text-2xl">{{ formatMoney(summary.spent) }}</p>
                            <p class="mt-1 text-xs text-muted-foreground">
                                {{ insights.expense_count }} {{ insights.expense_count === 1 ? 'expense' : 'expenses' }}
                                <template v-if="summary.total_available > 0"> · of {{ formatMoney(summary.total_available) }}</template>
                            </p>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardContent class="p-4">
                            <div class="flex items-center justify-between text-xs text-muted-foreground">
                                <span>vs {{ previousLabel }}</span>
                                <TrendingUp class="h-4 w-4" />
                            </div>
                            <p
                                class="mt-1 flex items-center gap-1 text-lg font-semibold tabular-nums sm:text-2xl"
                                :class="diffClass(comparison.spent_diff)"
                            >
                                <ArrowUpRight v-if="spentTrend === 'up'" class="h-5 w-5" />
                                <ArrowDownRight v-else-if="spentTrend === 'down'" class="h-5 w-5" />
                                <Minus v-else class="h-5 w-5" />
                                <span v-if="comparison.spent_diff_percent !== null">{{ formatPercent(comparison.spent_diff_percent) }}</span>
                                <span v-else>{{ formatMoney(Math.abs(comparison.spent_diff)) }}</span>
                            </p>
                            <p class="mt-1 text-xs text-muted-foreground">
                                <template v-if="spentTrend === 'flat'">Same as last month</template>
                                <template v-else>
                                    {{ formatMoney(Math.abs(comparison.spent_diff)) }} {{ spentTrend === 'up' ? 'more' : 'less' }} than
                                    {{ formatMoney(comparison.previous.spent) }}
                                </template>
                            </p>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardContent class="p-4">
                            <div class="flex items-center justify-between text-xs text-muted-foreground">
                                <span>Average per day</span>
                                <CalendarDays class="h-4 w-4" />
                            </div>
                            <p class="mt-1 text-lg font-semibold tabular-nums sm:text-2xl">
                                {{ insights.average_per_day !== null ? formatMoney(insights.average_per_day) : '—' }}
                            </p>
                            <p class="mt-1 text-xs text-muted-foreground">
                                over {{ insights.days_elapsed }} {{ insights.days_elapsed === 1 ? 'day' : 'days' }}
                                <template v-if="avgDailyLimit !== null"> · limit {{ formatMoney(avgDailyLimit) }}</template>
                            </p>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardContent class="p-4">
                            <div class="flex items-center justify-between text-xs text-muted-foreground">
                                <span>Biggest day</span>
                                <ArrowUpRight class="h-4 w-4" />
                            </div>
                            <p class="mt-1 text-lg font-semibold tabular-nums sm:text-2xl">
                                {{ insights.highest_day ? formatMoney(insights.highest_day.spent) : '—' }}
                            </p>
                            <p class="mt-1 truncate text-xs text-muted-foreground">
                                <template v-if="insights.highest_day">{{ formatDate(insights.highest_day.date) }}</template>
                                <template v-if="insights.top_category"> · Top: {{ insights.top_category.name }}</template>
                            </p>
                        </CardContent>
                    </Card>
                </div>

                <!-- Charts -->
                <div class="grid gap-4 lg:grid-cols-5">
                    <Card class="lg:col-span-2">
                        <CardHeader>
                            <CardTitle class="text-base">By category</CardTitle>
                            <CardDescription>Share of this month's spending</CardDescription>
                        </CardHeader>
                        <CardContent>
                            <CategoryPieChart :items="by_category" :total="summary.spent" />
                        </CardContent>
                    </Card>

                    <Card class="lg:col-span-3">
                        <CardHeader>
                            <CardTitle class="text-base">Daily spending</CardTitle>
                            <CardDescription>
                                <template v-if="avgDailyLimit !== null">Dashed line = money available ÷ days in month</template>
                                <template v-else>Set a budget to see your daily limit line</template>
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <DailyBarChart :days="daily" :daily-limit="avgDailyLimit" />
                        </CardContent>
                    </Card>
                </div>

                <div class="grid gap-4 lg:grid-cols-2">
                    <!-- Category limits -->
                    <Card>
                        <CardHeader>
                            <CardTitle class="text-base">Category limits</CardTitle>
                            <CardDescription>Spending against each category's monthly limit</CardDescription>
                        </CardHeader>
                        <CardContent>
                            <p v-if="limitedCategories.length === 0" class="text-sm text-muted-foreground">
                                No category with spending this month has a monthly limit. Add limits on the Categories page.
                            </p>
                            <ul v-else class="space-y-4">
                                <li v-for="c in limitedCategories" :key="c.category_id ?? 'none'">
                                    <div class="mb-1.5 flex items-center justify-between gap-3 text-sm">
                                        <span class="flex min-w-0 items-center gap-2">
                                            <span class="h-2.5 w-2.5 shrink-0 rounded-full" :style="{ backgroundColor: c.color }" />
                                            <span class="truncate font-medium">{{ c.name }}</span>
                                        </span>
                                        <span class="shrink-0 tabular-nums text-muted-foreground">
                                            {{ formatMoney(c.spent) }} / {{ formatMoney(c.limit) }}
                                        </span>
                                    </div>
                                    <div class="h-2 w-full overflow-hidden rounded-full bg-muted">
                                        <div
                                            class="h-full rounded-full transition-all"
                                            :class="limitBarClass(c)"
                                            :style="{ width: `${Math.min(c.percent_of_limit ?? 0, 100)}%` }"
                                        />
                                    </div>
                                    <p class="mt-1 text-xs">
                                        <span v-if="c.over_limit" class="font-medium text-red-600 dark:text-red-400">
                                            Over limit by {{ formatMoney(c.spent - (c.limit ?? 0)) }}
                                        </span>
                                        <span
                                            v-else
                                            :class="(c.percent_of_limit ?? 0) >= 80 ? 'text-amber-600 dark:text-amber-400' : 'text-muted-foreground'"
                                        >
                                            {{ (c.percent_of_limit ?? 0).toFixed(0) }}% used · {{ formatMoney((c.limit ?? 0) - c.spent) }} left
                                        </span>
                                    </p>
                                </li>
                            </ul>
                        </CardContent>
                    </Card>

                    <!-- Payment methods -->
                    <Card>
                        <CardHeader>
                            <CardTitle class="text-base">Payment methods</CardTitle>
                            <CardDescription>How you paid this month</CardDescription>
                        </CardHeader>
                        <CardContent>
                            <ul class="space-y-3">
                                <li v-for="m in insights.by_payment_method" :key="m.method">
                                    <div class="mb-1 flex items-center justify-between text-sm">
                                        <span class="font-medium">{{ methodLabel(m.method) }}</span>
                                        <span class="tabular-nums">
                                            {{ formatMoney(m.spent) }}
                                            <span class="ml-1 text-xs text-muted-foreground">{{ percentOfTotal(m.spent).toFixed(0) }}%</span>
                                        </span>
                                    </div>
                                    <div class="h-1.5 w-full overflow-hidden rounded-full bg-muted">
                                        <div class="h-full rounded-full bg-primary/70" :style="{ width: `${percentOfTotal(m.spent)}%` }" />
                                    </div>
                                </li>
                            </ul>
                        </CardContent>
                    </Card>
                </div>

                <!-- Month comparison -->
                <Card>
                    <CardHeader>
                        <CardTitle class="text-base">Compared with {{ previousLabel }}</CardTitle>
                        <CardDescription>
                            Spent {{ formatMoney(comparison.current.spent) }} vs {{ formatMoney(comparison.previous.spent) }} · Budget
                            {{ formatMoney(comparison.current.budget) }} vs {{ formatMoney(comparison.previous.budget) }} · Added
                            {{ formatMoney(comparison.current.added) }} vs {{ formatMoney(comparison.previous.added) }}
                        </CardDescription>
                    </CardHeader>
                    <CardContent class="px-0 sm:px-6">
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[28rem] text-sm">
                                <thead>
                                    <tr class="border-b text-left text-xs text-muted-foreground">
                                        <th class="px-4 py-2 font-medium sm:pl-0">Category</th>
                                        <th class="px-2 py-2 text-right font-medium">{{ previousLabel }}</th>
                                        <th class="px-2 py-2 text-right font-medium">{{ summary.label }}</th>
                                        <th class="px-4 py-2 text-right font-medium sm:pr-0">Change</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="c in comparison.categories" :key="c.category_id ?? 'none'" class="border-b last:border-0">
                                        <td class="px-4 py-2 sm:pl-0">
                                            <span class="flex items-center gap-2">
                                                <span class="h-2.5 w-2.5 shrink-0 rounded-full" :style="{ backgroundColor: c.color }" />
                                                <span class="truncate">{{ c.name }}</span>
                                            </span>
                                        </td>
                                        <td class="px-2 py-2 text-right tabular-nums text-muted-foreground">{{ formatMoney(c.previous) }}</td>
                                        <td class="px-2 py-2 text-right font-medium tabular-nums">{{ formatMoney(c.current) }}</td>
                                        <td class="px-4 py-2 text-right tabular-nums sm:pr-0" :class="diffClass(c.diff)">
                                            <span class="inline-flex items-center gap-0.5">
                                                <ArrowUpRight v-if="c.diff > 0" class="h-3.5 w-3.5" />
                                                <ArrowDownRight v-else-if="c.diff < 0" class="h-3.5 w-3.5" />
                                                {{ formatMoney(Math.abs(c.diff)) }}
                                                <span v-if="c.diff_percent !== null" class="text-xs">({{ formatPercent(c.diff_percent) }})</span>
                                                <span v-else-if="c.diff > 0" class="text-xs">(new)</span>
                                            </span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </CardContent>
                </Card>
            </template>
        </div>
    </AppLayout>
</template>
