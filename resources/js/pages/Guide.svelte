<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import PageHeader from '@/components/PageHeader.svelte';
    import { Button } from '@/components/ui/button';
    import TutorialController from '@/actions/App/Http/Controllers/TutorialController';
    import { show } from '@/routes/guide/tutorials';
    import { toUrl } from '@/lib/utils';

    type Tutorial = { id: string; title: string; slug: string; summary: string | null; chapters_count: number };
    let { tutorials = [], canManageTutorials = false }: { tutorials?: Tutorial[]; canManageTutorials?: boolean } = $props();

    const sections = [
        { id: 'start', title: '1. Mulai menggunakan ithub', intro: 'ithub menyusun pekerjaan dalam tiga tingkat: Unit, Project, dan Task. Mulailah dari pekerjaan nyata yang sedang berlangsung, bukan dengan mencoba mengisi seluruh riwayat lama.', steps: ['Pilih Unit tempat pekerjaan dikelola. Unit adalah ruang organisasi utama.', 'Buka Project yang tepat atau buat Project baru bila belum ada.', 'Catat kondisi awal Project: tujuan, hasil yang sudah tersedia, keputusan penting, kendala aktif, dan pekerjaan yang belum selesai.', 'Buat Task untuk pekerjaan tersisa dan tindak lanjut yang perlu dipantau. Pekerjaan lama yang sudah selesai tidak perlu dipecah ulang kecuali dibutuhkan sebagai catatan atau bukti.'], note: 'Untuk transisi dari pencatatan lama, tentukan tanggal mulai tracking. Riwayat sebelum tanggal tersebut boleh diringkas sebagai konteks; perubahan berikutnya dicatat sebagai Task, komentar, atau pembaruan Project.' },
        { id: 'project', title: '2. Membuat dan mengelola Project', intro: 'Project menjadi wadah pekerjaan dengan tujuan dan hasil yang dapat dipahami bersama.', steps: ['Pilih Unit utama yang sesuai. Satu Project memiliki satu Unit utama.', 'Beri nama yang mudah dikenali dan Project ID singkat. ID menjadi awalan nomor Task, misalnya DEV-123.', 'Tulis tujuan atau deskripsi: masalah yang ingin diselesaikan, ruang lingkup, dan hasil yang diharapkan.', 'Tentukan Project Lead sebagai penanggung jawab pelaksanaan. Tetapkan Project Admin untuk mengelola anggota, akses, dan konfigurasi.', 'Pilih visibilitas: Unit agar dapat dilihat anggota Unit terkait, atau Private untuk membatasi akses kepada anggota Project yang diundang.', 'Isi tanggal mulai dan target selesai jika sudah diketahui. Tetapkan PIC default bila semua Task baru perlu diarahkan kepada orang tertentu.', 'Gunakan status Project untuk menyampaikan fase keseluruhan. Arsipkan Project setelah pekerjaan selesai atau dibatalkan; arsip bersifat read-only sampai dipulihkan.'], note: 'Project Lead dan Project Admin adalah tanggung jawab yang berbeda. Menjadi Project Lead tidak otomatis memberikan hak konfigurasi Project.' },
        { id: 'task', title: '3. Membuat Task yang bisa dikerjakan', intro: 'Task adalah satu pekerjaan individual. Judulnya sebaiknya menyatakan tindakan atau hasil yang dapat diperiksa.', steps: ['Pilih Project sebelum membuat Task. Project akan menjadi konteks Task dan Task ID dibuat otomatis.', 'Tulis judul yang spesifik. Contoh: “Tambahkan validasi nomor rekening pada form pengajuan”, bukan “Form”.', 'Pilih status awal. Task baru dimulai di Backlog, kecuali aplikasi menampilkan default Project yang berbeda.', 'Pilih Priority untuk menunjukkan urgensi relatif. Gunakan prioritas tinggi hanya untuk pekerjaan yang memang perlu didahulukan.', 'Tentukan PIC yang bertanggung jawab. Task boleh belum memiliki PIC jika masih menunggu triage.', 'Tambahkan deadline jika ada komitmen tanggal. Jangan mengisi tanggal perkiraan seolah-olah sudah menjadi komitmen.', 'Isi deskripsi dengan konteks, langkah reproduksi, dependensi, atau batasan. Isi hasil yang diharapkan agar penyelesaian dapat dinilai.', 'Hubungkan Modul dan Milestone bila relevan. Keduanya opsional.', 'Simpan Task, lalu lanjutkan pembaruan status, komentar, dan bukti di detail Task.'], note: 'Pemohon dan Creator dicatat sebagai konteks. PIC adalah orang yang bertanggung jawab menyelesaikan Task; ketiganya bisa berbeda.' },
        { id: 'workflow', title: '4. Mengelola status dan penyelesaian', intro: 'Status menjelaskan kondisi pekerjaan saat ini. Perbarui status ketika kondisi berubah agar daftar, Board, dan ringkasan Project tetap mencerminkan pekerjaan sebenarnya.', steps: ['Backlog: pekerjaan sudah dicatat, tetapi belum dikerjakan.', 'In Progress: PIC sedang mengerjakan Task.', 'In Review: hasil siap diperiksa atau menunggu persetujuan.', 'Blocked: ada hambatan yang menghentikan pekerjaan. Jelaskan apa yang menghambat dan tindak lanjut yang dibutuhkan.', 'Done: hasil sudah selesai. Tambahkan catatan penyelesaian atau bukti sesuai kebutuhan sebelum menutup Task.', 'Canceled: pekerjaan tidak akan dilanjutkan. Gunakan alasan yang menjelaskan keputusan pembatalan.', 'Jika Task Done harus dikerjakan kembali, gunakan alur Reopen yang tersedia dan jelaskan alasan atau pekerjaan lanjutan.'], note: 'Perpindahan status tertentu dapat meminta alasan atau bukti. Ikuti validasi yang ditampilkan; perubahan penting tersimpan pada riwayat.' },
        { id: 'module-milestone', title: '5. Menggunakan Modul dan Milestone', intro: 'Modul dan Milestone sama-sama mengelompokkan Task, tetapi menjawab pertanyaan yang berbeda.', steps: ['Modul menjawab “bagian sistem atau area kerja apa yang dikerjakan?” Contoh: Autentikasi, Dashboard, Integrasi API.', 'Milestone menjawab “hasil penting atau target tahap apa yang ingin dicapai?” Contoh: Uji pengguna selesai atau Rilis tahap pertama.', 'Buat Task terlebih dahulu bila daftar pekerjaan belum jelas. Setelah itu pilih Modul dan Milestone pada form Task atau hubungkan dari halaman Modul/Milestone.', 'Satu Task dapat terhubung ke satu Modul dan satu Milestone sekaligus. Tidak semua Task harus memiliki keduanya.', 'Isi target tanggal Milestone bila ada tanggal yang disepakati. Progress Milestone dihitung dari Task yang terhubung dan selesai.', 'Gunakan Modul untuk melihat progress dan Task terkait pada satu area sistem. Hindari membuat Modul untuk setiap Task kecil.'], note: 'Jangan memakai Milestone sebagai status Task atau Modul sebagai daftar orang. Keduanya adalah konteks pengelompokan pekerjaan.' },
        { id: 'views', title: '6. Menemukan dan memantau pekerjaan', intro: 'Gunakan tampilan yang sesuai dengan pertanyaan yang ingin dijawab. Semua tampilan Project memakai data Task yang sama.', steps: ['List cocok untuk mencari, menyortir, dan memeriksa field Task.', 'Board cocok untuk melihat alur status dan memindahkan pekerjaan antar tahap sesuai izin.', 'Calendar menampilkan Task yang memiliki deadline. Task tanpa deadline tidak muncul sebagai event kalender.', 'Gantt membantu melihat urutan waktu Task terjadwal dan target Milestone; tanggal yang belum tersedia tidak dibuat-buat.', 'Gunakan pencarian dan filter untuk mempersempit status, PIC, priority, deadline, Modul, atau Milestone.', 'Dashboard Project membantu melihat total pekerjaan, progress, risiko, Task terlambat, dan Milestone terdekat.', 'Simpan view bila tersedia agar kombinasi filter dan grouping dapat digunakan lagi.'], note: 'Jika hasil kosong, periksa filter aktif dan Project yang sedang dipilih sebelum membuat Task baru.' },
        { id: 'collaboration', title: '7. Komentar, pembaruan, dan bukti', intro: 'Simpan diskusi dan keputusan di dekat pekerjaan agar konteksnya dapat ditemukan kembali.', steps: ['Gunakan komentar Task untuk pertanyaan, klarifikasi, dan keputusan yang hanya terkait satu Task.', 'Gunakan pembaruan Project untuk ringkasan kemajuan, perubahan ruang lingkup, risiko lintas Task, atau keputusan Project.', 'Tambahkan bukti sebagai catatan, attachment, atau URL pendukung hasil.', 'Sebelum menandai Done, tulis apa yang diselesaikan dan di mana hasilnya dapat diperiksa.', 'Lihat Activity Log untuk mengikuti perubahan terbaru pada Project atau Task. Audit Log mencatat perubahan penting dan tampil sesuai hak akses.'], note: 'Jangan menaruh kredensial atau data sensitif di komentar, deskripsi, maupun attachment kecuali memang diizinkan kebijakan organisasi.' },
        { id: 'access', title: '8. Peran dan akses', intro: 'Izin ditentukan oleh role akun, keanggotaan Unit, dan keanggotaan Project. Tombol yang tersedia dapat berbeda sesuai izin.', steps: ['Project Admin mengelola konfigurasi, workflow, anggota, dan pekerjaan Project.', 'Contributor membuat, memperbarui, menetapkan PIC, dan mengerjakan Task sesuai izin.', 'Commenter membaca Task serta menambahkan komentar dan attachment; ia tidak mengubah status atau properti Task.', 'Viewer hanya membaca data yang diizinkan.', 'Auditor memiliki akses baca-saja dalam cakupan audit, termasuk histori dan bukti yang diizinkan.', 'Project Lead bertanggung jawab atas pelaksanaan. PIC bertanggung jawab pada Task tertentu. Keduanya adalah designation, bukan role permission otomatis.', 'Hubungi Project Admin untuk akses Project. Untuk membership Unit atau masalah akun, hubungi pengelola Unit atau tim yang menangani akun.'], note: 'Panduan ini tidak mencakup pengelolaan Admin sistem, User global, konfigurasi sistem, atau prosedur administrasi.' },
    ];

    const faqs = [
        { question: 'Project sudah setengah jalan. Haruskah pekerjaan lama dimasukkan semua?', answer: 'Tidak. Catat titik awal penggunaan ithub, hasil yang sudah tersedia, keputusan, kendala, dan sisa pekerjaan. Rekonstruksi Task lama hanya bila masih dibutuhkan untuk tindak lanjut atau audit.' },
        { question: 'Sebaiknya buat Task, Modul, atau Milestone dulu?', answer: 'Identifikasi pekerjaan yang masih perlu dilakukan lalu catat sebagai Task. Setelah itu kelompokkan ke Modul dan Milestone yang sesuai. Jika struktur Modul atau target tahap sudah jelas, Anda boleh membuatnya lebih dulu; relasi Task tetap dapat ditambahkan kemudian.' },
        { question: 'Apakah satu Task bisa punya Modul dan Milestone sekaligus?', answer: 'Ya. Modul menunjukkan area sistem atau kerja; Milestone menunjukkan hasil penting atau tahap target.' },
        { question: 'Haruskah setiap Task punya deadline dan PIC?', answer: 'Tidak selalu. Isi PIC ketika penanggung jawab sudah ditentukan dan deadline ketika ada tanggal yang disepakati. Task tanpa PIC dapat menunggu triage.' },
        { question: 'Apa yang harus ditulis di Task yang Blocked?', answer: 'Jelaskan hambatan, dampaknya, siapa atau apa yang dibutuhkan untuk membuka hambatan, serta langkah berikutnya jika sudah diketahui.' },
        { question: 'Apa yang diperlukan sebelum Task ditandai Done?', answer: 'Pastikan hasil sudah selesai dan dapat diperiksa. Tambahkan catatan penyelesaian atau bukti yang diminta oleh form.' },
        { question: 'Kenapa saya tidak melihat tombol untuk mengubah Task?', answer: 'Akses tulis bergantung pada role akun serta membership Unit dan Project. Minta Project Admin memeriksa keanggotaan dan role Anda.' },
        { question: 'Apa beda Activity Log dan Audit Log?', answer: 'Activity Log membantu mengikuti aktivitas pekerjaan. Audit Log merekam perubahan penting untuk pemeriksaan dan hanya tersedia bagi pengguna dengan izin yang sesuai.' },
        { question: 'Siapa yang dapat mengubah anggota dan konfigurasi Project?', answer: 'Project Admin mengelola anggota dan konfigurasi Project. Project Lead bertanggung jawab atas pelaksanaan, tetapi designation Lead saja tidak otomatis memberi hak Admin.' },
        { question: 'Kapan memakai pembaruan Project dan kapan komentar Task?', answer: 'Gunakan komentar untuk diskusi yang melekat pada satu Task. Gunakan pembaruan Project untuk kabar, risiko, atau keputusan yang memengaruhi Project secara keseluruhan.' },
    ];
