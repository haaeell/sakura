<section id="approval">
<div class="row"><h2>Verifikasi rujukan · <?php echo e($edit->name); ?></h2>
<span class="badge <?php echo e(($d["verified"]??false)?'Selesai':'Draft'); ?>"><?php echo e(($d["verified"]??false)?'Terverifikasi':'Belum diverifikasi'); ?></span></div>
<?php if(isset($d['reference_source'])): ?>
<p>Sumber · <a href="<?php echo e($d['reference_source']['url']); ?>" target="_blank" rel="noopener noreferrer"><?php echo e($d['reference_source']['title']); ?> ↗</a> <?php echo e($d['reference_source']['note']); ?></p>
<small>Contoh dari literatur. Periksa kesesuaian usia pasien, metode, alat dan satuan sebelum menyetujui.</small>
<?php endif; ?>
<div class="grid">
<?php $__currentLoopData = ['L'=>'Laki-laki','P'=>'Perempuan']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $sex=>$label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
<div><small><?php echo e($label); ?></small><strong><?php echo e(\App\Support\LabReference::describe($d,$sex)['label']??'—'); ?> <?php echo e($d['unit']??''); ?></strong></div>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>
<?php if(($d["verified"]??false)): ?>
<p>Dicatat oleh <?php echo e(\App\Models\User::find($d['verified_by'])?->name??'Super Admin'); ?> · <?php echo e($d['verified_at']); ?> WIB</p>
<?php else: ?>
<p>Periksa nilai, satuan dan arah batas terhadap rujukan yang disetujui klinik. Hanya Super Admin yang dapat mencatat verifikasi.</p>
<?php endif; ?>
<small>Perubahan berlaku untuk pendaftaran baru. Rujukan kunjungan sebelumnya tetap mengikuti data saat pendaftaran.</small>
<?php if(auth()->user()->can('examinations.verify')): ?>
<form method="post" action="/master/<?php echo e($edit->id); ?>/rujukan" id="verify-reference">
<?php echo csrf_field(); ?>
<input type="hidden" name="revision" value="<?php echo e(hash('sha256',json_encode([$edit->name,$d]))); ?>">
<input type="hidden" name="decision" value="<?php echo e(($d["verified"]??false)?'revoke':'approve'); ?>">
<?php if(!($d["verified"]??false)): ?>
<label><input type="checkbox" name="confirmed" required> Saya sudah mencocokkan nilai di atas dengan rujukan yang disetujui klinik.</label>
<?php endif; ?>
<button class="<?php echo e(($d["verified"]??false)?'soft':''); ?>" <?php if($errors->any() && old('kind')==='test'): echo 'disabled'; endif; ?>><i data-lucide="<?php echo e(($d["verified"]??false)?'shield-x':'shield-check'); ?>"></i><?php echo e(($d["verified"]??false)?'Cabut verifikasi':'Verifikasi rujukan'); ?></button>
<small id="unsaved" hidden>Simpan perubahan sebelum memverifikasi rujukan.</small>
</form>
<?php endif; ?>
</section>
<?php /**PATH /Users/user/Downloads/sakura/resources/views/reference-approval.blade.php ENDPATH**/ ?>