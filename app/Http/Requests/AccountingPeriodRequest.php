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

    public function to(): CarbonImmutable
    {
        return $this->filled('au') ? CarbonImmutable::parse($this->query('au'))->startOfDay() : CarbonImmutable::today()->endOfMonth()->startOfDay();
    }
}
