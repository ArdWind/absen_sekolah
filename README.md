# Sistem Absensi Sekolah — SMK My School

Sistem presensi siswa, guru, wali kelas, dan karyawan berbasis web dengan dukungan **Face Recognition**, **QR Code**, dan **ID Card (NFC / e-Money)**, dilengkapi **Dynamic RBAC**, **Perizinan (Approve/Reject)**, **Setting Menu Dinamis**, **Jadwal Mata Pelajaran**, dan **Audit Trail PDF**.

---

## Teknologi yang Digunakan (Tech Stack)

| Layer | Teknologi | Keterangan |
| :--- | :--- | :--- |
| **Backend Web & API** | PHP `^8.3`, Laravel `^13.17`, Sanctum `^4.5` | Modular MVC, REST API `/api/v1`, RBAC Middleware, CSP Nonce & Force HTTPS |
| **Database & Cache** | MySQL 8.0, Redis (`phpredis`) | UUID primary key (`BaseModel`), soft-delete (`is_delete`), session/cache/queue |
| **Object Storage** | MinIO (`league/flysystem-aws-s3-v3`) | Penyimpanan lampiran surat izin/sakit |
| **QR Generator** | `chillerlan/php-qrcode` `^6.0` | Generate QR Code kartu identitas |
| **Face AI Service** | Python 3.11+, FastAPI, Uvicorn | Microservice pengenalan wajah (`0.0.0.0:8001`) |
| **AI / Computer Vision** | InsightFace (`buffalo_s`), ONNX Runtime, OpenCV, NumPy | Ekstraksi embedding 512-d, cosine matching, passive anti-spoofing, blink liveness |
| **Frontend (Zero CDN)** | Blade, Bootstrap 5.3.3, Bootstrap Icons, Chart.js, jsQR | Seluruh aset lokal di `public/vendor/`, kompatibel CSP ketat & HTTPS |
| **Hardware Browser API** | WebRTC (`getUserMedia`), Web NFC (`NDEFReader`) | Kamera potrait/landscape & tap ID Card NFC di Android Chrome (wajib HTTPS) |

---

## Fitur Utama

- **Terminal Absensi (`/v1/kiosk`):**
  - **Online Mode:** Kamera potrait responsif untuk HP/tablet dengan switch **Nonaktif / Standby**, panduan oval wajah & kotak QR, tombol **Scan Manual** wajah, pembacaan **ID Card (NFC)**, animasi proses, notifikasi hasil (*Selamat Datang / Sampai Jumpa / Gagal*), serta tabel **Riwayat Pemindaian Hari Ini**.
  - **Anti-Spoofing & Blink Liveness:** Deteksi pasif multi-lapis (Laplacian, krominans YCrCb, pola piksel 2D FFT, glare HSV, tepi layar) serta deteksi kedipan mata aktif (*8-frame burst*).
  - **Menu Kontrol Tersembunyi (Kanan):** Terkunci PIN perangkat; mendukung pemilihan metode multi-pilihan (**Face Recognition**, **QR**, **ID Card**, dan **Fingerprint [Coming Soon]**), toggle **Deteksi Liveness**, toggle **Input Manual QR**, serta tombol **Apply Setting** dengan verifikasi PIN.
  - **Register & Mode Testing:** Pencarian user (tabel ringkas), pendaftaran wajah langsung dari kamera, pendaftaran tap **ID Card (NFC)** (UID disembunyikan demi keamanan), *regenerate* QR, serta **Mode Testing** untuk uji coba scan tanpa mencatat absensi.
- **Dynamic RBAC, Admin Tools & Route `/v1`:**
  - Pemisahan route terstruktur di bawah `/v1`: route pengguna (`/v1/...`, `auth` + `check.permission`), route terminal absensi (`/v1/kiosk`, `device.only`), dan route khusus Admin (`/v1/admin/...`, `admin.only` + `check.permission`).
  - **Setting Menu:** Pengaturan grup menu, urutan, halaman tujuan (route aplikasi / link URL), dan icon submenu lokal.
  - **General Config:** Pengaturan perangkat absensi, **MinIO Storage**, **Email (SMTP)**, **WhatsApp Gateway**, **Role Access**, dan **Mode Aplikasi** (*Online* / *Maintenance*).
