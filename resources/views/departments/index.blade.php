<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Department Management | e-Library</title>
    <style>
        :root { --background:#f4f6f9; --surface:#fff; --foreground:#263238; --brand:#1e4b8f; --border:#d9e0e8; }
        [data-theme="dark"] { --background:#121212; --surface:#1e1e2f; --foreground:#e0e0e0; --brand:#0f3460; --border:#333355; }
        body { margin:0; padding:24px; background:var(--background); color:var(--foreground); font-family:'Segoe UI',sans-serif; }
        .topbar,.panel { margin-bottom:18px; padding:18px; border-radius:8px; background:var(--surface); }
        .topbar { display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; background:var(--brand); color:#fff; }
        .topbar nav { display:flex; flex-wrap:wrap; gap:14px; }
        .topbar a { color:#fff; }
        .form-row { display:flex; flex-wrap:wrap; gap:8px; margin:10px 0; }
        input { min-width:200px; padding:9px; border:1px solid var(--border); border-radius:5px; }
        button { padding:9px 13px; border:0; border-radius:5px; background:var(--brand); color:#fff; cursor:pointer; }
        .delete-button { background:#a52222; }
        .error { color:#a52222; }
    </style>
    @include('partials.responsive-assets')
</head>
<body>
    <header class="topbar">
        <strong>Department and Program Management</strong>
        <nav>
            <a href="{{ route('dashboard') }}">Dashboard</a>
            <a href="{{ route('admin.users') }}">Manage Accounts</a>
            @include('partials.profile-link')
        </nav>
    </header>

    @if(session('success'))<p role="status">{{ session('success') }}</p>@endif
    @if(session('error'))<p role="alert" class="error">{{ session('error') }}</p>@endif
    @if($errors->any())<p role="alert" class="error">{{ $errors->first() }}</p>@endif

    <main>
        <section class="panel">
            <h1>Add Department or Program</h1>
            <form method="POST" action="{{ route('departments.store') }}" class="form-row">
                @csrf
                <input type="text" name="name" placeholder="Department or program name" required maxlength="150">
                <input type="text" name="group_name" placeholder="Group" required maxlength="100">
                <button type="submit">Add</button>
            </form>
        </section>

        @foreach($departments->groupBy('group_name') as $groupName => $groupDepartments)
            <section class="panel" aria-labelledby="group-{{ $loop->index }}">
                <h2 id="group-{{ $loop->index }}">{{ $groupName }}</h2>
                @foreach($groupDepartments as $department)
                    <div class="form-row">
                        <form method="POST" action="{{ route('departments.update', $department) }}" class="form-row">
                            @csrf
                            @method('PUT')
                            <input type="text" name="name" value="{{ $department->name }}" aria-label="Department name" required maxlength="150">
                            <input type="text" name="group_name" value="{{ $department->group_name }}" aria-label="Department group" required maxlength="100">
                            <button type="submit">Save</button>
                        </form>
                        <form method="POST" action="{{ route('departments.destroy', $department) }}" onsubmit="return confirm('Remove this department?');">
                            @csrf
                            @method('DELETE')
                            <button class="delete-button" type="submit" aria-label="Remove {{ $department->name }}">Remove</button>
                        </form>
                    </div>
                @endforeach
            </section>
        @endforeach
    </main>
    @include('partials.footer')
    <script src="{{ asset('theme.js') }}"></script>
</body>
</html>