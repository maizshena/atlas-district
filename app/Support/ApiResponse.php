<?php

namespace App\Support;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;

// uniform success and error envelope for the api controllers
class ApiResponse
{
    public static function success(string $message, mixed $data = null, int $status = 200): JsonResponse
    {
        return response()->json(['status' => 'success', 'message' => $message, 'data' => $data, 'errors' => null], $status);
    }

    public static function error(string $message, mixed $data = null, int $status = 400, ?array $errors = null): JsonResponse
    {
        if ($status === 422 && $errors === null && is_array($data)) {
            $errors = array_map(static fn (mixed $messages): array => is_array($messages) ? $messages : [$messages], $data);
            $data = null;
        }

        return response()->json(['status' => 'error', 'message' => $message, 'data' => $data, 'errors' => $errors], $status);
    }

    /**
     * @template TModel of Model
     *
     * @param  LengthAwarePaginator<int, TModel>  $paginator
     * @return array{items: array<int, TModel>, meta: array{current_page: int, last_page: int, per_page: int, total: int, from: int|null, to: int|null}}
     */
    public static function paginated(LengthAwarePaginator $paginator): array
    {
        return [
            'items' => $paginator->items(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
        ];
    }
}
