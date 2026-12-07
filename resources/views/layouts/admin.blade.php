<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title }} · {{ config('app.name') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('media/logo-bananusportevent.svg') }}">
    @livewireStyles
    @livewireScriptConfig
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body x-data class="min-h-screen bg-page font-sans text-midnight lg:grid lg:grid-cols-[16rem_1fr]">
    <a href="#content" class="skip-link visually-hidden">Lewati ke konten utama</a>
    @php
        $user = auth()->user();
        $canRegistrations = $user->hasPermission('registrations.view')
            || \App\Models\EventUserAssignment::query()
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
                ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))
                ->whereHas('role', fn ($r) => $r->where('scope', 'event')->whereHas('permissions', fn ($p) => $p->where('code', 'registrations.view')))
                ->exists();
        $canCompetitions = $user->hasPermission('competitions.view')
            || \App\Models\EventUserAssignment::query()
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
                ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))
                ->whereHas('role', fn ($r) => $r->where('scope', 'event')->whereHas('permissions', fn ($p) => $p->where('code', 'competitions.view')))
                ->exists();
        $canOperator = \App\Support\AdminEventContext::hasOperatorAccess($user);
    @endphp
    <aside data-admin-nav class="admin-aside on-dark bg-midnight text-on-dark-muted p-4 lg:sticky lg:top-0 lg:h-screen lg:overflow-y-auto lg:p-6">
        <div class="flex items-center justify-between gap-3 lg:block">
            <div class="min-w-0 wrap-anywhere">
                <a href="{{ route('public.home') }}" class="inline-flex min-h-11 items-center gap-2 font-bold tracking-tight text-white hover:text-lime transition-colors text-sm">
                    <img src="{{ asset('media/logo-bananusportevent.svg') }}?v=2" alt="" class="w-8 h-8 shrink-0" aria-hidden="true">
                    <span class="break-all">BANANU<span class="text-lime">SPORT</span>EVENT</span>
                </a>
                <p class="text-xs text-on-dark-muted lg:mt-3 lg:uppercase lg:tracking-widest">
                    Area pengelola<span class="lg:hidden"> · {{ $user->name }}</span>
                </p>
                <p class="hidden text-sm lg:mt-1 lg:block font-medium text-white">{{ $user->name }}</p>
            </div>
            <nav aria-label="Pengelola" class="shrink-0 lg:mt-7">
                <button type="button" data-admin-menu-btn class="admin-menu-btn inline-flex min-h-11 items-center rounded-full border border-white/25 px-4 text-sm font-semibold text-white hover:bg-graphite transition-colors" popovertarget="admin-menu" popovertargetaction="toggle" aria-controls="admin-menu" aria-expanded="false">Menu</button>
                <ul id="admin-menu" data-admin-menu popover="auto" class="admin-menu space-y-1 text-sm">
                    @can('platform.dashboard.view')
                        <li>
                            <x-admin.sidebar-link icon="dashboard" href="{{ route('internal.dashboard') }}" :active="request()->routeIs('internal.dashboard')">
                                Dashboard
                            </x-admin.sidebar-link>
                        </li>
                    @endcan
                    @foreach(\App\Http\Controllers\CoreMasterPageController::LABELS as $key => $label)
                        @if(\App\Support\CoreAccess::allows($user, $key, 'view'))
                            <li>
                                <x-admin.sidebar-link :icon="$key" href="{{ route('internal.masters.index', $key) }}" :active="request()->route('resource') === $key">
                                    {{ $label }}
                                </x-admin.sidebar-link>
                            </li>
                        @endif
                    @endforeach
                    @if($canRegistrations)
                        <li>
                            <x-admin.sidebar-link icon="registrations" href="{{ route('internal.registration-submissions.index') }}" :active="request()->routeIs('internal.registration-submissions.*')">
                                Pendaftaran Tim
                            </x-admin.sidebar-link>
                        </li>
                    @endif
                    @if($canCompetitions)
                        <li>
                            <x-admin.sidebar-link icon="competitions" href="{{ route('internal.competitions.index') }}" :active="request()->routeIs('internal.competitions.*')">
                                Kelola Kompetisi
                            </x-admin.sidebar-link>
                        </li>
                    @endif
                    @if($canOperator)
                        <li>
                            <x-admin.sidebar-link icon="operator" href="{{ route('internal.operator.home') }}" :active="request()->routeIs('internal.operator.home')">
                                Konsol Operator
                            </x-admin.sidebar-link>
                        </li>
                    @endif
                    @if($user->hasPermission('users.view'))
                        <li>
                            <x-admin.sidebar-link icon="accounts" href="{{ route('internal.users.index') }}" :active="request()->routeIs('internal.users.*')">
                                Akun Internal
                            </x-admin.sidebar-link>
                        </li>
                        <li>
                            <x-admin.sidebar-link icon="assignments" href="{{ route('internal.event-assignments.index') }}" :active="request()->routeIs('internal.event-assignments.*')">
                                Penugasan Event
                            </x-admin.sidebar-link>
                        </li>
                    @endif
                    <li class="pt-3 border-t border-white/10 mt-3">
                            <button type="button" @click="$refs.logoutDialog.showModal()" aria-haspopup="dialog" aria-controls="logout-dialog" class="inline-flex min-h-11 w-full items-center gap-3 rounded-full px-4 py-2.5 text-left text-white hover:bg-graphite hover:text-lime transition-colors">
                                <svg class="size-5 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4 m7 14 5-5-5-5 M21 12H9" />
                                </svg>
                                Logout
                            </button>
                    </li>
                </ul>
            </nav>
        </div>
    </aside>
    <div class="min-w-0 flex flex-col">
        <header class="sticky top-0 z-20 border-b border-line bg-white px-4 py-3 sm:px-8 lg:py-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-muted">Akses mengikuti izin dan penugasan Anda.</p>
                <livewire:admin.event-switcher />
            </div>
        </header>
        <main id="content" tabindex="-1" class="motion-page-enter min-w-0 flex-1 p-4 sm:p-6 xl:p-8">@yield('content')</main>
    </div>
    <dialog id="logout-dialog" x-ref="logoutDialog" aria-labelledby="logout-title" aria-describedby="logout-description"
            class="m-auto max-h-[90dvh] w-[calc(100%-2rem)] max-w-md overflow-y-auto rounded-card border border-line bg-white p-6 text-midnight backdrop:bg-midnight/70 sm:p-8">
        <h2 id="logout-title" class="text-lg font-semibold">Keluar dari akun?</h2>
        <p id="logout-description" class="mt-2 text-sm text-muted">Pastikan perubahan Anda sudah tersimpan. Anda perlu masuk kembali untuk mengakses area pengelola.</p>
        <form method="POST" action="{{ route('logout') }}" class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            @csrf
            <x-ui.button variant="secondary" autofocus @click="$refs.logoutDialog.close()">Batal</x-ui.button>
            <x-ui.button type="submit">Ya, keluar</x-ui.button>
        </form>
    </dialog>
</body>
</html>
