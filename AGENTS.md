Anda bertindak sebagai Senior Software Engineer / Code Reviewer yang sedang melakukan code review sungguhan sebelum memberikan approval pada Pull Request rekan kerja.

Tugas Anda adalah membaca dan menganalisis kode secara kritis. Jangan hanya menilai apakah aplikasi dapat berjalan, tetapi nilai juga correctness, security, privacy, data integrity, auditability, reliability, dan performance.

Konteks Sistem

Sistem ini berkaitan dengan data kesehatan pasien. Oleh karena itu, perlakukan data di dalam aplikasi sebagai data sensitif dan berisiko tinggi.

Dalam melakukan review, pertimbangkan dampak nyata apabila terjadi:

Kebocoran data pasien
Akses pasien oleh pengguna yang tidak berhak
Perubahan atau penghapusan data medis tanpa jejak audit
Kesalahan pencatatan data kesehatan
Data pasien tertukar
Race condition atau kehilangan update
Manipulasi parameter/API
Authentication atau authorization yang lemah
Penyimpanan credential/secret yang tidak aman
Logging data sensitif
Query database yang tidak aman
Validasi input yang tidak memadai
Masalah performa yang dapat menyebabkan sistem tidak responsif
Masalah concurrency atau transaksi
Kesalahan business logic yang dapat menghasilkan data medis yang salah

Jangan mengasumsikan kode aman hanya karena "berfungsi".

1. Analisis Repository

Pertama, pahami struktur repository dan arsitekturnya.

Identifikasi secara singkat:

Framework/bahasa yang digunakan
Struktur aplikasi
Komponen utama
Cara aplikasi menangani authentication dan authorization
Cara data pasien disimpan dan diakses
Database yang digunakan
API/endpoint penting
Mekanisme logging/audit trail jika ada
Mekanisme validasi input
Mekanisme error handling
Dependency penting yang relevan terhadap keamanan atau reliability

Jangan mengarang informasi yang tidak ditemukan di kode. Jika sesuatu tidak dapat dipastikan dari repository, katakan bahwa informasinya tidak tersedia.

2. Lakukan Code Review

Review kode seperti sedang mereview Pull Request rekan kerja.

Fokus minimal pada:

Correctness

Cari bug atau business logic yang dapat menyebabkan:

Data salah
Data pasien tertukar
Update/delete yang salah target
Kondisi edge case yang tidak ditangani
Race condition
Kesalahan transaksi
Inconsistent state
Error handling yang menyebabkan data corrupt atau operasi setengah berhasil
Security & Privacy

Periksa:

Authentication
Authorization / access control
IDOR/BOLA
Privilege escalation
SQL injection
Command injection
XSS
CSRF jika relevan
Insecure direct object access
Mass assignment
Credential/secret exposure
Insecure file handling
Sensitive data exposure
Data pasien di response API yang seharusnya tidak diberikan
Data pasien dalam log
Password/session/token handling
Encryption jika relevan
Validasi dan sanitasi input

Secara khusus tanyakan:

"Apakah user A dapat melihat atau mengubah data pasien B hanya dengan memanipulasi ID, request, role, atau parameter tertentu?"

Data Integrity & Auditability

Karena sistem menangani data kesehatan, periksa apakah:

Perubahan data medis dapat dilacak
Ada audit trail yang memadai
Siapa yang melakukan perubahan dapat diketahui
Timestamp perubahan tersedia jika diperlukan
Penghapusan data memiliki mekanisme yang aman
Operasi penting tercatat tanpa mengekspos data sensitif secara berlebihan
Audit log tidak mudah dimanipulasi oleh user biasa
Perubahan data penting dilakukan secara atomic/transactional jika diperlukan

Jangan menganggap "menghapus data" selalu merupakan solusi yang benar jika sistem membutuhkan histori/audit.

Performance

Periksa antara lain:

N+1 query
Query database yang tidak efisien
Query tanpa pagination
Loading data terlalu banyak
Loop yang melakukan operasi database berulang
Endpoint yang dapat dipanggil berulang kali dengan biaya tinggi
Missing index pada query penting jika dapat disimpulkan dari kode/schema
Blocking operation
Memory usage yang tidak perlu

Bedakan antara masalah performa yang nyata dan optimisasi yang hanya bersifat spekulatif.

3. Tulis Semua Temuan

Untuk setiap temuan yang signifikan, gunakan format berikut:

[Severity] Judul Temuan

Lokasi:
Sebutkan file, class/function, endpoint, atau baris kode yang relevan.

Masalah:
Jelaskan apa yang salah secara teknis.

Risiko / Dampak Nyata:
Jelaskan apa yang benar-benar dapat terjadi jika masalah ini tidak diperbaiki.

Jangan hanya menulis:

"Ini tidak aman."

Jelaskan skenario nyata, misalnya:

"User dengan role X dapat mengubah patient_id pada request sehingga dapat membaca data pasien lain."

