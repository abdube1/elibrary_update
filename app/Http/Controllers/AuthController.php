<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\User;
use App\Rules\ValidPhoneNumber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use RuntimeException;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if (Auth::attempt($credentials + ['is_active' => true], $request->boolean('remember'))) {
            $request->session()->regenerate();

            return redirect()->route(match ($request->user()->role) {
                'student' => 'dashboard.student',
                'librarian' => 'dashboard.librarian',
                'library_head' => 'dashboard.library-head',
                'admin' => 'dashboard.admin',
                'delivery_person' => 'delivery-person.deliveries',
                default => 'catalogue',
            });
        }

        $user = User::where('email', $credentials['email'])->first();

        if ($user?->approval_status === 'pending' && Hash::check($credentials['password'], $user->password)) {
            return back()->with('error', 'Your account is waiting for approval by library staff.');
        }

        return back()->with('error', 'Invalid email or password.');
    }

    public function showForgotPassword()
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
        ]);

        Password::sendResetLink($credentials);

        return back()->with('status', 'If an account exists for that email, a password reset link has been sent.');
    }

    public function showResetPassword(Request $request, string $token)
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    public function resetPassword(Request $request)
    {
        $credentials = $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);

        $status = Password::reset($credentials, function (User $user, string $password): void {
            $user->forceFill([
                'password' => Hash::make($password),
                'remember_token' => Str::random(60),
            ])->save();
        });

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')->with('success', 'Your password has been reset. Please sign in.');
        }

        return back()
            ->withInput($request->only('email'))
            ->withErrors(['email' => 'This password reset link is invalid or has expired.']);
    }

    public function showRegister()
    {
        return view('auth.register', [
            'departments' => Department::query()->orderBy('group_name')->orderBy('name')->get(),
        ]);
    }

    public function register(Request $request)
    {
        $request->merge(['national_id' => preg_replace('/[\s-]/', '', (string) $request->input('national_id'))]);

        $data = $request->validate([
            'national_id' => ['bail', 'required', 'digits:12', function (string $attribute, mixed $value, \Closure $fail): void {
                if (User::where('national_id_hash', User::hashNationalId($value))->exists()) {
                    $fail('This National ID is already registered.');
                }
            }],
            'name' => 'required|string|max:100',
            'email' => 'required|email|unique:users,email',
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
            'member_id' => 'required|unique:users,member_id',
            'department' => ['required', 'string', 'exists:departments,name'],
            'phone' => ['nullable', 'string', 'max:30', 'unique:users,phone', new ValidPhoneNumber],
            'phone_country' => 'required|string|max:100',
            'phone_country_code' => ['required', 'regex:/^\\+[1-9]\\d{0,2}$/'],
            'profile_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ]);

        $profilePhotoPath = null;
        if ($request->hasFile('profile_photo')) {
            $profilePhotoPath = $request->file('profile_photo')->store('profile-photos', 'local');

            if ($profilePhotoPath === false) {
                throw new RuntimeException('Unable to store the profile photo.');
            }
        }

        $user = new User([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => 'student',
            'member_id' => $data['member_id'],
            'department' => $data['department'],
            'phone' => $data['phone'] ?? null,
            'phone_country_code' => $data['phone_country_code'],
            'phone_country' => $data['phone_country'],
            'is_active' => false,
            'approval_status' => 'pending',
        ]);
        $user->national_id = $data['national_id'];
        $user->national_id_hash = User::hashNationalId($data['national_id']);
        if ($profilePhotoPath !== null) {
            $user->profile_photo_path = $profilePhotoPath;
        }
        $user->save();

        return redirect()->route('login')->with('success', 'Registration submitted. Your account is waiting for approval by library staff.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('catalogue');
    }
}
