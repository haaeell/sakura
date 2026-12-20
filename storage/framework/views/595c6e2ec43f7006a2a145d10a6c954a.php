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
<link rel="stylesheet" href="/app.css">
<script src="/jquery.js"></script>
<script defer src="/lib/lucide.min.js"></script>
<script defer src="/lib/sweetalert2.all.min.js"></script>
<script defer src="/app.js"></script>
<?php echo $__env->yieldPushContent('head'); ?>
</head>
<body>
<?php if(auth()->guard()->check()): ?>
<?php
$user=auth()->user();
$role=$user->role;
$roles=\App\Http\Controllers\Clinic::ROLES;
$admin=in_array($role,['admin','superadmin']);
$initials=collect(explode(' ',$user->name))->take(2)->map(fn($part)=>mb_substr($part,0,1))->join('');
?>
<?php echo $__env->make('sidebar', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php echo $__env->make('navbar', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php endif; ?>
<main>
<?php if(session('ok')): ?><aside data-toast="success"><?php echo e(session('ok')); ?></aside><?php endif; ?>
<?php if($errors->any()): ?><aside data-toast="error" class="warn"><?php echo e($errors->first()); ?> <?php if($errors->count()>1): ?> (+<?php echo e($errors->count()-1); ?> lainnya) <?php endif; ?></aside><?php endif; ?>
<?php echo $__env->yieldContent('content'); ?>
<footer>Klinik Sakura Indramayu &nbsp; · &nbsp; Demo lokal — Gunakan data fiktif.</footer>
</main>
</body></html>
<?php /**PATH /Users/user/Downloads/sakura/resources/views/layout.blade.php ENDPATH**/ ?>