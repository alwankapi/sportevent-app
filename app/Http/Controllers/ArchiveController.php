<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Models\Event;
use App\Support\CompetitionAccess;
use App\Support\DeleteCompetition;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ArchiveController extends Controller
{
    public function archive(Request $request, int $competition): RedirectResponse
    {
        DB::transaction(function () use ($request, $competition): void {
            $item = $this->lockedRecord($request, 'competitions', $competition);
            $request->validate(['confirm_archive' => ['accepted']], [
                'confirm_archive.accepted' => 'Konfirmasi pengarsipan kompetisi.',
            ]);
            if (! in_array($item->status, ['draft', 'completed'], true)) {
                throw ValidationException::withMessages(['status' => 'Hanya kompetisi Draft atau Selesai yang bisa diarsipkan.']);
            }
            $item->status_before_archive = $item->status;
            $item->status = 'archived';
            $item->save();
            $this->audit($request, $item, 'archive', $item->status_before_archive);
        });

        return to_route('internal.competitions.index')->with('status', 'Kompetisi diarsipkan. Riwayat tetap tersimpan.');
    }

    public function restore(Request $request, string $resource, int $record): RedirectResponse
    {
        DB::transaction(function () use ($request, $resource, $record): void {
            $item = $this->lockedRecord($request, $resource, $record);
            $this->requireArchived($item);
            $item->status = $item->status_before_archive ?? 'draft';
            $item->status_before_archive = null;
            if ($item instanceof Event && $item->status === 'draft') {
                $item->published_at = null;
            }
            $item->save();
            $this->audit($request, $item, 'restore', 'archived');

            if ($item instanceof Event) {
                Competition::where('event_id', $item->id)
                    ->where('status', 'archived')
                    ->get()
                    ->each(function (Competition $competition) use ($request): void {
                        $competition->status = $competition->status_before_archive ?? 'draft';
                        $competition->status_before_archive = null;
                        $competition->save();
                        $this->audit($request, $competition, 'restore', 'archived');
                    });
            }
        });

        return $this->index($resource)->with('status', 'Data berhasil dipulihkan.');
    }

    public function destroy(Request $request, string $resource, int $record, DeleteCompetition $deleteCompetition): RedirectResponse
    {
        abort_unless($request->user()->hasRole('super_admin'), 403);

        DB::transaction(function () use ($request, $resource, $record, $deleteCompetition): void {
            $item = $this->lockedRecord($request, $resource, $record);
            $this->requireArchived($item);
            if ($request->input('confirm_name') !== $item->name) {
                throw ValidationException::withMessages(['confirm_name' => 'Nama konfirmasi tidak cocok. Data tidak dihapus.']);
            }

            $this->audit($request, $item, 'delete', 'archived');
            if ($item instanceof Competition) {
                $deleteCompetition->handle($item);
            } else {
                $this->deleteEvent($item);
            }
        });

        return $this->index($resource)->with('status', 'Data berhasil dihapus permanen.');
    }

    private function lockedRecord(Request $request, string $resource, int $record): Event|Competition
    {
        if ($resource === 'events') {
            $item = Event::lockForUpdate()->findOrFail($record);
            Gate::authorize('archive', $item);

            return $item;
        }

        $item = Competition::lockForUpdate()->findOrFail($record);
        abort_unless(CompetitionAccess::allowsEvent($request->user(), $item->event_id, 'archive'), 403);

        return $item;
    }

    private function requireArchived(Event|Competition $item): void
    {
        if ($item->status !== 'archived') {
            throw ValidationException::withMessages(['status' => 'Data belum diarsipkan.']);
        }
    }

    private function deleteEvent(Event $event): void
    {
        $archivedCompetitions = $event->competitions()->where('status', 'archived')->get();
        foreach ($archivedCompetitions as $competition) {
            app(DeleteCompetition::class)->handle($competition);
        }

        if ($event->competitions()->exists() || $event->venues()->exists() || $event->eventUserAssignments()->exists()) {
            throw ValidationException::withMessages([
                'status' => 'Event masih memiliki kompetisi, venue, atau penugasan. Simpan sebagai arsip agar riwayat tidak hilang.',
            ]);
        }

        // The event FK cascades to audit rows, including this deletion.
        DB::table('activity_logs')->where('event_id', $event->id)->update(['event_id' => null]);
        $event->delete();
        DB::afterCommit(function () use ($event): void {
            $disk = Storage::disk('local');
            $disk->deleteDirectory("event-{$event->id}/match-summary");
            if ($event->poster_path && ! Event::where('poster_path', $event->poster_path)->exists()) {
                $disk->delete($event->poster_path);
            }
        });
    }

    private function audit(Request $request, Event|Competition $item, string $action, string $before): void
    {
        DB::table('activity_logs')->insert([
            'actor_user_id' => $request->user()->id,
            'event_id' => $item instanceof Event ? $item->id : $item->event_id,
            'action' => $item->getTable().'.'.$action,
            'subject_type' => $item instanceof Event ? 'events' : 'competition',
            'subject_id' => $item->id,
            'before_data' => json_encode(['status' => $before], JSON_THROW_ON_ERROR),
            'after_data' => $action === 'delete' ? null : json_encode(['status' => $item->status], JSON_THROW_ON_ERROR),
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr($request->userAgent() ?? '', 0, 500),
            'occurred_at' => now(),
        ]);
    }

    private function index(string $resource): RedirectResponse
    {
        return $resource === 'events'
            ? to_route('internal.masters.index', 'events')
            : to_route('internal.competitions.index');
    }
}
