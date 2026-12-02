# Performance Workspace ithub: Detailed Implementation Plan

## 1. Status dan fungsi dokumen

Dokumen ini menerjemahkan `PERFORMANCE_WORKSPACE_CONCEPT.md` menjadi rencana delivery yang dapat dikerjakan secara bertahap.

Dokumen ini adalah proposal implementasi pasca-MVP. Sebelum kode fitur baru ditulis:

1. keputusan produk yang relevan dipindahkan ke `PRD.md`;
2. pola layar, interaction, responsive behavior, dan accessibility dipindahkan ke `DESIGN.md`;
3. fase yang disetujui dipromosikan ke `IMPLEMENTATION_PLAN.md`;
4. scope pilot dan acceptance criteria disetujui.

Tujuannya agar sesi coding tidak menebak aturan produk dan tidak menghasilkan halaman yang terlihat selesai tetapi belum aman atau fungsional.

## 2. Outcome program

Program dianggap berhasil jika ithub dapat menjawab:

- apa yang perlu dikerjakan user sekarang;
- mengapa pekerjaan tersebut perlu diprioritaskan;
- apakah rencana hari ini realistis;
- siapa yang membutuhkan bantuan;
- pekerjaan mana yang sedang berisiko;
- bagaimana workload dapat didistribusikan dengan lebih sehat;
- bagaimana pola delivery, flow, quality, dan planning berkembang dari waktu ke waktu.

Program tidak bertujuan:

- memantau waktu online;
- merekam aktivitas layar;
- membuat leaderboard individu;
- menghasilkan skor KPI tunggal;
- menggantikan evaluasi manusia;
- menilai performa hanya dari jumlah Task.

## 3. Keputusan produk yang dikunci sebelum coding

Keputusan berikut menjadi baseline. Perubahan harus dicatat sebelum implementasi dilanjutkan.

1. `People Manager` merupakan penugasan tanggung jawab, bukan login role baru.
2. `Unit Lead` merupakan penugasan tanggung jawab, bukan login role baru.
3. Project Lead tetap bertanggung jawab pada delivery Project, bukan otomatis menjadi atasan struktural.
4. Estimasi usaha Task memakai `XS`, `S`, `M`, `L`, dan `XL`.
5. Workload dipakai untuk koordinasi, bukan nilai performa.
6. Check-in personal hanya dapat dibaca user dan People Manager, kecuali bagian fokus Task yang memang terlihat dalam Project.
7. Weekly Review personal tidak otomatis dapat dibaca Project Lead.
8. Admin mengelola konfigurasi dan akses, tetapi tidak otomatis membaca catatan personal.
9. Fase awal tidak memiliki KPI Score, leaderboard, atau ranking individu.
10. Rekomendasi prioritas v1 bersifat deterministik dan selalu menjelaskan alasannya.

## 3A. Keputusan produk yang sudah disepakati

Keputusan berikut berasal dari konfirmasi pemilik produk pada 27 November 2026 dan menjadi input resmi untuk `PW-00`.

1. Satu user hanya memiliki satu `People Manager` aktif pada satu waktu.
2. Satu Unit dapat memiliki lebih dari satu `Unit Lead`.
3. Kapasitas default adalah `20` poin per minggu kerja, dengan skala effort `XS = 1`, `S = 2`, `M = 3`, `L = 5`, dan `XL = 8`.
4. Minggu kerja dimulai pada Senin dan seluruh perhitungan tanggal memakai timezone `Asia/Jakarta` sebagai default Indonesia.
5. Check-in dapat diedit sampai akhir hari kalender berikutnya dalam timezone user. Setelah dikunci, koreksi dilakukan melalui amendment yang mempertahankan histori awal.
6. Check-in disimpan selama `12 bulan`. Weekly Review dan manager note disimpan selama `24 bulan`. Retensi dapat dikonfigurasi kemudian tanpa mengubah ownership dan audit histori.
7. Goal pengembangan boleh disembunyikan dari Project Lead. Visibility default-nya private untuk user dan People Manager bila user memilih membagikannya.
8. Manager note dapat dibaca user secara langsung setelah disimpan. V1 tidak menyediakan hidden manager note; catatan yang tidak ditujukan untuk user tidak dimasukkan ke sistem review ini.
9. Pilot pertama menggunakan Unit `Development` karena memiliki pekerjaan teknis yang representatif, struktur Project yang relevan, dan sponsor yang paling mudah melakukan kalibrasi workflow.
10. Insight tren baru ditampilkan jika kualitas dan volume data memenuhi threshold minimum yang ditetapkan pada bagian 18 dan telah melewati satu periode pilot.

## 4. Fondasi existing yang digunakan kembali

Jangan membangun ulang kemampuan berikut:

- autentikasi dan session;
- login role Admin, User, dan Auditor;
- Unit dan Unit membership;
- Project dan Project membership;
- Project Lead;
- Task engine dan workflow;
- deadline, priority, PIC, expected outcome, milestone, module, dan release;
- komentar, attachment, evidence, dan completion note;
- Task relation;
- Activity Log dan Audit Log;
- notifikasi database;
- Saved View;
- Global Search;
- Project Update;
- List, Board, Calendar, dan Gantt;
- application shell dan navigasi dua tingkat.

Kemampuan tersebut diperluas hanya jika kebutuhan baru tidak dapat ditampung oleh contract existing.

## 5. Strategi delivery

### 5.1 Vertical slice

Setiap kemampuan diselesaikan end-to-end:

