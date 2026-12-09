# Bank Sampah REST API

> **Bank Sampah REST API** adalah backend berbasis Laravel 13 dan PHP 8.4+ untuk mengelola nasabah, katalog sampah, setoran, saldo, poin lingkungan, dan penarikan dana. API menyediakan endpoint JSON publik serta endpoint khusus user dan admin dengan autentikasi Bearer Token. Project ini dibuat untuk Tugas Besar Praktikum Pemrograman Berorientasi Objek kelas A.

---

## Penjelasan Project

**Aplikasi apa:** Sistem backend bank sampah untuk mengelola data nasabah beserta alamat dan dompetnya, jenis sampah beserta harga dan kategorinya, serta transaksi setoran dan penarikan.

**Untuk siapa:** Admin/pengelola bank sampah dan aplikasi klien (misalnya aplikasi mobile) yang membutuhkan backend melalui REST API.

**Fitur utama:**

- CRUD nasabah dan katalog jenis sampah.
- Pencatatan setoran, perhitungan nilai setoran dan eco-points, serta riwayat transaksi.
- Penarikan langsung atau pengajuan penarikan yang dapat disetujui/ditolak admin.
- Registrasi dan login user/admin menggunakan Bearer Token.
- Simulasi dua skema perhitungan harga sampah.

**Aturan bisnis yang dijaga:**

1. Berat setoran harus memenuhi batas minimum kategori sampah; berat yang tidak sesuai ditolak.
2. Jenis sampah yang tidak aktif tidak dapat digunakan untuk setoran.
3. Penarikan langsung maupun pengajuan penarikan tidak dapat melebihi saldo nasabah.
4. Pengajuan penarikan berstatus `pending`; saldo baru dikurangi ketika admin menyetujuinya, dan tidak berubah jika pengajuan ditolak.
5. Nilai setoran dihitung dari berat, harga dasar per kilogram, dan pengali kategori; skema subsidi juga dapat menambahkan insentif dan bonus volume.

### Pemenuhan Syarat Teknis

| No | Syarat | Wujud di project |
| -- | ------ | ---------------- |
| 1 | Minimal 8 class dengan tanggung jawab terpisah | `app/Models/`, `app/Http/Controllers/`, `app/Services/`, `app/Repositories/`, dan `app/Storage/`; contoh `Member`, `WasteBankService`, serta `MemberRepository`. |
| 2 | Inheritance dan composition | `Member` mewarisi `Person`; `DepositTransaction` dan `WithdrawalTransaction` mewarisi `BaseTransaction`. `Member` memiliki `Address` dan `Wallet`, sedangkan `DepositTransaction` tersusun dari `WasteDepositDetail`. |
| 3 | Interface dengan minimal 2 implementasi | `WastePricingCalculatorInterface` diimplementasikan oleh `StandardPricingCalculator` dan `SubsidizedEcoPricingCalculator`. |
| 4 | Enum dengan behavior | `WasteCategory` memiliki method harga, label, poin, dan validasi berat; `TransactionStatus` memiliki behavior status dan label. |
| 5 | Minimal 3 custom exception yang membawa data | `InsufficientBalanceException` membawa ID nasabah dan rincian saldo; `InvalidWasteWeightException` membawa kategori dan rincian berat; `WasteItemInactiveException` membawa ID, nama, dan alasan jenis sampah dinonaktifkan. |
| 6 | Repository pattern dan DI lewat constructor | Repository mengimplementasikan kontrak di `app/Contracts/`; binding interface terdapat di `app/Providers/AppServiceProvider.php` dan dependency diberikan melalui constructor service/controller. |
| 7 | Minimal 8 unit test lulus | `tests/Unit/OopUnitTestSuite.php` menyediakan 8 method unit test OOP; suite regresi juga dijalankan melalui `tests/run-tests.php`. Hasil terakhir: 86 assertion lulus. |
| 8 | Class diagram (PlantUML) dan ERD | PlantUML: `docs/uml/class_diagram.puml`; ERD dari gambar yang disediakan: `docs/diagram/erd bank-sampah-api.jpg`. |

---

## Instalasi

### Prasyarat

- **PHP** >= 8.4, dengan ekstensi PDO yang sesuai database pilihan.
- **Composer**
- **MySQL** (misalnya melalui XAMPP atau Laragon) jika menggunakan konfigurasi default pada `.env.example`.
- **Git**
- **Postman** atau Thunder Client untuk mencoba endpoint.

