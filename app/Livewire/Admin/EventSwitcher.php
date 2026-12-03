<?php

namespace App\Livewire\Admin;

use App\Support\AdminEventContext;
use App\Support\CoreAccess;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class EventSwitcher extends Component
{
    public string $selectedEventId = '';

    public function mount(): void
    {
        $user = Auth::user();
        if (! $user) {
            return;
        }

        $activeId = AdminEventContext::activeEventId($user);
        $this->selectedEventId = $activeId !== null ? (string) $activeId : '';
    }

    public function updatedSelectedEventId(string $value): void
    {
        $user = Auth::user();
        if (! $user) {
            return;
        }

        if ($value === '') {
            session()->forget(AdminEventContext::SESSION_KEY);
            $this->selectedEventId = '';
        } else {
            $eventId = (int) $value;
            abort_unless(CoreAccess::allows($user, 'events', 'view', $eventId), 403);
            session([AdminEventContext::SESSION_KEY => $eventId]);
            $this->selectedEventId = (string) $eventId;
        }

        $referer = request()->header('Referer');
        if (is_string($referer) && str_starts_with($referer, url('/admin'))) {
            $this->redirect($referer, navigate: true);

            return;
        }

        if ($user->hasPermission('platform.dashboard.view')) {
            $this->redirectRoute('internal.dashboard', navigate: true);
        }
    }

    public function render(): View
    {
        $user = Auth::user();
        $events = $user ? AdminEventContext::availableEvents($user) : collect();

        return view('livewire.admin.event-switcher', [
            'events' => $events,
        ]);
    }
}
