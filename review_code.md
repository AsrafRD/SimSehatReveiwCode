# Code Review Report — SimSehat Intra Sandbox

## 1. Code Review Findings

Berikut adalah potensi masalah yang ditemukan:

- **[routes/api.php:20-26, JadwalKunjunganController.php]** — **[Tidak Ada Authorization pada Create, Read, dan Update]** — **[Risiko:]** Setiap user (termasuk role terendah seperti PETUGAS) dapat membaca, membuat, dan mengubah data kunjungan pasien manapun tanpa batasan (kerentanan IDOR). Ini membahayakan kerahasiaan data pasien antar unit/departemen. — **[Usulan perbaikan:]** Tambahkan kolom `created_by` ke tabel, buat Laravel Policy untuk memvalidasi hak akses (berdasarkan _role_ dan kepemilikan data), lalu gunakan `$this->authorize()` di tiap method controller terkait.

- **[JadwalKunjunganController.php, config/logging.php]** — **[Tidak Ada Audit Trail]** — **[Risiko:]** Jika ada data medis yang diubah secara tidak sah, tidak mungkin melacak siapa pelakunya, kapan dilakukan, atau data apa yang berubah. Ini sangat berbahaya dan tidak memenuhi standar regulasi sistem informasi kesehatan (rekam medis tidak dapat dipertanggungjawabkan). — **[Usulan perbaikan:]** Buat tabel `audit_logs` dan gunakan _Eloquent Observer_ atau _Event Listener_ pada model `JadwalKunjungan` untuk merekam aksi CREATE, UPDATE, dan DELETE beserta metadata user.

- **[JadwalKunjunganController.php:73-86]** — **[Update Tanpa Validasi]** — **[Risiko:]** Method update menerima semua input `$allowedFields` tanpa melewatinya pada form validasi. Data kunjungan pasien bisa diisi format yang korup (contoh: tanggal berupa _string random_, UUID palsu) yang bisa mengakibatkan kelalaian/kesalahan penanganan medis. — **[Usulan perbaikan:]** Tambahkan `$request->validate([...])` menggunakan parameter `sometimes` di dalam method update (mengadopsi aturan dari fungsi create).

- **[JadwalKunjunganController.php:59-86]** — **[IDOR pada Endpoint Get by ID dan Update]** — **[Risiko:]** Endpoint tidak melakukan pemeriksaan kepemilikan data (_ownership check_). User beritikad buruk bisa mengambil sembarang _UUID_ dari daftar keseluruhan, lalu mengakses dan memanipulasi jadwal kunjungan pasien lain yang bukan wewenangnya. — **[Usulan perbaikan:]** Sama dengan temuan pertama, implementasikan Laravel Policy yang membatasi agar user hanya bisa membaca/mengubah jika `$jadwal->created_by === $user->id` atau jika rolenya adalah `ADMIN`.

- **[JadwalKunjunganController.php:42-57]** — **[Method getJadwalKunjungan() Menggunakan `::all()` Tanpa Pagination]** — **[Risiko:]** Menyebabkan _N+1 query problem_ (meledakkan jumlah _query_ ke database) dan pemborosan memori. Jika data rumah sakit membengkak, endpoint ini berpotensi membuat server crash dan mempermudah kebocoran _bulk data exfiltration_. — **[Usulan perbaikan:]** Ganti penggunaan `::all()` dengan `.paginate(20)` disertai _eager loading_ relasi (`with('detailJenis')`).

- **[routes/api.php:21]** — **[Logout Menggunakan HTTP GET]** — **[Risiko:]** Rentan terhadap _Cross-Site Request Forgery (CSRF)_. Sesi petugas loket medis dapat diputus secara diam-diam (misalnya melalui tag image berbahaya `<img src="/api/logout">`), menyebabkan progress penginputan data rekam medis pasien hilang. — **[Usulan perbaikan:]** Ubah tipe route di `api.php` dari `Route::get` menjadi `Route::post` (atau `DELETE`).

- **[JadwalKunjunganController.php:22-34]** — **[Race Condition pada Pengecekan kode_jadwal Unik]** — **[Risiko:]** Jika dua petugas secara bersamaan meregistrasikan pasien dengan `kode_jadwal` yang sama, pengecekan `->exists()` bisa lolos untuk keduanya. Database akan merespons _Constraint Violation_ berbentuk _Error 500_ yang membingungkan dan berisiko mengekspos _stack trace_. — **[Usulan perbaikan:]** Gunakan blok `try-catch` saat mengeksekusi `create()` untuk menahan _QueryException_ secara aman, atau terapkan eksekusi di dalam _database transaction_.

