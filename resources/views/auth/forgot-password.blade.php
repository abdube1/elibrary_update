<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Forgot Password | e-Library</title>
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
        .message { color: #157347; }
        .error { color: #b91c1c; }
    </style>
    @include('partials.responsive-assets')
</head>

<body class="auth-page">
    <main class="card">
        <h1>Reset your password</h1>
        <p>Enter your account email and we will send a password reset link if the account exists.</p>
        @if(session('status'))
            <p class="message">{{ session('status') }}</p>
        @endif
        @if($errors->any())
            <p class="error">{{ $errors->first() }}</p>
        @endif
        <form method="POST" action="{{ route('password.email') }}">
            @csrf
            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required>
            <button type="submit">Send reset link</button>
        </form>
        <p><a href="{{ route('login') }}">Back to sign in</a></p>
    </main>
    @include('partials.footer')
</body>

</html>
