<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <style>
        @page { margin: 30px 32px 54px; }
        body { color: #202b3c; font-family: DejaVu Sans, sans-serif; font-size: 10px; }
        .letterhead { border-bottom: 3px solid #172554; display: table; margin-bottom: 20px; padding: 4px 0 14px; width: 100%; }
        .letterhead-logo, .letterhead-company, .letterhead-office { display: table-cell; vertical-align: middle; }
        .letterhead-logo { width: 90px; }
        .letterhead-logo img { height: 72px; width: 72px; object-fit: contain; }
        .letterhead-company { text-align: center; }
        .company-name { color: #172554; font-size: 18px; font-weight: bold; margin-bottom: 5px; }
        .company-address { color: #64748b; font-size: 8.5px; line-height: 1.5; }
        .letterhead-office { width: 90px; color: #64748b; font-size: 9px; text-align: right; }
        .company-description { color: #64748b; font-size: 9px; margin-bottom: 3px; }
        h1 { color: #172554; font-size: 20px; margin: 0 0 5px; text-align: center; }
        .meta { color: #64748b; margin-bottom: 14px; text-align: center; }
        .summary { background: #f1f5f9; border: 1px solid #e2e8f0; margin-bottom: 12px; padding: 9px 12px; }
        table { border-collapse: collapse; width: 100%; }
        th { background: #172554; color: #fff; font-weight: bold; text-align: left; }
        th, td { border: 1px solid #dbe2ea; padding: 7px 8px; }
        tr:nth-child(even) { background: #f8fafc; }
        tr { page-break-inside: avoid; }
        .number, .date, .time { white-space: nowrap; }
        .empty { color: #64748b; text-align: center; }
        .signature-block { margin-left: auto; margin-top: 28px; page-break-inside: avoid; text-align: center; width: 210px; }
        .signature-date { color: #334155; margin-bottom: 5px; }
        .signature-knowledge { color: #334155; margin-bottom: 5px; }
        .signature-title { color: #64748b; }
        .signature-space { height: 54px; }
        .signature-name { border-bottom: 1px solid #334155; color: #172554; display: inline-block; font-size: 12px; font-weight: bold; padding: 0 16px 3px; }
    </style>
</head>
<body>
    <header class="letterhead">
        <div class="letterhead-logo"><img src="{{ public_path('images/equityworld-logo.png') }}" alt="Logo PT Equityworld Futures"></div>
        <div class="letterhead-company">
            <div class="company-name">PT Equityworld Futures</div>
            <div class="company-address">Sahid Sudirman Center Lt. 9 Unit C, D, G, H &amp; Lt. 21 Unit A<br>Jl. Jend. Sudirman No. 86, Kel. Karet Tengsin, Kec. Tanah Abang<br>Jakarta Pusat, DKI Jakarta 10220</div>
        </div>
        <div class="letterhead-office">PEOPLE &amp; TIME OFFICE</div>
    </header>

    <h1>REKAP PRESENSI KARYAWAN</h1>
    <div class="meta">
        {{ $user->isAdmin() ? 'Seluruh karyawan' : 'Karyawan: ' . $user->name }}
        &nbsp;|&nbsp; Dicetak {{ $generatedAt->translatedFormat('d F Y, H:i') }}
    </div>
    <div class="summary">
        Total riwayat presensi: <strong>{{ $attendances->count() }}</strong>
        &nbsp;|&nbsp; Total kehadiran: <strong>{{ $attendances->where('status', 'hadir')->count() }}</strong>
        &nbsp;|&nbsp; Check-in: <strong>{{ $attendances->filter(fn ($attendance) => filled($attendance->check_in))->count() }}</strong>
        &nbsp;|&nbsp; Check-out: <strong>{{ $attendances->filter(fn ($attendance) => filled($attendance->check_out))->count() }}</strong>
        &nbsp;|&nbsp; Terlambat: <strong>{{ $attendances->where('status', 'telat')->count() }}</strong>
        &nbsp;|&nbsp; Izin: <strong>{{ $attendances->where('status', 'izin')->count() }}</strong>
        &nbsp;|&nbsp; Sakit: <strong>{{ $attendances->where('status', 'sakit')->count() }}</strong>
        &nbsp;|&nbsp; Cuti: <strong>{{ $attendances->where('status', 'cuti')->count() }}</strong>
        &nbsp;|&nbsp; Alpha: <strong>{{ $attendances->where('status', 'alpha')->count() }}</strong>
    </div>

    <table>
        <thead>
            <tr>
                <th class="number">No.</th>
                <th>Nama</th>
                <th>Tanggal</th>
                <th>Masuk</th>
                <th>Keluar</th>
                <th>Status</th>
                <th>Pulang Cepat</th>
                <th>Keterangan Terlambat</th>
                <th>Keterangan Izin/Sakit</th>
            </tr>
        </thead>
        <tbody>
            @forelse($attendances as $attendance)
                @php
                    $statusLabel = match ($attendance->status) {
                        'hadir' => 'Hadir',
                        'telat' => 'Terlambat',
                        'izin' => 'Izin',
                        'sakit' => 'Sakit',
                        'izin_pending' => 'Izin menunggu persetujuan',
                        'sakit_pending' => 'Sakit menunggu persetujuan',
                        'izin_rejected' => 'Izin ditolak',
                        'sakit_rejected' => 'Sakit ditolak',
                        'cuti' => 'Cuti',
                        'cuti_pending' => 'Cuti pending',
                        'cuti_rejected' => 'Cuti ditolak',
                        'alpha' => 'Alpha',
                        default => 'Menunggu',
                    };
                    $earlyCheckoutReason = $attendance->early_checkout_reason ?: '-';
                    $lateReason = $attendance->status === 'telat' ? ($attendance->reason ?: '-') : '-';
                    $absenceStatuses = ['izin', 'sakit', 'izin_pending', 'sakit_pending', 'izin_rejected', 'sakit_rejected'];
                    $leaveReason = in_array($attendance->status, $absenceStatuses, true)
                        ? ucfirst(str_replace('_pending', '', str_replace('_rejected', '', $attendance->status))) . ($attendance->reason ? ' - ' . $attendance->reason : '')
                        : '-';
                @endphp
                <tr>
                    <td class="number">{{ $loop->iteration }}</td>
                    <td>{{ $attendance->user->name ?? 'User dihapus' }}</td>
                    <td class="date">{{ \Illuminate\Support\Carbon::parse($attendance->date)->translatedFormat('d M Y') }}</td>
                    <td class="time">{{ !in_array($attendance->status, $absenceStatuses, true) && $attendance->check_in ? \Illuminate\Support\Carbon::parse($attendance->check_in)->format('H:i') : '-' }}</td>
                    <td class="time">{{ !in_array($attendance->status, $absenceStatuses, true) && $attendance->check_out ? \Illuminate\Support\Carbon::parse($attendance->check_out)->format('H:i') : '-' }}</td>
                    <td>{{ $statusLabel }}</td>
                    <td>{{ $earlyCheckoutReason }}</td>
                    <td>{{ $lateReason }}</td>
                    <td>{{ $leaveReason }}</td>
                </tr>
            @empty
                <tr><td class="empty" colspan="9">Tidak ada data presensi.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="signature-block">
        <div class="signature-date">Jakarta, {{ $generatedAt->translatedFormat('l, d F Y') }}</div>
        <div class="signature-knowledge">Dalam Sepengetahuan</div>
        <div class="signature-title">Management Office (MO)</div>
        <div class="signature-space"></div>
        <div class="signature-name">(Wulan andi, S. I. Kom)</div>
    </div>
</body>
</html>
