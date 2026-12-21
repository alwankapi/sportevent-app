<?php

namespace App\Http\Controllers;

use App\Http\Requests\CoreMasterRequest;
use App\Models\Event;
use App\Support\AdminEventContext;
use App\Support\CoreAccess;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CoreMasterPageController extends Controller
{
    public const LABELS = ['sports' => 'Cabang olahraga', 'events' => 'Event', 'teams' => 'Tim', 'players' => 'Pemain'];

    public function index(Request $request, string $resource): View
    {
        $records = CoreAccess::query($request->user(), $resource)
            ->when($resource === 'events', fn ($query) => $query->where('status', $request->boolean('archived') ? '=' : '!=', 'archived'))
            ->orderByDesc('id')->paginate(25)->withQueryString();

        return view('admin.core.index', [
            'resource' => $resource,
            'title' => self::LABELS[$resource],
            'records' => $records,
            'canDelete' => $resource === 'events' && $request->boolean('archived') && $request->user()->hasRole('super_admin'),
        ]);
    }

    public function form(Request $request, string $resource, ?int $record = null): View
    {
        if ($record) {
            $model = CoreAccess::query($request->user(), $resource, 'update')->findOrFail($record);
            Gate::authorize('update', $model);
        } else {
            abort_unless(CoreAccess::allows($request->user(), $resource, 'create'), 403);
            $model = new (CoreAccess::MODELS[$resource]);
        }

        return view('admin.core.form', ['resource' => $resource, 'model' => $model, 'title' => ($record ? 'Ubah ' : 'Tambah ').self::LABELS[$resource]]);
    }

    public function store(CoreMasterRequest $request, string $resource, CoreMasterController $controller): RedirectResponse
    {
        $addCompetition = $resource === 'events' && $request->boolean('add_competition');
        if ($addCompetition) {
            abort_unless($request->user()->hasPermission('competitions.create'), 403);
        }

        $model = $controller->store($request, $resource)->getOriginalContent();
        if ($addCompetition) {
            if ($request->user()->hasPermission('events.view')) {
                $request->session()->put(AdminEventContext::SESSION_KEY, $model->id);
            }

            return to_route('internal.competitions.create')
                ->withInput(['event_id' => $model->id])
                ->with('status', 'Event berhasil ditambahkan.');
        }

        return to_route('internal.masters.index', $resource)->with('status', 'Data berhasil ditambahkan.');
    }

    public function update(CoreMasterRequest $request, string $resource, int $record, CoreMasterController $controller): RedirectResponse
    {
        $controller->update($request, $resource, $record);

        return to_route('internal.masters.index', $resource)->with('status', 'Perubahan berhasil disimpan.');
    }

    public function archive(Request $request, string $resource, int $record, CoreMasterController $controller): RedirectResponse
    {
        $request->validate(['confirm_archive' => ['accepted']]);
        $controller->archive($request, $resource, $record);

        return to_route('internal.masters.index', $resource)->with('status', 'Data diarsipkan; riwayat tetap tersimpan.');
    }

    public function eventPoster(Request $request, int $record): StreamedResponse
    {
        /** @var Event $event */
        $event = CoreAccess::query($request->user(), 'events')->findOrFail($record);
        abort_unless($event->poster_path && Storage::disk('local')->exists($event->poster_path), 404);

        return Storage::disk('local')->response($event->poster_path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
