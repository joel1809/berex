{{-- Order lines editor. Needs $products; optional $sellableStock (quantity each product can supply, by product id), $arrivals (arrivals a line can be served from, with their stock by product), $initialLines (lines of the order being corrected) and $frozenPrices (agreed price by product id). Lives inside a [data-order-builder] element. --}}
@php
    $oldLines = collect(old('items', $initialLines ?? []))->values();
    $frozenPrices ??= [];
    $sellableStock ??= null;
    $arrivals ??= collect();
    $arrivalOptions = function ($selected = null) use ($arrivals) {
        $html = '<option value="">Automatique (péremption la plus proche)</option>';
        foreach ($arrivals as $choice) {
            $html .= sprintf(
                '<option value="%d" data-stock="%s"%s>%s</option>',
                $choice['arrival']->id,
                e(json_encode((object) $choice['stock'])),
                (string) $selected === (string) $choice['arrival']->id ? ' selected' : '',
                e($choice['arrival']->label),
            );
        }

        return $html;
    };
    $productOptions = function ($selected = null) use ($products, $frozenPrices, $sellableStock) {
        $html = '<option value="">Choisir un produit...</option>';
        foreach ($products as $product) {
            $html .= sprintf(
                '<option value="%d" data-price="%s" data-stock="%d" data-unit="%s"%s>%s — %s</option>',
                $product->id,
                e($frozenPrices[$product->id] ?? $product->unit_price),
                $sellableStock === null ? $product->stock_quantity : ($sellableStock[$product->id] ?? 0),
                e($product->unit),
                (string) $selected === (string) $product->id ? ' selected' : '',
                e($product->name),
                e($product->reference),
            );
        }

        return $html;
    };
@endphp
<div class="table-responsive">
  <table class="table data-table order-lines mb-0">
    <thead><tr><th style="min-width: 280px">Produit</th><th style="min-width: 200px">Arrivage</th><th style="width: 130px">Quantité</th><th class="text-end">Prix unitaire</th><th class="text-end">Total</th><th></th></tr></thead>
    <tbody data-lines>
      @foreach ($oldLines as $index => $line)
        <tr>
          <td>
            <select name="items[{{ $index }}][product_id]" @class(['form-select', 'is-invalid' => $errors->has("items.$index.product_id")]) data-product required aria-label="Produit">{!! $productOptions($line['product_id'] ?? null) !!}</select>
            <div data-stock-hint class="small text-secondary"></div>
          </td>
          <td>
            <select name="items[{{ $index }}][arrival_id]" @class(['form-select', 'is-invalid' => $errors->has("items.$index.arrival_id")]) data-arrival aria-label="Arrivage">{!! $arrivalOptions($line['arrival_id'] ?? null) !!}</select>
          </td>
          <td><input type="number" name="items[{{ $index }}][quantity]" value="{{ $line['quantity'] ?? 1 }}" min="1" @class(['form-control', 'is-invalid' => $errors->has("items.$index.quantity")]) data-qty required aria-label="Quantité"></td>
          <td class="text-end" data-line-price>—</td>
          <td class="text-end fw-semibold line-total" data-line-total>—</td>
          <td class="text-end"><button type="button" class="icon-btn text-danger" data-remove-line aria-label="Retirer la ligne"><i class="bi bi-x-lg"></i></button></td>
        </tr>
      @endforeach
    </tbody>
  </table>
</div>
<div class="text-center text-secondary py-4 d-none" data-lines-empty>Aucun article. Ajoutez un produit.</div>
<div class="card-pad pt-3">
  <button type="button" class="btn btn-outline-primary btn-sm" data-add-line><i class="bi bi-plus-lg me-1"></i>Ajouter un produit</button>
</div>

<template data-line-template>
  <tr>
    <td>
      <select name="items[__INDEX__][product_id]" class="form-select" data-product required aria-label="Produit">{!! $productOptions() !!}</select>
      <div data-stock-hint class="small text-secondary"></div>
    </td>
    <td><select name="items[__INDEX__][arrival_id]" class="form-select" data-arrival aria-label="Arrivage">{!! $arrivalOptions() !!}</select></td>
    <td><input type="number" name="items[__INDEX__][quantity]" value="1" min="1" class="form-control" data-qty required aria-label="Quantité"></td>
    <td class="text-end" data-line-price>—</td>
    <td class="text-end fw-semibold line-total" data-line-total>—</td>
    <td class="text-end"><button type="button" class="icon-btn text-danger" data-remove-line aria-label="Retirer la ligne"><i class="bi bi-x-lg"></i></button></td>
  </tr>
</template>
