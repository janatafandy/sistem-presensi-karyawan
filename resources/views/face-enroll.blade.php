@extends('layouts.app')

@section('title', 'Daftarkan Wajah')

@section('content')
<div class="page-heading">
    <div>
        <h1>Daftarkan wajah</h1>
        <p>Lengkapi verifikasi wajah satu kali sebelum menggunakan presensi.</p>
    </div>
</div>

<section class="panel">
    <div class="panel-header">
        <h2>Data karyawan</h2>
        <span>Wajah harus milik pemilik akun</span>
    </div>
    <div class="panel-body">
        <div class="face-enroll-profile">
            <strong>{{ $user->name }}</strong>
            <span>Umur: {{ $user->age ? $user->age . ' tahun' : 'Belum diisi' }}</span>
            <span>Divisi: {{ $user->division ?: 'Belum diisi' }}</span>
        </div>

        <form method="POST" action="{{ route('face.enroll.store') }}" enctype="multipart/form-data">
            @csrf
            @include('partials.face-capture')
            <button type="submit" class="btn-primary">
                Simpan foto wajah <i class="fa-solid fa-arrow-right"></i>
            </button>
        </form>

        <p class="face-enroll-privacy">
            Sistem menyimpan template biometrik terenkripsi untuk membandingkan foto presensi. Foto pendaftaran hanya diproses sementara dan tidak disimpan.
        </p>
    </div>
</section>
<link rel="stylesheet" href="{{ asset('css/face-capture.css') }}">
<script src="{{ asset('js/face-capture.js') }}" defer></script>
@endsection
