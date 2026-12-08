@extends('layouts.peserta')
@section('title', 'Dashboard Peserta - SIAP PKL')
@section('content')

    <div class="mb-4">
        <h2>Selamat Datang, {{ auth()->user()->name }}</h2>
        <p class="text-secondary">
            Anda berhasil login sebagai peserta SIAP PKL.
        </p>
    </div>

    <div class="row g-3">
        <div class="col-md-6">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h5 class="card-title">Pengajuan PKL</h5>
                    <p class="text-secondary">
                        Buat pengajuan PKL secara individu atau bersama teman.
                    </p>
                    <a href="{{ route('peserta.applications.create') }}"
                       class="btn btn-danger"
                       style="background-color: #7f1d1d; border-color: #7f1d1d;">
                        Daftar Sekarang
                    </a>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h5 class="card-title">Riwayat Pengajuan</h5>
                    <p class="text-secondary">
                        Lihat daftar pengajuan dan status PKL Anda.
                    </p>
                    <a href="{{ route('peserta.applications.index') }}"
                       class="btn btn-outline-danger">
                        Lihat Pengajuan
                    </a>
                </div>
            </div>
        </div>
    </div>
@endsection
