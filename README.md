# Bank Sampah REST API

## Penjelasan Project

Bank Sampah REST API adalah backend untuk membantu pengelolaan nasabah bank sampah, alamat, saldo dan poin, katalog sampah, setoran, serta penarikan saldo. API dibuat menggunakan PHP 8.4+ dan Laravel 13, dengan data disimpan di SQLite.

API menyediakan endpoint publik bergaya versi GitHub, yaitu `/api/members`, `/api/waste-items`, dan `/api/transactions`. Endpoint khusus user dan admin tersedia terpisah dan menggunakan autentikasi Bearer Token.

> **Catatan keamanan:** endpoint publik kompatibilitas GitHub tidak memerlukan token, termasuk operasi yang mengubah data. Gunakan hanya untuk demonstrasi lokal/praktikum; jangan mengekspos server tersebut ke internet.

## Instalasi

Persyaratan: PHP 8.4+, Composer, dan ekstensi PHP `pdo_sqlite`. SQLite menyimpan data dalam file lokal, jadi MySQL/MariaDB atau XAMPP tidak diperlukan.

1. Clone repository dan masuk ke folder aplikasi:

   ```powershell
   git clone https://github.com/ranggasetiono92/4525210131_Rangga-Prataya-Setiono-Putro_Prak-PBO-A.git
   Set-Location 4525210131_Rangga-Prataya-Setiono-Putro_Prak-PBO-A\bank-sampah-api\bank-sampah-api
   ```

2. Pasang dependency, siapkan file environment, dan buat application key:

   ```powershell
   composer install
   Copy-Item .env.example .env
   php artisan key:generate
   ```

3. Pastikan konfigurasi database di `.env` menggunakan SQLite:

   ```dotenv
   DB_CONNECTION=sqlite
   DB_DATABASE=
   ```

   Jika `DB_DATABASE` kosong, aplikasi menggunakan file `storage/database/bank_sampah.sqlite`. Jangan commit `.env`.

4. Buat tabel, isi data awal, lalu jalankan server:

   ```powershell
   php artisan migrate --seed
   php artisan serve
   ```

   Server berjalan di `http://localhost:8000`. Endpoint informasi API ada di `http://localhost:8000/api`.

   Seeder SQLite membuat data contoh jika tabel jenis sampah masih kosong; jika data sudah ada, seeder tidak menambahkannya lagi.

5. Jalankan pengujian:

   ```powershell
   composer test
   ```

## Alur Penggunaan

### Endpoint publik kompatibilitas GitHub

1. Jalankan server Laravel.
2. Buka `http://localhost:8000/api/members` untuk melihat nasabah, atau `http://localhost:8000/api/waste-items` untuk melihat katalog sampah.
3. Gunakan endpoint `/api/transactions` untuk melihat riwayat transaksi.
4. Endpoint publik tersebut juga memiliki operasi tulis. Gunakan Postman atau Thunder Client untuk mengirim request `POST`, `PUT`, atau `DELETE`. Operasi ini tidak meminta token.

### Endpoint user

1. Pastikan email sudah terdaftar sebagai nasabah. Untuk melihat data contoh, gunakan `GET http://localhost:8000/api/members`.
2. Daftarkan akun dengan `POST http://localhost:8000/api/user/register`, kirim `email`, `password`, dan `password_confirmation`.
3. Login menggunakan `POST http://localhost:8000/api/user/login`. Simpan nilai `access_token` dari respons.
4. Untuk endpoint user yang dilindungi, kirim header `Authorization: Bearer <access_token>`. Token berlaku selama 30 hari.
5. Gunakan `GET http://localhost:8000/api/user/me` untuk profil, `/api/user/setoran` untuk riwayat atau membuat setoran, dan `/api/user/penarikan` untuk riwayat atau mengajukan penarikan.

### Endpoint admin

1. Pastikan `APP_ENV=local`. Buat admin pertama melalui `POST http://localhost:8000/api/admin/register` dengan body JSON berisi `name`, `email`, `password`, dan `password_confirmation`. Endpoint ini hanya dapat digunakan sebelum admin pertama dibuat dan hanya tersedia di environment `local`.

2. Login melalui `POST http://localhost:8000/api/admin/login`.
3. Login menghasilkan `access_token`. Kirim header `Authorization: Bearer <access_token>` pada endpoint admin untuk mengelola nasabah, katalog sampah, transaksi, dan permintaan penarikan.

## Endpoint

Semua URL di bawah menggunakan host lokal `http://localhost:8000`. Endpoint `/api/members`, `/api/waste-items`, dan `/api/transactions` adalah endpoint publik kompatibilitas versi GitHub. Endpoint `/api/user/*` dan `/api/admin/*` yang tidak ditandai publik memerlukan Bearer Token sesuai jenis akun.

