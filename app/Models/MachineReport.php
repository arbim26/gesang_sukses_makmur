<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MachineReport extends Model
{
    protected $table = 'machine_reports';

    protected $fillable = [
        'report_code',
        'id_pegawai',
        'machine_name',
        'shift',
        'machine_status',
        'notes',
        'has_photo',
        'photo_path',
        'reported_at',
    ];

    protected $casts = [
        'has_photo'   => 'boolean',
        'reported_at' => 'datetime',
    ];

    // ── Relasi ──────────────────────────────────────────────────────────────

    /**
     * Operator / pegawai yang membuat laporan ini.
     */
    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'id_pegawai', 'Id_Pegawai');
    }

    // ── Scope ───────────────────────────────────────────────────────────────

    /**
     * Filter berdasarkan status mesin, e.g. MachineReport::status('Rusak').
     */
    public function scopeStatus($query, string $status)
    {
        return $query->where('machine_status', $status);
    }

    /**
     * Filter berdasarkan shift, e.g. MachineReport::shift('Pagi').
     */
    public function scopeShift($query, string $shift)
    {
        return $query->where('shift', $shift);
    }

    // ── Accessor ────────────────────────────────────────────────────────────

    /**
     * Warna badge untuk status mesin (bg, text).
     * Digunakan di Blade agar logika tidak berulang di setiap view.
     *
     * @return array{0: string, 1: string}
     */
    public function getStatusColorAttribute(): array
    {
        return match ($this->machine_status) {
            'Normal'  => ['#d1fae5', '#065f46'],
            'Rusak'   => ['#fee2e2', '#991b1b'],
            'Service' => ['#fef3c7', '#92400e'],
            default   => ['#f3f4f6', '#374151'],
        };
    }
}