<script setup lang="ts">
import ExpenseFormDialog from '@/components/finance/ExpenseFormDialog.vue';
import MonthSwitcher from '@/components/finance/MonthSwitcher.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, formatMoney, todayString } from '@/lib/money';
import { type BreadcrumbItem } from '@/types';
import { PAYMENT_METHODS, type Category, type Expense, type MonthSummary } from '@/types/finance';
import { Head, router } from '@inertiajs/vue3';
import { Pencil, Plus, Repeat, Search, Trash2, X } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

const props = defineProps<{
    expenses: Expense[];
    categories: Category[];
    filters: { category_id: string | null; search: string | null };
    month: string;
    summary: MonthSummary;
    total: number;
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Expenses', href: '/expenses' }];

const categoryFilter = ref<string>(props.filters.category_id ?? '');
const search = ref<string>(props.filters.search ?? '');

const hasFilters = computed(() => !!props.filters.category_id || !!props.filters.search);

function applyFilters() {
    router.get(
        route('expenses.index'),
        {
            month: props.month,
            ...(categoryFilter.value ? { category_id: categoryFilter.value } : {}),
            ...(search.value.trim() ? { search: search.value.trim() } : {}),
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

let searchTimer: ReturnType<typeof setTimeout> | undefined;
watch(search, () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(applyFilters, 350);
});
watch(categoryFilter, applyFilters);

function clearFilters() {
    categoryFilter.value = '';
    search.value = '';
}

const groups = computed(() => {
    const map = new Map<string, { date: string; total: number; items: Expense[] }>();
    for (const e of props.expenses) {
        let g = map.get(e.date);
        if (!g) {
            g = { date: e.date, total: 0, items: [] };
            map.set(e.date, g);
        }
        g.items.push(e);
        g.total += Number(e.amount);
    }
    return [...map.values()];
});

// New expenses default to today, or the 1st of the viewed month when browsing another month.
const defaultDate = computed(() => {
    const today = todayString();
    return today.startsWith(props.month) ? today : `${props.month}-01`;
});

const methodLabel = (value: string) => PAYMENT_METHODS.find((m) => m.value === value)?.label ?? value;

const dialogOpen = ref(false);
const editing = ref<Expense | null>(null);

function openCreate() {
    editing.value = null;
    dialogOpen.value = true;
}
function openEdit(expense: Expense) {
    editing.value = expense;
    dialogOpen.value = true;
}
function remove(expense: Expense) {
    const label = expense.note ? `"${expense.note}"` : 'this expense';
    if (!confirm(`Delete ${label} of ${formatMoney(expense.amount)}?`)) return;
    router.delete(route('expenses.destroy', { expense: expense.id }), { preserveScroll: true });
}

const selectClass =
    'h-10 rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring';
</script>

<template>
    <Head title="Expenses" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-4 p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <MonthSwitcher :month="month" route-name="expenses.index" :params="{ category_id: filters.category_id, search: filters.search }" />
                <Button @click="openCreate"><Plus /> Add expense</Button>
            </div>

            <!-- Summary strip -->
            <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
                <div class="rounded-xl border border-sidebar-border/70 bg-card p-4 dark:border-sidebar-border">
                    <div class="text-xs text-muted-foreground">Spent this month</div>
                    <div class="mt-1 text-lg font-semibold">{{ formatMoney(summary.spent) }}</div>
                </div>
                <div class="rounded-xl border border-sidebar-border/70 bg-card p-4 dark:border-sidebar-border">
                    <div class="text-xs text-muted-foreground">Remaining</div>
                    <div
                        class="mt-1 text-lg font-semibold"
                        :class="summary.remaining < 0 ? 'text-red-600 dark:text-red-400' : 'text-green-600 dark:text-green-400'"
                    >
                        {{ formatMoney(summary.remaining) }}
                    </div>
                </div>
                <div class="rounded-xl border border-sidebar-border/70 bg-card p-4 dark:border-sidebar-border">
                    <div class="text-xs text-muted-foreground">Available</div>
                    <div class="mt-1 text-lg font-semibold">{{ formatMoney(summary.total_available) }}</div>
                </div>
                <div class="rounded-xl border border-sidebar-border/70 bg-card p-4 dark:border-sidebar-border">
                    <div class="text-xs text-muted-foreground">{{ hasFilters ? 'Filtered total' : 'Entries' }}</div>
                    <div class="mt-1 text-lg font-semibold">{{ hasFilters ? formatMoney(total) : expenses.length }}</div>
                </div>
            </div>

            <!-- Filters -->
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                <select v-model="categoryFilter" :class="selectClass" class="sm:w-52" aria-label="Filter by category">
                    <option value="">All categories</option>
                    <option v-for="c in categories" :key="c.id" :value="String(c.id)">{{ c.name }}</option>
                    <option value="none">Uncategorized</option>
                </select>
                <div class="relative flex-1">
                    <Search class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
                    <Input v-model="search" placeholder="Search notes..." class="pl-9" />
                </div>
                <Button v-if="hasFilters" variant="ghost" size="sm" @click="clearFilters"><X /> Clear</Button>
            </div>

            <!-- List -->
            <div
                v-if="groups.length === 0"
                class="rounded-xl border border-dashed border-sidebar-border/70 p-10 text-center dark:border-sidebar-border"
            >
                <p class="text-sm text-muted-foreground">
                    {{ hasFilters ? 'No expenses match your filters.' : 'No expenses recorded for this month yet.' }}
                </p>
                <Button v-if="!hasFilters" variant="outline" class="mt-4" @click="openCreate"><Plus /> Add your first expense</Button>
            </div>

            <div v-else class="flex flex-col gap-4">
                <section
                    v-for="group in groups"
                    :key="group.date"
                    class="overflow-hidden rounded-xl border border-sidebar-border/70 bg-card dark:border-sidebar-border"
                >
                    <header class="flex items-center justify-between bg-muted/50 px-4 py-2 text-sm">
                        <span class="font-medium">{{ formatDate(group.date) }}</span>
                        <span class="font-semibold">{{ formatMoney(group.total) }}</span>
                    </header>
                    <ul class="divide-y divide-sidebar-border/70 dark:divide-sidebar-border">
                        <li v-for="e in group.items" :key="e.id" class="flex items-center gap-3 px-4 py-3">
                            <span class="size-3 shrink-0 rounded-full" :style="{ backgroundColor: e.category?.color ?? '#94a3b8' }" />
                            <div class="min-w-0 flex-1">
                                <div class="truncate text-sm font-medium">
                                    {{ e.note || e.category?.name || 'Expense' }}
                                </div>
                                <div class="flex flex-wrap items-center gap-x-2 text-xs text-muted-foreground">
                                    <span>{{ e.category?.name ?? 'Uncategorized' }}</span>
                                    <span>·</span>
                                    <span>{{ methodLabel(e.payment_method) }}</span>
                                    <span v-if="e.recurring_expense_id" class="inline-flex items-center gap-0.5"
                                        ><Repeat class="size-3" /> Recurring</span
                                    >
                                </div>
                            </div>
                            <div class="text-sm font-semibold tabular-nums">{{ formatMoney(e.amount) }}</div>
                            <div class="flex shrink-0">
                                <Button variant="ghost" size="icon" class="size-8" aria-label="Edit" @click="openEdit(e)"><Pencil /></Button>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    class="size-8 text-red-600 hover:text-red-700 dark:text-red-400 dark:hover:text-red-300"
                                    aria-label="Delete"
                                    @click="remove(e)"
                                >
                                    <Trash2 />
                                </Button>
                            </div>
                        </li>
                    </ul>
                </section>
            </div>
        </div>

        <ExpenseFormDialog v-model:open="dialogOpen" :categories="categories" :expense="editing" :default-date="defaultDate" />
    </AppLayout>
</template>
