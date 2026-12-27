# Sistem Absensi Kiosk Modular — SMK My School

Sistem presensi sekolah & instansi berbasis **Laravel 12 + MySQL 8 + Redis + MinIO + Python FastAPI (InsightFace)** dengan dukungan **Face Recognition**, **QR ID Card**, **Dynamic RBAC**, **Perizinan (Approve/Reject)**, **Setting Menu Dinamis**, dan **Jadwal Mata Pelajaran**.

---

## Fitur Utama

- **Absensi Kiosk Modular (`/v1/kiosk`):**
  - **Online Mode (Auto-Gate):** Kamera standby otomatis dengan panduan oval wajah & kotak QR di tengah, pengecekan posisi wajah cepat (`/check-position`), animasi loading saat memproses, tampilan hasil (*Selamat Datang / Sampai Jumpa / Gagal*), serta tabel **Riwayat Pemindaian Hari Ini** (*Berhasil* & *Gagal*).
  - **Anti-Spoofing Liveness:** Deteksi pasif multi-lapis (ketajaman Laplacian, variansi krominans YCrCb, pola piksel layar 2D FFT, pantulan glare HSV, dan tepi bingkai layar/HP).
  - **Menu Kontrol Tersembunyi:** Sidebar geser kanan untuk memilih metode (`Wajah & QR`, `Wajah Saja`, `QR Saja`), toggle `Deteksi Liveness`, pindah ke Register Mode (PIN), atau keluar Kiosk (PIN).
  - **Register & Testing Mode:** Pencarian user (tabel ringkas), pratinjau kamera langsung saat mendaftar wajah, *regenerate* QR ID, serta **Mode Testing** untuk menguji pembacaan wajah/QR tanpa mencatat absensi.
- **Dynamic RBAC, Admin Tools & Route `/v1`:**
  - Pemisahan route terstruktur di bawah `/v1`: route pengguna (`/v1/...`, proteksi `auth` + `check.permission`), route Kiosk (`/v1/kiosk`, `device.only`), dan route khusus Admin (`/v1/admin/...`, `admin.only` + `check.permission`), lengkap dengan halaman `403` (*"Anda tidak mempunyai akses ke halaman ini."*).
  - **Setting Menu:** Manajemen menu & grup dinamis (pilih grup atau buat grup baru, ubah urutan naik/turun, pilih halaman dengan *search & select* atau tempel link URL custom, dan pilih icon submenu lokal).
  - **General Config:** Pengaturan Kiosk per perangkat, **MinIO Storage**, **Email (SMTP)**, **WhatsApp Gateway** (dengan tombol uji koneksi), **Role Access**, dan **Mode Aplikasi** (*Online* / *Maintenance*).
- **Manajemen Data Sekolah:**
  - **Dashboard:** Statistik harian, grafik tren 7 hari, dan peringkat kedisiplinan.
  - **Master Absensi & Rekap:** Riwayat presensi, input manual, rekap periode, cetak laporan, dan ekspor CSV.
  - **Master Kelas & Master Mapel:** Pengaturan kelas, batas jam masuk/pulang siswa, serta jadwal mata pelajaran multi-sesi.
  - **Master User:** Pengelompokan tab (`Semua`, `Siswa`, `Karyawan`, `Sistem`) dan kartu identitas QR vertikal CR80 (download PNG).
  - **Perizinan (`Ajukan Izin` & `Approve Izin`):** Pengajuan izin/sakit/dispensasi dengan lampiran ke MinIO, *approver* otomatis, dan sinkronisasi ke Master Absensi.
- **Audit Trail & Laporan Resmi:** Pencatatan aktivitas PIC sistem lengkap dengan fitur **Export PDF** berkop surat sekolah berdasarkan rentang tanggal.

---

## Struktur Proyek

```text
laravel_absen/
├── app/                # Controllers, Models (BaseModel UUID + soft-delete), Middleware, Jobs
├── database/           # Migrasi & DatabaseSeeder
├── face_service/       # Microservice Python FastAPI + InsightFace (buffalo_s)
├── public/             # Aset lokal (Bootstrap 5.3.3, Bootstrap Icons, Chart.js, jsQR, logo) — tanpa CDN
├── resources/views/    # Blade templates (CSP-compliant)
└── routes/             # Web (/v1, /v1/admin, /v1/kiosk) & API v1 routes
```

---

## Instalasi & Menjalankan

### 1. Backend Laravel
```bash
cp .env.example .env
composer install
php artisan key:generate
```
Sesuaikan koneksi `DB_*`, `REDIS_*`, `MINIO_*`, `APP_TIMEZONE=Asia/Jakarta`, dan `FACE_SERVICE_URL` di `.env`, lalu jalankan migrasi & seeder:
```bash
php artisan migrate --seed
php artisan optimize
```
*(Opsional)* Jalankan queue worker untuk notifikasi Email/WhatsApp:
```bash
php artisan queue:work
```

### 2. Python Face AI Service (`face_service/`)
**Via Python venv:**
```bash
cd face_service
python -m venv .venv
# Windows: .\.venv\Scripts\Activate.ps1 | Linux/Mac: source .venv/bin/activate
pip install -r requirements.txt
uvicorn main:app --host 0.0.0.0 --port 8001
```
**Atau via Docker:**
```bash
cd face_service
docker build -t absensi-face-service .
docker run -d --name local_face_service -p 8001:8001 absensi-face-service
```

---

## Akun Default Seeder

| Role | Nomor Induk | Password |
| :--- | :--- | :--- |
| Administrator | `admin` | `admin123` |
| Kiosk Device | `kiosk01` | `kiosk123` (PIN: `123456`) |
| Tata Usaha | `tu` | `tu123` |
| Wali Kelas (X TKJ) | `wali` | `wali123` |
| Guru | `guru01` | `guru123` |
| Kepala Sekolah | `kepsek` | `kepsek123` |
| Siswa | `252610002` | `siswa123` |
