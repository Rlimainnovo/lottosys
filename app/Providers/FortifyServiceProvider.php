<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        /**
         * Se 'views' => true em config/fortify.php, informe as blades:
         * Ajuste os caminhos se usar outros nomes.
         */
        Fortify::loginView(fn() => view('auth.login'));
        Fortify::twoFactorChallengeView(fn() => view('auth.two-factor-challenge'));
        Fortify::requestPasswordResetLinkView(fn() => view('auth.forgot-password'));
        Fortify::resetPasswordView(fn($request) => view('auth.reset-password', ['request' => $request]));
        Fortify::confirmPasswordView(fn() => view('auth.confirm-password'));

        /**
         * Autenticar por e-mail OU username usando um único campo name="email".
         * - Normaliza input (trim/lower)
         * - Bloqueia usuário soft-deleted
         * - Bloqueia usuário inativo (status != 1)
         * - (Opcional) valida captcha quando habilitado
         */
        Fortify::authenticateUsing(function (Request $request) {
            $loginRaw = (string) $request->input('email');
            $login    = Str::lower(trim($loginRaw));

            // (Opcional) Captcha progressivo — requer pacote anhskohbo/no-captcha
            if (session('show_captcha')) {
                try {
                    $validator = app('validator')->make($request->all(), [
                        'g-recaptcha-response' => 'required|captcha',
                    ]);
                    if ($validator->fails()) {
                        return null; // falha no captcha => falha de login
                    }
                } catch (\Throwable $e) {
                    // Se o pacote não estiver instalado, ignore sem quebrar o login
                }
            }

            // Se parece e-mail, busca por e-mail; senão tenta username e e-mail
            $query = \App\Models\User::query();
            if (filter_var($login, FILTER_VALIDATE_EMAIL)) {
                $query->where('email', $login);
            } else {
                $query->where('username', $login)->orWhere('email', $login);
            }

            $user = $query->first();

            // Regras extras: soft-deleted ou inativo não logam
            if (! $user) return null;
            if (method_exists($user, 'trashed') && $user->trashed()) return null;
            if (isset($user->status) && (int) $user->status !== 1) return null;

            // Senha confere?
            return Hash::check($request->password, $user->password)
                ? tap($user, function ($u) use ($request) {
                    if (Hash::needsRehash($u->password)) {
                        $u->forceFill(['password' => Hash::make($request->password)])->save();
                    }
                })
                : null;
        });

        /**
         * Rate limiters
         * - login: 5/min por combinação login + IP
         * - two-factor: 10/min por user + IP (evita brute force no TOTP)
         */
        RateLimiter::for('login', function (Request $request) {
            $key = Str::lower((string) $request->input('email')) . '|' . $request->ip();
            return Limit::perMinute(5)->by($key);
        });

        RateLimiter::for('two-factor', function (Request $request) {
            $uid = optional($request->user())->getKey() ?? 'guest';
            return Limit::perMinute(10)->by($uid . '|' . $request->ip());
        });
    }
}
