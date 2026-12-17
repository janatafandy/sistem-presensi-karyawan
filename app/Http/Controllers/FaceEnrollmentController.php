<?php

namespace App\Http\Controllers;

use App\Services\FaceVerificationService;
use Illuminate\Http\Request;

class FaceEnrollmentController extends Controller
{
    public function show(Request $request)
    {
        if ($request->user()->isAdmin()) {
            return redirect()->route('dashboard');
        }

        if (filled($request->user()->face_template)) {
            return redirect()->route('dashboard');
        }

        return response()
            ->view('face-enroll', ['user' => $request->user()])
            ->header('Cache-Control', 'no-store, private');
    }

    public function store(Request $request, FaceVerificationService $faceVerification)
    {
        if ($request->user()->isAdmin()) {
            return redirect()->route('dashboard');
        }

        $validated = $request->validate([
            'face_photo' => 'required|image|mimes:jpeg,jpg,png,webp|max:5120',
        ]);

        $template = $faceVerification->createTemplate($validated['face_photo']);
        if ($template === null) {
            return back()->withErrors([
                'face_photo' => 'Wajah tidak dikenali. Ambil satu foto wajah yang jelas tanpa orang lain.',
            ]);
        }

        $request->user()->forceFill([
            'face_template' => $template,
            'face_enrolled_at' => now(),
        ])->save();

        return redirect()->route('dashboard')
            ->with('success', 'Foto wajah berhasil didaftarkan. Anda sekarang dapat melakukan presensi.');
    }
}
