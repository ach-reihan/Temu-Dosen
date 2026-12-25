# TemuDosen — AI Agent & Contributor Master Guidelines

This document is the **Single Source of Truth** for all AI Agents (Antigravity IDE) and human contributors working on the **TemuDosen** project. Read this file and all linked documents in `/docs` before generating or modifying any code.

---

## 1. Project Overview
**TemuDosen** is a web-based Software as a Service (SaaS) application for managing lecturer consultation schedules, student appointment reservations, digital queue tickets, and consultation notes. It is deployed as a multi-container **Docker** stack behind **Cloudflare Tunnel**.

* **Target Environment:** Single-tenant MVP for the Information Technology Study Program, Universitas Lambung Mangkurat.
* **Team Collaboration Model:** Contributors are not restricted to specific roles; any contributor or AI Agent may work on Infrastructure, Backend, Frontend, or QA tasks as long as these guidelines are strictly followed.

---

## 2. Language & Naming Conventions (STRICT)

1. **Documentation & Codebase — ENGLISH ONLY:**
   * All PHP classes, Models, Controllers, Services, Policies, FormRequests, Middleware, Blade component names, CSS classes, JS functions, route names, variable names, and code comments **MUST be in English**.
   * Example: `AppointmentController`, `QueueService`, `StoreScheduleRequest`, `resources/views/student/dashboard.blade.php`.
2. **User Interface (UI) & Displayed Text — INDONESIAN ONLY:**
   * All visible text on web pages—including page titles, navigation menus, buttons, form labels, placeholders, status badges, flash alerts, validation error messages, and empty states—**MUST be in natural, formal Indonesian** matching the UAS Report wireframes.
   * Example: Button `"Kirim Pengajuan"`, Status `"Sedang Berlangsung"`, Validation `"Topik bimbingan wajib diisi."`.
3. **Database Schema Identifiers — REPORT-ALIGNED (HYBRID):**
   * To maintain 100% compatibility with the UAS Report ERD, `01_skema.sql`, and database design tests, **keep the exact table names, column names, and ENUM values** defined in `docs/DATABASE_AND_DOMAIN.md` (e.g., `no_antrean`, `jam_mulai`, `catatan_dosen`, `'menunggu'`, `'disetujui'`).
   * Map these cleanly inside Laravel Eloquent Models and accessors.

---

## 3. Architecture & Coding Standards (Laravel + PHP 8.4)

* **Framework:** Laravel (latest stable version compatible with PHP 8.4) running on `php:8.4-fpm`.
* **Pattern:** Standard Laravel MVC + **Service Layer** for complex business logic.
  * Keep Controllers thin. Delegate queue booking, quota locking, status transitions, and estimation calculations to dedicated Service classes (e.g., `app/Services/AppointmentService.php`).
  * Use **Form Request** classes (`app/Http/Requests/*`) for all input validation and custom Indonesian error messages.
  * Use **Laravel Policies** (`app/Policies/*`) and **Role Middleware** (`app/Http/Middleware/EnsureUserHasRole.php`) for strict server-side RBAC and resource ownership checks.
* **Frontend:** Server-rendered **Laravel Blade** templates with **Bootstrap 5** and vanilla **JavaScript (Fetch API)** for periodic queue status polling. Do NOT introduce heavy SPA frameworks (React/Vue/Inertia) unless explicitly requested.
* **Security First:**
  * Always use Eloquent ORM or Query Builder parameterized bindings. Never concatenate raw user input into SQL.
  * Always escape output in Blade using `{{ $variable }}`. Never use `{!! !!}` for user-generated content.
  * Always include `@csrf` in every HTML form and send `X-CSRF-TOKEN` in Fetch API POST/PUT/DELETE requests.
  * Never expose stack traces or database errors to users (`APP_DEBUG=false` in production/demo).

---

## 4. Reference Documents

Always consult these specifications before implementing a feature:
1. `docs/TECH_STACK_AND_INFRA.md` — Docker Compose, Nginx, PHP-FPM, MariaDB, Cloudflare Tunnel, and Backup setup.
2. `docs/DATABASE_AND_DOMAIN.md` — Exact ERD, SQL constraints, Eloquent models, status state machine, and concurrency locking rules.
3. `docs/FEATURES_AND_UI.md` — Functional requirements (`KF-01` to `KF-13`), RBAC CRUD matrix, routes, polling endpoints, and UI wireframes.
4. `docs/TESTING_AND_SECURITY.md` — Security checklist and verification plan (`UJ-01` to `UJ-15`).

---

## 5. AI Agent Workflow Rules
* **Before coding:** State which requirement (`KF-xx` or `UJ-xx`) you are implementing and verify the exact database column names in `docs/DATABASE_AND_DOMAIN.md`.
* **After coding:** Write or update Laravel Feature Tests (`tests/Feature/*`) covering the happy path, validation errors, and unauthorized access (`403`).
* **Never commit secrets:** Never hardcode database passwords, `APP_KEY`, or `TUNNEL_TOKEN`. Use `.env.example` as a template and keep `.env` in `.gitignore`.