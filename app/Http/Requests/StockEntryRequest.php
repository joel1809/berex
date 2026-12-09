<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StockEntryRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'arrival_id' => ['nullable', 'integer', 'exists:arrivals,id'],
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'lot_number' => ['required', 'string', 'max:80'],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'expires_at' => ['nullable', 'date', 'after:today'],
            'unit_cost' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'received_at' => ['required', 'date', 'before_or_equal:today'],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'product_id' => 'produit',
            'arrival_id' => 'arrivage',
            'supplier_id' => 'fournisseur',
            'lot_number' => 'numéro de lot',
            'quantity' => 'quantité',
            'expires_at' => 'date de péremption',
            'unit_cost' => 'coût unitaire',
            'received_at' => 'date de réception',
        ];
    }
}
