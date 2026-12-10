<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Services\DocumentService;
use Illuminate\Support\Facades\Log;
use App\Models\ActivityLog;
use App\Models\DetailProgress;
use App\Models\Dokumentasi;
use App\Models\Kwitansi;
use App\Models\Lpd;
use App\Models\MasterDesaKelurahan;
use App\Models\MasterPermasalahanLpd;
use App\Models\MasterSls;
use App\Models\MasterSubSls;
use App\Models\MasterUraianLpd;
use App\Models\Penugasan;
use App\Models\PenugasanWilayah;
use App\Models\ProgressHarian;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;

class ProgressController extends Controller
{
    private const MAX_PHOTOS = 10;

    private function owned(Penugasan $penugasan): void
    {
        if (!request()->routeIs('admin.*')) {
            abort_unless($penugasan->petugas()->where('user_id', auth()->id())->exists(), 404);
        }
        $penugasan->loadMissing(['kegiatan.subKegiatan', 'subKegiatan']);
        // Assignment langsung pada kegiatan dan assignment pada sub-kegiatan sama-sama valid.
        abort_if($penugasan->subKegiatan && (int) $penugasan->subKegiatan->kegiatan_id !== (int) $penugasan->kegiatan_id, 404);
    }

    private function choices(Penugasan $penugasan): array
    {
        $scope = fn ($query) => $query->whereNull('kegiatan_id')->orWhere('kegiatan_id', $penugasan->kegiatan_id);

        return [
            'uraian' => MasterUraianLpd::where($scope)
                ->where('is_active', true)
                ->orderBy('tipe_uraian')
                ->orderByRaw("CASE WHEN LOWER(TRIM(nama_uraian)) = 'aktivitas lainnya' THEN 1 ELSE 0 END")
                ->orderBy('nama_uraian')
                ->get(),
            'masalah' => MasterPermasalahanLpd::where($scope)
                ->where('is_active', true)
                ->orderByRaw("CASE WHEN LOWER(TRIM(nama_permasalahan)) IN ('masalah lainnya', 'kendala lainnya') THEN 1 ELSE 0 END")
                ->orderBy('nama_permasalahan')
                ->get(),
        ];
    }

    public function desaOptions(Request $request, Penugasan $penugasan)
    {
        $this->owned($penugasan);

        $scope = $penugasan->wilayahScopes();
        $query = MasterDesaKelurahan::where('kecamatan_id', $penugasan->kecamatan_id)->whereHas('sls');
        if ($scope->exists()) {
            $query->whereIn('id', $scope->pluck('desa_kelurahan_id')->unique());
        }
        if ($request->integer('scope_id')) {
            $fixedScope = $penugasan->wilayahScopes()->findOrFail($request->integer('scope_id'));
            $query->whereKey($fixedScope->desa_kelurahan_id);
        }

        return response()->json($query->orderBy('jenis_wilayah')->orderBy('nama_wilayah')
            ->get(['id', 'nama_wilayah', 'jenis_wilayah']));
    }

    public function blokSensusOptions(Penugasan $penugasan)
    {
        $this->owned($penugasan);
        $penugasan->loadMissing('kecamatan');

        $rows = collect($this->blockSensusRows($penugasan->kecamatan->nama_kecamatan));
        $masterVillages = MasterDesaKelurahan::where('kecamatan_id', $penugasan->kecamatan_id)->get();
        $aliases = $this->villageAliases();

        $villages = $rows->groupBy('desa')->map(function ($villageRows, $sourceName) use ($masterVillages, $aliases) {
            $canonical = $aliases[mb_strtoupper(trim($sourceName))] ?? $sourceName;
            $master = $masterVillages->first(fn ($item) => $this->normalizeName($item->nama_wilayah) === $this->normalizeName($canonical));

            return [
                'id' => $master?->id,
                'nama_wilayah' => $sourceName,
                'jenis_wilayah' => $master?->jenis_wilayah ?? 'desa',
                'blok_sensus' => $villageRows->pluck('blok_sensus')->unique()->values()->all(),
            ];
        })->values();

        $scopes = $penugasan->wilayahScopes;
        if ($scopes->isNotEmpty()) {
            $allowedVillageIds = $scopes->pluck('desa_kelurahan_id')->unique()->all();
            $villages = $villages->filter(fn ($village) => $village['id'] && in_array((int) $village['id'], $allowedVillageIds, true))->values();
        }

        return response()->json(['villages' => $villages]);
    }

    public function slsOptions(Request $request, Penugasan $penugasan, MasterDesaKelurahan $desa)
    {
        $this->owned($penugasan);
        abort_unless((int) $desa->kecamatan_id === (int) $penugasan->kecamatan_id, 404);

        $scopeQuery = $penugasan->wilayahScopes()->where('desa_kelurahan_id', $desa->id);
        if ($request->integer('scope_id')) {
            $selectedScope = $penugasan->wilayahScopes()->findOrFail($request->integer('scope_id'));
            abort_unless((int) $selectedScope->desa_kelurahan_id === (int) $desa->id, 404);
            $scopeQuery->where('sls_id', $selectedScope->sls_id);
        }
        $scopes = $scopeQuery->get();
        $slsQuery = MasterSls::where('desa_kelurahan_id', $desa->id)->orderBy('nmsls');
        $subQuery = MasterSubSls::whereHas('sls', fn ($query) => $query->where('desa_kelurahan_id', $desa->id))
            ->with('sls:id,nmsls')->orderBy('nmsubsls');
        if ($scopes->isNotEmpty()) {
            $fullSlsIds = $scopes->whereNull('sub_sls_id')->pluck('sls_id')->all();
            $allowedSlsIds = $scopes->pluck('sls_id')->unique()->all();
            $slsQuery->whereIn('id', $allowedSlsIds);
            $subIds = $scopes->whereNotNull('sub_sls_id')->pluck('sub_sls_id')->all();
            $subQuery->where(function ($query) use ($fullSlsIds, $subIds) {
                if ($fullSlsIds) $query->whereIn('sls_id', $fullSlsIds);
                if ($subIds) $query->orWhereIn('id', $subIds);
            });
        }

        return response()->json([
            'sls' => $slsQuery->get(['id', 'nmsls']),
            'sub_sls' => $subQuery->get(['id', 'sls_id', 'nmsubsls']),
        ]);
    }

    private function ensureOpen(Penugasan $penugasan): void
    {
        $penugasan->loadMissing(['kegiatan', 'subKegiatan']);
        abort_unless($penugasan->status_penugasan === 'aktif', 403, 'Penugasan sedang nonaktif. Data hanya dapat dilihat.');
        abort_unless($penugasan->kegiatan && $penugasan->kegiatan->status === 'aktif', 403, 'Kegiatan sedang nonaktif. Data hanya dapat dilihat.');
        if ($penugasan->subKegiatan) {
            abort_unless($penugasan->subKegiatan->status === 'aktif', 403, 'Sub Kegiatan sedang nonaktif. Data hanya dapat dilihat.');
        }
    }

    public function index(Penugasan $penugasan)
    {
        $this->owned($penugasan);
        $penugasan->load('kegiatan', 'subKegiatan', 'kecamatan');
        $canWrite = $penugasan->status_penugasan === 'aktif' && $penugasan->kegiatan?->status === 'aktif' && (!$penugasan->subKegiatan || $penugasan->subKegiatan->status === 'aktif');
        $assignedScopes = $penugasan->wilayahScopes()->with(['desaKelurahan', 'sls'])->get();
        $scopeId = request()->integer('scope_id');
        $scope = null;
        $query = $penugasan->progress()->with('details.dokumentasi')->orderByDesc('tanggal');
        if ($scopeId) {
            $scope = $penugasan->wilayahScopes()->with(['desaKelurahan', 'sls'])->findOrFail($scopeId);
            $query->whereHas('details', function ($detail) use ($scope) {
                $detail->where('desa_kelurahan_id', $scope->desa_kelurahan_id);
                if (($scope->blok_sensus ?? null) !== null) $detail->where('jenis_data_wilayah', 'blok_sensus')->where('blok_sensus', $scope->blok_sensus);
                else $detail->where('sls_id', $scope->sls_id);
            });
        }
        $progress = $query->paginate(15)->withQueryString();
        if ($scope) {
            $progress->getCollection()->transform(function ($day) use ($scope) {
                $day->setRelation('details', $day->details->filter(fn ($detail) => (int) $detail->desa_kelurahan_id === (int) $scope->desa_kelurahan_id && (($scope->blok_sensus ?? null) !== null ? ($detail->jenis_data_wilayah === 'blok_sensus' && $detail->blok_sensus === $scope->blok_sensus) : (int) $detail->sls_id === (int) $scope->sls_id))->values());
                return $day;
            });
        }

        return view('petugas.progress.index', compact('penugasan', 'progress', 'canWrite', 'scope', 'assignedScopes'));
    }

