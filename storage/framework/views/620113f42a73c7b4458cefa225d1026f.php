
<?php $__env->startSection('title','Autenticação de 2 Fatores'); ?>

<?php $__env->startSection('main_content'); ?>
<div class="container-fluid p-0">
  <div class="row m-0"><div class="col-12 p-0">
    <div class="login-card login-dark"><div><div class="login-main">

      <h5 class="mb-3">Digite seu código de 2FA</h5>
      <?php if($errors->any()): ?>
        <div class="alert alert-danger small">Código inválido. Tente novamente.</div>
      <?php endif; ?>

      <form method="POST" action="<?php echo e(route('two-factor.login')); ?>" class="theme-form">
        <?php echo csrf_field(); ?>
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
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.authentication.master', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\cuba-laravel\resources\views/auth/two-factor-challenge.blade.php ENDPATH**/ ?>