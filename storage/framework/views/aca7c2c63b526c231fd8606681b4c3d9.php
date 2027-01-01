<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Assigned Deliveries | e-Library</title>
    <style>
        body { margin: 0; padding: 24px; background: #f4f6f9; color: #333; font-family: 'Segoe UI', sans-serif; }
        .topbar, .panel { padding: 18px; border-radius: 8px; background: #fff; margin-bottom: 18px; }
        .topbar { display: flex; justify-content: space-between; background: #1e4b8f; color: #fff; }
        .topbar a { color: #fff; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 10px; border-bottom: 1px solid #ddd; text-align: left; }
        th { background: #1e4b8f; color: #fff; }
        .actions { display: flex; gap: 8px; flex-wrap: wrap; }
        button { padding: 8px 12px; border: 0; border-radius: 5px; background: #1e4b8f; color: #fff; cursor: pointer; }
        @media (max-width: 720px) { .panel { overflow-x: auto; } table { min-width: 720px; } }
    </style>
    <?php echo $__env->make('partials.responsive-assets', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</head>
<body>
    <header class="topbar">
        <strong>My Assigned Deliveries</strong>
        <nav><a href="<?php echo e(route('dashboard')); ?>">Dashboard</a> <?php echo $__env->make('partials.profile-link', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></nav>
    </header>
    <?php if(session('success')): ?><p role="status"><?php echo e(session('success')); ?></p><?php endif; ?>
    <?php if(session('error')): ?><p role="alert"><?php echo e(session('error')); ?></p><?php endif; ?>
    <main class="panel">
        <table>
            <thead><tr><th>Book</th><th>Student</th><th>Address</th><th>Phone</th><th>Location</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $deliveries; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $delivery): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <td><?php echo e($delivery->book->title); ?> (<?php echo e($delivery->copy->barcode); ?>)</td>
                        <td><?php echo e($delivery->user->name); ?> (<?php echo e($delivery->user->member_id); ?>)</td>
                        <td><?php echo e($delivery->campus); ?>, <?php echo e($delivery->building_block); ?>, <?php echo e($delivery->room_number); ?>

                            <?php if($delivery->directions): ?><br><?php echo e($delivery->directions); ?><?php endif; ?>
                        </td>
                        <td><?php echo e($delivery->phone_country_code); ?> <?php echo e($delivery->phone); ?></td>
                        <td><a href="https://www.openstreetmap.org/?mlat=<?php echo e($delivery->latitude); ?>&mlon=<?php echo e($delivery->longitude); ?>#map=17/<?php echo e($delivery->latitude); ?>/<?php echo e($delivery->longitude); ?>" target="_blank" rel="noopener">Open map</a></td>
                        <td><?php echo e(str_replace('_', ' ', ucfirst($delivery->status))); ?></td>
                        <td>
                            <?php if($delivery->status === 'approved'): ?>
                                <form method="POST" action="<?php echo e(route('delivery-person.deliveries.status', $delivery)); ?>">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="status" value="on_the_way">
                                    <button type="submit">Mark on the way</button>
                                </form>
                            <?php elseif($delivery->status === 'on_the_way'): ?>
                                <form method="POST" action="<?php echo e(route('delivery-person.deliveries.status', $delivery)); ?>">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="status" value="delivered">
                                    <button type="submit">Confirm delivered</button>
                                </form>
                            <?php else: ?>
                                Complete
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr><td colspan="7">No deliveries assigned.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </main>
    <?php echo $__env->make('partials.footer', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</body>
</html><?php /**PATH C:\xampp\htdocs\elibrary_update\resources\views/delivery-person/deliveries.blade.php ENDPATH**/ ?>