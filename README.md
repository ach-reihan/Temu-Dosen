# TemuDosen

**TemuDosen** is a web-based SaaS application for managing lecturer consultation schedules, student appointment reservations, digital queue tickets, and consultation notes. Built for the **Information Technology Study Program, Universitas Lambung Mangkurat**, it runs as a multi-container **Docker** stack behind **Cloudflare Tunnel**.

> **Language Convention:** Codebase and documentation are written in **English**, while all user-facing web UI text is in **Indonesian**. Database table/column names follow the UAS Report schema (`no_antrean`, `jam_mulai`, `catatan_dosen`, etc.).

---

## Features

- **Authentication & RBAC (`KF-01`, `KF-02`, `KF-04`)**
  - Student self-registration (forces `mahasiswa` role)
  - Login via **Email** or **NIM/NIP** with `is_active` enforcement and session regeneration
  - Strict role middleware (`admin`, `dosen`, `mahasiswa`) and resource-level Laravel Policies
  - Shared profile editing (including lecturer profile fields) and password change
- **Student Module (`/mahasiswa/*`, `KF-06`–`KF-09`)**
  - Dashboard with active queue ticket card and recent history
  - Search active lecturers by name or expertise area (`bidang_keahlian`) and view open slots
  - Concurrency-safe booking with automatic sequential queue ticket numbering (`A-01`, `A-02`, …)
  - Edit topic, cancel (`menunggu` / `disetujui`), or delete (`menunggu` only)
  - Near real-time status & estimated time updates via Fetch API polling (`/mahasiswa/api/tiket-status`)
- **Lecturer Module (`/dosen/*`, `KF-05`, `KF-10`, `KF-11`)**
  - Consultation schedule CRUD with quota/duration validation (switches **Hapus** → **Tutup** when reservations exist)
  - Queue panel to approve, reject (with required reason), call next (`Panggil Antrean Berikutnya`), and complete with consultation notes
  - Live queue polling (`/dosen/api/antrean-status`) and completed consultation notes history
- **Administrator Module (`/admin/*`, `KF-03`, `KF-12`, `KF-13`)**
  - System overview dashboard and recent status audit logs
  - Full User + Lecturer Profile CRUD, activate/deactivate toggle, and `RESTRICT`-safe deletion
  - Read-only overview of all schedules and filterable `appointment_logs` viewer
- **Security & Resilience**
  - Rate-limited `POST /login` in Nginx (`10r/m`, `burst=5` → HTTP `429`)
  - CSRF protection, Eloquent parameterized queries, Blade XSS escaping (`{{ }}`), Bcrypt hashing
  - Standalone Indonesian error pages (`403`, `404`, `429`, `500`, `503`) with database outage handling (`APP_DEBUG=false`)

---

## Tech Stack

| Layer | Technology | Version / Notes |
| :--- | :--- | :--- |
| **Backend** | PHP + Laravel | `php:8.4-fpm`, Laravel `^13.17` |
| **Frontend** | Blade + Bootstrap + Vanilla JS | Bootstrap 5.3, Bootstrap Icons, Fetch API polling (8s) |
| **Database** | MariaDB (InnoDB) | `mariadb:11.4` with `CHECK`, `UNIQUE`, and `FOREIGN KEY` constraints |
| **Web Server** | Nginx | `nginx:1.28-alpine` (FastCGI to `app:9000`, login rate limit) |
| **Containerization** | Docker + Docker Compose | WSL 2 backend on Windows |
| **Public Tunnel** | Cloudflare Tunnel | `cloudflare/cloudflared:2026.12.2` (`--profile tunnel`) |
| **Admin UI (Optional)** | Portainer CE | `portainer/portainer-ce:lts` (`--profile admin`) |
| **Testing** | PHPUnit | 35 Feature & Unit tests (`tests/Feature/*`) |

---

## Infrastructure & Network Architecture

All services are defined in [`compose.yaml`](compose.yaml) with **dual-network isolation** so the database is never exposed to the host or public internet.

```text
Internet / Browser
        │
        ▼
  cloudflared (optional, --profile tunnel)
        │  [edge: 172.28.10.0/24]
        ▼
      web (Nginx) ◄─── host 127.0.0.1:8081:80
        │  [backend: internal: true (no internet)]
        ├──► app (PHP 8.4-FPM / Laravel)
        │      │
        └──────┴──► db (MariaDB 11.4, volume: db_data)
```

