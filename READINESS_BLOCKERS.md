# Kesiapan penggunaan bersama

Target darurat: aplikasi dapat dipakai bersama oleh tim pada **Jumat, 4 Desember 2026 sebelum pukul 12.00 WIB**.

Catatan ini merangkum pemeriksaan pada 3 Desember 2026. Status `belum diverifikasi` berarti belum ada bukti yang cukup; jangan menganggapnya selesai hanya karena kodenya terlihat tersedia.

## Penghambat yang sudah terkonfirmasi

- [ ] **Test suite belum lulus.** `php artisan test --compact`: 197 test, 183 lulus, 10 gagal, 4 dilewati.
  - Dua kegagalan di `TaskLifecycleTest`: ekspektasi workflow/reason/evidence tidak sesuai perilaku saat ini. Periksa aturan produk dan implementasi sebelum mengubah salah satunya.
  - Kegagalan lain: test registrasi dan profile login, beberapa respons `302` padahal test mengharapkan `200`, jumlah status pada Dashboard Project (6 aktual, 7 diharapkan), dan ukuran data pagination aktivitas.
  - Penyebab setiap kegagalan belum ditriase. Jangan menonaktifkan atau menghapus test untuk membuat suite hijau.
- [ ] **Fase Meeting belum berstatus jelas.** `IMPLEMENTATION_PLAN.md` menyebut Fase 15 belum dimulai dan menangguhkan klaim kesiapan sampai fase itu selesai. Namun saat pemeriksaan ada file Meeting baru yang belum dilacak Git. Rekonsiliasi dokumen, implementasi, permission, migrasi, dan test; tentukan apakah Meeting memang wajib untuk pilot darurat.
- [ ] **Perubahan workspace belum siap dipaketkan.** `git status` menunjukkan banyak file berubah dan file baru belum dilacak, termasuk migration Meeting serta perubahan pada alur task, admin, navigasi, dan aktivitas. Review diff, pastikan seluruh perubahan yang diperlukan memang masuk, lalu buat commit/deploy yang dapat dipulihkan.
- [ ] **Deployment bersama belum terbukti tersedia.** Tidak ditemukan konfigurasi deployment pada berkas yang diperiksa. Belum ada bukti URL staging/production, database bersama, HTTPS, atau konfigurasi production yang aktif.
- [ ] **Kriteria pilot belum memiliki bukti hasil.** Dokumen fase akhir meminta pilot lintas Unit dan pengukuran usability, permission, serta performa. Bukti pelaksanaan dan hasil pilot tidak ditemukan pada pemeriksaan ini.

## Verifikasi wajib sebelum tim mulai memakai

- [ ] Triase dan perbaiki 10 test gagal; jalankan ulang suite. Catat alasan empat test yang dilewati.
- [ ] `npm run types:check` sudah lulus **0 error** pada pemeriksaan ini, tetapi masih melaporkan 15 warning di 5 file. Tinjau warning yang memengaruhi alur pilot.
- [ ] Jalankan production build; hasil build belum diverifikasi.
- [ ] Deploy ke satu lingkungan bersama yang dapat diakses tim melalui HTTPS. Pastikan migrasi berhasil, storage, session, queue/cache, dan email yang diperlukan berfungsi. Jangan masukkan rahasia deployment ke repo.
- [ ] Buat akun/akses anggota pilot dan verifikasi alur login, reset akses, keanggotaan Workspace/Unit/Project, serta pembatasan akses antaranggota.
- [ ] Jalankan smoke test dengan minimal dua akun berbeda: buat Task, ubah status, komentar/bukti, lihat Activity/Audit Log, dan pastikan pengguna tanpa izin ditolak.
- [ ] Verifikasi backup database dan cara memulihkan rilis/data sebelum memasukkan pekerjaan nyata.
- [ ] Cek layar desktop dan mobile pada alur yang dipakai pilot, termasuk empty/error/unauthorized dan Project archived bila relevan.
- [ ] Tetapkan siapa yang menjadi admin pilot dan cara melaporkan masalah selama penggunaan darurat.

## Bukti yang sudah diperiksa

- `IMPLEMENTATION_PLAN.md`: Fase 14 tertulis selesai; Fase 15 tertulis belum dimulai. Dokumen menyatakan kesiapan penuh ditangguhkan sampai Fase 15 selesai dan tervalidasi.
- `PRD.md`: MVP Follow-up mencakup Meeting dan notulen; DoD memerlukan permission, validasi, test, serta responsive QA.
- Test backend: 183/197 lulus, 10 gagal, 4 dilewati.
- Type check frontend: 0 error, 15 warning di 5 file.
- Git: ada perubahan tracked dan file baru yang belum dilacak.
- Deployment aktif, production build, HTTPS, backup, serta hasil pilot belum dikonfirmasi.

## Keputusan untuk target besok

Prioritaskan satu pilot internal yang aman dan dapat dipulihkan. Fitur di luar alur inti pilot boleh ditunda hanya jika tidak dibutuhkan tim dan dinonaktifkan atau tidak ditampilkan. Jangan menyatakan aplikasi siap dipakai luas sebelum izin, test, deployment, dan backup terverifikasi.
