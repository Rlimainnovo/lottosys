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
                                src="{{ asset('assets/images/logo/logo.png') }}" alt="looginpage"><img class="img-fluid for-dark"
                                src="{{ asset('assets/images/logo/logo_dark.png') }}" alt="looginpage"></a>
                    </div>
                        <form class="theme-form" method="POST" action="{{ route('login') }}">
                            @csrf
                            <div class="mb-3 m-form__group">
                                <div class="input-group">
                                    <span class="input-group-text bg-light-primary">
                                        <i class="icofont icofont-users txt-primary" style="font-size: 20px;"></i></span>
                                    <input class="form-control" id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" autofocus placeholder="Usuário/Email">
                                    @error('email')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                    @enderror
                                </div>
                            </div>

                            <div class="mb-3 m-form__group">
                                <div class="input-group">
                                    <span class="input-group-text bg-light-primary">
                                        <i class="icofont icofont-lock txt-primary" style="font-size: 20px;"></i>
                                        <!--<i class="icofont icofont-pencil-alt-5 txt-primary"></i>--></span>
                                    <input id="password" type="password" class="form-control @error('password') is-invalid @enderror" type="password" name="password" placeholder="Senha" required autocomplete="current-password">
                                    @error('password')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                    @enderror
                                    <div class="show-hide"><span class="show"> </span></div>
                                </div>
                            </div>



                            <div class="form-group mb-3">
                                <div class="form-check">

                                </div>
                                <a class="link" href="">Esqueceu sua Senha?</a>
                                <div class="text-end">
                                    <button class="btn btn-primary btn-block w-100 mt-3" type="submit">Entrar</button>
                                </div>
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
@endsection