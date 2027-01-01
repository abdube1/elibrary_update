<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Department Management | e-Library</title>
    <style>
        :root { --background:#f4f6f9; --surface:#fff; --foreground:#263238; --brand:#1e4b8f; --border:#d9e0e8; }
        [data-theme="dark"] { --background:#121212; --surface:#1e1e2f; --foreground:#e0e0e0; --brand:#0f3460; --border:#333355; }
        body { margin:0; padding:24px; background:var(--background); color:var(--foreground); font-family:'Segoe UI',sans-serif; }
        .topbar,.panel { margin-bottom:18px; padding:18px; border-radius:8px; background:var(--surface); }
        .topbar { display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; background:var(--brand); color:#fff; }
        .topbar nav { display:flex; flex-wrap:wrap; gap:14px; }
        .topbar a { color:#fff; }
        .form-row { display:flex; flex-wrap:wrap; gap:8px; margin:10px 0; }
        input { min-width:200px; padding:9px; border:1px solid var(--border); border-radius:5px; }
        button { padding:9px 13px; border:0; border-radius:5px; background:var(--brand); color:#fff; cursor:pointer; }
        .delete-button { background:#a52222; }
        .error { color:#a52222; }
    </style>
    <?php echo $__env->make('partials.responsive-assets', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</head>
<body>
    <header class="topbar">
        <strong>Department and Program Management</strong>
        <nav>
            <a href="<?php echo e(route('dashboard')); ?>">Dashboard</a>
            <a href="<?php echo e(route('admin.users')); ?>">Manage Accounts</a>
            <?php echo $__env->make('partials.profile-link', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        </nav>
    </header>

    <?php if(session('success')): ?><p role="status"><?php echo e(session('success')); ?></p><?php endif; ?>
    <?php if(session('error')): ?><p role="alert" class="error"><?php echo e(session('error')); ?></p><?php endif; ?>
    <?php if($errors->any()): ?><p role="alert" class="error"><?php echo e($errors->first()); ?></p><?php endif; ?>

    <main>
        <section class="panel">
            <h1>Add Department or Program</h1>
            <form method="POST" action="<?php echo e(route('departments.store')); ?>" class="form-row">
                <?php echo csrf_field(); ?>
                <input type="text" name="name" placeholder="Department or program name" required maxlength="150">
                <input type="text" name="group_name" placeholder="Group" required maxlength="100">
                <button type="submit">Add</button>
            </form>
        </section>

        <?php $__currentLoopData = $departments->groupBy('group_name'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $groupName => $groupDepartments): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <section class="panel" aria-labelledby="group-<?php echo e($loop->index); ?>">
                <h2 id="group-<?php echo e($loop->index); ?>"><?php echo e($groupName); ?></h2>
                <?php $__currentLoopData = $groupDepartments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $department): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div class="form-row">
                        <form method="POST" action="<?php echo e(route('departments.update', $department)); ?>" class="form-row">
                            <?php echo csrf_field(); ?>
                            <?php echo method_field('PUT'); ?>
                            <input type="text" name="name" value="<?php echo e($department->name); ?>" aria-label="Department name" required maxlength="150">
                            <input type="text" name="group_name" value="<?php echo e($department->group_name); ?>" aria-label="Department group" required maxlength="100">
                            <button type="submit">Save</button>
                        </form>
                        <form method="POST" action="<?php echo e(route('departments.destroy', $department)); ?>" onsubmit="return confirm('Remove this department?');">
                            <?php echo csrf_field(); ?>
                            <?php echo method_field('DELETE'); ?>
                            <button class="delete-button" type="submit" aria-label="Remove <?php echo e($department->name); ?>">Remove</button>
                        </form>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </section>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </main>
    <?php echo $__env->make('partials.footer', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <script src="<?php echo e(asset('theme.js')); ?>"></script>
</body>
</html><?php /**PATH C:\xampp\htdocs\elibrary_update\resources\views/departments/index.blade.php ENDPATH**/ ?>