<?php

namespace App\Http\Requests;

use App\Enums\CashEntryCategory;
use App\Enums\TreasuryAccount;
use App\Models\ExpenseType;
use App\Rules\CurrencyPrecision;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * An expense names its type of charge (which gives its category) and optionally a beneficiary and the arrival
 * it was made for; a receipt names its category directly.
 */
class CashEntryRequest extends FormRequest
{
    public const EXPENSE = 'depense';

    public const INCOME = 'recette';

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'kind' => ['required', Rule::in([self::EXPENSE, self::INCOME])],
            'expense_type_id' => ['exclude_unless:kind,'.self::EXPENSE, 'required', 'integer', Rule::exists('expense_types', 'id')],
            'beneficiary_id' => ['exclude_unless:kind,'.self::EXPENSE, 'nullable', 'integer', Rule::exists('beneficiaries', 'id')],
            'arrival_id' => ['exclude_unless:kind,'.self::EXPENSE, 'nullable', 'integer', Rule::exists('arrivals', 'id')],
            'category' => ['exclude_unless:kind,'.self::INCOME, 'required', Rule::enum(CashEntryCategory::class)->only(CashEntryCategory::incomes())],
            'account' => ['required', Rule::enum(TreasuryAccount::class)],
            'label' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999999', new CurrencyPrecision],
            'entry_date' => ['required', 'date', 'before_or_equal:today'],
            'reference' => ['nullable', 'string', 'max:120'],
        ];
    }

    /**
     * The charges of an arrival always count in the profit: a mere money movement cannot be tied to one.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->input('kind') !== self::EXPENSE || ! $this->filled('arrival_id') || $validator->errors()->hasAny(['arrival_id', 'expense_type_id'])) {
                    return;
                }

                if (! ExpenseType::query()->findOrFail($this->integer('expense_type_id'))->category->affectsProfit()) {
                    $validator->errors()->add('arrival_id', 'Ce type de charges ne compte pas dans le résultat : la dépense ne peut pas être liée à un arrivage.');
                }
            },
        ];
    }

    /**
     * The attributes to save on the cash entry.
     *
     * @return array<string, mixed>
     */
    public function entryAttributes(): array
    {
        $attributes = collect($this->validated())->except('kind')->all();

        if ($this->input('kind') === self::EXPENSE) {
            $attributes['category'] = ExpenseType::query()->findOrFail($attributes['expense_type_id'])->category;
            $attributes['beneficiary_id'] ??= null;
            $attributes['arrival_id'] ??= null;
        } else {
            $attributes['expense_type_id'] = null;
            $attributes['beneficiary_id'] = null;
            $attributes['arrival_id'] = null;
        }

        return $attributes;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'kind' => 'nature de l\'opération',
            'expense_type_id' => 'type de charges',
            'beneficiary_id' => 'bénéficiaire',
            'arrival_id' => 'arrivage',
            'category' => 'catégorie',
            'account' => 'compte',
            'label' => 'libellé',
            'amount' => 'montant',
            'entry_date' => 'date',
        ];
    }
}
