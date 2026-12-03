@extends('layouts.public')
@section('content')
<nav aria-label="Breadcrumb" class="mb-8 text-sm font-medium text-muted"><a href="{{ route('public.home') }}" class="text-midnight hover:underline">Beranda</a> <span>/ {{ $title }}</span></nav>
<h1 id="content" tabindex="-1" class="display mb-8 text-4xl sm:text-5xl text-midnight">Klasemen</h1>
@if($tables->isEmpty())
<x-empty-state heading="Belum ada klasemen" description="Klasemen akan dihitung dari hasil pertandingan yang sudah dikunci." />
@else
<div data-stagger class="space-y-8">
@foreach($tables as $table)
<section class="rounded-card border border-line bg-white p-6" aria-label="Klasemen {{ $table['competition']->name }}">
<h2 class="display text-2xl sm:text-3xl text-midnight">{{ $table['competition']->event->name }} · {{ $table['competition']->name }}</h2>
@foreach($table['tables'] as $standing)
<div class="mt-5">
@if($standing['group'])<h3 class="mb-3 text-lg font-semibold text-midnight">{{ $standing['group']->name }}</h3>@endif
<div class="overflow-x-auto"><table class="num w-full min-w-[720px] text-left text-sm"><thead class="border-b border-line text-xs uppercase tracking-wide text-muted"><tr><th class="p-3 font-semibold">#</th><th class="p-3 font-semibold">Tim</th><th class="p-3 font-semibold">M</th><th class="p-3 font-semibold">M</th><th class="p-3 font-semibold">S</th><th class="p-3 font-semibold">K</th><th class="p-3 font-semibold">GM</th><th class="p-3 font-semibold">GK</th><th class="p-3 font-semibold">SG</th><th class="p-3 font-semibold">Poin</th></tr></thead><tbody>@foreach($standing['rows'] as $index => $row)<tr class="border-b border-line-subtle last:border-0 transition-colors duration-150 hover:bg-page"><td class="p-3 num">{{ $index + 1 }}</td><td class="p-3 font-semibold text-midnight">{{ $row['team']?->name ?: 'Tim' }}</td><td class="p-3 num">{{ $row['played'] }}</td><td class="p-3 num">{{ $row['won'] }}</td><td class="p-3 num">{{ $row['drawn'] }}</td><td class="p-3 num">{{ $row['lost'] }}</td><td class="p-3 num">{{ $row['goals_for'] }}</td><td class="p-3 num">{{ $row['goals_against'] }}</td><td class="p-3 num">{{ $row['goal_difference'] }}</td><td class="p-3 num font-bold text-midnight">{{ $row['points'] }}</td></tr>@endforeach</tbody></table></div>
</div>
@endforeach
</section>
@endforeach
</div>
@endif
@endsection
