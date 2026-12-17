<?php
namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\PeriodeTahunan;
use App\Models\Petugas;
use App\Models\SkPelaksanaan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Barryvdh\DomPDF\Facade\Pdf;

class SkPelaksanaanController extends Controller
{
    public function index(PeriodeTahunan $periode)
    {
        $skList = $periode->skPelaksanaan()->withCount('petugasLampiran')->latest()->get();
        return view('super-admin.sk.index', compact('periode','skList'));
    }

    public function create(PeriodeTahunan $periode)
    {
        $petugasOptions = $this->petugasOptions();
        return view('super-admin.sk.form', ['periode'=>$periode,'sk'=>null,'petugasOptions'=>$petugasOptions]);
    }

    public function store(Request $request, PeriodeTahunan $periode)
    {
        $data = $this->validated($request, $periode);
        DB::transaction(function () use ($data,$periode,&$sk) {
            $sk = SkPelaksanaan::create($this->attributes($data,$periode));
            $this->syncPeople($sk,$data);
        });
        return redirect()->route('super-admin.periode.sk.show',[$periode,$sk])->with('status','SK berhasil disimpan.');
    }

    public function show(PeriodeTahunan $periode, SkPelaksanaan $sk)
    {
        $this->ensurePeriod($periode,$sk);
        $sk->load('petugasLampiran','periode');
        return view('super-admin.sk.show',compact('periode','sk'));
    }

    public function edit(PeriodeTahunan $periode, SkPelaksanaan $sk)
    {
        $this->ensurePeriod($periode,$sk);
        $sk->load('petugasLampiran');
        return view('super-admin.sk.form',['periode'=>$periode,'sk'=>$sk,'petugasOptions'=>$this->petugasOptions()]);
    }

    public function update(Request $request, PeriodeTahunan $periode, SkPelaksanaan $sk)
    {
        $this->ensurePeriod($periode,$sk);
        $data=$this->validated($request, $periode, $sk);
        DB::transaction(function() use($sk,$periode,$data){
            $sk->update($this->attributes($data,$periode));
            $this->syncPeople($sk,$data);
        });
        return redirect()->route('super-admin.periode.sk.show',[$periode,$sk])->with('status','SK berhasil diperbarui.');
    }

    public function destroy(PeriodeTahunan $periode, SkPelaksanaan $sk)
    {
        $this->ensurePeriod($periode,$sk);
        $sk->delete();
        return redirect()->route('super-admin.periode.sk.index',$periode)->with('status','SK berhasil dihapus.');
    }

    public function pdf(PeriodeTahunan $periode, SkPelaksanaan $sk)
    {
        $this->ensurePeriod($periode,$sk);
        $sk->load('petugasLampiran');
        $logoPath=public_path('assets/images/logo-bps.png');
        $logo= is_file($logoPath) ? 'data:image/png;base64,'.base64_encode(file_get_contents($logoPath)) : null;
        $pdf=Pdf::loadView('super-admin.sk.pdf',compact('periode','sk','logo'))->setPaper('a4','portrait');
        $pdf->setOptions(['isHtml5ParserEnabled'=>true,'isRemoteEnabled'=>false,'defaultFont'=>'Times New Roman']);
        return $pdf->stream('SK-'.str_replace(['/','\\',' ' ,'.'],'-',$sk->nomor_sk).'.pdf');
    }

    private function ensurePeriod(PeriodeTahunan $periode, SkPelaksanaan $sk): void
    {
        abort_unless((int)$sk->periode_tahunan_id===(int)$periode->id,404);
    }

    private function petugasOptions()
    {
        return Petugas::with('user:id,name,email')->orderBy('nama_lengkap')->get()->map(fn($p)=>[
            'id'=>$p->id,'nama'=>$p->nama_lengkap ?: $p->user?->name,
            'identitas'=>$p->nip ?: ($p->jenis_petugas==='organik_bps' ? 'Organik BPS' : 'Mitra'),
            'jenis'=>$p->jenis_petugas ?: 'mitra'
        ]);
    }

