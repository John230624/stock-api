<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\SellerResource;
use App\Models\Seller;
use App\Services\SellerAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Authentification des vendeurs par jeton (Laravel Sanctum).
 *
 * Le jeton se transmet ensuite dans l'en-tête : « Authorization: Bearer <jeton> ».
 */
class AuthController extends Controller
{
    public function __construct(private readonly SellerAuthService $auth) {}

    /**
     * POST /api/auth/login
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $token = $this->auth->login(
            $request->validated('email'),
            $request->validated('password'),
            $request->deviceName(),
        );

        /** @var Seller $seller */
        $seller = $token->accessToken->tokenable;

        // Sanctum calcule l'expiration depuis la date de création du jeton (config sanctum.expiration).
        $lifetime = (int) config('sanctum.expiration');

        return response()->json([
            'data' => [
                'token' => $token->plainTextToken,
                'token_type' => 'Bearer',
                'expires_at' => $lifetime > 0
                    ? $token->accessToken->created_at->addMinutes($lifetime)->toIso8601String()
                    : null,
                'seller' => SellerResource::make($seller->load('store')),
            ],
        ]);
    }

    /**
     * GET /api/auth/me : vendeur associé au jeton.
     */
    public function me(Request $request): SellerResource
    {
        /** @var Seller $seller */
        $seller = $request->user();

        return SellerResource::make($seller->load('store'));
    }

    /**
     * POST /api/auth/logout : révoque le jeton utilisé.
     */
    public function logout(Request $request): Response
    {
        /** @var Seller $seller */
        $seller = $request->user();
        $this->auth->logout($seller);

        return response()->noContent();
    }
}
