# Performance Workspace — Pilot & Rollout Checklist

Dokumen ini adalah checklist operasional untuk PW-29 dan PW-30. Pilot pertama menggunakan Unit `Development`.

## Gate sebelum pilot

- [ ] Unit Development memiliki minimal satu Unit Lead aktif.
- [ ] Setiap user pilot memiliki maksimal satu People Manager aktif.
- [ ] User pilot memahami effort point, Daily Plan, check-in, blocker, dan Weekly Review.
- [ ] Kapasitas default 20 poin sudah dikonfirmasi atau disesuaikan per user.
- [ ] Project pilot memiliki Task aktif yang representatif, bukan hanya data dummy.
- [ ] Sponsor pilot ditunjuk untuk menyelesaikan blocker proses.
- [ ] Privacy policy disampaikan: check-in privat, Goal privat, manager note, dan audit akses.
- [ ] Performance Insight belum dipakai sebagai appraisal selama pilot.

## Operasional mingguan

- Senin: user menyusun Daily Plan dan mengisi kapasitas.
- Setiap hari: user dapat mengisi check-in; blocker wajib memiliki konteks dan owner bila meminta bantuan.
- Jumat: user mengirim Weekly Review.
- Jumat/senin berikutnya: People Manager membaca dan acknowledge review direct report.
- Unit Lead memantau antrean bantuan dan workload, bukan ranking individu.

## Metrik pilot

Catat baseline dan perubahan per minggu tanpa membandingkan individu sebagai leaderboard:

- persentase user dengan Daily Plan;
- persentase Task aktif dengan effort;
- persentase blocker aktif dengan owner atau waiting-on;
- median waktu blocker mendapat respons;
- jumlah carry-over yang memiliki konteks;
- waktu menemukan pekerjaan prioritas;
- kemudahan manager menemukan bantuan yang dibutuhkan;
- feedback rasa dibantu versus diawasi.

## Go / no-go setelah empat minggu

Go jika:

- user memahami alur dan tidak ada kebocoran visibility;
- blocker lebih mudah ditindaklanjuti;
- Weekly Review memiliki konteks yang cukup untuk percakapan manager;
- data quality mencapai threshold insight tanpa memaksa interpretasi;
- tidak ada leaderboard atau KPI score tunggal yang muncul.

No-go jika:

- check-in privat terlihat oleh actor yang tidak berwenang;
- workload digunakan sebagai penilaian tanpa konteks;
- status atau effort diisi sekadar untuk mengejar metrik;
- blocker tidak memiliki owner atau jalur bantuan;
- user merasa sistem terutama digunakan untuk pengawasan.

## Rollout bertahap

1. Selesaikan pilot Development minimal empat minggu.
2. Perbaiki istilah, permission, dan mutation conflict dari temuan pilot.
3. Aktifkan Unit kedua dengan karakter pekerjaan berbeda.
4. Bandingkan kualitas workflow dan coverage, bukan ranking kinerja antar-Unit.
5. Aktifkan insight formal hanya jika threshold data terpenuhi.
6. Jalankan `php artisan performance:prune-data` sebagai dry-run sebelum setiap kebijakan retention; gunakan `--force` hanya setelah review governance.

## Bukti yang harus dilampirkan

- hasil test terfokus dan build produksi;
- screenshot state empty, private, unauthorized, dan data belum cukup;
- export metrik pilot mingguan;
- daftar issue privacy/permission dan resolusinya;
- keputusan Go/No-go beserta owner dan tanggal review.
