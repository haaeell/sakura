<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo $__env->yieldContent('title'); ?> · Klinik Sakura</title>
<link rel="icon" href="/sakura.svg">
<script>
document.documentElement.classList.toggle('dark',localStorage.theme==='dark');
document.documentElement.classList.toggle('mini',localStorage.mini==='true');
</script>
<?php if(auth()->check() && !request()->is('login','password') && !request()->boolean('print')): ?>
<meta name="access-stamp" content="<?php echo e(auth()->user()->accessStamp()); ?>">
<?php endif; ?>
<meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
<link rel="stylesheet" href="/lib/tom-select.min.css">
<link rel="stylesheet" href="/app.css">
<script src="/jquery.js"></script>
<script defer src="/lib/lucide.min.js"></script>
<script defer src="/lib/sweetalert2.all.min.js"></script>
<script defer src="/app.js"></script>
<?php echo $__env->yieldPushContent('head'); ?>
<link rel="stylesheet" href="/forms.css">
<script defer src="/lib/tom-select.complete.min.js"></script>
<script defer src="/forms.js"></script>
</head>
<body class="<?php echo $__env->yieldContent('bodyClass'); ?>">
<?php if(auth()->guard()->check()): ?>
<?php
$user=auth()->user();
$roleLabel=$user->roleLabel();
$roles=\App\Http\Controllers\Clinic::ROLES;
$landing=\App\Support\Access::landing($user);
$initials=collect(explode(' ',$user->name))->take(2)->map(fn($part)=>mb_substr($part,0,1))->join('');
?>
<?php echo $__env->make('sidebar', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php echo $__env->make('navbar', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php endif; ?>
<main class="<?php echo $__env->yieldContent('mainClass'); ?>">
<?php if (! (trim($__env->yieldContent('hideAlerts')))): ?>
<?php if(session('ok')): ?><aside data-toast="success"><?php echo e(session('ok')); ?></aside><?php endif; ?>
<?php if($errors->any()): ?><aside data-toast="error" class="warn"><?php echo e($errors->first()); ?> <?php if($errors->count()>1): ?> (+<?php echo e($errors->count()-1); ?> lainnya) <?php endif; ?></aside><?php endif; ?>
<?php endif; ?>
<?php echo $__env->yieldContent('content'); ?>
<?php if (! empty(trim($__env->yieldContent('footer')))): ?>
<?php echo $__env->yieldContent('footer'); ?>
<?php else: ?>
<footer>Klinik Sakura Indramayu &nbsp; · &nbsp; Demo lokal — Gunakan data fiktif.</footer>
<?php endif; ?>
</main>
</body></html>
<?php /**PATH /Users/user/Downloads/sakura/resources/views/layout.blade.php ENDPATH**/ ?>