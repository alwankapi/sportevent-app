@props(['label' => '', 'name' => '', 'rows' => 4, 'required' => false, 'error' => ''])

<div class="space-y-1.5">
    @if($label)
    <label for="{{ $name }}" class="block text-sm font-medium text-text-primary">
        {{ $label }}
        @if($required)<span class="text-destructive">*</span>@endif
    </label>
    @endif
    
    <textarea 
        id="{{ $name }}"
        name="{{ $name }}"
        rows="{{ $rows }}"
        @if($required) required @endif
        {{ $attributes->merge(['class' => 'w-full rounded-lg border border-border bg-white px-4 py-2.5 text-sm text-text-primary placeholder:text-text-secondary focus:border-midnight focus:outline-none focus:ring-2 focus:ring-midnight focus:ring-offset-1 disabled:opacity-60 disabled:cursor-not-allowed resize-y' . ($error ? ' border-destructive focus:border-destructive focus:ring-destructive' : '')]) }}
    >{{ $slot }}</textarea>
    
    @if($error)
    <p class="text-xs text-destructive mt-1" role="alert">{{ $error }}</p>
    @endif
</div>
