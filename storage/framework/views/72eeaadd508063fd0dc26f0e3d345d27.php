<?php $__env->startSection('title','Pendaftaran'); ?>
<?php $__env->startPush('head'); ?>
<link rel="stylesheet" href="/register.css">
<script defer src="/register.js"></script>
<?php $__env->stopPush(); ?>
<?php $__env->startSection('content'); ?>
<?php
$initial=["selected"=>$selectedPatient,"matches"=>$patients];
$newAllowed=auth()->user()->can('patients.create');
$existing=!$newAllowed || $selectedPatient || request()->filled('find');
$tests=$cat->where('kind','test')->sortBy('data.category')->groupBy('data.category');
?>
<form method="post" id="registration" action="/daftar">
<?php echo csrf_field(); ?>
<div class="entry">
<section>
<div class="row step"><h2><b>1</b>Identitas pasien</h2><small><em>*</em> Wajib diisi</small></div>
<div class="segments" role="group" aria-label="Status pasien">
<?php if($newAllowed): ?><button type="button" data-mode="new" aria-pressed="<?php echo e(!$existing?'true':'false'); ?>"><i data-lucide="user-plus"></i>Pasien baru</button><?php endif; ?>
<button type="button" data-mode="return" aria-pressed="<?php echo e($existing?'true':'false'); ?>"><i data-lucide="users-round"></i>Pasien lama</button>
</div>
<div id="return" <?php if(!$existing): ?> hidden <?php endif; ?>>
<input type="hidden" name="patient_id" id="patient" value="<?php echo e($selectedPatient?->id); ?>">
<label for="lookup">Cari pasien terdaftar</label>
<div class="search"><input type="search" id="lookup" autocomplete="off" placeholder="Nama, nomor RM, atau NIK" value="<?php echo e(request('find')); ?>"><i data-lucide="search"></i></div>
<small id="lookup-info" aria-live="polite"></small>
<div id="matches"></div>
<div id="picked" hidden><b class="avatar"></b><div><strong></strong><small></small></div><button type="button" class="soft">Ganti</button></div>
</div>
<div id="new" <?php if($existing): ?> hidden <?php endif; ?>>
<div class="pair">
<label>Nama lengkap <em>*</em><input name="name" value="<?php echo e(old('name')); ?>" required maxlength="150" placeholder="Sesuai identitas"></label>
<label>NIK<input name="nik" value="<?php echo e(old('nik')); ?>" inputmode="numeric" pattern="[0-9]{16}" maxlength="16" placeholder="16 digit" title="Masukkan 16 digit NIK">
<em class="input-error" id="nik-error" hidden>Masukkan tepat 16 angka.</em>
<?php $__errorArgs = ['nik'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><em class="input-error">Periksa NIK atau cari di Pasien lama.</em><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?></label>
<label>Tanggal lahir <em>*</em><input name="birth" value="<?php echo e(old('birth')); ?>" type="date" required max="<?php echo e(today()->toDateString()); ?>"></label>
<div class="option-field">Jenis kelamin <em>*</em><?php if (isset($component)) { $__componentOriginal8b6b15b93433fc5b472edba648369c25 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal8b6b15b93433fc5b472edba648369c25 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.options','data' => ['name' => 'sex','options' => ['L'=>'Laki-laki','P'=>'Perempuan'],'current' => old('sex'),'required' => true]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('options'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'sex','options' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(['L'=>'Laki-laki','P'=>'Perempuan']),'current' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(old('sex')),'required' => true]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal8b6b15b93433fc5b472edba648369c25)): ?>
<?php $attributes = $__attributesOriginal8b6b15b93433fc5b472edba648369c25; ?>
<?php unset($__attributesOriginal8b6b15b93433fc5b472edba648369c25); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal8b6b15b93433fc5b472edba648369c25)): ?>
<?php $component = $__componentOriginal8b6b15b93433fc5b472edba648369c25; ?>
<?php unset($__componentOriginal8b6b15b93433fc5b472edba648369c25); ?>
<?php endif; ?></div>
<label>WhatsApp<input name="phone" type="tel" value="<?php echo e(old('phone')); ?>" placeholder="08..." maxlength="25"></label>
<label>Alamat<input name="address" value="<?php echo e(old('address')); ?>" placeholder="Jalan, desa, kecamatan" maxlength="500"></label>
</div>
<details class="extra" <?php if(old('place')||old('job')||old('marital')): ?> open <?php endif; ?>>
<summary><i data-lucide="chevron-down"></i>Data tambahan <small>Tempat lahir, pekerjaan, status pernikahan</small></summary>
<div class="pair">
<?php $__currentLoopData = ['place'=>'Tempat lahir','job'=>'Pekerjaan','marital'=>'Status pernikahan']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k=>$label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
<label><?php echo e($label); ?><input name="<?php echo e($k); ?>" value="<?php echo e(old($k)); ?>" maxlength="<?php echo e(['place'=>80,'job'=>100,'marital'=>60][$k]); ?>"></label>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>
</details>
</div>
</section>
<section>
<div class="row step"><h2><b>2</b>Layanan pemeriksaan</h2></div>
<div class="segments" id="type">
<?php $__currentLoopData = ['Umum'=>'stethoscope','MCU'=>'clipboard-check']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $type=>$icon): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
<label><input type="radio" name="type" value="<?php echo e($type); ?>" <?php if(old('type','Umum')===$type): echo 'checked'; endif; ?>><i data-lucide="<?php echo e($icon); ?>"></i><?php echo e($type); ?></label>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>
<div id="mcu" class="pair" hidden>
<?php $__currentLoopData = ['inst'=>'Instansi','doctor'=>'Dokter pengirim','package'=>'Paket MCU']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k=>$label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
<label class="<?php echo \Illuminate\Support\Arr::toCssClasses(['wide'=>$k==='package']); ?>"><?php echo e($label); ?> <em>*</em>
<select required name="<?php echo e($k); ?>"><option value="">Pilih <?php echo e(strtolower($label)); ?></option>
<?php $__currentLoopData = $cat->where('kind',$k); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
<option value="<?php echo e($i->id); ?>" <?php if(old($k)==$i->id): echo 'selected'; endif; ?> data-price="<?php echo e($i->data['price']??0); ?>" data-nurse="<?php echo e((int)($i->data['nurse']??false)); ?>" data-tests="<?php echo e(json_encode($cat->only($i->data['items']??[])->pluck('name'))); ?>"><?php echo e($i->name); ?></option>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</select></label>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<div class="package-cards wide">
<?php $__currentLoopData = $cat->where('kind','package'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $package): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
<label class="choice"><input type="radio" name="package_card" value="<?php echo e($package->id); ?>" <?php if(old('package')==$package->id): echo 'checked'; endif; ?>><i data-lucide="package"></i><?php echo e($package->name); ?><small>Rp <?php echo e(number_format($package->data['price'],0,',','.')); ?></small></label>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>
</div>
<div id="general">
<?php echo $__env->make('picker', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<label class="choice addon"><input type="checkbox" name="nurse" <?php if(old('nurse')): echo 'checked'; endif; ?>>Pemeriksaan perawat dan catatan dokter</label>
</div>
<label class="choice addon"><input type="checkbox" name="pharmacy" <?php if(old('pharmacy')): echo 'checked'; endif; ?>>Pelayanan farmasi</label>
</section>
</div>
<section class="receipt">
<div class="row step"><h2><b>3</b>Ringkasan pendaftaran</h2></div>
<div class="summary-patient"><b class="avatar"><i data-lucide="user-round"></i></b><div><strong id="who"></strong><small id="who-info"></small></div></div>
<dl><dt>Jenis kunjungan</dt><dd id="visit-type"></dd></dl>
<div id="mcu-summary"></div>
<div class="row subheading"><strong>Pemeriksaan</strong><small id="total-tests"></small></div>
<ul id="summary"></ul>
<div id="extras"></div>
<div class="row cost"><b>Total biaya</b><strong id="price"></strong></div>
<small id="checklist" aria-live="polite"></small>
<?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('registrations.create')): ?><button type="submit" id="save-visit"><i data-lucide="clipboard-plus"></i>Simpan pendaftaran</button><?php else: ?><small>Akses hanya baca</small><?php endif; ?>
</section>
</form>
<script id="registration-data" type="application/json"><?php echo json_encode($initial, 15, 512) ?></script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /Users/user/Downloads/sakura/resources/views/register.blade.php ENDPATH**/ ?>