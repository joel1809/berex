{{-- restore: show again what was typed and its error after a refused submission; false when another form of the page was sent. --}}
@props(['name', 'label', 'checked' => false, 'id' => null, 'hint' => null, 'restore' => true])
@php($id ??= $name)
<div class="form-check form-switch">
  <input type="hidden" name="{{ $name }}" value="0">
  <input class="form-check-input" type="checkbox" role="switch" id="{{ $id }}" name="{{ $name }}" value="1" @checked($restore ? old($name, $checked) : $checked)>
  <label class="form-check-label" for="{{ $id }}">{{ $label }}</label>
  @if ($hint)<div class="form-text">{{ $hint }}</div>@endif
</div>
