<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Event\StoreEventRequest;
use App\Http\Requests\Event\UpdateEventRequest;
use App\Models\Event;
use App\Services\EventService;
use App\Support\ApiResponse;
use Dedoc\Scramble\Attributes\Response;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// public event catalog by slug, admin writes by id
class EventController extends Controller
{
    #[Response(type: 'array{status: string, message: string, data: array{items: array<int, array{id: int, title: string, slug: string, description: string|null, start_date: string, end_date: string, venue: array<string, mixed>, artists: array<int, array<string, mixed>>, ticket_categories: array<int, array<string, mixed>>}>, meta: array{current_page: int, last_page: int, per_page: int, total: int, from: int|null, to: int|null}}, errors: null}')]
    #[Response(type: 'array{status: string, message: string, data: array{items: array<int, array{id: int, title: string, slug: string, description: string|null, start_date: string, end_date: string, venue: array<string, mixed>, artists: array<int, array<string, mixed>>, ticket_categories: array<int, array<string, mixed>>}>, meta: array{current_page: int, last_page: int, per_page: int, total: int, from: int|null, to: int|null}}, errors: null}')]
    public function index(Request $request): JsonResponse
    {
        $events = Event::query()
            ->with(['venue', 'artists', 'ticketCategories'])
            ->when($request->filled('search'), fn (Builder $query) => $query->where('title', 'ilike', '%'.$request->string('search')->toString().'%'))
            ->when($request->filled('venue_id'), fn (Builder $query) => $query->where('venue_id', $request->integer('venue_id')))
            ->when($request->boolean('upcoming'), fn (Builder $query) => $query->upcoming())
            ->published()
            ->orderBy('start_date')
            ->paginate(min($request->integer('per_page', 15), 100));

        return ApiResponse::success('Daftar event.', ApiResponse::paginated($events));
    }

    public function show(string $slug): JsonResponse
    {
        $event = Event::query()->published()->with(['venue', 'artists', 'ticketCategories'])->where('slug', $slug)->firstOrFail();
        $event->setRelation('active_notice', $event->activeNotice());

        return ApiResponse::success('Detail event.', $event);
    }

    #[Response(type: 'array{status: string, message: string, data: array{items: array<int, array{id: int, title: string, slug: string, description: string|null, start_date: string, end_date: string, venue: array<string, mixed>, artists: array<int, array<string, mixed>>, ticket_categories: array<int, array<string, mixed>>}>, meta: array{current_page: int, last_page: int, per_page: int, total: int, from: int|null, to: int|null}}, errors: null}')]
    public function organizerIndex(Request $request): JsonResponse
    {
        $events = Event::query()
            ->visibleTo($request->user())
            ->with(['venue', 'artists', 'ticketCategories'])
            ->orderByDesc('start_date')
            ->paginate(min($request->integer('per_page', 15), 100));

        return ApiResponse::success('Daftar event organizer.', ApiResponse::paginated($events));
    }

    public function showById(Event $event): JsonResponse
    {
        return ApiResponse::success('Detail event.', $event->load(['venue', 'artists', 'ticketCategories']));
    }

    public function store(StoreEventRequest $request, EventService $events): JsonResponse
    {
        return ApiResponse::success('Event berhasil dibuat.', $events->store($request->validated()), 201);
    }

    public function update(UpdateEventRequest $request, Event $event, EventService $events): JsonResponse
    {
        return ApiResponse::success('Event berhasil diperbarui.', $events->update($event, $request->validated()));
    }

    public function destroy(Event $event, EventService $events): JsonResponse
    {
        $events->delete($event);

        return ApiResponse::success('Event berhasil dihapus.');
    }
}
