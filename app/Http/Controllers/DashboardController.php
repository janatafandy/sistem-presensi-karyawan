<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\User;
use Carbon\Carbon;

class DashboardController extends Controller
{
    private function finalizeTodayPendingAttendance(): void
    {
        $now = now('Asia/Jakarta');
        if ($now->gte($now->copy()->setTime(17, 0, 0))) {
            Attendance::where('status', 'pending')
                ->whereDate('date', $now->toDateString())
                ->update(['status' => 'alpha']);
        }
    }

    public function index()
    {
        $user = auth()->user();
        abort_unless($user, 403, 'Silakan masuk terlebih dahulu.');

        $this->finalizeTodayPendingAttendance();

        $today = now('Asia/Jakarta')->toDateString();
        $isAdmin = $user->isAdmin();
        $isOnLeaveToday = ! $isAdmin && Attendance::query()
            ->where('user_id', $user->id)
            ->leaveBlocksAttendanceOnDate($today)
            ->exists();
        $hasIzinToday = ! $isAdmin && Attendance::query()
            ->where('user_id', $user->id)
            ->whereDate('date', $today)
            ->whereIn('status', ['izin', 'sakit'])
            ->exists();
        $attendanceStatuses = ['hadir', 'telat'];
        $totalKaryawan = $isAdmin ? User::where('role', 'karyawan')->count() : 1;
        $attendanceScope = Attendance::whereHas('user', function ($query) use ($user, $isAdmin) {
            if ($isAdmin) {
                $query->where('role', 'karyawan');

                return;
            }

            $query->whereKey($user->id);
        });

        $todayAttendances = (clone $attendanceScope)->whereDate('date', $today);
        $todayCheckIns = (clone $todayAttendances)
            ->whereNotNull('check_in')
            ->whereIn('status', $attendanceStatuses);
        $hadirHariIni = (clone $todayCheckIns)->count();
        $terlambat = (clone $todayCheckIns)->where('status', 'telat')->count();
        $belumHadir = max(0, $totalKaryawan - $hadirHariIni);
        $attendanceRate = $totalKaryawan > 0
            ? min(100, (int) round(($hadirHariIni / $totalKaryawan) * 100))
            : 0;

        $weekStart = now()->copy()->subDays(6)->toDateString();
        $weeklyQuery = (clone $attendanceScope)
            ->whereBetween('date', [$weekStart, $today])
            ->whereNotNull('check_in')
            ->whereIn('status', $attendanceStatuses);
        $dailyTotals = (clone $weeklyQuery)
            ->selectRaw("date, COUNT(*) as total, SUM(CASE WHEN status = 'telat' THEN 1 ELSE 0 END) as late_total")
            ->groupBy('date')
            ->get()
            ->keyBy(fn ($attendance) => Carbon::parse($attendance->date)->toDateString());
        $weeklyAttendance = collect(range(6, 0))->map(function ($daysAgo) use ($dailyTotals) {
            $date = now()->subDays($daysAgo)->toDateString();
            $dailyAttendance = $dailyTotals->get($date);
            $total = (int) ($dailyAttendance->total ?? 0);
            $late = (int) ($dailyAttendance->late_total ?? 0);

            return [
                'date' => $date,
                'label' => Carbon::parse($date)->translatedFormat('D'),
                'total' => $total,
                'late' => $late,
                'on_time' => $total - $late,
            ];
        });
        $weeklyPeak = max(1, (int) $weeklyAttendance->max('total'));

        $monthStart = now()->copy()->startOfMonth()->toDateString();
        $monthlyAttendances = (clone $attendanceScope)
            ->whereBetween('date', [$monthStart, $today])
            ->whereNotNull('check_in')
            ->whereIn('status', $attendanceStatuses);
        $monthlyAttendanceCount = (clone $monthlyAttendances)->count();
        $monthlyLateCount = (clone $monthlyAttendances)->where('status', 'telat')->count();

        $recentAttendances = (clone $todayAttendances)
            ->with('user')
            ->latest('updated_at')
            ->take(8)
            ->get();
        $todayRecord = $isAdmin ? null : (clone $todayAttendances)->latest('updated_at')->first();
        $activeAttendance = Attendance::where('user_id', $user->id)
            ->whereDate('date', now()->toDateString())
            ->whereIn('status', $attendanceStatuses)
            ->whereNotNull('check_in')
            ->whereNull('check_out')
            ->latest()
            ->first();

        return view('dashboard', compact(
            'totalKaryawan',
            'hadirHariIni',
            'terlambat',
            'belumHadir',
            'attendanceRate',
            'weeklyAttendance',
            'weeklyPeak',
            'monthlyAttendanceCount',
            'monthlyLateCount',
            'recentAttendances',
            'todayRecord',
            'user',
            'activeAttendance',
            'isAdmin',
            'isOnLeaveToday',
            'hasIzinToday'
        ));
    }
}
