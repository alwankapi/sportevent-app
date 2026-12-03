<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use Illuminate\View\View;

class PublicHomeController extends Controller
{
    public function __invoke(): View
    {
        $openRegistrations = Competition::query()
            ->with(['event', 'sport'])
            ->where('status', 'registration_open')
            ->whereHas('event', fn ($query) => $query->where('status', 'published'))
            ->where('registration_opens_at', '<=', now())
            ->where('registration_closes_at', '>', now())
            ->orderBy('registration_closes_at')
            ->limit(10)
            ->get();

        return view('public.home', [
            'title' => 'Beranda',
            'liveMatch' => null,
            'featuredEvents' => [],
            'upcoming' => [],
            'standings' => [],
            'openRegistrations' => $openRegistrations,
        ]);
    }
}
