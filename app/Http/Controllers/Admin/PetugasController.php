<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Petugas;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PetugasController extends Controller
{
    public function index(Request $request): View
    {
        $jenis = (string) $request->query('jenis', 'semua');
        if (! in_array($jenis, ['semua', 'mitra', 'organik_bps', 'belum'], true)) {
            $jenis = 'semua';
        }

        $search = trim((string) $request->query('q', ''));

        $baseQuery = Petugas::query()->whereHas('user', function ($query) {
            $query->where('role', 'petugas');
        });

        $counts = [
            'total' => (clone $baseQuery)->count(),
            'mitra' => (clone $baseQuery)->where('jenis_petugas', 'mitra')->count(),
            'organik' => (clone $baseQuery)->where('jenis_petugas', 'organik_bps')->count(),
            'belum' => (clone $baseQuery)->whereNull('jenis_petugas')->count(),
        ];

        $petugasQuery = (clone $baseQuery)
            ->with(['user:id,name,username,email,created_at,email_verified_at', 'kecamatanAsal:id,nama_kecamatan', 'desaKelurahanAsal:id,nama_wilayah,jenis_wilayah']);

        if ($jenis === 'mitra') {
            $petugasQuery->where('jenis_petugas', 'mitra');
        } elseif ($jenis === 'organik_bps') {
            $petugasQuery->where('jenis_petugas', 'organik_bps');
        } elseif ($jenis === 'belum') {
            $petugasQuery->whereNull('jenis_petugas');
        }

        if ($search !== '') {
            $petugasQuery->where(function ($query) use ($search) {
                $query->where('nama_lengkap', 'like', "%{$search}%")
                    ->orWhere('nomor_whatsapp', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('username', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        $petugas = $petugasQuery
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.petugas.index', compact('petugas', 'counts', 'jenis', 'search'));
    }
}
