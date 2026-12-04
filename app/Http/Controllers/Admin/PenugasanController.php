<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\{Kegiatan,Petugas,Kecamatan,Penugasan,ActivityLog,MasterDesaKelurahan,MasterSls,MasterSubSls,PenugasanWilayah};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
class PenugasanController extends Controller {
 public function create(Kegiatan $kegiatan){
  $subId=request('sub_kegiatan_id');
  if($subId){$sub=$kegiatan->subKegiatan()->findOrFail($subId);view()->share('subKegiatan',$sub);}
  $kegiatan->load('roles');
  $petugas=Petugas::with('user')->whereHas('user',fn($q)=>$q->where('role','petugas'))->orderBy('nama_lengkap')->get();
  $kecamatan=Kecamatan::orderBy('nama_kecamatan')->get();
  $wilayahMaster=MasterDesaKelurahan::with(['sls.subSls'])->orderBy('nama_wilayah')->get();
  $wilayahJson=$wilayahMaster->map(fn($desa)=>[
   'id'=>$desa->id,'kecamatan_id'=>$desa->kecamatan_id,
   'label'=>ucfirst($desa->jenis_wilayah).' '.$desa->nama_wilayah,
   'sls'=>$desa->sls->flatMap(function($sls){
    $items=[['value'=>'sls-'.$sls->id,'label'=>'SLS '.$sls->nmsls]];
    foreach($sls->subSls as $sub){$items[]=['value'=>'sub-'.$sub->id,'label'=>'↳ Sub-SLS '.$sub->nmsubsls.' (SLS '.$sls->nmsls.')'];}
    return $items;
   })->values(),
  ])->values();
  return view('admin.penugasan.create',compact('kegiatan','petugas','kecamatan','wilayahJson'));
 }
 public function store(Request $r,Kegiatan $kegiatan){
  $subId=$r->input('sub_kegiatan_id');if($subId){$kegiatan->subKegiatan()->findOrFail($subId);}
  $roles=$kegiatan->roles->pluck('role')->all();
  $data=$r->validate([
   'staff_assignments'=>'required|array|min:1',
   'staff_assignments.*.petugas_id'=>'required|distinct|exists:petugas,id',
   'staff_assignments.*.kecamatan_id'=>'required|exists:kecamatan,id',
   'staff_assignments.*.role'=>['required',Rule::in($roles)],
   'staff_assignments.*.wilayah_ids'=>'required|array|min:1',
   'staff_assignments.*.wilayah_ids.*'=>'required|string|max:40',
  ],[
   'staff_assignments.required'=>'Pilih minimal satu petugas untuk ditugaskan.',
   'staff_assignments.*.kecamatan_id.required'=>'Pilih kecamatan untuk setiap petugas yang dicentang.',
   'staff_assignments.*.role.required'=>'Pilih role untuk setiap petugas yang dicentang.',
   'staff_assignments.*.wilayah_ids.required'=>'Pilih minimal satu SLS/Sub-SLS untuk setiap petugas.',
  ]);
  $created=0;$duplicates=0;
  DB::transaction(function()use($data,$kegiatan,$r,$subId,&$created,&$duplicates){
   foreach($data['staff_assignments'] as $row){
    $scopeRows=[];
    foreach($row['wilayah_ids'] as $token){
     if(!preg_match('/^(sls|sub)-(\d+)$/',$token,$m)){throw \Illuminate\Validation\ValidationException::withMessages(['staff_assignments'=>'Pilihan SLS/Sub-SLS tidak valid.']);}
     if($m[1]==='sls'){
      $sls=MasterSls::with('desaKelurahan')->findOrFail((int)$m[2]);
      abort_unless((int)$sls->desaKelurahan->kecamatan_id===(int)$row['kecamatan_id'],422);
      $scopeRows[]=['desa_kelurahan_id'=>$sls->desa_kelurahan_id,'sls_id'=>$sls->id,'sub_sls_id'=>null];
     }else{
      $sub=MasterSubSls::with('sls.desaKelurahan')->findOrFail((int)$m[2]);
      abort_unless((int)$sub->sls->desaKelurahan->kecamatan_id===(int)$row['kecamatan_id'],422);
      $scopeRows[]=['desa_kelurahan_id'=>$sub->sls->desa_kelurahan_id,'sls_id'=>$sub->sls_id,'sub_sls_id'=>$sub->id];
     }
    }
    $assignment=Penugasan::firstOrCreate(
     ['kegiatan_id'=>$kegiatan->id,'sub_kegiatan_id'=>$subId,'petugas_id'=>$row['petugas_id'],'kecamatan_id'=>$row['kecamatan_id']],
     ['role'=>$row['role']]
    );
    if($assignment->wasRecentlyCreated){$created++;ActivityLog::create(['user_id'=>$r->user()->id,'aksi'=>'assign','entitas'=>'penugasan','entitas_id'=>$assignment->id,'data_sesudah'=>$assignment->toArray(),'ip_address'=>$r->ip()]);}
    else{$duplicates++;$assignment->update(['role'=>$row['role']]);}
    foreach($scopeRows as $scope){PenugasanWilayah::firstOrCreate(['penugasan_id'=>$assignment->id]+$scope);}
   }
  });
  return $subId ? redirect()->route('admin.kegiatan.sub-kegiatan.show',[$kegiatan,$subId])->with('status',"{$created} penugasan ditambahkan; {$duplicates} penugasan yang sudah ada diperbarui/dilewati.") : redirect()->route('admin.kegiatan.show',$kegiatan)->with('status',"{$created} penugasan ditambahkan; {$duplicates} penugasan yang sudah ada diperbarui/dilewati.");
 }
 public function edit(Penugasan $penugasan){
  $penugasan->load(['kegiatan.roles','petugas.user']);
  $kegiatan=$penugasan->kegiatan;
  $petugas=Petugas::with('user')->whereHas('user',fn($q)=>$q->where('role','petugas'))->orderBy('nama_lengkap')->get();
  $kecamatan=Kecamatan::orderBy('nama_kecamatan')->get();
  $punyaProgress=$penugasan->progress()->exists();
  return view('admin.penugasan.edit',compact('penugasan','kegiatan','petugas','kecamatan','punyaProgress'));
 }
 public function update(Request $r,Penugasan $penugasan){
  $kegiatan=$penugasan->kegiatan()->with('roles')->first();
  $punyaProgress=$penugasan->progress()->exists();
  $data=$r->validate([
   'petugas_id'=>[$punyaProgress?'nullable':'required','exists:petugas,id'],
   'kecamatan_id'=>[$punyaProgress?'nullable':'required','exists:kecamatan,id'],
   'role'=>['required',Rule::in($kegiatan->roles->pluck('role')->all())],
   'status_penugasan'=>['required',Rule::in(['aktif','nonaktif'])],
  ]);
  // Petugas dan kecamatan dikunci setelah ada progress agar data laporan tidak berpindah pemilik/wilayah.
  if($punyaProgress){unset($data['petugas_id'],$data['kecamatan_id']);}
  $petugasId=$data['petugas_id']??$penugasan->petugas_id;
  $kecamatanId=$data['kecamatan_id']??$penugasan->kecamatan_id;
  $bentrok=Penugasan::where(['kegiatan_id'=>$kegiatan->id,'sub_kegiatan_id'=>$penugasan->sub_kegiatan_id,'petugas_id'=>$petugasId,'kecamatan_id'=>$kecamatanId])->where('id','!=',$penugasan->id)->exists();
  if($bentrok){return back()->withInput()->withErrors(['petugas_id'=>'Petugas tersebut sudah ditugaskan di kecamatan ini pada kegiatan yang sama.']);}
  $before=$penugasan->toArray();
  $penugasan->update($data);
  ActivityLog::create(['user_id'=>$r->user()->id,'aksi'=>'update','entitas'=>'penugasan','entitas_id'=>$penugasan->id,'data_sebelum'=>$before,'data_sesudah'=>$penugasan->fresh()->toArray(),'ip_address'=>$r->ip()]);
  return $penugasan->sub_kegiatan_id
   ? redirect()->route('admin.kegiatan.sub-kegiatan.show', [$kegiatan, $penugasan->sub_kegiatan_id])->with('status','Penugasan berhasil diperbarui.')
   : redirect()->route('admin.kegiatan.show',$kegiatan)->with('status','Penugasan berhasil diperbarui.');
 }
 public function destroy(Request $r,Penugasan $penugasan){
  if($penugasan->progress()->exists()){
   return back()->withErrors(['penugasan'=>'Petugas tidak dapat dihapus dari kegiatan ini karena sudah memiliki riwayat progress. Ubah status penugasannya menjadi Nonaktif agar seluruh laporan tetap tersimpan.']);
  }
  $penugasan->delete();
  return back()->with('status','Penugasan petugas berhasil dihapus.');
 }
}
