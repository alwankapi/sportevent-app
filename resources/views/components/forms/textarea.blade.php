@props(['label' => '', 'name' => '', 'rows' => 4, 'required' => false, 'error' => ''])

<div class="space-y-1.5">
    @if($label)
    <label for="{{ $name }}" class="block text-sm font-medium text-midnight">
        {{ $label }}
        @if($required)<span class="text-danger">*</span>@endif
    </label>
    @endif
    
    <textarea 
        id="{{ $name }}"
        name="{{ $name }}"
        rows="{{ $rows }}"
        @if($required) required @endif
        {{ $attributes->merge(['class' => 'w-full rounded-xl border border-line bg-white px-4 py-2.5 text-sm text-midnight placeholder:text-muted focus:border-midnight focus:outline-none focus:ring-2 focus:ring-midnight focus:ring-offset-1 disabled:opacity-60 disabled:cursor-not-allowed resize-y' . ($error ? ' border-danger focus:border-danger focus:ring-danger' : '')]) }}
    >{{ $slot }}</textarea>
    
    @if($error)
    <p class="text-xs text-danger mt-1" role="alert">{{ $error }}</p>
    @endif
</div>