| Service | Image | CPU / RAM Limit | Ports | Profiles |
| :--- | :--- | :--- | :--- | :--- |
| `web` | `nginx:1.28-alpine` | `0.50` / `128M` | `127.0.0.1:${WEB_PORT:-8081}:80` | default |
| `app` | Custom `php:8.4-fpm` | `1.00` / `512M` | Internal `9000/tcp` | default |
| `db` | `mariadb:11.4` | `1.00` / `768M` | Internal `3306/tcp` | default |
| `cloudflared` | `cloudflare/cloudflared:2026.12.2` | — | Outbound only | `tunnel` |
| `portainer` | `portainer/portainer-ce:lts` | `0.25` / `128M` | `127.0.0.1:9443:9443` | `admin` |

- `web` is the only container attached to both `edge` and `backend`.
- `db` port `3306` is **never published** to the host.
- Real client IP extraction (`CF-Connecting-IP`) and Laravel `trustProxies(at: '*')` are preconfigured for Cloudflare Tunnel.

---

## Repository Structure

```text
Temu-Dosen/
├── AGENTS.md                 # Master guidelines for contributors & AI agents
├── compose.yaml              # Multi-container Docker Compose stack
├── .env.example              # Root Docker environment template
├── docker/
│   ├── nginx/default.conf    # Laravel front controller, real IP & login rate limit
│   └── php/
│       ├── Dockerfile        # PHP 8.4-FPM + extensions + Composer
│       └── php.ini           # Security & resource settings
├── docs/                     # Detailed specs (infra, domain, UI, testing, roadmap)
├── scripts/
│   ├── backup.sh             # Compressed mariadb-dump + 7-day retention
│   └── restore.sh            # Integrity-checked restore to a separate DB
├── backups/                  # Local backup directory (.sql.gz files gitignored)
└── src/                      # Laravel application root
    ├── app/
    │   ├── Exceptions/       # BusinessRuleException
    │   ├── Http/             # Controllers, Middleware, FormRequests
    │   ├── Models/           # User, LecturerProfile, Schedule, Appointment, AppointmentLog
    │   ├── Policies/         # SchedulePolicy, AppointmentPolicy
    │   ├── Services/         # AppointmentService (locking, estimation, state machine)
    │   └── Support/          # StatusBadge helper
    ├── database/             # Migrations, UserFactory, DatabaseSeeder
    ├── resources/views/      # Blade layouts, role modules, and Indonesian error pages
    ├── routes/web.php        # Guest, auth, /mahasiswa, /dosen, /admin routes
    └── tests/Feature/        # Automated tests covering UJ-01 to UJ-09 + hardening
```

---

## Prerequisites

