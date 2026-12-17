<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BeneficiaryType;
use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\BeneficiaryRequest;
use App\Models\Beneficiary;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * People and organisations expenses are paid to ("Paramétrage > Bénéficiaires").
 */
class BeneficiaryController extends Controller
{
    public function index(): View
    {
        return view('admin.beneficiaries.index', [
            'beneficiaries' => Beneficiary::query()
                ->withCount('cashEntries')
                ->withSum('cashEntries', 'amount')
                ->orderByDesc('is_active')
                ->orderBy('name')
                ->get(),
            'types' => BeneficiaryType::cases(),
        ]);
    }

    public function store(BeneficiaryRequest $request): RedirectResponse
    {
        Beneficiary::create($request->validated());

        return back()->with('success', 'Bénéficiaire ajouté.');
    }

    public function update(BeneficiaryRequest $request, Beneficiary $beneficiary): RedirectResponse
    {
        $beneficiary->update($request->validated());

        return back()->with('success', 'Bénéficiaire modifié.');
    }

    public function destroy(Beneficiary $beneficiary): RedirectResponse
    {
        if ($beneficiary->cashEntries()->exists()) {
            throw new BusinessRuleException('Ce bénéficiaire a reçu des paiements : désactivez-le plutôt que de le supprimer.');
        }

        $beneficiary->delete();

        return back()->with('success', 'Bénéficiaire supprimé.');
    }
}
