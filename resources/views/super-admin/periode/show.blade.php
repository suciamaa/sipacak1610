@extends('layouts.app')
@section('title','Petugas Periode '.$periode->tahun.' · Super Admin')
@section('content')
<div class="sa-page container-fluid px-0"><div class="mb-3"><a href="{{ route('super-admin.periode.index') }}" class="small text-decoration-none">← Daftar Periode</a><h2 class="fw-bold mt-2 mb-1">Periode {{ $periode->tahun }}</h2><p class="text-secondary">Import dapat dilakukan berulang kali. Data petugas yang sudah ada diperbarui berdasarkan email; petugas lain yang tidak ada di file tidak dihapus.</p></div>
@if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
@if(session('import_report'))
@php($r=session('import_report'))
<div class="card border-0 shadow-sm p-3 p-lg-4 mb-3">
    <strong class="fs-5">Ringkasan import</strong>
    <div class="d-flex flex-wrap gap-3 mt-2 mb-3">
        <span>Akun baru: <b>{{ $r['created'] }}</b></span>
        <span>Diperbarui: <b>{{ $r['updated'] }}</b></span>
        <span>Tidak valid: <b>{{ $r['invalid'] }}</b></span>
    </div>
    @if(!empty($r['default_password']))
        <div class="alert alert-warning mb-3">
            <div class="fw-bold mb-1">Password login untuk {{ $r['created'] + $r['updated'] }} akun yang berhasil diproses</div>
            <div class="d-flex align-items-center flex-wrap gap-2">
                <code class="fs-6 user-select-all">{{ $r['default_password'] }}</code>
            </div>
            <small class="d-block mt-2">Password ini diterapkan pada seluruh akun yang berhasil diproses dalam import ini, baik akun baru maupun akun yang diperbarui. Username setiap akun tercantum pada tabel di bawah. Bagikan kredensial secara pribadi dan minta petugas mengganti password saat login pertama.</small>
        </div>
    @endif
    @if(!empty($r['credentials']))
        <h6 class="fw-bold mb-2">Informasi akun petugas</h6>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-2">
                <thead><tr><th>Nama</th><th>Email</th><th>Username</th><th>Status akun</th><th>Password login</th></tr></thead>
                <tbody>
                @foreach($r['credentials'] as $account)
                    <tr>
                        <td>{{ $account['name'] }}</td>
                        <td>{{ $account['email'] }}</td>
                        <td><code>{{ $account['username'] ?: '—' }}</code></td>
                        <td>{{ $account['account_status'] }}</td>
                        <td><code>{{ $r['default_password'] ?? '—' }}</code><div class="small text-secondary">Wajib diganti saat login pertama</div></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
    @if(count($r['skipped']))
        <ul class="small text-danger mt-2 mb-0">@foreach($r['skipped'] as $msg)<li>{{ $msg }}</li>@endforeach</ul>
    @endif
