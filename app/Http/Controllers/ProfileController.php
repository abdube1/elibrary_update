<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Rules\ValidPhoneNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();

        return view('profile.edit', [
            'user' => $user,
            'profileLocked' => $user->role === 'student' && $user->profile_completed_at !== null,
            'departments' => Department::query()->orderBy('group_name')->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user->role === 'student' && $user->profile_completed_at !== null, 403, 'Your profile is locked after its initial submission.');

        $validated = $request->validate([
            'phone' => ['nullable', 'string', 'max:30', Rule::unique('users', 'phone')->ignore($user->id), new ValidPhoneNumber],
            'phone_country' => ['nullable', 'string', 'max:100'],
            'phone_country_code' => ['nullable', 'regex:/^\\+[1-9]\\d{0,2}$/'],
            'department' => ['nullable', 'string', 'exists:departments,name'],
            'profile_photo' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:10240',
            ],
        ]);

        $oldPhotoPath = $user->profile_photo_path;
        $newPhotoPath = null;

        if ($request->hasFile('profile_photo')) {
            $newPhotoPath = $request->file('profile_photo')->store('profile-photos', 'local');

            if ($newPhotoPath === false) {
                throw new RuntimeException('Unable to store the profile photo.');
            }
        }

        if (array_key_exists('phone', $validated)) {
            $user->phone = $validated['phone'];
            $user->phone_country_code = filled($validated['phone'] ?? null)
                ? ($validated['phone_country_code'] ?? $user->phone_country_code ?? '+251')
                : null;
            $user->phone_country = filled($validated['phone'] ?? null)
                ? ($validated['phone_country'] ?? $user->phone_country ?? 'Ethiopia')
                : null;
        }

        if ($user->role === 'student' && array_key_exists('department', $validated)) {
            $user->department = $validated['department'];
        }

        if ($newPhotoPath !== null) {
            $user->profile_photo_path = $newPhotoPath;
        }

        if ($user->role === 'student') {
            $user->profile_completed_at = now();
        }

        $user->save();

        if ($newPhotoPath !== null && $oldPhotoPath !== null) {
            Storage::disk('local')->delete($oldPhotoPath);
        }

        return redirect()->route('profile.edit')->with('success', 'Your profile has been updated.');
    }

    public function photo(Request $request): StreamedResponse
    {
        $photoPath = $request->user()->profile_photo_path;

        abort_if($photoPath === null || ! Storage::disk('local')->exists($photoPath), 404);

        return Storage::disk('local')->response($photoPath, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
