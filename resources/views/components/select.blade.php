{{-- restore: show again what was typed and its error after a refused submission; false when another form of the page was sent. --}}
@props(['name', 'label' => null, 'options' => [], 'value' => null, 'required' => false, 'placeholder' => null, 'id' => null, 'hint' => null, 'restore' => true])
@php
    $id ??= str_replace(['[', ']', '.'], '_', $name);
    $value = $value instanceof \BackedEnum ? $value->value : $value;
    $current = (string) ($restore ? old($name, $value) : $value);
    $error = $restore ? $errors->first($name) : '';
@endphp
@if ($label)
  <label class="form-label" for="{{ $id }}">{{ $label }} @if ($required)<span class="req">*</span>@endif</label>
@endif
<select id="{{ $id }}" name="{{ $name }}" @required($required) {{ $attributes->class(['form-select', 'is-invalid' => $error !== '']) }}>
  @if ($placeholder !== null)<option value="">{{ $placeholder }}</option>@endif
  @foreach ($options as $optionValue => $optionLabel)
    <option value="{{ $optionValue }}" @selected($current === (string) $optionValue)>{{ $optionLabel }}</option>
  @endforeach
  {{ $slot }}
</select>
@if ($error !== '')<div class="invalid-feedback">{{ $error }}</div>@endif
@if ($hint)<div class="form-text">{{ $hint }}</div>@endif
