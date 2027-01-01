<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Choose a New Password | e-Library</title>
    <style>
        body {
            min-height: 100vh;
            margin: 0;
            display: flex;
            flex-direction: column;
            font-family: 'Segoe UI', sans-serif;
            background: #f4f6f9;
            color: #333;
        }

        .card {
            width: min(100% - 40px, 480px);
            box-sizing: border-box;
            margin: auto;
            padding: 30px;
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        input {
            width: 100%;
            box-sizing: border-box;
            margin: 8px 0 16px;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 6px;
        }

        button {
            width: 100%;
            padding: 12px;
            border: 0;
            border-radius: 6px;
            background: #1e4b8f;
            color: #fff;
            font-weight: 600;
            cursor: pointer;
        }

        a { color: #1e4b8f; }
        .error { color: #b91c1c; }
    </style>
    @include('partials.responsive-assets')
</head>

<body class="auth-page">
    <main class="card">
        <h1>Choose a new password</h1>
        @if($errors->any())
            <p class="error">{{ $errors->first() }}</p>
        @endif
        <form method="POST" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email', $email) }}" autocomplete="email" required>
            <label for="password">New password</label>
            <input id="password" type="password" name="password" autocomplete="new-password" required>
            <label for="password_confirmation">Confirm new password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required>
            <button type="submit">Reset password</button>
        </form>
    </main>
    @include('partials.footer')
</body>

</html>
