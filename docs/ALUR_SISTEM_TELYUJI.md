# Panduan Alur Lengkap Sistem Telyuji

Dokumen ini merangkum alur kerja end-to-end seluruh sistem **Telyuji (Sistem Informasi Manajemen Layanan Pengujian Laboratorium Terintegrasi — Telkom University)** berdasarkan kode terbaru pada cabang `main` (`605e3b1`, mencakup seluruh modul Sprint 1 dan Sprint 2).

---

## 1. Gambaran Umum & Peran Pengguna

Telyuji menghubungkan **4 jenis aktor** dalam satu siklus pengujian laboratorium tanpa kertas (*paperless*):

| Peran / Aktor | Halaman Utama | Fokus Utama |
| :--- | :--- | :--- |
| **Publik / Tamu** | `/` | Melihat alur & katalog lab, lacak cepat sampel (`/lacak-sampel/{nomorTiket}`), verifikasi keaslian LHU publik (`/verifikasi-lhu/{nomorTiket}`), registrasi & login civitas (`@telkomuniversity.ac.id` / `@student.telkomuniversity.ac.id`). |
| **Pemohon** (`pemohon`) | `/home` | Melengkapi profil & KTM, membuat pengajuan sampel (fisik/digital + surat pengantar PDF), mengedit/membatalkan pengajuan sebelum diverifikasi, mencetak Resi E-Ticket Barcode, berdiskusi dengan laboran, memantau Visual Timeline, dan mengunduh LHU terenkripsi. |
| **Laboran** (`laboran`) | `/laboran/pengujian` & `/laboran/antrean` | Memvalidasi KTM pemohon, mengelola suspend akun pelanggar, mengatur SOP alat, memproses antrean sampel (terima fisik / verifikasi digital / quick scan barcode / tugaskan PIC / proses mesin / tolak / konfirmasi pengambilan sisa spesimen), serta mengunggah & merevisi dokumen LHU. |
| **Admin** (`admin`) | `/admin/dashboard` | Memantau dasbor analitik penggunaan mesin & fakultas, mengelola akun pengguna, master data Fakultas & Prodi, katalog mesin beserta kuota harian & SLA, serta memantau seluruh rekam jejak Audit Trail sistem. |

---

## 2. Alur Siklus Hidup Tiket Pengujian (End-to-End)

```mermaid
flowchart TD
    A["Pemohon Login & Lengkapi Profil/KTM (/profil)"] --> B{"Akun Suspended?"}
    B -- "Ya (CheckNotSuspended)" --> B1["Diblokir dari /pengajuan/buat + Banner Suspend di /home"]
    B -- "Tidak" --> C["Buat Pengajuan (/pengajuan/buat)<br/>Pilih Mesin, Tanggal Uji, Fisik/Digital, Opsional Surat Pengantar PDF"]
    C --> D{"Validasi Mesin Aktif &<br/>sisaKuotaHarian > 0?"}
    D -- "Tidak" --> C
    D -- "Ya" --> E["Tiket Terbit: Status 'Menunggu Verifikasi'<br/>Nomor Tiket + Barcode Code128 + Resi PDF + AuditTrail + Notifikasi Laboran"]

    E --> F{"Aksi Pemohon<br/>(SPK-25, hanya saat Menunggu Verifikasi)"}
    F -- "Edit Pengajuan" --> E1["Update Data & Resi PDF + Log Diff AuditTrail"]
    E1 --> E
    F -- "Batalkan Pengajuan" --> X1["Status 'Dibatalkan'<br/>Kuota Harian Otomatis Bebas + Resi Tidak Berlaku + AuditTrail"]

    E --> G{"Validasi Laboran di /laboran/antrean<br/>(atau Quick Scan Barcode SPK-28)"}
    G -- "Tolak Sampel (SPK-12)" --> X2["Status 'Ditolak'<br/>Alasan Penolakan + Kuota Bebas + Notifikasi Pemohon + AuditTrail"]
    G -- "Terima Fisik / Verifikasi Digital" --> H["Status 'Dalam Antrean'<br/>Laboran dapat Assign PIC (SPK-11)"]

    H --> I["Proses di Mesin Lab<br/>Status 'Sedang Diuji'"]
    I --> J["Unggah LHU di /laboran/pengujian (PBI-13)<br/>PDF/Excel <= 5MB, Magic Bytes, Enkripsi AES-256-CBC + SHA-256"]
    J --> K["Status 'Selesai'<br/>Notifikasi Pemohon + AuditTrail"]

    K --> L["Pemohon Unduh LHU (/pengajuan/{tiket}/unduh-lhu)<br/>& Publik Cek Keaslian (/verifikasi-lhu/{tiket})"]
    K --> M["Revisi LHU oleh Laboran (Versi v2, v3...)<br/>Menggantikan berkas 1:1 + AuditTrail"]
    K --> N["Sampel Fisik: Laboran Konfirmasi<br/>Pengambilan Sisa Spesimen (SPK-28)"]
```

