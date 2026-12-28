<x-layouts.app :title="$arrival->label">
  <x-page-head :title="$arrival->label"
    :subtitle="($arrival->supplier?->name ?? 'Fournisseur non précisé').' · arrivé le '.$arrival->received_at->translatedFormat('j F Y')"
    :breadcrumbs="['Arrivages' => route('admin.arrivals.index', $arrival->isArchived() ? ['vue' => 'archives'] : []), $arrival->label]">
    <a href="{{ route('admin.arrivals.edit', $arrival) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-pencil-square me-1"></i>Modifier</a>
    @unless ($arrival->isArchived())
      <a href="{{ route('admin.stock.entries.create', ['arrival' => $arrival->id]) }}" class="btn btn-primary btn-sm"><i class="bi bi-box-arrow-in-down me-1"></i>Ajouter un produit reçu</a>
    @endunless
  </x-page-head>

  <x-form-errors />

  <div class="mb-3">
    @if ($arrival->isArchived())
      <x-status class="status-muted" :label="'Archivé — tout a été vendu le '.$arrival->closed_at->format('d/m/Y')" />
    @elseif ($summary['received'] === 0)
      <x-status class="status-warning" label="En attente des produits reçus" />
    @else
      <x-status class="status-success" label="En cours de vente" />
    @endif
  </div>

  <section class="row g-3 mb-3" aria-label="Bilan de l'arrivage">
    <x-kpi icon="bi-box-seam" label="Quantité vendue" :value="number_format($summary['sold'], 0, ',', ' ').' / '.number_format($summary['received'], 0, ',', ' ')" :meta="number_format($summary['remaining'], 0, ',', ' ').' restant(s) en stock'" />
    <x-kpi icon="bi-cash-stack" label="Chiffre d'affaires" :value="\App\Support\Money::format($summary['revenue'])" meta="Ventes issues de cet arrivage" />
    <x-kpi icon="bi-receipt" label="Coût total" :value="\App\Support\Money::format($summary['totalCost'])" :meta="'Achat '.\App\Support\Money::format($summary['purchaseCost']).' + charges '.\App\Support\Money::format($summary['expenses'])" />
    <x-kpi icon="bi-graph-up-arrow" :label="$arrival->isArchived() ? 'Bénéfice' : 'Bénéfice à ce jour'" :value="\App\Support\Money::format($summary['profit'])"
      :tone="$summary['profit'] >= 0 ? 'success' : 'danger'" meta="Chiffre d'affaires − coût total" />
  </section>

  <section class="card mb-3">
    <div class="card-pad pb-0"><div class="card-title-row"><h2>Produits reçus</h2><span class="cell-sub">Marge sur les ventes : @money($summary['grossMargin'])</span></div></div>
    @if ($summary['lines']->isEmpty())
      <x-empty icon="bi-box" title="Aucun produit reçu">
        <a href="{{ route('admin.stock.entries.create', ['arrival' => $arrival->id]) }}" class="btn btn-primary btn-sm mt-2">Ajouter un produit reçu</a>
      </x-empty>
    @else
      <div class="table-responsive">
        <table class="table data-table mb-0">
          <thead>
            <tr><th>Produit / lot</th><th class="text-end">Reçu</th><th class="text-end">Vendu</th><th class="text-end">Pertes</th><th class="text-end">Restant</th><th class="text-end">Coût unit.</th><th class="text-end">Chiffre d'affaires</th></tr>
          </thead>
          <tbody>
            @foreach ($summary['lines'] as $line)
              @php($batch = $line['batch'])
              <tr>
                <td>
                  <a href="{{ route('admin.products.show', $batch->product) }}" class="cell-main d-block">{{ $batch->product->name }}</a>
                  <div class="cell-sub">Lot {{ $batch->lot_number }}@if ($batch->product->type) · {{ $batch->product->type->label() }}@endif</div>
                </td>
                <td class="text-end">{{ number_format($batch->quantity_received, 0, ',', ' ') }} <span class="cell-sub">{{ $batch->product->unitFor($batch->quantity_received) }}</span></td>
                <td class="text-end">{{ number_format($line['sold'], 0, ',', ' ') }}</td>
                <td class="text-end">{{ $line['lost'] !== 0 ? number_format($line['lost'], 0, ',', ' ') : '—' }}</td>
                <td class="text-end fw-semibold">{{ number_format($batch->quantity, 0, ',', ' ') }}</td>
                <td class="text-end text-nowrap">{{ $batch->unit_cost !== null ? \App\Support\Money::format($batch->unit_cost) : '—' }} @include('admin.stock._batch-cost', ['batch' => $batch])</td>
                <td class="text-end fw-semibold">@money($line['revenue'])</td>
              </tr>
            @endforeach
          </tbody>
          <tfoot>
            <tr>
              <th>Total</th>
              <th class="text-end">{{ number_format($summary['received'], 0, ',', ' ') }}</th>
              <th class="text-end">{{ number_format($summary['sold'], 0, ',', ' ') }}</th>
              <th class="text-end">{{ $summary['lost'] !== 0 ? number_format($summary['lost'], 0, ',', ' ') : '—' }}</th>
              <th class="text-end">{{ number_format($summary['remaining'], 0, ',', ' ') }}</th>
              <th></th>
              <th class="text-end">@money($summary['revenue'])</th>
            </tr>
          </tfoot>
        </table>
      </div>
    @endif
  </section>

  <section class="card mb-3">
    <div class="card-pad pb-0"><div class="card-title-row"><h2>Clients servis</h2><span class="cell-sub">{{ $customerOrders->count() }} commande(s)</span></div></div>
    @if ($customerOrders->isEmpty())
      <x-empty icon="bi-people" title="Aucun client servi depuis cet arrivage" />
    @else
      <div class="table-responsive">
        <table class="table data-table mb-0">
          <thead><tr><th>Commande</th><th>Client</th><th>Date</th><th class="text-end">Quantité</th><th>Statut</th></tr></thead>
          <tbody>
            @foreach ($customerOrders as $customerOrder)
              @php($order = $customerOrder['order'])
              <tr>
                <td><a href="{{ route('admin.orders.show', $order) }}" class="cell-main">{{ $order->reference }}</a></td>
                <td>
                  <a href="{{ route('admin.customers.show', $order->customer) }}" class="cell-main d-block">{{ $order->customer->name }}</a>
                  @if ($order->contact)<div class="cell-sub">{{ $order->contact->name }}</div>@endif
                </td>
                <td>{{ $order->ordered_at->format('d/m/Y') }}</td>
                <td class="text-end">{{ number_format($customerOrder['quantity'], 0, ',', ' ') }}</td>
                <td><x-status :class="$order->status->badgeClass()" :label="$order->status === \App\Enums\OrderStatus::Pending ? 'Réservée' : $order->status->label()" /></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </section>

  <div class="row g-3">
    <div class="col-xl-8">
      <section class="card">
        <div class="card-pad pb-0"><div class="card-title-row"><h2>Charges de l'arrivage</h2><span class="cell-sub">Transport, taxes, dédouanement...</span></div></div>
        @if ($arrival->expenses->isNotEmpty())
          <div class="table-responsive">
            <table class="table data-table mb-0">
              <thead><tr><th>Date</th><th>Type de charges</th><th>Payé depuis</th><th class="text-end">Montant</th><th></th></tr></thead>
              <tbody>
                @foreach ($arrival->expenses->sortBy('spent_at') as $expense)
                  <tr>
                    <td>{{ $expense->spent_at->format('d/m/Y') }}</td>
                    <td>
                      {{ $expense->expenseType?->name ?? $expense->label }}
                      @if ($expense->expenseType && $expense->expenseType->name !== $expense->label)<div class="cell-sub">{{ $expense->label }}</div>@endif
                    </td>
                    <td>{{ $expense->account->label() }}</td>
                    <td class="text-end fw-semibold">@money($expense->amount)</td>
                    <td class="text-end">
                      <form method="POST" action="{{ route('admin.arrivals.expenses.destroy', [$arrival, $expense]) }}" data-confirm="Supprimer la charge « {{ $expense->label }} » ?" data-confirm-class="btn-danger" data-confirm-label="Supprimer">
                        @csrf @method('DELETE')
                        <button type="submit" class="icon-btn text-danger" aria-label="Supprimer" title="Supprimer"><i class="bi bi-trash"></i></button>
                      </form>
                    </td>
                  </tr>
                @endforeach
              </tbody>
              <tfoot><tr><th colspan="3" class="text-end">Total des charges</th><th class="text-end">@money($summary['expenses'])</th><th></th></tr></tfoot>
            </table>
          </div>
        @endif
        <form method="POST" action="{{ route('admin.arrivals.expenses.store', $arrival) }}" class="card-pad">
          @csrf
          <div class="row g-2 align-items-end">
            <div class="col-md-4"><x-select name="expense_type_id" label="Type de charges" :options="$expenseTypes->pluck('name', 'id')" placeholder="Choisir..." required /></div>
            <div class="col-md-5"><x-input name="label" label="Précision" placeholder="Transitaire, n° de facture..." maxlength="255" /></div>
            <div class="col-md-3"><x-input name="amount" type="number" step="{{ \App\Support\Money::step() }}" min="{{ \App\Support\Money::step() }}" label="Montant ({{ config('berex.currency') }})" required /></div>
            <div class="col-md-4"><x-select name="account" label="Payé depuis" :options="\App\Enums\TreasuryAccount::options()" :value="\App\Enums\TreasuryAccount::Cash" required /></div>
            <div class="col-md-5"><x-input name="spent_at" type="date" label="Date" :value="today()->toDateString()" :max="today()->toDateString()" required /></div>
            <div class="col-md-3"><button type="submit" class="btn btn-outline-primary w-100"><i class="bi bi-plus-lg me-1"></i>Ajouter</button></div>
          </div>
          @if (auth()->user()->isAdmin())<a href="{{ route('admin.expense-types.index') }}" class="small d-inline-block mt-2">Gérer les types de charges</a>@endif
        </form>
      </section>
    </div>

    <div class="col-xl-4">
      @if (auth()->user()->isAdmin())
        <section class="card card-pad mb-3">
          <h2 class="h6 mb-2">Règlement fournisseur</h2>
          <ul class="info-list">
            <li><span>Valeur d'achat</span><strong>@money($summary['purchaseCost'])</strong></li>
            <li><span>Déjà payé</span><strong>@money($summary['supplierPaid'])</strong></li>
            <li><span>Reste à payer</span><strong @class(['text-danger' => $summary['supplierDue'] > 0, 'text-success' => $summary['supplierDue'] <= 0])>@money(max($summary['supplierDue'], 0))</strong></li>
          </ul>
          @foreach ($arrival->supplierPayments->sortBy('paid_at') as $supplierPayment)
            <div class="d-flex justify-content-between align-items-center small border-top pt-2 mt-2">
              <span>{{ $supplierPayment->paid_at->format('d/m/Y') }} · {{ $supplierPayment->account->label() }}@if ($supplierPayment->reference) · {{ $supplierPayment->reference }}@endif</span>
              <span class="d-flex align-items-center gap-2">
                <strong>@money($supplierPayment->amount)</strong>
                <form method="POST" action="{{ route('admin.accounting.supplier-payments.destroy', $supplierPayment) }}" data-confirm="Supprimer ce paiement fournisseur ?" data-confirm-class="btn-danger" data-confirm-label="Supprimer">
                  @csrf @method('DELETE')
                  <button type="submit" class="icon-btn text-danger" aria-label="Supprimer" title="Supprimer"><i class="bi bi-trash"></i></button>
                </form>
              </span>
            </div>
          @endforeach
          @if ($arrival->supplier_id)
            <form method="POST" action="{{ route('admin.accounting.supplier-payments.store') }}" class="border-top pt-3 mt-3">
              @csrf
              <input type="hidden" name="arrival_id" value="{{ $arrival->id }}">
              <div class="row g-2">
                <div class="col-6"><x-input name="amount" id="supplier_amount" type="number" step="{{ \App\Support\Money::step() }}" min="{{ \App\Support\Money::step() }}" label="Montant" :value="$summary['supplierDue'] > 0 ? $summary['supplierDue'] : null" required /></div>
                <div class="col-6"><x-input name="paid_at" type="date" label="Date" :value="today()->toDateString()" :max="today()->toDateString()" required /></div>
                <div class="col-6"><x-select name="account" id="supplier_account" label="Payé depuis" :options="\App\Enums\TreasuryAccount::options()" :value="\App\Enums\TreasuryAccount::Bank" required /></div>
                <div class="col-6"><x-input name="reference" label="Référence" /></div>
                <div class="col-12"><button type="submit" class="btn btn-outline-primary w-100"><i class="bi bi-cash-coin me-1"></i>Payer le fournisseur</button></div>
              </div>
            </form>
          @else
            <p class="small text-secondary mt-2 mb-0">Indiquez le fournisseur de cet arrivage pour enregistrer un paiement.</p>
          @endif
        </section>
      @endif
      <section class="card card-pad mb-3">
        <h2 class="h6 mb-2">Informations</h2>
        <ul class="info-list">
          <li><span>Fournisseur</span><strong>{{ $arrival->supplier?->name ?? '—' }}</strong></li>
          <li><span>Commandé le</span><strong>{{ $arrival->ordered_at?->format('d/m/Y') ?? '—' }}</strong></li>
          <li><span>Arrivé le</span><strong>{{ $arrival->received_at->format('d/m/Y') }}</strong></li>
          <li><span>Épuisé le</span><strong>{{ $arrival->closed_at?->format('d/m/Y') ?? '—' }}</strong></li>
          <li><span>Saisi par</span><strong>{{ $arrival->createdBy?->name ?? '—' }}</strong></li>
        </ul>
      </section>
      @if ($arrival->notes)
        <section class="card card-pad mb-3"><h2 class="h6">Remarques</h2><p class="mb-0 text-secondary">{{ $arrival->notes }}</p></section>
      @endif
      @if ($arrival->batches->isEmpty())
        <form method="POST" action="{{ route('admin.arrivals.destroy', $arrival) }}" class="text-end" data-confirm="Supprimer {{ $arrival->label }} ?" data-confirm-class="btn-danger" data-confirm-label="Supprimer">
          @csrf @method('DELETE')
          <button type="submit" class="btn btn-link text-danger btn-sm"><i class="bi bi-trash me-1"></i>Supprimer cet arrivage</button>
        </form>
      @endif
    </div>
  </div>
</x-layouts.app>
