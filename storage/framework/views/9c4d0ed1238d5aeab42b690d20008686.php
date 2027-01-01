<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Deliveries | e-Library</title>
    <style>
        body { margin: 0; padding: 24px; background: #f4f6f9; color: #333; font-family: 'Segoe UI', sans-serif; }
        .topbar, .panel { padding: 18px; border-radius: 8px; background: #fff; margin-bottom: 18px; }
        .topbar { display: flex; justify-content: space-between; background: #1e4b8f; color: #fff; }
        .topbar a { color: #fff; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 10px; border-bottom: 1px solid #ddd; text-align: left; }
        th { background: #1e4b8f; color: #fff; }
    </style>
    <?php echo $__env->make('partials.responsive-assets', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</head>
<body>
    <header class="topbar">
        <strong>My Book Deliveries</strong>
        <nav><a href="<?php echo e(route('catalogue')); ?>">Home</a> <a href="<?php echo e(route('my.loans')); ?>">My Loans</a></nav>
    </header>
    <?php if(session('success')): ?><p role="status"><?php echo e(session('success')); ?></p><?php endif; ?>
    <?php if(session('error')): ?><p role="alert"><?php echo e(session('error')); ?></p><?php endif; ?>
    <main class="panel">
        <table>
            <thead><tr><th>Book</th><th>Address</th><th>Phone</th><th>Status</th><th>Requested</th></tr></thead>
            <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $deliveries; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $delivery): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <td><?php echo e($delivery->book->title); ?></td>
                        <td><?php echo e($delivery->campus); ?>, <?php echo e($delivery->building_block); ?>, <?php echo e($delivery->room_number); ?>

                            <a href="https://www.openstreetmap.org/?mlat=<?php echo e($delivery->latitude); ?>&mlon=<?php echo e($delivery->longitude); ?>#map=17/<?php echo e($delivery->latitude); ?>/<?php echo e($delivery->longitude); ?>" target="_blank" rel="noopener">View location</a>
                            <?php if($delivery->directions): ?><br><?php echo e($delivery->directions); ?><?php endif; ?>
                        </td>
                        <td><?php echo e($delivery->phone_country_code); ?> <?php echo e($delivery->phone); ?></td>
                        <td><?php echo e(str_replace('_', ' ', ucfirst($delivery->status))); ?></td>
                        <td><?php echo e($delivery->requested_at->format('Y-m-d H:i')); ?></td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr><td colspan="5">No deliveries requested.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </main>
    <?php echo $__env->make('partials.footer', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</body>
</html><?php /**PATH C:\xampp\htdocs\elibrary_update\resources\views/circulation/deliveries.blade.php ENDPATH**/ ?>