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
- Pembatasan akses di backend lewat `EquipmentPolicy` + middleware `can:`. Viewer yang memanggil route create/store/edit/update/destroy langsung mendapat **403 Forbidden**, bahkan sebelum validasi dijalankan.
- Halaman **daftar** dan **form tambah/ubah** (tanpa halaman detail).
- Halaman daftar mengambil data lewat `fetch()` ke `GET /api/equipment`, lengkap dengan state *loading*, *data kosong*, dan *gagal memuat* (dengan tombol coba lagi).
- Validasi dengan Form Request terpisah (`StoreEquipmentRequest`, `UpdateEquipmentRequest`), pesan berbahasa Indonesia di bawah tiap field, input lama tetap terisi.
- `code` unik di level validasi **dan** database (constraint `UNIQUE`).
- Gambar peralatan opsional (JPG/PNG/WEBP, maks. 2 MB) dengan pratinjau di form. Gambar bisa diganti atau dihapus, dan file lama ikut dibersihkan dari storage.
- Flash message setelah tambah/ubah/hapus, serta modal konfirmasi sebelum menghapus.
- Tampilan responsif: tabel di desktop, kartu di mobile.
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
| `EquipmentApiTest.php` | `GET /api/equipment` tanpa login → **401 JSON** (dengan/tanpa header `Accept`); dengan login (admin & viewer) → **200** + struktur JSON benar; data kosong; eager loading kategori (tanpa N+1) |

## Skema Database

| Tabel | Kolom |
|---|---|
| `users` | kolom bawaan Breeze + `role` ENUM(`admin`, `viewer`) default `viewer` |
| `categories` | `id`, `name` (unik), timestamps |
| `equipment` | `id`, `code` (**UNIQUE**), `name`, `image_path` (nullable), `image_disk` (nullable; default lama memakai `public`), `category_id` (FK → `categories.id`, `ON DELETE RESTRICT`), `is_active` (boolean, default `true`), timestamps |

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
      "is_active": true,
      "category": { "id": 4, "name": "Perangkat IT" },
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

## Struktur Kode Penting

```
app/
├── Enums/UserRole.php
├── Http/
│   ├── Controllers/EquipmentController.php        # CRUD web (tipis) + middleware can:
│   ├── Controllers/Api/EquipmentController.php    # GET /api/equipment
│   ├── Requests/{Equipment,StoreEquipment,UpdateEquipment}Request.php
│   └── Resources/EquipmentResource.php
├── Models/{User,Category,Equipment}.php
└── Policies/EquipmentPolicy.php
bootstrap/app.php                                   # statefulApi() + render JSON untuk /api/*
resources/
├── js/equipment-list.js                            # komponen Alpine: fetch API, state, modal hapus
└── views/equipment/{index,create,edit,_form,...}.blade.php
```
