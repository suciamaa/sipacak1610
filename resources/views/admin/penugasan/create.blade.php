@extends('layouts.app')
@section('title', 'Assign Petugas')
@section('page_title', 'Kegiatan')
@section('content')
<div class="mb-3"><a class="back-link" href="{{ isset($subKegiatan) ? route('admin.kegiatan.sub-kegiatan.show', [$kegiatan, $subKegiatan]) : route('admin.kegiatan.show', $kegiatan) }}"><i class="bi bi-arrow-left"></i> Kembali</a></div>
<div class="page-heading"><div><div class="page-eyebrow">Pengaturan wilayah dan personel</div><h2>Assign Petugas</h2><p class="mb-0">{{ $kegiatan->nama_kegiatan }}@if(isset($subKegiatan)) · {{ $subKegiatan->nama_sub_kegiatan }}@endif</p></div></div>
@if ($errors->any())<div class="alert alert-danger"><strong>Penugasan belum dapat disimpan.</strong><ul class="mb-0 mt-2">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<div class="card assignment-card p-3 p-lg-4">
 <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3"><div><h5 class="mb-1">Penugasan per petugas</h5><p class="text-secondary mb-0">Atur lokasi dan role masing-masing petugas dalam satu tabel. Setiap orang bisa memiliki SLS yang berbeda.</p></div><div class="assignment-counter"><strong id="selected-total">0</strong><span> dari {{ $petugas->count() }} dipilih</span></div></div>
 <form method="POST" action="{{ route('admin.penugasan.store', $kegiatan) }}" id="assignment-form">@csrf
 @if(request('sub_kegiatan_id'))<input type="hidden" name="sub_kegiatan_id" value="{{ request('sub_kegiatan_id') }}">@endif
 <div class="staff-toolbar"><div class="staff-search-wrap"><i class="bi bi-search"></i><input type="search" id="staff-filter" placeholder="Cari nama atau email petugas..." autocomplete="off"></div><div class="d-flex gap-2"><button type="button" class="btn btn-sm btn-outline-secondary" id="select-visible">Pilih yang tampil</button><button type="button" class="btn btn-sm btn-outline-secondary" id="clear-selection">Hapus pilihan</button></div></div>
 <div class="table-responsive assignment-table-wrap"><table class="table align-middle assignment-table"><thead><tr><th style="width:52px">Pilih</th><th>Petugas</th><th style="min-width:145px">Role</th><th style="min-width:170px">Kecamatan</th><th style="min-width:190px">Desa/Kelurahan</th><th style="min-width:230px">SLS / Sub-SLS</th></tr></thead><tbody>
 @forelse($petugas as $p)
 <tr class="staff-row" data-search="{{ strtolower($p->nama_lengkap.' '.$p->user->email) }}">
  <td><input type="checkbox" class="form-check-input staff-enable" aria-label="Pilih {{ $p->nama_lengkap }}"></td>
  <td><div class="staff-name">{{ $p->nama_lengkap }}</div><div class="staff-email">{{ $p->user->email }}</div></td>
  <td><select class="form-select form-select-sm staff-field role-field" disabled><option value="">Pilih role</option>@foreach($kegiatan->roles as $role)<option value="{{ $role->role }}">{{ $role->role }}</option>@endforeach</select></td>
  <td><select class="form-select form-select-sm staff-field district-field" disabled><option value="">Pilih kecamatan</option>@foreach($kecamatan as $k)<option value="{{ $k->id }}">{{ $k->nama_kecamatan }}</option>@endforeach</select></td>
  <td><select class="form-select form-select-sm staff-field village-field" disabled><option value="">Pilih desa</option></select></td>
  <td><select class="form-select form-select-sm staff-field sls-field" disabled aria-label="Pilih SLS atau Sub-SLS"><option value="">Pilih SLS / Sub-SLS</option></select></td>
 </tr>
 @empty<tr><td colspan="6" class="text-center text-secondary py-4">Belum ada akun petugas yang tersedia.</td></tr>@endforelse
 </tbody></table></div>
 <div class="assignment-footer"><div class="small text-secondary"><i class="bi bi-info-circle me-1"></i>Centang petugas, lalu isi role, kecamatan, desa, dan SLS khusus untuk orang tersebut.</div><div class="d-flex flex-wrap gap-2"><a class="btn btn-outline-secondary" href="{{ isset($subKegiatan) ? route('admin.kegiatan.sub-kegiatan.show', [$kegiatan, $subKegiatan]) : route('admin.kegiatan.show', $kegiatan) }}">Batal</a><button type="submit" class="btn btn-primary"><i class="bi bi-check2-circle me-1"></i>Simpan penugasan</button></div></div>
 </form>
