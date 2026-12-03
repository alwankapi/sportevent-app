@props(['type' => 'button'])

<button 
    type="{{ $type }}" 
    {{ $attributes->merge(['class' => 'inline-flex items-center justify-center gap-2 rounded-lg border-2 border-border bg-white px-6 py-3 text-sm font-semibold text-text-primary hover:border-midnight hover:bg-page focus:outline-none focus:ring-2 focus:ring-midnight focus:ring-offset-2 disabled:opacity-60 disabled:cursor-not-allowed transition-colors']) }}
>
    {{ $slot }}
</button>
