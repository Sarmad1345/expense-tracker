<script setup lang="ts">
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import PageHeader from '@/components/PageHeader.vue';
import RecurringFormDialog from '@/components/planner/RecurringFormDialog.vue';
import StatCard from '@/components/StatCard.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatMoney } from '@/lib/money';
import RecurringList from '@/pages/recurring/components/RecurringList.vue';
import type { BreadcrumbItem } from '@/types';
import { type Category, type RecurringExpense } from '@/types/finance';
import { Head, router } from '@inertiajs/vue3';
import { Plus, Repeat } from 'lucide-vue-next';
import { ref } from 'vue';

defineProps<{
    items: RecurringExpense[];
    categories: Category[];
    monthly_total: number;
    current_month: string;
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Recurring', href: '/recurring' }];

const formOpen = ref(false);
const editing = ref<RecurringExpense | null>(null);
const toggling = ref<number | null>(null);
const itemToDelete = ref<RecurringExpense | null>(null);
const deleteBusy = ref(false);

function openCreate() {
    editing.value = null;
    formOpen.value = true;
}

function openEdit(item: RecurringExpense) {
    editing.value = item;
    formOpen.value = true;
}

function toggleActive(item: RecurringExpense) {
    toggling.value = item.id;
    router.put(
        route('recurring.update', { recurringExpense: item.id }),
        {
            title: item.title,
            amount: item.amount,
            frequency: item.frequency ?? 'monthly',
            day_of_month: item.day_of_month,
            next_run_date: item.next_run_date ?? null,
            category_id: item.category_id,
            payment_method: item.payment_method,
            active: !item.active,
        },
        { preserveScroll: true, onFinish: () => (toggling.value = null) },
    );
}

function logNow(item: RecurringExpense) {
    router.post(route('recurring.log-now', { recurringExpense: item.id }), {}, { preserveScroll: true });
}

function skipNext(item: RecurringExpense) {
    router.post(route('recurring.skip-next', { recurringExpense: item.id }), {}, { preserveScroll: true });
}

function confirmDelete() {
    if (!itemToDelete.value) return;
    deleteBusy.value = true;
    router.delete(route('recurring.destroy', { recurringExpense: itemToDelete.value.id }), {
        preserveScroll: true,
        onSuccess: () => (itemToDelete.value = null),
        onFinish: () => (deleteBusy.value = false),
    });
}
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Recurring expenses" />

        <div class="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4">
            <PageHeader
                title="Recurring expenses"
                description="Bills that repeat weekly, bi-weekly, monthly, or yearly — added automatically."
            >
                <template #actions>
                    <Button @click="openCreate">
                        <Plus class="size-4" />
                        Add recurring
                    </Button>
                </template>
            </PageHeader>

            <StatCard
                label="Estimated monthly total (active)"
                :value="formatMoney(monthly_total)"
                hint="Each active item is added as an expense once its due date arrives, or log/skip manually anytime."
                :icon="Repeat"
            />

            <div v-if="!items.length" class="flex flex-col items-center gap-2 rounded-xl border border-dashed p-8 text-center">
                <Repeat class="size-8 text-muted-foreground" />
                <p class="text-sm text-muted-foreground">No recurring expenses yet. Add rent, internet, subscriptions…</p>
                <Button variant="outline" size="sm" @click="openCreate">
                    <Plus class="size-4" /> Add recurring
                </Button>
            </div>

            <RecurringList
                v-else
                :items="items"
                :current-month="current_month"
                :toggling-id="toggling"
                @toggle="toggleActive"
                @log-now="logNow"
                @skip-next="skipNext"
                @edit="openEdit"
                @delete="(item) => (itemToDelete = item)"
            />
        </div>

        <RecurringFormDialog v-model:open="formOpen" :item="editing" :categories="categories" />

        <ConfirmDialog
            :open="itemToDelete !== null"
            title="Delete recurring expense"
            :description="itemToDelete ? `Delete '${itemToDelete.title}'? Expenses already added from it will be kept.` : ''"
            :processing="deleteBusy"
            @update:open="(open) => { if (!open) itemToDelete = null; }"
            @confirm="confirmDelete"
        />
    </AppLayout>
</template>
