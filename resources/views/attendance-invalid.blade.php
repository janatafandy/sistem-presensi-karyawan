@extends('layouts.app')

@section('title', !empty($expired) ? 'QR Presensi Kedaluwarsa' : 'QR Presensi Tidak Berlaku')

@section('content')
<div class="scan-page">
    <div class="scan-card">
        <div class="scan-brand">
            <img src="{{ asset('images/presensi-brand.svg') }}?v=2" alt="Presensi QR" class="scan-brand-logo">
        </div>

        <div class="scan-header text-center">
            <span class="eyebrow">Presensi karyawan</span>
            <h2>{{ !empty($expired) ? 'QR sudah kedaluwarsa' : 'QR tidak berlaku' }}</h2>
            <p>{{ !empty($expired) ? 'Masa berlaku QR sudah habis. Minta admin membuat QR presensi yang baru.' : 'QR ini tidak valid atau sudah diganti. Minta admin membuat QR presensi yang baru.' }}</p>
        </div>

        <div class="scan-footer">
            <a href="{{ route('login') }}" class="finish-btn">Tutup</a>
        </div>
    </div>
</div>
@endsection
