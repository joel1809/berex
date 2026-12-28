<?php

namespace App\Http\Requests;

use App\Enums\TreasuryAccount;
use App\Models\ExpenseType;
use App\Rules\CurrencyPrecision;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A charge of an arrival names its type; the label only adds a detail and defaults to the name of the type.
 */
class ArrivalExpenseRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'expense_type_id' => ['required', 'integer', Rule::in(ExpenseType::query()->chargeableToArrivals()->pluck('id'))],
            'label' => ['nullable', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999999', new CurrencyPrecision],
            'account' => ['required', Rule::enum(TreasuryAccount::class)],
            'spent_at' => ['required', 'date', 'before_or_equal:today'],
        ];
    }

    /**
     * The attributes to save on the arrival expense.
     *
     * @return array<string, mixed>
     */
    public function expenseAttributes(): array
    {
        $attributes = $this->validated();
        $attributes['label'] ??= ExpenseType::query()->findOrFail($attributes['expense_type_id'])->name;

        return $attributes;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'expense_type_id' => 'type de charges',
            'label' => 'précision',
            'amount' => 'montant',
            'account' => 'payé depuis',
            'spent_at' => 'date',
        ];
    }
}
