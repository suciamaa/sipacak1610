@extends('layouts.app')
@section('title', $progress->exists ? 'Edit Progress' : 'Input Progress')
@push('styles')
<link href="{{ asset('assets/css/sipacak-progress-form.css') }}?v=20261210-documentation-clean-12" rel="stylesheet">
<style>
/* Kecamatan mobile: label is plain text; only the assigned value gets a field background. */
@media (max-width: 640px) {
    html body .pf .pf-grid-3 > .pf-field.pf-field-kec,
    html body .pf .pf-field.pf-field-kec {
        display: block !important;
        width: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
        background: transparent !important;
        background-color: transparent !important;
        border: 0 !important;
        border-radius: 0 !important;
        box-shadow: none !important;
    }
    html body .pf .pf-field.pf-field-kec > label.pf-kecamatan-label {
        display: block !important;
        width: auto !important;
        margin: 0 0 6px !important;
        padding: 0 !important;
        background: transparent !important;
        background-color: transparent !important;
        border: 0 !important;
        border-radius: 0 !important;
        box-shadow: none !important;
        color: #51483f !important;
        font-size: .82rem !important;
        font-weight: 500 !important;
        line-height: 1.35 !important;
    }
    html body .pf .pf-field.pf-field-kec > select.pf-kecamatan-value:disabled {
        display: block !important;
        box-sizing: border-box !important;
        width: 100% !important;
        max-width: 100% !important;
        min-width: 0 !important;
        height: 46px !important;
        min-height: 46px !important;
        margin: 0 !important;
        padding: 0 14px !important;
        background: #f7f1e9 !important;
        background-color: #f7f1e9 !important;
        background-image: none !important;
        border: 1px solid #e8ded2 !important;
        border-radius: 11px !important;
        color: #342d26 !important;
        font-family: inherit !important;
        font-size: 16px !important;
        font-weight: 600 !important;
        line-height: 1.4 !important;
        opacity: 1 !important;
        box-shadow: none !important;
        -webkit-appearance: none !important;
        appearance: none !important;
        pointer-events: none !important;
    }
}

/* Form progress: dokumentasi dibuat konsisten di desktop, tablet, dan ponsel. */
.pf .documentation-row,
.pf .documentation-row.new-documentation-row,
.pf .documentation-row.documentation-existing {
    display:grid !important; grid-template-columns: minmax(112px, 148px) minmax(0,1fr) auto !important;
    align-items:center !important; gap:12px !important; width:100% !important;
    min-width:0 !important; padding:12px !important; border:1px solid #dbe4ec !important;
    border-radius:14px !important; background:#f7fafc !important; box-sizing:border-box !important;
}
.pf .documentation-row .doc-photo-preview,
.pf .documentation-row .documentation-preview { min-width:0 !important; width:100% !important; min-height:112px !important; }
.pf .documentation-row .doc-photo-controls,
.pf .documentation-row .documentation-file-area { min-width:0 !important; width:100% !important; }
.pf .documentation-row .doc-photo-actions { display:flex !important; flex-wrap:wrap !important; gap:8px !important; min-width:0 !important; }
.pf .documentation-row .doc-photo-actions > * { max-width:100% !important; }
.pf .documentation-row .documentation-remove { margin:0 !important; white-space:nowrap !important; }
.pf textarea[data-counter] { min-height:92px; }
.pf [data-counter-for] { display:block; margin-top:5px; color:#64748b; font-size:.78rem; }
.pf [data-counter-for].is-ok { color:#16834a; font-weight:700; }
@media (max-width:700px) {
 .pf .documentation-row,
 .pf .documentation-row.new-documentation-row,
 .pf .documentation-row.documentation-existing {
   grid-template-columns:minmax(0,1fr) !important; gap:10px !important; padding:10px !important;
 }
 .pf .documentation-row .doc-photo-preview,
 .pf .documentation-row .documentation-preview { min-height:150px !important; max-height:220px !important; }
 .pf .documentation-row .doc-photo-actions { display:grid !important; grid-template-columns:1fr 1fr !important; }
 .pf .documentation-row .doc-photo-actions .btn,
 .pf .documentation-row .doc-photo-actions .doc-file-label { width:100% !important; min-width:0 !important; justify-content:center !important; text-align:center !important; }
 .pf .documentation-row .documentation-remove { width:100% !important; min-height:42px !important; }
}
@media (max-width:380px) { .pf .documentation-row .doc-photo-actions { grid-template-columns:1fr !important; } }

/* Dokumentasi: satu tombol galeri (tanpa tombol native file ganda), kamera di bawahnya. */
#progress-form.pf .documentation-row.new-documentation-row {
    display:grid !important; grid-template-columns:140px minmax(0,1fr) !important;
    grid-template-rows:auto auto !important; align-items:start !important; gap:12px !important;
    width:100% !important; min-width:0 !important; padding:12px !important; box-sizing:border-box !important;
}
#progress-form.pf .documentation-row.new-documentation-row > .doc-photo-preview {
    grid-column:1 !important; grid-row:1 !important; width:140px !important; height:120px !important;
    min-height:120px !important; margin:0 !important; justify-self:stretch !important;
}
#progress-form.pf .documentation-row.new-documentation-row > .doc-photo-controls {
    grid-column:2 !important; grid-row:1 !important; display:flex !important; flex-direction:column !important;
    align-items:stretch !important; gap:9px !important; width:100% !important; min-width:0 !important;
    margin:0 !important; padding:0 !important;
}
#progress-form.pf .documentation-row.new-documentation-row .doc-photo-actions {
    display:flex !important; flex-direction:column !important; align-items:stretch !important;
    gap:8px !important; width:100% !important; min-width:0 !important; margin:0 !important;
}
#progress-form.pf .documentation-row.new-documentation-row .doc-photo-actions .doc-gallery-btn,
#progress-form.pf .documentation-row.new-documentation-row .doc-photo-actions .doc-camera-btn {
    display:flex !important; align-items:center !important; justify-content:center !important;
    width:100% !important; min-width:0 !important; min-height:44px !important; height:auto !important;
    margin:0 !important; padding:10px 12px !important; box-sizing:border-box !important;
    text-align:center !important; white-space:normal !important; overflow-wrap:anywhere !important;
    line-height:1.25 !important; border-radius:10px !important;
}
#progress-form.pf .documentation-row.new-documentation-row .doc-photo-actions .doc-gallery-btn {
    color:#80501f !important; background:#fff !important; border:1px solid #e6d8c8 !important;
}
#progress-form.pf .documentation-row.new-documentation-row .doc-photo-actions .doc-camera-btn {
    color:#fff !important; background:#5a3928 !important; border:1px solid #5a3928 !important;
}
#progress-form.pf .documentation-row.new-documentation-row input.doc-visible-file[hidden] { display:none !important; }
#progress-form.pf .documentation-row.new-documentation-row .doc-photo-status,
#progress-form.pf .documentation-row.new-documentation-row .doc-photo-info,
#progress-form.pf .documentation-row.new-documentation-row .doc-map-link,
#progress-form.pf .documentation-row.new-documentation-row .doc-selected-name {
    display:block !important; width:100% !important; min-width:0 !important; max-width:100% !important;
    margin:0 !important; overflow-wrap:anywhere !important; box-sizing:border-box !important;
}
#progress-form.pf .documentation-row.new-documentation-row .doc-selected-name:empty { display:none !important; }
#progress-form.pf .documentation-row.new-documentation-row > .documentation-remove {
    grid-column:1 / -1 !important; grid-row:2 !important; width:100% !important;
    min-width:0 !important; min-height:44px !important; margin:0 !important;
}
@media (max-width:640px) {
    #progress-form.pf .documentation-row.new-documentation-row {
        display:flex !important; flex-direction:column !important; align-items:stretch !important;
        gap:10px !important; padding:11px !important;
    }
    #progress-form.pf .documentation-row.new-documentation-row > .doc-photo-preview {
        order:1 !important; width:100% !important; height:132px !important; min-height:132px !important;
        max-height:160px !important; justify-self:stretch !important;
    }
    #progress-form.pf .documentation-row.new-documentation-row > .doc-photo-controls {
        order:2 !important; width:100% !important;
    }
    #progress-form.pf .documentation-row.new-documentation-row .doc-photo-actions {
        display:flex !important; flex-direction:column !important; width:100% !important;
    }
    #progress-form.pf .documentation-row.new-documentation-row .doc-photo-actions .doc-gallery-btn,
    #progress-form.pf .documentation-row.new-documentation-row .doc-photo-actions .doc-camera-btn {
        width:100% !important; min-height:44px !important; text-align:center !important;
    }
    #progress-form.pf .documentation-row.new-documentation-row > .documentation-remove {
        order:3 !important; width:100% !important; min-height:44px !important;
    }
}
</style>
@endpush

@section('content')
@php
    $rows = old('details', $details->isNotEmpty() ? $details->toArray() : [[]]);
    $scopeId = $scopeId ?? request()->integer('scope_id');
    $fixedAssignedSls = isset($assignedScopes) && $assignedScopes->isNotEmpty() && in_array(($penugasan->kegiatan->jenis_data_wilayah ?? 'sls'), ['sls', 'blok_sensus'], true);
    $tglMulai = $penugasan->subKegiatan?->tanggal_mulai ?: $penugasan->kegiatan->tanggal_mulai;
    $tglSelesai = $penugasan->subKegiatan?->tanggal_selesai ?: $penugasan->kegiatan->tanggal_selesai;
    $hariIni = now()->toDateString();
    $tanggalDefault = $progress->exists
        ? $progress->tanggal->format('Y-m-d')
        : ($hariIni < $tglMulai->format('Y-m-d') ? $tglMulai->format('Y-m-d') : ($hariIni > $tglSelesai->format('Y-m-d') ? $tglSelesai->format('Y-m-d') : $hariIni));

    // Permasalahan, solusi, dan dokumentasi diisi sekali per hari (disimpan pada detail pertama).
    $firstDetail = $details->first();
    $permasalahanValue = old('permasalahan', $firstDetail?->permasalahan_uraian ?? '');
    $solusiValue = old('solusi', $firstDetail?->pemecahan_masalah ?? '');
    $existingPhotos = $details->flatMap(fn ($item) => $item->dokumentasi ?? collect());

    $time = fn ($value) => $value ? substr((string) $value, 0, 5) : '00:00';
    $role = $penugasan->role;
    // Tentukan jenis wilayah pada scope utama view agar tetap tersedia
    // meskipun daftar detail kosong atau form membuat baris baru.
    $modeValue = $penugasan->kegiatan->jenis_data_wilayah ?? 'sls';
    $activities = [
        ['key' => 'perjalanan', 'title' => 'Perjalanan'],
        ['key' => 'koordinasi', 'title' => 'Koordinasi Penguasa Wilayah'],
        ['key' => 'kegiatan', 'title' => 'Jenis Kegiatan'],
    ];
@endphp

