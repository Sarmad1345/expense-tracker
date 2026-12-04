<script setup lang="ts">
import ExpenseFormDialog from '@/components/finance/ExpenseFormDialog.vue';
import MonthSwitcher from '@/components/finance/MonthSwitcher.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useExpenseActions } from '@/composables/useExpenseActions';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, formatMoney, todayString } from '@/lib/money';
import { type BreadcrumbItem } from '@/types';
import { PAYMENT_METHODS, type Category, type Expense, type MonthSummary, type Tag } from '@/types/finance';
import { Head, router } from '@inertiajs/vue3';
import { Copy, Download, Pencil, Plus, Repeat, Search, Trash2, X } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

interface Filters {
    category_id: string | null;
    search: string | null;
    tag_id: string | null;
    min_amount: string | null;
    max_amount: string | null;
    from: string | null;
    to: string | null;
    payment_method: string | null;
    sort?: string | null;
}

const props = defineProps<{
    expenses: Expense[];
    categories: Category[];
    tags: Tag[];
    filters: Filters;
    month: string;
    summary: MonthSummary;
    total: number;
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Expenses', href: '/expenses' }];
const { duplicateExpense, deleteExpense } = useExpenseActions();

const categoryFilter = ref<string>(props.filters.category_id ?? '');
const tagFilter = ref<string>(props.filters.tag_id ?? '');
const search = ref<string>(props.filters.search ?? '');
const minAmount = ref<string>(props.filters.min_amount ?? '');
const maxAmount = ref<string>(props.filters.max_amount ?? '');
const fromDate = ref<string>(props.filters.from ?? '');
const toDate = ref<string>(props.filters.to ?? '');
const paymentMethodFilter = ref<string>(props.filters.payment_method ?? '');
const sort = ref<string>(props.filters.sort ?? 'date_desc');

const hasFilters = computed(
    () =>
        !!props.filters.category_id ||
        !!props.filters.search ||
        !!props.filters.tag_id ||
        !!props.filters.min_amount ||
        !!props.filters.max_amount ||
        !!props.filters.from ||
        !!props.filters.to ||
        !!props.filters.payment_method,
);

const monthParams = computed(() => ({
    ...(categoryFilter.value ? { category_id: categoryFilter.value } : {}),
    ...(tagFilter.value ? { tag_id: tagFilter.value } : {}),
    ...(search.value.trim() ? { search: search.value.trim() } : {}),
    ...(minAmount.value ? { min_amount: minAmount.value } : {}),
    ...(maxAmount.value ? { max_amount: maxAmount.value } : {}),
    ...(paymentMethodFilter.value ? { payment_method: paymentMethodFilter.value } : {}),
    ...(sort.value && sort.value !== 'date_desc' ? { sort: sort.value } : {}),
}));

function currentParams() {
    return {
        month: props.month,
        ...monthParams.value,
        ...(fromDate.value ? { from: fromDate.value } : {}),
        ...(toDate.value ? { to: toDate.value } : {}),
    };
}

function applyFilters() {
    router.get(route('expenses.index'), currentParams(), { preserveState: true, preserveScroll: true, replace: true });
}

let searchTimer: ReturnType<typeof setTimeout> | undefined;
watch(search, () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(applyFilters, 350);
});
let amountTimer: ReturnType<typeof setTimeout> | undefined;
watch([minAmount, maxAmount], () => {
    clearTimeout(amountTimer);
    amountTimer = setTimeout(applyFilters, 350);
});
watch([categoryFilter, tagFilter, fromDate, toDate, paymentMethodFilter, sort], applyFilters);

function clearFilters() {
    categoryFilter.value = '';
    tagFilter.value = '';
    search.value = '';
    minAmount.value = '';
    maxAmount.value = '';
    fromDate.value = '';
    toDate.value = '';
    paymentMethodFilter.value = '';
    sort.value = 'date_desc';
}

function exportCsv() {
    window.location.href = route('expenses.export', currentParams());
}

const isDateSorted = computed(() => sort.value === 'date_desc' || sort.value === 'date_asc');

const sections = computed(() => {
    if (!isDateSorted.value) {
        return [
            {
                key: sort.value,
                title: sort.value === 'amount_desc' ? 'Highest to lowest' : 'Lowest to highest',
                total: props.total,
                items: props.expenses,
                showDate: true,
            },
        ];
    }

    const map = new Map<string, { key: string; title: string; total: number; items: Expense[]; showDate: boolean }>();
    for (const e of props.expenses) {
        let g = map.get(e.date);
        if (!g) {
            g = { key: e.date, title: formatDate(e.date), total: 0, items: [], showDate: false };
            map.set(e.date, g);
        }
        g.items.push(e);
        g.total += Number(e.amount);
    }
    return [...map.values()];
});

// Bulk selection & actions
const selectedIds = ref<number[]>([]);
const bulkCategory = ref<string>('');
const bulkTag = ref<string>('');
const bulkBusy = ref(false);

watch(
    () => props.expenses,
    () => {
        selectedIds.value = [];
    },
);

