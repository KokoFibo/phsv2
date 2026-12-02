# PHS v2 — Pencatatan Data Umat

Rewrite dari `phs12` ke **Laravel 13 · Inertia v3 · Vue 3 · PrimeVue 4 · Tailwind 4**.
UI 2 bahasa (Bahasa Indonesia default, 繁體中文), mode terang (default) / gelap, responsif untuk HP & tablet.
Tidak ada halaman register — akun dibuat dari dalam sistem.

## Mulai cepat

Butuh PHP ≥ 8.3, Composer, Node ≥ 20, MySQL/MariaDB (atau SQLite untuk coba-coba).

```bash
composer setup            # install, .env, key, migrate --seed, npm install, build
# atau manual:
cp .env.example .env && php artisan key:generate
php artisan migrate --seed
npm install && npm run build

composer dev              # php artisan serve + vite
```

Login awal (dari seeder): **kokonacci@gmail.com** / **12345678** — nama _Anton Phan_, role Developer (akses penuh).
Ganti password setelah login pertama (Settings → Security).

Data contoh (opsional): `php artisan db:seed --class=DemoSeeder`

## Role

Hierarki (tertinggi → terendah): **Developer › Administrator › Petugas Entry Data › Nonaktif**.
Peran yang lebih tinggi dapat mengelola akun di tingkatnya sendiri dan di bawahnya, tidak sebaliknya.
Akun dengan tingkat di atas Anda **tidak ditampilkan** dan tidak bisa diubah (404).

| Role               | Nilai | Akses                                                                                                                                                                                      |
| ------------------ | ----- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| Nonaktif           | 0     | Tidak bisa masuk (berlaku langsung walau sedang login)                                                                                                                                     |
| Petugas Entry Data | 1     | Dashboard, daftar/tambah/ubah/hapus umat, ekspor, Panduan, pengaturan sendiri                                                                                                              |
| Administrator      | 2     | + data master, pengguna, **Arsip Terhapus** (pulihkan umat). Dapat membuat/mengubah akun sampai Administrator                                                                              |
| Developer          | 3     | Akses penuh; **satu-satunya** yang dapat membuat/mengubah akun Developer, melihat menu **Import data**, dan menghapus permanen dari Arsip Terhapus. Minimal satu Developer harus tetap ada |

Semua hal yang berkaitan dengan Developer (menu Import data, akun Developer di daftar pengguna, peran Developer di Panduan, hapus permanen) **hanya tampil untuk Developer**.

Pengguna baru dibuat di **Users → Add user**: kirim undangan e-mail (pengguna membuat password sendiri)
atau isi password manual. Reset password juga bisa dikirim dari daftar pengguna.

## Fitur utama

- **Filter berjenjang**: Kota → Group → Vihara (memilih vihara otomatis mengisi kota & group; memilih kota mempersempit group & vihara), ditambah pandita, tahun mohon Tao, umur (rentang), gender, status, vegetarian, Sidang Dharma 3 hari. Filter tersimpan di URL (bisa dibagikan).
- Form umat dengan pemilih berjenjang yang sama, default vihara/pandita dari preferensi pengguna, deteksi duplikat (nama + tgl lahir), pratinjau tanggal lunar, tombol _Save & add another_.
- Dashboard: statistik, grafik per bulan (tahun ini vs lalu), per kota, gender, ulang tahun 30 hari ke depan, entri terbaru.
- Ekspor **Excel** (PhpSpreadsheet, bergaya), **PDF** (Browsershot, mendukung huruf Mandarin), dan **kirim via e-mail** (lampiran sesuai filter).
- **Lokasi di peta:** form umat punya bagian _Lokasi di peta_ (OpenStreetMap + Leaflet, tanpa API key): klik peta, seret pin, cari alamat (Nominatim), pakai lokasi perangkat, atau tempel koordinat dari Google Maps. Koordinat disimpan di `dataumats.latitude/longitude` (jalankan `php artisan migrate`), tampil sebagai peta kecil di detail umat dengan tombol _Lihat peta_ dan _Rute_, dan ikut diekspor ke Excel. Butuh internet untuk memuat tile peta; lokasi perangkat butuh HTTPS/localhost.
- Master data lengkap dengan dialog CRUD; penghapusan dicegah jika masih punya turunan.
- Hapus umat = pindah ke **Arsip Terhapus** (Administrator ke atas): daftar umat terhapus (siapa & kapan), tombol **Pulihkan**; hapus permanen khusus Developer. Tercatat `created_by`/`updated_by`/`deleted_by`.
- Ekspor Excel dan PDF mencantumkan **nama pengekspor** dan waktu ekspor.
- Dashboard: umat yang berulang tahun punya tombol **WhatsApp** (dengan ucapan siap kirim) di sebelah penanda hari, bila nomor HP ada. Detail umat punya tombol WhatsApp, telepon, dan email bila datanya ada.
- Email (reset password, undangan, kirim daftar) dibuat sendiri dengan HTML responsif + dark mode — tanpa komponen mail bawaan Laravel.
- Toast, form login, profil, lupa password: semuanya PrimeVue buatan sendiri, bukan starter kit.

