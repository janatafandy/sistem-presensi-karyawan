<div class="face-capture">
    <p class="face-capture-description">Ambil foto satu wajah dengan pencahayaan cukup. Foto asli diproses sementara; yang tersimpan adalah template biometrik terenkripsi.</p>
    <video id="face-capture-video" class="face-capture-preview" playsinline autoplay muted hidden></video>
    <img id="face-capture-image" class="face-capture-preview" alt="Pratinjau foto wajah" hidden>
    <canvas id="face-capture-canvas" hidden></canvas>
    <div class="face-capture-actions">
        <button type="button" id="face-capture-open" class="btn-upload">
            <i class="fa-solid fa-camera"></i> Buka kamera depan
        </button>
        <button type="button" id="face-capture-take" class="btn-upload" hidden>
            <i class="fa-solid fa-camera-retro"></i> Ambil foto
        </button>
        <label class="btn-upload" for="face-photo-input">
            <i class="fa-solid fa-image"></i> Ambil / pilih foto
        </label>
        <input id="face-photo-input" name="face_photo" type="file" accept="image/*" capture="user" hidden>
    </div>
    <p id="face-capture-status" class="face-capture-status" aria-live="polite">Foto wajah wajib untuk melanjutkan.</p>
    @error('face_photo')
        <p class="face-capture-error">{{ $message }}</p>
    @enderror
</div>
