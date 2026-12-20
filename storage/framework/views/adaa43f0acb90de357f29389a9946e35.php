<?php
$pairText=count($d['ref']??[])===4 && ($d['mode']??'')==='teks';
?>
<div id="reference-editor" class="wide">
<h3>Nilai rujukan</h3>
<small id="range-hint">Batas termasuk dalam rentang. Isi hanya minimum untuk ≥ atau hanya maksimum untuk ≤. Pastikan arah batas sesuai dokumen klinik.</small>
<div class="grid" id="references">
<?php $__currentLoopData = ['Minimum laki-laki','Maksimum laki-laki','Minimum perempuan','Maksimum perempuan']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i=>$label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
<label data-numeric="<?php echo e($label); ?>" data-text="<?php echo e(($pairText?['Rujukan laki-laki 1','Rujukan laki-laki 2','Rujukan perempuan 1','Rujukan perempuan 2']:['Rujukan laki-laki','Rujukan perempuan'])[$i]??''); ?>">
<span><?php echo e($label); ?></span>
<input name="ref[]" value="<?php echo e(old('ref.'.$i,$d['ref'][$i]??'')); ?>" maxlength="80">
</label>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>
<small>Perubahan nama, kategori, tipe, satuan atau rujukan perlu diverifikasi ulang. Indikator L/N/H hanya tersedia untuk hasil angka yang telah diverifikasi.</small>
</div>
<?php /**PATH /Users/user/Downloads/sakura/resources/views/reference-editor.blade.php ENDPATH**/ ?>