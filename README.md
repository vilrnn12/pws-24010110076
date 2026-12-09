# Tugas Pemrograman Web Service
## REST API Wilayah: City dan District

### Identitas Mahasiswa
- **Nama:** Villari Naufal Nety
- **NIM:** 24010110076
- **Program Studi:** S1 Ilmu Komputer
- **Universitas:** Universitas Bumigora Mataram

### Perhitungan Nomor Provinsi
Rumus:
Nomor Provinsi = (dua digit terakhir NIM mod 38) + 1

Perhitungan:
- Dua digit terakhir NIM = 76
- 76 mod 38 = 0
- 0 + 1 = 1
- Nomor provinsi = 1
- Provinsi = Aceh
- Kode provinsi Kemendagri = 11

### Teknologi
- Laravel 13
- PHP
- MySQL
- Postman

### Tugas 1 - REST API City

| Method | Endpoint | Keterangan |
|---|---|---|
| GET | /api/cities | Menampilkan daftar kota |
| GET | /api/provinces/{province}/cities | Menampilkan kota berdasarkan provinsi |
| GET | /api/cities/{city} | Detail kota beserta provinsi |
| POST | /api/cities | Menambahkan kota |
| PUT/PATCH | /api/cities/{city} | Memperbarui data kota |
| DELETE | /api/cities/{city} | Menghapus kota (soft delete) |

### Tugas 2 - REST API District

| Method | Endpoint | Keterangan |
|---|---|---|
| GET | /api/districts | Menampilkan daftar kecamatan |
| GET | /api/cities/{city}/districts | Menampilkan kecamatan berdasarkan kota |
| GET | /api/districts/{district} | Detail kecamatan beserta kota |
| POST | /api/districts | Menambahkan kecamatan |
| PUT/PATCH | /api/districts/{district} | Memperbarui data kecamatan |
| DELETE | /api/districts/{district} | Menghapus kecamatan (soft delete) |

### Repository
https://github.com/vilrnn12/pws-24010110076
