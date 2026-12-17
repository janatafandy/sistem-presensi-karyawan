<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class ProfilePhotoService
{
    public function replace(User $user, UploadedFile $photo): string
    {
        $path = $photo->store('profile-photos/'.$user->id, 'local');

        if (! is_string($path) || $path === '') {
            throw new RuntimeException('Foto profil gagal disimpan.');
        }

        $previousPath = $user->profile_photo_path;
        $user->forceFill(['profile_photo_path' => $path])->save();

        if (filled($previousPath) && Storage::disk('local')->exists($previousPath)) {
            Storage::disk('local')->delete($previousPath);
        }

        return $path;
    }
}
