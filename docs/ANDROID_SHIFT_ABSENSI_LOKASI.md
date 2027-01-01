# Dokumentasi Shift, Absensi, dan Lokasi untuk Android

Dokumen ini menjadi acuan penyesuaian aplikasi Android `ShiftSnap` terhadap backend Laravel saat ini.

## 1. Base URL dan autentikasi

Gunakan base URL aplikasi, misalnya:

```text
https://domain-aplikasi/api
```

Endpoint yang dilindungi JWT memakai header:

```http
Authorization: Bearer <access_token>
Accept: application/json
```

Login:

```http
POST /api/auth/login
Content-Type: application/json
```

```json
{
  "Id_Pegawai": "PGW001",
  "password": "password"
}
```

Saat ini aplikasi mobile hanya menerima pegawai dengan jabatan `Staf`. Token JWT wajib dikirim pada semua endpoint `clock-in`, `clock-out`, dan pengaturan absensi.

## 2. Sinkronkan pengaturan sebelum absen

```http
GET /api/attendance-settings
Authorization: Bearer <access_token>
Accept: application/json
```

Contoh respons:

```json
{
  "office_lat": -7.250445,
  "office_lng": 112.768845,
  "allowed_radius_meters": 150,
  "shift": "Pagi",
  "clock_in_start": "07:30",
  "clock_in_end": "08:30",
  "clock_out_start": "16:30",
  "clock_out_end": "18:00"
}
```

Kolom yang harus dipakai Android:

| Field | Keterangan |
|---|---|
| `office_lat` | Latitude titik pusat pabrik. Bisa `null`. |
| `office_lng` | Longitude titik pusat pabrik. Bisa `null`. |
| `allowed_radius_meters` | Radius geofence dalam meter. `0` berarti geofence dinonaktifkan. |
| `shift` | Nama shift yang ditempatkan pada pegawai. Bisa `null`. |
| `clock_in_start` / `clock_in_end` | Rentang waktu absen masuk dalam format `HH:mm` WIB. |
| `clock_out_start` / `clock_out_end` | Rentang waktu absen pulang dalam format `HH:mm` WIB. |

Android harus memanggil endpoint ini:

- Sesudah login.
- Saat aplikasi dibuka kembali.
- Sebelum menampilkan tombol absen.
- Setelah pegawai berpindah jaringan atau shift.

Rentang dapat melewati tengah malam. Backend mendukung format seperti `22:00` sampai `06:00`.

## 3. Shift pegawai

Shift menyimpan:

- `nama`
- `masuk_mulai`
- `masuk_selesai`
- `pulang_mulai`
- `pulang_selesai`

Contoh struktur shift:

```json
{
  "nama": "Pagi",
  "masuk_mulai": "07:30",
  "masuk_selesai": "08:30",
  "pulang_mulai": "16:30",
  "pulang_selesai": "18:00"
}
```

Penempatan shift ke pegawai disimpan oleh admin melalui Web pada relasi `pegawais.shift_id`. Nama shift yang aktif akan otomatis disimpan pada data absensi.

Perilaku Android:

1. Ambil `shift` dari `attendance-settings`.
2. Tampilkan nama shift pada layar absensi.
3. Kirim juga field `shift` sebagai fallback multipart.
4. Jika shift pegawai sudah ada, backend mengutamakan nama shift dari database pegawai.
5. Jangan membuat nama shift baru dari aplikasi.

Jika pegawai belum memiliki shift, backend memakai jam default dari konfigurasi:

```text
ATTENDANCE_CLOCK_IN_START=07:30
ATTENDANCE_CLOCK_IN_END=08:30
ATTENDANCE_CLOCK_OUT_START=16:30
ATTENDANCE_CLOCK_OUT_END=18:00
```

## 4. Lokasi, geofence, dan Fake GPS

Backend memeriksa urutan berikut:

1. Fake GPS / mock location.
2. Jarak koordinat Android terhadap koordinat pabrik.
3. Rentang jam masuk atau pulang.

Lokasi pabrik bersumber dari tabel `attendance_locations`. Jika tabel belum berisi data, backend memakai konfigurasi `.env`:

```text
ATTENDANCE_LATITUDE=-7.250445
ATTENDANCE_LONGITUDE=112.768845
ATTENDANCE_RADIUS_METERS=150
```

Android wajib melakukan:

