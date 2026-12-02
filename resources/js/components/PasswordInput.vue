<script setup lang="ts">
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import { useVModel } from '@vueuse/core';
import { Eye, EyeOff } from 'lucide-vue-next';
import { ref, type HTMLAttributes } from 'vue';

const props = defineProps<{
    modelValue?: string;
    class?: HTMLAttributes['class'];
}>();

const emits = defineEmits<{
    (e: 'update:modelValue', payload: string): void;
}>();

const modelValue = useVModel(props, 'modelValue', emits, {
    passive: true,
    defaultValue: '',
});

const visible = ref(false);

defineOptions({ inheritAttrs: false });
</script>

<template>
    <div class="relative">
        <Input
            v-bind="$attrs"
            :type="visible ? 'text' : 'password'"
            v-model="modelValue"
            :class="cn('pr-10', props.class)"
        />
        <button
            type="button"
            tabindex="-1"
            class="absolute inset-y-0 right-0 flex items-center px-3 text-muted-foreground hover:text-foreground"
            @click="visible = !visible"
        >
            <Eye v-if="!visible" class="h-4 w-4" />
            <EyeOff v-else class="h-4 w-4" />
        </button>
    </div>
</template>
