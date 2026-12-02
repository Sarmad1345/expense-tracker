// Registers only the Chart.js pieces the reports page needs (keeps the bundle small)
// and exposes theme-aware colours that follow the app's light/dark mode.
import {
    ArcElement,
    BarController,
    BarElement,
    CategoryScale,
    Chart as ChartJS,
    DoughnutController,
    Filler,
    LinearScale,
    LineController,
    LineElement,
    PointElement,
    Tooltip,
} from 'chart.js';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

ChartJS.register(
    ArcElement,
    BarController,
    BarElement,
    CategoryScale,
    DoughnutController,
    Filler,
    LinearScale,
    LineController,
    LineElement,
    PointElement,
    Tooltip,
);

function readIsDark(): boolean {
    return typeof document !== 'undefined' && document.documentElement.classList.contains('dark');
}

/** Reactive chart colours that update when the `dark` class on <html> changes. */
export function useChartTheme() {
    const isDark = ref(readIsDark());
    let observer: MutationObserver | null = null;

    onMounted(() => {
        isDark.value = readIsDark();
        observer = new MutationObserver(() => (isDark.value = readIsDark()));
        observer.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
    });

    onBeforeUnmount(() => observer?.disconnect());

    return computed(() => ({
        isDark: isDark.value,
        text: isDark.value ? '#a1a1aa' : '#52525b', // zinc-400 / zinc-600
        grid: isDark.value ? 'rgba(255,255,255,0.08)' : 'rgba(0,0,0,0.06)',
        border: isDark.value ? '#18181b' : '#ffffff', // separates doughnut slices
        bar: isDark.value ? '#60a5fa' : '#3b82f6',
        barOver: isDark.value ? '#f87171' : '#ef4444',
        reference: isDark.value ? '#fbbf24' : '#d97706',
        tooltipBg: isDark.value ? '#27272a' : '#18181b',
    }));
}
