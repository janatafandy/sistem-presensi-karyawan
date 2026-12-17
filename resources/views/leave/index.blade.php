@extends('layouts.app')

@section('title', 'Form Ketidakhadiran & Cuti | Presensi QR')

@section('content')
<div class="corporate-page corporate-leave-page">
    <header class="corporate-page-heading">
        <div class="corporate-heading-copy">
            <span class="corporate-eyebrow"><i class="fa-solid fa-calendar-plus" aria-hidden="true"></i> FORM KETIDAKHADIRAN &amp; CUTI</span>
            <h1>Form Ketidakhadiran &amp; Cuti</h1>
            <p>Izin dan sakit dicatat langsung untuk hari ini dengan foto bukti. Pengajuan cuti tetap menunggu persetujuan admin.</p>
        </div>
    </header>

    <section class="corporate-metric-grid leave-metric-grid" aria-label="Kuota cuti tahunan">
        <article class="corporate-metric corporate-metric-teal">
            <span class="corporate-metric-icon"><i class="fa-solid fa-calendar-check" aria-hidden="true"></i></span>
            <span class="corporate-metric-label">Kuota cuti tahunan</span>
            <strong>{{ $annualDays }}</strong>
            <small>Hari cuti per tahun</small>
        </article>
        <article class="corporate-metric corporate-metric-coral">
            <span class="corporate-metric-icon"><i class="fa-solid fa-calendar-minus" aria-hidden="true"></i></span>
            <span class="corporate-metric-label">Cuti sudah digunakan</span>
            <strong>{{ $usedDays }}</strong>
            <small>Pengajuan yang disetujui</small>
        </article>
        <article class="corporate-metric corporate-metric-indigo">
            <span class="corporate-metric-icon"><i class="fa-solid fa-hourglass-half" aria-hidden="true"></i></span>
            <span class="corporate-metric-label">Sisa cuti Anda</span>
            <strong>{{ $remainingDays }}</strong>
            <small>Hari yang masih tersedia</small>
        </article>
    </section>

    <div class="leave-progress" aria-label="Sisa kuota cuti">
        <div class="leave-progress-label"><span>Penggunaan cuti tahunan</span><strong>{{ $usedDays }} / {{ $annualDays }} hari</strong></div>
        <div class="leave-progress-track"><span style="width: {{ $annualDays > 0 ? min(100, ($usedDays / $annualDays) * 100) : 0 }}%"></span></div>
    </div>

    <section class="corporate-panel leave-form-panel">
        <div class="corporate-panel-heading">
            <div class="corporate-panel-title">
                <span class="corporate-panel-icon"><i class="fa-solid fa-file-circle-plus" aria-hidden="true"></i></span>
                <div><span class="corporate-panel-eyebrow">FORM PENGAJUAN</span><h2>Ajukan izin, sakit, atau cuti</h2></div>
            </div>
        </div>
        @if($activeLeave)
            <div class="flash flash-error" role="status">
                Anda sedang cuti sampai {{ \Illuminate\Support\Carbon::parse($activeLeave->leave_end_date)->translatedFormat('d M Y') }}. Pengajuan cuti baru dapat dilakukan setelah cuti selesai.
            </div>
        @else
            <form method="POST" action="{{ route('leave.store') }}" class="leave-form" enctype="multipart/form-data">
                @csrf
                <div>
                    <label for="request-type">Jenis pengajuan</label>
                    <select id="request-type" name="request_type" class="form-select">
                        <option value="izin" {{ old('request_type') === 'izin' ? 'selected' : '' }}>Izin</option>
                        <option value="sakit" {{ old('request_type') === 'sakit' ? 'selected' : '' }}>Sakit</option>
                        <option value="cuti" {{ old('request_type', 'cuti') === 'cuti' ? 'selected' : '' }}>Cuti</option>
                    </select>
                </div>

                <div id="absence-fields" hidden>
                    <div>
                        <label for="absence-photo">Foto bukti (wajib, JPG/PNG/WEBP, maks. 5 MB)</label>
                        <input id="absence-photo" type="file" name="absence_photo" accept="image/jpeg,image/png,image/webp" disabled>
                    </div>
                </div>

                <div id="cuti-fields">
                    <div class="leave-form-grid">
                        <div>
                            <label for="leave-start">Tanggal mulai</label>
                            <input id="leave-start" type="date" name="leave_start_date" value="{{ old('leave_start_date') }}" min="{{ now('Asia/Jakarta')->toDateString() }}" required>
                        </div>
                        <div>
                            <label for="leave-end">Tanggal selesai</label>
                            <input id="leave-end" type="date" name="leave_end_date" value="{{ old('leave_end_date') }}" min="{{ old('leave_start_date', now('Asia/Jakarta')->toDateString()) }}" required>
                        </div>
                    </div>
                </div>

                <div>
                    <label for="leave-reason">Alasan / keterangan</label>
                    <textarea id="leave-reason" name="reason" rows="4" maxlength="255" placeholder="Tuliskan alasan pengajuan..." required>{{ old('reason') }}</textarea>
                </div>
            @error('leave_start_date')<small class="corporate-form-error">{{ $message }}</small>@enderror
            @error('leave_end_date')<small class="corporate-form-error">{{ $message }}</small>@enderror
            @error('absence_photo')<small class="corporate-form-error">{{ $message }}</small>@enderror
            @error('reason')<small class="corporate-form-error">{{ $message }}</small>@enderror
            <p id="leave-duration-preview" class="leave-duration-preview" role="status" aria-live="polite">
                Pilih tanggal mulai dan selesai untuk melihat durasi cuti.
            </p>
            <p id="absence-note" class="leave-duration-preview" hidden>Silakan isi alasan Anda sebelum mengajukan izin atau sakit.</p>
            <button type="submit" class="corporate-action corporate-action-primary"><i class="fa-solid fa-paper-plane" aria-hidden="true"></i><span>Kirim pengajuan</span></button>
            </form>
            <script>
            (() => {
                const requestType = document.getElementById('request-type');
                const absenceFields = document.getElementById('absence-fields');
                const cutiFields = document.getElementById('cuti-fields');
                const absencePhoto = document.getElementById('absence-photo');
                const absenceNote = document.getElementById('absence-note');
                const startInput = document.getElementById('leave-start');
                const endInput = document.getElementById('leave-end');
                const preview = document.getElementById('leave-duration-preview');
                if (!requestType || !absenceFields || !cutiFields || !absencePhoto || !absenceNote || !startInput || !endInput || !preview) return;
                const earliestEndDate = endInput.min;

                const updateRequestType = () => {
                    const isCuti = requestType.value === 'cuti';
                    absenceFields.hidden = isCuti;
                    cutiFields.hidden = !isCuti;
                    absencePhoto.disabled = isCuti;
                    absencePhoto.required = !isCuti;
                    startInput.disabled = !isCuti;
                    endInput.disabled = !isCuti;
                    startInput.required = isCuti;
                    endInput.required = isCuti;
                    preview.hidden = !isCuti;
                    absenceNote.hidden = isCuti;
                };

                const updateDuration = () => {
                    endInput.min = startInput.value || earliestEndDate;
                    if (!startInput.value || !endInput.value) {
                        preview.textContent = 'Pilih tanggal mulai dan selesai untuk melihat durasi cuti.';
                        return;
                    }

                    const start = Date.parse(startInput.value + 'T00:00:00Z');
                    const end = Date.parse(endInput.value + 'T00:00:00Z');
                    if (!Number.isFinite(start) || !Number.isFinite(end) || end < start) {
                        preview.textContent = 'Tanggal selesai harus sama atau setelah tanggal mulai.';
                        return;
                    }

                    const days = Math.floor((end - start) / 86400000) + 1;
                    preview.textContent = 'Durasi cuti: ' + days + ' hari kalender.';
                };

                startInput.addEventListener('change', updateDuration);
                endInput.addEventListener('change', updateDuration);
                requestType.addEventListener('change', updateRequestType);
                updateRequestType();
                updateDuration();
            })();
            </script>
        @endif
    </section>

    <section class="corporate-panel leave-history-panel">
        <div class="corporate-panel-heading">
            <div class="corporate-panel-title">
                <span class="corporate-panel-icon"><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i></span>
                <div><span class="corporate-panel-eyebrow">RIWAYAT PENGAJUAN</span><h2>Pengajuan Anda</h2></div>
            </div>
        </div>
        <div class="corporate-table-wrap">
            <table class="corporate-table">
                <thead><tr><th>Jenis</th><th>Tanggal</th><th>Durasi</th><th>Alasan</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse($leaveRequests as $leave)
                        @php
                            $requestType = match($leave->status) {
                                'izin_pending', 'izin', 'izin_rejected' => 'Izin',
                                'sakit_pending', 'sakit', 'sakit_rejected' => 'Sakit',
                                default => 'Cuti',
                            };
                            $label = match($leave->status) {
                                'izin_pending', 'sakit_pending' => $requestType.' menunggu persetujuan',
                                'cuti_pending' => 'Pending',
                                'izin_rejected', 'sakit_rejected', 'cuti_rejected' => $requestType.' ditolak',
                                'izin', 'sakit' => $requestType.' tercatat',
                                'cuti' => 'Cuti disetujui',
                                default => 'Pending',
                            };
                            $dateStart = \Illuminate\Support\Carbon::parse($leave->leave_start_date);
                            $dateEnd = \Illuminate\Support\Carbon::parse($leave->leave_end_date);
                        @endphp
                        <tr>
                            <td>{{ $requestType }}</td>
                            <td>{{ $dateStart->equalTo($dateEnd) ? $dateStart->translatedFormat('d M Y') : $dateStart->translatedFormat('d M Y').' - '.$dateEnd->translatedFormat('d M Y') }}</td>
                            <td>{{ $leave->leave_days }} hari</td>
                            <td class="corporate-reason-cell">
                                {{ $leave->reason }}
                                @if(in_array($leave->status, ['izin', 'sakit'], true) && $leave->absence_photo_path)
                                    <br><a href="{{ route('attendance.absence-evidence.show', $leave->id) }}" target="_blank" rel="noopener">Lihat foto bukti</a>
                                @endif
                            </td>
                            <td><span class="corporate-status {{ $leave->leave_status === 'approved' ? 'corporate-status-present' : 'corporate-status-pending' }}"><i></i>{{ $label }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><div class="corporate-empty-state"><strong>Belum ada pengajuan</strong><small>Pengajuan izin, sakit, dan cuti akan tampil di sini.</small></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