### Ringkasan Dampak Status Tiket

| Status Tiket | Memakai Kuota Harian? | Bisa Edit / Batal oleh Pemohon? | Bisa Unggah / Revisi LHU? | Bisa Unduh LHU? |
| :--- | :---: | :---: | :---: | :---: |
| `Menunggu Verifikasi` | Ya | **Ya** (khusus pemilik) | Tidak | Tidak |
| `Dalam Antrean` | Ya | Tidak (HTTP 403) | Tidak | Tidak |
| `Sedang Diuji` | Ya | Tidak (HTTP 403) | **Ya** (unggah perdana) | Tidak |
| `Selesai` | Ya | Tidak (HTTP 403) | **Ya** (mode revisi) | **Ya** (pemilik & laboran) |
| `Ditolak` | **Tidak** (bebas) | Tidak (HTTP 403) | Tidak | Tidak |
| `Dibatalkan` | **Tidak** (bebas) | Tidak (HTTP 403) | Tidak | Tidak |

---

## 3. Alur Detail per Peran

### A. Publik / Tamu (Tanpa Login)
1. **Beranda (`GET /`):** Menampilkan informasi layanan, alur pengujian, katalog laboratorium, dan FAQ (`LandingController`, `config/landing.php`).
2. **Lacak Cepat Sampel (`GET /lacak-sampel/{nomorTiket}`):** Mengembalikan progres ringkas yang sudah disanitasi (tanpa membocorkan data pribadi atau berkas LHU), dibatasi `throttle:60,1`.
3. **Verifikasi Keaslian LHU (`GET /verifikasi-lhu/{nomorTiket}` — SPK-30):** Memungkinkan pihak eksternal/dosen memverifikasi keaslian dokumen LHU berdasarkan nomor tiket & checksum `SHA-256` tanpa membuka file privat (`VerifikasiLhuController`).
4. **Autentikasi (`/register`, `/login`, `/password/reset`):** Wajib menggunakan email resmi civitas Telkom University (`@telkomuniversity.ac.id` dan subdomainnya) serta kata sandi kuat.

---

### B. Pemohon (`role = pemohon`)
1. **Profil Akademik & Validasi KTM (`GET/PUT /profil` — PBI-01 & SPK-33):**
   - Mengisi nama lengkap, NIM/NIP, Fakultas, Program Studi (dropdown dinamis via `/profil/prodi`), nomor telepon, dan mengunggah foto KTM.
   - Setiap unggah KTM baru mereset status validasi menjadi menunggu verifikasi dan mengirim notifikasi ke Laboran.
   - Ubah kata sandi tersedia di `/pengaturan/kata-sandi`.
2. **Dashboard Pemohon (`GET /home` — PBI-09, SPK-12, SPK-25, SPK-26):**
   - Menampilkan ringkasan metrik (Total, Menunggu & Antrean, Sedang Diuji, Selesai, serta hitungan Ditolak).
   - Dilengkapi **tab filter status, pencarian tiket/sampel/mesin, dan paginasi** (`SPK-26`).
   - Menampilkan alasan penolakan (`SPK-12`), badge `Dibatalkan` (`SPK-25`), tombol unduh **Resi PDF**, dan tombol **Unduh LHU** (aktif hanya jika status `Selesai`).
3. **Membuat Pengajuan Uji Lab (`GET /pengajuan/buat`, `POST /pengajuan` — PBI-07, PBI-05, SPK-29):**
   - Dijaga middleware `not_suspended` (akun suspended ditolak otomatis dan diarahkan ke `/home`).
   - Pemohon memilih instrumen lab (menampilkan status `Aktif`/`Maintenance`, estimasi SLA, sisa kuota harian, dan SOP penyiapan sampel secara langsung).
   - Memilih bentuk sampel: **Fisik** atau **Digital** (wajib tautan cloud valid).
   - Dapat mengunggah **Surat Pengantar Riset PDF** (`SPK-29`, tersimpan aman di private storage).
   - Sistem mengecek mesin harus `Aktif` dan `MesinLab::sisaKuotaHarian($tanggal) > 0`.
   - Setelah tersimpan: menerbitkan nomor tiket `TLY-YYYYMMDD-XXX`, token barcode, file **Resi E-Ticket PDF ber-barcode Code128**, mencatat `AuditTrail`, dan mengirim notifikasi ke Laboran.
