<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title><?php echo e(ucfirst(str_replace('_', ' ', $user->role))); ?> Dashboard</title>
    <style>
        body { background: #f4f6f9; color: #263238; font-family: 'Segoe UI', sans-serif; margin: 0; padding: 24px; }
        .topbar { align-items: center; background: #1e4b8f; border-radius: 8px; color: #fff; display: flex; flex-wrap: wrap; gap: 12px; justify-content: space-between; margin-bottom: 22px; padding: 14px 22px; }
        .topbar nav { align-items: center; display: flex; flex-wrap: wrap; gap: 8px; justify-content: flex-end; }
        .topbar a { border-radius: 5px; color: #fff; padding: 8px 10px; text-decoration: none; }
        .topbar a:hover, .topbar a:focus-visible { background: rgb(255 255 255 / 14%); }
        .grid { display: grid; gap: 16px; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); }
        .card, .links { background: #fff; border-radius: 10px; box-shadow: 0 2px 8px #0000000d; padding: 20px; }
        .card { border-left: 4px solid #c79b35; }
        .card h2 { color: #68737d; font-size: 13px; margin: 0; text-transform: uppercase; }
        .card p { color: #1e4b8f; font-size: 28px; font-weight: 700; margin: 10px 0 0; }
        .metric-link { color: inherit; display: block; text-decoration: none; }
        .metric-link:focus-visible { border-radius: 10px; outline: 3px solid #e6ad32; outline-offset: 3px; }
    </style>
    <?php echo $__env->make('partials.responsive-assets', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</head>

<body>
    <header class="topbar">
        <strong>e-Library — <?php echo e(ucfirst(str_replace('_', ' ', $user->role))); ?> Dashboard</strong>
        <nav>
            <a href="<?php echo e(route('catalogue')); ?>">Home</a>
            <a href="<?php echo e(route('dashboard')); ?>" aria-current="page">Dashboard</a>
            <?php if($user->role === 'student'): ?>
                <a href="<?php echo e(route('my.loans')); ?>">My Reservations &amp; Loans</a>
            <?php elseif($user->role === 'librarian'): ?>
                <a href="<?php echo e(route('librarian.dashboard')); ?>">Circulation</a>
                <a href="<?php echo e(route('books.index')); ?>">Manage Books</a>
                <a href="<?php echo e(route('departments.index')); ?>">Departments</a>
                <a href="<?php echo e(route('members.index')); ?>">Manage Members</a>
            <?php elseif($user->role === 'library_head'): ?>
                <a href="<?php echo e(route('librarian.dashboard')); ?>">Circulation</a>
                <a href="<?php echo e(route('books.index')); ?>">Manage Books</a>
                <a href="<?php echo e(route('departments.index')); ?>">Departments</a>
                <a href="<?php echo e(route('members.index')); ?>">Manage Members</a>
                <a href="<?php echo e(route('reports.index')); ?>">Reports</a>
            <?php else: ?>
                <a href="<?php echo e(route('admin.users')); ?>">Manage Accounts</a>
                <a href="<?php echo e(route('departments.index')); ?>">Departments</a>
                <a href="<?php echo e(route('admin.appearance.edit')); ?>">Page Appearance</a>
                <a href="<?php echo e(route('admin.audit-logs')); ?>">Audit Logs</a>
                <a href="<?php echo e(route('books.index')); ?>">Manage Books</a>
                <a href="<?php echo e(route('librarian.dashboard')); ?>">Circulation</a>
                <a href="<?php echo e(route('reports.index')); ?>">System Reports</a>
            <?php endif; ?>
            <?php echo $__env->make('partials.profile-link', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <button id="theme-toggle" class="theme-btn" type="button" onclick="toggleTheme()" aria-label="Switch to dark mode" title="Switch to dark mode">
                <svg data-theme-icon="dark" aria-hidden="true" viewBox="0 0 24 24"><path d="M20.9 13A8.5 8.5 0 0 1 11 3.1 8.5 8.5 0 1 0 20.9 13Z"></path></svg>
                <svg data-theme-icon="light" aria-hidden="true" viewBox="0 0 24 24" hidden><circle cx="12" cy="12" r="4"></circle><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"></path></svg>
            </button>
        </nav>
    </header>

    <main>
        <h1>Welcome, <?php echo e($user->name); ?></h1>
        <section class="grid" aria-label="Dashboard statistics">
            <?php $__currentLoopData = $metrics; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $label => $value): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <a class="metric-link" href="<?php echo e($metricLinks[$label]); ?>" aria-label="<?php echo e($label); ?>: <?php echo e($value); ?>. Open details">
                    <article class="card"><h2><?php echo e($label); ?></h2><p><?php echo e($value); ?></p></article>
                </a>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </section>
    </main>
    <?php echo $__env->make('partials.footer', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <script src="<?php echo e(asset('theme.js')); ?>"></script>
</body>

</html>
<?php /**PATH C:\xampp\htdocs\elibrary_update\resources\views/dashboard/index.blade.php ENDPATH**/ ?>