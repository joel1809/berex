{{-- Products received with a new arrival: one lot per line. Needs $products. Lives inside a [data-arrival-builder] element. --}}
@php
    $oldLines = collect(old('items', []))->values();
    $productOptions = function ($selected = null) use ($products) {
        $html = '<option value="">Choisir un produit...</option>';
        foreach ($products as $product) {
            $html .= sprintf(
                '<option value="%d" data-unit="%s"%s>%s — %s</option>',
                $product->id,
                e($product->unit),
                (string) $selected === (string) $product->id ? ' selected' : '',
                e($product->name),
                e($product->reference),
            );
        }

        return $html;
    };
    $minExpiry = today()->addDay()->toDateString();
@endphp
<div class="table-responsive">
  <table class="table data-table order-lines mb-0">
    <thead>
      <tr>
        <th style="min-width: 260px">Produit</th>
        <th style="min-width: 150px">N° de lot</th>
        <th style="width: 120px">Quantité</th>
        <th style="min-width: 160px">Péremption</th>
        <th style="width: 150px">Coût unitaire</th>
        <th class="text-end">Total</th>
        <th></th>
      </tr>
    </thead>
    <tbody data-lines>
      @foreach ($oldLines as $index => $line)
        <tr>
          <td>
            <select name="items[{{ $index }}][product_id]" @class(['form-select', 'is-invalid' => $errors->has("items.$index.product_id")]) data-product required aria-label="Produit">{!! $productOptions($line['product_id'] ?? null) !!}</select>
            <div data-unit-hint class="small text-secondary"></div>
          </td>
          <td><input type="text" name="items[{{ $index }}][lot_number]" value="{{ $line['lot_number'] ?? '' }}" maxlength="80" @class(['form-control', 'is-invalid' => $errors->has("items.$index.lot_number")]) required aria-label="Numéro de lot"></td>
          <td><input type="number" name="items[{{ $index }}][quantity]" value="{{ $line['quantity'] ?? 1 }}" min="1" @class(['form-control', 'is-invalid' => $errors->has("items.$index.quantity")]) data-qty required aria-label="Quantité"></td>
          <td><input type="date" name="items[{{ $index }}][expires_at]" value="{{ $line['expires_at'] ?? '' }}" min="{{ $minExpiry }}" @class(['form-control', 'is-invalid' => $errors->has("items.$index.expires_at")]) aria-label="Date de péremption"></td>
          <td><input type="number" name="items[{{ $index }}][unit_cost]" value="{{ $line['unit_cost'] ?? '' }}" step="0.01" min="0" @class(['form-control', 'is-invalid' => $errors->has("items.$index.unit_cost")]) data-cost aria-label="Coût unitaire"></td>
          <td class="text-end fw-semibold line-total" data-line-total>—</td>
          <td class="text-end"><button type="button" class="icon-btn text-danger" data-remove-line aria-label="Retirer la ligne"><i class="bi bi-x-lg"></i></button></td>
        </tr>
      @endforeach
    </tbody>
  </table>
</div>
<div class="text-center text-secondary py-4 d-none" data-lines-empty>Aucun produit. L'arrivage sera créé vide.</div>
<div class="card-pad pt-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
  <div>
    <button type="button" class="btn btn-outline-primary btn-sm" data-add-line><i class="bi bi-plus-lg me-1"></i>Ajouter un produit</button>
    <a href="{{ route('admin.products.create') }}" class="btn btn-link btn-sm">Créer un produit</a>
  </div>
  <div>Coût d'achat total : <strong data-arrival-total>0 {{ config('berex.currency') }}</strong></div>
</div>

<template data-line-template>
  <tr>
    <td>
      <select name="items[__INDEX__][product_id]" class="form-select" data-product required aria-label="Produit">{!! $productOptions() !!}</select>
      <div data-unit-hint class="small text-secondary"></div>
    </td>
    <td><input type="text" name="items[__INDEX__][lot_number]" maxlength="80" class="form-control" required aria-label="Numéro de lot"></td>
    <td><input type="number" name="items[__INDEX__][quantity]" value="1" min="1" class="form-control" data-qty required aria-label="Quantité"></td>
    <td><input type="date" name="items[__INDEX__][expires_at]" min="{{ $minExpiry }}" class="form-control" aria-label="Date de péremption"></td>
    <td><input type="number" name="items[__INDEX__][unit_cost]" step="0.01" min="0" class="form-control" data-cost aria-label="Coût unitaire"></td>
    <td class="text-end fw-semibold line-total" data-line-total>—</td>
    <td class="text-end"><button type="button" class="icon-btn text-danger" data-remove-line aria-label="Retirer la ligne"><i class="bi bi-x-lg"></i></button></td>
  </tr>
</template>
