


<?php
  $menu        = $scMenu   ?? [];
  $activeKey   = $scActive ?? null;

  // Se não vier $scActive, tenta deduzir pelo nome da rota
  if (!$activeKey && request()->route()) {
      $r = request()->route()->getName() ?? '';
      if (str_starts_with($r, 'sc.manut.chamados')) $activeKey = 'manut-chamados';
      if (str_starts_with($r, 'sc.manut.os'))       $activeKey = 'manut-os';
  }

  // Resolver href real por key
  $resolveHref = function(array $it) {
      $key  = $it['key'] ?? '';
      $href = $it['href'] ?? '#';

      switch ($key) {
          case 'manut-chamados':
              return route('sc.manut.chamados.index');
          case 'manut-os':
              return route('sc.manut.os.index');
          default:
              return $href ?: '#';
      }
  };

  // Determinar ativo
  $isActive = function(string $key) use ($activeKey) {
      if ($activeKey && $activeKey === $key) return true;
      if ($key === 'manut-chamados' && request()->routeIs('sc.manut.chamados.*')) return true;
      if ($key === 'manut-os'       && request()->routeIs('sc.manut.os.*'))       return true;
      return false;
  };
?>

<nav class="scn-menu" aria-label="Menu do módulo Supply Chain">
  <div class="menu-header">SUPPLY CHAIN</div>

  <div class="scn-scroll">
    <ul class="menu-groups list-unstyled m-0">
      <?php $__currentLoopData = $menu; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $group): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php
          $groupTitle = $group['title'] ?? 'Seção';
          $items      = $group['items'] ?? [];
        ?>

        <li class="menu-group">
          <div class="menu-title"><?php echo e(strtoupper($groupTitle)); ?></div>

          <ul class="menu-items">
            <?php $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $it): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
              <?php
                $key    = $it['key']   ?? '';
                $label  = $it['label'] ?? 'Item';
                $icon   = $it['fa']    ?? null;
                $badge  = $it['badge'] ?? null;
                $href   = $resolveHref($it);

                $active = $isActive($key);

                // Classes dinâmicas
                $classes = 'menu-link';
                if ($active) $classes .= ' active';
                if (!empty($it['ajax'])) $classes .= ' js-load'; // só ajax quando marcado no array

                $ariaCur = $active ? 'page' : 'false';
              ?>

              <li>
                <a href="<?php echo e($href); ?>"
                   class="<?php echo e($classes); ?>"
                   data-key="<?php echo e($key); ?>"
                   data-title="<?php echo e($label); ?>"
                   data-target="#sc-content"
                   aria-current="<?php echo e($ariaCur); ?>">
                  <?php if($icon): ?>
                    <i class="fa-solid <?php echo e($icon); ?>"></i>
                  <?php endif; ?>
                  <span class="flex-fill"><?php echo e($label); ?></span>

                  <?php if(!is_null($badge)): ?>
                    <span class="ms-auto badge bg-secondary rounded-pill"><?php echo e($badge); ?></span>
                  <?php endif; ?>
                </a>
              </li>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
          </ul>
        </li>
      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </ul>
  </div>
</nav>
<?php /**PATH C:\laragon\www\cuba-laravel\resources\views/supplychain_novo/partials/nav.blade.php ENDPATH**/ ?>