<script setup lang="ts">
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import BudgetAlerts, { type BudgetAlert } from '@/components/dashboard/BudgetAlerts.vue';
import ExpenseRow from '@/components/dashboard/ExpenseRow.vue';
import QuickAdd from '@/components/dashboard/QuickAdd.vue';
import TrendChart, { type TrendPoint } from '@/components/dashboard/TrendChart.vue';
import ExpenseFormDialog from '@/components/finance/ExpenseFormDialog.vue';
import PageHeader from '@/components/PageHeader.vue';
import CategoryPieChart from '@/components/reports/CategoryPieChart.vue';
import { Button } from '@/components/ui/button';
import { useExpenseActions } from '@/composables/useExpenseActions';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, formatMoney } from '@/lib/money';
import { type BreadcrumbItem } from '@/types';
import type { Category, Expense, MonthSummary, PlannedItem } from '@/types/finance';
import { Head, Link, router } from '@inertiajs/vue3';
import { AlertTriangle, CalendarClock, Plus, Wallet } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface CategorySpend {
    name: string;
    color: string;
    spent: number;
}

const props = defineProps<{
    summary: MonthSummary;
    categories: Category[];
    recent_expenses: Expense[];
    today_expenses: Expense[];
    upcoming_planned: PlannedItem[];
    needs_budget: boolean;
    category_breakdown: CategorySpend[];
    trend: TrendPoint[];
    quick_added: string | null;
    alerts: BudgetAlert[];
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Dashboard', href: '/dashboard' }];

const showAdd = ref(false);
const editingExpense = ref<Expense | null>(null);
const expenseToDelete = ref<Expense | null>(null);
const deleteBusy = ref(false);
const { duplicateExpense } = useExpenseActions();

function confirmDeleteExpense() {
    if (!expenseToDelete.value) return;
    deleteBusy.value = true;
    router.delete(route('expenses.destroy', { expense: expenseToDelete.value.id }), {
        preserveScroll: true,
        onSuccess: () => (expenseToDelete.value = null),
        onFinish: () => (deleteBusy.value = false),
    });
}

function openCreate() {
    editingExpense.value = null;
    showAdd.value = true;
}

function openEdit(expense: Expense) {
    editingExpense.value = expense;
    showAdd.value = true;
}

const todaySpent = computed(() => props.summary.today_spent ?? 0);
const dailyLimit = computed(() => props.summary.daily_limit);

const dailyPercent = computed(() => {
    if (dailyLimit.value === null || dailyLimit.value <= 0) {
        return todaySpent.value > 0 ? 100 : 0;
    }
    return Math.min(100, (todaySpent.value / dailyLimit.value) * 100);
});

const overBy = computed(() => (dailyLimit.value === null ? 0 : todaySpent.value - dailyLimit.value));

const todayTotal = computed(() => props.today_expenses.reduce((sum, e) => sum + Number(e.amount), 0));

const budgetPercent = computed(() => {
    if (props.summary.total_available <= 0) return props.summary.spent > 0 ? 100 : 0;
    return Math.min(100, (props.summary.spent / props.summary.total_available) * 100);
});
const budgetOverspent = computed(() => props.summary.spent > props.summary.total_available);
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 p-4">
            <PageHeader
                :title="summary.label"
                :description="`${summary.days_left} day${summary.days_left === 1 ? '' : 's'} left this month`"
            >
                <template #actions>
                    <Button @click="openCreate">
                        <Plus class="mr-1 h-4 w-4" />
                        Quick add expense
                    </Button>
                </template>
            </PageHeader>

            <QuickAdd :added="quick_added" />

            <BudgetAlerts :alerts="alerts" />

            <!-- Over daily limit warning -->
            <div
                v-if="summary.over_daily_limit"
                class="flex items-start gap-3 rounded-xl border border-red-300 bg-red-50 p-4 text-red-800 dark:border-red-900 dark:bg-red-950/50 dark:text-red-200"
            >
                <AlertTriangle class="mt-0.5 h-5 w-5 shrink-0" />
                <p class="text-sm font-medium">You've crossed today's limit by {{ formatMoney(overBy) }}</p>
            </div>

            <!-- Budget prompt -->
            <div
                v-if="needs_budget"
                class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-300 bg-amber-50 p-4 dark:border-amber-900 dark:bg-amber-950/40"
            >
                <div class="flex items-start gap-3">
                    <Wallet class="mt-0.5 h-5 w-5 shrink-0 text-amber-600 dark:text-amber-400" />
                    <div>
                        <p class="text-sm font-medium">No budget set for {{ summary.label }}</p>
                        <p class="text-xs text-muted-foreground">Set your monthly budget to get a daily spending limit.</p>
                    </div>
                </div>
                <Button as-child size="sm" variant="outline">
                    <Link href="/budget">Set budget</Link>
                </Button>
            </div>

            <!-- Stat cards -->
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-xl border border-sidebar-border/70 bg-card p-4 dark:border-sidebar-border sm:col-span-2 lg:col-span-1">
                    <p class="text-sm text-muted-foreground">Remaining balance</p>
                    <p class="mt-1 text-3xl font-bold tabular-nums" :class="summary.remaining < 0 ? 'text-red-600 dark:text-red-400' : ''">
                        {{ formatMoney(summary.remaining) }}
                    </p>
                    <p class="mt-1 text-xs text-muted-foreground">of {{ formatMoney(summary.total_available) }} available</p>
                </div>

                <div class="rounded-xl border border-sidebar-border/70 bg-card p-4 dark:border-sidebar-border">
                    <p class="text-sm text-muted-foreground">Budget + Added</p>
                    <p class="mt-1 text-2xl font-semibold tabular-nums">{{ formatMoney(summary.total_available) }}</p>
                    <p class="mt-1 text-xs text-muted-foreground">
                        {{ formatMoney(summary.budget) }} budget
                        <span class="text-green-600 dark:text-green-400">+ {{ formatMoney(summary.added) }} added</span>
                        <span v-if="summary.udhaar"> · udhaar {{ summary.udhaar > 0 ? '+' : '-' }} {{ formatMoney(Math.abs(summary.udhaar)) }}</span>
                        <span v-if="summary.savings_adjustment">
                            · savings {{ summary.savings_adjustment > 0 ? '+' : '-' }} {{ formatMoney(Math.abs(summary.savings_adjustment)) }}
                        </span>
                    </p>
                </div>

                <div class="rounded-xl border border-sidebar-border/70 bg-card p-4 dark:border-sidebar-border">
                    <p class="text-sm text-muted-foreground">Spent this month</p>
                    <p class="mt-1 text-2xl font-semibold tabular-nums">{{ formatMoney(summary.spent) }}</p>
                    <p class="mt-1 text-xs text-muted-foreground">
                        {{ summary.total_available > 0 ? Math.round((summary.spent / summary.total_available) * 100) : 0 }}% of available
                    </p>
                </div>

                <div class="rounded-xl border border-sidebar-border/70 bg-card p-4 dark:border-sidebar-border">
                    <p class="text-sm text-muted-foreground">Projected end of month</p>
                    <p
                        class="mt-1 text-2xl font-semibold tabular-nums"
                        :class="summary.projected_balance < 0 ? 'text-red-600 dark:text-red-400' : ''"
                    >
                        {{ formatMoney(summary.projected_balance) }}
                    </p>
                    <p class="mt-1 text-xs text-muted-foreground">after {{ formatMoney(summary.planned_pending) }} planned</p>
                </div>
            </div>

            <!-- Monthly budget progress -->
            <div class="rounded-xl border border-sidebar-border/70 bg-card p-4 dark:border-sidebar-border">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <p class="text-sm font-medium">Monthly budget used</p>
                    <p class="text-sm tabular-nums">
                        <span class="font-semibold" :class="budgetOverspent ? 'text-red-600 dark:text-red-400' : ''">
                            {{ formatMoney(summary.spent) }}
                        </span>
                        <span class="text-muted-foreground"> / {{ formatMoney(summary.total_available) }}</span>
                    </p>
                </div>
                <div class="mt-3 h-2.5 w-full overflow-hidden rounded-full bg-muted">
                    <div
                        class="h-full rounded-full transition-all"
                        :class="budgetOverspent ? 'bg-red-500' : budgetPercent > 80 ? 'bg-amber-500' : 'bg-green-500'"
                        :style="{ width: `${budgetPercent}%` }"
                    />
                </div>
                <p class="mt-2 text-xs text-muted-foreground">{{ Math.round(budgetPercent) }}% of this month's available budget used</p>
            </div>

            <!-- Today vs daily limit -->
            <div class="rounded-xl border border-sidebar-border/70 bg-card p-4 dark:border-sidebar-border">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <p class="text-sm font-medium">Today's spending</p>
                    <p class="text-sm tabular-nums">
                        <span class="font-semibold" :class="summary.over_daily_limit ? 'text-red-600 dark:text-red-400' : ''">
                            {{ formatMoney(todaySpent) }}
                        </span>
                        <span class="text-muted-foreground"> / {{ dailyLimit === null ? '—' : formatMoney(dailyLimit) }} daily limit </span>
                    </p>
                </div>
                <div class="mt-3 h-2.5 w-full overflow-hidden rounded-full bg-muted">
                    <div
                        class="h-full rounded-full transition-all"
                        :class="summary.over_daily_limit ? 'bg-red-500' : dailyPercent > 80 ? 'bg-amber-500' : 'bg-green-500'"
                        :style="{ width: `${dailyPercent}%` }"
                    />
                </div>
                <p v-if="dailyLimit !== null && !summary.over_daily_limit" class="mt-2 text-xs text-muted-foreground">
                    {{ formatMoney(Math.max(0, dailyLimit - todaySpent)) }} left for today
                </p>
            </div>

            <div class="grid gap-4 lg:grid-cols-2">
                <!-- Today's expenses -->
                <section class="rounded-xl border border-sidebar-border/70 bg-card p-4 dark:border-sidebar-border">
                    <div class="flex items-center justify-between">
                        <h2 class="font-medium">Today's expenses</h2>
                        <span class="text-sm tabular-nums text-muted-foreground">{{ formatMoney(todayTotal) }}</span>
                    </div>
                    <ul v-if="today_expenses.length" class="mt-2 divide-y divide-border">
                        <ExpenseRow
                            v-for="expense in today_expenses"
                            :key="expense.id"
                            :expense="expense"
                            actions
                            @edit="openEdit"
                            @duplicate="duplicateExpense($event)"
                            @delete="(e) => (expenseToDelete = e)"
                        />
                    </ul>
                    <p v-else class="mt-4 text-sm text-muted-foreground">Nothing spent today yet.</p>
                </section>

                <!-- Recent expenses -->
                <section class="rounded-xl border border-sidebar-border/70 bg-card p-4 dark:border-sidebar-border">
                    <div class="flex items-center justify-between">
                        <h2 class="font-medium">Recent expenses</h2>
                        <Link href="/expenses" class="text-sm text-muted-foreground hover:text-foreground">View all</Link>
                    </div>
                    <ul v-if="recent_expenses.length" class="mt-2 divide-y divide-border">
                        <ExpenseRow
                            v-for="expense in recent_expenses"
                            :key="expense.id"
                            :expense="expense"
                            show-date
                            actions
                            @edit="openEdit"
                            @duplicate="duplicateExpense($event)"
                            @delete="(e) => (expenseToDelete = e)"
                        />
                    </ul>
                    <p v-else class="mt-4 text-sm text-muted-foreground">No expenses recorded yet.</p>
                </section>

                <!-- Upcoming planned -->
                <section class="rounded-xl border border-sidebar-border/70 bg-card p-4 dark:border-sidebar-border">
                    <div class="flex items-center justify-between">
                        <h2 class="font-medium">Upcoming planned</h2>
                        <Link href="/planner" class="text-sm text-muted-foreground hover:text-foreground">Open planner</Link>
                    </div>
                    <ul v-if="upcoming_planned.length" class="mt-2 divide-y divide-border">
                        <li v-for="item in upcoming_planned" :key="item.id" class="flex items-center justify-between gap-3 py-2">
                            <div class="flex min-w-0 items-center gap-3">
                                <CalendarClock class="h-4 w-4 shrink-0 text-muted-foreground" />
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium">{{ item.title }}</p>
                                    <p class="truncate text-xs text-muted-foreground">
                                        {{ formatDate(item.due_date) }}<span v-if="item.category"> · {{ item.category.name }}</span>
                                    </p>
                                </div>
                            </div>
                            <span class="shrink-0 text-sm font-semibold tabular-nums">{{ formatMoney(item.estimated_amount) }}</span>
                        </li>
                    </ul>
                    <p v-else class="mt-4 text-sm text-muted-foreground">No upcoming planned items.</p>
                </section>

                <!-- Last 7 days trend -->
                <section class="rounded-xl border border-sidebar-border/70 bg-card p-4 dark:border-sidebar-border">
                    <h2 class="font-medium">Last 7 days</h2>
                    <TrendChart :days="trend" class="mt-2" />
                </section>

                <!-- Top categories -->
                <section class="rounded-xl border border-sidebar-border/70 bg-card p-4 dark:border-sidebar-border">
                    <h2 class="font-medium">Top categories this month</h2>
                    <CategoryPieChart
                        v-if="category_breakdown.length"
                        class="mt-3"
                        :items="category_breakdown"
                        :total="category_breakdown.reduce((sum, c) => sum + c.spent, 0)"
                    />
                    <p v-else class="mt-4 text-sm text-muted-foreground">No spending this month yet.</p>
                </section>
            </div>
        </div>

        <ExpenseFormDialog v-model:open="showAdd" :categories="categories" :expense="editingExpense" />

        <ConfirmDialog
            :open="expenseToDelete !== null"
            title="Delete expense"
            :description="expenseToDelete ? `Delete ${expenseToDelete.note ? `'${expenseToDelete.note}'` : 'this expense'} of ${formatMoney(expenseToDelete.amount)}? This action cannot be undone.` : ''"
            :processing="deleteBusy"
            @update:open="(open) => { if (!open) expenseToDelete = null; }"
            @confirm="confirmDeleteExpense"
        />
    </AppLayout>
</template>
