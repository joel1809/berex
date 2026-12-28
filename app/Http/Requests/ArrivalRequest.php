<?php

namespace App\Http\Requests;

use App\Enums\TreasuryAccount;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

class ArrivalRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'account' => ['required', Rule::enum(TreasuryAccount::class)],
            'ordered_at' => ['nullable', 'date', 'before_or_equal:received_at'],
            'received_at' => ['required', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];

        if ($this->isCreatingArrival()) {
            $rules += [
                'items' => ['nullable', 'array', 'max:200'],
                'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
                'items.*.lot_number' => ['required', 'string', 'max:80'],
                'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
                'items.*.expires_at' => ['nullable', 'date', 'after:today'],
                'items.*.unit_cost' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
                'expenses' => ['nullable', 'array', 'max:50'],
                ...Arr::prependKeysWith((new ArrivalExpenseRequest)->rules(), 'expenses.*.'),
            ];
        }

        return $rules;
    }

    /**
     * The products received and the charges are entered with the arrival only when it is created; afterwards the products
     * go through the stock reception and the charges through the arrival record.
     */
    public function isCreatingArrival(): bool
    {
        return $this->route('arrival') === null;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'supplier_id' => 'fournisseur',
            'account' => 'achat payé depuis',
            'ordered_at' => 'date de commande',
            'received_at' => 'date d\'arrivée',
            'items' => 'produits reçus',
            'items.*.product_id' => 'produit',
            'items.*.lot_number' => 'numéro de lot',
            'items.*.quantity' => 'quantité',
            'items.*.expires_at' => 'date de péremption',
            'items.*.unit_cost' => 'coût unitaire',
            'expenses' => 'charges',
            ...Arr::prependKeysWith((new ArrivalExpenseRequest)->attributes(), 'expenses.*.'),
        ];
    }
}
