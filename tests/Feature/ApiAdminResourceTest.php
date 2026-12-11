<?php

namespace Tests\Feature;

use App\Models\Artist;
use App\Models\Event;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiAdminResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_update_read_and_delete_venue(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin, 'sanctum');
        $payload = ['name' => 'Venue API', 'location' => 'Jakarta', 'capacity' => 1000, 'rental_price_per_day' => 5000000];

        $created = $this->postJson('/api/v1/venues', $payload)->assertCreated();
        $id = $created->json('data.id');
        $this->getJson('/api/v1/venues/'.$id)->assertOk();
        $this->patchJson('/api/v1/venues/'.$id, ['name' => 'Venue API Updated'])->assertOk();
        $this->deleteJson('/api/v1/venues/'.$id)->assertOk();
    }

    public function test_venue_mutations_return_field_validation_errors(): void
    {
        $this->actingAs(User::factory()->admin()->create(), 'sanctum');
        $this->postJson('/api/v1/venues', [])->assertUnprocessable()->assertJsonStructure(['errors' => ['name', 'location', 'capacity', 'rental_price_per_day']]);
    }

    public function test_admin_can_create_update_and_delete_artist(): void
    {
        $this->actingAs(User::factory()->admin()->create(), 'sanctum');
        $created = $this->postJson('/api/v1/artists', ['name' => 'Artist API'])->assertCreated();
        $id = $created->json('data.id');
        $this->getJson('/api/v1/artists/'.$id)->assertOk();
        $this->patchJson('/api/v1/artists/'.$id, ['name' => 'Artist Updated'])->assertOk();
        $this->deleteJson('/api/v1/artists/'.$id)->assertOk();
    }

    public function test_artist_mutation_validation_and_customer_forbidden(): void
    {
        $this->actingAs(User::factory()->admin()->create(), 'sanctum')
            ->postJson('/api/v1/artists', [])->assertUnprocessable()->assertJsonStructure(['errors' => ['name']]);
        $this->actingAs(User::factory()->create(), 'sanctum')
            ->postJson('/api/v1/artists', ['name' => 'Not Allowed'])->assertForbidden();
    }

    public function test_admin_can_create_show_update_and_delete_event(): void
    {
        $admin = User::factory()->admin()->create();
        $venue = Venue::factory()->create();
        $artist = Artist::query()->create(['name' => 'Artist API']);
        $this->actingAs($admin, 'sanctum');
        $payload = [
            'venue_id' => $venue->id,
            'title' => 'Event API',
            'slug' => 'event-api',
            'description' => 'Deskripsi event api',
            'start_date' => now()->addMonths(4)->format('Y-m-d H:i:s'),
            'end_date' => now()->addMonths(4)->addHours(4)->format('Y-m-d H:i:s'),
            'artist_ids' => [$artist->id],
        ];

        $created = $this->postJson('/api/v1/events', $payload)->assertCreated();
        $id = $created->json('data.id');
        $this->getJson('/api/v1/admin/events/'.$id)->assertOk();
        $this->patchJson('/api/v1/events/'.$id, ['description' => 'Deskripsi diperbarui'])->assertOk();
        $this->deleteJson('/api/v1/events/'.$id)->assertOk();
    }

    public function test_event_mutation_validation_and_customer_forbidden(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin, 'sanctum')->postJson('/api/v1/events', [])->assertUnprocessable();
        $this->actingAs(User::factory()->create(), 'sanctum')->postJson('/api/v1/events', [])->assertForbidden();
    }

    public function test_admin_can_create_update_and_delete_ticket_category(): void
    {
        $admin = User::factory()->admin()->create();
        $event = Event::factory()->create();
        $this->actingAs($admin, 'sanctum');
        $payload = ['event_id' => $event->id, 'category_name' => 'VIP API', 'price' => 100000, 'quota' => 100];

        $created = $this->postJson('/api/v1/ticket-categories', $payload)->assertCreated();
        $id = $created->json('data.id');
        $this->getJson('/api/v1/ticket-categories/'.$id)->assertOk();
        $this->patchJson('/api/v1/ticket-categories/'.$id, ['category_name' => 'VIP Updated'])->assertOk();
        $this->deleteJson('/api/v1/ticket-categories/'.$id)->assertOk();
    }

    public function test_ticket_category_validation_and_customer_forbidden(): void
    {
        $this->actingAs(User::factory()->admin()->create(), 'sanctum')
            ->postJson('/api/v1/ticket-categories', [])->assertUnprocessable();
        $this->actingAs(User::factory()->create(), 'sanctum')
            ->postJson('/api/v1/ticket-categories', [])->assertForbidden();
    }
}
