<x-layouts.app title="Compte de résultat">
  <x-page-head title="Compte de résultat" :subtitle="'Du '.$from->format('d/m/Y').' au '.$to->format('d/m/Y').' — ventes validées ou livrées, à leur date de vente.'" :breadcrumbs="['Comptabilité', 'Compte de résultat']" />

  <section class="row g-3 mb-4">
    <x-kpi icon="bi-cash-stack" label="Chiffre d'affaires" :value="\App\Support\Money::format($statement['revenue'])" />
    <x-kpi icon="bi-graph-up" label="Marge brute" :value="\App\Support\Money::format($statement['grossMargin'])"
      :meta="$statement['revenue'] > 0 ? number_format($statement['grossMargin'] / $statement['revenue'] * 100, 1, ',', ' ').' % du chiffre d\'affaires' : null" />
    <x-kpi icon="bi-receipt" label="Charges" :value="\App\Support\Money::format($statement['stockLosses'] + $statement['arrivalExpenses'] + $statement['totalOperatingExpenses'])" meta="Pertes, frais d'arrivage et charges d'exploitation" />
    <x-kpi icon="bi-trophy" :label="$statement['netResult'] >= 0 ? 'Bénéfice net' : 'Perte nette'" :value="\App\Support\Money::format($statement['netResult'])" :tone="$statement['netResult'] >= 0 ? 'success' : 'danger'" />
  </section>

  <div class="card">
    <x-period-filter :action="route('admin.accounting.income-statement')" :from="$from" :to="$to" />
    <div class="table-responsive">
      <table class="table data-table mb-0">
        <tbody>
          <tr><td>Chiffre d'affaires</td><td class="text-end">@money($statement['revenue'])</td></tr>
          <tr><td>− Coût d'achat des marchandises vendues</td><td class="text-end">@money($statement['costOfGoodsSold'])</td></tr>
          <tr class="fw-semibold"><td>= Marge brute</td><td class="text-end">@money($statement['grossMargin'])</td></tr>
          <tr><td>− Pertes de stock <span class="cell-sub">(périmés, avariés, écarts d'inventaire)</span></td><td class="text-end">@money($statement['stockLosses'])</td></tr>
          <tr><td>− Frais d'arrivage <span class="cell-sub">(transport, dédouanement...)</span></td><td class="text-end">@money($statement['arrivalExpenses'])</td></tr>
          @forelse ($statement['operatingExpenses'] as $expense)
            <tr><td>− {{ $expense['category']->label() }}</td><td class="text-end">@money($expense['amount'])</td></tr>
          @empty
            <tr><td class="text-secondary">− Charges d'exploitation</td><td class="text-end">@money(0)</td></tr>
          @endforelse
          <tr><td>+ Autres recettes</td><td class="text-end">@money($statement['otherIncome'])</td></tr>
        </tbody>
        <tfoot>
          <tr @class(['text-success' => $statement['netResult'] >= 0, 'text-danger' => $statement['netResult'] < 0])>
            <th>= Résultat net</th><th class="text-end">@money($statement['netResult'])</th>
          </tr>
        </tfoot>
      </table>
    </div>
    <p class="card-pad small text-secondary mb-0">Les paiements aux fournisseurs ne sont pas des charges : le coût des marchandises compte au moment où elles sont vendues. Les apports, retraits de l'exploitant et soldes d'ouverture ne modifient pas le résultat.</p>
  </div>
</x-layouts.app>