| Method | URL | Deskripsi | Hasil (contoh response JSON) |
|---|---|---|---|
| GET | `http://localhost:8000/api` | Informasi proyek dan endpoint | JSON berisi `project`, `version`, `status`, dan daftar endpoint. |
| GET, POST | `http://localhost:8000/api/members` | Melihat atau mendaftarkan nasabah (publik) | GET: `{"success":true,"message":"Daftar nasabah berhasil diambil.","data":[{"id":1,"name":"Budi Santoso","email":"budi.santoso@warga.id"}]}` |
| GET, PUT, DELETE | `http://localhost:8000/api/members/{id}` | Melihat, mengubah, atau menghapus nasabah (publik) | GET: objek nasabah dalam envelope `success`, `message`, `timestamp`, `data`. |
| GET, POST | `http://localhost:8000/api/waste-items` | Melihat katalog aktif atau menambah jenis sampah (publik) | GET: `{"success":true,"message":"Katalog sampah aktif berhasil diambil.","data":[{"id":7,"name":"Botol Kaca Kecap / Sirup","unit":"kg","base_price_per_kg":1200,"is_active":true}]}` |
| GET | `http://localhost:8000/api/waste-items/{id}` | Melihat detail jenis sampah (publik) | Objek jenis sampah dalam envelope JSON. |
| GET | `http://localhost:8000/api/waste-items/category/{category}` | Filter katalog berdasarkan kategori `plastic`, `paper`, `metal`, `glass`, `organic`, atau `other` (publik) | Array jenis sampah sesuai kategori dalam envelope JSON. |
| PUT, DELETE | `http://localhost:8000/api/waste-items/{id}` | Mengubah atau menghapus jenis sampah (publik) | JSON berisi data terbaru atau `deleted_id`. |
| GET | `http://localhost:8000/api/transactions` | Melihat semua transaksi (publik) | `{"success":true,"message":"Seluruh riwayat transaksi berhasil diambil.","data":[]}` |
| GET | `http://localhost:8000/api/transactions/member/{id}` | Melihat transaksi berdasarkan nasabah (publik) | Array transaksi milik nasabah dalam envelope JSON. |
| POST | `http://localhost:8000/api/transactions/deposit` | Mencatat setoran (publik) | JSON berisi data transaksi setoran yang berhasil dibuat. |
| POST | `http://localhost:8000/api/transactions/withdraw` | Memproses penarikan saldo (publik) | JSON berisi data transaksi penarikan yang berhasil dibuat. |
| POST | `http://localhost:8000/api/transactions/simulate-pricing` | Membandingkan kalkulasi harga (publik) | JSON berisi hasil simulasi kalkulasi harga. |
| POST | `http://localhost:8000/api/user/register` | Membuat akun user untuk email nasabah terdaftar (publik) | JSON berisi `id`, `name`, `email`, dan `account_type`. |
| POST | `http://localhost:8000/api/user/login` | Login user | JSON berisi `token_type`, `access_token`, `expires_at`, dan data akun. |
| POST | `http://localhost:8000/api/user/logout` | Mencabut token user aktif (Bearer Token) | `{"success":true,"message":"Logout berhasil."}` |
| GET | `http://localhost:8000/api/user/me` | Melihat profil dan data nasabah sendiri (Bearer Token) | JSON profil user dan nasabah yang terhubung. |
| GET | `http://localhost:8000/api/user/transactions` | Melihat riwayat transaksi sendiri (Bearer Token) | Array transaksi user dalam envelope JSON. |
| GET, POST | `http://localhost:8000/api/user/setoran` | Melihat riwayat atau membuat setoran sendiri (Bearer Token) | GET: array setoran; POST: data transaksi setoran baru. |
| GET, POST | `http://localhost:8000/api/user/penarikan` | Melihat riwayat atau mengajukan penarikan (Bearer Token) | GET: array pengajuan; POST: data pengajuan berstatus `pending`. |
| POST | `http://localhost:8000/api/admin/register` | Membuat admin pertama di environment `local` sebelum ada akun admin | JSON berisi `id`, `name`, `email`, dan `account_type`. |
| POST | `http://localhost:8000/api/admin/login` | Login admin (publik) | JSON berisi `token_type`, `access_token`, `expires_at`, dan data akun. |
| POST | `http://localhost:8000/api/admin/logout` | Mencabut token admin aktif (Bearer Token) | `{"success":true,"message":"Logout berhasil."}` |
| GET | `http://localhost:8000/api/admin/me` | Melihat profil admin (Bearer Token) | JSON profil admin dalam envelope JSON. |
| GET, POST | `http://localhost:8000/api/admin/nasabah` | Melihat atau mendaftarkan nasabah (Bearer Token) | GET: daftar nasabah; POST: data nasabah baru. |
| GET, PUT, DELETE | `http://localhost:8000/api/admin/nasabah/{id}` | Melihat, mengubah, atau menghapus nasabah (Bearer Token) | JSON objek nasabah terbaru atau `deleted_id`. |
| GET | `http://localhost:8000/api/admin/nasabah/{id}/setoran` | Melihat setoran nasabah (Bearer Token) | Array transaksi setoran. |
| GET | `http://localhost:8000/api/admin/setoran` | Melihat seluruh setoran (Bearer Token) | Array transaksi setoran. |
| GET | `http://localhost:8000/api/admin/penarikan` | Melihat permintaan penarikan (Bearer Token) | Array pengajuan penarikan. |
| PUT | `http://localhost:8000/api/admin/penarikan/{id}/status` | Menyetujui atau menolak penarikan (Bearer Token) | JSON berisi transaksi dengan status yang diperbarui. |
| GET, POST | `http://localhost:8000/api/admin/jenis-sampah` | Melihat atau menambah jenis sampah (Bearer Token) | GET: array katalog; POST: data jenis sampah baru. |
| PUT, DELETE | `http://localhost:8000/api/admin/jenis-sampah/{id}` | Mengubah atau menghapus jenis sampah (Bearer Token) | JSON data terbaru atau `deleted_id`. |
| GET, POST | `http://localhost:8000/api/admin/members` | Alias untuk melihat atau menambah nasabah (Bearer Token) | GET: daftar nasabah; POST: data nasabah baru. |
| GET, PUT, DELETE | `http://localhost:8000/api/admin/members/{id}` | Alias untuk melihat, mengubah, atau menghapus nasabah (Bearer Token) | JSON objek nasabah terbaru atau `deleted_id`. |
| GET, POST | `http://localhost:8000/api/admin/waste-items` | Melihat atau menambah jenis sampah (Bearer Token) | GET: array katalog; POST: data jenis sampah baru. |
| GET | `http://localhost:8000/api/admin/waste-items/{id}` | Melihat detail jenis sampah (Bearer Token) | Objek jenis sampah dalam envelope JSON. |
| GET | `http://localhost:8000/api/admin/waste-items/category/{category}` | Filter jenis sampah berdasarkan kategori (Bearer Token) | Array jenis sampah sesuai kategori. |
| PUT, DELETE | `http://localhost:8000/api/admin/waste-items/{id}` | Mengubah atau menghapus jenis sampah (Bearer Token) | JSON data terbaru atau `deleted_id`. |
| GET | `http://localhost:8000/api/admin/transactions` | Melihat semua transaksi (Bearer Token) | Array transaksi dalam envelope JSON. |
| GET | `http://localhost:8000/api/admin/transactions/member/{id}` | Melihat transaksi nasabah tertentu (Bearer Token) | Array transaksi nasabah dalam envelope JSON. |
| POST | `http://localhost:8000/api/admin/transactions/deposit` | Mencatat setoran atas nama nasabah (Bearer Token) | JSON berisi data transaksi setoran baru. |
| POST | `http://localhost:8000/api/admin/transactions/withdraw` | Memproses penarikan saldo (Bearer Token) | JSON berisi data transaksi penarikan baru. |
| POST | `http://localhost:8000/api/admin/transactions/simulate-pricing` | Menjalankan simulasi kalkulasi harga (Bearer Token) | JSON berisi hasil simulasi harga. |

Respons endpoint API menggunakan format JSON dengan `success`, `message`, `timestamp`, dan `data` atau `error`. Contoh di atas menunjukkan bentuk respons; nilai data dapat berbeda sesuai isi database.

## ERD

[![ERD Bank Sampah](<erd bank-sampah-api.jpg>)](<erd bank-sampah-api.jpg>)

Sumber diagram: [docs/diagram/erd.svg](docs/diagram/erd.svg).

## Class Diagram

[![Class Diagram Bank Sampah](<class diagram bank-sampah-api.jpg>)](<class diagram bank-sampah-api.jpg>)

Sumber diagram PlantUML lengkap: [docs/uml/class_diagram.puml](docs/uml/class_diagram.puml).

## Tim Pengembang

| Nama | NPM | Kontribusi |
|---|---|---|
| Rangga Prataya Setiono Putro | 4525210131 | Merancang domain OOP; mengembangkan model `Person`, `Member`, transaksi, komposisi `Wallet` dan `Address`, behavioral enum, serta kalkulator harga. |
| El-Jordan Fathi Arrizky | 4525210115 | Mengembangkan custom exception, repository pattern dan dependency injection, penyimpanan/seeder database, endpoint API, pengujian, serta dokumentasi PlantUML. |
