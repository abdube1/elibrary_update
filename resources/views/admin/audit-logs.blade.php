<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Audit Logs | e-Library</title>
    <style>
        body { background:#f4f6f9; color:#263238; font-family:'Segoe UI',sans-serif; margin:0; padding:24px; }
        .topbar, .panel { background:#fff; border-radius:8px; margin-bottom:18px; padding:16px 22px; }
        .topbar { align-items:center; background:#1e4b8f; color:#fff; display:flex; justify-content:space-between; }
        .topbar a { color:#fff; margin-left:16px; text-decoration:none; }
        .panel { overflow-x:auto; }
        form { align-items:end; display:flex; flex-wrap:wrap; gap:12px; }
        label { display:grid; gap:5px; }
        input, button { border:1px solid #ccc; border-radius:5px; padding:8px; }
        button { background:#1e4b8f; color:#fff; cursor:pointer; }
        table { border-collapse:collapse; min-width:700px; width:100%; }
        th, td { border-bottom:1px solid #e5e7eb; padding:10px; text-align:left; vertical-align:top; }
        th { background:#1e4b8f; color:#fff; }
        pre { margin:0; white-space:pre-wrap; word-break:break-word; }
    </style>
    @include('partials.responsive-assets')
</head>

<body>
    <header class="topbar">
        <strong>e-Library — Audit Logs</strong>
        <nav>
            <a href="{{ route('dashboard.admin') }}">Dashboard</a>
            <a href="{{ route('admin.users') }}">Manage accounts</a>
            @include('partials.profile-link')
        </nav>
    </header>

    <section class="panel">
        <form method="GET" action="{{ route('admin.audit-logs') }}">
            <label>Action <input type="text" name="action" value="{{ $filters['action'] ?? '' }}" maxlength="100"></label>
            <label>From <input type="date" name="from" value="{{ $filters['from'] ?? '' }}"></label>
            <label>To <input type="date" name="to" value="{{ $filters['to'] ?? '' }}"></label>
            <button type="submit">Filter logs</button>
            <a href="{{ route('admin.audit-logs') }}">Clear filters</a>
        </form>
    </section>

    <section class="panel">
        <table>
            <thead>
                <tr><th>Date</th><th>Actor</th><th>Role</th><th>Action</th><th>Subject</th><th>Details</th></tr>
            </thead>
            <tbody>
                @forelse($auditLogs as $auditLog)
                    <tr>
                        <td>{{ $auditLog->created_at->format('Y-m-d H:i:s') }}</td>
                        <td>{{ $auditLog->actor?->name ?? 'Deleted account' }}</td>
                        <td>{{ $auditLog->actor_role ?? 'System' }}</td>
                        <td>{{ $auditLog->action }}</td>
                        <td>{{ $auditLog->subject_type ?? '—' }}{{ $auditLog->subject_id ? ' #'.$auditLog->subject_id : '' }}</td>
                        <td><pre>{{ json_encode($auditLog->metadata ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre></td>
                    </tr>
                @empty
                    <tr><td colspan="6">No audit events match these filters.</td></tr>
                @endforelse
            </tbody>
        </table>
        {{ $auditLogs->links() }}
    </section>

    @include('partials.footer')
</body>

</html>
