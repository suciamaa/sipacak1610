<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Models\Penugasan;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $today = Carbon::now('Asia/Jakarta')->startOfDay();

        // Semua penugasan milik akun petugas, tanpa menyaring status_penugasan.
        $allAssignments = Penugasan::with(['kegiatan', 'kecamatan'])
            ->whereHas('petugas', fn ($query) => $query->where('user_id', auth()->id()))
            ->get()
            ->filter(fn ($assignment) => $assignment->kegiatan && $assignment->kegiatan->tanggal_mulai && $assignment->kegiatan->tanggal_selesai)
            ->values();

        $allAssignments->each(function ($assignment) use ($today) {
            $start = Carbon::parse($assignment->kegiatan->tanggal_mulai->format('Y-m-d'), 'Asia/Jakarta')->startOfDay();
            $end = Carbon::parse($assignment->kegiatan->tanggal_selesai->format('Y-m-d'), 'Asia/Jakarta')->startOfDay();
            $assignment->setAttribute('periode_aktif', (!$today->lt($start) && !$today->gt($end)));
        });

        $years = $allAssignments->pluck('kegiatan.tanggal_mulai')
            ->filter()->map(fn ($date) => $date->format('Y'))->unique()->sortDesc()->values();

        $assignments = $allAssignments;
        if ($request->filled('year')) {
            $assignments = $assignments->filter(
                fn ($assignment) => $assignment->kegiatan->tanggal_mulai->format('Y') === (string) $request->input('year')
            );
        }
        if ($request->filled('search')) {
            $keyword = mb_strtolower(trim($request->input('search')));
            $assignments = $assignments->filter(function ($assignment) use ($keyword) {
                $haystack = mb_strtolower(implode(' ', [
                    $assignment->kegiatan->nama_kegiatan ?? '',
                    $assignment->kecamatan->nama_kecamatan ?? '',
                    $assignment->role ?? '',
                    $assignment->kegiatan->status ?? '',
                ]));
                return str_contains($haystack, $keyword);
            });
        }

        $sort = $request->input('sort', 'terbaru');
        $sorter = fn ($assignment) => $assignment->kegiatan->tanggal_mulai;
        $assignments = ($sort === 'terlama'
            ? $assignments->sortBy($sorter)
            : $assignments->sortByDesc($sorter))->values();

        $activeAssignments = $allAssignments->where('periode_aktif', true)->values();
        $inactiveAssignments = $allAssignments->where('periode_aktif', false)->values();
        $filteredActive = $assignments->where('periode_aktif', true)->values();
        $filteredInactive = $assignments->where('periode_aktif', false)->values();

        $categoryCounts = [
            'survey' => $allAssignments->filter(fn ($a) => preg_match('/surv(e|a)i/i', $a->kegiatan->nama_kegiatan))->count(),
            'sensus' => $allAssignments->filter(fn ($a) => stripos($a->kegiatan->nama_kegiatan, 'sensus') !== false)->count(),
        ];

        return view('petugas.dashboard', compact(
            'assignments', 'allAssignments', 'activeAssignments', 'inactiveAssignments',
            'filteredActive', 'filteredInactive', 'years', 'sort', 'categoryCounts'
        ));
    }
}
