@props(['id', 'name', 'label', 'hint' => null, 'required' => false])
<div {{ $attributes->class('space-y-1.5') }}>
  <label for="{{ $id }}" class="block text-sm font-semibold text-midnight">{{ $label }}
    @if ($required)<span aria-hidden="true" class="text-danger">*</span><span class="visually-hidden">(wajib)</span>@endif</label>
  @if ($hint)<p id="{{ $id }}-hint" class="text-xs text-text-secondary">{{ $hint }}</p>@endif
  {{ $slot }}
  @error($name)<p id="{{ $id }}-error" class="text-sm font-medium text-danger">{{ $message }}</p>@enderror
</div>
