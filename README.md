# Inventaris Lab

![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![Vue.js](https://img.shields.io/badge/Vue.js-3-4FC08D?logo=vuedotjs&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?logo=mysql&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-Compose-2496ED?logo=docker&logoColor=white)
![FrankenPHP](https://img.shields.io/badge/FrankenPHP-1.13-8A2BE2)

Sistem pencatatan peralatan laboratorium berbasis web: backend **Laravel**
yang menyediakan REST API bertoken, frontend **Vue** untuk mengelola data,
dan seluruh layanan yang diorkestrasi dengan **Docker Compose** dalam tiga
service. Proyek ini disusun sebagai tugas Materi Uji.

## Tampilan UI

![Tampilan awal Inventaris Lab](docs/screenshots/inventory.png)

## Fitur

- **Autentikasi token** dengan Laravel Sanctum: hanya login yang bersifat
  publik, seluruh endpoint lain memerlukan Bearer token.
- **CRUD lengkap** untuk satu resource, `equipments`: tampil, tambah, ubah,
  dan hapus peralatan laboratorium, dengan validasi pada lapisan
  Form Request.
- **Balasan JSON yang konsisten** (`{success, message, data}`) dengan kode
  status yang benar: `200`, `201` untuk data baru, `401` tanpa token,
  `404` untuk data yang tidak ditemukan, dan `422` untuk validasi gagal.
- **Frontend Vue terintegrasi penuh**: login, daftar alat, formulir
  tambah/ubah, hapus dengan konfirmasi, serta pesan galat `401`/`422`
  yang tampil langsung di halaman.
- **Satu perintah untuk menjalankan semuanya**: `docker compose up -d --build`.
- **Data persisten** melalui named volume, dan **FrankenPHP** sebagai server
  aplikasi backend (nilai tambahan).

## Teknologi

| Lapisan   | Teknologi                                              |
|-----------|--------------------------------------------------------|
| Backend   | Laravel 13, Laravel Sanctum, FrankenPHP 1.13.3-php8.4  |
| Frontend  | Vue 3, Vite, axios, Nginx 1.27.4-alpine                 |
| Basis data| MySQL 8.0.46                                           |
| Orkestrasi| Docker Compose (3 service, 2 named volume)             |
| Pengujian | Postman Collection, curl                               |

## Arsitektur

```mermaid
flowchart LR
    Browser["Peramban\nlocalhost:8080"] --> Frontend["Frontend Vue\nNginx"]
    Frontend -- "proxy /api ke\nhttp://backend:80" --> Backend["Backend Laravel\nFrankenPHP"]
    Backend --> DB[("MySQL 8.0\nvolume: db_data")]
```

| Service  | Image                          | Port host | Peran                                              |
|----------|--------------------------------|-----------|----------------------------------------------------|
| `db`     | `mysql:8.0.46`                 | —         | Basis data, healthcheck `mysqladmin ping`          |
| `backend`| `dunglas/frankenphp:1.13.3-php8.4` | `8000` | REST API, autentikasi Sanctum, akses basis data    |
| `frontend`| `nginx:1.27.4-alpine` (build `node:22.20.0-alpine`) | `8080` | Antarmuka Vue, proxy `/api` ke service `backend` |

Komunikasi antarlayanan memakai **nama service Docker**, bukan alamat IP
mesin: backend terhubung ke basis data dengan `DB_HOST=db`, dan frontend
terhubung ke backend lewat proxy Nginx. Peramban hanya memanggil origin
frontend sendiri. Seluruh image dasar dipin pada versi yang jelas, bukan
`latest`.

Alur data: formulir Vue → axios dengan header
`Authorization: Bearer <token>` → Nginx meneruskan `/api/*` ke service
`backend` → route `api.php` (middleware `auth:sanctum`, kecuali login) →
`EquipmentController` → validasi `FormRequest` → model `Equipment` →
tabel `equipment` di MySQL.

## Memulai

### Prasyarat

- Docker dan Docker Compose v2.

### Menjalankan

```bash
cp .env.example .env
# Isi DB_PASSWORD dan DB_ROOT_PASSWORD di .env dengan nilai Anda sendiri.
# APP_KEY boleh dikosongkan: entrypoint backend membuatnya dan menyimpannya
# di volume backend_storage saat pertama kali berjalan.

docker compose up -d --build
docker compose ps
```

| Akses            | URL                            |
|------------------|--------------------------------|
| Frontend Vue     | http://localhost:8080          |
| API (butuh token)| http://localhost:8000/api      |

### Akun demo

Akun berikut dibuat otomatis oleh seeder dan hanya untuk demo lokal:

| Email          | Password    |
|----------------|-------------|
| admin@lab.test | password123 |

> Tidak ada endpoint registrasi publik, sesuai ketentuan soal: seluruh
> endpoint selain login hanya dapat diakses dengan token.

### Menghentikan

```bash
docker compose down      # kontainer berhenti, data tetap tersimpan
docker compose down -v   # HATI-HATI: menghapus volume beserta datanya
```

## Tugas 6 — Log, /health, dan healthcheck

Perubahan untuk Tugas 6 (Konstruksi & Evolusi PL, Pertemuan 10):

- **Log ke stdout, format JSON.** Channel default Laravel diubah dari
  `stack` (berkas `storage/logs/laravel.log` di dalam container) ke
  channel `stdout` di `backend/config/logging.php` (Monolog
  `StreamHandler` ke `php://stdout`, `JsonFormatter`). Buktinya:
  `docker compose logs backend` menampilkan tiap log sebagai satu
  baris JSON. `LOG_CHANNEL=stdout` juga dipasang di `docker-compose.yml`.
- **Tiga alur yang diberi log terstruktur**, masing-masing dengan
  konteks siapa, sedang apa, dan sebabnya — tanpa password, token,
  atau data pribadi:
  1. **Menyimpan data** (`equipment.created`, level `info`) di
     `EquipmentController::store` — dipilih karena ini alur tulis
     utama; kalau gagal diam-diam, pengguna mengira alatnya tercatat.
  2. **Validasi gagal** (`equipment.validation_failed`, level
     `warning`) di `StoreEquipmentRequest` dan
     `UpdateEquipmentRequest` — dicatat hanya nama kolom yang gagal,
     bukan nilai yang dikirim.
  3. **Gagal menghubungi basis data** (`equipment.database_error`,
     level `error`) di `EquipmentController` saat `QueryException`,
     dan `health.database_error` / `health.cache_error` di
     `HealthController` — dicatat hanya kode galatnya.
- **Endpoint `GET /health`** (`backend/routes/web.php`,
  `HealthController`, publik tanpa token): memeriksa basis data
  dengan `SELECT 1` dan cache dengan tulis-baca kunci uji. Balasan
  `200` kalau sehat, `503` kalau tidak, dengan daftar bagian yang
  gagal (`failed: ["database"]`).
- **Healthcheck backend** di `docker-compose.yml`: `curl -f
  http://localhost/health`, interval 10 detik, timeout 5 detik,
  retries 5, `start_period` 40 detik (memberi waktu migrate + seed
  pertama). `curl` dipasang eksplisit di `backend/Dockerfile`
  karena base image FrankenPHP tidak membawanya.
- **Batas ukuran log** di semua service (`db`, `backend`,
  `frontend`): driver `json-file`, `max-size: "10m"`,
  `max-file: "3"` (±30 MB per container).

### Menguji Tugas 6 di laptop

```bash
./tugas6-uji.sh
# Skrip ini menjalankan urutan lengkap: up --build, ps saat sehat,
# /health (200), simpan alat, kirim data tidak valid (422),
# docker compose logs backend, stop db, ps saat sakit,
# /health (503), logs saat sakit, start db lagi, ps + /health pulih.
```

Perintah manual yang setara ada di skrip itu; salin output terminal
dan screenshot `docker compose ps` saat sehat dan sakit untuk
laporan `P10_NIM_Nama.pdf`.

## Tugas 7 — Monitoring Prometheus + Grafana

Perubahan untuk Tugas 7 (Konstruksi & Evolusi PL, Pertemuan 11):

- **Empat layanan pemantau** di `docker-compose.yml` yang sama dengan
  aplikasi, semua versi dikunci: Prometheus `prom/prometheus:v2.53.0`,
  Grafana `grafana/grafana:11.1.0`, cAdvisor
  `gcr.io/cadvisor/cadvisor:v0.49.1`, node-exporter
  `prom/node-exporter:v1.8.1`. Volume `prom-data` dan `grafana-data`
  menjaga riwayat dan susunan dashboard tetap ada.
- **`/metrics` di Laravel** (`MetricsController`, middleware
  `CatatMetrik`): counter `http_requests_total{method,status,route}`
  dalam format eksposisi Prometheus, ditulis sendiri tanpa dependensi
  eksternal. Labelnya hanya method, status, dan pola route, supaya
  jumlah deret waktu tidak meledak. Permintaan ke `/metrics` dan
  `/health` tidak dihitung, supaya panel permintaan/detik mengukur
  lalu lintas pengguna, bukan lalu lintas pemantau.
- **`prometheus.yml`**: scrape tiap 15 detik, target `prometheus`
  (localhost:9090), `container` (cadvisor:8080), `server`
  (node-exporter:9100), dan `aplikasi` (backend:80/metrics).
- **`alerts.yml`**: `LayananMati` (`up{job="aplikasi"} == 0`,
  `for: 2m`, severity kritis, action "Cek docker compose ps lalu
  docker compose logs backend") dan `ErrorTinggi` (rasio error 5xx
  > 5% selama 5 menit, severity peringatan).
- **Dashboard Grafana** (`grafana/provisioning/dashboards/inventaris-lab.json`,
  dimuat otomatis lewat provisioning, beserta data source Prometheus):
  5 panel, semuanya berjudul pertanyaan — "Apakah semua layanan
  masih hidup?" (Stat, `sum(up)`), "Berapa banyak CPU yang dipakai
  tiap container?", "Berapa memori yang dipakai tiap container?",
  "Berapa permintaan per detik yang dilayani aplikasi?", dan
  "Berapa persen permintaan yang gagal?" — masing-masing dengan satuan
  pada sumbunya.
- **Keamanan**: password admin Grafana dibaca dari `.env`
  (`GRAFANA_PASS`), contohnya di `.env.example` sebagai placeholder,
  bukan nilai asli. Jangan biarkan `admin/admin`: siapa pun yang bisa
  menjangkau port 3000 akan masuk sebagai admin.

### Menguji Tugas 7 di laptop

```bash
./tugas7-uji.sh
# up --build, buat lalu lintas, cek /targets (semua UP),
# buka dashboard di http://localhost:3000, stop backend,
# tunggu 3 menit sampai LayananMati FIRING, screenshot Alerts,
# lalu start backend lagi sampai pulih.
```

Port: Prometheus http://localhost:9090, Grafana
http://localhost:3000, cAdvisor http://localhost:8081 (port
host 8081, karena 8080 sudah dipakai frontend; Prometheus tetap
menjangkaunya sebagai cadvisor:8080).

## Tugas 8 — Dashboard yang menjawab "apakah aplikasi saya sehat?"

Melanjutkan monitoring Tugas 7. Yang ditambahkan:

- **Histogram latensi** `http_request_duration_seconds` di `/metrics`
  (bucket 0,005–10 detik, label method + route), dihitung middleware
  `CatatMetrik` dari durasi tiap permintaan. Dengan ini `/metrics`
  memuat tiga hal yang diminta soal: jumlah request
  (`http_requests_total`), status code (label `status`), dan latensi.
- **Panel keenam** di dashboard Grafana: "Berapa lama 95% permintaan
  selesai (latensi p95)?" —
  `histogram_quantile(0.95, sum by (le) (rate(http_request_duration_seconds_bucket[5m])))`,
  satuan detik. Dashboard kini berisi: status hidup layanan, CPU per
  container, memori per container, request rate, error rate, dan
  latensi p95 — diekspor sebagai JSON dan ter-commit di
  `grafana/provisioning/dashboards/inventaris-lab.json`.
- Prometheus + Grafana sudah ada di compose sejak Tugas 7, dengan
  volume `prom-data`/`grafana-data` dan password admin Grafana lewat
  environment `GRAFANA_PASS` (bukan ditulis di compose).

Uji beban di laptop:

```bash
./tugas8-beban.sh
# up --build, login, beri beban 60 detik (hey/k6 bila ada,
# selain itu curl berulang), lalu tampilkan /metrics.
# Screenshot dashboard saat beban berjalan: http://localhost:3000
```

## Tugas 9 — Audit keamanan

Hasil memeriksa repo ini dengan mata seorang hacker, dan perbaikannya:

- **Rahasia**: tidak ada nilai rahasia asli di kode; semua kredensial
  masuk lewat `.env` (diabaikan git) dan contohnya di `.env.example`
  hanya placeholder. Yang ditemukan: password demo seeder
  `admin@lab.test` yang memang terdokumentasi untuk demo lokal, dan
  password pengganti Grafana yang tertulis di compose — yang kedua
  sudah dihapus, sekarang `GRAFANA_PASS` wajib diisi di `.env`.
  `.gitignore` diperluas menutup `.env.*`, `*.key`, dan `auth.json`.
- **Dockerfile non-root**: backend berjalan sebagai `appuser`
  (uid 10001) di port 8080 dengan `COPY --chown`; frontend memakai
  `nginxinc/nginx-unprivileged:1.27.4-alpine` sebagai user `nginx`
  di port 8080. Semua versi image dikunci.
- **`.dockerignore`** di akar, backend, dan frontend menutup `.git`,
  `.env`, `node_modules`, `vendor`, dan berkas pengujian.
- **Trivy**: workflow-nya ada di `docs/trivy-workflow.yml` dan harus
  disalin ke `.github/workflows/trivy.yml` lewat web GitHub, karena
  integrasi yang saya pakai untuk push tidak punya izin menulis
  folder workflow (403). Isinya berjalan saat push dan terjadwal
  mingguan, dibatasi CRITICAL dan HIGH dengan `ignore-unfixed`.
  Runner Actions org sedang tidak jalan, jadi pemindaian yang sama
  dijalankan di laptop lewat `tugas9-uji.sh`.
- **Permukaan terbuka**: port host cAdvisor dan node-exporter dihapus
  (Prometheus menjangkaunya lewat jaringan Compose); port yang
  dipertahankan — frontend 8080 (pintu pengguna), backend 8000
  (menguji API langsung), Prometheus 9090 dan Grafana 3000 (melihat
  dashboard) — semuanya hanya diikat ke `127.0.0.1`. Database tidak
  pernah membuka port host.

```bash
./tugas9-uji.sh
# whoami di kedua container, daftar port, dan Trivy CRITICAL/HIGH.
```

## Tugas 10 — Scan dari luar dengan OWASP ZAP

Perbaikan yang sudah ter-commit, dari memeriksa aplikasi seperti
penyerang melihatnya lewat browser:

- Header keamanan di Nginx frontend: Content-Security-Policy,
  X-Content-Type-Options, X-Frame-Options, Referrer-Policy, dan
  Permissions-Policy; `server_tokens off` menyembunyikan versi Nginx.
- Header X-Served-By FrankenPHP dihapus dari Caddyfile.
- Middleware `HeaderKeamanan` di Laravel memasang header yang sama
  pada respons API dan `Cache-Control: no-store`, karena API bisa
  dijangkau langsung tanpa lewat Nginx.

Scan sebelum dan sesudahnya dijalankan di laptop:

```bash
docker compose up -d --build
./tugas10-zap.sh sebelum   # pada kode sebelum perbaikan
./tugas10-zap.sh sesudah   # pada kode sesudah perbaikan
```

## Referensi API

### Autentikasi

| Metode | Endpoint       | Auth   | Keterangan                              |
|--------|----------------|--------|-----------------------------------------|
| POST   | `/api/login`   | —      | Mengembalikan `data.token` (Sanctum)    |
| POST   | `/api/logout`  | Bearer | Menghapus token yang sedang dipakai     |
| GET    | `/api/user`    | Bearer | Profil pengguna yang sedang login       |

### Resource `equipments`

| Metode | Endpoint                 | Auth   | Keterangan                    |
|--------|--------------------------|--------|-------------------------------|
| GET    | `/api/equipments`        | Bearer | Tampil semua                  |
| POST   | `/api/equipments`        | Bearer | Tambah, balasan `201`         |
| GET    | `/api/equipments/{id}`   | Bearer | Tampil satu, `404` bila tidak ada |
| PUT    | `/api/equipments/{id}`   | Bearer | Ubah                          |
| DELETE | `/api/equipments/{id}`   | Bearer | Hapus                         |

### Validasi

| Kolom       | Aturan                                                        |
|-------------|---------------------------------------------------------------|
| `name`      | Wajib                                                         |
| `code`      | Wajib, unik                                                   |
| `category`  | `Komputer`, `Jaringan`, `Audio Visual`, `Perkakas`, `Lainnya` |
| `quantity`  | Integer, minimal `0`                                           |
| `condition` | `baik`, `rusak_ringan`, `rusak_berat`, `perawatan`            |
| `location`  | Wajib                                                         |
| `description`| Opsional                                                     |

### Contoh permintaan

```bash
# Login
curl -s -X POST http://localhost:8000/api/login \
  -H 'Accept: application/json' -H 'Content-Type: application/json' \
  -d '{"email":"admin@lab.test","password":"password123"}'

# Tampil semua (ganti TOKEN dengan token dari login)
curl -s http://localhost:8000/api/equipments \
  -H "Authorization: Bearer TOKEN"

# Tambah (balasan 201)
curl -s -X POST http://localhost:8000/api/equipments \
  -H 'Accept: application/json' -H 'Content-Type: application/json' \
  -H "Authorization: Bearer TOKEN" \
  -d '{"name":"Laptop Praktikum","code":"LAB-101","category":"Komputer","quantity":10,"condition":"baik","location":"Lab A"}'

# Tanpa token (balasan 401)
curl -s -o /dev/null -w '%{http_code}\n' http://localhost:8000/api/equipments
```

## Pengujian dengan Postman

Impor `postman/Inventaris-Lab.postman_collection.json` ke Postman, lalu
jalankan **Auth → Login** terlebih dahulu: skrip Tests-nya menyimpan token
ke variabel collection `token`, sehingga seluruh request berikutnya otomatis
memakai Bearer token tersebut. Koleksi ini juga memuat kasus negatif: tanpa
token (`401`) dan validasi gagal (`422`). Variabel `base_url` secara
default mengarah ke `http://localhost:8000`.

## Konfigurasi

Seluruh kredensial dibaca dari berkas `.env` di akar repository, yang
**tidak di-commit** (lihat `.gitignore`); contoh nilainya ada di
`.env.example`.

| Variabel          | Keterangan                              |
|-------------------|-----------------------------------------|
| `APP_KEY`         | Boleh kosong; dibuat otomatis oleh entrypoint backend |
| `DB_DATABASE`     | Nama basis data (`inventaris_lab`)      |
| `DB_USERNAME`     | Pengguna basis data (`lab_user`)        |
| `DB_PASSWORD`     | Password pengguna basis data            |
| `DB_ROOT_PASSWORD`| Password root MySQL                     |

## Keamanan

- **Tidak ada** password, key, maupun token yang ditulis di dalam
  `Dockerfile` mana pun; Dockerfile hanya membaca environment yang dikirim
  oleh Compose.
- Masing-masing folder `backend/` dan `frontend/` memiliki `.dockerignore`
  sendiri, sehingga `vendor`, `node_modules`, `.env`, dan `.git` tidak
  masuk ke konteks build.
- Token Sanctum hanya disimpan dalam bentuk hash pada basis data.

## Persistensi data

Basis data disimpan pada named volume `uas_lab_db_data`, dan storage
backend pada `uas_lab_backend_storage`. Perintah `docker compose down`
menghapus kontainer tetapi tidak menghapus volume, sehingga setelah
`docker compose up -d` berikutnya, data yang dibuat sebelumnya tetap ada.

## FrankenPHP (nilai tambahan)

Backend **tidak** memakai `php artisan serve` maupun PHP-FPM + Nginx.
Server aplikasinya adalah **FrankenPHP** yang dikonfigurasi lewat
`backend/docker/Caddyfile` (root `public/`, `php_server`, header
`X-Served-By: FrankenPHP`). Bukti bahwa API benar-benar dilayani
FrankenPHP:

```bash
docker compose logs backend   # baris start-up FrankenPHP/Caddy
curl -i http://localhost:8000/api/equipments
# Header balasan memuat: X-Served-By: FrankenPHP
```

## Struktur repository

```
docker-compose.yml            # 3 service: db, backend, frontend
.env.example                  # contoh kredensial (bukan nilai asli)
backend/                      # Laravel + Sanctum
  Dockerfile                  # FrankenPHP 1.13.3-php8.4
  docker/Caddyfile            # konfigurasi FrankenPHP/Caddy
  docker/entrypoint.sh        # tunggu DB, migrate, seed, jalankan FrankenPHP
  app/Http/Controllers/Api/   # AuthController, EquipmentController
  app/Http/Requests/          # validasi Store/Update Equipment
  app/Models/Equipment.php
  database/migrations/        # tabel equipment dan personal_access_tokens
  database/seeders/           # akun demo dan 3 alat contoh
  routes/api.php
frontend/                     # Vue 3 + Vite
  Dockerfile                  # build Node 22.20.0-alpine, serve Nginx 1.27.4-alpine
  nginx.conf                  # proxy /api ke http://backend:80
  src/App.vue                 # login, daftar, formulir tambah/ubah/hapus
postman/                      # Postman Collection (siap impor)
laporan/                      # laporan PDF beserta bukti pengujian
```

## Pengembangan lokal tanpa Docker (opsional)

```bash
# Backend (membutuhkan PHP 8.3+ dan Composer; isi .env backend terlebih dahulu)
cd backend && composer install && php artisan migrate --seed && php artisan serve --port=8000

# Frontend (http://localhost:5173; /api di-proxy ke :8000)
cd frontend && npm install && npm run dev
```

## Pemecahan masalah

| Gejala | Penyelesaian |
|--------|--------------|
| Port `8000`/`8080` sudah dipakai | Hentikan service lain yang memakai port tersebut, atau ubah pemetaan port di `docker-compose.yml`. |
| Backend gagal terhubung ke basis data saat start pertama | Tunggu hingga healthcheck `db` berstatus healthy; entrypoint backend mengulang koneksi selama basis data belum siap. |
| Login gagal dengan akun demo | Pastikan seeder berjalan (`docker compose logs backend`) dan basis data tidak di-reset dengan `down -v`. |
| Balasan `401` pada semua endpoint | Token belum dikirim atau sudah dihapus lewat logout; login ulang dan kirim header `Authorization: Bearer <token>`. |
