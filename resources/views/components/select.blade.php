@props(['name', 'label' => null, 'options' => [], 'value' => null, 'required' => false, 'placeholder' => null, 'id' => null, 'hint' => null])
@php
    $id ??= str_replace(['[', ']', '.'], '_', $name);
    $current = (string) old($name, $value instanceof \BackedEnum ? $value->value : $value);
@endphp
@if ($label)
  <label class="form-label" for="{{ $id }}">{{ $label }} @if ($required)<span class="req">*</span>@endif</label>
@endif
<select id="{{ $id }}" name="{{ $name }}" @required($required) {{ $attributes->class(['form-select', 'is-invalid' => $errors->has($name)]) }}>
  @if ($placeholder !== null)<option value="">{{ $placeholder }}</option>@endif
  @foreach ($options as $optionValue => $optionLabel)
    <option value="{{ $optionValue }}" @selected($current === (string) $optionValue)>{{ $optionLabel }}</option>
  @endforeach
  {{ $slot }}
</select>
@error($name)<div class="invalid-feedback">{{ $message }}</div>@enderror
@if ($hint)<div class="form-text">{{ $hint }}</div>@endif
