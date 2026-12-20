<form action="/tugas/<?php echo e($t->id); ?>" method="post" enctype="multipart/form-data"><?php echo csrf_field(); ?>
<input type="hidden" name="version" value="<?php echo e($t->version); ?>">
<?php if($t->unit==='radiologi'): ?>
<strong>RAD<?php echo e(date('y',strtotime($v->created_at))); ?> <?php echo e(sprintf('%05d',$t->id)); ?> · <?php echo e(collect($order['tests'])->where('mode','foto')->pluck('name')->join(', ')); ?></strong>
<?php if($t->photo): ?><a href="/foto/<?php echo e($t->id); ?>" target="_blank"><img src="/foto/<?php echo e($t->id); ?>" alt="Buka foto ukuran penuh"></a><?php endif; ?>
<?php if($editable): ?><label>Foto rontgen · PNG atau JPG, maks. 8 MB<input name="photo" type="file" accept="image/png,image/jpeg"></label><p>Gunakan **teks** untuk huruf tebal.</p><?php endif; ?>
<?php endif; ?>
<?php
$groups=$t->fields;
if (!$editable && $t->unit==='perawat') {
    $groups=array_intersect_key($groups,array_flip(['Pemeriksaan fisik','Pemeriksaan dokter']))+$groups;
}
?>
<?php $__currentLoopData = $groups; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $title=>$fields): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
<?php if(!$editable && $t->unit==='lab'): ?>
<?php echo $__env->make('visit.lab-table', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php continue; ?>
<?php endif; ?>
<h3><?php echo e($title); ?></h3>
<div class="grid <?php echo e($title==='Pemeriksaan fisik'?'vitals':''); ?> <?php echo e($editable?'inputs':'readings'); ?> <?php echo e($title==='Riwayat penyakit'?'conditions':''); ?>">
<?php $__currentLoopData = $fields; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k=>$f): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
<?php $val=$editable?old('d.'.$k,$t->data[$k]??null):($t->data[$k]??null); ?>
<label class="<?php echo e(!$editable&&$f[1]==='choice'&&$val==='Ya'?'positive':''); ?> <?php echo e($f[1]==='textarea'?'wide':''); ?>"><div class="field-label"><?php echo e($f[0]); ?> <?php echo e($editable&&($f[2]??false)?'*':''); ?></div>
<?php if($editable): ?>
<?php if($f[1]==='textarea'): ?><textarea name="d[<?php echo e($k); ?>]" rows="3"><?php echo e($val); ?></textarea>
<?php elseif(in_array($f[1],['choice','rad','doctor'])): ?>
<select name="d[<?php echo e($k); ?>]"><option value="">Pilih</option><?php $__currentLoopData = $f[1]==='choice'?['Tidak','Ya']:$cat->where('kind',$f[1])->pluck('name'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $opt): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option <?php if($val===$opt): echo 'selected'; endif; ?>><?php echo e($opt); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select>
<?php else: ?><input type="<?php echo e($f[1]); ?>" name="d[<?php echo e($k); ?>]" value="<?php echo e($val); ?>" <?php if($f[1]==='number'): ?> step="any" <?php endif; ?>>
<?php endif; ?>
<?php else: ?>
<div class="answer"><?php if($t->unit==='radiologi'&&$k==='note'): ?><?php echo preg_replace('/\*\*(.+?)\*\*/','<strong>$1</strong>',e($val??'—')); ?><?php elseif($f[1]==='datetime-local' && filled($val)): ?><?php echo e(date('d/m/Y · H:i',strtotime($val)).' WIB'); ?><?php elseif(filled($val)): ?><?php echo e($val); ?><?php else: ?><em>Belum diisi</em><?php endif; ?></div>
<?php endif; ?>
<?php if($t->unit==='lab'): ?>
<?php if (isset($component)) { $__componentOriginalfba717b935180c8a797dfb99ebc61c36 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalfba717b935180c8a797dfb99ebc61c36 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.lab-reference','data' => ['test' => $order['tests'][substr($k,1)],'sex' => $p->sex,'value' => $val]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('lab-reference'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['test' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($order['tests'][substr($k,1)]),'sex' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($p->sex),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($val)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalfba717b935180c8a797dfb99ebc61c36)): ?>
<?php $attributes = $__attributesOriginalfba717b935180c8a797dfb99ebc61c36; ?>
<?php unset($__attributesOriginalfba717b935180c8a797dfb99ebc61c36); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalfba717b935180c8a797dfb99ebc61c36)): ?>
<?php $component = $__componentOriginalfba717b935180c8a797dfb99ebc61c36; ?>
<?php unset($__componentOriginalfba717b935180c8a797dfb99ebc61c36); ?>
<?php endif; ?>
<?php endif; ?>
</label>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div>
<?php if($title==='Pemeriksaan fisik' && isset($t->data['imt'])): ?><p>IMT terakhir tersimpan · <?php echo e($t->data['imt']); ?> kg/m²</p><?php endif; ?>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<?php if($editable): ?><div class="actions"><button class="soft" name="status" value="Draft">Simpan draft</button> <button name="status" value="Selesai">Selesaikan pemeriksaan</button></div>
<?php elseif($own): ?>
<button class="soft" name="status" value="Revisi">Buka untuk revisi</button>
<?php endif; ?></form>
<?php /**PATH /Users/user/Downloads/sakura/resources/views/visit/form.blade.php ENDPATH**/ ?>