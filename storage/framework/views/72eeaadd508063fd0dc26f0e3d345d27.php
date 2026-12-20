<?php $__env->startSection('title','Pendaftaran'); ?>
<?php $__env->startSection('content'); ?>

<section><h2>01 &nbsp; Identitas pasien</h2><form class="row"><input name="find" value="<?php echo e(request('find')); ?>" placeholder="Cari pasien lama dengan nama, NIK atau RM"><button class="soft">Cari</button></form>
<?php if(request('find')&&$patients->isEmpty()): ?><p>Pasien tidak ditemukan. Periksa kembali atau buat data baru.</p><?php endif; ?>
<form method="post" id="registration"><?php echo csrf_field(); ?>
<label>Rekam medis<select name="patient_id" id="patient"><option value="">＋ Pasien baru</option><?php $__currentLoopData = $patients; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($p->id); ?>" <?php if(old('patient_id',$patients->count()==1?$p->id:null)==$p->id): echo 'selected'; endif; ?>>RM<?php echo e(sprintf('%05d',$p->id)); ?> · <?php echo e($p->name); ?> · <?php echo e($p->birth); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></label>
<div class="grid" id="new">
<?php $__currentLoopData = ['name'=>'Nama lengkap *','nik'=>'NIK','place'=>'Tempat lahir','birth'=>'Tanggal lahir *','phone'=>'WhatsApp','address'=>'Alamat','job'=>'Pekerjaan','marital'=>'Status pernikahan']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k=>$label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
<label><?php echo e($label); ?><input name="<?php echo e($k); ?>" type="<?php echo e($k==='birth'?'date':'text'); ?>" value="<?php echo e(old($k)); ?>" <?php if(in_array($k,['name','birth'])): echo 'required'; endif; ?>></label>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<label>Jenis kelamin *<select name="sex" required><option value="">Pilih</option><option value="L" <?php if(old('sex')==='L'): echo 'selected'; endif; ?>>Laki-laki</option><option value="P" <?php if(old('sex')==='P'): echo 'selected'; endif; ?>>Perempuan</option></select></label></div>
<hr><h2>02 &nbsp; Pilih layanan</h2>
<label>Jenis kunjungan<select name="type" id="type"><option>Umum</option><option <?php if(old('type')==='MCU'): echo 'selected'; endif; ?>>MCU</option></select></label>
<div id="mcu" class="grid">
<?php $__currentLoopData = ['inst'=>'Instansi','doctor'=>'Dokter pengirim','package'=>'Paket MCU']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k=>$label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
<label><?php echo e($label); ?><select required name="<?php echo e($k); ?>"><option value="">Pilih</option><?php $__currentLoopData = $cat->where('kind',$k); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($i->id); ?>" data-price="<?php echo e($i->data['price']??0); ?>" data-info="<?php echo e(isset($i->data['items'])?$cat->only($i->data['items'])->pluck('name')->join(', ').($i->data['nurse']?' · Perawat':''):''); ?>" <?php if(old($k)==$i->id): echo 'selected'; endif; ?>><?php echo e($i->name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></label>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div>
<div id="general"><?php echo $__env->make('picker', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><label><input type="checkbox" name="nurse" <?php if(old('nurse')): echo 'checked'; endif; ?>> Sertakan pemeriksaan perawat dan catatan dokter</label></div>
<label><input type="checkbox" name="pharmacy" <?php if(old('pharmacy')): echo 'checked'; endif; ?>> Sertakan pelayanan farmasi</label>
<hr><h2>03 &nbsp; Konfirmasi</h2><p id="summary"></p><div class="row"><strong id="price"></strong><button>Simpan pendaftaran →</button></div></form></section>
<script>
function block(id,on){$(id).toggle(on).find(':input').prop('disabled',!on)}
function update(){let m=$('#type').val()==='MCU';block('#mcu',m);block('#general',!m);block('#new',!$('#patient').val());
let p=$('[name=package] option:selected'),inputs=$('.item input:checked');
$('#summary').text(m?p.data('info')||'Pilih paket':inputs.map(function(){return this.parentNode.textContent.trim()}).get().join(', ')||'Pilih minimal satu pemeriksaan');
$('#price').text('Rp '+Number(m?p.data('price')||0:inputs.get().reduce((s,x)=>s+Number(x.dataset.price),0)).toLocaleString('id-ID'))}
$(document).on('change',update);update();
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /Users/user/Downloads/sakura/resources/views/register.blade.php ENDPATH**/ ?>