4. **Detail Tiket, Visual Timeline, Resi, Edit/Batal & Diskusi (`GET /pengajuan/{nomorTiket}`):**
   - **Visual Timeline Tracking (`PBI-09`):** Menampilkan 5 tahap (`Terdaftar` -> `Resi Terbit` -> `Dalam Antrean` -> `Sedang Diuji` -> `Selesai & Unduh`), banner penolakan jika ditolak, dan status pengambilan sisa spesimen (`SPK-28`).
   - **Resi E-Ticket (`PBI-08`):** Unduh PDF (`/resi/unduh`), pratinjau inline (`/resi/preview`), dan halaman cetak ramah printer (`/resi/cetak`).
   - **Surat Pengantar (`SPK-29`):** Pratinjau & unduh surat pengantar PDF untuk pemilik/laboran/admin.
   - **Edit & Batalkan Pengajuan (`SPK-25`):** Khusus pemilik tiket saat status masih `Menunggu Verifikasi`.
     - Edit (`/pengajuan/{nomorTiket}/edit`, `PUT /pengajuan/{nomorTiket}`): menggunakan `lockForUpdate()`, memperbarui Resi PDF, dan mencatat diff per field ke `AuditTrail`.
     - Batalkan (`POST /pengajuan/{nomorTiket}/batal`): mengubah status menjadi `Dibatalkan`, langsung membebaskan kuota harian mesin pada tanggal tersebut, menandai resi tidak berlaku, dan mencatat ke `AuditTrail`.
   - **Ruang Diskusi Tiket (`POST /pengajuan/{nomorTiket}/diskusi` — PBI-17):** Komunikasi dua arah antara Pemohon dan Laboran pada tiket terkait disertai notifikasi otomatis.
   - **Unduh LHU Terproteksi (`GET /pengajuan/{nomorTiket}/unduh-lhu` — PBI-14):** Mendekripsi file `AES-256-CBC` secara on-the-fly hanya jika pemohon adalah pemilik tiket dan status sudah `Selesai`.

---

### C. Laboran (`role = laboran`, prefix `/laboran`)
1. **Validasi Identitas & KTM (`/laboran/validasi-ktm` — PBI-01):**
   - Memeriksa pratinjau foto KTM pemohon lalu menyetujui (`approve`) atau menolak (`reject`) dengan notifikasi otomatis ke Pemohon.
2. **Manajemen Sanksi & Suspend (`/laboran/suspend` — PBI-02):**
   - Menangguhkan (`suspend`) akun pemohon pelanggar (misal *no-show* 3x24 jam atau melanggar SOP) beserta kategori & alasan, serta mencabut sanksi (`unsuspend`).
3. **Kelola SOP Penyiapan Sampel (`/laboran/sop` — PBI-06):**
   - Menyusun, memperbarui, atau menghapus panduan SOP per instrumen lab (HTML disanitasi aman) yang langsung tampil di form pengajuan pemohon.
4. **Antrean Pengujian & Quick Scan Barcode (`/laboran/antrean` — PBI-10, SPK-11, SPK-12, SPK-28):**
   - **Quick Scan Barcode (`SPK-28`):** Input pemindai barcode Code128 otomatis mencari tiket berdasarkan nomor tiket / barcode token.
   - **Penugasan PIC (`SPK-11`):** Menugaskan atau mengosongkan Laboran Penanggung Jawab (`laboran_in_charge`) serta filter **"Tugas Saya"**.
   - **Transisi Status:**
     - `terima-fisik` (sampel fisik) atau `verifikasi-digital` (sampel digital): `Menunggu Verifikasi` -> `Dalam Antrean`.
     - `proses-mesin`: `Dalam Antrean` -> `Sedang Diuji`.
     - `tolak` (`SPK-12`): menolak sampel cacat/melanggar SOP dengan alasan wajib -> status `Ditolak`, kuota bebas, notifikasi otomatis ke pemohon.
     - `konfirmasi-pengambilan` (`SPK-28`): mencatat waktu pengambilan sisa spesimen fisik (`specimen_returned_at`) setelah tiket `Selesai`.
