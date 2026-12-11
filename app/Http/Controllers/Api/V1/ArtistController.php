<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Artist\StoreArtistRequest;
use App\Http\Requests\Artist\UpdateArtistRequest;
use App\Models\Artist;
use App\Services\ArtistService;
use App\Support\ApiResponse;
use Dedoc\Scramble\Attributes\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// artist catalog and admin writes, thin controller over ArtistService
class ArtistController extends Controller
{
    #[Response(type: 'array{status: string, message: string, data: array{items: array<int, array{id: int, name: string, bio: string|null, photo_url: string|null}>, meta: array{current_page: int, last_page: int, per_page: int, total: int, from: int|null, to: int|null}}, errors: null}')]
    public function index(Request $request): JsonResponse
    {
        $artists = Artist::query()
            ->when($request->filled('search'), fn ($query) => $query->where('name', 'ilike', '%'.$request->string('search')->toString().'%'))
            ->orderBy('name')
            ->paginate(min($request->integer('per_page', 15), 100));

        return ApiResponse::success('Daftar artis.', ApiResponse::paginated($artists));
    }

    public function show(Artist $artist): JsonResponse
    {
        return ApiResponse::success('Detail artis.', $artist->load('events'));
    }

    public function store(StoreArtistRequest $request, ArtistService $artists): JsonResponse
    {
        return ApiResponse::success('Artis berhasil dibuat.', $artists->store($request->validated()), 201);
    }

    public function update(UpdateArtistRequest $request, Artist $artist, ArtistService $artists): JsonResponse
    {
        return ApiResponse::success('Artis berhasil diperbarui.', $artists->update($artist, $request->validated()));
    }

    public function destroy(Artist $artist, ArtistService $artists): JsonResponse
    {
        $artists->delete($artist);

        return ApiResponse::success('Artis berhasil dihapus.');
    }
}
