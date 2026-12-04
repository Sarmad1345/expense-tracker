<script setup lang="ts">
import { useSidebar } from '@/components/ui/sidebar/utils';
import { useQuickAddDialog } from '@/composables/useQuickAddDialog';
import { Link, usePage } from '@inertiajs/vue3';
import { CalendarDays, LayoutGrid, Menu, Plus, Receipt } from 'lucide-vue-next';

const page = usePage();
const { toggleSidebar } = useSidebar();
const { openQuickAdd } = useQuickAddDialog();

function isActive(href: string): boolean {
    const path = page.url.split('?')[0];
    return path === href || path.startsWith(`${href}/`);
}
</script>

<template>
    <nav
        aria-label="Mobile navigation"
        class="fixed inset-x-0 bottom-0 z-30 border-t border-sidebar-border/70 bg-background/95 backdrop-blur supports-[backdrop-filter]:bg-background/80 md:hidden"
    >
        <div class="mx-auto grid h-16 max-w-md grid-cols-5 items-center px-2">
            <Link
                href="/dashboard"
                class="flex flex-col items-center justify-center gap-1 py-1 text-[11px] font-medium transition-colors"
                :class="isActive('/dashboard') ? 'text-primary' : 'text-muted-foreground hover:text-foreground'"
            >
                <LayoutGrid class="size-5" />
                <span>Home</span>
            </Link>

            <Link
                href="/expenses"
                class="flex flex-col items-center justify-center gap-1 py-1 text-[11px] font-medium transition-colors"
                :class="isActive('/expenses') ? 'text-primary' : 'text-muted-foreground hover:text-foreground'"
            >
                <Receipt class="size-5" />
                <span>Expenses</span>
            </Link>

            <div class="flex items-center justify-center">
                <button
                    type="button"
                    aria-label="Quick add expense"
                    class="-mt-4 flex size-12 items-center justify-center rounded-full bg-primary text-primary-foreground shadow-lg ring-4 ring-background transition-transform active:scale-95"
                    @click="openQuickAdd('quick')"
                >
                    <Plus class="size-6" />
                </button>
            </div>

            <Link
                href="/calendar"
                class="flex flex-col items-center justify-center gap-1 py-1 text-[11px] font-medium transition-colors"
                :class="isActive('/calendar') ? 'text-primary' : 'text-muted-foreground hover:text-foreground'"
            >
                <CalendarDays class="size-5" />
                <span>Calendar</span>
            </Link>

            <button
                type="button"
                aria-label="Open full menu"
                class="flex flex-col items-center justify-center gap-1 py-1 text-[11px] font-medium text-muted-foreground transition-colors hover:text-foreground"
                @click="toggleSidebar"
            >
                <Menu class="size-5" />
                <span>More</span>
            </button>
        </div>
    </nav>
</template>