<div class="pf">
    <nav class="pf-crumbs" aria-label="Breadcrumb">
        <a href="{{ route(request()->routeIs('admin.*') ? 'admin.dashboard' : 'petugas.dashboard') }}" aria-label="Beranda"><i class="bi bi-house-door-fill"></i></a>
        <span>/</span>
        <a href="{{ route(request()->routeIs('admin.*') ? 'admin.monitoring.show' : 'petugas.progress.index', request()->routeIs('admin.*') ? [$penugasan->kegiatan_id, $penugasan] : $penugasan) }}">{{ $penugasan->subKegiatan?->nama_sub_kegiatan ?? 'Progress' }}</a>
        <span>/</span>
        <span aria-current="page">{{ $progress->exists ? 'Edit Progress' : 'Input Progress' }}</span>
    </nav>

    <header class="pf-hero">
        <span class="pf-hero-icon"><i class="bi bi-bar-chart-fill"></i></span>
        <div>
            <h1>{{ $progress->exists ? 'Edit Progress Laporan Lapangan' : 'Input Progress Laporan Lapangan' }}</h1>
            <p>{{ $penugasan->kegiatan->nama_kegiatan }}@if($penugasan->subKegiatan) · {{ $penugasan->subKegiatan->nama_sub_kegiatan }}@endif — lengkapi form berikut sesuai kegiatan di lapangan</p>
        </div>
    </header>

    <form id="progress-form" method="POST" enctype="multipart/form-data" novalidate
          action="{{ $progress->exists ? route(request()->routeIs('admin.*') ? 'admin.progress.update' : 'petugas.progress.update', [$penugasan, $progress]) : route('petugas.progress.store', $penugasan) }}{{ $scopeId && !request()->routeIs('admin.*') ? '?scope_id='.$scopeId : '' }}">
        @if($errors->any())
            <div class="alert alert-danger mb-3" role="alert" aria-live="assertive" id="progress-validation-summary">
                <div class="fw-bold mb-2"><i class="bi bi-exclamation-triangle-fill me-2"></i>Progress belum dapat disimpan. Perbaiki kesalahan berikut:</div>
                <ul class="mb-0 ps-3">
                    @foreach($errors->all() as $message)
                        <li class="mb-1">{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        @if(session('progress_hours_warning'))
            <div class="alert alert-warning mb-3" role="status">{{ session('progress_hours_warning') }}</div>
        @endif
        <div class="alert alert-warning mb-3" id="progress-hours-warning" role="status" hidden>
            Total waktu kegiatan saat ini belum mencapai 8 jam. Periksa kembali jam perjalanan, koordinasi, dan jenis kegiatan.
        </div>
        @csrf
        @if($scopeId && !request()->routeIs('admin.*'))<input type="hidden" name="scope_id" value="{{ $scopeId }}">@endif
        @if($progress->exists) @method('PUT') @endif

        <div class="pf-panel">
            <section class="pf-date">
                <span class="pf-date-icon"><i class="bi bi-calendar3"></i></span>
                <div class="pf-date-field">
                    <label for="tanggal-progress">Tanggal</label>
                    <input id="tanggal-progress" class="form-control" type="date" name="tanggal"
                           min="{{ $tglMulai->format('Y-m-d') }}" max="{{ $tglSelesai->format('Y-m-d') }}"
                           title="Periode kegiatan: {{ $tglMulai->format('d/m/Y') }} – {{ $tglSelesai->format('d/m/Y') }}"
                           value="{{ old('tanggal', $tanggalDefault) }}" required>
                    @error('tanggal')<small class="pf-error">{{ $message }}</small>@enderror
                </div>
            </section>

            <div class="pf-banner"><i class="bi bi-people-fill"></i><span>{{ $modeValue === 'blok_sensus' ? 'Blok Sensus yang Dikunjungi' : 'SLS yang Dikunjungi' }}</span></div>
            @if($fixedAssignedSls)
                <p class="pf-hint pf-assigned-hint">Desa/Kelurahan dan {{ $modeValue === 'blok_sensus' ? 'Blok Sensus' : 'SLS' }} sudah ditetapkan oleh Admin dan terisi otomatis.@if($modeValue === 'sls') Petugas hanya memilih Sub-SLS yang dikerjakan pada hari ini.@else Petugas tidak perlu memilih Blok Sensus lagi.@endif</p>
            @endif

            <div id="details" class="pf-rows">
            @foreach($rows as $i => $d)
                @php
                    $villageId = old("details.$i.desa_kelurahan_id", $d['desa_kelurahan_id'] ?? '');
                    $villageName = old("details.$i.desa", $d['desa'] ?? '');
                    $modeValue = $penugasan->kegiatan->jenis_data_wilayah ?? 'sls';
                    $slsId = old("details.$i.sls_id", $d['sls_id'] ?? '');
                    $subId = old("details.$i.sub_sls_id", $d['sub_sls_id'] ?? '');
                    $blockValue = old("details.$i.blok_sensus", $d['blok_sensus'] ?? '');
                    $areaLabel = old("details.$i.sls", $d['sls'] ?? '');
                    $activityItems = old("details.$i.kegiatan_items", $d['kegiatan_rincian'] ?? [['jam_mulai' => $time($d['kegiatan_jam_mulai'] ?? null), 'jam_selesai' => $time($d['kegiatan_jam_selesai'] ?? null), 'uraian' => $d['kegiatan_uraian'] ?? '']]);
                    if (!is_array($activityItems) || !$activityItems) $activityItems = [['jam_mulai' => '00:00', 'jam_selesai' => '00:00', 'uraian' => '']];
                    $coordinationItems = old("details.$i.koordinasi_items", $d['koordinasi_rincian'] ?? [['jam_mulai' => $time($d['koordinasi_jam_mulai'] ?? null), 'jam_selesai' => $time($d['koordinasi_jam_selesai'] ?? null), 'pihak' => !empty($d['koordinasi_uraian']) ? 'Penguasa wilayah' : '', 'uraian' => $d['koordinasi_uraian'] ?? '']]);
                    if (!is_array($coordinationItems) || !$coordinationItems) $coordinationItems = [['jam_mulai' => '', 'jam_selesai' => '', 'pihak' => '', 'uraian' => '']];
                    $savedOutput = $d['output_rincian'] ?? [];
                    if (is_string($savedOutput)) $savedOutput = json_decode($savedOutput, true) ?: [];
                    if (!$savedOutput) {
                        if ($role === 'PPL' && isset($d['jumlah_responden']) && $d['jumlah_responden'] !== null) $savedOutput['pendataan'] = $d['jumlah_responden'];
                        if ($role !== 'PPL') {
                            if (isset($d['jumlah_responden_diawasi']) && $d['jumlah_responden_diawasi'] !== null) $savedOutput['pendampingan'] = $d['jumlah_responden_diawasi'];
                            if (isset($d['jumlah_dokumen_diperiksa']) && $d['jumlah_dokumen_diperiksa'] !== null) $savedOutput['pemeriksaan'] = $d['jumlah_dokumen_diperiksa'];
                        }
                    }
                    $outputJenis = old("details.$i.output_jenis", array_keys($savedOutput));
                    $outputCounts = old("details.$i.output_jumlah", $savedOutput);
                @endphp

                <article class="pf-card" data-row data-index="{{ $i }}">
                    <header class="pf-card-head">
                        <button type="button" class="pf-card-title" data-toggle aria-expanded="true">
                            <span class="pf-num" data-num>{{ $loop->iteration }}</span>
                            <span class="pf-title-text"><strong data-title>SLS {{ sprintf('%03d', $loop->iteration) }}</strong><em data-subtitle></em></span>
                        </button>
                        <div class="pf-card-actions">
                            <button type="button" class="pf-icon-btn pf-icon-danger" data-remove aria-label="Hapus wilayah ini" title="Hapus wilayah ini" @if($fixedAssignedSls) hidden @endif><i class="bi bi-trash3-fill"></i></button>
                            <button type="button" class="pf-icon-btn" data-collapse aria-label="Ciutkan atau buka" title="Ciutkan / buka"><i class="bi bi-chevron-up"></i></button>
                        </div>
                    </header>
                    <p class="pf-error pf-remove-msg" data-remove-msg hidden>Minimal satu {{ $modeValue === 'blok_sensus' ? 'Blok Sensus' : 'SLS' }} harus dipertahankan.</p>

                    <div class="pf-card-body" data-body>
                        <input type="hidden" name="details[{{ $i }}][id]" value="{{ $d['id'] ?? '' }}">
                        <input type="hidden" data-f="mode" name="details[{{ $i }}][jenis_data_wilayah]" value="{{ $modeValue ?: 'sls' }}">
                        <input type="hidden" data-f="vtype" name="details[{{ $i }}][jenis_wilayah]" value="{{ old("details.$i.jenis_wilayah", $d['jenis_wilayah'] ?? 'desa') }}">
                        <input type="hidden" data-f="vid" name="details[{{ $i }}][desa_kelurahan_id]" value="{{ $villageId }}">
                        <input type="hidden" data-f="vlabel" name="details[{{ $i }}][desa]" value="{{ $villageName }}">
                        <input type="hidden" data-f="slsid" name="details[{{ $i }}][sls_id]" value="{{ $slsId }}">
                        <input type="hidden" data-f="sub" name="details[{{ $i }}][sub_sls_id]" value="{{ $subId }}">
                        <input type="hidden" data-f="blockval" name="details[{{ $i }}][blok_sensus]" value="{{ $blockValue }}">
                        <input type="hidden" data-f="slslabel" name="details[{{ $i }}][sls]" value="{{ $areaLabel }}">

                        <section class="pf-block">
                            <h2 class="pf-h2"><i class="bi bi-geo-alt-fill pf-pin"></i>Wilayah Kerja</h2>
                            <div class="pf-grid pf-grid-3">
                                <div class="pf-field pf-field-kec">
                                    <label class="pf-kecamatan-label">Kecamatan</label>
                                    <select class="form-select pf-kecamatan-value" aria-label="Kecamatan penugasan" disabled><option selected value="{{ $penugasan->kecamatan_id }}">{{ $penugasan->kecamatan->nama_kecamatan }}</option></select>
                                </div>
                                <div class="pf-field">
                                    <label>Desa/Kelurahan</label>
                                    <select class="form-select" data-f="village" data-selected-id="{{ $villageId }}" data-selected-name="{{ $villageName }}" required @if($fixedAssignedSls) disabled aria-readonly="true" @endif><option value="">Pilih Desa/Kelurahan</option></select>
                                </div>
                                <div class="pf-field">
                                    <label data-area-label>{{ $modeValue === 'sls' ? 'SLS' : 'Blok Sensus' }}</label>
                                    <select class="form-select" data-f="area" required @if($fixedAssignedSls) disabled aria-readonly="true" @endif><option value="">Pilih {{ $modeValue === 'sls' ? 'SLS' : 'Blok Sensus' }}</option></select>
                                </div>
                                @if($modeValue === 'sls')
                                <div class="pf-field" data-sub-field>
                                    <label>Sub-SLS</label>
                                    <select class="form-select" data-f="sub-select"><option value="">Tidak ada Sub-SLS</option></select>
                                </div>
                                @endif
                            </div>
                            <p class="pf-error" data-region-error hidden></p>
                        </section>

                        <section class="pf-block pf-block-activities">
                            <h2 class="pf-h2 pf-h2-bar">Kegiatan</h2>
                            <ol class="pf-steps">
                                @foreach($activities as $n => $activity)
                                    @php $key = $activity['key']; @endphp
                                    <li class="pf-step">
                                        <span class="pf-step-no">{{ $n + 1 }}</span>
                                        <div class="pf-step-body">
                                            <h3>{{ $activity['title'] }}@if($activity['key'] === 'koordinasi') <span class="pf-opt">Opsional</span>@endif</h3>
                                            @if($key === 'kegiatan')
                                                <p class="pf-error pf-time-warning" data-time-warning hidden role="alert"></p>
                                                <div class="pf-kegiatan-items" data-kegiatan-items>
                                                    @foreach($activityItems as $activityIndex => $item)
                                                        @php
                                                            $chosenTypes = $item['jenis'] ?? [];
                                                            if (!$chosenTypes && !empty($item['uraian'])) $chosenTypes = ['pemutakhiran'];
                                                            $uraianPemutakhiran = $item['uraian_pemutakhiran'] ?? (($item['jenis'] ?? []) ? '' : ($item['uraian'] ?? ''));
                                                            $uraianPendataan = $item['uraian_pendataan'] ?? '';
                                                        @endphp
                                                        <div class="pf-kegiatan-item" data-kegiatan-item data-item-index="{{ $activityIndex }}">
                                                            <div class="pf-kegiatan-item-head"><strong data-kegiatan-number>Kegiatan {{ $loop->iteration }}</strong><button type="button" class="pf-icon-btn pf-icon-danger" data-remove-kegiatan @if($loop->first) hidden @endif aria-label="Hapus kegiatan"><i class="bi bi-trash3-fill"></i></button></div>
                                                            <div class="pf-grid pf-grid-act">
                                                                <div class="pf-field"><label>Jam Mulai</label><input type="time" class="form-control" data-t="kegiatan-start" name="details[{{ $i }}][kegiatan_items][{{ $activityIndex }}][jam_mulai]" value="{{ $item['jam_mulai'] ?? '00:00' }}" required></div>
                                                                <div class="pf-field"><label>Jam Selesai</label><input type="time" class="form-control" data-t="kegiatan-end" name="details[{{ $i }}][kegiatan_items][{{ $activityIndex }}][jam_selesai]" value="{{ $item['jam_selesai'] ?? '00:00' }}" required></div>
                                                            </div>
                                                            <div class="pf-choice-stack">
                                                                <div class="pf-choice-item">
                                                                    <label class="pf-choice-label"><input type="checkbox" data-activity-type value="pemutakhiran" name="details[{{ $i }}][kegiatan_items][{{ $activityIndex }}][jenis][]" @checked(in_array('pemutakhiran', $chosenTypes, true))><span>Pemutakhiran</span></label>
                                                                    <div class="pf-field pf-activity-description" data-activity-description="pemutakhiran" @if(!in_array('pemutakhiran', $chosenTypes, true)) hidden @endif><label>Uraian Pemutakhiran</label><textarea class="form-control" rows="2" maxlength="2000" data-prefix="Melakukan pemutakhiran" data-counter name="details[{{ $i }}][kegiatan_items][{{ $activityIndex }}][uraian_pemutakhiran]">{{ $uraianPemutakhiran }}</textarea></div>
                                                                </div>
                                                                <div class="pf-choice-item">
                                                                    <label class="pf-choice-label"><input type="checkbox" data-activity-type value="pendataan" name="details[{{ $i }}][kegiatan_items][{{ $activityIndex }}][jenis][]" @checked(in_array('pendataan', $chosenTypes, true))><span>Pendataan</span></label>
                                                                    <div class="pf-field pf-activity-description" data-activity-description="pendataan" @if(!in_array('pendataan', $chosenTypes, true)) hidden @endif><label>Uraian Pendataan</label><textarea class="form-control" rows="2" maxlength="2000" data-prefix="Melaksanakan Pendataan" data-counter name="details[{{ $i }}][kegiatan_items][{{ $activityIndex }}][uraian_pendataan]">{{ $uraianPendataan }}</textarea></div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                                <button type="button" class="pf-btn-outline pf-add-kegiatan" data-add-kegiatan><i class="bi bi-plus-lg"></i> Tambah Kegiatan</button>
                                            @else
                                                @if($key === 'koordinasi')
                                                    <p class="pf-hint">Tambahkan satu isian untuk setiap penguasa wilayah yang ditemui. Bagian ini opsional.</p>
                                                    <div class="pf-kegiatan-items" data-koordinasi-items>
                                                        @foreach($coordinationItems as $coordIndex => $coord)
                                                            @php
                                                                $coordTypes = $coord['jenis_uraian'] ?? [];
                                                                if (!$coordTypes && !empty($coord['uraian'])) $coordTypes = ['tujuan'];
                                                                $coordFields = ['tujuan' => 'Tujuan Koordinasi', 'informasi' => 'Informasi yang Disampaikan', 'hasil' => 'Hasil yang Didapat', 'kesepakatan' => 'Kesepakatan yang Diraih'];
                                                            @endphp
                                                            <div class="pf-kegiatan-item" data-koordinasi-item>
                                                                <div class="pf-kegiatan-item-head"><strong data-koordinasi-number>Koordinasi {{ $loop->iteration }}</strong><button type="button" class="pf-icon-btn pf-icon-danger" data-remove-koordinasi @if($loop->first) hidden @endif aria-label="Hapus koordinasi"><i class="bi bi-trash3-fill"></i></button></div>
                                                                <div class="pf-grid pf-grid-act">
                                                                    <div class="pf-field"><label>Jam Mulai</label><input type="time" class="form-control" data-t="koordinasi-start" name="details[{{ $i }}][koordinasi_items][{{ $coordIndex }}][jam_mulai]" value="{{ $coord['jam_mulai'] ?? '' }}"></div>
                                                                    <div class="pf-field"><label>Jam Selesai</label><input type="time" class="form-control" data-t="koordinasi-end" name="details[{{ $i }}][koordinasi_items][{{ $coordIndex }}][jam_selesai]" value="{{ $coord['jam_selesai'] ?? '' }}"></div>
                                                                </div>
                                                                <div class="pf-field"><label>Menemui Penguasa Wilayah</label><select class="form-select" name="details[{{ $i }}][koordinasi_items][{{ $coordIndex }}][jabatan]"><option value="">Pilih penguasa wilayah</option>@foreach(['Camat','Kepala Desa','Lurah','Ketua SLS'] as $leader)<option value="{{ $leader }}" @selected(($coord['jabatan'] ?? $coord['pihak'] ?? '') === $leader)>{{ $leader }}</option>@endforeach</select></div>
                                                                <div class="pf-choice-stack pf-coordination-choices">
                                                                    @foreach(['tujuan' => 'Tujuan Koordinasi','informasi' => 'Informasi yang Disampaikan','hasil' => 'Hasil yang Didapat','kesepakatan' => 'Kesepakatan yang Diraih'] as $type => $label)
                                                                        <div class="pf-choice-item">
                                                                            <label class="pf-choice-label"><input type="checkbox" data-coordination-type value="{{ $type }}" name="details[{{ $i }}][koordinasi_items][{{ $coordIndex }}][jenis_uraian][]" @checked(in_array($type, $coordTypes, true))><span>{{ $label }}</span></label>
                                                                            <div class="pf-field pf-activity-description" data-coordination-description="{{ $type }}" @if(!in_array($type, $coordTypes, true)) hidden @endif><label>Uraian {{ $label }}</label><textarea class="form-control" rows="2" maxlength="2000" data-counter name="details[{{ $i }}][koordinasi_items][{{ $coordIndex }}][uraian_{{ $type }}]">{{ $coord['uraian_'.$type] ?? ($type === 'tujuan' ? ($coord['uraian'] ?? '') : '') }}</textarea></div>
                                                                        </div>
                                                                    @endforeach
                                                                </div>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                    <button type="button" class="pf-btn-outline" data-add-koordinasi><i class="bi bi-plus-lg"></i> Tambah Penguasa Wilayah</button>
                                                @else
                                                    <p class="pf-error pf-time-warning" data-time-warning hidden role="alert"></p>
                                                    <div class="pf-grid pf-grid-act">
                                                        <div class="pf-field"><label>Jam Mulai</label><input type="time" class="form-control" data-t="perjalanan-start" name="details[{{ $i }}][perjalanan_jam_mulai]" value="{{ old("details.$i.perjalanan_jam_mulai", $time($d['perjalanan_jam_mulai'] ?? null)) }}" required></div>
                                                        <div class="pf-field"><label>Jam Selesai</label><input type="time" class="form-control" data-t="perjalanan-end" name="details[{{ $i }}][perjalanan_jam_selesai]" value="{{ old("details.$i.perjalanan_jam_selesai", $time($d['perjalanan_jam_selesai'] ?? null)) }}" required></div>
                                                    </div>
                                                    <div class="pf-field pf-activity-description"><label>Uraian</label><textarea class="form-control" rows="2" maxlength="2000" minlength="150" placeholder="Rute atau tujuan perjalanan, titik keberangkatan, dan kondisi perjalanan." name="details[{{ $i }}][perjalanan_uraian]" data-counter data-locked-prefix="{{ $i === 0 ? 'Kegiatan dimulai dengan ' : 'Melanjutkan kegiatan dengan ' }}" required>{{ session()->hasOldInput('details') ? old("details.$i.perjalanan_uraian", $i === 0 ? 'Kegiatan dimulai dengan ' : 'Melanjutkan kegiatan dengan ') : ($progress->exists ? ($d['perjalanan_uraian'] ?? ($i === 0 ? 'Kegiatan dimulai dengan ' : 'Melanjutkan kegiatan dengan ')) : ($i === 0 ? 'Kegiatan dimulai dengan ' : 'Melanjutkan kegiatan dengan ')) }}</textarea><p class="pf-activity-help">Jelaskan rute atau tujuan perjalanan, titik keberangkatan, dan kondisi perjalanan.</p></div>
                                                @endif
                                                                                        @endif
                                        </div>
                                    </li>
                                @endforeach
                                <li class="pf-step">
                                    <span class="pf-step-no">4</span>
                                    <div class="pf-step-body">
                                        <h3>Output Kegiatan</h3>
                                        @php
                                            $outputOptions = $role === 'PPL' ? ['pemutakhiran' => ['Pemutakhiran', 'Rumah Tangga'], 'pendataan' => ['Pendataan', 'Responden']] : ['pendampingan' => ['Pendampingan Pendataan Responden', 'SLS/BS'], 'pemeriksaan' => ['Pemeriksaan Dokumen', 'Responden']];
                                            $legacyListingOutput = $role === 'PPL' && isset($savedOutput['listing']) && !isset($savedOutput['pemutakhiran']);
                                            if ($legacyListingOutput) $savedOutput['pemutakhiran'] = $savedOutput['listing'];
                                            $outputJenis = old("details.$i.output_jenis", array_keys($savedOutput));
                                            $outputCounts = old("details.$i.output_jumlah", $savedOutput);
                                        @endphp
                                        <div class="pf-output-options" data-output-options>
                                            @foreach($outputOptions as $outputKey => [$outputLabel, $unitLabel])
                                                <div class="pf-output-option" data-output-option>
                                                    <label class="pf-output-check"><input type="checkbox" name="details[{{ $i }}][output_jenis][]" value="{{ $outputKey }}" data-output-check @checked(in_array($outputKey, (array)$outputJenis, true))><span>{{ $outputLabel }}</span></label>
                                                    <div class="pf-field pf-output-count" data-output-count @if(!in_array($outputKey, (array)$outputJenis, true)) hidden @endif>
                                                        <input type="number" class="form-control" min="0" step="1" name="details[{{ $i }}][output_jumlah][{{ $outputKey }}]" value="{{ $outputCounts[$outputKey] ?? '' }}" placeholder="{{ $role === 'PPL' && $outputKey === 'pemutakhiran' ? 'Jumlah ruta yang ditemui' : ($role === 'PPL' ? 'Jumlah responden yang sudah didata' : 'Masukkan jumlah') }}" data-output-number @if(in_array($outputKey, (array)$outputJenis, true)) required @endif>
                                                        <span class="pf-output-unit">{{ $unitLabel }}</span>
                                                    </div>
                                                    @if($role === 'PPL' && $outputKey === 'pemutakhiran')
                                                        <div class="pf-field pf-listing-status" data-listing-status @if(!in_array('pemutakhiran', (array)$outputJenis, true)) hidden @endif>
                                                            <label class="pf-listing-question">Apakah {{ $modeValue === 'blok_sensus' ? 'Blok Sensus' : 'SLS' }} ini sudah selesai pemutakhirannya?</label>
                                                            <div class="pf-radio-options">
                                                                <label class="pf-radio-option"><input type="radio" name="details[{{ $i }}][status_pemutakhiran]" value="Belum" @checked(($savedOutput['status_pemutakhiran'] ?? '') === 'Belum')><span>Belum</span></label>
                                                                <label class="pf-radio-option"><input type="radio" name="details[{{ $i }}][status_pemutakhiran]" value="Sudah" @checked(($savedOutput['status_pemutakhiran'] ?? '') === 'Sudah')><span>Sudah</span></label>
                                                            </div>
                                                        </div>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                        @if($legacyListingOutput)<p class="pf-activity-help text-warning">Nilai Pemutakhiran ini berasal dari data lama dengan satuan SLS/BS. Periksa dan sesuaikan jumlah Rumah Tangga serta pilih status penyelesaian sebelum menyimpan.</p>@endif
                                        <p class="pf-activity-help">@if($role === 'PPL')Pilih Pemutakhiran dan/atau Pendataan, lalu isi jumlah sesuai satuannya.@else Centang jenis output yang dikerjakan dan isi jumlahnya.@endif</p>
                                    </div>
                                </li>
                            </ol>
                        </section>
                    </div>
                </article>
            @endforeach
            </div>

            @unless($fixedAssignedSls)
            <div class="pf-add">
                <button type="button" class="pf-btn-outline" id="pf-add-detail"><i class="bi bi-plus-lg"></i>{{ ($penugasan->kegiatan->jenis_data_wilayah ?? 'sls') === 'sls' ? 'Tambah SLS' : 'Tambah Blok Sensus' }}</button>
            </div>
            @endunless

            <section class="pf-issue">
                <span class="pf-round"><i class="bi bi-exclamation-lg"></i></span>
                <div class="pf-issue-body">
                    <h2 class="pf-h2-title">Permasalahan yang Dihadapi</h2>
                    <p class="pf-hint pf-hint-examples">Contoh Permasalahan :
    1) Responden sulit ditemui
    2) Kendala Signal
    3) Pemahaman konsep definisi
    4) Kendala Aplikasi</p>
                    <textarea class="form-control pf-issue-textarea" rows="4" minlength="150" maxlength="5000" name="permasalahan" placeholder="Tuliskan permasalahan yang dihadapi hari ini (minimal 150 karakter)." data-counter required>{{ $permasalahanValue }}</textarea>
                    <p class="pf-counter" data-counter-for>0 / 150 karakter minimum</p>
                </div>
            </section>

            <section class="pf-issue">
                <span class="pf-round"><i class="bi bi-check-lg"></i></span>
                <div class="pf-issue-body">
                    <h2 class="pf-h2-title">Solusi Penyelesaian Masalah</h2>
                    <p class="pf-hint">Uraikan langkah yang dilakukan untuk mengatasi permasalahan dalam 1 hari</p>
                    <textarea class="form-control pf-issue-textarea" rows="4" minlength="150" maxlength="5000" name="solusi" placeholder="Tuliskan langkah penyelesaian masalah (minimal 150 karakter)." data-counter required>{{ $solusiValue }}</textarea>
                    <p class="pf-counter" data-counter-for>0 / 150 karakter minimum</p>
                </div>
            </section>

            <section class="pf-issue pf-issue-docs">
                <span class="pf-round"><i class="bi bi-camera-fill"></i></span>
                <div class="pf-issue-body">
                    <div class="documentation-section">
                        <div class="documentation-head"><div><span class="eyebrow">DOKUMENTASI</span><h4>Dokumentasi Foto</h4><p>Pilih foto dari galeri atau ambil langsung dari kamera. Foto kamera tetap dilengkapi GPS, timestamp, akurasi, dan watermark otomatis. Maksimal 250 KB per foto.</p></div></div>
                        @php
                            $documentationGroups = [
                                'kepala_desa' => ['title' => 'Dokumentasi bersama Kepala Desa/Lurah', 'minimum' => 1],
                                'ketua_sls' => ['title' => 'Dokumentasi bersama Ketua SLS/RT', 'minimum' => 1],
                                'responden' => ['title' => 'Dokumentasi bersama Responden', 'minimum' => 3],
                            ];
                        @endphp
                        @foreach($documentationGroups as $category => $group)
                            <div class="documentation-subsection" data-documentation-group="{{ $category }}">
                                <div class="documentation-subsection-head">
                                    <div><strong>{{ $group['title'] }}</strong><small>Minimal {{ $group['minimum'] }} foto · boleh ditambah</small></div>
                                </div>
                                <div class="documentation-list">
                                    @foreach($existingPhotos->where('kategori_dokumentasi', $category) as $photo)
                                        <div class="documentation-row documentation-existing" data-existing>
                                            <div class="documentation-file-area">
                                                <span class="documentation-file-name">{{ $photo->nama_file }}</span>
                                                @if($photo->latitude !== null && $photo->longitude !== null)
                                                    <small class="doc-gps-saved">GPS: {{ number_format((float)$photo->latitude, 6, '.', '') }}, {{ number_format((float)$photo->longitude, 6, '.', '') }} · Akurasi {{ $photo->gps_accuracy }} m</small>
                                                    @if($photo->captured_at)<small class="doc-gps-saved">Diambil: {{ $photo->captured_at->copy()->timezone($photo->captured_timezone ?: 'Asia/Jakarta')->format('d-m-Y H:i:s') }} WIB</small>@endif
                                                    <a class="doc-map-link" href="https://www.google.com/maps?q={{ $photo->latitude }},{{ $photo->longitude }}" target="_blank" rel="noopener noreferrer">Lihat Lokasi</a>
                                                @elseif($photo->capture_source === 'gallery')<small class="doc-gps-saved">Foto galeri · tanpa metadata GPS</small>@endif
                                            </div>
                                            <div class="documentation-preview"><img src="{{ route(request()->routeIs('admin.*') ? 'admin.monitoring.preview' : 'petugas.progress.documentation', request()->routeIs('admin.*') ? [$penugasan->kegiatan_id, $photo->id] : [$penugasan, $photo->id]) }}" alt="Dokumentasi tersimpan"></div>
                                            <input type="hidden" name="kategori_dokumentasi[{{ $photo->id }}]" value="{{ $category }}">
                                            <input type="checkbox" hidden name="hapus_dokumentasi[]" value="{{ $photo->id }}" @checked(in_array($photo->id, old('hapus_dokumentasi', [])))>
                                            <button type="button" class="btn btn-small documentation-remove" data-remove-existing>{{ in_array($photo->id, old('hapus_dokumentasi', [])) ? 'Batal hapus' : 'Hapus' }}</button>
                                        </div>
                                    @endforeach
                                    @if($category === 'kepala_desa')
                                        @foreach($existingPhotos->whereNull('kategori_dokumentasi') as $photo)
                                            <div class="documentation-row documentation-existing" data-existing>
                                                <div class="documentation-file-area"><span class="documentation-file-name">{{ $photo->nama_file }}</span><small class="doc-gps-saved">Dokumentasi lama · kategori belum ditentukan</small></div>
                                                <div class="documentation-preview"><img src="{{ route(request()->routeIs('admin.*') ? 'admin.monitoring.preview' : 'petugas.progress.documentation', request()->routeIs('admin.*') ? [$penugasan->kegiatan_id, $photo->id] : [$penugasan, $photo->id]) }}" alt="Dokumentasi tersimpan"></div>
                                                <label class="small">Kelompok dokumentasi</label>
                                                <select class="form-select form-select-sm" name="kategori_dokumentasi[{{ $photo->id }}]" required><option value="">Pilih kelompok</option>@foreach($documentationGroups as $legacyKey => $legacyGroup)<option value="{{ $legacyKey }}" @selected(old('kategori_dokumentasi.'.$photo->id) === $legacyKey)>{{ $legacyGroup['title'] }}</option>@endforeach</select>
                                                <input type="checkbox" hidden name="hapus_dokumentasi[]" value="{{ $photo->id }}" @checked(in_array($photo->id, old('hapus_dokumentasi', [])))>
                                                <button type="button" class="btn btn-small documentation-remove" data-remove-existing>Hapus</button>
                                            </div>
                                        @endforeach
                                    @endif
                                </div>
                                <div class="new-documentation-list" data-new-documentation-list="{{ $category }}"></div>
                                <button type="button" class="btn btn-add-documentation mt-2" data-add-documentation="{{ $category }}">+ Tambah Foto</button>
                            </div>
                        @endforeach
                        <p class="pf-error" data-photo-msg aria-live="polite"></p>
                    </div>
                </div>
            </section>
        </div>

        <div class="pf-actions">
            <button type="button" class="pf-btn-ghost" id="reset-form" aria-label="Reset form"><i class="bi bi-arrow-clockwise"></i><span class="pf-btn-label">Reset Form</span></button>
            <button type="submit" class="pf-btn-primary"><i class="bi bi-send-fill"></i>{{ $progress->exists ? 'Simpan Perubahan' : 'Simpan Progress' }}</button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const form = document.getElementById('progress-form');
    const validationSummary = document.getElementById('progress-validation-summary');
    if (validationSummary && window.matchMedia('(max-width: 640px)').matches) {
        window.setTimeout(() => validationSummary.scrollIntoView({ behavior: 'smooth', block: 'start' }), 120);
    }
    const details = document.getElementById('details');
    if (!form || !details) return;

    // Awalan uraian perjalanan dikunci. Jika pengguna mencoba menghapusnya,
    // perubahan dibatalkan dan isi sebelumnya dipertahankan (tanpa menggandakan awalan).
    const protectJourneyPrefix = field => {
        const prefix = field.dataset.lockedPrefix || '';
        if (!prefix || field.dataset.prefixProtected === '1') return;
        field.dataset.prefixProtected = '1';

        if (!field.value.startsWith(prefix)) field.value = prefix;
        let lastValidValue = field.value;

        const moveCaretAfterPrefix = () => {
            const position = Math.max(prefix.length, field.selectionStart ?? prefix.length);
            field.setSelectionRange(position, position);
        };

        field.addEventListener('focus', () => {
            if ((field.selectionStart ?? 0) < prefix.length) moveCaretAfterPrefix();
        });

        field.addEventListener('beforeinput', event => {
            const start = field.selectionStart ?? 0;
            const end = field.selectionEnd ?? start;
            const inputType = event.inputType || '';
            const isDeletion = inputType.startsWith('delete');
            const backspaceAtPrefixBoundary = inputType === 'deleteContentBackward' && start <= prefix.length;
            const selectionTouchesPrefix = start < prefix.length && end > start;
            const caretInsidePrefix = start < prefix.length;

            if ((isDeletion && (caretInsidePrefix || selectionTouchesPrefix || backspaceAtPrefixBoundary)) ||
                (!isDeletion && start < prefix.length && end > start)) {
                event.preventDefault();
                moveCaretAfterPrefix();
            }
        });

        // Fallback untuk browser/input method yang tidak menghormati beforeinput.
        // Kembalikan nilai terakhir yang valid, bukan menambahkan prefix ke teks parsial.
        field.addEventListener('input', () => {
            if (!field.value.startsWith(prefix)) {
                const caret = field.selectionStart ?? lastValidValue.length;
                field.value = lastValidValue;
                const safeCaret = Math.max(prefix.length, Math.min(caret, lastValidValue.length));
                field.setSelectionRange(safeCaret, safeCaret);
                return;
            }
            lastValidValue = field.value;
        });

        field.addEventListener('click', () => {
            if ((field.selectionStart ?? 0) < prefix.length) moveCaretAfterPrefix();
        });
    };
    details.querySelectorAll('textarea[data-locked-prefix]').forEach(protectJourneyPrefix);

    const MAX_PHOTOS = 10;
    const REGION_MODE = @json($penugasan->kegiatan->jenis_data_wilayah ?? 'sls');
    const MAX_BYTES = 250 * 1024;
    const villageUrl = @json(route(request()->routeIs('admin.*') ? 'admin.progress.wilayah.desa' : 'petugas.progress.wilayah.desa', $penugasan)) + @json($scopeId && !request()->routeIs('admin.*') ? '?scope_id='.$scopeId : '');
    const blockUrl = @json(route(request()->routeIs('admin.*') ? 'admin.progress.wilayah.blok-sensus' : 'petugas.progress.wilayah.blok-sensus', $penugasan));
    const slsUrlBase = @json(url((request()->routeIs('admin.*') ? '/admin' : '/petugas') . '/penugasan/' . $penugasan->id . '/wilayah/desa')) + @json($scopeId && !request()->routeIs('admin.*') ? '?scope_id='.$scopeId : '');
    const slsCache = new Map();
    let villagesPromise = null;
    let nextIndex = Math.max(-1, ...[...details.querySelectorAll('[data-row]')].map(row => Number(row.dataset.index))) + 1;

    const f = (row, name) => row.querySelector(`[data-f="${name}"]`);
    const rowsOf = () => [...details.querySelectorAll('[data-row]')];
    const norm = value => String(value ?? '').toUpperCase().replace(/[^A-Z0-9]/g, '');
    const fetchJson = async url => {
        const response = await fetch(url, { headers: { 'Accept': 'application/json' } });
        if (!response.ok) throw new Error('Data wilayah tidak dapat dimuat. Silakan muat ulang halaman.');
        return response.json();
    };

    /* ---------- daftar desa/kelurahan gabungan (SLS + Blok Sensus) ---------- */
    const loadVillages = () => villagesPromise ||= Promise.all([
        fetchJson(villageUrl),
        fetchJson(blockUrl).catch(() => ({ villages: [] })),
    ]).then(([slsVillages, blockData]) => {
        const map = new Map();
        (Array.isArray(slsVillages) ? slsVillages : []).forEach(v => {
            map.set(String(v.id), { key: String(v.id), id: v.id, name: v.nama_wilayah, sourceName: v.nama_wilayah, type: v.jenis_wilayah || 'desa', hasSls: true, blocks: [] });
        });
        (blockData.villages || []).forEach(v => {
            const key = v.id ? String(v.id) : 'n:' + norm(v.nama_wilayah);
            const current = map.get(key);
            if (current) {
                current.blocks = v.blok_sensus || [];
                current.sourceName = v.nama_wilayah;
            } else {
                map.set(key, { key, id: v.id || null, name: v.nama_wilayah, sourceName: v.nama_wilayah, type: v.jenis_wilayah || 'desa', hasSls: false, blocks: v.blok_sensus || [] });
            }
        });
        return [...map.values()].sort((a, b) => a.type.localeCompare(b.type) || a.name.localeCompare(b.name));
    });
    const loadSls = async villageId => {
        const key = String(villageId);
        if (!slsCache.has(key)) {
            slsCache.set(key, fetchJson(`${slsUrlBase.split('?')[0]}/${encodeURIComponent(key)}/sls${slsUrlBase.includes('?') ? '?' + slsUrlBase.split('?')[1] : ''}`).catch(error => { slsCache.delete(key); throw error; }));
        }
        return slsCache.get(key);
    };

    const option = (value, label, selected) => {
        const el = document.createElement('option');
        el.value = String(value);
        el.textContent = label;
        if (selected) el.selected = true;
        return el;
    };
    const setVillageOptions = (select, list, selectedKey) => {
        select.innerHTML = '';
        select.appendChild(option('', 'Pilih Desa/Kelurahan', false));
        list.forEach(v => select.appendChild(option(v.key, v.name, String(v.key) === String(selectedKey))));
    };
    const setAreaOptions = (select, slsRows, blocks, selectedValue) => {
        select.innerHTML = '';
        const isSls = REGION_MODE === 'sls';
        select.appendChild(option('', isSls ? 'Pilih SLS' : 'Pilih Blok Sensus', false));
        const items = isSls ? slsRows.map(item => ['sls:' + item.id, item.nmsls]) : blocks.map(code => ['blok:' + code, code]);
        items.forEach(([value, label]) => select.appendChild(option(value, label, value === selectedValue)));
    };

    /* ---------- judul kartu: "SLS 001 • <SLS / Blok Sensus terpilih>" ---------- */
    function refreshTitle(row) {
        const sub = row.querySelector('[data-subtitle]');
        if (!sub) return;
        const isBlock = f(row, 'mode').value === 'blok_sensus';
        const code = isBlock ? f(row, 'blockval').value : f(row, 'slslabel').value;
        sub.textContent = code ? (isBlock ? `Blok Sensus ${code}` : code) : '';
        sub.hidden = !sub.textContent;
    }
    function regionError(row, message) {
        const el = row.querySelector('[data-region-error]');
        if (!el) return;
        el.textContent = message;
        el.hidden = !message;
    }

    /* ---------- wilayah kerja ---------- */
    async function initRegion(row) {
        const village = f(row, 'village'), area = f(row, 'area'), subSelect = f(row, 'sub-select');
        const hMode = f(row, 'mode'), hType = f(row, 'vtype'), hVid = f(row, 'vid'), hVname = f(row, 'vlabel');
        const hSls = f(row, 'slsid'), hSub = f(row, 'sub'), hBlock = f(row, 'blockval'), hLabel = f(row, 'slslabel');
        const initial = {
            villageKey: village.dataset.selectedId || (village.dataset.selectedName ? 'n:' + norm(village.dataset.selectedName) : ''),
            area: REGION_MODE === 'blok_sensus' ? (hBlock.value ? 'blok:' + hBlock.value : '') : (hSls.value ? 'sls:' + hSls.value : ''),
            sls: hSls.value,
            sub: hSub.value,
            keep: true,
        };
        let list = [];
        let slsRows = [];
        let subRows = [];

        const clearHidden = () => {
            hMode.value = REGION_MODE; hSls.value = ''; hSub.value = ''; hBlock.value = ''; hLabel.value = '';
            refreshTitle(row);
        };
        function applyArea() {
            const current = list.find(item => item.key === village.value);
            const value = area.value || '';
            if (!current || !value) { clearHidden(); return; }
            if (REGION_MODE === 'blok_sensus' && value.startsWith('blok:')) {
                const code = value.slice(5);
                hMode.value = 'blok_sensus';
                hVname.value = current.sourceName;
                hBlock.value = code;
                hSls.value = '';
                hSub.value = '';
                hLabel.value = code;
            } else {
                const id = value.slice(4);
                const sls = slsRows.find(item => String(item.id) === String(id));
                hMode.value = 'sls';
                hVname.value = current.name;
                hBlock.value = '';
                hSls.value = id;
                hSub.value = initial.keep && String(id) === String(initial.sls) ? initial.sub : '';
                hLabel.value = sls ? sls.nmsls : '';
                if (subSelect) {
                    const selectedSub = initial.keep && String(id) === String(initial.sls) ? initial.sub : '';
                    const subs = subRows;
                    subSelect.innerHTML = '';
                    const available = subs.filter(item => String(item.sls_id) === String(id));
                    subSelect.required = available.length > 0;
                    subSelect.appendChild(option('', available.length ? 'Pilih Sub-SLS' : 'Tidak ada Sub-SLS', false));
                    available.forEach(item => subSelect.appendChild(option(item.id, item.nmsubsls, String(item.id) === String(selectedSub))));
                    const validSelected = available.some(item => String(item.id) === String(selectedSub)) ? selectedSub : '';
                    subSelect.value = validSelected;
                    hSub.value = validSelected;
                }
            }
            refreshTitle(row);
        }
        async function loadArea() {
            const current = list.find(item => item.key === village.value);
            regionError(row, '');
            if (!current) {
                hVid.value = ''; hVname.value = '';
                slsRows = [];
                subRows = [];
                if (subSelect) { subSelect.required = false; subSelect.innerHTML = ''; subSelect.appendChild(option('', 'Tidak ada Sub-SLS', false)); }
                setAreaOptions(area, [], [], '');
                clearHidden();
                return;
            }
            hVid.value = current.id || '';
            hVname.value = current.name;
            hType.value = current.type || 'desa';
            slsRows = [];
            if (REGION_MODE === 'sls' && current.hasSls && current.id) {
                const data = await loadSls(current.id);
                slsRows = data.sls || [];
                subRows = data.sub_sls || [];
            }
            setAreaOptions(area, slsRows, current.blocks || [], initial.keep ? initial.area : '');
            applyArea();
        }

        village.addEventListener('change', () => {
            initial.keep = false;
            loadArea().catch(error => regionError(row, error.message));
        });
        area.addEventListener('change', () => { initial.keep = initial.keep && area.value === initial.area; applyArea(); });
        subSelect?.addEventListener('change', () => { hSub.value = subSelect.value; });

        try {
            list = await loadVillages();
            list = list.filter(item => REGION_MODE === 'sls' ? item.hasSls : item.blocks.length > 0);
            setVillageOptions(village, list, initial.villageKey);
            await loadArea();
        } catch (error) {
            regionError(row, error.message);
        }
        refreshTitle(row);
    }

    /* ---------- validasi rentang waktu: tidak boleh saling bertabrakan dalam satu detail wilayah ---------- */
    function bindTimes(row) {
        const collectIntervals = () => {
            const intervals = [];
            const add = (container, selectorStart, selectorEnd, label) => {
                const start = container.querySelector(selectorStart);
                const end = container.querySelector(selectorEnd);
                if (!start || !end) return;
                intervals.push({ start, end, label, warning: container.querySelector('[data-time-warning]') || null });
            };
            add(row, '[data-t="perjalanan-start"]', '[data-t="perjalanan-end"]', 'Perjalanan');
            row.querySelectorAll('[data-koordinasi-item]').forEach((item, index) =>
                add(item, '[data-t="koordinasi-start"]', '[data-t="koordinasi-end"]', `Koordinasi ${index + 1}`));
            row.querySelectorAll('[data-kegiatan-item]').forEach((item, index) =>
                add(item, '[data-t="kegiatan-start"]', '[data-t="kegiatan-end"]', `Kegiatan ${index + 1}`));
            return intervals;
        };

        const intervals = collectIntervals();
        intervals.forEach(interval => {
            interval.start.dataset.timeBound = '1';
            interval.end.dataset.timeBound = '1';
            if (!interval.start.dataset.overlapBound) {
                interval.start.dataset.overlapBound = interval.end.dataset.overlapBound = '1';
                interval.start.addEventListener('input', validate);
                interval.end.addEventListener('input', validate);
                interval.start.addEventListener('change', validate);
                interval.end.addEventListener('change', validate);
            }
        });

        function validate() {
            const current = collectIntervals();
            const active = current.filter(item => item.start.value && item.end.value && item.end.value > item.start.value);
            const messages = new Map();
            current.forEach(item => {
                item.start.setCustomValidity('');
                item.end.setCustomValidity('');
                if (item.warning) { item.warning.textContent = ''; item.warning.hidden = true; }
                if (item.start.value && item.end.value && item.end.value < item.start.value) {
                    const message = `Jam selesai ${item.label} tidak boleh lebih awal daripada jam mulai.`;
                    item.start.setCustomValidity(message); item.end.setCustomValidity(message);
                    messages.set(item, message);
                } else if (item.start.value && item.end.value && item.start.value < '13:00' && item.end.value > '12:00') {
                    const message = `${item.label} tidak boleh berlangsung pada waktu istirahat pukul 12.00–13.00.`;
                    item.start.setCustomValidity(message); item.end.setCustomValidity(message);
                    messages.set(item, message);
                }
            });

            for (let i = 0; i < active.length; i++) {
                for (let j = i + 1; j < active.length; j++) {
                    const a = active[i], b = active[j];
                    if (a.start.value < b.end.value && a.end.value > b.start.value) {
                        const messageA = `Waktu ${a.label} bertabrakan dengan ${b.label} (${b.start.value}–${b.end.value}). Pilih jam yang berbeda.`;
                        const messageB = `Waktu ${b.label} bertabrakan dengan ${a.label} (${a.start.value}–${a.end.value}). Pilih jam yang berbeda.`;
                        a.start.setCustomValidity(messageA); a.end.setCustomValidity(messageA);
                        b.start.setCustomValidity(messageB); b.end.setCustomValidity(messageB);
                        messages.set(a, messageA); messages.set(b, messageB);
                    }
                }
            }
            messages.forEach((message, item) => {
                if (item.warning) { item.warning.textContent = message; item.warning.hidden = false; }
            });
        }

        validate();
    }

    /* ---------- item jenis kegiatan yang dapat ditambah ---------- */
    function bindActivityItems(card) {
        const list = card.querySelector('[data-kegiatan-items]');
        if (!list || list.dataset.bound) return;
        list.dataset.bound = '1';
        const sync = () => {
            // Selalu bangun ulang indeks name dari indeks item aktual di DOM.
            // Ini mencegah dua item terkirim dengan key kegiatan_items[0] yang sama.
            const items = [...list.querySelectorAll(':scope > [data-kegiatan-item]')];
            items.forEach((item, idx) => {
                item.dataset.itemIndex = String(idx);
                const number = item.querySelector('[data-kegiatan-number]');
                if (number) number.textContent = `Kegiatan ${idx + 1}`;
                const remove = item.querySelector('[data-remove-kegiatan]');
                if (remove) remove.hidden = items.length === 1;
                item.querySelectorAll('[name]').forEach(el => {
                    const match = el.name.match(/^details\[(\d+)\]\[kegiatan_items\]\[\d+\](.*)$/);
                    if (match) el.name = `details[${match[1]}][kegiatan_items][${idx}]${match[2]}`;
                });
            });
        };
        // Sinkronkan sekali lagi tepat sebelum browser mengirim form.
        const form = list.closest('form');
        if (form && !form.dataset.activityItemsSubmitBound) {
            form.dataset.activityItemsSubmitBound = '1';
            form.addEventListener('submit', () => {
                form.querySelectorAll('[data-kegiatan-items]').forEach(container => {
                    const rows = [...container.querySelectorAll(':scope > [data-kegiatan-item]')];
                    rows.forEach((item, idx) => {
                        item.dataset.itemIndex = String(idx);
                        item.querySelectorAll('[name]').forEach(el => {
                            const match = el.name.match(/^details\[(\d+)\]\[kegiatan_items\]\[\d+\](.*)$/);
                            if (match) el.name = `details[${match[1]}][kegiatan_items][${idx}]${match[2]}`;
                        });
                    });
                });
            });
        }
        const syncDescriptions = item => {
            item.querySelectorAll('[data-activity-type]').forEach(check => {
                const panel = item.querySelector(`[data-activity-description="${check.value}"]`);
                if (panel) {
                    panel.hidden = !check.checked;
                    const textarea = panel.querySelector('textarea');
                    if (textarea) {
                        const prefix = textarea.dataset.prefix || '';
                        textarea.required = check.checked;
                        textarea.disabled = !check.checked;
                        if (check.checked) {
                            if (!textarea.value.trim()) textarea.value = prefix + ' ';
                            else if (!textarea.value.startsWith(prefix)) textarea.value = prefix + ' ' + textarea.value.trim();
                            textarea.dataset.lockedPrefix = prefix + ' ';
                            protectJourneyPrefix(textarea);
                        } else {
                            textarea.value = '';
                        }
                    }
                }
            });
        };
        list.querySelectorAll('[data-kegiatan-item]').forEach(item => syncDescriptions(item));
        list.addEventListener('change', e => {
            const check = e.target.closest('[data-activity-type]');
            if (check) syncDescriptions(check.closest('[data-kegiatan-item]'));
        });
        list.addEventListener('click', e => {
            const btn = e.target.closest('[data-remove-kegiatan]'); if (!btn) return;
            if (list.children.length <= 1) return;
            btn.closest('[data-kegiatan-item]').remove(); sync();
        });
        card.querySelector('[data-add-kegiatan]')?.addEventListener('click', () => {
            const clone = list.querySelector('[data-kegiatan-item]').cloneNode(true);
            clone.querySelectorAll('input,textarea').forEach(el => {
                if (el.type === 'checkbox' || el.type === 'radio') { el.checked = false; return; }
                if (el.tagName === 'TEXTAREA') { delete el.dataset.prefixProtected; delete el.dataset.lockedPrefix; }
                el.value = '';
                el.setCustomValidity('');
                if (el.dataset) { delete el.dataset.timeBound; delete el.dataset.overlapBound; }
            });
            clone.querySelector('[data-remove-kegiatan]').hidden = false;
            clone.querySelectorAll('[data-activity-description]').forEach(panel => panel.hidden = true);
            list.appendChild(clone); sync(); syncDescriptions(clone); bindTimes(card);
            clone.scrollIntoView({behavior:'smooth',block:'center'});
        });
        sync();
    }
    function bindCoordinationItems(card) {
        const list = card.querySelector('[data-koordinasi-items]');
        if (!list || list.dataset.bound) return;
        list.dataset.bound = '1';
        const sync = () => {
            const items = [...list.querySelectorAll(':scope > [data-koordinasi-item]')];
            items.forEach((item, idx) => {
                item.querySelector('[data-koordinasi-number]').textContent = `Koordinasi ${idx + 1}`;
                item.querySelector('[data-remove-koordinasi]').hidden = items.length === 1;
                item.querySelectorAll('[name]').forEach(el => {
                    const match = el.name.match(/^details\[(\d+)\]\[koordinasi_items\]\[\d+\](.*)$/);
                    if (match) el.name = `details[${match[1]}][koordinasi_items][${idx}]${match[2]}`;
                });
            });
        };
        const syncCoordination = item => {
            item.querySelectorAll('[data-coordination-type]').forEach(check => {
                const panel = item.querySelector(`[data-coordination-description="${check.value}"]`);
                if (panel) {
                    panel.hidden = !check.checked;
                    const textarea = panel.querySelector('textarea');
                    if (textarea) { textarea.disabled = !check.checked; if (!check.checked) textarea.value = ''; }
                }
            });
        };
        list.querySelectorAll('[data-koordinasi-item]').forEach(syncCoordination);
        list.addEventListener('change', e => {
            const check = e.target.closest('[data-coordination-type]');
            if (check) syncCoordination(check.closest('[data-koordinasi-item]'));
        });
        list.addEventListener('click', e => {
            const remove = e.target.closest('[data-remove-koordinasi]');
            if (!remove || list.children.length <= 1) return;
            remove.closest('[data-koordinasi-item]').remove(); sync();
        });
        card.querySelector('[data-add-koordinasi]')?.addEventListener('click', () => {
            const clone = list.querySelector('[data-koordinasi-item]').cloneNode(true);
            clone.querySelectorAll('input,textarea').forEach(el => { if (el.type === 'checkbox' || el.type === 'radio') { el.checked = false; return; } if (el.tagName === 'TEXTAREA') { delete el.dataset.prefixProtected; delete el.dataset.lockedPrefix; } el.value = ''; el.setCustomValidity(''); if (el.dataset) { delete el.dataset.timeBound; delete el.dataset.overlapBound; } });
            clone.querySelector('[data-remove-koordinasi]').hidden = false;
            clone.querySelectorAll('[data-coordination-type]').forEach(check => check.checked = false);
            clone.querySelectorAll('[data-coordination-description]').forEach(panel => panel.hidden = true);
            list.appendChild(clone); sync(); syncCoordination(clone); bindTimes(card);
            clone.scrollIntoView({behavior:'smooth',block:'center'});
        });
        sync();
    }

    function bindOutputOptions(card) {
        const wrap = card.querySelector('[data-output-options]'); if (!wrap || wrap.dataset.bound) return;
        wrap.dataset.bound = '1';
        const sync = () => {
            const checks = [...wrap.querySelectorAll('[data-output-check]')];
            const any = checks.some(item => item.checked);
            checks.forEach((item, index) => {
                item.required = !any && index === 0;
                const box = item.closest('[data-output-option]').querySelector('[data-output-count]');
                const input = box.querySelector('[data-output-number]');
                box.hidden = !item.checked; input.required = item.checked;
                if (!item.checked) input.value = '';
                const status = item.closest('[data-output-option]').querySelector('[data-listing-status]');
                if (status) { status.hidden = !item.checked; status.querySelectorAll('input[type=radio]').forEach(radio => { radio.required = item.checked; if (!item.checked) radio.checked = false; }); }
            });
        };
        wrap.addEventListener('change', e => { if (e.target.closest('[data-output-check]')) sync(); });
        sync();
    }

    /* ---------- dokumentasi foto: galeri atau kamera + GPS + watermark ---------- */
    const docLists = [...form.querySelectorAll('[data-new-documentation-list]')];
    const docAddButtons = [...form.querySelectorAll('[data-add-documentation]')];
    const photoMessage = form.querySelector('[data-photo-msg]');
    const MAX_GPS_ACCURACY = @json((float) config('sipacak.gps_max_accuracy', 50));
    const OFFICER_NAME = @json($penugasan->petugas->nama_lengkap ?? auth()->user()->name);
    const ACTIVITY_NAME = @json($penugasan->kegiatan->nama_kegiatan);
    let documentationIndex = 0;

    const showPhotoMessage = (message, type = 'error') => {
        photoMessage.textContent = message;
        photoMessage.classList.toggle('doc-photo-warning', type === 'warning');
    };
    const getPosition = () => new Promise((resolve, reject) => {
        if (!('geolocation' in navigator)) {
            reject(new Error('unavailable'));
            return;
        }
        navigator.geolocation.getCurrentPosition(resolve, reject, {
            enableHighAccuracy: true, timeout: 15000, maximumAge: 0
        });
    });
    const formatWib = date => new Intl.DateTimeFormat('id-ID', {
        timeZone: 'Asia/Jakarta', day: '2-digit', month: 'long', year: 'numeric'
    }).format(date);
    const formatClockWib = date => {
        const parts = new Intl.DateTimeFormat('en-GB', {
            timeZone: 'Asia/Jakarta', hour: '2-digit', minute: '2-digit', second: '2-digit',
            hourCycle: 'h23'
        }).formatToParts(date);
        const values = Object.fromEntries(parts.map(part => [part.type, part.value]));
        return `${values.hour}:${values.minute}:${values.second}`;
    };
    const gpsErrorMessage = error => {
        if (error?.code === 1) return 'Izin lokasi belum diberikan. Aktifkan akses lokasi pada browser untuk mengambil dokumentasi dengan GPS.';
        if (error?.code === 3) return 'Pengambilan lokasi melebihi batas waktu. Silakan coba kembali.';
        if (error?.code === 2 || error?.message === 'unavailable') return 'Lokasi GPS tidak tersedia. Pastikan GPS perangkat aktif dan coba kembali.';
        return 'Lokasi GPS tidak dapat diambil. Periksa izin lokasi perangkat dan coba kembali.';
    };
    const wrapText = (ctx, text, maxWidth) => {
        const words = String(text).split(/\s+/);
        const lines = [];
        let line = '';
        words.forEach(word => {
            const candidate = line ? `${line} ${word}` : word;
            if (line && ctx.measureText(candidate).width > maxWidth) {
                lines.push(line);
                line = word;
            } else line = candidate;
        });
        if (line) lines.push(line);
        return lines;
    };

    /* --- format teks watermark ------------------------------------------------ */
    const toDms = (value, positive, negative) => {
        const abs = Math.abs(value);
        const deg = Math.floor(abs);
        const minFloat = (abs - deg) * 60;
        const min = Math.floor(minFloat);
        const sec = ((minFloat - min) * 60).toFixed(3).replace('.', ',');
        return `${deg}°${min}'${sec}"${value >= 0 ? positive : negative}`;
    };
    const compass = degrees => {
        if (!Number.isFinite(degrees)) return '';
        const names = ['U', 'TL', 'T', 'TG', 'S', 'BD', 'B', 'BL'];
        return `${Math.round(degrees)}° ${names[Math.round(degrees / 45) % 8]}`;
    };
    const formatStamp = date => {
        const parts = Object.fromEntries(new Intl.DateTimeFormat('id-ID', {
            timeZone: 'Asia/Jakarta', day: '2-digit', month: 'short', year: 'numeric',
            hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23'
        }).formatToParts(date).map(part => [part.type, part.value]));
        return `${parts.day} ${parts.month.replace('.', '')} ${parts.year} ${parts.hour}.${parts.minute}.${parts.second} WIB`;
    };
    const cleanArea = (value, prefixes) => {
        if (!value) return null;
        let text = String(value).trim();
        prefixes.forEach(prefix => { text = text.replace(new RegExp(`^${prefix}\\s+`, 'i'), ''); });
        return text || null;
    };

    /* --- alamat (Desa, Kecamatan, Kabupaten, Provinsi) lewat reverse geocoding -- */
    const fetchExternalJson = async (url, ms = 7000) => {
        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), ms);
        try {
            const response = await fetch(url, { signal: controller.signal, headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error('http');
            return await response.json();
        } finally { clearTimeout(timer); }
    };
    const normalizeAddress = raw => ({
        desa: cleanArea(raw.desa, ['Desa', 'Kelurahan', 'Kel\\.?']),
        kecamatan: cleanArea(raw.kecamatan, ['Kecamatan', 'Kec\\.?']),
        kabupaten: cleanArea(raw.kabupaten, ['Kabupaten', 'Kab\\.?']),
        provinsi: cleanArea(raw.provinsi, ['Provinsi', 'Prov\\.?'])
    });
    async function reverseGeocode(lat, lng) {
        try {
            const data = await fetchExternalJson(`https://nominatim.openstreetmap.org/reverse?format=jsonv2&addressdetails=1&zoom=18&accept-language=id&lat=${lat}&lon=${lng}`);
            const a = data.address || {};
            const desa = a.village || a.hamlet || a.neighbourhood || a.quarter || a.suburb || null;
            const kecamatan = a.municipality || a.city_district || a.district || a.town
                || (a.suburb && a.suburb !== desa ? a.suburb : null);
            const result = normalizeAddress({
                desa, kecamatan: kecamatan !== desa ? kecamatan : null,
                kabupaten: a.county || a.regency || a.city || a.state_district,
                provinsi: a.state
            });
            if (result.kabupaten || result.provinsi || result.desa) return result;
        } catch (e) { /* lanjut ke penyedia cadangan */ }
        try {
            const data = await fetchExternalJson(`https://api.bigdatacloud.net/data/reverse-geocode-client?latitude=${lat}&longitude=${lng}&localityLanguage=id`);
            const byLevel = {};
            (data.localityInfo?.administrative || []).forEach(item => { byLevel[item.adminLevel] = item.name; });
            const result = normalizeAddress({
                desa: byLevel[7] || data.locality, kecamatan: byLevel[6],
                kabupaten: byLevel[5] || data.city, provinsi: byLevel[4] || data.principalSubdivision
            });
            if (result.kabupaten || result.provinsi || result.desa) return result;
        } catch (e) { /* alamat tidak tersedia */ }
        return normalizeAddress({});
    }

    /* --- peta mini bergambar pin (tile OpenStreetMap) ---------------------------- */
    const TILE_ZOOM = 17;
    const loadTile = (x, y) => new Promise(resolve => {
        const tile = new Image();
        tile.crossOrigin = 'anonymous';
        const timer = setTimeout(() => resolve(null), 7000);
        tile.onload = () => { clearTimeout(timer); resolve(tile); };
        tile.onerror = () => { clearTimeout(timer); resolve(null); };
        tile.src = `https://tile.openstreetmap.org/${TILE_ZOOM}/${x}/${y}.png`;
    });
    async function buildMapCanvas(lat, lng) {
        const size = 512; // tampilan peta ±2 tile, titik tepat di tengah
        const n = 2 ** TILE_ZOOM;
        const latRad = lat * Math.PI / 180;
        const worldX = (lng + 180) / 360 * n;
        const worldY = (1 - Math.log(Math.tan(latRad) + 1 / Math.cos(latRad)) / Math.PI) / 2 * n;
        const originX = worldX * 256 - size / 2;
        const originY = worldY * 256 - size / 2;
        const canvas = document.createElement('canvas');
        canvas.width = canvas.height = size;
        const ctx = canvas.getContext('2d');
        ctx.fillStyle = '#e9e5dc';
        ctx.fillRect(0, 0, size, size);
        const jobs = [];
        for (let tx = Math.floor(originX / 256); tx <= Math.floor((originX + size) / 256); tx++) {
            for (let ty = Math.floor(originY / 256); ty <= Math.floor((originY + size) / 256); ty++) {
                if (ty < 0 || ty >= n) continue;
                const wrappedX = ((tx % n) + n) % n;
                jobs.push(loadTile(wrappedX, ty).then(tile => ({ tile, dx: tx * 256 - originX, dy: ty * 256 - originY })));
            }
        }
        const tiles = await Promise.all(jobs);
        let loaded = 0;
        tiles.forEach(({ tile, dx, dy }) => { if (tile) { ctx.drawImage(tile, dx, dy, 256, 256); loaded++; } });
        if (!loaded) { // offline: kotak abu dengan garis bantu agar pin tetap terbaca
            ctx.strokeStyle = 'rgba(0,0,0,.08)';
            ctx.lineWidth = 2;
            for (let i = 0; i <= size; i += 64) {
                ctx.beginPath(); ctx.moveTo(i, 0); ctx.lineTo(i, size); ctx.stroke();
                ctx.beginPath(); ctx.moveTo(0, i); ctx.lineTo(size, i); ctx.stroke();
            }
        }
        return { canvas, hasTiles: loaded > 0 };
    }
    function drawPin(ctx, x, y, h) {
        const r = h * 0.3;
        const cy = y - h + r;
        ctx.save();
        ctx.shadowColor = 'rgba(0,0,0,.45)'; ctx.shadowBlur = h * 0.16; ctx.shadowOffsetY = h * 0.05;
        ctx.beginPath();
        ctx.moveTo(x, y);
        ctx.bezierCurveTo(x - r * 1.5, cy + r * 0.9, x - r, cy - r * 0.2, x - r, cy);
        ctx.arc(x, cy, r, Math.PI, 0);
        ctx.bezierCurveTo(x + r, cy - r * 0.2, x + r * 1.5, cy + r * 0.9, x, y);
        ctx.closePath();
        ctx.fillStyle = '#e53935'; ctx.fill();
        ctx.shadowColor = 'transparent';
        ctx.lineWidth = Math.max(1, h * 0.05); ctx.strokeStyle = '#a82320'; ctx.stroke();
        ctx.beginPath(); ctx.arc(x, cy, r * 0.42, 0, Math.PI * 2);
        ctx.fillStyle = '#7f1513'; ctx.fill();
        ctx.restore();
    }

    /* --- gambar watermark ke foto -------------------------------------------- */
    function paintWatermark(img, maxSide, meta) {
        const scale = Math.min(1, maxSide / Math.max(img.naturalWidth, img.naturalHeight));
        const canvas = document.createElement('canvas');
        canvas.width = Math.max(1, Math.round(img.naturalWidth * scale));
        canvas.height = Math.max(1, Math.round(img.naturalHeight * scale));
        const ctx = canvas.getContext('2d', { alpha: false });
        ctx.drawImage(img, 0, 0, canvas.width, canvas.height);

        const shortSide = Math.min(canvas.width, canvas.height);
        const fontSize = Math.max(12, Math.round(shortSide * 0.027));
        const lineHeight = Math.round(fontSize * 1.25);
        const pad = Math.max(10, Math.round(fontSize * 0.75));
        const mapSize = Math.round(Math.min(canvas.width * 0.3, shortSide * 0.3));
        const textMaxWidth = canvas.width - mapSize - pad * 3;

        const address = meta.address;
        const rows = [
            { text: meta.stamp, bold: true },
            { text: `${meta.dms_lat} ${meta.dms_lng}  ±${meta.accuracy_label}m` },
            { text: `Lat ${meta.latitude}  Long ${meta.longitude}` }
        ];
        if (meta.heading_label) rows.push({ text: meta.heading_label });
        if (address.desa) rows.push({ text: address.desa, bold: true });
        if (address.kecamatan) rows.push({ text: `Kecamatan ${address.kecamatan}` });
        if (address.kabupaten) rows.push({ text: /^kota\s/i.test(address.kabupaten) ? address.kabupaten : `Kabupaten ${address.kabupaten}` });
        if (address.provinsi) rows.push({ text: address.provinsi });
        if (!address.desa && !address.kecamatan && !address.kabupaten && !address.provinsi) rows.push({ text: 'Alamat tidak tersedia (tanpa sinyal)' });
        rows.push({ text: `Altitude:${meta.altitude_label}msnm` });
        rows.push({ text: `Speed:${meta.speed_label}km/h` });
        rows.push({ text: ACTIVITY_NAME });
        rows.push({ text: `#${OFFICER_NAME}`, bold: true });

        const lines = [];
        rows.forEach(row => {
            ctx.font = `${row.bold ? 700 : 500} ${fontSize}px Arial, sans-serif`;
            wrapText(ctx, row.text, textMaxWidth).forEach(part => lines.push({ text: part, bold: row.bold }));
        });
        const blockHeight = lines.length * lineHeight;
        const scrimHeight = Math.min(canvas.height, Math.max(blockHeight, mapSize) + pad * 3);

        const scrim = ctx.createLinearGradient(0, canvas.height - scrimHeight, 0, canvas.height);
        scrim.addColorStop(0, 'rgba(0,0,0,0)');
        scrim.addColorStop(0.45, 'rgba(0,0,0,.42)');
        scrim.addColorStop(1, 'rgba(0,0,0,.72)');
        ctx.fillStyle = scrim;
        ctx.fillRect(0, canvas.height - scrimHeight, canvas.width, scrimHeight);

        // teks rata kanan, bawah
        ctx.textAlign = 'right';
        ctx.textBaseline = 'alphabetic';
        ctx.shadowColor = 'rgba(0,0,0,.9)'; ctx.shadowBlur = Math.max(2, fontSize * 0.18); ctx.shadowOffsetY = 1;
        let y = canvas.height - pad - blockHeight + fontSize;
        lines.forEach(line => {
            ctx.font = `${line.bold ? 700 : 500} ${fontSize}px Arial, sans-serif`;
            ctx.fillStyle = '#FFEB3B';
            ctx.lineWidth = Math.max(1.5, fontSize * 0.10);
            ctx.strokeStyle = 'rgba(0,0,0,.92)';
            ctx.strokeText(line.text, canvas.width - pad, y);
            ctx.fillText(line.text, canvas.width - pad, y);
            y += lineHeight;
        });
        ctx.shadowColor = 'transparent'; ctx.textAlign = 'left';

        // peta mini kiri bawah + pin
        const mapX = pad;
        const mapY = canvas.height - pad - mapSize;
        ctx.save();
        ctx.beginPath();
        if (ctx.roundRect) ctx.roundRect(mapX, mapY, mapSize, mapSize, Math.round(mapSize * 0.06));
        else ctx.rect(mapX, mapY, mapSize, mapSize);
        ctx.clip();
        ctx.drawImage(meta.map.canvas, 0, 0, meta.map.canvas.width, meta.map.canvas.height, mapX, mapY, mapSize, mapSize);
        drawPin(ctx, mapX + mapSize / 2, mapY + mapSize / 2 + mapSize * 0.02, mapSize * 0.3);
        const credit = `© OpenStreetMap`;
        const creditSize = Math.max(8, Math.round(mapSize * 0.065));
        ctx.font = `500 ${creditSize}px Arial, sans-serif`;
        const creditWidth = ctx.measureText(credit).width + creditSize;
        ctx.fillStyle = 'rgba(255,255,255,.82)';
        ctx.fillRect(mapX + mapSize - creditWidth, mapY + mapSize - creditSize * 1.5, creditWidth, creditSize * 1.5);
        ctx.fillStyle = '#333';
        ctx.fillText(credit, mapX + mapSize - creditWidth + creditSize / 2, mapY + mapSize - creditSize * 0.45);
        ctx.restore();
        ctx.lineWidth = Math.max(2, mapSize * 0.018);
        ctx.strokeStyle = '#ffffff';
        ctx.beginPath();
        if (ctx.roundRect) ctx.roundRect(mapX, mapY, mapSize, mapSize, Math.round(mapSize * 0.06));
        else ctx.rect(mapX, mapY, mapSize, mapSize);
        ctx.stroke();
        return canvas;
    }
    async function makeWatermarkedImage(file, meta) {
        const imageUrl = URL.createObjectURL(file);
        try {
            const img = new Image();
            img.src = imageUrl;
            await new Promise((resolve, reject) => { img.onload = resolve; img.onerror = reject; });
            // Coba resolusi turun bertahap sampai ukuran file <= batas.
            for (const maxSide of [1920, 1600, 1280, 1024, 800]) {
                const canvas = paintWatermark(img, maxSide, meta);
                for (const quality of [0.86, 0.78, 0.70, 0.62, 0.54, 0.46]) {
                    const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', quality));
                    if (!blob) throw new Error('canvas');
                    if (blob.size <= MAX_BYTES) {
                        return new File([blob], `sipacak-${Date.now()}.jpg`, { type: 'image/jpeg', lastModified: Date.now() });
                    }
                }
            }
            throw new Error('size');
        } finally {
            URL.revokeObjectURL(imageUrl);
        }
    }

    function addDocumentationRow(category) {
        const targetList = docLists.find(list => list.dataset.newDocumentationList === category);
        if (!targetList) return;
        const current = form.querySelectorAll('.new-documentation-row').length + form.querySelectorAll('.documentation-existing:not(.is-removed)').length;
        if (current >= MAX_PHOTOS) { showPhotoMessage(`Maksimal ${MAX_PHOTOS} foto dokumentasi.`); return; }
        const index = documentationIndex++;
        const row = document.createElement('div');
        row.className = 'documentation-row new-documentation-row';
        row.innerHTML = `
            <div class="documentation-file-area doc-photo-controls">
                <div class="doc-photo-actions">
                    <label class="doc-file-label doc-gallery-btn" for="doc-file-${index}">Upload Galeri</label>
                    <input type="file" id="doc-file-${index}" class="documentation-file doc-visible-file" name="foto[${index}]" accept="image/*" aria-label="Pilih Foto dari Galeri" tabindex="-1" hidden>
                    <button type="button" class="btn btn-small doc-camera-btn">Ambil Foto dari Kamera</button>
                </div>
                <span class="documentation-file-name doc-selected-name"></span>
                <div class="doc-photo-status" aria-live="polite">Pilih foto dari galeri atau gunakan kamera.</div>
                <div class="doc-photo-info" hidden></div>
                <a class="doc-map-link" target="_blank" rel="noopener noreferrer" hidden>Lihat Lokasi</a>
                <input type="hidden" name="dokumentasi_metadata[${index}]" value=""><input type="hidden" name="kategori_foto[${index}]" value="${category}">
            </div>
            <div class="documentation-preview doc-photo-preview"><span>Preview foto</span></div>
            <button type="button" class="btn btn-small documentation-remove">Hapus</button>`;
        const input = row.querySelector('.documentation-file');
        const preview = row.querySelector('.doc-photo-preview');
        const metadataInput = row.querySelector('input[type=hidden]');
        const status = row.querySelector('.doc-photo-status');
        const info = row.querySelector('.doc-photo-info');
        const mapLink = row.querySelector('.doc-map-link');
        const name = row.querySelector('.doc-selected-name');
        let sourceMode = 'gallery';
        let cameraLaunch = false;
        let processing = false;

        const clearPreview = () => {
            preview.innerHTML = '<span>Preview foto</span>';
            info.hidden = true; info.innerHTML = '';
            mapLink.hidden = true; mapLink.removeAttribute('href');
        };
        const choose = mode => {
            sourceMode = mode;
            input.value = '';
            metadataInput.value = '';
            clearPreview();
            name.textContent = '';
            status.textContent = mode === 'camera' ? 'Menunggu foto dari kamera...' : 'Menunggu pilihan foto galeri...';
            input.removeAttribute('capture');
            if (mode === 'camera') { input.setAttribute('capture', 'environment'); cameraLaunch = true; }
            input.click();
        };
        input.addEventListener('click', () => {
            if (!cameraLaunch) { sourceMode = 'gallery'; input.removeAttribute('capture'); }
            cameraLaunch = false;
        });
        row.querySelector('.doc-camera-btn').addEventListener('click', () => choose('camera'));
        input.addEventListener('change', async () => {
            const selectedFile = input.files?.[0];
            if (!selectedFile) return;
            if (!['image/jpeg', 'image/png'].includes(selectedFile.type)) {
                showPhotoMessage('Format foto harus JPG/JPEG atau PNG.');
                input.value = ''; return;
            }
            processing = true;
            row.classList.add('is-processing');
            metadataInput.value = '';
            clearPreview();
            name.textContent = selectedFile.name;
            status.textContent = sourceMode === 'camera' ? 'Mengambil lokasi GPS...' : 'Memproses foto galeri...';
            try {
                let finalFile = selectedFile;
                let metadata = { capture_source: 'gallery' };
                if (sourceMode === 'camera') {
                    const capturedDate = new Date();
                    if (Number.isNaN(capturedDate.getTime())) throw new Error('time-invalid');
                    const position = await getPosition();
                    const accuracy = Number(position.coords.accuracy);
                    if (!Number.isFinite(accuracy) || accuracy <= 0) throw new Error('accuracy-invalid');
                    if (accuracy > MAX_GPS_ACCURACY) {
                        status.textContent = `Akurasi GPS ${Math.round(accuracy * 10) / 10} meter, melebihi batas ${MAX_GPS_ACCURACY} meter.`;
                        showPhotoMessage(`Akurasi GPS masih ${Math.round(accuracy * 10) / 10} meter. Ambil lokasi kembali atau pindah ke area terbuka.`, 'warning');
                        input.value = ''; name.textContent = ''; processing = false; row.classList.remove('is-processing'); return;
                    }
                    const lat = Number(position.coords.latitude).toFixed(7);
                    const lng = Number(position.coords.longitude).toFixed(7);
                    const accuracyRounded = Math.round(accuracy * 100) / 100;
                    const altitude = Number.isFinite(position.coords.altitude) ? Math.round(position.coords.altitude * 10) / 10 : null;
                    const speedKmh = Number.isFinite(position.coords.speed) ? Math.round(position.coords.speed * 3.6 * 10) / 10 : null;
                    const heading = Number.isFinite(position.coords.heading) ? position.coords.heading : null;
                    status.textContent = 'Mengambil alamat & peta lokasi...';
                    const [address, map] = await Promise.all([
                        reverseGeocode(lat, lng),
                        buildMapCanvas(Number(lat), Number(lng))
                    ]);
                    metadata = {
                        capture_source: 'camera',
                        latitude: Number(lat), longitude: Number(lng),
                        gps_accuracy: accuracy,
                        captured_at: capturedDate.toISOString(),
                        captured_timezone: 'Asia/Jakarta',
                        desa: address.desa, kecamatan: address.kecamatan,
                        kabupaten: address.kabupaten, provinsi: address.provinsi,
                        altitude, speed_kmh: speedKmh
                    };
                    const stamp = formatStamp(capturedDate);
                    const num = (value, digits = 1) => value === null ? '-' : value.toFixed(digits).replace('.', ',');
                    finalFile = await makeWatermarkedImage(selectedFile, {
                        ...metadata, address, map, stamp,
                        dms_lat: toDms(Number(lat), 'N', 'S'),
                        dms_lng: toDms(Number(lng), 'E', 'W'),
                        accuracy_label: accuracyRounded.toFixed(2).replace('.', ','),
                        heading_label: compass(heading),
                        altitude_label: num(altitude), speed_label: num(speedKmh)
                    });
                    const addressLines = [address.desa, address.kecamatan && `Kec. ${address.kecamatan}`, address.kabupaten && `Kab. ${address.kabupaten}`, address.provinsi].filter(Boolean);
                    status.textContent = addressLines.length
                        ? 'Foto kamera berhasil diberi watermark peta & alamat.'
                        : 'Foto diberi watermark koordinat. Alamat belum bisa diambil (cek sinyal), foto tetap bisa disimpan.';
                    if (!addressLines.length) showPhotoMessage('Alamat (Desa/Kecamatan/Kabupaten) belum terbaca karena sinyal. Koordinat tetap tersimpan; ulangi foto bila ingin alamat lengkap.', 'warning');
                    const esc = text => String(text).replace(/[&<>"']/g, ch => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch]));
                    info.innerHTML = `<strong>${esc(OFFICER_NAME)}</strong><br>${esc(ACTIVITY_NAME)}<br>${esc(addressLines.join(', ') || 'Alamat tidak tersedia')}<br>${lat}, ${lng}<br>${esc(stamp)}<br>Akurasi GPS: ${accuracyRounded} meter`;
                    info.hidden = false;
                    mapLink.href = `https://www.google.com/maps?q=${encodeURIComponent(lat)},${encodeURIComponent(lng)}`;
                    mapLink.hidden = false;
                } else {
                    status.textContent = 'Foto galeri dipilih. Tidak ada metadata GPS yang ditambahkan.';
                }
                const transfer = new DataTransfer();
                transfer.items.add(finalFile);
                input.files = transfer.files;
                metadataInput.value = JSON.stringify(metadata);
                const img = document.createElement('img');
                img.alt = 'Preview dokumentasi foto';
                img.src = URL.createObjectURL(finalFile);
                preview.innerHTML = ''; preview.appendChild(img);
                name.textContent = finalFile.name;
                showPhotoMessage('');
            } catch (error) {
                input.value = '';
                metadataInput.value = '';
                name.textContent = '';
                clearPreview();
                if (error?.message === 'size') showPhotoMessage('Ukuran foto hasil watermark masih melebihi 250 KB. Silakan ambil foto dengan objek lebih sederhana atau resolusi lebih rendah.');
                else if (error?.message === 'accuracy-invalid') showPhotoMessage('Nilai akurasi GPS tidak valid. Silakan ambil lokasi kembali.');
                else if (error?.message === 'time-invalid') showPhotoMessage('Waktu perangkat tidak valid. Periksa tanggal dan jam HP.');
                else if (error?.message === 'canvas') showPhotoMessage('Foto tidak dapat diproses untuk watermark. Silakan coba foto lain.');
                else if (sourceMode === 'camera') showPhotoMessage(gpsErrorMessage(error));
                else showPhotoMessage('Foto tidak dapat diproses. Silakan pilih foto lain.');
                status.textContent = 'Foto belum siap disimpan.';
            } finally {
                processing = false;
                row.classList.remove('is-processing');
            }
        });
        row.querySelector('.documentation-remove').addEventListener('click', () => { row.remove(); showPhotoMessage(''); });
        targetList.appendChild(row);
    }
    
    docAddButtons.forEach(button => button.addEventListener('click', () => addDocumentationRow(button.dataset.addDocumentation)));

    form.querySelectorAll('.documentation-existing input[type=checkbox]').forEach(box => {
        const row = box.closest('.documentation-existing');
        const button = row.querySelector('[data-remove-existing]');
        row.classList.toggle('is-removed', box.checked);
        row.querySelectorAll('select[name^="kategori_dokumentasi"], input[name^="kategori_dokumentasi"]').forEach(field => field.disabled = box.checked);
        button.textContent = box.checked ? 'Batal hapus' : 'Hapus';
        button.addEventListener('click', () => {
            box.checked = !box.checked;
            row.classList.toggle('is-removed', box.checked);
            row.querySelectorAll('select[name^="kategori_dokumentasi"], input[name^="kategori_dokumentasi"]').forEach(field => field.disabled = box.checked);
            button.textContent = box.checked ? 'Batal hapus' : 'Hapus';
        });
    });
    const photoCount = () => form.querySelectorAll('.documentation-existing:not(.is-removed)').length
        + [...form.querySelectorAll('.new-documentation-row input[type=file]')].filter(input => input.files?.length).length;
    form.addEventListener('submit', event => {
        if (form.querySelector('.new-documentation-row.is-processing')) {
            event.preventDefault();
            showPhotoMessage('Tunggu sampai proses foto selesai sebelum menyimpan progress.');
            return;
        }
    });

    /* ---------- kartu: ciutkan, hapus, nomor ---------- */
    function setCollapsed(row, collapsed) {
        row.classList.toggle('is-collapsed', collapsed);
        row.querySelector('[data-body]').hidden = collapsed;
        row.querySelector('[data-toggle]').setAttribute('aria-expanded', String(!collapsed));
    }
    function bindCard(row) {
        const toggle = () => setCollapsed(row, !row.classList.contains('is-collapsed'));
        row.querySelector('[data-toggle]').addEventListener('click', toggle);
        row.querySelector('[data-collapse]').addEventListener('click', toggle);
        row.querySelector('[data-remove]').addEventListener('click', () => {
            if (rowsOf().length <= 1) { row.querySelector('[data-remove-msg]').hidden = false; return; }
            row.remove();
            renumber();
        });
    }
    function renumber() {
        const rows = rowsOf();
        rows.forEach((row, index) => {
            row.querySelector('[data-num]').textContent = index + 1;
            row.querySelector('[data-title]').textContent = `${REGION_MODE === 'sls' ? 'SLS' : 'Blok Sensus'} ${String(index + 1).padStart(3, '0')}`;
            row.querySelector('[data-remove]').disabled = rows.length <= 1;
            row.querySelector('[data-remove-msg]').hidden = true;
        });
    }
    function bindRow(row) {
        bindCard(row);
        bindTimes(row);
        bindActivityItems(row);
        bindCoordinationItems(row);
        bindOutputOptions(row);
        initRegion(row);
    }
    rowsOf().forEach(bindRow);
    renumber();

    /* ---------- tambah SLS ---------- */
    document.getElementById('pf-add-detail')?.addEventListener('click', () => {
        const first = rowsOf()[0];
        if (!first) return;
        const clone = first.cloneNode(true);
        const index = nextIndex++;
        clone.dataset.index = index;
        clone.querySelectorAll('[data-time-bound], [data-overlap-bound]').forEach(element => { delete element.dataset.timeBound; delete element.dataset.overlapBound; });
        clone.querySelectorAll('[data-kegiatan-items], [data-koordinasi-items], [data-output-options]').forEach(element => { delete element.dataset.bound; });
        clone.querySelectorAll('input, select, textarea').forEach(element => {
            if (element.name) element.name = element.name.replace(/details\[\d+\]/, `details[${index}]`);
            if (element.disabled) return;
            if (element.type === 'hidden') {
                const kind = element.dataset.f;
                element.value = kind === 'mode' ? REGION_MODE : (kind === 'vtype' ? 'desa' : '');
            } else if (element.type === 'checkbox' || element.type === 'radio') {
                element.checked = false;
                const option = element.closest('[data-output-option]');
                if (option) { const count = option.querySelector('[data-output-count]'); const number = option.querySelector('[data-output-number]'); if (count) count.hidden = true; if (number) { number.value = ''; number.required = false; } }
            } else if (element.tagName === 'SELECT') {
                element.selectedIndex = 0;
            } else {
                element.value = element.type === 'time' ? '00:00' : '';
                element.setCustomValidity?.('');
            }
            if (element.dataset.selectedId !== undefined) element.dataset.selectedId = '';
            if (element.dataset.selectedName !== undefined) element.dataset.selectedName = '';
        });
        const journeyTextarea = clone.querySelector('textarea[name$="[perjalanan_uraian]"]');
        if (journeyTextarea) { journeyTextarea.value = 'Melanjutkan kegiatan dengan '; journeyTextarea.dataset.lockedPrefix = 'Melanjutkan kegiatan dengan '; protectJourneyPrefix(journeyTextarea); }
        clone.querySelectorAll('[data-region-error], [data-remove-msg]').forEach(el => { el.textContent = el.matches('[data-remove-msg]') ? el.textContent : ''; el.hidden = true; });
        const subtitle = clone.querySelector('[data-subtitle]');
        if (subtitle) { subtitle.textContent = ''; subtitle.hidden = true; }
        details.appendChild(clone);
        // Di HP, ciutkan kartu sebelumnya agar petugas tidak perlu menggulir panjang.
        if (window.matchMedia('(max-width: 640px)').matches) rowsOf().forEach(item => { if (item !== clone) setCollapsed(item, true); });
        setCollapsed(clone, false);
        bindRow(clone);
        renumber();
        clone.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });

    /* ---------- penghitung karakter (minimal 100) ---------- */
    const bindCharacterCounter = area => {
        let out = area.parentElement.querySelector('[data-counter-for]');
        if (!out) { out = document.createElement('small'); out.dataset.counterFor = '1'; area.insertAdjacentElement('afterend', out); }
        area.setAttribute('minlength', '150');
        const update = () => {
            const n = area.value.trim().length;
            out.textContent = n >= 150 ? `${n} / 150 karakter minimum — sudah memenuhi` : `${n} / 150 karakter minimum`;
            out.classList.toggle('is-ok', n >= 150);
        };
        if (area.dataset.counterBound !== '1') { area.dataset.counterBound = '1'; area.addEventListener('input', update); }
        update();
    };
    form.querySelectorAll('.pf-activity-description textarea, .pf-issue-textarea').forEach(area => { area.dataset.counter = '1'; bindCharacterCounter(area); });
    form.addEventListener('input', event => { if (event.target.matches('.pf-activity-description textarea, .pf-issue-textarea')) { event.target.dataset.counter = '1'; bindCharacterCounter(event.target); } });

    document.getElementById('reset-form')?.addEventListener('click', () => {
        if (confirm('Kosongkan semua isian dan mulai dari awal? Perubahan yang belum disimpan akan hilang.')) {
            window.location.assign(window.location.pathname);
        }
    });

    /* ---------- peringatan total durasi minimal 8 jam ---------- */
    const hoursWarning = document.getElementById('progress-hours-warning');
    const updateHoursWarning = () => {
        if (!hoursWarning) return;
        let maxMinutes = 0;
        rowsOf().forEach(row => {
            let minutes = 0;
            const journeyStart = row.querySelector('input[name$="[perjalanan_jam_mulai]"]')?.value;
            const journeyEnd = row.querySelector('input[name$="[perjalanan_jam_selesai]"]')?.value;
            if (journeyStart && journeyEnd && journeyEnd > journeyStart) minutes += timeMinutes(journeyEnd) - timeMinutes(journeyStart);
            row.querySelectorAll('input[name*="[koordinasi_items]"][name$="[jam_mulai]"]').forEach(startInput => {
                const endInput = startInput.closest('[data-koordinasi-item]')?.querySelector('input[name$="[jam_selesai]"]');
                const start = startInput.value, end = endInput?.value;
                if (start && end && end > start) minutes += timeMinutes(end) - timeMinutes(start);
            });
            row.querySelectorAll('input[name*="[kegiatan_items]"][name$="[jam_mulai]"]').forEach(startInput => {
                const endInput = startInput.closest('[data-kegiatan-item]')?.querySelector('input[name$="[jam_selesai]"]');
                const start = startInput.value, end = endInput?.value;
                if (start && end && end > start) minutes += timeMinutes(end) - timeMinutes(start);
            });
            maxMinutes = Math.max(maxMinutes, minutes);
        });
        hoursWarning.hidden = maxMinutes >= 480;
    };
    const timeMinutes = value => { const [h,m] = value.split(':').map(Number); return h * 60 + m; };
    form.addEventListener('input', event => { if (event.target.matches('input[type="time"]')) updateHoursWarning(); });
    form.addEventListener('change', event => { if (event.target.matches('input[type="time"]')) updateHoursWarning(); });
    updateHoursWarning();

    /* ---------- validasi ---------- */
    // Field yang tidak valid di kartu yang sedang diciutkan tidak bisa difokuskan browser: buka dulu kartunya.
    form.addEventListener('invalid', event => {
        const row = event.target.closest?.('[data-row]');
        if (row?.classList.contains('is-collapsed')) setCollapsed(row, false);
    }, true);

    form.addEventListener('submit', event => {
        if (!form.checkValidity()) {
            event.preventDefault();
            form.reportValidity();
            return;
        }
        const message = form.querySelector('[data-photo-msg]');
        const total = photoCount();
        if (total < 1 || total > MAX_PHOTOS) {
            event.preventDefault();
            message.textContent = total < 1 ? 'Tambahkan minimal satu foto dokumentasi.' : `Maksimal ${MAX_PHOTOS} foto dokumentasi.`;
            form.querySelector('.documentation-section')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        }
        for (const row of rowsOf()) {
            const mode = f(row, 'mode').value;
            const missing = mode === 'blok_sensus' ? !f(row, 'blockval').value : (!f(row, 'slsid').value || (f(row, 'sub-select')?.required && !f(row, 'sub').value));
            if (missing) {
                event.preventDefault();
                setCollapsed(row, false);
                regionError(row, REGION_MODE === 'blok_sensus' ? 'Pilih Desa/Kelurahan dan Blok Sensus sesuai penugasan.' : 'Pilih Desa/Kelurahan dan SLS. Sub-SLS wajib dipilih hanya jika tersedia.');
                row.scrollIntoView({ behavior: 'smooth', block: 'center' });
                return;
            }
        }
    });
})();
</script>
@endpush
