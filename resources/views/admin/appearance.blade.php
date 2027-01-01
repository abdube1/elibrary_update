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
    @include('partials.responsive-assets')
</head>
<body>
    <header class="topbar">
        <strong>Inside Page Background</strong>
        <nav><a href="{{ route('dashboard') }}">Dashboard</a> <a href="{{ route('admin.users') }}">Manage Accounts</a></nav>
    </header>
    @if(session('success'))<p role="status">{{ session('success') }}</p>@endif
    @if($errors->any())<p class="error" role="alert">{{ $errors->first() }}</p>@endif
    <main class="panel">
        <h1>Page Appearance</h1>
        @if($backgroundActive)
            <div class="preview" style="background-image:linear-gradient(rgb(255 255 255 / 30%),rgb(255 255 255 / 30%)),url('{{ route('page-background.image') }}')">
                <div class="preview-copy"><strong>Readable text preview</strong><p>Text remains on a high-contrast surface over the selected background.</p></div>
            </div>
        @endif
        <form method="POST" action="{{ route('admin.appearance.update') }}" enctype="multipart/form-data">
            @csrf
            <label for="background-image">Background image (JPG, PNG, or WebP; maximum 2 MB)</label><br>
            <input id="background-image" type="file" name="background_image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required>
            <button type="submit">{{ $backgroundActive ? 'Change background' : 'Set background' }}</button>
        </form>
        @if($backgroundActive)
            <form method="POST" action="{{ route('admin.appearance.remove') }}">
                @csrf
                @method('DELETE')
                <button type="submit">Remove background</button>
            </form>
        @endif
    </main>
    @include('partials.footer')
    <script src="{{ asset('theme.js') }}"></script>
</body>
</html>