    private function validated(Request $request, PeriodeTahunan $periode, ?SkPelaksanaan $sk = null): array
    {
        return $request->validate([
            'nomor_sk'=>['required','string','max:100',Rule::unique('sk_pelaksanaan','nomor_sk')->where(fn($q)=>$q->where('periode_tahunan_id',$periode->id))->ignore($sk?->id)],'tahun_sk'=>'required|integer|min:2000|max:2100',
            'nama_kegiatan'=>'required|string|max:255','tahun_anggaran'=>'required|integer|min:2000|max:2100',
            'tim_pelaksana'=>'nullable|string|max:255','menimbang'=>'required|string',
            'dasar_hukum'=>'nullable|array','dasar_hukum.*'=>'nullable|string|max:2000',
            'nomor_dipa'=>'nullable|string|max:150','tahun_dipa'=>'nullable|integer|min:2000|max:2100','tanggal_pengesahan_dipa'=>'nullable|date',
            'menetapkan'=>'required|string','diktum'=>'required|array|min:1','diktum.*'=>'required|string',
            'pembiayaan'=>'nullable|string','honor'=>'nullable|numeric|min:0','satuan_honor'=>'nullable|string|max:150',
            'tanggal_mulai_berlaku'=>'nullable|date','tempat_penetapan'=>'required|string|max:150',
            'tanggal_penetapan'=>'required|date','nama_kepala_bps'=>'required|string|max:180',
            'people'=>'nullable|array','people.*.petugas_id'=>'nullable|exists:petugas,id',
            'people.*.nama'=>'required|string|max:180','people.*.jabatan'=>'nullable|string|max:180',
            'people.*.nip_golongan'=>'nullable|string|max:120','people.*.ditetapkan_sebagai'=>'nullable|string|max:180',
            'people.*.periode_kegiatan'=>'nullable|string|max:180',
        ],[
            'people.*.nama.required'=>'Nama petugas lampiran wajib diisi.',
            'diktum.min'=>'Minimal satu diktum harus tersedia.',
        ]);
    }

    private function attributes(array $d, PeriodeTahunan $periode): array
    {
        return [
            'periode_tahunan_id'=>$periode->id,'nomor_sk'=>$d['nomor_sk'],'tahun_sk'=>$d['tahun_sk'],
            'nama_kegiatan'=>$d['nama_kegiatan'],'tahun_anggaran'=>$d['tahun_anggaran'],
            'tim_pelaksana'=>$d['tim_pelaksana']??null,'menimbang'=>$d['menimbang'],
            'dasar_hukum'=>array_values(array_filter($d['dasar_hukum']??[],fn($v)=>trim((string)$v)!=='')),
            'nomor_dipa'=>$d['nomor_dipa']??null,'tahun_dipa'=>$d['tahun_dipa']??null,'tanggal_pengesahan_dipa'=>$d['tanggal_pengesahan_dipa']??null,
            'menetapkan'=>$d['menetapkan'],'diktum'=>array_values($d['diktum']),
            'pembiayaan'=>$d['pembiayaan']??null,'honor'=>$d['honor']??null,'satuan_honor'=>$d['satuan_honor']??null,
            'tanggal_mulai_berlaku'=>$d['tanggal_mulai_berlaku']??null,'tempat_penetapan'=>$d['tempat_penetapan'],
            'tanggal_penetapan'=>$d['tanggal_penetapan'],'nama_kepala_bps'=>$d['nama_kepala_bps'],
            'lampiran_meta'=>['nomor_sk'=>$d['nomor_sk'],'tahun_sk'=>$d['tahun_sk'],'nama_kegiatan'=>$d['nama_kegiatan'],'tahun_anggaran'=>$d['tahun_anggaran']],
        ];
    }

    private function syncPeople(SkPelaksanaan $sk,array $data): void
    {
        $sk->petugasLampiran()->delete();
        foreach(array_values($data['people']??[]) as $i=>$person){
            $petugas=$person['petugas_id']??null;
            $sk->petugasLampiran()->create([
                'petugas_id'=>$petugas ?: null,'nama'=>$person['nama'],'jabatan'=>$person['jabatan']??null,
                'nip_golongan'=>$person['nip_golongan']??null,'ditetapkan_sebagai'=>$person['ditetapkan_sebagai']??null,
                'periode_kegiatan'=>$person['periode_kegiatan']??null,'urutan'=>$i+1,
            ]);
        }
    }
}
