@props(['rows' => 3])

<div class="animate-pulse space-y-4">
    @for($i = 0; $i < $rows; $i++)
    <div class="rounded-xl border border-border bg-white p-5">
        <div class="flex items-start gap-4">
            <div class="w-12 h-12 bg-page rounded"></div>
            <div class="flex-1 space-y-3">
                <div class="h-4 bg-page rounded w-3/4"></div>
                <div class="h-3 bg-page rounded w-1/2"></div>
                <div class="h-3 bg-page rounded w-2/3"></div>
            </div>
        </div>
    </div>
    @endfor
</div>
