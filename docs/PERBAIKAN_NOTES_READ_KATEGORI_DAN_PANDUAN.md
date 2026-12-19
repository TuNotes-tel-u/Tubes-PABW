# TuNotes — Perbaikan Notes Read, Gambar Kategori, dan Sinkronisasi Panduan & Kebijakan

Dokumen ini mencatat penyebab error, perbaikan yang dibuat, langkah migrasi,
dan jawaban atas pertanyaan: **apa pengaruh dokumen yang dibuat Admin pada sisi user?**

---

## 1. Error SQL pada Notes Read

**Pesan error yang muncul:**

```
SQLSTATE[42S02]: Base table or view not found: 1146 Table 'tunotes_db.readings' doesn't exist
```

**Penyebab:**
File migrasi `database/migrations/2026_11_09_121527_create_readings_table.php` ada,
tetapi migrasi belum pernah dijalankan di database `tunotes_db`. Saat dicek dengan
`php artisan migrate:status`, tabel `readings` berstatus **Pending**.

Selain itu ada beberapa migrasi lain yang masih Pending dan akan gagal bila dijalankan
langsung karena tabel/kolom sudah ada di database lama:

| Migrasi | Kondisi database lama | Perbaikan |
|---|---|---|
| `create_readings_table` | tabel belum ada | ditambah penjaga `Schema::hasTable` |
| `create_semesters_table` | tabel `semesters` sudah ada | ditambah penjaga `Schema::hasTable` |
| `create_personal_access_tokens_table` | tabel sudah ada (nama migrasi lama berbeda) | ditambah penjaga `Schema::hasTable` |
| `add_semester_and_sks_to_courses_table` | `courses.semester_id` sudah ada | tiap kolom dicek dengan `Schema::hasColumn` |
| `add_user_id_to_readings_table` | tabel baru dibuat | FK memakai `unsignedInteger` agar cocok dengan `users.id` (`int unsigned`), bukan `foreignId` (`bigint`) |
| `add_image_to_categories_table` | `categories.image` belum ada | kolom `image` ditambahkan (dengan penjaga `hasColumn`) |
| `add_user_id_to_courses_and_semesters_tables` | `user_id` sudah ada di kedua tabel | tiap kolom & index unik dicek dulu |

**Perbaikan:** semua migrasi Pending di atas dibuat aman dijalankan ulang
(idempotent), lalu jalankan:

```bash
php artisan migrate
```

Setelah itu tabel `readings` dan kolom `categories.image` tersedia.

---

## 2. Gambar Kategori tidak bisa di-update

**Penyebab:**
Tabel `categories` di database belum memiliki kolom `image`, karena migrasi
`2026_11_18_000001_add_image_to_categories_table.php` masih Pending. Akibatnya
saat menyimpan gambar kategori, MySQL menolak dengan error `Unknown column 'image'`.

**Perbaikan:**
- Menjalankan migrasi tersebut sehingga kolom `image VARCHAR(255) NULL` ada.
- Model `Category` sudah memiliki `$fillable['image']` dan accessor `image_url`.
- `CategoryController` sudah menyimpan gambar ke `public/uploads/categories`.
- Frontend `public/js/my-notes.js` memakai `category.image_url`; jika kosong
  memakai gambar cadangan `/images/c1.png`–`/images/c6.png`.

**Cara cek:** buka **My Notes → Perbarui Category → pilih gambar → Simpan**.
Gambar kartu kategori akan berubah dan tersimpan di database.

---

## 3. Pengaruh Panduan & Kebijakan buatan Admin terhadap User

### Sebelum perbaikan

Halaman Admin (`/admin/panduan-kebijakan`) sudah bisa membuat, mengubah, dan menghapus
dokumen di tabel `policies`, tetapi **tidak ada halaman user yang membaca tabel ini**.
Akibatnya dokumen yang dibuat Admin tidak terlihat oleh user sama sekali. Statistik
`reads_count` juga tidak pernah bertambah.

### Setelah perbaikan (selaras)

1. **Halaman user baru:** `/panduan-kebijakan` (`route('policies.page')`).
   - Dibuat oleh `app/Http/Controllers/PolicyPageController.php`.
   - View: `resources/views/policies/index.blade.php`.
   - JS: `public/js/user-policies.js`, CSS: `public/css/user-policies.css`.
   - Menu **Panduan & Kebijakan** ditambahkan di sidebar Dashboard, My Notes,
     Upload Notes, Notes Read, Study List, dan halaman Panduan itu sendiri.

2. **Aturan tampil:**
   - Hanya dokumen dengan status **`active`** yang muncul di halaman user.
   - Dokumen **`draft`** dan **`archived`** tetap tersembunyi dari user
     (hanya terlihat di halaman Admin).
   - User membuka kartu → modal menampilkan judul, kategori, versi, deskripsi,
     dan isi dokumen.

3. **Statistik pembaca:**
   - Saat user membuka dokumen, halaman memanggil
     `POST /api/panduan-baca/{id}` (alias `panduan-baca.read`).
   - Endpoint hanya mau menambah `reads_count` untuk dokumen berstatus `active`.
   - Angka **Total pembaca** dan **pengguna membaca** di halaman Admin ikut naik.

