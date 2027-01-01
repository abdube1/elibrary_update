<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>{{ ucfirst(str_replace('_', ' ', $user->role)) }} Dashboard</title>
    <style>
        body { background: #f4f6f9; color: #263238; font-family: 'Segoe UI', sans-serif; margin: 0; padding: 24px; }
        .topbar { align-items: center; background: #1e4b8f; border-radius: 8px; color: #fff; display: flex; flex-wrap: wrap; gap: 12px; justify-content: space-between; margin-bottom: 22px; padding: 14px 22px; }
        .topbar nav { align-items: center; display: flex; flex-wrap: wrap; gap: 8px; justify-content: flex-end; }
        .topbar a { border-radius: 5px; color: #fff; padding: 8px 10px; text-decoration: none; }
        .topbar a:hover, .topbar a:focus-visible { background: rgb(255 255 255 / 14%); }
        .grid { display: grid; gap: 16px; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); }
        .card, .links { background: #fff; border-radius: 10px; box-shadow: 0 2px 8px #0000000d; padding: 20px; }
        .card { border-left: 4px solid #c79b35; }
        .card h2 { color: #68737d; font-size: 13px; margin: 0; text-transform: uppercase; }
        .card p { color: #1e4b8f; font-size: 28px; font-weight: 700; margin: 10px 0 0; }
        .metric-link { color: inherit; display: block; text-decoration: none; }
        .metric-link:focus-visible { border-radius: 10px; outline: 3px solid #e6ad32; outline-offset: 3px; }
    </style>
    @include('partials.responsive-assets')
</head>

<body>
    <header class="topbar">
        <strong>e-Library — {{ ucfirst(str_replace('_', ' ', $user->role)) }} Dashboard</strong>
        <nav>
            <a href="{{ route('catalogue') }}">Home</a>
            <a href="{{ route('dashboard') }}" aria-current="page">Dashboard</a>
            @if($user->role === 'student')
                <a href="{{ route('my.loans') }}">My Reservations &amp; Loans</a>
            @elseif($user->role === 'librarian')
                <a href="{{ route('librarian.dashboard') }}">Circulation</a>
                <a href="{{ route('books.index') }}">Manage Books</a>
                <a href="{{ route('departments.index') }}">Departments</a>
                <a href="{{ route('members.index') }}">Manage Members</a>
            @elseif($user->role === 'library_head')
                <a href="{{ route('librarian.dashboard') }}">Circulation</a>
                <a href="{{ route('books.index') }}">Manage Books</a>
                <a href="{{ route('departments.index') }}">Departments</a>
                <a href="{{ route('members.index') }}">Manage Members</a>
                <a href="{{ route('reports.index') }}">Reports</a>
            @else
                <a href="{{ route('admin.users') }}">Manage Accounts</a>
                <a href="{{ route('departments.index') }}">Departments</a>
                <a href="{{ route('admin.appearance.edit') }}">Page Appearance</a>
                <a href="{{ route('admin.audit-logs') }}">Audit Logs</a>
                <a href="{{ route('books.index') }}">Manage Books</a>
                <a href="{{ route('librarian.dashboard') }}">Circulation</a>
                <a href="{{ route('reports.index') }}">System Reports</a>
            @endif
            @include('partials.profile-link')
            <button id="theme-toggle" class="theme-btn" type="button" onclick="toggleTheme()" aria-label="Switch to dark mode" title="Switch to dark mode">
                <svg data-theme-icon="dark" aria-hidden="true" viewBox="0 0 24 24"><path d="M20.9 13A8.5 8.5 0 0 1 11 3.1 8.5 8.5 0 1 0 20.9 13Z"></path></svg>
                <svg data-theme-icon="light" aria-hidden="true" viewBox="0 0 24 24" hidden><circle cx="12" cy="12" r="4"></circle><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"></path></svg>
            </button>
        </nav>
    </header>

    <main>
        <h1>Welcome, {{ $user->name }}</h1>
        <section class="grid" aria-label="Dashboard statistics">
            @foreach($metrics as $label => $value)
                <a class="metric-link" href="{{ $metricLinks[$label] }}" aria-label="{{ $label }}: {{ $value }}. Open details">
                    <article class="card"><h2>{{ $label }}</h2><p>{{ $value }}</p></article>
                </a>
            @endforeach
        </section>
    </main>
    @include('partials.footer')
    <script src="{{ asset('theme.js') }}"></script>
</body>

</html>
