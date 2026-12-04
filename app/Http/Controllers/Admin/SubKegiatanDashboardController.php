<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Kegiatan, SubKegiatan, ProgressHarian, Lpd, Kwitansi};
use Illuminate\Http\Request;

class SubKegiatanDashboardController extends Controller
{
    public function show(Kegiatan $kegiatan, SubKegiatan $subKegiatan)
    {
        abort_unless((int) $subKegiatan->kegiatan_id === (int) $kegiatan->id, 404);
        $subKegiatan->load(['penugasan.petugas.user', 'penugasan.kecamatan', 'penugasan.progress','penugasan.wilayahScopes.desaKelurahan','penugasan.wilayahScopes.sls','penugasan.wilayahScopes.subSls']);
        $assignments = $subKegiatan->penugasan;
        $ids = $assignments->pluck('id');
        $totalProgress = ProgressHarian::whereIn('penugasan_id', $ids)->count();
        $totalLpd = Lpd::whereIn('penugasan_id', $ids)->where('status_lpd', 'sudah_dibuat')->count();
        $totalKwitansi = Kwitansi::whereIn('penugasan_id', $ids)->where('status_kwitansi', 'sudah_dibuat')->count();
        $perRole = $assignments->groupBy('role')->map->count();
        return view('admin.sub-kegiatan.show', compact('kegiatan', 'subKegiatan', 'assignments', 'totalProgress', 'totalLpd', 'totalKwitansi', 'perRole'));
    }
}
