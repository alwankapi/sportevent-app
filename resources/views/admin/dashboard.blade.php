@extends('layouts.admin')
@section('content')
<h1 id="content" tabindex="-1" class="text-3xl font-bold">{{ $title }}</h1>
<div class="mt-8 space-y-6">
    <x-empty-state
        heading="Holding dashboard"
        description="Autentikasi dan navigasi data master tersedia sesuai izin. Ringkasan operasional, pengelolaan penugasan, dan pemilih event belum tersedia. Ini bukan dashboard lengkap."
    />
</div>
@endsection
