# Panduan dan Materi Salindia (PPT Presentasi) Tugas Besar PBO A
## Studi Kasus: RESTful API Sistem Bank Sampah Mandiri (Berkah Resik)

Waktu Presentasi: **10 Menit** (7 Menit Paparan + 3 Menit Tanya Jawab & Demo)  
Format Pengujian: **No UI (Pure Backend JSON API)** menggunakan PHP 8.4+

---

### Slide 1: Judul & Identitas Kelompok
* **Judul**: Pengembangan Backend API Sistem Bank Sampah Berbasis Object-Oriented Programming (OOP)
* **Mata Kuliah**: Praktikum Pemrograman Berorientasi Objek (PBO) - Kelas A
* **Teknologi**: PHP 8.4+, Architecture: Repository Pattern & Clean OOP Architecture, Storage: SQLite PDO
* **Anggota Kelompok (2 Orang)**:
  1. **Anggota 1**: [Nama Praktikan 1] - [NIM] (Lead Architect & Core OOP Domain)
  2. **Anggota 2**: [Nama Praktikan 2] - [NIM] (Data Persistence, Testing & API Gateway)

---

### Slide 2: Latar Belakang & Domain Studi Kasus
* **Problem Solving**:
  * Pengelolaan sampah di lingkungan masyarakat masih minim insentif finansial dan pencatatan manual sering kali memicu selisih saldo nasabah.
  * Diperlukan sistem digitalisasi pencatatan setoran sampah, konversi nilai ekonomis berdasarkan kategori daur ulang material, serta sistem tabungan saldo dan poin lingkungan (Eco-Points).
* **Solusi yang Dibangun**:
  * Backend RESTful API murni yang mengelola master katalog sampah, akun nasabah, transaksi setoran dengan multi-strategi kalkulasi harga (standar & subsidi ramah lingkungan), serta transaksi penarikan saldo.
  * Seluruh keluaran murni berformat teks JSON standar.

---

### Slide 3: Pembagian Tugas (Job Description) Anggota Kelompok
Sesuai ketentuan Tubes (1 kelompok 2 orang dengan riwayat Git aktif):

| No | Anggota | Tanggung Jawab & Implementasi Fitur |
|---|---|---|
| **1** | **Anggota 1 (Lead Domain & OOP Logic)** | - Merancang Hierarki Pewarisan (`Person` -> `Member`, `BaseTransaction` -> `DepositTransaction` & `WithdrawalTransaction`)<br>- Merancang Relasi Komposisi (`Member` *has-a* `Wallet` & `Address`)<br>- Membuat Interface Kontrak `WastePricingCalculatorInterface` beserta 2 class implementasinya (`StandardPricingCalculator` & `SubsidizedEcoPricingCalculator`)<br>- Merancang Behavioral Enum `WasteCategory` dengan business logic dan validasi timbangan |
| **2** | **Anggota 2 (Persistence, API & Quality Assurance)** | - Merancang 3 Custom Exception (`InsufficientBalanceException`, `InvalidWasteWeightException`, `WasteItemInactiveException`) dengan context payload<br>- Mengimplementasikan Repository Pattern (`MemberRepository`, `WasteItemRepository`, `TransactionRepository`) dan Constructor Dependency Injection<br>- Membangun Storage Engine (SQLite Schema & Seeder Dummy Data)<br>- Membuat dan mengeksekusi 13 Unit Test (100% Passed) serta dokumentasi PlantUML |

---

### Slide 4: Pemenuhan 8 Syarat Teknis Minimum OOP
1. **Jumlah Class (Minimal 8)**: Terdiri dari 19 class terpisah dengan Single Responsibility Principle (SRP).
2. **Relasi OOP**:
   - *Inheritance*: `Person` -> `Member` dan `BaseTransaction` -> `DepositTransaction`, `WithdrawalTransaction`.
   - *Composition*: `Member` *has-a* `Wallet` & `Address`; `DepositTransaction` *has-a* `WasteDepositDetail[]`.
3. **Interface Kontrak**: `WastePricingCalculatorInterface` diimplementasikan oleh `StandardPricingCalculator` dan `SubsidizedEcoPricingCalculator`.
4. **Enum Berperilaku (Behavioral Enum)**: `WasteCategory` memiliki methods: `getMultiplier()`, `getLabel()`, `isRecyclable()`, `getMinimumWeight()`, `calculateEcoPoints()`, dan `validateWeight()`.
5. **Custom Exception**: 3 custom exception membawa metadata lengkap (`member_id`, `deficit`, `actual_weight`, `minimum_weight`, `item_id`, `reason`).
6. **Arsitektur Kode**: Penerapan Repository Pattern dengan Constructor Dependency Injection pada `WasteBankService` dan Controllers.
7. **Unit Testing**: 13 skenario uji (43 assertions) seluruhnya berstatus **100% PASSED**.
8. **Dokumentasi PlantUML**: Class Diagram dan Sequence Diagram terlampir.

---

### Slide 5: Class Diagram (PlantUML)
*(Tampilkan tangkapan layar gambar hasil render file `docs/uml/class_diagram.puml`)*
* Poin penjelasan:
  - Tunjukkan relasi panah inheritance (panah segitiga kosong).
  - Tunjukkan relasi komposisi (wajik hitam).
  - Tunjukkan interface kontrak (garis putus-putus panah segitiga).
  - Tunjukkan injeksi repository ke dalam Service.

---

### Slide 6: Sequence Diagram (PlantUML)
*(Tampilkan tangkapan layar gambar hasil render file `docs/uml/sequence_diagram.puml`)*
* Alur Penyetoran Sampah:
  1. Client mengirim POST `/api/transactions/deposit` dengan payload item sampah.
  2. Controller meneruskan ke `WasteBankService`.
  3. Service memvalidasi status sampah (jika non-aktif melempar `WasteItemInactiveException`).
  4. Service memvalidasi berat via `WasteCategory::validateWeight` (jika kurang melempar `InvalidWasteWeightException`).
  5. Service memanggil implementasi kalkulator harga yang dipilih (`Standard` atau `EcoSubsidized`).
  6. Service menerapkan kredit ke `Wallet` nasabah (komposisi).
  7. Repository menyimpan ke SQLite dan mengembalikan respons JSON 201 Created.

---

### Slide 7: Penyimpanan Data & Demo Endpoint API
* **Storage**: SQLite Database (`storage/database/bank_sampah.sqlite`) otomatis dimigrasi dan diisi dummy data realistis (Nasabah, Buku Tabungan, Katalog Harga).
* **Daftar Endpoint Utama**:
  - `GET  /api/members` -> Mengambil data nasabah dan saldo buku tabungan.
  - `GET  /api/waste-items` -> Menampilkan katalog sampah aktif & harga per kg.
  - `POST /api/transactions/deposit` -> Penyetoran sampah dengan penambahan saldo otomatis.
  - `POST /api/transactions/withdraw` -> Penarikan tunai saldo nasabah.
  - `POST /api/transactions/simulate-pricing` -> Simulasi pembandingan harga standar vs subsidi eco.

---

### Slide 8: Hasil Pengujian (Unit Test) & Kesimpulan
* **Hasil Unit Test**:
  - `Total Test: 43 Assertions / 13 Test Suites`
  - `Status: 100% PASSED (0 Gagal)`
* **Kesimpulan**:
  - Sistem Bank Sampah API telah berhasil dibangun murni backend JSON sesuai seluruh 8 ketentuan teknis Tugas Besar Praktikum PBO A dengan arsitektur kode yang bersih, modular, dan extensible.
