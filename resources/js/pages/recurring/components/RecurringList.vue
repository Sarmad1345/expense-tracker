<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { formatDate, formatMoney } from '@/lib/money';
import { PAYMENT_METHODS, type RecurringExpense } from '@/types/finance';
import { CheckCircle2, Pencil, Play, SkipForward, Trash2 } from 'lucide-vue-next';

interface Props {
    items: RecurringExpense[];
    currentMonth: string;
    togglingId: number | null;
}

const props = defineProps<Props>();

const emit = defineEmits<{
    (e: 'toggle', item: RecurringExpense): void;
    (e: 'log-now', item: RecurringExpense): void;
    (e: 'skip-next', item: RecurringExpense): void;
    (e: 'edit', item: RecurringExpense): void;
    (e: 'delete', item: RecurringExpense): void;
}>();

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

const addedThisMonth = (item: RecurringExpense) =>
    (item.frequency ?? 'monthly') === 'monthly' && item.last_generated_month === props.currentMonth;
</script>

<template>
    <ul class="divide-y rounded-xl border bg-card">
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
                :aria-label="item.active ? `Pause ${item.title}` : `Resume ${item.title}`"
                :disabled="togglingId === item.id"
                class="relative inline-flex h-5 w-9 shrink-0 items-center rounded-full transition-colors disabled:opacity-50"
                :class="item.active ? 'bg-primary' : 'bg-input'"
                @click="emit('toggle', item)"
            >
                <span
                    class="inline-block size-4 rounded-full bg-background shadow transition-transform"
                    :class="item.active ? 'translate-x-[18px]' : 'translate-x-0.5'"
                />
            </button>
            <div class="flex shrink-0 items-center gap-1">
                <Button
                    size="icon"
                    variant="ghost"
                    class="size-8"
                    title="Log expense now"
                    aria-label="Log now"
                    @click="emit('log-now', item)"
                >
                    <Play class="size-3.5" />
                </Button>
                <Button
                    size="icon"
                    variant="ghost"
                    class="size-8"
                    title="Skip next"
                    aria-label="Skip next"
                    @click="emit('skip-next', item)"
                >
                    <SkipForward class="size-3.5" />
                </Button>
                <Button
                    size="icon"
                    variant="ghost"
                    class="size-8"
                    title="Edit recurring expense"
                    aria-label="Edit"
                    @click="emit('edit', item)"
                >
                    <Pencil class="size-4" />
                </Button>
                <Button
                    size="icon"
                    variant="ghost"
                    class="size-8 text-muted-foreground hover:text-destructive"
                    title="Delete recurring expense"
                    aria-label="Delete"
                    @click="emit('delete', item)"
                >
                    <Trash2 class="size-4" />
                </Button>
            </div>
        </li>
    </ul>
</template>
