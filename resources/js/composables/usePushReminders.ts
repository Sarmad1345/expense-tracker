import axios from 'axios';
import { ref } from 'vue';

export type NotificationPermissionState = NotificationPermission | 'unsupported';

export function usePushReminders() {
    const supported = typeof window !== 'undefined' && 'Notification' in window;
    const permission = ref<NotificationPermissionState>(supported ? Notification.permission : 'unsupported');

    async function requestPermission(): Promise<NotificationPermissionState> {
        if (!supported) {
            permission.value = 'unsupported';
            return 'unsupported';
        }
        const result = await Notification.requestPermission();
        permission.value = result;
        return result;
    }

    async function showNotification(title: string, body: string, url = '/dashboard'): Promise<boolean> {
        if (!supported || Notification.permission !== 'granted') {
            return false;
        }

        const options: NotificationOptions = {
            body,
            icon: '/icons/icon-192.png',
            badge: '/icons/icon-192.png',
            data: { url },
        };

        if ('serviceWorker' in navigator) {
            const registration = await navigator.serviceWorker.getRegistration();
            if (registration) {
                await registration.showNotification(title, options);
                return true;
            }
        }

        new Notification(title, options);
        return true;
    }

    async function checkAndNotifyDaily(userId?: number | null): Promise<void> {
        if (!supported || Notification.permission !== 'granted' || !userId) return;

        const today = new Date().toISOString().slice(0, 10);
        const storageKey = `reminders_notified_${userId}_${today}`;
        if (localStorage.getItem(storageKey)) return;

        try {
            const { data } = await axios.get<{ enabled: boolean; lines: string[]; count: number }>(route('reminders.pending'));
            if (!data.enabled || data.count === 0) return;

            const body = data.lines.slice(0, 3).join('\n') + (data.count > 3 ? `\n+${data.count - 3} more` : '');
            const shown = await showNotification(`Expense Tracker (${data.count} reminder${data.count > 1 ? 's' : ''})`, body);
            if (shown) {
                localStorage.setItem(storageKey, '1');
            }
        } catch {
            // Best effort only; do not interrupt navigation.
        }
    }

    return {
        supported,
        permission,
        requestPermission,
        showNotification,
        checkAndNotifyDaily,
    };
}
