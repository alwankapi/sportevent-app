@props(['id', 'name', 'hasHint' => false])
@php
  $describedBy = trim(($hasHint ? $id.'-hint ' : '').($errors->has($name) ? $id.'-error' : ''));
@endphp
<input id="{{ $id }}" name="{{ $name }}"
       aria-invalid="{{ $errors->has($name) ? 'true' : 'false' }}"
       @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
       {{ $attributes->class('min-h-12 w-full rounded-xl border border-line bg-white px-4 text-base text-midnight placeholder:text-text-secondary/70 aria-[invalid=true]:border-danger aria-[invalid=true]:bg-danger/5') }}>
