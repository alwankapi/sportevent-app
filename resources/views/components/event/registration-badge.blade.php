@props(['status'])
@use('App\Support\RegistrationStatus')
@php
    $icon = match ($status) {
        RegistrationStatus::Open => 'user-check',
        RegistrationStatus::Upcoming => 'clock',
        RegistrationStatus::Closed => 'x',
        RegistrationStatus::Unavailable => 'lock',
    };
@endphp
<span @class(['inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold text-midnight', $status === RegistrationStatus::Open ? 'bg-lime' : 'bg-page'])>
    <x-ui.icon :name="$icon" /> {{ ucfirst(strtolower($status->value)) }}
</span>
