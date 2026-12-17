@extends('layouts.app')

@section('title', 'Profil Saya | Presensi QR')

@section('content')
<div class="corporate-page corporate-profile-page">
    <header class="corporate-page-heading">
        <div class="corporate-heading-copy">
            <span class="corporate-eyebrow"><i class="fa-solid fa-user" aria-hidden="true"></i> AKUN / PROFIL</span>
            <h1>Profil saya</h1>
            <p>Atur foto profil yang ditampilkan saat data karyawan dibuka setelah scan QR.</p>
        </div>
    </header>

    <section class="corporate-panel corporate-profile-panel">
        <div class="corporate-panel-heading">
            <div class="corporate-panel-title">
                <span class="corporate-panel-icon"><i class="fa-solid fa-image" aria-hidden="true"></i></span>
                <div><span class="corporate-panel-eyebrow">FOTO PROFIL</span><h2>{{ $user->name }}</h2></div>
            </div>
        </div>
        <div class="corporate-profile-body">
            @if($user->profile_photo_path)
                <img class="corporate-profile-photo" src="{{ route('profile.photo') }}" alt="Foto profil {{ $user->name }}">
            @else
                <div class="corporate-profile-photo corporate-profile-photo-placeholder" aria-label="Belum ada foto profil">
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                </div>
            @endif

            <form method="POST" action="{{ route('profile.photo.update') }}" enctype="multipart/form-data" class="corporate-profile-form">
                @csrf
                <div class="corporate-form-field">
                    <label for="profile-photo">Pilih foto profil</label>
                    <input id="profile-photo" type="file" name="profile_photo" class="form-control" accept="image/jpeg,image/png,image/webp" required>
                    <small>Gunakan JPG, PNG, atau WEBP dengan ukuran maksimal 5 MB.</small>
                    @error('profile_photo')
                        <small class="corporate-form-error">{{ $message }}</small>
                    @enderror
                </div>
                <button type="submit" class="corporate-action corporate-action-primary">
                    <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i><span>Simpan foto</span>
                </button>
            </form>
        </div>
    </section>
</div>
@endsection