```text
Keputusan produk
    ↓
Schema dan enum
    ↓
Model dan relation
    ↓
Policy dan query scope
    ↓
Form Request
    ↓
Action atau service
    ↓
Controller dan route
    ↓
Feature test
    ↓
Inertia page dan component
    ↓
Responsive dan accessibility QA
    ↓
Browser verification
```

Jangan membuat seluruh schema terlebih dahulu lalu seluruh UI di akhir. Selesaikan satu perilaku nyata sebelum berpindah.

### 5.2 Ukuran batch

Satu batch idealnya menghasilkan satu kemampuan yang dapat diuji user, misalnya:

- memberi estimasi effort pada Task;
- memasukkan Task ke rencana hari ini;
- melaporkan blocker dan meminta bantuan;
- menyelesaikan check-in;
- membuka Team Attention Queue.

Batch tidak boleh berisi refactor luas yang tidak dibutuhkan kemampuan tersebut.

### 5.3 Navigasi

Item navigasi baru hanya ditampilkan setelah route, permission, state, dan perilaku utamanya selesai. Tidak ada link kosong atau halaman placeholder yang menyamar sebagai fitur aktif.

## 6. Domain dan contract baru

Nama akhir mengikuti konvensi project setelah inspeksi implementasi. Contract berikut adalah rancangan awal.

### 6.1 Managerial relationship

Menyimpan hubungan struktural tanpa menambah login role.

Kemampuan minimum:

- user dapat memiliki People Manager;
- hubungan memiliki tanggal mulai dan selesai;
- hubungan tidak boleh menunjuk user kepada dirinya sendiri;
- hanya Admin yang mengelola hubungan;
- histori hubungan dipertahankan;
- perubahan diaudit.

Unit Lead dapat disimpan sebagai penugasan pada Unit atau capability membership, bukan role sistem global.

### 6.2 Capacity profile

Menyimpan kapasitas per user untuk periode tertentu.

Kemampuan minimum:

- kapasitas mingguan dalam poin;
- nilai default organisasi;
- override per user;
- periode efektif;
- alasan perubahan opsional;
- visibility sesuai scope manager;
- perubahan diaudit.

Default awal: `20` poin per minggu kerja Senin sampai Jumat. Nilai ini bukan target kinerja. Selama pilot, capacity dapat dikalibrasi berdasarkan realitas Unit, hari kerja, cuti, dan pembagian tanggung jawab.

### 6.3 Task effort

Task memperoleh estimasi:

| Ukuran | Poin awal |
| ------ | --------: |
| XS     |         1 |
| S      |         2 |
| M      |         3 |
| L      |         5 |
| XL     |         8 |

Poin adalah alat perbandingan kapasitas, bukan jam dan bukan nilai kontribusi.

Task `XL` menampilkan anjuran untuk dipecah, tetapi tidak otomatis ditolak.

### 6.4 Task status event

Activity Log tetap digunakan untuk timeline manusia. Histori status terstruktur dibutuhkan untuk perhitungan durasi yang konsisten.

Setiap transition menyimpan:

- Task;
- status awal;
- status akhir;
- actor;
- timestamp;
- alasan bila relevan;
- sumber perubahan bila diperlukan.

Data ini menjadi sumber cycle time, waktu menunggu, durasi blocked, dan reopen.

### 6.5 Daily plan

Rencana harian dimiliki satu user untuk satu tanggal.

Setiap item memuat:

- Task;
- urutan;
- kategori fokus utama, pendukung, atau opsional;
- status planned, started, completed, carried over, atau removed;
- alasan carry-over opsional;
- waktu perubahan.

Satu Task tidak boleh muncul dua kali pada rencana user dan tanggal yang sama.

### 6.6 Blocker

Status Task `Blocked` tetap dipertahankan. Record blocker menyimpan konteks koordinasi:

- Task;
- tipe;
- deskripsi;
- bantuan yang dibutuhkan;
- pihak yang ditunggu;
- owner tindak lanjut;
- target penyelesaian;
- opened_at;
- resolved_at;
- resolved_by;
- catatan penyelesaian.

Satu Task boleh memiliki histori beberapa blocker, tetapi hanya blocker aktif yang memengaruhi antrean bantuan.

### 6.7 Daily check-in

Satu user memiliki maksimal satu check-in per tanggal.

Data minimum:

- fokus;
- kondisi target;
- kendala;
- bantuan yang dibutuhkan;
- pekerjaan penting di luar sistem;
- confidence;
- visibility;
- submitted_at.

Check-in dapat diperbarui pada hari yang sama dan perubahan penting diaudit.

### 6.8 Weekly review

Satu review per user per periode minggu.

Review memuat:

- periode;
- snapshot Task dan outcome;
- pencapaian;
- carry-over;
- blocker;
- pelajaran;
- bantuan yang dibutuhkan;
- fokus minggu berikutnya;
- status draft, submitted, acknowledged, atau closed;
- catatan People Manager;
- visibility.

Snapshot mencegah histori review berubah ketika Task diedit setelah periode berakhir.

### 6.9 Goal

Goal memuat:

- owner;
- title dan expected outcome;
- periode;
- tipe;
- indikator keberhasilan;
- status;
- progress;
- visibility;
- evidence;
- relasi opsional ke Task, Project, atau milestone.

Progress otomatis hanya menjadi saran. User atau manager tetap dapat memberi konteks dan konfirmasi.

## 7. Aturan rekomendasi prioritas v1