## Import database

Menu **Import data** (**khusus Developer** — disembunyikan dari peran lain dan dijaga di server):

1. **Spreadsheet (.xlsx/.xls/.csv)** — unduh template, isi, unggah → _Preview_ (jumlah valid / bermasalah / duplikat, daftar error per baris) → _Import_. Opsi: otomatis membuat kota/group/vihara/pandita yang belum ada; lewati umat yang sudah ada (nama + tgl lahir sama).
2. **Database lama (.sql)** — unggah hasil `mysqldump` dari phs12. Kota, group, vihara, pandita, umat (dan opsional user) diimpor dengan **ID yang sama**.
   Mode _Merge_ (upsert per ID) atau _Replace all_. Akun yang sudah ada tidak pernah ditimpa; password lama (bcrypt) tetap berlaku.
   Konversi otomatis: gender `Laki-laki/Perempuan` → `male/female`, status → `active/inactive/moved/deceased`, tanggal `0000-00-00` → kosong.

   **Tidak perlu mengubah `php.ini`:** file diunggah bertahap (potongan ±1 MB, di bawah batas bawaan PHP 2 MB), disambung di server,
   lalu diimpor. Ada progress bar; potongan yang gagal karena jaringan dicoba ulang otomatis. Batas aplikasi: 10 MB untuk spreadsheet,
   100 MB untuk dump `.sql`. Import berjalan di dalam satu request; jika dump sangat besar dan terkena timeout web server (mis. nginx 60 dtk),
   gunakan CLI yang tidak terbatas oleh upload maupun timeout:

   ```bash
   php artisan phs:import-legacy storage/app/private/phs-backup.sql --users
   php artisan phs:import-legacy backup.sql --replace
   ```

## E-mail & PDF

- `MAIL_*` di `.env` (default `log`, e-mail ditulis ke `storage/logs`).
- Kirim daftar via e-mail dijalankan setelah response (`dispatchAfterResponse`) — **tidak perlu queue worker**.
- **PDF tanpa instalasi:** tombol _Ekspor → PDF_ membuka halaman cetak lalu dialog "Simpan sebagai PDF" milik browser (huruf Mandarin tampil benar karena memakai font di komputer pengguna). Tidak ada yang perlu dipasang.
- **PDF langsung unduh + lampiran email (opsional):** jalankan `npm install puppeteer` di folder proyek — otomatis terdeteksi (atau paksa dengan `PDF_SERVER=true`). Di Linux pasang juga font CJK (mis. `fonts-noto-cjk`). Excel tidak butuh itu.

## Bahasa & tema

Bahasa: Bahasa Indonesia (default) dan 繁體中文 — tombol di pojok kanan atas; tersimpan di akun (atau sesi untuk tamu).
Tema: terang (default) / gelap — tombol bulan/matahari; tersimpan di akun & perangkat.
Teks UI ada di `resources/js/locales/{id,zh_TW}.js`; teks server (toast, e-mail, validasi, ekspor) di `lang/id.json`, `lang/zh_TW.json`, dan `lang/{id,zh_TW}/*.php`.

