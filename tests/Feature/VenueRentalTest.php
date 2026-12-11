<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\Venue;
use App\Services\EventService;
use App\Services\VenueRentalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class VenueRentalTest extends TestCase
{
    use RefreshDatabase;

    public function test_event_service_rejects_overlapping_schedule(): void
    {
        $venue = Venue::factory()->create();
        Event::factory()->create([
            'venue_id' => $venue->id,
            'start_date' => '2027-05-10 10:00:00',
            'end_date' => '2027-05-10 15:00:00',
        ]);

        try {
            app(EventService::class)->store([
                'venue_id' => $venue->id,
                'title' => 'Bentrok',
                'slug' => 'bentrok',
                'description' => 'Event bentrok',
                'start_date' => '2027-05-10 14:00:00',
                'end_date' => '2027-05-10 18:00:00',
            ]);
            $this->fail('Bentrok jadwal harus ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('venue_id', $exception->errors());
        }
    }

    public function test_event_service_accepts_adjacent_schedule_and_stores_rental_fee(): void
    {
        $venue = Venue::factory()->create(['rental_price_per_day' => 1250000]);
        Event::factory()->create([
            'venue_id' => $venue->id,
            'start_date' => '2027-05-10 10:00:00',
            'end_date' => '2027-05-10 15:00:00',
        ]);

        $event = app(EventService::class)->store([
            'venue_id' => $venue->id,
            'title' => 'Bersebelahan',
            'slug' => 'bersebelahan',
            'description' => 'Event bersebelahan',
            'start_date' => '2027-05-10 15:00:00',
            'end_date' => '2027-05-11 15:01:00',
        ]);

        $this->assertEquals(2500000, $event->fresh()->rental_fee);
    }

    public function test_event_service_ignores_rejected_event_conflicts(): void
    {
        $venue = Venue::factory()->create(['rental_price_per_day' => 1000000]);
        Event::factory()->create([
            'venue_id' => $venue->id,
            'status' => EventStatus::Rejected,
            'start_date' => '2027-05-10 10:00:00',
            'end_date' => '2027-05-10 15:00:00',
        ]);

        $event = app(EventService::class)->store([
            'venue_id' => $venue->id,
            'title' => 'Menggantikan event rejected',
            'slug' => 'mengganti-event-rejected',
            'description' => 'Dapat dijadwalkan',
            'start_date' => '2027-05-10 11:00:00',
            'end_date' => '2027-05-10 14:00:00',
        ]);

        $this->assertEquals(1000000, $event->fresh()->rental_fee);
    }

    public function test_event_service_update_ignores_its_own_schedule(): void
    {
        $venue = Venue::factory()->create(['rental_price_per_day' => 1000000]);
        $event = Event::factory()->create([
            'venue_id' => $venue->id,
            'start_date' => '2027-05-10 10:00:00',
            'end_date' => '2027-05-10 15:00:00',
        ]);

        $updated = app(EventService::class)->update($event, [
            'start_date' => '2027-05-10 11:00:00',
            'end_date' => '2027-05-10 16:00:00',
        ]);

        $this->assertEquals(1000000, $updated->rental_fee);
    }

    public function test_overlapping_event_schedule_is_rejected(): void
    {
        $venue = Venue::factory()->create();
        Event::factory()->create([
            'venue_id' => $venue->id,
            'start_date' => '2027-05-10 10:00:00',
            'end_date' => '2027-05-10 15:00:00',
        ]);

        try {
            app(VenueRentalService::class)->assertAvailable(
                $venue,
                Carbon::parse('2027-05-10 14:00:00'),
                Carbon::parse('2027-05-10 18:00:00'),
            );
            $this->fail('Bentrok jadwal harus ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('venue_id', $exception->errors());
        }
    }

    public function test_adjacent_event_schedules_are_allowed(): void
    {
        $venue = Venue::factory()->create();
        Event::factory()->create([
            'venue_id' => $venue->id,
            'start_date' => '2027-05-10 10:00:00',
            'end_date' => '2027-05-10 15:00:00',
        ]);

        app(VenueRentalService::class)->assertAvailable(
            $venue,
            Carbon::parse('2027-05-10 15:00:00'),
            Carbon::parse('2027-05-10 18:00:00'),
        );

        $this->assertTrue(true);
    }

    public function test_rejected_event_does_not_block_venue_schedule(): void
    {
        $venue = Venue::factory()->create();
        Event::factory()->create([
            'venue_id' => $venue->id,
            'status' => EventStatus::Rejected,
            'start_date' => '2027-05-10 10:00:00',
            'end_date' => '2027-05-10 15:00:00',
        ]);

        app(VenueRentalService::class)->assertAvailable(
            $venue,
            Carbon::parse('2027-05-10 11:00:00'),
            Carbon::parse('2027-05-10 14:00:00'),
        );

        $this->assertTrue(true);
    }

    public function test_rental_fee_rounds_up_partial_days_and_uses_minimum_one_day(): void
    {
        $venue = Venue::factory()->create(['rental_price_per_day' => 1250000]);
        $rental = app(VenueRentalService::class);

        $this->assertSame(1250000.0, $rental->calculateFee(
            $venue,
            Carbon::parse('2027-05-10 10:00:00'),
            Carbon::parse('2027-05-10 10:30:00'),
        ));
        $this->assertSame(2500000.0, $rental->calculateFee(
            $venue,
            Carbon::parse('2027-05-10 10:00:00'),
            Carbon::parse('2027-05-11 10:01:00'),
        ));
    }

    public function test_event_update_ignores_its_current_schedule(): void
    {
        $venue = Venue::factory()->create();
        $event = Event::factory()->create([
            'venue_id' => $venue->id,
            'start_date' => '2027-05-10 10:00:00',
            'end_date' => '2027-05-10 15:00:00',
        ]);

        app(VenueRentalService::class)->assertAvailable(
            $venue,
            Carbon::parse('2027-05-10 11:00:00'),
            Carbon::parse('2027-05-10 16:00:00'),
            $event->id,
        );

        $this->assertTrue(true);
    }
}
