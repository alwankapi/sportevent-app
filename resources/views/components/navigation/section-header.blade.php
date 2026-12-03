@props(['title' => ''])

<div {{ $attributes->merge(['class' => 'mb-6']) }}>
    <h2 class="text-2xl font-bold text-midnight">{{ $title }}</h2>
</div>
