   @extends('layouts.app')
@section('title', 'QR Presensi | Presensi QR')
@section('content')
<div class="qr-layout">
    <section class="panel qr-panel">
        <div class="panel-header" style="justify-content:space-between;">
            <h2>QR presensi</h2>
            <span>Berlaku {{ $qrLifetimeSeconds }} detik untuk pemindaian awal</span>
        </div>
        <div class="panel-body qr-panel-body">
            <div class="qr-brand-wrap">
                <img src="{{ asset('images/presensi-brand.svg') }}?v=2" alt="Presensi QR" class="qr-brand-logo" style="width:min(320px, 100%);height:auto">
            </div>
            <div class="qr-person">Scan QR ini di ponsel untuk memilih status kehadiran Anda: <strong>{{ $user->name }}</strong></div>
            <div class="qr-code-wrap">
                <div class="qr-code"><div id="qr-code"></div></div>
            </div>
            <p class="qr-timer"><i class="fa-regular fa-clock"></i> <span id="timer">QR siap digunakan</span></p>
            <div id="status" class="status"></div>
            <div class="qr-actions">
                <a href="{{ route('dashboard') }}" class="btn-main finish-btn-inline">Selesai</a>
            </div>
        </div>
    </section>
</div>
<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
<script>
const token = @json($attendance->token);
const userId = @json($user->id);
const targetUrl = @json($scanUrl);
const timerElement = document.getElementById('timer');
new QRCode(document.getElementById('qr-code'), {
    text: targetUrl,
    width: 300,
    height: 300,
    correctLevel: QRCode.CorrectLevel.H
});

let remaining = @json($qrLifetimeSeconds);
const interval = setInterval(() => {
    remaining--;
    timerElement.innerText = `Sisa waktu pemindaian: ${remaining} detik`;
    if (remaining <= 0) {
        clearInterval(interval);
        timerElement.innerText = 'QR sudah kedaluwarsa untuk pemindaian baru';
        document.querySelector('.qr-code').style.opacity = '.35';
    }
}, 1000);

</script>
@endsection