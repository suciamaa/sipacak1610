@extends('layouts.app')
@section('content')
<div class="admin-lpd-page">
    <div class="admin-lpd-heading">
        <div>
            <a class="admin-lpd-back" href="{{ route('admin.kegiatan.show', $kegiatan) }}"><i class="bi bi-arrow-left"></i> Kelola Kegiatan</a>
            <h2>Kelola LPD</h2>
            <p>Setiap progress yang tersimpan pada kegiatan <strong>{{ $kegiatan->nama_kegiatan }}</strong> otomatis dibuat menjadi dokumen LPD dan tersedia untuk diunduh.</p>
        </div>
    </div>

    <div class="card admin-lpd-card">
        <div class="admin-lpd-card-head">
            <div><h5>Daftar LPD</h5><p>Dokumen LPD dibuat otomatis dari seluruh data progress yang tersimpan.</p></div>
            <span class="admin-lpd-count">{{ $rows->count() }} data</span>
        </div>
        <div class="table-responsive">
            <table class="table admin-lpd-table align-middle mb-0">
                <thead><tr><th>Tanggal</th><th>Petugas</th><th>Kecamatan</th><th class="text-center">Jumlah SLS</th><th>Status LPD</th><th class="text-end">Aksi</th></tr></thead>
                <tbody>
                @forelse($rows as $row)
                    <tr>
                        <td class="text-nowrap"><strong>{{ $row['progress']->tanggal->format('d/m/Y') }}</strong></td>
                        <td><span class="admin-lpd-person">{{ $row['penugasan']->petugas->nama_lengkap }}</span></td>
                        <td>{{ $row['penugasan']->kecamatan->nama_kecamatan }}</td>
                        <td class="text-center"><span class="admin-lpd-sls">{{ $row['progress']->details->count() }}</span></td>
                        <td>@if($row['doc']?->is_deleted)<span class="admin-lpd-status is-error"><i class="bi bi-trash"></i> Dihapus</span>@elseif($row['doc']?->status_lpd === 'sudah_dibuat' && $row['doc']?->file_pdf)<span class="admin-lpd-status is-ready"><i class="bi bi-check-circle-fill"></i> Tersedia</span>@else<span class="admin-lpd-status is-error"><i class="bi bi-exclamation-circle"></i> Gagal dibuat</span>@endif</td>
                        <td class="text-end">
                            <div class="d-flex flex-wrap justify-content-end gap-2">
                            <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.lpd.progress.show', [$kegiatan, $row['progress']]) }}"><i class="bi bi-eye"></i> Lihat</a>
                            <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.progress.edit', [$row['penugasan'], $row['progress']]) }}"><i class="bi bi-pencil-square"></i> Edit</a>
                            @if(!($row['doc']?->is_deleted ?? false) && $row['doc']?->status_lpd === 'sudah_dibuat' && $row['doc']?->file_pdf)
                                <a class="btn btn-sm btn-primary admin-lpd-download" href="{{ route('admin.lpd.download', [$kegiatan, $row['doc']]) }}"><i class="bi bi-download"></i> Download</a>
                            @endif
                            @if($row['doc'])
                                <form method="POST" action="{{ route('admin.lpd.destroy', [$kegiatan, $row['doc']]) }}" onsubmit="return confirm('Hapus dokumen LPD ini? Data progress petugas tidak akan dihapus.')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" type="submit" @disabled($row['doc']->is_deleted)><i class="bi bi-trash"></i> Hapus</button></form>
                            @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="admin-lpd-empty"><i class="bi bi-inbox"></i><strong>Belum ada progress</strong><span>Dokumen LPD akan muncul otomatis setelah petugas mengisi dan menyimpan progress.</span></div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
