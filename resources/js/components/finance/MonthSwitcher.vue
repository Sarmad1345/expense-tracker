<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { formatMonth, shiftMonth, todayString } from '@/lib/money';
import { router } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from 'lucide-vue-next';
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        month: string; // "YYYY-MM"
        routeName: string;
        /** Extra query params to keep when switching month (e.g. filters). */
        params?: Record<string, string | number | null | undefined>;
    }>(),
    { params: () => ({}) },
);

const currentMonth = computed(() => todayString().slice(0, 7));
const isCurrent = computed(() => props.month === currentMonth.value);

function go(month: string) {
    const query: Record<string, string | number> = { month };
    for (const [key, value] of Object.entries(props.params)) {
        if (value !== null && value !== undefined && value !== '') query[key] = value;
    }
    router.get(route(props.routeName), query, { preserveState: true, preserveScroll: true });
}
</script>

<template>
    <div class="flex items-center gap-1">
        <Button variant="outline" size="icon" aria-label="Previous month" @click="go(shiftMonth(month, -1))">
            <ChevronLeft />
        </Button>
        <div class="min-w-[9.5rem] px-2 text-center text-sm font-semibold">{{ formatMonth(month) }}</div>
        <Button variant="outline" size="icon" aria-label="Next month" @click="go(shiftMonth(month, 1))">
            <ChevronRight />
        </Button>
        <Button v-if="!isCurrent" variant="ghost" size="sm" class="ml-1" @click="go(currentMonth)">This month</Button>
    </div>
</template>
