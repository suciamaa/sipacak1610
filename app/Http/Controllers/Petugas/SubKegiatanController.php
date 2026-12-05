<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Models\Kegiatan;
use App\Models\Penugasan;
use Illuminate\Http\Request;

class SubKegiatanController extends Controller
{
    public function index(Request $request, Kegiatan $kegiatan)
    {
        $role = trim((string) $request->query('role'));
        abort_if($role === '', 404);

        $assignments = Penugasan::with(['subKegiatan', 'kecamatan', 'kegiatan', 'wilayahScopes.desaKelurahan', 'wilayahScopes.sls'])
            ->where('kegiatan_id', $kegiatan->id)
            ->where('role', $role)
            ->whereNotNull('sub_kegiatan_id')
            ->whereHas('petugas', fn ($query) => $query->where('user_id', auth()->id()))
            ->get()
            ->filter(fn ($assignment) => $assignment->subKegiatan && $assignment->subKegiatan->kegiatan_id === $kegiatan->id)
            ->values();

        abort_if($assignments->isEmpty(), 404);

        return view('petugas.sub-kegiatan.index', compact('kegiatan', 'role', 'assignments'));
    }
}
