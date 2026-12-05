<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Models\Event;
use App\Models\Sport;
use App\Support\AdminEventContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CompetitionController extends Controller
{
    public function index(Request $request): View
    {
        $activeEventId = AdminEventContext::activeEventId($request->user());

        $competitions = Competition::query()
            ->with(['event', 'sport'])
            ->when($activeEventId !== null, fn ($query) => $query->where('event_id', $activeEventId))
            ->orderByDesc('id')
            ->paginate(25);

        return view('admin.competitions.index', [
            'title' => 'Kompetisi',
            'competitions' => $competitions,
        ]);
    }

    public function create(Request $request): View
    {
        $events = Event::query()
            ->where('status', '!=', 'archived')
            ->orderByDesc('id')
            ->get();

        $sports = Sport::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('admin.competitions.create', [
            'title' => 'Tambah Kompetisi',
            'events' => $events,
            'sports' => $sports,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'event_id' => ['required', 'integer', 'exists:events,id'],
            'sport_id' => ['required', 'integer', 'exists:sports,id'],
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:competitions,slug'],
            'description' => ['nullable', 'string', 'max:1000'],
            'format' => ['required', 'in:group_stage,knockout,league'],
            'status' => ['required', 'in:draft,registration_open,ongoing,completed'],
            'registration_opens_at' => ['nullable', 'date'],
            'registration_closes_at' => ['nullable', 'date', 'after:registration_opens_at'],
        ]);

        if (empty($data['slug'])) {
            $data['slug'] = Str::slug($data['name']);
        }

        $competition = Competition::create($data);

        return to_route('internal.competitions.structure', $competition)
            ->with('status', 'Kompetisi berhasil ditambahkan.')
            ->with('competition_created', true);
    }

    public function edit(Request $request, Competition $competition): View
    {
        $events = Event::query()
            ->where('status', '!=', 'archived')
            ->orderByDesc('id')
            ->get();

        $sports = Sport::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('admin.competitions.edit', [
            'title' => 'Edit Kompetisi',
            'competition' => $competition,
            'events' => $events,
            'sports' => $sports,
        ]);
    }

    public function update(Request $request, Competition $competition): RedirectResponse
    {
        $data = $request->validate([
            'event_id' => ['required', 'integer', 'exists:events,id'],
            'sport_id' => ['required', 'integer', 'exists:sports,id'],
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:competitions,slug,'.$competition->id],
            'description' => ['nullable', 'string', 'max:1000'],
            'format' => ['required', 'in:group_stage,knockout,league'],
            'status' => ['required', 'in:draft,registration_open,ongoing,completed'],
            'registration_opens_at' => ['nullable', 'date'],
            'registration_closes_at' => ['nullable', 'date', 'after:registration_opens_at'],
        ]);

        if (empty($data['slug'])) {
            $data['slug'] = Str::slug($data['name']);
        }

        $competition->update($data);

        return to_route('internal.competitions.index')
            ->with('status', 'Kompetisi berhasil diperbarui.');
    }
}
