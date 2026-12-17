<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Presensi QR')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/presensi-mark.svg') }}?v=2">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=DM+Serif+Display:ital@0;1&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/custom.css') }}?v=dashboard-5">
    <link rel="stylesheet" href="{{ asset('css/ui-enhancements.css') }}">
    <link rel="stylesheet" href="{{ asset('css/polished-ui.css') }}?v=login-compact-1">
    <link rel="stylesheet" href="{{ asset('css/signature-ui.css') }}?v=signature-12">
    <link rel="stylesheet" href="{{ asset('css/profile-attendance.css') }}?v=4">
</head>
<body class="{{ request()->routeIs('dashboard') ? 'dashboard-route' : '' }} @auth {{ Auth::user()->isAdmin() ? 'admin-shell' : 'user-shell' }} @endauth">
    <div class="app-shell">
        @auth
        <aside class="sidebar">
            <a class="brand" href="{{ route('dashboard') }}" target="_self">
                <img src="{{ asset('images/presensi-mark.svg') }}?v=2" alt="Logo Presensi" class="brand-logo-mini">
                <span><strong>Presensi</strong><small>{{ Auth::user()->isAdmin() ? 'ADMIN WORKSPACE' : 'RUANG KERJA' }}</small></span>
            </a>
            <div class="sidebar-label">{{ Auth::user()->isAdmin() ? 'Panel administrasi' : 'Menu utama' }}</div>
            <nav class="side-nav">
                <a class="side-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}" target="_self"><i class="fa-solid fa-chart-line"></i> Ringkasan</a>
                <a class="side-link {{ request()->routeIs('rekap') ? 'active' : '' }}" href="{{ route('rekap') }}" target="_self"><i class="fa-solid fa-calendar-check"></i> Rekap presensi</a>
                @if(Auth::user()->isAdmin())
                    <a class="side-link {{ request()->routeIs('leave.admin') ? 'active' : '' }}" href="{{ route('leave.admin') }}" target="_self"><i class="fa-solid fa-file-signature"></i> Persetujuan cuti</a>
                @else
                    <a class="side-link {{ request()->routeIs('leave.*') ? 'active' : '' }}" href="{{ route('leave.index') }}" target="_self"><i class="fa-solid fa-calendar-plus"></i> Form ketidakhadiran &amp; cuti</a>
                @endif
                <a class="side-link {{ request()->routeIs('profile.*') ? 'active' : '' }}" href="{{ route('profile.show') }}" target="_self"><i class="fa-solid fa-id-card"></i> Profil saya</a>
                @if(Auth::user()->isAdmin())
                    <a class="side-link {{ request()->routeIs('employees.*') ? 'active' : '' }}" href="{{ route('employees.index') }}" target="_self"><i class="fa-solid fa-users"></i> Data karyawan</a>
                @endif
            </nav>
            <div class="sidebar-footer">
                <div class="profile-chip"><span class="avatar">@if(Auth::user()->profile_photo_path)<img class="sidebar-profile-photo" src="{{ route('profile.photo') }}" alt="">@else{{ strtoupper(substr(Auth::user()->name, 0, 1)) }}@endif</span><span><strong>{{ Auth::user()->name }}</strong><small>{{ ucfirst(Auth::user()->role) }}</small></span></div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="logout-link" type="submit"><i class="fa-solid fa-arrow-right-from-bracket"></i> Keluar</button>
                </form>
            </div>
        </aside>
        @endauth
        <main class="main-content">
            @auth
            <header class="topbar"><div><span class="eyebrow">PT EquityworldFutures</span><span class="topbar-title">Sistem kehadiran karyawan</span></div><div class="topbar-tools"><span class="workspace-role"><i class="fa-solid {{ Auth::user()->isAdmin() ? 'fa-shield-halved' : 'fa-user' }}" aria-hidden="true"></i>{{ Auth::user()->isAdmin() ? 'Administrator' : 'Karyawan' }}</span><div class="live-clock" aria-live="polite"><span class="live-dot"></span><span id="live-time">{{ now()->format('H:i:s') }}</span><span class="live-date">{{ now()->translatedFormat('l, d M Y') }}</span></div></div></header>
            @endauth
            @if(session('success'))<div class="flash flash-success"><i class="fa-solid fa-circle-check"></i>{{ session('success') }}</div>@endif
            @if(session('error'))<div class="flash flash-error"><i class="fa-solid fa-circle-exclamation"></i>{{ session('error') }}</div>@endif
            @auth
                <div id="leave-approval-notifications" aria-live="polite"></div>
            @endauth
            @yield('content')
        </main>
    </div>
    <script>
        (() => {
            const clock = document.getElementById('live-time');
            if (!clock) return;
            const updateClock = () => {
                clock.textContent = new Intl.DateTimeFormat('id-ID', {
                    hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false
                }).format(new Date());
            };
            updateClock();
            setInterval(updateClock, 1000);
        })();
    </script>
    @auth
        <script>
            (() => {
                const container = document.getElementById('leave-approval-notifications');
                const endpoint = @json(route('notifications.unread'));
                if (!container) return;

                const showNotification = (notification) => {
                    const alert = document.createElement('div');
                    alert.className = 'flash flash-success';
                    alert.setAttribute('role', 'status');

                    const icon = document.createElement('i');
                    icon.className = 'fa-solid fa-circle-check';
                    icon.setAttribute('aria-hidden', 'true');

                    const title = document.createElement('strong');
                    title.textContent = notification.title;
                    alert.append(icon, title, document.createTextNode(' ' + notification.message + ' '));

                    const link = document.createElement('a');
                    link.href = notification.url;
                    link.textContent = 'Lihat pengajuan';
                    alert.append(link);
                    container.prepend(alert);
                };

                const pollNotifications = async () => {
                    const response = await fetch(endpoint, {
                        headers: { Accept: 'application/json' },
                        credentials: 'same-origin'
                    });
                    if (!response.ok) {
                        throw new Error('Gagal memuat notifikasi cuti: HTTP ' + response.status);
                    }

                    const notifications = await response.json();
                    notifications.forEach(showNotification);
                };

                const pollWithErrorLogging = () => {
                    pollNotifications().catch(error => console.error(error));
                };

                pollWithErrorLogging();
                window.setInterval(pollWithErrorLogging, 15000);
            })();
        </script>
    @endauth
</body>
</html>
