@extends('layouts.app')

@section('title', 'Persetujuan Cuti | Presensi QR')

@section('content')
<div class="corporate-page corporate-leave-page">
    <header class="corporate-page-heading">
        <div class="corporate-heading-copy">
            <span class="corporate-eyebrow"><i class="fa-solid fa-file-signature" aria-hidden="true"></i> ADMIN / PENGAJUAN</span>
            <h1>Persetujuan cuti</h1>
            <p>Halaman ini hanya untuk menyetujui atau menolak pengajuan cuti karyawan. Izin dan sakit langsung dicatat oleh karyawan.</p>
        </div>
    </header>

    <section class="corporate-panel leave-history-panel">
        <div class="corporate-panel-heading">
            <div class="corporate-panel-title">
                <span class="corporate-panel-icon"><i class="fa-solid fa-list-check" aria-hidden="true"></i></span>
                <div><span class="corporate-panel-eyebrow">PENGAJUAN KARYAWAN</span><h2>Pengajuan cuti</h2></div>
            </div>
        </div>
        <div class="corporate-table-wrap">
            <table class="corporate-table">
                <thead><tr><th>Karyawan</th><th>Jenis</th><th>Tanggal</th><th>Durasi</th><th>Alasan</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                    @forelse($requests as $leave)
                        @php
                            $requestType = 'Cuti';
                            $label = match($leave->leave_status) {
                                'approved' => $requestType.' disetujui',
                                'rejected' => $requestType.' ditolak',
                                default => 'Menunggu persetujuan',
                            };
                            $dateStart = \Illuminate\Support\Carbon::parse($leave->leave_start_date);
                            $dateEnd = \Illuminate\Support\Carbon::parse($leave->leave_end_date);
                        @endphp
                        <tr>
                            <td><strong>{{ $leave->user->name }}</strong></td>
                            <td>{{ $requestType }}</td>
                            <td>{{ $dateStart->equalTo($dateEnd) ? $dateStart->translatedFormat('d M Y') : $dateStart->translatedFormat('d M Y').' - '.$dateEnd->translatedFormat('d M Y') }}</td>
                            <td>{{ $leave->leave_days }} hari</td>
                            <td class="corporate-reason-cell">{{ $leave->reason }}</td>
                            <td><span class="corporate-status corporate-status-pending"><i></i>{{ $label }}</span></td>
                            <td>
                                @if($leave->leave_status === 'pending')
                                    <div class="leave-admin-actions">
                                        <form method="POST" action="{{ route('leave.approve', $leave) }}">@csrf<button type="submit" class="corporate-action corporate-action-primary">Setujui</button></form>
                                        <form method="POST" action="{{ route('leave.reject', $leave) }}">@csrf<button type="submit" class="corporate-action corporate-action-secondary">Tolak</button></form>
                                    </div>
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><div class="corporate-empty-state"><strong>Belum ada pengajuan</strong></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
