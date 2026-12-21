<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { PAYMENT_METHODS, type Category, type Tag } from '@/types/finance';
import { Search, X } from 'lucide-vue-next';

interface Props {
    categories: Category[];
    tags: Tag[];
    hasFilters: boolean;
}

defineProps<Props>();

const categoryFilter = defineModel<string>('categoryFilter', { required: true });
const tagFilter = defineModel<string>('tagFilter', { required: true });
const paymentMethodFilter = defineModel<string>('paymentMethodFilter', { required: true });
const sort = defineModel<string>('sort', { required: true });
const search = defineModel<string>('search', { required: true });
const fromDate = defineModel<string>('fromDate', { required: true });
const toDate = defineModel<string>('toDate', { required: true });
const minAmount = defineModel<string>('minAmount', { required: true });
const maxAmount = defineModel<string>('maxAmount', { required: true });

const emit = defineEmits<{
    (e: 'clear'): void;
}>();

const selectClass =
    'h-10 rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring';
</script>

<template>
    <div class="flex flex-col gap-2">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
            <select v-model="categoryFilter" :class="selectClass" class="sm:w-44" aria-label="Filter by category">
                <option value="">All categories</option>
                <option v-for="c in categories" :key="c.id" :value="String(c.id)">{{ c.name }}</option>
                <option value="none">Uncategorized</option>
            </select>
            <select v-model="tagFilter" :class="selectClass" class="sm:w-36" aria-label="Filter by tag">
                <option value="">All tags</option>
                <option v-for="t in tags" :key="t.id" :value="String(t.id)">{{ t.name }}</option>
            </select>
            <select v-model="paymentMethodFilter" :class="selectClass" class="sm:w-40" aria-label="Filter by payment method">
                <option value="">All payment methods</option>
                <option v-for="m in PAYMENT_METHODS" :key="m.value" :value="m.value">{{ m.label }}</option>
            </select>
            <select v-model="sort" :class="selectClass" class="sm:w-40" aria-label="Sort expenses">
                <option value="date_desc">Newest first</option>
                <option value="date_asc">Oldest first</option>
                <option value="amount_desc">Highest amount</option>
                <option value="amount_asc">Lowest amount</option>
            </select>
            <div class="relative flex-1">
                <Search class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
                <Input v-model="search" placeholder="Search notes, categories, tags..." class="pl-9" />
            </div>
            <Button v-if="hasFilters" variant="ghost" size="sm" @click="emit('clear')">
                <X /> Clear
            </Button>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <Input v-model="fromDate" type="date" class="w-auto" aria-label="From date" />
            <span class="text-sm text-muted-foreground">to</span>
            <Input v-model="toDate" type="date" class="w-auto" aria-label="To date" />
            <Input
                v-model="minAmount"
                type="number"
                inputmode="decimal"
                placeholder="Min amount"
                class="w-32"
                aria-label="Minimum amount"
            />
            <Input
                v-model="maxAmount"
                type="number"
                inputmode="decimal"
                placeholder="Max amount"
                class="w-32"
                aria-label="Maximum amount"
            />
        </div>
    </div>
</template>
