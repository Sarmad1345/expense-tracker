<script setup lang="ts">
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import ExpenseRow from '@/components/dashboard/ExpenseRow.vue';
import ExpenseFormDialog from '@/components/finance/ExpenseFormDialog.vue';
import MonthSwitcher from '@/components/finance/MonthSwitcher.vue';
import { Button } from '@/components/ui/button';
import { useExpenseActions } from '@/composables/useExpenseActions';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, formatMoney, todayString } from '@/lib/money';
import { type BreadcrumbItem } from '@/types';
import type { Category, Expense, Income, MonthSummary, PlannedItem } from '@/types/finance';
import { Head, router } from '@inertiajs/vue3';
import { CalendarClock, Plus, X } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

interface DayTotals {
    date: string;
    total_spent: number;
    total_added: number;
    count: number;
    planned_count: number;
}

const props = defineProps<{
    month: string;
    summary: MonthSummary;
    days: Record<string, DayTotals>;
    expenses: Expense[];
    incomes: Income[];
    planned_items: PlannedItem[];
    categories: Category[];
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Calendar', href: '/calendar' }];

const WEEKDAYS = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];

const today = todayString();

/** Day budget used for the "over limit" tint. Falls back to an even split for past months. */
const dayThreshold = computed<number | null>(() => {
    if (props.summary.daily_limit !== null) return props.summary.daily_limit;
    if (props.summary.total_available > 0) return props.summary.total_available / props.summary.days_in_month;
    return null;
});

/** Grid cells: null = blank padding, otherwise the day's totals. */
const cells = computed<(DayTotals | null)[]>(() => {
    const list = Object.keys(props.days)
        .sort()
        .map((key) => props.days[key]);
    if (!list.length) return [];

    const [y, m, d] = list[0].date.split('-').map(Number);
    const firstWeekday = (new Date(y, m - 1, d).getDay() + 6) % 7; // Monday = 0

    const result: (DayTotals | null)[] = [...Array(firstWeekday).fill(null), ...list];
    while (result.length % 7 !== 0) result.push(null);
    return result;
});

const selectedDate = ref<string | null>(null);

// Reset the selection when switching months (unless it still belongs to this month).
watch(
    () => props.month,
    () => {
        if (selectedDate.value && !props.days[selectedDate.value]) selectedDate.value = null;
    },
);

const dayNumber = (date: string) => Number(date.split('-')[2]);

const isOver = (day: DayTotals) => dayThreshold.value !== null && day.total_spent > 0 && day.total_spent > dayThreshold.value;

const selectedExpenses = computed(() => props.expenses.filter((e) => e.date === selectedDate.value));
const selectedIncomes = computed(() => props.incomes.filter((i) => i.date === selectedDate.value));
const selectedPlanned = computed(() => props.planned_items.filter((p) => p.due_date === selectedDate.value));
const selectedTotals = computed(() => (selectedDate.value ? props.days[selectedDate.value] : null));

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

function selectDay(date: string) {
    selectedDate.value = selectedDate.value === date ? null : date;
}

function compact(value: number): string {
    if (value >= 100000) return `${(value / 100000).toFixed(value >= 1000000 ? 0 : 1)}L`;
    if (value >= 1000) return `${(value / 1000).toFixed(value >= 10000 ? 0 : 1)}k`;
    return String(Math.round(value));
}
</script>

