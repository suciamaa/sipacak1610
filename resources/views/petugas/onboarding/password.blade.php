@extends('layouts.app')
@section('title', 'Ganti Password · SIPACAK')
@section('content')
<div class="container" style="max-width:620px">
    <div class="card border-0 shadow-sm p-3 p-md-4 my-4" style="border-radius:18px">
        <div class="d-flex justify-content-between align-items-center mb-3"><span class="small fw-bold text-uppercase text-secondary">Pengaturan akun awal</span><span class="badge text-bg-warning">Tahap 2 dari 3</span></div>
        <div class="progress mb-4" style="height:7px"><div class="progress-bar bg-warning" style="width:66.666%"></div></div>
        <h2 class="fw-bold mb-1">Ganti Password Default</h2><p class="text-secondary">Biodata sudah tersimpan. Buat password pribadi sebelum masuk ke dashboard SIPACAK.</p>
        <form method="POST" action="{{ route('petugas.onboarding.password.update') }}">@csrf
            <div class="mb-3">
                <label class="form-label fw-semibold" for="current_password">Password Lama / Default</label>
                <div class="input-group password-toggle-group">
                    <input id="current_password" name="current_password" type="password" class="form-control" autocomplete="current-password" required>
                    <button class="btn btn-outline-secondary password-toggle" type="button" data-password-toggle="current_password" aria-label="Tampilkan password lama" aria-pressed="false"><i class="bi bi-eye" aria-hidden="true"></i></button>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold" for="password">Password Baru</label>
                <div class="input-group password-toggle-group">
                    <input id="password" name="password" type="password" class="form-control" autocomplete="new-password" required>
                    <button class="btn btn-outline-secondary password-toggle" type="button" data-password-toggle="password" aria-label="Tampilkan password baru" aria-pressed="false"><i class="bi bi-eye" aria-hidden="true"></i></button>
                </div>
                <div class="form-text">Minimal 8 karakter dan mengandung setidaknya 1 angka. Tidak boleh sama dengan password lama.</div>
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold" for="password_confirmation">Konfirmasi Password Baru</label>
                <div class="input-group password-toggle-group">
                    <input id="password_confirmation" name="password_confirmation" type="password" class="form-control" autocomplete="new-password" required>
                    <button class="btn btn-outline-secondary password-toggle" type="button" data-password-toggle="password_confirmation" aria-label="Tampilkan konfirmasi password" aria-pressed="false"><i class="bi bi-eye" aria-hidden="true"></i></button>
                </div>
            </div>
            <button class="btn btn-warning fw-semibold w-100 py-2">Simpan Password & Lanjutkan</button>
        </form>
    </div>
</div>
@push('styles')
<style>
    .password-toggle-group .form-control { min-width: 0; }
    .password-toggle-group .password-toggle { min-width: 46px; display: inline-flex; align-items: center; justify-content: center; }
    .password-toggle-group .password-toggle i { font-size: 1.05rem; }
    .password-toggle-group .password-toggle:focus-visible { position: relative; z-index: 3; }
</style>
@endpush
@push('scripts')
<script>
    document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
        button.addEventListener('click', function () {
            const input = document.getElementById(button.dataset.passwordToggle);
            const icon = button.querySelector('i');
            if (!input || !icon) return;
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            icon.classList.toggle('bi-eye', !show);
            icon.classList.toggle('bi-eye-slash', show);
            button.setAttribute('aria-pressed', String(show));
            button.setAttribute('aria-label', (show ? 'Sembunyikan ' : 'Tampilkan ') + button.dataset.passwordToggle.replaceAll('_', ' '));
        });
    });
</script>
@endpush
@endsection