- **Manajemen Data Sekolah:**
  - **Dashboard:** Tab **Murid** & **Karyawan**, filter kelas/grup/tahun/bulan, grafik garis tren kehadiran, peringkat kedisiplinan, dan **Export Report PDF**.
  - **Master Absensi & Laporan:** Riwayat presensi (`dd mmm yyyy` & `hh:mm`), input manual, dan **Export Report** resmi berkop sekolah (PDF / Excel / Print).
  - **Master Kelas, Mapel & Jadwal:** Pengaturan kelas, wali kelas, mata pelajaran, dan jadwal per kelas.
  - **Master User:** Tab `Semua`, `Siswa`, `Karyawan`, `Sistem`, status kepemilikan Face / QR / ID Card, serta kartu identitas QR vertikal CR80.
  - **Perizinan (`Ajukan Izin` & `Approve Izin`):** Pengajuan izin/sakit/dispensasi dengan lampiran ke MinIO, *approver* otomatis (Wali Kelas / Kepala Sekolah), deteksi bentrok absensi saat approve, dan sinkronisasi ke Master Absensi.
- **Audit Trail & Laporan Resmi:** Pencatatan aktivitas PIC sistem lengkap dengan **Export PDF** berkop sekolah sesuai rentang tanggal.

---

## Struktur Proyek

```text
laravel_absen/
├── app/                   # Controllers, Models (BaseModel UUID + soft-delete), Middleware, Jobs
├── database/              # Migrasi 1-tabel-1-file & DatabaseSeeder
├── face_service/          # Microservice Python FastAPI + InsightFace (buffalo_s)
├── public/                # Aset lokal (Bootstrap 5.3.3, Icons, Chart.js, jsQR, logo) — tanpa CDN
├── resources/views/       # Blade templates (CSP nonce & zero inline handlers)
├── routes/                # Web (/v1, /v1/admin, /v1/kiosk) & API v1 routes
├── .env.example           # Template .env untuk Development Lokal
├── docker/                # Konfigurasi Nginx, Caddy (HTTPS), dan Entrypoint khusus Deploy Server
├── Dockerfile             # Image produksi Laravel + Vite + Nginx (Deploy Server)
├── docker-compose.prod.yml# Stack lengkap produksi: App, Queue, Nginx, Caddy, MySQL, Redis, MinIO, Face AI
└── .env.prod.example      # Template .env untuk Deploy Server (isi password unik di server)
```

### Pemisahan Lokal vs Deploy Server
- **Development Lokal:** Gunakan `.env` (dari `.env.example`), jalankan Laravel + MySQL/Redis/MinIO lokal + `face_service/.venv`.
- **Deploy Server (VPS):** Gunakan `docker-compose.prod.yml`, `Dockerfile`, folder `docker/`, dan `.env.prod.example` (jangan commit `.env` server ke Git; generate/edit password langsung di server).

---

## Rekomendasi Spesifikasi Server

Karena sistem menjalankan **Laravel + MySQL + Redis + MinIO + Python AI (InsightFace ONNX CPU)**, komponen paling berat pada RAM dan CPU adalah **`face_service` (Python)** serta lonjakan scan pagi hari.

| Kebutuhan | Demo / Uji Coba (1 Sekolah Kecil) | Produksi (1 Sekolah / ~500–1.500 User, 2–4 Device) |
| :--- | :--- | :--- |
| **vCPU** | 2 vCPU | 4 vCPU (atau 8 vCPU jika >4 terminal scan bersamaan) |
| **RAM** | 4 GB *(minimal 2 GB + swap, namun 4 GB jauh lebih stabil untuk InsightFace + MySQL + MinIO)* | 8 GB |
| **Storage (SSD/NVMe)** | 20–30 GB | 50–100 GB (tergantung arsip lampiran surat izin di MinIO) |
| **OS** | Ubuntu 22.04 / 24.04 LTS | Ubuntu 22.04 / 24.04 LTS |
| **Web Server & SSL** | Nginx + Certbot (Let's Encrypt) / Cloudflare Tunnel | Nginx + SSL (TLS) / Load Balancer + HTTPS wajib untuk Kamera & NFC |

> **Catatan Produksi:** Untuk jam masuk pagi dengan antrean padat, jalankan `face_service` minimal dengan `2` worker (atau pisahkan ke node/container khusus jika CPU >70%) dan pastikan `APP_URL=https://...`, `APP_ENV=production`, `APP_DEBUG=false`, dan `SESSION_SECURE_COOKIE=true` di `.env`.

---

## Instalasi & Menjalankan

### 1. Backend Laravel
```bash
cp .env.example .env
composer install
php artisan key:generate
```
Sesuaikan koneksi `DB_*`, `REDIS_*`, `MINIO_*`, `APP_TIMEZONE=Asia/Jakarta`, `APP_URL`, dan `FACE_SERVICE_URL` di `.env`, lalu jalankan migrasi & seeder:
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
| Perangkat Absensi | `kiosk01` | `kiosk123` (PIN: `123456`) |
| Tata Usaha | `tu` | `tu123` |
| Wali Kelas (X TKJ) | `wali` | `wali123` |
| Guru | `guru01` | `guru123` |
| Kepala Sekolah | `kepsek` | `kepsek123` |
| Siswa | `252610002` | `siswa123` |
