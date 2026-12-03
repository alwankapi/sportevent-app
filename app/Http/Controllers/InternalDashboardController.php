<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

class InternalDashboardController extends Controller
{
    public function __invoke(): Response
    {
        // ponytail: basic authenticated holding dashboard; workspace selector and navigation Phase3+.
        return response()->view('admin.dashboard', [
            'title' => 'Dashboard',
        ]);
    }
}
