import { todayString, yesterdayString } from '@/lib/money';
import { PAYMENT_METHODS, type Category, type PaymentMethod } from '@/types/finance';

export interface ParsedQuickExpense {
    amount: number;
    date: string;
    dateLabel: 'Today' | 'Yesterday';
    category: Pick<Category, 'id' | 'name' | 'color'> | null;
    paymentMethod: PaymentMethod;
    paymentLabel: string;
    tags: string[];
    note: string | null;
}

const AMOUNT_RE = /^(?:rs\.?)?(\d{1,3}(?:,\d{2,3})+|\d+)(\.\d{1,2})?(k)?$/i;
const TAG_RE = /^#([\p{L}\p{N}_-]{1,50})$/u;
const DATE_WORDS: Record<string, 0 | 1> = { today: 0, aaj: 0, yesterday: 1, kal: 1 };
const METHOD_SET = new Set<string>(PAYMENT_METHODS.filter((m) => m.value !== 'other').map((m) => m.value));

function escapeRegExp(value: string): string {
    return value.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
}

export function parseQuickExpense(
    text: string,
    categories: Pick<Category, 'id' | 'name' | 'color'>[],
): ParsedQuickExpense | null {
    const words = text.trim().split(/\s+/u).filter(Boolean);
    if (!words.length) return null;

    let amount: number | null = null;
    for (const i of [0, words.length - 1]) {
        const match = words[i]?.match(AMOUNT_RE);
        if (match) {
            const numeric = Number(`${match[1].replace(/,/g, '')}${match[2] ?? ''}`);
            amount = numeric * (match[3] ? 1000 : 1);
            words.splice(i, 1);
            break;
        }
    }

    if (amount === null || !Number.isFinite(amount) || amount <= 0 || amount > 9999999999) {
        return null;
    }

    let daysAgo: 0 | 1 = 0;
    let paymentMethod: PaymentMethod = 'cash';
    const tags: string[] = [];
    const rest: string[] = [];

    for (const word of words) {
        const lower = word.toLowerCase();
        if (lower in DATE_WORDS) {
            daysAgo = DATE_WORDS[lower];
        } else if (METHOD_SET.has(lower)) {
            paymentMethod = lower as PaymentMethod;
        } else {
            const tagMatch = word.match(TAG_RE);
            if (tagMatch) {
                const tagName = tagMatch[1];
                if (!tags.some((t) => t.toLowerCase() === tagName.toLowerCase()) && tags.length < 10) {
                    tags.push(tagName);
                }
            } else {
                rest.push(word);
            }
        }
    }

    let note = rest.join(' ');
    let matchedCategory: Pick<Category, 'id' | 'name' | 'color'> | null = null;

    const byLength = [...categories].sort((a, b) => b.name.length - a.name.length);
    for (const category of byLength) {
        const pattern = new RegExp(`(?<![\\p{L}\\p{N}])${escapeRegExp(category.name)}(?![\\p{L}\\p{N}])`, 'iu');
        if (pattern.test(note)) {
            matchedCategory = category;
            note = note.replace(pattern, '').replace(/\s+/gu, ' ').trim();
            break;
        }
    }

    const paymentLabel = PAYMENT_METHODS.find((m) => m.value === paymentMethod)?.label ?? paymentMethod;

    return {
        amount,
        date: daysAgo === 1 ? yesterdayString() : todayString(),
        dateLabel: daysAgo === 1 ? 'Yesterday' : 'Today',
        category: matchedCategory,
        paymentMethod,
        paymentLabel,
        tags,
        note: note === '' ? null : note.slice(0, 255),
    };
}
