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
    <?php echo $__env->make('partials.responsive-assets', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</head>
<body>
    <div class="topbar">
        <strong>🛡️ Admin — User & Role Management</strong>
        <div>
            <a href="<?php echo e(route('catalogue')); ?>">Home</a>
            <a href="<?php echo e(route('dashboard')); ?>">Dashboard</a>
            <a href="<?php echo e(route('books.index')); ?>">Manage Books</a>
            <a href="<?php echo e(route('departments.index')); ?>">Departments</a>
            <a href="<?php echo e(route('admin.appearance.edit')); ?>">Page Appearance</a>
            <?php echo $__env->make('partials.profile-link', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <button id="theme-toggle" class="theme-btn" type="button" onclick="toggleTheme()" aria-label="Switch to dark mode" title="Switch to dark mode">
                <svg data-theme-icon="dark" aria-hidden="true" viewBox="0 0 24 24"><path d="M20.9 13A8.5 8.5 0 0 1 11 3.1 8.5 8.5 0 1 0 20.9 13Z"></path></svg>
                <svg data-theme-icon="light" aria-hidden="true" viewBox="0 0 24 24" hidden><circle cx="12" cy="12" r="4"></circle><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"></path></svg>
            </button>
        </div>
    </div>

    <?php if(session('success')): ?> <div style="background:#d4f5e4; color:#157347; padding:10px; margin-bottom:15px; border-radius:6px;"><?php echo e(session('success')); ?></div> <?php endif; ?>
    <?php if(session('error')): ?> <div style="background:#fee2e2; color:#b91c1c; padding:10px; margin-bottom:15px; border-radius:6px;"><?php echo e(session('error')); ?></div> <?php endif; ?>
    <?php if($errors->any()): ?> <div style="background:#fee2e2; color:#b91c1c; padding:10px; margin-bottom:15px; border-radius:6px;"><?php echo e($errors->first()); ?></div> <?php endif; ?>

    <div class="panel">
        <h3>➕ Create User Account</h3>
        <form method="POST" action="<?php echo e(route('admin.users.store')); ?>" enctype="multipart/form-data">
            <?php echo csrf_field(); ?>
            <div class="form-row">
                <input type="text" name="name" placeholder="Full Name" value="<?php echo e(old('name')); ?>" required>
                <input type="email" name="email" placeholder="Email" value="<?php echo e(old('email')); ?>" required>
                <input type="password" name="password" placeholder="Password" required>
                <input type="text" name="member_id" placeholder="ID (e.g. LIB-002 / STU-102)" value="<?php echo e(old('member_id')); ?>" required>
                <input type="text" name="national_id" placeholder="Fayda National ID (required for students)" value="<?php echo e(old('national_id')); ?>" inputmode="numeric" autocomplete="off">
                <select name="department" aria-label="Department">
                    <option value="">Select department</option>
                    <?php echo $__env->make('partials.department-options', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                </select>
                <?php echo $__env->make('partials.phone-country-field', ['phoneFieldId' => 'admin-create', 'phoneValue' => old('phone')], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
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
        <form method="GET" action="<?php echo e(route('admin.users')); ?>" class="form-row" role="search">
            <input type="search" name="search" value="<?php echo e(request('search')); ?>" placeholder="Search name, email, member ID, or phone" aria-label="Search users">
            <select name="role" aria-label="Filter by role">
                <option value="">All roles</option>
                <option value="staff" <?php if(request('role') === 'staff'): echo 'selected'; endif; ?>>All staff</option>
                <option value="student" <?php if(request('role') === 'student'): echo 'selected'; endif; ?>>Student / Member</option>
                <option value="librarian" <?php if(request('role') === 'librarian'): echo 'selected'; endif; ?>>Librarian</option>
                <option value="library_head" <?php if(request('role') === 'library_head'): echo 'selected'; endif; ?>>Library Head</option>
                <option value="admin" <?php if(request('role') === 'admin'): echo 'selected'; endif; ?>>Admin</option>
                <option value="delivery_person" <?php if(request('role') === 'delivery_person'): echo 'selected'; endif; ?>>Delivery Person</option>
                <option value="library_security" <?php if(request('role') === 'library_security'): echo 'selected'; endif; ?>>Library Security / Police</option>
                <option value="cleaner" <?php if(request('role') === 'cleaner'): echo 'selected'; endif; ?>>Cleaner</option>
                <option value="cashier" <?php if(request('role') === 'cashier'): echo 'selected'; endif; ?>>Cashier</option>
                <option value="author" <?php if(request('role') === 'author'): echo 'selected'; endif; ?>>Author</option>
            </select>
            <select name="status" aria-label="Filter by status">
                <option value="">All statuses</option>
                <option value="active" <?php if(request('status') === 'active'): echo 'selected'; endif; ?>>Active</option>
                <option value="inactive" <?php if(request('status') === 'inactive'): echo 'selected'; endif; ?>>Inactive</option>
                <option value="pending" <?php if(request('status') === 'pending'): echo 'selected'; endif; ?>>Pending approval</option>
            </select>
            <button type="submit">Search</button>
            <?php if(request()->hasAny(['search', 'role', 'status'])): ?>
                <a href="<?php echo e(route('admin.users')); ?>">Clear filters</a>
            <?php endif; ?>
        </form>
        <table>
            <thead>
                <tr><th>Photo</th><th>Name</th><th>Email</th><th>Member ID</th><th>Role</th><th>Status</th><th aria-label="Details"></th></tr>
            </thead>
            <tbody>
                <?php $__currentLoopData = $users; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $u): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr class="user-row" tabindex="0" role="button" aria-expanded="false"
                    aria-label="Show account details for <?php echo e($u->name); ?>" aria-controls="user-details-<?php echo e($u->id); ?>"
                    data-details-row="user-details-<?php echo e($u->id); ?>">
                    <td>
                        <?php if($u->profile_photo_path): ?>
                            <img class="user-photo" src="<?php echo e(route('admin.users.photo', $u)); ?>" alt="<?php echo e($u->name); ?> profile photo">
                        <?php else: ?>
                            <span class="user-photo" aria-label="No profile photo">—</span>
                        <?php endif; ?>
                    </td>
                    <td><?php echo e($u->name); ?></td>
                    <td><?php echo e($u->email); ?></td>
                    <td><?php echo e($u->member_id); ?></td>
                    <td><strong><?php echo e(strtoupper(str_replace('_',' ', $u->role))); ?></strong></td>
                    <td><?php echo e($u->approval_status === 'pending' ? 'Pending approval' : ($u->is_active ? 'Active' : 'Inactive')); ?></td>
                    <td><span class="row-indicator" aria-hidden="true">⌄</span></td>
                </tr>
                <tr id="user-details-<?php echo e($u->id); ?>" hidden>
                    <td class="user-details-cell" colspan="7">
                        <form class="edit-form" method="POST" action="<?php echo e(route('admin.users.update', $u)); ?>" enctype="multipart/form-data">
                            <?php echo csrf_field(); ?>
                            <?php echo method_field('PUT'); ?>
                            <input type="text" name="name" aria-label="Name" value="<?php echo e($u->name); ?>" required>
                            <input type="email" name="email" aria-label="Email" value="<?php echo e($u->email); ?>" required>
                            <input type="text" name="member_id" aria-label="Member ID" value="<?php echo e($u->member_id); ?>" required>
                            <select name="department" aria-label="Department">
                                <option value="">No department</option>
                                <?php echo $__env->make('partials.department-options', ['selectedDepartment' => $u->department], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                            </select>
                            <?php echo $__env->make('partials.phone-country-field', [
                                'phoneFieldId' => 'admin-user-' . $u->id,
                                'phoneValue' => $u->phone,
                                'selectedPhoneCountry' => $u->phone_country ?? 'Ethiopia',
                                'selectedPhoneCountryCode' => $u->phone_country_code ?? '+251',
                                'useOldPhoneInput' => false,
                            ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                            <?php if($u->profile_photo_path): ?>
                                <img class="user-photo" src="<?php echo e(route('admin.users.photo', $u)); ?>" alt="Current profile photo for <?php echo e($u->name); ?>">
                            <?php endif; ?>
                            <label>
                                Profile photo
                                <input type="file" name="profile_photo" aria-label="Profile photo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                            </label>
                            <?php if($u->is(auth()->user())): ?>
                                <input type="hidden" name="role" value="<?php echo e($u->role); ?>">
                                <select aria-label="Role" disabled>
                            <?php else: ?>
                                <select name="role" aria-label="Role" required>
                            <?php endif; ?>
                                <option value="student" <?php if($u->role === 'student'): echo 'selected'; endif; ?>>Student / Member</option>
                                <option value="librarian" <?php if($u->role === 'librarian'): echo 'selected'; endif; ?>>Librarian</option>
                                <option value="library_head" <?php if($u->role === 'library_head'): echo 'selected'; endif; ?>>Library Head</option>
                                <option value="admin" <?php if($u->role === 'admin'): echo 'selected'; endif; ?>>Admin</option>
                                <option value="delivery_person" <?php if($u->role === 'delivery_person'): echo 'selected'; endif; ?>>Delivery Person</option>
                                <option value="library_security" <?php if($u->role === 'library_security'): echo 'selected'; endif; ?>>Library Security / Police</option>
                                <option value="cleaner" <?php if($u->role === 'cleaner'): echo 'selected'; endif; ?>>Cleaner</option>
                                <option value="cashier" <?php if($u->role === 'cashier'): echo 'selected'; endif; ?>>Cashier</option>
                                <option value="author" <?php if($u->role === 'author'): echo 'selected'; endif; ?>>Author</option>
                            </select>
                            <input type="password" name="password" aria-label="New password" placeholder="New password (optional)" autocomplete="new-password">
                            <input type="password" name="password_confirmation" aria-label="Confirm new password" placeholder="Confirm new password" autocomplete="new-password">
                            <?php if($u->is(auth()->user())): ?>
                                <input type="hidden" name="is_active" value="<?php echo e((int) $u->is_active); ?>">
                                <label><input type="checkbox" <?php if($u->is_active): echo 'checked'; endif; ?> disabled> Active</label>
                            <?php else: ?>
                                <input type="hidden" name="is_active" value="0">
                                <label><input type="checkbox" name="is_active" value="1" <?php if($u->is_active): echo 'checked'; endif; ?>> Active</label>
                            <?php endif; ?>
                            <button type="submit">Save changes</button>
                        </form>
                        <?php if($u->role === 'student' && $u->approval_status === 'pending'): ?>
                            <form method="POST" action="<?php echo e(route('members.approve', $u)); ?>">
                                <?php echo csrf_field(); ?>
                                <button type="submit">Approve account</button>
                            </form>
                        <?php endif; ?>
                        <?php if(!$u->is(auth()->user())): ?>
                            <form method="POST" action="<?php echo e(route('admin.users.destroy', $u)); ?>" onsubmit="return confirm('Delete this user?');">
                                <?php echo csrf_field(); ?>
                                <?php echo method_field('DELETE'); ?>
                                <button type="submit" class="btn-danger" aria-label="Delete <?php echo e($u->name); ?>" title="Delete user">🗑</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tbody>
        </table>
        <?php echo e($users->links()); ?>

    </div>
    <?php echo $__env->make('partials.footer', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <script src="<?php echo e(asset('theme.js')); ?>"></script>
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
</html><?php /**PATH C:\xampp\htdocs\elibrary_update\resources\views/admin/users.blade.php ENDPATH**/ ?>