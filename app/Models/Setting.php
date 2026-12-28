<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Application setting editable by administrators, stored as a key and a value.
 */
#[Fillable(['key', 'value'])]
class Setting extends Model
{
    /**
     * Stock alert threshold shared by every product sold by the roll.
     */
    public const ROLL_ALERT_THRESHOLD = 'roll_alert_threshold';

    /**
     * Row locked while money leaves an account, so that two such operations cannot run at the same moment.
     */
    public const TREASURY_LOCK = 'treasury_lock';

    public static function value(string $key, ?string $default = null): ?string
    {
        return static::query()->where('key', $key)->value('value') ?? $default;
    }

    public static function store(string $key, ?string $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }

    public static function rollAlertThreshold(): int
    {
        return (int) static::value(self::ROLL_ALERT_THRESHOLD, (string) config('berex.default_alert_threshold'));
    }
}