    public function create(Penugasan $penugasan)
    {
        $this->owned($penugasan);
        $penugasan->load('kegiatan', 'kecamatan');
        $this->ensureOpen($penugasan);
        $scopeId = request()->integer('scope_id');
        $assignedScopes = $penugasan->wilayahScopes()->with(['desaKelurahan', 'sls', 'subSls'])->get();
        $mode = $penugasan->kegiatan->jenis_data_wilayah ?? 'sls';
        abort_if(!$scopeId, 404, $mode === 'blok_sensus' ? 'Pilih Blok Sensus penugasan terlebih dahulu.' : 'Pilih SLS penugasan terlebih dahulu.');
        $selectedScope = $assignedScopes->firstWhere('id', $scopeId);
        abort_if(!$selectedScope, 404);
        $assignedScopes = collect([$selectedScope]);
        $defaultDetails = collect();
        $village = $selectedScope->desaKelurahan;
        $defaultDetails = collect([[
            'desa_kelurahan_id' => $village?->id,
            'desa' => $village?->nama_wilayah ?? '',
            'jenis_wilayah' => $village?->jenis_wilayah ?? 'desa',
            'jenis_data_wilayah' => $mode,
            'sls_id' => $selectedScope->sls_id,
            'sls' => $mode === 'blok_sensus' ? ($selectedScope->blok_sensus ?? '') : ($selectedScope->sls?->nmsls ?? ''),
            'blok_sensus' => $selectedScope->blok_sensus,
            'sub_sls_id' => '',
        ]]);

        return view('petugas.progress.form', [
            'penugasan' => $penugasan,
            'scopeId' => $scopeId,
            'progress' => new ProgressHarian,
            'details' => $defaultDetails,
            'assignedScopes' => $assignedScopes,
            'selectedUraian' => [],
            'selectedMasalah' => [],
            'uraianLainnya' => '',
            'permasalahanLainnya' => '',
        ]);
    }

    public function store(Request $request, Penugasan $penugasan)
    {
        $this->owned($penugasan);
        if (!request()->routeIs('admin.*')) {
            $this->ensureOpen($penugasan);
        }
        $scopeId = $request->integer('scope_id');
        $scope = null;
        if (in_array(($penugasan->kegiatan->jenis_data_wilayah ?? 'sls'), ['sls', 'blok_sensus'], true)) {
            $scope = $penugasan->wilayahScopes()->with(['desaKelurahan', 'sls'])->findOrFail($scopeId);
        }
        $data = $this->validatePayload($request, $penugasan);
        $underEightHours = $this->progressUnderEightHours($data);
        if ($scope) {
            abort_unless(count($data['details']) === 1, 422, 'Satu form hanya boleh mengirim satu wilayah penugasan.');
            $row = &$data['details'][0];
            abort_unless((int) ($row['desa_kelurahan_id'] ?? 0) === (int) $scope->desa_kelurahan_id, 422, 'Desa tidak sesuai dengan penugasan.');
            if (($scope->blok_sensus ?? null) !== null) {
                abort_unless(($row['jenis_data_wilayah'] ?? '') === 'blok_sensus' && $this->normalizeName((string) ($row['blok_sensus'] ?? '')) === $this->normalizeName($scope->blok_sensus), 422, 'Blok Sensus tidak sesuai dengan penugasan.');
                $row['jenis_data_wilayah'] = 'blok_sensus'; $row['blok_sensus'] = $scope->blok_sensus; $row['sls_id'] = null; $row['sub_sls_id'] = null; $row['sls'] = $scope->blok_sensus;
            } else {
                abort_unless((int) ($row['sls_id'] ?? 0) === (int) $scope->sls_id, 422, 'SLS tidak sesuai dengan penugasan.');
                if (!empty($row['sub_sls_id'])) abort_unless(MasterSubSls::whereKey($row['sub_sls_id'])->where('sls_id', $scope->sls_id)->exists(), 422, 'Sub-SLS tidak sesuai dengan SLS penugasan.');
                $row['jenis_data_wilayah'] = 'sls'; $row['sls'] = $scope->sls?->nmsls ?? $row['sls'];
            }
            $row['desa'] = $scope->desaKelurahan?->nama_wilayah ?? $row['desa'];
            $row['jenis_wilayah'] = $scope->desaKelurahan?->jenis_wilayah ?? $row['jenis_wilayah'];
            $existingQuery = $penugasan->progress()->whereDate('tanggal', $data['tanggal']);
            $existing = $existingQuery->whereHas('details', function ($q) use ($scope) { $q->where('desa_kelurahan_id', $scope->desa_kelurahan_id); if ($scope->blok_sensus !== null) $q->where('jenis_data_wilayah','blok_sensus')->where('blok_sensus',$scope->blok_sensus); else $q->where('sls_id',$scope->sls_id); })->first();
            if ($existing) return redirect()->route('petugas.progress.edit', [$penugasan, $existing, 'scope_id' => $scope->id])->with('status', 'Progress wilayah ini pada tanggal tersebut sudah tersedia. Silakan lanjutkan melalui Edit.');
        }

        $disk = Storage::disk('local');
        $uploadedPaths = [];
        try {
            $day = DB::transaction(function () use ($data, $penugasan, $request, &$uploadedPaths) {
                $day = ProgressHarian::firstOrCreate([
                    'penugasan_id' => $penugasan->id,
                    'tanggal' => $data['tanggal'],
                ]);
                $this->syncDetails($day, $data, $penugasan, false, $uploadedPaths);
                $this->syncSelections($day);
                $this->invalidateDocs($penugasan, [$day->tanggal->toDateString()]);
                $this->audit($request, 'create', $day, null, [
                    'tanggal' => $day->tanggal->toDateString(),
                    'jumlah_detail' => count($data['details']),
                ]);

                return $day;
            });
        } catch (ValidationException $exception) {
            foreach ($uploadedPaths as $orphanPath) $disk->delete($orphanPath);
            throw $exception;
        } catch (\Throwable $exception) {
            foreach ($uploadedPaths as $orphanPath) $disk->delete($orphanPath);
            Log::error('Gagal menyimpan progress SIPACAK.', ['penugasan_id' => $penugasan->id, 'user_id' => auth()->id(), 'exception' => $exception]);
            throw ValidationException::withMessages(['save' => 'Progress gagal disimpan karena terjadi kesalahan saat menyimpan data atau dokumentasi. Data belum tersimpan. Periksa kembali isian dan ukuran foto (maksimal 250 KB), lalu coba lagi. Jika masih gagal, hubungi Admin dengan menyertakan waktu kejadian.']);
        }

        $this->refreshAutomaticLpd($penugasan, $day);
        $redirect = redirect()->route('petugas.progress.index', ['penugasan' => $penugasan->id, 'scope_id' => $scopeId ?: null])->with('status', 'Progress SLS berhasil disimpan. Dokumen LPD diproses otomatis.');
        if ($underEightHours) $redirect->with('progress_hours_warning', 'Total waktu progress yang disimpan belum mencapai 8 jam. Silakan periksa kembali durasi kegiatan dan lengkapi jika memang masih ada aktivitas yang belum dicatat.');
        return $redirect;
    }

