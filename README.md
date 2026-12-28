# Katalog Peralatan Kantor

Aplikasi katalog peralatan kantor berbasis **Laravel 13**, **MySQL/MariaDB**, Blade + Tailwind CSS + Alpine.js, dengan autentikasi **Laravel Breeze** dan **Sanctum** (mode stateful/session).

## Preview

**Halaman masuk**

![Halaman masuk](docs/screenshots/login.png)

**Katalog peralatan** (login sebagai admin)

![Halaman katalog peralatan](docs/screenshots/katalog.png)

**Form tambah peralatan**

![Form tambah peralatan](docs/screenshots/form-tambah.png)

## Fitur

- Login dengan dua role:
  - **Admin**: tambah, lihat, ubah, hapus peralatan
  - **Viewer**: hanya melihat
- Admin dapat mengelola kategori, departemen, lokasi, dan penempatan departemen pengguna.
- Pembatasan akses di backend lewat `EquipmentPolicy` + middleware `can:`. Viewer yang memanggil route create/store/edit/update/destroy langsung mendapat **403 Forbidden**, bahkan sebelum validasi dijalankan.
- Halaman **daftar** dan **form tambah/ubah** (tanpa halaman detail).
- Halaman daftar mengambil data lewat `fetch()` ke `GET /api/equipment`, lengkap dengan state *loading*, *data kosong*, dan *gagal memuat* (dengan tombol coba lagi).
- Katalog dapat difilter menurut kategori, lokasi, departemen, penanggung jawab, dan status; semua filter dapat digabung dengan pencarian dan disimpan di URL.
- Status peralatan: tersedia, dipinjam, dalam perawatan, rusak, hilang, atau nonaktif. Admin dapat mengubah status secara langsung; riwayat/transisi status belum dicatat.
- Lokasi dan departemen adalah master data admin. Menonaktifkan master data tidak menghapus assignment yang sudah ada.
- Validasi dengan Form Request terpisah (`StoreEquipmentRequest`, `UpdateEquipmentRequest`), pesan berbahasa Indonesia di bawah tiap field, input lama tetap terisi.
- `code` unik di level validasi **dan** database (constraint `UNIQUE`).
- Gambar peralatan opsional (JPG/PNG/WEBP, maks. 2 MB) dengan pratinjau di form. Gambar bisa diganti atau dihapus, dan file lama ikut dibersihkan dari storage.
- Flash message setelah tambah/ubah/hapus, serta modal konfirmasi sebelum menghapus.
- Tampilan katalog responsif berbasis kartu.
- Registrasi publik dinonaktifkan; akun hanya dibuat lewat seeder.

## Kebutuhan Sistem

- PHP **8.4.1+** (ekstensi: `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`)
- Composer 2
- MySQL **8+** atau MariaDB **10.6+**
- Node.js **20+** dan npm
- Ekstensi `pdo_sqlite` (hanya untuk menjalankan test; test memakai SQLite in-memory)

## Instalasi

```bash
git clone <url-repo> katalog-peralatan
cd katalog-peralatan

composer install
npm install

cp .env.example .env
php artisan key:generate
```

## Konfigurasi `.env`

Buat database terlebih dahulu:

```sql
CREATE DATABASE katalog_peralatan CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Lalu sesuaikan `.env`:

```dotenv
APP_NAME="Katalog Peralatan"
APP_URL=http://localhost:8000
APP_LOCALE=id

DB_CONNECTION=mysql        # gunakan "mariadb" jika memakai MariaDB
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=katalog_peralatan
DB_USERNAME=root
DB_PASSWORD=

SESSION_DRIVER=database

# Opsional. Host aplikasi ini sendiri (termasuk port) sudah otomatis dianggap
# stateful (lihat config/sanctum.php). Isi hanya jika ada frontend di domain lain.
SANCTUM_STATEFUL_DOMAINS=localhost,localhost:8000,127.0.0.1,127.0.0.1:8000
```

> Halaman daftar memanggil `/api/equipment` dari origin yang sama, dan `config/sanctum.php` memakai `Sanctum::currentRequestHost()`. Karena itu API tetap terautentikasi dengan cookie session walaupun aplikasi dibuka di host/port lain, misalnya `php artisan serve` yang otomatis pindah ke port `8001` karena `8000` terpakai, atau `http://katalog.test`. Request dari origin lain tetap tidak dianggap first-party.