5. **Unggah & Revisi Dokumen Hasil Uji (`/laboran/pengujian` — PBI-13, PBI-14, PBI-15):**
   - Hanya mengizinkan tiket berstatus `Sedang Diuji` (unggah perdana) atau `Selesai` (mode revisi 1:1 dengan kenaikan versi `v1 -> v2`).
   - Validasi ketat: ekstensi `.pdf`, `.xlsx`, `.xls`, maks. 5 MB, dan pemeriksaan *magic bytes*.
   - Penyimpanan terenkripsi `AES-256-CBC` pada *private storage*, pembuatan checksum `SHA-256`, pencatatan ke `AuditTrail`, dan pengiriman notifikasi ke Pemohon.

---

### D. Admin (`role = admin`, prefix `/admin`)
1. **Dasbor Analitik (`/admin/dashboard` — PBI-16):**
   - Menampilkan metrik total pengajuan, antrean aktif, grafik utilitas instrumen (diurutkan terbanyak), dan grafik distribusi pengajuan per Fakultas (menggunakan warna identitas 7 fakultas Telkom University).
2. **Manajemen Pengguna (`/admin/pengguna`):**
   - CRUD akun civitas akademika (Admin, Laboran, Pemohon) dengan validasi domain email Telkom University serta proteksi agar admin tidak dapat menghapus/menurunkan peran dirinya sendiri.
3. **Master Data Fakultas & Prodi (`/admin/master-fakultas-prodi` — PBI-03):**
   - CRUD Fakultas dan Program Studi dengan perlindungan integritas referensial dan penyediaan endpoint API `/api/fakultas/{fakultasId}/prodi`.
4. **Katalog Mesin, Kuota & SLA (`/admin/mesin` — PBI-04 & PBI-05):**
   - CRUD mesin laboratorium, toggle status `Aktif` / `Maintenance`, serta pengaturan integer positif untuk **kuota harian** dan **estimasi SLA (hari kerja)**.
5. **Rekam Jejak Audit Trail (`/admin/audit-trail` & alias `/admin/audit-log` — PBI-15 & SPK-30):**
   - Menampilkan seluruh riwayat aktivitas lintas-modul (pengajuan baru, edit, batal, terima fisik, verifikasi digital, proses mesin, tolak, konfirmasi spesimen, unggah/revisi LHU) lengkap dengan filter nomor resi, status, tanggal, aktor, dan jenis aksi.

---

## 4. Fitur Lintas-Modul & Arsitektur Kode

### Layanan Inti (`app/Services/`)
- `ResiPdfService`: Menghasilkan PDF Resi E-Ticket resmi ber-barcode Code128 (termasuk penandaan jika tiket dibatalkan).
- `BarcodeGeneratorService`: Menghasilkan vektor SVG barcode Code128.
- `DokumenHasilUjiService` & `DokumenHasilSeederService`: Enkripsi/dekripsi `AES-256-CBC`, verifikasi `SHA-256`, dan distribusi aman berkas LHU.
- `NotifikasiService`: Pusat pengiriman notifikasi dalam aplikasi (`SPK-27`) ke ikon lonceng navbar (`/notifikasi`).
- `LandingContentService`: Penyedia konten beranda berbasis `config/landing.php`.

### Middleware Keamanan (`app/Http/Middleware/`)
- `auth`: Mewajibkan sesi login aktif.
- `not_suspended` (`CheckNotSuspended`): Memblokir akses pembuatan pengajuan bagi pemohon yang sedang ditangguhkan.
- `admin` (`EnsureAdminRole`) & `laboran` (`EnsureLaboranRole`) yang mewarisi `EnsureRoleMiddleware`: Memastikan pemisahan hak akses ketat antar peran.

### Model Domain Utama (`app/Models/`)
- `User` (peran `admin`/`laboran`/`pemohon`, profil akademik, KTM, nomor telepon, status suspend)
- `Fakultas` & `Prodi` (master data akademik)
- `MesinLab` (katalog alat, status operasional, `sisaKuotaHarian()`, SLA, SOP)
- `TiketPengujian` (inti transaksi pengujian, relasi PIC `laboranInCharge`, timeline, kebijakan `canBeEditedOrCancelledBy()`, `canUploadHasil()`, `canDownloadHasil()`)
- `DokumenHasil` (metadata dokumen LHU terenkripsi & versi)
- `AuditTrail` (log aktivitas seluruh transisi status & berkas)
- `DiskusiTiket` / `DiskusiPengajuan` (pesan diskusi dua arah per tiket)
