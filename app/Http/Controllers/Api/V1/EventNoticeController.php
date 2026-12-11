<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Event\StoreEventNoticeRequest;
use App\Models\Event;
use App\Models\EventNotice;
use App\Services\EventNoticeService;
use App\Support\ApiResponse;
use Dedoc\Scramble\Attributes\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EventNoticeController extends Controller
{
    public function store(StoreEventNoticeRequest $request, Event $event, EventNoticeService $notices): JsonResponse
    {
        $notice = $notices->post($event, $request->user(), $request->validated('message'), (int) $request->validated('days'));

        return ApiResponse::success('Pengumuman ditampilkan.', $notice, 201);
    }

    #[Response(type: 'array{status: string, message: string, data: array{items: array<int, array{id: int, event_id: int, author_id: int, message: string, is_automatic: bool, expires_at: string|null, created_at: string}>, meta: array{current_page: int, last_page: int, per_page: int, total: int, from: int|null, to: int|null}}, errors: null}')]
    public function index(Request $request, Event $event): JsonResponse
    {
        abort_unless($event->organizer_id === $request->user()->id, 404);

        $notices = EventNotice::query()
            ->where('event_id', $event->id)
            ->where('is_automatic', false)
            ->active()
            ->latest('created_at')
            ->paginate(min(request()->integer('per_page', 15), 100));

        return ApiResponse::success('Daftar pengumuman event.', ApiResponse::paginated($notices));
    }
}