const allSelected = computed(() => props.expenses.length > 0 && selectedIds.value.length === props.expenses.length);

function toggleSelectAll() {
    if (allSelected.value) {
        selectedIds.value = [];
    } else {
        selectedIds.value = props.expenses.map((e) => e.id);
    }
}

function toggleSelect(id: number) {
    if (selectedIds.value.includes(id)) {
        selectedIds.value = selectedIds.value.filter((item) => item !== id);
    } else {
        selectedIds.value = [...selectedIds.value, id];
    }
}

function bulkDelete() {
    if (!selectedIds.value.length) return;
    if (!confirm(`Delete ${selectedIds.value.length} selected expense(s)?`)) return;
    bulkBusy.value = true;
    router.post(
        route('expenses.bulk-destroy'),
        { ids: selectedIds.value },
        {
            preserveScroll: true,
            onSuccess: () => (selectedIds.value = []),
            onFinish: () => (bulkBusy.value = false),
        },
    );
}

function applyBulkCategory() {
    if (!selectedIds.value.length || bulkCategory.value === '') return;
    bulkBusy.value = true;
    router.post(
        route('expenses.bulk-update'),
        {
            ids: selectedIds.value,
            set_category: true,
            category_id: bulkCategory.value === 'none' ? null : Number(bulkCategory.value),
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                bulkCategory.value = '';
                selectedIds.value = [];
            },
            onFinish: () => (bulkBusy.value = false),
        },
    );
}

function applyBulkTag() {
    const tag = bulkTag.value.trim();
    if (!selectedIds.value.length || !tag) return;
    bulkBusy.value = true;
    router.post(
        route('expenses.bulk-update'),
        {
            ids: selectedIds.value,
            add_tags: tag
                .split(',')
                .map((t) => t.trim())
                .filter(Boolean)
                .slice(0, 10),
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                bulkTag.value = '';
                selectedIds.value = [];
            },
            onFinish: () => (bulkBusy.value = false),
        },
    );
}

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

const selectClass =
    'h-10 rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring';
</script>