## Migrasi & Seeder

```bash
php artisan migrate --seed
# atau, untuk mengulang dari awal:
php artisan migrate:fresh --seed
```

Buat symlink agar gambar yang diunggah bisa diakses lewat `/storage/...`:

```bash
php artisan storage:link
```

Seeder akan membuat:
- 2 akun demo (admin & viewer)
- 4 kategori: Elektronik, Furnitur, ATK, Perangkat IT
- 3 departemen dan 2 lokasi contoh
- 7 contoh data peralatan

## Penyimpanan Gambar di Cloudflare R2

Pasang kredensial S3 API dari Cloudflare R2 di `.env`, lalu atur:

```dotenv
EQUIPMENT_IMAGE_DISK=r2
R2_ACCESS_KEY_ID=...
R2_SECRET_ACCESS_KEY=...
R2_ACCOUNT_ID=...
R2_BUCKET=nama-bucket
PUBLIC_ASSET_BASE_URL=https://domain-publik-bucket-anda
```

Endpoint S3 dibentuk dari `R2_ACCOUNT_ID`; `PUBLIC_ASSET_BASE_URL` harus berisi URL publik R2 atau custom domain agar browser bisa menampilkan gambar. Aktifkan akses publik pada bucket. Jalankan `php artisan migrate` untuk menambahkan metadata disk gambar. Gambar lama tetap menggunakan disk `public`; upload baru memakai disk yang dipilih `EQUIPMENT_IMAGE_DISK`. Nilai default `public` mempertahankan penyimpanan lokal.

## Menjalankan Aplikasi

```bash
npm run build          # atau `npm run dev` saat pengembangan
php artisan serve
```

Buka http://localhost:8000.

## Akun Demo

| Role   | Email                | Password   |
|--------|----------------------|------------|
| Admin  | `admin@example.com`  | `password` |
| Viewer | `viewer@example.com` | `password` |

## Menjalankan Test

```bash
php artisan test
# atau
./vendor/bin/pest
```

Test fitur utama ada di `tests/Feature`:

| File | Cakupan |
|---|---|
| `EquipmentAuthorizationTest.php` | Tamu diarahkan ke login; viewer mendapat **403** pada create/store/edit/update/destroy (termasuk store dengan data tidak valid); admin dapat CRUD; tidak ada halaman detail |
| `EquipmentValidationTest.php` | Code duplikat ditolak saat tambah & ubah; **update tanpa mengubah code tetap berhasil**; pesan wajib-isi berbahasa Indonesia; kategori harus ada; constraint `UNIQUE` di database |
| `EquipmentImageTest.php` | Upload gambar saat tambah; tolak file non-gambar & > 2 MB; ganti gambar menghapus file lama; gambar dipertahankan bila tidak diganti; opsi hapus gambar; file terhapus saat peralatan dihapus; `image_url` di API; viewer 403 |
| `EquipmentApiTest.php` | `GET /api/equipment` tanpa login → **401 JSON** (dengan/tanpa header `Accept`); dengan login (admin & viewer) → **200** + struktur JSON lokasi/departemen/penanggung jawab/status; data kosong; eager loading relasi (tanpa N+1) |
| `EquipmentLocationStatusTest.php` | Lokasi opsional, validasi status dan lokasi nonaktif, mempertahankan lokasi saat ini setelah dinonaktifkan, status dapat diubah langsung, filter katalog |
| `EquipmentAssignmentTest.php` | Assignment departemen/penanggung jawab tetap cocok, termasuk saat master departemen dinonaktifkan |
| `tests/JavaScript/equipment-list.test.js` | Menggabungkan filter lokasi, departemen, penanggung jawab, status, kategori, dan pencarian |

## Skema Database

