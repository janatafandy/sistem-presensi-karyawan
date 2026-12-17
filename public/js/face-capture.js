(() => {
    const fileInput = document.getElementById('face-photo-input');
    const video = document.getElementById('face-capture-video');
    const preview = document.getElementById('face-capture-image');
    const canvas = document.getElementById('face-capture-canvas');
    const openButton = document.getElementById('face-capture-open');
    const takeButton = document.getElementById('face-capture-take');
    const status = document.getElementById('face-capture-status');

    if (!fileInput || !video || !preview || !canvas || !openButton || !takeButton || !status) return;

    let stream = null;
    let previewUrl = null;

    const stopCamera = () => {
        if (stream) {
            stream.getTracks().forEach(track => track.stop());
            stream = null;
        }
        video.srcObject = null;
        video.hidden = true;
        takeButton.hidden = true;
        openButton.hidden = false;
    };

    const showPreview = file => {
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = URL.createObjectURL(file);
        preview.src = previewUrl;
        preview.hidden = false;
        status.textContent = 'Foto siap dikirim untuk verifikasi wajah.';
        stopCamera();
    };

    fileInput.addEventListener('change', () => {
        const file = fileInput.files && fileInput.files[0];
        if (file) showPreview(file);
    });

    openButton.addEventListener('click', async () => {
        if (!window.isSecureContext || !navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            status.textContent = 'Kamera perlu HTTPS atau localhost. Pilih foto dari perangkat untuk melanjutkan.';
            fileInput.click();
            return;
        }

        try {
            stream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: { ideal: 'user' } },
                audio: false
            });
            video.srcObject = stream;
            video.hidden = false;
            preview.hidden = true;
            await video.play();
            openButton.hidden = true;
            takeButton.hidden = false;
            status.textContent = 'Posisikan satu wajah di tengah kamera, lalu ambil foto.';
        } catch (error) {
            status.textContent = error && error.name === 'NotAllowedError'
                ? 'Akses kamera ditolak. Izinkan kamera atau pilih foto dari perangkat.'
                : 'Kamera tidak dapat dibuka. Pilih foto dari perangkat untuk melanjutkan.';
        }
    });

    takeButton.addEventListener('click', async () => {
        if (!video.videoWidth || !video.videoHeight) {
            status.textContent = 'Kamera belum siap. Tunggu sebentar lalu coba lagi.';
            return;
        }

        const scale = Math.min(1, 1280 / video.videoWidth);
        canvas.width = Math.round(video.videoWidth * scale);
        canvas.height = Math.round(video.videoHeight * scale);
        canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);

        const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', 0.88));
        if (!blob) {
            status.textContent = 'Foto tidak dapat diproses. Silakan coba lagi.';
            return;
        }

        try {
            const transfer = new DataTransfer();
            transfer.items.add(new File([blob], 'face-enrollment.jpg', { type: 'image/jpeg' }));
            fileInput.files = transfer.files;
            showPreview(fileInput.files[0]);
        } catch (error) {
            status.textContent = 'Foto kamera tidak dapat disiapkan. Gunakan tombol ambil/pilih foto.';
            stopCamera();
        }
    });

    window.addEventListener('pagehide', stopCamera);
})();
