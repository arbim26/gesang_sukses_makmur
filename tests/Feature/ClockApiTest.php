<?php

namespace Tests\Feature;

use App\Models\Pegawai;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class ClockApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        config([
            'app.attendance_latitude' => -6.2,
            'app.attendance_longitude' => 106.816666,
            'app.attendance_radius_meters' => 100,
        ]);
        Carbon::setTestNow(Carbon::parse('2027-01-04 17:00', 'Asia/Jakarta'));

        $pegawai = Pegawai::create([
            'Id_Pegawai' => 'STF001', 'Nama_Pegawai' => 'Penguji',
            'Jabatan' => 'Staf', 'password' => 'password',
        ]);
        $this->withToken(JWTAuth::fromUser($pegawai));
    }

    private function payload(array $override = []): array
    {
        $photo = fn () => UploadedFile::fake()->create('foto.jpg', 100, 'image/jpeg');

        return $override + [
            'selfie_photo' => $photo(), 'machine_photo' => $photo(), 'machine_note' => 'Aman',
            'latitude' => -6.2, 'longitude' => 106.816666, 'is_mock' => 'false',
        ];
    }

    private function send(array $override = [], string $url = '/api/clock-out')
    {
        return $this->post($url, $this->payload($override), ['Accept' => 'application/json']);
    }

    public function test_clock_out_saves_attendance_and_report(): void
    {
        $this->send()->assertCreated()->assertJsonStructure(['selfie_photo_url', 'machine_photo_url']);

        $this->assertDatabaseCount('absensis', 1);
        $this->assertDatabaseCount('machine_reports', 1);
        $this->assertCount(2, Storage::disk('public')->allFiles('absensi'));
    }

    public function test_rejections(): void
    {
        $this->send(['is_mock' => '1'])->assertStatus(422)
            ->assertJsonPath('message', 'Terdeteksi lokasi palsu (Fake GPS).');
        $this->send(['latitude' => -6.21])->assertStatus(422)->assertJsonPath('allowed_radius_meters', 100);
        $this->send([], '/api/clock-in')->assertStatus(422);

        $this->assertDatabaseCount('absensis', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_clock_in(): void
    {
        Carbon::setTestNow(Carbon::parse('2027-01-04 08:00', 'Asia/Jakarta'));
        $this->withToken(JWTAuth::fromUser(Pegawai::find('STF001')));
        $this->send([], '/api/clock-in')->assertCreated();
    }

    public function test_failed_report_rolls_back_and_removes_photos(): void
    {
        \App\Models\MachineReport::creating(fn () => throw new \RuntimeException('boom'));

        $this->send()->assertStatus(500);

        $this->assertDatabaseCount('absensis', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }
}
