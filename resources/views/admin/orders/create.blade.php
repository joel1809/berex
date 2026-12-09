@php($editing = $order->exists)
<x-layouts.app :title="$editing ? 'Modifier '.$order->reference : 'Nouvelle commande'">
  <x-page-head :title="$editing ? 'Modifier la commande '.$order->reference : 'Nouvelle commande'"
    :subtitle="$editing ? 'Corrigez le client, les produits ou les quantités. Si la commande est déjà sortie du stock, le stock est réajusté automatiquement.' : 'Saisie d\'une commande pour une clinique ou un particulier (téléphone, e-mail, comptoir...).'"
    :breadcrumbs="$editing ? ['Commandes' => route('admin.orders.index'), $order->reference => route('admin.orders.show', $order), 'Modifier'] : ['Commandes' => route('admin.orders.index'), 'Nouvelle']" />
  <x-form-errors />

  <form method="POST" action="{{ $editing ? route('admin.orders.update', $order) : route('admin.orders.store') }}" data-order-builder data-currency="{{ config('berex.currency') }}" data-decimals="{{ config('berex.currency_decimals') }}">
    @csrf
    @if ($editing) @method('PUT') @endif
    <div class="row g-3">
      <div class="col-xl-8">
        <section class="card card-pad mb-3">
          <h2 class="form-section-title">Client</h2>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label" for="customer_id">Client <span class="req">*</span></label>
              <select id="customer_id" name="customer_id" @class(['form-select', 'is-invalid' => $errors->has('customer_id')]) data-customer-select required>
                <option value="">Choisir un client...</option>
                @foreach ($customers as $customer)
                  <option value="{{ $customer->id }}" data-address="{{ collect([$customer->address, $customer->city])->filter()->implode(', ') }}" @selected((string) old('customer_id', $selectedCustomerId) === (string) $customer->id)>{{ $customer->name }} ({{ $customer->type->label() }})</option>
                @endforeach
              </select>
              @error('customer_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
              <label class="form-label" for="contact_id">Demandeur</label>
              <select id="contact_id" name="contact_id" @class(['form-select', 'is-invalid' => $errors->has('contact_id')]) data-buyer-select>
                <option value="">Non précisé</option>
                @foreach ($customers as $customer)
                  @foreach ($customer->contacts as $contact)
                    <option value="{{ $contact->id }}" data-customer="{{ $customer->id }}" @selected((string) old('contact_id', $order->contact_id) === (string) $contact->id)>{{ $contact->name }}{{ $contact->job_title ? ' — '.$contact->job_title : '' }}</option>
                  @endforeach
                @endforeach
              </select>
              <div class="form-text">Pour une clinique : la personne qui a passé la commande (téléphone, e-mail...).</div>
              @error('contact_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
              <x-input name="ordered_at" type="date" label="Date de la vente" :value="$order->ordered_at?->toDateString()" :max="today()->toDateString()" required hint="Modifiable si la vente est saisie après coup." />
            </div>
            <div class="col-md-8"><x-input name="delivery_address" label="Adresse de livraison" :value="$order->delivery_address" data-delivery-address /></div>
          </div>
        </section>

        <section class="card mb-3">
          <div class="card-pad pb-0"><h2 class="form-section-title">Articles</h2><p class="form-section-desc mb-0">Le stock est vérifié et sorti lors de la validation : lots les plus proches de la péremption d'abord, puis les arrivages les plus anciens. La provenance s'affiche sur la commande.</p></div>
          @include('orders._lines', ['products' => $products, 'initialLines' => $initialLines, 'frozenPrices' => $frozenPrices])
        </section>

        <section class="card card-pad mb-3">
          <x-textarea name="notes" label="Remarques" :value="$order->notes" />
        </section>
      </div>

      <div class="col-xl-4">
        <div class="card card-pad order-summary">
          <h2 class="form-section-title">Récapitulatif</h2>
          <ul class="info-list mb-3">
            <li><span>Articles</span><strong data-order-count>0</strong></li>
            <li><span>Total</span><strong class="grand" data-order-total>0 {{ config('berex.currency') }}</strong></li>
          </ul>
          <button type="submit" class="btn btn-primary w-100"><i class="bi bi-check2 me-1"></i>{{ $editing ? 'Enregistrer les corrections' : 'Créer la commande' }}</button>
          <a href="{{ $editing ? route('admin.orders.show', $order) : route('admin.orders.index') }}" class="btn btn-outline-secondary w-100 mt-2">Annuler</a>
        </div>
      </div>
    </div>
  </form>
</x-layouts.app>
