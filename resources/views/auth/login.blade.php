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

            <div class="mb-3 text-center">
              <a class="logo" href="#">
                <img class="img-fluid for-light" src="{{ asset('assets/images/logo/logo.png') }}" alt="logo">
                <img class="img-fluid for-dark"  src="{{ asset('assets/images/logo/logo_dark.png') }}" alt="logo">
              </a>
            </div>

            {{-- Mensagens globais --}}
            @if (session('status'))
              <div class="alert alert-success py-2 small mb-3">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
              <div class="alert alert-danger py-2 small mb-3">
                Verifique suas credenciais e tente novamente.
              </div>
            @endif

            <form class="theme-form" method="POST" action="{{ route('login') }}" novalidate>
              @csrf

              {{-- Login: e-mail ou usuário (Fortify espera name="email") --}}
              <div class="mb-3 m-form__group">
                <label for="login" class="form-label">E-mail ou usuário</label>
                <div class="input-group">
                  <span class="input-group-text bg-light-primary" style="background-color:#0094b51c!important;">
                    <i class="icofont icofont-users txt-primary" style="font-size:20px;"></i>
                  </span>
                  <input id="login" type="text"
                         class="form-control @error('email') is-invalid @enderror"
                         name="email"
                         value="{{ old('email') }}"
                         required
                         autocomplete="username"
                         autofocus
                         placeholder="seu e-mail ou usuário">
                  @error('email')
                    <div class="invalid-feedback">{{ $message }}</div>
                  @enderror
                </div>
              </div>

              {{-- Senha --}}
              <div class="mb-3 m-form__group">
                <label for="password" class="form-label">Senha</label>
                <div class="input-group">
                  <span class="input-group-text bg-light-primary" style="background-color:#0094b51c!important;">
                    <i class="icofont icofont-lock txt-primary" style="font-size:20px;"></i>
                  </span>
                  <input id="password" type="password"
                         class="form-control @error('password') is-invalid @enderror"
                         name="password"
                         required
                         autocomplete="current-password"
                         placeholder="••••••••">
                  @error('password')
                    <div class="invalid-feedback">{{ $message }}</div>
                  @enderror
                  <div class="show-hide"><span class="show"></span></div>
                </div>
              </div>

              {{-- Lembrar-me + Esqueci a senha --}}
              <div class="d-flex justify-content-between align-items-center mb-2">
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
                  <label class="form-check-label" for="remember">Manter conectado</label>
                </div>
                @if (Route::has('password.request'))
                  <a class="link" href="{{ route('password.request') }}">Esqueceu a senha?</a>
                @endif
              </div>

              {{-- Captcha progressivo (opcional) --}}
              @if(session('show_captcha'))
                <div class="mb-3">
                  {!! NoCaptcha::display() !!}
                  @error('g-recaptcha-response')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                  @enderror
                </div>
              @endif

              <div class="text-end">
                <button id="btn_login" class="btn btn-primary btn-block w-100 mt-3 spinner-btn" type="submit">
                  Entrar
                </button>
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
  // Botão com spinner
  $('.btn.spinner-btn').on('click', function (e) {
    // Se houver campos inválidos nativos, deixa o browser validar
    if (this.form && !this.form.checkValidity()) return;
    e.preventDefault();
    const $btn = $(this);
    $btn.prop('disabled', true)
        .append('<span class="spinner-border spinner-border-sm ms-2 spinner_loader" role="status" aria-hidden="true"></span>');
    $btn.closest('form')[0].submit();
  });
</script>
{{-- Se usar NoCaptcha, inclua o script --}}
{{-- {!! NoCaptcha::renderJs('pt-BR') !!} --}}
@endsection
