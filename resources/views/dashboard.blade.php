@extends('layouts.app')

@section('title', 'Ringkasan | Presensi QR')

@section('content')
<div
    id="dashboard-page"
    class="dashboard-page {{ $isAdmin ? 'dashboard-admin' : 'dashboard-user' }}"
    data-area-check-url="{{ route('attendance.area.check') }}"
    data-csrf-token="{{ csrf_token() }}"
>
    @if($errors->any())
        <div class="flash flash-error"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>{{ $errors->first() }}</div>
    @endif
    <div id="dashboard-area-notice" class="flash flash-error" role="alert" hidden></div>
    <section class="dashboard-heading">
        <div>
            <span class="dashboard-kicker">{{ $isAdmin ? 'Ringkasan tim' : 'Ruang kerja pribadi' }}</span>
            <h1>Selamat {{ now()->hour < 11 ? 'pagi' : (now()->hour < 15 ? 'siang' : (now()->hour < 19 ? 'sore' : 'malam')) }}, {{ $user->name }}</h1>
            <p>{{ now()->translatedFormat('l, d F Y') }} <span aria-hidden="true">&middot;</span> {{ $isAdmin ? 'Pantau kehadiran tim dalam satu tampilan.' : 'Pantau catatan dan status kehadiran Anda.' }}</p>
        </div>
        <div class="dashboard-heading-actions">
            <a class="dashboard-button dashboard-button-secondary" href="{{ route('rekap') }}"><i class="fa-regular fa-calendar-check" aria-hidden="true"></i><span>Lihat rekap</span></a>
            @if($isAdmin)
                <a class="dashboard-button dashboard-button-primary" href="{{ route('employees.index') }}"><i class="fa-solid fa-qrcode" aria-hidden="true"></i><span>Kelola QR</span></a>
            @elseif($isOnLeaveToday)
                <button type="button" class="dashboard-button dashboard-button-primary dashboard-action-disabled" disabled aria-describedby="leave-scan-notice"><i class="fa-solid fa-calendar-xmark" aria-hidden="true"></i><span>Scan presensi dinonaktifkan</span></button>
            @elseif($hasIzinToday)
                <button type="button" class="dashboard-button dashboard-button-primary dashboard-action-disabled" disabled aria-describedby="izin-scan-notice"><i class="fa-solid fa-calendar-check" aria-hidden="true"></i><span>Scan presensi dinonaktifkan</span></button>
            @else
                <a class="dashboard-button dashboard-button-primary dashboard-scan-link" href="{{ route('scan.camera') }}"><i class="fa-solid fa-camera" aria-hidden="true"></i><span>Scan presensi</span></a>
            @endif
        </div>
    </section>

    <section class="dashboard-kpi-grid" aria-label="Statistik kehadiran">
        <article class="dashboard-kpi">
            <div class="dashboard-kpi-top"><span>{{ $isAdmin ? 'Karyawan aktif' : 'Status hari ini' }}</span><span class="dashboard-kpi-icon kpi-icon-green"><i class="fa-solid {{ $isAdmin ? 'fa-users' : 'fa-user-check' }}" aria-hidden="true"></i></span></div>
            <strong class="dashboard-kpi-value">{{ $isAdmin ? $totalKaryawan : (in_array($todayRecord?->status, ['izin_pending', 'sakit_pending'], true) ? ucfirst(str_replace('_pending', '', $todayRecord->status)).' menunggu' : (in_array($todayRecord?->status, ['izin_rejected', 'sakit_rejected'], true) ? ucfirst(str_replace('_rejected', '', $todayRecord->status)).' ditolak' : ($todayRecord?->status === 'izin' ? 'Izin' : ($todayRecord?->status === 'sakit' ? 'Sakit' : ($todayRecord?->status === 'alpha' ? 'Alpha' : (in_array($todayRecord?->status, ['cuti', 'cuti_pending'], true) ? ($todayRecord->status === 'cuti_pending' ? 'Cuti pending' : 'Cuti') : ($todayRecord?->check_in ? ($todayRecord->status === 'telat' ? 'Terlambat' : 'Hadir') : 'Belum hadir'))))))) }}</strong>
            <span class="dashboard-kpi-note">{{ $isAdmin ? 'Terdaftar di sistem' : ($todayRecord?->status === 'izin' ? 'Izin tercatat hari ini' : ($todayRecord?->status === 'sakit' ? 'Sakit tercatat hari ini' : ($todayRecord?->status === 'cuti' ? 'Cuti tercatat hari ini' : ($todayRecord?->check_in ? 'Presensi tercatat hari ini' : 'Belum ada presensi tercatat')))) }}</span>
        </article>
        <article class="dashboard-kpi">
            <div class="dashboard-kpi-top"><span>{{ $isAdmin ? 'Check-in hari ini' : 'Jam masuk' }}</span><span class="dashboard-kpi-icon kpi-icon-lime"><i class="fa-solid fa-arrow-right-to-bracket" aria-hidden="true"></i></span></div>
            <strong class="dashboard-kpi-value">{{ $isAdmin ? $hadirHariIni : (in_array($todayRecord?->status, ['izin', 'sakit', 'cuti'], true) ? '—' : ($todayRecord?->check_in ?? '--:--')) }}</strong>
            <span class="dashboard-kpi-note">{{ $isAdmin ? 'Presensi masuk tercatat' : 'Waktu check-in hari ini' }}</span>
        </article>
        <article class="dashboard-kpi">
            <div class="dashboard-kpi-top"><span>{{ $isAdmin ? 'Terlambat' : 'Hari hadir bulan ini' }}</span><span class="dashboard-kpi-icon kpi-icon-amber"><i class="fa-regular fa-clock" aria-hidden="true"></i></span></div>
            <strong class="dashboard-kpi-value">{{ $isAdmin ? $terlambat : $monthlyAttendanceCount }}</strong>
            <span class="dashboard-kpi-note">{{ $isAdmin ? 'Check-in setelah pukul 08.00' : 'Hari dengan check-in tercatat' }}</span>
        </article>
        <article class="dashboard-kpi">
            <div class="dashboard-kpi-top"><span>{{ $isAdmin ? 'Belum check-in' : 'Jam pulang' }}</span><span class="dashboard-kpi-icon kpi-icon-slate"><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i></span></div>
            <strong class="dashboard-kpi-value">{{ $isAdmin ? $belumHadir : (in_array($todayRecord?->status, ['izin', 'sakit', 'cuti'], true) ? '—' : ($todayRecord?->check_out ?? '--:--')) }}</strong>
            <span class="dashboard-kpi-note">{{ $isAdmin ? 'Belum ada kehadiran tercatat' : 'Waktu check-out hari ini' }}</span>
        </article>
    </section>

    <div class="dashboard-main-grid">
        <section class="dashboard-panel dashboard-chart-panel">
            <div class="dashboard-panel-heading">
                <div><span class="dashboard-panel-kicker">Tren mingguan</span><h2>Kehadiran 7 hari terakhir</h2></div>
                <a href="{{ route('rekap') }}" class="dashboard-text-link">Buka rekap <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i></a>
            </div>
            <div class="dashboard-chart-summary"><strong>{{ $weeklyAttendance->sum('total') }}</strong><span>check-in minggu ini</span></div>
            <div class="dashboard-chart" role="img" aria-label="Grafik check-in tujuh hari terakhir">
                @foreach($weeklyAttendance as $day)
                    @php
                        $barHeight = $day['total'] > 0 ? max(7, (int) round(($day['total'] / $weeklyPeak) * 100)) : 3;
                        $onTimeHeight = $day['total'] > 0 ? (int) round(($day['on_time'] / $day['total']) * 100) : 0;
                    @endphp
                    <div class="dashboard-chart-column" aria-label="{{ \Illuminate\Support\Carbon::parse($day['date'])->translatedFormat('d M') }}: {{ $day['total'] }} presensi">
                        <span class="dashboard-chart-count">{{ $day['total'] ?: '' }}</span>
                        <div class="dashboard-bar-track"><div class="dashboard-bar" style="height: {{ $barHeight }}%"><span class="dashboard-bar-late" style="height: {{ 100 - $onTimeHeight }}%"></span></div></div>
                        <span class="dashboard-chart-label">{{ $day['label'] }}</span>
                    </div>
                @endforeach
            </div>
            <div class="dashboard-chart-legend"><span><i class="legend-dot legend-dot-green"></i>Tepat waktu</span><span><i class="legend-dot legend-dot-amber"></i>Terlambat</span></div>
        </section>

        <section class="dashboard-panel dashboard-attendance-panel">
            <div class="dashboard-panel-heading"><div><span class="dashboard-panel-kicker">Kondisi hari ini</span><h2>{{ $isAdmin ? 'Kehadiran tim' : 'Kehadiran Anda' }}</h2></div><span class="dashboard-date-chip">{{ now()->format('d M') }}</span></div>
            <div class="dashboard-attendance-score"><strong>{{ $attendanceRate }}<small>%</small></strong><span>{{ $isAdmin ? 'karyawan sudah check-in' : ($todayRecord?->status === 'izin' ? 'izin tercatat hari ini' : ($todayRecord?->status === 'sakit' ? 'sakit tercatat hari ini' : ($todayRecord?->status === 'cuti' ? 'cuti tercatat hari ini' : ($todayRecord?->check_in ? 'presensi hari ini tercatat' : 'presensi belum tercatat')))) }}</span></div>
            <div class="dashboard-progress" role="progressbar" aria-label="Persentase kehadiran" aria-valuenow="{{ $attendanceRate }}" aria-valuemin="0" aria-valuemax="100"><span style="width: {{ $attendanceRate }}%"></span></div>
            <div class="dashboard-attendance-stats"><div><span class="legend-dot legend-dot-green"></span><span>Hadir</span><strong>{{ $hadirHariIni }}</strong></div><div><span class="legend-dot legend-dot-amber"></span><span>{{ $isAdmin ? 'Belum hadir' : 'Terlambat' }}</span><strong>{{ $isAdmin ? $belumHadir : $terlambat }}</strong></div></div>
            <div class="dashboard-monthly-note"><i class="fa-regular fa-calendar" aria-hidden="true"></i><span>{{ $isAdmin ? $monthlyAttendanceCount . ' check-in bulan ini' : $monthlyAttendanceCount . ' hari hadir bulan ini' }}</span><strong>{{ $isAdmin ? $monthlyLateCount . ' terlambat' : $monthlyLateCount . ' kali terlambat' }}</strong></div>
        </section>
    </div>

    <div class="dashboard-bottom-grid">
        <section class="dashboard-panel dashboard-activity-panel">
            <div class="dashboard-panel-heading"><div><span class="dashboard-panel-kicker">Aktivitas</span><h2>{{ $isAdmin ? 'Presensi hari ini' : 'Riwayat hari ini' }}</h2></div><span class="dashboard-date-label">{{ now()->translatedFormat('d M Y') }}</span></div>
            <div class="dashboard-table-wrap">
                <table class="dashboard-table">
                    <thead>
                        <tr>
                            @if($isAdmin)<th>Karyawan</th>@endif
                            <th>Status</th>
                            <th>Masuk</th>
                            <th>Pulang</th>
                            <th>Pulang cepat</th>
                            <th>Keterangan terlambat</th>
                            <th>Keterangan izin/sakit</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentAttendances as $attendance)
                            @php
                                $activityStatus = match ($attendance->status) {
                                    'izin_pending' => 'Izin menunggu persetujuan',
                                    'sakit_pending' => 'Sakit menunggu persetujuan',
                                    'izin_rejected' => 'Izin ditolak',
                                    'sakit_rejected' => 'Sakit ditolak',
                                    'izin' => 'Izin',
                                    'sakit' => 'Sakit',
                                    'alpha' => 'Alpha',
                                    'cuti' => 'Cuti',
                                    'telat' => 'Terlambat',
                                    'hadir' => 'Hadir',
                                    default => 'Menunggu',
                                };
                            @endphp
                            <tr>
                                @if($isAdmin)<td><span class="dashboard-person"><span class="dashboard-person-avatar">{{ strtoupper(substr($attendance->user->name ?? 'U', 0, 1)) }}</span>{{ $attendance->user->name ?? 'Akun tidak ditemukan' }}</span></td>@endif
                                <td><span class="dashboard-status {{ $attendance->status === 'telat' ? 'status-late' : (in_array($attendance->status, ['hadir', 'pending']) && $attendance->check_in ? 'status-present' : 'status-pending') }}"><i aria-hidden="true"></i>{{ $activityStatus }}</span></td>
                                <td>{{ !in_array($attendance->status, ['izin', 'sakit'], true) && $attendance->check_in ? \Illuminate\Support\Carbon::parse($attendance->check_in)->format('H:i') : '—' }}</td>
                                <td>{{ !in_array($attendance->status, ['izin', 'sakit'], true) && $attendance->check_out ? \Illuminate\Support\Carbon::parse($attendance->check_out)->format('H:i') : '—' }}</td>
                                <td class="dashboard-reason-cell">{{ $attendance->early_checkout_reason ?: '—' }}</td>
                                <td class="dashboard-reason-cell">
                                    @if($attendance->status === 'telat')
                                        {{ $attendance->reason ?: '—' }}
                                        @if($attendance->selfie_path)
                                            <a href="{{ route('attendance.selfie.show', $attendance->id) }}" target="_blank">Lihat foto</a>
                                        @endif
                                        @if($attendance->late_photo_path)
                                            <br><a href="{{ route('attendance.late-evidence.show', $attendance->id) }}" target="_blank" rel="noopener">Lihat foto bukti</a>
                                        @endif
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="dashboard-reason-cell">
                                    @if(in_array($attendance->status, ['izin', 'sakit'], true))
                                        {{ ucfirst($attendance->status).($attendance->reason ? ' - '.$attendance->reason : '') }}
                                        @if($attendance->absence_photo_path)
                                            <br><a href="{{ route('attendance.absence-evidence.show', $attendance->id) }}" target="_blank" rel="noopener">Lihat foto bukti</a>
                                        @endif
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="{{ $isAdmin ? 7 : 6 }}"><div class="dashboard-empty"><i class="fa-regular fa-calendar-xmark" aria-hidden="true"></i><span>Belum ada presensi tercatat hari ini.</span></div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="dashboard-panel dashboard-quick-panel">
            <div class="dashboard-panel-heading"><div><span class="dashboard-panel-kicker">Pintasan</span><h2>Aksi cepat</h2></div><i class="fa-solid fa-arrow-up-right-from-square dashboard-heading-icon" aria-hidden="true"></i></div>
            @if($isAdmin)
                <a class="dashboard-quick-action" href="{{ route('employees.index') }}"><span class="quick-action-icon"><i class="fa-solid fa-qrcode" aria-hidden="true"></i></span><span><strong>Kelola QR presensi</strong><small>Pilih karyawan dan buat QR hari ini</small></span><i class="fa-solid fa-arrow-right quick-action-arrow" aria-hidden="true"></i></a>
                <a class="dashboard-quick-action" href="{{ route('employees.index') }}"><span class="quick-action-icon quick-action-icon-light"><i class="fa-solid fa-users" aria-hidden="true"></i></span><span><strong>Data karyawan</strong><small>Kelola akun dan akses tim</small></span><i class="fa-solid fa-arrow-right quick-action-arrow" aria-hidden="true"></i></a>
            @elseif($isOnLeaveToday)
                <button type="button" class="dashboard-quick-action dashboard-action-disabled" disabled aria-describedby="leave-scan-notice"><span class="quick-action-icon"><i class="fa-solid fa-calendar-xmark" aria-hidden="true"></i></span><span><strong>Scan QR dinonaktifkan</strong><small id="leave-scan-notice">Anda sedang cuti hari ini.</small></span><i class="fa-solid fa-ban quick-action-arrow" aria-hidden="true"></i></button>
            @elseif($hasIzinToday)
                <button type="button" class="dashboard-quick-action dashboard-action-disabled" disabled aria-describedby="izin-scan-notice"><span class="quick-action-icon"><i class="fa-solid fa-calendar-check" aria-hidden="true"></i></span><span><strong>Scan QR dinonaktifkan</strong><small id="izin-scan-notice">Ketidakhadiran sudah tercatat hari ini.</small></span><i class="fa-solid fa-ban quick-action-arrow" aria-hidden="true"></i></button>
            @elseif($activeAttendance)
                @php($earlyCheckout = now('Asia/Jakarta')->lt(now('Asia/Jakarta')->setTime(17, 0, 0)))
                <form method="POST" action="{{ route('qr.checkout', $activeAttendance->id) }}" class="dashboard-checkout-form">
                    @csrf
                    @if($earlyCheckout)
                        <label for="early-checkout-reason"><strong>Alasan pulang cepat <span aria-hidden="true">*</span></strong></label>
                        <textarea id="early-checkout-reason" class="dashboard-checkout-reason" name="reason" maxlength="255" rows="3" placeholder="Jelaskan alasan pulang sebelum pukul 17.00" required></textarea>
                    @endif
                    <button type="submit" class="dashboard-quick-action dashboard-checkout-submit">
                        <span class="quick-action-icon"><i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i></span>
                        <span><strong>Absen keluar sekarang</strong><small>Check-in {{ \Illuminate\Support\Carbon::parse($activeAttendance->check_in)->format('H:i') }}{{ $earlyCheckout ? ' · Alasan wajib sebelum 17.00' : '' }}</small></span>
                        <i class="fa-solid fa-arrow-right quick-action-arrow" aria-hidden="true"></i>
                    </button>
                </form>
            @else
                <a class="dashboard-quick-action dashboard-scan-link" href="{{ route('scan.camera') }}"><span class="quick-action-icon"><i class="fa-solid fa-camera" aria-hidden="true"></i></span><span><strong>Scan QR presensi</strong><small>{{ $todayRecord?->status === 'izin' ? 'Izin hari ini sudah tercatat' : ($todayRecord?->check_in ? 'Presensi hari ini sudah tercatat' : 'Buka kamera untuk memindai QR') }}</small></span><i class="fa-solid fa-arrow-right quick-action-arrow" aria-hidden="true"></i></a>
            @endif
            <a class="dashboard-quick-footer" href="{{ route('rekap') }}">Lihat semua riwayat <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
        </section>
    </div>