</div>
@endif
<style>
.sa-import-btn{display:flex;align-items:center;justify-content:center;width:100%;min-height:44px;border:1px solid transparent!important;border-radius:10px!important;color:#fff!important;font-weight:700!important;text-decoration:none!important;box-shadow:0 3px 8px rgba(0,0,0,.12);transition:filter .15s ease,transform .15s ease}
.sa-import-btn:hover,.sa-import-btn:focus{color:#fff!important;filter:brightness(.94);transform:translateY(-1px)}
.sa-import-btn-mitra{background:#e88719!important;border-color:#e88719!important}
.sa-import-btn-organik{background:#278a55!important;border-color:#278a55!important}
</style>
<div class="row g-3 mb-4"><div class="col-md-6"><div class="card border-0 shadow-sm p-4 h-100"><div class="text-secondary small">Petugas Mitra</div><div class="fs-2 fw-bold">{{ $counts['mitra'] ?? 0 }}</div><a class="sa-import-btn sa-import-btn-mitra mt-3" href="{{ route('super-admin.import.create',[$periode,'mitra']) }}">Import Petugas Mitra</a></div></div><div class="col-md-6"><div class="card border-0 shadow-sm p-4 h-100"><div class="text-secondary small">Petugas Organik BPS</div><div class="fs-2 fw-bold">{{ $counts['organik_bps'] ?? 0 }}</div><a class="sa-import-btn sa-import-btn-organik mt-3" href="{{ route('super-admin.import.create',[$periode,'organik']) }}">Import Petugas Organik</a></div></div></div>
<div class="card border-0 shadow-sm p-3 p-lg-4 mb-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><h5 class="fw-bold mb-0">Daftar Petugas Periode {{ $periode->tahun }}</h5><span class="small text-secondary">{{ $petugas->total() }} petugas</span></div>
    <form method="GET" class="border rounded-3 p-3 mb-3 bg-light">
        <div class="row g-2">
            <div class="col-12 col-lg-4"><input class="form-control" name="q" value="{{ $search }}" placeholder="Cari nama, email, username, ID Sobat / NIP"></div>
            <div class="col-6 col-lg-2"><select class="form-select" name="jenis"><option value="">Semua jenis</option><option value="mitra" @selected($jenis==='mitra')>Mitra</option><option value="organik_bps" @selected($jenis==='organik_bps')>Organik BPS</option></select></div>
            <div class="col-6 col-lg-2"><select class="form-select" name="role"><option value="">Semua role akun</option><option value="petugas" @selected($role==='petugas')>Petugas</option><option value="admin" @selected($role==='admin')>Admin</option><option value="super_admin" @selected($role==='super_admin')>Super Admin</option></select></div>
            <div class="col-6 col-lg-2"><select class="form-select" name="biodata"><option value="">Semua biodata</option><option value="lengkap" @selected($biodata==='lengkap')>Lengkap</option><option value="belum" @selected($biodata==='belum')>Belum lengkap</option></select></div>
            <div class="col-6 col-lg-2"><select class="form-select" name="password"><option value="">Semua password</option><option value="default" @selected($password==='default')>Belum diganti</option><option value="updated" @selected($password==='updated')>Sudah diganti</option></select></div>
            <div class="col-12 d-flex gap-2"><button class="btn btn-dark"><i class="bi bi-search me-1"></i>Terapkan</button><a href="{{ route('super-admin.periode.show', $periode) }}" class="btn btn-outline-secondary">Reset</a></div>
        </div>
    </form>
    <div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead class="table-light"><tr><th>Nama</th><th>Email / Username</th><th>ID Sobat / NIP</th><th>Jenis Petugas</th><th>Role Akun</th><th>Biodata</th><th>Password</th><th>Dibuat</th></tr></thead>
        <tbody>@forelse($petugas as $item)
            @php($account=$item->user)
            <tr>
                <td><div class="fw-semibold">{{ $item->nama_lengkap ?: ($account?->name ?? '—') }}</div><div class="d-flex gap-2 mt-1"><a class="small text-decoration-none" href="{{ route('super-admin.periode.petugas.edit', [$periode, $item]) }}">Edit</a><form method="POST" action="{{ route('super-admin.periode.petugas.destroy', [$periode, $item]) }}" onsubmit="return confirm('Hapus petugas ini dari periode {{ $periode->tahun }}? Akun global dan riwayat penugasan tetap dipertahankan.')">@csrf @method('DELETE')<button class="btn btn-link btn-sm text-danger p-0 small text-decoration-none">Hapus</button></form></div></td>
                <td><div>{{ $account?->email ?? '—' }}</div><small class="text-secondary">{{ $account?->username ?? '—' }}</small></td>
                <td>{{ $item->pivot->identitas_import ?: ($item->sobat_id ?: ($item->nip ?: '—')) }}</td>
                <td>{{ $item->pivot->jenis_petugas === 'mitra' ? 'Mitra' : 'Organik BPS' }}</td>
                <td>{{ $account?->role ?? '—' }}</td>
                <td>@if($account?->profile_completed_at)<span class="badge text-bg-success">Lengkap</span>@elseif($account?->onboarding_required)<span class="badge text-bg-warning">Belum lengkap</span>@else<span class="badge text-bg-secondary">Tidak diwajibkan</span>@endif</td>
                <td>@if($account?->must_change_password)<span class="badge text-bg-warning">Password default</span>@else<span class="badge text-bg-success">Sudah diganti</span>@endif</td>
                <td class="text-nowrap">{{ optional($account?->created_at)->format('d/m/Y') ?? '—' }}</td>
            </tr>
        @empty<tr><td colspan="8" class="text-center text-secondary py-4">Tidak ada petugas yang sesuai dengan pencarian atau filter.</td></tr>@endforelse</tbody>
    </table></div>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3"><small class="text-secondary">Menampilkan {{ $petugas->firstItem() ?? 0 }}–{{ $petugas->lastItem() ?? 0 }} dari {{ $petugas->total() }} petugas</small>{{ $petugas->links('pagination::bootstrap-5') }}</div>
</div>
<div class="alert alert-info small">Akun petugas disimpan satu kali secara global. Keanggotaan periode dicatat terpisah. Admin tetap dapat memilih seluruh akun petugas, termasuk akun dari tahun-tahun sebelumnya, saat membuat penugasan.</div>
<div class="card border-0 shadow-sm p-3 p-lg-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div><h5 class="fw-bold mb-1">Pengelolaan SK Pelaksanaan Kegiatan</h5><p class="text-secondary small mb-0">Buat beberapa SK terpisah untuk Periode {{ $periode->tahun }}.</p></div>
        <a href="{{ route('super-admin.periode.sk.index',$periode) }}" class="btn btn-outline-dark">Lihat Daftar SK</a>
    </div>
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div><span class="fs-3 fw-bold">{{ $periode->skPelaksanaan()->count() }}</span><span class="text-secondary ms-2">dokumen SK tersimpan</span></div>
        <a href="{{ route('super-admin.periode.sk.create',$periode) }}" class="btn btn-warning fw-semibold"><i class="bi bi-file-earmark-plus me-1"></i> Buat SK Baru</a>
    </div>
</div>
</div>
@endsection
