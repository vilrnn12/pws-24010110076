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
- PHP
- MySQL
- Postman

## Menjalankan Aplikasi

```sh
composer install
copy .env.example .env
php artisan key:generate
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

## Keterangan Penggunaan AI

Sebagian implementasi dan perbaikan API serta seeder dibuat dengan bantuan Copilot.
Copilot juga membantu meninjau instruksi dan hasil pengujian. Saya menjalankan
pengujian endpoint melalui Postman dan bertanggung jawab atas hasil akhir tugas.

Repository: https://github.com/vilrnn12/pws-24010110076
