<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Absensi extends Model
{
    protected $table = 'absensis';

    protected $fillable = [
        'Id_Pegawai',
        'tipe',
        // Fix: izinkan shift tersimpan melalui Absensi::create().
        'shift',
        'waktu',
        'foto_path',
        'foto_wajah_path',
        'foto_kerja_path',
        'latitude',
        'longitude',
        'keterangan',
    ];

    protected $casts = [
        'waktu'     => 'datetime',
        'latitude'  => 'decimal:7',
        'longitude' => 'decimal:7',
    ];

    // ── Relasi ──────────────────────────────────────────────────────────────

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'Id_Pegawai', 'Id_Pegawai');
    }

    // ── Accessor ────────────────────────────────────────────────────────────

    /** URL foto lengkap (null jika tidak ada foto). */
    public function getFotoUrlAttribute(): ?string
    {
        return $this->foto_path
            ? asset('storage/' . $this->foto_path)
            : null;
    }
}
