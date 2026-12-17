<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ProfilePhotoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public static function ensureAdminAccount(): User
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin@equityworld.com'],
            [
                'name' => 'Admin Equityworld',
                'password' => Hash::make('admin123'),
                'role' => 'admin',
            ]
        );

        if ($admin->role !== 'admin' || $admin->name !== 'Admin Equityworld') {
            $admin->forceFill([
                'name' => 'Admin Equityworld',
                'role' => 'admin',
            ])->save();
        }

        return $admin;
    }

    public function showLogin()
    {
        self::ensureAdminAccount();

        return response()
            ->view('login')
            ->header('Cache-Control', 'no-store, private');
    }

    public function showRegister()
    {
        self::ensureAdminAccount();

        return response()
            ->view('register')
            ->header('Cache-Control', 'no-store, private');
    }

    public function login(Request $request)
    {
        $request->merge([
            'email' => strtolower(trim($request->input('email', ''))),
        ]);

        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        self::ensureAdminAccount();

        $user = User::whereRaw('LOWER(email) = ?', [$credentials['email']])->first();
        $storedPassword = $user?->getRawOriginal('password');
        $passwordMatches = false;

        if ($user && $storedPassword) {
            $passwordInfo = password_get_info($storedPassword);
            $passwordMatches = $passwordInfo['algo'] !== 0
                ? password_verify($credentials['password'], $storedPassword)
                : hash_equals($storedPassword, $credentials['password']);
        }

        if ($user && $passwordMatches) {
            if (! Hash::needsRehash($storedPassword)) {
                Auth::login($user);
            } else {
                $user->forceFill(['password' => Hash::make($credentials['password'])])->save();
                Auth::login($user);
            }
            $request->session()->regenerate();

            return redirect()->intended('/dashboard');
        }

        return back()->withErrors(['email' => 'Email atau password salah!']);
    }

    public function register(Request $request, ProfilePhotoService $profilePhoto)
    {
        $request->merge([
            'email' => strtolower(trim($request->input('email', ''))),
        ]);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'age' => 'required|integer|min:16|max:100',
            'division' => 'required|string|max:100',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'profile_photo' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:5120',
        ], [
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'age' => $validated['age'],
            'division' => $validated['division'],
            'email' => strtolower(trim($validated['email'])),
            'password' => $validated['password'],
            'role' => 'karyawan',
        ]);
        if (isset($validated['profile_photo'])) {
            $profilePhoto->replace($user, $validated['profile_photo']);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended('/dashboard');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