    public function edit(Penugasan $penugasan, ProgressHarian $progress)
    {
        $this->owned($penugasan);
        if (!request()->routeIs('admin.*')) {
            $this->ensureOpen($penugasan);
        }
        abort_unless($progress->penugasan_id === $penugasan->id, 404);
        $penugasan->load(['kegiatan', 'subKegiatan', 'kecamatan', 'petugas.user']);
        $scopeId = request()->integer('scope_id');
        $assignedScopes = $penugasan->wilayahScopes()->with(['desaKelurahan', 'sls', 'subSls'])->get();
        if (in_array(($penugasan->kegiatan->jenis_data_wilayah ?? 'sls'), ['sls','blok_sensus'], true) && !request()->routeIs('admin.*')) {
            abort_if(!$scopeId, 404);
            $scope = $assignedScopes->firstWhere('id', $scopeId);
            abort_unless($scope, 404);
            $detailQuery = $progress->details()->where('desa_kelurahan_id', $scope->desa_kelurahan_id);
            if ($scope->blok_sensus !== null) $detailQuery->where('jenis_data_wilayah','blok_sensus')->where('blok_sensus',$scope->blok_sensus); else $detailQuery->where('sls_id',$scope->sls_id);
            $assignedScopes = collect([$scope]);
        }
        $progress->load('details.dokumentasi', 'details.uraian', 'details.permasalahan', 'uraian', 'permasalahan');
        if (isset($scope)) {
            $scopedDetails = $progress->details->filter(fn ($detail) => (int) $detail->desa_kelurahan_id === (int) $scope->desa_kelurahan_id && ($scope->blok_sensus !== null ? ($detail->jenis_data_wilayah === 'blok_sensus' && $detail->blok_sensus === $scope->blok_sensus) : (int) $detail->sls_id === (int) $scope->sls_id))->values();
            if ($scopedDetails->isEmpty()) {
                $village = $scope->desaKelurahan;
                $scopedDetails = collect([DetailProgress::make([
                    'desa_kelurahan_id' => $scope->desa_kelurahan_id,
                    'desa' => $village?->nama_wilayah ?? '',
                    'jenis_wilayah' => $village?->jenis_wilayah ?? 'desa',
                    'jenis_data_wilayah' => $scope->blok_sensus !== null ? 'blok_sensus' : 'sls',
                    'sls_id' => $scope->sls_id,
                    'sls' => $scope->blok_sensus ?? ($scope->sls?->nmsls ?? ''),
                    'blok_sensus' => $scope->blok_sensus,
                    'sub_sls_id' => null,
                ])]);
            }
            $progress->setRelation('details', $scopedDetails);
        }

        foreach ($progress->details as $detail) {
            if (($detail->jenis_data_wilayah ?? 'sls') === 'sls' && (!$detail->sls_id || !$detail->desa_kelurahan_id) && $assignedScopes->isNotEmpty()) {
                $matchingScope = $assignedScopes->first(fn ($scope) =>
                    (!$detail->desa_kelurahan_id || (int) $scope->desa_kelurahan_id === (int) $detail->desa_kelurahan_id)
                    && (!$detail->sls_id || (int) $scope->sls_id === (int) $detail->sls_id)
                );
                if ($matchingScope) {
                    $detail->desa_kelurahan_id = $matchingScope->desa_kelurahan_id;
                    $detail->jenis_wilayah = $matchingScope->desaKelurahan?->jenis_wilayah ?? $detail->jenis_wilayah;
                    $detail->desa = $matchingScope->desaKelurahan?->nama_wilayah ?? $detail->desa;
                    $detail->sls_id = $matchingScope->sls_id;
                    $detail->sls = $matchingScope->sls?->nmsls ?? $detail->sls;
                }
            }
            if (!$detail->desa_kelurahan_id && ($detail->jenis_data_wilayah ?? 'sls') !== 'blok_sensus') {
                $village = MasterDesaKelurahan::where('kecamatan_id', $penugasan->kecamatan_id)
                    ->where('nama_wilayah', $detail->desa)->first();
                if ($village) {
                    $detail->desa_kelurahan_id = $village->id;
                    $detail->jenis_wilayah = $village->jenis_wilayah;
                    $slsName = explode(' / ', $detail->sls, 2)[0];
                    $sls = MasterSls::where('desa_kelurahan_id', $village->id)->where('nmsls', $slsName)->first();
                    if ($sls) {
                        $detail->sls_id = $sls->id;
                        if (str_contains($detail->sls, ' / ')) {
                            $subName = explode(' / ', $detail->sls, 2)[1];
                            $detail->sub_sls_id = MasterSubSls::where('sls_id', $sls->id)->where('nmsubsls', $subName)->value('id');
                        }
                    }
                }
            }
        }

        // Saat Admin menambah SLS pada penugasan yang sudah memiliki progress,
        // tampilkan juga kartu SLS baru ketika petugas membuka halaman Edit.
        if (($penugasan->kegiatan->jenis_data_wilayah ?? 'sls') === 'sls' && $assignedScopes->isNotEmpty() && !$scopeId) {
            $existingKeys = $progress->details->map(fn ($detail) =>
                (int) ($detail->sls_id ?? 0) . ':' . (int) ($detail->desa_kelurahan_id ?? 0)
            )->all();
            $additionalDetails = collect();
            foreach ($assignedScopes->groupBy('sls_id') as $slsScopes) {
                $scope = $slsScopes->first();
                $key = (int) $scope->sls_id . ':' . (int) $scope->desa_kelurahan_id;
                if (in_array($key, $existingKeys, true)) {
                    continue;
                }
                $additionalDetails->push(DetailProgress::make([
                    'desa_kelurahan_id' => $scope->desa_kelurahan_id,
                    'desa' => $scope->desaKelurahan?->nama_wilayah ?? '',
                    'jenis_wilayah' => $scope->desaKelurahan?->jenis_wilayah ?? 'desa',
                    'jenis_data_wilayah' => 'sls',
                    'sls_id' => $scope->sls_id,
                    'sls' => $scope->sls?->nmsls ?? '',
                    'sub_sls_id' => null,
                ]));
            }
            if ($additionalDetails->isNotEmpty()) {
                $progress->setRelation('details', $progress->details->concat($additionalDetails)->values());
            }
        }

        if ($progress->details->isNotEmpty()) {
            $firstDetail = $progress->details->first();
            if ($firstDetail->uraian->isEmpty() && $progress->uraian->isNotEmpty()) {
                $firstDetail->setRelation('uraian', $progress->uraian);
            }
            if ($firstDetail->permasalahan->isEmpty() && $progress->permasalahan->isNotEmpty()) {
                $firstDetail->setRelation('permasalahan', $progress->permasalahan);
            }
        }

        return view('petugas.progress.form', [
            'penugasan' => $penugasan,
            'scopeId' => $scopeId,
            'progress' => $progress,
            'details' => $progress->details,
            'assignedScopes' => $assignedScopes,
            'selectedUraian' => [],
            'selectedMasalah' => [],
            'uraianLainnya' => '',
            'permasalahanLainnya' => '',
        ]);
    }

    public function update(Request $request, Penugasan $penugasan, ProgressHarian $progress)
    {
        $this->owned($penugasan);
        abort_unless($progress->penugasan_id === $penugasan->id, 404);
        if (!request()->routeIs('admin.*')) {
            $this->ensureOpen($penugasan);
        }
        $scopeId = $request->integer('scope_id');
        $scope = null;
        if (in_array(($penugasan->kegiatan->jenis_data_wilayah ?? 'sls'), ['sls','blok_sensus'], true) && !request()->routeIs('admin.*')) {
            $scope = $penugasan->wilayahScopes()->findOrFail($scopeId);
            $detailQuery = $progress->details()->where('desa_kelurahan_id', $scope->desa_kelurahan_id);
            if ($scope->blok_sensus !== null) $detailQuery->where('jenis_data_wilayah','blok_sensus')->where('blok_sensus',$scope->blok_sensus); else $detailQuery->where('sls_id',$scope->sls_id);
            abort_unless($detailQuery->exists(), 404);
        }
        $data = $this->validatePayload($request, $penugasan, true, $progress);
        $underEightHours = $this->progressUnderEightHours($data);
        if ($scope) {
            $row = &$data['details'][0];
            abort_unless(count($data['details']) === 1 && (int) ($row['desa_kelurahan_id'] ?? 0) === (int) $scope->desa_kelurahan_id, 422, 'Form hanya boleh memperbarui satu wilayah penugasan yang dipilih.');
            if ($scope->blok_sensus !== null) {
                abort_unless(($row['jenis_data_wilayah'] ?? '') === 'blok_sensus' && $this->normalizeName((string) ($row['blok_sensus'] ?? '')) === $this->normalizeName($scope->blok_sensus), 422, 'Blok Sensus tidak sesuai dengan penugasan.');
                $row['jenis_data_wilayah']='blok_sensus'; $row['blok_sensus']=$scope->blok_sensus; $row['sls_id']=null; $row['sub_sls_id']=null; $row['sls']=$scope->blok_sensus;
            } else {
                abort_unless((int) ($row['sls_id'] ?? 0) === (int) $scope->sls_id, 422, 'Form hanya boleh memperbarui SLS yang dipilih.');
                if (!empty($row['sub_sls_id'])) abort_unless(MasterSubSls::whereKey($row['sub_sls_id'])->where('sls_id', $scope->sls_id)->exists(), 422, 'Sub-SLS tidak sesuai dengan SLS penugasan.');
                $row['jenis_data_wilayah']='sls'; $row['sls']=MasterSls::find($scope->sls_id)?->nmsls ?? $row['sls'];
            }
            $row['desa']=MasterDesaKelurahan::find($scope->desa_kelurahan_id)?->nama_wilayah ?? $row['desa'];
        }
        $before = $progress->load('details')->toArray();

        $disk = Storage::disk('local');
        $uploadedPaths = [];
        try {
            DB::transaction(function () use ($data, $progress, $penugasan, $request, $before, $scope, &$uploadedPaths) {
                $other = ProgressHarian::where('penugasan_id', $penugasan->id)
                    ->whereDate('tanggal', $data['tanggal'])
                    ->where('id', '!=', $progress->id)->exists();
                abort_if($other, 422, 'Sudah ada progress pada tanggal tersebut untuk penugasan ini.');

                $oldDate = $progress->tanggal->toDateString();
                $progress->update(['tanggal' => $data['tanggal']]);
                $this->syncDetails($progress, $data, $penugasan, true, $uploadedPaths, (bool) $scope);
                $this->syncSelections($progress);
                $this->invalidateDocs($penugasan, [$oldDate, $data['tanggal']]);
                $this->audit($request, 'update', $progress, $before, $progress->fresh()->load('details')->toArray());
            });
        } catch (ValidationException $exception) {
            foreach ($uploadedPaths as $orphanPath) $disk->delete($orphanPath);
            throw $exception;
        } catch (\Throwable $exception) {
            foreach ($uploadedPaths as $orphanPath) $disk->delete($orphanPath);
            Log::error('Gagal memperbarui progress SIPACAK.', ['penugasan_id' => $penugasan->id, 'progress_id' => $progress->id, 'user_id' => auth()->id(), 'exception' => $exception]);
            throw ValidationException::withMessages(['save' => 'Perubahan progress gagal disimpan karena terjadi kesalahan saat memperbarui data atau dokumentasi. Perubahan belum tersimpan. Periksa kembali isian dan ukuran foto (maksimal 250 KB), lalu coba lagi. Jika masih gagal, hubungi Admin dengan menyertakan waktu kejadian.']);
        }

        $this->refreshAutomaticLpd($penugasan, $progress->fresh());
        if (request()->routeIs('admin.*')) {
            return redirect()->route('admin.monitoring.show', [$penugasan->kegiatan_id, $penugasan])->with('status', 'Progress petugas berhasil diperbarui oleh admin.');
        }
        $redirect = redirect()->route('petugas.progress.index', ['penugasan' => $penugasan->id, 'scope_id' => $scopeId ?: null])->with('status', 'Progress SLS berhasil diperbarui. Dokumen LPD diproses otomatis.');
        if ($underEightHours) $redirect->with('progress_hours_warning', 'Total waktu progress yang disimpan belum mencapai 8 jam. Silakan periksa kembali durasi kegiatan dan lengkapi jika memang masih ada aktivitas yang belum dicatat.');
        return $redirect;
    }

