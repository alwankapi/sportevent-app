@props(['title' => ''])

<div {{ $attributes->merge(['class' => 'mb-6']) }}>
    <h2 class="text-2xl font-bold text-text-primary">{{ $title }}</h2>
</div>
