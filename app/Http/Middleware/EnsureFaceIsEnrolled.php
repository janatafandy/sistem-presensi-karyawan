<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureFaceIsEnrolled
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && ! $request->user()->isAdmin() && blank($request->user()->face_template)) {
            return redirect()->route('face.enroll')
                ->with('success', 'Daftarkan foto wajah sebelum menggunakan presensi.');
        }

        return $next($request);
    }
}