    /**
     * Menghitung durasi kegiatan per detail wilayah. Beberapa detail SLS pada
     * tanggal yang sama tidak dijumlahkan karena jam kegiatan dapat tercatat
     * berulang untuk masing-masing detail.
     */
    private function progressUnderEightHours(array $data): bool
    {
        $longest = 0;
        foreach (($data['details'] ?? []) as $detail) {
            $minutes = 0;
            $add = static function ($start, $end) use (&$minutes): void {
                if (!$start || !$end) return;
                $startMinutes = ((int) substr($start, 0, 2)) * 60 + (int) substr($start, 3, 2);
                $endMinutes = ((int) substr($end, 0, 2)) * 60 + (int) substr($end, 3, 2);
                if ($endMinutes > $startMinutes) $minutes += $endMinutes - $startMinutes;
            };
            $add($detail['perjalanan_jam_mulai'] ?? null, $detail['perjalanan_jam_selesai'] ?? null);
            foreach (($detail['koordinasi_rincian'] ?? []) as $item) $add($item['jam_mulai'] ?? null, $item['jam_selesai'] ?? null);
            foreach (($detail['kegiatan_rincian'] ?? []) as $item) $add($item['jam_mulai'] ?? null, $item['jam_selesai'] ?? null);
            $longest = max($longest, $minutes);
        }
        return $longest < 480;
    }

