<?php

namespace App\Services;

use App\Models\Expense;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Turns a line like "500 grocery milk kal jazzcash" into expense attributes.
 * The amount must be the first or last word, so numbers inside a note ("2 kg") survive.
 */
class QuickExpenseParser
{
    private const AMOUNT = '/^(?:rs\.?)?(\d{1,3}(?:,\d{2,3})+|\d+)(\.\d{1,2})?(k)?$/i';

    private const DATE_WORDS = ['today' => 0, 'aaj' => 0, 'yesterday' => 1, 'kal' => 1];

    /** @return array<string, mixed>|null null when no usable amount is found */
    public static function parse(string $text, Collection $categories, ?Carbon $today = null): ?array
    {
        $words = preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY);
        $amount = null;

        foreach ([0, count($words) - 1] as $i) {
            if (isset($words[$i]) && preg_match(self::AMOUNT, $words[$i], $m)) {
                $amount = (float) (str_replace(',', '', $m[1]).($m[2] ?? ''));
                $amount *= empty($m[3]) ? 1 : 1000;
                array_splice($words, $i, 1);
                break;
            }
        }

        if ($amount === null || $amount <= 0 || $amount > 9999999999) {
            return null;
        }

        $daysAgo = 0;
        $method = 'cash';
        $rest = [];

        foreach ($words as $word) {
            $lower = mb_strtolower($word);

            if (array_key_exists($lower, self::DATE_WORDS)) {
                $daysAgo = self::DATE_WORDS[$lower];
            } elseif (in_array($lower, Expense::PAYMENT_METHODS, true) && $lower !== 'other') {
                $method = $lower;
            } else {
                $rest[] = $word;
            }
        }

        $note = implode(' ', $rest);
        $categoryId = null;

        // Longest names first, so "Fast Food" wins over "Food".
        foreach ($categories->sortByDesc(fn ($c) => mb_strlen($c->name)) as $category) {
            $pattern = '/(?<![\p{L}\p{N}])'.preg_quote($category->name, '/').'(?![\p{L}\p{N}])/iu';

            if (preg_match($pattern, $note)) {
                $categoryId = $category->id;
                $note = trim(preg_replace('/\s+/u', ' ', preg_replace($pattern, '', $note, 1)));
                break;
            }
        }

        return [
            'amount' => $amount,
            'date' => ($today ?? Carbon::today())->copy()->subDays($daysAgo)->toDateString(),
            'category_id' => $categoryId,
            'note' => $note === '' ? null : mb_substr($note, 0, 255),
            'payment_method' => $method,
        ];
    }
}
