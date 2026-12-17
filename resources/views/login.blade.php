<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk | Presensi QR</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/presensi-mark.svg') }}?v=2">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=DM+Serif+Display:ital@0;1&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
    <link rel="stylesheet" href="{{ asset('css/ui-enhancements.css') }}">
    <link rel="stylesheet" href="{{ asset('css/polished-ui.css') }}?v=login-compact-1">
    <link rel="stylesheet" href="{{ asset('css/signature-ui.css') }}?v=signature-8">
</head>
<body class="auth-body">
    <div class="auth-page">
        <section class="auth-visual">
            <a class="auth-brand" href="{{ route('login') }}">
                <img src="{{ asset('images/presensi-mark.svg') }}?v=2" alt="Logo Presensi" class="auth-brand-logo">
                <span><strong>Presensi<span class="auth-brand-period">.</span></strong><small>PEOPLE &amp; TIME OFFICE</small></span>
            </a>
            <div class="auth-copy">
                <span class="auth-kicker"><span class="auth-kicker-line"></span> PEOPLE / TIME / RHYTHM</span>
                <h1>Ruang untuk<br>kerja yang <em>berarti.</em></h1>
                <p>Satu tempat untuk mengikuti ritme tim, merawat waktu, dan melihat setiap hari dengan lebih jernih.</p>
                <div class="auth-feature-list">
                    <div><span class="auth-feature-icon"><i class="fa-solid fa-chart-pie" aria-hidden="true"></i></span><span><strong>Ritme tim</strong><small>Terlihat dalam satu ringkasan.</small></span></div>
                    <div><span class="auth-feature-icon"><i class="fa-solid fa-qrcode" aria-hidden="true"></i></span><span><strong>Hadir tanpa repot</strong><small>Presensi praktis melalui QR.</small></span></div>
                    <div><span class="auth-feature-icon"><i class="fa-solid fa-file-lines" aria-hidden="true"></i></span><span><strong>Catatan yang utuh</strong><small>Riwayat tersusun rapi dan jelas.</small></span></div>
                </div>
            </div>
            <div class="auth-login-footer"><span><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> RUANG KERJA INTERNAL</span><span>PT EQUITYWORLDFUTURES <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i></span></div>
        </section>
        <section class="auth-panel">
            <div class="auth-card">
                <div class="auth-form-heading">
                    <div><span class="auth-eyebrow">PORTAL ANGGOTA</span><h2>Selamat datang<span class="auth-form-period">.</span></h2></div>
                    <span class="auth-index">01 <i class="fa-solid fa-arrow-down" aria-hidden="true"></i></span>
                </div>
                <p class="auth-intro">Masuk ke ruang kerja Anda dan lanjutkan hari dengan tenang.</p>

                @if ($errors->any())
                    <div class="auth-error"><i class="fa-solid fa-circle-exclamation"></i><span>{{ $errors->first() }}</span></div>
                @endif
                @if (session('status'))
                    <div class="auth-success"><i class="fa-solid fa-circle-check"></i><span>{{ session('status') }}</span></div>
                @endif

                <form class="auth-form" method="POST" action="{{ route('login') }}">
                    @csrf
                    <div class="auth-field">
                        <label for="email">ALAMAT EMAIL</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="nama@perusahaan.com" autocomplete="username" required autofocus>
                    </div>
                    <div class="auth-field">
                        <label for="password">KATA SANDI</label>
                        <input id="password" type="password" name="password" placeholder="Masukkan kata sandi" autocomplete="current-password" required>
                    </div>
                    <button type="submit" class="auth-button"><span>Masuk ke ruang kerja</span><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>
                </form>
                <p class="auth-switch"><span>Belum menjadi anggota?</span><a href="{{ route('register') }}">Buat akun <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i></a></p>
                <div class="auth-form-foot"><span><i class="fa-solid fa-lock" aria-hidden="true"></i> Koneksi terlindungi</span><span>EST. 2026</span></div>
            </div>
        </section>
    </div>
</body>
</html>
