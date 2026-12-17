<?php

namespace App\Http\Controllers;

use App\Services\ProfilePhotoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    public function show(Request $request)
    {
        return view('profile', ['user' => $request->user()]);
    }

    public function updatePhoto(Request $request, ProfilePhotoService $profilePhoto)
    {
        $validated = $request->validate([
            'profile_photo' => 'required|image|mimes:jpeg,jpg,png,webp|max:5120',
        ]);

        $profilePhoto->replace($request->user(), $validated['profile_photo']);

        return redirect()->route('profile.show')->with('success', 'Foto profil berhasil diperbarui.');
    }

    public function photo(Request $request)
    {
        $path = $request->user()->profile_photo_path;
        abort_unless(filled($path) && Storage::disk('local')->exists($path), 404, 'Foto profil tidak tersedia.');

        return Storage::disk('local')->response(
            $path,
            null,
            ['Cache-Control' => 'private, no-store']
        );
    }
}
