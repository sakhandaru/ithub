# Draft Konsep dan Blueprint Integrasi Performance Workspace ithub

## 1. Status dokumen

Dokumen ini menjadi rancangan produk untuk mengembangkan ithub dari sistem manajemen Task menjadi ruang kerja personal, pusat koordinasi tim, dan sumber insight kinerja.

Dokumen ini belum menggantikan `PRD.md`, `DESIGN.md`, atau `IMPLEMENTATION_PLAN.md`. Perubahan produk baru dapat diimplementasikan setelah scope, permission, acceptance criteria, dan urutan delivery dipindahkan ke dokumen sumber tersebut.

## 2. Ringkasan arah produk

ithub membantu perusahaan:

- mengelola Unit, Project, dan Task;
- membantu setiap orang menentukan pekerjaan yang perlu didahulukan;
- menyusun rencana kerja harian;
- memantau workload, risiko, dan hambatan;
- mengoordinasikan bantuan dan redistribusi pekerjaan;
- merefleksikan hasil kerja mingguan;
- memahami pola kontribusi dan kesehatan operasional tim;
- menyediakan konteks yang sehat untuk percakapan kinerja.

ithub bukan alat pengawasan aktivitas. Sistem harus membantu orang bekerja lebih baik, membantu atasan menghilangkan hambatan, dan membantu perusahaan memperbaiki proses.

Tiga pertanyaan utama yang harus dijawab:

### Untuk user

> Apa yang perlu aku kerjakan sekarang, dan mengapa itu penting?

### Untuk atasan

> Siapa yang membutuhkan bantuan, dan pekerjaan apa yang sedang berisiko?

### Untuk perusahaan

> Bagaimana pola kerja, kontribusi, kapasitas, dan kesehatan operasional tim?

## 3. Diagnosis sistem saat ini

### 3.1 Fondasi yang sudah kuat

Kemampuan berikut dipertahankan dan menjadi fondasi konsep baru:

- Unit, Project, membership, dan permission;
- Task dengan PIC, deadline, priority, status, expected outcome, milestone, module, dan release;
- status `Blocked`, alasan hambatan, serta relasi `Blocks` dan `Blocked by`;
- Project Lead dan Project role;
- Activity Log dan Audit Log;
- komentar, attachment, bukti, dan catatan penyelesaian;
- Project Update dengan health, pencapaian, risiko, keputusan, dan langkah berikutnya;
- notifikasi in-app;
- Global Search dan Saved View;
- Dashboard Project, Dashboard Unit, dan Analitik Unit;
- navigasi dua tingkat.

Fondasi tersebut mencakup sebagian besar kebutuhan eksekusi pekerjaan. Produk baru tidak memerlukan Task engine kedua.

### 3.2 Kemampuan yang belum tersedia

- rencana kerja harian;
- fokus utama user;
- urutan prioritas personal;
- estimasi usaha sebuah Task;
- kapasitas kerja user;
- histori perubahan status yang terstruktur;
- durasi sebuah Task berada dalam status tertentu;
- blocker sebagai objek yang dapat ditangani dan diselesaikan;
- daily check-in personal;
- weekly review personal;
- goal individu;
- hubungan struktural user dengan atasannya;
- halaman personal setiap anggota;
- insight kinerja yang mempertimbangkan konteks;
- batas akses untuk data personal dan evaluasi kinerja.

### 3.3 Masalah pengalaman saat ini

Dashboard dan halaman Tugas Saya masih berorientasi pada ringkasan jumlah Task, daftar Project, dan aktivitas terbaru. Informasinya benar, tetapi belum cukup membantu user mengambil keputusan.

Pertanyaan yang belum dijawab dengan baik:

- pekerjaan mana yang harus dimulai sekarang;
- mengapa pekerjaan tersebut lebih penting;
- berapa banyak pekerjaan yang realistis diselesaikan hari ini;
- apa yang sedang menunggu atau menghambat;
- kapan user perlu meminta bantuan;
- apakah workload seseorang masih sehat.

Barisan kartu statistik tidak boleh menjadi struktur default untuk semua dashboard. Angka hanya ditampilkan jika membantu keputusan nyata.

## 4. Model pengalaman produk

ithub dikembangkan melalui tiga lapisan:

