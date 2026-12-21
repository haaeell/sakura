<?php $__env->startSection('title', request('view')==='patients'?'Data Pasien':(request('view')==='doctor'?'Monitoring Dokter':(request('unit') && $unit ? \App\Http\Controllers\Clinic::ROLES[$unit]:'Dashboard'))); ?>
<?php $__env->startPush('head'); ?>
<link rel="stylesheet" href="/dashboard.css">
<script defer src="/lib/apexcharts.min.js"></script>
<script defer src="/dashboard.js"></script>
<?php $__env->stopPush(); ?>
<?php $__env->startSection('content'); ?>
<?php
$roles=\App\Http\Controllers\Clinic::ROLES;
$base=request()->only('view','unit');
$context=$base+['period'=>$period];
$directory=request('view')==='patients';
$pharmacy=$unit==='farmasi';
$cards=[
 ['visits',$unit?'Total Pasien '.$roles[$unit]:'Total Kunjungan','users-round','blue',[]],
 $unit?['pending',$pharmacy?'Belum Dilayani':'Belum Dikerjakan','clipboard-list','purple',['status'=>'pending']]:['mcu','Pasien MCU','clipboard-check','purple',['type'=>'MCU']],
 $unit?['working','Dalam Proses','clock-3','orange',['status'=>'working']]:['active','Dalam Pemeriksaan','clock-3','orange',['status'=>'active']],
 ['complete',$pharmacy?'Sudah Dilayani':'Pemeriksaan Selesai','circle-check-big','green',['status'=>'complete']]
];
?>
<div id="dashboard">
<?php if(request('view')!=='patients' && auth()->user()->can('dashboard.statistics')): ?>
<div class="row overview"><h2>Ringkasan <?php echo e($unit?$roles[$unit]:'Kunjungan'); ?></h2>
<div class="line"><i data-lucide="calendar-days"></i><?php echo e(now()->locale('id')->translatedFormat('l, j F Y')); ?>

