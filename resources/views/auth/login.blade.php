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
                class="block w-full rounded-xl border-2 border-line bg-white px-4 py-3 text-base font-medium focus:border-midnight focus:ring-2 focus:ring-midnight transition-colors duration-200"
                aria-describedby="email-hint{{ $errors->has('email') ? ' email-error' : '' }}"
                @if ($errors->has('email')) aria-invalid="true" @endif
            >
            @error('email') <p id="email-error" class="text-danger font-semibold text-sm mt-1">{{ $message }}</p> @enderror
            <span id="email-hint" class="text-sm text-muted">Email akun internal Anda.</span>
        </div>

        <div class="space-y-2">
            <label for="password" class="block text-sm font-bold text-midnight uppercase tracking-wide">
                Password
            </label>
            <input
                type="password"
                id="password"
                name="password"
                @if ($errors->has('password')) aria-invalid="true" aria-describedby="password-error" @endif
                autocomplete="current-password"
                required
                class="block w-full rounded-xl border-2 border-line bg-white px-4 py-3 text-base font-medium focus:border-midnight focus:ring-2 focus:ring-midnight transition-colors duration-200"
            >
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