    private function validatePayload(Request $request, Penugasan $penugasan, bool $editing = false, ?ProgressHarian $currentProgress = null): array
    {
        $kegiatan = $penugasan->kegiatan;
        $tanggalMulai = $penugasan->subKegiatan?->tanggal_mulai ?: $kegiatan->tanggal_mulai;
        $tanggalSelesai = $penugasan->subKegiatan?->tanggal_selesai ?: $kegiatan->tanggal_selesai;

        // Foto dan metadata dokumentasi menggunakan indeks yang sama.
        $documentationMetadata = $request->input('dokumentasi_metadata', []);
        $photoCategories = $request->input('kategori_foto', []);
        $existingPhotoCategories = $request->input('kategori_dokumentasi', []);

        $outputRules = [];

        $rules = [
            'tanggal' => ['required', 'date', 'after_or_equal:' . $tanggalMulai->format('Y-m-d'), 'before_or_equal:' . $tanggalSelesai->format('Y-m-d')],
            'details' => ['required', 'array', 'min:1'],
            'details.*.id' => ['nullable', 'integer'],
            'details.*.jenis_data_wilayah' => ['required', Rule::in([$kegiatan->jenis_data_wilayah ?? 'sls'])],
            'details.*.jenis_wilayah' => ['required', 'in:desa,kelurahan'],
            'details.*.desa_kelurahan_id' => ['nullable', 'integer', 'exists:master_desa_kelurahan,id'],
            'details.*.sls_id' => ['nullable', 'integer', 'exists:master_sls,id'],
            'details.*.sub_sls_id' => ['nullable', 'integer', 'exists:master_sub_sls,id'],
            'details.*.blok_sensus' => ['nullable', 'string', 'max:20'],
            'details.*.desa' => ['required', 'string', 'max:150'],
            'details.*.sls' => ['nullable', 'string', 'max:150'],
            'details.*.perjalanan_jam_mulai' => ['required', 'date_format:H:i'],
            'details.*.perjalanan_jam_selesai' => ['required', 'date_format:H:i'],
            'details.*.perjalanan_uraian' => ['required', 'string', 'min:150', 'max:2000'],
            'details.*.koordinasi_jam_mulai' => ['nullable', 'date_format:H:i'],
            'details.*.koordinasi_jam_selesai' => ['nullable', 'date_format:H:i'],
            'details.*.koordinasi_items' => ['nullable', 'array', 'max:20'],
            'details.*.koordinasi_items.*.jam_mulai' => ['nullable', 'date_format:H:i'],
            'details.*.koordinasi_items.*.jam_selesai' => ['nullable', 'date_format:H:i'],
            'details.*.koordinasi_items.*.jabatan' => ['nullable', Rule::in(['Camat', 'Kepala Desa', 'Lurah', 'Ketua SLS'])],
            'details.*.koordinasi_items.*.jenis_uraian' => ['nullable', 'array'],
            'details.*.koordinasi_items.*.jenis_uraian.*' => ['string', Rule::in(['tujuan', 'informasi', 'hasil', 'kesepakatan'])],
            'details.*.koordinasi_items.*.uraian_tujuan' => ['nullable', 'string', 'min:150', 'max:2000'],
            'details.*.koordinasi_items.*.uraian_informasi' => ['nullable', 'string', 'min:150', 'max:2000'],
            'details.*.koordinasi_items.*.uraian_hasil' => ['nullable', 'string', 'min:150', 'max:2000'],
            'details.*.koordinasi_items.*.uraian_kesepakatan' => ['nullable', 'string', 'min:150', 'max:2000'],
            // Jenis Kegiatan sekarang memakai daftar kegiatan dinamis:
            // details[*].kegiatan_items[*].{jam_mulai,jam_selesai,uraian}.
            // Field tunggal kegiatan_jam_mulai/jam_selesai sudah tidak dikirim form.
            'details.*.kegiatan_items' => ['required', 'array', 'min:1'],
            'details.*.kegiatan_items.*.jam_mulai' => ['required', 'date_format:H:i'],
            'details.*.kegiatan_items.*.jam_selesai' => ['required', 'date_format:H:i'],
            'details.*.kegiatan_items.*.jenis' => ['nullable', 'array'],
            'details.*.kegiatan_items.*.jenis.*' => ['string', Rule::in(['pemutakhiran', 'pendataan'])],
            'details.*.kegiatan_items.*.uraian_pemutakhiran' => ['nullable', 'string', 'min:150', 'max:2000'],
            'details.*.kegiatan_items.*.uraian_pendataan' => ['nullable', 'string', 'min:150', 'max:2000'],
            'details.*.output_jenis' => ['required', 'array', 'min:1'],
            'details.*.output_jenis.*' => ['required', 'string', 'in:listing,pemutakhiran,pendataan,pendampingan,pemeriksaan'],
            'details.*.status_pemutakhiran' => ['nullable', Rule::in(['Belum', 'Sudah'])],
            // Output disimpan satu kali pada setiap detail SLS, terpisah dari daftar kegiatan.
            // Input jumlah untuk output yang tidak dicentang boleh kosong.
            'details.*.output_jumlah' => ['nullable', 'array'],
            'details.*.output_jumlah.*' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'details.*.jumlah_responden' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'details.*.jumlah_responden_diawasi' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'details.*.jumlah_dokumen_diperiksa' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'details.*.assignment_keluarga' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'details.*.assignment_usaha' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'details.*.assignment_usaha_dengan_keluarga' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'permasalahan' => ['required', 'string', 'min:150', 'max:5000'],
            'solusi' => ['required', 'string', 'min:150', 'max:5000'],
            'foto' => ['nullable', 'array', 'max:' . self::MAX_PHOTOS],
            'kategori_foto' => ['nullable', 'array'],
            'kategori_foto.*' => ['required', Rule::in(['kepala_desa', 'ketua_sls', 'responden', 'umum'])],
            'kategori_dokumentasi' => ['nullable', 'array'],
            'kategori_dokumentasi.*' => ['required', Rule::in(['kepala_desa', 'ketua_sls', 'responden', 'umum'])],
            'foto.*' => ['image', 'mimes:jpg,jpeg,png', 'max:250'],
            'hapus_dokumentasi' => ['nullable', 'array'],
            'hapus_dokumentasi.*' => ['integer', 'exists:dokumentasi,id'],
        ];
        $data = $request->validate(array_merge($rules, $outputRules), [
            'tanggal.required' => 'Tanggal progress wajib diisi.',
            'tanggal.date' => 'Format tanggal progress tidak valid.',
            'tanggal.after_or_equal' => 'Tanggal progress tidak boleh sebelum tanggal mulai periode penugasan (' . $tanggalMulai->format('d-m-Y') . ').',
            'tanggal.before_or_equal' => 'Tanggal progress tidak boleh melebihi tanggal selesai periode penugasan (' . $tanggalSelesai->format('d-m-Y') . ').',
            'details.required' => 'Minimal harus ada satu detail lokasi/SLS.',
            'details.min' => 'Minimal harus ada satu detail lokasi/SLS.',
            'details.*.jenis_data_wilayah.required' => 'Pilih jenis data wilayah SLS atau Blok Sensus.',
            'details.*.jenis_wilayah.required' => 'Pilih jenis wilayah Desa atau Kelurahan.',
            'details.*.desa.required' => 'Pilih Desa/Kelurahan untuk setiap detail lokasi.',
            'details.*.sub_sls_id.required' => 'Sub-SLS wajib dipilih jika tersedia pada SLS tersebut.',
            'details.*.perjalanan_jam_mulai.required' => 'Jam mulai Perjalanan wajib diisi.',
            'details.*.perjalanan_jam_selesai.required' => 'Jam selesai Perjalanan wajib diisi.',
            'details.*.perjalanan_uraian.required' => 'Uraian Perjalanan wajib diisi.',
            'details.*.perjalanan_uraian.min' => 'Uraian Perjalanan minimal 150 karakter.',
            'details.*.koordinasi_items.*.uraian_tujuan.min' => 'Uraian Tujuan Koordinasi minimal 150 karakter.',
            'details.*.koordinasi_items.*.uraian_informasi.min' => 'Uraian Informasi yang Disampaikan minimal 150 karakter.',
            'details.*.koordinasi_items.*.uraian_hasil.min' => 'Uraian Hasil yang Didapat minimal 150 karakter.',
            'details.*.koordinasi_items.*.uraian_kesepakatan.min' => 'Uraian Kesepakatan yang Diraih minimal 150 karakter.',
            'details.*.kegiatan_items.*.uraian_pemutakhiran.min' => 'Uraian Pemutakhiran minimal 150 karakter.',
            'details.*.kegiatan_items.*.uraian_pendataan.min' => 'Uraian Pendataan minimal 150 karakter.',
            'details.*.kegiatan_items.required' => 'Tambahkan minimal satu Jenis Kegiatan.',
            'details.*.kegiatan_items.*.jam_mulai.required' => 'Jam mulai setiap Jenis Kegiatan wajib diisi.',
            'details.*.kegiatan_items.*.jam_selesai.required' => 'Jam selesai setiap Jenis Kegiatan wajib diisi.',
                        'details.*.output_jenis.required' => 'Pilih minimal satu jenis output yang sesuai dengan peran petugas.',
            'details.*.output_jenis.*.required' => 'Jenis output wajib dipilih.',
            'details.*.output_jumlah.*.integer' => 'Jumlah output harus berupa angka bulat.',
            'details.*.output_jumlah.*.min' => 'Jumlah output tidak boleh kurang dari 0.',
            'details.*.output_jumlah.*.max' => 'Jumlah output maksimal 1.000.000.',
            'permasalahan.required' => 'Uraian Permasalahan yang Dihadapi wajib diisi.',
            'permasalahan.min' => 'Uraian Permasalahan yang Dihadapi minimal 150 karakter.',
            'solusi.required' => 'Uraian Solusi Penyelesaian Masalah wajib diisi.',
            'solusi.min' => 'Uraian Solusi Penyelesaian Masalah minimal 150 karakter.',
            'foto.max' => 'Maksimal ' . self::MAX_PHOTOS . ' foto dokumentasi.',
            'foto.*.image' => 'File dokumentasi harus berupa gambar.',
            'foto.*.max' => 'Ukuran setiap foto maksimal 250 KB.',
            'foto.*.mimes' => 'Foto hanya boleh menggunakan format JPG atau PNG.',
        ]);

        $validatedMetadata = [];
        foreach ((array) $documentationMetadata as $fileIndex => $rawMetadata) {
            if ($rawMetadata === null || trim((string) $rawMetadata) === '') {
                continue;
            }
            $meta = json_decode((string) $rawMetadata, true);
            if (!is_array($meta)) {
                $this->validationError('foto', 'Metadata dokumentasi tidak valid. Silakan pilih foto kembali.');
            }
            $source = $meta['capture_source'] ?? null;
            if (!in_array($source, ['camera', 'gallery'], true)) {
                $this->validationError('foto', 'Sumber foto dokumentasi tidak valid.');
            }
            if ($source === 'camera') {
                $lat = filter_var($meta['latitude'] ?? null, FILTER_VALIDATE_FLOAT);
                $lng = filter_var($meta['longitude'] ?? null, FILTER_VALIDATE_FLOAT);
                $accuracy = filter_var($meta['gps_accuracy'] ?? null, FILTER_VALIDATE_FLOAT);
                $capturedAt = $meta['captured_at'] ?? null;
                if ($lat === false || $lat < -90 || $lat > 90 ||
                    $lng === false || $lng < -180 || $lng > 180 ||
                    $accuracy === false || $accuracy <= 0 ||
                    !is_string($capturedAt) || strtotime($capturedAt) === false ||
                    ($meta['captured_timezone'] ?? null) !== 'Asia/Jakarta') {
                    $this->validationError('foto', 'Data GPS atau waktu foto tidak valid. Silakan ambil foto kembali.');
                }
                $maxAccuracy = (float) config('sipacak.gps_max_accuracy', 50);
                if ($accuracy > $maxAccuracy) {
                    $this->validationError('foto', 'Akurasi GPS melebihi batas ' . $maxAccuracy . ' meter. Ambil lokasi kembali.');
                }
                foreach (['desa', 'kecamatan', 'kabupaten', 'provinsi'] as $addressKey) {
                    $value = $meta[$addressKey] ?? null;
                    $meta[$addressKey] = is_string($value) && trim($value) !== ''
                        ? mb_substr(trim(strip_tags($value)), 0, 120) : null;
                }
                foreach (['altitude', 'speed_kmh'] as $numberKey) {
                    $number = filter_var($meta[$numberKey] ?? null, FILTER_VALIDATE_FLOAT);
                    $meta[$numberKey] = ($number === false || abs($number) > 100000) ? null : round($number, 2);
                }
            }
            $validatedMetadata[$fileIndex] = $meta;
        }
        $data['dokumentasi_metadata'] = $validatedMetadata;
        $data['kategori_foto'] = $photoCategories;
        $data['kategori_dokumentasi'] = $existingPhotoCategories;

        $assignedScopes = $penugasan->wilayahScopes;

        $existingDetails = [];
        foreach ($data['details'] as $index => $detailData) {
            $assignedScopes = $penugasan->wilayahScopes;
            if (($detailData['jenis_data_wilayah'] ?? 'sls') === 'sls') {
                $villageIdForSls = (int) ($detailData['desa_kelurahan_id'] ?? 0);
                $slsIdForDetail = (int) ($detailData['sls_id'] ?? 0);
                $slsBelongsToVillage = MasterSls::where('id', $slsIdForDetail)
                    ->where('desa_kelurahan_id', $villageIdForSls)->exists();
                if (!$slsBelongsToVillage) {
                    $this->validationError("details.$index.sls_id", 'SLS harus sesuai dengan Desa/Kelurahan yang telah ditetapkan Admin.');
                }
                if (!empty($detailData['sub_sls_id']) && !MasterSubSls::where('id', (int) $detailData['sub_sls_id'])
                    ->where('sls_id', $slsIdForDetail)->exists()) {
                    $this->validationError("details.$index.sub_sls_id", 'Sub-SLS harus berasal dari SLS penugasan yang dipilih.');
                }
            }
            if ($assignedScopes->isNotEmpty()) {
                $villageId = (int) ($detailData['desa_kelurahan_id'] ?? 0);
                $isAllowed = $assignedScopes->contains(function ($scope) use ($detailData, $villageId) {
                    if ((int) $scope->desa_kelurahan_id !== $villageId) return false;
                    if (($detailData['jenis_data_wilayah'] ?? 'sls') === 'blok_sensus') return $scope->blok_sensus !== null && $this->normalizeName((string) ($detailData['blok_sensus'] ?? '')) === $this->normalizeName($scope->blok_sensus);
                    if ($scope->sub_sls_id) return (int) ($detailData['sub_sls_id'] ?? 0) === (int) $scope->sub_sls_id;
                    return (int) ($detailData['sls_id'] ?? 0) === (int) $scope->sls_id;
                });
                if (!$isAllowed) {
                    $this->validationError("details.$index.sub_sls_id", 'Lokasi yang dipilih berada di luar cakupan wilayah penugasan Anda.');
                }
            }
            $allowedOutputs = $penugasan->role === 'PPL' ? ['pemutakhiran', 'listing', 'pendataan'] : ['pendampingan', 'pemeriksaan'];
            $selectedOutputs = array_values(array_unique($detailData['output_jenis'] ?? []));
            if (!$selectedOutputs || array_diff($selectedOutputs, $allowedOutputs)) {
                $this->validationError("details.$index.output_jenis", 'Pilih minimal satu jenis output yang sesuai dengan peran petugas.');
            }
            // Kompatibilitas nilai lama listing: tetap dibaca, lalu dinormalisasi ke pemutakhiran.
            if ($penugasan->role === 'PPL' && in_array('listing', $selectedOutputs, true)) {
                $selectedOutputs = array_values(array_unique(array_map(fn ($key) => $key === 'listing' ? 'pemutakhiran' : $key, $selectedOutputs)));
            }
            $outputCounts = [];
            foreach ($selectedOutputs as $outputKey) {
                $rawCount = $detailData['output_jumlah'][$outputKey] ?? ($outputKey === 'pemutakhiran' ? ($detailData['output_jumlah']['listing'] ?? null) : null);
                if ($rawCount === null || $rawCount === '' || filter_var($rawCount, FILTER_VALIDATE_INT) === false || (int)$rawCount < 0) {
                    $this->validationError("details.$index.output_jumlah.$outputKey", 'Jumlah untuk setiap output yang dicentang wajib diisi dengan angka 0 atau lebih.');
                }
                $outputCounts[$outputKey] = (int)$rawCount;
            }
            if ($penugasan->role === 'PPL' && in_array('pemutakhiran', $selectedOutputs, true)) {
                $status = $detailData['status_pemutakhiran'] ?? null;
                if (!in_array($status, ['Belum', 'Sudah'], true)) {
                    $this->validationError("details.$index.status_pemutakhiran", 'Pilih status penyelesaian pemutakhiran.');
                }
                $outputCounts['status_pemutakhiran'] = $status;
            }
            $data['details'][$index]['output_rincian'] = $outputCounts;
            $data['details'][$index]['jumlah_responden'] = $outputCounts['pendataan'] ?? 0;
            $data['details'][$index]['jumlah_responden_diawasi'] = $outputCounts['pendampingan'] ?? 0;
            $data['details'][$index]['jumlah_dokumen_diperiksa'] = $outputCounts['pemeriksaan'] ?? 0;
            $outputLabels = [
                'pemutakhiran' => 'Pemutakhiran: ' . ($outputCounts['pemutakhiran'] ?? 0) . ' Rumah Tangga',
                'pendataan' => 'Pendataan: ' . ($outputCounts['pendataan'] ?? 0) . ' Responden',
                'pendampingan' => 'Pendampingan Pendataan Responden: ' . ($outputCounts['pendampingan'] ?? 0) . ' SLS/BS',
                'pemeriksaan' => 'Pemeriksaan Dokumen: ' . ($outputCounts['pemeriksaan'] ?? 0) . ' Responden',
            ];
            $data['details'][$index]['output_uraian'] = implode('; ', array_map(fn ($key) => $outputLabels[$key], $selectedOutputs));
            unset($data['details'][$index]['output_jenis'], $data['details'][$index]['output_jumlah'], $data['details'][$index]['status_pemutakhiran']);

            $items = array_values($detailData['kegiatan_items'] ?? []);
            if (!$items) $this->validationError("details.$index.kegiatan_items", 'Tambahkan minimal satu item Jenis Kegiatan.');
            $starts = []; $ends = []; $normalizedActivities = []; $descriptions = [];
            foreach ($items as $itemIndex => $item) {
                $startTime = $item['jam_mulai'] ?? ''; $endTime = $item['jam_selesai'] ?? '';
                if (!$startTime || !$endTime) $this->validationError("details.$index.kegiatan_items.$itemIndex.jam_mulai", 'Jam mulai dan selesai kegiatan wajib diisi.');
                if ($endTime <= $startTime) $this->validationError("details.$index.kegiatan_items.$itemIndex.jam_selesai", 'Jam selesai tidak boleh sama atau lebih awal daripada jam mulai.');
                if ($startTime < '13:00' && $endTime > '12:00') $this->validationError("details.$index.kegiatan_items.$itemIndex.jam_mulai", 'Kegiatan tidak boleh berlangsung pada waktu istirahat pukul 12.00–13.00.');
                $types = array_values(array_unique($item['jenis'] ?? []));
                if (!$types && !empty($item['uraian'])) { $types = ['pemutakhiran']; $item['uraian_pemutakhiran'] = $item['uraian']; }
                if (!$types || array_diff($types, ['pemutakhiran', 'pendataan'])) $this->validationError("details.$index.kegiatan_items.$itemIndex.jenis", 'Pilih Pemutakhiran dan/atau Pendataan untuk setiap kegiatan.');
                $normalized = ['jam_mulai' => $startTime, 'jam_selesai' => $endTime, 'jenis' => $types];
                foreach ($types as $type) {
                    $field = 'uraian_' . $type;
                    $prefix = $type === 'pemutakhiran' ? 'Melakukan pemutakhiran' : 'Melaksanakan Pendataan';
                    $description = trim((string)($item[$field] ?? ''));
                    $description = preg_replace('/^' . preg_quote($prefix, '/') . '\s*/iu', '', $description);
                    if (mb_strlen($description) < 150) $this->validationError("details.$index.kegiatan_items.$itemIndex.$field", 'Uraian ' . ucfirst($type) . ' minimal 150 karakter di luar awalan otomatis.');
                    $normalized[$field] = $prefix . ' ' . $description;
                    $descriptions[] = $normalized[$field];
                }
                $starts[] = $startTime; $ends[] = $endTime; $normalizedActivities[] = $normalized;
            }
            $data['details'][$index]['kegiatan_rincian'] = $normalizedActivities;
            $data['details'][$index]['kegiatan_jam_mulai'] = min($starts);
            $data['details'][$index]['kegiatan_jam_selesai'] = max($ends);
            $data['details'][$index]['kegiatan_uraian'] = implode("\n\n", $descriptions);
            unset($data['details'][$index]['kegiatan_items']);

            // Koordinasi opsional; setiap item aktif harus lengkap dan terstruktur.
            $rawCoordination = array_values($detailData['koordinasi_items'] ?? []);
            $coordinationItems = []; $coordinationStarts = []; $coordinationEnds = []; $coordinationDescriptions = [];
            foreach ($rawCoordination as $coordIndex => $coord) {
                $types = array_values(array_unique($coord['jenis_uraian'] ?? []));
                $jabatan = trim((string)($coord['jabatan'] ?? $coord['pihak'] ?? ''));
                $hasAny = $jabatan !== '' || !empty($coord['jam_mulai']) || !empty($coord['jam_selesai']) || $types !== [];
                foreach (['tujuan','informasi','hasil','kesepakatan'] as $type) if (trim((string)($coord['uraian_'.$type] ?? '')) !== '') $hasAny = true;
                if (!$hasAny) continue;
                if (empty($coord['jam_mulai']) || empty($coord['jam_selesai']) || !in_array($jabatan, ['Camat','Kepala Desa','Lurah','Ketua SLS'], true) || !$types) {
                    $this->validationError("details.$index.koordinasi_items.$coordIndex.jabatan", 'Lengkapi jam mulai, jam selesai, jabatan, dan minimal satu jenis uraian koordinasi.');
                }
                if ($coord['jam_selesai'] <= $coord['jam_mulai']) $this->validationError("details.$index.koordinasi_items.$coordIndex.jam_selesai", 'Jam selesai koordinasi harus setelah jam mulai.');
                if ($coord['jam_mulai'] < '13:00' && $coord['jam_selesai'] > '12:00') $this->validationError("details.$index.koordinasi_items.$coordIndex.jam_mulai", 'Koordinasi tidak boleh berlangsung pada waktu istirahat pukul 12.00–13.00.');
                $normalized = ['jam_mulai' => $coord['jam_mulai'], 'jam_selesai' => $coord['jam_selesai'], 'jabatan' => $jabatan, 'jenis_uraian' => $types];
                foreach ($types as $type) {
                    $description = trim((string)($coord['uraian_'.$type] ?? ''));
                    if ($description === '') $this->validationError("details.$index.koordinasi_items.$coordIndex.uraian_$type", 'Uraian ' . $type . ' wajib diisi karena checkbox dipilih.');
                    $normalized['uraian_'.$type] = $description;
                    $coordinationDescriptions[] = $jabatan . ': ' . $description;
                }
                $coordinationStarts[] = $coord['jam_mulai']; $coordinationEnds[] = $coord['jam_selesai']; $coordinationItems[] = $normalized;
            }
            $data['details'][$index]['koordinasi_rincian'] = $coordinationItems;
            $data['details'][$index]['koordinasi_jam_mulai'] = $coordinationStarts ? min($coordinationStarts) : null;
            $data['details'][$index]['koordinasi_jam_selesai'] = $coordinationEnds ? max($coordinationEnds) : null;
            $data['details'][$index]['koordinasi_uraian'] = $coordinationDescriptions ? implode("\n\n", $coordinationDescriptions) : null;
            unset($data['details'][$index]['koordinasi_items']);

            foreach (['perjalanan' => 'Perjalanan'] as $prefix => $label) {
                if (($detailData[$prefix . '_jam_mulai'] ?? '') && ($detailData[$prefix . '_jam_selesai'] ?? '') && $detailData[$prefix . '_jam_selesai'] < $detailData[$prefix . '_jam_mulai']) {
                    $this->validationError("details.$index.{$prefix}_jam_selesai", "Jam selesai {$label} tidak boleh lebih awal daripada jam mulai.");
                }
                if (($detailData[$prefix . '_jam_mulai'] ?? '') && ($detailData[$prefix . '_jam_selesai'] ?? '') && $detailData[$prefix . '_jam_mulai'] < '13:00' && $detailData[$prefix . '_jam_selesai'] > '12:00') {
                    $this->validationError("details.$index.{$prefix}_jam_mulai", "{$label} tidak boleh berlangsung pada waktu istirahat pukul 12.00–13.00.");
                }
            }

            // Validasi server-side: setiap rentang waktu dalam satu detail wilayah harus unik/tidak overlap.
            // Rentang yang hanya bersinggungan (mis. 07:00-08:00 dan 08:00-09:00) tetap diperbolehkan.
            $timeIntervals = [];
            $journeyStart = $detailData['perjalanan_jam_mulai'] ?? null;
            $journeyEnd = $detailData['perjalanan_jam_selesai'] ?? null;
            if ($journeyStart && $journeyEnd && $journeyEnd > $journeyStart) {
                $timeIntervals[] = ['start' => $journeyStart, 'end' => $journeyEnd, 'label' => 'Perjalanan', 'path' => "details.$index.perjalanan_jam_mulai"];
            }
            foreach ($items as $itemIndex => $item) {
                $startTime = $item['jam_mulai'] ?? null;
                $endTime = $item['jam_selesai'] ?? null;
                if ($startTime && $endTime && $endTime > $startTime) {
                    $timeIntervals[] = ['start' => $startTime, 'end' => $endTime, 'label' => 'Kegiatan ' . ($itemIndex + 1), 'path' => "details.$index.kegiatan_items.$itemIndex.jam_mulai"];
                }
            }
            foreach ($coordinationItems as $coordIndex => $coord) {
                $startTime = $coord['jam_mulai'] ?? null;
                $endTime = $coord['jam_selesai'] ?? null;
                if ($startTime && $endTime && $endTime > $startTime) {
                    $timeIntervals[] = ['start' => $startTime, 'end' => $endTime, 'label' => 'Koordinasi ' . ($coordIndex + 1), 'path' => "details.$index.koordinasi_items.$coordIndex.jam_mulai"];
                }
            }
            for ($timeIndex = 0; $timeIndex < count($timeIntervals); $timeIndex++) {
                for ($otherIndex = $timeIndex + 1; $otherIndex < count($timeIntervals); $otherIndex++) {
                    $first = $timeIntervals[$timeIndex];
                    $second = $timeIntervals[$otherIndex];
                    if ($first['start'] < $second['end'] && $first['end'] > $second['start']) {
                        $this->validationError($second['path'], 'Jam ' . $second['label'] . ' (' . $second['start'] . '–' . $second['end'] . ') bertabrakan dengan ' . $first['label'] . ' (' . $first['start'] . '–' . $first['end'] . '). Silakan pilih rentang waktu yang berbeda.');
                    }
                }
            }
            $detail = null;
            if (!empty($detailData['id'])) {
                $detailQuery = DetailProgress::where('id', $detailData['id'])
                    ->whereHas('progress', fn ($query) => $query->where('penugasan_id', $penugasan->id));
                if ($currentProgress) {
                    $detailQuery->where('progress_id', $currentProgress->id);
                }
                $detail = $detailQuery->with('dokumentasi')->first();
                if (!$detail) {
                    $this->validationError("details.$index.id", 'Detail lokasi yang diedit tidak ditemukan pada progress ini.');
                }
            }

            $existingDetails[$index] = $detail;

            if (($detailData['jenis_data_wilayah'] ?? 'sls') === 'sls') {
                if (empty($detailData['desa_kelurahan_id']) || empty($detailData['sls_id'])) {
                    $this->validationError("details.$index.sls_id", 'Pilih Desa/Kelurahan dan SLS terlebih dahulu.');
                }

                $village = MasterDesaKelurahan::where('id', $detailData['desa_kelurahan_id'])
                    ->where('kecamatan_id', $penugasan->kecamatan_id)
                    ->where('jenis_wilayah', $detailData['jenis_wilayah'])
                    ->first();
                if (!$village) {
                    $this->validationError("details.$index.desa_kelurahan_id", 'Desa/Kelurahan tidak sesuai dengan kecamatan penugasan.');
                }

                $sls = MasterSls::where('id', $detailData['sls_id'])
                    ->where('desa_kelurahan_id', $village->id)->first();
                if (!$sls) {
                    $this->validationError("details.$index.sls_id", 'SLS tidak sesuai dengan Desa/Kelurahan yang dipilih.');
                }

                $availableSubs = MasterSubSls::where('sls_id', $sls->id)->get();
                $sub = !empty($detailData['sub_sls_id'])
                    ? $availableSubs->firstWhere('id', (int) $detailData['sub_sls_id'])
                    : null;
                if ($availableSubs->isNotEmpty() && !$sub) {
                    $this->validationError("details.$index.sub_sls_id", 'Pilih Sub-SLS karena tersedia untuk SLS ini.');
                }
                if (!empty($detailData['sub_sls_id']) && !$sub) {
                    $this->validationError("details.$index.sub_sls_id", 'Sub-SLS tidak sesuai dengan SLS yang dipilih.');
                }

                $data['details'][$index]['desa_kelurahan_id'] = $village->id;
                $data['details'][$index]['sls_id'] = $sls->id;
                $data['details'][$index]['sub_sls_id'] = $sub?->id;
                $data['details'][$index]['desa'] = $village->nama_wilayah;
                $data['details'][$index]['sls'] = $sls->nmsls . ($sub ? ' / ' . $sub->nmsubsls : '');
                $data['details'][$index]['jenis_wilayah'] = $village->jenis_wilayah;
                $data['details'][$index]['blok_sensus'] = null;
            } else {
                $sourceVillage = trim((string) ($detailData['desa'] ?? ''));
                $blockCode = trim((string) ($detailData['blok_sensus'] ?? ''));
                $allowedRow = collect($this->blockSensusRows($penugasan->kecamatan->nama_kecamatan))->first(
                    fn ($row) => $this->normalizeName($row['desa']) === $this->normalizeName($sourceVillage)
                        && $this->normalizeName($row['blok_sensus']) === $this->normalizeName($blockCode)
                );
                if (!$allowedRow) {
                    $this->validationError("details.$index.blok_sensus", 'Blok Sensus tidak tersedia untuk kecamatan dan desa yang dipilih.');
                }

                $aliases = $this->villageAliases();
                $canonical = $aliases[mb_strtoupper($sourceVillage)] ?? $sourceVillage;
                $masterVillages = MasterDesaKelurahan::where('kecamatan_id', $penugasan->kecamatan_id)->get();
                $village = $masterVillages->first(fn ($item) => $this->normalizeName($item->nama_wilayah) === $this->normalizeName($canonical));

                $data['details'][$index]['desa_kelurahan_id'] = $village?->id;
                $data['details'][$index]['jenis_wilayah'] = $village?->jenis_wilayah ?? 'desa';
                $data['details'][$index]['sls_id'] = null;
                $data['details'][$index]['sub_sls_id'] = null;
                $data['details'][$index]['desa'] = $allowedRow['desa'];
                $data['details'][$index]['sls'] = $allowedRow['blok_sensus'];
                $data['details'][$index]['blok_sensus'] = $allowedRow['blok_sensus'];
            }
        }

        // Dokumentasi bersifat per hari: semua foto disimpan pada detail pertama.
        $deleteIds = array_values(array_unique(array_map('intval', $data['hapus_dokumentasi'] ?? [])));
        $existingPhotos = 0;
        $ownedPhotos = collect();
        if ($currentProgress) {
            $ownedPhotos = Dokumentasi::whereHas('detail', fn ($query) => $query->where('progress_id', $currentProgress->id))
                ->get(['id', 'kategori_dokumentasi']);
            $ownedIds = $ownedPhotos->pluck('id')->all();
            $existingPhotos = count($ownedIds);
            if (array_diff($deleteIds, $ownedIds) !== []) {
                $this->validationError('hapus_dokumentasi', 'Foto yang akan dihapus tidak sesuai dengan progress ini.');
            }
        } elseif ($deleteIds !== []) {
            $this->validationError('hapus_dokumentasi', 'Foto yang akan dihapus tidak sesuai dengan progress ini.');
        }
        $remaining = max(0, $existingPhotos - count($deleteIds)) + count($data['foto'] ?? []);
        if ($remaining > self::MAX_PHOTOS) {
            $this->validationError('foto', 'Maksimal ' . self::MAX_PHOTOS . ' foto dokumentasi, termasuk foto yang sudah tersimpan.');
        }
        if ($remaining < 1) {
            $this->validationError('foto', 'Tambahkan minimal 1 foto dokumentasi.');
        }

        // Syarat dokumentasi wajib dihitung dari foto tersimpan yang dipertahankan
        // ditambah foto baru; foto yang ditandai hapus tidak ikut dihitung.
        $deletedLookup = array_fill_keys($deleteIds, true);
        $categoryCounts = ['kepala_desa' => 0, 'ketua_sls' => 0, 'responden' => 0];
        foreach ($ownedPhotos as $photo) {
            if (isset($deletedLookup[(int) $photo->id])) continue;
            $category = (string) ($photo->kategori_dokumentasi ?? '');
            if (array_key_exists($category, $categoryCounts)) $categoryCounts[$category]++;
        }
        foreach (($data['foto'] ?? []) as $fileIndex => $file) {
            $category = (string) ($data['kategori_foto'][$fileIndex] ?? '');
            if (array_key_exists($category, $categoryCounts)) $categoryCounts[$category]++;
        }
        foreach (['kepala_desa' => 1, 'ketua_sls' => 1, 'responden' => 3] as $category => $minimum) {
            if ($categoryCounts[$category] < $minimum) {
                $labels = ['kepala_desa' => 'Kepala Desa/Lurah', 'ketua_sls' => 'Ketua SLS/RT', 'responden' => 'Responden'];
                $this->validationError('foto', 'Dokumentasi ' . $labels[$category] . ' wajib minimal ' . $minimum . ' foto. Saat ini baru ' . $categoryCounts[$category] . ' foto. Foto lama tetap dihitung selama tidak dihapus.');
            }
        }

        foreach ($data['details'] as $index => $detailData) {
            $existingDetail = $existingDetails[$index] ?? null;
            $keluarga = (int) ($detailData['assignment_keluarga'] ?? $existingDetail?->assignment_keluarga ?? 0);
            $usaha = (int) ($detailData['assignment_usaha'] ?? $existingDetail?->assignment_usaha ?? 0);
            $usahaKeluarga = (int) ($detailData['assignment_usaha_dengan_keluarga'] ?? $existingDetail?->assignment_usaha_dengan_keluarga ?? 0);
            $data['details'][$index]['assignment_keluarga'] = $keluarga;
            $data['details'][$index]['assignment_usaha'] = $usaha;
            $data['details'][$index]['assignment_usaha_dengan_keluarga'] = $usahaKeluarga;
            $data['details'][$index]['jumlah_assignment'] = $keluarga + $usaha + $usahaKeluarga;

            // Rentang jam gabungan (dipakai LPD, kwitansi, dan monitoring) diturunkan dari 3 kegiatan.
            $starts = array_filter([$detailData['perjalanan_jam_mulai'] ?? null, $detailData['koordinasi_jam_mulai'] ?? null, $data['details'][$index]['kegiatan_jam_mulai'] ?? null]);
            $ends = array_filter([$detailData['perjalanan_jam_selesai'] ?? null, $detailData['koordinasi_jam_selesai'] ?? null, $data['details'][$index]['kegiatan_jam_selesai'] ?? null]);
            $data['details'][$index]['jam_mulai'] = min($starts);
            $data['details'][$index]['jam_selesai'] = max($ends);

            // Permasalahan dan solusi diisi sekali per hari, disalin ke setiap detail agar LPD per SLS tetap lengkap.
            $data['details'][$index]['permasalahan_uraian'] = trim((string) ($data['permasalahan'] ?? '')) ?: null;
            $data['details'][$index]['pemecahan_masalah'] = trim((string) $data['solusi']);
        }

        return $data;
    }

