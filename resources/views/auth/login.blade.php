@extends('layouts.public')
@section('content')
<div class="mx-auto max-w-md">
    <h1 id="content" tabindex="-1" class="display text-5xl text-midnight">{{ $title }}</h1>
    
    @if ($errors->any())
        <div data-form-errors tabindex="-1" class="mt-6 rounded-xl border-2 border-danger bg-line-subtle p-5">
            <p class="font-bold text-danger text-base">Terdapat kesalahan:</p>
            <ul class="mt-3 list-inside list-disc text-sm text-danger space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-6">
        @csrf
        
        <div class="space-y-2">
            <label for="email" class="block text-sm font-bold text-midnight uppercase tracking-wide">
                Email
            </label>
            <div class="relative">
                <svg aria-hidden="true" class="pointer-events-none absolute left-4 top-1/2 size-5 -translate-y-1/2 text-muted" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
            <input
                type="email"
                id="email"
                name="email"
                value="{{ old('email') }}"
                autocomplete="username"
                autocorrect="off"
                autocapitalize="none"
                spellcheck="false"
                required
                class="block w-full rounded-xl border-2 border-line bg-white pl-12 pr-4 py-3 text-base font-medium focus:border-midnight focus:ring-2 focus:ring-midnight transition-colors duration-200"
                aria-describedby="email-hint{{ $errors->has('email') ? ' email-error' : '' }}"
                @if ($errors->has('email')) aria-invalid="true" @endif
            >
            </div>
            @error('email') <p id="email-error" class="text-danger font-semibold text-sm mt-1">{{ $message }}</p> @enderror
            <span id="email-hint" class="text-sm text-muted">Email akun internal Anda.</span>
        </div>

        <div class="space-y-2">
            <label for="password" class="block text-sm font-bold text-midnight uppercase tracking-wide">
                Password
            </label>
            <div class="relative">
                <svg aria-hidden="true" class="pointer-events-none absolute left-4 top-1/2 size-5 -translate-y-1/2 text-muted" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            <input
                type="password"
                id="password"
                name="password"
                @if ($errors->has('password')) aria-invalid="true" aria-describedby="password-error" @endif
                autocomplete="current-password"
                required
                class="block w-full rounded-xl border-2 border-line bg-white px-12 py-3 text-base font-medium focus:border-midnight focus:ring-2 focus:ring-midnight transition-colors duration-200"
            >
            <button type="button" hidden data-password-toggle aria-controls="password" aria-pressed="false"
                class="group absolute right-1 top-1/2 inline-flex size-11 -translate-y-1/2 items-center justify-center rounded-full text-muted hover:bg-line-subtle">
                <svg aria-hidden="true" class="size-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/><path d="M21 3 3 21" pathLength="1" stroke-dasharray="1" class="[stroke-dashoffset:0] transition-[stroke-dashoffset] duration-200 ease-in-out group-aria-pressed:[stroke-dashoffset:1] motion-reduce:transition-none"/></svg>
                <span class="sr-only group-aria-pressed:hidden">Tampilkan password</span>
                <span class="sr-only hidden group-aria-pressed:block">Sembunyikan password</span>
            </button>
            </div>
        </div>

        @error('password') <p id="password-error" class="text-danger font-semibold text-sm">{{ $message }}</p> @enderror
        <button
            type="submit"
            class="min-h-12 w-full rounded-full bg-lime px-6 py-4 font-bold text-midnight text-lg uppercase tracking-wide hover:bg-lime-hover focus:ring-4 focus:ring-lime transition-all duration-200"
        >
            Login
        </button>
    </form>

    <p class="mt-8 text-center text-sm text-muted border-t border-line pt-6">
        Lupa password? Hubungi administrator platform. Area login ini untuk akun internal saja. Pengunjung publik tidak memerlukan akun.
    </p>
</div>
@endsection
