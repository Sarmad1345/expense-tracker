<script setup lang="ts">
import { formatMoney } from '@/lib/money';
import { AlertTriangle } from 'lucide-vue-next';

export interface BudgetAlert {
    level: 'warning' | 'danger';
    name: string;
    spent: number;
    limit: number;
    percent: number;
}

defineProps<{
    alerts: BudgetAlert[];
}>();
</script>

<template>
    <ul v-if="alerts.length" class="space-y-2">
        <li
            v-for="a in alerts"
            :key="a.name"
            class="flex items-start gap-3 rounded-xl border p-3 text-sm"
            :class="
                a.level === 'danger'
                    ? 'border-red-300 bg-red-50 text-red-800 dark:border-red-900 dark:bg-red-950/50 dark:text-red-200'
                    : 'border-amber-300 bg-amber-50 text-amber-900 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200'
            "
        >
            <AlertTriangle class="mt-0.5 h-4 w-4 shrink-0" />
            <p>
                <span class="font-medium">{{ a.name }}: {{ a.percent }}% used.</span>
                {{ formatMoney(a.spent) }} of {{ formatMoney(a.limit) }}
            </p>
        </li>
    </ul>
</template>
