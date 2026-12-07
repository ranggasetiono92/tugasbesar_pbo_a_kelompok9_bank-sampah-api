# Dokumentasi API Bank Sampah

Dokumen ini menjelaskan endpoint yang terdaftar pada proyek, kebutuhan autentikasi, format request, dan cara menjalankannya melalui Postman. Seluruh endpoint memakai JSON.

## Berkas Postman

Impor [Bank-Sampah-API.postman_collection.json](./Bank-Sampah-API.postman_collection.json) ke Postman. Collection sudah dikelompokkan berdasarkan fungsi dan menggunakan collection variables, bukan Postman Environment. Collection menjalankan pemeriksaan format response JSON. Script request juga menyimpan token login dan ID data yang dibuat agar dapat dipakai pada request berikutnya.

## Persiapan

1. Pastikan aplikasi dan database sudah siap. Untuk petunjuk instalasi lengkap, lihat [README.md](../README.md).
2. Jalankan migrasi dan seeder dengan `php artisan migrate --seed`.
3. Jalankan server dengan `php artisan serve`.
4. Gunakan base URL `http://127.0.0.1:8000/api`. Bila host atau port berbeda, ubah collection variable `baseUrl` di Postman.
5. Untuk autentikasi user, daftarkan akun memakai email nasabah yang sudah ada. Seeder awal menyediakan `budi.santoso@warga.id`, `siti.aminah@warga.id`, dan `hendro.prasetyo@warga.id`.
6. Untuk autentikasi admin, gunakan `POST /api/admin/register` untuk membuat admin pertama. Endpoint pendaftaran hanya tersedia saat `APP_ENV=local` dan hanya sebelum ada admin. Jika admin sudah ada, gunakan akun yang tersedia untuk login.

## Autentikasi dan akses

Endpoint yang memerlukan autentikasi menerima header berikut:

```http
Authorization: Bearer <access_token>
```

Token user hanya berlaku untuk endpoint user. Token admin hanya berlaku untuk endpoint admin. Token berlaku selama 30 hari. Pendaftaran user, pendaftaran admin pertama, dan endpoint login dibatasi hingga 10 request per menit.

Endpoint admin tetap memerlukan autentikasi sesuai middleware aplikasi. Di Postman, jalankan `Login admin` terlebih dahulu. Script collection menyimpan token dari response login dan menambahkannya otomatis pada request admin berikutnya. Token tidak perlu disalin manual dan tidak memakai Postman Environment. Menghapus Bearer Token dari request admin akan membuat API menolak request dengan status 401.

### Catatan keamanan penting

Endpoint kompatibilitas di `/api/members`, `/api/waste-items`, dan `/api/transactions` tidak memerlukan token. Rute tersebut mencakup operasi yang membuat, mengubah, menghapus data, dan memproses transaksi. Gunakan hanya untuk pengujian lokal atau demonstrasi. Jangan mengekspos endpoint tersebut ke internet sebelum aksesnya diamankan.

## Format response

Response sukses umumnya memakai bentuk berikut:

```json
{
  "success": true,
  "message": "Pesan hasil operasi",
  "timestamp": "2026-12-07T06:00:00+00:00",
  "data": {}
}
```

Response gagal umumnya memakai `success: false`, `message`, `timestamp`, dan `error`. Sebagian error endpoint tidak menyertakan properti `error`.

Status yang umum dijumpai:

| Status | Makna |
|---|---|
| 200 | Request berhasil |
| 201 | Data berhasil dibuat |
| 400 | Request ditolak oleh logika aplikasi |
| 401 | Token tidak ada, tidak valid, atau kedaluwarsa |
| 403 | Jenis akun tidak memiliki akses ke endpoint |
| 404 | Data atau endpoint tidak ditemukan |
| 409 | Konflik status atau data |
| 422 | Input tidak valid atau syarat transaksi tidak terpenuhi |

### Bentuk data response

