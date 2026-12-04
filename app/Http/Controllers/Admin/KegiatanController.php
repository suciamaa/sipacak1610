<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\{Kegiatan,KegiatanRole,ActivityLog};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
class KegiatanController extends Controller {
 public function index(){
  $progressByKegiatan=\App\Models\ProgressHarian::query()->join('penugasan','penugasan.id','=','progress_harian.penugasan_id')->selectRaw('penugasan.kegiatan_id, COUNT(progress_harian.id) as total_progress')->groupBy('penugasan.kegiatan_id')->pluck('total_progress','kegiatan_id');
  $kegiatan=Kegiatan::withCount('penugasan')->orderByDesc('created_at')->get()->each(fn(Kegiatan $item)=>$item->progress_count=(int)($progressByKegiatan[$item->id]??0));
  return view('admin.kegiatan.index', \App\Http\Controllers\Admin\DashboardController::statistics()+['kegiatanAktif'=>$kegiatan->where('status','aktif')->values(),'kegiatanNonaktif'=>$kegiatan->where('status','nonaktif')->values(),'tab'=>request('tab')==='nonaktif'?'nonaktif':'aktif']);
 }
 public function create(){ return view('admin.kegiatan.form',['kegiatan'=>new Kegiatan]); }
 public function store(Request $r){ $data=$this->validated($r); $item=DB::transaction(function()use($data,$r){$k=Kegiatan::create(collect($data)->except('roles')->all()); foreach($data['roles'] as $role)$k->roles()->create(['role'=>$role]); ActivityLog::create(['user_id'=>$r->user()->id,'aksi'=>'create','entitas'=>'kegiatan','entitas_id'=>$k->id,'data_sesudah'=>$k->toArray(),'ip_address'=>$r->ip()]); return $k;}); return redirect()->route('admin.kegiatan.show',$item)->with('status','Kegiatan berhasil dibuat.'); }
 public function show(Kegiatan $kegiatan){ $kegiatan->load(['roles','subKegiatan','penugasan.petugas.user','penugasan.kecamatan','penugasan.progress','penugasan.wilayahScopes.desaKelurahan','penugasan.wilayahScopes.sls','penugasan.wilayahScopes.subSls']); $punyaProgress=$kegiatan->penugasan()->whereHas('progress')->exists(); $totalProgress=\App\Models\ProgressHarian::whereHas('penugasan',fn($q)=>$q->where('kegiatan_id',$kegiatan->id))->count(); $perRole=$kegiatan->penugasan->groupBy('role')->map->count(); $inputHariIni=\App\Models\ProgressHarian::whereHas('penugasan',fn($q)=>$q->where('kegiatan_id',$kegiatan->id))->whereDate('tanggal',now()->toDateString())->distinct('penugasan_id')->count('penugasan_id'); $totalLpd=\App\Models\Lpd::where('status_lpd','sudah_dibuat')->whereHas('penugasan',fn($q)=>$q->where('kegiatan_id',$kegiatan->id))->count(); $totalKwitansi=\App\Models\Kwitansi::where('status_kwitansi','sudah_dibuat')->whereHas('penugasan',fn($q)=>$q->where('kegiatan_id',$kegiatan->id))->count(); $durasi=max(1,$kegiatan->tanggal_mulai->diffInDays($kegiatan->tanggal_selesai)+1); $berjalan=min($durasi,max(0,$kegiatan->tanggal_mulai->diffInDays(now()->startOfDay(),false)+1)); $persenWaktu=(int)round($berjalan/$durasi*100); $sisaHari=max(0,(int)now()->startOfDay()->diffInDays($kegiatan->tanggal_selesai,false)); return view('admin.kegiatan.show',compact('kegiatan','punyaProgress','totalProgress','perRole','inputHariIni','totalLpd','totalKwitansi','durasi','persenWaktu','sisaHari')); }
 public function edit(Kegiatan $kegiatan){ $kegiatan->load('roles'); return view('admin.kegiatan.form',compact('kegiatan')); }
 public function update(Request $r,Kegiatan $kegiatan){ if ($kegiatan->penugasan()->whereHas('progress')->exists() && $r->input('jenis_data_wilayah') !== $kegiatan->jenis_data_wilayah) { return back()->withInput()->withErrors(['jenis_data_wilayah'=>'Jenis data wilayah tidak dapat diubah karena kegiatan sudah memiliki progress.']); } $data=$this->validated($r); DB::transaction(function()use($data,$kegiatan,$r){$before=$kegiatan->toArray();$data['has_sub_kegiatan']=$kegiatan->subKegiatan()->exists();$kegiatan->update(collect($data)->except('roles')->all());$kegiatan->roles()->delete();foreach($data['roles'] as $role)$kegiatan->roles()->create(['role'=>$role]);ActivityLog::create(['user_id'=>$r->user()->id,'aksi'=>'update','entitas'=>'kegiatan','entitas_id'=>$kegiatan->id,'data_sebelum'=>$before,'data_sesudah'=>$kegiatan->fresh()->toArray(),'ip_address'=>$r->ip()]);}); return redirect()->route('admin.kegiatan.show',$kegiatan)->with('status','Kegiatan berhasil diperbarui.'); }
 public function destroy(Request $r,Kegiatan $kegiatan){
  if($kegiatan->status !== 'nonaktif'){
   return back()->withErrors(['kegiatan'=>'Kegiatan hanya dapat dihapus setelah statusnya diubah menjadi Nonaktif.']);
  }

  $namaKegiatan = $kegiatan->nama_kegiatan;
  $penugasanIds = $kegiatan->penugasan()->pluck('id');
  $progressIds = \App\Models\ProgressHarian::whereIn('penugasan_id', $penugasanIds)->pluck('id');
  $detailIds = \App\Models\DetailProgress::whereIn('progress_id', $progressIds)->pluck('id');

  // Kumpulkan file fisik yang terkait agar tidak meninggalkan berkas yatim di storage.
  $files = collect()
   ->merge(\App\Models\Dokumentasi::whereIn('detail_progress_id',
      \App\Models\DetailProgress::whereIn('progress_id', $progressIds)->select('id')
    )->pluck('file_path'))
   ->merge(\App\Models\Lpd::whereIn('penugasan_id', $penugasanIds)->pluck('file_pdf'))
   ->merge(\App\Models\Kwitansi::whereIn('penugasan_id', $penugasanIds)->pluck('file_pdf'))
   ->push($kegiatan->administrasiKwitansi?->file_excel_path)
   ->filter()
   ->unique()
   ->values()
   ->all();

  DB::transaction(function() use ($r, $kegiatan, $progressIds, $detailIds) {
   // Hapus relasi yang memakai restrictOnDelete sebelum parent kegiatan dihapus.
   if ($progressIds) {
    DB::table('progress_uraian')->whereIn('progress_id', $progressIds)->delete();
    DB::table('progress_permasalahan')->whereIn('progress_id', $progressIds)->delete();
   }
   if ($detailIds) {
    DB::table('detail_progress_uraian')->whereIn('detail_progress_id', $detailIds)->delete();
    DB::table('detail_progress_permasalahan')->whereIn('detail_progress_id', $detailIds)->delete();
   }

   ActivityLog::create([
    'user_id'=>$r->user()->id,
    'aksi'=>'delete',
    'entitas'=>'kegiatan',
    'entitas_id'=>$kegiatan->id,
    'data_sebelum'=>$kegiatan->toArray(),
    'ip_address'=>$r->ip()
   ]);

   // Relasi penugasan, progress, dokumen, dan administrasi mengikuti cascade FK.
   $kegiatan->delete();
  });

  if ($files) {
   \Illuminate\Support\Facades\Storage::disk('local')->delete($files);
  }

  return redirect()->route('admin.kegiatan.index')->with('status','Kegiatan "'.$namaKegiatan.'" beserta seluruh data terkait berhasil dihapus.');
 }
 private function validated(Request $r):array { $data=$r->validate(['nama_kegiatan'=>'required|string|max:150','nomor_kegiatan'=>[Rule::requiredIf(fn () => in_array($r->input('tujuan_akhir'), ['kwitansi','keduanya'], true)), 'nullable', 'string', 'max:150'],'tanggal_mulai'=>'required|date','tanggal_selesai'=>'required|date|after_or_equal:tanggal_mulai','status'=>['required',Rule::in(['aktif','nonaktif'])],'deskripsi'=>'nullable|string|max:5000','tujuan_akhir'=>['required',Rule::in(['lpd','kwitansi','keduanya'])],'jenis_data_wilayah'=>['required',Rule::in(['sls','blok_sensus'])],'roles'=>'required|array|min:1','roles.*'=>[Rule::in(['PPL','PML','Supervisor'])]],[],['nomor_kegiatan'=>'Akun POK']); $data['has_sub_kegiatan']=false; return $data; }
}