### 1. Clone repository

```bash
git clone https://github.com/ranggasetiono92/tugasbesar_pbo_a_kelompok9_bank-sampah-api.git
cd tugasbesar_pbo_a_kelompok9_bank-sampah-api
```

### 2. Install dependensi

```bash
composer install
```

### 3. Siapkan environment

Di Windows CMD:

```bat
copy .env.example .env
```

Di PowerShell, Git Bash, Mac, atau Linux:

```bash
cp .env.example .env
```

Buat database MySQL bernama `bank_sampah`, lalu sesuaikan konfigurasi berikut di `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=bank_sampah
DB_USERNAME=root
DB_PASSWORD=
```

Contoh tersebut menggunakan akun default XAMPP (`root` tanpa password). Sesuaikan jika akun atau port MySQL Anda berbeda dan pastikan ekstensi `pdo_mysql` aktif. Project juga mendukung SQLite melalui konfigurasi `DB_CONNECTION=sqlite`. Jangan commit file `.env`.

### 4. Buat application key dan siapkan database

```bash
php artisan key:generate
php artisan migrate --seed
```

Untuk konfigurasi MySQL, seeder menyalin data dari `storage/database/bank_sampah.sqlite` jika berisi data dan database MySQL masih kosong; jika tidak, seeder membuat data contoh. Jika konfigurasi `.env` baru saja diubah, jalankan `php artisan config:clear` sebelum migrasi.

Untuk mengosongkan database dan mengisinya kembali dari awal:

```bash
php artisan migrate:fresh --seed
```

### 5. Jalankan server

```bash
php artisan serve
```

Server berjalan di `http://localhost:8000`; endpoint informasi API tersedia di `http://localhost:8000/api`.

### 6. Jalankan pengujian

```bash
composer test
```

Pengujian mencakup **8 method unit test OOP** di `tests/Unit/OopUnitTestSuite.php` dan pengujian regresi yang sudah ada. Method tersebut menguji inheritance, composition, enkapsulasi, exception, behavioral enum, serta polymorphism. Runner menampilkan jumlah method dan hasil assertion; hasil terakhir adalah **86 lulus, 0 gagal**.

### 7. Import collection API

Import [`collection api/Bank-Sampah-API.postman_collection.json`](collection%20api/Bank-Sampah-API.postman_collection.json) ke Postman. Collection menggunakan `http://127.0.0.1:8000/api` sebagai nilai awal `baseUrl`; sesuaikan jika server berjalan di host atau port lain.

---

## Alur Penggunaan

### Endpoint publik kompatibilitas

1. Jalankan server Laravel.
2. Gunakan `GET http://localhost:8000/api/members` untuk melihat nasabah atau `GET http://localhost:8000/api/waste-items` untuk melihat katalog.
3. Catat setoran melalui `POST http://localhost:8000/api/transactions/deposit`, atau lihat transaksi melalui `GET http://localhost:8000/api/transactions`.
4. Endpoint publik kompatibilitas juga menyediakan operasi yang mengubah data dan tidak meminta token. Gunakan hanya untuk demonstrasi lokal/praktikum; jangan mengekspos server tersebut ke internet.

### Endpoint user

1. Pastikan email sudah terdaftar sebagai nasabah.
2. Daftarkan akun melalui `POST http://localhost:8000/api/user/register`, dengan `email`, `password`, dan `password_confirmation`.
3. Login melalui `POST http://localhost:8000/api/user/login`, lalu simpan `access_token` dari respons.
4. Kirim header `Authorization: Bearer <access_token>` untuk endpoint user yang dilindungi. Token berlaku selama 30 hari.
5. Gunakan `/api/user/me` untuk profil, `/api/user/setoran` untuk riwayat atau membuat setoran, dan `/api/user/penarikan` untuk riwayat atau mengajukan penarikan.

### Endpoint admin

1. Pada environment `local`, buat admin pertama melalui `POST http://localhost:8000/api/admin/register`. Endpoint ini hanya dapat digunakan sebelum akun admin pertama dibuat.
2. Login melalui `POST http://localhost:8000/api/admin/login`, lalu simpan `access_token`.
3. Sertakan header `Authorization: Bearer <access_token>` saat mengelola nasabah, jenis sampah, transaksi, dan permintaan penarikan.

---

## Endpoint

