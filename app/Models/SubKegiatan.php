<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubKegiatan extends Model
{
    protected $table = 'sub_kegiatan';

    protected $fillable = [
        'kegiatan_id', 'nama_sub_kegiatan', 'kode_sub_kegiatan',
        'tanggal_mulai', 'tanggal_selesai', 'status', 'deskripsi',
    ];

    protected function casts(): array
    {
        return ['tanggal_mulai' => 'date', 'tanggal_selesai' => 'date'];
    }

    public function kegiatan(): BelongsTo
    {
        return $this->belongsTo(Kegiatan::class);
    }

    public function penugasan(): HasMany
    {
        return $this->hasMany(Penugasan::class, 'sub_kegiatan_id');
    }
}
