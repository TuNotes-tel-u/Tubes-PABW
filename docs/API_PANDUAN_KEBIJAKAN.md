# TuNotes — Modul Admin: Manajemen Panduan & Kebijakan Platform

Dokumen ini menjelaskan database, struktur kode, kontrak REST API (CRUD lengkap),
tampilan UI Admin, perbaikan redirect login, dan hasil verifikasi fitur
**Manajemen Panduan & Kebijakan Platform** di TuNotes.

---

## 1. Perancangan Database

Tabel: **`policies`** — dokumen panduan/kebijakan platform.

Migration: `database/migrations/2026_12_18_000000_create_policies_table.php`

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | BIGINT UNSIGNED PK | ID dokumen |
| `title` | VARCHAR(200) | Judul dokumen |
| `slug` | VARCHAR(220) UNIQUE | Slug unik, dibuat otomatis dari judul bila kosong |
| `category` | VARCHAR(60), default `Panduan` | Kategori dokumen |
| `version` | VARCHAR(20), default `v1.0` | Versi dokumen |
| `description` | TEXT NULL | Ringkasan untuk kartu dokumen |
| `content` | LONGTEXT | Isi dokumen (mendukung Markdown) |
| `status` | ENUM(`draft`, `active`, `archived`) | Status publikasi |
| `reads_count` | INT UNSIGNED, default 0 | Jumlah pembaca |
| `show_on_first_use` | BOOLEAN, default false | Tampil saat fitur pertama kali dipakai |
| `created_by` | INT/BIGINT UNSIGNED NULL, FK ke `users.id` | ID admin pembuat (diisi otomatis dari user login; `ON DELETE SET NULL`) |
| `published_at` | TIMESTAMP NULL | Waktu publikasi (otomatis saat status `active`) |
| `created_at`, `updated_at` | TIMESTAMP | Waktu dibuat / diperbarui |

File terkait:

- `app/Models/Policy.php` — model Eloquent + `$fillable`, casts, slug unik otomatis, scope `active()`.
- `database/factories/PolicyFactory.php` — factory pengujian.
- `database/seeders/PolicySeeder.php` — 4 dokumen contoh sesuai desain UI.

---

## 2. Struktur Kode

| File | Peran |
|---|---|
| `app/Http/Controllers/Api/PolicyController.php` | CRUD API: `index`, `store`, `show`, `update`, `destroy` |
| `app/Models/Policy.php` | Model + `$fillable` (mass assignment aman) |
| `routes/api.php` | Route API `Panduan & Kebijakan` + alias `panduan-kebijakan` |
| `bootstrap/app.php` | 404 JSON untuk API + alias middleware `admin` |
| `app/Http/Middleware/EnsureUserIsAdmin.php` | Membatasi halaman admin untuk Admin/Super Admin |
| `routes/web.php` | Halaman admin + redirect dashboard admin |
| `app/Http/Controllers/AuthController.php` | Redirect login sesuai role |
| `resources/views/admin/policies.blade.php` | Tampilan halaman Admin Panduan & Kebijakan |
| `public/css/admin-policies.css` | Gaya tampilan admin (hasil konversi desain UI) |
| `public/js/admin-policies.js` | Logika UI: fetch API, filter, search, modal CRUD |
| `tests/Feature/PolicyApiTest.php` | Feature test CRUD API |
| `tests/Feature/AdminAccessTest.php` | Feature test redirect login & akses halaman admin |

---

## 3. Daftar Route API

Semua route terdaftar **satu kali** (tidak ada duplikasi). Pendaftaran manual per method
dipakai agar URI dan nama route persis sesuai spesifikasi (`Panduan & Kebijakan.*`).
`Route::apiResource` tidak dipasang karena akan menduplikasi route yang sama.
Alias slug `panduan-kebijakan` disediakan untuk pemanggilan dari UI/curl tanpa spasi dan `&`.

