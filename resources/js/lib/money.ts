// Formatting helpers shared by all finance pages.

/** 1234.5 -> "Rs 1,235" (whole rupees; pass decimals=2 to keep paisa). */
export function formatMoney(value: number | string | null | undefined, decimals = 0): string {
    const n = Number(value ?? 0);
    const sign = n < 0 ? '-' : '';
    return `${sign}Rs ${Math.abs(n).toLocaleString('en-PK', { minimumFractionDigits: decimals, maximumFractionDigits: decimals })}`;
}

/** "2026-12-02" -> "2 Dec 2026" */
export function formatDate(value: string): string {
    const [y, m, d] = value.split('-').map(Number);
    return new Date(y, m - 1, d).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' });
}

/** Today as "YYYY-MM-DD" in local time. */
export function todayString(): string {
    return toDateString(new Date());
}

/** Yesterday as "YYYY-MM-DD" in local time. */
export function yesterdayString(): string {
    const d = new Date();
    d.setDate(d.getDate() - 1);
    return toDateString(d);
}

export function toDateString(date: Date): string {
    const y = date.getFullYear();
    const m = String(date.getMonth() + 1).padStart(2, '0');
    const d = String(date.getDate()).padStart(2, '0');
    return `${y}-${m}-${d}`;
}

/** Shift a "YYYY-MM" month by n months. */
export function shiftMonth(month: string, n: number): string {
    const [y, m] = month.split('-').map(Number);
    const date = new Date(y, m - 1 + n, 1);
    return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}`;
}

/** "2026-12" -> "December 2026" */
export function formatMonth(month: string): string {
    const [y, m] = month.split('-').map(Number);
    return new Date(y, m - 1, 1).toLocaleDateString('en-GB', { month: 'long', year: 'numeric' });
}
