# REST API Wilayah: City dan District

## Identitas Mahasiswa
- **Nama:** Villari Naufal Nety
- **NIM:** 24010110076
- **Program Studi:** S1 Ilmu Komputer
- **Universitas:** Universitas Bumigora Mataram

## Provinsi untuk Seeder

Nomor provinsi dihitung dengan rumus `(dua digit terakhir NIM mod 38) + 1`.
Untuk NIM 24010110076, hasilnya adalah provinsi nomor 1, yaitu Aceh dengan kode
Kemendagri `11`. `ProvinceSeeder` menggunakan kode singkat `ACEH` dan menempatkan
Aceh pertama agar ID-nya `1` pada database baru. `CitySeeder` menambahkan seluruh
kota/kabupaten Aceh dengan kode Kemendagri, sedangkan `DistrictSeeder` menambahkan
dua kecamatan berkode Kemendagri untuk setiap kota. Data kode dan nama wilayah
mengacu pada [wilayah.id](https://wilayah.id/api/regencies/11.json) (data diperbarui
4 Juli 2025).

## Teknologi
- Laravel 13
- PHP 8.4.1+ dengan ekstensi `openssl`; Sodium_Compat menyediakan fallback bila ekstensi `sodium` native tidak tersedia
- MySQL
- Postman

## Menjalankan Aplikasi

```sh
composer install
copy .env.example .env
php artisan key:generate
php artisan jwt:secret
php artisan migrate --seed
php artisan serve
```

API berjalan pada `http://127.0.0.1:8000/api`. Seluruh daftar menggunakan
pagination 10 data per halaman dan diurutkan berdasarkan `code`.

## Endpoint City

| Method | Endpoint | Keterangan |
|---|---|---|
| GET | `/api/cities` | Daftar kota, pagination, urutan kode, dan data provinsi |
| GET | `/api/provinces/{province}/cities` | Kota dalam satu provinsi |
| GET | `/api/cities/{city}` | Detail kota beserta provinsi |
| POST | `/api/cities` | Membuat kota (201); wajib mengirim `province_id`, `code`, `name` |
| PUT | `/api/cities/{city}` | Mengganti data; semua field wajib |
| PATCH | `/api/cities/{city}` | Mengubah sebagian field |
| DELETE | `/api/cities/{city}` | Soft delete (204); 409 jika masih memiliki kecamatan |

Contoh body POST/PUT:

```json
{
  "province_id": 1,
  "code": "1199",
  "name": "Kota Uji"
}
```

## Endpoint District

| Method | Endpoint | Keterangan |
|---|---|---|
| GET | `/api/districts` | Daftar kecamatan, pagination, urutan kode, dan data kota |
| GET | `/api/cities/{city}/districts` | Kecamatan dalam satu kota |
| GET | `/api/districts/{district}` | Detail kecamatan beserta kota dan provinsi |
| POST | `/api/districts` | Membuat kecamatan (201); wajib mengirim `city_id`, `code`, `name` |
| PUT | `/api/districts/{district}` | Mengganti data; semua field wajib |
| PATCH | `/api/districts/{district}` | Mengubah sebagian field |
| DELETE | `/api/districts/{district}` | Soft delete (204) |

Contoh body POST/PUT:

```json
{
  "city_id": 1,
  "code": "119901",
  "name": "Kecamatan Uji"
}
```

Kirim body sebagai raw JSON dengan header `Accept: application/json` dan
`Content-Type: application/json`. Validasi mengembalikan 422, data yang tidak
ditemukan mengembalikan 404, dan penghapusan parent yang masih memiliki child
mengembalikan 409. Penghapusan sukses menggunakan soft delete dan status 204.

## Pengujian

```sh
php artisan test
```

Untuk memuat ulang seluruh tabel dan data contoh di lingkungan lokal:

```sh
php artisan migrate:fresh --seed
```

## Tugas 3: JWT dan Hak Akses

Login melalui `POST /api/auth/login` menggunakan JSON `email` dan `password`, lalu
kirim token sebagai `Authorization: Bearer <access_token>`. Semua endpoint City
dan District, termasuk route berjenjang, memerlukan token JWT.

### Akun Uji

