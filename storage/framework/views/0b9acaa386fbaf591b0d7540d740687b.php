<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <title>Register | e-Library</title>
    <style>
        body {
            background: #f4f6f9;
            font-family: 'Segoe UI', sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
        }

        .card {
            background: #fff;
            padding: 30px;
            border-radius: 10px;
            width: 380px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        input {
            width: 100%;
            padding: 10px;
            margin: 8px 0;
            border: 1px solid #ccc;
            border-radius: 6px;
            box-sizing: border-box;
        }

        select {
            width: 100%;
            padding: 10px;
            margin: 8px 0;
            border: 1px solid #ccc;
            border-radius: 6px;
            box-sizing: border-box;
            background: #fff;
        }

        button {
            width: 100%;
            background: #e6952e;
            color: #fff;
            padding: 10px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
        }
    </style>
    <?php echo $__env->make('partials.responsive-assets', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</head>

<body class="auth-page">
    <div class="card">
        <h2>Student Registration</h2>
        <form method="POST" action="<?php echo e(route('register.post')); ?>" enctype="multipart/form-data">
            <?php echo csrf_field(); ?>
            <?php if($errors->any()): ?>
                <p role="alert" style="color:#b91c1c;"><?php echo e($errors->first()); ?></p>
            <?php endif; ?>
            <input type="text" name="name" placeholder="Full Name" value="<?php echo e(old('name')); ?>" required>
            <input type="text" name="member_id" placeholder="Student / Member ID (e.g., STU-101)" value="<?php echo e(old('member_id')); ?>" required>
            <input type="text" name="national_id" placeholder="Fayda National ID (12 digits)" value="<?php echo e(old('national_id')); ?>" inputmode="numeric" autocomplete="off" required>
            <input type="email" name="email" placeholder="Email" value="<?php echo e(old('email')); ?>" required>
            <label for="department">University department</label>
            <select id="department" name="department" required>
                <option value="">Select your department</option>
                <?php echo $__env->make('partials.department-options', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            </select>
            <?php echo $__env->make('partials.phone-country-field', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <label for="profile_photo">Profile photo</label>
            <input id="profile_photo" type="file" name="profile_photo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
            <input type="password" name="password" placeholder="Password" required>
            <input type="password" name="password_confirmation" placeholder="Confirm Password" required>
            <button type="submit">Register</button>
        </form>
        <p style="font-size:13px; margin-top:12px;"><a href="<?php echo e(route('login')); ?>">← Back to Login</a></p>
    </div>
    <?php echo $__env->make('partials.footer', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</body>

</html><?php /**PATH C:\xampp\htdocs\elibrary_update\resources\views/auth/register.blade.php ENDPATH**/ ?>