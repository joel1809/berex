@php($title = match ($kind) { 'depense' => 'Mes dépenses', 'recette' => 'Entrées de caisse', default => 'Dépenses & recettes' })
<x-layouts.app :title="$title">
  <x-page-head :title="$title" :breadcrumbs="['Trésorerie', $title]">
    <a href="{{ route('admin.accounting.entries.create', ['type' => 'recette']) }}" class="btn btn-outline-success btn-sm"><i class="bi bi-plus-circle me-1"></i>Nouvelle recette</a>
    <a href="{{ route('admin.accounting.entries.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-dash-circle me-1"></i>Nouvelle dépense</a>
  </x-page-head>

  <x-form-errors />
  <section class="row g-3 mb-4">
    <x-kpi icon="bi-arrow-up-right" label="Dépenses de la période" :value="\App\Support\Money::format($expenseTotal)" tone="danger" />
    <x-kpi icon="bi-arrow-down-left" label="Recettes de la période" :value="\App\Support\Money::format($incomeTotal)" tone="success" />
  </section>

  <div class="card">
    <x-period-filter :action="route('admin.accounting.entries.index')" :from="$from" :to="$to">
      <select name="type" class="form-select form-select-sm w-auto" aria-label="Sens">
        <option value="">Dépenses et recettes</option>
        <option value="depense" @selected($kind === 'depense')>Dépenses</option>
        <option value="recette" @selected($kind === 'recette')>Recettes</option>
      </select>
      @if ($kind === 'depense')
        <select name="expense_type" class="form-select form-select-sm w-auto" aria-label="Type de charges">
          <option value="">Tous les types de charges</option>
          @foreach ($expenseTypes as $expenseType)
            <option value="{{ $expenseType->id }}" @selected((string) request('expense_type') === (string) $expenseType->id)>{{ $expenseType->name }}</option>
          @endforeach
        </select>
        <select name="beneficiary" class="form-select form-select-sm w-auto" aria-label="Bénéficiaire">
          <option value="">Tous les bénéficiaires</option>
          @foreach ($beneficiaries as $beneficiary)
            <option value="{{ $beneficiary->id }}" @selected((string) request('beneficiary') === (string) $beneficiary->id)>{{ $beneficiary->name }}</option>
          @endforeach
        </select>
        <select name="arrival" class="form-select form-select-sm w-auto" aria-label="Arrivage">
          <option value="">Tous les arrivages</option>
          @foreach ($arrivals as $arrival)
            <option value="{{ $arrival->id }}" @selected((string) request('arrival') === (string) $arrival->id)>{{ $arrival->label }}</option>
          @endforeach
        </select>
      @else
        <select name="category" class="form-select form-select-sm w-auto" aria-label="Catégorie">
          <option value="">Toutes les catégories</option>
          @foreach ($categories as $category)
            <option value="{{ $category->value }}" @selected(request('category') === $category->value)>{{ $category->label() }}</option>
          @endforeach
        </select>
      @endif
      <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm w-auto" placeholder="Libellé ou référence..." aria-label="Rechercher">
    </x-period-filter>
    @if ($operations->isEmpty())
      <x-empty icon="bi-receipt" title="Aucune opération sur cette période" />
    @else
      <div class="table-responsive">
        <table class="table data-table mb-0">
          <thead><tr><th>Date</th><th>Libellé</th><th>Type</th><th>Compte</th><th>Saisi par</th><th class="text-end">Montant</th><th></th></tr></thead>
          <tbody>
            @foreach ($operations as $operation)
              <tr>
                <td>{{ $operation['date']->format('d/m/Y') }}</td>
                <td><span class="cell-main d-block">{{ $operation['label'] }}</span>@if ($operation['reference'])<div class="cell-sub">Réf. {{ $operation['reference'] }}</div>@endif @if ($operation['arrival'])<div class="cell-sub"><i class="bi bi-box-seam me-1"></i><a href="{{ route('admin.arrivals.show', $operation['arrival']) }}">{{ $operation['arrival']->label }}</a></div>@endif</td>
                <td>{{ $operation['type'] }}@if ($operation['beneficiary'])<div class="cell-sub">{{ $operation['beneficiary'] }}</div>@endif</td>
                <td>{{ $operation['account']->label() }}</td>
                <td>{{ $operation['recordedBy'] ?? '—' }}</td>
                <td @class(['text-end fw-semibold', 'text-success' => $operation['isIncome'], 'text-danger' => ! $operation['isIncome']])>{{ $operation['isIncome'] ? '+' : '−' }} @money($operation['amount'])</td>
                <td class="text-end">
                  @if ($operation['source'] instanceof \App\Models\ArrivalExpense)
                    <a href="{{ route('admin.arrivals.show', $operation['arrival']) }}#charges" class="icon-btn" aria-label="Voir dans l'arrivage" title="Voir dans l'arrivage"><i class="bi bi-box-arrow-up-right"></i></a>
                  @else
                    <a href="{{ route('admin.accounting.entries.edit', $operation['source']) }}" class="icon-btn" aria-label="Modifier" title="Modifier"><i class="bi bi-pencil-square"></i></a>
                  @endif
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      <x-table-footer :paginator="$operations" />
    @endif
  </div>
</x-layouts.app>
