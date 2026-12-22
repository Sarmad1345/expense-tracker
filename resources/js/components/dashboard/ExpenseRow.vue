<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { formatDate, formatMoney } from '@/lib/money';
import type { Expense } from '@/types/finance';
import { Copy, Pencil, Trash2 } from 'lucide-vue-next';

withDefaults(
    defineProps<{
        expense: Expense;
        showDate?: boolean;
        actions?: boolean;
    }>(),
    { showDate: false, actions: false },
);

defineEmits<{
    (e: 'edit', expense: Expense): void;
    (e: 'duplicate', expense: Expense): void;
    (e: 'delete', expense: Expense): void;
}>();
</script>

<template>
    <li class="flex items-center justify-between gap-2 py-2">
        <div class="flex min-w-0 flex-1 items-center gap-3">
            <span class="h-2.5 w-2.5 shrink-0 rounded-full" :style="{ backgroundColor: expense.category?.color ?? '#64748b' }" />
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-medium">{{ expense.category?.name ?? 'Uncategorized' }}</p>
                <p class="truncate text-xs text-muted-foreground">
                    <span v-if="showDate">{{ formatDate(expense.date) }}</span>
                    <span v-if="showDate && expense.note"> · </span>
                    <span v-if="expense.note">{{ expense.note }}</span>
                </p>
            </div>
        </div>
        <span class="shrink-0 text-sm font-semibold tabular-nums">{{ formatMoney(expense.amount) }}</span>
        <div v-if="actions" class="flex shrink-0 items-center">
            <Button
                variant="ghost"
                size="icon"
                class="size-7"
                title="Duplicate for today"
                aria-label="Duplicate"
                @click="$emit('duplicate', expense)"
            >
                <Copy class="size-3.5" />
            </Button>
            <Button variant="ghost" size="icon" class="size-7" title="Edit" aria-label="Edit" @click="$emit('edit', expense)">
                <Pencil class="size-3.5" />
            </Button>
            <Button
                variant="ghost"
                size="icon"
                class="size-7 text-red-600 hover:text-red-700 dark:text-red-400 dark:hover:text-red-300"
                title="Delete"
                aria-label="Delete"
                @click="$emit('delete', expense)"
            >
                <Trash2 class="size-3.5" />
            </Button>
        </div>
    </li>
</template>
