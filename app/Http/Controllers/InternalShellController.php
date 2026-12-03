<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

class InternalShellController extends Controller
{
    public function __invoke(): Response
    {
        // ponytail: unimplemented internal modules stay denied until resource policies and assignments exist.
        return response()->view('admin.unavailable', ['title' => 'Area pengelola belum tersedia'], 403);
    }
}
