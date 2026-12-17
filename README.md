# Kolam Pemancingan Bima — REST API & Laravel Sanctum

Repository ini berisi aplikasi web **Kolam Pemancingan Bima** dan tambahan tugas individu PWL **Implementasi REST API dan Laravel Sanctum** untuk studi kasus **Katalog Peralatan Dapur** (Miftahul Hidayat).

Atribut wajib studi kasus: `name`, `material`, `stock`.

## Daftar isi

- [Persyaratan](#persyaratan)
- [Instalasi](#instalasi)
- [Ringkasan API](#ringkasan-api)
- [Autentikasi Sanctum](#autentikasi-sanctum)
- [Dokumentasi endpoint](#dokumentasi-endpoint)
- [Validasi dan penanganan galat](#validasi-dan-penanganan-galat)
- [Data awal](#data-awal)
- [Pengujian](#pengujian)
- [Postman](#postman)

## Persyaratan

- PHP 8.3 atau lebih baru
- Composer
- SQLite ( sudah dikonfigurasi pada `.env.example` )

## Instalasi

```bash
composer install
cp .env.example .env
php artisan key:generate

# Siapkan database SQLite bila belum ada
if [ ! -f database/database.sqlite ]; then
  New-Item -ItemType File database/database.sqlite
fi

php artisan migrate
php artisan db:seed --class=PeralatanDapurSeeder

php artisan serve --host=127.0.0.1 --port=8000
```

Base URL API: `http://127.0.0.1:8000/api`

> Pada mesin yang memakai port 8000 untuk proyek lain, jalankan server dengan port lain, lalu perbarui variabel `base_url` di Postman.

## Ringkasan API

| Method | Endpoint | Hak akses | Keterangan |
| --- | --- | --- | --- |
| `POST` | `/api/register` | Public | Registrasi user dan pembuatan token |
| `POST` | `/api/login` | Public | Login dan pembuatan token |
| `GET` | `/api/profile` | Protected | Profil user yang sedang login |
| `POST` | `/api/logout` | Protected | Menghapus token yang sedang dipakai |
| `GET` | `/api/peralatan-dapur` | Public | Menampilkan seluruh data |
| `GET` | `/api/peralatan-dapur/{id}` | Public | Menampilkan detail data |
| `POST` | `/api/peralatan-dapur` | Protected | Menambahkan data |
| `PUT` | `/api/peralatan-dapur/{id}` | Protected | Memperbarui seluruh data |
| `PATCH` | `/api/peralatan-dapur/{id}` | Protected | Memperbarui sebagian data |
| `DELETE` | `/api/peralatan-dapur/{id}` | Protected | Menghapus data |

## Autentikasi Sanctum

Endpoint protected memakai token Sanctum. Kirim token pada header:

```http
Authorization: Bearer <token>
```

Token diperoleh dari respons `register` atau `login`. Setelah `logout`, token tersebut dihapus dan tidak dapat dipakai lagi.

Contoh respons login berhasil:

```json
{
  "message": "Login berhasil.",
  "user": {
    "id": 1,
    "name": "Miftahul Hidayat",
    "email": "miftahul@example.com"
  },
  "token": "1|abcdefghijklmnopqrstuvwxyz",
  "token_type": "Bearer"
}
```

## Dokumentasi endpoint

### 1. Register

```http
POST /api/register
Content-Type: application/json
```

```json
{
  "name": "Miftahul Hidayat",
  "email": "miftahul@example.com",
  "password": "password123",
  "password_confirmation": "password123"
}
```

Respons `201 Created`:

```json
{
  "message": "Registrasi berhasil.",
  "user": { "id": 1, "name": "Miftahul Hidayat", "email": "miftahul@example.com" },
  "token": "1|token...",
  "token_type": "Bearer"
}
```

### 2. Login

```http
POST /api/login
Content-Type: application/json
```

```json
{
  "email": "miftahul@example.com",
  "password": "password123"
}
```

Respons `200 OK` dengan struktur yang sama seperti register. Email/password salah menghasilkan `401`:

```json
{ "message": "Email atau password salah." }
```

### 3. Profile

```http
GET /api/profile
Authorization: Bearer <token>
```

Respons `200 OK`:

```json
{
  "user": { "id": 1, "name": "Miftahul Hidayat", "email": "miftahul@example.com" }
}
```

### 4. Logout

```http
POST /api/logout
Authorization: Bearer <token>
```

Respons `200 OK`:

```json
{ "message": "Logout berhasil." }
```

### 5. Index — seluruh data

```http
GET /api/peralatan-dapur
```

Respons `200 OK`:

```json
{
  "data": [
    {
      "id": 1,
      "name": "Wajan Anti Lengket",
      "material": "Teflon",
      "stock": 12,
      "created_at": "2026-12-17T19:27:27.000000Z",
      "updated_at": "2026-12-17T19:27:27.000000Z"
    }
  ]
}
```

### 6. Show — detail data

```http
GET /api/peralatan-dapur/1
```

Respons `200 OK` ber satu objek `data`. ID tidak ditemukan menghasilkan `404 Not Found`.

### 7. Store — tambah data

```http
POST /api/peralatan-dapur
Authorization: Bearer <token>
Content-Type: application/json
```

```json
{
  "name": "Wajan",
  "material": "Teflon",
  "stock": 5
}
```

Respons `201 Created` ber satu objek `data`. Tanpa token menghasilkan `401 Unauthorized`; data tidak valid menghasilkan `422 Unprocessable Entity`.

### 8. Update — perbarui seluruh data

```http
PUT /api/peralatan-dapur/1
Authorization: Bearer <token>
Content-Type: application/json
```

```json
{
  "name": "Panci Besar",
  "material": "Stainless Steel",
  "stock": 10
}
```

Respons `200 OK` ber satu objek `data`.

### 9. Update — perbarui sebagian data

```http
PATCH /api/peralatan-dapur/1
Authorization: Bearer <token>
Content-Type: application/json
```

```json
{ "stock": 20 }
```

Respons `200 OK` ber satu objek `data` dengan nilai terbaru.

### 10. Destroy — hapus data

```http
DELETE /api/peralatan-dapur/1
Authorization: Bearer <token>
```

Respons `204 No Content`. Mengakses ID yang sudah dihapus menghasilkan `404 Not Found`.

## Validasi dan penanganan galat

| Field | Aturan |
| --- | --- |
| `name` | wajib, teks, maksimal 255 karakter, unik per kombinasi `material` |
| `material` | wajib, teks, maksimal 100 karakter |
| `stock` | wajib, bilangan bulat, 0–100000 |

Contoh respons validasi `422` untuk payload kosong dan stok negatif:

```json
{
  "message": "The name field is required. (and 2 more errors)",
  "errors": {
    "name": ["Nama peralatan wajib diisi."],
    "material": ["Material wajib diisi."],
    "stock": ["Stok tidak boleh kurang dari 0."]
  }
}
```

Kombinasi `name` + `material` yang duplikat juga ditolak dengan pesan `Peralatan dengan nama dan material yang sama sudah ada.` dan dijaga oleh constraint unik pada database.

Kode status yang digunakan:

| Kode | Makna |
| --- | --- |
| `200` | Permintaan berhasil |
| `201` | Data berhasil dibuat |
| `204` | Data berhasil dihapus, tanpa body |
| `401` | Token tidak ada, tidak valid, atau sudah dihapus |
| `404` | Data tidak ditemukan |
| `422` | Validasi gagal |

## Data awal

Seeder `PeralatanDapurSeeder` memasukkan 6 record (minimal 5 sesuai instruksi):

| Nama | Material | Stok |
| --- | --- | --- |
| Wajan Anti Lengket | Teflon | 12 |
| Panci Stainless Steel | Stainless Steel | 8 |
| Spatula Kayu | Kayu | 25 |
| Talenan Plastik | Plastik | 30 |
| Pisau Dapur | Baja | 15 |
| Saringan Minyak | Stainless Steel | 10 |

## Pengujian

Jalankan seluruh pengujian:

```bash
php artisan test
```

Khusus API katalog:

```bash
php artisan test --filter=PeralatanDapurApiTest
```

Cakupan pengujian API mengikuti 18 skenario wajib pada tugas:

| No. | Skenario | Expected | Test |
| --- | --- | --- | --- |
| 1 | Registrasi berhasil | 201 | `test_register_returns_201` |
| 2 | Registrasi email duplikat | 422 | `test_register_rejects_duplicate_email` |
| 3 | Login berhasil | 200 | `test_login_returns_200` |
| 4 | Login password salah | 401 | `test_login_with_wrong_password_returns_401` |
| 5 | Menampilkan seluruh data | 200 | `test_index_returns_200` |
| 6 | Menampilkan detail data | 200 | `test_show_returns_200` |
| 7 | Menambah data tanpa token | 401 | `test_store_without_token_returns_401` |
| 8 | Menambah data dengan token | 201 | `test_store_with_token_returns_201` |
| 9 | Menambah data tidak valid | 422 | `test_store_invalid_data_returns_422` |
| 10 | Update seluruh data | 200 | `test_update_with_put_returns_200` |
| 11 | Update sebagian data | 200 | `test_update_with_patch_returns_200` |
| 12 | ID tidak tersedia | 404 | `test_show_missing_returns_404` |
| 13 | Menghapus data dengan token | 204 | `test_destroy_with_token_returns_204` |
| 14 | Mengakses data yang dihapus | 404 | `test_show_deleted_returns_404` |
| 15 | Profile token valid | 200 | `test_profile_with_valid_token_returns_200` |
| 16 | Profile token palsu | 401 | `test_profile_with_fake_token_returns_401` |
| 17 | Logout | 200 | `test_logout_returns_200` |
| 18 | Profile dengan token setelah logout | 401 | `test_profile_after_logout_returns_401` |

Tambahan: `test_store_rejects_duplicate_name_and_material_with_422` memastikan constraint unik komposit dan pesan validasinya.

## Postman

Koleksi Postman untuk seluruh endpoint tersedia di [`postman/peralatan-dapur.postman_collection.json`](postman/peralatan-dapur.postman_collection.json).

Cara pakai:

1. Import koleksi tersebut ke Postman.
2. Set variabel koleksi `base_url` → `http://127.0.0.1:8000/api`.
3. Jalankan folder secara berurutan: **Auth**, **Resource**, lalu **Profile & Logout**. Register/login mengisi variabel `token` secara otomatis.
4. Setiap request memiliki test otomatis untuk status code yang diharapkan. Resource folder memakai `item_id` yang diisi saat request store berhasil.

Variabel yang dipakai koleksi:

| Variabel | Keterangan |
| --- | --- |
| `base_url` | Base URL API |
| `token` | Token aktif hasil register/login |
| `registered_token` | Token hasil registrasi |
| `logout_token` | Token yang dipakai saat logout, dipakai ulang pada skenario terakhir |
| `item_id` | ID data hasil store, dipakai oleh request update/show/delete |

## Repository

https://github.com/miftahidayat40-ui/pemancingan-bima
