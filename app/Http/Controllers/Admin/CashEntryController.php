<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CashEntryCategory;
use App\Enums\TreasuryAccount;
use App\Http\Controllers\Controller;
use App\Http\Requests\AccountingPeriodRequest;
use App\Http\Requests\CashEntryRequest;
use App\Models\CashEntry;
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
        $request->validate(['category' => ['nullable', Rule::enum(CashEntryCategory::class)]]);
        $period = [$request->from()->toDateString(), $request->to()->toDateString()];

        $entries = CashEntry::query()
            ->with('recordedBy')
            ->whereBetween('entry_date', $period)
            ->when($request->query('category'), fn ($query, $category) => $query->where('category', $category))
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
            'categories' => CashEntryCategory::cases(),
            'expenseTotal' => (float) collect(CashEntryCategory::expenses())->sum(fn (CashEntryCategory $category): float => (float) ($totals[$category->value] ?? 0)),
            'incomeTotal' => (float) collect(CashEntryCategory::incomes())->sum(fn (CashEntryCategory $category): float => (float) ($totals[$category->value] ?? 0)),
            'from' => $request->from(),
            'to' => $request->to(),
        ]);
    }

    public function create(Request $request): View
    {
        $isIncome = $request->query('type') === 'recette';

        return view('admin.accounting.entries.form', [
            'entry' => new CashEntry([
                'category' => $isIncome ? CashEntryCategory::OtherIncome : null,
                'account' => TreasuryAccount::Cash,
                'entry_date' => today(),
            ]),
            'isIncome' => $isIncome,
        ]);
    }

    public function store(CashEntryRequest $request): RedirectResponse
    {
        $entry = CashEntry::create([...$request->validated(), 'recorded_by' => $request->user()->id]);

        return redirect()->route('admin.accounting.entries.index')
            ->with('success', ($entry->isIncome() ? 'Recette' : 'Dépense').' enregistrée.');
    }

    public function edit(CashEntry $entry): View
    {
        return view('admin.accounting.entries.form', [
            'entry' => $entry,
            'isIncome' => $entry->isIncome(),
        ]);
    }

    public function update(CashEntryRequest $request, CashEntry $entry): RedirectResponse
    {
        $entry->update($request->validated());

        return redirect()->route('admin.accounting.entries.index')->with('success', 'Opération mise à jour.');
    }

    public function destroy(CashEntry $entry): RedirectResponse
    {
        $entry->delete();

        return redirect()->route('admin.accounting.entries.index')->with('success', 'Opération supprimée.');
    }
}
