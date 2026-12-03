@props(['title' => '', 'description' => ''])

<div {{ $attributes->merge(['class' => 'mb-8']) }}>
    @if($title)
    <h1 class="text-3xl font-bold text-midnight mb-2">{{ $title }}</h1>
    @endif
    
    @if($description)
    <p class="text-muted">{{ $description }}</p>
    @endif
    
    @if($slot->isNotEmpty())
    <div class="mt-6">
        {{ $slot }}
    </div>
    @endif
</div>
