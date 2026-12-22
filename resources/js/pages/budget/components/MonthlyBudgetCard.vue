<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatMoney, formatMonth, shiftMonth } from '@/lib/money';
import { useForm } from '@inertiajs/vue3';
import { ArrowRight, Check, Copy } from 'lucide-vue-next';
import { watch } from 'vue';

interface Props {
    month: string;
    budget: number;
    previousBudget: number | null;
    previousRemaining: number;
}

const props = defineProps<Props>();

const budgetForm = useForm({ month: props.month, amount: props.budget as number | string });

watch(
    () => [props.month, props.budget],
    () => {
        budgetForm.defaults({ month: props.month, amount: props.budget });
        budgetForm.reset();
        budgetForm.clearErrors();
    },
);

function saveBudget() {
    budgetForm.put(route('budget.update'), { preserveScroll: true, onSuccess: () => budgetForm.defaults() });
}

function copyPrevious() {
    if (props.previousBudget === null) return;
    budgetForm.amount = props.previousBudget;
    saveBudget();
}

function carryForwardRemaining() {
    if (props.previousRemaining <= 0) return;
    budgetForm.amount = Math.round((Number(budgetForm.amount || 0) + props.previousRemaining) * 100) / 100;
    saveBudget();
}
</script>

<template>
    <div class="space-y-4 rounded-xl border border-sidebar-border/70 bg-card p-4 dark:border-sidebar-border">
        <div>
            <h2 class="font-semibold">Monthly budget</h2>
            <p class="text-sm text-muted-foreground">How much you start {{ formatMonth(month) }} with.</p>
        </div>
        <form class="flex flex-col gap-2 sm:flex-row sm:items-start" @submit.prevent="saveBudget">
            <div class="flex-1">
                <Label for="budget-amount" class="sr-only">Budget amount</Label>
                <Input id="budget-amount" v-model="budgetForm.amount" type="number" inputmode="decimal" min="0" step="0.01" required />
                <InputError class="mt-1" :message="budgetForm.errors.amount || budgetForm.errors.month" />
            </div>
            <Button type="submit" :disabled="budgetForm.processing || !budgetForm.isDirty">
                <Check /> {{ budgetForm.recentlySuccessful ? 'Saved' : 'Save budget' }}
            </Button>
        </form>
        <div
            v-if="budget === 0 && previousBudget !== null"
            class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-muted/60 p-3 text-sm"
        >
            <span class="text-muted-foreground">
                {{ formatMonth(shiftMonth(month, -1)) }} budget was <strong class="text-foreground">{{ formatMoney(previousBudget) }}</strong
                >.
            </span>
            <Button size="sm" variant="outline" :disabled="budgetForm.processing" @click="copyPrevious"> <Copy /> Use same </Button>
        </div>
        <div v-if="previousRemaining > 0" class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-muted/60 p-3 text-sm">
            <span class="text-muted-foreground">
                {{ formatMonth(shiftMonth(month, -1)) }} ended with
                <strong class="text-foreground">{{ formatMoney(previousRemaining) }}</strong> remaining.
            </span>
            <Button size="sm" variant="outline" :disabled="budgetForm.processing" @click="carryForwardRemaining">
                <ArrowRight class="mr-1 size-3.5" /> Carry forward (+{{ formatMoney(previousRemaining) }})
            </Button>
        </div>
    </div>
</template>