</div>
@endsection
@push('styles')
<style>
.assignment-card{border:1px solid #eee2d6;border-radius:18px;box-shadow:0 8px 28px rgba(80,52,25,.045)}.assignment-counter{background:#fff2e5;border:1px solid #f3d8bd;border-radius:12px;padding:9px 14px;color:#8d4b18}.assignment-counter strong{font-size:1.1rem;margin-right:4px}.staff-toolbar{display:flex;justify-content:space-between;align-items:center;gap:12px;margin:18px 0 12px;flex-wrap:wrap}.staff-search-wrap{position:relative;flex:1;min-width:220px;max-width:440px}.staff-search-wrap i{position:absolute;left:13px;top:11px;color:#93877b}.staff-search-wrap input{width:100%;height:40px;border:1px solid #e6ddd3;border-radius:10px;padding:8px 12px 8px 38px}.assignment-table-wrap{border:1px solid #eee7df;border-radius:12px}.assignment-table{margin:0;min-width:1000px}.assignment-table thead th{background:#fff8f1;color:#66513e;font-size:.76rem;text-transform:uppercase;letter-spacing:.035em;white-space:nowrap;padding:13px 11px}.assignment-table tbody td{padding:11px;vertical-align:middle;border-color:#f1ece6}.assignment-table tbody tr.is-enabled{background:#fffdf9}.staff-name{font-weight:700;color:#342d26;font-size:.88rem}.staff-email{font-size:.75rem;color:#8a7e73;margin-top:2px}.assignment-table .form-select{border-color:#e5ddd4;border-radius:8px;min-height:36px;font-size:.8rem}.assignment-table .form-select:disabled{background:#f5f3f0;color:#aaa}.assignment-table .form-check-input{width:18px;height:18px;cursor:pointer}.assignment-table .form-check-input:checked{background-color:#df791f;border-color:#df791f}.field-hint{display:block;color:#93877b;font-size:.68rem;margin-top:4px}.assignment-footer{display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap;margin-top:18px;padding-top:16px;border-top:1px solid #eee7df}.staff-row[hidden]{display:none!important}@media(max-width:767px){.assignment-card{padding:14px!important}.staff-toolbar>div:last-child{width:100%}.staff-toolbar .btn{flex:1}.assignment-footer>div:first-child{width:100%}}
</style>
@endpush
@push('scripts')
<script>
(() => {
 const rows=[...document.querySelectorAll('.staff-row')];
 const villages=@json($wilayahJson);
 const total=document.getElementById('selected-total');
 const updateTotal=()=>{total.textContent=rows.filter(r=>r.querySelector('.staff-enable').checked).length;};
 // Petugas IDs are attached from each row's server-rendered checkbox value.
 rows.forEach((row,index)=>{
  const enable=row.querySelector('.staff-enable');enable.dataset.petugas=@json($petugas->pluck('id')->values())[index];
  const role=row.querySelector('.role-field'),district=row.querySelector('.district-field'),village=row.querySelector('.village-field'),sls=row.querySelector('.sls-field');
  const id=document.createElement('input');id.type='hidden';id.className='petugas-id';id.name=`staff_assignments[${index}][petugas_id]`;id.value=enable.dataset.petugas;id.disabled=true;row.appendChild(id);
  role.name=`staff_assignments[${index}][role]`;district.name=`staff_assignments[${index}][kecamatan_id]`;sls.name=`staff_assignments[${index}][wilayah_id]`;
  enable.addEventListener('change',()=>{fieldsToggle();updateTotal();});
  function fieldsToggle(){role.disabled=!enable.checked;district.disabled=!enable.checked;village.disabled=!enable.checked||!district.value;sls.disabled=!enable.checked||!village.value;id.disabled=!enable.checked;row.classList.toggle('is-enabled',enable.checked);}
  district.addEventListener('change',()=>{village.innerHTML='<option value="">Pilih desa</option>';sls.innerHTML='';village.disabled=!enable.checked||!district.value;villages.filter(v=>String(v.kecamatan_id)===district.value).forEach(v=>village.add(new Option(v.label,v.id)));});
  village.addEventListener('change',()=>{sls.innerHTML='<option value="">Pilih SLS / Sub-SLS</option>';const item=villages.find(v=>String(v.id)===village.value);(item?.sls||[]).forEach(opt=>sls.add(new Option(opt.label,opt.value)));sls.disabled=!enable.checked||!village.value;sls.required=!!(enable.checked&&village.value);});
 });
 document.getElementById('staff-filter').addEventListener('input',e=>{const q=e.target.value.trim().toLocaleLowerCase();rows.forEach(r=>r.hidden=!r.dataset.search.includes(q));});
 document.getElementById('select-visible').addEventListener('click',()=>{rows.filter(r=>!r.hidden).forEach(r=>{r.querySelector('.staff-enable').checked=true;r.querySelector('.role-field').disabled=false;r.querySelector('.district-field').disabled=false;r.querySelector('.village-field').disabled=!r.querySelector('.district-field').value;r.querySelector('.sls-field').disabled=!r.querySelector('.village-field').value;r.querySelector('.petugas-id').disabled=false;r.classList.add('is-enabled');});updateTotal();});
 document.getElementById('clear-selection').addEventListener('click',()=>{rows.forEach(r=>{r.querySelector('.staff-enable').checked=false;r.querySelector('.petugas-id').disabled=true;r.querySelectorAll('.staff-field').forEach(f=>{f.disabled=true;f.value='';});r.querySelector('.village-field').innerHTML='<option value="">Pilih desa</option>';r.querySelector('.sls-field').innerHTML='<option value="">Pilih SLS / Sub-SLS</option>';r.classList.remove('is-enabled');});updateTotal();});
 document.getElementById('assignment-form').addEventListener('submit',e=>{
  const selected=rows.filter(r=>r.querySelector('.staff-enable').checked);let invalid=false;
  selected.forEach(r=>{const role=r.querySelector('.role-field'),district=r.querySelector('.district-field'),village=r.querySelector('.village-field'),sls=r.querySelector('.sls-field');[role,district,village,sls].forEach(f=>f.required=true);if(!role.value||!district.value||!village.value||!sls.value)invalid=true;});
  if(!selected.length||invalid){e.preventDefault();alert(!selected.length?'Pilih minimal satu petugas terlebih dahulu.':'Lengkapi role, kecamatan, desa, dan pilihan SLS/Sub-SLS untuk setiap petugas yang dipilih.');}
 });
 updateTotal();
})();
</script>
@endpush