- Data nasabah berisi `id`, `member_number`, `name`, `email`, `phone_number`, `status`, `joined_date`, `address`, dan `wallet`. Beberapa properti memiliki alias berbahasa Indonesia seperti `nama`, `no_hp`, `alamat`, dan `tgl_daftar`. Wallet memuat `balance`, `formatted_balance`, dan `eco_points`.
- Data jenis sampah berisi `id`, `name`, `unit`, `category_code`, `category_label`, `base_price_per_kg`, `formatted_price`, `is_active`, dan `description`. Properti `nama`, `satuan`, dan `harga_per_kg` juga tersedia sebagai alias.
- Data transaksi umum berisi `id`, `transaction_code`, `type`, `member_id`, `amount`, `formatted_amount`, `status`, `status_label`, dan `created_at`. Beberapa properti juga tersedia dengan alias bahasa Indonesia.
- Data setoran menambahkan `total_weight_kg`, `total_eco_points`, `total_nilai`, dan `details`. Data penarikan menambahkan `withdrawal_method`, `bank_name`, `account_number`, dan `notes`.
- Data login memiliki `token_type`, `access_token`, `expires_at`, dan `account`. Token perlu dikirim sebagai Bearer Token pada endpoint terlindungi.

## Referensi endpoint

Parameter `{id}` adalah ID data pada database. Kategori sampah yang didukung adalah `plastic`, `paper`, `metal`, `glass`, `organic`, dan `other`.

### Informasi API

| Method | Path | Akses | Fungsi |
|---|---|---|---|
| GET | `/api` | Publik | Informasi proyek dan daftar endpoint |

### Endpoint kompatibilitas publik

Semua endpoint dalam tabel ini tidak memakai autentikasi. Operasi tulisnya berisiko bila server dapat diakses pihak lain.

#### Nasabah

| Method | Path | Fungsi |
|---|---|---|
| GET | `/api/members` | Melihat seluruh nasabah |
| POST | `/api/members` | Membuat nasabah |
| GET | `/api/members/{id}` | Melihat detail nasabah |
| PUT | `/api/members/{id}` | Memperbarui nasabah |
| DELETE | `/api/members/{id}` | Menghapus nasabah |

#### Katalog sampah

| Method | Path | Fungsi |
|---|---|---|
| GET | `/api/waste-items` | Melihat jenis sampah aktif |
| POST | `/api/waste-items` | Membuat jenis sampah |
| GET | `/api/waste-items/{id}` | Melihat detail jenis sampah |
| GET | `/api/waste-items/category/{category}` | Memfilter jenis sampah berdasarkan kategori |
| PUT | `/api/waste-items/{id}` | Memperbarui jenis sampah |
| DELETE | `/api/waste-items/{id}` | Menghapus jenis sampah |

#### Transaksi

| Method | Path | Fungsi |
|---|---|---|
| GET | `/api/transactions` | Melihat seluruh transaksi |
| GET | `/api/transactions/member/{memberId}` | Melihat transaksi berdasarkan nasabah |
| POST | `/api/transactions/deposit` | Memproses setoran atas nama nasabah |
| POST | `/api/transactions/withdraw` | Memproses penarikan langsung |
| POST | `/api/transactions/simulate-pricing` | Membandingkan dua skema harga |

### Autentikasi user

| Method | Path | Akses | Fungsi |
|---|---|---|---|
| POST | `/api/user/register` | Publik | Membuat akun untuk email nasabah yang sudah terdaftar |
| POST | `/api/user/login` | Publik | Login user dan memperoleh token |
| POST | `/api/user/logout` | User | Mencabut token aktif |

### Endpoint user

Semua endpoint berikut memerlukan token user.

| Method | Path | Fungsi |
|---|---|---|
| GET | `/api/user/me` | Melihat profil user dan data nasabah terkait |
| GET | `/api/user/transactions` | Melihat seluruh transaksi milik user |
| GET | `/api/user/setoran` | Melihat riwayat setoran |
| POST | `/api/user/setoran` | Membuat setoran milik user |
| GET | `/api/user/penarikan` | Melihat riwayat penarikan |
| POST | `/api/user/penarikan` | Mengajukan penarikan dengan status awal `pending` |

### Autentikasi admin

| Method | Path | Akses | Fungsi |
|---|---|---|---|
| POST | `/api/admin/register` | Publik lokal, admin pertama saja | Membuat akun admin pertama sebelum akun admin tersedia |
| POST | `/api/admin/login` | Publik | Login admin dan memperoleh token |
| POST | `/api/admin/logout` | Admin | Mencabut token aktif |
| GET | `/api/admin/me` | Admin | Melihat profil admin |

### Endpoint admin

Semua endpoint berikut memerlukan token admin.

#### Nasabah dan setoran

