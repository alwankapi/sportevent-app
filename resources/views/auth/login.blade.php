@extends('layouts.public')
@section('content')
<div class="mx-auto max-w-md">
    <h1 id="content" tabindex="-1" class="font-heading text-5xl font-bold text-primary uppercase tracking-tight">{{ $title }}</h1>
    
    @if ($errors->any())
        <div data-form-errors tabindex="-1" class="mt-6 rounded-lg border-2 border-destructive bg-accent-50 p-5">
            <p class="font-bold text-destructive text-base">Terdapat kesalahan:</p>
            <ul class="mt-3 list-inside list-disc text-sm text-destructive space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-6">
        @csrf
        
        <div class="space-y-2">
            <label for="email" class="block text-sm font-bold text-text-primary uppercase tracking-wide">
                Email
            </label>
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
                class="block w-full rounded-lg border-2 border-border bg-surface px-4 py-3 text-base font-medium focus:border-primary focus:ring-2 focus:ring-primary transition-colors duration-200"
                aria-describedby="email-hint{{ $errors->has('email') ? ' email-error' : '' }}"
                @if ($errors->has('email')) aria-invalid="true" @endif
            >
            @error('email') <p id="email-error" class="text-destructive font-semibold text-sm mt-1">{{ $message }}</p> @enderror
            <span id="email-hint" class="text-sm text-text-muted">Email akun internal Anda.</span>
        </div>

        <div class="space-y-2">
            <label for="password" class="block text-sm font-bold text-text-primary uppercase tracking-wide">
                Password
            </label>
            <input
                type="password"
                id="password"
                name="password"
                @if ($errors->has('password')) aria-invalid="true" aria-describedby="password-error" @endif
                autocomplete="current-password"
                required
                class="block w-full rounded-lg border-2 border-border bg-surface px-4 py-3 text-base font-medium focus:border-primary focus:ring-2 focus:ring-primary transition-colors duration-200"
            >
        </div>

        @error('password') <p id="password-error" class="text-destructive font-semibold text-sm">{{ $message }}</p> @enderror
        <button
            type="submit"
            class="w-full rounded-lg bg-accent px-6 py-4 font-bold text-on-accent text-lg uppercase tracking-wide hover:bg-accent-700 focus:ring-4 focus:ring-accent transition-all duration-200 shadow-md hover:shadow-lg"
        >
            Login
        </button>
    </form>

    <p class="mt-8 text-center text-sm text-text-secondary border-t border-border pt-6">
        Lupa password? Hubungi administrator platform. Area login ini untuk akun internal saja. Pengunjung publik tidak memerlukan akun.
    </p>
</div>
@endsection
