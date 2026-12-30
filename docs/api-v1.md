# API General KHI v1

Loket resmi KHI untuk aplikasi lain (Muse, aplikasi HP, PANDAWA, Publyse,
script). Semua data yang bisa diakses hanya milik pemilik token.

Base URL: `https://<domain-khi>/api/v1`

## Autentikasi

Login memakai username dan password KHI, hasilnya token Sanctum dengan
abilities terbatas (`master:read`, `activities:read`, `activities:create`)
dan masa berlaku 90 hari.

```http
POST /api/v1/login
Content-Type: application/json

{
  "username": "username-khi",
  "password": "password-khi",
  "device_name": "Muse"
}
```

Respons: `token`, `token_type: Bearer`, `abilities`, `expires_at`, `user`.
Simpan token di tempat aman, jangan di chat/repo. Token bocor = cabut token
itu (logout atau hapus dari database `personal_access_tokens`), aplikasi
lain tidak ikut mati.

Semua endpoint lain memakai header:

```http
Authorization: Bearer <token>
Accept: application/json
```

Login dibatasi 5 percobaan/menit, endpoint v1 dibatasi 60 permintaan/menit.

## Endpoint

### GET /me
Profil pemilik token + abilities + masa berlaku token.

### POST /logout
Mencabut token yang sedang dipakai.

### GET /master/assignments?tahun=2026
Kombinasi tim kerja / project / kegiatan utama yang ditugaskan ke pemilik
token, lengkap dengan nama. Ini daftar pilihan sah untuk kegiatan UTAMA.
`tahun` default tahun berjalan, `tahun=all` untuk semua tahun.

### GET /master/tim-kerja?tahun=2026
Daftar tim kerja (`tahun=all` untuk semua).

### GET /master/projects?tim_kerja_id=15
Daftar project, opsional difilter per tim kerja.

### GET /master/kegiatan-utama?project_id=14
Daftar kegiatan utama, opsional difilter `project_id` dan/atau
`tim_kerja_id`.

### GET /activities?date=2026-12-28
Kegiatan milik pemilik token, terbaru dulu, berpaginasi
(`per_page` 1-100, default 20). Filter lain: `from` + `to`
(rentang tanggal), `jenis_kegiatan=UTAMA|TAMBAHAN`.

### POST /activities
Tambah kegiatan harian. Validasi sama dengan form web.

```json
{
  "wfo_wfh": "WFO",
  "jenis_kegiatan": "UTAMA",
  "tim_kerja_id": 15,
  "project_id": 14,
  "kegiatan_utama_id": 27,
  "kegiatan": "Menambahkan fitur extract tahunan KHI",
  "keterangan": "Dikerjakan bersama Muse, sudah teruji live",
  "tgl": "2026-12-28",
  "kuantitas": 1,
  "satuan": "Kegiatan",
  "link": "https://github.com/easbi/khi_papa/commit/87b5c0e",
  "is_done": true,
  "source": "muse",
  "external_id": "chat-2026-12-28-extract-tahunan"
}
```

Aturan:
- `wfo_wfh`: salah satu `WFO`, `WFA`, `Lembur`, `Adhoc`, `TL`, `Lainnya`.
- `jenis_kegiatan`: `UTAMA` atau `TAMBAHAN`.
- UTAMA wajib `tim_kerja_id`, `project_id`, `kegiatan_utama_id`, dan
  relasinya harus konsisten (project di bawah tim, kegiatan utama di
  bawah project). TAMBAHAN tidak menyimpan master.
- `tgl` format `YYYY-MM-DD`. `kuantitas` angka >= 0, `satuan` teks bebas
  mengikuti pilihan form web. `link` harus URL valid. `is_done` boolean;
  bila true, `tgl_selesai` diisi tanggal hari ini.
- Bukti berkas belum didukung API v1; pakai `link` sebagai data dukung.

Respons `201` dengan `data` kegiatan yang tersimpan (termasuk nama master)
dan `duplicate: false`.

### Anti-dobel

Kirim `external_id` yang unik per kegiatan dari sisi pemanggil, plus
`source` nama aplikasi (default `api`). Header `Idempotency-Key` juga
diterima sebagai pengganti `external_id`. Pengiriman ulang dengan
`source` + `external_id` yang sama untuk NIP yang sama mengembalikan
kegiatan yang sudah ada dengan status `200` dan `duplicate: true`,
tanpa membuat baris baru. Tanpa `external_id` tidak ada anti-dobel.

## Token aplikasi/layanan

Untuk aplikasi lain (mis. Sepakat) yang perlu memakai identitas pegawai
KHI. Admin membuat tokennya di halaman web **Token API** bagian
"Buat Token Aplikasi/Layanan": isi nama aplikasi dan masa berlaku
(90 hari / 6 bulan / 1 tahun), token ditampilkan sekali, tersimpan
ter-hash, bisa dicabut dari halaman yang sama. Token layanan terikat ke
aplikasinya, bukan ke akun pribadi, dengan abilities hanya
`auth:verify` dan `employees:read`. Token layanan tidak bisa membaca
atau menulis kegiatan siapa pun, dan token pribadi tidak bisa memakai
dua endpoint di bawah. Simpan token di `.env` aplikasi pemakai, jangan
di repo/chat.

### POST /auth/verify

Verifikasi login pegawai. Header `Authorization: Bearer <token-layanan>`,
body username atau email + password pegawai:

```http
POST /api/v1/auth/verify
Authorization: Bearer <token-layanan>
Content-Type: application/json
Accept: application/json

{
  "username": "username-atau-email-pegawai",
  "password": "password-pegawai"
}
```

Benar (`200`):

```json
{
  "data": {
    "id": 12,
    "fullname": "Nama Pegawai",
    "username": "nama.pegawai",
    "email": "nama.pegawai@bps.go.id",
    "nip": "199001012015011001",
    "organisasi": "Seksi ...",
    "unit_kerja": "BPS Kota Padang Panjang",
    "no_hp": "08xxxxxxxxxx"
  }
}
```

Salah (`401`, sama persis untuk username tidak dikenal maupun password
salah, supaya tidak membocorkan mana yang salah):

```json
{ "error": "Username/email atau password salah" }
```

Endpoint ini tidak menerbitkan token sesi pegawai; aplikasi pemakai
membuat sesinya sendiri dari profil yang dikembalikan. Dibatasi
10 permintaan/menit per token/IP dan 10 kegagalan per identitas per
5 menit (`429`).

### GET /master/employees

Master pegawai untuk sinkronisasi dropdown, token layanan saja:

```http
GET /api/v1/master/employees
Authorization: Bearer <token-layanan>
Accept: application/json
```

Respons `200`: `data` berisi daftar pegawai (`id`, `fullname`,
`username`, `email`, `nip`, `organisasi`, `unit_kerja`, `no_hp`),
urut nama.

## Error

- `401` token tidak ada/tidak valid/kedaluwarsa, atau login gagal.
- `403` token tidak memiliki ability yang dibutuhkan endpoint.
- `422` validasi gagal, detail per field di `errors`.
- `429` rate limit terlampaui.

## Catatan deploy

Jalankan migrasi `2026_12_28_000001_add_api_v1_columns` (menambah kolom
`source`/`external_id` + unique index di `daily_activity`, dan
`expires_at` di `personal_access_tokens`). Kode aman dijalankan sebelum
migrasi: login tetap menerbitkan token (tanpa expiry per-token) dan
POST kegiatan tetap jalan (tanpa anti-dobel) sampai kolomnya ada.
