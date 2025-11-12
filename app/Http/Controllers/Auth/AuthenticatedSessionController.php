<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use App\Providers\RouteServiceProvider; // ⬅️ IMPORTANTE
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class AuthenticatedSessionController extends Controller
{
    /** GET /login */
    public function create(): View
    {
        return view('auth.login');
    }

    /** POST /login */
    public function store(\App\Http\Requests\Auth\LoginRequest $request): \Illuminate\Http\RedirectResponse|\Illuminate\Http\JsonResponse
    {
        Auth::shouldUse('web'); // força o guard web

        // aceita "password" ou "senha"
        $password = $request->input('password', $request->input('senha'));
        $request->merge(['password' => $password]);

        // valida
        $credentials = $request->validate([
            'email'    => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $remember = $request->boolean('remember');

        // 1) tenta do jeito padrão
        $ok = Auth::guard('web')->attempt($credentials, $remember);

        // 2) fallback manual se falhar (provider/model divergente etc.)
        if (! $ok) {
            $user = User::where('email', $credentials['email'])->first();
            if ($user && Hash::check($credentials['password'], $user->password)) {
                Auth::guard('web')->login($user, $remember);
                $ok = true;
            }
        }

        if (! $ok) {
            return $request->expectsJson()
                ? response()->json(['ok' => false, 'message' => 'E-mail ou senha inválidos.'], 422)
                : back()->withErrors(['email' => 'As credenciais fornecidas estão incorretas.'])->onlyInput('email');
        }

        // fixa a sessão
        $request->session()->regenerate();

        // redireciona (intended ou HOME)
        $redirectTo = $request->session()->pull('url.intended', RouteServiceProvider::HOME);

        return $request->expectsJson()
            ? response()->json(['ok' => true, 'redirect' => $redirectTo], 200)
            : redirect()->to($redirectTo);
    }







    /** POST /logout */
    public function destroy(Request $request): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $request->expectsJson()
            ? response()->json(['ok' => true, 'redirect' => route('login')])
            : redirect()->route('login');
    }
}
