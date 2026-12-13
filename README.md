# AntriSehat — CI/CD Pipeline & Containerized Health Queue System (K05)

Aplikasi web manajemen antrean layanan kesehatan dan klinik berbasis **Laravel 13 (PHP 8.4)** dan **MySQL 8.0** yang dilengkapi arsitektur kontenerisasi *multi-stage* Docker, isolasi jaringan internal, worker reset antrean harian otomatis, serta otomasi pipeline CI/CD 6 tahap menggunakan **Jenkins** dan **GitHub Webhook**.

---

## Fitur Utama & Aturan Bisnis (K05)

- **Portal Pendaftaran Antrean Pasien:** Akses publik tanpa login untuk pendaftaran mandiri antrean layanan klinik.
- **Role-Based Access Control (RBAC):** Dashboard operasional terproteksi untuk peran Admin, Dokter, dan Operator.
- **Health Check Endpoint (`GET /health`):** Pemantauan status kesehatan aplikasi dan konektivitas database MySQL secara *real-time* (`HTTP 200 OK`).
- **Aturan Bisnis Antrean (`AntriSehatBusinessRulesTest`):**
  - **BR-01:** Penerbitan nomor antrean pasien secara berurutan dan penolakan otomatis apabila kuota harian layanan penuh.
  - **BR-02:** Validasi pemesanan janji temu di luar jam praktik dokter dan pencegahan jadwal bentrok.
  - **BR-03:** Reset nomor antrean harian otomatis kembali ke `001` melalui perintah `php artisan queue:reset-daily`.

---

## Arsitektur Container & Jaringan

Orkestrasi layanan menggunakan `compose.yaml` langsung dari image produksi teruji di Docker Hub (`rafliriandraa/antrisehat:latest`) dengan pemisahan dua jaringan Docker:

| Service | Container Name | Image | Network | Port | Fungsi |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `app` | `antrisehat-app` | `rafliriandraa/antrisehat:latest` | `frontend`, `backend` (`internal: true`) | `8000:8000` | Aplikasi web utama Laravel |
| `db` | `antrisehat-db` | `mysql:8.0` | `backend` (`internal: true`) | Internal `3306` | Basis data utama (volume `mysql_data`) |
| `scheduler` | `antrisehat-scheduler` | `rafliriandraa/antrisehat:latest` | `backend` (`internal: true`) | – | Worker penjadwal reset antrean harian (`00:00`) |

---

## Alur Pipeline CI/CD (`Jenkinsfile`)

Pipeline berjalan otomatis melalui **GitHub Webhook** setiap terjadi *merge* Pull Request ke branch `main` (serta jadwal harian `cron('H 1 * * *')`):

1. **Checkout:** Mengambil kode sumber terbaru dari branch `main` (`Pipeline script from SCM`).
2. **Build:** Membangun image produksi dari *multi-stage* `Dockerfile` (`--target production`, `--no-dev`).
3. **Test (*Quality Gate*):** Menjalankan 11 pengujian otomatis PHPUnit (`34 assertions`) di dalam container terisolasi (`--target test`). Jika ada test gagal, pipeline berhenti sebelum tahap *push*.
4. **Push Image:** Mengunggah image teruji ke Docker Hub `rafliriandraa/antrisehat` dengan tag nomor build dan `latest`.
5. **Deploy:** Menjalankan ulang layanan produksi menggunakan `docker compose up -d --remove-orphans`.
6. **Verify:** Melakukan *smoke test* HTTP ke endpoint `http://localhost:8000/health` hingga merespons `200 OK`.

---

## Cara Menjalankan Secara Lokal

1. **Salin konfigurasi environment:**
   ```bash
   cp .env.example .env
