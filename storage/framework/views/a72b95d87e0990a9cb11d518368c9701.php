<header>
<button class="icon" id="toggle" title="Buka atau tutup menu" aria-controls="sidebar"><i data-lucide="panel-left"></i></button>
<div class="heading"><h1><?php echo $__env->yieldContent('title'); ?></h1><small><a href="/">Beranda</a> &nbsp; / &nbsp; <?php echo $__env->yieldContent('title'); ?></small></div>
<button class="icon mobile" id="search-toggle" title="Cari pasien"><i data-lucide="search"></i></button>
<form action="/" class="search global"><input type="hidden" name="view" value="patients"><input type="search" name="q" placeholder="Cari pasien..." aria-label="Pencarian pasien" required><i data-lucide="search"></i><kbd>⌘ K</kbd></form>
<?php if($admin): ?><a class="btn quick" title="Pendaftaran pasien" href="/daftar"><i data-lucide="plus"></i><span>Daftar Pasien</span></a><?php endif; ?>
<button class="icon" id="theme" title="Ubah tema"><i data-lucide="moon"></i><i data-lucide="sun"></i></button>
<?php if(isset($events)&&$admin): ?>
<details id="activity"><summary class="icon" title="Aktivitas terbaru"><i data-lucide="bell"></i><?php if($events->count()): ?><b class="dot"></b><?php endif; ?></summary>
<div class="popup"><strong>Aktivitas terbaru</strong><?php $__empty_1 = true; $__currentLoopData = $events; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $event): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><p><?php echo e($event->action); ?><small><?php echo e($event->created_at); ?></small></p><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><p>Belum ada aktivitas.</p><?php endif; ?></div></details>
<?php endif; ?>
<details><summary title="Profil pengguna"><b class="avatar"><?php echo e($initials); ?></b><i data-lucide="chevron-down"></i></summary>
<div class="popup"><strong><?php echo e($user->name); ?></strong><small><?php echo e($roles[$role]); ?></small><p><?php echo e($user->email); ?></p><form method="post" action="/logout"><?php echo csrf_field(); ?><button class="soft"><i data-lucide="log-out"></i>Keluar</button></form></div></details>
</header>
<?php /**PATH /Users/user/Downloads/sakura/resources/views/navbar.blade.php ENDPATH**/ ?>