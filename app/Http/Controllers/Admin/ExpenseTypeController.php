<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CashEntryCategory;
use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\ExpenseTypeRequest;
use App\Models\ExpenseType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Types of charges offered when recording an expense ("Paramétrage > Type de charges").
 */
class ExpenseTypeController extends Controller
{
    public function index(): View
    {
        return view('admin.expense-types.index', [
            'expenseTypes' => ExpenseType::query()
                ->withCount(['cashEntries', 'arrivalExpenses', 'cashEntries as arrival_cash_entries_count' => fn ($query) => $query->whereNotNull('arrival_id')])
                ->withSum('cashEntries', 'amount')
                ->withSum('arrivalExpenses', 'amount')
                ->orderByDesc('is_active')
                ->orderBy('name')
                ->get(),
            'categories' => CashEntryCategory::expenses(),
        ]);
    }

    public function store(ExpenseTypeRequest $request): RedirectResponse
    {
        ExpenseType::create($request->validated());

        return back()->with('success', 'Type de charges ajouté.');
    }

    /**
     * A new accounting nature also applies to the expenses already recorded with this type.
     * Arrival expenses always count in the profit, so their type cannot become a mere money movement.
     */
    public function update(ExpenseTypeRequest $request, ExpenseType $expenseType): RedirectResponse
    {
        DB::transaction(function () use ($request, $expenseType): void {
            $expenseType->update($request->validated());

            if ($expenseType->wasChanged('category')) {
                $isUsedByArrivals = $expenseType->arrivalExpenses()->exists() || $expenseType->cashEntries()->whereNotNull('arrival_id')->exists();

                if ($isUsedByArrivals && ! $expenseType->category->affectsProfit()) {
                    throw new BusinessRuleException('Ce type de charges est utilisé par des arrivages : sa nature comptable doit rester une charge du résultat.');
                }

                $expenseType->cashEntries()->update(['category' => $expenseType->category]);
            }
        });

        return back()->with('success', 'Type de charges modifié.');
    }

    public function destroy(ExpenseType $expenseType): RedirectResponse
    {
        if ($expenseType->cashEntries()->exists() || $expenseType->arrivalExpenses()->exists()) {
            throw new BusinessRuleException('Ce type de charges est utilisé par des dépenses : désactivez-le plutôt que de le supprimer.');
        }

        $expenseType->delete();

        return back()->with('success', 'Type de charges supprimé.');
    }
}
