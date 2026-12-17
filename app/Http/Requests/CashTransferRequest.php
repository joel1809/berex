<?php

namespace App\Http\Requests;

use App\Enums\TreasuryAccount;
use App\Rules\CurrencyPrecision;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CashTransferRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'from_account' => ['required', Rule::enum(TreasuryAccount::class)],
            'to_account' => ['required', Rule::enum(TreasuryAccount::class), 'different:from_account'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999999', new CurrencyPrecision],
            'transferred_at' => ['required', 'date', 'before_or_equal:today'],
            'label' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'from_account' => 'compte de départ',
            'to_account' => 'compte d\'arrivée',
            'amount' => 'montant',
            'transferred_at' => 'date',
        ];
    }
}
