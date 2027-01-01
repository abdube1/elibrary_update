<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <title>Login | e-Library</title>
    <style>
        body {
            background: #f4f6f9;
            font-family: 'Segoe UI', sans-serif;
            display: flex;
            justify-content: center;
            align-items: stretch;
            min-height: 100vh;
            box-sizing: border-box;
            margin: 0;
            flex-direction: column;
        }

        .card {
            background: #fff;
            padding: 30px;
            border-radius: 10px;
            width: min(100% - 40px, 480px);
            margin: auto;
            box-sizing: border-box;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        body > footer {
            margin-top: auto;
        }

        h2 {
            color: #1e4b8f;
            margin-top: 0;
        }

        input[type="email"],
        input[type="password"],
        input[type="text"] {
            width: 100%;
            padding: 10px;
            margin: 8px 0;
            border: 1px solid #ccc;
            border-radius: 6px;
            box-sizing: border-box;
        }

        .password-field {
            position: relative;
        }

        .password-field input {
            padding-right: 52px;
        }

        .password-field button {
            position: absolute;
            top: 50%;
            right: 6px;
            transform: translateY(-50%);
            width: 40px;
            min-width: 40px;
            height: 36px;
            box-sizing: border-box;
            flex: 0 0 40px;
            padding: 9px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 0;
            border-radius: 5px;
            background: transparent;
            color: #64748b;
            transition: none;
        }

        .password-field button:hover,
        .password-field button:focus-visible {
            background: #f1f5f9;
            transform: translateY(-50%);
        }

        .password-field svg {
            width: 20px;
            height: 20px;
            fill: none;
            stroke: currentColor;
            stroke-width: 1.8;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        .password-field .password-slash {
            display: none;
        }

        .password-field button[aria-pressed="true"] .password-slash {
            display: block;
        }

        button {
            width: 100%;
            background: #1e4b8f;
            color: #fff;
            padding: 10px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
        }

        .remember-row {
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 12px 0 20px;
            color: #718096;
        }

        .remember-row input {
            width: 18px;
            height: 18px;
            margin: 0;
        }

        .err {
            color: #b91c1c;
            font-size: 13px;
        }

        a {
            color: #1e4b8f;
            font-size: 13px;
        }
    </style>
    <?php echo $__env->make('partials.responsive-assets', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</head>

<body class="auth-page">
    <div class="card">
        <h2>📚 e-Library Login</h2>
        <?php if(session('error')): ?>
        <p class="err"><?php echo e(session('error')); ?></p> <?php endif; ?>
        <?php if(session('success')): ?>
        <p style="color:#157347;"><?php echo e(session('success')); ?></p> <?php endif; ?>
        <?php if($errors->any()): ?>
            <p class="err"><?php echo e($errors->first()); ?></p>
        <?php endif; ?>
        <form method="POST" action="<?php echo e(route('login.post')); ?>">
            <?php echo csrf_field(); ?>
            <label for="email">Email</label>
            <input id="email" type="email" name="email" placeholder="Email" value="<?php echo e(old('email')); ?>" autocomplete="username" required>
            <label for="password">Password</label>
            <a href="<?php echo e(route('password.request')); ?>" style="float:right;">Forgot password?</a>
            <div class="password-field">
                <input id="password" type="password" name="password" placeholder="Password" autocomplete="current-password" required>
                <button id="toggle-password" type="button" aria-label="Show password" aria-controls="password" aria-pressed="false" title="Show password">
                    <svg id="password-visibility-icon" aria-hidden="true" viewBox="0 0 24 24">
                        <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"></path>
                        <circle cx="12" cy="12" r="3"></circle>
                        <path class="password-slash" d="M3 3l18 18"></path>
                    </svg>
                </button>
            </div>
            <label class="remember-row" for="remember">
                <input id="remember" type="checkbox" name="remember" value="1" <?php if(old('remember')): echo 'checked'; endif; ?>>
                Remember me
            </label>
            <button type="submit">Login</button>
        </form>
        <p style="font-size:13px; margin-top:12px;">No account? <a href="<?php echo e(route('register')); ?>">Register as
                Student</a></p>
    </div>
    <?php echo $__env->make('partials.footer', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <script>
        const passwordInput = document.getElementById('password');
        const passwordToggle = document.getElementById('toggle-password');

        passwordToggle.addEventListener('click', () => {
            const isVisible = passwordInput.type === 'text';
            passwordInput.type = isVisible ? 'password' : 'text';
            passwordToggle.setAttribute('aria-label', isVisible ? 'Show password' : 'Hide password');
            passwordToggle.title = isVisible ? 'Show password' : 'Hide password';
            passwordToggle.setAttribute('aria-pressed', String(!isVisible));
        });
    </script>
</body>

</html><?php /**PATH C:\xampp\htdocs\elibrary_update\resources\views/auth/login.blade.php ENDPATH**/ ?>