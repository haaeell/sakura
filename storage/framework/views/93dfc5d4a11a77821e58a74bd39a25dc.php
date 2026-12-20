<h3><?php echo e($title); ?></h3>
<table class="lab-table">
<thead><tr><th>Parameter</th><th>Hasil</th><th>Satuan</th><th>Rujukan & indikator</th></tr></thead>
<tbody>
<?php $__currentLoopData = $fields; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k=>$f): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
<?php
$test=$order['tests'][substr($k,1)];
$val=$t->data[$k]??null;
?>
<tr>
<th scope="row"><?php echo e($test['name']); ?></th>
<td><strong><?php echo e(filled($val)?$val:'—'); ?></strong></td>
<td><?php echo e($test['unit']?:'—'); ?></td>
<td>
<?php if(($test['verified']??false) && \App\Support\LabReference::describe($test,$p->sex)): ?>
<?php if (isset($component)) { $__componentOriginalfba717b935180c8a797dfb99ebc61c36 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalfba717b935180c8a797dfb99ebc61c36 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.lab-reference','data' => ['test' => $test,'sex' => $p->sex,'value' => $val]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('lab-reference'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['test' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($test),'sex' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($p->sex),'value' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($val)]); ?>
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
<?php else: ?>
—
<?php endif; ?>
</td>
</tr>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</tbody></table>
<?php /**PATH /Users/user/Downloads/sakura/resources/views/visit/lab-table.blade.php ENDPATH**/ ?>