| Method | URI | Nama Route | Handler | Status |
|---|---|---|---|---|
| GET | `/api/Panduan & Kebijakan` | `Panduan & Kebijakan.index` | `PolicyController@index` | 200 |
| POST | `/api/Panduan & Kebijakan` | `Panduan & Kebijakan.store` | `PolicyController@store` | 201 + `Location` |
| GET | `/api/Panduan & Kebijakan/{policy}` | `Panduan & Kebijakan.show` | `PolicyController@show` | 200 / 404 |
| PUT, PATCH | `/api/Panduan & Kebijakan/{policy}` | `Panduan & Kebijakan.update` | `PolicyController@update` | 200 / 404 / 422 |
| DELETE | `/api/Panduan & Kebijakan/{policy}` | `Panduan & Kebijakan.destroy` | `PolicyController@destroy` | 204 / 404 |
| GET | `/api/panduan-kebijakan` | `panduan-kebijakan.index` | `PolicyController@index` | 200 |
| POST | `/api/panduan-kebijakan` | `panduan-kebijakan.store` | `PolicyController@store` | 201 + `Location` |
| GET | `/api/panduan-kebijakan/{policy}` | `panduan-kebijakan.show` | `PolicyController@show` | 200 / 404 |
| PUT, PATCH | `/api/panduan-kebijakan/{policy}` | `panduan-kebijakan.update` | `PolicyController@update` | 200 / 404 / 422 |
| DELETE | `/api/panduan-kebijakan/{policy}` | `panduan-kebijakan.destroy` | `PolicyController@destroy` | 204 / 404 |

Catatan:

- Route memakai **route model binding** (`Policy $policy`). ID yang tidak ada otomatis
  menghasilkan **404 JSON**: `{"status":"error","message":"Panduan & Kebijakan tidak ditemukan."}`.
- Semua response API bertipe `application/json` (middleware `ForceJsonResponse` +
  `shouldRenderJsonWhen` di `bootstrap/app.php`).
- Di Windows/Git Bash, karakter spasi dan `&` pada URL harus dikutip dan sebaiknya
  di-encode (`%20`) atau gunakan alias `/api/panduan-kebijakan`.

---

## 4. Kontrak API CRUD

Base URL: `http://localhost:8000/api`

### 4.1 GET /api/Panduan & Kebijakan (index)

Query string opsional:

| Parameter | Deskripsi |
|---|---|
| `category` | Filter kategori (exact match), contoh `?category=Panduan` |
| `search` | Cari judul dengan `LIKE %nilai%`, contoh `?search=upload` |

```bash
curl -H "Accept: application/json" \
  "http://localhost:8000/api/Panduan%20&%20Kebijakan?category=Panduan&search=upload"
```

Response `200`:

```json
{
  "status": "success",
  "message": "Daftar panduan dan kebijakan berhasil diambil",
  "data": [ { "id": 2, "title": "Panduan Upload Catatan", "...": "..." } ],
  "meta": { "total": 1 }
}
```

### 4.2 POST /api/Panduan & Kebijakan (store)

Menerima body JSON dokumen baru. Validasi wajib:

| Field | Aturan saat create |
|---|---|
| `title` | required, string, max 200 |
| `slug` | opsional/nullable, string, max 220, unik (jika kosong dibuat otomatis dari `title`) |
| `category` | required, string, max 60 |
| `version` | opsional, string, max 20 (default `v1.0`) |
| `description` | opsional/nullable, string |
| `content` | required, string |
| `status` | opsional, salah satu `draft` / `active` / `archived` (default `draft`) |
| `reads_count` | opsional, integer, min 0 (default `0`) |
| `show_on_first_use` | opsional, boolean (default `false`) |
| `published_at` | opsional/nullable, tanggal (otomatis diisi saat `status = active`) |

Perilaku:

- Validasi gagal → **422** dengan detail error per field (`errors.{field}`).
- Berhasil → **201** dengan body `{"data": {...}}` dan header
  `Location: {APP_URL}/api/Panduan & Kebijakan/{id}` (hasil `route('Panduan & Kebijakan.show')`).