V1 tidak menggunakan machine learning dan tidak menghasilkan skor tersembunyi.

Urutan evaluasi:

1. Task yang dipilih manual sebagai fokus utama.
2. Task yang sudah direncanakan hari ini.
3. Task terlambat.
4. Task jatuh tempo hari ini atau dalam tiga hari.
5. Task yang memblokir Task lain.
6. Task priority urgent atau high.
7. Task pada milestone, release, atau Project berisiko.
8. Task aktif yang lama tidak bergerak.
9. Task yang sesuai kapasitas tersisa.

Task yang sedang blocked tidak direkomendasikan sebagai pekerjaan berikutnya. Task tersebut masuk ke antrean perhatian dan bantuan.

Setiap hasil menyertakan maksimal tiga alasan yang berasal dari fakta, misalnya:

- `Deadline hari ini`;
- `Memblokir 2 Task`;
- `Belum diperbarui 5 hari`.

User dapat:

- menerima saran;
- mengubah urutan;
- menghapus dari rencana;
- memilih Task lain;
- melihat alasan rekomendasi.

## 8. Permission matrix minimum

| Kemampuan                    | User              | Project Lead   | Unit Lead                  | People Manager                 | Admin                          | Auditor                                |
| ---------------------------- | ----------------- | -------------- | -------------------------- | ------------------------------ | ------------------------------ | -------------------------------------- |
| Melihat rencana sendiri      | Ya                | Milik sendiri  | Milik sendiri              | Milik sendiri                  | Milik sendiri                  | Tidak                                  |
| Melihat fokus Task anggota   | Sesuai Project    | Sesuai Project | Sesuai Unit                | Direct report                  | Tidak otomatis                 | Read-only bila scope audit mengizinkan |
| Membaca check-in personal    | Milik sendiri     | Tidak otomatis | Tidak otomatis             | Direct report                  | Tidak otomatis                 | Tidak                                  |
| Membaca Weekly Review        | Milik sendiri     | Tidak otomatis | Tidak otomatis             | Direct report                  | Tidak otomatis                 | Tidak                                  |
| Mengubah workload assignment | Sesuai izin Task  | Sesuai Project | Sesuai Unit dan capability | Tidak otomatis                 | Sesuai permission administrasi | Tidak                                  |
| Membantu blocker             | Sesuai akses Task | Sesuai Project | Sesuai Unit                | Jika memiliki akses Task       | Tidak otomatis                 | Tidak                                  |
| Mengelola manager relation   | Tidak             | Tidak          | Tidak                      | Tidak                          | Ya                             | Tidak                                  |
| Melihat insight pribadi      | Milik sendiri     | Tidak          | Tidak                      | Direct report sesuai kebijakan | Tidak otomatis                 | Tidak                                  |
| Melihat insight operasional  | Sesuai akses      | Sesuai Project | Sesuai Unit                | Sesuai Project atau Unit       | Sesuai permission              | Read-only sesuai scope                 |

Matrix final wajib masuk `PRD.md` sebelum endpoint dibuat.

## 9. Fase 0: Product contract dan baseline

### Tujuan

Mengunci aturan sebelum perubahan data dan UI.

### Langkah

1. Tambahkan scope Performance Workspace ke `PRD.md`.
2. Tambahkan hierarchy, interaction, state, dan responsive contract ke `DESIGN.md`.
3. Tambahkan fase delivery baru ke `IMPLEMENTATION_PLAN.md` setelah Fase 14.
4. Tetapkan privacy matrix.
5. Tetapkan definisi effort dan capacity.
6. Tetapkan definisi periode harian dan mingguan berdasarkan timezone.
7. Inventarisasi query, Policy, component, dan route existing yang dapat digunakan kembali.
8. Catat metrik baseline pilot tanpa membuat klaim performa.

### Exit criteria

- seluruh keputusan kritis tertulis;
- tidak ada konflik istilah User, People Manager, Unit Lead, dan Project Lead;
- acceptance criteria fase berikutnya disetujui;
- tidak ada kode fitur baru sebelum contract selesai.

## 10. Fase 1: Fondasi akses, effort, capacity, dan status history

### Batch 1A: Managerial relationship

Backend:

- schema dan model hubungan manager;
- Policy dan scope direct report;
- endpoint administrasi;
- Audit Log;
- test cycle, self-reference, unauthorized access, dan histori.

Frontend:

- pengaturan People Manager pada detail user di Administrasi;
- label tanggung jawab yang jelas;
- empty, validation, success, dan unauthorized state.

Acceptance criteria:

- Admin dapat menetapkan dan mengganti People Manager;
- non-Admin tidak dapat mengubah hubungan;
- histori tidak hilang;
- manager hanya memperoleh scope yang memang disetujui.

### Batch 1B: Unit Lead

- penugasan Unit Lead pada Unit;
- maksimal atau pluralitas lead ditetapkan di PRD;
- perubahan diaudit;
- sidebar Tim hanya muncul jika capability tersedia;
- belum ada halaman Tim sampai route-nya selesai.

### Batch 1C: Task effort

- enum effort;
- field Task;
- update melalui contract Task existing;
- tampilkan di detail, List, dan Board bila ada;
- filter effort bila memiliki kegunaan nyata;
- Activity Log dan Audit Log;
- test validation dan permission.

### Batch 1D: Capacity profile

- kapasitas default;
- override per user;
- periode efektif;
- UI pengaturan terbatas;
- query capacity summary;
- test visibility dan perubahan periode.

