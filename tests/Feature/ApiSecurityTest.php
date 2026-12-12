<?php

namespace Tests\Feature;

use App\Models\Pegawai;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_routes_require_jwt_authentication(): void
    {
        $this->postJson('/api/reports')->assertUnauthorized();
        $this->getJson('/api/reports')->assertUnauthorized();
    }

    public function test_attendance_routes_require_jwt_authentication(): void
    {
        $this->postJson('/api/attendance')->assertUnauthorized();
        $this->getJson('/api/attendance')->assertUnauthorized();
    }

    public function test_login_accepts_valid_staf_credentials(): void
    {
        $pegawai = Pegawai::create([
            'Id_Pegawai' => 'STF001',
            'Nama_Pegawai' => 'Penguji Staf',
            'Jabatan' => 'Staf',
            'password' => bcrypt('password'),
        ]);

        $response = $this->postJson('/api/auth/login', [
            'Id_Pegawai' => $pegawai->Id_Pegawai,
            'password' => 'password',
        ]);

        $response->assertOk()->assertJsonStructure(['access_token', 'pegawai']);
    }

    public function test_login_rejects_non_staf_credentials(): void
    {
        $pegawai = Pegawai::create([
            'Id_Pegawai' => 'IT001',
            'Nama_Pegawai' => 'Penguji IT',
            'Jabatan' => 'Staf IT',
            'password' => bcrypt('password'),
        ]);

        $response = $this->postJson('/api/auth/login', [
            'Id_Pegawai' => $pegawai->Id_Pegawai,
            'password' => 'password',
        ]);

        $response->assertForbidden()
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('message', 'Aplikasi mobile hanya dapat digunakan oleh staf.');
    }
}
