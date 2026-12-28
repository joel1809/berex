<?php

namespace App\Http\Requests;

use App\Models\Order;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Order|null $order the order being corrected, if any */
        $order = $this->route('order');
        $currentCustomerId = $order?->customer_id;
        $currentContactId = $order?->contact_id;
        $currentProductIds = $order?->items()->pluck('product_id')->all() ?? [];

        return [
            'customer_id' => ['required', 'integer', Rule::exists('customers', 'id')->where(fn ($query) => $query->where('is_active', true)->orWhere('id', $currentCustomerId))],
            'contact_id' => ['nullable', 'integer', Rule::exists('customer_contacts', 'id')
                ->where('customer_id', $this->integer('customer_id'))
                ->where(fn ($query) => $query->where('is_active', true)->orWhere('id', $currentContactId))],
            'ordered_at' => ['required', 'date', 'before_or_equal:today'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.product_id' => ['required', 'integer', Rule::exists('products', 'id')->where(fn ($query) => $query->where('is_active', true)->orWhereIn('id', $currentProductIds))],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'items.*.arrival_id' => ['nullable', 'integer', Rule::exists('arrivals', 'id')],
            'delivery_address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $items = collect($this->input('items', []))
            ->filter(fn ($line): bool => is_array($line) && filled($line['product_id'] ?? null))
            ->values()
            ->all();

        $this->merge([
            'items' => $items,
            'ordered_at' => $this->input('ordered_at') ?: today()->toDateString(),
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'customer_id' => 'client',
            'contact_id' => 'demandeur',
            'ordered_at' => 'date de la vente',
            'items' => 'articles',
            'items.*.product_id' => 'produit',
            'items.*.quantity' => 'quantité',
            'items.*.arrival_id' => 'arrivage',
            'delivery_address' => 'adresse de livraison',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['items.required' => 'Ajoutez au moins un produit à la commande.'];
    }
}
