<?php

namespace App\Http\Requests;

use App\Enums\CashEntryCategory;
use App\Enums\TreasuryAccount;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CashEntryRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'category' => ['required', Rule::enum(CashEntryCategory::class)],
            'account' => ['required', Rule::enum(TreasuryAccount::class)],
            'label' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999999'],
            'entry_date' => ['required', 'date', 'before_or_equal:today'],
            'reference' => ['nullable', 'string', 'max:120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'category' => 'catégorie',
            'account' => 'compte',
            'label' => 'libellé',
            'amount' => 'montant',
            'entry_date' => 'date',
        ];
    }
}
