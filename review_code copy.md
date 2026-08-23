# Code Review Report — SimSehat Intra Sandbox

---

## 1. Repository & Architecture Summary

| Aspek                   | Detail                                                                                                                                                                                                                                                                         |
| ----------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| **Framework / Bahasa**  | Laravel 12.x (PHP ^8.2)                                                                                                                                                                                                                                                        |
| **Tipe Aplikasi**       | API-only (tidak ada view/frontend)                                                                                                                                                                                                                                             |
| **Authentication**      | Laravel Sanctum (token-based personal access token). Single active token per user (token lama dihapus saat login baru).                                                                                                                                                        |
| **Authorization**       | Middleware custom [`CheckUserLevel`](file:///d:/sim_sehat/find/app/Http/Middleware/CheckUserLevel.php) — role-based dengan bypass otomatis untuk `ADMIN`. Digunakan via alias `level:ROLE_NAME` di route.                                                                      |
| **Model Utama**         | [`User`](file:///d:/sim_sehat/find/app/Models/User.php), [`Level`](file:///d:/sim_sehat/find/app/Models/Level.php), [`JadwalKunjungan`](file:///d:/sim_sehat/find/app/Models/JadwalKunjungan.php), [`JenisKunjungan`](file:///d:/sim_sehat/find/app/Models/JenisKunjungan.php) |
| **API Endpoint**        | `POST /api/login`, `GET /api/logout`, CRUD `/api/jadwal-kunjungan` (delete khusus SUPERVISOR/ADMIN)                                                                                                                                                                            |
| **Audit Trail**         | **Tidak ada.** Tidak ditemukan mekanisme logging siapa membuat/mengubah/menghapus data.                                                                                                                                                                                        |
| **Validasi Input**      | Menggunakan `$request->validate()` di controller. Minimal — tidak ada custom Form Request.                                                                                                                                                                                     |
| **Error Handling**      | Bergantung sepenuhnya pada Laravel default exception handler. Tidak ada custom exception handling.                                                                                                                                                                             |
| **Dependency Keamanan** | Sanctum ^4.0, Guzzle ^7.9. Tidak ada dependency khusus untuk audit/logging.                                                                                                                                                                                                    |
| **Soft Deletes**        | Hanya pada `JadwalKunjungan`. User dan Level tidak menggunakan soft delete.                                                                                                                                                                                                    |

### Struktur Komponen

```
app/
├── Http/
│   ├── Controllers/
│   │   ├── AuthenticationController.php    ← Login/Logout
│   │   └── JadwalKunjunganController.php   ← CRUD Jadwal Kunjungan
│   ├── Middleware/
│   │   ├── Authenticate.php                ← Override redirect (API-only)
│   │   └── CheckUserLevel.php              ← Role-based authorization
│   └── Resources/
│       ├── JadwalKunjunganResource.php     ← API response transformer
│       └── LoginResource.php               ← Login response transformer
├── Models/
│   ├── User.php, Level.php, JadwalKunjungan.php, JenisKunjungan.php
└── Providers/
    └── RouteServiceProvider.php            ← Rate limiter (60/min)
```

---

## 2. Code Review Findings

---

### [CRITICAL] F-01: Tidak Ada Authorization pada Create, Read, dan Update — Semua User Authenticated Dapat Mengakses Seluruh Data Pasien/Kunjungan

**Status:** Confirmed

**Lokasi:**

- [api.php](file:///d:/sim_sehat/find/routes/api.php#L20-L26) — route group `auth:sanctum`
- [JadwalKunjunganController.php](file:///d:/sim_sehat/find/app/Http/Controllers/JadwalKunjunganController.php)

**Masalah:**
Route `POST /jadwal-kunjungan`, `GET /jadwal-kunjungan`, `GET /jadwal-kunjungan/{id}`, dan `PATCH /jadwal-kunjungan-update/{id}` hanya dilindungi oleh `auth:sanctum` — artinya **setiap user yang login, terlepas dari role-nya, dapat membuat, membaca, dan mengubah data jadwal kunjungan siapapun**.

Middleware `level:` hanya diterapkan pada route `DELETE`. Route create, read, dan update **terbuka untuk semua user yang memiliki token valid**, termasuk user dengan level PETUGAS yang mungkin seharusnya memiliki akses terbatas.

**Risiko / Dampak Nyata:**

- **IDOR/BOLA:** User dengan role PETUGAS (atau role lain yang lebih rendah) dapat membaca atau mengubah data kunjungan milik pasien manapun cukup dengan menebak atau mengenumerasi `id_jadwal` (UUID).
- Dalam konteks data kesehatan: **seorang petugas dari unit A dapat membaca dan mengubah catatan kunjungan pasien yang seharusnya ditangani oleh unit B**, tanpa ada pembatasan.
- Karena tidak ada field `created_by` atau `user_id` pada `jadwal_kunjungan`, bahkan secara arsitektural **tidak mungkin menerapkan ownership check** tanpa modifikasi schema.

**Pendekatan Perbaikan:**

1. Tambahkan kolom `created_by` (foreign key ke `users.id`) pada tabel `jadwal_kunjungan`.
2. Implementasikan policy/gate Laravel untuk menentukan siapa yang boleh read/update record tertentu.
3. Terapkan middleware level pada route yang sesuai (misalnya, hanya PETUGAS dan SUPERVISOR boleh create, sementara read dibatasi berdasarkan ownership atau level).
4. Pada `getJadwalKunjungan()`, filter data berdasarkan user yang sedang login (kecuali ADMIN/SUPERVISOR).

**Prioritas:** **Critical** — Ini adalah masalah fundamental authorization. Dalam sistem data kesehatan, akses tidak terbatas ke data pasien merupakan pelanggaran privasi yang serius.

---

### [CRITICAL] F-02: Tidak Ada Audit Trail — Perubahan Data Kesehatan Tidak Dapat Dilacak

**Status:** Confirmed

**Lokasi:**

- Seluruh [JadwalKunjunganController.php](file:///d:/sim_sehat/find/app/Http/Controllers/JadwalKunjunganController.php)
- [config/logging.php](file:///d:/sim_sehat/find/config/logging.php)

**Masalah:**
Tidak ada mekanisme audit trail di seluruh aplikasi. Ketika data jadwal kunjungan dibuat, diubah, atau dihapus:

1. **Tidak dicatat siapa** yang melakukan perubahan
2. **Tidak dicatat kapan** perubahan dilakukan (selain `updated_at` otomatis dari Eloquent)
3. **Tidak dicatat apa** yang berubah (tidak ada perbandingan before/after)
4. **Tidak dicatat dari mana** request datang (IP, user agent)
5. Logging hanya menggunakan `single` file driver — **tidak ada structured audit log** yang terpisah dari application log biasa

Soft delete pada `JadwalKunjungan` memang menjaga record tidak benar-benar hilang, tetapi **siapa yang menghapus dan mengapa tetap tidak tercatat**.

**Risiko / Dampak Nyata:**

- Jika terjadi data medis yang diubah secara tidak sah, **tidak mungkin mengetahui siapa pelakunya** dan kapan perubahan terjadi.
- Tidak memenuhi prinsip dasar pengelolaan data kesehatan yang mengharuskan setiap perubahan dapat di-audit.
- Dalam skenario sengketa medis-legal, ketiadaan audit trail berarti **tidak ada bukti digital** yang dapat digunakan.

**Pendekatan Perbaikan:**

1. Buat tabel `audit_logs` dengan kolom: `id`, `user_id`, `action` (CREATE/UPDATE/DELETE), `model_type`, `model_id`, `old_values`, `new_values`, `ip_address`, `user_agent`, `created_at`.
2. Implementasikan via Eloquent Observer atau event listener pada model `JadwalKunjungan`.
3. Pastikan audit log **tidak dapat dimodifikasi** oleh user biasa (read-only, append-only).
4. Pertimbangkan menggunakan package seperti `spatie/laravel-activitylog` untuk implementasi yang lebih matang.

**Prioritas:** **Critical** — Untuk sistem data kesehatan, auditability bukan fitur opsional, melainkan kebutuhan fundamental.

---

### [HIGH] F-03: Update Tanpa Validasi — Data Kesehatan Dapat Diisi dengan Nilai Invalid

**Status:** Confirmed

**Lokasi:**

- [JadwalKunjunganController::updateJadwalKunjungan()](file:///d:/sim_sehat/find/app/Http/Controllers/JadwalKunjunganController.php#L73-L86)

**Masalah:**
Method `updateJadwalKunjungan()` menggunakan `$request->only($allowedFields)` untuk membatasi field yang dapat diubah, tetapi **tidak melakukan validasi apapun** terhadap nilai yang dikirim:

```php
$jadwal->update($request->only($allowedFields));
```

Dibandingkan dengan `createJadwalKunjungan()` yang memiliki validasi `required|max:255`, `required|date`, `required|exists:...`, method update **tidak memvalidasi sama sekali**.

**Risiko / Dampak Nyata:**

- `tanggal_kunjungan` dapat diisi dengan string non-date yang menyebabkan data corrupt.
- `jenis_id` dapat diisi dengan UUID yang tidak ada di tabel `jenis_kunjungan` — meskipun ada foreign key constraint di database, error handling-nya akan berupa exception 500, bukan pesan error yang informatif.
- `nama_pengunjung` dapat diisi dengan string sangat panjang yang melampaui kolom database.
- Data kesehatan yang salah/corrupt dapat menyebabkan kekeliruan dalam penanganan pasien.

**Pendekatan Perbaikan:**

1. Tambahkan validasi yang sama (atau serupa) dengan `createJadwalKunjungan()`, disesuaikan untuk update (gunakan `sometimes` alih-alih `required`):

```php
$request->validate([
    'nama_pengunjung' => 'sometimes|max:255',
    'tanggal_kunjungan' => 'sometimes|date',
    'jenis_id' => 'sometimes|exists:jenis_kunjungan,id_jenis',
    'catatan' => 'nullable|string',
]);
```

2. Idealnya gunakan Form Request class untuk reusability dan separation of concerns.

**Prioritas:** **High** — Data integrity pada sistem kesehatan harus dijamin di application layer, tidak hanya bergantung pada database constraint.

---

### [HIGH] F-04: IDOR pada Endpoint Get by ID dan Update — Tidak Ada Ownership Check

**Status:** Confirmed

**Lokasi:**

- [JadwalKunjunganController::getJadwalKunjunganbyID()](file:///d:/sim_sehat/find/app/Http/Controllers/JadwalKunjunganController.php#L59-L71)
- [JadwalKunjunganController::updateJadwalKunjungan()](file:///d:/sim_sehat/find/app/Http/Controllers/JadwalKunjunganController.php#L73-L86)

**Masalah:**
Endpoint `GET /api/jadwal-kunjungan/{id}` dan `PATCH /api/jadwal-kunjungan-update/{id}` menerima `id_jadwal` langsung dari URL parameter tanpa memverifikasi apakah **user yang login memiliki hak untuk mengakses record tersebut**.

Meskipun menggunakan UUID (yang lebih sulit ditebak daripada auto-increment integer), UUID tidak dimaksudkan sebagai mekanisme keamanan. UUID dapat bocor melalui:

- Response API `GET /jadwal-kunjungan` yang mengembalikan **semua** record
- Log
- Browser history
- Network traffic

**Risiko / Dampak Nyata:**
User A (misalnya PETUGAS dari unit tertentu) dapat:

1. Call `GET /api/jadwal-kunjungan` untuk mendapat daftar **semua** jadwal kunjungan beserta ID-nya
2. Gunakan ID tersebut untuk call `GET /api/jadwal-kunjungan/{id}` milik pasien yang bukan tanggungannya
3. Gunakan ID tersebut untuk call `PATCH /api/jadwal-kunjungan-update/{id}` untuk mengubah data kunjungan pasien lain

**Pendekatan Perbaikan:**

1. Implementasikan Laravel Policy pada model `JadwalKunjungan` (membutuhkan field `created_by` terlebih dahulu — lihat F-01).
2. Gunakan `$this->authorize('view', $jadwal)` dan `$this->authorize('update', $jadwal)` di controller.
3. Jika ADMIN/SUPERVISOR boleh melihat semua, policy cukup memeriksa role.

**Prioritas:** **High** — IDOR adalah vektor serangan umum pada API, dan dampaknya langsung pada kerahasiaan data pasien.

---

### [MEDIUM] F-05: `getJadwalKunjungan()` Menggunakan `::all()` Tanpa Pagination

**Status:** Confirmed

**Lokasi:**

- [JadwalKunjunganController::getJadwalKunjungan()](file:///d:/sim_sehat/find/app/Http/Controllers/JadwalKunjunganController.php#L42-L57)

**Masalah:**

```php
$jadwal = JadwalKunjungan::all();
```

Method ini memuat **seluruh record** dari tabel `jadwal_kunjungan` ke memory tanpa pagination. Selain itu, [`JadwalKunjunganResource`](file:///d:/sim_sehat/find/app/Http/Resources/JadwalKunjunganResource.php#L21-L25) mengakses `$this->detailJenis` — ini menghasilkan **N+1 query problem** karena setiap record akan menjalankan query tambahan untuk mengambil relasi `jenis_kunjungan`.

**Risiko / Dampak Nyata:**

- Jika tabel memiliki 10.000+ record (sangat mungkin untuk sistem kesehatan yang berjalan bertahun-tahun), response akan sangat lambat dan menghabiskan memory server.
- N+1 query: untuk 10.000 record, akan ada **10.001 query** (1 untuk jadwal + 10.000 untuk jenis).
- Bisa menyebabkan **Denial of Service** tidak disengaja pada saat data bertumbuh.
- Endpoint ini juga bisa digunakan untuk **exfiltrate seluruh data** sekaligus oleh user yang tidak berhak.

**Pendekatan Perbaikan:**

1. Gunakan `JadwalKunjungan::with('detailJenis')->paginate(20)` untuk pagination dan eager loading.
2. Implementasikan filter/search parameter (tanggal, nama, jenis) untuk membatasi result set.
3. Return metadata pagination di response (`total`, `per_page`, `current_page`, dll).

**Prioritas:** **Medium** — Masalah performa nyata yang memburuk seiring waktu, plus security concern karena memungkinkan bulk data exfiltration.

---

### [MEDIUM] F-06: Logout Menggunakan HTTP GET — Rentan terhadap CSRF dan Tidak Sesuai Semantik HTTP

**Status:** Confirmed

**Lokasi:**

- [api.php:21](file:///d:/sim_sehat/find/routes/api.php#L21)

**Masalah:**

```php
Route::get('/logout', [AuthenticationController::class, 'logout']);
```

Logout seharusnya menggunakan `POST` (atau `DELETE`) karena:

1. Ini adalah **state-changing operation** (menghapus token).
2. Request `GET` dapat di-cache, di-prefetch, atau di-trigger oleh browser/proxy secara tidak sengaja.
3. Meskipun ini API-only dan dilindungi `auth:sanctum`, link logout bisa di-embed dalam tag `<img>` atau dibuka via redirect, memaksa logout paksa user yang sedang aktif.

**Risiko / Dampak Nyata:**

- Attacker dapat membuat halaman web dengan `<img src="https://api.domain/api/logout">` — jika browser mengirimkan cookie Sanctum, user akan **ter-logout tanpa disadari**.
- Dalam konteks petugas kesehatan yang sedang menginput data, forced logout bisa menyebabkan **kehilangan data yang belum disimpan**.

**Pendekatan Perbaikan:**
Ubah route menjadi `Route::post('/logout', ...)`.

**Prioritas:** **Medium** — Tidak menyebabkan data leak tetapi dapat mengganggu operasional.

---

### [MEDIUM] F-07: Race Condition pada Pengecekan `kode_jadwal` Unik

**Status:** Likely

**Lokasi:**

- [JadwalKunjunganController::createJadwalKunjungan()](file:///d:/sim_sehat/find/app/Http/Controllers/JadwalKunjunganController.php#L22-L34)

**Masalah:**

```php
$kodeSudahDipakai = JadwalKunjungan::where('kode_jadwal', $request->kode_jadwal)->exists();
if ($kodeSudahDipakai) {
    return response()->json(['error' => 'Kode Jadwal sudah ada, coba yang lain.'], 422);
}
$jadwal = JadwalKunjungan::create([...]);
```

Terdapat **TOCTOU (Time-of-Check to Time-of-Use) race condition**: dua request concurrent dengan `kode_jadwal` yang sama bisa lolos pengecekan `exists()` dan keduanya berhasil `create()`. Meskipun database memiliki unique constraint yang akan menangkap ini, error yang dihasilkan adalah **500 Internal Server Error** (unhandled `QueryException`), bukan error 422 yang informatif.

**Risiko / Dampak Nyata:**

- Pada skenario beban tinggi (multiple petugas loket mendaftarkan pasien bersamaan), satu request akan mendapat error 500 yang membingungkan.
- Error 500 **bisa mengekspos detail database** jika `APP_DEBUG=true` (yang memang aktif di `.env`).

**Pendekatan Perbaikan:**

1. Gunakan `try-catch` di sekitar `create()` untuk menangkap `QueryException` dan return error yang informatif.
2. Atau gunakan `unique` validation rule: `'kode_jadwal' => 'required|max:20|unique:jadwal_kunjungan,kode_jadwal'` (tetapi ini juga memiliki race condition serupa — bedanya, database constraint tetap sebagai safety net).
3. Yang paling robust: bungkus dalam database transaction dan tangkap constraint violation secara eksplisit.

**Prioritas:** **Medium** — Edge case tapi nyata pada sistem yang digunakan oleh banyak petugas secara bersamaan.

---

### [MEDIUM] F-08: CORS Konfigurasi Terlalu Permisif (`allowed_origins: *`)

**Status:** Confirmed

**Lokasi:**

- [config/cors.php](file:///d:/sim_sehat/find/config/cors.php#L6)

**Masalah:**

```php
'allowed_origins' => ['*'],
'allowed_methods' => ['*'],
'allowed_headers' => ['*'],
```

Ini memungkinkan **origin manapun** untuk melakukan request ke API, termasuk website berbahaya.

**Risiko / Dampak Nyata:**

- Website malicious dapat melakukan API request ke SimSehat dari browser korban, menggunakan token Sanctum korban (jika cookie-based).
- Karena `supports_credentials` diset `false`, risiko ini dimitigasi untuk cookie-based auth, tetapi tetap memungkinkan informasi public terekspos.

**Pendekatan Perbaikan:**
Batasi `allowed_origins` ke domain yang benar-benar membutuhkan akses (frontend app, admin dashboard).

**Prioritas:** **Medium** — Dimitigasi oleh `supports_credentials: false` dan token-based auth, tetapi tetap merupakan konfigurasi yang terlalu longgar untuk sistem sensitif.

---

### [LOW] F-09: `kode_jadwal` Tidak Dapat Diubah pada Update — Tidak Didokumentasikan

**Status:** Confirmed

**Lokasi:**

- [JadwalKunjunganController::updateJadwalKunjungan()](file:///d:/sim_sehat/find/app/Http/Controllers/JadwalKunjunganController.php#L75-L77)

**Masalah:**

```php
$allowedFields = [
    'nama_pengunjung', 'tanggal_kunjungan', 'jenis_id', 'catatan',
];
```

`kode_jadwal` tidak ada di `$allowedFields`, artinya kode jadwal **tidak dapat diubah** setelah dibuat. Ini mungkin merupakan business decision yang benar (immutable identifier), tetapi:

1. Tidak didokumentasikan sebagai design decision.
2. Jika client mengirim `kode_jadwal` di request body, request tetap berhasil (200) tetapi `kode_jadwal` diabaikan tanpa peringatan — ini bisa membingungkan.

**Risiko / Dampak Nyata:**
Dampak rendah. Lebih ke masalah developer experience dan potensi confusion, bukan security concern.

**Pendekatan Perbaikan:**
Dokumentasikan bahwa `kode_jadwal` bersifat immutable. Pertimbangkan menambahkan warning/error jika client mencoba mengirim `kode_jadwal` di update request.

**Prioritas:** **Low**

---

### [LOW] F-10: Tidak Ada Rate Limiting Khusus pada Endpoint Login

**Status:** Likely

**Lokasi:**

- [api.php:18](file:///d:/sim_sehat/find/routes/api.php#L18) — `POST /login`
- [RouteServiceProvider.php:17](file:///d:/sim_sehat/find/app/Providers/RouteServiceProvider.php#L17) — Rate limiter `api` (60/min)

**Masalah:**
Endpoint `POST /login` dilindungi oleh rate limiter global `api` yang mengizinkan 60 request per menit. Untuk endpoint login, 60 percobaan per menit masih **terlalu banyak** — ini memungkinkan 3.600 percobaan per jam untuk brute-force password.

**Risiko / Dampak Nyata:**

- Brute-force attack pada password user yang lemah (apalagi dengan password seeder `REPLACE_ME_FAKE_PASSWORD` yang menunjukkan pola penggunaan password sederhana).
- 60 request/menit cukup untuk menguji password umum dalam hitungan menit.

**Pendekatan Perbaikan:**

1. Terapkan rate limiter khusus untuk login: maksimal 5 percobaan per menit per IP dan per username.
2. Implementasikan throttle berbasis `ThrottleRequests` middleware atau `RateLimiter::for('login', ...)`.
3. Pertimbangkan temporary lockout setelah beberapa kali gagal login.

**Prioritas:** **Low** — Rate limiter global sudah ada, tetapi belum optimal untuk endpoint authentication.

---

### Mekanisme yang Sudah Benar

| Aspek                      | Catatan                                                                                                                           |
| -------------------------- | --------------------------------------------------------------------------------------------------------------------------------- |
| **Password hashing**       | Menggunakan `Hash::check()` dan `Hash::make()` — implementasi bcrypt Laravel yang benar. Password tidak disimpan dalam plaintext. |
| **Token management**       | Single active token per user (token lama dihapus saat login baru) — mengurangi risiko session hijacking.                          |
| **Soft deletes**           | `JadwalKunjungan` menggunakan `SoftDeletes` — record tidak benar-benar hilang dari database saat dihapus.                         |
| **UUID primary key**       | Semua model menggunakan UUID — mencegah enumeration attack berbasis sequential ID.                                                |
| **`$hidden` pada User**    | Field `password` di-hide dari serialization — mengurangi risiko password hash bocor di API response.                              |
| **`$fillable` whitelist**  | Model menggunakan `$fillable` (bukan `$guarded`) — mencegah mass assignment secara eksplisit.                                     |
| **Delete dilindungi role** | Endpoint delete hanya diizinkan untuk SUPERVISOR/ADMIN — ini sudah benar meskipun endpoint lain belum dilindungi.                 |
| **Foreign key constraint** | Migrasi menggunakan `->constrained()` — database level referential integrity terjaga.                                             |
| **Token expiration**       | Sanctum dikonfigurasi dengan `SANCTUM_TOKEN_EXPIRATION_MINUTES=120` — token tidak berlaku selamanya.                              |

---

## 3. Top 3 — Wajib Diperbaiki Sebelum Merge

### 🔴 #1: Tidak Ada Authorization pada CRUD (F-01 + F-05)

| Aspek                          | Detail                                                                                                                                                                                                                                                                                                                                                                  |
| ------------------------------ | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Severity**                   | Critical                                                                                                                                                                                                                                                                                                                                                                |
| **Dampak Nyata**               | Setiap user authenticated dapat membaca, membuat, dan mengubah **seluruh** data kunjungan pasien tanpa batasan. User PETUGAS dari unit X dapat mengakses dan mengubah data pasien unit Y.                                                                                                                                                                               |
| **Alasan Harus Diperbaiki**    | Authorization adalah garis pertahanan utama terhadap akses tidak sah ke data kesehatan. Tanpa ini, authentication (login) menjadi satu-satunya barrier, dan setiap user yang login memiliki akses setara dengan ADMIN untuk operasi read/create/update. Ini secara langsung melanggar prinsip **least privilege** dan **need-to-know** yang wajib untuk data kesehatan. |
| **Mengapa Ini Paling Penting** | Impact: seluruh data terekspos(tidak ada mekanisme pembatasan apapun). Sensitivity: data kesehatan pasien (sangat tinggi). Ini bukan kerentanan yang membutuhkan exploitation technique — ini adalah **absence of access control**.                                                                                                                                     |

---

### 🔴 #2: Tidak Ada Audit Trail (F-02)

| Aspek                                   | Detail                                                                                                                                                                                                                                                          |
| --------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Severity**                            | Critical                                                                                                                                                                                                                                                        |
| **Dampak Nyata**                        | Jika data medis diubah secara tidak sah (baik oleh insider maupun attacker), **tidak ada cara untuk mendeteksi atau menyelidiki** insiden tersebut. Tidak ada catatan siapa melakukan apa, kapan, dan apa yang berubah.                                         |
| **Alasan Harus Diperbaiki**             | Sistem data kesehatan secara regulatori dan etis **wajib** memiliki audit trail. Tanpa ini, sistem tidak accountability-compliant. Dalam skenario sengketa medis-legal, ketiadaan audit trail berarti tidak ada bukti digital yang dapat dipertanggungjawabkan. |
| **Mengapa Ini Lebih Penting dari F-03** | F-03 (credential exposure) adalah risiko infrastructure yang bisa dimitigasi tanpa mengubah kode. F-02 memerlukan perubahan arsitektural — semakin lama ditunda, semakin banyak perubahan data yang terjadi **tanpa tercatat** dan tidak bisa di-backfill.      |

---

### 🟠 #3: Update Tanpa Validasi + Credential Exposure (F-04 + F-03)

| Aspek                       | Detail                                                                                                                                                                                                                                                                                             |
| --------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Severity**                | High                                                                                                                                                                                                                                                                                               |
| **Dampak Nyata**            | **F-04:** Data kunjungan dapat diisi dengan nilai invalid (tanggal non-date, jenis_id tidak ada), menyebabkan data corrupt yang bisa mengakibatkan kesalahan penanganan pasien. **F-03:** Password database `admin123` terekspos, dan `APP_KEY` kosong berarti Laravel encryption tidak berfungsi. |
| **Alasan Harus Diperbaiki** | F-04 langsung mengancam **data integrity** — nilai invalid dalam data kesehatan bisa berakibat fatal (misalnya, jadwal kunjungan pada tanggal yang salah menyebabkan pasien terlewat). F-03 adalah credential exposure yang mengancam **confidentiality** seluruh database secara langsung.        |
| **Mengapa Digabung**        | Keduanya adalah masalah high-severity yang relatif mudah diperbaiki dibanding F-01 dan F-02, tetapi dampaknya tetap signifikan.                                                                                                                                                                    |

---

## 4. PR Decision

### 🚫 **Request Changes**

**Alasan:**

Repository ini memiliki dua masalah **Critical** (absence of authorization dan absence of audit trail) yang tidak bisa dibiarkan masuk ke production:

1. **Authorization gap** (F-01): Bukan bug kecil yang bisa diperbaiki nanti — ini adalah ketiadaan fundamental access control. Setiap user yang login dapat mengakses **seluruh data kesehatan pasien**. Ini bukan "kurang optimal" — ini adalah **tidak ada**.

2. **Audit trail gap** (F-02): Untuk sistem yang menangani data kesehatan, tidak memiliki audit trail bukan kekurangan fitur — ini adalah **design flaw** yang membutuhkan perubahan schema dan arsitektur.

3. **Data integrity gap** (F-04): Update endpoint tanpa validasi berarti data pasien bisa rusak melalui operasi normal sehari-hari.

Hal-hal yang **sudah benar** (password hashing, UUID, soft deletes, fillable whitelist) menunjukkan bahwa developer memahami beberapa prinsip keamanan, tetapi implementasi authorization dan audit trail masih harus ditambahkan sebelum kode ini layak untuk digunakan menangani data kesehatan pasien.

---

## 5. AI Proposed Fix

**Temuan yang dipilih:** F-01 — Tidak Ada Authorization pada CRUD

### Pendekatan Perbaikan yang Diusulkan:

**Langkah 1: Tambah kolom `created_by` pada migration `jadwal_kunjungan`**

Buat migration baru:

```php
Schema::table('jadwal_kunjungan', function (Blueprint $table) {
    $table->foreignUuid('created_by')->nullable()->constrained('users', 'id');
});
```

**Langkah 2: Update model `JadwalKunjungan`**

Tambahkan `created_by` ke `$fillable` dan relasi:

```php
protected $fillable = [
    'id_jadwal', 'kode_jadwal', 'nama_pengunjung',
    'tanggal_kunjungan', 'jenis_id', 'catatan', 'created_by',
];

public function creator(): BelongsTo
{
    return $this->belongsTo(User::class, 'created_by', 'id');
}
```

**Langkah 3: Buat Laravel Policy `JadwalKunjunganPolicy`**

```php
class JadwalKunjunganPolicy
{
    public function viewAny(User $user): bool
    {
        // ADMIN dan SUPERVISOR bisa melihat semua
        return in_array($user->levelDetail->kode_level, ['ADMIN', 'SUPERVISOR']);
    }

    public function view(User $user, JadwalKunjungan $jadwal): bool
    {
        if (in_array($user->levelDetail->kode_level, ['ADMIN', 'SUPERVISOR'])) {
            return true;
        }
        return $jadwal->created_by === $user->id;
    }

    public function update(User $user, JadwalKunjungan $jadwal): bool
    {
        if (in_array($user->levelDetail->kode_level, ['ADMIN', 'SUPERVISOR'])) {
            return true;
        }
        return $jadwal->created_by === $user->id;
    }

    public function delete(User $user, JadwalKunjungan $jadwal): bool
    {
        return in_array($user->levelDetail->kode_level, ['ADMIN', 'SUPERVISOR']);
    }
}
```

**Langkah 4: Update Controller**

```php
public function createJadwalKunjungan(Request $request)
{
    // ... validasi ...
    $jadwal = JadwalKunjungan::create([
        // ... fields ...
        'created_by' => $request->user()->id,
    ]);
    // ...
}

public function getJadwalKunjungan(Request $request)
{
    $user = $request->user();
    if (in_array($user->levelDetail->kode_level, ['ADMIN', 'SUPERVISOR'])) {
        $jadwal = JadwalKunjungan::with('detailJenis')->paginate(20);
    } else {
        $jadwal = JadwalKunjungan::with('detailJenis')
            ->where('created_by', $user->id)
            ->paginate(20);
    }
    // ...
}

public function getJadwalKunjunganbyID(Request $request, $id)
{
    $jadwal = JadwalKunjungan::where('id_jadwal', $id)->firstOrFail();
    $this->authorize('view', $jadwal);
    // ...
}

public function updateJadwalKunjungan(Request $request, $id)
{
    $jadwal = JadwalKunjungan::where('id_jadwal', $id)->firstOrFail();
    $this->authorize('update', $jadwal);
    // ... validasi + update ...
}
```

---

## 6. Critical Review of AI Proposed Fix

### ✅ Apa yang Sudah Benar

1. **Menambahkan `created_by`** — Ini adalah langkah fundamental yang benar. Tanpa ownership tracking, authorization per-record tidak mungkin dilakukan.
2. **Menggunakan Laravel Policy** — Mengikuti convention Laravel untuk authorization, bukan custom middleware ad-hoc. Ini tepat karena authorization di sini bersifat per-record (bukan hanya per-role).
3. **Role-based bypass untuk ADMIN/SUPERVISOR** — Konsisten dengan pola yang sudah ada di `CheckUserLevel` middleware.
4. **Pagination + eager loading** — Memperbaiki N+1 query dan performance issue (F-06) sekaligus.
5. **`$this->authorize()` di controller** — Menggunakan mekanisme bawaan Laravel, menghasilkan response 403 yang proper.

### ⚠️ Apa yang Masih Kurang

1. **Migration `created_by` nullable** — Ini memungkinkan data lama (tanpa `created_by`) tetap valid. Namun, **policy harus menangani kasus `created_by === null`** — jika tidak, record lama yang `created_by`-nya null tidak bisa diakses oleh siapapun selain ADMIN/SUPERVISOR.

   Fix: Tambahkan penanganan di policy:

   ```php
   public function view(User $user, JadwalKunjungan $jadwal): bool
   {
       if (in_array($user->levelDetail->kode_level, ['ADMIN', 'SUPERVISOR'])) {
           return true;
       }
       // Record lama tanpa created_by — hanya ADMIN/SUPERVISOR yang bisa akses
       if ($jadwal->created_by === null) {
           return false;
       }
       return $jadwal->created_by === $user->id;
   }
   ```

2. **Policy belum di-register** — Solusi tidak menyebutkan registrasi policy di `AuthServiceProvider`. Tanpa ini, `$this->authorize()` tidak akan berfungsi.

3. **`getJadwalKunjungan()` melakukan role check di controller** — Ini menduplikasi logika yang seharusnya ada di policy (`viewAny`). Sebaiknya gunakan `$this->authorize('viewAny', JadwalKunjungan::class)` dan biarkan policy yang menentukan scope query (atau gunakan Eloquent scope).

4. **Tidak ada audit trail** — Fix ini hanya menyelesaikan authorization, bukan auditability. `created_by` mencatat siapa yang membuat, tetapi **siapa yang mengubah/menghapus tetap tidak tercatat**. Perlu ditambahkan `updated_by` atau mekanisme audit log yang lebih comprehensive.

5. **`created_by` ada di `$fillable`** — Ini memungkinkan user mengirim `created_by` via request dan **meng-impersonate user lain sebagai creator**. Field `created_by` seharusnya **tidak ada di `$fillable`**, dan diset secara eksplisit di controller saja:
   ```php
   $jadwal = new JadwalKunjungan($validated);
   $jadwal->created_by = $request->user()->id;
   $jadwal->save();
   ```

### ❓ Apakah AI Memahami Konteks Data Kesehatan?

Sebagian. AI memahami bahwa ownership check diperlukan, tetapi **tidak mempertimbangkan**:

- Skenario di mana seorang petugas perlu mengakses data pasien yang di-create oleh petugas lain (misalnya, shift handover atau cross-referral).
- Apakah `created_by === owner` adalah model ownership yang tepat untuk data kesehatan (bisa jadi yang relevan adalah "unit/departemen" bukan individual user).
- Kebutuhan audit trail untuk perubahan authorization rule.

### ❓ Apakah Ada Masalah Baru yang Ditimbulkan?

Ya:

1. **`created_by` di `$fillable` = privilege escalation** — User bisa set `created_by` ke user lain saat create.
2. **Record lama tanpa `created_by`** bisa menjadi "orphaned" — tidak bisa diakses/diubah oleh PETUGAS.

### AI Fix Verdict

### ✅ **Accept with Modifications**

**Alasan:**
Pendekatan fundamentalnya benar (kolom ownership, Laravel Policy, authorize di controller). Modifikasi yang diperlukan sebelum implementasi:

1. **Hapus `created_by` dari `$fillable`** — set di controller saja untuk mencegah impersonation.
2. **Register policy di `AuthServiceProvider`**.
3. **Tangani `created_by === null`** di policy untuk backward compatibility.
4. **Pertimbangkan model ownership berbasis unit/departemen** jika bisnis memerlukannya, bukan hanya individual user.
5. **Tambahkan `updated_by`** sebagai langkah awal menuju audit trail (meskipun audit trail lengkap tetap diperlukan sebagai perbaikan terpisah — lihat F-02).

---

## 7. Final Verdict

Repository ini menunjukkan pemahaman dasar yang baik terhadap Laravel (penggunaan Sanctum, UUID, soft deletes, fillable whitelist, password hashing). Namun, untuk sistem yang menangani **data kesehatan pasien**, ada tiga kelemahan arsitektural fundamental:

| #   | Masalah                                      | Severity | Status           |
| --- | -------------------------------------------- | -------- | ---------------- |
| 1   | Tidak ada authorization per-record (IDOR)    | Critical | Wajib diperbaiki |
| 2   | Tidak ada audit trail                        | Critical | Wajib diperbaiki |
| 3   | Validasi update hilang + credential exposure | High     | Wajib diperbaiki |

**PR Decision: 🚫 Request Changes**

Kode tidak boleh di-merge sebelum minimal point #1 (authorization) dan #3 (validasi + credential cleanup) diperbaiki. Point #2 (audit trail) idealnya juga diselesaikan sebelum merge, tetapi jika ada constraint waktu, bisa diikutkan sebagai follow-up PR **dengan catatan bahwa setiap perubahan data yang terjadi antara merge dan implementasi audit trail tidak akan tercatat**.

> **Catatan penting:** Review ini didasarkan sepenuhnya pada kode yang tersedia di repository. Konfigurasi production (reverse proxy, WAF, network segmentation) yang mungkin memitigasi sebagian risiko tidak dapat dinilai dari kode saja.