- Aktifkan GPS dan izin lokasi presisi.
- Ambil koordinat fresh sebelum kirim.
- Tolak `Location.hasMockProvider()` atau mock provider lain yang tersedia pada Android API.
- Kirim indikator mock sebagai integer atau boolean pada field `is_mock`.
- Kirim koordinat dalam derajat desimal.
- Jangan mengirim koordinat `(0, 0)` sebagai lokasi valid.
- Kirim hasil akurasi yang wajar; backend tidak menerima data mock walaupun koordinat masih berada di dalam radius.

Jika koordinat kantor belum dikonfigurasi atau radius `0`, pemeriksaan radius tidak aktif. Jika radius aktif, jarak Haversine dihitung server, bukan bergantung pada jarak yang dihitung Android.

## 5. Absen masuk

Endpoint:

```http
POST /api/clock-in
Authorization: Bearer <access_token>
Content-Type: multipart/form-data
Accept: application/json
```

Field wajib:

| Field | Tipe | Wajib | Keterangan |
|---|---|---:|---|
| `latitude` | decimal | Ya | Latitude GPS. |
| `longitude` | decimal | Ya | Longitude GPS. |
| `is_mock` | `0`, `1`, `true`, atau `false` | Ya | Status mock location. |
| `selfie_photo` | JPG/JPEG/PNG/WEBP | Ya | Foto selfie. Maksimum 5 MB. |
| `shift` | string | Tidak | Nama shift fallback, maksimum 30 karakter. |

Contoh respons berhasil:

```json
{
  "success": true,
  "status": "success",
  "message": "Absen masuk berhasil dicatat.",
  "attendance_id": "123",
  "server_timestamp": "2027-01-01T08:00:00+07:00",
  "distance_meters": 42.15,
  "selfie_photo_url": "https://domain-aplikasi/storage/absensi/namafile.jpg"
}
```

Gunakan `server_timestamp`, bukan waktu perangkat, sebagai acuan respons server. Android tetap memakai waktu perangkat untuk UI, tetapi validasi jam dilakukan server terhadap waktu `Asia/Jakarta`.

## 6. Absen pulang

Endpoint:

```http
POST /api/clock-out
Authorization: Bearer <access_token>
Content-Type: multipart/form-data
Accept: application/json
```

Field:

| Field | Tipe | Wajib | Keterangan |
|---|---|---:|---|
| `latitude` | decimal | Ya | Latitude GPS. |
| `longitude` | decimal | Ya | Longitude GPS. |
| `is_mock` | `0`, `1`, `true`, atau `false` | Ya | Status mock location. |
| `selfie_photo` | JPG/JPEG/PNG/WEBP | Ya | Foto selfie. Maksimum 5 MB. |
| `machine_photo` | JPG/JPEG/PNG/WEBP | Ya | Foto mesin. Maksimum 5 MB. |
| `machine_note` | string | Ya | Catatan mesin, maksimum 1000 karakter. |
| `machine_name` | string | Tidak | Nama mesin, maksimum 100 karakter. |
| `machine_status` | string | Tidak | Status mesin, maksimum 50 karakter. |
| `shift` | string | Tidak | Nama shift fallback, maksimum 30 karakter. |

Contoh respons berhasil:

```json
{
  "success": true,
  "status": "success",
  "message": "Absen pulang dan laporan mesin berhasil disimpan.",
  "attendance_id": "124",
  "report_id": "RPT-20270101-ABCDE",
  "server_timestamp": "2027-01-01T17:00:00+07:00",
  "distance_meters": 40.12,
  "selfie_photo_url": "https://domain-aplikasi/storage/absensi/namafile1.jpg",
  "machine_photo_url": "https://domain-aplikasi/storage/absensi/namafile2.jpg"
}
```

Absen pulang dan laporan mesin disimpan dalam satu transaksi database. Jika salah satu gagal, proses dianggap gagal.

## 7. Riwayat absensi

Endpoint lama/umum:

```http
GET /api/attendance
GET /api/attendance?tipe=masuk
GET /api/attendance?tipe=pulang
GET /api/attendance/{id}
GET /api/attendance?per_page=20
```

Catatan: daftar route saat ini hanya mencantumkan `store` dan `index` untuk `/api/attendance`; route `show` tetap tersedia pada alias `/api/absensi/{id}`.

Untuk riwayat pegawai yang login:

```http
GET /api/attendance
```

Respons item memuat:

