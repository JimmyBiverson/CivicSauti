<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    private const TOKEN_ABILITIES = [
        'profile:read',
        'reports:read',
        'reports:write',
        'discussions:write',
        'auth:logout',
    ];

    public function register(RegisterUserRequest $request): JsonResponse
    {
        $user = User::query()->create($request->safe()->only(['name', 'email', 'password']));
        $token = $this->issueToken($user, $request->validated('device_name') ?? 'mobile');

        return response()->json([
            'data' => [
                'user' => (new UserResource($user))->resolve($request),
                ...$token,
            ],
        ], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();
        $user = User::query()->where('email', $credentials['email'])->first();

        if ($user === null || ! Hash::check($credentials['password'], $user->password)) {
            return response()->json([
                'message' => 'The supplied credentials are not valid.',
            ], 422);
        }

        $token = $this->issueToken($user, $credentials['device_name'] ?? 'mobile');

        return response()->json([
            'data' => [
                'user' => (new UserResource($user))->resolve($request),
                ...$token,
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();

        if (! $token instanceof PersonalAccessToken) {
            return response()->json([
                'message' => 'A bearer token is required to sign out this device.',
            ], 401);
        }

        $token->delete();

        return response()->json([
            'message' => 'You have been signed out.',
        ]);
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    /**
     * @return array{token: string, token_type: string, token_expires_at: string}
     */
    private function issueToken(User $user, string $deviceName): array
    {
        $expiresAt = now()->addDays(30);
        $issuedToken = $user->createToken($deviceName, self::TOKEN_ABILITIES, $expiresAt);

        return [
            'token' => $issuedToken->plainTextToken,
            'token_type' => 'Bearer',
            'token_expires_at' => $expiresAt->toISOString(),
        ];
    }
}