Semua request menerima `Accept: application/json`. Respons sukses menggunakan format `success`, `message`, `timestamp`, dan `data`; respons error menggunakan `success`, `message`, `timestamp`, dan `error`. Contoh di kolom hasil menunjukkan bentuk respons; timestamp dan data mengikuti kondisi database saat request dijalankan.

> `/api/members`, `/api/waste-items`, dan `/api/transactions` adalah endpoint publik kompatibilitas. Endpoint `/api/user/*` dan `/api/admin/*` yang tidak ditandai publik memerlukan Bearer Token sesuai jenis akun.

| Method | URL | Deskripsi / body request | Hasil |
| ------ | --- | ------------------------ | ----- |
| GET | `http://localhost:8000/api` | Informasi proyek dan daftar endpoint. | **200** `{"project":"Sistem Bank Sampah RESTful API (Tubes Praktikum PBO A)","version":"1.1.0","status":"ONLINE","endpoints":{...}}` |
| GET, POST | `http://localhost:8000/api/members` | Melihat atau menambah nasabah (publik). Body POST: `name`, `email`, `phone_number`, `street`, `city`, `province`, `postal_code`. | **200/201** `{"success":true,"message":"Daftar nasabah berhasil diambil.","timestamp":"<waktu respons>","data":[...]}` |
| GET, PUT, DELETE | `http://localhost:8000/api/members/{id}` | Melihat, mengubah, atau menghapus nasabah (publik). Body PUT memuat field yang ingin diubah. | **200** Objek nasabah terbaru dalam envelope JSON; DELETE mengembalikan konfirmasi penghapusan. |
| GET, POST | `http://localhost:8000/api/waste-items` | Melihat katalog aktif atau menambah jenis sampah (publik). | **200/201** `{"success":true,"message":"Katalog sampah aktif berhasil diambil.","timestamp":"<waktu respons>","data":[...]}` |
| GET, PUT, DELETE | `http://localhost:8000/api/waste-items/{id}` | Melihat detail, mengubah, atau menghapus jenis sampah (publik). | **200** Data jenis sampah atau konfirmasi penghapusan dalam envelope JSON. |
| GET | `http://localhost:8000/api/waste-items/category/{category}` | Filter katalog; kategori: `plastic`, `paper`, `metal`, `glass`, `organic`, `other` (publik). | **200** Daftar jenis sampah dalam kategori yang diminta. |
| GET | `http://localhost:8000/api/transactions` | Melihat semua transaksi (publik). | **200** `{"success":true,"message":"Seluruh riwayat transaksi berhasil diambil.","timestamp":"<waktu respons>","data":[]}` |
| GET | `http://localhost:8000/api/transactions/member/{id}` | Melihat transaksi berdasarkan nasabah (publik). | **200** Daftar transaksi nasabah dalam envelope JSON. |
| POST | `http://localhost:8000/api/transactions/deposit` | Mencatat setoran (publik). Body: `{"member_id":1,"items":[{"waste_item_id":3,"weight_kg":2.0}]}`. | **201** Data transaksi setoran, rincian sampah, saldo, dan poin dalam envelope JSON. |
| POST | `http://localhost:8000/api/transactions/withdraw` | Memproses penarikan saldo (publik). Body minimal: `{"member_id":1,"amount":10000}`; dapat menyertakan `withdrawal_method`, `bank_name`, `account_number`, dan `notes`. | **201** Data transaksi penarikan dalam envelope JSON. |
| POST | `http://localhost:8000/api/transactions/simulate-pricing` | Membandingkan kalkulasi harga. Body: `{"category":"plastic","weight_kg":2,"base_price":4000}`. | **200** Hasil skema standar dan eco-subsidi dalam envelope JSON. |
| POST | `http://localhost:8000/api/user/register` | Registrasi akun user untuk email nasabah terdaftar (publik). Body: `email`, `password`, `password_confirmation`. | **201** Data akun user tanpa password. |
| POST | `http://localhost:8000/api/user/login` | Login user (publik). Body: `email`, `password`. | **200** `token_type`, `access_token`, `expires_at`, dan data akun. |
| POST | `http://localhost:8000/api/user/logout` | Mencabut token user aktif (Bearer Token). | **200** `{"success":true,"message":"Logout berhasil.",...}` |
| GET | `http://localhost:8000/api/user/me` | Melihat profil user dan data nasabah sendiri (Bearer Token). | **200** Profil akun dan nasabah terkait dalam envelope JSON. |
| GET | `http://localhost:8000/api/user/transactions` | Melihat riwayat transaksi sendiri (Bearer Token). | **200** Daftar transaksi dalam envelope JSON. |
| GET, POST | `http://localhost:8000/api/user/setoran` | Melihat riwayat atau membuat setoran sendiri (Bearer Token). Body POST menggunakan `items` berisi `waste_item_id` dan `weight_kg`. | **200/201** Daftar atau data setoran dalam envelope JSON. |
| GET, POST | `http://localhost:8000/api/user/penarikan` | Melihat riwayat atau mengajukan penarikan (Bearer Token). Body POST memerlukan `amount`. | **200/201** Daftar atau pengajuan penarikan berstatus `pending`. |
| POST | `http://localhost:8000/api/admin/register` | Membuat admin pertama di environment `local` (publik sebelum admin pertama ada). Body: `name`, `email`, `password`, `password_confirmation`. | **201** Data akun admin tanpa password. |
| POST | `http://localhost:8000/api/admin/login` | Login admin (publik). Body: `email`, `password`. | **200** `token_type`, `access_token`, `expires_at`, dan data akun. |
| POST | `http://localhost:8000/api/admin/logout` | Mencabut token admin aktif (Bearer Token). | **200** Konfirmasi logout dalam envelope JSON. |
| GET | `http://localhost:8000/api/admin/me` | Melihat profil admin (Bearer Token). | **200** Profil admin dalam envelope JSON. |
| GET, POST | `http://localhost:8000/api/admin/nasabah` | Melihat atau menambah nasabah (Bearer Token). | **200/201** Daftar atau data nasabah dalam envelope JSON. |
| GET, PUT, DELETE | `http://localhost:8000/api/admin/nasabah/{id}` | Melihat, mengubah, atau menghapus nasabah (Bearer Token). | **200** Data nasabah terbaru atau konfirmasi penghapusan. |
| GET | `http://localhost:8000/api/admin/nasabah/{id}/setoran` | Melihat setoran milik nasabah (Bearer Token). | **200** Daftar setoran dalam envelope JSON. |
| GET | `http://localhost:8000/api/admin/setoran` | Melihat semua setoran (Bearer Token). | **200** Daftar setoran dalam envelope JSON. |
| GET | `http://localhost:8000/api/admin/penarikan` | Melihat permintaan penarikan (Bearer Token). | **200** Daftar pengajuan dalam envelope JSON. |
| PUT | `http://localhost:8000/api/admin/penarikan/{id}/status` | Menyetujui atau menolak penarikan (Bearer Token). Body: `{"status":"disetujui"}` atau `{"status":"ditolak"}`. | **200** Transaksi dengan status terbaru dalam envelope JSON. |
| GET, POST | `http://localhost:8000/api/admin/jenis-sampah` | Melihat atau menambah jenis sampah (Bearer Token). | **200/201** Daftar atau data katalog dalam envelope JSON. |
| PUT, DELETE | `http://localhost:8000/api/admin/jenis-sampah/{id}` | Mengubah atau menghapus jenis sampah (Bearer Token). | **200** Data terbaru atau konfirmasi penghapusan. |
| GET, POST | `http://localhost:8000/api/admin/members` | Alias berbahasa Inggris untuk melihat atau menambah nasabah admin (Bearer Token). | **200/201** Daftar atau data nasabah dalam envelope JSON. |
| GET, PUT, DELETE | `http://localhost:8000/api/admin/members/{id}` | Alias berbahasa Inggris untuk melihat, mengubah, atau menghapus nasabah admin (Bearer Token). | **200** Data nasabah terbaru atau konfirmasi penghapusan. |
| GET, POST | `http://localhost:8000/api/admin/waste-items` | Alias berbahasa Inggris untuk melihat atau menambah katalog admin (Bearer Token). | **200/201** Daftar atau data katalog dalam envelope JSON. |
| GET | `http://localhost:8000/api/admin/waste-items/{id}` | Alias berbahasa Inggris untuk melihat detail katalog (Bearer Token). | **200** Detail jenis sampah dalam envelope JSON. |
| GET | `http://localhost:8000/api/admin/waste-items/category/{category}` | Alias berbahasa Inggris untuk filter kategori katalog (Bearer Token). | **200** Daftar jenis sampah sesuai kategori. |
| PUT, DELETE | `http://localhost:8000/api/admin/waste-items/{id}` | Alias berbahasa Inggris untuk mengubah atau menghapus jenis sampah (Bearer Token). | **200** Data terbaru atau konfirmasi penghapusan. |
| GET | `http://localhost:8000/api/admin/transactions` | Melihat semua transaksi (Bearer Token). | **200** Daftar transaksi dalam envelope JSON. |
| GET | `http://localhost:8000/api/admin/transactions/member/{id}` | Melihat transaksi nasabah tertentu (Bearer Token). | **200** Daftar transaksi dalam envelope JSON. |
| POST | `http://localhost:8000/api/admin/transactions/deposit` | Mencatat setoran atas nama nasabah (Bearer Token). Body sama seperti `/api/transactions/deposit`. | **201** Data transaksi setoran dalam envelope JSON. |
| POST | `http://localhost:8000/api/admin/transactions/withdraw` | Memproses penarikan atas nama nasabah (Bearer Token). Body sama seperti `/api/transactions/withdraw`. | **201** Data transaksi penarikan dalam envelope JSON. |
| POST | `http://localhost:8000/api/admin/transactions/simulate-pricing` | Menjalankan simulasi harga (Bearer Token). | **200** Rincian simulasi harga dalam envelope JSON. |

