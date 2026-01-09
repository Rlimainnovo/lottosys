@extends('layouts.authentication.master')
@section('title','Autenticação de 2 Fatores')

@section('main_content')
<div class="container-fluid p-0">
  <div class="row m-0"><div class="col-12 p-0">
    <div class="login-card login-dark"><div><div class="login-main">

      <h5 class="mb-3">Digite seu código de 2FA</h5>
      @if ($errors->any())
        <div class="alert alert-danger small">Código inválido. Tente novamente.</div>
      @endif

      <form method="POST" action="{{ route('two-factor.login') }}" class="theme-form">
        @csrf
        <div class="mb-3">
          <label class="form-label">Código do app autenticador</label>
          <div class="input-group">
            <span class="input-group-text bg-light-primary"><i class="icofont icofont-shield"></i></span>
            <input type="text" name="code" inputmode="numeric" autocomplete="one-time-code"
                   class="form-control" placeholder="000000">
          </div>
        </div>

        <div class="text-center text-muted my-2">ou</div>

        <div class="mb-3">
          <label class="form-label">Código de recuperação</label>
          <div class="input-group">
            <span class="input-group-text bg-light-primary"><i class="icofont icofont-key"></i></span>
            <input type="text" name="recovery_code" class="form-control" placeholder="ex: word-word-...">
          </div>
        </div>

        <button class="btn btn-primary w-100 spinner-btn" type="submit">Confirmar</button>
      </form>

    </div></div></div>
  </div></div>
</div>
@endsection
