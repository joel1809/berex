{{-- Charges entered with a new arrival (transport, taxes...). Needs $expenseTypes. Lives inside a [data-arrival-builder] element. --}}
@php
    $oldCharges = array_filter((array) old('expenses', []), is_array(...));
    $nextIndex = $oldCharges === [] ? 0 : max(array_map(intval(...), array_keys($oldCharges))) + 1;
    $typeOptions = $expenseTypes->pluck('name', 'id')->all();
    $accountOptions = \App\Enums\TreasuryAccount::options();
    $selectOptions = function (iterable $options, $selected = null): string {
        $html = '';
        foreach ($options as $value => $label) {
            $html .= sprintf('<option value="%s"%s>%s</option>', e($value), (string) $selected === (string) $value ? ' selected' : '', e($label));
        }

        return $html;
    };
    $today = today()->toDateString();
@endphp
<div class="table-responsive" data-charges-table>
  <table class="table data-table order-lines mb-0">
    <thead>
      <tr>
        <th>Type de charges</th>
        <th>Précision</th>
        <th>Payé depuis</th>
        <th>Date</th>
        <th>Montant ({{ config('berex.currency') }})</th>
        <th style="width: 1%"></th>
      </tr>
    </thead>
    <tbody data-charge-lines data-next-index="{{ $nextIndex }}">
      @foreach ($oldCharges as $index => $line)
        <tr>
          <td><select name="expenses[{{ $index }}][expense_type_id]" @class(['form-select', 'is-invalid' => $errors->has("expenses.$index.expense_type_id")]) data-charge-type required aria-label="Type de charges"><option value="">Choisir...</option>{!! $selectOptions($typeOptions, $line['expense_type_id'] ?? null) !!}</select></td>
          <td><input type="text" name="expenses[{{ $index }}][label]" value="{{ $line['label'] ?? '' }}" maxlength="255" placeholder="Transitaire, n° de facture..." @class(['form-control', 'is-invalid' => $errors->has("expenses.$index.label")]) aria-label="Précision"></td>
          <td><select name="expenses[{{ $index }}][account]" @class(['form-select', 'is-invalid' => $errors->has("expenses.$index.account")]) data-charge-account required aria-label="Payé depuis">{!! $selectOptions($accountOptions, $line['account'] ?? null) !!}</select></td>
          <td><input type="date" name="expenses[{{ $index }}][spent_at]" value="{{ $line['spent_at'] ?? '' }}" max="{{ $today }}" @class(['form-control', 'is-invalid' => $errors->has("expenses.$index.spent_at")]) required aria-label="Date de la charge"></td>
          <td><input type="number" name="expenses[{{ $index }}][amount]" value="{{ $line['amount'] ?? '' }}" step="{{ \App\Support\Money::step() }}" min="{{ \App\Support\Money::step() }}" @class(['form-control', 'is-invalid' => $errors->has("expenses.$index.amount")]) data-charge-amount required aria-label="Montant"></td>
          <td class="text-end"><button type="button" class="icon-btn text-danger" data-remove-charge aria-label="Retirer la charge"><i class="bi bi-x-lg"></i></button></td>
        </tr>
      @endforeach
    </tbody>
  </table>
</div>
<div class="text-center text-secondary py-4" data-charges-empty>Transport, taxes, dédouanement... Ajoutez ici les charges liées à cet arrivage.</div>
<div class="card-pad pt-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
  <div>
    <button type="button" class="btn btn-outline-primary btn-sm" data-add-charge><i class="bi bi-plus-lg me-1"></i>Ajouter une charge</button>
    @if (auth()->user()->isAdmin())<a href="{{ route('admin.expense-types.index') }}" class="btn btn-link btn-sm">Gérer les types de charges</a>@endif
  </div>
  <div>Total des charges : <strong data-charges-total>0 {{ config('berex.currency') }}</strong></div>
</div>

<template data-charge-template>
  <tr>
    <td><select name="expenses[__INDEX__][expense_type_id]" class="form-select" data-charge-type required aria-label="Type de charges"><option value="">Choisir...</option>{!! $selectOptions($typeOptions) !!}</select></td>
    <td><input type="text" name="expenses[__INDEX__][label]" maxlength="255" placeholder="Transitaire, n° de facture..." class="form-control" aria-label="Précision"></td>
    <td><select name="expenses[__INDEX__][account]" class="form-select" data-charge-account required aria-label="Payé depuis">{!! $selectOptions($accountOptions, \App\Enums\TreasuryAccount::Cash->value) !!}</select></td>
    <td><input type="date" name="expenses[__INDEX__][spent_at]" value="{{ $today }}" max="{{ $today }}" class="form-control" required aria-label="Date de la charge"></td>
    <td><input type="number" name="expenses[__INDEX__][amount]" step="{{ \App\Support\Money::step() }}" min="{{ \App\Support\Money::step() }}" class="form-control" data-charge-amount required aria-label="Montant"></td>
    <td class="text-end"><button type="button" class="icon-btn text-danger" data-remove-charge aria-label="Retirer la charge"><i class="bi bi-x-lg"></i></button></td>
  </tr>
</template>
