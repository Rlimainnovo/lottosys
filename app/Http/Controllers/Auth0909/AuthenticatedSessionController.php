<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Providers\RouteServiceProvider;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{


    public function login(Request $request)
    {
        dd('teste');
        
        // Validação dos campos
        $request->validate([
            'email' => 'required|email',
            'senha' => 'required',
        ]);

        // Tentativa de autenticar o usuário com as credenciais fornecidas
        if (Auth::attempt(['email' => $request->email, 'password' => $request->password], $request->has('remember'))) {
            // Regenera a sessão para evitar ataques de fixação de sessão
            $request->session()->regenerate();

            // Redireciona para o dashboard ou página principal
            return redirect()->intended('dashboard');
        }

        // Se as credenciais não forem válidas, retorna com uma mensagem de erro
        return back()->withErrors([
            'email' => 'As credenciais fornecidas estão incorretas teste.',
        ])->onlyInput('email');
    }


    /**
     * Display the login view.
     */
    public function create(): View
    {
        dd('teste');
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        return redirect()->intended(RouteServiceProvider::HOME);
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
       // dd('aqui');
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
