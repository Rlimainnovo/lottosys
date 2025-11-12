<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    use AuthenticatesUsers;

    /**
     * Para onde redirecionar após login.
     */
    protected $redirectTo = '/supplychain/index';

    /**
     * Construtor.
     */
    public function __construct()
    {
        $this->middleware('guest')->except('logout');
        $this->middleware('auth')->only('logout');
    }

    /**
     * Sobrescreve o campo de autenticação (login).
     */
    public function username()
    {
        return 'email'; // se quiser usar outro campo (ex: 'login'), mude aqui
    }

    /**
     * Customiza o login para aceitar 'senha' ou 'password'.
     */
    protected function attemptLogin(Request $request)
    {
        $credentials = [
            $this->username() => $request->input($this->username()),
            'password' => $request->input('password', $request->input('senha')),
        ];

        return $this->guard()->attempt(
            $credentials,
            $request->filled('remember')
        );
    }

    /**
     * Resposta em caso de sucesso no login.
     */
    protected function sendLoginResponse(Request $request)
    {
        $request->session()->regenerate();

        $this->clearLoginAttempts($request);

        $redirect = $this->redirectPath();

        if ($request->expectsJson()) {
            return response()->json([
                'ok'       => true,
                'redirect' => $redirect,
            ]);
        }

        return redirect()->intended($redirect);
    }

    /**
     * Resposta em caso de falha no login.
     */
    protected function sendFailedLoginResponse(Request $request)
    {
        if ($request->expectsJson()) {
            return response()->json([
                'ok'      => false,
                'message' => 'E-mail ou senha incorretos.',
            ], 422);
        }

        return redirect()->back()
            ->withInput($request->only($this->username(), 'remember'))
            ->withErrors([
                $this->username() => 'As credenciais fornecidas estão incorretas.',
            ]);
    }

    /**
     * Logout → usa a rota admin.logout.
     */
    public function logout(Request $request)
    {
        Auth::guard()->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            return response()->json([
                'ok'       => true,
                'redirect' => route('login'),
            ]);
        }

        return redirect()->route('login');
    }
}
