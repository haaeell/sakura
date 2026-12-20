<a href="<?php echo e($href); ?>" class="metric <?php echo e($tone); ?>">
<div class="line"><b class="tile"><i data-lucide="<?php echo e($icon); ?>"></i></b><?php echo e($label); ?><i data-lucide="arrow-up-right"></i></div>
<strong><?php echo e($value); ?></strong> <small><?php echo e($suffix); ?></small>
<svg class="wave" viewBox="0 0 140 60" fill="none" aria-hidden="true">
<?php for($i=0;$i<13;$i++): ?>
<path d="M0 62 C54 <?php echo e($i*3+20); ?> 70 <?php echo e($i*5+80); ?> 145 <?php echo e($i*3+1); ?>" stroke="currentColor" stroke-opacity=".24"/>
<?php endfor; ?>
</svg></a>
<?php /**PATH /Users/user/Downloads/sakura/resources/views/components/metric.blade.php ENDPATH**/ ?>