### Batch 1E: Status event

- record transition terstruktur pada action workflow existing;
- backfill terbatas dari data yang dapat dipercaya;
- data lama yang tidak lengkap diberi status `insufficient data`;
- jangan mengarang histori dari timestamp yang tidak tersedia;
- test transition, reopen, blocked, canceled, dan idempotency.

### Exit criteria Fase 1

- scope manager aman;
- Task dapat memiliki effort;
- capacity dapat dihitung;
- transition baru menghasilkan histori terstruktur;
- data lama tidak menghasilkan insight palsu;
- belum ada KPI atau ranking.

## 11. Fase 2: Daily Plan dan Ruang Kerja Saya

### Batch 2A: Daily Plan backend

- schema daily plan dan item;
- create plan untuk tanggal lokal user;
- tambah, hapus, ubah kategori, dan urutkan Task;
- carry-over eksplisit;
- authorization hanya untuk pemilik;
- Task harus tetap visible dan aktif;
- archived Project dan Task canceled tidak dapat ditambahkan;
- mutation diaudit bila relevan.

### Batch 2B: Recommendation service v1

- query hanya Task yang dapat dilihat dan menjadi tanggung jawab user;
- implementasikan urutan deterministik;
- hasil menyertakan reason codes dan copy manusia;
- blocked Task dipisahkan dari rekomendasi fokus;
- test setiap alasan dan tie-breaker;
- test bahwa data lintas scope tidak bocor.

### Batch 2C: Ruang Kerja Saya shell

Rombak Dashboard global menjadi:

1. Fokus berikutnya.
2. Rencana hari ini.
3. Perlu perhatian.
4. Ringkasan hari.

Jangan menambahkan Check-in sebelum Batch 2E selesai.

### Batch 2D: Planner interaction

- tambahkan Task dari rekomendasi;
- cari Task yang eligible;
- ubah urutan;
- ubah kategori;
- mulai Task;
- tandai selesai melalui workflow existing;
- keluarkan dari rencana;
- bawa ke hari berikutnya;
- alternatif keyboard untuk seluruh aksi drag atau reorder.

### Batch 2E: Daily check-in

- create dan update check-in hari ini;
- privacy sesuai matrix;
- submit kurang dari satu menit;
- tampilkan status check-in pada halaman sendiri;
- manager view ditunda sampai Fase 4 jika belum aman.

### State yang wajib

- user belum memiliki Task;
- ada Task tetapi tidak ada rekomendasi kuat;
- plan kosong;
- semua pekerjaan selesai;
- capacity belum ditentukan;
- rekomendasi gagal dimuat;
- Task kehilangan akses setelah masuk plan;
- Project diarsipkan;
- mutation conflict;
- mobile keyboard menutupi form check-in.

### Exit criteria Fase 2

- user dapat menyusun dan menyelesaikan rencana harian;
- setiap rekomendasi memiliki alasan;
- user dapat menolak rekomendasi;
- tidak ada kontrol palsu;
- Dashboard global tidak lagi didominasi kartu statistik;
- desktop, tablet, mobile, keyboard, dan 200% zoom lulus QA.

## 12. Fase 3: Tugas Saya sebagai inventory personal

### Langkah

1. Pertahankan semua Task milik user sebagai source of truth.
2. Tambahkan sudut pandang Hari Ini, Minggu Ini, Belum Dijadwalkan, Menunggu, Blocked, Terlambat, dan Selesai.
3. Hubungkan status planned dengan Daily Plan.
4. Gunakan Saved View existing untuk filter personal yang dapat disimpan.
5. Tambahkan effort dan alasan perhatian pada row yang relevan.
6. Hindari duplikasi fitur Project Task List.
7. URL tetap menjadi source of truth untuk filter dan sort.

### Acceptance criteria

- Ruang Kerja Saya dan Tugas Saya memiliki fungsi yang berbeda;
- user dapat menemukan Task yang belum direncanakan;
- perubahan rencana langsung tercermin di kedua halaman;
- Saved View existing tetap kompatibel;
- daftar besar tetap memakai pagination atau query terkontrol.

## 13. Fase 4: Blocker dan bantuan

### Batch 4A: Blocker record

- buat blocker dari transition menuju Blocked;
- migrasikan `blocked_reason` sebagai deskripsi awal bila dapat dipercaya;
- dukung tipe, help request, waiting on, owner, dan target date;
- satu blocker aktif per Task pada v1;
- resolve blocker tanpa menghapus histori;
- transition keluar dari Blocked menyelesaikan blocker atau meminta resolusi.

### Batch 4B: Detail Task

- panel blocker aktif;
- aksi Minta bantuan;
- aksi Ambil tindak lanjut sesuai izin;
- histori blocker;
- resolution note;
- status tidak hanya dibedakan dengan warna.

### Batch 4C: Notification

- notifikasi kepada pihak yang diminta membantu;
- notifikasi ketika owner berubah;
- notifikasi ketika blocker diselesaikan;
- objek yang tidak lagi accessible tidak bocor melalui notifikasi;
- hindari notifikasi ganda dari transition dan blocker event.

### Exit criteria Fase 4

- blocker menjadi antrean tindakan;
- setiap permintaan bantuan memiliki penerima atau owner;
- histori resolusi tersedia;
- blocker lama dapat dibedakan dari blocker baru;
- blocked duration dapat dihitung dari data nyata.

## 14. Fase 5: Team Coordination dan Dashboard Unit

