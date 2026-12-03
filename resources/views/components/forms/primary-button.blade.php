@props(['type' => 'button'])

<button 
    type="{{ $type }}" 
    {{ $attributes->merge(['class' => 'inline-flex min-h-12 items-center justify-center gap-2 rounded-full bg-lime px-6 py-3 text-sm font-semibold text-midnight hover:bg-lime-hover focus:outline-none focus:ring-2 focus:ring-lime focus:ring-offset-2 disabled:opacity-60 disabled:cursor-not-allowed transition-colors']) }}
>
    {{ $slot }}
</button>