</script>

<AppHead title="Panduan Penggunaan" />

<div class="mx-auto flex min-w-0 w-full max-w-7xl flex-col gap-5 px-4 py-5 sm:px-6 lg:px-8">
    <PageHeader breadcrumbs={[{ label: 'Panduan Penggunaan', icon: 'none' }]}>
        {#snippet actions()}
            {#if canManageTutorials}
                <Button variant="outline" size="sm" asChild>{#snippet children(props)}<Link href={toUrl(TutorialController.manage())} {...props}>Kelola tutorial</Link>{/snippet}</Button>
            {/if}
        {/snippet}
    </PageHeader>
    <p class="max-w-3xl text-sm leading-6 text-muted-foreground">Panduan kerja harian ithub untuk anggota Unit, Project Lead, Project Admin, Contributor, Commenter, Viewer, dan Auditor.</p>

    <section aria-labelledby="tutorials-heading" class="border-b border-border/70 pb-5">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 id="tutorials-heading" class="text-sm font-semibold">Tutorial bertahap</h2>
                <p class="mt-1 text-sm text-muted-foreground">Ikuti chapter sesuai urutan dan lanjutkan progres kapan saja.</p>
            </div>
            {#if canManageTutorials}
                <Button size="sm" asChild>{#snippet children(props)}<Link href={toUrl(TutorialController.create())} {...props}>Buat tutorial</Link>{/snippet}</Button>
            {/if}
        </div>
        {#if tutorials.length > 0}
            <div class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                {#each tutorials as tutorial (tutorial.id)}
                    <Link href={toUrl(show(tutorial.slug))} class="group rounded-lg border border-border/70 bg-card p-4 transition-colors hover:bg-muted/50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
                        <h3 class="text-sm font-semibold group-hover:underline">{tutorial.title}</h3>
                        <p class="mt-2 line-clamp-2 text-sm leading-6 text-muted-foreground">{tutorial.summary || 'Buka tutorial untuk membaca chapter dan melihat roadmap.'}</p>
                        <p class="mt-4 text-xs text-muted-foreground">{tutorial.chapters_count} chapter</p>
                    </Link>
                {/each}
            </div>
        {:else}
            <p class="mt-4 text-sm text-muted-foreground">Belum ada tutorial yang diterbitkan.</p>
        {/if}
    </section>

    <nav class="flex flex-wrap gap-2" aria-label="Daftar isi panduan">
        {#each sections as section (section.id)}
            <a href={`#${section.id}`} class="inline-flex min-h-11 items-center rounded-md border border-border/70 bg-card px-3 text-sm text-muted-foreground hover:bg-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">{section.title}</a>
        {/each}
        <a href="#faq" class="inline-flex min-h-11 items-center rounded-md border border-border/70 bg-card px-3 text-sm text-muted-foreground hover:bg-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">FAQ</a>
    </nav>

    <div class="grid min-w-0 gap-6 lg:grid-cols-[minmax(0,1fr)_20rem] lg:gap-8">
        <main class="min-w-0 divide-y divide-border/70">
            {#each sections as section (section.id)}
                <section id={section.id} class="scroll-mt-6 py-5 first:pt-0">
                    <h2 class="text-sm font-semibold">{section.title}</h2>
                    <p class="mt-2 text-sm leading-7 text-muted-foreground">{section.intro}</p>
                    <ol class="mt-4 grid gap-2.5 pl-5 text-sm leading-6 text-muted-foreground marker:font-medium marker:text-foreground">
                        {#each section.steps as step, index (index)}<li class="pl-1">{step}</li>{/each}
                    </ol>
                    <p class="mt-4 border-l-2 border-border pl-3 text-sm leading-6 text-muted-foreground"><span class="font-medium text-foreground">Catatan:</span> {section.note}</p>
                </section>
            {/each}
        </main>

        <aside id="faq" class="scroll-mt-6 h-fit rounded-lg border border-border/70 bg-card p-4 sm:p-5">
            <h2 class="text-sm font-semibold">FAQ</h2>
            <div class="mt-3 divide-y divide-border/70">
                {#each faqs as faq (faq.question)}
                    <details class="group py-3 first:pt-0 last:pb-0">
                        <summary class="cursor-pointer text-sm font-medium leading-6 marker:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">{faq.question}</summary>
                        <p class="mt-2 text-sm leading-6 text-muted-foreground">{faq.answer}</p>
                    </details>
                {/each}
            </div>
        </aside>
    </div>
</div>
