@extends('layouts.app')

@section('title', 'Scan QR Presensi')

@section('content')
<div class="page-heading">
    <div>
        <h1>Scan QR presensi</h1>
        <p>Pindai QR di area kantor. Presensi hadir tercatat otomatis; scan setelah pukul 08.00 memerlukan alasan terlambat.</p>
    </div>
</div>

<section
    id="attendance-scan-flow"
    class="panel scan-camera-panel"
    data-attendance-scan-url-template="{{ route('attendance.scan', ['user' => '__USER_ID__', 'token' => '__TOKEN__']) }}"
    data-area-check-url="{{ route('attendance.area.check') }}"
    data-csrf-token="{{ csrf_token() }}"
>
    <div class="panel-header">
        <h2>Scan QR presensi</h2>
        <span>Pemindaian hanya dapat dilakukan di area kantor</span>
    </div>
    <div class="panel-body">
        <div class="camera-scan-wrap">
            <div id="reader" class="qr-reader"></div>
            <div id="scan-status" class="scan-help" role="status" aria-live="polite">
                <i class="fa-solid fa-qrcode"></i>
                <span>Tekan tombol scan QR. Lokasi kantor akan diperiksa sebelum kamera dibuka.</span>
            </div>
            <a id="local-camera-link" class="btn-back" href="#" hidden>Buka scanner aman di komputer ini</a>
            <div class="scan-actions">
                <button type="button" id="start-camera-btn" class="btn-upload" {{ $isAttendanceUnavailableToday ? 'disabled' : '' }}><i class="fa-solid fa-qrcode"></i> Scan QR code</button>
                @if($isAttendanceUnavailableToday)
                    <button type="button" class="btn-upload" disabled><i class="fa-solid fa-image"></i> Ambil foto / pilih QR</button>
                @else
                    <label class="btn-upload" for="qr-file-input">
                        <i class="fa-solid fa-image"></i> Ambil foto / pilih QR
                    </label>
                @endif
                <input id="qr-file-input" type="file" accept="image/*" capture="environment" hidden>
            </div>
            @if($isAttendanceUnavailableToday)
                <p class="scan-help" role="status">Ketidakhadiran Anda sudah disetujui hari ini.</p>
            @endif

            <div class="scan-actions">
                <a href="{{ route('dashboard') }}" class="btn-back"><i class="fa-solid fa-arrow-left"></i> Kembali ke dashboard</a>
            </div>
        </div>
    </div>
</section>

