@props(['href', 'active' => false, 'icon' => null])
@php
    $icons = [
        'dashboard' => 'M3 3h7v9H3z M14 3h7v5h-7z M14 12h7v9h-7z M3 16h7v5H3z',
        'sports' => 'm6.5 6.5 11 11 M4 9l5-5 M15 20l5-5 M2 7l5-5 M17 22l5-5',
        'events' => 'M8 2v4 M16 2v4 M3 10h18 M5 4h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2Z',
        'teams' => 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2 M22 21v-2a4 4 0 0 0-3-3.87 M16 3.13a4 4 0 0 1 0 7.75 M13 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z',
        'players' => 'M20 21v-2a7 7 0 0 0-14 0v2 M16 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z',
        'registrations' => 'M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2 M9 2h6v4H9z m0 12 2 2 4-4',
        'competitions' => 'M8 2h8v7a4 4 0 0 1-8 0V2Z M8 4H5a1 1 0 0 0-1 1v1a4 4 0 0 0 4 4 M16 4h3a1 1 0 0 1 1 1v1a4 4 0 0 1-4 4 M12 13v4 M8 21h8 M8 21v-2a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2',
        'operator' => 'M4 3h16a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z M8 23h8 M12 19v4 m-4-15 3 3-3 3 M13 14h3',
        'accounts' => 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2 M13 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z M20 8v6 M23 11h-6',
        'assignments' => 'M8 2v4 M16 2v4 M3 10h18 M5 4h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2Z m4 12 2 2 4-4',
    ];
@endphp
<a href="{{ $href }}" wire:navigate @if($active) aria-current="page" @endif
   {{ $attributes->class(['flex min-h-11 items-center gap-3 rounded-full px-4 py-2.5', 'bg-lime font-semibold text-midnight' => $active, 'hover:text-white' => ! $active]) }}>
    @if(isset($icons[$icon]))
        <svg class="size-5 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
            <path d="{{ $icons[$icon] }}" />
        </svg>
    @endif
    <span>{{ $slot }}</span>
</a>
