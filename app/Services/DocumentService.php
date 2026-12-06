<?php
namespace App\Services;
use App\Models\{Penugasan,ProgressHarian,Lpd,Kwitansi,AdministrasiKwitansi};
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
class DocumentService {
 public const LPD_LAYOUT_VERSION = '20261206-v39';
 public function lpd(Penugasan $assignment,ProgressHarian $progress):Lpd {
  $assignment->loadMissing('petugas.user','kegiatan','kecamatan','wilayahScopes.desaKelurahan','wilayahScopes.sls','wilayahScopes.subSls');
  $progress->loadMissing(
   'details.dokumentasi',
   'details.uraian.master',
   'details.permasalahan.master',
   'details.masterSls',
   'details.masterSubSls',
   'details.desaKelurahan',
   'uraian.master',
   'permasalahan.master'
  );
  $lpdTimeline = app(LpdContentBuilder::class)->build($progress, $assignment);

  $doc=Lpd::firstOrNew(['penugasan_id'=>$assignment->id,'tanggal'=>$progress->tanggal->toDateString()]);
  $pdfBinary=app(LpdPdfRenderer::class)->render([['assignment'=>$assignment,'progress'=>$progress,'lpdTimeline'=>$lpdTimeline]]);
  $path='sipacak/lpd/'.$assignment->id.'/'.str_replace('-','',$progress->tanggal->toDateString()).'.pdf';
  Storage::disk('local')->put($path,$pdfBinary);
  $doc->fill(['status_lpd'=>'sudah_dibuat','file_pdf'=>$path,'generated_at'=>now(),'layout_version'=>self::LPD_LAYOUT_VERSION,'is_deleted'=>false])->save();
  return $doc;
 }
 public function administrasiKwitansi(Penugasan $assignment): ?AdministrasiKwitansi {
  $query = AdministrasiKwitansi::query()
   ->with('rows')
   ->where('kegiatan_id', $assignment->kegiatan_id);

  // Utamakan administrasi yang memang milik konteks sub-kegiatan ini.
  $admin = (clone $query)->where('sub_kegiatan_id', $assignment->sub_kegiatan_id)->first();

  // Kompatibilitas untuk data lama: administrasi kegiatan utama boleh dipakai
  // oleh sub-kegiatan jika belum ada administrasi khusus sub-kegiatan.
  if (!$admin && $assignment->sub_kegiatan_id !== null) {
   $admin = (clone $query)->whereNull('sub_kegiatan_id')->first();
  }

  return $admin;
 }

 public function kwitansi(Penugasan $assignment,ProgressHarian $progress):Kwitansi {
  $assignment->loadMissing('petugas.user','kegiatan','kecamatan');
  $progress->loadMissing('details.desaKelurahan');
  abort_unless($assignment->kegiatan->nomor_kegiatan,422,'Akun POK belum diisi pada data kegiatan.');

  $admin = $this->administrasiKwitansi($assignment);
  abort_unless($admin && $admin->nama_bendahara_pengeluaran && $admin->nip_bendahara_pengeluaran && $admin->nama_pejabat_pembuat_komitmen && $admin->nip_pejabat_pembuat_komitmen,422,'Identitas nama dan NIP Bendahara Pengeluaran serta PPK belum lengkap untuk kegiatan/sub-kegiatan ini.');

  $row = $admin->rows()
   ->where('penugasan_id',$assignment->id)
   ->whereDate('tanggal',$progress->tanggal)
   ->where('status_matching','cocok')
   ->first();
  abort_unless($row,422,'Data administrasi Excel tidak ditemukan pada konteks kegiatan/sub-kegiatan, petugas, dan tanggal ini.');

  $data = $row->data_administrasi ?? [];
  $wilayah = app(KwitansiWilayahService::class);
  $data['daerah_tujuan_perjalanan_dinas'] = $wilayah->destination($progress,$assignment);
  $data['uraian_tujuan_perjalanan'] = $wilayah->journeyDescription($progress,$assignment);
  $pdfBinary = app(KwitansiPdfRenderer::class)->render([['assignment'=>$assignment,'progress'=>$progress,'admin'=>$admin,'data'=>$data]]);
  if (!is_string($pdfBinary) || $pdfBinary === '' || !str_starts_with($pdfBinary, '%PDF')) {
   throw new \RuntimeException('Renderer kwitansi tidak menghasilkan dokumen PDF yang valid.');
  }

  $path = 'sipacak/kwitansi/'.$assignment->id.'/'.str_replace('-','',$progress->tanggal->toDateString()).'.pdf';
  $disk = Storage::disk('local');
  if (!$disk->put($path, $pdfBinary) || !$disk->exists($path)) {
   throw new \RuntimeException('PDF berhasil dirender tetapi gagal disimpan ke storage/app/private. Periksa izin tulis folder storage.');
  }

  $doc = Kwitansi::firstOrNew(['penugasan_id'=>$assignment->id,'tanggal'=>$progress->tanggal->toDateString()]);
  $doc->fill(['status_kwitansi'=>'sudah_dibuat','file_pdf'=>$path,'generated_at'=>now()])->save();
  return $doc;
 }
}
