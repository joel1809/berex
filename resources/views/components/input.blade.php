{{-- restore: show again what was typed and its error after a refused submission; false when another form of the page was sent. --}}
@props(['name', 'label' => null, 'type' => 'text', 'value' => null, 'required' => false, 'hint' => null, 'id' => null, 'restore' => true])
@php
    $id ??= str_replace(['[', ']', '.'], '_', $name);
    $errorKey = str_replace(['[', ']'], ['.', ''], $name);
    $current = $type === 'password' ? null : ($restore ? old($errorKey, $value) : $value);
    $error = $restore ? $errors->first($errorKey) : '';
@endphp
@if ($label)
  <label class="form-label" for="{{ $id }}">{{ $label }} @if ($required)<span class="req">*</span>@endif</label>
@endif
<input type="{{ $type }}" id="{{ $id }}" name="{{ $name }}" @if (! is_null($current)) value="{{ $current }}" @endif
  @required($required) {{ $attributes->class(['form-control', 'is-invalid' => $error !== '']) }}>
@if ($error !== '')<div class="invalid-feedback">{{ $error }}</div>@endif
@if ($hint)<div class="form-text">{{ $hint }}</div>@endif
