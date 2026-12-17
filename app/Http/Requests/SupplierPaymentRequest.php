<?php

namespace App\Http\Requests;

use App\Enums\TreasuryAccount;
use App\Rules\CurrencyPrecision;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SupplierPaymentRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'supplier_id' => ['required_without:arrival_id', 'nullable', 'integer', 'exists:suppliers,id'],
            'arrival_id' => ['nullable', 'integer', 'exists:arrivals,id'],
            'account' => ['required', Rule::enum(TreasuryAccount::class)],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999999', new CurrencyPrecision],
            'paid_at' => ['required', 'date', 'before_or_equal:today'],
            'reference' => ['nullable', 'string', 'max:120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'supplier_id' => 'fournisseur',
            'arrival_id' => 'arrivage',
            'account' => 'compte',
            'amount' => 'montant',
            'paid_at' => 'date du paiement',
        ];
    }
}