### Contoh Respons Error

| Kondisi | Method dan URL | Hasil |
| ------- | -------------- | ----- |
| Data nasabah tidak ditemukan | `GET http://localhost:8000/api/members/999999` | **404** `{"success":false,"message":"Nasabah dengan ID 999999 tidak ditemukan.","timestamp":"<waktu respons>","error":null}` |
| Berat setoran di bawah minimum kategori | `POST http://localhost:8000/api/transactions/deposit` | **422** `{"success":false,"message":"Berat sampah tidak memenuhi batas minimum penimbangan. (Kategori: Sampah Organik / Kompos, Berat Timbangan: 0.50 kg, Batas Minimum: 2.00 kg)","timestamp":"<waktu respons>","error":{"error_type":"INVALID_WASTE_WEIGHT","category_code":"organic","category_name":"Sampah Organik / Kompos","actual_weight_kg":0.5,"minimum_weight_kg":2,"suggestion":"Kumpulkan sampah kategori Sampah Organik / Kompos hingga mencapai minimal 2.00 kg sebelum disetorkan."}}` |
| Saldo tidak cukup untuk penarikan | `POST http://localhost:8000/api/transactions/withdraw` | **422** `{"success":false,"message":"Saldo nasabah tidak mencukupi untuk penarikan. (ID Nasabah: 1, Saldo Saat Ini: Rp 5000.00, Permintaan Penarikan: Rp 20000.00, Kekurangan: Rp 15000.00)","timestamp":"<waktu respons>","error":{"error_type":"INSUFFICIENT_BALANCE","member_id":1,"current_balance":5000,"requested_amount":20000,"deficit_amount":15000,"suggestion":"Pastikan saldo nasabah mencukupi sebelum melakukan penarikan."}}` |
| Jenis sampah nonaktif | `POST http://localhost:8000/api/transactions/deposit` | **400** `{"success":false,"message":"Jenis sampah saat ini sedang tidak dapat disetorkan. (ID Sampah: 8, Nama: 'Minyak Jelantah', Alasan: Gudang penampungan sedang penuh.)","timestamp":"<waktu respons>","error":{"error_type":"WASTE_ITEM_INACTIVE","waste_item_id":8,"item_name":"Minyak Jelantah","reason":"Gudang penampungan sedang penuh.","suggestion":"Silakan pilih jenis sampah lain yang masih aktif dalam katalog."}}` |

---

## ERD

![ERD Bank Sampah](<docs/diagram/erd bank-sampah-api.jpg>)

---

## Class Diagram

![Class Diagram Bank Sampah](docs/diagram/class-diagram.png)

Class diagram dirancang mengikuti struktur kelas dan relasi pada ERD yang disediakan. Sumber PlantUML: `docs/uml/class_diagram.puml`.

---

## Tim Pengembang

| Nama | NPM | Kontribusi |
| ---- | --- | ---------- |
| Rangga Prataya Setiono Putro | 4525210131 | Merancang domain OOP; mengembangkan model `Person`, `Member`, transaksi, komposisi `Wallet` dan `Address`, behavioral enum, serta kalkulator harga. |
| El-Jordan Fathi Arrizky | 4525210115 | Mengembangkan custom exception, repository pattern dan dependency injection, penyimpanan/seeder database, endpoint API, pengujian, serta dokumentasi PlantUML. |