### Batch 5A: Team attention query

Gabungkan tanpa duplikasi:

- help request terbuka;
- deadline berisiko;
- overdue;
- Task tanpa PIC;
- Task lama tidak bergerak;
- workload mendekati kapasitas.

Setiap item harus memiliki satu primary action yang nyata.

### Batch 5B: Fokus tim

- anggota dan fokus Task yang dibagikan;
- check-in status tanpa membocorkan catatan privat;
- deadline terdekat;
- blocker;
- capacity status;
- Project aktif.

### Batch 5C: Workload

- planned effort dibanding capacity;
- active effort yang belum direncanakan;
- Project count;
- overdue dan blocked context;
- data completeness;
- aksi redistribusi hanya jika actor boleh mengubah assignee.

### Batch 5D: Dashboard Unit UI

Urutan halaman:

1. Antrean perhatian.
2. Fokus tim hari ini.
3. Workload.
4. Risiko Project.

Statistik ringkas hanya menjadi secondary summary.

### State yang wajib

- Unit tanpa anggota;
- anggota tanpa capacity;
- anggota tanpa Task;
- tidak ada risiko;
- user bukan lead;
- sebagian Project tidak accessible;
- check-in privat;
- data workload belum lengkap.

### Exit criteria Fase 5

- Unit Lead dapat menemukan orang yang membutuhkan bantuan;
- workload tidak dihitung hanya dari jumlah Task;
- Team Coordination tidak membocorkan check-in personal;
- setiap item risiko membuka konteks atau aksi yang sesuai;
- layout mobile berubah menjadi daftar orang, bukan tabel desktop yang diperkecil.

## 15. Fase 6: Halaman personal dan Profil Kerja Anggota

### Halaman Saya

- fokus dan rencana;
- workload;
- check-in;
- Weekly Review setelah Fase 7;
- Goal setelah Fase 8;
- insight setelah Fase 9.

Gunakan progressive disclosure. Jangan menampilkan card kosong untuk modul yang belum aktif.

### Profil Kerja Anggota

- tanggung jawab aktif;
- fokus Task yang dapat dibaca actor;
- Project yang sama-sama accessible;
- workload summary;
- blocker;
- delivery context;
- link review dan goal hanya jika permission tersedia.

### Acceptance criteria

- user selalu dapat melihat data pribadinya;
- Project Lead hanya melihat konteks Project yang relevan;
- People Manager hanya melihat direct report aktif;
- Admin tidak otomatis melihat catatan privat;
- halaman tetap berguna sebelum semua modul lanjutan tersedia.

## 16. Fase 7: Weekly Review

### Batch 7A: Review draft

Draft menggunakan data nyata dalam periode:

- Task selesai;
- carry-over;
- overdue;
- blocker;
- milestone atau release;
- perubahan penting.

Draft tidak mengarang pencapaian, pelajaran, atau penyebab.

### Batch 7B: User context

- pencapaian;
- pelajaran;
- bantuan;
- konteks keterlambatan;
- fokus minggu berikutnya;
- submit dan reopen sesuai aturan.

### Batch 7C: Manager acknowledgement

- manager membaca review direct report;
- memberi catatan;
- acknowledge atau request clarification;
- histori perubahan;
- notification;
- audit akses sensitif bila disetujui.

### Batch 7D: Project Update integration

- user memilih bagian yang boleh dibagikan;
- Project Lead menerima ringkasan terpilih;
- tidak ada auto-publish;
- Project Update existing tetap source of truth Project.

### Exit criteria Fase 7

- draft berasal dari data periode yang benar;
- user dapat menambahkan konteks;
- snapshot tidak berubah setelah Task diedit;
- manager access mengikuti hubungan dan periode;
- Project Lead tidak memperoleh refleksi personal tanpa sharing eksplisit.

## 17. Fase 8: Personal Goal

### Langkah

1. Buat Goal dengan outcome dan periode.
2. Tambahkan indikator keberhasilan.
3. Hubungkan Task, Project, milestone, atau evidence.
4. Tambahkan progress update dengan konteks.
5. Tentukan visibility private, manager, Project, atau Unit sesuai tipe Goal.
6. Integrasikan Goal ke Weekly Review.
7. Tampilkan Goal pada Halaman Saya dan Profil Kerja jika permitted.

### Guardrail

- jumlah Task selesai tidak otomatis menjadi progress akhir;
- Goal pengembangan tidak dipaksa memiliki Task;
- Goal privat tidak muncul di Project;
- manager tidak dapat mengubah refleksi user;
- perubahan visibility memiliki konfirmasi.

### Exit criteria Fase 8

- Goal memiliki outcome yang dapat dipahami;
- evidence dan progress dapat ditelusuri;
- visibility aman;
- Goal berguna tanpa menjadi daftar Task kedua.

## 18. Fase 9: Performance Insight

Insight dibangun setelah kualitas data Fase 1 sampai 8 terbukti.

### Batch 9A: Data quality

- coverage effort;
- coverage capacity;
- coverage due date;
- completeness status event;
- jumlah periode yang cukup;
- label `Data belum cukup` bila threshold belum terpenuhi.

Jangan menampilkan persentase tren jika denominator terlalu kecil atau histori tidak lengkap.

Threshold awal untuk menampilkan tren:

