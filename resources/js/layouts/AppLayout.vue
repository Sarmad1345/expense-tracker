<script setup lang="ts">
import ChatWidget from '@/components/ChatWidget.vue';
import QuickAddDialog from '@/components/finance/QuickAddDialog.vue';
import { usePushReminders } from '@/composables/usePushReminders';
import AppLayout from '@/layouts/app/AppSidebarLayout.vue';
import type { BreadcrumbItemType } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { computed, onMounted, ref, watch } from 'vue';

interface Props {
    breadcrumbs?: BreadcrumbItemType[];
}

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});

const page = usePage();
const { checkAndNotifyDaily } = usePushReminders();
const toastText = ref<string | null>(null);
let toastTimer: ReturnType<typeof setTimeout> | undefined;

const quickAddedFlash = computed(
    () => (page.props.flash as { quick_added?: string | null } | undefined)?.quick_added ?? null,
);

watch(quickAddedFlash, (val) => {
    if (!val) return;
    toastText.value = val;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
        toastText.value = null;
    }, 3500);
});

onMounted(() => {
    const userId = (page.props.auth as { user?: { id: number } } | undefined)?.user?.id;
    checkAndNotifyDaily(userId);
});
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <slot />
        <div
            v-if="toastText"
            role="status"
            class="fixed bottom-20 left-1/2 z-40 -translate-x-1/2 rounded-full bg-foreground px-4 py-1.5 text-xs font-medium text-background shadow-lg md:bottom-6"
        >
            Added: {{ toastText }}
        </div>
        <QuickAddDialog />
        <ChatWidget />
    </AppLayout>
</template>