- **[config/cors.php:6]** — **[CORS Konfigurasi Terlalu Permisif (allowed_origins: *)]** — **[Risiko:]** Origin _website_ dari domain jahat mana pun bisa mencoba melakukan request API ke server SIM Sehat. Walaupun _cookie/credential_ ditahan oleh browser, kebijakan ini terlalu longgar dan berpotensi membocorkan data publik API. — **[Usulan perbaikan:]** Ganti wildcard `*` dengan URL spesifik domain _frontend_ rumah sakit atau _dashboard_ milik internal admin.

- **[JadwalKunjunganController.php:75-77]** — **[kode_jadwal Tidak Dapat Diubah pada Update tanpa Peringatan]** — **[Risiko:]** Field `kode_jadwal` diabaikan secara diam-diam. Hal ini menghasilkan _developer experience_ (DX) yang buruk dan membingungkan karena API mengembalikan respons 200 OK padahal data _kode_jadwal_ tidak terubah. — **[Usulan perbaikan:]** Dokumentasikan peringatan bahwa _field_ ini _immutable_, atau buang _field_ tersebut (beserta peringatan HTTP 422) jika dikirim dalam payload update.

- **[routes/api.php:18, RouteServiceProvider.php:17]** — **[Tidak Ada Rate Limiting Khusus pada Endpoint Login]** — **[Risiko:]** Otentikasi bergantung pada _rate limiter_ global (60 permintaan/menit). Jumlah ini terlalu besar dan membuka celah serangan _brute-force_ password terhadap akun dokter atau staf (mengizinkan 3.600 tebakan per jam). — **[Usulan perbaikan:]** Lindungi endpoint login secara spesifik menggunakan batasan `RateLimiter::for('login')` (misalnya maksimal 5 percobaan salah per IP per menit).

- **[app/Models/User.php:19-21]** — **[Mass Assignment Vulnerability pada Kolom level_id]** — **[Risiko:]** Kolom `level_id` dimasukkan ke dalam atribut `$fillable`. Jika di masa depan ada endpoint registrasi atau _update profile_ yang menggunakan `$request->all()`, _user_ biasa (atau peretas) dapat menyuntikkan ID level `ADMIN` untuk melakukan _Privilege Escalation_ (mengambil alih sistem secara penuh). — **[Usulan perbaikan:]** Hapus `level_id` dari `$fillable`. Atur relasi hak akses secara manual (_hardcode_ role default) pada level _controller_ atau _service_ saat registrasi/pembuatan akun.

- **[app/Models/JadwalKunjungan.php:18-20]** — **[Mass Assignment Vulnerability pada Primary Key (id_jadwal)]** — **[Risiko:]** _Primary key_ (`id_jadwal`) terekspos di `$fillable`. Hal ini sangat berbahaya karena klien bisa mencoba memanipulasi UUID yang dikirim ke server. Hal ini berpotensi menimpa data jadwal kunjungan orang lain jika sistem sewaktu-waktu mengeksekusi fungsi seperti `updateOrCreate()`. — **[Usulan perbaikan:]** Hapus `id_jadwal` dari daftar `$fillable`. Server harus menjadi satu-satunya otoritas yang menghasilkan UUID (seperti yang sudah dilakukan lewat `Str::uuid()` di controller).

- **[JadwalKunjunganController.php:22-24, 2024_01_01_000005_create_jadwal_kunjungan_table.php]** — **[Bug Validasi Unik vs Soft Delete (Error 500)]** — **[Risiko:]** Skema database menerapkan _unique constraint_ absolut pada `kode_jadwal`, namun _model_ menggunakan fitur `SoftDeletes`. Jika data dengan kode "KDJ-123" dihapus (soft-delete), pengecekan `->exists()` di _controller_ tidak akan mendeteksinya. Namun saat di-insert ulang, _database_ akan menolak karena kode tersebut masih tertinggal secara fisik, dan menyebabkan aplikasi _crash_ (Error 500 DB Exception) alih-alih mengembalikan pesan error validasi (422). — **[Usulan perbaikan:]** Hindari manual checking `->exists()`. Gunakan sintaks bawaan Laravel Form Validation `Rule::unique('jadwal_kunjungan')->whereNull('deleted_at')` dan sesuaikan constraint database.

- **[routes/api.php:26 & 29]** — **[Desain Endpoint Tidak Memenuhi Standar RESTful]** — **[Risiko:]** Penamaan _route_ memasukkan _action verb_ seperti `/jadwal-kunjungan-update/{id}` dan `/jadwal-kunjungan-delete/{id}`. Ini mengindikasikan anti-pattern protokol HTTP. Walaupun tidak berisiko fatal pada infrastruktur, pola ini memancing kebingungan bagi _frontend engineer_, merusak konsistensi dokumentasi API, dan memperumit _developer experience_ (DX) di masa depan. — **[Usulan perbaikan:]** Patuhi konvensi murni REST API dengan mengandalkan fungsi _HTTP Verb_: cukup gunakan URL `PATCH /jadwal-kunjungan/{id}` dan `DELETE /jadwal-kunjungan/{id}` tanpa akhiran kata kerja.

---

