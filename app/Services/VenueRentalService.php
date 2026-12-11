<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\Venue;
use Carbon\CarbonInterface;
use Illuminate\Validation\ValidationException;

class VenueRentalService
{
    public function assertAvailable(Venue $venue, CarbonInterface $start, CarbonInterface $end, ?int $ignoreEventId = null): void
    {
        $hasConflict = Event::query()
            ->where('venue_id', $venue->id)
            ->where('status', '!=', EventStatus::Rejected->value)
            ->when($ignoreEventId, fn ($query) => $query->whereKeyNot($ignoreEventId))
            ->where('start_date', '<', $end)
            ->where('end_date', '>', $start)
            ->exists();

        if ($hasConflict) {
            throw ValidationException::withMessages(['venue_id' => ['Venue sudah terpakai pada rentang tanggal tersebut.']]);
        }
    }

    public function calculateFee(Venue $venue, CarbonInterface $start, CarbonInterface $end): float
    {
        $days = max(1, (int) ceil(($end->getTimestamp() - $start->getTimestamp()) / 86400));

        return $days * (float) $venue->rental_price_per_day;
    }
}
