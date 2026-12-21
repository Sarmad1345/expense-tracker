<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { Category } from '@/types/finance';
import { Trash2 } from 'lucide-vue-next';

interface Props {
    categories: Category[];
    totalCount: number;
    selectedCount: number;
    allSelected: boolean;
    busy: boolean;
}

defineProps<Props>();

const bulkCategory = defineModel<string>('bulkCategory', { required: true });
const bulkTag = defineModel<string>('bulkTag', { required: true });

const emit = defineEmits<{
    (e: 'toggle-all'): void;
    (e: 'apply-category'): void;
    (e: 'apply-tag'): void;
    (e: 'delete'): void;
}>();
</script>

<template>
    <div
        class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-sidebar-border/70 bg-card px-4 py-2.5 text-sm dark:border-sidebar-border"
    >
        <label class="flex cursor-pointer items-center gap-2 font-medium">
            <input
                type="checkbox"
                :checked="allSelected"
                class="size-4 rounded border-input"
                @change="emit('toggle-all')"
            />
            <span>{{ selectedCount ? `${selectedCount} selected` : `Select all (${totalCount})` }}</span>
        </label>

        <div v-if="selectedCount" class="flex flex-wrap items-center gap-2">
            <div class="flex items-center gap-1">
                <select
                    v-model="bulkCategory"
                    class="h-8 rounded-md border border-input bg-background px-2 text-xs"
                    aria-label="Bulk set category"
                >
                    <option value="">Set category...</option>
                    <option value="none">Uncategorized</option>
                    <option v-for="c in categories" :key="c.id" :value="String(c.id)">{{ c.name }}</option>
                </select>
                <Button
                    size="sm"
                    variant="outline"
                    class="h-8"
                    :disabled="busy || bulkCategory === ''"
                    @click="emit('apply-category')"
                >
                    Apply
                </Button>
            </div>

            <div class="flex items-center gap-1">
                <Input
                    v-model="bulkTag"
                    placeholder="Add tag..."
                    class="h-8 w-28 text-xs"
                    aria-label="Bulk add tag"
                />
                <Button
                    size="sm"
                    variant="outline"
                    class="h-8"
                    :disabled="busy || !bulkTag.trim()"
                    @click="emit('apply-tag')"
                >
                    Tag
                </Button>
            </div>

            <Button size="sm" variant="destructive" class="h-8" :disabled="busy" @click="emit('delete')">
                <Trash2 class="mr-1 size-3.5" /> Delete
            </Button>
        </div>
    </div>
</template>