| Email | Password | Role |
|---|---|---|
| `admin@example.com` | `admin123` | admin |
| `operator@example.com` | `operator123` | operator |
| `user@example.com` | `user123` | user |

### Hak Akses

| Endpoint | Tanpa token | user | operator | admin |
|---|---:|---:|---:|---:|
| GET semua endpoint Province, City, dan District | 401 | 200 | 200 | 200 |
| POST, PUT, PATCH, DELETE Province | 401 | 403 | 403 | Diizinkan |
| POST, PUT, PATCH, DELETE City dan District | 401 | 403 | Diizinkan | Diizinkan |
| POST restore City dan District | 401 | 403 | 403 | Diizinkan |

Respons token tidak ada atau tidak valid adalah `401 Unauthenticated.`. Pengguna
yang tidak memiliki hak tulis menerima `403 This action is unauthorized.`.

### Contoh Restore dari API Lokal

Admin memulihkan City `25` setelah dihapus. Respons aktual:

```json
{
  "data": {
    "id": 25,
    "province_id": 1,
    "code": "98.7119",
    "name": "Kota Restore Uji",
    "created_at": "2026-12-23T14:34:07.000000Z",
    "updated_at": "2026-12-23T14:34:07.000000Z",
    "province": {
      "id": 1,
      "code": "ACEH",
      "name": "Aceh",
      "created_at": "2026-12-11T07:00:02.000000Z",
      "updated_at": "2026-12-11T07:00:02.000000Z"
    }
  }
}
```

Jika Province induk telah dihapus, restore City `26` ditolak. Respons aktual:

```json
{
  "message": "Province is deleted."
}
```

Restore District ditolak dengan `409 City is deleted.` apabila City induknya
terhapus. ID yang tidak ditemukan atau datanya masih aktif menghasilkan
`404 Data not found.`.

## Tugas 4: Audit Log dan Dokumentasi API

Perubahan pada Province, City, dan District dicatat sebagai JSON di
`storage/logs/audit-YYYY-MM-DD.log`. Event `created`, `updated`, `deleted`, dan
`restored` mencatat `user_id`, ID record, serta pasangan nilai `old`/`new`.
Perubahan hanya mencantumkan kolom yang berubah; kolom ID dan timestamp
dikecualikan. Seeder wilayah menonaktifkan event model agar pemuatan data tidak
menghasilkan audit log.

Setiap request API mendapat `X-Request-Id` (nilai dari request dipertahankan,
atau UUID dibuat bila tidak dikirim). ID tersebut juga masuk dalam `extra` pada
audit log dan request log. Ringkasan request API dicatat sebagai JSON di
`storage/logs/api-YYYY-MM-DD.log`. Retensi audit log adalah 90 hari dan request
log 30 hari.

Dokumentasi interaktif Scramble tersedia di `GET /docs/api`, sedangkan spesifikasi
OpenAPI yang diekspor berada di `api.json` dan dapat diunduh melalui
`GET /docs/api.json`. Login ditandai sebagai endpoint publik; endpoint yang
memerlukan autentikasi didokumentasikan menggunakan Bearer JWT.

Contoh baris audit `city.updated` yang dihasilkan oleh pengujian (channel
`testing` digunakan agar log uji terpisah dari log aplikasi):

```json
{"message":"city.updated","context":{"user_id":1,"id":1,"changes":{"name":{"old":"Old City","new":"New City"}}},"level":200,"level_name":"INFO","channel":"testing","datetime":"2026-12-28T13:00:17.323350+00:00","extra":{"request_id":"cb8f5fc1-1eb1-4a8a-8f17-f9bf7d208b9b"}}
```

Validasi terakhir: `php artisan test` lulus dengan 44 test dan 312 assertion,
termasuk 17 test tambahan untuk audit, request ID, autentikasi, restore, dan
penekanan event saat seeding.

Screenshot hasil pengujian:

![Output php artisan test](screenshots/tugas4-php-artisan-test.png)

## Keterangan Penggunaan AI

Sebagian implementasi dan perbaikan API serta seeder dibuat dengan bantuan Copilot.
Copilot juga membantu meninjau instruksi dan hasil pengujian. Saya menjalankan
pengujian endpoint melalui Postman dan bertanggung jawab atas hasil akhir tugas.

Repository: https://github.com/vilrnn12/pws-24010110076
