# AntriSehat — CI/CD Pipeline & Containerized Health Queue System (K05)

Aplikasi web manajemen antrean layanan kesehatan dan klinik berbasis **Laravel 13 (PHP 8.4)** dan **MySQL 8.0** yang dilengkapi arsitektur kontenerisasi *multi-stage* Docker, isolasi jaringan internal, worker reset antrean harian otomatis, serta otomasi pipeline CI/CD 6 tahap menggunakan **Jenkins** dan **GitHub Webhook**.

- **Repository GitHub:** https://github.com/Ghazali20/antrisehat-devops
- **Docker Hub Image:** https://hub.docker.com/r/rafliriandraa/antrisehat
- **Dokumentasi & Bukti Pengujian:** https://drive.google.com/drive/folders/1psGoefCZfH6z8F2bKVYO1n_qGZpZrywT?usp=sharing

---

## Fitur Utama & Aturan Bisnis (Studi Kasus K05)coba cek

- **Portal Pendaftaran Antrean Pasien:** Akses publik tanpa autentikasi untuk pendaftaran mandiri antrean layanan klinik.
- **Role-Based Access Control (RBAC):** Dashboard operasional terproteksi untuk peran Admin, Dokter, dan Operator.
- **Health Check Endpoint (`GET /health`):** Pemantauan status kesehatan aplikasi dan konektivitas database MySQL secara *real-time* (`HTTP 200 OK`).
- **Aturan Bisnis Antrean (`Tests\Feature\AntriSehatBusinessRulesTest`):**
  - **BR-01:** Penerbitan nomor antrean pasien secara berurutan dan penolakan otomatis apabila kuota harian layanan penuh.
  - **BR-02:** Validasi pemesanan janji temu di luar jam praktik dokter dan pencegahan jadwal bentrok.
  - **BR-03:** Reset nomor antrean harian otomatis kembali ke `001` melalui perintah `php artisan queue:reset-daily`.

---

## Arsitektur Container & Isolasi Jaringan

Orkestrasi layanan menggunakan `compose.yaml` langsung dari image produksi teruji di Docker Hub (`rafliriandraa/antrisehat:latest`) dengan pemisahan jaringan `frontend` dan `backend` (`internal: true`):

| Service | Container Name | Image | Network | Port Publik | Fungsi |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `app` | `antrisehat-app` | `rafliriandraa/antrisehat:latest` | `frontend`, `backend` (`internal: true`) | `8000:8000` | Aplikasi web utama Laravel |
| `db` | `antrisehat-db` | `mysql:8.0` | `backend` (`internal: true`) | Tidak ada (internal `3306`) | Basis data utama dengan volume persisten `mysql_data` |
| `scheduler` | `antrisehat-scheduler` | `rafliriandraa/antrisehat:latest` | `backend` (`internal: true`) | Tidak ada | Worker penjadwal reset antrean harian otomatis (`00:00`) |

---

## Alur Pipeline CI/CD (`Jenkinsfile`)

Pipeline berjalan otomatis melalui **GitHub Webhook** setiap terjadi *merge* Pull Request ke cabang `main` (dilengkapi pemicu terjadwal `cron('H 1 * * *')` dan aksi pembersihan `post`):

1. **Checkout:** Mengambil kode sumber terbaru dari cabang `main` (`Pipeline script from SCM`).
2. **Build:** Membangun Docker image produksi dari *multi-stage* `Dockerfile` (`--target production`, `--no-dev`).
3. **Test (*Quality Gate*):** Membangun image pengujian terisolasi (`--target test`) dan mengeksekusi **11 pengujian PHPUnit (34 assertions)** tanpa peringatan. Jika ada *assertion* gagal, pipeline berhenti sebelum tahap *push*.
4. **Push Image:** Mengunggah image teruji ke Docker Hub `rafliriandraa/antrisehat` menggunakan tag nomor build dan `latest`.
5. **Deploy:** Menjalankan ulang layanan produksi menggunakan `docker compose up -d --remove-orphans`.
6. **Verify:** Melakukan *smoke test* HTTP ke endpoint `http://localhost:8000/health` hingga merespons status `200 OK`.

---

## Panduan Menjalankan Secara Lokal

### 1. Menjalankan Aplikasi Produksi via Docker Compose
```bash
cp .env.example .env
docker compose up -d
```
*(Skrip `docker/entrypoint.sh` secara otomatis akan membangkitkan `APP_KEY` apabila masih kosong, menunggu kesiapan MySQL, serta menjalankan migrasi database sebelum server PHP berjalan).*

- **Portal Utama:** `http://localhost:8000`
- **Health Check:** `http://localhost:8000/health`

### 2. Menjalankan Pengujian Otomatis (Unit & Feature Test)
```bash
docker build --target test -t antrisehat-test .
docker run --rm antrisehat-test
```

### 3. Menjalankan Reset Antrean Harian Secara Manual
```bash
docker exec antrisehat-scheduler php artisan queue:reset-daily
```

---

## Struktur Direktori Utama

```text
├── app/                     # Logika aplikasi Laravel, Controller, & Command queue:reset-daily
├── docker/
│   └── entrypoint.sh        # Otomatisasi generate/export APP_KEY, wait-for-db, & migrasi
├── tests/
│   ├── Feature/             # AntriSehatBusinessRulesTest, HealthCheckTest, QaVerificationTest
│   └── Unit/                # ExampleTest (verifikasi konfigurasi environment)
├── .env.example             # Templat konfigurasi environment tanpa nilai sensitif
├── compose.yaml             # Orkestrasi db, app, & scheduler dengan jaringan internal
├── Dockerfile               # Multi-stage build (base, test, production dengan user www-data)
└── Jenkinsfile              # Declarative CI/CD pipeline 6 stage + Quality Gate
```

---

## Tim Pengembang (Kelompok 05)

**Program Studi S1 Sistem Informasi — Telkom University Kampus Surabaya (2026)**

| No | Nama | NIM | Peran | GitHub |
| :-: | :--- | :---: | :--- | :--- |
| 1 | Muhammad Ghazali | 102062400101 | Tech Lead / Container Architect | [@Ghazali20](https://github.com/Ghazali20) |
| 2 | Muhammad Nurudin Yusuf Ardin | 102062430006 | Core Application & Feature Developer | [@nuruddin2050](https://github.com/nuruddin2050) |
| 3 | Muhammad Rafli Firman Riandra | 102062400143 | DevOps Engineer | [@rafliriandraa](https://github.com/rafliriandraa) |
| 4 | Novaldo Aulia Rahman | 102062400133 | QA Engineer & Tech Writer | [@Nvaldooo](https://github.com/Nvaldooo) |
