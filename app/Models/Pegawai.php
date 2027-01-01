<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;
use Tymon\JWTAuth\Contracts\JWTSubject;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Pegawai extends Authenticatable implements JWTSubject
{
    use Notifiable;

    protected $table = 'pegawais';
    protected $primaryKey = 'Id_Pegawai';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['Id_Pegawai', 'Nama_Pegawai', 'Jabatan', 'password', 'fcm_token', 'shift_id'];
    protected $hidden = ['password', 'remember_token', 'fcm_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims()
    {
        return [
            'jabatan' => $this->Jabatan,
        ];
    }

    public function getRole(): string
    {
        return strtolower(str_replace(' ', '_', trim($this->Jabatan ?? 'staff')));
    }

    public function isSuperAdmin(): bool
    {
        return in_array($this->Jabatan, ['Sekretaris', 'Staf IT', 'Manajer'], true);
    }

    public function isDireksi(): bool
    {
        return $this->Jabatan === 'Direksi';
    }

    public function invoicesSebagaiCEO()
    {
        return $this->hasMany(Invoice::class, 'Id_CEO', 'Id_Pegawai');
    }

    public function invoicesSebagaiSekretaris()
    {
        return $this->hasMany(Invoice::class, 'Id_Sekretaris', 'Id_Pegawai');
    }

    public function suratJalans()
    {
        return $this->hasMany(SuratJalan::class, 'Id_Supir', 'Id_Pegawai');
    }

    public function hasJabatan(string ...$jabatan): bool
    {
        return in_array(
            strtolower(trim($this->Jabatan ?? '')),
            array_map(fn($j) => strtolower(trim($j)), $jabatan)
        );
    }

    public function absensis()
    {
        return $this->hasMany(\App\Models\Absensi::class, 'Id_Pegawai', 'Id_Pegawai');
    }

    public function shift()
    {
        return $this->belongsTo(Shift::class);
    }
}
