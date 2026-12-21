<script setup lang="ts">
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import ExpenseFormDialog from '@/components/finance/ExpenseFormDialog.vue';
import MonthSwitcher from '@/components/finance/MonthSwitcher.vue';
import StatCard from '@/components/StatCard.vue';
import { Button } from '@/components/ui/button';
import { useExpenseActions } from '@/composables/useExpenseActions';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, formatMoney, todayString } from '@/lib/money';
import ExpenseBulkBar from '@/pages/expenses/components/ExpenseBulkBar.vue';
import ExpenseFilters from '@/pages/expenses/components/ExpenseFilters.vue';
import ExpenseSectionList, { type ExpenseSection } from '@/pages/expenses/components/ExpenseSectionList.vue';
import { type BreadcrumbItem } from '@/types';
import { type Category, type Expense, type MonthSummary, type Tag } from '@/types/finance';
import { Head, router } from '@inertiajs/vue3';
import { Download, Plus } from 'lucide-vue-next';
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
const { duplicateExpense } = useExpenseActions();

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
    searchTimer = setTimeout(applyFilters, 300);
});
let amountTimer: ReturnType<typeof setTimeout> | undefined;
watch([minAmount, maxAmount], () => {
    clearTimeout(amountTimer);
    amountTimer = setTimeout(applyFilters, 300);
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

const sections = computed<ExpenseSection[]>(() => {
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

    const map = new Map<string, ExpenseSection>();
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
    selectedIds.value = allSelected.value ? [] : props.expenses.map((e) => e.id);
}

function toggleSelect(id: number) {
    selectedIds.value = selectedIds.value.includes(id)
        ? selectedIds.value.filter((item) => item !== id)
        : [...selectedIds.value, id];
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

// ConfirmDialog state (replaces browser confirm)
const expenseToDelete = ref<Expense | null>(null);
const deleteBusy = ref(false);
const bulkDeleteOpen = ref(false);

const singleDeleteDescription = computed(() => {
    if (!expenseToDelete.value) return '';
    const label = expenseToDelete.value.note ? `"${expenseToDelete.value.note}"` : 'this expense';
    return `Delete ${label} of ${formatMoney(expenseToDelete.value.amount)}? This action cannot be undone.`;
});

function requestDelete(expense: Expense) {
    expenseToDelete.value = expense;
}

function confirmSingleDelete() {
    if (!expenseToDelete.value) return;
    deleteBusy.value = true;
    router.delete(route('expenses.destroy', { expense: expenseToDelete.value.id }), {
        preserveScroll: true,
        onSuccess: () => (expenseToDelete.value = null),
        onFinish: () => (deleteBusy.value = false),
    });
}

function confirmBulkDelete() {
    if (!selectedIds.value.length) return;
    bulkBusy.value = true;
    router.post(
        route('expenses.bulk-destroy'),
        { ids: selectedIds.value },
        {
            preserveScroll: true,
            onSuccess: () => {
                selectedIds.value = [];
                bulkDeleteOpen.value = false;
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

            <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
                <StatCard label="Spent this month" :value="formatMoney(summary.spent)" />
                <StatCard
                    label="Remaining"
                    :value="formatMoney(summary.remaining)"
                    :tone="summary.remaining < 0 ? 'negative' : 'positive'"
                />
                <StatCard label="Available" :value="formatMoney(summary.total_available)" />
                <StatCard
                    :label="hasFilters ? 'Filtered total' : 'Entries'"
                    :value="hasFilters ? formatMoney(total) : expenses.length"
                />
            </div>

            <ExpenseFilters
                v-model:category-filter="categoryFilter"
                v-model:tag-filter="tagFilter"
                v-model:payment-method-filter="paymentMethodFilter"
                v-model:sort="sort"
                v-model:search="search"
                v-model:from-date="fromDate"
                v-model:to-date="toDate"
                v-model:min-amount="minAmount"
                v-model:max-amount="maxAmount"
                :categories="categories"
                :tags="tags"
                :has-filters="hasFilters"
                @clear="clearFilters"
            />

            <ExpenseBulkBar
                v-if="expenses.length"
                v-model:bulk-category="bulkCategory"
                v-model:bulk-tag="bulkTag"
                :categories="categories"
                :total-count="expenses.length"
                :selected-count="selectedIds.length"
                :all-selected="allSelected"
                :busy="bulkBusy"
                @toggle-all="toggleSelectAll"
                @apply-category="applyBulkCategory"
                @apply-tag="applyBulkTag"
                @delete="bulkDeleteOpen = true"
            />

            <div
                v-if="expenses.length === 0"
                class="rounded-xl border border-dashed border-sidebar-border/70 p-10 text-center dark:border-sidebar-border"
            >
                <p class="text-sm text-muted-foreground">
                    {{ hasFilters ? 'No expenses match your filters.' : 'No expenses recorded for this month yet.' }}
                </p>
                <Button v-if="!hasFilters" variant="outline" class="mt-4" @click="openCreate">
                    <Plus /> Add your first expense
                </Button>
            </div>

            <ExpenseSectionList
                v-else
                :sections="sections"
                :selected-ids="selectedIds"
                @toggle-select="toggleSelect"
                @duplicate="duplicateExpense"
                @edit="openEdit"
                @delete="requestDelete"
            />
        </div>

        <ExpenseFormDialog
            v-model:open="dialogOpen"
            :categories="categories"
            :expense="editing"
            :tags="tags"
            :default-date="defaultDate"
        />

        <ConfirmDialog
            :open="expenseToDelete !== null"
            title="Delete expense"
            :description="singleDeleteDescription"
            :processing="deleteBusy"
            @update:open="(open) => { if (!open) expenseToDelete = null; }"
            @confirm="confirmSingleDelete"
        />

        <ConfirmDialog
            v-model:open="bulkDeleteOpen"
            title="Delete selected expenses"
            :description="`Delete ${selectedIds.length} selected expense(s)? This action cannot be undone.`"
            :processing="bulkBusy"
            @confirm="confirmBulkDelete"
        />
    </AppLayout>
</template>
