<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Department;
use App\Models\DigitalAccessLog;
use App\Models\User;
use App\Rules\ValidPhoneNumber;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminUserController extends Controller
{
    public function index(Request $request): View
    {
        $query = User::query();

        if ($request->filled('search')) {
            $search = $request->string('search')->trim()->toString();
            $query->where(function (Builder $builder) use ($search): void {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('member_id', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->input('role') === 'staff') {
            $query->whereIn('role', ['librarian', 'library_head', 'delivery_person', 'library_security', 'cleaner', 'cashier']);
        } elseif (in_array($request->input('role'), ['student', 'librarian', 'library_head', 'admin', 'delivery_person', 'library_security', 'cleaner', 'cashier', 'author'], true)) {
            $query->where('role', $request->input('role'));
        }

        if ($request->input('status') === 'inactive') {
            $query->where('is_active', false);
        } elseif ($request->input('status') === 'pending') {
            $query->where('approval_status', 'pending');
        } elseif ($request->input('status') === 'active') {
            $query->where('is_active', true);
        }

        $users = $query->orderBy('role')->latest()->paginate(15)->withQueryString();
        $departments = Department::query()->orderBy('group_name')->orderBy('name')->get();

        return view('admin.users', compact('users', 'departments'));
    }

    public function members(): View
    {
        $members = User::query()
            ->where('role', 'student')
            ->orderBy('name')
            ->paginate(20);

        return view('members.index', compact('members'));
    }

    public function storeMember(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'member_id' => ['required', 'unique:users,member_id'],
            'phone' => ['nullable', 'string', 'max:30', 'unique:users,phone', new ValidPhoneNumber],
            'phone_country' => ['nullable', 'string', 'max:100'],
            'phone_country_code' => ['nullable', 'regex:/^\\+[1-9]\\d{0,2}$/'],
        ]);

        $member = User::create([
            ...$data,
            'password' => Hash::make($data['password']),
            'role' => 'student',
            'is_active' => true,
            'approval_status' => 'approved',
        ]);

        AuditLog::create([
            'actor_id' => auth()->id(),
            'action' => 'member.created',
            'subject_type' => User::class,
            'subject_id' => $member->id,
            'metadata' => ['role' => $member->role],
        ]);

        return back()->with('success', 'Library member account created successfully.');
    }

    public function updateMember(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role === 'student', 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
            'member_id' => ['required', Rule::unique('users', 'member_id')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30', Rule::unique('users', 'phone')->ignore($user->id), new ValidPhoneNumber],
            'phone_country' => ['nullable', 'string', 'max:100'],
            'phone_country_code' => ['nullable', 'regex:/^\\+[1-9]\\d{0,2}$/'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if (filled($data['password'] ?? null)) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $previousIsActive = $user->is_active;
        $data['is_active'] = $request->boolean('is_active');
        if ($user->approval_status === 'pending' && $data['is_active']) {
            $data['approval_status'] = 'approved';
        }
        $user->update($data);

        AuditLog::create([
            'actor_id' => auth()->id(),
            'action' => 'member.updated',
            'subject_type' => User::class,
            'subject_id' => $user->id,
            'metadata' => [
                'is_active_before' => $previousIsActive,
                'is_active_after' => $user->is_active,
            ],
        ]);

        return back()->with('success', 'Library member account updated successfully.');
    }

    public function approveMember(User $user): RedirectResponse
    {
        abort_unless($user->role === 'student', 404);

        if ($user->approval_status !== 'pending') {
            return back()->with('error', 'This student account is not awaiting approval.');
        }

        $user->update([
            'approval_status' => 'approved',
            'is_active' => true,
        ]);

        AuditLog::create([
            'actor_id' => auth()->id(),
            'action' => 'member.approved',
            'subject_type' => User::class,
            'subject_id' => $user->id,
            'metadata' => ['approval_status' => 'approved'],
        ]);

        return back()->with('success', 'Student account approved. They can now sign in.');
    }

    public function store(Request $request): RedirectResponse
    {
        if ($request->filled('national_id')) {
            $request->merge(['national_id' => preg_replace('/[\\s-]/', '', (string) $request->input('national_id'))]);
        }

        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'role' => 'required|in:student,librarian,library_head,admin,delivery_person,library_security,cleaner,cashier,author',
            'member_id' => 'required|unique:users,member_id',
            'department' => ['required_if:role,student', 'nullable', 'string', 'exists:departments,name'],
            'national_id' => ['required_if:role,student', 'nullable', 'digits:12', function (string $attribute, mixed $value, \Closure $fail): void {
                if (filled($value) && User::where('national_id_hash', User::hashNationalId($value))->exists()) {
                    $fail('This National ID is already registered.');
                }
            }],
            'phone' => ['nullable', 'string', 'max:30', 'unique:users,phone', new ValidPhoneNumber],
            'phone_country' => ['required_with:phone', 'nullable', 'string', 'max:100'],
            'phone_country_code' => ['nullable', 'regex:/^\\+[1-9]\\d{0,2}$/'],
            'profile_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ]);

        $profilePhotoPath = null;
        if ($request->hasFile('profile_photo')) {
            $profilePhotoPath = $request->file('profile_photo')->store('profile-photos', 'local');

            if ($profilePhotoPath === false) {
                throw new RuntimeException('Unable to store the user profile photo.');
            }
        }

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => $data['role'],
            'member_id' => $data['member_id'],
            'phone' => $data['phone'] ?? null,
            'phone_country' => $data['phone_country'] ?? null,
            'phone_country_code' => $data['phone_country_code'] ?? null,
            'is_active' => true,
            'approval_status' => 'approved',
            'department' => $data['department'] ?? null,
        ]);

        if (filled($data['national_id'] ?? null)) {
            $user->national_id = $data['national_id'];
            $user->national_id_hash = User::hashNationalId($data['national_id']);
        }
        if ($profilePhotoPath !== null) {
            $user->profile_photo_path = $profilePhotoPath;
        }
        if ($profilePhotoPath !== null || filled($data['national_id'] ?? null)) {
            $user->save();
        }

        AuditLog::create([
            'actor_id' => auth()->id(),
            'action' => 'user.created',
            'subject_type' => User::class,
            'subject_id' => $user->id,
            'metadata' => ['role' => $user->role],
        ]);

        return back()->with('success', 'User account created successfully.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => 'nullable|string|min:6|confirmed',
            'role' => 'required|in:student,librarian,library_head,admin,delivery_person,library_security,cleaner,cashier,author',
            'member_id' => ['required', Rule::unique('users', 'member_id')->ignore($user->id)],
            'department' => ['nullable', 'string', 'exists:departments,name'],
            'phone' => ['nullable', 'string', 'max:30', Rule::unique('users', 'phone')->ignore($user->id), new ValidPhoneNumber],
            'phone_country' => 'nullable|string|max:100',
            'phone_country_code' => ['nullable', 'regex:/^\\+[1-9]\\d{0,2}$/'],
            'is_active' => 'nullable|boolean',
            'profile_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ]);

        if ($user->is(auth()->user()) && $data['role'] !== $user->role) {
            return back()->with('error', 'You cannot change your own role.');
        }

        if ($user->is(auth()->user()) && ! $request->boolean('is_active')) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }

        $previousRole = $user->role;
        $previousIsActive = $user->is_active;
        $oldPhotoPath = $user->profile_photo_path;
        $newPhotoPath = null;

        if ($request->hasFile('profile_photo')) {
            $newPhotoPath = $request->file('profile_photo')->store('profile-photos', 'local');

            if ($newPhotoPath === false) {
                throw new RuntimeException('Unable to store the user profile photo.');
            }
        }

        if (filled($data['password'] ?? null)) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $data['phone'] = $data['phone'] ?? null;
        $data['is_active'] = $request->boolean('is_active');
        if ($user->approval_status === 'pending' && $data['is_active']) {
            $data['approval_status'] = 'approved';
        }
        $user->update($data);

        if ($newPhotoPath !== null) {
            $user->profile_photo_path = $newPhotoPath;
            $user->save();
        }

        AuditLog::create([
            'actor_id' => auth()->id(),
            'action' => 'user.updated',
            'subject_type' => User::class,
            'subject_id' => $user->id,
            'metadata' => [
                'role_before' => $previousRole,
                'role_after' => $user->role,
                'is_active_before' => $previousIsActive,
                'is_active_after' => $user->is_active,
                'profile_photo_updated' => $newPhotoPath !== null,
            ],
        ]);

        if ($newPhotoPath !== null && $oldPhotoPath !== null) {
            Storage::disk('local')->delete($oldPhotoPath);
        }

        return back()->with('success', 'User account updated successfully.');
    }

    public function photo(User $user): StreamedResponse
    {
        $photoPath = $user->profile_photo_path;

        abort_if($photoPath === null || ! Storage::disk('local')->exists($photoPath), 404);

        return Storage::disk('local')->response($photoPath, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->is(auth()->user())) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        if (
            $user->loans()->exists()
            || $user->reservations()->exists()
            || $user->fines()->exists()
            || DigitalAccessLog::where('user_id', $user->id)->exists()
        ) {
            return back()->with('error', 'This account has library history and cannot be deleted. Deactivate it instead.');
        }

        AuditLog::create([
            'actor_id' => auth()->id(),
            'action' => 'user.deleted',
            'subject_type' => User::class,
            'subject_id' => $user->id,
            'metadata' => ['role' => $user->role],
        ]);
        $user->delete();

        return back()->with('success', 'User deleted.');
    }
}
