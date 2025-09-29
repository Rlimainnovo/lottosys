@extends('layouts.authentication.master')

@section('title', 'Login')

@section('css')
@endsection

@section('main_content')
    <div class="container-fluid p-0">
        <div class="row m-0">
            <div class="col-12 p-0">
                <div class="login-card login-dark">
                    <div>

                        <div class="login-main">

                            <div>
                                <a class="logo" href=""><img class="img-fluid for-light"
                                        src="{{ asset('assets/images/logo/logo.png') }}" alt="looginpage"><img
                                        class="img-fluid for-dark" src="{{ asset('assets/images/logo/logo_dark.png') }}"
                                        alt="looginpage"></a>
                            </div>
                            <form class="theme-form" method="POST" action="{{ route('login.store') }}">
                                @csrf

                                <div class="mb-3 m-form__group">
                                    <div class="input-group">
                                        <span class="input-group-text bg-light-primary"
                                            style="background-color:#0094b51c!important;">
                                            <i class="icofont icofont-users txt-primary" style="font-size:20px;"></i>
                                        </span>
                                        <input id="email" type="email"
                                            class="form-control @error('email') is-invalid @enderror" name="email"
                                            required autocomplete="email" autofocus placeholder="seu@email.com">
                                        @error('email')
                                            <span class="invalid-feedback"
                                                role="alert"><strong>{{ $message }}</strong></span>
                                        @enderror
                                    </div>
                                </div>

                                <div class="mb-3 m-form__group">
                                    <div class="input-group">
                                        <span class="input-group-text bg-light-primary"
                                            style="background-color:#0094b51c!important;">
                                            <i class="icofont icofont-lock txt-primary" style="font-size:20px;"></i>
                                        </span>
                                        <input id="password" type="password"
                                            class="form-control @error('password') is-invalid @enderror" name="password"
                                            required autocomplete="current-password" placeholder="********">
                                        @error('password')
                                            <span class="invalid-feedback"
                                                role="alert"><strong>{{ $message }}</strong></span>
                                        @enderror
                                        <div class="show-hide"><span class="show"></span></div>
                                    </div>
                                </div>

                                <div class="text-end">
                                    <button id="btn_login" class="btn btn-primary w-100 mt-3" type="submit">Entrar
                                        1</button>
                                </div>
                            </form>

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        (function() {
            const form = document.querySelector('form.theme-form');
            const btn = document.getElementById('btn_login');

            if (!form || !btn) return;

            form.addEventListener('submit', function() {
                // desabilita o botão e mostra spinner
                btn.disabled = true;
                btn.insertAdjacentHTML('beforeend',
                    ' <span class="spinner-border spinner-border-sm ms-2" role="status" aria-hidden="true"></span>'
                );
            });
        })();
    </script>
@endsection
