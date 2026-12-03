@props(['title' => 'Tidak ada data', 'description' => '', 'icon' => true])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center py-12 px-4 text-center']) }}>
    @if($icon)
    <svg class="w-16 h-16 text-text-secondary/40 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
    </svg>
    @endif
    
    <h3 class="text-lg font-semibold text-text-primary mb-2">{{ $title }}</h3>
    
    @if($description)
    <p class="text-sm text-text-secondary max-w-md">{{ $description }}</p>
    @endif
    
    @if($slot->isNotEmpty())
    <div class="mt-6">
        {{ $slot }}
    </div>
    @endif
</div>

