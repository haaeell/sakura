<?php
$range=($test['verified']??false)===true ? \App\Support\LabReference::describe($test,$sex) : null;
?>
<?php if($range): ?>
<?php ($flag=\App\Support\LabReference::flag($range,$value)); ?>
<div class="reference">
<small>Rujukan · <?php echo e($range['label']); ?> <?php echo e($test['unit']??''); ?></small>
<?php if(array_key_exists('min',$range)): ?>
<b class="lab-flag" data-low="<?php echo e($range['min']); ?>" data-high="<?php echo e($range['max']); ?>" data-flag="<?php echo e($flag); ?>" aria-live="polite"><?php if($flag): ?><?php echo e($flag); ?> · <?php echo e(\App\Support\LabReference::LABELS[$flag]); ?><?php endif; ?></b>
<?php endif; ?>
</div>
<?php endif; ?>
<?php /**PATH /Users/user/Downloads/sakura/resources/views/components/lab-reference.blade.php ENDPATH**/ ?>