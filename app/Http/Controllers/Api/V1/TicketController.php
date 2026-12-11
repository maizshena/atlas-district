<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Ticket\ValidateTicketRequest;
use App\Models\Event;
use App\Models\Ticket;
use App\Services\TicketService;
use App\Support\ApiResponse;
use Dedoc\Scramble\Attributes\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// ticket listing for the owner and gate validation for admins
class TicketController extends Controller
{
    #[Response(type: 'array{status: string, message: string, data: array{items: array<int, array{id: int, ticket_code: string, order_id: int, order_item_id: int, ticket_category_id: int, is_used: bool, used_at: string|null}>, meta: array{current_page: int, last_page: int, per_page: int, total: int, from: int|null, to: int|null}}, errors: null}')]
    public function index(Request $request): JsonResponse
    {
        $tickets = Ticket::query()
            ->select(['id', 'order_id', 'order_item_id', 'ticket_category_id', 'ticket_code', 'is_used', 'used_at', 'created_at'])
            ->with(['order', 'orderItem.ticketCategory.event'])
            ->whereHas('order', fn ($query) => $query->where('user_id', $request->user()->id))
            ->latest()
            ->paginate(min($request->integer('per_page', 15), 100));

        return ApiResponse::success('Daftar tiket.', ApiResponse::paginated($tickets));
    }

    #[Response(status: 422, type: 'array{status: string, message: string, data: null, errors: array{ticket_event: string, gate_event: string}|array<string, array<int, string>>}')]
    #[Response(status: 400, type: 'array{status: string, message: string, data: array{used_at: string|null}, errors: null}')]
    #[Response(status: 200, type: 'array{status: string, message: string, data: array{id: int, ticket_code: string, is_used: bool}, errors: null}')]
    public function validate(ValidateTicketRequest $request, TicketService $tickets): JsonResponse
    {
        $event = Event::query()->visibleTo($request->user())->findOrFail($request->integer('event_id'));
        $result = $tickets->validate($request->validated('ticket_code'), $event);

        return match ($result['result']) {
            'not_found' => ApiResponse::error('Tiket tidak ditemukan atau pesanan belum dibayar.', null, 404),
            'wrong_event' => ApiResponse::error('Tiket bukan milik event ini.', [
                'ticket_event' => $result['event'],
                'gate_event' => $result['gate_event'],
            ], 422),
            'used' => ApiResponse::error('Tiket sudah digunakan.', ['used_at' => $result['used_at_iso']], 400),
            default => ApiResponse::success('Tiket valid. Silakan masuk.', $result['ticket']),
        };
    }
}
