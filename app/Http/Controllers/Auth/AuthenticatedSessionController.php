<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Support\AdminEventContext;
use App\Support\CompetitionAccess;
use App\Support\CoreAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login', ['title' => 'Login']);
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();
        $request->session()->regenerate();

        if (! $request->user()->hasPermission('platform.dashboard.view')) {
            if ($request->user()->hasPermission('registrations.view')) {
                return redirect()->route('internal.registration-submissions.index');
            }

            if (CoreAccess::allows($request->user(), 'events', 'view')) {
                return redirect()->route('internal.masters.index', 'events');
            }

            if (CompetitionAccess::allowsAny($request->user(), 'view')) {
                return redirect()->route('internal.competitions.index');
            }

            if (AdminEventContext::hasOperatorAccess($request->user())) {
                return redirect()->route('internal.operator.home');
            }
        }

        return redirect()->route('internal.dashboard');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('public.home');
    }
}