```text
Eksekusi
Mengelola dan menyelesaikan pekerjaan
Task · Project · Deadline · Bukti

Koordinasi
Menjaga pekerjaan tetap bergerak
Fokus · Workload · Blocker · Bantuan · Risiko

Pengembangan
Memahami pola kerja dan meningkatkan performa
Weekly Review · Goal · Insight · Percakapan kinerja
```

Kondisi produk saat ini:

- lapisan Eksekusi sudah kuat;
- lapisan Koordinasi tersedia sebagian;
- lapisan Pengembangan masih perlu dibangun.

## 5. Prinsip produk

- Fokus utama adalah membantu user bekerja lebih baik.
- Sistem membantu mengambil keputusan, bukan hanya menampilkan data.
- Rekomendasi selalu disertai alasan yang mudah dipahami.
- User tetap menentukan rencana akhir pekerjaannya.
- Jumlah Task bukan satu-satunya indikator kinerja.
- Pekerjaan blocked tidak otomatis berarti user berkinerja buruk.
- Workload harus mempertimbangkan usaha, deadline, dan konteks Project.
- Dashboard atasan digunakan untuk koordinasi dan bantuan, bukan pengawasan berlebihan.
- KPI dapat berbeda berdasarkan jenis pekerjaan dan Unit.
- User memiliki ruang untuk menjelaskan konteks pekerjaannya.
- Tidak ada leaderboard individu sebagai fitur utama.
- Insight membantu percakapan, bukan menggantikan keputusan manusia.
- Data pribadi tidak otomatis dapat dibaca Admin atau Project Lead.
- Semua angka, tren, dan rekomendasi harus berasal dari data nyata.

## 6. Struktur produk baru

### 6.1 Eksekusi

- Ruang Kerja Saya;
- Tugas Saya;
- Project;
- Unit;
- Task planning;
- bukti dan penyelesaian.

### 6.2 Koordinasi

- fokus tim;
- workload dan capacity;
- blocker dan bantuan;
- risiko pekerjaan;
- permintaan update;
- redistribusi Task;
- Project health.

### 6.3 Pengembangan

- daily check-in;
- weekly review;
- personal goal;
- performance insight;
- catatan manager;
- tren dan pola kerja.

## 7. Ruang Kerja Saya

Dashboard global dirombak menjadi `Ruang Kerja Saya`. Halaman ini menjadi tujuan utama setelah login.

Tugas utamanya:

> Membantu user memilih dan menyelesaikan pekerjaan yang paling tepat.

### 7.1 Fokus berikutnya

Bagian paling dominan berisi maksimal tiga pekerjaan yang direkomendasikan.

Alasan rekomendasi dapat berupa:

- deadline mendekat;
- priority tinggi atau urgent;
- memblokir pekerjaan lain;
- belum bergerak dalam waktu tertentu;
- milestone atau release mendekati target;
- menunggu update dari user;
- sudah direncanakan untuk hari ini;
- Project sedang memiliki risiko;
- kapasitas hari ini masih tersedia.

Aksi langsung:

- mulai mengerjakan;
- tandai selesai;
- jadwalkan ulang;
- laporkan hambatan;
- minta bantuan;
- buka konteks Task.

Rekomendasi tanpa alasan tidak boleh ditampilkan.

### 7.2 Rencana hari ini

User menyusun pekerjaan harian menjadi:

- fokus utama;
- pekerjaan pendukung;
- pekerjaan opsional;
- pekerjaan yang selesai;
- pekerjaan yang dibawa ke hari berikutnya.

Sistem dapat menyarankan Task, tetapi user tetap mengonfirmasi rencana akhir.

### 7.3 Perlu perhatian

Bagian ini berupa antrean tindakan, bukan kartu statistik:

- Task terlambat;
- Task blocked;
- permintaan update;
- review yang menunggu;
- deadline berisiko;
- Task yang lama tidak bergerak;
- Task yang memerlukan keputusan user.

### 7.4 Ringkasan hari

Ringkasan kecil menampilkan:

- pekerjaan yang selesai hari ini;
- pekerjaan yang masih berjalan;
- pekerjaan yang dijadwalkan ulang;
- blocker aktif.

### 7.5 Check-in singkat

Check-in dapat diisi dalam waktu kurang dari satu menit:

