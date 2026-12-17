<?php

namespace App\Http\Requests;

use App\Enums\TreasuryAccount;
use App\Rules\CurrencyPrecision;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ArrivalExpenseRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999999', new CurrencyPrecision],
            'account' => ['required', Rule::enum(TreasuryAccount::class)],
            'spent_at' => ['required', 'date', 'before_or_equal:today'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'label' => 'libellé',
            'amount' => 'montant',
            'account' => 'payé depuis',
            'spent_at' => 'date',
        ];
    }
}
