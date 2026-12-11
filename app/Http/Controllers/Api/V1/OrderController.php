<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Order\StoreOrderRequest;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Support\ApiResponse;
use Dedoc\Scramble\Attributes\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// app/Http/Controllers/Api/V1/OrderController.php customer and organizer order endpoints
class OrderController extends Controller
{
    #[Response(type: 'array{status: string, message: string, data: array{items: array<int, array{id: int, order_number: string, user_id: int, total_amount: string, status: string, expires_at: string, paid_at: string|null}>, meta: array{current_page: int, last_page: int, per_page: int, total: int, from: int|null, to: int|null}}, errors: null}')]
    public function index(Request $request): JsonResponse
    {
        $orders = Order::query()
            ->where('user_id', $request->user()->id)
            ->with('items.ticketCategory.event')
            ->latest()
            ->paginate(min($request->integer('per_page', 15), 100));

        return ApiResponse::success('Daftar pesanan.', ApiResponse::paginated($orders));
    }

    #[Response(type: 'array{status: string, message: string, data: array{items: array<int, array{id: int, order_number: string, user_id: int, total_amount: string, status: string, expires_at: string, paid_at: string|null, user: array{id: int, name: string, email: string}}>, meta: array{current_page: int, last_page: int, per_page: int, total: int, from: int|null, to: int|null}}, errors: null}')]
    public function organizerIndex(Request $request): JsonResponse
    {
        $orders = Order::query()
            ->visibleTo($request->user())
            ->with(['user', 'items.ticketCategory.event'])
            ->latest()
            ->paginate(min($request->integer('per_page', 15), 100));

        $orders->getCollection()->each(function (Order $order): void {
            $user = User::query()->findOrFail($order->user_id);
            $user->setAttribute('email', $user->maskedEmail());
            $order->setRelation('user', $user);
        });

        return ApiResponse::success('Daftar pesanan event organizer.', ApiResponse::paginated($orders));
    }

    #[\Dedoc\Scramble\Attributes\HeaderParameter('Idempotency-Key', required: true, type: 'string')]
    public function store(StoreOrderRequest $request, OrderService $orders): JsonResponse
    {
        $key = trim((string) $request->header('Idempotency-Key'));
        if ($key === '' || strlen($key) > 128) {
            return ApiResponse::error('Validasi gagal.', null, 422, ['header' => ['Header Idempotency-Key wajib diisi dan maksimal 128 karakter.']]);
        }

        $order = $orders->createIdempotently($request->user(), $request->validated('items'), $key);

        return ApiResponse::success('Pesanan berhasil dibuat. Selesaikan pembayaran sebelum batas waktu.', $order, 201);
    }

    public function show(Request $request, Order $order): JsonResponse
    {
        $this->ensureOwned($request, $order);

        return ApiResponse::success('Detail pesanan.', $order->load('items.ticketCategory.event', 'tickets'));
    }

    #[Response(status: 409, type: 'array{status: string, message: string, data: array{status: string}, errors: null}')]
    public function cancel(Request $request, Order $order, OrderService $orders): JsonResponse
    {
        $this->ensureOwned($request, $order);

        if (! $orders->cancel($order)) {
            return ApiResponse::error('Hanya pesanan berstatus PENDING yang dapat dibatalkan.', ['status' => $order->status], 409);
        }

        return ApiResponse::success('Pesanan dibatalkan.', $order->fresh('items.ticketCategory.event'));
    }

    public function pay(Request $request, Order $order, PaymentService $payments): JsonResponse
    {
        $this->ensureOwned($request, $order);

        return ApiResponse::success('Pembayaran berhasil.', $payments->pay($order));
    }

    private function ensureOwned(Request $request, Order $order): void
    {
        abort_if($order->user_id !== $request->user()->id, 404);
    }
}