- fokus hari ini;
- kondisi target;
- kendala;
- bantuan yang dibutuhkan;
- pekerjaan penting di luar sistem;
- keyakinan bahwa rencana dapat selesai.

## 8. Tugas Saya

`Ruang Kerja Saya` dan `Tugas Saya` memiliki fungsi berbeda.

### Ruang Kerja Saya

Digunakan untuk mengambil keputusan dan bekerja hari ini.

### Tugas Saya

Digunakan untuk mengelola seluruh inventory pekerjaan personal:

- seluruh Task aktif;
- terjadwal;
- belum terjadwal;
- terlambat;
- menunggu;
- blocked;
- selesai;
- lintas Unit dan Project.

Saved View yang sudah tersedia digunakan untuk menyimpan sudut pandang personal, misalnya:

- pekerjaan minggu ini;
- menunggu review;
- tanpa deadline;
- Project prioritas;
- pekerjaan yang perlu follow-up.

## 9. Rekomendasi prioritas

Sistem menyarankan urutan pekerjaan berdasarkan kombinasi:

- deadline;
- priority;
- dampak terhadap Project;
- dependency;
- usia pekerjaan aktif;
- kondisi Project;
- milestone dan release;
- kapasitas user;
- rencana harian yang sudah dipilih;
- kebutuhan review atau bantuan.

Rekomendasi tidak boleh menjadi keputusan yang tidak dapat dijelaskan. User dapat mengabaikan saran dan menyusun ulang rencananya.

## 10. Workload dan capacity

Jumlah Task saja tidak cukup untuk mengukur workload. Satu orang dengan lima Task besar dapat lebih terbebani daripada orang dengan dua belas Task kecil.

### 10.1 Estimasi awal

Estimasi usaha menggunakan skala sederhana:

- XS: sangat singkat;
- S: ringan;
- M: sedang;
- L: besar;
- XL: perlu dipecah.

Jam kerja tidak menjadi default pada tahap awal karena dapat memberikan kesan presisi tanpa kualitas data yang memadai.

### 10.2 Perhitungan workload

Workload mempertimbangkan:

```text
Pekerjaan aktif
+ estimasi usaha
+ deadline
+ priority
+ jumlah Project aktif
+ blocker
+ kapasitas mingguan
```

Status yang ditampilkan:

- masih tersedia;
- seimbang;
- mendekati kapasitas;
- overload;
- kapasitas belum diketahui.

Status workload digunakan untuk redistribusi pekerjaan, bukan sebagai nilai performa.

## 11. Blocker dan bantuan

Blocker dikembangkan dari alasan status menjadi alur bantuan yang dapat ditindaklanjuti.

Informasi yang dibutuhkan:

- jenis kendala;
- sejak kapan;
- menunggu siapa;
- bantuan yang dibutuhkan;
- penanggung jawab tindak lanjut;
- target penyelesaian;
- status terbuka atau terselesaikan;
- catatan penyelesaian.

Jenis blocker:

- menunggu keputusan;
- menunggu approval;
- menunggu akses;
- menunggu pihak lain;
- kendala teknis;
- kekurangan informasi;
- kapasitas;
- lainnya.

Ketika blocker dilaporkan, sistem membuat permintaan bantuan yang muncul di Team Coordination dan notifikasi pihak terkait.

Blocker yang lama tidak terselesaikan dapat menjadi sinyal masalah proses atau organisasi. Kondisi tersebut tidak otomatis menjadi penilaian negatif terhadap PIC.

## 12. Team Coordination

Team Coordination menjadi pengembangan Dashboard Unit, bukan halaman terpisah yang menduplikasi data.

### 12.1 Antrean perhatian

Urutan berdasarkan kebutuhan tindakan:

1. Blocker yang membutuhkan bantuan.
2. Deadline yang berisiko.
3. Pekerjaan terlambat.
4. Task tanpa PIC.
5. Task tanpa update.
6. Ketimpangan workload.

### 12.2 Fokus tim hari ini

Setiap anggota menampilkan:

- fokus utama;
- pekerjaan aktif;
- kapasitas;
- blocker;
- status check-in;
- kebutuhan bantuan.

Sistem tidak memantau aktivitas layar, waktu online, atau gerakan user.

### 12.3 Workload tim

