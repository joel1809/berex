<x-layouts.app title="Compte de résultat">
  <x-page-head title="Compte de résultat" :subtitle="($arrival ? $arrival->label.' · du ' : 'Du ').$from->format('d/m/Y').' au '.$to->format('d/m/Y')" :breadcrumbs="['Trésorerie', 'Compte de résultat']" />

  <x-form-errors />
  <section class="row g-3 mb-4">
    <x-kpi icon="bi-cash-stack" label="Chiffre d'affaires" :value="\App\Support\Money::format($statement['revenue'])" />
    <x-kpi icon="bi-graph-up" label="Marge brute" :value="\App\Support\Money::format($statement['grossMargin'])"
      :meta="$statement['revenue'] > 0 ? number_format($statement['grossMargin'] / $statement['revenue'] * 100, 1, ',', ' ').' % du chiffre d\'affaires' : null" />
    <x-kpi icon="bi-receipt" label="Charges" :value="\App\Support\Money::format($statement['stockLosses'] + $statement['arrivalExpenses'] + $statement['totalOperatingExpenses'])" :meta="$arrival ? 'Pertes et frais d\'arrivage' : 'Pertes, frais d\'arrivage et charges d\'exploitation'" />
    <x-kpi icon="bi-trophy" :label="$arrival ? 'Résultat de l\'arrivage' : ($statement['netResult'] >= 0 ? 'Bénéfice net' : 'Perte nette')" :value="\App\Support\Money::format($statement['netResult'])" :tone="$statement['netResult'] >= 0 ? 'success' : 'danger'" />
  </section>

  <div class="card">
    <x-period-filter :action="route('admin.accounting.income-statement')" :from="$from" :to="$to">
      <select name="arrivage" class="form-select form-select-sm w-auto" aria-label="Arrivage">
        <option value="">Tous les arrivages</option>
        @foreach ($arrivals as $arrivalOption)
          <option value="{{ $arrivalOption->id }}" @selected($arrival?->is($arrivalOption))>{{ $arrivalOption->label }}</option>
        @endforeach
      </select>
    </x-period-filter>
    @if ($arrival)
      <p class="card-pad py-2 mb-0 small text-secondary">
        Ventes, pertes et frais de cet arrivage sur la période choisie. Les dépenses qui ne sont liées à aucun arrivage (loyer, salaires...) et les autres recettes ne sont pas comptées ici.
        <a href="{{ route('admin.arrivals.show', $arrival) }}">Voir la fiche de l'arrivage</a>
      </p>
    @endif
    <div class="table-responsive">
      <table class="table data-table mb-0">
        <tbody>
          <tr><td>Chiffre d'affaires</td><td class="text-end">@money($statement['revenue'])</td></tr>
          <tr><td>− Coût d'achat des marchandises vendues</td><td class="text-end">@money($statement['costOfGoodsSold'])</td></tr>
          <tr class="fw-semibold"><td>= Marge brute</td><td class="text-end">@money($statement['grossMargin'])</td></tr>
          <tr><td>− Pertes de stock <span class="cell-sub">(périmés, avariés, écarts d'inventaire)</span></td><td class="text-end">@money($statement['stockLosses'])</td></tr>
          <tr><td>− Frais d'arrivage <span class="cell-sub">(transport, dédouanement...)</span></td><td class="text-end">@money($statement['arrivalExpenses'])</td></tr>
          @unless ($arrival)
            @forelse ($statement['operatingExpenses'] as $expense)
              <tr><td>− {{ $expense['category']->label() }}</td><td class="text-end">@money($expense['amount'])</td></tr>
            @empty
              <tr><td class="text-secondary">− Charges d'exploitation</td><td class="text-end">@money(0)</td></tr>
            @endforelse
            <tr><td>+ Autres recettes</td><td class="text-end">@money($statement['otherIncome'])</td></tr>
          @endunless
        </tbody>
        <tfoot>
          <tr @class(['text-success' => $statement['netResult'] >= 0, 'text-danger' => $statement['netResult'] < 0])>
            <th>= {{ $arrival ? 'Résultat de l\'arrivage' : 'Résultat net' }}</th><th class="text-end">@money($statement['netResult'])</th>
          </tr>
        </tfoot>
      </table>
    </div>
  </div>
</x-layouts.app>
