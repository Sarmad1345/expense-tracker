<script setup lang="ts">
import { formatMoney } from '@/lib/money';
import type { MonthSummary } from '@/types/finance';
import { computed } from 'vue';

interface Props {
    summary: MonthSummary;
}

const props = defineProps<Props>();

const spentPct = computed(() => {
    if (props.summary.total_available <= 0) return props.summary.spent > 0 ? 100 : 0;
    return Math.min(100, Math.round((props.summary.spent / props.summary.total_available) * 100));
});
</script>

<template>
    <div class="rounded-xl border border-sidebar-border/70 bg-card p-4 dark:border-sidebar-border">
        <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
            <div>
                <div class="text-xs text-muted-foreground">Starting budget</div>
                <div class="mt-1 text-lg font-semibold">{{ formatMoney(summary.budget) }}</div>
            </div>
            <div>
                <div class="text-xs text-muted-foreground">Money added</div>
                <div class="mt-1 text-lg font-semibold text-emerald-600 dark:text-emerald-400">+{{ formatMoney(summary.added) }}</div>
            </div>
            <div>
                <div class="text-xs text-muted-foreground">Spent</div>
                <div class="mt-1 text-lg font-semibold">{{ formatMoney(summary.spent) }}</div>
            </div>
            <div>
                <div class="text-xs text-muted-foreground">Remaining</div>
                <div class="mt-1 text-lg font-semibold" :class="summary.remaining < 0 ? 'text-destructive' : ''">
                    {{ formatMoney(summary.remaining) }}
                </div>
            </div>
        </div>
        <div class="mt-4">
            <div class="h-2 overflow-hidden rounded-full bg-muted">
                <div
                    class="h-full rounded-full transition-all"
                    :class="spentPct >= 100 ? 'bg-red-500' : spentPct >= 80 ? 'bg-amber-500' : 'bg-green-500'"
                    :style="{ width: spentPct + '%' }"
                />
            </div>
            <div class="mt-1 text-xs text-muted-foreground">
                {{ spentPct }}% of {{ formatMoney(summary.total_available) }} used
                <template v-if="summary.udhaar">
                    · includes udhaar {{ summary.udhaar > 0 ? '+' : '-' }} {{ formatMoney(Math.abs(summary.udhaar)) }}
                </template>
                <template v-if="summary.savings_adjustment">
                    · includes savings {{ summary.savings_adjustment > 0 ? '+' : '-' }}
                    {{ formatMoney(Math.abs(summary.savings_adjustment)) }}
                </template>
                <template v-if="summary.daily_limit !== null">
                    · {{ formatMoney(summary.daily_limit) }}/day for {{ summary.days_left }} days left
                </template>
            </div>
        </div>
    </div>
</template>