- minimal empat minggu kerja lengkap;
- minimal 10 Task selesai atau memiliki transition relevan untuk insight personal;
- minimal 30 Task selesai atau memiliki transition relevan untuk insight Unit;
- cakupan effort minimal 70% pada data yang dibandingkan;
- cakupan status event minimal 80% pada data yang dibandingkan;
- periode tidak boleh mencampur data sebelum dan sesudah perubahan model tanpa penanda.

Jika salah satu threshold belum terpenuhi, tampilkan `Data belum cukup untuk melihat tren` beserta data coverage yang tersedia. Threshold dapat dikalibrasi setelah pilot tanpa menyamarkan kondisi data.

### Batch 9B: Personal insight

- delivery;
- flow;
- quality;
- planning reliability;
- workload trend;
- blocker pattern.

Insight ditulis sebagai observasi, bukan vonis.

### Batch 9C: Manager insight

- direct report only;
- konteks workload dan Project;
- tren periode, bukan ranking antarorang;
- data completeness;
- link ke bukti dan review relevan.

### Batch 9D: Insight Unit

Tab:

1. Operasional.
2. Aliran Kerja.
3. Kapasitas.
4. Perkembangan.

Setiap chart menjawab pertanyaan tertulis. Jika kalimat atau daftar lebih jelas, jangan gunakan chart.

### Exit criteria Fase 9

- tidak ada KPI Score tunggal;
- tidak ada leaderboard;
- insight dapat ditelusuri ke data;
- data tidak lengkap ditandai;
- blocked time tidak dibaca sebagai kegagalan individu;
- akses mengikuti scope personal, manager, Project, dan Unit.

## 19. Fase 10: Governance, pilot, dan rollout

### Governance

- kebijakan visibility;
- retensi check-in dan review;
- audit akses data sensitif;
- proses koreksi data;
- penjelasan sumber insight;
- larangan penggunaan indikator di luar konteks;
- proses keberatan atau klarifikasi user.

### Pilot

Mulai dari satu Unit dengan kondisi:

- Unit `Development`;
- lead dan manager relation jelas;
- Task aktif cukup representatif;
- user memahami effort dan Daily Plan;
- ada sponsor yang dapat menyelesaikan blocker proses;
- periode pilot minimal empat minggu untuk flow awal;
- Performance Insight formal belum digunakan sebagai appraisal.

### Ukuran pilot

- persentase user yang menyusun plan;
- persentase Task aktif dengan effort;
- persentase blocker dengan owner;
- waktu rata-rata blocker mendapat respons;
- jumlah carry-over dengan konteks;
- kemudahan menemukan pekerjaan prioritas;
- kemudahan manager menemukan bantuan yang dibutuhkan;
- feedback kualitatif mengenai rasa diawasi atau dibantu.

### Rollout

1. Pilot satu Unit.
2. Perbaiki istilah, permission, dan workflow.
3. Aktifkan pada Unit kedua dengan karakter berbeda.
4. Bandingkan kebutuhan tanpa membuat ranking antar-Unit.
5. Aktifkan insight hanya setelah kualitas data memenuhi threshold.

### Retensi dan akses pilot

- Check-in mengikuti retensi 12 bulan.
- Weekly Review dan manager note mengikuti retensi 24 bulan.
- User dapat membaca manager note yang sudah disimpan.
- Akses yang dilakukan Admin, People Manager, dan Unit Lead terhadap data sensitif diaudit.
- Data yang dihapus karena retensi tidak boleh digunakan lagi dalam insight baru.

## 20. Peta halaman terdampak

| Halaman atau area | Tindakan                                                       |
| ----------------- | -------------------------------------------------------------- |
| Dashboard global  | Rombak menjadi Ruang Kerja Saya                                |
| Tugas Saya        | Tingkatkan menjadi inventory personal                          |
| Detail Task       | Tambah effort, planning, blocker, dan bantuan                  |
| Task List         | Tambah effort dan planning context bila relevan                |
| Board             | Tampilkan effort dan blocker tanpa menambah noise              |
| Calendar          | Tampilkan planned date hanya jika semantics jelas              |
| Dashboard Unit    | Rombak menjadi Team Coordination                               |
| Analitik Unit     | Perluas menjadi Insight Unit                                   |
| Dashboard Project | Tambah delivery risk dan workload context                      |
| Project Update    | Integrasikan dengan ringkasan review yang dibagikan            |
| Notifikasi        | Tambah bantuan, review, dan risiko yang actionable             |
| Profil user       | Tambah Halaman Saya dan Profil Kerja Anggota                   |
| Administrasi      | Tambah manager relation, Unit Lead, dan capacity config        |
| Sidebar           | Tambah Personal dan Tim secara bertahap                        |
| Search            | Tambah objek baru hanya sesuai permission                      |
| Audit Log         | Tambah perubahan akses, review, goal, dan blocker yang relevan |

## 21. Komponen yang berpotensi digunakan kembali

Gunakan component existing sebelum membuat baru:

- PageHeader dan breadcrumb;
- wrapper Dialog, Sheet, Select, Dropdown, Badge, dan form;
- Task row atau Task card;
- Activity timeline atau table;
- Avatar dan member picker;
- notification pattern;
- Saved View controls;
- table shell;
- empty dan error state pattern.

Komponen domain baru dibuat hanya jika digunakan ulang atau memiliki behavior mandiri, misalnya:

- PriorityReasonList;
- DailyPlanList;
- CapacityIndicator;
- BlockerPanel;
- TeamAttentionQueue;
- WeeklyReviewSummary;
- DataCompletenessNotice.

Hindari komponen satu kali pakai yang hanya membungkus markup sederhana.

