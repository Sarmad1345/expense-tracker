<script setup lang="ts">
import MonthSwitcher from '@/components/finance/MonthSwitcher.vue';
import CompletePlanDialog from '@/components/planner/CompletePlanDialog.vue';
import PlannedItemFormDialog from '@/components/planner/PlannedItemFormDialog.vue';
import PlannedItemRow from '@/components/planner/PlannedItemRow.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, formatMoney } from '@/lib/money';
import type { BreadcrumbItem } from '@/types';
import type { Category, MonthSummary, PlannedItem } from '@/types/finance';
import { Head, Link, router } from '@inertiajs/vue3';
import { AlertTriangle, CalendarArrowUp, CalendarClock, Plus, Repeat, Trash2, Undo2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{
    month: string;
    today: string;
    summary: MonthSummary;
    pending: PlannedItem[];
    done: PlannedItem[];
    overdue: PlannedItem[];
    categories: Category[];
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Planner', href: '/planner' }];

const isCurrentMonth = computed(() => props.today.startsWith(props.month));
const overdueTotal = computed(() => props.overdue.reduce((sum, i) => sum + Number(i.estimated_amount), 0));
const projectedNegative = computed(() => props.summary.projected_balance < 0);

/** Pending items for the viewed month, grouped by due date (already sorted asc). */
const groups = computed(() => {
    const map = new Map<string, PlannedItem[]>();
    for (const item of props.pending) {
        const list = map.get(item.due_date) ?? [];
        list.push(item);
        map.set(item.due_date, list);
    }
    return [...map.entries()].map(([date, items]) => ({
        date,
        items,
        total: items.reduce((sum, i) => sum + Number(i.estimated_amount), 0),
        overdue: date < props.today,
    }));
});

function dayLabel(date: string): string {
    if (date === props.today) return 'Today';
    const t = new Date(props.today + 'T00:00:00');
    t.setDate(t.getDate() + 1);
    const tomorrow = `${t.getFullYear()}-${String(t.getMonth() + 1).padStart(2, '0')}-${String(t.getDate()).padStart(2, '0')}`;
    if (date === tomorrow) return 'Tomorrow';
    return formatDate(date);
}

// Dialog state
const formOpen = ref(false);
const editing = ref<PlannedItem | null>(null);
const completeOpen = ref(false);
const completing = ref<PlannedItem | null>(null);

const defaultDate = computed(() => (isCurrentMonth.value ? props.today : `${props.month}-01`));

function openCreate() {
    editing.value = null;
    formOpen.value = true;
}
function openEdit(item: PlannedItem) {
    editing.value = item;
    formOpen.value = true;
}
function openComplete(item: PlannedItem) {
    completing.value = item;
    completeOpen.value = true;
}
function quickComplete(item: PlannedItem) {
    let method = 'cash';
    try {
        const stored = localStorage.getItem('expense_last_payment_method');
        if (stored) method = stored;
    } catch {
        // Ignore storage errors.
    }
    router.post(
        route('planned-items.complete', { plannedItem: item.id }),
        { amount: item.estimated_amount, date: props.today, payment_method: method },
        { preserveScroll: true },
    );
}
function moveOverdueToMonth() {
    router.post(route('planned-items.move-overdue'), { month: props.month }, { preserveScroll: true });
}
function remove(item: PlannedItem) {
    const extra = item.status === 'done' ? ' The recorded expense will be kept.' : '';
    if (!confirm(`Delete "${item.title}"?${extra}`)) return;
    router.delete(route('planned-items.destroy', { plannedItem: item.id }), { preserveScroll: true });
}
function undo(item: PlannedItem) {
    const extra = item.expense ? ' The expense it created will be deleted.' : '';
    if (!confirm(`Move "${item.title}" back to pending?${extra}`)) return;
    router.put(route('planned-items.update', { plannedItem: item.id }), { status: 'pending' }, { preserveScroll: true });
}

function difference(item: PlannedItem): number | null {
    if (!item.expense) return null;
    return Number(item.expense.amount) - Number(item.estimated_amount);
}
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Planner" />

        <div class="mx-auto flex w-full max-w-4xl flex-col gap-6 p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-semibold">Planner</h1>
                    <p class="text-sm text-muted-foreground">Upcoming expenses and what they leave you with.</p>
                </div>
                <div class="flex items-center gap-2">
                    <MonthSwitcher :month="month" route-name="planner.index" />
                    <Button @click="openCreate">
                        <Plus class="size-4" />
                        <span class="hidden sm:inline">Add plan</span>
                    </Button>
                </div>
            </div>

            <!-- Summary cards -->
            <div class="grid gap-3 sm:grid-cols-3">
                <div class="rounded-xl border bg-card p-4">
                    <p class="text-sm text-muted-foreground">Remaining now</p>
                    <p class="mt-1 text-2xl font-semibold tabular-nums" :class="summary.remaining < 0 ? 'text-red-600 dark:text-red-400' : ''">
                        {{ formatMoney(summary.remaining) }}
                    </p>
                    <p class="mt-1 text-xs text-muted-foreground">
                        {{ formatMoney(summary.spent) }} spent of {{ formatMoney(summary.total_available) }}
                    </p>
                </div>
                <div class="rounded-xl border bg-card p-4">
                    <p class="text-sm text-muted-foreground">Planned (pending)</p>
                    <p class="mt-1 text-2xl font-semibold tabular-nums">{{ formatMoney(summary.planned_pending) }}</p>
                    <p class="mt-1 text-xs text-muted-foreground">
                        {{ pending.length }} item{{ pending.length === 1 ? '' : 's' }} in {{ summary.label }}
                    </p>
                </div>
                <div
                    class="rounded-xl border p-4"
                    :class="projectedNegative ? 'border-red-300 bg-red-50 dark:border-red-900 dark:bg-red-950/40' : 'bg-card'"
                >
                    <p class="text-sm text-muted-foreground">Projected end-of-month</p>
                    <p
                        class="mt-1 text-2xl font-semibold tabular-nums"
                        :class="projectedNegative ? 'text-red-600 dark:text-red-400' : 'text-emerald-600 dark:text-emerald-400'"
                    >
                        {{ formatMoney(summary.projected_balance) }}
                    </p>
                    <p class="mt-1 text-xs text-muted-foreground">Remaining minus pending plans</p>
                </div>
            </div>

            <div
                v-if="projectedNegative"
                class="flex items-start gap-2 rounded-lg border border-red-300 bg-red-50 p-3 text-sm text-red-700 dark:border-red-900 dark:bg-red-950/40 dark:text-red-300"
            >
                <AlertTriangle class="mt-0.5 size-4 shrink-0" />
                <span>Planned items exceed your balance by {{ formatMoney(Math.abs(summary.projected_balance)) }}.</span>
            </div>

            <!-- Overdue from earlier months -->
            <section v-if="isCurrentMonth && overdue.length" class="space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="font-semibold text-red-600 dark:text-red-400">Overdue</h2>
                    <div class="flex items-center gap-2">
                        <span class="text-sm text-muted-foreground">{{ formatMoney(overdueTotal) }} · not counted above</span>
                        <Button size="sm" variant="outline" class="h-7 text-xs" @click="moveOverdueToMonth">
                            <CalendarArrowUp class="mr-1 size-3.5" /> Move to today
                        </Button>
                    </div>
                </div>
                <ul class="divide-y rounded-xl border border-red-200 bg-card dark:border-red-900">
                    <PlannedItemRow
                        v-for="item in overdue"
                        :key="item.id"
                        :item="item"
                        overdue
                        @quick-complete="quickComplete(item)"
                        @complete="openComplete(item)"
                        @edit="openEdit(item)"
                        @delete="remove(item)"
                    />
                </ul>
            </section>

            <!-- Pending this month -->
            <section class="space-y-3">
                <h2 class="font-semibold">Pending</h2>

                <div v-if="!pending.length" class="flex flex-col items-center gap-2 rounded-xl border border-dashed p-8 text-center">
                    <CalendarClock class="size-8 text-muted-foreground" />
                    <p class="text-sm text-muted-foreground">Nothing planned for {{ summary.label }}.</p>
                    <Button variant="outline" size="sm" @click="openCreate"><Plus class="size-4" /> Plan an expense</Button>
                </div>

                <div v-for="group in groups" :key="group.date" class="space-y-1">
                    <div class="flex items-baseline justify-between px-1 text-sm">
                        <span class="font-medium" :class="group.overdue ? 'text-red-600 dark:text-red-400' : ''">
                            {{ dayLabel(group.date) }}<span v-if="group.overdue"> · Overdue</span>
                        </span>
                        <span class="tabular-nums text-muted-foreground">{{ formatMoney(group.total) }}</span>
                    </div>
                    <ul class="divide-y rounded-xl border bg-card">
                        <PlannedItemRow
                            v-for="item in group.items"
                            :key="item.id"
                            :item="item"
                            @quick-complete="quickComplete(item)"
                            @complete="openComplete(item)"
                            @edit="openEdit(item)"
                            @delete="remove(item)"
                        />
                    </ul>
                </div>
            </section>

            <!-- Done -->
            <section v-if="done.length" class="space-y-2">
                <h2 class="font-semibold">Done</h2>
                <ul class="divide-y rounded-xl border bg-card">
                    <li v-for="item in done" :key="item.id" class="flex items-center gap-3 px-4 py-3 text-muted-foreground">
                        <div class="min-w-0 flex-1">
                            <p class="truncate line-through">{{ item.title }}</p>
                            <p class="truncate text-xs">
                                <template v-if="item.expense">Paid {{ formatDate(item.expense.date) }}</template>
                                <template v-else>Due {{ formatDate(item.due_date) }} · expense deleted</template>
                                · est. {{ formatMoney(item.estimated_amount) }}
                            </p>
                        </div>
                        <div class="shrink-0 text-right">
                            <p class="font-medium tabular-nums">{{ formatMoney(item.expense?.amount ?? item.estimated_amount) }}</p>
                            <p
                                v-if="difference(item) !== null && difference(item) !== 0"
                                class="text-xs tabular-nums"
                                :class="difference(item)! > 0 ? 'text-red-600 dark:text-red-400' : 'text-emerald-600 dark:text-emerald-400'"
                            >
                                {{ difference(item)! > 0 ? '+' : '−' }}{{ formatMoney(Math.abs(difference(item)!)) }}
                                {{ difference(item)! > 0 ? 'over' : 'under' }}
                            </p>
                            <p v-else-if="difference(item) === 0" class="text-xs">as estimated</p>
                        </div>
                        <div class="flex shrink-0 items-center gap-1">
                            <Button size="icon" variant="ghost" class="size-8" title="Undo (back to pending)" @click="undo(item)">
                                <Undo2 class="size-4" />
                            </Button>
                            <Button size="icon" variant="ghost" class="size-8 hover:text-red-600" title="Delete plan" @click="remove(item)">
                                <Trash2 class="size-4" />
                            </Button>
                        </div>
                    </li>
                </ul>
            </section>

            <p class="flex items-center gap-1.5 text-xs text-muted-foreground">
                <Repeat class="size-3.5" />
                Bills that repeat every month?
                <Link :href="route('recurring.index')" class="underline underline-offset-2 hover:text-foreground">Set up recurring expenses</Link>
            </p>
        </div>

        <PlannedItemFormDialog v-model:open="formOpen" :item="editing" :categories="categories" :default-date="defaultDate" />
        <CompletePlanDialog v-model:open="completeOpen" :item="completing" />
    </AppLayout>
</template>