- [Docker Desktop](https://www.docker.com/products/docker-desktop/) (with WSL 2 backend on Windows)
- Git

---

## Getting Started (How to Run)

### 1. Clone the Repository

```bash
git clone https://github.com/ach-reihan/Temu-Dosen.git
cd Temu-Dosen
```

### 2. Configure Environment Files

Copy the root Docker environment template and set strong passwords:

```bash
cp .env.example .env
```

Edit `.env`:

```env
WEB_PORT=8081
DB_DATABASE=temudosen
DB_USERNAME=temudosen_app
DB_PASSWORD=your_strong_app_password
DB_ROOT_PASSWORD=your_strong_root_password
TUNNEL_TOKEN=
```

Ensure `src/.env` exists (copy from `src/.env.example` if needed) and configure it to match MariaDB and your local URL:

```env
APP_NAME=TemuDosen
APP_ENV=local
APP_DEBUG=false
APP_URL=http://127.0.0.1:8081
APP_LOCALE=id
APP_FALLBACK_LOCALE=id

DB_CONNECTION=mariadb
DB_HOST=db
DB_PORT=3306
DB_DATABASE=temudosen
DB_USERNAME=temudosen_app
DB_PASSWORD=your_strong_app_password
```

### 3. Build and Start the Stack

```bash
docker compose up -d --build
```

Check container status (wait until `db` shows `healthy`):

```bash
docker compose ps
```

### 4. Bootstrap Laravel & Database (First Time Only)

If `src/vendor/` or `APP_KEY` are not yet initialized:

```bash
docker compose exec app composer install
docker compose exec app php artisan key:generate
```

Run migrations and seed demo data:

```bash
docker compose exec app php artisan config:clear
docker compose exec app php artisan migrate --seed
```

*(To reset and re-seed all tables cleanly during development: `docker compose exec app php artisan migrate:fresh --seed`.)*

### 5. Access the Application

- **Web App:** `http://127.0.0.1:8081` (redirects to `/login`)
- **Health Check:** `http://127.0.0.1:8081/up`

---

## Demo Accounts

All seeded accounts use the password **`password`**:

| Role | Name | Email | NIM / NIP |
| :--- | :--- | :--- | :--- |
| **Admin** | Administrator TemuDosen | `admin@temudosen.test` | `ADM001` |
| **Dosen** | Dr. Budi Santoso, S.Kom., M.T. | `dosen1@temudosen.test` | `197905122005011002` |
| **Dosen** | Siti Rahmawati, S.T., M.Kom. | `dosen2@temudosen.test` | `198608242012122001` |
| **Dosen** | Hendra Wijaya, S.Kom., M.Cs. | `dosen3@temudosen.test` | `199003152019031005` |
| **Mahasiswa** | Ahmad Fauzan *(+4 others)* | `mhs1@temudosen.test` – `mhs5@temudosen.test` | `2310817110001` – `2310817110005` |

---

## Optional Services

### Cloudflare Tunnel (Public HTTPS)

Set `TUNNEL_TOKEN` in your root `.env` (and set `SESSION_SECURE_COOKIE=true` in `src/.env` when serving over HTTPS), then run:

```bash
docker compose --profile tunnel up -d
```

**Quick Tunnel fallback (no token required, temporary URL):**

```bash
docker run --rm --network temudosen_edge cloudflare/cloudflared:2026.12.2 tunnel --url http://web:80
```

### Portainer (Container Management UI)

```bash
docker compose --profile admin up -d
```

Available locally at `https://127.0.0.1:9443`.

---

## How to Stop the Services

Stop all running containers safely (preserves the `db_data` volume):

```bash
docker compose down
```

If you also started optional profiles (`tunnel` or `admin`):

```bash
docker compose --profile tunnel --profile admin down
```

> **Warning:** **NEVER** run `docker compose down -v` unless you intend to permanently wipe the MariaDB `db_data` volume.

To stop just one service temporarily (e.g., to test outage handling `UJ-10`):

```bash
docker compose stop db
docker compose start db
```

---

## Common Operations

### View Logs

```bash
docker compose logs -f
docker compose logs --tail 50 web app db
```

### Run Automated Tests

```bash
docker compose exec app php artisan test
```

### Database Backup & Restore

Create a compressed, verified backup in `./backups/` (retains the last 7 days):

```bash
docker compose exec -T db sh /scripts/backup.sh
```

Restore a backup into a **separate test database** (defaults to `temudosen_restore_test`):

```bash
docker compose exec -T db sh /scripts/restore.sh /backups/temudosen_YYYYMMDD_HHMMSS.sql.gz temudosen_restore_test
```

### Troubleshooting Tips

- **Slow responses on Windows (5–15s per page):** Docker bind-mounting `./src` from `C:\` into WSL 2 causes heavy filesystem overhead on `vendor/` and compiled views. Moving the project inside the WSL 2 filesystem (e.g., `~/projects/Temu-Dosen`) or storing `vendor/` in a named Docker volume significantly improves speed.
- **`504 Gateway Time-out`:** Check `docker compose logs --tail 50 web app` and `src/storage/logs/laravel.log` — a slow PHP exception/debug render over the Windows mount can exceed Nginx's 60s FastCGI timeout. Ensure `src/.env` points to `DB_CONNECTION=mariadb`, `DB_HOST=db`, and `APP_DEBUG=false`.
- **Nginx config check:** `docker compose exec web nginx -t`

---

## Documentation

Detailed specifications are available in [`docs/`](docs/):

- [`TECH_STACK_AND_INFRA.md`](docs/TECH_STACK_AND_INFRA.md) — Docker stack, network isolation, Nginx & tunnel config
- [`DATABASE_AND_DOMAIN.md`](docs/DATABASE_AND_DOMAIN.md) — Exact 5-table schema, `CHECK` constraints, booking lock & state machine
- [`FEATURES_AND_UI.md`](docs/FEATURES_AND_UI.md) — Functional requirements (`KF-01`–`KF-13`), routes & Indonesian UI guidelines
- [`TESTING_AND_SECURITY.md`](docs/TESTING_AND_SECURITY.md) — Security checklist and test plan (`UJ-01`–`UJ-15`)
- [`IMPLEMENTATION_ROADMAP.md`](docs/IMPLEMENTATION_ROADMAP.md) — Phased implementation checklist
