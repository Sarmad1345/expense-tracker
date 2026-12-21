<script setup lang="ts">
import { Button } from '@/components/ui/button';
import type { PaginationLink } from '@/types';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

interface Props {
    links: PaginationLink[];
    from?: number | null;
    to?: number | null;
    total?: number | null;
}

const props = defineProps<Props>();

const hasPages = computed(() => props.links.length > 3);

function formatLabel(label: string): string {
    return label.replace(/&laquo;/g, '«').replace(/&raquo;/g, '»').trim();
}
</script>

<template>
    <div
        v-if="hasPages"
        class="flex flex-col items-center justify-between gap-3 border-t border-border pt-4 sm:flex-row"
    >
        <p v-if="total !== undefined && total !== null" class="text-xs text-muted-foreground">
            Showing {{ from ?? 0 }}–{{ to ?? 0 }} of {{ total }}
        </p>
        <nav aria-label="Pagination" class="flex flex-wrap items-center gap-1">
            <template v-for="(link, index) in links" :key="`${index}-${link.label}`">
                <Button
                    v-if="link.url"
                    as-child
                    size="sm"
                    :variant="link.active ? 'default' : 'outline'"
                >
                    <Link :href="link.url" preserve-scroll>
                        {{ formatLabel(link.label) }}
                    </Link>
                </Button>
                <Button v-else size="sm" variant="outline" disabled>
                    {{ formatLabel(link.label) }}
                </Button>
            </template>
        </nav>
    </div>
</template>
