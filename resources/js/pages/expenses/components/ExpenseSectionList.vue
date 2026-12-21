<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { formatDate, formatMoney } from '@/lib/money';
import { PAYMENT_METHODS, type Expense } from '@/types/finance';
import { Copy, Pencil, Repeat, Trash2 } from 'lucide-vue-next';

export interface ExpenseSection {
    key: string;
    title: string;
    total: number;
    items: Expense[];
    showDate: boolean;
}

interface Props {
    sections: ExpenseSection[];
    selectedIds: number[];
}

defineProps<Props>();

const emit = defineEmits<{
    (e: 'toggle-select', id: number): void;
    (e: 'duplicate', expense: Expense): void;
    (e: 'edit', expense: Expense): void;
    (e: 'delete', expense: Expense): void;
}>();

const methodLabel = (value: string) => PAYMENT_METHODS.find((m) => m.value === value)?.label ?? value;
</script>

<template>
    <div class="flex flex-col gap-4">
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
                        @change="emit('toggle-select', e.id)"
                    />
                    <span
                        class="size-3 shrink-0 rounded-full"
                        :style="{ backgroundColor: e.category?.color ?? '#94a3b8' }"
                    />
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
                            <span v-if="e.recurring_expense_id" class="inline-flex items-center gap-0.5">
                                <Repeat class="size-3" /> Recurring
                            </span>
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
                        <Button
                            variant="ghost"
                            size="icon"
                            class="size-8"
                            title="Duplicate for today"
                            aria-label="Duplicate"
                            @click="emit('duplicate', e)"
                        >
                            <Copy />
                        </Button>
                        <Button
                            variant="ghost"
                            size="icon"
                            class="size-8"
                            title="Edit expense"
                            aria-label="Edit"
                            @click="emit('edit', e)"
                        >
                            <Pencil />
                        </Button>
                        <Button
                            variant="ghost"
                            size="icon"
                            class="size-8 text-destructive hover:text-destructive"
                            title="Delete expense"
                            aria-label="Delete"
                            @click="emit('delete', e)"
                        >
                            <Trash2 />
                        </Button>
                    </div>
                </li>
            </ul>
        </section>
    </div>
</template>
