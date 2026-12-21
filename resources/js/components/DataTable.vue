<script setup lang="ts" generic="T extends Record<string, any>">
export interface DataTableColumn {
    key: string;
    label: string;
    class?: string;
    headerClass?: string;
}

interface Props {
    columns: DataTableColumn[];
    rows: T[];
    rowKey?: string;
    emptyText?: string;
}

withDefaults(defineProps<Props>(), {
    rowKey: 'id',
    emptyText: 'No records found.',
});
</script>

<template>
    <div class="w-full overflow-x-auto rounded-lg border border-border bg-card">
        <table class="w-full caption-bottom text-sm">
            <thead class="border-b border-border bg-muted/40">
                <tr>
                    <th
                        v-for="column in columns"
                        :key="column.key"
                        scope="col"
                        class="h-10 px-4 text-left align-middle text-xs font-medium text-muted-foreground"
                        :class="column.headerClass"
                    >
                        <slot :name="`header-${column.key}`" :column="column">
                            {{ column.label }}
                        </slot>
                    </th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border">
                <tr
                    v-for="(row, index) in rows"
                    :key="row[rowKey] ?? index"
                    class="transition-colors hover:bg-muted/30"
                >
                    <td
                        v-for="column in columns"
                        :key="column.key"
                        class="px-4 py-3 align-middle text-foreground"
                        :class="column.class"
                    >
                        <slot :name="`cell-${column.key}`" :row="row" :value="row[column.key]">
                            {{ row[column.key] ?? '—' }}
                        </slot>
                    </td>
                </tr>
                <tr v-if="rows.length === 0">
                    <td
                        :colspan="columns.length"
                        class="px-4 py-8 text-center text-sm text-muted-foreground"
                    >
                        <slot name="empty">
                            {{ emptyText }}
                        </slot>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
