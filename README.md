# Sistem Manajemen Survei Dinamis (SurveyJS + Filament)

Platform survei dinamis yang memungkinkan pembuatan kuesioner kompleks menggunakan SurveyJS dan dikelola melalui Laravel Filament.

## Fitur Utama

- **SurveyJS Creator**: Form builder visual (drag-and-drop) di panel admin.
- **Premium UI/UX**: Desain antarmuka elegan berbasis Navy & Sky Blue dengan tipografi modern (Outfit).
- **Responsive Submissions**: Tampilan jawaban responden berbasis kartu yang bersih dan terstruktur.
- **Dynamic Categories**: Pengelompokan survei ke dalam kategori yang dinamis.
- **Flexible Modes**: 
  - `single`: Satu kali isi per user.
  - `editable`: Bisa diedit setelah submit.
  - `multi`: Pengisian berkali-kali (untuk petugas lapangan).
- **Insightful Analytics**: Statistik ringkasan responden dan distribusi jawaban secara real-time.

## Tech Stack

- **Framework**: Laravel 13.x (PHP 8.4)
- **Admin Panel**: [Filament v5](https://filamentphp.com/)
- **Authorization**: [Filament Shield](https://github.com/bezhanSalleh/filament-shield)
- **Form Engine**: [SurveyJS](https://surveyjs.io/)
- **Database**: SQLite
- **Styling**: Tailwind CSS v4 & Heroicons

## Changelog

### 2026-12-23
- **Fitur Baru: Buku Tamu Digital (QR Code + Tanda Tangan) & Cetak Rekap TTD**:
  - **Skema & Seeder Buku Tamu (`database/surveys/buku-tamu.json` & `BukuTamuSurveySeeder`)**: Menambahkan formulir buku tamu digital publik (`access_level: public`, `mode: multi`) dengan field Nama Lengkap, Instansi / Asal, Keperluan, serta Tanda Tangan (`signaturepad`), sementara tanggal & jam kunjungan dicatat otomatis oleh `submitted_at`.
  - **Optimalisasi Runner untuk `signaturepad` & Kiosk/Buku Tamu**: Memperbaiki CSS responsif serta `touch-action: none` pada kanvas `signaturepad` di `resources/views/survey/show.blade.php`, dan menonaktifkan auto-prefill nama/email akun login pada survei publik mode `multi` agar perangkat resepsionis yang sedang login admin tidak mengisi nama operator secara otomatis.
  - **Preview Tanda Tangan di Panel Admin & Export Excel Aman**:
    - Menambahkan komponen `submission-payload-preview.blade.php` dan `signature-thumbnail.blade.php` untuk merender gambar tanda tangan (dengan validasi `Survey::isImageDataUri()`) pada tabel `ViewSubmissions`, modal detail jawaban, serta tab Grafik Ringkasan `ListJawabanResponden` (menggantikan teks Base64 mentah).
    - Memperbarui `JawabanRespondenTable` agar mengenali field `nama` dan `instansi`, serta memperbarui `JawabanRespondenExport` agar data gambar Base64 diekspor sebagai `[Tanda Tangan Tersimpan]` (mencegah batas karakter sel Excel terlampaui).
  - **Halaman Cetak Rekap Buku Tamu (`/admin/surveys/{survey}/print-recap`)**: Menambahkan tampilan rekap tabel siap cetak/PDF berorientasi landscape A4 lengkap dengan filter rentang tanggal, pencarian, urutan, serta render gambar tanda tangan per baris.
  - **Modal QR Code Survei di Admin**: Menambahkan aksi **QR Code** pada `SurveyTable` dan `ViewSubmissions` (`chillerlan/php-qrcode`) dilengkapi fitur unduh PNG dan cetak poster meja resepsionis.
  - **Perbaikan Redirect Autentikasi Route Non-Filament**: Menambahkan `redirectGuestsTo` ke `filament.admin.auth.login` di `bootstrap/app.php` untuk rute web ber-middleware `auth` seperti `export-recap` dan `print-recap`.
  - **Pengujian Otomatis**: Menambahkan Pest feature tests di `tests/Feature/BukuTamuAndPrintRecapTest.php`.

### 2026-11-21
- **Penyempurnaan Styling Accordion & Opsi Darurat / Pengembang**:
  - **Perbaikan Bug CSS Accordion Chevron**: Menghapus konflik inline binding `:style` Alpine.js yang menyebabkan SVG icon chevron membesar tidak wajar (*giant chevron*), beralih ke class CSS scoped `.sso-fallback-chevron` dan state `.is-open` untuk rotasi 180 derajat yang mulus.
  - **Penyempurnaan Kontrol Accordion & Animasi**: Menghapus `display: flex !important` pada `.sso-fallback-content` agar directive `x-show="show"` dan `x-collapse` dapat menyembunyikan dan membuka accordion login lokal secara proporsional.
  - **Perapian Tata Letak Opsi Pengembang**: Menyelaraskan tombol toggle opsi darurat di tengah dengan ikon gembok aman (`sso-toggle-lead-icon`), margin yang seimbang, dan banner peringatan ramah.
- **Implementasi Login Tunggal SIPETRA SSO (Single Sign-On BPS Kab. Demak)**:
  - **Single Button Heroik & Antarmuka Login Baru**: Mengganti form login default dengan halaman autentikasi terpadu (`App\Filament\Pages\Auth\Login` dan `filament.pages.auth.login`) menampilkan tombol tunggal heroik SIPETRA SSO (#005596, badge logo BPS, teks tebal, spinner interaktif saat diklik, dan pencegahan double-click).
  - **Perbaikan Tampilan & Styling Terisolasi (Filament v5)**: Menyematkan styling CSS mandiri berprioritas tinggi agar elemen hero SSO button, badge logo BPS, flash session alerts, dan accordion opsi darurat tertata rapi, presisi, dan proporsional di seluruh ukuran layar.
  - **Penyelarasan Identitas Aplikasi**: Mengatur heading login menjadi *"Masuk ke Survey BPS"* dan subjudul *"Sistem Manajemen Survei & Kuis BPS Kabupaten Demak"*.
  - **Opsi Darurat / Pengembang**: Menyediakan accordion tersembunyi "Opsi Darurat / Pengembang" menggunakan Alpine.js (`?fallback=1` atau klik accordion) untuk mengakses form email & kata sandi lokal standar Filament saat pemeliharaan sistem atau server SSO offline.
  - **Pembersihan Route & Hook Legacy**: Menghapus render hook lama `panels::auth.login.form.after` dan menonaktifkan registrasi mandiri lokal publik (`registration()`).
  - **Penanganan Callback SSO Terpadu**: Menyempurnakan `SsoController` dengan penanganan error ramah (redirect ke login disertai alert flash error tanpa risiko infinite loop) dan otomatisasi pembuatan akun lokal dengan penetapan default role `pegawai`.
  - **Harmonisasi Pengelolaan Kredensial**: Menambahkan helper text pada pengelolaan pengguna bahwa kata sandi dan kredensial utama pegawai dikelola terpusat di SIPETRA SSO.
  - **Suite Pengujian Otomatis**: Menambahkan Feature Test Pest (`tests/Feature/SsoLoginTest.php`) untuk memverifikasi rendering login SSO, parameter fallback, penanganan error callback, dan penetapan role pengguna baru.

### 2026-10-31
- **Penyempurnaan UI/UX, Aksesibilitas & Integrasi Tanda Terima**:
  - **Perbaikan Kontras Tombol Halaman Survei Ditutup**: Memperbaiki teks tombol *"Kembali ke Beranda"* pada `survey/closed.blade.php` dengan latar belakang gradien primer BPS (`var(--primary)`, `var(--primary-dark)`) dan teks putih berbayang halus yang mudah dibaca.
  - **Penyelarasan Tema Navbar & Runner Survei**:
    - Memperbarui navbar publik (`layouts/survey.blade.php`) menggunakan gaya *dark glassmorphism* (`rgba(15, 23, 42, 0.85)`) berlatar navy pekat dengan teks putih terang agar konsisten dengan tema dark modern.
    - Menyelaraskan gradien latar belakang runner survei (`survey/show.blade.php`) dengan palet BPS Navy & Sky Blue (`#0284c7`, `#0f172a`).
  - **Pencarian Real-Time & Badge Status Daftar Survei**:
    - Menambahkan fitur pencarian instan kuesioner (`#surveySearchInput`) di halaman publik `/survei` yang memfilter judul dan deskripsi secara real-time tanpa refresh halaman.
    - Menambahkan badge jenis survei (*Kuis / Ujian*), tanggal batas waktu pengisian, dan status batas waktu (*Sedang Berjalan* / *Berakhir*).
  - **Integrasi Tombol Cetak Tanda Terima di Panel Admin & Halaman Pengguna**:
    - Menambahkan tombol *"Tanda Terima"* langsung pada footer kartu survei yang telah diisi dan tabel riwayat pengisian di halaman *My Survey* pengguna (`/admin/my-surveys`).
    - Menambahkan aksi *"Tanda Terima"* pada tabel *Jawaban Responden* (`JawabanRespondenTable`) dan halaman *View Submissions* per survei (`ViewSubmissions`), memudahkan admin/operator mencetak atau mengunduh PDF bukti pengisian kapan saja.
- **Optimalisasi Kinerja Panel Admin & Database**:
  - **Isolasi Aset SurveyJS Creator**: Memindahkan injeksi library SurveyJS Creator (>1.5 MB) dari seluruh halaman admin panel (`AdminPanelProvider`) agar hanya dimuat secara spesifik ketika membuka halaman `DesignSurvey`, mempercepat *load time* dan navigasi halaman dashboard, users, dsb. lebih dari 50%.
  - **Database Indexing**: Menambahkan indeks komposit performa pada tabel `master_wilayah` (`['nmkec', 'nmdesa']`, `['kdkec', 'kddesa']`) dan `jawaban_responden` (`['survey_id', 'user_id']`, `['survey_id', 'submitted_at']`) untuk mempercepat cascading dropdown wilayah dan query filtering respon.
  - **Caching API Wilayah**: Menerapkan caching permanen (`Cache::rememberForever`) pada endpoint `/api/regions/kecamatan`, `/api/regions/desa`, dan `/api/regions/sls` di `RegionController` guna mengeliminasi full table scan pada 8.270 data master wilayah.
  - **Eliminasi N+1 Query pada Tabel Survei**: Mengoptimalkan perhitungan jumlah responden kelompok pada kolom Jawaban di `SurveyTable` dengan eager loading `groups.users:id` dan pemanfaatan indeks komposit.
- **Keandalan Runner Survei & Local Asset Bundling**:
  - **Local SurveyJS Bundle**: Mengunduh dan membundel aset SurveyJS (`survey.core.min.js`, `survey-js-ui.min.js`, `defaultV2.min.css`, dan `indonesian.js`) ke `public/vendor/surveyjs/` dengan mekanisme fallback CDN otomatis sehingga form survei tetap terbuka lancar pada koneksi lambat atau intranet dengan pemblokiran CDN eksternal.
- **Fitur Baru: Auto-Save & Pemulihan Draf Kuesioner (Draft Recovery)**:
  - Implementasi auto-save client-side berbasis `localStorage` dengan *debouncing* (400ms) saat responden mengisi jawaban.
  - Menampilkan banner pemulihan draf elegan ketika responden kembali membuka kuesioner, lengkap dengan opsi *"Pulihkan"* atau *"Abaikan"*.
  - Pembersihan draf otomatis setelah pengisian sukses terkirim ke server.
  - Pengoptimalan mode `multi` responden: me-reset isian form secara instan di sisi klien tanpa perlu *reload* halaman penuh.
- **Fitur Baru: Tanda Terima / Bukti Pengisian (Printable Receipt & PDF) Ber-QR Code**:
  - Menambahkan halaman bukti tanda terima resmi pengisian kuesioner (`/s/{survey:slug}/receipt/{submission}`) berstandar BPS Demak.
  - Menyematkan QR Code verifikasi keaslian otomatis berbasis SVG data URI (`chillerlan/php-qrcode`) tanpa ketergantungan API pihak ketiga.
  - Dilengkapi tombol 1-klik *"Cetak / Simpan PDF"* dengan styling cetak profesional (`@media print`).
  - Menampilkan tautan cetak bukti pengisian langsung pada layar sukses submit kuesioner dan modal hasil kuis.
- **Profil & Password Terpusat SIPETRA & Sinkronisasi 1-Klik**:
  - Menambahkan menu "Profil & Password (SIPETRA)" pada dropdown user Filament yang membuka modal pengaturan akun terpusat di `https://bpsdemak.com/account`.
  - Menambahkan opsi "Sinkronkan Profil dari SIPETRA" untuk menyegarkan data nama, NIP, email, jabatan, dan avatar secara instan dari SIPETRA SSO.
- **Federated Single Logout (SLO) & Anti Double-Click SSO Button**:
  - Implementasi `SsoLogoutResponse` pada Filament agar logout pengguna otomatis memutus sesi terpusat di SIPETRA (`/oauth/logout`) dan mencegah login otomatis tanpa kredensial.
  - Menambahkan animasi loading spinner dan disable state pada tombol "Masuk dengan SIPETRA SSO" untuk mencegah submit ganda.

### 2026-09-23
- **Perbaikan Animasi Loading Kolom & Penataan Kolom Tabel Jawaban Responden**:
  - **Fix Animasi Loading Spinner Menyala Terus**: Memperbaiki deklarasi CSS di `list-jawaban-responden.blade.php` yang sebelumnya menerapkan `display: inline-block !important` pada selector `.srv-wrap svg`. Selector tersebut menimpa atribut `display: none` bawaan Livewire/Filament pada header kolom yang dapat diurutkan (sortable), sehingga menyebabkan ikon loading berputar terus-menerus di semua kolom tabel. CSS kini di-scope secara spesifik hanya pada elemen toolbar, metric cards, dan icon boxes tanpa mengganggu tabel bawaan Filament.
  - **Penataan Kolom Respon Informatif & Cerdas**:
    - **Responden / Peserta**: Resolusi nama pintar yang otomatis membaca nama user login, input `nama_lengkap`, atau nama peserta wawancara/kepala keluarga (mengatasi masalah nama selalu muncul "Anonim" pada survei publik seperti SE2026), dilengkapi subtitle identitas dinamis (OPD/Email/NIK/No HP).
    - **Instansi / OPD (Baru)**: Menampilkan nama instansi/dinas/unit kerja secara langsung di tabel untuk memudahkan pemantauan tanggapan dari OPD.
    - **Status Respon (Baru)**: Menampilkan badge status pendataan (*Sudah* = hijau, *Belum* = kuning) atau status kepegawaian (*PNS*, *PPPK*), kini dilengkapi kemampuan pengurutan (sortable) langsung dari data JSON payload.
    - **Wilayah / Domisili (Baru)**: Kolom opsional (toggleable) untuk menampilkan informasi domisili (Kecamatan / Desa / SLS).
    - **Penyembunyian Skor Kuis untuk Non-Kuis**: Kolom skor di tabel, rincian modal view, serta opsi kolom pada modal Export Excel otomatis disembunyikan jika survei yang dipilih bukan bertipe kuis.
    - **Penghapusan Tombol Buat Tanggapan**: Menghilangkan tombol "New Jawaban Responden" di header dan menonaktifkan izin pembuatan tanggapan manual (`canCreate = false`).
    - **Waktu Submit**: Menampilkan format tanggal yang rapi dan dilengkapi keterangan waktu relatif (`diffForHumans()`).
    - **Fix Format NIK & No HP pada Export Excel**: Mengimplementasikan `WithCustomValueBinder` dan `WithColumnFormatting` pada `JawabanRespondenExport` dan `QuizRecapExport` agar NIK (16 digit), No HP (08...), dan data numerik panjang disimpan secara eksplisit sebagai tipe data Text (`DataType::TYPE_STRING` dan format `@`). Hal ini mengeliminasi masalah angka NIK berubah menjadi notasi ilmiah (seperti `3.32E+15`) serta mencegah terpotongnya angka 0 di awal nomor telepon saat dibuka di Microsoft Excel.
    - **Column Manager**: Mendukung toggle kolom Filament sehingga admin leluasa memilih kolom mana saja yang ingin ditampilkan atau disembunyikan.
  - **Optimasi Query**: Menambahkan eager loading `['survey.kategori', 'user']` pada `getTableQuery()` di `ListJawabanResponden` untuk mengeliminasi potensi N+1 query.

### 2026-09-22
- **Tampilan Jawaban Responden (Filter Per Survei & 2 Tab Interaktif: Grafik Ringkasan vs Tabel Response)**:
  - Menerapkan arsitektur UI/UX Segmented Tabs pada resource Jawaban Responden (`/admin/jawaban-respondens`):
    - **Filter Per Survei Terintegrasi**: Dropdown pilihan survei di bagian atas halaman dengan default survei aktif terbaru yang memuat tanggapan.
    - **Tab 1 - Grafik Ringkasan (Google Form Style)**: Visualisasi visual interaktif per pertanyaan kuesioner dengan Donut Chart (SVG) untuk pertanyaan pilihan tunggal (2–6 opsi), Horizontal Bar Chart untuk pertanyaan dengan banyak kategori (seperti Kecamatan), dan kartu daftar teks terorganisir untuk isian bebas lengkap dengan pengelompokan jawaban berulang terbanyak (seperti OPD).
    - **Tab 2 - Tabel Response**: Menampilkan tabel data jawaban responden lengkap dengan pencarian, pengurutan, pagination, dan ekspor Excel dinamis terfilter per survei.
  - Menambahkan pengujian otomatis di `tests/Feature/JawabanRespondenViewTest.php`.
- **Pengurutan Default Tabel Survei (Aktif & Terbaru di Atas)**:
  - Memperbarui `SurveyTable.php` agar tabel survei secara otomatis mengurutkan survei aktif di paling atas (`is_active` desc) dan diurutkan berdasarkan waktu pembuatan terbaru (`created_at` desc), diikuti oleh survei-survei yang tidak aktif di bawahnya.
- **Survei Konfirmasi Pendataan SE2026 untuk Pegawai ASN/Non-ASN**:
  - Membuat survei baru konfirmasi pendataan Sensus Ekonomi 2026 (SE2026) dengan slug `/survey/konfirmasi-pendataan-se2026` berakses publik (`access_level: 'public'`) untuk menampung pengisian dari seluruh pegawai OPD/Dinas di lingkungan Pemkab Demak tanpa perlu login.
  - Menyusun skema kuesioner SurveyJS di `database/surveys/konfirmasi-pendataan-se2026.json` dimulai langsung dari Nama Dinas / OPD (tanpa pertanyaan email), dilengkapi validasi 16 digit NIK numerik dan nomor HP/WhatsApp Indonesia.
  - Menerapkan logika kondisional: jika responden memilih "Belum" didata oleh petugas lapangan, form memunculkan seksi alamat domisili lengkap. Jika "Sudah", responden dapat langsung mengirim kuesioner.
  - **Dropdown Bertingkat Wilayah Domisili (Cascading Dropdown)**: Menghubungkan pilihan Kecamatan, Desa/Kelurahan, dan SLS (RT/RW) secara hierarkis ke data `master_wilayah` (8.270 data), serta opsi khusus "Di Luar Kabupaten Demak" dengan input teks manual.
  - Menyempurnakan endpoint `/api/regions/sls` di `RegionController` agar mendukung parameter opsional `kecamatan` guna mengeliminasi duplikasi nama desa antar kecamatan berbeda.
- **Migrasi & Kurasi Data Eksisting Google Forms (960 Responden)**:
  - Menyediakan salinan backup data spreadsheet di `database/data/gform-se2026.csv`.
  - Menambahkan Artisan Command terdedikasi `survey:import-gform-se2026` untuk mengimpor data responden dari Google Forms secara otomatis dan idempotent ke tabel `jawaban_responden`, memetakan seluruh field sesuai kuesioner baru, dan mempertahankan timestamp asli pengisian responden.
  - Menambahkan Artisan Command kurasi `survey:curate-gform-se2026`: menyeragamkan status BLUD ke "BLUD/Karyawan Daerah" (124 baris), membersihkan karakter non-angka pada NIK dan No HP, menyelaraskan status domisili luar Demak (60 baris), merapikan spasi teks, serta mengeliminasi 8 input duplikat lama dengan mempertahankan submit terakhir responden (total akhir: 952 responden unik).
  - Menambahkan pengujian otomatis fitur survei konfirmasi SE2026 di `tests/Feature/KonfirmasiSe2026SurveyTest.php`.

### 2026-09-16
- **Penyempurnaan UI Tombol Copy Link & Open (Icon-Only Vertikal di Sisi Kanan Kolom Survei)**:
  - Mengonversi rendering kolom Survei menggunakan Blade template terdedikasi (`survey-title.blade.php`) dengan komponen resmi `<x-filament::icon>` agar ikon Heroicons (`heroicon-o-clipboard-document` dan `heroicon-o-arrow-top-right-on-square`) ter-render sempurna tanpa terpengaruh sanitasi HTML Filament.
  - Menempatkan dua tombol ikon minimalis tersusun rapi secara vertikal di sisi kanan kolom (ikon salin link di atas, ikon buka tab baru di bawahnya).
  - Melengkapi fungsi copy dengan mekanisme fallback `document.execCommand` untuk lingkungan non-HTTPS/lokal, notifikasi toast sukses, dan perubahan ikon centang hijau (`✓`) sesaat.
  - Memperbaiki bug navigasi tidak sengaja ke halaman edit dengan menyematkan `->recordUrl(null)` pada tabel serta penanganan event propagation.
  - **Penyesuaian Proporsi Lebar Kolom (440px)**: Mengatur lebar kolom Survei menjadi 440px dengan fitur text wrapping (`->wrap()`), tetap lebih panjang dibandingkan kolom lain agar judul survei terbaca jelas dalam 1–2 baris dan tidak bertumpuk/terpotong, namun tetap proporsional terhadap kolom tabel lainnya.
- **Refaktorisasi SurveyController ke Service Layer & Form Request**: Menerapkan arsitektur *Thin Controller* dan *Dependency Injection* sesuai standar skill `laravel-best-practices` (`rules/routing.md`, `rules/architecture.md`, dan `rules/validation.md`):
  - Memisahkan evaluasi hak akses survei, validasi kelompok peserta, jendela waktu aktif pivot, dan role fallback ke dalam **`SurveyAccessService`**.
  - Memisahkan penilaian otomatis skor kuis SurveyJS, aturan batas retake/pengulangan kuis, serta siklus hidup penyimpanan/pembaruan jawaban responden ke dalam **`SurveySubmissionService`**.
  - Menggantikan validasi inline dengan Form Request terdedikasi (**`SubmitSurveyRequest`** dan **`UpdateSurveySubmissionRequest`**).
  - Merampingkan `SurveyController` dari ~600 baris menjadi ~160 baris bersih, modular, dan teruji dengan baik.
- **Status Responden Modal (Pemantauan Sudah vs Belum Mengisi)**: Menambahkan aksi interaktif pada kolom Jawaban (`jawaban_respondens_count`) dan baris aksi (`statusResponden`) di tabel Survei admin panel. Ketika diklik, modal pop-up menampilkan pemantauan terpadu untuk memudahkan pengingatan peserta:
  - Ringkasan statistik (Target Peserta, Total Sudah Mengisi, Total Belum Mengisi, dan Progress Bar persentase pengisian).
  - Tab **Belum Mengisi**: Menampilkan daftar peserta target yang belum mengisi dengan fitur pencarian langsung, tombol 1-klik "Ingatkan WA" (membuka WhatsApp dengan pesan personal otomatis dan link survei), tombol "Salin Semua Email", dan tombol "Salin Pesan Broadcast WhatsApp".
  - Tab **Sudah Mengisi**: Menampilkan daftar responden yang sudah menyelesaikan pengisian, waktu submit terakhir, jumlah percobaan, serta skor dan status kelulusan jika mode kuis.
  - Tab **Template Broadcast**: Teks pesan pengingat siap salin yang otomatis merangkum daftar nama dan tautan survei/kuis untuk dibagikan ke grup WhatsApp.
  - **Self-Contained Scoped Styling**: Memperbaiki tampilan modal dengan CSS scoped mandiri (`.resp-*`) dan inline dimensional constraints pada seluruh ikon SVG agar tampilan modal rapi, proporsional, dan elegan di Filament admin panel tanpa terpengaruh ketiadaan utility Tailwind external.
  - **Integrasi Export Excel Rekap**: Menambahkan tombol langsung "Export Excel" di dalam modal pemantauan responden (baik di header maupun di tab Sudah Mengisi) untuk langsung mengunduh rekap nilai kuis/jawaban lengkap dengan nama peserta, skor terbaik, status kelulusan, dan butir soal.
- **Penyederhanaan Kolom Survei & Saklar Toggle Aktif**:
  - Menggabungkan kolom `Kategori`, `Judul`, dan `Link Survei` menjadi satu kolom utama **Survei** yang kompak dan elegan: menampilkan badge kategori & mode kuis di atas, judul tebal di tengah, serta slug `/s/{slug}` yang langsung menyalin URL survei saat diklik (copyable) lengkap dengan ikon pintasan untuk membuka survei di tab baru.
  - Mengubah kolom status `is_active` dari ikon pasif menjadi **`ToggleColumn` (Saklar On/Off)** interaktif yang dapat diubah statusnya seketika (1-klik) dengan notifikasi toast tanpa modal berbelit atau reload halaman.
- **Pembersihan & Grouping Aksi Tabel Survei (ActionGroup)**:
  - Mengelompokkan tombol-tombol aksi baris tabel yang sebelumnya berjejer panjang ke dalam dropdown menu `ActionGroup` (`heroicon-m-ellipsis-vertical`), menyisakan tombol esensial **Desain** dan dropdown **Aksi Lainnya** (Lihat Semua Jawaban, Export Excel, Halaman Rekap Kuis, Edit, Duplikat, dan Hapus).
  - Menghapus tombol redundan "Status Responden" dari baris tabel karena fungsinya sudah terintegrasi penuh dan dapat diakses cepat dengan mengklik badge angka di kolom **Jawaban** (`jawaban_respondens_count`).
- **Optimasi Script Deployment (Build Hanya Saat Dibutuhkan)**: Memperbaiki logika deteksi kebutuhan build pada `deploy.sh`:
  - **Docker Rebuild**: Tidak lagi memicu rebuild image Docker hanya karena container sedang berhenti (*stopped*); jika image sudah ada, script langsung menyalakan container dengan `docker compose up -d --no-build`. Rebuild image hanya dilakukan bila ada perubahan pada `Dockerfile` atau bila image belum ada.
  - **Vite & NPM Build**: Mempersempit deteksi perubahan frontend sehingga perubahan pada template Filament/Blade admin (`resources/views/filament/`) tidak lagi memicu `npm run build` yang lambat. Kompilasi aset Vite hanya berjalan jika terjadi perubahan pada `package.json`, `vite.config.js`, `resources/(css|js)`, atau template publik survei.
  - **Composer Install**: Hanya dijalankan bila file autoloader `vendor/autoload.php` belum ada atau terjadi perubahan pada `composer.json` / `composer.lock`.
  - **FrankenPHP Restart**: Mencegah restart ganda jika Docker image baru saja selesai di-build ulang.
- **Standarisasi & Relokasi File Skema JSON Survei/Kuis**:
  - Memindahkan seluruh file JSON skema dari root direktori (`alokasi-petugas.json`, `pretest-pengolahan-wilkerstat-se2026.json`, `posttest-pengolahan-wilkerstat-se2026.json`, `pendalaman-pengolahan-wilkerstat-se2026.json`, `pendalaman.json`) ke dalam folder khusus terpusat `database/surveys/` agar root repository tetap bersih dan rapi.
  - Memperbarui path loader pada `AssignWilkerstatGroup.php`, `WilkerstatQuizSeeder.php`, dan `survey.js` dengan mekanisme pembacaan fallback.
  - Memperbarui panduan skill `survey-quiz-builder` (`SKILL.md`), `AGENTS.md`, dan `GEMINI.md` sehingga pembuatan JSON skema kuis ke depan wajib disimpan di folder `database/surveys/`.

### 2026-09-15
- **Smart Deploy Script & Docker Cache Optimization**: Membuat script deployment otomatis cerdas (`deploy.sh`) yang hanya melakukan build (Docker image, Composer, maupun NPM/Vite) ketika terdeteksi perubahan konfigurasi atau file terkait pada commit diff git. Mengoptimalkan urutan layer `Dockerfile` agar instalasi dependensi memanfaatkan cache layer Docker.
- **Modal Edit Akses pada Tabel Survei**: Mempertahankan tampilan badge estetis pada kolom Akses (`access_level`) di tabel admin Survei (`SurveyTable`), namun dibuat interaktif dengan Action Modal. Ketika badge diklik, muncul modal pop-up untuk mengubah level akses (Umum, Login, atau Role Spesifik beserta multi-pilihan role) yang langsung tersimpan ke database dan mengupdate status badge secara instan.
- **Kuis Pendalaman Pelatihan Pengolahan Wilkerstat SE2026**: Menambahkan skema survei kuis pendalaman (`pendalaman-pengolahan-wilkerstat-se2026.json`) berisi 20 butir soal lengkap dari tabel materi resmi pengolahan Wilkerstat SE2026, langsung ditautkan ke database dan kelompok `Petugas Pengolahan Peta SE2026`.
- **Skill & Rule Pembuatan Kuis (survey-quiz-builder)**: Membuat agent skill (`.agents/skills/survey-quiz-builder/SKILL.md`) serta aturan paten di `AGENTS.md` dan `GEMINI.md` yang menetapkan standar pembuatan kuis di project ini (wajib menggunakan bank soal resmi pengguna, auto-prefill identitas `nama_lengkap`/`email_peserta` dari `Auth::user()`, integrasi via Kelompok Survei, dan acak pilihan jawaban otomatis).
- **Soal Pre-Test & Post-Test Pelatihan Pengolahan Wilkerstat SE2026**: Menambahkan skema survei kuis terpisah untuk Pre-Test (`pretest-pengolahan-wilkerstat-se2026.json`) dan Post-Test (`posttest-pengolahan-wilkerstat-se2026.json`) Pelatihan Pengolahan Wilkerstat SE2026 dengan butir soal resmi dari tabel materi pengolahan.
- **Integrasi Kelompok Survei & Command Penugasan**: Menambahkan perintah artisan `survey:assign-wilkerstat-group` dan seeder `WilkerstatQuizSeeder` untuk mencari dan memasukkan 17 petugas pengolahan ke dalam Kelompok Survei `Petugas Pengolahan Peta SE2026` serta menautkannya langsung ke Pre-Test, Post-Test, dan Kuis Pendalaman.
- **File Import Excel Anggota Kelompok**: Menyediakan file `petugas_pengolahan_wilkerstat.xlsx` yang dapat diimpor langsung melalui tombol *Import dari Excel* pada menu Kelompok Survei.
- **Auto Prefill Data Login**: Memperbarui runner survei (`show.blade.php`) agar otomatis mengisi field identitas (`nama_lengkap`, `nama`, `name`, `email_peserta`, `email`) secara aman dari akun pengguna yang sedang login (`Auth::user()`).

### 2026-06-10
- **Quiz Recap in Admin**: Menambahkan fitur halaman Rekap Kuis di panel admin (terkait langsung ke survei yang bertipe kuis) untuk melihat daftar peserta beserta skor kuis terbaik mereka, total percobaan, dan status kelulusan (Lulus/Belum Lulus) berdasarkan nilai minimum (`passing_score`). Dilengkapi juga dengan filter status kelulusan dan fitur **Export Excel** yang secara cerdas mendeteksi *field* kuesioner dinamis (seperti gelombang, tc hotel, dll) dari upaya kuis terbaik masing-masing peserta.
- **Fix MySurveyPage Enum Error**: Memperbaiki error `Call to undefined method App\Enums\SurveyMode::getLabel()` pada `my-survey-page.blade.php` dengan memanggil nama fungsi yang benar, yakni `label()`.

### 2026-06-09
- **Alokasi Petugas Form**: Menambahkan skema formulir "Alokasi Petugas SE2026" berformat SurveyJS.
- **Hierarchical Region API**: Menambahkan dukungan API hierarkis bertingkat (Kecamatan -> Desa/Kelurahan -> SLS -> Sub SLS) di `RegionController` untuk memfasilitasi filter *dependent dropdown* (pilihan wilayah berjenjang) pada form SurveyJS.

### 2026-06-06
- **Multi-Survey Filter & Export**: Menambahkan kemampuan filter `survey_id` dengan mode `multiple` di halaman Jawaban Responden, serta memungkinkan fitur Export Excel untuk mengunduh gabungan data (termasuk kolom dinamis) dari beberapa survei sekaligus secara otomatis.

### 2026-06-03
- **Fix JSON Generation Duplicate Names**: Memperbaiki bug pada file kuesioner `pendalaman.json` yang memiliki duplikasi atribut `name` (misal `soal_4` muncul berulang kali) akibat manipulasi manual sebelumnya, yang menyebabkan jawaban saling tertimpa saat dipilih. Script `generate_survey.py` telah disesuaikan untuk mempertahankan field identitas khusus (gelombang, tc_hotel, kelas) dan dijalankan ulang untuk mengenerate ID soal yang unik (sequensial) di seluruh kuesioner.


### 2026-06-01
- **Survey Cohort Completion Monitoring**: Menambahkan kolom *Belum Mengerjakan* pada tabel Kelompok Survei di halaman detail Survei untuk memantau jumlah peserta di masing-masing kelompok yang belum menyelesaikan survei/kuis tersebut secara real-time.
- **Multi-Select & Exclude Existing Members in Group**: Memperbarui aksi `AttachAction` pada `UsersRelationManager` kelompok survei agar mendukung pemilihan banyak user sekaligus (multi-select) serta menyaring daftar pilihan untuk mengecualikan user yang sudah terdaftar di kelompok tersebut.
- **Pretest & Pendalaman Monitoring Columns**: Menambahkan kolom status pengerjaan pretest (ID 4) dan pendalaman (ID 5) beserta skor peserta secara langsung di tabel anggota kelompok survei dengan dukungan eager loading agar terhindar dari N+1 query.
- **Pretest & Pendalaman Status Filters**: Menambahkan filter seleksi status pengerjaan pretest dan pendalaman untuk mempermudah admin memilah siapa saja peserta kelompok yang belum atau sudah menyelesaikan ujian.
- **Fix Group Member Addition Error**: Memperbaiki `BadMethodCallException` dengan mendefinisikan relasi `groups()` pada model `User` sebagai relasi `BelongsToMany` dengan model `Group`. Ini memecahkan kegagalan penautan anggota baru kelompok survei di admin panel Filament.
- **Fix Kuis Pretest Soal Sudah Terjawab**: Memperbaiki bug di mana peserta yang membuka kuis pretest mendapati sebagian soal sudah terjawab. Penyebabnya adalah `$existingSubmission` (jawaban lama) tidak di-null-kan untuk mode `single` maupun kuis (`is_quiz`), sehingga SurveyJS memuat ulang payload jawaban sebelumnya ke dalam form baru.

### 2026-05-30
- **Group-Survey Many-to-Many Relationship**: Migrasi relasi antara Kelompok Survei (Group) dan Survei dari One-to-Many menjadi Many-to-Many dengan tabel pivot `group_survey`. Memungkinkan satu kelompok (misal Gelombang I) terdaftar di beberapa kuesioner sekaligus (Pretest dan Pendalaman).
- **Survey Access Control & Detailed Warnings**: Mengubah logika pengecekan ketersediaan survei dan otorisasi kelompok menjadi lebih deskriptif. Jika pengguna tidak memiliki akses kelompok, belum masuk ke waktu aktif, atau waktu aktif telah berakhir, sistem akan mengembalikan pesan error yang spesifik (misal: "Akses Belum Dibuka" atau "Akun Anda tidak terdaftar dalam kelompok...").
- **Group Pivot Timeframe Overrides**: Menambahkan kolom `starts_at` dan `ends_at` pada tabel pivot `group_survey` yang memungkinkan penentuan rentang waktu berlaku kelompok yang berbeda untuk masing-masing kuesioner, di mana sistem akan menggunakan waktu pivot ini dan melakukan fallback ke waktu default kelompok jika tidak didefinisikan.
- **Enhanced Filament GroupsRelationManager**: Menambahkan aksi "Buat Kelompok Baru", kemampuan mengisi dan mengubah rentang waktu khusus survei (pivot) pada aksi Attach dan Edit, serta menambahkan tombol eksternal "Buka Kelompok" untuk memudahkan pengelolaan anggota kelompok survei.
- **Quiz JSON Generation**: Membuat script pembuat kuesioner otomatis `generate_survey.py` dan men-generate `prepost.json` (15 soal campuran mudah, sedang, sulit) serta `pendalaman.json` (seluruh soal) dari Excel Bank Soal Petugas.

### 2026-05-29
- **Excel Import Template Download**: Menambahkan tombol *Unduh Template* pada header tabel relasi Groups untuk mengunduh contoh file Excel (format `.xlsx` dengan kolom header `email` dan `name`) yang kompatibel untuk proses impor user.
- **Survey Groups (Cohorts)**: Mengimplementasikan sistem Kelompok Survei/Gelombang yang memungkinkan akses survei dibatasi pada waktu tertentu untuk sekelompok pengguna spesifik tanpa perlu membuat role global baru.
- **Excel User Import to Group**: Menambahkan tombol *Import Users* pada Filament *GroupsRelationManager* untuk mengimpor dan mendaftarkan user massal dari file Excel secara langsung ke dalam suatu Kelompok Survei, dengan pembuatan akun otomatis untuk user yang belum terdaftar (password default `Mitra3321`).

### 2026-05-27
- **Fix Export Error in ListJawabanResponden**: Memperbaiki `ArgumentCountError` pada fungsi `getTableFilterState()` saat melakukan export data Jawaban Responden dengan memberikan argumen nama filter spesifik (`survey_id` & `submitted_at`) yang dibutuhkan oleh Filament v5.

### 2026-05-26
- **Import Calon Afirmasi Command**: Menambahkan perintah `survey:import-calon-afirmasi` untuk mengimpor calon petugas afirmasi langsung dari file Excel `petugas afirmasi.xlsx`, lengkap dengan pembuatan otomatis role `calon_afirmasi`, alokasi nomor urut berurutan (*auto-increment*), default password `Mitra3321`, dan parsing cerdas untuk kolom kecamatan dan desa.
- **Calon Afirmasi User Tab**: Menambahkan tab filter "Calon Afirmasi" pada halaman manajemen pengguna (ManageUsers) di Filament untuk mempermudah pemantauan dan pencarian data calon petugas afirmasi.
- **Add Calon Afirmasi to Spreadsheet & DB**: Menambahkan data calon afirmasi baru atas nama ananda Riza mahfudzi, Ghulam Za'imul Haq, Lailatus Sa'adah, Abdus salam, MOHAMAD HARIS WIYANTO, herdi sofyan, Nailul Muna, Choirul fasikhin, Mohamad Khoirul Huda, sri lestari, Suyanti, muhammad dany Ariyanto, Itsni Faiq, Dwi Selvaa Maulidenna, dan Meylla erviana putri ke dalam file Excel `petugas afirmasi.xlsx` serta mendaftarkannya secara langsung ke dalam database.
- **Date Range Filter & Excel Sync**: Menambahkan komponen filter rentang tanggal (*Date Range Filter*) untuk waktu submit jawaban responden di tabel utama Jawaban Responden maupun di halaman detail Submissions, serta mengintegrasikan filter aktif tersebut secara dinamis ke fungsi Export Excel.

### 2026-05-19
- **Searchable Respondents**: Membuat kolom Responden/Peserta pada tabel Jawaban Responden dapat dicari (*searchable*), tidak hanya berdasarkan pewawancara, tetapi juga mencari berdasarkan `nama_peserta` di dalam *payload* survei.
- **Handle Missing Users**: Menangani masalah nama peserta yang tidak muncul atau bernilai `Unknown` dengan menampilkan string nama (atau ID fallback) secara langsung jika data user tidak ditemukan di database.
- **Dashboard Widget**: Menambahkan grafik garis untuk jumlah inputan jawaban per hari pada dashboard admin Filament, lengkap dengan filter berdasarkan Survei.

### 2026-05-18
- **Survey Dropdown Sort**: Mengubah urutan dropdown nama peserta di form wawancara agar diurutkan berdasarkan `nomor_urut` mulai dari terkecil.
- **Survey Mobile Keyboard Fix**: Memperbaiki popup dropdown SurveyJS di HP yang tertutup navbar. Popup sekarang dipaksa *full-screen overlay* (`z-index: 10000`) di perangkat mobile, dengan `MutationObserver` + interval berkala untuk memastikan `readonly` dan `inputmode="none"` selalu dihapus sehingga keyboard HP pasti muncul.
- **Multi-mode Fresh Reset**: Memperbaiki isu pada survei mode *Multi* di mana _refresh_ halaman justru me-load ulang jawaban terakhir, sekarang dipastikan _form_ selalu kosong untuk pengisian baru, dan ditambahkan tombol khusus "Isi Kuesioner Baru" pada halaman penyelesaian.
- **No-Cache & View Jawaban**: Memperbaiki isu _cache_ pada API Dropdown Peserta sehingga nama yang sudah diwawancarai langsung hilang dari daftar tanpa perlu hard refresh, serta memperjelas tampilan nama Peserta vs Pewawancara di tabel dashboard Filament.

### 2026-05-16
- **Participant Search & Auto-fill**: Implementasi dropdown nama peserta yang dapat dicari (searchable) dan pengisian otomatis nomor urut (bidirectional auto-fill) pada form wawancara.
- **Excel Participant Import**: Menambahkan perintah `app:import-participants` untuk mengimpor data peserta wawancara dari file Excel melalui JSON intermediate.
- **Uji Kompetensi Auto-fill**: Automasi pengisian Nama dan Email dari session login user.
- **Uji Kompetensi Schema**: Menghapus field Nomor Telepon (WA) dari kuesioner Uji Kompetensi.
- **Quiz Randomization**: Implementasi pengacakan urutan soal dan pilihan jawaban secara otomatis untuk semua survei bertipe kuis.

### 2026-05-13
- **Fix Redirect After Login**: Memperbaiki alur redirect sehingga user diarahkan kembali ke link survei asal setelah login (intended URL), alih-alih selalu masuk ke dashboard admin.

### 2026-05-12
- **Quiz Mode (Uji Kompetensi)**: Menambahkan dukungan penilaian otomatis (scoring) berdasarkan `correctAnswer` pada schema SurveyJS.
- **Score Tracking**: Menambahkan kolom skor pada tabel jawaban responden dan tampilan dashboard admin.
- **Mass User Import**: Membuat Artisan command `survey:import-pendaftar` untuk mengimpor data pendaftar massal (Email sebagai username, Tgl Lahir sebagai password).
- **Hide Slugs from UI**: Menghapus input slug pada form Kategori dan Survey untuk menyederhanakan antarmuka.
- **Automatic Slug Generation**: Implementasi pembuatan slug unik otomatis oleh sistem pada model Kategori dan Survey.
- **Improve Survey Link Sharing**: Menambahkan kolom "Link Survei" yang dapat disalin langsung pada tabel survey dan menghapus tombol salin link yang tidak berfungsi.

### 2026-05-08
- **Fix SSO Integration**: Resolving `BindingResolutionException` by installing missing Socialite dependencies.
- **Fix SSO Login Flow**: Making `password` column nullable on `users` table and fixing login route name in `SsoController`.
- **Fix User Roles**: Ensuring `pegawai` role exists during SSO user registration.
- **Improve SSO UI**: Updating BPS logo to high-quality local asset to prevent broken images.
- **Clean SurveyJS UI**: Hiding SurveyJS license banners and watermarks in both builder and runner for a cleaner look.

### 2026-05-06
- **Implement SIPETRA SSO**: Integrasi autentikasi OAuth2 menggunakan Laravel Socialite untuk login terpusat.
- **Implement Master Data Sync**: Penambahan perintah `sync:users` untuk sinkronisasi data pegawai dan mitra dari API Master Sipetra.
- **Database Update**: Penambahan kolom data profil lengkap pada tabel `users`.
- **UI Update**: Integrasi tombol "Masuk dengan SIPETRA SSO" di halaman login Filament.
- **Fix Dev Environment**: Memperbaiki perintah `composer dev` agar kompatibel dengan Windows (menghapus `php artisan pail`).
- **Fix Vite**: Menginstal dependensi Node.js (`npm install`).
- **Docker Setup**: Penambahan konfigurasi Docker (Dockerfile, docker-compose.yml, Caddyfile) berbasis FrankenPHP 8.4. Dockerfile kini menyertakan Node.js, `composer install`, dan `npm run build` otomatis untuk kemudahan deployment.
- **Fix SSO UI**: Membersihkan file `sso-button.blade.php` dari sisa simbol diff (`+`) yang tertempel tidak sengaja.

Riwayat lengkap dapat dilihat di [CHANGELOG.md](CHANGELOG.md).

## Instalasi

Pastikan Anda memiliki PHP 8.4+ dan Composer terinstal.

1. **Clone repositori**:
   ```bash
   git clone https://github.com/muhshi/survey.git
   cd survey
   ```

2. **Instal dependensi PHP**:
   ```bash
   composer install
   ```

3. **Instal dependensi Frontend**:
   ```bash
   npm install && npm run build
   ```

4. **Setup Environment**:
   Salin `.env.example` ke `.env` dan pastikan `DB_CONNECTION` diset ke `sqlite`.
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

5. **Database Setup**:
   ```bash
   # Jalankan migrasi
   php artisan migrate --seed
   ```

6. **Filament Shield Setup**:
   Pastikan permissions dan user admin sudah digenerate:
   ```bash
   php artisan shield:install
   php artisan shield:super-admin


7. **Jalankan Aplikasi**:
   ```bash
   php artisan serve
   ```

## Penggunaan

- Akses Panel Admin di `/admin`.
- Buat Kategori Survei terlebih dahulu.
- Buat Survei baru dan gunakan Builder SurveyJS untuk merancang kuesioner.
- Bagikan link survei ke responden / petugas lapangan sesuai mode yang dipilih.

---
*Proyek ini dikembangkan menggunakan Laravel Boost.*
