@props(['match'])

<article class="relative overflow-hidden rounded-xl border border-border bg-white p-5 shadow-sm hover:shadow-md transition-shadow">
    <div class="flex items-start justify-between gap-4 mb-4">
        <div class="flex-1 min-w-0">
            @if($match->competition ?? false)
            <p class="text-xs font-medium text-text-secondary uppercase tracking-wide mb-2">{{ $match->competition }}</p>
            @endif
            
            @if($match->status ?? false)
            <x-data-display.match-status-badge :status="$match->status" class="mb-3" />
            @endif
        </div>
        
        @if($match->datetime ?? false)
        <time class="text-xs text-text-secondary whitespace-nowrap">{{ $match->datetime }}</time>
        @endif
    </div>
    
    <div class="space-y-3">
        <!-- Home Team -->
        <div class="flex items-center gap-3">
            @if($match->home_logo ?? false)
            <img src="{{ $match->home_logo }}" alt="" class="w-10 h-10 rounded object-contain">
            @else
            <div class="w-10 h-10 rounded bg-page flex items-center justify-center">
                <svg class="w-5 h-5 text-text-secondary" fill="currentColor" viewBox="0 0 20 20"><path d="M9 6a3 3 0 11-6 0 3 3 0 016 0zM17 6a3 3 0 11-6 0 3 3 0 016 0zM12.93 17c.046-.327.07-.66.07-1a6.97 6.97 0 00-1.5-4.33A5 5 0 0119 16v1h-6.07zM6 11a5 5 0 015 5v1H1v-1a5 5 0 015-5z"/></svg>
            </div>
            @endif
            
            <div class="flex-1 min-w-0">
                <p class="font-semibold text-text-primary truncate">{{ $match->home_team }}</p>
            </div>
            
            @if(isset($match->home_score))
            <span class="text-2xl font-bold text-text-primary tabular-nums">{{ $match->home_score }}</span>
            @endif
        </div>
        
        <!-- Away Team -->
        <div class="flex items-center gap-3">
            @if($match->away_logo ?? false)
            <img src="{{ $match->away_logo }}" alt="" class="w-10 h-10 rounded object-contain">
            @else
            <div class="w-10 h-10 rounded bg-page flex items-center justify-center">
                <svg class="w-5 h-5 text-text-secondary" fill="currentColor" viewBox="0 0 20 20"><path d="M9 6a3 3 0 11-6 0 3 3 0 016 0zM17 6a3 3 0 11-6 0 3 3 0 016 0zM12.93 17c.046-.327.07-.66.07-1a6.97 6.97 0 00-1.5-4.33A5 5 0 0119 16v1h-6.07zM6 11a5 5 0 015 5v1H1v-1a5 5 0 015-5z"/></svg>
            </div>
            @endif
            
            <div class="flex-1 min-w-0">
                <p class="font-semibold text-text-primary truncate">{{ $match->away_team }}</p>
            </div>
            
            @if(isset($match->away_score))
            <span class="text-2xl font-bold text-text-primary tabular-nums">{{ $match->away_score }}</span>
            @endif
        </div>
    </div>
    
    @if($match->venue ?? false)
    <div class="mt-4 pt-4 border-t border-border">
        <p class="text-xs text-text-secondary flex items-center gap-1.5">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/></svg>
            {{ $match->venue }}
        </p>
    </div>
    @endif
    
    @if($match->url ?? false)
    <a href="{{ $match->url }}" class="absolute inset-0" aria-label="Lihat detail pertandingan">
        <span class="sr-only">Lihat pertandingan {{ $match->home_team }} vs {{ $match->away_team }}</span>
    </a>
    @endif
</article>
