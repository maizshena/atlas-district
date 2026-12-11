<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResendOtpRequest;
use App\Http\Requests\Auth\VerifyOtpRequest;
use App\Models\User;
use App\Services\AuthService;
use App\Services\OtpService;
use App\Support\ApiResponse;
use Dedoc\Scramble\Attributes\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// token auth for the api, delegation only
class AuthController extends Controller
{
    public function register(RegisterRequest $request, AuthService $auth): JsonResponse
    {
        $user = $auth->register($request->validated());

        return ApiResponse::success('Pendaftaran berhasil. Kode verifikasi sudah dikirim ke email Anda.', ['email' => $user->email], 201);
    }

    public function verifyOtp(VerifyOtpRequest $request, OtpService $otp): JsonResponse
    {
        $user = User::query()->where('email', $request->validated('email'))->first();

        if ($user === null || ! $otp->verify($user, $request->validated('code'))) {
            return ApiResponse::error('Kode verifikasi salah atau sudah kedaluwarsa.', null, 422);
        }

        return ApiResponse::success('Akun berhasil diverifikasi. Silakan login.');
    }

    public function resendOtp(ResendOtpRequest $request, OtpService $otp): JsonResponse
    {
        $user = User::query()->where('email', $request->validated('email'))->first();

        if ($user !== null && ! $user->is_verified) {
            $otp->issue($user);
        }

        return ApiResponse::success('Jika akun memerlukan verifikasi, kode baru sudah dikirim.');
    }

    #[Response(type: 'array{status: string, message: string, data: array{token: string, user: array{id: int, name: string, email: string, role: string, is_verified: bool}}, errors: null}')]
    public function login(LoginRequest $request, AuthService $auth): JsonResponse
    {
        $user = $auth->attempt($request->validated('email'), $request->validated('password'));
        $token = $user->createToken($request->validated('device_name') ?? 'mobile')->plainTextToken;

        return ApiResponse::success('Login berhasil.', [
            'token' => (string) $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role->value,
                'is_verified' => $user->is_verified,
            ],
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return ApiResponse::success('Data pengguna.', $request->user());
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return ApiResponse::success('Logout berhasil.');
    }
}
