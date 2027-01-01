<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Page Appearance | e-Library</title>
    <style>
        body { margin: 0; padding: 24px; background: #f4f6f9; color: #333; font-family: 'Segoe UI', sans-serif; }
        .topbar, .panel { padding: 18px; border-radius: 8px; background: #fff; margin-bottom: 18px; }
        .topbar { display: flex; justify-content: space-between; background: #1e4b8f; color: #fff; }
        .topbar a { color: #fff; }
        .panel { max-width: 760px; }
        input, button { margin: 8px 0; padding: 10px 12px; }
        button { border: 0; border-radius: 5px; background: #1e4b8f; color: #fff; cursor: pointer; }
        .preview { min-height: 220px; border-radius: 6px; background-position: center; background-size: cover; color: #17212b; display: grid; align-content: center; padding: 24px; }
        .preview-copy { max-width: 420px; padding: 16px; border-radius: 6px; background: rgb(255 255 255 / 90%); }
        .error { color: #b91c1c; }
    </style>
    <?php echo $__env->make('partials.responsive-assets', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</head>
<body>
    <header class="topbar">
        <strong>Inside Page Background</strong>
        <nav><a href="<?php echo e(route('dashboard')); ?>">Dashboard</a> <a href="<?php echo e(route('admin.users')); ?>">Manage Accounts</a></nav>
    </header>
    <?php if(session('success')): ?><p role="status"><?php echo e(session('success')); ?></p><?php endif; ?>
    <?php if($errors->any()): ?><p class="error" role="alert"><?php echo e($errors->first()); ?></p><?php endif; ?>
    <main class="panel">
        <h1>Page Appearance</h1>
        <?php if($backgroundActive): ?>
            <div class="preview" style="background-image:linear-gradient(rgb(255 255 255 / 30%),rgb(255 255 255 / 30%)),url('<?php echo e(route('page-background.image')); ?>')">
                <div class="preview-copy"><strong>Readable text preview</strong><p>Text remains on a high-contrast surface over the selected background.</p></div>
            </div>
        <?php endif; ?>
        <form method="POST" action="<?php echo e(route('admin.appearance.update')); ?>" enctype="multipart/form-data">
            <?php echo csrf_field(); ?>
            <label for="background-image">Background image (JPG, PNG, or WebP; maximum 2 MB)</label><br>
            <input id="background-image" type="file" name="background_image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required>
            <button type="submit"><?php echo e($backgroundActive ? 'Change background' : 'Set background'); ?></button>
        </form>
        <?php if($backgroundActive): ?>
            <form method="POST" action="<?php echo e(route('admin.appearance.remove')); ?>">
                <?php echo csrf_field(); ?>
                <?php echo method_field('DELETE'); ?>
                <button type="submit">Remove background</button>
            </form>
        <?php endif; ?>
    </main>
    <?php echo $__env->make('partials.footer', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <script src="<?php echo e(asset('theme.js')); ?>"></script>
</body>
</html><?php /**PATH C:\xampp\htdocs\elibrary_update\resources\views/admin/appearance.blade.php ENDPATH**/ ?>