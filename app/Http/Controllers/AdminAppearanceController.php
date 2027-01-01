<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AdminAppearanceController extends Controller
{
    public function edit(): View
    {
        return view('admin.appearance', [
            'backgroundActive' => filled(AppSetting::where('key', 'inside_pages_background_path')->value('value')),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'background_image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $path = 'site-backgrounds/inside-pages';
        $contents = file_get_contents($data['background_image']->getRealPath());
        if ($contents === false || ! Storage::disk('local')->put($path, $contents)) {
            throw new RuntimeException('Unable to store the page background image.');
        }

        AppSetting::updateOrCreate(
            ['key' => 'inside_pages_background_path'],
            ['value' => $path],
        );
        AppSetting::updateOrCreate(
            ['key' => 'inside_pages_background_mime'],
            ['value' => $data['background_image']->getMimeType()],
        );

        return redirect()->route('admin.appearance.edit')->with('success', 'Page background updated.');
    }

    public function remove(): RedirectResponse
    {
        AppSetting::updateOrCreate(['key' => 'inside_pages_background_path'], ['value' => null]);
        AppSetting::updateOrCreate(['key' => 'inside_pages_background_mime'], ['value' => null]);

        return redirect()->route('admin.appearance.edit')->with('success', 'Page background removed.');
    }

    public function image(): BinaryFileResponse
    {
        $path = AppSetting::where('key', 'inside_pages_background_path')->value('value');
        $mimeType = AppSetting::where('key', 'inside_pages_background_mime')->value('value');

        abort_if(! $path || ! Storage::disk('local')->exists($path), 404);

        return response()->file(Storage::disk('local')->path($path), [
            'Content-Type' => $mimeType ?: 'application/octet-stream',
            'Cache-Control' => 'public, max-age=60',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
