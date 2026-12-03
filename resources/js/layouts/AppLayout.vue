<script setup lang="ts">
import ChatWidget from '@/components/ChatWidget.vue';
import { usePushReminders } from '@/composables/usePushReminders';
import AppLayout from '@/layouts/app/AppSidebarLayout.vue';
import type { BreadcrumbItemType } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { onMounted } from 'vue';

interface Props {
    breadcrumbs?: BreadcrumbItemType[];
}

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});

const page = usePage();
const { checkAndNotifyDaily } = usePushReminders();

onMounted(() => {
    const userId = (page.props.auth as { user?: { id: number } } | undefined)?.user?.id;
    checkAndNotifyDaily(userId);
});
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <slot />
        <ChatWidget />
    </AppLayout>
</template>