Tampilan per orang memuat:

- beban terencana;
- kapasitas;
- Task aktif;
- deadline terdekat;
- Project aktif;
- indikator risiko.

Aksi utama:

- pindahkan Task;
- ubah deadline;
- minta update;
- bantu blocker;
- buka profil kerja anggota.

### 12.4 Risiko Project

Menggunakan data yang sudah tersedia:

- Project health;
- milestone;
- overdue;
- blocked;
- Project Update;
- release;
- aktivitas terakhir.

## 13. Halaman personal user

Setiap user memiliki dua sudut pandang.

### 13.1 Halaman Saya

Privat untuk user tersebut:

- fokus hari ini;
- rencana mingguan;
- workload;
- goal;
- check-in;
- weekly review;
- insight pribadi;
- riwayat pencapaian;
- area yang ingin diperbaiki.

### 13.2 Profil Kerja Anggota

Terlihat sesuai scope atasan atau Project Lead:

- tanggung jawab aktif;
- fokus yang dibagikan;
- Project yang diikuti;
- workload;
- blocker;
- delivery trend;
- weekly review yang dibagikan;
- goal yang dibagikan.

Profil kerja bukan profil HR lengkap dan bukan halaman pengawasan.

Catatan refleksi, evaluasi sensitif, dan pekerjaan di luar scope Project tidak otomatis dapat dilihat oleh Project Lead.

## 14. Weekly Review dan Project Update

### 14.1 Weekly Review personal

Sistem membuat draft berdasarkan data nyata. User kemudian mengonfirmasi dan menambahkan konteks:

- pekerjaan yang selesai;
- pekerjaan yang belum selesai;
- carry-over;
- blocker;
- pencapaian;
- pelajaran;
- bantuan yang dibutuhkan;
- fokus minggu berikutnya.

People Manager dapat menambahkan catatan sesuai permission.

### 14.2 Project Update

Project Update tetap digunakan untuk kondisi Project:

- health;
- accomplishments;
- risks;
- decisions needed;
- next steps.

### 14.3 Integrasi

```text
Task dan aktivitas
    ↓
Draft Weekly Review personal
    ↓
Konteks dari user
    ↓
Ringkasan tim
    ↓
Bahan Project Update
```

Weekly Review dapat membantu Project Lead menyusun Project Update, tetapi tidak otomatis dipublikasikan.

## 15. Personal Goal

Goal dapat berbentuk:

- target mingguan;
- target bulanan;
- milestone Project;
- peningkatan proses;
- pengembangan kemampuan;
- sasaran kolaborasi.

Goal dapat dikaitkan dengan Task, Project, milestone, atau evidence. Progress tidak hanya berasal dari jumlah Task yang selesai.

Goal memiliki:

- pemilik;
- periode;
- deskripsi hasil yang diharapkan;
- indikator keberhasilan;
- progress;
- evidence;
- konteks atau catatan;
- visibility.

## 16. Performance Insight

Fase awal tidak menggunakan satu angka `KPI Score`.

### 16.1 Delivery

- komitmen yang selesai;
- ketepatan terhadap target;
- pekerjaan yang dibawa ke minggu berikutnya;
- progress milestone.

### 16.2 Flow

- usia pekerjaan aktif;
- waktu penyelesaian;
- waktu menunggu;
- durasi blocker;
- jumlah pekerjaan berjalan bersamaan.

### 16.3 Quality

- Task yang dibuka kembali;
- hasil yang memerlukan perbaikan;
- kelengkapan bukti;
- kesesuaian dengan expected outcome.

### 16.4 Collaboration

- blocker yang dibantu;
- pekerjaan lintas Project;
- respons terhadap permintaan review;
- kontribusi pada pencapaian tim.

Jumlah komentar dan mention tidak dihitung sebagai produktivitas mentah.

### 16.5 Planning reliability

- ketepatan perencanaan;
- carry-over;
- perubahan deadline;
- konsistensi update.

### 16.6 Konteks insight

Setiap insight memiliki:

- periode;
- scope;
- sumber data;
- tingkat kelengkapan data;
- konteks penyebab;
- penjelasan dalam bahasa biasa.

Contoh insight yang benar:

> Tiga dari lima pekerjaan terlambat terjadi ketika Anda menangani empat Project aktif secara bersamaan.