## 22. State dan accessibility contract

Setiap slice memeriksa:

- loading nyata;
- empty state dengan sebab dan langkah berikutnya;
- validation error dekat field;
- unauthorized tanpa membocorkan data;
- network error dengan Coba lagi;
- archived dan not-found;
- saved dan processing;
- conflict bila data berubah;
- data belum lengkap;
- keyboard-only operation;
- focus return pada dialog dan sheet;
- Escape untuk overlay;
- target sentuh minimal 44 x 44 px;
- status tidak hanya menggunakan warna;
- text resize 200%;
- layout mobile yang reflow, bukan desktop yang diperkecil;
- `prefers-reduced-motion`.

## 23. Test strategy

### Feature test minimum per slice

- happy path;
- validation failure;
- unauthorized role;
- user lintas Unit atau Project;
- direct-object access;
- archived Project;
- inactive relationship;
- privacy visibility;
- Audit Log bila relevan;
- notification recipient;
- timezone boundary;
- duplicate submission;
- stale or conflicting update.

### Query dan performance

- dashboard tidak melakukan N+1;
- attention queue memiliki query scope;
- workload tidak memuat seluruh histori tanpa batas;
- review snapshot menggunakan periode dan pagination yang benar;
- insight menggunakan agregasi yang dapat diindeks;
- payload Inertia tidak membawa catatan privat yang disembunyikan di frontend.

### Browser verification

- desktop;
- tablet;
- mobile;
- keyboard;
- 200% zoom;
- light dan dark theme;
- empty state;
- error state;
- permission state;
- seluruh tombol dan link memiliki hasil nyata.

## 24. Migration dan data compatibility

- migration bersifat additive pada awal program;
- field existing tidak dihapus sebelum seluruh consumer dipindahkan;
- `blocked_reason` dipertahankan selama migrasi blocker;
- status event lama hanya di-backfill dari bukti yang dapat dipercaya;
- data tanpa histori diberi penanda tidak lengkap;
- perubahan deadline lama tidak direkonstruksi tanpa sumber;
- factory dan seeder diperbarui untuk development dan test;
- production tidak diisi data contoh palsu;
- rollback tidak boleh menghapus data user baru tanpa strategi ekspor atau konfirmasi.

## 25. Definition of Ready per batch

Batch siap dikerjakan jika:

- outcome user jelas;
- actor dan permission jelas;
- source of truth jelas;
- happy path dan failure path jelas;
- state UI relevan terdaftar;
- route dan data contract diketahui;
- acceptance criteria dapat diuji;
- tidak bergantung pada fitur yang belum diputuskan;
- tidak menambah KPI atau visibility di luar PRD.

## 26. Definition of Done per batch

Batch selesai jika:

- backend dan frontend tersedia;
- authorization diperiksa di backend;
- validasi dan error ditangani;
- Activity Log atau Audit Log tersedia bila relevan;
- state penting tersedia;
- test terfokus lulus;
- formatter dan type check lulus;
- production build lulus bila perubahan frontend signifikan;
- desktop, tablet, mobile, keyboard, dan focus diperiksa;
- semua kontrol memiliki perilaku nyata;
- dokumen fase diperbarui;
- tidak ada klaim insight dari data yang belum cukup.

## 27. Workflow satu sesi coding

Gunakan urutan berikut agar implementasi tetap terkendali.

### Sebelum coding

1. Pilih satu batch, bukan satu fase penuh.
2. Baca bagian PRD, DESIGN, dan plan yang terkait.
3. Periksa file sibling dan contract existing.
4. Tulis daftar file yang kemungkinan berubah.
5. Pastikan tidak ada perubahan user yang akan tertimpa.
6. Tetapkan acceptance criteria batch.

### Saat coding

1. Kerjakan perubahan backend terkecil yang lengkap.
2. Tambahkan test permission dan behavior.
3. Hubungkan UI hanya ke endpoint nyata.
4. Gunakan komponen existing.
5. Jangan menambahkan navigasi sebelum page siap.
6. Jangan membuat placeholder data seolah nyata.
7. Jangan melakukan refactor di luar jalur batch.

### Setelah coding

1. Jalankan formatter untuk file PHP yang berubah.
2. Jalankan test paling sempit yang membuktikan behavior.
3. Jalankan type check jika TypeScript atau Svelte berubah.
4. Jalankan build jika risiko frontend membutuhkannya.
5. Lakukan browser verification terhadap kontrol yang berubah.
6. Periksa responsive dan keyboard.
7. Periksa `git diff --check`.
8. Catat risiko yang tersisa.

## 28. Urutan batch yang direkomendasikan

```text
PW-00  Product contract
PW-01  People Manager relationship
PW-02  Unit Lead assignment
PW-03  Task effort
PW-04  Capacity profile
PW-05  Structured status event
PW-06  Daily Plan backend
PW-07  Recommendation v1
PW-08  Ruang Kerja Saya
PW-09  Planner interaction
PW-10  Daily Check-in
PW-11  Tugas Saya integration
PW-12  Blocker record
PW-13  Help request dan notification
PW-14  Team attention query
PW-15  Team focus
PW-16  Team workload
PW-17  Dashboard Unit redesign
PW-18  Halaman Saya
PW-19  Profil Kerja Anggota
PW-20  Weekly Review draft
PW-21  Weekly Review context dan manager note
PW-22  Project Update integration
PW-23  Goal
PW-24  Data quality gate
PW-25  Personal insight
PW-26  Manager insight
PW-27  Insight Unit
PW-28  Governance dan audit akses
PW-29  Pilot satu Unit
PW-30  Rollout review
```

