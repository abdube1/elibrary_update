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
    @include('partials.responsive-assets')
</head>

<body class="auth-page">
    <div class="card">
        <h2>Student Registration</h2>
        <form method="POST" action="{{ route('register.post') }}" enctype="multipart/form-data">
            @csrf
            @if($errors->any())
                <p role="alert" style="color:#b91c1c;">{{ $errors->first() }}</p>
            @endif
            <input type="text" name="name" placeholder="Full Name" value="{{ old('name') }}" required>
            <input type="text" name="member_id" placeholder="Student / Member ID (e.g., STU-101)" value="{{ old('member_id') }}" required>
            <input type="text" name="national_id" placeholder="Fayda National ID (12 digits)" value="{{ old('national_id') }}" inputmode="numeric" autocomplete="off" required>
            <input type="email" name="email" placeholder="Email" value="{{ old('email') }}" required>
            <label for="department">University department</label>
            <select id="department" name="department" required>
                <option value="">Select your department</option>
                @include('partials.department-options')
            </select>
            @include('partials.phone-country-field')
            <label for="profile_photo">Profile photo</label>
            <input id="profile_photo" type="file" name="profile_photo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
            <input type="password" name="password" placeholder="Password" required>
            <input type="password" name="password_confirmation" placeholder="Confirm Password" required>
            <button type="submit">Register</button>
        </form>
        <p style="font-size:13px; margin-top:12px;"><a href="{{ route('login') }}">← Back to Login</a></p>
    </div>
    @include('partials.footer')
</body>

</html>