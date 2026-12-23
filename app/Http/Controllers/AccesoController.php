<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AccesoController extends Controller
{
    private const INTENTOS_POR_MINUTO = 5;

    public function mostrar(): View
    {
        return view('acceso');
    }

    public function entrar(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);
        $datos['email'] = Str::lower($datos['email']);

        // Se cuenta por correo e IP: los fallos de una persona no bloquean a las demás.
        $clave = 'acceso:'.$datos['email'].'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($clave, self::INTENTOS_POR_MINUTO)) {
            throw ValidationException::withMessages([
                'email' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($clave)]),
            ]);
        }

        if (! Auth::attempt($datos)) {
            RateLimiter::hit($clave);

            // El mismo mensaje exista o no el correo, para no dar pistas.
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        RateLimiter::clear($clave);

        // Identificador de sesión nuevo al entrar: evita la fijación de sesión.
        $request->session()->regenerate();

        return redirect()->intended(route('inicio'));
    }

    public function salir(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
