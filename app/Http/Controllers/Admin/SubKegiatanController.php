<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kegiatan;
use App\Models\SubKegiatan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SubKegiatanController extends Controller
{
    public function store(Request $request, Kegiatan $kegiatan)
    {
        $data = $request->validate([
            'nama_sub_kegiatan' => 'required|string|max:150',
            'kode_sub_kegiatan' => 'nullable|string|max:100',
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => array_filter(['nullable', 'date', $request->filled('tanggal_mulai') ? 'after_or_equal:tanggal_mulai' : null]),
            'status' => ['required', Rule::in(['aktif', 'nonaktif'])],
            'deskripsi' => 'nullable|string|max:5000',
        ], [
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai sub kegiatan tidak boleh sebelum tanggal mulai.',
        ]);
        $kegiatan->subKegiatan()->create($data);
        $kegiatan->update(['has_sub_kegiatan' => true]);

        return back()->with('status', 'Sub kegiatan berhasil ditambahkan.');
    }

    public function update(Request $request, Kegiatan $kegiatan, SubKegiatan $subKegiatan)
    {
        abort_unless($subKegiatan->kegiatan_id === $kegiatan->id, 404);
        $data = $request->validate([
            'nama_sub_kegiatan' => 'required|string|max:150',
            'kode_sub_kegiatan' => 'nullable|string|max:100',
            'tanggal_mulai' => 'nullable|date',
            'tanggal_selesai' => array_filter(['nullable', 'date', $request->filled('tanggal_mulai') ? 'after_or_equal:tanggal_mulai' : null]),
            'status' => ['required', Rule::in(['aktif', 'nonaktif'])],
            'deskripsi' => 'nullable|string|max:5000',
        ], [
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai sub kegiatan tidak boleh sebelum tanggal mulai.',
        ]);
        $subKegiatan->update($data);

        return back()->with('status', 'Sub kegiatan berhasil diperbarui.');
    }

    public function destroy(Kegiatan $kegiatan, SubKegiatan $subKegiatan)
    {
        abort_unless($subKegiatan->kegiatan_id === $kegiatan->id, 404);
        abort_if($subKegiatan->penugasan()->exists(), 422, 'Sub kegiatan masih memiliki penugasan. Nonaktifkan sub kegiatan agar riwayat tetap tersimpan.');
        $subKegiatan->delete();
        $kegiatan->update(['has_sub_kegiatan' => $kegiatan->subKegiatan()->exists()]);

        return back()->with('status', 'Sub kegiatan berhasil dihapus.');
    }
}