| Tabel | Kolom |
|---|---|
| `users` | kolom bawaan Breeze + `role` ENUM(`admin`, `viewer`) default `viewer`; `department_id` nullable (FK → `departments.id`, `ON DELETE RESTRICT`) |
| `categories` | `id`, `name` (unik), timestamps |
| `departments` | `id`, `name` (unik), `is_active`, timestamps |
| `locations` | `id`, `name` (unik), `is_active`, timestamps; nama lokasi berbentuk satu label datar, misalnya `Ruang 203` |
| `equipment` | `id`, `code` (**UNIQUE**), `name`, `image_path` (nullable), `image_disk` (nullable; default lama memakai `public`), `category_id` (FK → `categories.id`, `ON DELETE RESTRICT`), `location_id` nullable (FK → `locations.id`, `ON DELETE RESTRICT`), `department_id` nullable (FK → `departments.id`, `ON DELETE RESTRICT`), `responsible_user_id` nullable (FK → `users.id`, `ON DELETE RESTRICT`), `status` string: `available`, `borrowed`, `maintenance`, `broken`, `lost`, atau `inactive`, timestamps |

Nilai `is_active` peralatan yang lama dimigrasikan menjadi status `available` (true) atau `inactive` (false). Status lain dapat langsung dipilih admin; belum ada aturan transisi atau riwayat status.

## Route

**Web** (semua di dalam middleware `auth`):

| Method | URI | Nama | Otorisasi |
|---|---|---|---|
| GET | `/equipment` | `equipment.index` | `can:viewAny` (admin & viewer) |
| GET | `/equipment/create` | `equipment.create` | `can:create` (admin) |
| POST | `/equipment` | `equipment.store` | `can:create` (admin) |
| GET | `/equipment/{equipment}/edit` | `equipment.edit` | `can:update` (admin) |
| PUT/PATCH | `/equipment/{equipment}` | `equipment.update` | `can:update` (admin) |
| DELETE | `/equipment/{equipment}` | `equipment.destroy` | `can:delete` (admin) |
| GET | `/departments`, `/departments/create`, `/departments/{department}/edit` | `departments.*` | Admin |
| POST, PUT/PATCH | `/departments`, `/departments/{department}` | `departments.*` | Admin |
| GET | `/locations`, `/locations/create`, `/locations/{location}/edit` | `locations.*` | Admin |
| POST, PUT/PATCH | `/locations`, `/locations/{location}` | `locations.*` | Admin |
| GET | `/users/departments`, `/users/{user}/department` | `users.departments.*` | Admin |
| PUT | `/users/{user}/department` | `users.department.update` | Admin |

**API**:

| Method | URI | Middleware |
|---|---|---|
| GET | `/api/equipment` | `auth:sanctum` (stateful) |

Contoh respons `GET /api/equipment`:

```json
{
  "data": [
    {
      "id": 6,
      "code": "PIT-001",
      "name": "Laptop Lenovo ThinkPad E14",
      "image_url": "http://localhost:8000/storage/equipment/xYz123.jpg",
      "status": "available",
      "status_label": "Tersedia",
      "category": { "id": 4, "name": "Perangkat IT" },
      "location": null,
      "department": null,
      "responsible_user": null,
      "created_at": "2026-12-16T03:48:55+00:00",
      "updated_at": "2026-12-16T03:48:55+00:00"
    }
  ]
}
```

Tanpa autentikasi:

```http
HTTP/1.1 401 Unauthorized
Content-Type: application/json

{"message":"Unauthenticated."}
```

Filter katalog diperbarui tanpa reload dan tersimpan sebagai query URL, misalnya `?q=laptop&kategori=Perangkat+IT&lokasi=2&departemen=1&penanggung_jawab=4&status=available`.

## Struktur Kode Penting

```
app/
├── Enums/UserRole.php
├── Enums/EquipmentStatus.php
├── Http/
│   ├── Controllers/EquipmentController.php        # CRUD web (tipis) + middleware can:
│   ├── Controllers/Api/EquipmentController.php    # GET /api/equipment
│   ├── Requests/{Equipment,StoreEquipment,UpdateEquipment}Request.php
│   └── Resources/EquipmentResource.php
├── Models/{User,Category,Department,Location,Equipment}.php
└── Policies/EquipmentPolicy.php
bootstrap/app.php                                   # statefulApi() + render JSON untuk /api/*
resources/
├── js/equipment-list.js                            # komponen Alpine: fetch API, state, modal hapus
└── views/equipment/{index,create,edit,_form,...}.blade.php
```
