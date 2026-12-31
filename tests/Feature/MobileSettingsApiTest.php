<?php

namespace Tests\Feature;

use App\Models\Pegawai;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class MobileSettingsApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_endpoints_require_jwt(): void
    {
        $this->postJson('/api/fcm-token')->assertUnauthorized();
        $this->getJson('/api/attendance-settings')->assertUnauthorized();
    }

    public function test_fcm_token_and_settings(): void
    {
        $pegawai = Pegawai::create([
            'Id_Pegawai' => 'STF001',
            'Nama_Pegawai' => 'Penguji',
            'Jabatan' => 'Staf',
            'password' => 'password',
        ]);
        $this->withToken(JWTAuth::fromUser($pegawai));

        $this->postJson('/api/fcm-token', [])->assertUnprocessable();
        $this->postJson('/api/fcm-token', ['fcm_token' => 'abc:123'])->assertOk();
        $this->assertDatabaseHas('pegawais', ['Id_Pegawai' => 'STF001', 'fcm_token' => 'abc:123']);

        config(['app.attendance_latitude' => '-6.2', 'app.attendance_longitude' => '106.8']);
        $this->getJson('/api/attendance-settings')
            ->assertOk()
            ->assertJsonPath('office_lat', -6.2)
            ->assertJsonPath('clock_in_start', '07:30');
    }
}
