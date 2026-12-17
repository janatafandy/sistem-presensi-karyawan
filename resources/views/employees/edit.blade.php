@extends('layouts.app')

@section('title', 'Edit Karyawan | Presensi QR')

@section('content')
<div class="corporate-page corporate-employee-form-page">
    <header class="corporate-page-heading">
        <div class="corporate-heading-copy">
            <span class="corporate-eyebrow"><i class="fa-solid fa-building-user" aria-hidden="true"></i> ADMINISTRASI / AKUN TIM</span>
            <h1>Edit karyawan</h1>
            <p>Perbarui informasi akun dan akses anggota tim.</p>
        </div>
        <a href="{{ route('employees.index') }}" class="corporate-action corporate-action-secondary"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i><span>Kembali ke direktori</span></a>
    </header>

    <div class="corporate-form-layout">
        <section class="corporate-panel corporate-form-panel">
            <div class="corporate-panel-heading">
                <div class="corporate-panel-title">
                    <span class="corporate-panel-icon"><i class="fa-solid fa-user-pen" aria-hidden="true"></i></span>
                    <div><span class="corporate-panel-eyebrow">IDENTITAS ANGGOTA</span><h2>Informasi akun</h2></div>
                </div>
                <span class="corporate-form-required">ID #{{ $employee->id }}</span>
            </div>
            <div class="corporate-form-body">
                @if($errors->any())<div class="flash flash-error"><i class="fa-solid fa-circle-exclamation"></i>{{ $errors->first() }}</div>@endif
                <form method="POST" action="{{ route('employees.update', $employee->id) }}">
                    @csrf
                    @method('PUT')
                    <div class="corporate-form-field"><label for="employee-name">Nama lengkap <span>*</span></label><input id="employee-name" type="text" name="name" class="form-control" value="{{ old('name', $employee->name) }}" autocomplete="name" required><small>Nama yang akan ditampilkan di daftar dan rekap presensi.</small></div>
                    <div class="corporate-form-field"><label for="employee-age">Umur <span>*</span></label><input id="employee-age" type="number" name="age" class="form-control" value="{{ old('age', $employee->age) }}" min="16" max="100" required></div>
                    <div class="corporate-form-field"><label for="employee-division">Divisi <span>*</span></label><input id="employee-division" type="text" name="division" class="form-control" value="{{ old('division', $employee->division) }}" maxlength="100" required></div>
                    <div class="corporate-form-field"><label for="employee-email">Alamat email <span>*</span></label><input id="employee-email" type="email" name="email" class="form-control" value="{{ old('email', $employee->email) }}" autocomplete="email" required><small>Email yang digunakan karyawan untuk masuk ke sistem.</small></div>
                    <div class="corporate-form-field"><label for="employee-password">Kata sandi baru</label><input id="employee-password" type="password" name="password" class="form-control" placeholder="Kosongkan jika tidak diubah" autocomplete="new-password"><small>Biarkan kosong untuk mempertahankan kata sandi saat ini.</small></div>
                    <div class="corporate-form-actions"><a href="{{ route('employees.index') }}" class="corporate-action corporate-action-secondary">Batal</a><button type="submit" class="corporate-action corporate-action-primary"><i class="fa-solid fa-check" aria-hidden="true"></i><span>Simpan perubahan</span></button></div>
                </form>
            </div>
        </section>

        <aside class="corporate-note-panel">
            <span class="corporate-note-icon"><i class="fa-solid fa-address-card" aria-hidden="true"></i></span>
            <span class="corporate-panel-eyebrow">PROFIL KARYAWAN</span>
            <h2>{{ $employee->name }}</h2>
            <p>{{ $employee->email }}</p>
            <div class="corporate-note-divider"></div>
            <span class="corporate-role-chip"><i class="fa-solid fa-user" aria-hidden="true"></i> Karyawan</span>
        </aside>
    </div>
</div>
@endsection
