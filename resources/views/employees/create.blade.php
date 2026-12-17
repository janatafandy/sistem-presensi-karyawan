@extends('layouts.app')

@section('title', 'Tambah Karyawan | Presensi QR')

@section('content')
<div class="corporate-page corporate-employee-form-page">
    <header class="corporate-page-heading">
        <div class="corporate-heading-copy">
            <span class="corporate-eyebrow"><i class="fa-solid fa-building-user" aria-hidden="true"></i> ADMINISTRASI / AKUN TIM</span>
            <h1>Tambah karyawan</h1>
            <p>Buat akses baru untuk anggota di ruang kerja presensi.</p>
        </div>
        <a href="{{ route('employees.index') }}" class="corporate-action corporate-action-secondary"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i><span>Kembali ke direktori</span></a>
    </header>

    <div class="corporate-form-layout">
        <section class="corporate-panel corporate-form-panel">
            <div class="corporate-panel-heading">
                <div class="corporate-panel-title">
                    <span class="corporate-panel-icon"><i class="fa-solid fa-user-plus" aria-hidden="true"></i></span>
                    <div><span class="corporate-panel-eyebrow">IDENTITAS ANGGOTA</span><h2>Informasi akun</h2></div>
                </div>
                <span class="corporate-form-required">* Wajib diisi</span>
            </div>
            <div class="corporate-form-body">
                @if($errors->any())<div class="flash flash-error"><i class="fa-solid fa-circle-exclamation"></i>{{ $errors->first() }}</div>@endif
                <form method="POST" action="{{ route('employees.store') }}">
                    @csrf
                    <div class="corporate-form-field"><label for="employee-name">Nama lengkap <span>*</span></label><input id="employee-name" type="text" name="name" class="form-control" value="{{ old('name') }}" placeholder="Contoh: Budi Santoso" autocomplete="name" required><small>Gunakan nama yang dikenali di lingkungan kerja.</small></div>
                    <div class="corporate-form-field"><label for="employee-age">Umur <span>*</span></label><input id="employee-age" type="number" name="age" class="form-control" value="{{ old('age') }}" min="16" max="100" placeholder="Umur dalam tahun" required></div>
                    <div class="corporate-form-field"><label for="employee-division">Divisi <span>*</span></label><input id="employee-division" type="text" name="division" class="form-control" value="{{ old('division') }}" maxlength="100" placeholder="Contoh: Operasional" required></div>
                    <div class="corporate-form-field"><label for="employee-email">Alamat email <span>*</span></label><input id="employee-email" type="email" name="email" class="form-control" value="{{ old('email') }}" placeholder="nama@perusahaan.com" autocomplete="email" required><small>Email ini akan digunakan untuk masuk ke sistem.</small></div>
                    <div class="corporate-form-field"><label for="employee-password">Kata sandi sementara <span>*</span></label><input id="employee-password" type="password" name="password" class="form-control" placeholder="Minimal 6 karakter" autocomplete="new-password" required><small>Sampaikan kata sandi awal kepada karyawan secara aman.</small></div>
                    <div class="corporate-form-actions"><a href="{{ route('employees.index') }}" class="corporate-action corporate-action-secondary">Batal</a><button type="submit" class="corporate-action corporate-action-primary"><i class="fa-solid fa-check" aria-hidden="true"></i><span>Simpan karyawan</span></button></div>
                </form>
            </div>
        </section>

        <aside class="corporate-note-panel">
            <span class="corporate-note-icon"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i></span>
            <span class="corporate-panel-eyebrow">AKSES TERKONTROL</span>
            <h2>Kelola dengan aman.</h2>
            <p>Akun yang dibuat di sini mendapat peran karyawan. Pengelolaan data tim dan QR presensi tetap berada di tangan administrator.</p>
            <div class="corporate-note-divider"></div>
            <span class="corporate-note-foot"><i class="fa-solid fa-lock" aria-hidden="true"></i> Ruang kerja internal</span>
        </aside>
    </div>
</div>
@endsection
