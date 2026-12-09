<x-layouts.app :title="$customer->name">
  <nav aria-label="Fil d'Ariane">
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="{{ route('home') }}">Accueil</a></li>
      <li class="breadcrumb-item"><a href="{{ route('admin.customers.index') }}">Clients</a></li>
      <li class="breadcrumb-item active" aria-current="page">{{ $customer->name }}</li>
    </ol>
  </nav>

  <x-form-errors />

  <section class="card card-pad mb-3">
    <div class="profile-head">
      <span class="avatar profile-avatar"><i class="bi {{ $customer->type->icon() }}"></i></span>
      <div class="flex-grow-1">
        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
          <h1 class="h4 mb-0">{{ $customer->name }}</h1>
          <x-status :class="$customer->type->badgeClass()" :label="$customer->type->label()" />
          @unless ($customer->is_active)<x-status class="status-muted" label="Désactivé" />@endunless
        </div>
        <div class="profile-meta">
          @if ($customer->email)<span><i class="bi bi-envelope"></i>{{ $customer->email }}</span>@endif
          @if ($customer->phone)<span><i class="bi bi-telephone"></i>{{ $customer->phone }}</span>@endif
          @if ($customer->address || $customer->city)<span><i class="bi bi-geo-alt"></i>{{ collect([$customer->address, $customer->city])->filter()->implode(', ') }}</span>@endif
          <span><i class="bi bi-calendar3"></i>Client depuis {{ $customer->created_at->translatedFormat('F Y') }}</span>
        </div>
      </div>
      <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('admin.customers.edit', $customer) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-pencil-square me-1"></i>Modifier</a>
        <a href="{{ route('admin.orders.create', ['customer' => $customer->id]) }}" class="btn btn-primary btn-sm"><i class="bi bi-cart-plus me-1"></i>Nouvelle commande</a>
      </div>
    </div>
  </section>

  <section class="row g-3 mb-3">
    <div class="col-6 col-xl-3"><div class="card kpi-card"><p class="kpi-label mt-0">Commandes</p><p class="kpi-value">{{ $totals['count'] }}</p></div></div>
    <div class="col-6 col-xl-3"><div class="card kpi-card"><p class="kpi-label mt-0">Volume commandé</p><p class="kpi-value">@money($totals['ordered'])</p><p class="kpi-meta">Hors commandes annulées</p></div></div>
    <div class="col-6 col-xl-3"><div class="card kpi-card"><p class="kpi-label mt-0">Demandeurs</p><p class="kpi-value">{{ $contacts->where('is_active', true)->count() }}</p><p class="kpi-meta">Personnes qui commandent</p></div></div>
    <div class="col-6 col-xl-3"><div class="card kpi-card"><p class="kpi-label mt-0">N° contribuable</p><p class="kpi-value fs-5">{{ $customer->tax_number ?? '—' }}</p></div></div>
  </section>

  <section class="card mb-3">
    <div class="card-pad pb-0">
      <div class="card-title-row">
        <div>
          <h2>Demandeurs</h2>
          <div class="cell-sub">{{ $customer->isClinic() ? 'Personnes de la clinique qui passent les commandes (sans accès à l\'application).' : 'Personnes qui peuvent commander pour ce client (facultatif).' }}</div>
        </div>
        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#contact-new"><i class="bi bi-person-plus me-1"></i>Ajouter un demandeur</button>
      </div>
    </div>
    @if ($contacts->isEmpty())
      <x-empty icon="bi-person-lines-fill" title="Aucun demandeur" :text="$customer->isClinic() ? 'Ajoutez les personnes de la clinique qui vous passent commande : vous les choisirez lors de la saisie.' : null" />
    @else
      <div class="table-responsive">
        <table class="table data-table mb-0">
          <thead><tr><th>Nom</th><th>Fonction</th><th>Contact</th><th class="text-end">Commandes</th><th>Statut</th><th class="text-end">Actions</th></tr></thead>
          <tbody>
            @foreach ($contacts as $contact)
              <tr>
                <td><div class="d-flex align-items-center gap-2"><span class="avatar sm">{{ \Illuminate\Support\Str::of($contact->name)->explode(' ')->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') }}</span><div class="cell-main">{{ $contact->name }}</div></div></td>
                <td>{{ $contact->job_title ?? '—' }}</td>
                <td><div>{{ $contact->phone ?? '—' }}</div><div class="cell-sub">{{ $contact->email }}</div></td>
                <td class="text-end">{{ $contact->orders_count }}</td>
                <td>@if ($contact->is_active)<x-status class="status-success" label="Actif" />@else<x-status class="status-muted" label="Inactif" />@endif</td>
                <td>
                  <div class="d-flex justify-content-end gap-1">
                    <button type="button" class="icon-btn" data-bs-toggle="modal" data-bs-target="#contact-{{ $contact->id }}" title="Modifier" aria-label="Modifier"><i class="bi bi-pencil-square"></i></button>
                    <form method="POST" action="{{ route('admin.customers.contacts.destroy', [$customer, $contact]) }}" data-confirm="Retirer {{ $contact->name }} des demandeurs ? S'il a déjà passé des commandes, il sera seulement désactivé." data-confirm-class="btn-danger" data-confirm-label="Retirer">
                      @csrf @method('DELETE')
                      <button type="submit" class="icon-btn text-danger" title="Retirer" aria-label="Retirer"><i class="bi bi-trash3"></i></button>
                    </form>
                  </div>
                  @include('admin.customers._contact-modal', ['contact' => $contact, 'action' => route('admin.customers.contacts.update', [$customer, $contact])])
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
    @include('admin.customers._contact-modal', ['contact' => null, 'action' => route('admin.customers.contacts.store', $customer)])
  </section>

  <section class="card">
    <div class="card-pad pb-0"><div class="card-title-row"><h2>Commandes</h2></div></div>
    @include('admin.orders._table', ['orders' => $orders, 'showCustomer' => false])
    <x-table-footer :paginator="$orders" />
  </section>

  @if ($customer->notes)
    <section class="card card-pad mt-3"><h2 class="h6">Notes internes</h2><p class="mb-0 text-secondary">{{ $customer->notes }}</p></section>
  @endif
</x-layouts.app>
