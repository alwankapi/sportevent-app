<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventUserAssignment;
use App\Models\Role;
use App\Models\User;
use App\Support\AdminEventContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class EventAssignmentController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->hasPermission('users.view'), 403);

        $activeEventId = AdminEventContext::activeEventId($request->user());

        $assignments = EventUserAssignment::query()
            ->with(['event', 'user', 'role', 'assignedBy'])
            ->when($activeEventId !== null, fn ($query) => $query->where('event_id', $activeEventId))
            ->orderByDesc('id')
            ->paginate(25);

        return view('admin.users.assignments', [
            'title' => 'Penugasan Event Admin',
            'assignments' => $assignments,
            'events' => Event::where('status', '!=', 'archived')->orderByDesc('id')->get(),
            'users' => User::where('status', 'active')->orderBy('name')->get(),
            'eventRoles' => Role::where('scope', 'event')->orderBy('name')->get(),
            'canManage' => $request->user()->hasPermission('users.assign_platform_role'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('users.assign_platform_role'), 403);

        $data = $request->validate([
            'event_id' => ['required', 'integer', 'exists:events,id'],
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->where('status', 'active')],
            'role_id' => ['required', 'integer', Rule::exists('roles', 'id')->where('scope', 'event')],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
        ]);

        DB::transaction(function () use ($request, $data): void {
            $assignment = EventUserAssignment::query()
                ->where('event_id', (int) $data['event_id'])
                ->where('user_id', (int) $data['user_id'])
                ->where('role_id', (int) $data['role_id'])
                ->lockForUpdate()
                ->first();

            $before = $assignment ? [
                'status' => $assignment->status,
                'starts_at' => $assignment->starts_at?->toIso8601String(),
                'ends_at' => $assignment->ends_at?->toIso8601String(),
            ] : null;

            $assignment = EventUserAssignment::updateOrCreate(
                [
                    'event_id' => (int) $data['event_id'],
                    'user_id' => (int) $data['user_id'],
                    'role_id' => (int) $data['role_id'],
                ],
                [
                    'assigned_by' => $request->user()->id,
                    'status' => 'active',
                    'starts_at' => $data['starts_at'] ?? null,
                    'ends_at' => $data['ends_at'] ?? null,
                ],
            );

            DB::table('activity_logs')->insert([
                'actor_user_id' => $request->user()->id,
                'event_id' => $assignment->event_id,
                'action' => 'event_assignment.assigned',
                'subject_type' => 'event_user_assignment',
                'subject_id' => $assignment->id,
                'before_data' => $before ? json_encode($before, JSON_THROW_ON_ERROR) : null,
                'after_data' => json_encode([
                    'user_id' => $assignment->user_id,
                    'role_id' => $assignment->role_id,
                    'status' => $assignment->status,
                    'starts_at' => $assignment->starts_at?->toIso8601String(),
                    'ends_at' => $assignment->ends_at?->toIso8601String(),
                ], JSON_THROW_ON_ERROR),
                'ip_address' => $request->ip(),
                'user_agent' => mb_substr($request->userAgent() ?? '', 0, 500),
                'occurred_at' => now(),
            ]);
        });

        return to_route('internal.event-assignments.index')->with('status', 'Penugasan event berhasil disimpan.');
    }

    public function revoke(Request $request, EventUserAssignment $assignment): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('users.assign_platform_role'), 403);

        DB::transaction(function () use ($request, $assignment): void {
            $locked = EventUserAssignment::whereKey($assignment->id)->lockForUpdate()->firstOrFail();
            $before = ['status' => $locked->status];
            $locked->update(['status' => 'revoked']);

            DB::table('activity_logs')->insert([
                'actor_user_id' => $request->user()->id,
                'event_id' => $locked->event_id,
                'action' => 'event_assignment.revoked',
                'subject_type' => 'event_user_assignment',
                'subject_id' => $locked->id,
                'before_data' => json_encode($before, JSON_THROW_ON_ERROR),
                'after_data' => json_encode(['status' => 'revoked'], JSON_THROW_ON_ERROR),
                'ip_address' => $request->ip(),
                'user_agent' => mb_substr($request->userAgent() ?? '', 0, 500),
                'occurred_at' => now(),
            ]);
        });

        return to_route('internal.event-assignments.index')->with('status', 'Penugasan event berhasil dicabut.');
    }
}