## 2. Top 3 — Wajib Diperbaiki Sebelum Merge

### 🔴 #1: Tidak Ada Authorization pada CRUD

**Alasan:**
_Authorization_ adalah garis pertahanan utama terhadap akses tidak sah ke data medis/kesehatan. Tanpa sistem ini, status otentikasi (login) menjadi satu-satunya pelindung, dan setiap _user_ biasa otomatis memiliki akses otoritas absolut untuk melakukan operasi _read/create/update_ pada data mana pun. Ini secara langsung melanggar prinsip _least privilege_ dan _need-to-know_ yang wajib ditegakkan untuk aplikasi data kesehatan pasien.

### 🔴 #2: Tidak Ada Audit Trail

**Alasan:**
Untuk sistem yang menangani riwayat penyakit atau data kesehatan, rekam jejak (_audit trail_) adalah kewajiban operasional, etis, dan regulatori. Jika data rekam jejak medis berubah (baik oleh kesalahan orang dalam atau penyerang eksternal), rumah sakit membutuhkan jejak riwayat siapa yang melakukan operasi tersebut dan rincian perubahannya. Semakin lambat _audit trail_ diimplementasikan, semakin banyak transaksi perubahan pasien yang lewat begitu saja tanpa pengawasan.

### 🟠 #3: Update Tanpa Validasi

**Alasan:**
Walaupun hal ini adalah kecerobohan validasi biasa, imbas ke hilirnya berkaitan kuat terhadap kelangsungan **integritas data**. Data pendaftaran kunjungan/jadwal pasien yang salah struktur dan tidak ditolak oleh sistem bisa menabrak fungsionalitas lain. Kegagalan API dalam membentengi kualitas form validasi mengancam penanganan nyawa pasien akibat beredarnya data informasi yang korup di lingkungan rumah sakit.

---

## 3. AI Proposed Fix

**Temuan yang dipilih:** Tidak Ada Authorization pada CRUD (IDOR)

### Pendekatan Perbaikan yang Diusulkan oleh AI:

**Langkah 1: Tambah kolom `created_by` pada migration `jadwal_kunjungan`**

```php
Schema::table('jadwal_kunjungan', function (Blueprint $table) {
    $table->foreignUuid('created_by')->nullable()->constrained('users', 'id');
});
```

**Langkah 2: Update model `JadwalKunjungan`**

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
        return in_array($user->levelDetail->kode_level, ['ADMIN', 'SUPERVISOR']);
    }

    public function view(User $user, JadwalKunjungan $jadwal): bool
    {
        if (in_array($user->levelDetail->kode_level, ['ADMIN', 'SUPERVISOR'])) {
            return true;
        }
        return $jadwal->created_by === $user->id;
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

public function getJadwalKunjunganbyID(Request $request, $id)
{
    $jadwal = JadwalKunjungan::where('id_jadwal', $id)->firstOrFail();
    $this->authorize('view', $jadwal);
    // ...
}
```

---

## 4. Kritik terhadap usulan AI

1. **Masalah Mass Assignment (Sangat Fatal):** Memasukkan `created_by` ke dalam array `$fillable` di model. Ini celah keamanan parah. Jika ada petugas yang sengaja mengirimkan `"created_by": "<UUID_PETUGAS_LAIN>"` di JSON Payload ketika _create_ data. Karena `$fillable`, database akan menerima dan petugas tersebut berhasil memasukkan data atas nama orang lain. Field ini seharusnya diset murni dari sisi server (via `$request->user()->id`), jangan pernah diekspos ke sisi klien.
2. **Ngga Mikirin Nasib Data Lama (Backward Compatibility):** AI nyaranin kolom baru ini pakai `nullable()`, ini bener sih karena datanya udah ada. Tapi di kode Policy-nya, dia nulis kaku `$jadwal->created_by === $user->id`. Terus gimana nasib ribuan data jadwal lama yang kolom `created_by`-nya masih `null`? Ya keblokir total. Staf biasa ngga bakal bisa ngakses data lama itu lagi. AI nya lupa bikin penanganan buat data _null_ atau _fallback_ logic nya.
3. **Kurang Paham Konteks Operasional (Alur Business):** AI mikirnya "kepemilikan data" itu per individu (kayak postingan sosmed). Padahal kan di rumah sakit, petugas shift pagi yang bikin pendaftaran, terus petugas shift malam yang ngurus sisanya. Kalau dilock cuma buat _creator_-nya aja, operasional pendaftaran bisa macet total pas ganti shift. Seharusnya konsep kepemilikan datanya dibikin per "Unit/Departemen", bukan per individu.

## 5. AI Tools yang saya gunakan

Untuk melakukan review kode ini, saya menggunakan gemini untuk brainstorm terkait soal dan menghasilkan agents.md, lalu kemudian saya menggunakan AI Agent (Google Antigravity) untuk membantu melakukan perbaikan kode.
