<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Library Members</title>
    <style>
        :root { --bg-body:#f4f6f9; --bg-card:#fff; --text-body:#333; --border:#eee; --topbar:#1e4b8f; }
        [data-theme="dark"] { --bg-body:#121212; --bg-card:#1e1e2f; --text-body:#e0e0e0; --border:#333355; --topbar:#0f3460; }
        body { background:var(--bg-body); color:var(--text-body); font-family:'Segoe UI',sans-serif; margin:0; padding:24px; }
        .topbar { background:var(--topbar); color:#fff; padding:12px 24px; display:flex; justify-content:space-between; align-items:center; border-radius:8px; margin-bottom:20px; }
        .topbar a { color:#fff; text-decoration:none; margin-left:16px; font-size:14px; }
        .panel { background:var(--bg-card); padding:20px; border-radius:10px; margin-bottom:20px; box-shadow:0 2px 8px rgba(0,0,0,0.05); }
        .form-row { display:flex; gap:10px; flex-wrap:wrap; margin-bottom:10px; }
        input { padding:9px; border:1px solid #ccc; border-radius:6px; }
        button { background:#1e4b8f; color:#fff; border:none; padding:9px 16px; border-radius:6px; cursor:pointer; }
        table { width:100%; border-collapse:collapse; margin-top:12px; }
        th { background:#1e4b8f; color:#fff; text-align:left; padding:10px; font-size:13px; }
        td { padding:10px; border-bottom:1px solid var(--border); font-size:14px; }
        .edit-form { display:grid; grid-template-columns:repeat(auto-fit, minmax(160px, 1fr)); gap:8px; }
        .edit-form label { display:flex; align-items:center; gap:8px; }
    </style>
    @include('partials.responsive-assets')
</head>

<body>
    <header class="topbar">
        <strong>Library Member Management</strong>
        <nav>
            <a href="{{ route('dashboard') }}">Dashboard</a>
            <a href="{{ route('catalogue') }}">Home</a>
            @include('partials.profile-link')
        </nav>
    </header>

    @if(session('success'))
        <p role="status">{{ session('success') }}</p>
    @endif
    @if(session('error'))
        <p role="alert">{{ session('error') }}</p>
    @endif
    @if($errors->any())
        <p role="alert">{{ $errors->first() }}</p>
    @endif

    <section class="panel">
        <h1>Register a Library Member</h1>
        <form method="POST" action="{{ route('members.store') }}">
            @csrf
            <div class="form-row">
                <input type="text" name="name" placeholder="Full name" value="{{ old('name') }}" required>
                <input type="email" name="email" placeholder="Email" value="{{ old('email') }}" required>
                <input type="password" name="password" placeholder="Temporary password" required>
                <input type="text" name="member_id" placeholder="Member ID" value="{{ old('member_id') }}" required>
                @include('partials.phone-country-field', ['phoneFieldId' => 'member-create', 'phoneValue' => old('phone')])
                <button type="submit">Register member</button>
            </div>
        </form>
    </section>

    <section class="panel">
        <h2>Registered Members</h2>
        <table>
            <thead>
                <tr><th>Name</th><th>Email</th><th>Member ID</th><th>Status</th><th>Manage</th></tr>
            </thead>
            <tbody>
                @forelse($members as $member)
                    <tr>
                        <td>{{ $member->name }}</td>
                        <td>{{ $member->email }}</td>
                        <td>{{ $member->member_id }}@if($member->national_id)<br><small>National ID ending {{ substr($member->national_id, -4) }}</small>@endif</td>
                        <td>
                            @if($member->approval_status === 'pending')
                                Pending approval
                                <form method="POST" action="{{ route('members.approve', $member) }}">
                                    @csrf
                                    <button type="submit">Approve account</button>
                                </form>
                            @else
                                {{ $member->is_active ? 'Active' : 'Inactive' }}
                            @endif
                        </td>
                        <td>
                            <details>
                                <summary>Edit member</summary>
                                <form class="edit-form" method="POST" action="{{ route('members.update', $member) }}">
                                    @csrf
                                    @method('PUT')
                                    <input type="text" name="name" aria-label="Name" value="{{ $member->name }}" required>
                                    <input type="email" name="email" aria-label="Email" value="{{ $member->email }}" required>
                                    <input type="text" name="member_id" aria-label="Member ID" value="{{ $member->member_id }}" required>
                                    @include('partials.phone-country-field', [
                                        'phoneFieldId' => 'member-' . $member->id,
                                        'phoneValue' => $member->phone,
                                        'selectedPhoneCountry' => $member->phone_country ?? 'Ethiopia',
                                        'selectedPhoneCountryCode' => $member->phone_country_code ?? '+251',
                                        'useOldPhoneInput' => false,
                                    ])
                                    <input type="password" name="password" aria-label="New password" placeholder="New password (optional)" autocomplete="new-password">
                                    <input type="password" name="password_confirmation" aria-label="Confirm new password" placeholder="Confirm new password" autocomplete="new-password">
                                    <input type="hidden" name="is_active" value="0">
                                    <label><input type="checkbox" name="is_active" value="1" @checked($member->is_active)> Active</label>
                                    <button type="submit">Save member</button>
                                </form>
                            </details>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5">No registered members.</td></tr>
                @endforelse
            </tbody>
        </table>
        {{ $members->links() }}
    </section>
    @include('partials.footer')
    <script src="{{ asset('theme.js') }}"></script>
</body>

</html>