<template>
    <Head title="Calendar" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <MonthSwitcher :month="month" route-name="calendar" />
                <div class="flex flex-wrap gap-x-4 gap-y-1 text-sm">
                    <span class="text-muted-foreground">
                        Spent <span class="font-semibold tabular-nums text-foreground">{{ formatMoney(summary.spent) }}</span>
                    </span>
                    <span class="text-muted-foreground">
                        Remaining
                        <span
                            class="font-semibold tabular-nums"
                            :class="summary.remaining < 0 ? 'text-red-600 dark:text-red-400' : 'text-foreground'"
                        >
                            {{ formatMoney(summary.remaining) }}
                        </span>
                    </span>
                    <span v-if="summary.daily_limit !== null" class="text-muted-foreground">
                        Daily limit <span class="font-semibold tabular-nums text-foreground">{{ formatMoney(summary.daily_limit) }}</span>
                    </span>
                </div>
            </div>

            <div class="grid gap-4 lg:grid-cols-[1fr_22rem]">
                <!-- Calendar grid -->
                <div class="rounded-xl border border-sidebar-border/70 bg-card p-2 dark:border-sidebar-border sm:p-4">
                    <div class="grid grid-cols-7 gap-1 pb-1 text-center text-[10px] font-medium uppercase text-muted-foreground sm:text-xs">
                        <div v-for="wd in WEEKDAYS" :key="wd">{{ wd }}</div>
                    </div>
                    <div class="grid grid-cols-7 gap-1">
                        <template v-for="(cell, idx) in cells" :key="cell ? cell.date : `blank-${idx}`">
                            <div v-if="!cell" class="min-h-14 sm:min-h-20" />
                            <button
                                v-else
                                type="button"
                                class="flex min-h-14 flex-col items-stretch rounded-md border p-1 text-left transition-colors hover:bg-accent sm:min-h-20 sm:p-1.5"
                                :class="[
                                    isOver(cell) ? 'border-amber-300 bg-amber-50 dark:border-amber-900 dark:bg-amber-950/40' : 'border-border',
                                    selectedDate === cell.date ? 'ring-2 ring-primary' : '',
                                ]"
                                @click="selectDay(cell.date)"
                            >
                                <div class="flex items-center justify-between">
                                    <span
                                        class="flex h-5 w-5 items-center justify-center rounded-full text-[11px] font-medium sm:h-6 sm:w-6 sm:text-xs"
                                        :class="cell.date === today ? 'bg-primary text-primary-foreground' : ''"
                                    >
                                        {{ dayNumber(cell.date) }}
                                    </span>
                                    <span v-if="cell.planned_count" class="h-1.5 w-1.5 rounded-full bg-blue-500" title="Planned items" />
                                </div>
                                <div class="mt-auto space-y-0.5 text-[10px] tabular-nums leading-tight sm:text-xs">
                                    <p v-if="cell.total_spent > 0" class="truncate text-red-600 dark:text-red-400">
                                        <span class="sm:hidden">{{ compact(cell.total_spent) }}</span>
                                        <span class="hidden sm:inline">{{ formatMoney(cell.total_spent) }}</span>
                                    </p>
                                    <p v-if="cell.total_added > 0" class="truncate text-green-600 dark:text-green-400">
                                        <span class="sm:hidden">+{{ compact(cell.total_added) }}</span>
                                        <span class="hidden sm:inline">+{{ formatMoney(cell.total_added) }}</span>
                                    </p>
                                </div>
                            </button>
                        </template>
                    </div>
                    <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1 px-1 text-xs text-muted-foreground">
                        <span class="flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-red-500" /> Spent</span>
                        <span class="flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-green-500" /> Added</span>
                        <span class="flex items-center gap-1"><span class="h-1.5 w-1.5 rounded-full bg-blue-500" /> Planned</span>
                        <span class="flex items-center gap-1">
                            <span class="h-2.5 w-2.5 rounded-sm border border-amber-300 bg-amber-50 dark:border-amber-900 dark:bg-amber-950/40" />
                            Over daily limit
                        </span>
                    </div>
                </div>

                <!-- Day details -->
                <aside class="rounded-xl border border-sidebar-border/70 bg-card p-4 dark:border-sidebar-border">
                    <template v-if="selectedDate && selectedTotals">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h2 class="font-semibold">{{ formatDate(selectedDate) }}</h2>
                                <p class="text-sm text-muted-foreground">
                                    <span class="text-red-600 dark:text-red-400">{{ formatMoney(selectedTotals.total_spent) }} spent</span>
                                    <span v-if="selectedTotals.total_added > 0" class="text-green-600 dark:text-green-400">
                                        · +{{ formatMoney(selectedTotals.total_added) }} added
                                    </span>
                                </p>
                            </div>
                            <button
                                type="button"
                                class="rounded-md p-1 text-muted-foreground hover:bg-accent hover:text-foreground"
                                aria-label="Close"
                                @click="selectedDate = null"
                            >
                                <X class="h-4 w-4" />
                            </button>
                        </div>

                        <Button class="mt-3 w-full" size="sm" @click="openCreate">
                            <Plus class="mr-1 h-4 w-4" />
                            Add expense for this day
                        </Button>

                        <div class="mt-4">
                            <h3 class="text-xs font-medium uppercase text-muted-foreground">Expenses ({{ selectedExpenses.length }})</h3>
                            <ul v-if="selectedExpenses.length" class="divide-y divide-border">
                                <ExpenseRow
                                    v-for="expense in selectedExpenses"
                                    :key="expense.id"
                                    :expense="expense"
                                    actions
                                    @edit="openEdit"
                                    @duplicate="duplicateExpense($event)"
                                    @delete="(e) => (expenseToDelete = e)"
                                />
                            </ul>
                            <p v-else class="mt-1 text-sm text-muted-foreground">No expenses.</p>
                        </div>

                        <div v-if="selectedIncomes.length" class="mt-4">
                            <h3 class="text-xs font-medium uppercase text-muted-foreground">Money added</h3>
                            <ul class="divide-y divide-border">
                                <li v-for="income in selectedIncomes" :key="income.id" class="flex items-center justify-between gap-3 py-2">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-medium">{{ income.source ?? 'Added money' }}</p>
                                        <p v-if="income.note" class="truncate text-xs text-muted-foreground">{{ income.note }}</p>
                                    </div>
                                    <span class="shrink-0 text-sm font-semibold tabular-nums text-green-600 dark:text-green-400">
                                        +{{ formatMoney(income.amount) }}
                                    </span>
                                </li>
                            </ul>
                        </div>

                        <div v-if="selectedPlanned.length" class="mt-4">
                            <h3 class="text-xs font-medium uppercase text-muted-foreground">Planned</h3>
                            <ul class="divide-y divide-border">
                                <li v-for="item in selectedPlanned" :key="item.id" class="flex items-center justify-between gap-3 py-2">
                                    <div class="flex min-w-0 items-center gap-2">
                                        <CalendarClock class="h-4 w-4 shrink-0 text-muted-foreground" />
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-medium" :class="item.status === 'done' ? 'line-through opacity-60' : ''">
                                                {{ item.title }}
                                            </p>
                                            <p class="truncate text-xs text-muted-foreground">
                                                {{ item.status === 'done' ? 'Done' : 'Pending'
                                                }}<span v-if="item.category"> · {{ item.category.name }}</span>
                                            </p>
                                        </div>
                                    </div>
                                    <span class="shrink-0 text-sm font-semibold tabular-nums">{{ formatMoney(item.estimated_amount) }}</span>
                                </li>
                            </ul>
                        </div>
                    </template>
                    <div v-else class="flex h-full min-h-32 flex-col items-center justify-center text-center text-sm text-muted-foreground">
                        <p>Select a day to see its expenses, money added and planned items.</p>
                    </div>
                </aside>
            </div>
        </div>

        <ExpenseFormDialog v-model:open="showAdd" :categories="categories" :expense="editingExpense" :default-date="selectedDate ?? undefined" />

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
