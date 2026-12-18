<?php

namespace App\Http\Controllers;

use App\Http\Requests\CoreMasterRequest;
use App\Http\Resources\CoreMasterResource;
use App\Models\Competition;
use App\Models\Event;
use App\Support\CoreAccess;
use App\Support\SlugGenerator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class CoreMasterController extends Controller
{
    public function index(Request $request, string $resource): AnonymousResourceCollection
    {
        return CoreMasterResource::collection(CoreAccess::query($request->user(), $resource)->orderByDesc('id')->paginate(25));
    }

    public function show(Request $request, string $resource, int $record): CoreMasterResource
    {
        $model = CoreAccess::query($request->user(), $resource)->findOrFail($record);
        Gate::authorize('view', $model);

        return new CoreMasterResource($model);
    }

    public function store(CoreMasterRequest $request, string $resource): JsonResponse
    {
        $newPosterPath = $resource === 'events' && $request->hasFile('poster')
            ? $request->file('poster')->store('event-posters', 'local')
            : null;

        try {
            $model = DB::transaction(function () use ($request, $resource, $newPosterPath): Model {
                $validated = $request->validated();
                $model = new (CoreAccess::MODELS[$resource]);
                $model->fill($validated);
                $this->assignSlug($model, $resource, $validated);
                if ($model instanceof Event) {
                    $model->created_by = $request->user()->id;
                    if ($newPosterPath !== null) {
                        $model->poster_path = $newPosterPath;
                    }
                    $this->publication($model, 'draft');
                }
                $model->save();
                $this->audit($request, $model, 'create', null);

                return $model;
            });
        } catch (\Throwable $e) {
            if ($newPosterPath !== null) {
                Storage::disk('local')->delete($newPosterPath);
            }
            throw $e;
        }

        return (new CoreMasterResource($model))->response()->setStatusCode(201);
    }

    public function update(CoreMasterRequest $request, string $resource, int $record): CoreMasterResource
    {
        $newPosterPath = $resource === 'events' && $request->hasFile('poster')
            ? $request->file('poster')->store('event-posters', 'local')
            : null;
        $oldPosterToDelete = null;

        try {
            $model = DB::transaction(function () use ($request, $resource, $record, $newPosterPath, &$oldPosterToDelete): Model {
                $model = CoreAccess::query($request->user(), $resource, 'update')->lockForUpdate()->findOrFail($record);
                Gate::authorize('update', $model);
                $before = $model->getAttributes();
                $oldStatus = $model->status;
                $validated = $request->validated();
                $model->fill($validated);
                $this->assignSlug($model, $resource, $validated);
                if (($resource === 'sports' && ! $model->is_active) || ($resource !== 'sports' && $model->status === 'archived')) {
                    Gate::authorize('archive', $model);
                }
                if ($model instanceof Event) {
                    if ($newPosterPath !== null) {
                        $oldPosterToDelete = $model->poster_path;
                        $model->poster_path = $newPosterPath;
                    } elseif ($request->boolean('remove_poster') && $model->poster_path !== null) {
                        $oldPosterToDelete = $model->poster_path;
                        $model->poster_path = null;
                    }
                    $this->publication($model, $oldStatus);
                }
                $model->save();
                $this->audit($request, $model, 'update', $before);

                return $model;
            });
        } catch (\Throwable $e) {
            if ($newPosterPath !== null) {
                Storage::disk('local')->delete($newPosterPath);
            }
            throw $e;
        }

        if ($oldPosterToDelete !== null && $oldPosterToDelete !== $model->poster_path) {
            Storage::disk('local')->delete($oldPosterToDelete);
        }

        return new CoreMasterResource($model);
    }

    public function archive(Request $request, string $resource, int $record): CoreMasterResource
    {
        $model = DB::transaction(function () use ($request, $resource, $record): Model {
            $model = CoreAccess::query($request->user(), $resource, 'archive')->lockForUpdate()->findOrFail($record);
            Gate::authorize('archive', $model);
            $before = $model->getAttributes();
            if ($model instanceof Event && $model->status !== 'archived') {
                $model->status_before_archive = $model->status;
            }
            $model->forceFill($resource === 'sports' ? ['is_active' => false] : ['status' => 'archived'])->save();
            $this->audit($request, $model, 'archive', $before);

            if ($model instanceof Event) {
                Competition::where('event_id', $model->id)
                    ->where('status', '!=', 'archived')
                    ->get()
                    ->each(function (Competition $competition) use ($request): void {
                        $competition->status_before_archive = $competition->status;
                        $competition->status = 'archived';
                        $competition->save();
                        $this->audit($request, $competition, 'archive', ['status' => $competition->status_before_archive]);
                    });
            }

            return $model;
        });

        return new CoreMasterResource($model);
    }

    /**
     * Populate a unique slug from the submitted value or the record name when left blank.
     *
     * @param  array<string, mixed>  $validated
     */
    private function assignSlug(Model $model, string $resource, array $validated): void
    {
        if (! in_array($resource, ['events', 'teams'], true)) {
            return;
        }

        $requestedSlug = array_key_exists('slug', $validated)
            ? $validated['slug']
            : ($model->exists ? $model->slug : null);

        $model->setAttribute('slug', SlugGenerator::unique(
            $resource,
            (string) $model->getAttribute('name'),
            is_string($requestedSlug) ? $requestedSlug : null,
            $model->exists ? (int) $model->getKey() : null,
            191,
            $resource === 'events' ? 'event' : 'tim',
        ));
    }

    private function publication(Event $event, string $oldStatus): void
    {
        $allowed = [
            'draft' => ['draft', 'published', 'archived'],
            'published' => ['published', 'draft', 'ongoing', 'archived'],
            'ongoing' => ['ongoing', 'completed', 'archived'],
            'completed' => ['completed', 'archived'],
            'archived' => ['archived'],
        ];
        if (! in_array($event->status, $allowed[$oldStatus], true)) {
            throw ValidationException::withMessages(['status' => 'Transisi status event tidak diizinkan.']);
        }
        if ($event->status === 'archived' && $oldStatus !== 'archived') {
            $event->status_before_archive = $oldStatus;
        }
        $event->published_at = $event->status === 'draft' ? null : ($event->published_at ?? ($event->status === 'published' ? now() : null));
    }

    private function audit(Request $request, Model $model, string $action, ?array $before): void
    {
        // ponytail: audit stores changed field names, not private contacts/birth dates; add encrypted snapshots only with retention policy.
        $fields = array_keys($model->getChanges());
        DB::table('activity_logs')->insert([
            'actor_user_id' => $request->user()->id, 'event_id' => $model instanceof Event ? $model->id : null,
            'action' => $model->getTable().'.'.$action, 'subject_type' => $model->getTable(), 'subject_id' => $model->id,
            'before_data' => $before === null ? null : json_encode(['status' => $before['status'] ?? $before['is_active'] ?? null], JSON_THROW_ON_ERROR),
            'after_data' => json_encode(['status' => $model->status ?? $model->is_active, 'changed_fields' => $action === 'create' ? array_keys($model->getAttributes()) : $fields], JSON_THROW_ON_ERROR),
            'ip_address' => $request->ip(), 'user_agent' => mb_substr($request->userAgent() ?? '', 0, 500), 'occurred_at' => now(),
        ]);
    }
}