| Method | Path | Fungsi |
|---|---|---|
| GET | `/api/admin/nasabah` | Melihat seluruh nasabah |
| POST | `/api/admin/nasabah` | Membuat nasabah |
| GET | `/api/admin/nasabah/{id}` | Melihat detail nasabah |
| PUT | `/api/admin/nasabah/{id}` | Memperbarui nasabah |
| DELETE | `/api/admin/nasabah/{id}` | Menghapus nasabah |
| GET | `/api/admin/nasabah/{id}/setoran` | Melihat setoran milik nasabah |
| GET | `/api/admin/setoran` | Melihat seluruh setoran |

#### Penarikan

| Method | Path | Fungsi |
|---|---|---|
| GET | `/api/admin/penarikan` | Melihat seluruh penarikan |
| PUT | `/api/admin/penarikan/{id}/status` | Menyetujui atau menolak penarikan |

Nilai `status` yang diterima adalah `disetujui` atau `ditolak`. Saat disetujui, saldo nasabah didebit. Perubahan hanya dapat dilakukan ketika status transaksi masih `pending`.

#### Katalog sampah

| Method | Path | Fungsi |
|---|---|---|
| GET | `/api/admin/jenis-sampah` | Melihat jenis sampah aktif |
| POST | `/api/admin/jenis-sampah` | Membuat jenis sampah |
| PUT | `/api/admin/jenis-sampah/{id}` | Memperbarui jenis sampah |
| DELETE | `/api/admin/jenis-sampah/{id}` | Menghapus jenis sampah |

#### Alias admin untuk endpoint kompatibilitas

Alias berikut menggunakan pengelola data dan transaksi yang sama, tetapi dilindungi autentikasi admin.

| Method | Path | Fungsi |
|---|---|---|
| GET, POST | `/api/admin/members` | Melihat atau membuat nasabah |
| GET, PUT, DELETE | `/api/admin/members/{id}` | Melihat, memperbarui, atau menghapus nasabah |
| GET, POST | `/api/admin/waste-items` | Melihat jenis sampah aktif atau membuat jenis sampah |
| GET | `/api/admin/waste-items/{id}` | Melihat detail jenis sampah |
| GET | `/api/admin/waste-items/category/{category}` | Memfilter jenis sampah berdasarkan kategori |
| PUT, DELETE | `/api/admin/waste-items/{id}` | Memperbarui atau menghapus jenis sampah |
| GET | `/api/admin/transactions` | Melihat seluruh transaksi |
| GET | `/api/admin/transactions/member/{memberId}` | Melihat transaksi berdasarkan nasabah |
| POST | `/api/admin/transactions/deposit` | Memproses setoran atas nama nasabah |
| POST | `/api/admin/transactions/withdraw` | Memproses penarikan langsung |
| POST | `/api/admin/transactions/simulate-pricing` | Membandingkan dua skema harga |

## Format request

Header untuk request JSON:

```http
Content-Type: application/json
Accept: application/json
```

### Membuat nasabah

`name`, `email`, `phone_number`, dan `street` wajib diisi. Field alamat lain dapat diberikan untuk melengkapi data.

```json
{
  "name": "Nasabah QA",
  "email": "qa.member@example.com",
  "phone_number": "08123456789",
  "street": "Jl. Contoh No. 1",
  "city": "Bandung",
  "province": "Jawa Barat",
  "postal_code": "40123"
}
```

### Memperbarui nasabah

Kirim minimal satu field. Field yang dapat diperbarui adalah `name`, `email`, `phone_number`, `street`, `city`, `province`, `postal_code`, dan `status`. Alias yang didukung meliputi `nama`, `no_hp`, dan `alamat`.

### Membuat jenis sampah

`name` dan `base_price_per_kg` wajib diisi. `category` default ke `other`, `unit` default ke `kg`, dan `is_active` default ke `true`.

```json
{
  "name": "Botol Plastik QA",
  "category": "plastic",
  "base_price_per_kg": 4500,
  "unit": "kg",
  "is_active": true,
  "description": "Data uji"
}
```

### Membuat setoran

Request publik dan admin membutuhkan `member_id`. Request user memperoleh nasabah dari akun token dan tidak membutuhkan `member_id`. Setiap item memerlukan ID katalog sampah dan berat positif.

```json
{
  "member_id": 1,
  "items": [
    {
      "waste_item_id": 1,
      "weight_kg": 2
    }
  ]
}
```

