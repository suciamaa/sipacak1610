@extends('layouts.app')
@section('title', 'Kelola Kegiatan')
@section('page_title', 'Dashboard Kegiatan')
@section('content')
<div class="mb-3"><a class="back-link" href="{{ route('admin.kegiatan.index', ['tab' => $kegiatan->status]) }}"><i class="bi bi-arrow-left"></i> Daftar Kegiatan</a></div>
<div class="page-heading">
    <div><div class="page-eyebrow">Dashboard kegiatan</div><h2>{{ $kegiatan->nama_kegiatan }}</h2><p>{{ $kegiatan->tanggal_mulai->translatedFormat('d F Y') }} – {{ $kegiatan->tanggal_selesai->translatedFormat('d F Y') }} · <span class="badge {{ $kegiatan->status === 'aktif' ? 'text-bg-success' : 'text-bg-secondary' }}">{{ ucfirst($kegiatan->status) }}</span> · {{ strtoupper($kegiatan->tujuan_akhir) }}</p></div>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-outline-primary" href="{{ route('admin.kegiatan.edit', $kegiatan) }}"><i class="bi bi-pencil me-1"></i>Edit Kegiatan</a>
        <form method="POST" action="{{ route('admin.kegiatan.destroy', $kegiatan) }}" onsubmit="return confirm('Hapus kegiatan &quot;{{ e($kegiatan->nama_kegiatan) }}&quot;?\n\nSeluruh penugasan dan data administrasi kegiatan ini ikut terhapus. Tindakan ini tidak dapat dibatalkan.')">
            @csrf @method('DELETE')
            <button class="btn btn-outline-danger" type="submit" @disabled($kegiatan->status !== 'nonaktif') @if($kegiatan->status !== 'nonaktif') title="Ubah status kegiatan menjadi Nonaktif terlebih dahulu." @endif><i class="bi bi-trash3 me-1"></i>Hapus Kegiatan</button>
        </form>
    </div>
</div>
@if($kegiatan->status !== 'nonaktif')
<div class="alert alert-warning py-2 small"><i class="bi bi-info-circle me-1"></i>Kegiatan hanya dapat dihapus jika statusnya <strong>Nonaktif</strong>. Setelah dinonaktifkan, kegiatan tetap dapat dihapus meskipun sudah memiliki petugas atau progress.</div>
@endif
<section class="kd-stats" aria-label="Ringkasan kegiatan ini">
    <article class="kd-stat"><span class="kd-ico is-blue"><i class="bi bi-people"></i></span><div><strong>{{ $kegiatan->penugasan->count() }}</strong><span>Penugasan petugas</span><small>@forelse($perRole as $role => $n){{ $role }} {{ $n }}{{ $loop->last ? '' : ' · ' }}@empty belum ada @endforelse</small></div></article>
    <article class="kd-stat"><span class="kd-ico is-green"><i class="bi bi-journal-check"></i></span><div><strong>{{ $totalProgress }}</strong><span>Progress harian</span><small>{{ $inputHariIni }} petugas input hari ini</small></div></article>
    <article class="kd-stat"><span class="kd-ico is-orange"><i class="bi bi-file-earmark-pdf"></i></span><div><strong>{{ $totalLpd }}</strong><span>LPD dibuat</span><small>{{ in_array($kegiatan->tujuan_akhir, ['lpd','keduanya'], true) ? 'Tujuan dokumen aktif' : 'Tidak dipakai' }}</small></div></article>
    <article class="kd-stat"><span class="kd-ico is-yellow"><i class="bi bi-receipt"></i></span><div><strong>{{ $totalKwitansi }}</strong><span>Kwitansi dibuat</span><small>{{ in_array($kegiatan->tujuan_akhir, ['kwitansi','keduanya'], true) ? 'Tujuan dokumen aktif' : 'Tidak dipakai' }}</small></div></article>
