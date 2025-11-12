<?php $__env->startSection('title', 'Login'); ?>

<?php $__env->startSection('css'); ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('main_content'); ?>
<div class="container-fluid p-0">
  <div class="row m-0">
    <div class="col-12 p-0">
      <div class="login-card login-dark">
        <div>
          <div class="login-main">

            <div class="mb-3 text-center">
              <a class="logo" href="#">
                <img class="img-fluid for-light" src="<?php echo e(asset('assets/images/logo/logo.png')); ?>" alt="logo">
                <img class="img-fluid for-dark"  src="<?php echo e(asset('assets/images/logo/logo_dark.png')); ?>" alt="logo">
              </a>
            </div>

            
            <?php if(session('status')): ?>
              <div class="alert alert-success py-2 small mb-3"><?php echo e(session('status')); ?></div>
            <?php endif; ?>
            <?php if($errors->any()): ?>
              <div class="alert alert-danger py-2 small mb-3">
                Verifique suas credenciais e tente novamente.
              </div>
            <?php endif; ?>

            <form class="theme-form" method="POST" action="<?php echo e(route('login')); ?>" novalidate>
              <?php echo csrf_field(); ?>

              
              <div class="mb-3 m-form__group">
                <label for="login" class="form-label">E-mail ou usuário</label>
                <div class="input-group">
                  <span class="input-group-text bg-light-primary" style="background-color:#0094b51c!important;">
                    <i class="icofont icofont-users txt-primary" style="font-size:20px;"></i>
                  </span>
                  <input id="login" type="text"
                         class="form-control <?php $__errorArgs = ['email'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
                         name="email"
                         value="<?php echo e(old('email')); ?>"
                         required
                         autocomplete="username"
                         autofocus
                         placeholder="seu e-mail ou usuário">
                  <?php $__errorArgs = ['email'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                    <div class="invalid-feedback"><?php echo e($message); ?></div>
                  <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
              </div>

              
              <div class="mb-3 m-form__group">
                <label for="password" class="form-label">Senha</label>
                <div class="input-group">
                  <span class="input-group-text bg-light-primary" style="background-color:#0094b51c!important;">
                    <i class="icofont icofont-lock txt-primary" style="font-size:20px;"></i>
                  </span>
                  <input id="password" type="password"
                         class="form-control <?php $__errorArgs = ['password'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> is-invalid <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
                         name="password"
                         required
                         autocomplete="current-password"
                         placeholder="••••••••">
                  <?php $__errorArgs = ['password'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                    <div class="invalid-feedback"><?php echo e($message); ?></div>
                  <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                  <div class="show-hide"><span class="show"></span></div>
                </div>
              </div>

              
              <div class="d-flex justify-content-between align-items-center mb-2">
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" name="remember" id="remember" <?php echo e(old('remember') ? 'checked' : ''); ?>>
                  <label class="form-check-label" for="remember">Manter conectado</label>
                </div>
                <?php if(Route::has('password.request')): ?>
                  <a class="link" href="<?php echo e(route('password.request')); ?>">Esqueceu a senha?</a>
                <?php endif; ?>
              </div>

              
              <?php if(session('show_captcha')): ?>
                <div class="mb-3">
                  <?php echo NoCaptcha::display(); ?>

                  <?php $__errorArgs = ['g-recaptcha-response'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                    <div class="invalid-feedback d-block"><?php echo e($message); ?></div>
                  <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
              <?php endif; ?>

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
<?php $__env->stopSection(); ?>

<?php $__env->startSection('scripts'); ?>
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


<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.authentication.master', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\cuba-laravel\resources\views/auth/login.blade.php ENDPATH**/ ?>