<template>
    <Head title="Expenses" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-4 p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <MonthSwitcher :month="month" route-name="expenses.index" :params="monthParams" />
                <div class="flex gap-2">
                    <Button variant="outline" @click="exportCsv"><Download /> Export CSV</Button>
                    <Button @click="openCreate"><Plus /> Add expense</Button>
                </div>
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
            <div class="flex flex-col gap-2">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <select v-model="categoryFilter" :class="selectClass" class="sm:w-44" aria-label="Filter by category">
                        <option value="">All categories</option>
                        <option v-for="c in categories" :key="c.id" :value="String(c.id)">{{ c.name }}</option>
                        <option value="none">Uncategorized</option>
                    </select>
                    <select v-model="tagFilter" :class="selectClass" class="sm:w-36" aria-label="Filter by tag">
                        <option value="">All tags</option>
                        <option v-for="t in tags" :key="t.id" :value="String(t.id)">{{ t.name }}</option>
                    </select>
                    <select v-model="paymentMethodFilter" :class="selectClass" class="sm:w-40" aria-label="Filter by payment method">
                        <option value="">All payment methods</option>
                        <option v-for="m in PAYMENT_METHODS" :key="m.value" :value="m.value">{{ m.label }}</option>
                    </select>
                    <select v-model="sort" :class="selectClass" class="sm:w-40" aria-label="Sort expenses">
                        <option value="date_desc">Newest first</option>
                        <option value="date_asc">Oldest first</option>
                        <option value="amount_desc">Highest amount</option>
                        <option value="amount_asc">Lowest amount</option>
                    </select>
                    <div class="relative flex-1">
                        <Search class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
                        <Input v-model="search" placeholder="Search notes, categories, tags..." class="pl-9" />
                    </div>
                    <Button v-if="hasFilters" variant="ghost" size="sm" @click="clearFilters"><X /> Clear</Button>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <Input v-model="fromDate" type="date" class="w-auto" aria-label="From date" />
                    <span class="text-sm text-muted-foreground">to</span>
                    <Input v-model="toDate" type="date" class="w-auto" aria-label="To date" />
                    <Input v-model="minAmount" type="number" inputmode="decimal" placeholder="Min amount" class="w-32" aria-label="Minimum amount" />
                    <Input v-model="maxAmount" type="number" inputmode="decimal" placeholder="Max amount" class="w-32" aria-label="Maximum amount" />
                </div>
            </div>

            <!-- Bulk toolbar -->
            <div v-if="expenses.length" class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-sidebar-border/70 bg-card px-4 py-2.5 text-sm dark:border-sidebar-border">
                <label class="flex cursor-pointer items-center gap-2 font-medium">
                    <input type="checkbox" :checked="allSelected" class="size-4 rounded border-input" @change="toggleSelectAll" />
                    <span>{{ selectedIds.length ? `${selectedIds.length} selected` : `Select all (${expenses.length})` }}</span>
                </label>

                <div v-if="selectedIds.length" class="flex flex-wrap items-center gap-2">
                    <div class="flex items-center gap-1">
                        <select v-model="bulkCategory" class="h-8 rounded-md border border-input bg-background px-2 text-xs" aria-label="Bulk set category">
                            <option value="">Set category...</option>
                            <option value="none">Uncategorized</option>
                            <option v-for="c in categories" :key="c.id" :value="String(c.id)">{{ c.name }}</option>
                        </select>
                        <Button size="sm" variant="outline" class="h-8" :disabled="bulkBusy || bulkCategory === ''" @click="applyBulkCategory">
                            Apply
                        </Button>
                    </div>

                    <div class="flex items-center gap-1">
                        <Input v-model="bulkTag" placeholder="Add tag..." class="h-8 w-28 text-xs" aria-label="Bulk add tag" />
                        <Button size="sm" variant="outline" class="h-8" :disabled="bulkBusy || !bulkTag.trim()" @click="applyBulkTag">
                            Tag
                        </Button>
                    </div>

                    <Button size="sm" variant="destructive" class="h-8" :disabled="bulkBusy" @click="bulkDelete">
                        <Trash2 class="mr-1 size-3.5" /> Delete
                    </Button>
                </div>
            </div>

            <!-- List -->
            <div
                v-if="expenses.length === 0"
                class="rounded-xl border border-dashed border-sidebar-border/70 p-10 text-center dark:border-sidebar-border"
            >
                <p class="text-sm text-muted-foreground">
                    {{ hasFilters ? 'No expenses match your filters.' : 'No expenses recorded for this month yet.' }}
                </p>
                <Button v-if="!hasFilters" variant="outline" class="mt-4" @click="openCreate"><Plus /> Add your first expense</Button>
            </div>

            <!-- Grouped or amount-sorted sections -->
            <div v-else class="flex flex-col gap-4">
                <section
                    v-for="section in sections"
                    :key="section.key"
                    class="overflow-hidden rounded-xl border border-sidebar-border/70 bg-card dark:border-sidebar-border"
                >
                    <header class="flex items-center justify-between bg-muted/50 px-4 py-2 text-sm">
                        <span class="font-medium">{{ section.title }}</span>
                        <span class="font-semibold">{{ formatMoney(section.total) }}</span>
                    </header>
                    <ul class="divide-y divide-sidebar-border/70 dark:divide-sidebar-border">
                        <li v-for="e in section.items" :key="e.id" class="flex items-center gap-3 px-4 py-3">
                            <input
                                type="checkbox"
                                :checked="selectedIds.includes(e.id)"
                                class="size-4 shrink-0 rounded border-input"
                                :aria-label="`Select ${e.note || e.category?.name || 'expense'}`"
                                @change="toggleSelect(e.id)"
                            />
                            <span class="size-3 shrink-0 rounded-full" :style="{ backgroundColor: e.category?.color ?? '#94a3b8' }" />
                            <div class="min-w-0 flex-1">
                                <div class="truncate text-sm font-medium">
                                    {{ e.note || e.category?.name || 'Expense' }}
                                </div>
                                <div class="flex flex-wrap items-center gap-x-2 text-xs text-muted-foreground">
                                    <template v-if="section.showDate">
                                        <span>{{ formatDate(e.date) }}</span>
                                        <span>·</span>
                                    </template>
                                    <span>{{ e.category?.name ?? 'Uncategorized' }}</span>
                                    <span>·</span>
                                    <span>{{ methodLabel(e.payment_method) }}</span>
                                    <span v-if="e.recurring_expense_id" class="inline-flex items-center gap-0.5"
                                        ><Repeat class="size-3" /> Recurring</span
                                    >
                                </div>
                                <div v-if="e.tags?.length" class="mt-1 flex flex-wrap gap-1">
                                    <span
                                        v-for="t in e.tags"
                                        :key="t.id"
                                        class="rounded-full bg-muted px-2 py-0.5 text-[11px] text-muted-foreground"
                                    >
                                        {{ t.name }}
                                    </span>
                                </div>
                            </div>
                            <div class="text-sm font-semibold tabular-nums">{{ formatMoney(e.amount) }}</div>
                            <div class="flex shrink-0">
                                <Button variant="ghost" size="icon" class="size-8" title="Duplicate for today" aria-label="Duplicate" @click="duplicateExpense(e)"
                                    ><Copy
                                /></Button>
                                <Button variant="ghost" size="icon" class="size-8" aria-label="Edit" @click="openEdit(e)"><Pencil /></Button>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    class="size-8 text-red-600 hover:text-red-700 dark:text-red-400 dark:hover:text-red-300"
                                    aria-label="Delete"
                                    @click="deleteExpense(e)"
                                >
                                    <Trash2 />
                                </Button>
                            </div>
                        </li>
                    </ul>
                </section>
            </div>
        </div>

        <ExpenseFormDialog v-model:open="dialogOpen" :categories="categories" :expense="editing" :tags="tags" :default-date="defaultDate" />
    </AppLayout>
</template>
