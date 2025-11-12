<!DOCTYPE html>
<html lang="pt-BR" <?php if(Route::currentRouteName() == 'admin.rtl_layout'): ?> dir="rtl" <?php endif; ?>>

<head>
    
    <?php echo $__env->make('layouts.simple.head', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    
    <?php echo $__env->make('layouts.simple.css', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    
    <?php echo $__env->yieldPushContent('vendor_css'); ?>
    <?php echo $__env->yieldPushContent('styles'); ?> 
    <?php echo $__env->yieldPushContent('page_css'); ?> 
</head>

<?php
    $route = Route::currentRouteName();
    $bodyClass = match ($route) {
        'admin.box_layout' => 'box-layout',
        'admin.rtl_layout' => 'rtl',
        'admin.dark_layout' => 'dark-only',
        default => '',
    };
    $onload = $route === 'admin.default_dashboard' ? 'startTime()' : null;
?>

<body class="<?php echo e($bodyClass); ?>" <?php if($onload): ?> onload="<?php echo e($onload); ?>" <?php endif; ?>>
    <!-- loader starts-->
    <div class="loader-wrapper">
        <div class="loader-index"><span></span></div>
        <svg>
            <defs></defs>
            <filter id="goo">
                <feGaussianBlur in="SourceGraphic" stdDeviation="11" result="blur"></feGaussianBlur>
                <feColorMatrix in="blur" values="1 0 0 0 0  0 1 0 0 0  0 0 1 0 0  0 0 0 19 -9" result="goo">
                </feColorMatrix>
            </filter>
        </svg>
    </div>
    <!-- loader ends-->

    <!-- tap on top starts-->
    <div class="tap-top"><i data-feather="chevrons-up"></i></div>
    <!-- tap on top ends-->

    <!-- page-wrapper Start-->
    <div class="page-wrapper compact-wrapper" id="pageWrapper">
        <?php echo $__env->make('layouts.simple.header', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

        <!-- Page Body Start-->
        <div class="page-body-wrapper">
            <?php echo $__env->make('layouts.simple.sidebar', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

            <div class="page-body">
                <?php echo $__env->yieldContent('main_content'); ?>
            </div>

            <?php echo $__env->make('layouts.simple.footer', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        </div>
    </div>

    
    <?php echo $__env->make('layouts.simple.scripts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    
    <?php echo $__env->yieldPushContent('vendor_js'); ?>
    <?php echo $__env->yieldPushContent('page_js'); ?>

    
    <?php echo $__env->yieldPushContent('scripts'); ?>

    <?php echo $__env->make('admin.inc.alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</body>

</html>
<?php /**PATH C:\laragon\www\cuba-laravel\resources\views/layouts/simple/master.blade.php ENDPATH**/ ?>