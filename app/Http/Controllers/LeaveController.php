<?php

namespace App\Http\Controllers;

use App\Notifications\LeaveApprovedNotification;
use App\Models\Attendance;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class LeaveController extends Controller
{
    private const ANNUAL_LEAVE_DAYS = 12;

    public function index(Request $request)
    {
        $user = $request->user();
        abort_unless($user, 403);

        $year = now('Asia/Jakarta')->year;
        $today = now('Asia/Jakarta')->toDateString();
        $activeLeave = Attendance::where('user_id', $user->id)
            ->where('status', 'cuti')
            ->whereDate('leave_start_date', '<=', $today)
            ->whereDate('leave_end_date', '>=', $today)
            ->latest('leave_end_date')
            ->first();

        $leaveRequests = Attendance::where('user_id', $user->id)
            ->where(function ($query) {
                $query->whereNotNull('leave_status')
                    ->orWhereIn('status', ['izin', 'sakit']);
            })
            ->whereYear('leave_start_date', $year)
            ->latest('leave_start_date')
            ->get();

        $usedDays = $leaveRequests
            ->where('status', 'cuti')
            ->where('leave_status', 'approved')
            ->sum(fn (Attendance $leave) => (int) $leave->leave_days);

        return view('leave.index', [
            'leaveRequests' => $leaveRequests,
            'usedDays' => (int) $usedDays,
            'remainingDays' => max(0, self::ANNUAL_LEAVE_DAYS - (int) $usedDays),
            'annualDays' => self::ANNUAL_LEAVE_DAYS,
            'activeLeave' => $activeLeave,
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        abort_unless($user, 403);

        $requestType = $request->input('request_type', 'cuti');
        $request->validate([
            'request_type' => 'sometimes|in:izin,sakit,cuti',
        ]);

        if (in_array($requestType, ['izin', 'sakit'], true)) {
            return $this->storeAbsenceRequest($request, $requestType);
        }

        $today = now('Asia/Jakarta')->toDateString();
        $activeLeave = Attendance::where('user_id', $user->id)
            ->where('status', 'cuti')
            ->whereDate('leave_start_date', '<=', $today)
            ->whereDate('leave_end_date', '>=', $today)
            ->exists();

        if ($activeLeave) {
            return back()->with(
                'error',
                'Anda masih dalam masa cuti dan belum dapat mengajukan cuti baru.'
            );
        }

        $validated = $request->validate([
            'leave_start_date' => 'required|date|after_or_equal:today',
            'leave_end_date' => 'required|date|after_or_equal:leave_start_date',
            'reason' => 'required|string|max:255',
        ], [
            'leave_start_date.after_or_equal' => 'Tanggal mulai cuti tidak boleh sebelum hari ini.',
            'leave_end_date.after_or_equal' => 'Tanggal selesai harus sama atau sesudah tanggal mulai.',
            'reason.required' => 'Alasan cuti wajib diisi.',
        ]);

        $start = Carbon::parse($validated['leave_start_date'])->startOfDay();
        $end = Carbon::parse($validated['leave_end_date'])->startOfDay();
        $leaveDays = $start->diffInDays($end) + 1;

        $usedDays = Attendance::where('user_id', $user->id)
            ->where('status', 'cuti')
            ->where('leave_status', 'approved')
            ->whereYear('leave_start_date', $start->year)
            ->sum('leave_days');
        $remainingDays = self::ANNUAL_LEAVE_DAYS - (int) $usedDays;

        if ($leaveDays > $remainingDays) {
            return back()->withInput()->with(
                'error',
                'Pengajuan melebihi sisa cuti tahunan Anda. Sisa cuti saat ini '.$remainingDays.' hari.'
            );
        }

        $overlap = Attendance::where('user_id', $user->id)
            ->whereIn('leave_status', ['pending', 'approved'])
            ->where(function ($query) use ($start, $end) {
                $query->whereBetween('leave_start_date', [$start->toDateString(), $end->toDateString()])
                    ->orWhereBetween('leave_end_date', [$start->toDateString(), $end->toDateString()])
                    ->orWhere(function ($nested) use ($start, $end) {
                        $nested->where('leave_start_date', '<=', $start->toDateString())
                            ->where('leave_end_date', '>=', $end->toDateString());
                    });
            })
            ->exists();

        if ($overlap) {
            return back()->withInput()->with('error', 'Tanggal cuti bertabrakan dengan pengajuan cuti lain.');
        }

        Attendance::create([
            'user_id' => $user->id,
            'date' => $start->toDateString(),
            'token' => 'leave-'.str()->random(24),
            'status' => 'cuti_pending',
            'reason' => trim($validated['reason']),
            'leave_start_date' => $start->toDateString(),
            'leave_end_date' => $end->toDateString(),
            'leave_days' => $leaveDays,
            'leave_status' => 'pending',
        ]);

        return redirect()->route('leave.index')->with(
            'success',
            'Pengajuan cuti '.$leaveDays.' hari berhasil dikirim dan menunggu persetujuan admin.'
        );
    }

    private function storeAbsenceRequest(Request $request, string $requestType)
    {
        $user = $request->user();
        $validated = $request->validate([
            'reason' => 'required|string|max:255',
            'absence_photo' => 'required|image|mimes:jpeg,jpg,png,webp|max:5120',
        ], [
            'reason.required' => 'Alasan ketidakhadiran wajib diisi.',
            'absence_photo.required' => 'Foto bukti wajib diunggah untuk izin atau sakit.',
            'absence_photo.image' => 'File bukti harus berupa gambar.',
            'absence_photo.mimes' => 'Foto bukti harus berformat JPG, JPEG, PNG, atau WEBP.',
            'absence_photo.max' => 'Ukuran foto bukti maksimal 5 MB.',
        ]);

        $date = now('Asia/Jakarta')->toDateString();
        if (Attendance::query()->where('user_id', $user->id)->leaveBlocksAttendanceOnDate($date)->exists()) {
            return back()->withInput()->with('error', 'Tanggal tersebut sudah termasuk masa cuti yang disetujui.');
        }
        $hasPendingLeave = Attendance::query()
            ->where('user_id', $user->id)
            ->where('status', 'cuti_pending')
            ->where('leave_status', 'pending')
            ->whereDate('leave_start_date', '<=', $date)
            ->whereDate('leave_end_date', '>=', $date)
            ->exists();
        if ($hasPendingLeave) {
            return back()->withInput()->with('error', 'Tanggal tersebut sudah termasuk pengajuan cuti yang menunggu persetujuan.');
        }

        $result = DB::transaction(function () use ($user, $request, $requestType, $validated, $date) {
            User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            $hasConflictingRequest = Attendance::query()
                ->where('user_id', $user->id)
                ->whereDate('date', $date)
                ->whereIn('status', [
                    'hadir',
                    'telat',
                    'izin',
                    'sakit',
                    'izin_pending',
                    'sakit_pending',
                    'cuti',
                    'cuti_pending',
                ])
                ->exists();

            if ($hasConflictingRequest) {
                return false;
            }

            $photoPath = $request->file('absence_photo')->store('absence-evidence', 'local');
            if (! is_string($photoPath) || $photoPath === '') {
                throw new \RuntimeException('Gagal menyimpan foto bukti ketidakhadiran.');
            }

            $attendance = Attendance::query()
                ->where('user_id', $user->id)
                ->whereDate('date', $date)
                ->where('status', 'pending')
                ->lockForUpdate()
                ->first();

            $attributes = [
                'date' => $date,
                'status' => $requestType,
                'reason' => trim($validated['reason']),
                'absence_photo_path' => $photoPath,
                'leave_start_date' => $date,
                'leave_end_date' => $date,
                'leave_days' => 1,
                'leave_status' => null,
                'leave_approved_by' => null,
                'leave_approved_at' => null,
            ];

            if ($attendance) {
                $attendance->update($attributes);
            } else {
                Attendance::create($attributes + [
                    'user_id' => $user->id,
                    'token' => 'absence-'.str()->random(24),
                ]);
            }

            return true;
        });

        if (! $result) {
            return back()->withInput()->with('error', 'Sudah ada presensi atau pengajuan pada tanggal tersebut.');
        }

        return redirect()->route('leave.index')->with(
            'success',
            ucfirst($requestType).' hari ini berhasil dicatat.'
        );
    }

    public function showAbsenceEvidence(Attendance $attendance)
    {
        $user = auth()->user();
        abort_unless($user && ($user->isAdmin() || (int) $attendance->user_id === (int) $user->id), 403);
        abort_unless(in_array($attendance->status, ['izin', 'sakit'], true), 404);
        abort_unless(filled($attendance->absence_photo_path), 404, 'Foto bukti tidak tersedia.');
        abort_unless(Storage::disk('local')->exists($attendance->absence_photo_path), 404, 'Foto bukti tidak ditemukan.');

        return Storage::disk('local')->response(
            $attendance->absence_photo_path,
            null,
            ['Cache-Control' => 'private, no-store']
        );
    }

    public function adminIndex(Request $request)
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $requests = Attendance::with('user')
            ->whereIn('status', ['cuti_pending', 'cuti', 'cuti_rejected'])
            ->whereNotNull('leave_status')
            ->latest('created_at')
            ->get();

        return view('leave.admin', compact('requests'));
    }

    public function approve(Request $request, Attendance $attendance)
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $result = DB::transaction(function () use ($request, $attendance) {
            $user = User::query()
                ->whereKey($attendance->user_id)
                ->lockForUpdate()
                ->firstOrFail();

            $leave = Attendance::query()
                ->whereKey($attendance->id)
                ->lockForUpdate()
                ->firstOrFail();
            abort_unless($leave->status === 'cuti_pending' && $leave->leave_status === 'pending', 404);

            $year = Carbon::parse($leave->leave_start_date)->year;
            $usedDays = Attendance::where('user_id', $leave->user_id)
                ->where('status', 'cuti')
                ->where('leave_status', 'approved')
                ->whereYear('leave_start_date', $year)
                ->sum('leave_days');
            $remainingDays = self::ANNUAL_LEAVE_DAYS - (int) $usedDays;

            if ((int) $leave->leave_days > $remainingDays) {
                return 'quota';
            }

            $hasAttendance = Attendance::query()
                ->where('user_id', $leave->user_id)
                ->whereBetween('date', [
                    Carbon::parse($leave->leave_start_date)->toDateString(),
                    Carbon::parse($leave->leave_end_date)->toDateString(),
                ])
                ->where(function ($query) {
                    $query->where(function ($attendanceQuery) {
                        $attendanceQuery->whereIn('status', ['hadir', 'telat'])
                            ->whereNotNull('check_in');
                    })->orWhereIn('status', ['izin', 'sakit', 'izin_pending', 'sakit_pending']);
                })
                ->exists();

            if ($hasAttendance) {
                return 'attendance';
            }

            $leave->update([
                'status' => 'cuti',
                'leave_status' => 'approved',
                'leave_approved_by' => $request->user()->id,
                'leave_approved_at' => now(),
            ]);
            $user->notify(new LeaveApprovedNotification($leave));

            return 'approved';
        });

        if ($result === 'quota') {
            return back()->with('error', 'Kuota cuti tahunan karyawan tidak cukup untuk menyetujui pengajuan ini.');
        }

        if ($result === 'attendance') {
            return back()->with(
                'error',
                'Pengajuan tidak dapat disetujui karena karyawan sudah tercatat hadir pada tanggal tersebut.'
            );
        }

        return back()->with('success', 'Pengajuan cuti telah disetujui.');
    }

    public function reject(Request $request, Attendance $attendance)
    {
        abort_unless($request->user()?->isAdmin(), 403);
        abort_unless($attendance->status === 'cuti_pending' && $attendance->leave_status === 'pending', 404);

        $attendance->update([
            'status' => 'cuti_rejected',
            'leave_status' => 'rejected',
            'leave_approved_by' => $request->user()->id,
            'leave_approved_at' => now(),
        ]);

        return back()->with(
            'success',
            'Pengajuan cuti telah ditolak.'
        );
    }
}