    private function validationError(string $key, string $message): never
    {
        throw ValidationException::withMessages([$key => $message]);
    }

    private function blockSensusRows(string $district): array
    {
        $path = database_path('data/blok_sensus_ogan_ilir.json');
        if (!is_file($path)) {
            return [];
        }

        $rows = json_decode(file_get_contents($path), true) ?: [];

        return array_values(array_filter($rows, fn ($row) => mb_strtolower(trim($row['kecamatan'] ?? '')) === mb_strtolower(trim($district))));
    }

    private function villageAliases(): array
    {
        return [
            'PULAU KABAL' => 'Pulau Kabai',
            'SUAK BATOK' => 'Soak Batok',
            'SERIBANDING' => 'Sribanding',
            'JAGALANA' => 'Jagalano',
        ];
    }

    private function normalizeName(string $value): string
    {
        return preg_replace('/[^A-Z0-9]/', '', mb_strtoupper(trim($value)));
    }

    private function syncDetails(ProgressHarian $day, array $data, Penugasan $assignment, bool $editing = false, ?array &$uploadedPaths = null, bool $preserveOtherDetails = false): void
    {
        $keep = [];
        $first = null;

        foreach ($data['details'] as $row) {
            $id = $row['id'] ?? null;
            unset($row['id']);

            if ($id) {
                $detail = $day->details()->findOrFail($id);
                $detail->update($row);
            } else {
                $detail = $day->details()->create($row);
            }
            $keep[] = $detail->id;
            $first ??= $detail;
        }

        // Dokumentasi per hari: hapus foto yang ditandai, lalu simpan foto baru pada detail pertama.
        $deleteIds = array_values(array_unique(array_map('intval', $data['hapus_dokumentasi'] ?? [])));
        if ($deleteIds) {
            $photos = Dokumentasi::whereIn('id', $deleteIds)
                ->whereHas('detail', fn ($query) => $query->where('progress_id', $day->id))
                ->get();
            foreach ($photos as $photo) {
                Storage::disk('local')->delete($photo->file_path);
                $photo->delete();
            }
        }

        if ($editing) {
            foreach (($data['kategori_dokumentasi'] ?? []) as $photoId => $category) {
                Dokumentasi::where('id', (int) $photoId)
                    ->whereHas('detail', fn ($query) => $query->where('progress_id', $day->id))
                    ->update(['kategori_dokumentasi' => $category]);
            }
            // Pada edit per-SLS, detail SLS lain pada tanggal yang sama wajib dipertahankan.
            if (!$preserveOtherDetails) {
                $removed = $day->details()->whereNotIn('id', $keep)->get();
                foreach ($removed as $detail) {
                    if ($first) { $detail->dokumentasi()->update(['detail_progress_id' => $first->id]); }
                    $detail->delete();
                }
            }
        }

        foreach ($data['foto'] ?? [] as $fileIndex => $file) {
            $path = $file->store('sipacak/dokumentasi/' . $assignment->id, 'local');
            if ($uploadedPaths !== null) {
                $uploadedPaths[] = $path;
            }
            try {
                $meta = $data['dokumentasi_metadata'][$fileIndex] ?? ['capture_source' => 'gallery'];
                $isCamera = ($meta['capture_source'] ?? 'gallery') === 'camera';
                $first->dokumentasi()->create([
                    'nama_file' => $file->getClientOriginalName(),
                    'file_path' => $path,
                    'mime_type' => $file->getMimeType(),
                    'ukuran' => $file->getSize(),
                    'latitude' => $isCamera ? $meta['latitude'] : null,
                    'longitude' => $isCamera ? $meta['longitude'] : null,
                    'gps_accuracy' => $isCamera ? $meta['gps_accuracy'] : null,
                    'captured_at' => $isCamera ? \Illuminate\Support\Carbon::parse($meta['captured_at']) : null,
                    'captured_timezone' => $isCamera ? 'Asia/Jakarta' : null,
                    'server_received_at' => now(),
                    'capture_source' => $meta['capture_source'] ?? 'gallery',
                    'kategori_dokumentasi' => $data['kategori_foto'][$fileIndex] ?? null,
                    'desa' => $isCamera ? ($meta['desa'] ?? null) : null,
                    'kecamatan' => $isCamera ? ($meta['kecamatan'] ?? null) : null,
                    'kabupaten' => $isCamera ? ($meta['kabupaten'] ?? null) : null,
                    'provinsi' => $isCamera ? ($meta['provinsi'] ?? null) : null,
                    'altitude' => $isCamera ? ($meta['altitude'] ?? null) : null,
                    'speed_kmh' => $isCamera ? ($meta['speed_kmh'] ?? null) : null,
                ]);
            } catch (\Throwable $exception) {
                Storage::disk('local')->delete($path);
                throw $exception;
            }
        }
    }

