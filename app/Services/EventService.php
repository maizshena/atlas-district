<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Exceptions\ConflictException;
use App\Models\Event;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

// crud for events including artist pivot sync and banner upload
class EventService
{
    private const RELATIONS = ['venue', 'artists', 'ticketCategories'];

    private const TRACKED_FIELDS = ['title', 'slug', 'description', 'banner_url', 'venue_id', 'start_date', 'end_date', 'is_closed'];

    private const SILENT_FIELDS = ['slug', 'is_closed'];

    public function __construct(
        private MediaService $media,
        private EventNoticeService $notices,
        private VenueRentalService $venueRental
    ) {}

    public function store(array $data, ?User $creator = null): Event
    {
        $artistIds = $data['artist_ids'] ?? null;
        unset($data['artist_ids']);

        if (isset($data['banner'])) {
            $data['banner_url'] = $this->media->upload($data['banner'], 'concert-district/events');
        }
        unset($data['banner']);

        $ownership = $creator?->isEventOrganizer()
            ? ['organizer_id' => $creator->id, 'status' => EventStatus::PendingReview]
            : ['status' => EventStatus::Published];

        return DB::transaction(function () use ($data, $artistIds, $ownership): Event {
            $venue = Venue::query()->whereKey($data['venue_id'])->lockForUpdate()->firstOrFail();
            $start = Carbon::parse($data['start_date']);
            $end = Carbon::parse($data['end_date']);

            $this->venueRental->assertAvailable($venue, $start, $end);
            $data['rental_fee'] = $this->venueRental->calculateFee($venue, $start, $end);

            $event = (new Event($data))->forceFill($ownership);
            $event->save();

            if ($artistIds !== null) {
                $event->artists()->sync($artistIds);
            }

            return $event->load(self::RELATIONS);
        });
    }

    public function update(Event $event, array $data, ?User $actor = null): Event
    {
        $venueId = $data['venue_id'] ?? $event->venue_id;
        $startDate = $data['start_date'] ?? $event->start_date;
        $endDate = $data['end_date'] ?? $event->end_date;

        $artistIds = array_key_exists('artist_ids', $data) ? $data['artist_ids'] : null;
        unset($data['artist_ids']);

        $oldUrl = $event->banner_url;
        if (isset($data['banner'])) {
            $data['banner_url'] = $this->media->upload($data['banner'], 'concert-district/events');
        }
        unset($data['banner']);

        $changes = DB::transaction(function () use ($event, $data, $artistIds, $actor, $venueId, $startDate, $endDate): array {
            $venue = Venue::query()->whereKey($venueId)->lockForUpdate()->firstOrFail();
            $start = Carbon::parse($startDate);
            $end = Carbon::parse($endDate);

            $this->venueRental->assertAvailable($venue, $start, $end, $event->id);
            $data['rental_fee'] = $this->venueRental->calculateFee($venue, $start, $end);

            $beforeArtists = $artistIds === null ? [] : $this->artistIds($event);

            $event->fill($data);
            $changes = $this->trackedChanges($event);
            $event->save();

            if ($artistIds !== null) {
                $event->artists()->sync($artistIds);
                $afterArtists = $this->artistIds($event);

                if ($beforeArtists !== $afterArtists) {
                    $changes['artist_ids'] = ['from' => $beforeArtists, 'to' => $afterArtists];
                }
            }

            if ($changes !== []) {
                $event->changeLogs()->create(['user_id' => $actor?->id, 'changes' => $changes]);
            }

            return $changes;
        });

        if ($oldUrl !== $event->banner_url) {
            $this->media->delete($oldUrl);
        }

        $publicFields = array_diff(array_keys($changes), self::SILENT_FIELDS);

        if ($publicFields !== [] && $actor !== null && $event->status === EventStatus::Published) {
            $this->notices->announceAutomatic($event, $actor, $this->announcement($publicFields));
        }

        return $event->refresh()->load(self::RELATIONS);
    }

    public function delete(Event $event): void
    {
        $url = $event->banner_url;

        DB::transaction(function () use ($event): void {
            $usedCategoryIds = $event->ticketCategories()->pluck('id');
            $hasReservations = DB::table('order_items')->whereIn('ticket_category_id', $usedCategoryIds)->exists();

            if ($hasReservations) {
                throw new ConflictException('Event sudah pernah dipesan sehingga tidak dapat dihapus. Tutup event sebagai gantinya.');
            }

            $event->delete();
        });

        $this->media->delete($url);
    }

    public function publish(Event $event): Event
    {
        if (! $event->ticketCategories()->exists()) {
            throw new ConflictException('Tambahkan minimal satu kategori tiket sebelum menayangkan event.');
        }

        $event->forceFill(['status' => EventStatus::Published])->save();

        return $event;
    }

    public function reject(Event $event): Event
    {
        $event->forceFill(['status' => EventStatus::Rejected])->save();

        return $event;
    }

    private function trackedChanges(Event $event): array
    {
        $changes = [];

        foreach (self::TRACKED_FIELDS as $field) {
            if ($event->isDirty($field)) {
                $changes[$field] = ['from' => $event->getRawOriginal($field), 'to' => $event->getAttributes()[$field]];
            }
        }

        return $changes;
    }

    private function artistIds(Event $event): array
    {
        return $event->artists()->pluck('artists.id')->map(fn ($id): int => (int) $id)->sort()->values()->all();
    }

    private function announcement(array $fields): string
    {
        $scheduleFields = ['venue_id', 'start_date', 'end_date', 'artist_ids'];

        return array_intersect($fields, $scheduleFields) !== []
            ? 'Jadwal, lokasi, atau lineup event diperbarui. Periksa detail terbaru di halaman ini.'
            : 'Informasi event diperbarui. Periksa detail terbaru di halaman ini.';
    }
}