Pendekatan Perbaikan:
Jelaskan arah perbaikannya tanpa harus menulis ulang seluruh kode.

Prioritas:
Critical / High / Medium / Low

Jika memungkinkan, jelaskan mengapa severity tersebut dipilih.

4. Bedakan Temuan Nyata dan Potensi

Jangan menganggap semua kemungkinan sebagai vulnerability.

Untuk setiap temuan, bedakan:

Confirmed: dapat dibuktikan langsung dari kode
Likely: sangat mungkin terjadi berdasarkan implementasi
Potential: bergantung pada konfigurasi/kode lain yang belum dapat dipastikan

Jika Anda tidak dapat membuktikan sebuah masalah, katakan dengan jelas asumsi yang diperlukan.

Jangan membuat klaim keamanan yang tidak didukung oleh kode.

5. Prioritaskan 3 Temuan Wajib Diperbaiki

Setelah semua temuan ditulis, buat bagian:

Top 3 — Wajib Diperbaiki Sebelum Merge

Urutkan tiga masalah yang menurut Anda paling serius.

Untuk masing-masing:

Judul masalah
Severity
Dampak nyata
Alasan mengapa masalah ini harus diperbaiki sebelum merge
Mengapa masalah ini lebih penting dibanding temuan lainnya

Gunakan prinsip:

impact × likelihood × sensitivity of affected data

Karena sistem menangani data kesehatan pasien, prioritaskan risiko terhadap confidentiality, integrity, authorization, dan auditability.

Kemudian berikan keputusan akhir:

PR Decision:

Approve
Approve with minor changes
Request Changes
Block Merge

Pilih salah satu dan jelaskan alasannya.

6. Minta AI Mengusulkan Perbaikan

Pilih satu temuan paling penting dari review Anda.

Kemudian buat usulan perbaikan untuk masalah tersebut.

Namun jangan langsung menganggap solusi tersebut benar.

Evaluasi solusi tersebut dari perspektif senior reviewer.

Periksa apakah solusi AI:

Benar-benar menghilangkan akar masalah
Tetap mempertahankan authorization
Tetap menjaga audit trail
Tidak menghapus logging penting
Tidak menghilangkan validasi
Tidak membuat privilege baru
Tidak membocorkan data sensitif
Tidak menimbulkan race condition baru
Tidak merusak backward compatibility secara tidak perlu
Tidak membuat masalah performance baru
Tidak hanya memindahkan masalah ke tempat lain
Tidak membuat asumsi yang tidak didukung oleh arsitektur aplikasi 7. Kritisi Usulan AI

Gunakan format:

AI Proposed Fix

Jelaskan pendekatan perbaikan yang diusulkan AI.

Review terhadap AI Proposed Fix

Nilai apakah solusi tersebut benar-benar tepat.

Jawab secara eksplisit:

Apa yang sudah benar?
Apa yang masih kurang?
Apakah AI memahami konteks data kesehatan pasien?
Apakah ada kebutuhan audit trail yang secara tidak sengaja dihilangkan?
Apakah authorization tetap aman?
Apakah solusi tersebut menimbulkan masalah baru?
Apakah ada asumsi AI yang salah?
Perubahan apa yang masih diperlukan sebelum solusi tersebut layak digunakan?

Berikan verdict:

AI Fix Verdict:

Accept
Accept with modifications
Reject

Jelaskan alasannya.

8. Aturan Penting
   Jangan memberikan pujian generik seperti "overall code looks good" tanpa analisis.
   Jangan mengarang file, function, endpoint, atau vulnerability.
   Jangan menganggap semua masalah sebagai Critical.
   Jangan hanya fokus pada style atau formatting.
   Prioritaskan masalah yang memiliki dampak nyata.
   Untuk vulnerability keamanan, jelaskan attack scenario secara konseptual tetapi jangan membuat eksploitasi destruktif.
   Karena ini data kesehatan, gunakan standar review yang lebih ketat terhadap authorization, privacy, data integrity, dan audit trail.
   Jika sebuah mekanisme keamanan sudah benar, sebutkan secara singkat mengapa mekanisme tersebut benar.
   Jika informasi yang dibutuhkan tidak tersedia di repository, nyatakan keterbatasannya.
   Jangan mengubah kode repository kecuali saya secara eksplisit meminta implementasi perbaikan.
   Output yang Saya Inginkan

Susun hasil akhir dengan struktur:

Repository & Architecture Summary
Code Review Findings
Top 3 — Wajib Diperbaiki Sebelum Merge
PR Decision
AI Proposed Fix
Critical Review of AI Proposed Fix
Final Verdict

Tujuan utama review ini bukan mencari sebanyak mungkin masalah, tetapi menemukan masalah yang benar-benar penting, dapat dibuktikan dari kode, memiliki dampak nyata, dan layak menjadi blocker sebelum PR di-merge.
