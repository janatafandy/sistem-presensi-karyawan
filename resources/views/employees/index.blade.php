@extends('layouts.app')

@section('title', 'Data Karyawan | Presensi QR')

@section('content')
<div class="corporate-page corporate-employees-page">
    <header class="corporate-page-heading">
        <div class="corporate-heading-copy">
            <span class="corporate-eyebrow"><i class="fa-solid fa-building-user" aria-hidden="true"></i> ADMINISTRASI / DIREKTORI</span>
            <h1>Data karyawan</h1>
            <p>Kelola identitas anggota tim dan akses mereka ke ruang kerja.</p>
        </div>
        <div class="corporate-heading-actions">
            <span class="corporate-directory-chip"><i class="fa-solid fa-users" aria-hidden="true"></i><strong>{{ $employees->count() }}</strong> anggota</span>
            <a href="{{ route('employees.create') }}" class="corporate-action corporate-action-primary"><i class="fa-solid fa-plus" aria-hidden="true"></i><span>Tambah karyawan</span></a>
        </div>
    </header>

    <section class="corporate-panel">
        <div class="corporate-panel-heading">
            <div class="corporate-panel-title">
                <span class="corporate-panel-icon"><i class="fa-solid fa-address-book" aria-hidden="true"></i></span>
                <div><span class="corporate-panel-eyebrow">DIREKTORI TIM</span><h2>Daftar karyawan</h2></div>
            </div>
            <span class="corporate-record-count"><strong>{{ $employees->count() }}</strong> anggota terdaftar</span>
        </div>
        <div class="corporate-table-wrap">
            <table class="corporate-table">
                <thead><tr><th class="corporate-number-column">#</th><th>Nama</th><th>Alamat email</th><th>Peran</th><th class="corporate-actions-column">Aksi</th></tr></thead>
                <tbody>
                    @forelse($employees as $emp)
                        <tr>
                            <td class="corporate-number-column">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</td>
                            <td><span class="corporate-person"><span class="corporate-person-mark">{{ strtoupper(substr($emp->name, 0, 1)) }}</span><span><strong>{{ $emp->name }}</strong><small>{{ $emp->division ?: 'Divisi belum diisi' }}{{ $emp->age ? ' · ' . $emp->age . ' tahun' : '' }}</small></span></span></td>
                            <td class="corporate-email-cell">{{ $emp->email }}</td>
                            <td><span class="corporate-role-chip"><i class="fa-solid fa-user" aria-hidden="true"></i> Karyawan</span></td>
                            <td>
                                <div class="corporate-row-actions">
                                    <a href="{{ route('employees.edit', $emp->id) }}" class="corporate-icon-action corporate-edit-action" title="Edit karyawan" aria-label="Edit {{ $emp->name }}"><i class="fa-solid fa-pen" aria-hidden="true"></i></a>
                                    <form method="POST" action="{{ route('employees.destroy', $emp->id) }}" class="d-inline">@csrf @method('DELETE')<button class="corporate-icon-action corporate-delete-action" title="Hapus karyawan" aria-label="Hapus {{ $emp->name }}" onclick="return confirm('Hapus data karyawan ini?')"><i class="fa-solid fa-trash" aria-hidden="true"></i></button></form>
                                    @if(in_array((int) $emp->id, $employeesOnLeave, true))
                                        <button type="button" class="corporate-icon-action corporate-qr-action" title="Karyawan sedang cuti" aria-label="QR tidak tersedia untuk {{ $emp->name }} karena sedang cuti" disabled><i class="fa-solid fa-calendar-xmark" aria-hidden="true"></i></button>
                                    @else
                                        <a href="{{ route('qr.generate', $emp->id) }}" class="corporate-icon-action corporate-qr-action" title="Buat QR presensi" aria-label="Buat QR untuk {{ $emp->name }}"><i class="fa-solid fa-qrcode" aria-hidden="true"></i></a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><div class="corporate-empty-state"><span><i class="fa-solid fa-users-slash" aria-hidden="true"></i></span><strong>Belum ada karyawan</strong><small>Tambahkan anggota tim untuk mulai mengelola presensi.</small><a href="{{ route('employees.create') }}" class="corporate-action corporate-action-primary"><i class="fa-solid fa-plus" aria-hidden="true"></i> Tambah karyawan</a></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <footer class="corporate-panel-footer"><span><i class="fa-solid fa-lock" aria-hidden="true"></i> Informasi akun hanya tersedia untuk administrator.</span><span>ADMIN DIRECTORY</span></footer>
    </section>
</div>
@endsection
