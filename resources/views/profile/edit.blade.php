<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>My Profile | e-Library</title>
    <style>
        :root {
            --bg-body: #f4f6f9;
            --bg-card: #ffffff;
            --text-body: #333333;
            --border: #eeeeee;
            --topbar: #1e4b8f;
        }

        [data-theme="dark"] {
            --bg-body: #121212;
            --bg-card: #1e1e2f;
            --text-body: #e0e0e0;
            --border: #333355;
            --topbar: #0f3460;
        }

        body {
            margin: 0;
            background: var(--bg-body);
            color: var(--text-body);
            font-family: 'Segoe UI', sans-serif;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 28px;
            background: var(--topbar);
            color: #fff;
        }

        .topbar a {
            color: #fff;
            text-decoration: none;
        }

        .theme-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 34px;
            height: 34px;
            padding: 7px;
            border: 1px solid #fff;
            border-radius: 5px;
            background: transparent;
            color: #fff;
            cursor: pointer;
        }

        .theme-btn svg {
            width: 18px;
            height: 18px;
            fill: none;
            stroke: currentColor;
            stroke-width: 1.8;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        .profile-card {
            max-width: 680px;
            margin: 36px auto;
            padding: 28px;
            border-radius: 10px;
            background: var(--bg-card);
            box-shadow: 0 2px 10px rgba(0, 0, 0, .08);
        }

        .profile-photo {
            width: 128px;
            height: 128px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--border);
        }

        .photo-placeholder {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 128px;
            height: 128px;
            border-radius: 50%;
            background: #1e4b8f;
            color: #fff;
            font-size: 48px;
            font-weight: 700;
        }

        label {
            display: block;
            margin-top: 16px;
            font-weight: 600;
        }

        input {
            box-sizing: border-box;
            width: 100%;
            margin-top: 6px;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 6px;
            background: var(--bg-card);
            color: var(--text-body);
        }

        select {
            box-sizing: border-box;
            width: 100%;
            margin-top: 6px;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 6px;
            background: var(--bg-card);
            color: var(--text-body);
        }

        button {
            margin-top: 20px;
            padding: 10px 18px;
            border: 0;
            border-radius: 6px;
            background: #1e4b8f;
            color: #fff;
            font-weight: 600;
            cursor: pointer;
        }

        .notice {
            padding: 10px;
            border-radius: 6px;
            background: #d4f5e4;
            color: #157347;
        }

        .error {
            color: #b91c1c;
        }

        .field-error {
            margin: 6px 0 0;
            color: #b91c1c;
            font-size: 14px;
        }

        .read-only {
            margin: 6px 0 0;
            padding: 10px;
            border: 1px solid var(--border);
            border-radius: 6px;
            overflow-wrap: anywhere;
        }
    </style>
    @include('partials.responsive-assets')
</head>

<body>
    <header class="topbar">
        <strong>📚 e-Library — My Profile</strong>
        <div style="display:flex; align-items:center; gap:16px;">
            <a href="{{ route('catalogue') }}">Home</a>
            @include('partials.profile-link')
            <button id="theme-toggle" class="theme-btn" type="button" onclick="toggleTheme()" aria-label="Switch to dark mode" title="Switch to dark mode">
                <svg data-theme-icon="dark" aria-hidden="true" viewBox="0 0 24 24"><path d="M20.9 13A8.5 8.5 0 0 1 11 3.1 8.5 8.5 0 1 0 20.9 13Z"></path></svg>
                <svg data-theme-icon="light" aria-hidden="true" viewBox="0 0 24 24" hidden><circle cx="12" cy="12" r="4"></circle><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"></path></svg>
            </button>
        </div>
    </header>

    <main class="profile-card">
        <h1>My Profile</h1>
        @if(session('success'))
            <p class="notice" role="status">{{ session('success') }}</p>
        @endif
        @if($errors->any())
            <div class="error" role="alert">
                <p>Please correct the following before saving:</p>
                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div style="text-align:center; margin-bottom:24px;">
            @if($user->profile_photo_path)
                <img class="profile-photo" src="{{ route('profile.photo') }}" alt="{{ $user->name }} profile photo">
            @else
                <span class="photo-placeholder" aria-label="No profile photo uploaded">
                    {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                </span>
            @endif
        </div>

        <label>Full name</label>
        <p class="read-only">{{ $user->name }}</p>

        <label>Email</label>
        <p class="read-only">{{ $user->email }}</p>

        @if($profileLocked)
            <label>Phone</label>
            <p class="read-only">{{ $user->phone ? trim(($user->phone_country_code ?? '') . ' ' . $user->phone) : 'Not provided' }}</p>
            @if($user->role === 'student')
                <label>University department</label>
                <p class="read-only">{{ $user->department ?: 'Not provided' }}</p>
            @endif
            <label>Profile photo</label>
            <p class="read-only">Profile details are locked after their initial submission.</p>
        @else
            <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                @include('partials.phone-country-field', [
                    'selectedPhoneCountry' => $user->phone_country ?? 'Ethiopia',
                    'selectedPhoneCountryCode' => $user->phone_country_code ?? '+251',
                    'phoneValue' => $user->phone,
                ])
                @error('phone')
                    <p class="field-error">{{ $message }}</p>
                @enderror

                @if($user->role === 'student')
                    <label for="department">University department</label>
                    <select id="department" name="department" required>
                        <option value="">Select your department</option>
                        @include('partials.department-options', ['selectedDepartment' => $user->department])
                    </select>
                    @error('department')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                @endif

                <label for="profile_photo">Profile photo</label>
                <input id="profile_photo" name="profile_photo" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                <small>Upload a JPG, PNG, or WebP image up to 10 MB.</small>
                @error('profile_photo')
                    <p class="field-error">{{ $message }}</p>
                @enderror

                <p><strong>Member ID:</strong> {{ $user->member_id }}</p>
                <button type="submit">Save profile once</button>
            </form>
        @endif
    </main>

    @include('partials.footer')
    <script src="{{ asset('theme.js') }}"></script>
</body>

</html>
