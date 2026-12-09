<x-layouts.app title="Tableau de bord">
  <div class="page-head">
    <div>
      <h1 class="h4 mb-1">Bonjour, {{ auth()->user()->name }}</h1>
      <p class="text-secondary mb-0">Vue d'ensemble du stock de consommables et des commandes.</p>
    </div>
    <span class="date-chip d-none d-sm-inline-flex"><i class="bi bi-calendar3"></i><span>{{ ucfirst(now()->translatedFormat('l j F Y')) }}</span></span>
  </div>

  <section class="quick-actions mb-4" aria-label="Actions rapides">
    <a href="{{ route('admin.orders.index', ['status' => 'en_attente']) }}" class="qa-tile qa-featured">
      <span class="qa-icon"><i class="bi bi-cart-check"></i></span>
      <span class="qa-text"><span class="qa-title">Commandes à traiter</span><span class="qa-sub">{{ $stats['pendingOrders'] }} en attente</span></span>
      <i class="bi bi-arrow-right qa-arrow"></i>
    </a>
    <a href="{{ route('admin.arrivals.create') }}" class="qa-tile qa-success">
      <span class="qa-icon"><i class="bi bi-truck"></i></span>
      <span class="qa-text"><span class="qa-title">Nouvel arrivage</span><span class="qa-sub">Commande fournisseur reçue</span></span>
      <i class="bi bi-arrow-right qa-arrow"></i>
    </a>
    <a href="{{ route('admin.orders.create') }}" class="qa-tile qa-info">
      <span class="qa-icon"><i class="bi bi-cart-plus"></i></span>
      <span class="qa-text"><span class="qa-title">Saisir une commande</span><span class="qa-sub">Pour une clinique ou un particulier</span></span>
      <i class="bi bi-arrow-right qa-arrow"></i>
    </a>
    <a href="{{ route('admin.stock.batches', ['expiry' => 'soon']) }}" class="qa-tile qa-warning">
      <span class="qa-icon"><i class="bi bi-hourglass-split"></i></span>
      <span class="qa-text"><span class="qa-title">Péremptions</span><span class="qa-sub">Lots à surveiller</span></span>
      <i class="bi bi-arrow-right qa-arrow"></i>
    </a>
    <a href="{{ route('admin.customers.create') }}" class="qa-tile qa-violet">
      <span class="qa-icon"><i class="bi bi-hospital"></i></span>
      <span class="qa-text"><span class="qa-title">Nouveau client</span><span class="qa-sub">Clinique ou particulier</span></span>
      <i class="bi bi-arrow-right qa-arrow"></i>
    </a>
  </section>

  <section class="row g-3 mb-3" aria-label="Indicateurs financiers">
    <x-kpi icon="bi-cash-stack" label="Chiffre d'affaires du mois" :value="\App\Support\Money::format($stats['monthSales'])" :meta="'Depuis le 1er janvier : '.\App\Support\Money::format($stats['yearSales'])" />
    <x-kpi icon="bi-cash-coin" label="Recettes du mois" :value="\App\Support\Money::format($stats['monthCollected'])" :meta="'Encaissé depuis le 1er janvier : '.\App\Support\Money::format($stats['yearCollected'])" :href="route('admin.payments.index')" />
    <x-kpi icon="bi-graph-up-arrow" label="Bénéfice brut du mois" :value="\App\Support\Money::format($stats['monthProfit'])" :meta="'Depuis le 1er janvier : '.\App\Support\Money::format($stats['yearProfit'])" tone="success" />
    <x-kpi icon="bi-wallet2" label="Reste à encaisser" :value="\App\Support\Money::format($stats['outstanding'])" meta="Ventes validées non soldées" :href="route('admin.orders.index', ['payment' => 'unpaid'])" tone="danger" />
  </section>

  <section class="row g-3 mb-4" aria-label="Indicateurs clés">
    <x-kpi icon="bi-hourglass" label="Commandes en attente" :value="$stats['pendingOrders']" meta="À valider" :href="route('admin.orders.index', ['status' => 'en_attente'])" />
    <x-kpi icon="bi-truck" label="Arrivages en cours" :value="$stats['openArrivals']" meta="Pas encore entièrement vendus" :href="route('admin.arrivals.index')" />
    <x-kpi icon="bi-people" label="Clients" :value="$stats['clinics'] + $stats['individuals']" :meta="$stats['clinics'].' cliniques · '.$stats['individuals'].' particuliers'" :href="route('admin.customers.index')" />
    <x-kpi icon="bi-capsule" label="Produits actifs" :value="$stats['products']" meta="Au catalogue" :href="route('admin.products.index')" />
    <x-kpi icon="bi-exclamation-triangle" label="Stock faible / rupture" :value="$stats['lowStock']" meta="Sous le seuil d'alerte" :href="route('admin.products.index', ['stock' => 'low'])" />
    <x-kpi icon="bi-calendar-x" label="Lots à surveiller" :value="$stats['expiringBatches']" :meta="'Périmés ou < '.\App\Models\StockBatch::EXPIRY_WARNING_DAYS.' jours'" :href="route('admin.stock.batches', ['expiry' => 'soon'])" />
  </section>

  <section class="card mb-4">
    <div class="card-pad pb-0"><div class="card-title-row"><h2>Clients qui n'ont pas encore payé</h2><a href="{{ route('admin.orders.index', ['payment' => 'unpaid']) }}" class="small fw-semibold">Toutes les commandes non soldées</a></div></div>
    @if ($debtors->isEmpty())
      <x-empty icon="bi-check2-circle" title="Aucun impayé" text="Toutes les ventes validées sont soldées." />
    @else
      <div class="table-responsive">
        <table class="table data-table mb-0">
          <thead><tr><th>Client</th><th class="text-end">Commandes non soldées</th><th>Plus ancienne</th><th class="text-end">Reste à payer</th><th></th></tr></thead>
          <tbody>
            @foreach ($debtors as $debtor)
              <tr>
                <td><a href="{{ route('admin.customers.show', $debtor['customer']) }}" class="cell-main d-block">{{ $debtor['customer']->name }}</a><div class="cell-sub"><i class="bi {{ $debtor['customer']->type->icon() }} me-1"></i>{{ $debtor['customer']->type->label() }}@if ($debtor['customer']->phone) · {{ $debtor['customer']->phone }}@endif</div></td>
                <td class="text-end">{{ $debtor['orders'] }}</td>
                <td>{{ $debtor['oldest'] ? \Illuminate\Support\Carbon::parse($debtor['oldest'])->format('d/m/Y') : '—' }}</td>
                <td class="text-end fw-semibold text-danger">@money($debtor['due'])</td>
                <td class="text-end"><a href="{{ route('admin.orders.index', ['customer' => $debtor['customer']->id, 'payment' => 'unpaid']) }}" class="btn btn-outline-primary btn-sm">Voir</a></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </section>

  <section class="row g-3 mb-4">
    <div class="col-lg-8">
      <div class="card card-pad h-100">
        <div class="card-title-row"><h2>Chiffre d'affaires et bénéfice brut — 6 derniers mois</h2><span class="cell-sub">Ventes validées et livrées, à la date de vente</span></div>
        <div class="chart-box"><canvas id="salesChart" role="img" aria-label="Ventes mensuelles"></canvas></div>
      </div>
    </div>
    <div class="col-lg-4">
      <div class="card card-pad h-100">
        <div class="card-title-row"><h2>Commandes par statut</h2></div>
        <div class="chart-box"><canvas id="statusChart" role="img" aria-label="Répartition des commandes"></canvas></div>
      </div>
    </div>
  </section>

  <section class="row g-3 mb-4">
    <div class="col-lg-6">
      <div class="card h-100">
        <div class="card-pad pb-0"><div class="card-title-row"><h2>Stock faible</h2><a href="{{ route('admin.products.index', ['stock' => 'low']) }}" class="small fw-semibold">Tout voir</a></div></div>
        @if ($lowStockProducts->isEmpty())
          <x-empty icon="bi-check2-circle" title="Aucun produit sous le seuil" />
        @else
          <div class="table-responsive">
            <table class="table data-table mb-0">
              <thead><tr><th>Produit</th><th class="text-end">Stock</th><th class="text-end">Seuil</th><th></th></tr></thead>
              <tbody>
                @foreach ($lowStockProducts as $product)
                  <tr>
                    <td><a href="{{ route('admin.products.show', $product) }}" class="cell-main d-block">{{ $product->name }}</a><div class="cell-sub">{{ $product->reference }}</div></td>
                    <td class="text-end"><x-status :class="$product->stockBadgeClass()" :label="$product->stock_quantity.' '.$product->unit" /></td>
                    <td class="text-end">{{ $product->alert_threshold }}</td>
                    <td class="text-end"><a href="{{ route('admin.stock.entries.create', ['product' => $product->id]) }}" class="btn btn-outline-primary btn-sm">Réapprovisionner</a></td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        @endif
      </div>
    </div>
    <div class="col-lg-6">
      <div class="card h-100">
        <div class="card-pad pb-0"><div class="card-title-row"><h2>Péremptions proches</h2><a href="{{ route('admin.stock.batches', ['expiry' => 'soon']) }}" class="small fw-semibold">Tout voir</a></div></div>
        @if ($expiringBatches->isEmpty())
          <x-empty icon="bi-check2-circle" title="Aucun lot à surveiller" />
        @else
          <div class="table-responsive">
            <table class="table data-table mb-0">
              <thead><tr><th>Produit / lot</th><th class="text-end">Qté</th><th>Péremption</th></tr></thead>
              <tbody>
                @foreach ($expiringBatches as $batch)
                  <tr>
                    <td><a href="{{ route('admin.products.show', $batch->product) }}" class="cell-main d-block">{{ $batch->product->name }}</a><div class="cell-sub">Lot {{ $batch->lot_number }}</div></td>
                    <td class="text-end">{{ $batch->quantity }}</td>
                    <td><x-status :class="$batch->expiryBadgeClass()" :label="$batch->expires_at->format('d/m/Y')" /><div class="cell-sub">{{ $batch->expires_at->diffForHumans() }}</div></td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        @endif
      </div>
    </div>
  </section>

  <div class="card">
    <div class="card-pad pb-0"><div class="card-title-row"><h2>Dernières commandes</h2><a href="{{ route('admin.orders.index') }}" class="small fw-semibold">Toutes les commandes</a></div></div>
    @include('admin.orders._table', ['orders' => $recentOrders])
  </div>

  @push('scripts')
    <script src="{{ asset('assets/js/chart.umd.min.js') }}"></script>
    <script>
      document.addEventListener("DOMContentLoaded", function () {
        var charts = [];
        var sales = @json($salesByMonth);
        var statuses = @json($ordersByStatus);
        var currency = @json(config('berex.currency'));

        function css(name) { return getComputedStyle(document.documentElement).getPropertyValue(name).trim(); }

        function draw() {
          charts.forEach(function (chart) { chart.destroy(); });
          charts = [];
          Chart.defaults.color = css("--muted-text");
          Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;

          charts.push(new Chart(document.getElementById("salesChart"), {
            type: "bar",
            data: {
              labels: sales.map(function (row) { return row.label; }),
              datasets: [
                { label: "Chiffre d'affaires", data: sales.map(function (row) { return row.total; }), backgroundColor: css("--primary-color"), borderRadius: 6, maxBarThickness: 42 },
                { label: "Bénéfice brut", data: sales.map(function (row) { return row.profit; }), backgroundColor: css("--success-color"), borderRadius: 6, maxBarThickness: 42 }
              ]
            },
            options: {
              maintainAspectRatio: false,
              plugins: { legend: { position: "bottom" }, tooltip: { callbacks: { label: function (ctx) { return ctx.dataset.label + " : " + ctx.parsed.y.toLocaleString("fr-FR") + " " + currency; } } } },
              scales: { y: { beginAtZero: true, grid: { color: css("--border-color") }, ticks: { callback: function (v) { return v.toLocaleString("fr-FR"); } } }, x: { grid: { display: false } } }
            }
          }));

          charts.push(new Chart(document.getElementById("statusChart"), {
            type: "doughnut",
            data: {
              labels: statuses.map(function (row) { return row.label; }),
              datasets: [{ data: statuses.map(function (row) { return row.count; }), backgroundColor: [css("--warning-color"), css("--info-color"), css("--success-color"), css("--danger-color")], borderColor: css("--card-bg"), borderWidth: 3 }]
            },
            options: { maintainAspectRatio: false, cutout: "68%", plugins: { legend: { position: "bottom" } } }
          }));
        }

        draw();
        document.addEventListener("estatepro:themechange", draw);
      });
    </script>
  @endpush
</x-layouts.app>
