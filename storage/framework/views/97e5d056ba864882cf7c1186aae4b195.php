<?php
$sets=$cat->where('kind','test')->sortBy('data.category')->groupBy('data.category');
$checkedItems=(array)old('items',$selected??[]);
?>
<div class="test-picker">
<div class="row subheading"><strong>Pilih pemeriksaan <em>*</em></strong><small id="count"></small></div>
<div class="pair test-filters">
<div class="search"><input type="search" id="test-query" placeholder="Cari pemeriksaan..." aria-label="Cari pemeriksaan"><i data-lucide="search"></i></div>
<select id="category" aria-label="Kategori pemeriksaan"><option value="">Semua kategori</option>
<?php $__currentLoopData = $sets; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $category=>$items): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option><?php echo e($category); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</select>
</div>
<div class="bulk row"><label><input type="checkbox" id="all-tests"> Pilih semua yang tampil</label><button type="button" class="soft" id="none-tests">Batalkan semua</button></div>
<div id="test-list">
<?php $__currentLoopData = $sets; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $category=>$items): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
<div class="category" data-category="<?php echo e($category); ?>">
<label class="category-label"><input type="checkbox" class="category-toggle"><?php echo e($category); ?></label>
<div class="pair">
<?php $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
<label class="choice"><input type="checkbox" name="items[]" value="<?php echo e($item->id); ?>" data-price="<?php echo e($item->data['price']); ?>" data-name="<?php echo e($item->name); ?>" <?php if(in_array($item->id,$checkedItems)): echo 'checked'; endif; ?>><i data-lucide="<?php echo e($item->data['mode']==='foto'?'scan-line':'test-tube-diagonal'); ?>"></i><?php echo e($item->name); ?></label>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>
</div>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
<p hidden id="nothing">Pemeriksaan tidak ditemukan. Coba kata kunci lain.</p>
</div>
<?php if(isset($selected)): ?><div class="bulk-summary"><strong id="test-cost"></strong><small id="test-names"></small></div><?php endif; ?>
</div>
<?php /**PATH /Users/user/Downloads/sakura/resources/views/picker.blade.php ENDPATH**/ ?>