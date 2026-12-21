<script setup lang="ts">
import { Card, CardContent } from '@/components/ui/card';
import type { LucideIcon } from 'lucide-vue-next';

interface Props {
    label: string;
    value: string | number;
    hint?: string;
    icon?: LucideIcon;
    tone?: 'default' | 'positive' | 'negative' | 'warning';
}

withDefaults(defineProps<Props>(), {
    tone: 'default',
});

const valueClasses: Record<NonNullable<Props['tone']>, string> = {
    default: 'text-foreground',
    positive: 'text-emerald-600 dark:text-emerald-400',
    negative: 'text-destructive',
    warning: 'text-amber-600 dark:text-amber-400',
};
</script>

<template>
    <Card>
        <CardContent class="flex items-start justify-between gap-3 p-4">
            <div class="min-w-0 space-y-1">
                <p class="truncate text-xs font-medium text-muted-foreground">
                    {{ label }}
                </p>
                <p class="truncate text-xl font-semibold tracking-tight" :class="valueClasses[tone]">
                    {{ value }}
                </p>
                <p v-if="hint" class="text-xs text-muted-foreground">
                    {{ hint }}
                </p>
            </div>
            <div
                v-if="icon"
                class="flex size-9 shrink-0 items-center justify-center rounded-md bg-muted text-muted-foreground"
            >
                <component :is="icon" class="size-4" />
            </div>
        </CardContent>
    </Card>
</template>
