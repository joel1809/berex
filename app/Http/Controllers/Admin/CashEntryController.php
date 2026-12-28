<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CashEntryCategory;
use App\Enums\TreasuryAccount;
use App\Http\Controllers\Controller;
use App\Http\Requests\AccountingPeriodRequest;
use App\Http\Requests\CashEntryRequest;
use App\Models\Arrival;
use App\Models\ArrivalExpense;
use App\Models\Beneficiary;
use App\Models\CashEntry;
use App\Models\ExpenseType;
use App\Services\TreasuryService;
use Carbon\CarbonInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Expenses and receipts that are neither sales nor supplier purchases (rent, salaries, owner contributions...).
 * The charges entered on the arrivals are listed with them, but are managed from the record of their arrival.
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

        $totals = CashEntry::query()
            ->whereBetween('entry_date', $period)
            ->selectRaw('category, sum(amount) as total')
            ->groupBy('category')
            ->toBase()
            ->pluck('total', 'category');
        $entryExpenseTotal = (float) collect(CashEntryCategory::expenses())->sum(fn (CashEntryCategory $category): float => (float) ($totals[$category->value] ?? 0));

        return view('admin.accounting.entries.index', [
            'operations' => $this->operations($request, $period, $kindCategories),
            'kind' => $kind,
            'categories' => $kindCategories,
            'expenseTypes' => ExpenseType::query()->orderBy('name')->get(['id', 'name']),
            'beneficiaries' => Beneficiary::query()->orderBy('name')->get(['id', 'name']),
            'arrivals' => Arrival::query()->orderByDesc('year')->orderByDesc('number')->get(['id', 'year', 'number']),
            'expenseTotal' => $entryExpenseTotal + (float) ArrivalExpense::query()->whereBetween('spent_at', $period)->sum('amount'),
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
     * Operations matching the filters, latest first: the cash entries, and the charges entered on the arrivals among the expenses.
     * Those charges have neither beneficiary nor reference.
     *
     * @param  array{0: string, 1: string}  $period
     * @param  list<CashEntryCategory>  $kindCategories
     * @return LengthAwarePaginator<int, array{date: CarbonInterface, label: string, reference: ?string, type: string, beneficiary: ?string, arrival: ?Arrival, account: TreasuryAccount, recordedBy: ?string, amount: float, isIncome: bool, source: CashEntry|ArrivalExpense}>
     */
    private function operations(Request $request, array $period, array $kindCategories): LengthAwarePaginator
    {
        $kind = $request->query('type');

        $entries = CashEntry::query()
            ->selectRaw("'entry' as source, id, entry_date as day, created_at")
            ->whereBetween('entry_date', $period)
            ->when($kind, fn ($query) => $query->whereIn('category', array_map(fn (CashEntryCategory $category): string => $category->value, $kindCategories)))
            ->when($request->query('category'), fn ($query, $category) => $query->where('category', $category))
            ->when($request->query('expense_type'), fn ($query, $expenseTypeId) => $query->where('expense_type_id', $expenseTypeId))
            ->when($request->query('beneficiary'), fn ($query, $beneficiaryId) => $query->where('beneficiary_id', $beneficiaryId))
            ->when($request->query('arrival'), fn ($query, $arrivalId) => $query->where('arrival_id', $arrivalId))
            ->when($request->query('q'), fn ($query, $term) => $query->where(fn ($search) => $search->where('label', 'like', "%{$term}%")->orWhere('reference', 'like', "%{$term}%")));

        $arrivalExpenses = ArrivalExpense::query()
            ->selectRaw("'arrival' as source, id, spent_at as day, created_at")
            ->whereBetween('spent_at', $period)
            ->when($request->query('category'), fn ($query, $category) => $query->whereRelation('expenseType', 'category', $category))
            ->when($request->query('expense_type'), fn ($query, $expenseTypeId) => $query->where('expense_type_id', $expenseTypeId))
            ->when($request->query('arrival'), fn ($query, $arrivalId) => $query->where('arrival_id', $arrivalId))
            ->when($request->query('q'), fn ($query, $term) => $query->where('label', 'like', "%{$term}%"));

        $page = $entries->toBase()
            ->when($kind !== CashEntryRequest::INCOME && ! $request->query('beneficiary'), fn ($query) => $query->unionAll($arrivalExpenses->toBase()))
            ->orderByDesc('day')
            ->orderByDesc('created_at')
            ->orderByDesc('source')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $rows = $page->getCollection()->groupBy('source');
        $entriesById = CashEntry::query()->with(['recordedBy', 'expenseType', 'beneficiary', 'arrival'])
            ->findMany($rows->get('entry', collect())->pluck('id'))->keyBy('id');
        $arrivalExpensesById = ArrivalExpense::query()->with(['expenseType', 'arrival'])
            ->findMany($rows->get('arrival', collect())->pluck('id'))->keyBy('id');

        return $page->through(fn (object $row): array => $row->source === 'entry'
            ? $this->entryLine($entriesById[$row->id])
            : $this->arrivalExpenseLine($arrivalExpensesById[$row->id]));
    }

    /**
     * @return array{date: CarbonInterface, label: string, reference: ?string, type: string, beneficiary: ?string, arrival: ?Arrival, account: TreasuryAccount, recordedBy: ?string, amount: float, isIncome: bool, source: CashEntry}
     */
    private function entryLine(CashEntry $entry): array
    {
        return [
            'date' => $entry->entry_date,
            'label' => $entry->label,
            'reference' => $entry->reference,
            'type' => $entry->typeLabel(),
            'beneficiary' => $entry->beneficiary?->name,
            'arrival' => $entry->arrival,
            'account' => $entry->account,
            'recordedBy' => $entry->recordedBy?->name,
            'amount' => (float) $entry->amount,
            'isIncome' => $entry->isIncome(),
            'source' => $entry,
        ];
    }

    /**
     * @return array{date: CarbonInterface, label: string, reference: null, type: string, beneficiary: null, arrival: Arrival, account: TreasuryAccount, recordedBy: null, amount: float, isIncome: false, source: ArrivalExpense}
     */
    private function arrivalExpenseLine(ArrivalExpense $expense): array
    {
        return [
            'date' => $expense->spent_at,
            'label' => $expense->label,
            'reference' => null,
            'type' => $expense->expenseType?->name ?? 'Frais d\'arrivage',
            'beneficiary' => null,
            'arrival' => $expense->arrival,
            'account' => $expense->account,
            'recordedBy' => null,
            'amount' => (float) $expense->amount,
            'isIncome' => false,
            'source' => $expense,
        ];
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
