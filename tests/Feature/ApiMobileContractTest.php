<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\OrderStatus;
use App\Mail\OtpMail;
use App\Models\Artist;
use App\Models\Event;
use App\Models\EventNotice;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ApiMobileContractTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    public function test_authentication_register_verify_login_device_token_and_logout(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Mobile User',
            'email' => 'mobile@example.test',
            'password' => 'password-123',
            'password_confirmation' => 'password-123',
        ])->assertCreated()->assertJsonPath('errors', null);

        $code = Mail::queued(OtpMail::class)->first()->code;
        $this->postJson('/api/v1/auth/verify-otp', ['email' => 'mobile@example.test', 'code' => $code])
            ->assertOk()->assertJsonPath('errors', null);

        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'mobile@example.test',
            'password' => 'password-123',
            'device_name' => 'Pixel 9',
        ])->assertOk();

        $token = $login->json('data.token');
        $this->assertNotEmpty($token);
        $this->assertDatabaseHas('personal_access_tokens', ['name' => 'Pixel 9']);
        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_auth_validation_and_authentication_failures_use_api_envelope(): void
    {
        $this->postJson('/api/v1/auth/register', [])->assertUnprocessable()->assertJsonStructure(['status', 'message', 'data', 'errors']);
        $this->postJson('/api/v1/auth/verify-otp', [])->assertUnprocessable()->assertJsonStructure(['errors']);
        $this->postJson('/api/v1/auth/login', [])->assertUnprocessable()->assertJsonStructure(['errors']);
        $this->postJson('/api/v1/auth/login', ['email' => 'missing@example.test', 'password' => 'wrong-password'])->assertUnauthorized();
        $this->getJson('/api/v1/auth/me')->assertUnauthorized()->assertJsonStructure(['status', 'message', 'data', 'errors']);
        $this->postJson('/api/v1/auth/logout')->assertUnauthorized();
        $this->getJson('/api/v1/orders')->assertUnauthorized();
    }

    public function test_public_catalog_lists_and_detail_endpoints(): void
    {
        $venue = Venue::factory()->create();
        $artist = Artist::query()->create(['name' => 'Mobile Artist']);
        $event = Event::factory()->create(['status' => EventStatus::Published]);
        $category = TicketCategory::factory()->create(['event_id' => $event->id]);

        $this->getJson('/api/v1/venues')->assertOk()->assertJsonStructure(['data' => ['items', 'meta']]);
        $this->getJson('/api/v1/venues/'.$venue->id)->assertOk()->assertJsonPath('data.id', $venue->id);
        $this->getJson('/api/v1/venues/999999')->assertNotFound();
        $this->getJson('/api/v1/artists')->assertOk()->assertJsonStructure(['data' => ['items', 'meta']]);
        $this->getJson('/api/v1/artists/'.$artist->id)->assertOk()->assertJsonPath('data.id', $artist->id);
        $this->getJson('/api/v1/artists/999999')->assertNotFound();
        $this->getJson('/api/v1/events')->assertOk()->assertJsonStructure(['data' => ['items', 'meta']]);
        $this->getJson('/api/v1/events/'.$event->slug)->assertOk()->assertJsonPath('data.title', $event->title);
        $this->getJson('/api/v1/ticket-categories')->assertOk()->assertJsonStructure(['data' => ['items', 'meta']]);
        $this->getJson('/api/v1/ticket-categories/'.$category->id)->assertOk()->assertJsonPath('data.category_name', $category->category_name);
        $this->getJson('/api/v1/ticket-categories/999999')->assertNotFound();
    }

    public function test_public_event_detail_includes_active_notice(): void
    {
        $event = Event::factory()->create(['status' => EventStatus::Published]);
        EventNotice::query()->create([
            'event_id' => $event->id,
            'author_id' => User::factory()->eventOrganizer()->create()->id,
            'message' => 'Gerbang dibuka pukul 17.00',
            'is_automatic' => false,
            'expires_at' => now()->addDay(),
        ]);

        $this->getJson('/api/v1/events/'.$event->slug)
            ->assertOk()->assertJsonPath('data.active_notice.message', 'Gerbang dibuka pukul 17.00');
    }

    public function test_order_creation_requires_idempotency_key_and_replays_same_payload(): void
    {
        [$buyer, $category] = $this->buyerCategory();
        $payload = ['items' => [['ticket_category_id' => $category->id, 'quantity' => 1]]];

        $this->actingAs($buyer, 'sanctum')->postJson('/api/v1/orders', $payload)
            ->assertUnprocessable()->assertJsonPath('errors.header.0', 'Header Idempotency-Key wajib diisi dan maksimal 128 karakter.');

        $first = $this->withHeader('Idempotency-Key', 'mobile-order-01')->postJson('/api/v1/orders', $payload)->assertCreated();
        $second = $this->withHeader('Idempotency-Key', 'mobile-order-01')->postJson('/api/v1/orders', $payload)->assertCreated();
        $this->assertSame($first->json('data.id'), $second->json('data.id'));
        $this->assertSame(1, Order::query()->count());

        $this->withHeader('Idempotency-Key', 'mobile-order-01')->postJson('/api/v1/orders', [
            'items' => [['ticket_category_id' => $category->id, 'quantity' => 2]],
        ])->assertUnprocessable()->assertJsonPath('errors.idempotency_key.0', 'Idempotency-Key sudah dipakai dengan payload berbeda.');
    }

    public function test_order_validation_ownership_payment_and_cancel_endpoints(): void
    {
        [$buyer, $category] = $this->buyerCategory();
        $other = User::factory()->create();
        $order = Order::factory()->create(['user_id' => $buyer->id, 'status' => OrderStatus::Pending]);
        OrderItem::factory()->create(['order_id' => $order->id, 'ticket_category_id' => $category->id]);

        $this->actingAs($buyer, 'sanctum')->postJson('/api/v1/orders', ['items' => []])->assertUnprocessable();
        $this->actingAs($other, 'sanctum')->getJson('/api/v1/orders/'.$order->id)->assertNotFound();
        $this->actingAs($buyer, 'sanctum')->getJson('/api/v1/orders')->assertOk()->assertJsonStructure(['data' => ['items', 'meta']]);
        $this->actingAs($buyer, 'sanctum')->getJson('/api/v1/orders/'.$order->id)->assertOk();
        $this->actingAs($buyer, 'sanctum')->postJson('/api/v1/orders/'.$order->id.'/pay')->assertOk();

        $cancelOrder = Order::factory()->create(['user_id' => $buyer->id, 'status' => OrderStatus::Pending]);
        $this->actingAs($buyer, 'sanctum')->patchJson('/api/v1/orders/'.$cancelOrder->id.'/cancel')->assertOk();
        $this->actingAs($other, 'sanctum')->patchJson('/api/v1/orders/'.$cancelOrder->id.'/cancel')->assertNotFound();
        $this->actingAs($other, 'sanctum')->postJson('/api/v1/orders/'.$cancelOrder->id.'/pay')->assertNotFound();
    }

    public function test_my_tickets_returns_ticket_code_for_mobile_qr(): void
    {
        $buyer = User::factory()->create();
        $category = TicketCategory::factory()->create();
        $order = Order::factory()->paid()->create(['user_id' => $buyer->id]);
        $item = OrderItem::factory()->create(['order_id' => $order->id, 'ticket_category_id' => $category->id]);
        $ticket = Ticket::factory()->create(['order_id' => $order->id, 'order_item_id' => $item->id, 'ticket_category_id' => $category->id]);

        $this->actingAs($buyer, 'sanctum')->getJson('/api/v1/tickets')
            ->assertOk()->assertJsonPath('data.items.0.ticket_code', $ticket->ticket_code);
        auth()->forgetGuards();
        $this->getJson('/api/v1/tickets')->assertUnauthorized();
        $this->actingAs(User::factory()->create(), 'sanctum')->getJson('/api/v1/tickets')->assertOk();
    }

    public function test_organizer_endpoints_scope_events_orders_and_notices(): void
    {
        $organizer = User::factory()->eventOrganizer()->create();
        $buyer = User::factory()->create(['email' => 'private.buyer@example.test']);
        $ownEvent = Event::factory()->create(['organizer_id' => $organizer->id]);
        $foreignEvent = Event::factory()->create();
        $ownCategory = TicketCategory::factory()->create(['event_id' => $ownEvent->id]);
        $foreignCategory = TicketCategory::factory()->create(['event_id' => $foreignEvent->id]);
        $ownOrder = Order::factory()->paid()->create(['user_id' => $buyer->id]);
        $foreignOrder = Order::factory()->paid()->create(['user_id' => User::factory()->create()->id]);
        OrderItem::factory()->create(['order_id' => $ownOrder->id, 'ticket_category_id' => $ownCategory->id]);
        OrderItem::factory()->create(['order_id' => $foreignOrder->id, 'ticket_category_id' => $foreignCategory->id]);

        $this->getJson('/api/v1/organizer/events')->assertUnauthorized();
        $this->actingAs($organizer, 'sanctum')->getJson('/api/v1/organizer/events')
            ->assertOk()->assertJsonFragment(['id' => $ownEvent->id])->assertJsonMissing(['id' => $foreignEvent->id]);
        $this->actingAs($organizer, 'sanctum')->getJson('/api/v1/organizer/orders')
            ->assertOk()->assertJsonFragment(['order_number' => $ownOrder->order_number])
            ->assertJsonMissing(['order_number' => $foreignOrder->order_number])
            ->assertJsonMissing(['email' => 'private.buyer@example.test']);

        $ownNoticePayload = ['message' => 'Gerbang 17.00', 'days' => 1];
        $this->actingAs($organizer, 'sanctum')->postJson('/api/v1/organizer/events/'.$ownEvent->id.'/notices', $ownNoticePayload)->assertCreated();
        $this->actingAs($organizer, 'sanctum')->getJson('/api/v1/organizer/events/'.$ownEvent->id.'/notices')
            ->assertOk()->assertJsonFragment(['message' => 'Gerbang 17.00']);
        $this->actingAs($organizer, 'sanctum')->postJson('/api/v1/organizer/events/'.$foreignEvent->id.'/notices', $ownNoticePayload)->assertForbidden();
        $this->actingAs($organizer, 'sanctum')->getJson('/api/v1/organizer/events/'.$foreignEvent->id.'/notices')->assertNotFound();
        $this->actingAs($organizer, 'sanctum')->postJson('/api/v1/organizer/events/'.$ownEvent->id.'/notices', [])->assertUnprocessable();
        $this->actingAs(User::factory()->create(), 'sanctum')->getJson('/api/v1/organizer/orders')->assertForbidden();
    }

    public function test_gate_validation_allows_admin_and_organizer_and_denies_customer(): void
    {
        $organizer = User::factory()->eventOrganizer()->create();
        $event = Event::factory()->create(['organizer_id' => $organizer->id]);
        $category = TicketCategory::factory()->create(['event_id' => $event->id]);
        $ticket = $this->paidTicket($category);
        $payload = ['event_id' => $event->id, 'ticket_code' => $ticket->ticket_code];

        $this->postJson('/api/v1/tickets/validate', $payload)->assertUnauthorized();
        $this->actingAs(User::factory()->create(), 'sanctum')->postJson('/api/v1/tickets/validate', $payload)->assertForbidden();
        $this->actingAs($organizer, 'sanctum')->postJson('/api/v1/tickets/validate', [])->assertUnprocessable();
        $this->actingAs($organizer, 'sanctum')->postJson('/api/v1/tickets/validate', $payload)->assertOk();

        $admin = User::factory()->admin()->create();
        $adminEvent = Event::factory()->create();
        $adminCategory = TicketCategory::factory()->create(['event_id' => $adminEvent->id]);
        $adminTicket = $this->paidTicket($adminCategory);
        $this->actingAs($admin, 'sanctum')->postJson('/api/v1/tickets/validate', [
            'event_id' => $adminEvent->id,
            'ticket_code' => $adminTicket->ticket_code,
        ])->assertOk();
    }

    private function buyerCategory(): array
    {
        $user = User::factory()->create();
        $event = Event::factory()->create(['start_date' => now()->addDay(), 'end_date' => now()->addDays(2), 'is_closed' => false]);

        return [$user, TicketCategory::factory()->create(['event_id' => $event->id, 'quota' => 10, 'sold' => 0])];
    }

    private function paidTicket(TicketCategory $category): Ticket
    {
        $order = Order::factory()->paid()->create();
        $item = OrderItem::factory()->create(['order_id' => $order->id, 'ticket_category_id' => $category->id]);

        return Ticket::factory()->create([
            'order_id' => $order->id,
            'order_item_id' => $item->id,
            'ticket_category_id' => $category->id,
        ]);
    }
}