<script src="{{ asset('js/html5-qrcode.min.js') }}"></script>
<script src="{{ asset('js/jsQR.js') }}"></script>
<script>
    (function () {
        const readerElement = document.getElementById('reader');
        const statusElement = document.getElementById('scan-status');
        const fileInput = document.getElementById('qr-file-input');
        const startCameraBtn = document.getElementById('start-camera-btn');
        const localCameraLink = document.getElementById('local-camera-link');
        const scanFlow = document.getElementById('attendance-scan-flow');
        const attendanceScanUrlTemplate = scanFlow.dataset.attendanceScanUrlTemplate;
        const areaCheckUrl = scanFlow.dataset.areaCheckUrl;
        const csrfToken = scanFlow.dataset.csrfToken;
        const isMobileDevice = /Android|iPhone|iPad|iPod/i.test(navigator.userAgent)
            || (navigator.maxTouchPoints > 1 && /Macintosh/i.test(navigator.userAgent));

        if (!readerElement || !statusElement) return;

        if (localCameraLink && !window.isSecureContext && !isMobileDevice) {
            const localUrl = new URL(window.location.href);
            localUrl.hostname = 'localhost';
            localCameraLink.href = localUrl.href;
            localCameraLink.hidden = false;
        }

        let stream = null;
        let scanLoopId = null;
        let officeAreaVerified = false;
        const fileScanner = typeof Html5Qrcode !== 'undefined'
            ? new Html5Qrcode('reader', { verbose: false })
            : null;

        const showStatus = (message, icon = 'fa-solid fa-camera') => {
            statusElement.innerHTML = '<i class="' + icon + '"></i><span>' + message + '</span>';
        };

        const showCameraError = (message) => {
            showStatus(message, 'fa-solid fa-circle-exclamation');
            readerElement.innerHTML = '<div class="camera-error"><i class="fa-solid fa-camera-slash"></i><span>' + message + '</span></div>';
        };

        const stopCamera = () => {
            if (scanLoopId) {
                cancelAnimationFrame(scanLoopId);
                scanLoopId = null;
            }

            if (stream) {
                stream.getTracks().forEach(track => track.stop());
                stream = null;
            }

            const activeVideo = readerElement.querySelector('video');
            if (activeVideo) {
                activeVideo.srcObject = null;
            }
        };

        const redirectIfValid = (value) => {
            if (!value) return false;

            let scannedUrl;
            try {
                scannedUrl = new URL(String(value).trim());
            } catch (error) {
                return false;
            }

            const segments = scannedUrl.pathname.split('/').filter(Boolean);
            const token = segments.pop();
            const userId = segments.pop();
            const scanAction = segments.pop();

            if (scanAction !== 'scan' || !/^\d+$/.test(userId || '') || !/^[a-zA-Z0-9]+$/.test(token || '')) {
                return false;
            }

            const attendanceUrl = attendanceScanUrlTemplate
                .replace('__USER_ID__', encodeURIComponent(userId))
                .replace('__TOKEN__', encodeURIComponent(token));
            stopCamera();
            window.location.href = attendanceUrl;
            return true;
        };

        const decodeFromCanvas = (canvas) => {
            const imageData = canvas.getContext('2d').getImageData(0, 0, canvas.width, canvas.height);
            const code = jsQR(imageData.data, canvas.width, canvas.height, {
                inversionAttempts: 'attemptBoth'
            });

            return code ? code.data : null;
        };

        const decodeImageFile = async (file) => {
            if (fileScanner) {
                try {
                    return await fileScanner.scanFile(file, false);
                } catch (error) {
                    console.warn('Pemindaian QR dengan decoder utama gagal, mencoba decoder cadangan.', error);
                }
            }

            let image;
            let imageUrl;

            try {
                if ('createImageBitmap' in window) {
                    image = await createImageBitmap(file);
                } else {
                    imageUrl = URL.createObjectURL(file);
                    image = await new Promise((resolve, reject) => {
                        const img = new Image();
                        img.onload = () => resolve(img);
                        img.onerror = () => reject(new Error('Gambar tidak dapat dibuka.'));
                        img.src = imageUrl;
                    });
                }

                const canvas = document.createElement('canvas');
                canvas.width = image.width;
                canvas.height = image.height;
                const context = canvas.getContext('2d', { willReadFrequently: true });
                if (!context) {
                    throw new Error('Canvas gambar tidak tersedia.');
                }

                context.drawImage(image, 0, 0);
                const decoded = decodeFromCanvas(canvas);
                if (decoded) return decoded;
            } finally {
                if (image && typeof image.close === 'function') {
                    image.close();
                }
                if (imageUrl) {
                    URL.revokeObjectURL(imageUrl);
                }
            }

            throw new Error('QR tidak terbaca dari gambar.');
        };

        const verifyOfficeArea = async () => {
            if (!window.isSecureContext || !navigator.geolocation) {
                showCameraError('Lokasi kantor memerlukan HTTPS atau localhost dan izin lokasi aktif.');
                return false;
            }

            showStatus('Memeriksa lokasi kantor...', 'fa-solid fa-spinner fa-spin');

            try {
                const position = await new Promise((resolve, reject) => {
                    navigator.geolocation.getCurrentPosition(resolve, reject, {
                        enableHighAccuracy: true,
                        timeout: 15000,
                        maximumAge: 0
                    });
                });
                const response = await fetch(areaCheckUrl, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({
                        latitude: position.coords.latitude,
                        longitude: position.coords.longitude
                    })
                });
                const result = await response.json();
                if (!response.ok) {
                    throw new Error(result.message || 'Anda di luar area kantor.');
                }

                officeAreaVerified = true;
                showStatus('Lokasi sesuai area kantor. Kamera siap digunakan.', 'fa-solid fa-check-circle');
                return true;
            } catch (error) {
                officeAreaVerified = false;
                const message = error && error.code === 1
                    ? 'Izin lokasi ditolak. Aktifkan izin lokasi untuk scan presensi.'
                    : error && error.code === 3
                        ? 'Lokasi tidak ditemukan. Aktifkan GPS lalu coba kembali.'
                        : error && error.message
                            ? error.message
                            : 'Lokasi kantor tidak dapat diperiksa. Coba kembali.';
                showCameraError(message);
                return false;
            }
        };

        const openCamera = async () => {
            if (typeof jsQR === 'undefined') {
                showCameraError('Scanner QR gagal dimuat. Coba refresh halaman atau gunakan Chrome/Edge terbaru.');
                return;
            }

            if (!window.isSecureContext || !navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                if (isMobileDevice && fileInput) {
                    showStatus('Kamera live diblokir oleh koneksi HTTP. Ambil foto QR untuk melanjutkan.');
                    fileInput.click();
                    return;
                }

                if (localCameraLink && !localCameraLink.hidden) {
                    showStatus('Membuka scanner aman di komputer ini...', 'fa-solid fa-spinner fa-spin');
                    window.location.assign(localCameraLink.href);
                    return;
                }

                showCameraError('Kamera live perlu HTTPS atau localhost. Gunakan tautan scanner aman di atas.');
                return;
            }

            try {
                readerElement.innerHTML = '';
                const video = document.createElement('video');
                video.setAttribute('playsinline', true);
                video.setAttribute('autoplay', true);
                video.muted = true;
                video.style.width = '100%';
                video.style.maxHeight = '70vh';
                video.style.objectFit = 'contain';
                readerElement.appendChild(video);

                stream = await navigator.mediaDevices.getUserMedia({
                    video: {
                        facingMode: { ideal: 'environment' }
                    },
                    audio: false
                });

                video.srcObject = stream;
                await video.play();

                const canvas = document.createElement('canvas');
                const context = canvas.getContext('2d');

                const scanLoop = () => {
                    if (!video.videoWidth || !video.videoHeight) {
                        scanLoopId = requestAnimationFrame(scanLoop);
                        return;
                    }

                    canvas.width = video.videoWidth;
                    canvas.height = video.videoHeight;
                    context.drawImage(video, 0, 0, canvas.width, canvas.height);

                    const qrData = decodeFromCanvas(canvas);
                    if (qrData) {
                        redirectIfValid(qrData);
                        return;
                    }

                    scanLoopId = requestAnimationFrame(scanLoop);
                };

                showStatus('Kamera aktif. Arahkan ke QR presensi.', 'fa-solid fa-check-circle');
                scanLoopId = requestAnimationFrame(scanLoop);
            } catch (error) {
                stopCamera();
                let message = 'Kamera tidak dapat diakses. Pastikan izin kamera sudah aktif di browser.';

                if (error && error.name === 'NotAllowedError') {
                    message = 'Akses kamera ditolak. Izinkan penggunaan kamera untuk memindai QR presensi.';
                } else if (error && error.name === 'NotFoundError') {
                    message = 'Kamera tidak ditemukan pada perangkat ini.';
                } else if (error && error.name === 'NotReadableError') {
                    message = 'Kamera sedang digunakan aplikasi lain. Tutup aplikasi tersebut lalu coba lagi.';
                }

                showCameraError(message);
            }
        };

        const startCamera = async () => {
            if (await verifyOfficeArea()) {
                await openCamera();
            }
        };

        if (fileInput) {
            fileInput.addEventListener('change', async (event) => {
                const file = event.target.files && event.target.files[0];
                if (!file) return;

                if (!officeAreaVerified && !await verifyOfficeArea()) {
                    fileInput.value = '';
                    return;
                }

                stopCamera();
                readerElement.innerHTML = '';
                showStatus('Sedang membaca gambar QR...', 'fa-solid fa-spinner fa-spin');

                try {
                    const decoded = await decodeImageFile(file);
                    if (!redirectIfValid(decoded)) {
                        throw new Error('Isi QR kosong.');
                    }
                } catch (error) {
                    console.warn('Gambar QR tidak dapat dipindai.', error);
                    showCameraError('QR tidak ditemukan. Pastikan foto jelas, tidak terpotong, dan QR terlihat utuh. Coba pilih foto JPG/PNG lain.');
                } finally {
                    fileInput.value = '';
                }
            });
        }

        if (startCameraBtn) {
            startCameraBtn.addEventListener('click', startCamera);
        }

        const filePickerLabel = document.querySelector('label[for="qr-file-input"]');
        if (filePickerLabel) {
            filePickerLabel.addEventListener('click', async (event) => {
                event.preventDefault();
                if (await verifyOfficeArea() && fileInput) {
                    fileInput.click();
                }
            });
        }
    })();
</script>
@endsection
