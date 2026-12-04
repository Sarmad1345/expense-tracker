import { ref } from 'vue';

const quickAddOpen = ref(false);
const quickAddMode = ref<'quick' | 'full'>('quick');

export function useQuickAddDialog() {
    function openQuickAdd(mode: 'quick' | 'full' = 'quick') {
        quickAddMode.value = mode;
        quickAddOpen.value = true;
    }

    function closeQuickAdd() {
        quickAddOpen.value = false;
    }

    return {
        quickAddOpen,
        quickAddMode,
        openQuickAdd,
        closeQuickAdd,
    };
}
