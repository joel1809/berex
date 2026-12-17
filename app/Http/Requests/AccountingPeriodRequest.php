<?php

namespace App\Http\Requests;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Period filter of the accounting screens ("du" / "au"), the current month by default.
 */
class AccountingPeriodRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'du' => ['nullable', 'date'],
            'au' => ['nullable', 'date', 'after_or_equal:du'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['du' => 'date de début', 'au' => 'date de fin'];
    }

    public function from(): CarbonImmutable
    {
        return $this->filled('du') ? CarbonImmutable::parse($this->query('du'))->startOfDay() : CarbonImmutable::today()->startOfMonth();
    }

    /**
     * The end of the period: the given day, otherwise the end of the current month,
     * or the end of the start month when the period starts after the current month.
     */
    public function to(): CarbonImmutable
    {
        if ($this->filled('au')) {
            return CarbonImmutable::parse($this->query('au'))->startOfDay();
        }

        $endOfCurrentMonth = CarbonImmutable::today()->endOfMonth()->startOfDay();

        return $this->from()->greaterThan($endOfCurrentMonth) ? $this->from()->endOfMonth()->startOfDay() : $endOfCurrentMonth;
    }
}
