@extends('layouts.app')

@section('title', 'Rekap Presensi | Presensi QR')

@section('content')
<div class="corporate-page corporate-recap-page">
    <header class="corporate-page-heading">
        <div class="corporate-heading-copy">
            <span class="corporate-eyebrow"><i class="fa-solid fa-chart-column" aria-hidden="true"></i> PUSAT INFORMASI / PRESENSI</span>
            <h1>Rekap presensi</h1>
            <p>Riwayat kehadiran tersusun rapi untuk membantu Anda melihat aktivitas tim.</p>
        </div>
        @if(Auth::user()->isAdmin())
            <div class="corporate-heading-actions">
                <a href="{{ route('rekap.pdf') }}" class="corporate-action corporate-action-primary"><i class="fa-solid fa-file-pdf" aria-hidden="true"></i><span>Unduh PDF</span></a>
                <a href="{{ route('qr.generate', Auth::id()) }}" class="corporate-action corporate-action-secondary"><i class="fa-solid fa-qrcode" aria-hidden="true"></i><span>Buat QR</span></a>
            </div>
        @endif
    </header>

    <section class="corporate-metric-grid" aria-label="Ringkasan rekap presensi">
        <article class="corporate-metric corporate-metric-indigo">
            <span class="corporate-metric-icon"><i class="fa-solid fa-layer-group" aria-hidden="true"></i></span>
            <span class="corporate-metric-label">Total riwayat presensi</span>
            <strong>{{ $summary['total_records'] }}</strong>
            <small>Semua data riwayat presensi</small>
        </article>
        <article class="corporate-metric corporate-metric-teal">
            <span class="corporate-metric-icon"><i class="fa-solid fa-user-check" aria-hidden="true"></i></span>
            <span class="corporate-metric-label">Total kehadiran</span>
            <strong>{{ $summary['total_present'] }}</strong>
            <small>Absensi status hadir saja</small>
        </article>
        <article class="corporate-metric corporate-metric-coral">
            <span class="corporate-metric-icon"><i class="fa-regular fa-clock" aria-hidden="true"></i></span>
            <span class="corporate-metric-label">Terlambat</span>
            <strong>{{ $summary['total_late'] }}</strong>
            <small>Perlu menjadi perhatian</small>
        </article>
        <article class="corporate-metric corporate-metric-teal">
            <span class="corporate-metric-icon"><i class="fa-solid fa-user-check" aria-hidden="true"></i></span>
            <span class="corporate-metric-label">Check-in tercatat</span>
            <strong>{{ $summary['total_checkin'] }}</strong>
            <small>Presensi dengan jam masuk</small>
        </article>
        <article class="corporate-metric corporate-metric-slate">
            <span class="corporate-metric-icon"><i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i></span>
            <span class="corporate-metric-label">Check-out tercatat</span>
            <strong>{{ $summary['total_checkout'] }}</strong>
            <small>Presensi dengan jam pulang</small>
        </article>
        <article class="corporate-metric corporate-metric-slate">
            <span class="corporate-metric-icon"><i class="fa-solid fa-calendar-minus" aria-hidden="true"></i></span>
            <span class="corporate-metric-label">Izin</span>
            <strong>{{ $summary['total_leave'] }}</strong>
            <small>Total keterangan izin</small>
        </article>
        <article class="corporate-metric corporate-metric-coral">
            <span class="corporate-metric-icon"><i class="fa-solid fa-heart-pulse" aria-hidden="true"></i></span>
            <span class="corporate-metric-label">Sakit</span>
            <strong>{{ $summary['total_sick'] }}</strong>
            <small>Total keterangan sakit</small>
        </article>
        <article class="corporate-metric corporate-metric-indigo">
            <span class="corporate-metric-icon"><i class="fa-solid fa-briefcase" aria-hidden="true"></i></span>
            <span class="corporate-metric-label">Cuti</span>
            <strong>{{ $summary['total_holiday'] }}</strong>
            <small>Total keterangan cuti</small>
        </article>
        <article class="corporate-metric corporate-metric-coral">
            <span class="corporate-metric-icon"><i class="fa-solid fa-user-xmark" aria-hidden="true"></i></span>
            <span class="corporate-metric-label">Alpha</span>
            <strong>{{ $summary['total_alpha'] }}</strong>
            <small>Presensi menunggu setelah 17.00</small>
        </article>
    </section>

    <section class="corporate-panel">
        <div class="corporate-panel-heading">
            <div class="corporate-panel-title">
                <span class="corporate-panel-icon"><i class="fa-solid fa-list-check" aria-hidden="true"></i></span>
                <div><span class="corporate-panel-eyebrow">ARSIP KEHADIRAN</span><h2>Riwayat presensi</h2></div>
            </div>
            <span class="corporate-record-count"><strong>{{ $attendances->count() }}</strong> catatan</span>
        </div>
        <form class="corporate-recap-filter" method="GET" action="{{ route('rekap') }}">
            <div class="corporate-recap-filter-field">
                <label for="recap-status-filter">Filter status</label>
                <select id="recap-status-filter" name="status" class="form-select">
                    <option value="" {{ $statusFilter === '' ? 'selected' : '' }}>Semua status</option>
                    <option value="hadir" {{ $statusFilter === 'hadir' ? 'selected' : '' }}>Hadir</option>
                    <option value="telat" {{ $statusFilter === 'telat' ? 'selected' : '' }}>Terlambat</option>
                    <option value="izin" {{ $statusFilter === 'izin' ? 'selected' : '' }}>Izin</option>
                    <option value="sakit" {{ $statusFilter === 'sakit' ? 'selected' : '' }}>Sakit</option>
                    <option value="izin_pending" {{ $statusFilter === 'izin_pending' ? 'selected' : '' }}>Izin menunggu persetujuan</option>
                    <option value="sakit_pending" {{ $statusFilter === 'sakit_pending' ? 'selected' : '' }}>Sakit menunggu persetujuan</option>
                    <option value="izin_rejected" {{ $statusFilter === 'izin_rejected' ? 'selected' : '' }}>Izin ditolak</option>
                    <option value="sakit_rejected" {{ $statusFilter === 'sakit_rejected' ? 'selected' : '' }}>Sakit ditolak</option>
                    <option value="cuti" {{ $statusFilter === 'cuti' ? 'selected' : '' }}>Cuti</option>
                    <option value="cuti_pending" {{ $statusFilter === 'cuti_pending' ? 'selected' : '' }}>Cuti pending</option>
                    <option value="cuti_rejected" {{ $statusFilter === 'cuti_rejected' ? 'selected' : '' }}>Cuti ditolak</option>
                    <option value="alpha" {{ $statusFilter === 'alpha' ? 'selected' : '' }}>Alpha</option>
                    <option value="pending" {{ $statusFilter === 'pending' ? 'selected' : '' }}>Menunggu</option>
                </select>
            </div>
            <button type="submit" class="corporate-action corporate-action-primary"><i class="fa-solid fa-filter" aria-hidden="true"></i><span>Terapkan</span></button>
            @if($statusFilter !== '')
                <a href="{{ route('rekap') }}" class="corporate-action corporate-action-secondary"><i class="fa-solid fa-xmark" aria-hidden="true"></i><span>Hapus filter</span></a>
            @endif
        </form>
        <div class="corporate-table-wrap">
            <table class="corporate-table">
                <thead><tr><th class="corporate-number-column">#</th><th>Nama</th><th>Tanggal</th><th>Masuk</th><th>Keluar</th><th>Status</th><th>Pulang cepat</th><th>Keterang terlambat</th><th>Keterangan izin/sakit</th></tr></thead>
                <tbody>
                    @forelse($attendances as $att)
                        @php
                            $statusClass = match ($att->status) {
                                'hadir' => 'corporate-status-present',
                                'telat' => 'corporate-status-late',
                                'izin' => 'corporate-status-leave',
                                'sakit' => 'corporate-status-leave',
                                'izin_pending' => 'corporate-status-pending',
                                'sakit_pending' => 'corporate-status-pending',
                                'izin_rejected' => 'corporate-status-pending',
                                'sakit_rejected' => 'corporate-status-pending',
                                'cuti' => 'corporate-status-holiday',
                                'cuti_pending' => 'corporate-status-pending',
                                'cuti_rejected' => 'corporate-status-pending',
                                'alpha' => 'corporate-status-pending',
                                default => 'corporate-status-pending',
                            };
                            $statusLabel = match ($att->status) {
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
                        @endphp
                        <tr>
                            <td class="corporate-number-column">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</td>
                            <td><span class="corporate-person"><span class="corporate-person-mark">{{ strtoupper(substr($att->user->name ?? 'U', 0, 1)) }}</span><span><strong>{{ $att->user->name ?? 'User dihapus' }}</strong><small>Anggota tim @if(Auth::user()->isAdmin() && $att->selfie_path)<a href="{{ route('attendance.selfie.show', $att->id) }}">Lihat foto bukti</a>@endif</small></span></span></td>
                            <td class="corporate-date-cell">{{ \Illuminate\Support\Carbon::parse($att->date)->translatedFormat('d M Y') }}</td>
                            <td class="corporate-time-cell">{{ !in_array($att->status, ['izin', 'sakit'], true) && $att->check_in ? \Illuminate\Support\Carbon::parse($att->check_in)->format('H:i') : '—' }}</td>
                            <td class="corporate-time-cell">{{ !in_array($att->status, ['izin', 'sakit'], true) && $att->check_out ? \Illuminate\Support\Carbon::parse($att->check_out)->format('H:i') : '—' }}</td>
                            <td><span class="corporate-status {{ $statusClass }}"><i aria-hidden="true"></i>{{ $statusLabel }}</span></td>
                            <td class="corporate-reason-cell">{{ $att->early_checkout_reason ?: '—' }}</td>
                            <td class="corporate-reason-cell">
                                @if($att->status === 'telat')
                                    {{ $att->reason ?: '—' }}
                                    @if($att->selfie_path)
                                        <br><a href="{{ route('attendance.selfie.show', $att->id) }}" target="_blank">Lihat foto bukti</a>
                                    @endif
                                    @if($att->late_photo_path)
                                        <br><a href="{{ route('attendance.late-evidence.show', $att->id) }}" target="_blank" rel="noopener">Lihat foto bukti keterlambatan</a>
                                    @endif
                                @else
                                    —
                                @endif
                            </td>
                            <td class="corporate-reason-cell">
                                @if(in_array($att->status, ['izin', 'sakit', 'izin_pending', 'sakit_pending', 'izin_rejected', 'sakit_rejected'], true))
                                    {{ ucfirst(str_replace('_pending', '', str_replace('_rejected', '', $att->status))).($att->reason ? ' - '.$att->reason : '') }}
                                    @if(in_array($att->status, ['izin', 'sakit'], true) && $att->absence_photo_path)
                                        <br><a href="{{ route('attendance.absence-evidence.show', $att->id) }}" target="_blank" rel="noopener">Lihat foto bukti</a>
                                    @endif
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9"><div class="corporate-empty-state"><span><i class="fa-regular fa-calendar-xmark" aria-hidden="true"></i></span><strong>Belum ada data presensi</strong><small>Riwayat kehadiran akan tampil di sini setelah tercatat.</small></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <footer class="corporate-panel-footer"><span><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> Data ditampilkan sesuai akses akun Anda.</span><span>PEOPLE &amp; TIME OFFICE</span></footer>
    </section>
</div>
@endsection
