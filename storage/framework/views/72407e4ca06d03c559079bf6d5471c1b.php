<?php
$groups=[];
if($user->can('dashboard.view'))$groups['Menu Utama'][]=['Dashboard','layout-dashboard','/'];
if($user->can('registrations.view')&&$user->can('patients.view'))$groups['Menu Utama'][]=['Pendaftaran','clipboard-plus','/daftar'];
if($user->can('patients.view'))$groups['Menu Utama'][]=['Data Pasien','users-round','/?view=patients'];
if ($user->can('dashboard.view')&&$user->can('patients.view')){
    foreach(['perawat'=>'heart-pulse','lab'=>'flask-conical','radiologi'=>'scan-line','farmasi'=>'pill'] as $key=>$icon){
        if($user->can(\App\Support\Access::UNITS[$key].'.view'))$groups['Pemeriksaan'][]=[$roles[$key],$icon,'/?unit='.$key];
    }
    if($user->can('doctor.view')&&$user->can('doctor.monitoring'))$groups['Pemeriksaan'][]=['Monitoring Dokter','stethoscope','/?view=doctor'];
}
if($user->can('laboratory.view'))$groups['Pemeriksaan'][]=['Scan Lab','scan-line','/scan-lab'];
if($user->can('reports.view'))$groups['Manajemen'][]=['Laporan','chart-no-axes-combined','/laporan'];
foreach(['users'=>['Pengguna','users','/users'],'roles'=>['Role & Permission','shield-check','/roles'],'activity-logs'=>['Log Aktivitas','scroll-text','/activity']] as $key=>$link){
    if($user->can($key.'.view'))$groups['Manajemen Akses'][]=$link;
}
foreach(['inst'=>'building-2','doctor'=>'user-round-check','rad'=>'scan-line','test'=>'microscope','package'=>'package'] as $key=>$icon){
    if($user->can(\App\Support\Access::MASTERS[$key].'.view'))$groups['Master Data'][]=[$key==='package'?'Paket Pemeriksaan':\App\Http\Controllers\Clinic::KINDS[$key],$icon,'/master?kind='.$key];
}
$current=match(request()->path()){
    '/'=>request('unit')?'/?unit='.request('unit'):(request('view')?'/?view='.request('view'):'/'),
    'master'=>request('users')?'/master?users=1':'/master?kind='.request('kind','test'),
    default=>'/'.request()->path()
};
?>
<div id="shade"></div>
<nav id="sidebar" aria-label="Navigasi utama">
<?php if (isset($component)) { $__componentOriginal6328f0deb07a8bef5ad2cd5691beb925 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal6328f0deb07a8bef5ad2cd5691beb925 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.brand','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('brand'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal6328f0deb07a8bef5ad2cd5691beb925)): ?>
<?php $attributes = $__attributesOriginal6328f0deb07a8bef5ad2cd5691beb925; ?>
<?php unset($__attributesOriginal6328f0deb07a8bef5ad2cd5691beb925); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal6328f0deb07a8bef5ad2cd5691beb925)): ?>
<?php $component = $__componentOriginal6328f0deb07a8bef5ad2cd5691beb925; ?>
<?php unset($__componentOriginal6328f0deb07a8bef5ad2cd5691beb925); ?>
<?php endif; ?>
<div class="menus">
<?php $__currentLoopData = $groups; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $group=>$links): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
<button class="group" aria-expanded="true"><?php echo e($group); ?><i data-lucide="chevron-down"></i></button>
<div class="menu">
<?php $__currentLoopData = $links; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$text,$icon,$href]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
<a href="<?php echo e($href); ?>" title="<?php echo e($text); ?>" <?php if($current===$href): ?> aria-current="page" <?php endif; ?>><i data-lucide="<?php echo e($icon); ?>"></i><span><?php echo e($text); ?></span></a>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>
<div class="account">
<b class="avatar"><?php echo e($initials); ?></b>
<div><?php echo e($user->name); ?><small><?php echo e($roleLabel); ?></small></div>
<form action="/logout" method="post"><?php echo csrf_field(); ?><button class="icon exit" title="Keluar"><i data-lucide="log-out"></i></button></form>
</div>
</nav>
<?php /**PATH /Users/user/Downloads/sakura/resources/views/sidebar.blade.php ENDPATH**/ ?>