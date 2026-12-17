@extends('layouts.app')

@section('title', 'Presensi QR')

@section('content')
<div class="scan-page">
    <div class="scan-card">
        <div class="scan-brand">
            <img src="{{ asset('images/presensi-brand.svg') }}?v=2" alt="Presensi QR" class="scan-brand-logo">
        </div>

        <div class="scan-header text-center">
            <span class="eyebrow">Presensi karyawan</span>
            <div class="scan-employee-profile">
                @if($user->profile_photo_path)
                    <img src="{{ route('profile.photo') }}" alt="Foto profil {{ $user->name }}">
                @else
                    <span class="scan-profile-placeholder" aria-label="Belum ada foto profil">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                @endif
            </div>
            <h2>{{ $user->name }}</h2>
            <p>{{ $user->age ? $user->age . ' tahun' : 'Umur belum diisi' }} &middot; {{ $user->division ?: 'Divisi belum diisi' }}</p>
            <p>{{ now('Asia/Jakarta')->translatedFormat('l, d F Y') }}</p>
        </div>

        @if (session('success'))
            <div class="flash flash-success"><i class="fa-solid fa-circle-check"></i>{{ session('success') }}</div>
        @endif

        @if (session('error'))
            <div class="flash flash-error"><i class="fa-solid fa-circle-exclamation"></i>{{ session('error') }}</div>
        @endif

        @if ($isCompleted)
            <div class="flash {{ $attendance->status === 'alpha' ? 'flash-error' : 'flash-success' }}">
                <i class="fa-solid {{ $attendance->status === 'alpha' ? 'fa-circle-exclamation' : 'fa-circle-check' }}"></i>
                @if ($attendance->status === 'alpha')
                    Anda berstatus Alpha karena presensi tidak diselesaikan sebelum pukul 17.00.
                @elseif ($attendance->status === 'izin' || $attendance->status === 'sakit')
                    Pengajuan {{ $attendance->status }} Anda telah disetujui.
                @elseif ($attendance->check_in)
                    Presensi sudah tercatat pukul {{ \Illuminate\Support\Carbon::parse($attendance->check_in)->format('H:i') }}
                    dengan status {{ ucfirst($attendance->status) }}.
                @else
                    Status presensi Anda: {{ ucfirst(str_replace('_', ' ', $attendance->status)) }}.
                @endif
            </div>
        @elseif (!$locationVerified)
            <div id="location-check-status" class="location-check-status" role="status" aria-live="polite">
                <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                <span>Memeriksa lokasi perangkat. Izinkan akses lokasi untuk melanjutkan presensi.</span>
            </div>
            <form id="location-check-form" method="POST" action="{{ route('attendance.location.check') }}" hidden>
                @csrf
                <input type="hidden" name="token" value="{{ $attendance->token }}">
                <input type="hidden" name="user_id" value="{{ $user->id }}">
                <input type="hidden" name="latitude">
                <input type="hidden" name="longitude">
                <input type="hidden" name="location_error">
            </form>
            <script>
                (() => {
                    const form = document.getElementById('location-check-form');
                    if (!form) return;

                    const showLocationError = (reason) => {
                        form.elements.location_error.value = reason;
                        form.submit();
                    };

                    if (!window.isSecureContext || !navigator.geolocation) {
                        showLocationError('unsupported');
                        return;
                    }

                    navigator.geolocation.getCurrentPosition(
                        (position) => {
                            form.elements.latitude.value = position.coords.latitude;
                            form.elements.longitude.value = position.coords.longitude;
                            form.submit();
                        },
                        (error) => {
                            const reason = error.code === 1
                                ? 'permission_denied'
                                : error.code === 3
                                    ? 'timeout'
                                    : 'unavailable';
                            showLocationError(reason);
                        },
                        { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
                    );
                })();
            </script>
        @elseif ($lateAttendance)
            <div class="flash flash-error" role="alert">
                <i class="fa-solid fa-clock"></i>
                Maaf, Anda terlambat. Mohon isi alasan keterlambatan.
            </div>
            @if($errors->has('late_reason'))
                <div class="flash flash-error" role="alert">{{ $errors->first('late_reason') }}</div>
            @endif
            @if($errors->has('late_photo'))
                <div class="flash flash-error" role="alert">{{ $errors->first('late_photo') }}</div>
            @endif
            <form method="POST" action="{{ route('scan.qr') }}" class="late-attendance-form" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="token" value="{{ $attendance->token }}">
                <input type="hidden" name="user_id" value="{{ $user->id }}">
                <label for="late-reason" class="form-label">Alasan terlambat</label>
                <textarea name="late_reason" id="late-reason" rows="4" class="form-control" maxlength="255" placeholder="Tuliskan alasan keterlambatan..." required>{{ old('late_reason') }}</textarea>
                <label for="late-photo" class="form-label mt-3">Foto bukti keterlambatan</label>
                <input type="file" name="late_photo" id="late-photo" class="form-control" accept="image/jpeg,image/png,image/webp" required>
                <small class="scan-note">Unggah foto JPG, PNG, atau WEBP maksimal 5 MB.</small>
                <button type="submit" class="btn btn-primary mt-3">Kirim alasan dan catat presensi</button>
            </form>
            <p class="scan-note"><small>Jika Anda kembali ke halaman utama tanpa mengisi alasan, status akan tercatat Alpha pada pukul 17.00.</small></p>
        @endif

        <div class="scan-footer">
            <a href="{{ route('dashboard') }}" class="finish-btn">Kembali ke halaman utama</a>
        </div>
    </div>
</div>
@endsection