Batch setelah `PW-17` tidak boleh dimulai hanya karena UI sebelumnya terlihat selesai. Permission, data quality, dan hasil pilot awal harus diperiksa.

## 29. Risiko utama dan mitigasi

### Data digunakan sebagai pengawasan

Mitigasi:

- privacy matrix;
- tidak ada online tracking;
- tidak ada leaderboard;
- audit akses sensitif;
- copy menjelaskan tujuan bantuan dan perbaikan.

### Workload terlihat presisi tetapi datanya buruk

Mitigasi:

- effort sederhana;
- data completeness;
- capacity unknown sebagai state valid;
- pilot sebelum keputusan organisasi.

### Navigasi membengkak

Mitigasi:

- conditional navigation;
- Personal, Tim, Unit, dan Project tetap terpisah;
- jangan menampilkan modul sebelum aktif;
- progressive disclosure pada halaman personal.

### Insight menjadi vonis

Mitigasi:

- observasi dengan konteks;
- link ke data;
- periode dan denominator jelas;
- user dapat memberi klarifikasi;
- tidak ada skor tunggal.

### Perubahan terlalu besar

Mitigasi:

- vertical slice kecil;
- migration additive;
- pertahankan contract existing;
- pilot satu Unit;
- tidak ada broad refactor tanpa kebutuhan batch.

## 30. Langkah berikutnya: PW-00

Keputusan produk yang sebelumnya terbuka sudah terjawab. Langkah berikutnya adalah menjalankan `PW-00`:

1. Pindahkan keputusan pada bagian 3A ke `PRD.md`.
2. Pindahkan aturan waktu, privacy, visibility, dan threshold state ke `DESIGN.md` dan `PRD.md` sesuai tanggung jawabnya.
3. Tambahkan fase Performance Workspace ke `IMPLEMENTATION_PLAN.md` setelah Fase 14.
4. Tetapkan Unit `Development` sebagai pilot dalam acceptance criteria.
5. Buat permission matrix final untuk manager relation, check-in, Weekly Review, Goal, dan insight.
6. Setelah contract selesai, mulai dari `PW-01` dan jangan langsung mengerjakan Dashboard.

PW-01 sampai PW-05 harus selesai sebelum UI Performance Workspace dianggap memiliki fondasi yang dapat dipercaya.

## 31. Catatan eksekusi sesi 27 November 2026

Implementasi vertical slice pertama telah dikerjakan dan divalidasi:

- PW-00: kontrak produk, privasi, kapasitas, timezone, retensi, pilot, dan threshold tren ditambahkan ke PRD/DESIGN/IMPLEMENTATION_PLAN.
- PW-01–PW-05: People Manager, Unit Lead, effort Task, capacity profile, dan structured status event.
- PW-06–PW-09: Daily Plan, rekomendasi prioritas deterministik, shell Ruang Kerja Saya, dan planner mutation dasar.
- PW-10: check-in harian dengan visibility manager/private.
- PW-12: blocker aktif/resolved pada detail Task dengan satu blocker aktif per Task.
- PW-20–PW-23: Weekly Review snapshot dan Performance Goal dengan visibility private/manager.
- PW-14–PW-17: sinyal dukungan tim dan konteks workload dasar ditambahkan ke Analitik Unit.
- Permukaan personal: halaman `Kinerja saya` untuk Goal dan Weekly Review, tanpa membuat metrik sebagai vonis.
- PW-13/PW-21/PW-24: notifikasi blocker yang access-aware, acknowledgement People Manager, manager note yang terlihat user, dan gate kualitas data untuk tren Unit.
- PW-19/PW-25: profil kerja anggota dengan scope self/manager/Unit Lead dan gate insight personal berdasarkan kualitas histori.
- PW-22/PW-28: Weekly Review dapat dipakai sebagai draft Project Update secara eksplisit, dan retention 12/24 bulan tersedia melalui `performance:prune-data` dengan dry-run default serta audit akses profil sensitif.
- PW-29/PW-30: checklist pilot Development, metrik, go/no-go, dan rollout bertahap ditulis di `PERFORMANCE_WORKSPACE_ROLLOUT_CHECKLIST.md`.

Validasi terakhir: migration berhasil, Wayfinder berhasil digenerate, type-check Svelte 0 error, build produksi berhasil, dan test terfokus Performance Workspace lulus 13 test / 38 assertion. Warning yang tersisa hanya markup textarea pada panel blocker baru dan warning existing pada halaman Modules; keduanya tidak menghalangi build.

Audit lanjutan: Tugas Saya diperluas menjadi inventory personal dengan sudut pandang kerja, Kinerja Tim dan acknowledgement manager tersedia, Goal dan Weekly Review dapat dilanjutkan/diperbarui, Unit Lead dapat menindaklanjuti assignment Task, dan akses Analitik Unit dibatasi ke Admin/Unit Lead.

Validasi batch lanjutan: 30 feature tests / 120 assertions lulus, `npm run build` lulus, dan `npm run types:check` lulus tanpa error. Tersisa tiga warning Svelte non-blocking dari markup textarea blocker lama dan halaman Modules.

Validasi regresi penuh setelah batch lanjutan: 169 test lulus, 841 assertion, 4 test skipped; build produksi lulus dan tidak ada error type-check.