</div>
@unless($isAdmin)
<script>
    (() => {
        const page = document.getElementById('dashboard-page');
        const notice = document.getElementById('dashboard-area-notice');
        if (!page || !notice) return;

        const showNotice = (message) => {
            notice.textContent = message;
            notice.hidden = false;
        };

        const checkAreaAndOpenScanner = async (event) => {
            event.preventDefault();
            const scannerUrl = event.currentTarget.href;
            if (!window.isSecureContext || !navigator.geolocation) {
                showNotice('Lokasi kantor memerlukan HTTPS atau localhost dan izin lokasi aktif.');
                return;
            }

            try {
                const position = await new Promise((resolve, reject) => {
                    navigator.geolocation.getCurrentPosition(resolve, reject, {
                        enableHighAccuracy: true,
                        timeout: 15000,
                        maximumAge: 0
                    });
                });
                const response = await fetch(page.dataset.areaCheckUrl, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': page.dataset.csrfToken
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({
                        latitude: position.coords.latitude,
                        longitude: position.coords.longitude
                    })
                });
                const result = await response.json();
                if (!response.ok) {
                    showNotice(result.message || 'Anda di luar area kantor.');
                    return;
                }

                window.location.assign(scannerUrl);
            } catch (error) {
                showNotice(error && error.code === 1
                    ? 'Izin lokasi ditolak. Aktifkan izin lokasi untuk scan presensi.'
                    : error && error.message
                        ? error.message
                        : 'Lokasi kantor tidak dapat diperiksa. Coba kembali.');
            }
        };

        page.querySelectorAll('.dashboard-scan-link').forEach((link) => {
            link.addEventListener('click', checkAreaAndOpenScanner);
        });
    })();
</script>
@endunless
@endsection