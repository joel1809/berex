<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CashEntryCategory;
use App\Enums\TreasuryAccount;
use App\Http\Controllers\Controller;
use App\Http\Requests\AccountingPeriodRequest;
use App\Http\Requests\CashEntryRequest;
use App\Models\Arrival;
use App\Models\Beneficiary;
use App\Models\CashEntry;
use App\Models\ExpenseType;
use App\Services\TreasuryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Expenses and receipts that are neither sales nor supplier purchases (rent, salaries, owner contributions...).
 */
class CashEntryController extends Controller
{
    public function index(AccountingPeriodRequest $request): View
    {
        $request->validate([
            'type' => ['nullable', Rule::in([CashEntryRequest::EXPENSE, CashEntryRequest::INCOME])],
            'category' => ['nullable', Rule::enum(CashEntryCategory::class)],
            'expense_type' => ['nullable', 'integer'],
            'beneficiary' => ['nullable', 'integer'],
            'arrival' => ['nullable', 'integer'],
        ]);
        $period = [$request->from()->toDateString(), $request->to()->toDateString()];
        $kind = $request->query('type');
        $kindCategories = match ($kind) {
            CashEntryRequest::EXPENSE => CashEntryCategory::expenses(),
            CashEntryRequest::INCOME => CashEntryCategory::incomes(),
            default => CashEntryCategory::cases(),
        };

        $entries = CashEntry::query()
            ->with(['recordedBy', 'expenseType', 'beneficiary', 'arrival'])
            ->whereBetween('entry_date', $period)
            ->when($kind, fn ($query) => $query->whereIn('category', array_map(fn (CashEntryCategory $category): string => $category->value, $kindCategories)))
            ->when($request->query('category'), fn ($query, $category) => $query->where('category', $category))
            ->when($request->query('expense_type'), fn ($query, $expenseTypeId) => $query->where('expense_type_id', $expenseTypeId))
            ->when($request->query('beneficiary'), fn ($query, $beneficiaryId) => $query->where('beneficiary_id', $beneficiaryId))
            ->when($request->query('arrival'), fn ($query, $arrivalId) => $query->where('arrival_id', $arrivalId))
            ->when($request->query('q'), fn ($query, $term) => $query->where(fn ($search) => $search->where('label', 'like', "%{$term}%")->orWhere('reference', 'like', "%{$term}%")))
            ->latest('entry_date')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $totals = CashEntry::query()
            ->whereBetween('entry_date', $period)
            ->selectRaw('category, sum(amount) as total')
            ->groupBy('category')
            ->toBase()
            ->pluck('total', 'category');

        return view('admin.accounting.entries.index', [
            'entries' => $entries,
            'kind' => $kind,
            'categories' => $kindCategories,
            'expenseTypes' => ExpenseType::query()->orderBy('name')->get(['id', 'name']),
            'beneficiaries' => Beneficiary::query()->orderBy('name')->get(['id', 'name']),
            'arrivals' => Arrival::query()->orderByDesc('year')->orderByDesc('number')->get(['id', 'year', 'number']),
            'expenseTotal' => (float) collect(CashEntryCategory::expenses())->sum(fn (CashEntryCategory $category): float => (float) ($totals[$category->value] ?? 0)),
            'incomeTotal' => (float) collect(CashEntryCategory::incomes())->sum(fn (CashEntryCategory $category): float => (float) ($totals[$category->value] ?? 0)),
            'from' => $request->from(),
            'to' => $request->to(),
        ]);
    }

    public function create(Request $request): View
    {
        $isIncome = $request->query('type') === CashEntryRequest::INCOME;

        return view('admin.accounting.entries.form', $this->formData(new CashEntry([
            'category' => $isIncome ? CashEntryCategory::OtherIncome : null,
            'account' => TreasuryAccount::Cash,
            'entry_date' => today(),
        ]), $isIncome));
    }

    public function store(CashEntryRequest $request, TreasuryService $treasury): RedirectResponse
    {
        $attributes = $request->entryAttributes();
        $entry = $treasury->withoutOverdraft(
            [[TreasuryAccount::from($attributes['account']), $attributes['entry_date']]],
            fn (): CashEntry => CashEntry::create([...$attributes, 'recorded_by' => $request->user()->id]),
        );

        return redirect()->route('admin.accounting.entries.index', ['type' => $this->kindOf($entry)])
            ->with('success', ($entry->isIncome() ? 'Recette' : 'Dépense').' enregistrée.');
    }

    public function edit(CashEntry $entry): View
    {
        return view('admin.accounting.entries.form', $this->formData($entry, $entry->isIncome()));
    }

    public function update(CashEntryRequest $request, CashEntry $entry, TreasuryService $treasury): RedirectResponse
    {
        $attributes = $request->entryAttributes();
        $treasury->withoutOverdraft(
            [[$entry->account, $entry->entry_date], [TreasuryAccount::from($attributes['account']), $attributes['entry_date']]],
            fn (): bool => $entry->update($attributes),
        );

        return redirect()->route('admin.accounting.entries.index', ['type' => $this->kindOf($entry)])->with('success', 'Opération mise à jour.');
    }

    public function destroy(CashEntry $entry, TreasuryService $treasury): RedirectResponse
    {
        $treasury->withoutOverdraft([[$entry->account, $entry->entry_date]], fn (): ?bool => $entry->delete());

        return redirect()->route('admin.accounting.entries.index')->with('success', 'Opération supprimée.');
    }

    /**
     * Active types of charges and beneficiaries, plus those already set on the entry even if disabled since.
     * Archived arrivals stay available, as some of their bills come after everything was sold.
     *
     * @return array<string, mixed>
     */
    private function formData(CashEntry $entry, bool $isIncome): array
    {
        return [
            'entry' => $entry,
            'isIncome' => $isIncome,
            'expenseTypes' => ExpenseType::query()
                ->where(fn ($query) => $query->where('is_active', true)->orWhereKey($entry->expense_type_id))
                ->orderBy('name')
                ->get(),
            'beneficiaries' => Beneficiary::query()
                ->where(fn ($query) => $query->where('is_active', true)->orWhereKey($entry->beneficiary_id))
                ->orderBy('name')
                ->get(),
            'arrivals' => Arrival::query()->orderByDesc('year')->orderByDesc('number')->get(['id', 'year', 'number', 'received_at']),
        ];
    }

    private function kindOf(CashEntry $entry): string
    {
        return $entry->isIncome() ? CashEntryRequest::INCOME : CashEntryRequest::EXPENSE;
    }
}
