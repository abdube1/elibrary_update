<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="<?php echo e(asset('responsive.css')); ?>">
<link rel="stylesheet" href="<?php echo e(asset('theme.css')); ?>">
<script src="<?php echo e(asset('ui.js')); ?>" defer></script>
<?php if($pageBackgroundUrl ?? false): ?>
	<style>
		body:not(.auth-page) {
			background-image: linear-gradient(rgb(244 246 249 / 78%), rgb(244 246 249 / 82%)), url("<?php echo e($pageBackgroundUrl); ?>") !important;
			background-size: cover !important;
			background-position: center !important;
			background-attachment: fixed !important;
		}

		[data-theme="dark"] body:not(.auth-page) {
			background-image: linear-gradient(rgb(18 18 18 / 72%), rgb(18 18 18 / 78%)), url("<?php echo e($pageBackgroundUrl); ?>") !important;
		}
	</style>
<?php endif; ?>
<?php /**PATH C:\xampp\htdocs\elibrary_update\resources\views/partials/responsive-assets.blade.php ENDPATH**/ ?>