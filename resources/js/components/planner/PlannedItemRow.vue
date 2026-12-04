<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { formatDate, formatMoney } from '@/lib/money';
import type { PlannedItem } from '@/types/finance';
import { Check, Pencil, SlidersHorizontal, Trash2 } from 'lucide-vue-next';

defineProps<{
    item: PlannedItem;
    overdue?: boolean;
    showDate?: boolean;
}>();

defineEmits<{
    (e: 'quickComplete'): void;
    (e: 'complete'): void;
    (e: 'edit'): void;
    (e: 'delete'): void;
}>();
</script>

<template>
    <li class="flex items-center gap-3 px-4 py-3">
        <span class="size-2.5 shrink-0 rounded-full" :style="{ backgroundColor: item.category?.color ?? '#94a3b8' }" />
        <div class="min-w-0 flex-1">
            <p class="truncate font-medium">{{ item.title }}</p>
            <p class="truncate text-xs text-muted-foreground">
                <span v-if="overdue" class="font-medium text-red-600 dark:text-red-400">Overdue · </span>
                <span v-if="showDate || overdue">{{ formatDate(item.due_date) }} · </span>
                {{ item.category?.name ?? 'No category' }}
                <span v-if="item.note"> · {{ item.note }}</span>
            </p>
        </div>
        <span class="shrink-0 font-semibold tabular-nums">{{ formatMoney(item.estimated_amount) }}</span>
        <div class="flex shrink-0 items-center gap-1">
            <Button
                size="sm"
                variant="outline"
                class="h-8 px-2 sm:px-3"
                title="Mark paid as estimated today"
                @click="$emit('quickComplete')"
            >
                <Check class="size-4" />
                <span class="hidden sm:inline">Paid</span>
            </Button>
            <Button
                size="icon"
                variant="ghost"
                class="size-8"
                title="Mark paid with custom amount or date"
                aria-label="Custom payment"
                @click="$emit('complete')"
            >
                <SlidersHorizontal class="size-4" />
            </Button>
            <Button size="icon" variant="ghost" class="size-8" title="Edit" @click="$emit('edit')">
                <Pencil class="size-4" />
            </Button>
            <Button size="icon" variant="ghost" class="size-8 text-muted-foreground hover:text-red-600" title="Delete" @click="$emit('delete')">
                <Trash2 class="size-4" />
            </Button>
        </div>
    </li>
</template>
