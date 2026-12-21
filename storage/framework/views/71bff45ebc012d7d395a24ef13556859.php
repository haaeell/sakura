<?php $__env->startSection('title','Data master'); ?>
<?php $__env->startPush('head'); ?>
<script defer src="/lab.js"></script>
<?php $__env->stopPush(); ?>
<?php $__env->startSection('content'); ?>
<?php
$kinds=\App\Http\Controllers\Clinic::KINDS;
$kind=array_key_exists(request('kind','test'),$kinds)?request('kind','test'):'test';
$rows=$cat->where('kind',$kind);
$edit=$rows->get(request()->integer('edit'));
$d=$edit->data??[];
?>
<?php
$module=\App\Support\Access::MASTERS[$kind];
$kinds=array_filter($kinds,fn($key)=>auth()->user()->can(\App\Support\Access::MASTERS[$key].'.view'),ARRAY_FILTER_USE_KEY);
?>
<div class="tabs"><?php $__currentLoopData = $kinds; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k=>$label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><a href="?kind=<?php echo e($k); ?>" class="<?php echo e($k===$kind?'btn':'soft'); ?>"><?php echo e($label); ?></a><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div>
<?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check($module.($edit?'.update':'.create'))): ?>
<section><h2><?php echo e($edit?'Edit':'Tambah'); ?> · <?php echo e($kinds[$kind]); ?></h2>
<form method="post" id="master-form"><?php echo csrf_field(); ?><input type="hidden" name="kind" value="<?php echo e($kind); ?>"><input type="hidden" name="id" value="<?php echo e($edit?->id); ?>">
<div class="grid"><label>Nama<input name="name" value="<?php echo e(old('name',$edit?->name)); ?>" required></label>
<?php if(in_array($kind,['test','package'])): ?><label>Harga (Rp)<input type="number" name="price" value="<?php echo e(old('price',$d['price']??0)); ?>" min="0" required></label><?php endif; ?>
<?php if($kind==='test'): ?>
<label>Kategori<input required name="category" value="<?php echo e(old('category',$d['category']??'')); ?>" list="categories"></label><datalist id="categories"><?php $__currentLoopData = $rows->pluck('data.category')->unique(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($c); ?>"><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></datalist>
<label>Tipe hasil<select name="mode"><?php $__currentLoopData = ['teks'=>'Teks','angka'=>'Angka','foto'=>'Foto radiologi']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k=>$s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($k); ?>" <?php if(old('mode',$d['mode']??'')===$k): echo 'selected'; endif; ?>><?php echo e($s); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></label>
<label>Divisi pemeriksaan<select name="department"><?php $__currentLoopData = ['lab'=>'Laboratorium','radiologi'=>'Radiologi']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k=>$s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($k); ?>" <?php if(old('department',$d['department']??\App\Support\SamplePlan::department(['category'=>$d['category']??'', 'mode'=>$d['mode']??'teks']))===$k): echo 'selected'; endif; ?>><?php echo e($s); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></label>
<label>Jenis sampel / wadah <small>Hanya untuk Laboratorium; pemeriksaan dengan wadah sama berbagi satu label.</small><input name="specimen" list="specimens" value="<?php echo e(old('specimen',$d['specimen']??\App\Support\SamplePlan::specimen(['name'=>$edit?->name,'category'=>$d['category']??'']))); ?>"><datalist id="specimens"><?php $__currentLoopData = \App\Support\SamplePlan::SPECIMENS; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($s); ?>"><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></datalist></label>
<label>Pilihan hasil teks <small>Satu pilihan per baris. Kosongkan untuk isian bebas.</small><textarea name="result_options" rows="3"><?php echo e(old('result_options',implode("\n",\App\Support\ResultOptions::forTest(['name'=>$edit?->name]+$d)))); ?></textarea></label>
<label>Satuan<input name="unit" value="<?php echo e(old('unit',$d['unit']??'')); ?>"></label>
<?php echo $__env->make('reference-editor', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php endif; ?></div>
<?php if($kind==='package'): ?><?php echo $__env->make('picker',['selected'=>$d['items']??[]], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><label><input type="checkbox" name="nurse" <?php if($d['nurse']??false): echo 'checked'; endif; ?>> Pemeriksaan perawat dan catatan dokter</label><?php endif; ?>
<div class="line"><button>Simpan</button> <?php if($edit): ?><a href="?kind=<?php echo e($kind); ?>">Kembali ke daftar</a><?php endif; ?></div></form></section>
<?php endif; ?>
<?php if($kind==='test' && $edit && $d['mode']!=='foto'): ?>
<?php echo $__env->make('reference-approval', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php endif; ?>
<section><div class="row"><h2><?php echo e($rows->count()); ?> data · <?php echo e($kinds[$kind]); ?></h2>
<?php if($kind==='test'): ?><input id="test-search" type="search" placeholder="Cari pemeriksaan..." aria-label="Cari pemeriksaan"><?php endif; ?></div>
<table id="catalog">
<?php if($kind==='test'): ?><thead><tr><th>Pemeriksaan</th><th>Kategori</th><th>Harga</th><th>Rujukan</th><th>Aksi</th></tr></thead><?php endif; ?>
<?php $__currentLoopData = $rows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><tr><td><?php echo e($row->name); ?></td><td><?php echo e($row->data['category']??''); ?> <?php if(isset($row->data['items'])): ?><?php echo e(count($row->data['items'])); ?> parameter <?php endif; ?></td><td><?php echo e(isset($row->data['price'])?'Rp '.number_format($row->data['price'],0,',','.'):''); ?></td><?php if($kind==='test'): ?><td><?php if($row->data['mode']!=='foto'): ?><span class="badge <?php echo e(($row->data['verified']??false)?'Selesai':'Draft'); ?>"><?php echo e(($row->data['verified']??false)?'Terverifikasi':'Belum diverifikasi'); ?></span>
<?php
$l=\App\Support\LabReference::describe($row->data,'L')['label']??'—';
$female=\App\Support\LabReference::describe($row->data,'P')['label']??'—';
?>
<?php if($l==='—' && $female==='—' && !empty($row->data['reference_source']['note'])): ?>
<small><?php echo e($row->data['reference_source']['note']); ?></small>
<?php else: ?>
<small><?php echo e($l===$female?$l:"L $l · P $female"); ?> <?php echo e($row->data['unit']??''); ?></small>
<?php endif; ?>
<?php if(isset($row->data['reference_source'])): ?><small><a href="<?php echo e($row->data['reference_source']['url']); ?>" target="_blank" rel="noopener noreferrer"><?php echo e($row->data['reference_source']['title']); ?> ↗</a></small><?php endif; ?>
<?php else: ?> — <?php endif; ?></td><?php endif; ?><td><?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->any([$module.'.update',$module.'.verify'])): ?><a href="?kind=<?php echo e($kind); ?>&edit=<?php echo e($row->id); ?>">Edit</a><?php endif; ?></td></tr><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></table></section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /Users/user/Downloads/sakura/resources/views/master.blade.php ENDPATH**/ ?>