- Field `created_by` diisi otomatis dari user login (jika ada); field asing di luar
  aturan diabaikan.
- Data disimpan dengan `Policy::create($payload)` — hanya kolom pada `$fillable`
  yang bisa diisi (bukan `$request->all()`).

Contoh request:

```bash
curl -X POST "http://localhost:8000/api/Panduan%20&%20Kebijakan" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{
    "title": "Panduan Upload Video",
    "category": "Panduan",
    "version": "v1.0",
    "description": "Aturan mengunggah video pembelajaran.",
    "content": "# Panduan Upload Video\n\nPastikan video sesuai topik.",
    "status": "active",
    "reads_count": 12,
    "show_on_first_use": true
  }'
```

Atau memakai alias:

```bash
curl -X POST "http://localhost:8000/api/panduan-kebijakan" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"title":"Panduan Komunitas","category":"Panduan","content":"Isi panduan."}'
```

Response `201` (contoh terpotong):

```json
{
  "data": {
    "id": 5,
    "title": "Panduan Upload Video",
    "slug": "panduan-upload-video",
    "category": "Panduan",
    "version": "v1.0",
    "status": "active",
    "reads_count": 12,
    "show_on_first_use": true,
    "published_at": "2026-12-18T...",
    "created_at": "2026-12-18T...",
    "updated_at": "2026-12-18T..."
  }
}
```

Header: `Location: http://localhost:8000/api/Panduan%20&%20Kebijakan/5`

Response `422` (contoh):

```json
{
  "message": "Isi dokumen wajib diisi. (and 3 more errors)",
  "errors": {
    "title": ["Judul dokumen maksimal 200 karakter."],
    "category": ["Kategori wajib diisi."],
    "content": ["Isi dokumen wajib diisi."],
    "status": ["Status harus salah satu dari: draft, active, archived."],
    "reads_count": ["Jumlah pembaca tidak boleh negatif."]
  }
}
```

### 4.3 GET /api/Panduan & Kebijakan/{id} (show)

```bash
curl -H "Accept: application/json" \
  "http://localhost:8000/api/Panduan%20&%20Kebijakan/1"
```

Response `200`:

```json
{
  "status": "success",
  "message": "Detail panduan dan kebijakan berhasil diambil",
  "data": { "id": 1, "title": "Panduan Komunitas", "...": "..." }
}
```

ID tidak ada → `404` JSON.

### 4.4 PUT/PATCH /api/Panduan & Kebijakan/{id} (update)

- Semua field bersifat **opsional (`sometimes`)** agar mendukung PATCH parsial.
  Field yang tidak dikirim tidak diubah.
- Validasi yang sama dengan create dipakai bila field dikirim; `slug` unik
  mengabaikan dokumen itu sendiri.
- Berhasil → **200** dengan body `{"data": {...}}` berisi data terbaru.
- ID tidak ada → **404** JSON; nilai tidak valid → **422**.

Contoh PATCH parsial (hanya mengubah `reads_count` dan `status`):

```bash
curl -X PATCH "http://localhost:8000/api/Panduan%20&%20Kebijakan/1" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"reads_count":4300,"status":"draft"}'
```

Response `200`:

```json
{
  "data": {
    "id": 1,
    "title": "Panduan Komunitas",
    "slug": "panduan-komunitas",
    "category": "Panduan",
    "version": "v1.2",
    "description": "Deskripsi lama tetap utuh.",
    "content": "Isi lama tetap utuh.",
    "status": "draft",
    "reads_count": 4300,
    "...": "..."
  }
}
```

Contoh PUT (mengganti field yang dikirim):

```bash
curl -X PUT "http://localhost:8000/api/panduan-kebijakan/1" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"title":"Panduan Komunitas Baru","content":"Isi baru."}'
```

### 4.5 DELETE /api/Panduan & Kebijakan/{id} (destroy)

- Berhasil → **204 No Content** tanpa body; baris benar-benar dihapus dari tabel `policies`
  (hard delete, tidak ada soft delete).
- ID tidak ada → **404** JSON.

