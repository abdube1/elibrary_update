<?php $__currentLoopData = $departments->groupBy('group_name'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $groupName => $groupDepartments): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <optgroup label="<?php echo e($groupName); ?>">
        <?php $__currentLoopData = $groupDepartments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $department): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <option value="<?php echo e($department->name); ?>" <?php if(old('department', $selectedDepartment ?? '') === $department->name): echo 'selected'; endif; ?>><?php echo e($department->name); ?></option>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </optgroup>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php /**PATH C:\xampp\htdocs\elibrary_update\resources\views/partials/department-options.blade.php ENDPATH**/ ?>