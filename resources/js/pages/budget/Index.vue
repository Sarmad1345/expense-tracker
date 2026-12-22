<script setup lang="ts">
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import MonthSwitcher from '@/components/finance/MonthSwitcher.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatMoney } from '@/lib/money';
import BudgetOverviewCard from '@/pages/budget/components/BudgetOverviewCard.vue';
import IncomeSection from '@/pages/budget/components/IncomeSection.vue';
import MonthlyBudgetCard from '@/pages/budget/components/MonthlyBudgetCard.vue';
import RecurringIncomeSection from '@/pages/budget/components/RecurringIncomeSection.vue';
import { type BreadcrumbItem } from '@/types';
import { type Income, type MonthSummary, type RecurringIncome } from '@/types/finance';
import { Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps<{
    month: string;
    budget: number;
    previous_budget: number | null;
    previous_remaining: number;
    current_month: string;
    incomes: Income[];
    recurring_incomes: RecurringIncome[];
    summary: MonthSummary;
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Budget & Income', href: '/budget' }];

const incomeToDelete = ref<Income | null>(null);
const recurringToDelete = ref<RecurringIncome | null>(null);
const deleteBusy = ref(false);

function confirmDeleteIncome() {
    if (!incomeToDelete.value) return;
    deleteBusy.value = true;
    router.delete(route('incomes.destroy', { income: incomeToDelete.value.id }), {
        preserveScroll: true,
        onSuccess: () => (incomeToDelete.value = null),
        onFinish: () => (deleteBusy.value = false),
    });
}

function confirmDeleteRecurring() {
    if (!recurringToDelete.value) return;
    deleteBusy.value = true;
    router.delete(route('recurring-incomes.destroy', { recurringIncome: recurringToDelete.value.id }), {
        preserveScroll: true,
        onSuccess: () => (recurringToDelete.value = null),
        onFinish: () => (deleteBusy.value = false),
    });
}
</script>

<template>
    <Head title="Budget & Income" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-4 p-4">
            <MonthSwitcher :month="month" route-name="budget.index" />

            <BudgetOverviewCard :summary="summary" />

            <div class="grid gap-4 lg:grid-cols-2">
                <MonthlyBudgetCard :month="month" :budget="budget" :previous-budget="previous_budget" :previous-remaining="previous_remaining" />
                <IncomeSection :month="month" :incomes="incomes" :total-added="summary.added" @delete="(income) => (incomeToDelete = income)" />
            </div>

            <RecurringIncomeSection
                :recurring-incomes="recurring_incomes"
                :current-month="current_month"
                @delete="(item) => (recurringToDelete = item)"
            />
        </div>

        <ConfirmDialog
            :open="incomeToDelete !== null"
            title="Delete income"
            :description="
                incomeToDelete
                    ? `Delete ${incomeToDelete.source || 'this income'} of ${formatMoney(incomeToDelete.amount)}? This action cannot be undone.`
                    : ''
            "
            :processing="deleteBusy"
            @update:open="
                (open) => {
                    if (!open) incomeToDelete = null;
                }
            "
            @confirm="confirmDeleteIncome"
        />

        <ConfirmDialog
            :open="recurringToDelete !== null"
            title="Delete recurring income"
            :description="recurringToDelete ? `Delete recurring income '${recurringToDelete.source}'? Previously added entries will be kept.` : ''"
            :processing="deleteBusy"
            @update:open="
                (open) => {
                    if (!open) recurringToDelete = null;
                }
            "
            @confirm="confirmDeleteRecurring"
        />
    </AppLayout>
</template>