    private function syncSelections(ProgressHarian $progress): void
    {
        $progress->uraian()->delete();
        $progress->permasalahan()->delete();
        if (!in_array($progress->penugasan->kegiatan->tujuan_akhir, ['lpd', 'keduanya'], true)) {
            return;
        }

        $details = $progress->details()->with(['uraian', 'permasalahan'])->get();
        $uraianRows = $details->flatMap(fn ($detail) => $detail->uraian)->unique('uraian_id');
        $problemRows = $details->flatMap(fn ($detail) => $detail->permasalahan)->unique('permasalahan_id');

        foreach ($uraianRows as $item) {
            $progress->uraian()->create(['uraian_id' => $item->uraian_id, 'keterangan_lainnya' => $item->keterangan_lainnya]);
        }
        foreach ($problemRows as $item) {
            $progress->permasalahan()->create(['permasalahan_id' => $item->permasalahan_id, 'keterangan_lainnya' => $item->keterangan_lainnya]);
        }
    }

    private function refreshAutomaticLpd(Penugasan $assignment, ProgressHarian $progress): void
    {
        $assignment->loadMissing('kegiatan');
        if (!in_array($assignment->kegiatan->tujuan_akhir, ['lpd', 'keduanya'], true)) {
            return;
        }

        try {
            app(DocumentService::class)->lpd(
                $assignment->fresh()->load('petugas.user', 'kegiatan', 'kecamatan'),
                $progress->fresh()
            );
        } catch (\Throwable $exception) {
            Log::error('Pembuatan LPD otomatis gagal setelah progress disimpan.', [
                'penugasan_id' => $assignment->id,
                'progress_id' => $progress->id,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    private function invalidateDocs(Penugasan $assignment, array $dates): void
    {
        foreach (array_unique($dates) as $date) {
            foreach ([
                Lpd::where('penugasan_id', $assignment->id)->whereDate('tanggal', $date)->first(),
                Kwitansi::where('penugasan_id', $assignment->id)->whereDate('tanggal', $date)->first(),
            ] as $document) {
                if ($document) {
                    if ($document->file_pdf) {
                        Storage::disk('local')->delete($document->file_pdf);
                    }
                    $document->delete();
                }
            }
        }
    }

    private function audit(Request $request, string $action, ProgressHarian $progress, $before, $after): void
    {
        ActivityLog::create([
            'user_id' => $request->user()->id,
            'aksi' => $action,
            'entitas' => 'progress_harian',
            'entitas_id' => $progress->id,
            'data_sebelum' => $before,
            'data_sesudah' => $after,
            'ip_address' => $request->ip(),
        ]);
    }

    public function documentation(Penugasan $penugasan, Dokumentasi $document)
    {
        $this->owned($penugasan);
        abort_unless($document->detail()->whereHas('progress', fn ($query) => $query->where('penugasan_id', $penugasan->id))->exists(), 404);
        abort_unless(Storage::disk('local')->exists($document->file_path), 404);

        return Storage::disk('local')->response($document->file_path, $document->nama_file, [
            'Content-Type' => $document->mime_type,
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    public function destroy(Request $request, Penugasan $penugasan, ProgressHarian $progress)
    {
        $this->owned($penugasan);
        if (!request()->routeIs('admin.*')) {
            $this->ensureOpen($penugasan);
        }
        abort_unless($progress->penugasan_id === $penugasan->id, 404);
        $before = $progress->load('details')->toArray();
        $date = $progress->tanggal->toDateString();

        DB::transaction(function () use ($progress, $penugasan, $date) {
            foreach ($progress->details()->with('dokumentasi')->get() as $detail) {
                foreach ($detail->dokumentasi as $photo) {
                    Storage::disk('local')->delete($photo->file_path);
                }
            }
            $progress->delete();
            $this->invalidateDocs($penugasan, [$date]);
        });

        $this->audit($request, 'delete', $progress, $before, null);

        return back()->with('status', 'Progress dihapus.');
    }
}
