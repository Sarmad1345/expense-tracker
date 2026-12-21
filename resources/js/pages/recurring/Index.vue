<script setup lang="ts">
import RecurringFormDialog from '@/components/planner/RecurringFormDialog.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, formatMoney } from '@/lib/money';
import type { BreadcrumbItem } from '@/types';
import { PAYMENT_METHODS, type Category, type RecurringExpense } from '@/types/finance';
import { Head, router } from '@inertiajs/vue3';
import { CheckCircle2, Pencil, Play, Plus, Repeat, SkipForward, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';

const props = defineProps<{
    items: RecurringExpense[];
    categories: Category[];
    monthly_total: number;
    current_month: string;
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Recurring', href: '/recurring' }];

const formOpen = ref(false);
const editing = ref<RecurringExpense | null>(null);
const toggling = ref<number | null>(null);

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

function remove(item: RecurringExpense) {
    if (!confirm(`Delete "${item.title}"? Expenses already added from it will be kept.`)) return;
    router.delete(route('recurring.destroy', { recurringExpense: item.id }), { preserveScroll: true });
}

function methodLabel(value: string): string {
    return PAYMENT_METHODS.find((m) => m.value === value)?.label ?? value;
}

function ordinal(n: number): string {
    const s = ['th', 'st', 'nd', 'rd'];
    const v = n % 100;
    return n + (s[(v - 20) % 10] || s[v] || s[0]);
}

function scheduleLabel(item: RecurringExpense): string {
    const freq = item.frequency ?? 'monthly';
    if (freq === 'monthly') return `Every month on the ${ordinal(item.day_of_month)}`;
    const prefix = freq === 'weekly' ? 'Weekly' : freq === 'biweekly' ? 'Every 2 weeks' : 'Yearly';
    return item.next_run_date ? `${prefix} · next ${formatDate(item.next_run_date)}` : prefix;
}

const addedThisMonth = (item: RecurringExpense) => (item.frequency ?? 'monthly') === 'monthly' && item.last_generated_month === props.current_month;
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Recurring expenses" />

        <div class="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-semibold">Recurring expenses</h1>
                    <p class="text-sm text-muted-foreground">Bills that repeat weekly, bi-weekly, monthly, or yearly — added automatically.</p>
                </div>
                <Button @click="openCreate">
                    <Plus class="size-4" />
                    Add recurring
                </Button>
            </div>

            <div class="rounded-xl border bg-card p-4">
                <p class="text-sm text-muted-foreground">Estimated monthly total (active)</p>
                <p class="mt-1 text-2xl font-semibold tabular-nums">{{ formatMoney(monthly_total) }}</p>
                <p class="mt-1 text-xs text-muted-foreground">
                    Each active item is added as an expense once its due date arrives, or log/skip manually anytime.
                </p>
            </div>

            <div v-if="!items.length" class="flex flex-col items-center gap-2 rounded-xl border border-dashed p-8 text-center">
                <Repeat class="size-8 text-muted-foreground" />
                <p class="text-sm text-muted-foreground">No recurring expenses yet. Add rent, internet, subscriptions…</p>
                <Button variant="outline" size="sm" @click="openCreate"><Plus class="size-4" /> Add recurring</Button>
            </div>

            <ul v-else class="divide-y rounded-xl border bg-card">
                <li
                    v-for="item in items"
                    :key="item.id"
                    class="flex flex-wrap items-center gap-3 px-4 py-3"
                    :class="!item.active ? 'opacity-60' : ''"
                >
                    <span class="size-2.5 shrink-0 rounded-full" :style="{ backgroundColor: item.category?.color ?? '#94a3b8' }" />
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-medium">{{ item.title }}</p>
                        <p class="truncate text-xs text-muted-foreground">
                            {{ scheduleLabel(item) }} · {{ item.category?.name ?? 'No category' }} ·
                            {{ methodLabel(item.payment_method) }}
                        </p>
                        <p
                            v-if="item.active && addedThisMonth(item)"
                            class="mt-0.5 flex items-center gap-1 text-xs text-emerald-600 dark:text-emerald-400"
                        >
                            <CheckCircle2 class="size-3" /> Added this month
                        </p>
                    </div>
                    <span class="shrink-0 font-semibold tabular-nums">{{ formatMoney(item.amount) }}</span>
                    <button
                        type="button"
                        role="switch"
                        :aria-checked="item.active"
                        :title="item.active ? 'Pause' : 'Resume'"
                        :disabled="toggling === item.id"
                        class="relative inline-flex h-5 w-9 shrink-0 items-center rounded-full transition-colors disabled:opacity-50"
                        :class="item.active ? 'bg-primary' : 'bg-input'"
                        @click="toggleActive(item)"
                    >
                        <span
                            class="inline-block size-4 rounded-full bg-background shadow transition-transform"
                            :class="item.active ? 'translate-x-[18px]' : 'translate-x-0.5'"
                        />
                    </button>
                    <div class="flex shrink-0 items-center gap-1">
                        <Button size="icon" variant="ghost" class="size-8" title="Log expense now" aria-label="Log now" @click="logNow(item)">
                            <Play class="size-3.5" />
                        </Button>
                        <Button size="icon" variant="ghost" class="size-8" title="Skip next" aria-label="Skip next" @click="skipNext(item)">
                            <SkipForward class="size-3.5" />
                        </Button>
                        <Button size="icon" variant="ghost" class="size-8" title="Edit" @click="openEdit(item)">
                            <Pencil class="size-4" />
                        </Button>
                        <Button
                            size="icon"
                            variant="ghost"
                            class="size-8 text-muted-foreground hover:text-red-600"
                            title="Delete"
                            @click="remove(item)"
                        >
                            <Trash2 class="size-4" />
                        </Button>
                    </div>
                </li>
            </ul>
        </div>

        <RecurringFormDialog v-model:open="formOpen" :item="editing" :categories="categories" />
    </AppLayout>
</template>
