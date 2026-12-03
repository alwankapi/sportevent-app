@props(['type' => 'button'])

<button 
    type="{{ $type }}" 
    {{ $attributes->merge(['class' => 'inline-flex items-center justify-center gap-2 rounded-lg bg-lime px-6 py-3 text-sm font-semibold text-on-lime hover:bg-lime-hover focus:outline-none focus:ring-2 focus:ring-lime focus:ring-offset-2 disabled:opacity-60 disabled:cursor-not-allowed transition-colors']) }}
>
    {{ $slot }}
</button>
