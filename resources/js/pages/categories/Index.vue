<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import MonthSwitcher from '@/components/finance/MonthSwitcher.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatMoney, formatMonth } from '@/lib/money';
import { type BreadcrumbItem } from '@/types';
import { type Category } from '@/types/finance';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';

type CategoryWithSpent = Category & { spent: number; expenses_count: number };

const props = defineProps<{
    categories: CategoryWithSpent[];
    uncategorized_spent: number;
    month: string;
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Categories', href: '/categories' }];

const totalSpent = computed(() => props.categories.reduce((sum, c) => sum + Number(c.spent), 0) + Number(props.uncategorized_spent));

const PRESET_COLORS = ['#16a34a', '#ea580c', '#dc2626', '#2563eb', '#db2777', '#0891b2', '#7c3aed', '#ca8a04', '#64748b'];

const dialogOpen = ref(false);
const editing = ref<CategoryWithSpent | null>(null);

const form = useForm({
    name: '',
    color: '#64748b',
    icon: '',
    monthly_limit: '' as number | string,
});

function openCreate() {
    editing.value = null;
    form.clearErrors();
    form.name = '';
    form.color = PRESET_COLORS[props.categories.length % PRESET_COLORS.length];
    form.icon = '';
    form.monthly_limit = '';
    dialogOpen.value = true;
}

function openEdit(category: CategoryWithSpent) {
    editing.value = category;
    form.clearErrors();
    form.name = category.name;
    form.color = category.color;
    form.icon = category.icon ?? '';
    form.monthly_limit = category.monthly_limit ?? '';
    dialogOpen.value = true;
}

function submit() {
    const options = { preserveScroll: true, onSuccess: () => (dialogOpen.value = false) };
    const payload = form.transform((data) => ({
        ...data,
        icon: data.icon || null,
        monthly_limit: data.monthly_limit === '' ? null : data.monthly_limit,
    }));
    if (editing.value) {
        payload.put(route('categories.update', { category: editing.value.id }), options);
    } else {
        payload.post(route('categories.store'), options);
    }
}

function remove(category: CategoryWithSpent) {
    const extra = category.expenses_count > 0 ? ` Its ${category.expenses_count} expense(s) will be kept as "Uncategorized".` : '';
    if (!confirm(`Delete category "${category.name}"?${extra}`)) return;
    router.delete(route('categories.destroy', { category: category.id }), { preserveScroll: true });
}

function limitPct(c: CategoryWithSpent) {
    if (!c.monthly_limit) return 0;
    return Math.min(100, Math.round((Number(c.spent) / c.monthly_limit) * 100));
}
</script>

<template>
    <Head title="Categories" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-4 p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <MonthSwitcher :month="month" route-name="categories.index" />
                <Button @click="openCreate"><Plus /> Add category</Button>
            </div>

            <p class="text-sm text-muted-foreground">
                Spending in {{ formatMonth(month) }}: <strong class="text-foreground">{{ formatMoney(totalSpent) }}</strong>
                <template v-if="uncategorized_spent > 0"> ({{ formatMoney(uncategorized_spent) }} uncategorized)</template>
            </p>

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
                            <Button variant="ghost" size="icon" class="size-8" aria-label="Edit" @click="openEdit(c)"><Pencil /></Button>
                            <Button
                                variant="ghost"
                                size="icon"
                                class="size-8 text-red-600 hover:text-red-700 dark:text-red-400 dark:hover:text-red-300"
                                aria-label="Delete"
                                @click="remove(c)"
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
                                :class="c.spent > c.monthly_limit ? 'font-medium text-red-600 dark:text-red-400' : 'text-muted-foreground'"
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

            <div
                v-if="categories.length === 0"
                class="rounded-xl border border-dashed border-sidebar-border/70 p-10 text-center text-sm text-muted-foreground dark:border-sidebar-border"
            >
                No categories yet.
            </div>
        </div>

        <Dialog v-model:open="dialogOpen">
            <DialogContent class="sm:max-w-md">
                <form class="space-y-4" @submit.prevent="submit">
                    <DialogHeader>
                        <DialogTitle>{{ editing ? 'Edit category' : 'Add category' }}</DialogTitle>
                        <DialogDescription>Group your expenses and optionally set a monthly limit.</DialogDescription>
                    </DialogHeader>

                    <div class="grid gap-2">
                        <Label for="cat-name">Name</Label>
                        <Input id="cat-name" v-model="form.name" maxlength="50" required placeholder="e.g. Grocery" />
                        <InputError :message="form.errors.name" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="cat-color">Color</Label>
                        <div class="flex flex-wrap items-center gap-2">
                            <button
                                v-for="color in PRESET_COLORS"
                                :key="color"
                                type="button"
                                class="size-7 rounded-full ring-offset-2 ring-offset-background transition"
                                :class="form.color.toLowerCase() === color ? 'ring-2 ring-foreground' : ''"
                                :style="{ backgroundColor: color }"
                                :aria-label="`Use color ${color}`"
                                @click="form.color = color"
                            />
                            <input
                                id="cat-color"
                                v-model="form.color"
                                type="color"
                                class="h-8 w-10 cursor-pointer rounded-md border border-input bg-background p-0.5"
                                aria-label="Custom color"
                            />
                        </div>
                        <InputError :message="form.errors.color" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="cat-limit">Monthly limit (PKR, optional)</Label>
                        <Input
                            id="cat-limit"
                            v-model="form.monthly_limit"
                            type="number"
                            inputmode="decimal"
                            min="0"
                            step="0.01"
                            placeholder="No limit"
                        />
                        <InputError :message="form.errors.monthly_limit" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="cat-icon">Icon name (optional)</Label>
                        <Input id="cat-icon" v-model="form.icon" maxlength="50" placeholder="e.g. shopping-cart" />
                        <InputError :message="form.errors.icon" />
                    </div>

                    <DialogFooter class="gap-2">
                        <Button type="button" variant="secondary" @click="dialogOpen = false">Cancel</Button>
                        <Button type="submit" :disabled="form.processing">{{ editing ? 'Save changes' : 'Add category' }}</Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>
