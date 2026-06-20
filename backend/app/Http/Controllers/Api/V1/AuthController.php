<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(private readonly AuditService $auditService) {}

    /**
     * @OA\Post(
     *   path="/api/v1/auth/login",
     *   summary="Autenticação de usuário",
     *   tags={"Auth"},
     *   @OA\RequestBody(@OA\JsonContent(
     *     required={"email","password"},
     *     @OA\Property(property="email", type="string", example="admin@humanflow.com"),
     *     @OA\Property(property="password", type="string", example="password"),
     *     @OA\Property(property="device_name", type="string", example="web")
     *   )),
     *   @OA\Response(response=200, description="Login bem-sucedido"),
     *   @OA\Response(response=422, description="Credenciais inválidas")
     * )
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::with(['company', 'roles', 'permissions', 'employee'])
            ->where('email', $request->email)
            ->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            $this->handleFailedLogin($user);
            throw ValidationException::withMessages([
                'email' => ['As credenciais fornecidas estão incorretas.'],
            ]);
        }

        if ($user->isLocked()) {
            return response()->json(['message' => 'Conta temporariamente bloqueada. Tente novamente mais tarde.'], 423);
        }

        if ($user->status !== 'active') {
            return response()->json(['message' => 'Conta inativa ou suspensa.'], 403);
        }

        $user->update([
            'failed_login_attempts' => 0,
            'locked_until'          => null,
            'last_login_at'         => now(),
            'last_login_ip'         => $request->ip(),
        ]);

        $token = $user->createToken($request->device_name ?? 'web', ['*'], now()->addHours(24));

        $this->auditService->log('auth.login', 'User', (string) $user->id, $user->email);

        return response()->json([
            'token'      => $token->plainTextToken,
            'expires_at' => $token->accessToken->expires_at,
            'user'       => new UserResource($user),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => new UserResource($request->user()->load(['company', 'roles', 'permissions', 'employee'])),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $this->auditService->log('auth.logout', 'User', (string) $request->user()->id);
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Logout realizado com sucesso.']);
    }

    public function refresh(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();
        $token = $request->user()->createToken('web', ['*'], now()->addHours(24));

        return response()->json([
            'token'      => $token->plainTextToken,
            'expires_at' => $token->accessToken->expires_at,
        ]);
    }

    private function handleFailedLogin(?User $user): void
    {
        if (!$user) return;

        $attempts = $user->failed_login_attempts + 1;
        $lockedUntil = $attempts >= 5 ? now()->addMinutes(30) : null;

        $user->update([
            'failed_login_attempts' => $attempts,
            'locked_until'          => $lockedUntil,
        ]);
    }
}