```bash
curl -X DELETE "http://localhost:8000/api/Panduan%20&%20Kebijakan/5" \
  -H "Accept: application/json" -i
```

```bash
curl -X DELETE http://localhost:8000/api/panduan-kebijakan/5 \
  -H "Accept: application/json" -i
```

---

## 5. Tampilan UI Admin

Desain UI (gambar `TuNotes Admin Fitur Manajemen Panduan & Kebijakan Platform.png`
dari ZIP) dikonversi menjadi kerangka HTML, CSS, dan JS:

- **HTML (Blade)**: `resources/views/admin/policies.blade.php` — struktur sidebar,
  topbar, kartu statistik, tab filter, grid kartu dokumen, banner info, footer,
  serta 3 modal (form tambah/edit, detail, konfirmasi hapus).
- **CSS**: `public/css/admin-policies.css` — warna, tipografi, grid, kartu, modal,
  toast, dan responsive.
- **JS**: `public/js/admin-policies.js` — mengambil data dari API
  (`GET /api/panduan-kebijakan`), menampilkan kartu dan statistik, filter
  Semua/Aktif/Draf, pencarian, serta Create (`POST`), Update (`PATCH`), Detail,
  dan Delete (`DELETE`) lewat modal. Error validasi 422 ditampilkan per field dan
  ringkasan error ditampilkan di atas form.

Halaman admin dapat dibuka di:

```
GET /admin/panduan-kebijakan   → nama route: admin.policies.page
GET /admin                     → redirect ke halaman di atas (admin.dashboard)
```

Akses halaman:

- Hanya user login dengan role `admin` atau `super_admin` (middleware `admin`).
- User biasa yang mencoba membuka halaman admin mendapat **403**.
- Tamu diarahkan ke halaman login.

---

## 6. Perbaikan Redirect Login Admin / Super Admin

Sebelumnya login selalu mengarah ke `/dashboard` (Home User). Perbaikan:

- `User::isAdmin()` — bernilai `true` untuk role `admin` dan `super_admin`.
- `AuthController::login()` — setelah login berhasil, role admin/super_admin
  diarahkan ke `route('admin.policies.page')`; user biasa tetap ke `route('dashboard')`.
  `AuthenticatedSessionController::store()` juga disesuaikan.
- `GET /dashboard` — jika yang login admin/super_admin, diarahkan ke halaman admin.
- `GET /` — user yang sudah login diarahkan sesuai role.
- Middleware `EnsureUserIsAdmin` (alias `admin`) melindungi route halaman admin.

---

## 7. Cara Menjalankan & Verifikasi

Proyek membutuhkan **PHP >= 8.3**. Di mesin ini:
`C:\laragon\bin\php\php-8.3.35-nts-Win32-vs16-x64\php.exe`.

```bash
# Jika database lama belum punya tabel policies, jalankan migrasi ini saja
# agar tidak bentrok dengan migrasi modul lain yang sudah ada di database.
php artisan migrate --path=database/migrations/2026_12_18_000000_create_policies_table.php
php artisan db:seed --class=PolicySeeder
```

Jalankan test:

```bash
php artisan test --filter="PolicyApiTest|AdminAccessTest"
```

Cakupan test:

- **PolicyApiTest** — GET index/show, filter & search, 404 JSON, nama route,
  POST 201 + `Location`, default & slug unik, 422 per field, penolakan slug duplikat,
  field asing diabaikan, PATCH parsial tidak mengosongkan field lain, PUT,
  DELETE 204 tanpa body + baris hilang, 404 update/delete, dan tidak ada route duplikat.
- **AdminAccessTest** — login `admin`/`super_admin` diarahkan ke halaman admin,
  user biasa ke dashboard, akses halaman admin, user biasa 403,
  admin yang membuka `/dashboard` diarahkan ke halaman admin.

> Catatan: MySQL lokal tidak selalu aktif, sehingga test dijalankan dengan
> SQLite in-memory (lihat `phpunit.xml`) dan `.env` tidak diubah.
