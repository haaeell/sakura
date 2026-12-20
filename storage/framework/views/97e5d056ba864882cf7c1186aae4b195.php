<input type="search" class="filter" placeholder="Cari pemeriksaan…">
<div class="picker">
<?php $__currentLoopData = $cat->where('kind','test')->sortBy('data.category')->groupBy('data.category'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $group=>$rows): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
<small><?php echo e($group); ?></small><div class="grid">
<?php $__currentLoopData = $rows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><label class="item"><input type="checkbox" name="items[]" value="<?php echo e($t->id); ?>" data-price="<?php echo e($t->data['price']); ?>" <?php if(in_array($t->id,old('items',$selected??[]))): echo 'checked'; endif; ?>> <?php echo e($t->name); ?></label><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div>
<?php /**PATH /Users/user/Downloads/sakura/resources/views/picker.blade.php ENDPATH**/ ?>