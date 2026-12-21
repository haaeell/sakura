<?php $__env->startSection('title','Masuk'); ?>
<?php $__env->startSection('bodyClass','page-login'); ?>
<?php $__env->startSection('mainClass','login-shell'); ?>
<?php $__env->startSection('hideAlerts','1'); ?>
<?php $__env->startPush('head'); ?>
<link rel="stylesheet" href="/login.css">
<?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
<?php
$petal = '<svg viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"><g fill="currentColor"><path d="M50 40 C42 35 38 25 42 17 C45 12 48 10 50 14 C52 10 55 12 58 17 C62 25 58 35 50 40 Z"/><path d="M62 48 C62 39 70 32 79 32 C84 32 88 34 86 38 C90 39 90 43 87 48 C83 55 73 58 62 48 Z"/><path d="M57 62 C66 60 75 64 77 73 C78 78 77 82 73 81 C72 85 68 86 63 84 C55 81 50 72 57 62 Z"/><path d="M43 62 C50 72 45 81 37 84 C32 86 28 85 27 81 C23 82 22 78 23 73 C25 64 34 60 43 62 Z"/><path d="M38 48 C27 58 17 55 13 48 C10 43 10 39 14 38 C12 34 16 32 21 32 C30 32 38 39 38 48 Z"/></g><circle cx="50" cy="51" r="5.2" fill="#FFFFFF"/></svg>';
?>
<div class="sakura tl" data-parallax="0.012"><?php echo $petal; ?></div>
<div class="sakura tl2" data-parallax="0.02"><?php echo $petal; ?></div>
<div class="sakura tl3" data-parallax="0.028"><?php echo $petal; ?></div>
<div class="sakura br" data-parallax="0.012"><?php echo $petal; ?></div>
<div class="sakura br2" data-parallax="0.02"><?php echo $petal; ?></div>
<div class="sakura br3" data-parallax="0.028"><?php echo $petal; ?></div>

<div class="login-wrap">
    <div class="login-card <?php echo e($errors->any() ? 'has-error' : ''); ?>">
        <section class="login-side brand-side" aria-label="Identitas klinik">
            <img src="/sakura.svg" alt="Logo Sakura Klinik & Laboratorium" class="brand-mark">
            <p class="brand-name">Sakura</p>
            <p class="brand-sub">Klinik &amp; Laboratorium</p>
            <p class="brand-loc"><i data-lucide="map-pin" aria-hidden="true"></i><span>Indramayu, Jawa Barat</span></p>
        </section>

        <section class="login-side form-side" aria-labelledby="login-title">
            <h1 id="login-title">Masuk ke portal petugas</h1>
            <p class="form-lead">Gunakan akun yang diberikan klinik.</p>

            <?php if($errors->any()): ?>
                <div class="login-alert" role="alert"><?php echo e($errors->first()); ?></div>
            <?php endif; ?>

            <form method="post" action="/login" class="login-form" id="login-form">
                <?php echo csrf_field(); ?>
                <div class="field">
                    <label class="field-label" for="email">Email atau username</label>
                    <div class="input-wrap">
                        <span class="icon-left" aria-hidden="true"><i data-lucide="mail"></i></span>
                        <input id="email" name="email" type="text" value="<?php echo e(old('email')); ?>" placeholder="nama@sakura.test atau username" autocomplete="username" required autofocus>
                    </div>
                </div>

                <div class="field">
                    <label class="field-label" for="password">Kata sandi</label>
                    <div class="input-wrap has-toggle">
                        <span class="icon-left" aria-hidden="true"><i data-lucide="lock"></i></span>
                        <input id="password" name="password" type="password" autocomplete="current-password" required>
                        <span class="icon-right">
                            <button type="button" class="toggle-pass" data-toggle-password aria-label="Tampilkan kata sandi" aria-pressed="false">
                                <i data-lucide="eye" aria-hidden="true"></i>
                            </button>
                        </span>
                    </div>
                    <p class="caps-hint" id="caps-hint" aria-live="polite"><i data-lucide="keyboard" aria-hidden="true"></i><span>Caps Lock aktif</span></p>
                </div>

                <button type="submit" class="btn-login" data-login-submit>
                    <span class="btn-icon" aria-hidden="true"><i data-lucide="log-in"></i></span>
                    <span class="btn-label">Masuk</span>
                    <span class="btn-spinner" aria-hidden="true"></span>
                </button>
            </form>

            <p class="login-help"><i data-lucide="circle-help" aria-hidden="true"></i><span>Lupa kata sandi? Hubungi admin.</span></p>
        </section>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('footer'); ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /Users/user/Downloads/sakura/resources/views/login.blade.php ENDPATH**/ ?>