Contoh yang harus dihindari:

> Performa Anda menurun 20%.

Insight digunakan untuk membantu perbaikan dan percakapan, bukan sebagai satu-satunya dasar penilaian.

## 17. Model akses dan tanggung jawab

Role login dan Project role yang ada tetap dipertahankan.

### 17.1 Login role

- Admin;
- User;
- Auditor.

### 17.2 Project role

- Project Admin;
- Contributor;
- Commenter;
- Viewer.

### 17.3 Penugasan tanggung jawab

Atasan tidak menjadi role login baru. Tanggung jawab ditambahkan sebagai penugasan:

- Project Lead: koordinasi pekerjaan dalam Project;
- Unit Lead: koordinasi operasional Unit;
- People Manager: review dan pengembangan direct report.

Project Lead belum tentu menjadi atasan struktural.

### 17.4 Batas akses

| Aktor | Akses |
| --- | --- |
| User | Seluruh data kerja dan insight miliknya |
| Project Lead | Koordinasi pekerjaan dalam Project |
| Unit Lead | Kondisi operasional Unit |
| People Manager | Review, goal, dan konteks direct report |
| Admin | Akun, membership, permission, dan konfigurasi; bukan otomatis membaca catatan pribadi |
| Auditor | Bukti dan histori immutable sesuai scope; bukan catatan refleksi personal |

Admin tidak otomatis menjadi performance manager.

## 18. Integrasi dengan kemampuan yang sudah ada

| Bagian sekarang | Keputusan |
| --- | --- |
| Dashboard global | Rombak menjadi Ruang Kerja Saya |
| Tugas Saya | Pertahankan sebagai inventory dan pengelolaan Task personal |
| Dashboard Unit | Rombak menjadi Team Coordination |
| Analitik Unit | Tingkatkan menjadi Insight Unit |
| Dashboard Project | Pertahankan dan tambahkan risiko serta kesehatan delivery |
| Project Update | Integrasikan dengan Weekly Review |
| Notifikasi | Jadikan kontekstual dan mendukung alur bantuan |
| Saved View | Gunakan untuk antrean kerja personal dan tim |
| Activity Log | Gunakan sebagai sumber konteks, bukan KPI langsung |
| Audit Log | Pertahankan untuk governance |
| Administrasi | Tetap terpisah dari manajemen kinerja |
| Global Search | Pertahankan dan perluas sesuai permission |

## 19. Insight Unit

Analitik Unit dikembangkan menjadi empat sudut pandang.

### 19.1 Operasional

- distribusi status;
- overdue;
- blocked;
- tanpa PIC;
- deadline dan milestone.

### 19.2 Aliran Kerja

- aging;
- cycle time;
- bottleneck;
- reopened;
- waktu menunggu.

### 19.3 Kapasitas

- workload;
- distribusi pekerjaan;
- Project aktif;
- overload;
- kapasitas yang belum terpakai.

### 19.4 Perkembangan

- tren delivery;
- goal;
- review;
- konteks performa;
- pola perbaikan.

Donut distribusi status tetap berguna pada sudut pandang Operasional, tetapi bukan visual utama untuk performance.

## 20. Struktur navigasi

Area primer baru bernama `Kinerja` belum diperlukan pada tahap awal karena dapat menduplikasi konteks Pekerjaan.

```text
Pekerjaan
├── Ruang Kerja Saya
├── Tugas Saya
├── Review Saya
│
├── Tim
│   ├── Hari Ini
│   ├── Workload
│   ├── Blocker & Bantuan
│   └── Review Tim
│
├── Unit
│   ├── Projects
│   ├── Dashboard
│   ├── Analitik
│   ├── Aktivitas
│   └── Arsip
│
└── Project
    ├── Beranda
    ├── Task
    ├── Planning
    ├── Update
    ├── Insight
    └── Pengaturan
```

Bagian Tim hanya tampil jika user memiliki scope koordinasi yang nyata.

Area primer `Kinerja` baru dipertimbangkan ketika tersedia proses formal organisasi seperti appraisal, calibration, competency, atau review period.

## 21. Arah UI dan interaction

Arah visual existing tetap dipertahankan:

