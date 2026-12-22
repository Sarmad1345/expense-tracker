<script setup lang="ts">
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import MonthSwitcher from '@/components/finance/MonthSwitcher.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatMoney, formatMonth } from '@/lib/money';
import CategoryFormDialog, { type CategoryWithSpent } from '@/pages/categories/components/CategoryFormDialog.vue';
import CategoryGrid from '@/pages/categories/components/CategoryGrid.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, router } from '@inertiajs/vue3';
import { Plus } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const PRESET_COLORS = ['#16a34a', '#ea580c', '#dc2626', '#2563eb', '#db2777', '#0891b2', '#7c3aed', '#ca8a04', '#64748b'];

const props = defineProps<{
    categories: CategoryWithSpent[];
    uncategorized_spent: number;
    month: string;
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Categories', href: '/categories' }];

const totalSpent = computed(() => props.categories.reduce((sum, c) => sum + Number(c.spent), 0) + Number(props.uncategorized_spent));
const defaultColor = computed(() => PRESET_COLORS[props.categories.length % PRESET_COLORS.length]);

const dialogOpen = ref(false);
const editing = ref<CategoryWithSpent | null>(null);

function openCreate() {
    editing.value = null;
    dialogOpen.value = true;
}

function openEdit(category: CategoryWithSpent) {
    editing.value = category;
    dialogOpen.value = true;
}

const categoryToDelete = ref<CategoryWithSpent | null>(null);
const deleteBusy = ref(false);

const deleteDescription = computed(() => {
    if (!categoryToDelete.value) return '';
    const extra =
        categoryToDelete.value.expenses_count > 0 ? ` Its ${categoryToDelete.value.expenses_count} expense(s) will be kept as "Uncategorized".` : '';
    return `Delete category "${categoryToDelete.value.name}"?${extra} This action cannot be undone.`;
});

function confirmDelete() {
    if (!categoryToDelete.value) return;
    deleteBusy.value = true;
    router.delete(route('categories.destroy', { category: categoryToDelete.value.id }), {
        preserveScroll: true,
        onSuccess: () => (categoryToDelete.value = null),
        onFinish: () => (deleteBusy.value = false),
    });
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

            <CategoryGrid v-if="categories.length" :categories="categories" @edit="openEdit" @delete="(c) => (categoryToDelete = c)" />

            <div
                v-else
                class="rounded-xl border border-dashed border-sidebar-border/70 p-10 text-center text-sm text-muted-foreground dark:border-sidebar-border"
            >
                No categories yet.
            </div>
        </div>

        <CategoryFormDialog v-model:open="dialogOpen" :category="editing" :default-color="defaultColor" />

        <ConfirmDialog
            :open="categoryToDelete !== null"
            title="Delete category"
            :description="deleteDescription"
            :processing="deleteBusy"
            @update:open="
                (open) => {
                    if (!open) categoryToDelete = null;
                }
            "
            @confirm="confirmDelete"
        />
    </AppLayout>
</template>