```json
{
  "id": 124,
  "attendance_id": "124",
  "Id_Pegawai": "PGW001",
  "tipe": "pulang",
  "shift": "Pagi",
  "waktu": "2027-01-01T17:00:00+07:00",
  "foto_url": "https://domain-aplikasi/storage/absensi/namafile.jpg",
  "foto_lokasi_url": "https://domain-aplikasi/storage/absensi/namafile.jpg",
  "foto_wajah_url": "https://domain-aplikasi/storage/absensi/namafile.jpg",
  "foto_kerja_url": "https://domain-aplikasi/storage/absensi/namafile.jpg",
  "latitude": -7.250445,
  "longitude": 112.768845,
  "keterangan": "Catatan mesin",
  "created_at": "2027-01-01T17:00:01+07:00"
}
```

Android tidak boleh menggunakan `foto_url` sebagai satu-satunya asumsi. Pilih URL foto sesuai konteks:

- `clock-in`: `foto_wajah_url`.
- `clock-out`: `foto_wajah_url` dan `foto_kerja_url`.
- Jika aplikasi lama mengirim foto lokasi, gunakan `foto_lokasi_url`.

## 8. Penanganan error

Semua kegagalan utama memakai JSON:

```json
{
  "success": false,
  "status": "error",
  "message": "Pesan dari server"
}
```

HTTP yang penting untuk Android:

| Status | Situasi | Tindakan Android |
|---:|---|---|
| `422` | Lokasi palsu, lokasi di luar radius, jam tidak sesuai, atau validasi gagal | Tampilkan `message`; jangan melanjutkan sebagai berhasil. |
| `401` | Token tidak valid atau habis masa berlakunya | Refresh token atau arahkan ke login. |
| `403` | Jabatan tidak diizinkan untuk mobile | Tampilkan pesan login dan kembali ke layar login. |
| `410` | Endpoint lama `/api/attendance` dinonaktifkan | Paksa update aplikasi dan gunakan `/api/clock-in` atau `/api/clock-out`. |
| `422` dari absensi lama | Koordinat di luar geofence | Tampilkan jarak jika tersedia dan arahkan pengguna ke area pabrik. |

Contoh respons validasi geofence dari clock endpoint:

```json
{
  "success": false,
  "status": "error",
  "message": "Anda di luar area kantor. Jarak saat ini 225 m, batas maksimal 150 m.",
  "distance_meters": 225.2,
  "allowed_radius_meters": 150
}
```

Contoh respons jam kerja:

```json
{
  "success": false,
  "status": "error",
  "message": "Absen masuk hanya dapat dilakukan pukul 07:30-08:30 WIB. Sekarang 09:10 WIB."
}
```

## 9. Konfigurasi admin Web

Admin mengelola data melalui:

- Lokasi pabrik: `PUT /pengaturan-absensi/lokasi`
- Shift: `POST /pengaturan-absensi/shift`
- Update shift: `PUT /pengaturan-absensi/shift/{shift}`
- Hapus shift: `DELETE /pengaturan-absensi/shift/{shift}`
- Penempatan shift pegawai: `PUT /pengaturan-absensi/penempatan`

Halaman pengaturan:

```text
/pengaturan-absensi
```

Perubahan yang dibuat admin otomatis dipakai Android pada pengambilan `attendance-settings` berikutnya. Tidak perlu restart aplikasi atau menyimpan cache permanen; Android cukup menyegarkan pengaturan saat proses login atau membuka layar absensi.

## 10. Checklist implementasi Android

- [ ] Login menggunakan `Id_Pegawai` dan `password`.
- [ ] Simpan dan kirim JWT sebagai `Bearer`.
- [ ] Panggil `GET /api/attendance-settings` saat masuk aplikasi.
- [ ] Tampilkan nama shift dan rentang jam dari server.
- [ ] Ambil lokasi presisi dengan GPS aktif.
- [ ] Kirim nilai `is_mock` secara benar.
- [ ] Blokir aplikasi atau tampilkan peringatan jika mock location terdeteksi.
- [ ] Gunakan `multipart/form-data` untuk clock-in dan clock-out.
- [ ] Batasi ukuran foto maksimal 5 MB.
- [ ] Kirim `latitude` dan `longitude` sebagai koordinat desimal.
- [ ] Kirim field `shift` sebagai fallback, tetapi tetap utamakan data server.
- [ ] Gunakan `server_timestamp` untuk riwayat hasil submit.
- [ ] Tampilkan `distance_meters` dan batas radius bila tersedia.
- [ ] Implementasikan refresh token dan logout pada status `401`.
- [ ] Jangan gunakan endpoint lama `/api/attendance` untuk flow absensi baru.
- [ ] Sembunyikan tombol submit saat proses sedang berjalan untuk mencegah double submit.
