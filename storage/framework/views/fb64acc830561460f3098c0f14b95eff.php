<?php $__env->startSection('title','Laporan'); ?>
<?php $__env->startPush('head'); ?>
<link rel="stylesheet" href="/dashboard.css">
<link rel="stylesheet" href="/report.css">
<?php $__env->stopPush(); ?>
<?php $__env->startSection('content'); ?>
<?php
$start=\Carbon\Carbon::parse($from);
$end=\Carbon\Carbon::parse($to);
$total=$daily->sum('total');
$done=$daily->sum('selesai');
$peak=max(1,$daily->max('total'));
?>
<div class="row">
<div><h2>Laporan Kunjungan</h2>
<small>Klinik Sakura Indramayu · <?php echo e($start->locale('id')->translatedFormat('j M Y')); ?> – <?php echo e($end->locale('id')->translatedFormat('j M Y')); ?> · <?php echo e(request('type')?:'Semua jenis'); ?> · <?php echo e(request('inst')?:'Semua instansi'); ?></small></div>
<div class="line tools">
<?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('reports.print')): ?><a class="soft" target="_blank" href="<?php echo e(request()->fullUrlWithQuery(['print'=>1])); ?>"><i data-lucide="printer"></i>Cetak / PDF</a><?php endif; ?>
<?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('reports.export')): ?>
<a class="btn" href="<?php echo e(url()->query('/laporan',['from'=>$from,'to'=>$to,'format'=>'csv']+request()->only('inst','type'))); ?>"><i data-lucide="download"></i>Unduh CSV</a><?php endif; ?>
</div></div>
<section class="filters">
<form class="line" action="/laporan">
<label>Dari tanggal<input type="date" name="from" value="<?php echo e($from); ?>" required></label>
<label>Sampai tanggal<input type="date" name="to" value="<?php echo e($to); ?>" required></label>
<label>Jenis kunjungan<select name="type"><option value="">Semua jenis</option><?php $__currentLoopData = ['Umum','MCU']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $type): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option <?php if(request('type')===$type): echo 'selected'; endif; ?>><?php echo e($type); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></label>
<label>Instansi<select name="inst"><option value="">Semua instansi</option><?php $__currentLoopData = $institutions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $inst): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option <?php if(request('inst')===$inst): echo 'selected'; endif; ?>><?php echo e($inst); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></label>
<button><i data-lucide="list-filter"></i>Terapkan</button><a class="icon" href="/laporan" title="Atur ulang filter"><i data-lucide="rotate-ccw"></i></a>
</form></section>
<div class="metrics">
<?php $__currentLoopData = [['Total Kunjungan',$total,'users-round','blue'],['Pasien Umum',$daily->sum('umum'),'user-round','purple'],['Pasien MCU',$daily->sum('mcu'),'clipboard-check','orange'],['Pemeriksaan Selesai',$done,'circle-check-big','green']]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$label,$count,$icon,$tone]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
<div class="metric <?php echo e($tone); ?>"><div class="line"><b class="tile"><i data-lucide="<?php echo e($icon); ?>"></i></b><?php echo e($label); ?></div><strong><?php echo e($count); ?></strong> <small>kunjungan</small></div>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>
<div class="analytics">
<section>
<div class="row"><h2>Rekap Harian</h2><div class="legend line"><span>Umum</span><span>MCU</span></div></div>
<div class="scroll">
<table><thead><tr><th>Tanggal</th><th>Umum</th><th>MCU</th><th>Total</th><th>Belum selesai</th><th>Selesai</th></tr></thead>
<tbody>
<?php $__empty_1 = true; $__currentLoopData = $daily; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $day): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
<tr><td><a title="Lihat kunjungan" href="<?php echo e(url()->query('/',['date'=>$day->tanggal]+request()->only('type','inst'))); ?>#patients"><?php echo e(date('d/m/Y',strtotime($day->tanggal))); ?></a></td>
<td><?php echo e($day->umum); ?></td><td><?php echo e($day->mcu); ?></td>
<td><div class="line"><strong><?php echo e($day->total); ?></strong><div class="bars"><div style="width:<?php echo e($day->umum*100/$peak); ?>%"></div><div style="width:<?php echo e($day->mcu*100/$peak); ?>%"></div></div></div></td>
<td><?php echo e($day->total-$day->selesai); ?></td><td><?php echo e($day->selesai); ?></td></tr>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><tr><td colspan="6" class="empty"><i data-lucide="calendar-x"></i>Tidak ada kunjungan untuk filter ini.</td></tr>
<?php endif; ?>
</tbody>
<?php if($total): ?><tfoot><tr><td>Total</td><td><?php echo e($daily->sum('umum')); ?></td><td><?php echo e($daily->sum('mcu')); ?></td><td><?php echo e($total); ?></td><td><?php echo e($total-$done); ?></td><td><?php echo e($done); ?></td></tr></tfoot><?php endif; ?>
</table></div>
</section>
<section><h2>Penyelesaian Divisi</h2><small>Tugas selesai dari seluruh tugas</small>
<?php $__currentLoopData = ['perawat'=>'heart-pulse','lab'=>'flask-conical','radiologi'=>'scan-line','farmasi'=>'pill']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key=>$icon): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
<?php
$count=$units[$key]->total??0;
$finished=$units[$key]->done??0;
$pct=$count?round($finished*100/$count):0;
?>
<div class="division line <?php echo e(['blue','purple','orange','green'][$loop->index]); ?>">
<b class="tile"><i data-lucide="<?php echo e($icon); ?>"></i></b><div><div class="line"><?php echo e(\App\Http\Controllers\Clinic::ROLES[$key]); ?><small><?php echo e($finished); ?>/<?php echo e($count); ?></small><strong><?php echo e($count?$pct.'%':'—'); ?></strong></div><div class="track"><div style="--pct:<?php echo e($pct); ?>%"></div></div></div></div>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<hr><small>Status terkini berdasarkan tanggal pendaftaran. Kunjungan selesai jika seluruh tugasnya selesai.</small>
</section>
</div>
<?php echo $__env->make('print-mode',['printing'=>request()->boolean('print')], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /Users/user/Downloads/sakura/resources/views/report.blade.php ENDPATH**/ ?>