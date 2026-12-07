<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Usuario;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'correo' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['sometimes', 'string', 'max:100'],
        ]);

        $user = Usuario::with('rol')->where('correo', $data['correo'])->first();

        if (! $user || ! Hash::check($data['password'], $user->contrasena_hash)) {
            return response()->json(['message' => 'Credenciales inválidas.'], 401);
        }

        return response()->json([
            'token' => $user->createToken($data['device_name'] ?? 'api-client')->plainTextToken,
            'token_type' => 'Bearer',
            'user' => $user->only(['id_usuario', 'nombre', 'correo']) + [
                'rol' => $user->rol?->nombre,
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Sesión cerrada.']);
    }
}