4. **Filter status di API:**
   - `GET /api/panduan-kebijakan?status=active` sekarang didukung
     (parameter `status` ditambahkan pada `PolicyController@index`).

**Ringkasnya:** Admin membuat dokumen dengan status **Aktif** → dokumen langsung
muncul di menu **Panduan & Kebijakan** pada semua user → setiap kali user membuka
dokumen, jumlah pembaca di Admin bertambah. Jika Admin mengubah status menjadi
Draf/Arsip, dokumen hilang dari halaman user.

---

## 4. Perbaikan bug lain yang ditemukan

| # | Masalah | Dampak | Perbaikan |
|---|---|---|---|
| 1 | Skema tabel `semesters` & `courses` di database lama berbeda dengan kode: DB punya `semesters.name`, `courses.instructor`, tanpa `courses.sks`; kode memakai `nama`, `lecturer_name`, `sks` | Halaman/API **Study List** gagal: `Unknown column 'nama'`, `'lecturer_name'`, `'sks'`; `semesters.updated_at` juga tidak ada | Migrasi baru `2026_12_18_000001_align_study_list_schema_with_app.php`: rename `name → nama`, `instructor → lecturer_name`, tambah `sks`, tambah `semesters.updated_at` (semua dicek dulu) |
| 2 | `readings.user_id` memakai `foreignId` (`BIGINT UNSIGNED`) padahal `users.id` bertipe `INT UNSIGNED` | Foreign key gagal dibuat di MySQL | Diubah ke `unsignedInteger('user_id')` + foreign key ke `users.id` |
| 3 | `courses.user_id` / `semesters.user_id` di migrasi lama juga `foreignId` | Berisiko gagal FK | Diubah ke `unsignedInteger` dengan penjaga kolom |
| 4 | API Notes bisa update/hapus catatan milik user lain, dan `GET /api/notes/{id}` menampilkan catatan privat ke siapa saja | Kebocoran data & perubahan data user lain | Jika request login, `update`/`destroy` menolak (404) catatan milik user lain; `show` menyembunyikan catatan `is_public=false` dari non-pemilik |
| 5 | Migrasi `personal_access_tokens`, `semesters`, `courses` tidak idempotent | `php artisan migrate` gagal di database lama | Ditambah pengecekan tabel/kolom |

> Catatan: API `notes` tetap dapat dipanggil tanpa login seperti kontrak di
> `docs/API_NOTES.md`; pemeriksaan kepemilikan hanya berlaku saat ada user login.

---

## 5. Cara mencoba

Gunakan PHP 8.3 (proyek membutuhkan PHP >= 8.3):

```bash
# Windows Laragon
C:/laragon/bin/php/php-8.3.35-nts-Win32-vs16-x64/php.exe artisan migrate

# cek status migrasi
C:/laragon/bin/php/php-8.3.35-nts-Win32-vs16-x64/php.exe artisan migrate:status

# jalankan server
C:/laragon/bin/php/php-8.3.35-nts-Win32-vs16-x64/php.exe artisan serve
```

Langkah uji manual:

1. Login sebagai user → buka **Notes Read** → papan tampil tanpa error SQL.
2. Buka **My Notes** → **Perbarui Category** → ganti gambar → simpan.
3. Login sebagai Admin → buat dokumen **status Aktif** di **Panduan & Kebijakan**.
4. Login sebagai user → buka menu **Panduan & Kebijakan** → dokumen tampil →
   klik **Baca Selengkapnya** → kembali ke Admin, jumlah pembaca bertambah.
5. Buka **Study List** → tambah semester dan mata kuliah → data tersimpan.

---

## 6. File yang diubah / ditambahkan

**Migrasi**
- `database/migrations/2026_11_09_000001_create_semesters_table.php`
- `database/migrations/2026_11_09_121527_create_readings_table.php`
- `database/migrations/2026_11_09_171633_create_personal_access_tokens_table.php`
- `database/migrations/2026_11_13_000000_add_semester_and_sks_to_courses_table.php`
- `database/migrations/2026_11_18_000000_add_user_id_to_readings_table.php`
- `database/migrations/2026_11_18_000001_add_image_to_categories_table.php`
- `database/migrations/2026_11_18_000002_add_user_id_to_courses_and_semesters_tables.php`
- `database/migrations/2026_12_18_000001_align_study_list_schema_with_app.php` (baru)

**Backend**
- `app/Http/Controllers/Api/PolicyController.php` (filter `status`, `markRead`)
- `app/Http/Controllers/Api/NoteController.php` (kepemilikan & privasi)
- `app/Http/Controllers/PolicyPageController.php` (baru)
- `routes/api.php` (route `panduan-baca.read`)
- `routes/web.php` (halaman `/panduan-kebijakan`)

**Frontend**
- `resources/views/policies/index.blade.php` (baru)
- `public/js/user-policies.js` (baru)
- `public/css/user-policies.css` (baru)
- Menu sidebar di `dashboard.blade.php`, `notes/index.blade.php`,
  `notes/upload.blade.php`, `readings/index.blade.php`, `study-list/index.blade.php`
