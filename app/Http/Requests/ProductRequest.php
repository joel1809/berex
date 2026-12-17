<?php

namespace App\Http\Requests;

use App\Enums\ProductType;
use App\Rules\CurrencyPrecision;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'type' => ['nullable', Rule::enum(ProductType::class)],
            'reference' => ['required', 'string', 'max:60', Rule::unique('products', 'reference')->ignore($this->route('product'))],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'unit' => ['required', 'string', 'max:40'],
            'unit_price' => ['required', 'numeric', 'min:0', 'max:9999999999', new CurrencyPrecision],
            'alert_threshold' => ['required', 'integer', 'min:0', 'max:1000000'],
            'is_active' => ['boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'category_id' => 'catégorie',
            'type' => 'type de produit',
            'reference' => 'référence',
            'name' => 'désignation',
            'unit' => 'unité',
            'unit_price' => 'prix de vente',
            'alert_threshold' => 'seuil d\'alerte',
        ];
    }
}
