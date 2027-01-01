<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>User Management | Admin</title>
    <style>
        :root { --bg-body:#f4f6f9; --bg-card:#fff; --text-body:#333; --border:#eee; --topbar:#1e4b8f; }
        [data-theme="dark"] { --bg-body:#121212; --bg-card:#1e1e2f; --text-body:#e0e0e0; --border:#333355; --topbar:#0f3460; }
        body { background:var(--bg-body); color:var(--text-body); font-family:'Segoe UI',sans-serif; margin:0; padding:24px; }
        .topbar { background:var(--topbar); color:#fff; padding:12px 24px; display:flex; justify-content:space-between; border-radius:8px; margin-bottom:20px; }
        .topbar a { color:#fff; text-decoration:none; margin-left:16px; font-size:14px; }
        .theme-btn { background:none; border:1px solid #fff; color:#fff; width:34px; height:34px; padding:7px; border-radius:5px; cursor:pointer; margin-left:16px; display:inline-flex; align-items:center; justify-content:center; }
        .theme-btn svg { width:18px; height:18px; fill:none; stroke:currentColor; stroke-width:1.8; stroke-linecap:round; stroke-linejoin:round; }
        .panel { background:var(--bg-card); padding:20px; border-radius:10px; margin-bottom:20px; box-shadow:0 2px 8px rgba(0,0,0,0.05); }
        .form-row { display:flex; gap:10px; flex-wrap:wrap; margin-bottom:10px; }
        input, select { padding:9px; border:1px solid #ccc; border-radius:6px; }
        .edit-form { display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:10px; margin-top:12px; }
        .edit-form label { display:flex; align-items:center; gap:8px; }
        .edit-form label input[type="checkbox"] { width:auto; }
        details { min-width:220px; }
        summary { color:#1e4b8f; cursor:pointer; }
        button { background:#1e4b8f; color:#fff; border:none; padding:9px 16px; border-radius:6px; cursor:pointer; }
        table { width:100%; border-collapse:collapse; margin-top:12px; }
        th { background:#1e4b8f; color:#fff; text-align:left; padding:10px; font-size:13px; }
        td { padding:10px; border-bottom:1px solid var(--border); font-size:14px; }
        .btn-danger { background:#b91c1c; padding:5px 10px; font-size:12px; }
        .user-row { cursor:pointer; }
        .user-row:hover, .user-row:focus { background:rgba(30,75,143,.08); outline:2px solid #1e4b8f; outline-offset:-2px; }
        .user-details-cell { padding:18px; background:var(--bg-body); }
        .row-indicator { color:#1e4b8f; font-size:18px; }
        .user-photo { width:38px; height:38px; border-radius:50%; object-fit:cover; vertical-align:middle; }
    </style>
    @include('partials.responsive-assets')
</head>
<body>
    <div class="topbar">
        <strong>🛡️ Admin — User & Role Management</strong>
        <div>
            <a href="{{ route('catalogue') }}">Home</a>
            <a href="{{ route('dashboard') }}">Dashboard</a>
            <a href="{{ route('books.index') }}">Manage Books</a>
            <a href="{{ route('departments.index') }}">Departments</a>
            <a href="{{ route('admin.appearance.edit') }}">Page Appearance</a>
            @include('partials.profile-link')
            <button id="theme-toggle" class="theme-btn" type="button" onclick="toggleTheme()" aria-label="Switch to dark mode" title="Switch to dark mode">
                <svg data-theme-icon="dark" aria-hidden="true" viewBox="0 0 24 24"><path d="M20.9 13A8.5 8.5 0 0 1 11 3.1 8.5 8.5 0 1 0 20.9 13Z"></path></svg>
                <svg data-theme-icon="light" aria-hidden="true" viewBox="0 0 24 24" hidden><circle cx="12" cy="12" r="4"></circle><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"></path></svg>
            </button>
        </div>
    </div>

    @if(session('success')) <div style="background:#d4f5e4; color:#157347; padding:10px; margin-bottom:15px; border-radius:6px;">{{ session('success') }}</div> @endif
    @if(session('error')) <div style="background:#fee2e2; color:#b91c1c; padding:10px; margin-bottom:15px; border-radius:6px;">{{ session('error') }}</div> @endif
    @if($errors->any()) <div style="background:#fee2e2; color:#b91c1c; padding:10px; margin-bottom:15px; border-radius:6px;">{{ $errors->first() }}</div> @endif

    <div class="panel">
        <h3>➕ Create User Account</h3>
        <form method="POST" action="{{ route('admin.users.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="form-row">
                <input type="text" name="name" placeholder="Full Name" value="{{ old('name') }}" required>
                <input type="email" name="email" placeholder="Email" value="{{ old('email') }}" required>
                <input type="password" name="password" placeholder="Password" required>
                <input type="text" name="member_id" placeholder="ID (e.g. LIB-002 / STU-102)" value="{{ old('member_id') }}" required>
                <input type="text" name="national_id" placeholder="Fayda National ID (required for students)" value="{{ old('national_id') }}" inputmode="numeric" autocomplete="off">
                <select name="department" aria-label="Department">
                    <option value="">Select department</option>
                    @include('partials.department-options')
                </select>
                @include('partials.phone-country-field', ['phoneFieldId' => 'admin-create', 'phoneValue' => old('phone')])
                <label for="admin-create-profile-photo">Profile photo</label>
                <input id="admin-create-profile-photo" type="file" name="profile_photo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                <select name="role" required>
                    <option value="student">Student / Member</option>
                    <option value="librarian">Librarian</option>
                    <option value="library_head">Library Head</option>
                    <option value="admin">Admin</option>
                    <option value="library_security">Library Security / Police</option>
                    <option value="cleaner">Cleaner</option>
                    <option value="cashier">Cashier</option>
                    <option value="delivery_person">Delivery Person</option>
                    <option value="author">Author</option>
                </select>
                <input type="hidden" name="is_active" value="1">
                <button type="submit">Create User</button>
            </div>
        </form>
    </div>

    <div class="panel">
        <h3>👥 Registered Users</h3>
        <form method="GET" action="{{ route('admin.users') }}" class="form-row" role="search">
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Search name, email, member ID, or phone" aria-label="Search users">
            <select name="role" aria-label="Filter by role">
                <option value="">All roles</option>
                <option value="staff" @selected(request('role') === 'staff')>All staff</option>
                <option value="student" @selected(request('role') === 'student')>Student / Member</option>
                <option value="librarian" @selected(request('role') === 'librarian')>Librarian</option>
                <option value="library_head" @selected(request('role') === 'library_head')>Library Head</option>
                <option value="admin" @selected(request('role') === 'admin')>Admin</option>
                <option value="delivery_person" @selected(request('role') === 'delivery_person')>Delivery Person</option>
                <option value="library_security" @selected(request('role') === 'library_security')>Library Security / Police</option>
                <option value="cleaner" @selected(request('role') === 'cleaner')>Cleaner</option>
                <option value="cashier" @selected(request('role') === 'cashier')>Cashier</option>
                <option value="author" @selected(request('role') === 'author')>Author</option>
            </select>
            <select name="status" aria-label="Filter by status">
                <option value="">All statuses</option>
                <option value="active" @selected(request('status') === 'active')>Active</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                <option value="pending" @selected(request('status') === 'pending')>Pending approval</option>
            </select>
            <button type="submit">Search</button>
            @if(request()->hasAny(['search', 'role', 'status']))
                <a href="{{ route('admin.users') }}">Clear filters</a>
            @endif
        </form>
        <table>
            <thead>
                <tr><th>Photo</th><th>Name</th><th>Email</th><th>Member ID</th><th>Role</th><th>Status</th><th aria-label="Details"></th></tr>
            </thead>
            <tbody>
                @foreach($users as $u)
                <tr class="user-row" tabindex="0" role="button" aria-expanded="false"
                    aria-label="Show account details for {{ $u->name }}" aria-controls="user-details-{{ $u->id }}"
                    data-details-row="user-details-{{ $u->id }}">
                    <td>
                        @if($u->profile_photo_path)
                            <img class="user-photo" src="{{ route('admin.users.photo', $u) }}" alt="{{ $u->name }} profile photo">
                        @else
                            <span class="user-photo" aria-label="No profile photo">—</span>
                        @endif
                    </td>
                    <td>{{ $u->name }}</td>
                    <td>{{ $u->email }}</td>
                    <td>{{ $u->member_id }}</td>
                    <td><strong>{{ strtoupper(str_replace('_',' ', $u->role)) }}</strong></td>
                    <td>{{ $u->approval_status === 'pending' ? 'Pending approval' : ($u->is_active ? 'Active' : 'Inactive') }}</td>
                    <td><span class="row-indicator" aria-hidden="true">⌄</span></td>
                </tr>
                <tr id="user-details-{{ $u->id }}" hidden>
                    <td class="user-details-cell" colspan="7">
                        <form class="edit-form" method="POST" action="{{ route('admin.users.update', $u) }}" enctype="multipart/form-data">
                            @csrf
                            @method('PUT')
                            <input type="text" name="name" aria-label="Name" value="{{ $u->name }}" required>
                            <input type="email" name="email" aria-label="Email" value="{{ $u->email }}" required>
                            <input type="text" name="member_id" aria-label="Member ID" value="{{ $u->member_id }}" required>
                            <select name="department" aria-label="Department">
                                <option value="">No department</option>
                                @include('partials.department-options', ['selectedDepartment' => $u->department])
                            </select>
                            @include('partials.phone-country-field', [
                                'phoneFieldId' => 'admin-user-' . $u->id,
                                'phoneValue' => $u->phone,
                                'selectedPhoneCountry' => $u->phone_country ?? 'Ethiopia',
                                'selectedPhoneCountryCode' => $u->phone_country_code ?? '+251',
                                'useOldPhoneInput' => false,
                            ])
                            @if($u->profile_photo_path)
                                <img class="user-photo" src="{{ route('admin.users.photo', $u) }}" alt="Current profile photo for {{ $u->name }}">
                            @endif
                            <label>
                                Profile photo
                                <input type="file" name="profile_photo" aria-label="Profile photo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                            </label>
                            @if($u->is(auth()->user()))
                                <input type="hidden" name="role" value="{{ $u->role }}">
                                <select aria-label="Role" disabled>
                            @else
                                <select name="role" aria-label="Role" required>
                            @endif
                                <option value="student" @selected($u->role === 'student')>Student / Member</option>
                                <option value="librarian" @selected($u->role === 'librarian')>Librarian</option>
                                <option value="library_head" @selected($u->role === 'library_head')>Library Head</option>
                                <option value="admin" @selected($u->role === 'admin')>Admin</option>
                                <option value="delivery_person" @selected($u->role === 'delivery_person')>Delivery Person</option>
                                <option value="library_security" @selected($u->role === 'library_security')>Library Security / Police</option>
                                <option value="cleaner" @selected($u->role === 'cleaner')>Cleaner</option>
                                <option value="cashier" @selected($u->role === 'cashier')>Cashier</option>
                                <option value="author" @selected($u->role === 'author')>Author</option>
                            </select>
                            <input type="password" name="password" aria-label="New password" placeholder="New password (optional)" autocomplete="new-password">
                            <input type="password" name="password_confirmation" aria-label="Confirm new password" placeholder="Confirm new password" autocomplete="new-password">
                            @if($u->is(auth()->user()))
                                <input type="hidden" name="is_active" value="{{ (int) $u->is_active }}">
                                <label><input type="checkbox" @checked($u->is_active) disabled> Active</label>
                            @else
                                <input type="hidden" name="is_active" value="0">
                                <label><input type="checkbox" name="is_active" value="1" @checked($u->is_active)> Active</label>
                            @endif
                            <button type="submit">Save changes</button>
                        </form>
                        @if($u->role === 'student' && $u->approval_status === 'pending')
                            <form method="POST" action="{{ route('members.approve', $u) }}">
                                @csrf
                                <button type="submit">Approve account</button>
                            </form>
                        @endif
                        @if(!$u->is(auth()->user()))
                            <form method="POST" action="{{ route('admin.users.destroy', $u) }}" onsubmit="return confirm('Delete this user?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-danger" aria-label="Delete {{ $u->name }}" title="Delete user">🗑</button>
                            </form>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        {{ $users->links() }}
    </div>
    @include('partials.footer')
    <script src="{{ asset('theme.js') }}"></script>
    <script>
        document.querySelectorAll('[data-details-row]').forEach((row) => {
            const toggleDetails = () => {
                const details = document.getElementById(row.dataset.detailsRow);
                details.hidden = !details.hidden;
                row.setAttribute('aria-expanded', String(!details.hidden));
            };

            row.addEventListener('click', toggleDetails);
            row.addEventListener('keydown', (event) => {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    toggleDetails();
                }
            });
        });
    </script>
</body>
</html>