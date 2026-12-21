<?php $__env->startSection('title','Detail Pasien'); ?>
<?php $__env->startPush('head'); ?>
<link rel="stylesheet" href="/visit.css">
<script defer src="/lab.js"></script>
<script defer src="/visit.js"></script>
<?php $__env->stopPush(); ?>
<?php $__env->startSection('content'); ?>
<?php
$viewer=auth()->user();
$monitor=!$printing && !$tasks->contains(fn($task)=>\App\Support\Access::writable($task));
$icons=['perawat'=>'heart-pulse','lab'=>'flask-conical','radiologi'=>'scan-line','farmasi'=>'pill'];
$tasks=$tasks->sortBy(fn($task)=>array_search($task->unit,array_keys($icons)));
$birth=\Carbon\Carbon::parse($p->birth)->locale('id');
$initials=collect(explode(' ',trim($p->name)))->take(2)->map(fn($word)=>mb_substr($word,0,1))->join('');
$meta=[
    ['hash','No. pendaftaran',\App\Http\Controllers\Clinic::code($v)],
    ['calendar-days','Tanggal kunjungan',\Carbon\Carbon::parse($v->created_at)->locale('id')->translatedFormat('j M Y · H:i').' WIB'],
    ['building-2','Instansi',$order['inst']],
    ['package','Paket',$order['package']],
    ['stethoscope','Dokter pengirim',$order['doctor']],
    ['wallet','Biaya',$viewer->can('registrations.view')?'Rp '.number_format($order['price'],0,',','.'):'']
];
?>
<div id="visit" data-monitor="<?php echo e($monitor?1:0); ?>">
<div class="row visit-tools">
<a href="<?php echo e(\App\Support\Access::landing($viewer)); ?>"><i data-lucide="arrow-left"></i>Kembali ke kunjungan</a>
<div class="line">
<?php if($history->count()): ?>
<details class="history">
<summary class="outline"><i data-lucide="history"></i>Riwayat (<?php echo e($history->count()); ?>)<i data-lucide="chevron-down"></i></summary>
<div class="popup">
<strong>Kunjungan lain</strong>
<?php $__currentLoopData = $history; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $h): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
<a href="/kunjungan/<?php echo e($h->id); ?>"><?php echo e(date('d/m/Y · H:i',strtotime($h->created_at))); ?> · <?php echo e($h->type); ?><small><?php echo e(\App\Http\Controllers\Clinic::code($h)); ?></small></a>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>
</details>
<?php endif; ?>
<?php if($canPrint): ?><a class="btn" href="?print=1" target="_blank" title="Cetak hasil yang diizinkan"><i data-lucide="printer"></i>Cetak / PDF</a><?php endif; ?>
</div>
</div>
<section class="patient-head">
<b class="avatar"><?php echo e($initials); ?></b>
<div class="person">
<div class="line"><h2><?php echo e($p->name); ?></h2><b class="kind"><?php echo e($v->type); ?></b></div>
<div class="demographics">
<b>RM<?php echo e(sprintf('%05d',$p->id)); ?></b>
<div><?php echo e($p->sex==='L'?'Laki-laki':'Perempuan'); ?></div>
<div><?php echo e($birth->translatedFormat('j M Y')); ?> (<?php echo e((int)$birth->diffInYears($v->created_at)); ?> tahun)</div>
</div>
</div>
<div class="completion" id="completion">
<?php $finished=$tasks->where('status','Selesai')->count(); ?>
<strong><?php echo e($finished); ?> dari <?php echo e($tasks->count()); ?> pemeriksaan selesai</strong>
<div class="meter"><div style="width:<?php echo e($finished/$tasks->count()*100); ?>%"></div></div>
</div>
</section>
<section class="metadata">
<?php $__currentLoopData = $meta; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$icon,$label,$value]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
<?php if(filled($value)): ?>
<div><small><i data-lucide="<?php echo e($icon); ?>"></i><?php echo e($label); ?></small><strong><?php echo e($value); ?></strong></div>
<?php endif; ?>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</section>
<?php if($tasks->count()>1): ?>
<div id="division-tabs" role="group" aria-label="Tampilkan hasil divisi">
<button type="button" data-panel="all" aria-pressed="true"><i data-lucide="layers"></i>Semua</button>
<?php $__currentLoopData = $tasks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
<button type="button" data-panel="task<?php echo e($t->id); ?>" aria-controls="task<?php echo e($t->id); ?>" aria-pressed="false">
<i data-lucide="<?php echo e($icons[$t->unit]); ?>"></i><?php echo e(\App\Http\Controllers\Clinic::ROLES[$t->unit]); ?>

<b class="state <?php echo e($t->status); ?>" title="<?php echo e($t->status); ?>" aria-label="<?php echo e($t->status); ?>"></b>
</button>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>
<?php endif; ?>
<div id="results">
<div id="provisional">
<?php if(!$tasks->every('status','Selesai')): ?>
<aside class="warn"><i data-lucide="info"></i>Pemeriksaan belum lengkap. Hasil sementara masih bisa berubah.</aside>
<?php endif; ?>
</div>
<?php $__currentLoopData = $tasks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
<?php
$module=\App\Support\Access::UNITS[$t->unit];
$own=!$printing&&($t->status==='Selesai'?$viewer->can($module.'.revise'):\App\Support\Access::writable($t));
$editable=$own&&$t->status!=='Selesai';
?>
<section id="task<?php echo e($t->id); ?>" class="exam <?php echo e($t->unit); ?>" data-version="<?php echo e($t->version); ?>">
<div class="exam-heading">
<b><i data-lucide="<?php echo e($icons[$t->unit]); ?>"></i></b>
<div><h2><?php echo e(\App\Http\Controllers\Clinic::ROLES[$t->unit]); ?></h2>
<?php if($t->writer): ?><small><?php echo e($t->writer); ?> · <?php echo e(date('d/m/Y H:i',strtotime($t->updated_at))); ?> WIB · Versi <?php echo e($t->version); ?></small><?php endif; ?>
</div>
<?php if (isset($component)) { $__componentOriginal2ddbc40e602c342e508ac696e52f8719 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal2ddbc40e602c342e508ac696e52f8719 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.badge','data' => ['status' => $t->status]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('badge'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['status' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($t->status)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal2ddbc40e602c342e508ac696e52f8719)): ?>
<?php $attributes = $__attributesOriginal2ddbc40e602c342e508ac696e52f8719; ?>
<?php unset($__attributesOriginal2ddbc40e602c342e508ac696e52f8719); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal2ddbc40e602c342e508ac696e52f8719)): ?>
<?php $component = $__componentOriginal2ddbc40e602c342e508ac696e52f8719; ?>
<?php unset($__componentOriginal2ddbc40e602c342e508ac696e52f8719); ?>
<?php endif; ?>
</div>
<?php echo $__env->make('visit.form', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</section>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>
</div>
<?php echo $__env->make('print-mode', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /Users/user/Downloads/sakura/resources/views/visit.blade.php ENDPATH**/ ?>