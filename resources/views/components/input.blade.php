@props(['name', 'label' => null, 'type' => 'text', 'value' => null, 'required' => false, 'hint' => null, 'id' => null])
@php
    $id ??= str_replace(['[', ']', '.'], '_', $name);
    $errorKey = str_replace(['[', ']'], ['.', ''], $name);
    $current = $type === 'password' ? null : old($errorKey, $value);
@endphp
@if ($label)
  <label class="form-label" for="{{ $id }}">{{ $label }} @if ($required)<span class="req">*</span>@endif</label>
@endif
<input type="{{ $type }}" id="{{ $id }}" name="{{ $name }}" @if (! is_null($current)) value="{{ $current }}" @endif
  @required($required) {{ $attributes->class(['form-control', 'is-invalid' => $errors->has($errorKey)]) }}>
@error($errorKey)<div class="invalid-feedback">{{ $message }}</div>@enderror
@if ($hint)<div class="form-text">{{ $hint }}</div>@endif
