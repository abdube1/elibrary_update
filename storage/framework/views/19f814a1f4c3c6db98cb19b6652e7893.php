<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Audit Logs | e-Library</title>
    <style>
        body { background:#f4f6f9; color:#263238; font-family:'Segoe UI',sans-serif; margin:0; padding:24px; }
        .topbar, .panel { background:#fff; border-radius:8px; margin-bottom:18px; padding:16px 22px; }
        .topbar { align-items:center; background:#1e4b8f; color:#fff; display:flex; justify-content:space-between; }
        .topbar a { color:#fff; margin-left:16px; text-decoration:none; }
        .panel { overflow-x:auto; }
        form { align-items:end; display:flex; flex-wrap:wrap; gap:12px; }
        label { display:grid; gap:5px; }
        input, button { border:1px solid #ccc; border-radius:5px; padding:8px; }
        button { background:#1e4b8f; color:#fff; cursor:pointer; }
        table { border-collapse:collapse; min-width:700px; width:100%; }
        th, td { border-bottom:1px solid #e5e7eb; padding:10px; text-align:left; vertical-align:top; }
        th { background:#1e4b8f; color:#fff; }
        pre { margin:0; white-space:pre-wrap; word-break:break-word; }
    </style>
    <?php echo $__env->make('partials.responsive-assets', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</head>

<body>
    <header class="topbar">
        <strong>e-Library — Audit Logs</strong>
        <nav>
            <a href="<?php echo e(route('dashboard.admin')); ?>">Dashboard</a>
            <a href="<?php echo e(route('admin.users')); ?>">Manage accounts</a>
            <?php echo $__env->make('partials.profile-link', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        </nav>
    </header>

    <section class="panel">
        <form method="GET" action="<?php echo e(route('admin.audit-logs')); ?>">
            <label>Action <input type="text" name="action" value="<?php echo e($filters['action'] ?? ''); ?>" maxlength="100"></label>
            <label>From <input type="date" name="from" value="<?php echo e($filters['from'] ?? ''); ?>"></label>
            <label>To <input type="date" name="to" value="<?php echo e($filters['to'] ?? ''); ?>"></label>
            <button type="submit">Filter logs</button>
            <a href="<?php echo e(route('admin.audit-logs')); ?>">Clear filters</a>
        </form>
    </section>

    <section class="panel">
        <table>
            <thead>
                <tr><th>Date</th><th>Actor</th><th>Role</th><th>Action</th><th>Subject</th><th>Details</th></tr>
            </thead>
            <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $auditLogs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $auditLog): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <td><?php echo e($auditLog->created_at->format('Y-m-d H:i:s')); ?></td>
                        <td><?php echo e($auditLog->actor?->name ?? 'Deleted account'); ?></td>
                        <td><?php echo e($auditLog->actor_role ?? 'System'); ?></td>
                        <td><?php echo e($auditLog->action); ?></td>
                        <td><?php echo e($auditLog->subject_type ?? '—'); ?><?php echo e($auditLog->subject_id ? ' #'.$auditLog->subject_id : ''); ?></td>
                        <td><pre><?php echo e(json_encode($auditLog->metadata ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)); ?></pre></td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr><td colspan="6">No audit events match these filters.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        <?php echo e($auditLogs->links()); ?>

    </section>

    <?php echo $__env->make('partials.footer', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</body>

</html>
<?php /**PATH C:\xampp\htdocs\elibrary_update\resources\views/admin/audit-logs.blade.php ENDPATH**/ ?>