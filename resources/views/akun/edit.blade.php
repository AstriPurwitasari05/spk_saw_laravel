@extends('layouts.app')

@section('title', 'Akun')

@section('content')
<div class="card box">
    <div class="card-header box-header">Pengaturan Akun</div>
    <div class="card-body">
        <form action="{{ route('akun.update') }}" method="POST">
            @csrf
            @method('PUT')

            <div class="mb-3">
                <label class="form-label fw-bold">Nama</label>
                <input type="text" name="name" value="{{ old('name', $user->name) }}"
                       class="form-control @error('name') is-invalid @enderror">
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="mb-3">
                <label class="form-label fw-bold">Username</label>
                <input type="text" name="username" value="{{ old('username', $user->username) }}"
                       class="form-control @error('username') is-invalid @enderror">
                @error('username')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="mb-3">
                <label class="form-label fw-bold">Password Baru</label>
                <div class="input-password">
                    <input type="password" name="password" autocomplete="new-password"
                           class="form-control @error('password') is-invalid @enderror"
                           placeholder="Kosongkan bila tidak ingin mengganti password">
                    <button type="button" class="toggle-password" aria-label="Tampilkan password"><i class="fa-solid fa-eye"></i></button>
                    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-bold">Konfirmasi Password Baru</label>
                <div class="input-password">
                    <input type="password" name="password_confirmation" autocomplete="new-password" class="form-control">
                    <button type="button" class="toggle-password" aria-label="Tampilkan password"><i class="fa-solid fa-eye"></i></button>
                </div>
            </div>

            <hr>

            <div class="mb-3">
                <label class="form-label fw-bold">Password Saat Ini (wajib untuk menyimpan perubahan)</label>
                <div class="input-password">
                    <input type="password" name="password_lama" autocomplete="current-password"
                           class="form-control @error('password_lama') is-invalid @enderror">
                    <button type="button" class="toggle-password" aria-label="Tampilkan password"><i class="fa-solid fa-eye"></i></button>
                    @error('password_lama')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>

            <button type="submit" class="btn btn-tambah">Simpan Perubahan</button>
        </form>
    </div>
</div>

<script src="{{ asset('js/toggle-password.js') }}"></script>
@endsection