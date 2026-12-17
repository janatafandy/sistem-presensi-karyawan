<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\User;
use App\Services\AttendanceGeofenceService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AttendanceController extends Controller
{
    private const QR_VALIDITY_SECONDS = 30;

    private const LOCATION_VERIFICATION_TTL_SECONDS = 120;

    public function __construct(private AttendanceGeofenceService $geofence) {}

    public function generateQR($userId)
    {
        $authUser = auth()->user();

        if (! $authUser || ! $authUser->isAdmin()) {
            abort(403, 'Hanya admin yang dapat membuat QR presensi.');
        }

        $user = User::findOrFail($userId);
        if ($this->userHasLeaveToday($user)) {
            return redirect()->route('employees.index')->with(
                'error',
                'QR presensi tidak dapat dibuat karena karyawan sedang cuti hari ini.'
            );
        }

        $attendance = Attendance::where('user_id', $userId)
            ->whereDate('date', now()->toDateString())
            ->latest()
            ->first();

        $token = Str::random(24);

        if ($attendance) {
            $attendance->token = $token;
            $attendance->save();
        } else {
            $attendance = Attendance::create([
                'user_id' => $userId,
                'date' => now()->toDateString(),
                'token' => $token,
                'status' => 'pending',
            ]);
        }

        $scanRoute = [
            'user' => $user->id,
            'token' => $attendance->token,
        ];
        $scanUrl = config('app.qr_scan_url')
            ? rtrim(config('app.qr_scan_url'), '/').route('attendance.scan', $scanRoute, false)
            : route('attendance.scan', $scanRoute);

        $qrLifetimeSeconds = self::QR_VALIDITY_SECONDS;

        return view('qr-scan', compact('token', 'user', 'attendance', 'scanUrl', 'qrLifetimeSeconds'));
    }

    public function scanPage($userId, $token)
    {
        $this->finalizeTodayPendingAttendance();
        $user = User::find($userId);
        $attendance = Attendance::where('user_id', $userId)
            ->where('token', $token)
            ->first();

        if (! $user || ! $attendance) {
            return response()->view('attendance-invalid', [], 404);
        }

        abort_unless((int) auth()->id() === (int) $user->id, 403, 'QR ini hanya dapat digunakan oleh karyawan yang terdaftar.');

        if ($this->userHasLeaveToday($user)) {
            return redirect()->route('dashboard')->with(
                'error',
                'Maaf Status Anda Sedang Cuti'
            );
        }
        if ($this->userHasIzinToday($user) && ! in_array($attendance->status, ['izin', 'sakit'], true)) {
            return redirect()->route('dashboard')->with(
                'error',
                'Presensi tidak dapat dilakukan karena ketidakhadiran Anda sudah tercatat hari ini.'
            );
        }

        $sessionKey = $this->scannedQrSessionKey($attendance);
        $wasAlreadyScanned = session()->has($sessionKey);
        if ($attendance->status === 'pending'
            && ! $wasAlreadyScanned
            && $this->attendanceQrExpired($attendance)) {
            return response()->view('attendance-invalid', ['expired' => true], 410);
        }
        session()->put($sessionKey, now()->timestamp);

        $now = now('Asia/Jakarta');
        $lateAttendance = $now->gt($now->copy()->setTime(8, 0, 0));
        $isCompleted = $attendance->status !== 'pending' || filled($attendance->check_in);
        $locationVerified = $isCompleted || $this->hasRecentLocationVerification($attendance);

        if (! $isCompleted && $locationVerified && $now->gte($now->copy()->setTime(17, 0, 0))) {
            return redirect()->route('dashboard')->with(
                'error',
                'Batas waktu presensi pukul 17.00 telah berakhir. Status Anda Alpha.'
            );
        }

        if (! $isCompleted && $locationVerified && ! $lateAttendance) {
            $recordedAttendance = DB::transaction(function () use ($user, $attendance, $now) {
                $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

                if ($this->userHasLeaveToday($lockedUser)) {
                    return 'leave';
                }
                if ($this->userHasIzinToday($lockedUser)) {
                    return 'absence';
                }

                $lockedAttendance = Attendance::query()->whereKey($attendance->id)->lockForUpdate()->first();
                if (! $lockedAttendance
                    || (int) $lockedAttendance->user_id !== (int) $lockedUser->id
                    || $lockedAttendance->token !== $attendance->token
                    || $lockedAttendance->status !== 'pending'
                    || filled($lockedAttendance->check_in)) {
                    return null;
                }

                $lockedAttendance->update([
                    'check_in' => $now->toTimeString(),
                    'status' => 'hadir',
                    'reason' => null,
                ]);

                return $lockedAttendance;
            });

            if ($recordedAttendance instanceof Attendance) {
                session()->forget($this->locationSessionKey($recordedAttendance));
                session()->forget($this->scannedQrSessionKey($recordedAttendance));

                return redirect()->route('dashboard')->with('success', 'Presensi hadir berhasil dicatat.');
            }

            return redirect()->route('dashboard')->with(
                'error',
                $recordedAttendance === 'leave'
                    ? 'Maaf Status Anda Sedang Cuti'
                    : 'Presensi tidak dapat dicatat karena sudah diproses atau status ketidakhadiran Anda berubah.'
            );
        }

        return view('attendance-choice', compact(
            'user',
            'attendance',
            'lateAttendance',
            'isCompleted',
            'locationVerified'
        ));
    }

    public function checkOfficeArea(Request $request)
    {
        $validated = $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
        ]);

        if (! $this->geofence->isWithinOfficeRadius(
            (float) $validated['latitude'],
            (float) $validated['longitude']
        )) {
            return response()->json([
                'message' => 'Anda di luar area kantor. Scan presensi hanya bisa dilakukan di dalam radius kantor.',
            ], 422);
        }

        return response()->json(['message' => 'Lokasi berada di dalam area kantor.']);
    }

    public function verifyLocation(Request $request)
    {
        $validated = $request->validate([
            'token' => 'required|string',
            'user_id' => 'required|integer',
            'location_error' => 'nullable|in:permission_denied,unavailable,timeout,unsupported',
            'latitude' => 'required_without:location_error|numeric|between:-90,90',
            'longitude' => 'required_without:location_error|numeric|between:-180,180',
        ]);

        if ((int) $validated['user_id'] !== (int) $request->user()->id) {
            abort(403, 'QR ini hanya dapat digunakan oleh karyawan yang terdaftar.');
        }

        if ($this->userHasLeaveToday($request->user())) {
            return redirect()->route('dashboard')->with(
                'error',
                'Maaf Status Anda Sedang Cuti'
            );
        }
        if ($this->userHasIzinToday($request->user())) {
            return redirect()->route('dashboard')->with(
                'error',
                'Presensi tidak dapat dilakukan karena ketidakhadiran Anda sudah tercatat hari ini.'
            );
        }

        $attendance = Attendance::where('user_id', $request->user()->id)
            ->where('token', $validated['token'])
            ->first();

        if (! $attendance) {
            return redirect()->route('dashboard')->with('error', 'QR tidak berlaku. Minta admin membuat QR presensi yang baru.');
        }

        $sessionKey = $this->scannedQrSessionKey($attendance);
        if ($attendance->status === 'pending'
            && ! session()->has($sessionKey)
            && $this->attendanceQrExpired($attendance)) {
            return response()->view('attendance-invalid', ['expired' => true], 410);
        }
        session()->put($sessionKey, now()->timestamp);

        $sessionKey = $this->locationSessionKey($attendance);
        $request->session()->forget($sessionKey);

        if (filled($validated['location_error'] ?? null)) {
            $message = match ($validated['location_error']) {
                'permission_denied' => 'Akses lokasi ditolak. Izinkan lokasi di browser lalu scan ulang QR presensi.',
                'unsupported' => 'Lokasi memerlukan HTTPS dan izin lokasi browser. Buka aplikasi melalui HTTPS lalu scan ulang.',
                default => 'Lokasi perangkat tidak dapat ditemukan. Aktifkan GPS lalu coba scan ulang.',
            };

            return redirect()->route('dashboard')->with('error', $message);
        }

        $latitude = (float) $validated['latitude'];
        $longitude = (float) $validated['longitude'];

        if (! $this->geofence->isWithinOfficeRadius($latitude, $longitude)) {
            return redirect()->route('dashboard')->with(
                'error',
                'Anda di luar area kantor. Absensi hanya bisa dilakukan dalam radius 500 meter dari SMK Telekomunikasi Telesandi Bekasi.'
            );
        }

        if ($attendance->status !== 'pending' || filled($attendance->check_in)) {
            return redirect()->route('attendance.scan', [
                'user' => $attendance->user_id,
                'token' => $attendance->token,
            ]);
        }

        $request->session()->put($sessionKey, [
            'latitude' => $latitude,
            'longitude' => $longitude,
            'verified_at' => now()->timestamp,
        ]);

        return redirect()->route('attendance.scan', [
            'user' => $attendance->user_id,
            'token' => $attendance->token,
        ]);
    }

    public function showSelfie(Attendance $attendance)
    {
        $user = auth()->user();
        abort_unless($user && ($user->isAdmin() || $attendance->user_id === $user->id), 403);
        abort_unless(filled($attendance->selfie_path), 404, 'Bukti foto tidak tersedia.');
        abort_unless(Storage::disk('local')->exists($attendance->selfie_path), 404, 'Bukti foto tidak ditemukan.');

        return Storage::disk('local')->response(
            $attendance->selfie_path,
            null,
            ['Cache-Control' => 'private, no-store']
        );
    }

    public function showLateEvidence(Attendance $attendance)
    {
        $user = auth()->user();
        abort_unless($user && ($user->isAdmin() || (int) $attendance->user_id === (int) $user->id), 403);
        abort_unless($attendance->status === 'telat', 404);
        abort_unless(filled($attendance->late_photo_path), 404, 'Foto bukti tidak tersedia.');
        abort_unless(Storage::disk('local')->exists($attendance->late_photo_path), 404, 'Foto bukti tidak ditemukan.');

        return Storage::disk('local')->response(
            $attendance->late_photo_path,
            null,
            ['Cache-Control' => 'private, no-store']
        );
    }

    public function scanQR(Request $request)
    {
        $now = now('Asia/Jakarta');
        if ($now->gte($now->copy()->setTime(17, 0, 0))) {
            $this->finalizeTodayPendingAttendance();

            return redirect()->route('dashboard')->with(
                'error',
                'Batas waktu presensi pukul 17.00 telah berakhir. Status Anda Alpha.'
            );
        }

        $this->finalizeTodayPendingAttendance();
        $lateAttendance = $now->gt($now->copy()->setTime(8, 0, 0));
        $validated = $request->validate([
            'token' => 'required|string',
            'user_id' => 'required|integer',
            'late_reason' => $lateAttendance ? 'required|string|max:255' : 'nullable|string|max:255',
        ], [
            'late_reason.required' => 'Maaf, Anda terlambat. Mohon isi alasan keterlambatan.',
        ]);

        if ((int) $request->input('user_id') !== (int) $request->user()->id) {
            abort(403, 'QR ini hanya dapat digunakan oleh karyawan yang terdaftar.');
        }

        if ($this->userHasLeaveToday($request->user())) {
            return redirect()->route('dashboard')->with(
                'error',
                'Maaf Status Anda Sedang Cuti'
            );
        }
        if ($this->userHasIzinToday($request->user())) {
            return redirect()->route('dashboard')->with(
                'error',
                'Presensi tidak dapat dilakukan karena ketidakhadiran Anda sudah tercatat hari ini.'
            );
        }

        $attendance = Attendance::where('token', $request->token)
            ->where('user_id', $request->user()->id)
            ->whereNull('check_in')
            ->where('status', 'pending')
            ->first();

        if (! $attendance) {
            return back()->withInput()->with('error', 'Token tidak valid atau sudah diproses.');
        }

        $scannedQrKey = $this->scannedQrSessionKey($attendance);
        if (! session()->has($scannedQrKey) && $this->attendanceQrExpired($attendance)) {
            return response()->view('attendance-invalid', ['expired' => true], 410);
        }

        if (! $this->hasRecentLocationVerification($attendance)) {
            $request->session()->forget($this->locationSessionKey($attendance));

            return redirect()->route('dashboard')->with(
                'error',
                'Lokasi presensi belum diverifikasi. Scan ulang QR dan izinkan akses lokasi.'
            );
        }

        $request->validate([
            'late_photo' => $lateAttendance
                ? 'required|image|mimes:jpeg,jpg,png,webp|max:5120'
                : 'nullable|image|mimes:jpeg,jpg,png,webp|max:5120',
        ], [
            'late_photo.required' => 'Foto bukti wajib diunggah untuk presensi terlambat.',
            'late_photo.image' => 'File bukti harus berupa gambar.',
            'late_photo.mimes' => 'Foto bukti harus berformat JPG, JPEG, PNG, atau WEBP.',
            'late_photo.max' => 'Ukuran foto bukti maksimal 5 MB.',
        ]);

        $status = $lateAttendance ? 'telat' : 'hadir';
        $recordedAttendance = DB::transaction(function () use ($request, $validated, $attendance, $now, $status) {
            $user = User::query()
                ->whereKey($request->user()->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($this->userHasLeaveToday($user)) {
                return 'leave';
            }
            if ($this->userHasIzinToday($user)) {
                return 'izin';
            }

            $lockedAttendance = Attendance::query()
                ->whereKey($attendance->id)
                ->lockForUpdate()
                ->first();

            if (! $lockedAttendance
                || (int) $lockedAttendance->user_id !== (int) $user->id
                || $lockedAttendance->token !== $validated['token']
                || $lockedAttendance->status !== 'pending'
                || filled($lockedAttendance->check_in)) {
                return null;
            }

            $lockedAttendance->check_in = $now->toTimeString();
            $lockedAttendance->status = $status;
            if ($status === 'telat') {
                $lockedAttendance->reason = $validated['late_reason'];
                $lockedAttendance->late_photo_path = $request->file('late_photo')->store('late-evidence', 'local');
            } else {
                $lockedAttendance->reason = null;
                $lockedAttendance->late_photo_path = null;
            }

            $lockedAttendance->save();

            return $lockedAttendance;
        });

        if ($recordedAttendance === 'leave') {
            return redirect()->route('dashboard')->with(
                'error',
                'Maaf Status Anda Sedang Cuti'
            );
        }
        if (in_array($recordedAttendance, ['izin', 'absence'], true)) {
            return redirect()->route('dashboard')->with(
                'error',
                'Presensi tidak dapat dilakukan karena ketidakhadiran Anda sudah tercatat hari ini.'
            );
        }

        if (! $recordedAttendance instanceof Attendance) {
            return back()->withInput()->with('error', 'Token tidak valid atau sudah diproses.');
        }

        $attendance = $recordedAttendance;
        $request->session()->forget($this->locationSessionKey($attendance));
        $request->session()->forget($this->scannedQrSessionKey($attendance));

        return redirect()->route('dashboard')->with(
            'success',
            $status === 'telat' ? 'Presensi terlambat berhasil dicatat.' : 'Presensi hadir berhasil dicatat.'
        );
    }

    public function cameraScan()
    {
        $user = auth()->user();
        $isOnLeaveToday = $this->userHasLeaveToday($user);
        $hasIzinToday = $this->userHasIzinToday($user);
        $isAttendanceUnavailableToday = $hasIzinToday;

        return view('scan-camera', compact('isOnLeaveToday', 'isAttendanceUnavailableToday'));
    }

    public function checkOut(Request $request, $id)
    {
        $user = $request->user();
        abort_unless($user, 403, 'Silakan masuk terlebih dahulu.');

        $attendance = Attendance::findOrFail($id);
        abort_unless($user->isAdmin() || $attendance->user_id === $user->id, 403, 'Anda tidak dapat menutup presensi orang lain.');

        $now = now('Asia/Jakarta');
        $earlyCheckout = $now->lt($now->copy()->setTime(17, 0, 0));
        $validated = $request->validate([
            'reason' => $earlyCheckout ? 'required|string|max:255' : 'nullable|string|max:255',
        ], [
            'reason.required' => 'Alasan pulang cepat wajib diisi sebelum pukul 17.00.',
        ]);

        $attendance->check_out = $now->toTimeString();
        if ($earlyCheckout) {
            $attendance->early_checkout_reason = $validated['reason'];
        }
        $attendance->save();

        return redirect()->route('dashboard')->with('success', $earlyCheckout
            ? 'Check-out berhasil. Alasan pulang cepat sudah disimpan.'
            : 'Check-out berhasil!');
    }

    public function rekap()
    {
        $user = auth()->user();
        abort_unless($user, 403, 'Silakan masuk terlebih dahulu.');
        $this->finalizeTodayPendingAttendance();

        $validated = request()->validate([
            'status' => 'nullable|in:hadir,telat,izin,sakit,izin_pending,sakit_pending,izin_rejected,sakit_rejected,cuti,cuti_pending,cuti_rejected,pending,alpha',
        ]);
        $statusFilter = $validated['status'] ?? '';
        $attendances = $this->recapAttendancesFor($user, $statusFilter);
        $summaryAttendances = $this->recapAttendancesFor($user);
        $summary = [
            'total_records' => $summaryAttendances->count(),
            'total_present' => $summaryAttendances->where('status', 'hadir')->count(),
            'total_checkin' => $summaryAttendances->filter(fn ($attendance) => filled($attendance->check_in))->count(),
            'total_checkout' => $summaryAttendances->filter(fn ($attendance) => filled($attendance->check_out))->count(),
            'total_late' => $summaryAttendances->where('status', 'telat')->count(),
            'total_leave' => $summaryAttendances->where('status', 'izin')->count(),
            'total_sick' => $summaryAttendances->where('status', 'sakit')->count(),
            'total_holiday' => $summaryAttendances->where('status', 'cuti')->count(),
            'total_alpha' => $summaryAttendances->where('status', 'alpha')->count(),
        ];

        return view('rekap', compact('attendances', 'statusFilter', 'summary'));
    }

    public function downloadRekapPdf()
    {
        $user = auth()->user();
        abort_unless($user, 403, 'Silakan masuk terlebih dahulu.');
        abort_unless($user->isAdmin(), 403);
        $this->finalizeTodayPendingAttendance();

        $pdf = Pdf::loadView('rekap-pdf', [
            'attendances' => $this->recapAttendancesFor($user),
            'user' => $user,
            'generatedAt' => now('Asia/Jakarta'),
        ])->setPaper('a4', 'landscape');

        $pdf->render();
        $dompdf = $pdf->getDomPDF();
        $canvas = $dompdf->getCanvas();
        $font = $dompdf->getFontMetrics()->getFont('DejaVu Sans', 'normal');
        $footerText = 'Halaman {PAGE_NUM} dari {PAGE_COUNT}';
        $footerWidth = $canvas->get_text_width($footerText, $font, 9);
        $footerY = $canvas->get_height() - 34;
        $canvas->page_line(32, $footerY - 12, $canvas->get_width() - 32, $footerY - 12, [203, 213, 225], 0.5);
        $canvas->page_text(
            ($canvas->get_width() - $footerWidth) / 2,
            $footerY,
            $footerText,
            $font,
            9,
            [71, 85, 105]
        );

        return $pdf->download('rekap-presensi-'.now('Asia/Jakarta')->format('Y-m-d_H-i-s').'.pdf');
    }

    private function recapAttendancesFor(User $user, ?string $status = null)
    {
        return Attendance::with('user')
            ->when(! $user->isAdmin(), fn ($query) => $query->where('user_id', $user->id))
            ->when(filled($status), fn ($query) => $query->where('status', $status))
            ->orderBy('date', 'desc')
            ->get();
    }

    private function finalizeTodayPendingAttendance(): void
    {
        $now = now('Asia/Jakarta');
        if ($now->gte($now->copy()->setTime(17, 0, 0))) {
            Attendance::where('status', 'pending')
                ->whereDate('date', $now->toDateString())
                ->update(['status' => 'alpha']);
        }
    }

    private function attendanceQrExpired(Attendance $attendance): bool
    {
        return $attendance->updated_at->lte(now()->subSeconds(self::QR_VALIDITY_SECONDS));
    }

    private function userHasLeaveToday(User $user): bool
    {
        return Attendance::query()
            ->where('user_id', $user->id)
            ->leaveBlocksAttendanceOnDate(now('Asia/Jakarta')->toDateString())
            ->exists();
    }

    private function userHasIzinToday(User $user): bool
    {
        return Attendance::query()
            ->where('user_id', $user->id)
            ->whereDate('date', now('Asia/Jakarta')->toDateString())
            ->whereIn('status', ['izin', 'sakit'])
            ->exists();
    }

    private function scannedQrSessionKey(Attendance $attendance): string
    {
        return 'attendance_qr_scanned.'.$attendance->id;
    }

    private function hasRecentLocationVerification(Attendance $attendance): bool
    {
        $sessionKey = $this->locationSessionKey($attendance);
        $verification = session()->get($sessionKey);

        if (! is_array($verification)
            || ! isset($verification['latitude'], $verification['longitude'], $verification['verified_at'])) {
            return false;
        }

        $age = now()->timestamp - (int) $verification['verified_at'];
        if ($age < 0 || $age > self::LOCATION_VERIFICATION_TTL_SECONDS) {
            session()->forget($sessionKey);

            return false;
        }

        $isWithinRadius = $this->geofence->isWithinOfficeRadius(
            (float) $verification['latitude'],
            (float) $verification['longitude']
        );

        if (! $isWithinRadius) {
            session()->forget($sessionKey);
        }

        return $isWithinRadius;
    }

    private function locationSessionKey(Attendance $attendance): string
    {
        return 'attendance_location_verified.'.$attendance->id;
    }
}
