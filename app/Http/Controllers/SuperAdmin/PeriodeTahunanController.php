<?php
namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\PeriodeTahunan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PeriodeTahunanController extends Controller
{
    public function index()
    {
        $periodes = PeriodeTahunan::withCount(['petugas','skPelaksanaan'])->orderByDesc('tahun')->get();
        return view('super-admin.periode.index', compact('periodes'));
    }

    public function store(Request $request)
    {
        $data = $request->validate(['tahun' => ['required','integer','min:2000','max:2100','unique:periode_tahunan,tahun']]);
        $periode = PeriodeTahunan::create($data);
        return redirect()->route('super-admin.periode.show', $periode)->with('status', 'Periode '.$periode->tahun.' berhasil dibuat.');
    }

    public function show(Request $request, PeriodeTahunan $periode)
    {
        $counts = $periode->petugas()->selectRaw('periode_petugas.jenis_petugas, count(*) as total')->groupBy('periode_petugas.jenis_petugas')->pluck('total','jenis_petugas');
        $query = $periode->petugas()->with(['user:id,name,username,email,role,created_at,onboarding_required,must_change_password,profile_completed_at']);

        $search = trim((string) $request->query('q'));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama_lengkap', 'like', "%{$search}%")
                    ->orWhere('sobat_id', 'like', "%{$search}%")
                    ->orWhere('nip', 'like', "%{$search}%")
                    ->orWhere('periode_petugas.identitas_import', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%"));
            });
        }

        $jenis = $request->query('jenis');
        if (in_array($jenis, ['mitra', 'organik_bps'], true)) $query->wherePivot('jenis_petugas', $jenis);
        $role = $request->query('role');
        if (in_array($role, ['petugas', 'admin', 'super_admin'], true)) $query->whereHas('user', fn ($u) => $u->where('role', $role));
        $biodata = $request->query('biodata');
        if ($biodata === 'lengkap') $query->whereHas('user', fn ($u) => $u->whereNotNull('profile_completed_at'));
        if ($biodata === 'belum') $query->whereHas('user', fn ($u) => $u->where('onboarding_required', true)->whereNull('profile_completed_at'));
        $password = $request->query('password');
        if ($password === 'default') $query->whereHas('user', fn ($u) => $u->where('must_change_password', true));
        if ($password === 'updated') $query->whereHas('user', fn ($u) => $u->where('must_change_password', false));

        $petugas = $query->orderBy('nama_lengkap')->paginate(20)->withQueryString();
        return view('super-admin.periode.show', compact('periode','counts','petugas','search','jenis','role','biodata','password'));
    }
}
