<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PenugasanWilayah extends Model
{
    protected $table = 'penugasan_wilayah';
    protected $fillable = ['penugasan_id', 'desa_kelurahan_id', 'sls_id', 'sub_sls_id', 'blok_sensus'];

    public function penugasan(): BelongsTo { return $this->belongsTo(Penugasan::class); }
    public function desaKelurahan(): BelongsTo { return $this->belongsTo(MasterDesaKelurahan::class, 'desa_kelurahan_id'); }
    public function sls(): BelongsTo { return $this->belongsTo(MasterSls::class, 'sls_id'); }
    public function subSls(): BelongsTo { return $this->belongsTo(MasterSubSls::class, 'sub_sls_id'); }
}