- Instrument Sans;
- neutral cool;
- indigo sebagai accent;
- radius compact;
- card biasa tetap flat;
- shadow hanya untuk dialog, popover, dan sheet;
- kepadatan informasi operasional;
- navigasi dua tingkat.

### 21.1 Pola yang dihentikan

- barisan empat kartu statistik sebagai pembuka setiap halaman;
- semua informasi dibungkus card;
- grafik tanpa pertanyaan yang dapat dijawab;
- warna sebagai satu-satunya indikator;
- angka besar tanpa konteks;
- halaman personal yang hanya berupa tabel;
- duplikasi Beranda, Tugas Saya, dan Analitik;
- kontrol yang belum memiliki fungsi nyata.

### 21.2 Responsive behavior

- Desktop memakai planner dua panel antara fokus dan antrean.
- Tablet menempatkan fokus di atas dan antrean pada panel berikutnya.
- Mobile memakai satu alur vertikal: fokus, rencana, lalu perhatian.
- Team workload pada mobile berubah menjadi daftar orang, bukan tabel yang dipaksa mengecil.
- Target sentuh minimal 44 x 44 px.
- Drag-and-drop selalu memiliki alternatif tombol atau menu.
- Navigasi, status, workload, dan risiko tidak hanya mengandalkan warna.

### 21.3 State wajib

Setiap pengalaman baru merancang state yang relevan:

- first use;
- data kosong;
- filter kosong;
- loading;
- network error;
- validation error;
- unauthorized;
- data belum lengkap;
- kapasitas belum ditentukan;
- saved;
- conflict;
- archived;
- not found.

## 22. Urutan pengembangan

### Fase 1: Fondasi kepercayaan

- definisi akses personal dan managerial;
- hubungan People Manager dan Unit Lead;
- estimasi effort;
- kapasitas kerja dasar;
- histori status yang akurat;
- blocker sebagai alur bantuan;
- indikator kelengkapan data.

Fase ini belum membuat KPI.

### Fase 2: Ruang Kerja Saya

- Beranda personal baru;
- fokus berikutnya;
- rencana hari ini;
- rekomendasi prioritas dengan alasan;
- check-in singkat;
- integrasi dengan Tugas Saya.

### Fase 3: Team Coordination

- fokus tim;
- antrean bantuan;
- workload;
- redistribusi Task;
- permintaan update;
- Dashboard Unit baru.

### Fase 4: Weekly Review dan Goal

- draft review dari data nyata;
- konteks user;
- catatan manager;
- Goal dan hubungan Goal dengan Task;
- integrasi dengan Project Update.

### Fase 5: Performance Insight

- Delivery;
- Flow;
- Quality;
- Collaboration;
- Planning reliability;
- perbandingan periode dan penjelasan konteks.

### Fase 6: Governance dan pilot

- kebijakan akses;
- retensi data;
- audit penggunaan insight;
- uji bias indikator;
- pilot pada satu Unit;
- evaluasi sebelum insight digunakan dalam appraisal formal.

## 23. Keputusan produk yang direkomendasikan

1. Atasan formal direpresentasikan sebagai `People Manager`, terpisah dari Project Lead.
2. Estimasi Task awal memakai XS sampai XL, bukan jam.
3. Check-in personal hanya terlihat oleh user dan People Manager; fokus Task tetap dapat terlihat dalam Project.
4. Fase awal tidak memiliki skor KPI tunggal atau leaderboard.
5. Workload digunakan untuk koordinasi dan redistribusi, bukan sebagai nilai performa.
6. Weekly Review dibuat dari data nyata tetapi selalu dapat diberi konteks oleh user.
7. Admin tidak otomatis mendapat akses ke catatan personal dan evaluasi kinerja.

## 24. Hasil akhir

Perubahan utama bukan sekadar menambah halaman Analitik. Pusat sistem berubah dari:

> Apa saja data pekerjaan yang tersedia?

menjadi:

> Apa yang perlu dilakukan, siapa yang membutuhkan bantuan, dan pola apa yang perlu diperbaiki?

Task engine, Project, Saved View, notifikasi, Project Update, Activity Log, dan Audit Log dipertahankan. Dashboard global, Dashboard Unit, Tugas Saya, blocker, serta Analitik dirombak atau ditingkatkan agar mendukung pengalaman personal, koordinasi tim, dan insight kinerja yang adil.