Request user memakai format yang sama tanpa `member_id`. User juga menerima alias `detail_setoran`, `jenis_sampah_id`, dan `berat`.

Berat minimum ditentukan oleh kategori. Logam minimal 0.2 kg, plastik minimal 0.5 kg, kertas dan kaca minimal 1 kg, organik minimal 2 kg, serta kategori lainnya minimal 0.001 kg.

### Penarikan langsung publik atau admin

Endpoint transaksi publik dan admin memproses penarikan langsung dengan status selesai. Field `member_id` dan `amount` wajib diisi.

```json
{
  "member_id": 1,
  "amount": 1000,
  "withdrawal_method": "CASH",
  "bank_name": null,
  "account_number": null,
  "notes": "Penarikan uji"
}
```

Metode yang digunakan adalah `CASH` atau `BANK_TRANSFER`. Periksa saldo terlebih dahulu karena penarikan melebihi saldo akan ditolak.

### Pengajuan penarikan user

Endpoint user membuat permintaan berstatus `pending`. Nasabah diambil dari token.

```json
{
  "jumlah": 1000,
  "withdrawal_method": "CASH",
  "bank_name": null,
  "account_number": null,
  "notes": "Pengajuan uji"
}
```

Field jumlah menerima `jumlah` atau `amount` dan harus lebih besar dari nol. Admin memproses permintaan melalui endpoint pembaruan status.

### Memperbarui status penarikan

```json
{
  "status": "disetujui"
}
```

Ganti nilai status menjadi `ditolak` untuk menolak pengajuan.

### Membuat admin pertama

Endpoint ini hanya tersedia jika `APP_ENV=local` dan tabel `admins` belum memiliki data. Password disimpan sebagai hash. Setelah admin pertama dibuat, endpoint pendaftaran mengembalikan status 409 dan admin baru dibuat melalui proses provisioning terkelola, bukan endpoint publik.

```json
{
  "name": "Administrator",
  "email": "admin@example.com",
  "password": "Password123!",
  "password_confirmation": "Password123!"
}
```

Setelah sukses, login dengan email dan password yang sama melalui `POST /api/admin/login`. Login menghasilkan token untuk endpoint admin terlindungi.

### Simulasi harga

```json
{
  "category": "plastic",
  "weight_kg": 2,
  "base_price": 4500
}
```

Simulasi membandingkan harga standar dengan skema subsidi eco. Pengali standar untuk logam adalah 1.5, plastik 1.25, kaca 1.1, kertas 1, organik 0.75, dan kategori lainnya 1. Skema eco menambahkan Rp 500 per kg untuk logam dan plastik serta bonus 10 persen untuk berat minimal 5 kg.

## Alur pengujian yang disarankan

1. Jalankan `GET /api` untuk memastikan aplikasi tersedia.
2. Jalankan `GET /api/waste-items` dan `GET /api/members` untuk melihat data uji.
3. Buat akun melalui `POST /api/user/register` memakai email nasabah yang terdaftar.
4. Login melalui `POST /api/user/login`. Collection akan menyimpan token pada variabel `userToken`.
5. Uji `GET /api/user/me`, riwayat, setoran, dan pengajuan penarikan.
6. Buat admin pertama melalui `POST /api/admin/register` jika belum ada admin. Lalu login melalui `POST /api/admin/login`. Collection akan menyimpan token pada variabel `adminToken`.
7. Gunakan endpoint admin untuk melihat setoran dan memproses status penarikan.
8. Jalankan endpoint publik yang mengubah data hanya di database lokal atau data uji.

## Catatan hasil analisis

- Tidak ada pagination atau parameter pencarian pada daftar nasabah, katalog, maupun transaksi.
- `GET /api/waste-items` menampilkan katalog aktif. Endpoint detail dapat menampilkan item nonaktif.
- Proses setoran aktual menghitung nilai dari berat dikali harga dasar katalog. Pengali kategori dan insentif eco muncul pada endpoint simulasi, bukan pada perhitungan setoran aktual.
- Endpoint publik dan endpoint admin untuk penarikan memproses debit saldo langsung. Alur pengajuan dan persetujuan tersedia melalui endpoint user dan admin.
- Endpoint admin memiliki rute lokal `nasabah` dan `jenis-sampah`, serta alias berbahasa Inggris yang memakai controller sama.
