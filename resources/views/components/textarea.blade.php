@props(['name', 'label' => null, 'value' => null, 'required' => false, 'rows' => 3, 'id' => null])
@php($id ??= $name)
@if ($label)
  <label class="form-label" for="{{ $id }}">{{ $label }} @if ($required)<span class="req">*</span>@endif</label>
@endif
<textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}" @required($required) {{ $attributes->class(['form-control', 'is-invalid' => $errors->has($name)]) }}>{{ old($name, $value) }}</textarea>
@error($name)<div class="invalid-feedback">{{ $message }}</div>@enderror
