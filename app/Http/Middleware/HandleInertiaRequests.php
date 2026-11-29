<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id_usuario,
                    'nombre' => $user->nombre,
                    'correo' => $user->correo,
                    'rol' => $user->rol?->nombre,
                ] : null,
            ],
            'cartCount' => $user
                ? (int) $user->carritoItems()->sum('cantidad')
                : 0,
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ];
    }
}