### Glosarium istilah (Indonesia ↔ 繁體中文)

Istilah Mandarin disesuaikan dengan pemakaian di formulir 求道簿 dan materi resmi 一貫道／天道 (bukan terjemahan harfiah).

| Di aplikasi                | Indonesia            | 繁體中文              | Catatan                                      |
| -------------------------- | -------------------- | --------------------- | -------------------------------------------- |
| Umat                       | Umat                 | 道親                  | 求道人 = umat yang baru mohon Tao            |
| Vihara                     | Vihara               | 佛堂                  | "Vihara asal" = **求道佛堂**                 |
| Pandita                    | Pandita              | 點傳師                | (formal: 點道點傳師)                         |
| Pengajak                   | Pengajak             | 引師                  | pasangan **保師**; bersama disebut 引保師    |
| Penjamin                   | Penjamin             | 保師                  |                                              |
| Mohon Tao                  | Mohon Tao            | 求道                  | tanggal: 「國曆」求道日期 / 「農曆」求道日期 |
| Chien Khun                 | Chien Khun           | 乾坤童女              | 乾/坤 (≥17 th), 童/女 (≤16 th)               |
| Sidang Dharma 3 hari       | Sidang Dharma 3 hari | 三天法會 (新道親法會) |                                              |
| Vegetarian total           | Vegetarian total     | 清口（全素）          |                                              |
| Group                      | Group                | 區別（區）            | ⚠ asumsi: lihat catatan di bawah             |
| Kota                       | Kota                 | 城市                  |                                              |
| Status: pindah / meninggal | Pindah / Meninggal   | 已轉堂 / 已歸天       |                                              |

**Perlu dikonfirmasi:** padanan "Group" saya pilih **區別** karena di formulir 求道簿 tingkat di atas佛堂 bernama 區別.
Jika di organisasi Anda "Group" lebih tepat disebut 組, cukup ganti di `resources/js/locales/zh_TW.js`
(`nav.groups`, `fields.group`, `master.group`, `filters.allGroups`, dll.) dan `lang/zh_TW.json` (kunci yang memuat "Group").

Sumber rujukan istilah: formulir 求道簿 (引師, 保師, 點道點傳師, 區別, 「國曆」「農曆」求道日期), formulir pendaftaran kelas 道場
(引保師, 所屬區別, 法會日期), majalah 基礎 no. 344 (三天兩夜新道親法會) dan no. 436 (清口道親), serta penelitian tentang 一貫道/天道 (道親).

## Struktur

```
app/Http/Controllers   Auth/, Master/, Member, MemberExport, User, Import, Settings, Dashboard, Appearance
app/Services           Hierarchy, Lunar, MemberExporter, Import/{SqlDumpParser,LegacyImporter,SpreadsheetImporter}
app/Mail, app/Jobs     Mailable buatan sendiri, SendMemberExport
resources/js           layouts/, pages/, components/, composables/, locales/, theme.js
resources/views        app.blade.php, emails/, exports/ (PDF)
tests/                 Feature + Unit (PHPUnit), tests/frontend/smoke.mjs (render semua halaman)
```

## Perubahan skema dibanding phs12

- `dataumats`: tanpa `kota_id`/`group_id` (diturunkan dari vihara — tidak bisa tidak sinkron), tanpa `tgl_mohonTao_lunar` (dihitung saat ditampilkan; kolom `date` lama tak bisa menyimpan bulan kabisat), `pandita_id` nullable, ditambah `updated_by`, `deleted_at`, FK & index.
- `groups` unik per kota; `users` ditambah `locale`, `theme`, `last_login_at`; `vihara_id`/`pandita_id` kini nullable.
- Gender disimpan `male/female`, status `active/inactive/moved/deceased`.

