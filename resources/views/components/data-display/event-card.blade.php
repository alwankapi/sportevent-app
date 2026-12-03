@props(['event'])

<article class="group relative overflow-hidden rounded-xl border border-border bg-white shadow-sm hover:shadow-md transition-shadow">
    @if($event->poster ?? false)
    <div class="aspect-video overflow-hidden bg-page">
        <img src="{{ $event->poster }}" alt="" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
    </div>
    @else
    <div class="aspect-video bg-midnight flex items-center justify-center">
        <svg class="w-16 h-16 text-white/20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
        </svg>
    </div>
    @endif
    
    <div class="p-5">
        <div class="flex items-start justify-between gap-3 mb-3">
            <h3 class="text-lg font-bold text-text-primary line-clamp-2 group-hover:text-midnight transition-colors">
                <a href="{{ $event->url ?? '#' }}" class="focus:outline-none">
                    <span class="absolute inset-0" aria-hidden="true"></span>
                    {{ $event->name }}
                </a>
            </h3>
        </div>
        
        <div class="space-y-2 text-sm text-text-secondary">
            @if($event->organizer ?? false)
            <p class="flex items-center gap-2">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                {{ $event->organizer }}
            </p>
            @endif
            
            @if($event->sport ?? false)
            <p class="flex items-center gap-2">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                {{ $event->sport }}
            </p>
            @endif
            
            @if($event->date ?? false)
            <p class="flex items-center gap-2">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                {{ $event->date }}
            </p>
            @endif
            
            @if($event->location ?? false)
            <p class="flex items-center gap-2">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                {{ $event->location }}
            </p>
            @endif
        </div>
    </div>
</article>
