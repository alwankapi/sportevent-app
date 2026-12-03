@extends('layouts.public')
@section('content')
<nav aria-label="Breadcrumb" class="mb-8 text-sm text-text-secondary"><a href="{{ route('public.home') }}" class="underline">Beranda</a> / {{ $title }}</nav>
<h1 id="content" tabindex="-1" class="mb-8 text-3xl font-bold">Klasemen</h1>
@if($tables->isEmpty())
<x-empty-state heading="Belum ada klasemen" description="Klasemen akan dihitung dari hasil pertandingan yang sudah dikunci." />
@else
@foreach($tables as $table)
<section class="mt-8 border border-border bg-surface p-5" aria-label="Klasemen {{ $table['competition']->name }}">
<h2 class="text-xl font-bold">{{ $table['competition']->event->name }} · {{ $table['competition']->name }}</h2>
@foreach($table['tables'] as $standing)
<div class="mt-5">
@if($standing['group'])<h3 class="mb-3 font-semibold">{{ $standing['group']->name }}</h3>@endif
<div class="overflow-x-auto"><table class="w-full min-w-[720px] text-left"><thead class="border-b border-border"><tr><th class="p-3">#</th><th class="p-3">Tim</th><th class="p-3">M</th><th class="p-3">M</th><th class="p-3">S</th><th class="p-3">K</th><th class="p-3">GM</th><th class="p-3">GK</th><th class="p-3">SG</th><th class="p-3">Poin</th></tr></thead><tbody>@foreach($standing['rows'] as $index => $row)<tr class="border-b border-border last:border-0"><td class="p-3 tabular-nums">{{ $index + 1 }}</td><td class="p-3 font-semibold">{{ $row['team']?->name ?: 'Tim' }}</td><td class="p-3 tabular-nums">{{ $row['played'] }}</td><td class="p-3 tabular-nums">{{ $row['won'] }}</td><td class="p-3 tabular-nums">{{ $row['drawn'] }}</td><td class="p-3 tabular-nums">{{ $row['lost'] }}</td><td class="p-3 tabular-nums">{{ $row['goals_for'] }}</td><td class="p-3 tabular-nums">{{ $row['goals_against'] }}</td><td class="p-3 tabular-nums">{{ $row['goal_difference'] }}</td><td class="p-3 tabular-nums font-bold">{{ $row['points'] }}</td></tr>@endforeach</tbody></table></div>
</div>
@endforeach
</section>
@endforeach
@endif
@endsection
