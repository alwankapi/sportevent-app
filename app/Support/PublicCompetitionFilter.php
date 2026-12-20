<?php

namespace App\Support;

use App\Models\Competition;
use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

final readonly class PublicCompetitionFilter
{
    /** @var Collection<string, Collection<int, Event>> */
    public Collection $eventGroups;

    public ?Event $event;

    public ?Competition $competition;

    public function __construct(Request $request)
    {
        $events = Event::query()
            ->where('status', 'published')
            ->whereHas('competitions', fn ($query) => $query->publiclyVisible())
            ->orderByDesc('starts_on')
            ->orderBy('name')
            ->get(['id', 'name', 'starts_on', 'ends_on', 'timezone']);

        $periods = ['Berlangsung', 'Akan datang', 'Selesai', 'Tanggal belum lengkap'];
        $this->eventGroups = $events->groupBy(function (Event $event): string {
            $today = now($event->timezone ?: 'Asia/Jakarta')->toDateString();

            return match (true) {
                $event->starts_on?->toDateString() > $today => 'Akan datang',
                $event->ends_on !== null && $event->ends_on->toDateString() < $today => 'Selesai',
                $event->starts_on !== null && $event->ends_on !== null => 'Berlangsung',
                default => 'Tanggal belum lengkap',
            };
        })->sortBy(fn (Collection $group, string $period): int => array_search($period, $periods, true));

        $this->event = $this->selected($events, $request->query('event'));
        $this->event?->load(['competitions' => fn ($query) => $query->publiclyVisible()->orderBy('name')]);
        $this->competition = $this->selected($this->event?->competitions ?? collect(), $request->query('competition'));
    }

    /** @return array{event?: int, competition?: int} */
    public function parameters(): array
    {
        return array_filter(['event' => $this->event?->id, 'competition' => $this->competition?->id]);
    }

    /**
     * @template T of Event|Competition
     *
     * @param  Collection<int, T>  $options
     * @return T|null
     */
    private function selected(Collection $options, mixed $id): Event|Competition|null
    {
        if ($id === null || $id === '') {
            return $options->count() === 1 ? $options->first() : null;
        }

        $selected = $options->first(fn (Event|Competition $option): bool => (string) $option->id === $id);
        abort_if($selected === null, 404);

        return $selected;
    }
}
