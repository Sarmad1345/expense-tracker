<script setup lang="ts">
import QuickAdd from '@/components/dashboard/QuickAdd.vue';
import ExpenseFormDialog from '@/components/finance/ExpenseFormDialog.vue';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { useQuickAddDialog } from '@/composables/useQuickAddDialog';
import type { Category } from '@/types/finance';
import { usePage } from '@inertiajs/vue3';
import { useEventListener } from '@vueuse/core';
import { computed } from 'vue';

const page = usePage();
const { quickAddOpen, quickAddMode, openQuickAdd, closeQuickAdd } = useQuickAddDialog();

const categories = computed(() => (page.props.quick_categories as Category[] | undefined) ?? []);

const quickModalOpen = computed({
    get: () => quickAddOpen.value && quickAddMode.value === 'quick',
    set: (value: boolean) => {
        if (!value) closeQuickAdd();
    },
});

const fullModalOpen = computed({
    get: () => quickAddOpen.value && quickAddMode.value === 'full',
    set: (value: boolean) => {
        if (!value) closeQuickAdd();
    },
});

useEventListener('keydown', (event: KeyboardEvent) => {
    if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
        event.preventDefault();
        if (quickAddOpen.value) {
            closeQuickAdd();
        } else {
            openQuickAdd('quick');
        }
    }
});
</script>

<template>
    <Dialog v-model:open="quickModalOpen">
        <DialogContent class="sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>Quick add expense</DialogTitle>
                <DialogDescription>Type or speak one line and see the parsed preview before saving.</DialogDescription>
            </DialogHeader>

            <QuickAdd bare autofocus :categories="categories" @added="closeQuickAdd" />

            <div class="flex items-center justify-between border-t pt-3">
                <span class="text-xs text-muted-foreground">Shortcut: Ctrl+K</span>
                <Button type="button" variant="link" size="sm" class="h-auto p-0" @click="openQuickAdd('full')">
                    Switch to full form
                </Button>
            </div>
        </DialogContent>
    </Dialog>

    <ExpenseFormDialog v-model:open="fullModalOpen" :categories="categories" />
</template>
