<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar | Presensi QR</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/presensi-mark.svg') }}?v=2">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=DM+Serif+Display:ital@0;1&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
    <link rel="stylesheet" href="{{ asset('css/ui-enhancements.css') }}">
    <link rel="stylesheet" href="{{ asset('css/polished-ui.css') }}?v=login-compact-1">
    <link rel="stylesheet" href="{{ asset('css/signature-ui.css') }}?v=signature-12">
</head>
<body class="auth-body">
    <div class="auth-page">
        <section class="auth-visual">
            <a class="auth-brand" href="{{ route('login') }}">
                <img src="{{ asset('images/presensi-mark.svg') }}?v=2" alt="Logo Presensi" class="auth-brand-logo">
                <span><strong>Presensi</strong><small>QR workspace</small></span>
            </a>
            <div class="auth-copy">
                <span class="auth-kicker">Workspace internal</span>
                <h1>Satu akun untuk presensi yang lebih rapi.</h1>
                <p>Buat akun baru untuk mulai menggunakan sistem presensi internal.</p>
            </div>
            <div class="auth-visual-note"><i class="fa-solid fa-lock"></i> Data akun terlindungi di ruang kerja internal</div>
        </section>
        <section class="auth-panel">
            <div class="auth-card">
                <span class="auth-eyebrow">Mulai sekarang</span>
                <h2>Buat akun baru</h2>
                <p class="auth-intro">Lengkapi data berikut untuk mulai menggunakan Presensi QR.</p>

                @if ($errors->any())
                    <div class="auth-error">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form class="auth-form" method="POST" action="{{ route('register') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="auth-field">
                        <label for="name">Nama lengkap</label>
                        <input id="name" type="text" name="name" value="{{ old('name') }}" placeholder="Contoh: Budi Santoso" required autofocus>
                    </div>
                    <div class="auth-field">
                        <label for="age">Umur</label>
                        <input id="age" type="number" name="age" value="{{ old('age') }}" min="16" max="100" placeholder="Umur dalam tahun" required>
                    </div>
                    <div class="auth-field">
                        <label for="division">Divisi</label>
                        <input id="division" type="text" name="division" value="{{ old('division') }}" maxlength="100" placeholder="Contoh: Operasional" required>
                    </div>
                    <div class="auth-field">
                        <label for="email">Alamat email</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="nama@perusahaan.com" required>
                    </div>
                    <div class="auth-field">
                        <label for="password">Kata sandi</label>
                        <input id="password" type="password" name="password" placeholder="Minimal 8 karakter" required>
                    </div>
                    <div class="auth-field">
                        <label for="password_confirmation">Konfirmasi kata sandi</label>
                        <input id="password_confirmation" type="password" name="password_confirmation" placeholder="Ulangi kata sandi" required>
                    </div>
                    <div class="auth-field">
                        <label for="profile_photo">Foto profil (opsional)</label>
                        <input id="profile_photo" type="file" name="profile_photo" accept="image/jpeg,image/png,image/webp">
                        @error('profile_photo')
                            <span class="auth-error">{{ $message }}</span>
                        @enderror
                    </div>
                    <button type="submit" class="auth-button">Buat akun <i class="fa-solid fa-arrow-right"></i></button>
                </form>
                <p class="auth-switch">Sudah punya akun? <a href="{{ route('login') }}">Masuk di sini</a></p>
            </div>
        </section>
    </div>
</body>
</html>