<form>
<?php $__currentLoopData = $base; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k=>$v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><input type="hidden" name="<?php echo e($k); ?>" value="<?php echo e($v); ?>"><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<select name="period" aria-label="Periode" onchange="this.form.submit()"><?php $__currentLoopData = $periods; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k=>$label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($k); ?>" <?php if($period===$k): echo 'selected'; endif; ?>><?php echo e($label); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></form></div></div>
<div class="metrics">
<?php $__currentLoopData = $cards; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$key,$label,$icon,$tone,$params]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
<?php if (isset($component)) { $__componentOriginal67c6ab3f8635ac323cea7c147ff16b43 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal67c6ab3f8635ac323cea7c147ff16b43 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.metric','data' => ['href' => url()->query('/', $context+$params).'#patients','label' => $label,'icon' => $icon,'tone' => $tone,'value' => $summary->$key,'suffix' => $key==='visits'&&!$unit?'Kunjungan':'Pasien']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('metric'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['href' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(url()->query('/', $context+$params).'#patients'),'label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($label),'icon' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($icon),'tone' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($tone),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($summary->$key),'suffix' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($key==='visits'&&!$unit?'Kunjungan':'Pasien')]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal67c6ab3f8635ac323cea7c147ff16b43)): ?>
<?php $attributes = $__attributesOriginal67c6ab3f8635ac323cea7c147ff16b43; ?>
<?php unset($__attributesOriginal67c6ab3f8635ac323cea7c147ff16b43); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal67c6ab3f8635ac323cea7c147ff16b43)): ?>
<?php $component = $__componentOriginal67c6ab3f8635ac323cea7c147ff16b43; ?>
<?php unset($__componentOriginal67c6ab3f8635ac323cea7c147ff16b43); ?>
<?php endif; ?>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>
<?php if(!$unit): ?>
<div class="analytics">
<section>
<div class="row"><h2>Statistik Kunjungan</h2>
<div class="ranges"><?php $__currentLoopData = $series; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $range=>$data): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><button type="button"><?php echo e($range); ?></button><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div></div>
<div class="legend line"><span>Umum</span><span>MCU</span></div>
<div id="chart" data-values="<?php echo e(json_encode($series)); ?>"></div>
</section>
<section><h2>Progres Pemeriksaan</h2>
<?php $__currentLoopData = $units; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key=>$icon): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
<?php
$total=$progress[$key]->total??0;
$done=$progress[$key]->done??0;
$pct=$total?round(100*$done/$total):0;
?>
<a class="division line <?php echo e(['blue','purple','orange','green'][$loop->index]); ?>" href="<?php echo e(url()->query('/',['unit'=>$key,'period'=>$period])); ?>">
<b class="tile"><i data-lucide="<?php echo e($icon); ?>"></i></b>
<div><div class="line"><?php echo e($roles[$key]); ?> <small><?php echo e($done); ?>/<?php echo e($total); ?></small><strong><?php echo e($pct); ?>%</strong></div>
<div class="track"><div style="--pct:<?php echo e($pct); ?>%"></div></div></div></a>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</section></div>
<?php endif; ?>
<?php endif; ?>
<?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('patients.view')): ?>
<section id="patients">
<div class="row"><h2><?php echo e($directory?'Kunjungan Terakhir':($pharmacy?'Pelayanan Obat':'Kunjungan Pasien')); ?> <small><?php echo e($visits->total()); ?> <?php echo e($directory?'pasien':'kunjungan'); ?></small></h2>
<form id="filters" action="/#patients" class="line">
<?php $__currentLoopData = $context; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k=>$v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><input type="hidden" name="<?php echo e($k); ?>" value="<?php echo e($v); ?>"><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<div class="search"><input type="search" name="q" placeholder="Cari pasien, RM, NIK..." value="<?php echo e(request('q')); ?>" aria-label="Cari kunjungan"><i data-lucide="search"></i></div>
<button class="outline" type="button" id="filter-toggle" aria-controls="options"><i data-lucide="sliders-horizontal"></i>Filter</button>
</form></div>
<div id="options" <?php if (! (request()->anyFilled(['date','type','status','inst','q']))): ?> hidden <?php endif; ?>>
<label>Tanggal<input form="filters" type="date" name="date" value="<?php echo e(request('date')); ?>"></label>
<?php $__currentLoopData = ['inst'=>['Instansi',$institutions->mapWithKeys(fn($i)=>[$i=>$i])],'type'=>['Jenis Kunjungan',['Umum'=>'Umum','MCU'=>'MCU']],'status'=>['Status',['active'=>'Dalam pemeriksaan','complete'=>'Pemeriksaan selesai','pending'=>'Belum dimulai','working'=>'Dalam proses','Draft'=>'Draft','Revisi'=>'Revisi','Belum'=>'Tugas belum dikerjakan','Selesai'=>'Tugas selesai']]]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $name=>[$label,$options]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
<label><?php echo e($label); ?><select form="filters" name="<?php echo e($name); ?>"><option value="">Semua</option><?php $__currentLoopData = $options; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value=>$text): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($value); ?>" <?php if(request($name)===(string)$value): echo 'selected'; endif; ?>><?php echo e($text); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></label>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<button form="filters">Terapkan</button><a class="soft" href="<?php echo e(url()->query('/',$context)); ?>#patients">Reset</a>
</div>
<div class="scroll"><table>
<thead><tr><th>Pasien</th><th>No. Pendaftaran</th><th>Jenis Kunjungan</th><th>Instansi</th>
<?php if($unit): ?>
<?php if($unit==='radiologi'): ?><th>Foto</th><?php endif; ?>
<th>Status</th><th><?php echo e($unit==='lab'?'Parameter':'Isian wajib'); ?></th>
<?php else: ?>
<th>Perawat</th><th>Laboratorium</th><th>Radiologi</th>
<?php endif; ?>
<th>Progres</th><th>Aksi</th></tr></thead>
<tbody>
<?php $__empty_1 = true; $__currentLoopData = $visits; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
<?php
$group=$tasks[$v->id]->keyBy('unit');
$pct=round(100*($unit?$v->filled/max(1,$v->required):$v->done/$v->total));
?>
<tr><td><div class="line"><b class="avatar"><?php echo e(mb_substr($v->name,0,1)); ?></b><div><strong><?php echo e($v->name); ?></strong><small>RM<?php echo e(sprintf('%05d',$v->patient_id)); ?></small></div></div></td>
<td><?php echo e(\App\Http\Controllers\Clinic::code($v)); ?><small><?php echo e(date('d/m/Y H:i',strtotime($v->created_at))); ?></small></td>
<td><?php echo e($v->type); ?></td><td><?php echo e($v->order['inst']?:'—'); ?></td>
<?php if($unit): ?>
<?php if($unit==='radiologi'): ?><td><?php echo e($group[$unit]->photo?'Diunggah':'Belum'); ?></td><?php endif; ?>
<td><?php if (isset($component)) { $__componentOriginal2ddbc40e602c342e508ac696e52f8719 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal2ddbc40e602c342e508ac696e52f8719 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.badge','data' => ['status' => $group[$unit]->status]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('badge'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['status' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($group[$unit]->status)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal2ddbc40e602c342e508ac696e52f8719)): ?>
<?php $attributes = $__attributesOriginal2ddbc40e602c342e508ac696e52f8719; ?>
<?php unset($__attributesOriginal2ddbc40e602c342e508ac696e52f8719); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal2ddbc40e602c342e508ac696e52f8719)): ?>
<?php $component = $__componentOriginal2ddbc40e602c342e508ac696e52f8719; ?>
<?php unset($__componentOriginal2ddbc40e602c342e508ac696e52f8719); ?>
<?php endif; ?></td><td><?php echo e($v->filled); ?>/<?php echo e($v->required); ?></td>
<?php else: ?>
<?php $__currentLoopData = ['perawat','lab','radiologi']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><td><?php if (isset($component)) { $__componentOriginal2ddbc40e602c342e508ac696e52f8719 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal2ddbc40e602c342e508ac696e52f8719 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.badge','data' => ['status' => $group[$key]->status??null]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('badge'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['status' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($group[$key]->status??null)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal2ddbc40e602c342e508ac696e52f8719)): ?>
<?php $attributes = $__attributesOriginal2ddbc40e602c342e508ac696e52f8719; ?>
<?php unset($__attributesOriginal2ddbc40e602c342e508ac696e52f8719); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal2ddbc40e602c342e508ac696e52f8719)): ?>
<?php $component = $__componentOriginal2ddbc40e602c342e508ac696e52f8719; ?>
<?php unset($__componentOriginal2ddbc40e602c342e508ac696e52f8719); ?>
<?php endif; ?></td><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<?php endif; ?>
<td><?php echo e($pct); ?>%<div class="track"><div style="--pct:<?php echo e($pct); ?>%"></div></div></td>
<td><a class="icon detail" title="Detail kunjungan" href="/kunjungan/<?php echo e($v->id); ?><?php echo e($unit?'#task'.$group[$unit]->id:''); ?>"><i data-lucide="arrow-up-right"></i></a></td></tr>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
<tr><td colspan="9" class="empty"><i data-lucide="clipboard-list"></i>Belum ada kunjungan yang sesuai.</td></tr>
<?php endif; ?>
</tbody></table></div>
<div class="row pages"><small>Halaman <?php echo e($visits->currentPage()); ?> dari <?php echo e($visits->lastPage()); ?></small>
<div class="line"><?php $__currentLoopData = [$visits->previousPageUrl(),$visits->nextPageUrl()]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $link): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><a class="icon" <?php if($link): ?> href="<?php echo e($link); ?>#patients" <?php else: ?> aria-disabled="true" <?php endif; ?> title="<?php echo e($loop->first?'Sebelumnya':'Berikutnya'); ?>"><i data-lucide="chevron-<?php echo e($loop->first?'left':'right'); ?>"></i></a><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div></div>
</section>
<?php else: ?>
<p>Gunakan menu di samping untuk membuka layanan Anda.</p>
<?php endif; ?>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /Users/user/Downloads/sakura/resources/views/home.blade.php ENDPATH**/ ?>