</section>
<section class="kd-period" aria-label="Periode kegiatan">
    <div class="kd-period-top"><strong>Periode kegiatan</strong><span>{{ $sisaHari > 0 ? 'Sisa '.$sisaHari.' hari' : 'Periode berakhir' }} · {{ $durasi }} hari total</span></div>
    <div class="kd-bar" role="progressbar" aria-valuenow="{{ $persenWaktu }}" aria-valuemin="0" aria-valuemax="100"><i style="width:{{ $persenWaktu }}%"></i></div>
</section>
<div class="kd-menu">
    <a class="kd-card" href="{{ route('admin.penugasan.create', $kegiatan) }}"><span class="kd-ico is-green"><i class="bi bi-person-plus"></i></span><div><strong>Assign Petugas</strong><span>Tetapkan petugas, wilayah, dan role.</span></div><i class="bi bi-chevron-right kd-go"></i></a>
    <a class="kd-card" href="{{ route('admin.monitoring.index', $kegiatan) }}"><span class="kd-ico is-blue"><i class="bi bi-clipboard-data"></i></span><div><strong>Monitoring Progress</strong><span>Pantau input harian setiap petugas.</span></div><i class="bi bi-chevron-right kd-go"></i></a>
    @if(in_array($kegiatan->tujuan_akhir, ['lpd', 'keduanya'], true))
    <a class="kd-card" href="{{ route('admin.lpd.index', $kegiatan) }}"><span class="kd-ico is-orange"><i class="bi bi-file-earmark-pdf"></i></span><div><strong>Kelola LPD</strong><span>Buat dan unduh Laporan Perjalanan Dinas.</span></div><i class="bi bi-chevron-right kd-go"></i></a>
    @endif
    @if(in_array($kegiatan->tujuan_akhir, ['kwitansi', 'keduanya'], true))
    <a class="kd-card" href="{{ route('admin.kwitansi.index', $kegiatan) }}"><span class="kd-ico is-yellow"><i class="bi bi-receipt"></i></span><div><strong>Kwitansi</strong><span>Impor data Excel dan buat kwitansi.</span></div><i class="bi bi-chevron-right kd-go"></i></a>
    @endif
</div>
<div class="card p-3 p-lg-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3"><h5 class="mb-0">Petugas yang Ditugaskan</h5><span class="badge text-bg-light">{{ $kegiatan->penugasan->count() }} penugasan</span></div>
    <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Nama Petugas</th><th>Email</th><th>Kecamatan</th><th>Role</th><th>Status</th><th class="text-center">Aksi</th></tr></thead><tbody>
    @forelse($kegiatan->penugasan as $p)
        <tr>
            <td class="fw-semibold">{{ $p->petugas->nama_lengkap }}</td>
            <td>{{ $p->petugas->user->email }}</td>
            <td>{{ $p->kecamatan->nama_kecamatan }}</td>
            <td>{{ $p->role }}</td>
            <td><span class="badge {{ $p->status_penugasan === 'aktif' ? 'text-bg-success' : 'text-bg-secondary' }}">{{ ucfirst($p->status_penugasan) }}</span></td>
            <td class="text-center text-nowrap">
                <div class="d-inline-flex gap-1">
                    <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.penugasan.edit', $p) }}"><i class="bi bi-pencil me-1"></i>Edit</a>
                    <form method="POST" action="{{ route('admin.penugasan.destroy', $p) }}" onsubmit="return confirm('Hapus penugasan ini?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" type="submit" @disabled($p->progress->isNotEmpty()) @if($p->progress->isNotEmpty()) title="Sudah memiliki progress. Nonaktifkan penugasan agar riwayat tetap tersimpan." @endif><i class="bi bi-trash3 me-1"></i>Hapus</button></form>
                </div>
            </td>
        </tr>
    @empty<tr><td colspan="6" class="text-center text-secondary py-4">Belum ada petugas ditugaskan.</td></tr>@endforelse
    </tbody></table></div>
</div>
@endsection