## Catatan penting

- **Keamanan proyek lama:** `.env.example` di phs12 berisi username & password database yang tampak asli. Anggap bocor: ganti password DB tersebut dan jangan commit kredensial.
- **PrimeVue 4 (MIT) dipakai sengaja.** PrimeVue 5 sudah rilis tetapi meminta license key (ada Community License gratis) dan menampilkan notifikasi lisensi jika key kosong. API v4 → v5 sama, jadi bisa dinaikkan nanti.
- **Perbaikan bug dari phs12:** update umat menimpa `kota_id`, `vihara_asal` tak ikut tersimpan, e-mail ekspor hanya "Hello world" dan mengabaikan PDF, `->unique;` pada migrasi vihara (typo, tanpa efek), kolom `umur_sekarang` ada di `$fillable` tetapi tidak di database, Google Analytics di-hardcode (sekarang opsional lewat `GA_MEASUREMENT_ID`).
- Dashboard menghitung "umat baru" berdasarkan **tanggal mohon Tao**, bukan tanggal input (setelah import semua baris punya tanggal input yang sama).
- **PWA:** manifest lengkap (ikon biasa + maskable, shortcut Tambah umat / Daftar umat / Panduan), service worker `public/sw.js` (cache aset statis; halaman dan data **tidak** di-cache karena berisi data pribadi), halaman offline dua bahasa `public/offline.html`, dan tombol **Pasang aplikasi** di menu akun. Syarat: dibuka lewat HTTPS (atau localhost) dan `npm run build` (service worker hanya didaftarkan di mode produksi).
- **Email** (reset password, undangan, kirim daftar) memakai dua bahasa sekaligus (Indonesia + 繁體中文) dan tidak menyebut nama siapa pun.
- Menu **Panduan** (semua pengguna) menjelaskan pemakaian, peran, dan siapa yang bisa membuat akun siapa; fitur khusus Developer tidak dimasukkan.

## Catatan pembaruan skema

Setelah memperbarui kode, jalankan `php artisan migrate` (menambah `latitude`/`longitude` dan `deleted_by` pada `dataumats`).

## Tidak diindeks mesin pencari / AI

Situs ini privat. Lapisan yang dipasang (semuanya sudah ada di proyek):

- `public/robots.txt`: `Disallow: /` untuk semua crawler, plus daftar eksplisit bot mesin pencari dan AI (GPTBot, ClaudeBot, Google-Extended, CCBot, PerplexityBot, Applebot-Extended, Bytespider, dll.).
- Header `X-Robots-Tag: noindex, nofollow, noarchive, nosnippet, noimageindex, noai, noimageai` dan `TDM-Reservation: 1` pada **setiap respons** (middleware `NoIndex`; juga di `public/.htaccess` untuk file statis di Apache).
- Meta robots di semua halaman, `public/ai.txt`, dan `public/.well-known/tdmrep.json` (opt-out text-and-data-mining).

Nginx (file statis): tambahkan di blok `server`:

```nginx
add_header X-Robots-Tag "noindex, nofollow, noarchive, nosnippet, noimageindex, noai, noimageai" always;
add_header TDM-Reservation "1" always;
```

Catatan: ini adalah permintaan yang dipatuhi crawler yang taat aturan, bukan penghalang teknis. Data umat tetap di balik login; untuk perlindungan lebih (bot nakal) aktifkan pemblokiran bot di CDN/firewall (mis. Cloudflare "Block AI bots") atau batasi akses lewat VPN/IP allowlist.

## Ikon PWA

Ikon memakai logo PHS **tanpa bingkai** (full-bleed, termasuk versi maskable), dan layar splash memakai warna gradasi logo. Lencana browser di ikon Android muncul bila situs dibuka lewat HTTP atau ditambahkan lewat "Tambahkan ke layar utama": akses lewat **HTTPS** dan pasang dengan tombol **Pasang Aplikasi** agar terpasang sebagai aplikasi sungguhan (WebAPK) tanpa lencana.

<!-- test -->
