# Sistem Absensi Kiosk Modular — SMK AL-MANAR

Sistem presensi sekolah & instansi berbasis **Laravel 12 + MySQL 8 + Redis + MinIO + Python FastAPI (InsightFace)** dengan dukungan **Face Recognition**, **QR ID Card**, **Dynamic RBAC**, **Perizinan (Approve/Reject)**, dan **Jadwal Mata Pelajaran**.

---

## Fitur Utama

- **Absensi Kiosk Modular (`device`):**
  - **Online Mode:** Scan kehadiran via **Face Recognition** (dengan *passive liveness detection*), **QR ID Card**, atau **Multiple (Face + QR)**, serta jeda anti-duplikat 5 menit dan absen masuk/pulang otomatis.
  - **Register Mode:** Pendaftaran matriks vektor wajah (tanpa menyimpan foto wajah ke disk/storage) dan *regenerate* QR ID Card, diproteksi PIN Administrator per perangkat Kiosk.
- **Dynamic RBAC & General Config:**
  - Pengaturan akses menu & aksi CRUD dinamis per `User Group` (`Administrator`, `Device`, `Guru`, `TU`, `Wali Kelas`, `Kepala Sekolah`, `Murid`).
  - **General Config** bertab: pengaturan Kiosk per perangkat, **MinIO Storage**, **Email (SMTP)**, **WhatsApp Gateway** (masing-masing dengan tombol uji koneksi), **Role Access**, dan **Mode Aplikasi** (*Online* / *Maintenance*).
- **Manajemen Data Sekolah:**
  - **Dashboard:** Statistik harian, grafik tren 7 hari, dan peringkat kedisiplinan.
  - **Master Absensi & Rekap:** Riwayat presensi, input manual, rekap periode, cetak laporan, dan ekspor CSV.
  - **Master Kelas:** Pengaturan kelas, jurusan, wali kelas, serta batas jam masuk & pulang khusus siswa (terpisah dari jam global karyawan).
  - **Master Mapel:** Jadwal mata pelajaran dengan multi-sesi jadwal (PIC Guru, hari, jam, dan kelas).
  - **Master User:** Pengelompokan tab (`Semua`, `Siswa`, `Karyawan`, `Sistem`) dan kartu identitas QR vertikal CR80 (download PNG).
  - **Perizinan (`Ajukan Izin` & `Approve Izin`):** Pengajuan izin/sakit/dispensasi dengan lampiran file ke MinIO, penentuan *approver* otomatis (Wali Kelas untuk siswa, Kepala Sekolah untuk karyawan), serta sinkronisasi otomatis ke Master Absensi saat disetujui.
- **Audit Trail:** Pencatatan seluruh aktivitas penting sistem.

---

## Struktur Proyek

```text
laravel_absen/
├── app/                # Controllers, Models (BaseModel UUID + soft-delete), Middleware, Jobs
├── database/           # 14 migrasi (1 tabel = 1 migrasi) & DatabaseSeeder
├── face_service/       # Microservice Python FastAPI + InsightFace (buffalo_s)
├── public/             # Aset lokal (Bootstrap 5.3.3, Chart.js, jsQR, logo) — tanpa CDN
├── resources/views/    # Blade templates (CSP-compliant)
└── routes/             # Web & API v1 routes
```

---

## Instalasi & Menjalankan

### 1. Backend Laravel
```bash
cp .env.example .env
composer install
php artisan key:generate
```
Sesuaikan koneksi `DB_*`, `REDIS_*`, `MINIO_*`, dan `FACE_SERVICE_URL` di `.env`, lalu jalankan migrasi & seeder:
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
