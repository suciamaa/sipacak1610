@extends('layouts.app')
@section('title', 'Data Petugas')
@section('page_title', 'Data Petugas')
@section('content')
<div class="admin-petugas-page">
<div class="admin-petugas-back mb-3">
    <a class="btn btn-outline-secondary btn-sm" href="{{ route('admin.dashboard') }}"><i class="bi bi-arrow-left me-1"></i>Kembali ke Dashboard</a>
</div>
<div class="page-heading admin-petugas-heading mb-3">
    <div>
        <div class="page-eyebrow">Monitoring registrasi akun</div>
        <h2>Data Petugas</h2>
        <p>Pantau jumlah petugas yang sudah mendaftar dan lihat informasi akun berdasarkan jenis petugas.</p>
    </div>
</div>

<div class="row g-3 mb-4 admin-petugas-stats">
    <div class="col-6 col-xl-3">
        <div class="card h-100 border-0 shadow-sm p-3 admin-petugas-stat-card">
            <div class="d-flex align-items-center justify-content-between gap-2">
                <div><div class="text-secondary small mb-1">Total terdaftar</div><div class="fs-3 fw-bold">{{ number_format($counts['total']) }}</div></div>
                <span class="rounded-3 d-inline-flex align-items-center justify-content-center bg-light text-dark" style="width:44px;height:44px"><i class="bi bi-people fs-4"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card h-100 border-0 shadow-sm p-3 admin-petugas-stat-card">
            <div class="d-flex align-items-center justify-content-between gap-2">
                <div><div class="text-secondary small mb-1">Petugas Mitra</div><div class="fs-3 fw-bold">{{ number_format($counts['mitra']) }}</div></div>
                <span class="rounded-3 d-inline-flex align-items-center justify-content-center bg-success-subtle text-success" style="width:44px;height:44px"><i class="bi bi-person-badge fs-4"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card h-100 border-0 shadow-sm p-3 admin-petugas-stat-card">
            <div class="d-flex align-items-center justify-content-between gap-2">
                <div><div class="text-secondary small mb-1">Petugas Organik BPS</div><div class="fs-3 fw-bold">{{ number_format($counts['organik']) }}</div></div>
                <span class="rounded-3 d-inline-flex align-items-center justify-content-center bg-primary-subtle text-primary" style="width:44px;height:44px"><i class="bi bi-building fs-4"></i></span>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card h-100 border-0 shadow-sm p-3 admin-petugas-stat-card">
            <div class="d-flex align-items-center justify-content-between gap-2">
                <div><div class="text-secondary small mb-1">Jenis belum diisi</div><div class="fs-3 fw-bold">{{ number_format($counts['belum']) }}</div></div>
                <span class="rounded-3 d-inline-flex align-items-center justify-content-center bg-warning-subtle text-warning-emphasis" style="width:44px;height:44px"><i class="bi bi-question-circle fs-4"></i></span>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm p-3 p-lg-4 admin-petugas-table-card">
    <div class="admin-petugas-table-head d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
        <div><h5 class="mb-1">Daftar akun petugas</h5><p class="small text-secondary mb-0">Data ditampilkan berdasarkan akun yang memiliki profil petugas.</p></div>
        <form method="GET" action="{{ route('admin.petugas.index') }}" class="admin-petugas-search d-flex flex-wrap gap-2" role="search">
            <input type="hidden" name="jenis" value="{{ $jenis }}">
            <input type="search" name="q" value="{{ $search }}" class="form-control" placeholder="Cari nama, username, email..." aria-label="Cari petugas" style="min-width:min(280px, 70vw)">
            <button class="btn btn-primary" type="submit"><i class="bi bi-search me-1"></i>Cari</button>
            @if($search !== '')<a class="btn btn-outline-secondary" href="{{ route('admin.petugas.index', ['jenis' => $jenis]) }}">Reset</a>@endif
        </form>
    </div>

    <div class="admin-petugas-filters d-flex flex-wrap gap-2 mb-3">
        <a class="btn btn-sm {{ $jenis === 'semua' ? 'btn-dark' : 'btn-outline-secondary' }}" href="{{ route('admin.petugas.index', ['jenis' => 'semua', 'q' => $search]) }}">Semua <span class="ms-1">{{ $counts['total'] }}</span></a>
        <a class="btn btn-sm {{ $jenis === 'mitra' ? 'btn-success' : 'btn-outline-success' }}" href="{{ route('admin.petugas.index', ['jenis' => 'mitra', 'q' => $search]) }}">Mitra <span class="ms-1">{{ $counts['mitra'] }}</span></a>
        <a class="btn btn-sm {{ $jenis === 'organik_bps' ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ route('admin.petugas.index', ['jenis' => 'organik_bps', 'q' => $search]) }}">Organik BPS <span class="ms-1">{{ $counts['organik'] }}</span></a>
        @if($counts['belum'] > 0)
            <a class="btn btn-sm {{ $jenis === 'belum' ? 'btn-warning' : 'btn-outline-warning' }}" href="{{ route('admin.petugas.index', ['jenis' => 'belum', 'q' => $search]) }}">Belum ditentukan <span class="ms-1">{{ $counts['belum'] }}</span></a>
        @endif
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th style="min-width:190px">Nama petugas</th>
                    <th style="min-width:150px">Jenis petugas</th>
                    <th style="min-width:190px">Email / Username</th>
                    <th style="min-width:145px">Nomor WhatsApp</th>
                    <th style="min-width:175px">Wilayah asal</th>
                    <th style="min-width:125px">Tanggal daftar</th>
                </tr>
            </thead>
            <tbody>
                @forelse($petugas as $item)
                    <tr>
                        <td><div class="fw-semibold">{{ $item->nama_lengkap ?: ($item->user->name ?? '-') }}</div><div class="small text-secondary">ID Petugas: {{ $item->id }}</div></td>
                        <td>
                            @if($item->jenis_petugas === 'mitra')
                                <span class="badge rounded-pill text-bg-success">Petugas Mitra</span>
                            @elseif($item->jenis_petugas === 'organik_bps')
                                <span class="badge rounded-pill text-bg-primary">Petugas Organik BPS</span>
                            @else
                                <span class="badge rounded-pill text-bg-warning">Belum ditentukan</span>
                            @endif
                        </td>
                        <td><div>{{ $item->user->email ?? '-' }}</div><div class="small text-secondary">{{ $item->user->username ?? '-' }}</div></td>
                        <td class="text-nowrap">{{ $item->nomor_whatsapp ?: '-' }}</td>
                        <td><div>{{ $item->kecamatanAsal->nama_kecamatan ?? '-' }}</div>@if($item->desaKelurahanAsal)<div class="small text-secondary">{{ $item->desaKelurahanAsal->nama_wilayah }} ({{ ucfirst($item->desaKelurahanAsal->jenis_wilayah) }})</div>@endif</td>
                        <td class="text-nowrap">{{ optional($item->user->created_at ?? $item->created_at)->format('d/m/Y') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-secondary py-5"><i class="bi bi-person-x fs-3 d-block mb-2"></i>Tidak ada data petugas yang sesuai.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($petugas->hasPages())
        <div class="mt-3">{{ $petugas->links('pagination::bootstrap-5') }}</div>
    @endif
    <div class="small text-secondary mt-2">Menampilkan {{ $petugas->firstItem() ?? 0 }}–{{ $petugas->lastItem() ?? 0 }} dari {{ $petugas->total() }} petugas.</div>
</div>
</div>
@endsection
