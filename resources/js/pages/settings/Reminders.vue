<script setup lang="ts">
import HeadingSmall from '@/components/HeadingSmall.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { usePushReminders } from '@/composables/usePushReminders';
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { Bell, Mail } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface Preferences {
    email_reminders_enabled: boolean;
    push_reminders_enabled: boolean;
    reminder_budget_alerts: boolean;
    reminder_udhaar_due: boolean;
    reminder_planned_due: boolean;
    reminder_recurring_due: boolean;
}

const props = defineProps<{
    preferences: Preferences;
    previewLines: string[];
}>();

const breadcrumbItems: BreadcrumbItem[] = [
    {
        title: 'Reminder settings',
        href: '/settings/reminders',
    },
];

const form = useForm({ ...props.preferences });
const page = usePage();
const status = computed(() => (page.props.flash as { status?: string } | undefined)?.status);

const push = usePushReminders();
const testPushMessage = ref<string | null>(null);
const sendingTestEmail = ref(false);

function save() {
    form.patch(route('reminders.update'), { preserveScroll: true });
}

function sendTestEmail() {
    sendingTestEmail.value = true;
    router.post(
        route('reminders.test-email'),
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                sendingTestEmail.value = false;
            },
        },
    );
}

async function enablePush() {
    testPushMessage.value = null;
    const result = await push.requestPermission();
    if (result === 'granted') {
        testPushMessage.value = 'Browser notifications enabled.';
    } else if (result === 'denied') {
        testPushMessage.value = 'Permission denied. Allow notifications in your browser settings.';
    }
}

async function sendTestPush() {
    testPushMessage.value = null;
    if (push.permission.value !== 'granted') {
        const result = await push.requestPermission();
        if (result !== 'granted') {
            testPushMessage.value = 'Please allow browser notifications first.';
            return;
        }
    }
    const ok = await push.showNotification(
        'Expense Tracker',
        props.previewLines[0] ?? 'Test reminder: notifications are working!',
    );
    testPushMessage.value = ok ? 'Test notification sent.' : 'Could not show notification.';
}
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbItems">
        <Head title="Reminder settings" />

        <SettingsLayout>
            <div class="space-y-6">
                <HeadingSmall
                    title="Email & push reminders"
                    description="Choose how and when you want to be reminded about budgets, udhaar, planned items, and recurring bills."
                />

                <form class="space-y-6" @submit.prevent="save">
                    <div class="space-y-3 rounded-lg border p-4">
                        <p class="text-sm font-medium">Channels</p>

                        <Label class="flex items-center gap-3 font-normal">
                            <Checkbox v-model:checked="form.email_reminders_enabled" />
                            <span>Daily email reminders</span>
                        </Label>

                        <Label class="flex items-center gap-3 font-normal">
                            <Checkbox v-model:checked="form.push_reminders_enabled" />
                            <span>Browser / PWA push reminders</span>
                        </Label>
                    </div>

                    <div class="space-y-3 rounded-lg border p-4">
                        <p class="text-sm font-medium">What to remind me about</p>

                        <Label class="flex items-center gap-3 font-normal">
                            <Checkbox v-model:checked="form.reminder_budget_alerts" />
                            <span>Budget warnings (80% and 100% limits)</span>
                        </Label>

                        <Label class="flex items-center gap-3 font-normal">
                            <Checkbox v-model:checked="form.reminder_udhaar_due" />
                            <span>Udhaar due dates (overdue or due within 2 days)</span>
                        </Label>

                        <Label class="flex items-center gap-3 font-normal">
                            <Checkbox v-model:checked="form.reminder_planned_due" />
                            <span>Planned items due soon</span>
                        </Label>

                        <Label class="flex items-center gap-3 font-normal">
                            <Checkbox v-model:checked="form.reminder_recurring_due" />
                            <span>Upcoming recurring bills</span>
                        </Label>
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <Button :disabled="form.processing">Save preferences</Button>

                        <Transition
                            enter-active-class="transition ease-in-out"
                            enter-from-class="opacity-0"
                            leave-active-class="transition ease-in-out"
                            leave-to-class="opacity-0"
                        >
                            <p v-if="form.recentlySuccessful" class="text-sm text-neutral-600 dark:text-neutral-400">Saved.</p>
                        </Transition>
                    </div>
                </form>

                <div class="space-y-3 rounded-lg border p-4">
                    <p class="text-sm font-medium">Test & browser permissions</p>
                    <p class="text-xs text-muted-foreground">
                        Browser permission: <span class="font-medium text-foreground">{{ push.permission.value }}</span>
                    </p>
                    <div class="flex flex-wrap gap-2">
                        <Button
                            v-if="push.supported && push.permission.value !== 'granted'"
                            type="button"
                            variant="outline"
                            size="sm"
                            @click="enablePush"
                        >
                            <Bell class="mr-1 size-4" /> Enable browser notifications
                        </Button>
                        <Button v-if="push.supported" type="button" variant="outline" size="sm" @click="sendTestPush">
                            <Bell class="mr-1 size-4" /> Send test notification
                        </Button>
                        <Button type="button" variant="outline" size="sm" :disabled="sendingTestEmail" @click="sendTestEmail">
                            <Mail class="mr-1 size-4" /> Send test email
                        </Button>
                    </div>
                    <p v-if="testPushMessage" class="text-xs text-muted-foreground">{{ testPushMessage }}</p>
                    <p v-if="status === 'test-email-sent'" class="text-xs text-green-600 dark:text-green-400">
                        Test reminder email queued/sent.
                    </p>
                </div>

                <div class="space-y-2 rounded-lg border p-4">
                    <p class="text-sm font-medium">Today's reminder preview</p>
                    <ul v-if="previewLines.length" class="list-disc space-y-1 pl-5 text-sm text-muted-foreground">
                        <li v-for="(line, i) in previewLines" :key="i">{{ line }}</li>
                    </ul>
                    <p v-else class="text-sm text-muted-foreground">All clear — no pending reminders today.</p>
                </div>
            </div>
        </SettingsLayout>
    </AppLayout>
</template>
