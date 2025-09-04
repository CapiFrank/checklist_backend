<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Laravel\Passport\Http\Controllers\AccessTokenController;
use Laminas\Diactoros\ServerRequestFactory;
use Laminas\Diactoros\Response as DResponse;


class AuthenticatedSessionController extends Controller
{
    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): Response
    {
        $request->authenticate();

        $request->session()->regenerate();

        return response()->noContent();
    }

    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email' => ['required', 'string', 'exists:users,email'],
            'password' => ['required', 'string'],
            'client_id' => ['required', 'string'],
            'client_secret' => ['required', 'string'],
        ]);
        try {
            // Convertir la Request de Laravel a PSR-7 para Passport
            $psrRequest = ServerRequestFactory::fromGlobals(
                $request->server->all(),
                $request->query->all(),
                $request->post(),
                $request->cookies->all(),
                $request->files->all()
            );

            $psrRequest = $psrRequest->withParsedBody([
                'grant_type' => 'password',
                'client_id' => $request->client_id,
                'client_secret' => $request->client_secret,
                'username' => $request->email,
                'password' => $request->password,
                'scope' => '',
            ]);

            $accessTokenController = app(AccessTokenController::class);
            $psrResponse = new DResponse();
            $response = $accessTokenController->issueToken($psrRequest, $psrResponse);
            $data = json_decode($response->getContent(), true);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage() ?? 'Credenciales inválidas',
            ], 401);
        }

        // Guardar refresh token en cookie HTTP-only
        $refreshTokenCookie = Cookie::make(
            'refresh_token',
            $data['refresh_token'],
            60 * 3, // 3 horas
            '/',
            null,
            false,  // Secure HTTPS
            true,  // HttpOnly
            false,
            'Strict'
        );

        return response()->json([
            'access_token' => $data['access_token'],
            'expires_in' => $data['expires_in'],
        ])->cookie($refreshTokenCookie);
    }

    public function refresh(Request $request): JsonResponse
    {
        $request->validate([
            'client_id' => ['required', 'string'],
            'client_secret' => ['required', 'string'],
        ]);
        $refreshToken = $request->cookie('refresh_token');

        if (!$refreshToken) {
            return response()->json(['message' => 'No hay refresh token'], 401);
        }
        try {
            // Crear request PSR-7 para Passport
            $psrRequest = ServerRequestFactory::fromGlobals(
                $request->server->all(),
                $request->query->all(),
                $request->post(),
                $request->cookies->all(),
                $request->files->all()
            );

            $psrRequest = $psrRequest->withParsedBody([
                'grant_type' => 'refresh_token',
                'refresh_token' => $refreshToken,
                'client_id' => $request->client_id,        // Debes enviarlo desde frontend o configurarlo fijo
                'client_secret' => $request->client_secret, // Igual que arriba
                'scope' => '',
            ]);

            $accessTokenController = app(AccessTokenController::class);
            $psrResponse = new DResponse();;
            $response = $accessTokenController->issueToken($psrRequest, $psrResponse);

            $data = json_decode($response->getContent(), true);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage() ?? 'Token inválido',
            ], 401);
        }

        // Guardar refresh token actualizado en cookie HTTP-only
        $refreshTokenCookie = Cookie::make(
            'refresh_token',
            $data['refresh_token'],
            60 * 3, // 3 horas, mismo que login
            '/',
            null,
            false, // Secure HTTPS si es local, true en producción
            true,  // HttpOnly
            false,
            'Strict'
        );

        return response()->json([
            'access_token' => $data['access_token'],
            'expires_in' => $data['expires_in'],
        ])->cookie($refreshTokenCookie);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();

        $user->tokens()
            ->where('revoked', false)
            ->where('expires_at', '>', now())
            ->update(['revoked' => true]);

        $cookie = Cookie::forget('refresh_token');

        return response()->json([
            'success' => true,
            'message' => 'Sesión cerrada exitosamente',
        ])->withCookie($cookie);
    }


    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): Response
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return response()->noContent();
    }
}
