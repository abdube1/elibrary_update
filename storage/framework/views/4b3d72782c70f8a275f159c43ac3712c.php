<form method="POST" action="<?php echo e(route('language.update')); ?>" class="language-switcher">
    <?php echo csrf_field(); ?>
    <select name="locale" aria-label="<?php echo e(__('Language')); ?>">
        <option value="en" <?php if(app()->getLocale() === 'en'): echo 'selected'; endif; ?>>English</option>
        <option value="am" <?php if(app()->getLocale() === 'am'): echo 'selected'; endif; ?>>አማርኛ</option>
        <option value="om" <?php if(app()->getLocale() === 'om'): echo 'selected'; endif; ?>>Afaan Oromoo</option>
    </select>
    <button type="submit"><?php echo e(__('Apply')); ?></button>
</form><?php /**PATH C:\xampp\htdocs\elibrary_update\resources\views/partials/language-switcher.blade.php ENDPATH**/ ?>