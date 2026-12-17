@php
    use App\Enums\OrderStatus;
    use App\Enums\StockMovementType;

    // Quantities still out per lot (exits minus returns after corrections), with the arrival they came from.
    $lotsByProduct = $order->stockMovements
        ->whereIn('type', [StockMovementType::OrderExit, StockMovementType::OrderReturn])
        ->groupBy('product_id')
        ->map(fn ($movements) => $movements
            ->groupBy('stock_batch_id')
            ->map(function ($batchMovements) {
                $batch = $batchMovements->first()->batch;
                $quantity = -$batchMovements->sum('quantity');

                return $quantity > 0
                    ? ($batch?->arrival ? $batch->arrival->label.' (lot '.$batch->lot_number.')' : 'Lot '.($batch?->lot_number ?? '?')).' ×'.$quantity
                    : null;
            })
            ->filter()
            ->implode(', '));
@endphp
<x-layouts.app :title="'Commande '.$order->reference">
  <x-page-head :title="'Commande '.$order->reference" :subtitle="$order->customer->name.' · vente du '.$order->ordered_at->translatedFormat('j F Y')" :breadcrumbs="['Commandes' => route('admin.orders.index'), $order->reference]">
    <a href="{{ route('admin.orders.invoice', $order) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-printer me-1"></i>Facture</a>
    @if ($order->isEditable())
      <a href="{{ route('admin.orders.edit', $order) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-pencil-square me-1"></i>Modifier</a>
    @endif
    @if ($order->isDeletable())
      <form method="POST" action="{{ route('admin.orders.destroy', $order) }}" data-confirm="Supprimer définitivement la commande {{ $order->reference }} ?{{ $order->hasLeftStock() ? ' Les quantités sorties seront réintégrées dans leurs lots.' : '' }}" data-confirm-class="btn-danger" data-confirm-label="Supprimer">
        @csrf @method('DELETE')
        <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash me-1"></i>Supprimer</button>
      </form>
    @endif
    @if ($order->isCancellable())
      <form method="POST" action="{{ route('admin.orders.cancel', $order) }}" data-confirm="Annuler la commande {{ $order->reference }} ?{{ $order->status === OrderStatus::Validated ? ' Les quantités sorties seront réintégrées dans leurs lots.' : '' }}" data-confirm-class="btn-danger" data-confirm-label="Annuler la commande">
        @csrf
        <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-x-circle me-1"></i>Annuler</button>
      </form>
    @endif
    @if ($order->status === OrderStatus::Pending)
      <form method="POST" action="{{ route('admin.orders.validate', $order) }}" data-confirm="Valider la commande ? Les quantités seront sorties du stock (lots les plus proches de la péremption en premier)." data-confirm-label="Valider">
        @csrf
        <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-clipboard-check me-1"></i>Valider &amp; sortir du stock</button>
      </form>
    @elseif ($order->status === OrderStatus::Validated)
      <form method="POST" action="{{ route('admin.orders.deliver', $order) }}" data-confirm="Confirmer la livraison de la commande au client ?" data-confirm-label="Marquer livrée">
        @csrf
        <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-truck me-1"></i>Marquer livrée</button>
      </form>
    @endif
  </x-page-head>

  <x-form-errors />
  @include('orders._workflow')

  <div class="row g-3">
    <div class="col-xl-8">
      <section class="card mb-3">
        <div class="card-pad pb-0"><div class="card-title-row"><h2>Articles</h2><x-status :class="$order->status->badgeClass()" :label="$order->status->label()" /></div></div>
        @include('orders._items', ['lotsByProduct' => $lotsByProduct])
      </section>

      <section class="card">
        <div class="card-pad pb-0">
          <div class="card-title-row">
            <h2>Paiements</h2>
            @if ($order->status !== OrderStatus::Cancelled && $order->balanceDue() > 0)
              <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#paymentModal"><i class="bi bi-cash-coin me-1"></i>Enregistrer un paiement</button>
            @endif
          </div>
        </div>
        @if ($order->payments->isEmpty())
          <x-empty icon="bi-wallet2" title="Aucun paiement" />
        @else
          <div class="table-responsive">
            <table class="table data-table mb-0">
              <thead><tr><th>Date</th><th>Mode</th><th>Référence</th><th>Saisi par</th><th class="text-end">Montant</th>@if (auth()->user()->isAdmin())<th></th>@endif</tr></thead>
              <tbody>
                @foreach ($order->payments as $payment)
                  <tr>
                    <td>{{ $payment->paid_at->format('d/m/Y') }}</td><td>{{ $payment->method->label() }}</td><td>{{ $payment->reference ?? '—' }}</td><td>{{ $payment->recordedBy?->name ?? '—' }}</td><td class="text-end fw-semibold">@money($payment->amount)</td>
                    @if (auth()->user()->isAdmin())
                      <td class="text-end">
                        <form method="POST" action="{{ route('admin.orders.payments.destroy', [$order, $payment]) }}" data-confirm="Supprimer ce paiement de {{ \App\Support\Money::format($payment->amount) }} ?" data-confirm-class="btn-danger" data-confirm-label="Supprimer">
                          @csrf @method('DELETE')
                          <button type="submit" class="icon-btn text-danger" aria-label="Supprimer le paiement" title="Supprimer le paiement"><i class="bi bi-trash"></i></button>
                        </form>
                      </td>
                    @endif
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        @endif
      </section>
    </div>

    <div class="col-xl-4">
      <section class="card card-pad mb-3">
        <h2 class="h6 mb-2">Client</h2>
        <ul class="info-list">
          <li><span>Client</span><strong><a href="{{ route('admin.customers.show', $order->customer) }}">{{ $order->customer->name }}</a></strong></li>
          <li><span>Type</span><strong>{{ $order->customer->type->label() }}</strong></li>
          <li><span>Demandeur</span><strong>{{ $order->contact?->name ?? '—' }}</strong></li>
          @if ($order->contact?->job_title)<li><span>Fonction</span><strong>{{ $order->contact->job_title }}</strong></li>@endif
          <li><span>Téléphone</span><strong>{{ $order->contact?->phone ?? $order->customer->phone ?? '—' }}</strong></li>
          <li><span>Saisie par</span><strong>{{ $order->createdBy?->name ?? '—' }}</strong></li>
          <li><span>Livraison</span><strong>{{ $order->delivery_address ?? '—' }}</strong></li>
        </ul>
      </section>
      <section class="card card-pad mb-3">
        <h2 class="h6 mb-2">Suivi</h2>
        <ul class="info-list">
          <li><span>Statut</span><strong><x-status :class="$order->status->badgeClass()" :label="$order->status->label()" /></strong></li>
          <li><span>Paiement</span><strong><x-status :class="$order->paymentBadgeClass()" :label="$order->paymentLabel()" /></strong></li>
          <li><span>Validée par</span><strong>{{ $order->validatedBy?->name ?? '—' }}</strong></li>
        </ul>
      </section>
      @if ($order->notes)
        <section class="card card-pad"><h2 class="h6">Remarques</h2><p class="mb-0 text-secondary">{{ $order->notes }}</p></section>
      @endif
    </div>
  </div>

  @if ($order->status !== OrderStatus::Cancelled && $order->balanceDue() > 0)
    <div class="modal fade" id="paymentModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('admin.orders.payments.store', $order) }}" class="modal-content">
          @csrf
          <div class="modal-header"><h2 class="modal-title h5">Paiement — {{ $order->reference }}</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div>
          <div class="modal-body">
            <p class="small text-secondary">Reste à payer : <strong>@money($order->balanceDue())</strong></p>
            <div class="row g-3">
              <div class="col-sm-6"><label class="form-label" for="amount">Montant <span class="req">*</span></label><input type="number" step="{{ \App\Support\Money::step() }}" min="{{ \App\Support\Money::step() }}" max="{{ $order->balanceDue() }}" class="form-control" id="amount" name="amount" value="{{ old('amount', $order->balanceDue()) }}" required></div>
              <div class="col-sm-6"><label class="form-label" for="paid_at">Date <span class="req">*</span></label><input type="date" class="form-control" id="paid_at" name="paid_at" value="{{ old('paid_at', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required></div>
              <div class="col-sm-6">
                <label class="form-label" for="method">Mode <span class="req">*</span></label>
                <select class="form-select" id="method" name="method" required>
                  @foreach ($paymentMethods as $method)<option value="{{ $method->value }}" @selected(old('method') === $method->value)>{{ $method->label() }}</option>@endforeach
                </select>
              </div>
              <div class="col-sm-6"><label class="form-label" for="reference">Référence</label><input class="form-control" id="reference" name="reference" value="{{ old('reference') }}" placeholder="N° transaction, chèque..."></div>
            </div>
          </div>
          <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button><button type="submit" class="btn btn-primary">Enregistrer</button></div>
        </form>
      </div>
    </div>
  @endif
</x-layouts.app>
