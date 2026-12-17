<?php

namespace App\Http\Requests;

use App\Enums\CashEntryCategory;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExpenseTypeRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('expense_types', 'name')->ignore($this->route('expenseType'))],
            'category' => ['required', Rule::enum(CashEntryCategory::class)->only(CashEntryCategory::expenses())],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['name' => 'intitulé', 'category' => 'nature comptable'];
    }
}
