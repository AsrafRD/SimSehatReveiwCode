# SimSehat Intra Sandbox

Skeleton Laravel API 

## Stack

- Laravel (PHP 8.2+), struktur `app/Http/Kernel.php` + `app/Console/Kernel.php`
  (bukan gaya `bootstrap/app.php` Laravel 11 baru) — ini yang dipakai di
  codebase asli meski versi frameworknya sudah 11/12.
- Auth via Laravel Sanctum (bearer token), UUID sebagai primary key,
  non-incrementing string key di semua tabel domain.
- Database: **sqlite** (file lokal `database/database.sqlite`) — dipilih
  supaya sandbox ini bisa langsung jalan tanpa setup server DB terpisah.
  Stack asli pakai MySQL; kalau kandidat perlu meniru itu, cukup ganti
  koneksi di `config/database.php` + `.env`, skema migration-nya generik
  jadi tetap kompatibel.
- Response JSON konsisten: `{"message": "...", "data": ...}` untuk sukses,
  `{"error": "..."}` / `{"errors": "..."}` untuk gagal validasi (422),
  status code eksplisit untuk 401/403/404.

## Struktur folder

```
app/
  Console/Kernel.php
  Exceptions/Handler.php          # override unauthenticated() ala kode asli
  Http/
    Controllers/                  # Controller.php (base) + 1 modul contoh
    Middleware/
      Authenticate.php            # redirect/expectsJson pattern
      CheckUserLevel.php          # role gate, super-role bypass
    Kernel.php                    # middleware groups & aliases
  Models/                         # UUID PK, relasi BelongsTo bernama "detailX"
  Providers/
routes/
  api.php                         # POST/GET/GET-by-id/PATCH-update/DELETE-delete
database/
  migrations/                     # schema baru, data sintetis
  seeders/DatabaseSeeder.php      # 3 sample fiktif
```

## Modul referensi (yang lengkap)

- **Auth**: `POST /api/login`, `GET /api/logout` — lihat
  `AuthenticationController`, `LoginResource`.
- **Jadwal Kunjungan** (CRUD fiktif, pengganti modul rekam medis asli): lihat
  `JadwalKunjunganController`, `JadwalKunjunganResource`, model
  `JadwalKunjungan` + relasi ke `JenisKunjungan`.

Ikuti pola penamaan method (`createX`, `getX`, `getXbyID`, `updateX`,
`deleteX`) dan pola route (`POST /x`, `GET /x`, `GET /x/{id}`,
`PATCH /x-update/{id}`, `DELETE /x-delete/{id}`) ini untuk modul tambahan
yang kandidat diminta buat saat interview.

## Menjalankan

```bash
composer install
cp .env.example .env
touch database/database.sqlite
php artisan key:generate
php artisan migrate --seed
php artisan serve
```
