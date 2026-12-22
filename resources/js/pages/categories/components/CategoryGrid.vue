<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { formatMoney } from '@/lib/money';
import type { CategoryWithSpent } from '@/pages/categories/components/CategoryFormDialog.vue';
import { Pencil, Trash2 } from 'lucide-vue-next';

interface Props {
    categories: CategoryWithSpent[];
}

defineProps<Props>();

const emit = defineEmits<{
    (e: 'edit', category: CategoryWithSpent): void;
    (e: 'delete', category: CategoryWithSpent): void;
}>();

function limitPct(c: CategoryWithSpent): number {
    if (!c.monthly_limit) return 0;
    return Math.min(100, Math.round((Number(c.spent) / c.monthly_limit) * 100));
}
</script>

<template>
    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
        <div
            v-for="c in categories"
            :key="c.id"
            class="flex flex-col gap-3 rounded-xl border border-sidebar-border/70 bg-card p-4 dark:border-sidebar-border"
        >
            <div class="flex items-start gap-3">
                <span class="mt-1 size-3.5 shrink-0 rounded-full" :style="{ backgroundColor: c.color }" />
                <div class="min-w-0 flex-1">
                    <div class="truncate font-medium">{{ c.name }}</div>
                    <div class="text-xs text-muted-foreground">
                        {{ c.monthly_limit ? `Limit ${formatMoney(c.monthly_limit)}` : 'No monthly limit' }}
                    </div>
                </div>
                <div class="flex shrink-0">
                    <Button variant="ghost" size="icon" class="size-8" title="Edit category" aria-label="Edit" @click="emit('edit', c)">
                        <Pencil />
                    </Button>
                    <Button
                        variant="ghost"
                        size="icon"
                        class="size-8 text-destructive hover:text-destructive"
                        title="Delete category"
                        aria-label="Delete"
                        @click="emit('delete', c)"
                    >
                        <Trash2 />
                    </Button>
                </div>
            </div>
            <div>
                <div class="flex items-baseline justify-between text-sm">
                    <span class="font-semibold">{{ formatMoney(c.spent) }}</span>
                    <span
                        v-if="c.monthly_limit"
                        class="text-xs"
                        :class="c.spent > c.monthly_limit ? 'font-medium text-destructive' : 'text-muted-foreground'"
                    >
                        {{
                            c.spent > c.monthly_limit
                                ? `${formatMoney(c.spent - c.monthly_limit)} over`
                                : `${formatMoney(c.monthly_limit - c.spent)} left`
                        }}
                    </span>
                </div>
                <div v-if="c.monthly_limit" class="mt-2 h-1.5 overflow-hidden rounded-full bg-muted">
                    <div
                        class="h-full rounded-full"
                        :style="{ width: limitPct(c) + '%', backgroundColor: limitPct(c) >= 100 ? '#dc2626' : c.color }"
                    />
                </div>
            </div>
        </div>
    </div>
</template>
