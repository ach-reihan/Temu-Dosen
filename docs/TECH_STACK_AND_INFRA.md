# Tech Stack & Virtual Infrastructure Specification

This document defines the exact software stack, Docker container architecture, networking, and deployment procedures for **TemuDosen**, aligned with Chapter 3.9 and Chapter 4 of the UAS Report.

---

## 1. Technology Stack

| Layer | Technology | Version / Notes | Purpose |
| :--- | :--- | :--- | :--- |
| **Backend Framework** | **Laravel** (PHP) | Laravel 11.x / 12.x on **PHP 8.4-FPM** | MVC routing, Eloquent ORM, Auth, RBAC Policies, CSRF, Validation. |
| **Frontend** | **Laravel Blade + Bootstrap 5 + Vanilla JS** | Bootstrap 5.3, Fetch API | Responsive UI (desktop & mobile) and periodic queue status polling. |
| **Database** | **MariaDB** | `mariadb:11.4` (InnoDB) | Persistent relational storage, ACID transactions, row-level locking. |
| **Web Server** | **Nginx** | `nginx:1.28-alpine` | Serves static assets, proxies PHP to `app:9000`, rate-limits login. |
| **Virtualization** | **Docker Desktop + Docker Compose** | WSL 2 Linux VM backend on Windows | OS-level containerization, reproducible environment. |
| **Public Access** | **Cloudflare Tunnel** | `cloudflare/cloudflared:2026.12.2` | Outbound-only HTTPS tunnel; zero open inbound ports on router. |
| **Testing** | **PHPUnit / Pest, curl, ApacheBench** | Built-in Laravel tests + `ab` | Functional, concurrency, security, and load testing (30 concurrent users). |

---

## 2. Docker Architecture & Resource Limits

All services are defined in a single `compose.yaml` file at the project root.

### 2.1 Services & Resource Allocation
| Service | Image | CPU Limit | Memory Limit | Restart Policy | Role |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `web` | `nginx:1.28-alpine` | `0.50` | `128M` | `unless-stopped` | Entrypoint (`127.0.0.1:8080:80`), static files, FastCGI to `app:9000`, login rate-limit. |
| `app` | Custom `php:8.4-fpm` | `1.00` | `512M` | `unless-stopped` | Runs Laravel application. Must include `pdo_mysql`, `mbstring`, `bcmath`, `intl`, `opcache`, `zip`. |
| `db` | `mariadb:11.4` | `1.00` | `768M` | `unless-stopped` | Persistent database using named volume `db_data`. Includes `healthcheck`. |
| `cloudflared` | `cloudflare/cloudflared:2026.12.2` | — | — | `unless-stopped` | Runs under `profiles: ["tunnel"]`. Connects to `http://web:80`. |

### 2.2 Dual-Network Isolation
To prevent internet-facing containers from reaching the database directly:
* **`edge` network:** Standard bridge (`172.28.10.0/24`) with outbound internet access.
  * Members: `cloudflared`, `web`.
* **`backend` network:** Internal bridge (`internal: true` — **NO internet access**).
  * Members: `web`, `app`, `db`.

> **Security Rule:** `web` (Nginx) is the **only** bridge between `edge` and `backend`. `db` port `3306` MUST NOT be published to the host. `web` port `8080` MUST bind strictly to `127.0.0.1:8080:80`.

---

## 3. Nginx Configuration Requirements (`docker/nginx/default.conf`)

1. **Laravel Front Controller:**
   * Document root must point to `/var/www/html/public`.
   * Route all non-file requests to `/index.php?$query_string`.
2. **Real IP Extraction (Cloudflare):**
   * Because all public traffic arrives from the `cloudflared` container IP, configure `real_ip_header CF-Connecting-IP;` (and `set_real_ip_from 172.28.10.0/24;`) so rate-limiting applies to the actual client IP, not the tunnel container.
3. **Login Rate Limiting:**
   * Define `limit_req_zone $binary_remote_addr zone=login_limit:10m rate=10r/m;`
   * Apply `limit_req zone=login_limit burst=5 nodelay;` on `POST /login` (returning HTTP `429`).
4. **Laravel Trusted Proxies:**
   * In Laravel (`bootstrap/app.php`), configure `$middleware->trustProxies(at: '*')` so Laravel correctly detects `HTTPS` and client IPs behind Cloudflare Tunnel and Nginx.

---

## 4. Recommended Repository Structure

```text
temudosen/
├── AGENTS.md                   # AI Agent master rules
├── compose.yaml                # Docker Compose definition
├── .env.example                # Environment template (no real secrets)
├── docs/                       # Technical documentation (this folder)
├── docker/
│   ├── nginx/
│   │   └── default.conf        # Nginx vhost + rate limiting
│   └── php/
│       ├── Dockerfile          # PHP 8.4-FPM + Composer + extensions
│       └── php.ini             # Custom PHP limits & security settings
├── scripts/
│   ├── backup.sh               # Compressed mariadb-dump backup script
│   └── restore.sh              # Restore script to separate test DB
├── backups/                    # Local host backup destination (.gitignored)
└── src/                        # Laravel application root (or root directory)
    ├── app/
    ├── database/
    ├── public/
    ├── resources/views/
    ├── routes/
    └── tests/
```

---

## 5. Deployment & Backup Operations

* **Start Local Stack:** `docker compose up -d --build`
* **Start Public Tunnel:** `docker compose --profile tunnel up -d`
* **Quick Tunnel (Demo Fallback):**
  `docker run --rm --network temudosen_edge cloudflare/cloudflared:2026.12.2 tunnel --url http://web:80`
* **Daily Backup:** `docker compose exec -T db sh /scripts/backup.sh` (runs `mariadb-dump`, compresses to `.sql.gz`, retains 7 days).
* **Stop Safely:** `docker compose down` (**NEVER** use `-v`, as it destroys `db_data`).