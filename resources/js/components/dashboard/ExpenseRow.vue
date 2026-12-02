<script setup lang="ts">
import { formatDate, formatMoney } from '@/lib/money';
import type { Expense } from '@/types/finance';

withDefaults(
    defineProps<{
        expense: Expense;
        showDate?: boolean;
    }>(),
    { showDate: false },
);
</script>

<template>
    <li class="flex items-center justify-between gap-3 py-2">
        <div class="flex min-w-0 items-center gap-3">
            <span class="h-2.5 w-2.5 shrink-0 rounded-full" :style="{ backgroundColor: expense.category?.color ?? '#64748b' }" />
            <div class="min-w-0">
                <p class="truncate text-sm font-medium">{{ expense.category?.name ?? 'Uncategorized' }}</p>
                <p class="truncate text-xs text-muted-foreground">
                    <span v-if="showDate">{{ formatDate(expense.date) }}</span>
                    <span v-if="showDate && expense.note"> · </span>
                    <span v-if="expense.note">{{ expense.note }}</span>
                </p>
            </div>
        </div>
        <span class="shrink-0 text-sm font-semibold tabular-nums">{{ formatMoney(expense.amount) }}</span>
    </li>
</template>
