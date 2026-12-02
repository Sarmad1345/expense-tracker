<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Contracts\Database\Eloquent\SerializesCastableAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A date column stored as plain 'Y-m-d' on every driver.
 *
 * Laravel's built-in 'date' cast writes 'Y-m-d H:i:s', which on SQLite makes
 * `whereBetween('date', ['2026-12-01', '2026-12-31'])` miss the last day.
 * Reading still gives a Carbon instance; JSON gives 'Y-m-d'.
 */
class PlainDate implements CastsAttributes, SerializesCastableAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?Carbon
    {
        return $value === null ? null : Carbon::parse($value)->startOfDay();
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return ($value instanceof \DateTimeInterface ? Carbon::instance($value) : Carbon::parse($value))->toDateString();
    }

    public function serialize(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        // Laravel may already have run serializeDate() on the Carbon from get(),
        // giving a UTC ISO string ("2026-11-29T19:00:00Z" for 30 Nov in
        // Asia/Karachi). Convert back to the app timezone before taking the date.
        return $value === null
            ? null
            : Carbon::parse($value)->setTimezone(config('app.timezone'))->toDateString();
    }
}
