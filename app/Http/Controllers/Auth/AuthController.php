<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Services\Identity\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthController extends Controller
{
    public function __construct(private readonly AuthService $auth) {}

    /**
     * POST /api/v1/auth/login — issues a Sanctum bearer token.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        return new JsonResponse($this->auth->login($request->toData()), Response::HTTP_OK);
    }

    /**
     * POST /api/v1/auth/logout — revokes the token used for this request.
     */
    public function logout(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $this->auth->logout($user);

        return response()->noContent();
    }
}
