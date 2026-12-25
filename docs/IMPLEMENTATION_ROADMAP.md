# TemuDosen — Phased Implementation Roadmap

Use this checklist to track progress and guide AI Agents in **Antigravity IDE** step by step. Complete each phase in order and verify its exit criteria before moving to the next.

---

## Phase 1: Infrastructure & Laravel Bootstrap
**Goal:** Running multi-container Docker stack (`web`, `app`, `db`) with a fresh Laravel installation accessible at `http://127.0.0.1:8080`.

- [ ] Copy `.env.example` to `.env` and fill in database credentials.
- [ ] Build and start containers: `docker compose up -d --build`.
- [ ] Initialize Laravel inside `src/` (if not yet created):
  `docker compose exec app composer create-project laravel/laravel .`
- [ ] Configure `src/.env` to connect to `DB_HOST=db`, `DB_DATABASE=temudosen`, and `APP_LOCALE=id`.
- [ ] Configure `trustProxies(at: '*')` in `src/bootstrap/app.php`.
- [ ] **Exit Criteria:** `http://127.0.0.1:8080` displays the Laravel welcome page; `docker compose ps` shows `db` as `healthy`.

---

## Phase 2: Database Schema, Models & Demo Seeder
**Goal:** Exact 5-table MariaDB schema with constraints, Eloquent Models, and realistic Indonesian dummy data.

- [ ] Create migrations for `users`, `lecturer_profiles`, `schedules` (with `CHECK` constraints), `appointments` (with `UNIQUE (schedule_id, no_antrean)`), and `appointment_logs` (with `ON DELETE CASCADE`).
- [ ] Create Eloquent Models: `User` (override `getAuthPassword()` to return `password_hash`), `LecturerProfile`, `Schedule`, `Appointment`, `AppointmentLog`.
- [ ] Create `DatabaseSeeder` with 1 Admin, 3 Lecturers, 5 Students, and sample schedules/appointments.
- [ ] Run `docker compose exec app php artisan migrate:fresh --seed`.
- [ ] **Exit Criteria:** All 5 tables exist with exact column names; invalid `CHECK` constraint inserts are rejected by MariaDB.

> **AI Agent Prompt:** *"Read AGENTS.md and docs/DATABASE_AND_DOMAIN.md. Implement Phase 2: create the Laravel migrations, Eloquent models with relationships, and DatabaseSeeder."*

---

## Phase 3: Authentication, RBAC & Shared Layout
**Goal:** Working Login (Email or NIM/NIP), Student Registration, Logout, Role Middleware, and responsive Bootstrap 5 layouts.

- [ ] Implement `AuthController` (Login with `is_active` check, Student Registration, Logout, session regeneration).
- [ ] Create `EnsureUserHasRole` middleware and register alias `role` in `bootstrap/app.php`.
- [ ] Build base Blade layout (`resources/views/layouts/app.blade.php`) with Bootstrap 5, navy academic navbar (`#1B365D`), flash alerts, and role-specific navigation menus.
- [ ] Build Login (`auth/login.blade.php`), Register (`auth/register.blade.php`), and shared Profile (`profile/edit.blade.php`) views in Indonesian.
- [ ] **Exit Criteria:** All 3 roles can log in and are redirected to their respective dashboards; unauthorized cross-role URLs return `403`.

> **AI Agent Prompt:** *"Read AGENTS.md and docs/FEATURES_AND_UI.md. Implement Phase 3: AuthController, role middleware, Bootstrap 5 base layout, Login/Register, and Profile pages in Indonesian."*

---

## Phase 4: Core Domain & CRUD Modules (`KF-03` to `KF-13`)
**Goal:** Complete end-to-end user flows for Lecturer, Student, and Admin.

- [ ] **Core Service:** Implement `AppointmentService` (concurrency-safe `bookSlot()` with `lockForUpdate()`, dynamic `estimateTime()`, and strict `transitionStatus()` with automatic `appointment_logs`).
- [ ] **Lecturer Module:** Schedule CRUD (`ScheduleController`, `SchedulePolicy`), Queue Panel (`QueueController`), Approve/Reject (with reason), Call Next, Complete (with notes), and Consultation History.
- [ ] **Student Module:** Dashboard with active ticket, Lecturer Search, Reservation Form, My Tickets & History, Edit/Cancel/Delete `menunggu` appointments, and JSON polling endpoint (`/mahasiswa/api/tiket-status`).
- [ ] **Admin Module:** User + Lecturer Profile CRUD (`UserController`), All Schedules overview, and System Log viewer (`appointment_logs`).
- [ ] **Exit Criteria:** Full booking-to-completion flow works seamlessly on desktop and mobile; polling updates student ticket status automatically.

> **AI Agent Prompt:** *"Read AGENTS.md, docs/DATABASE_AND_DOMAIN.md, and docs/FEATURES_AND_UI.md. Implement Phase 4 starting with AppointmentService, then Lecturer, Student, and Admin modules."*

---

## Phase 5: Testing, Security Hardening & Cloudflare Tunnel
**Goal:** Pass `UJ-01` to `UJ-15`, verify backup/restore, and publish via HTTPS.

- [ ] Write Laravel Feature Tests (`tests/Feature/*`) covering `UJ-01` through `UJ-09` and run `php artisan test`.
- [ ] Add custom Indonesian `500` / `503` error Blade pages and set `APP_DEBUG=false`.
- [ ] Add `scripts/backup.sh` and `scripts/restore.sh`; test backup & restore to a separate DB.
- [ ] Configure `TUNNEL_TOKEN` in `.env` and start `docker compose --profile tunnel up -d`.
- [ ] Execute manual tests `UJ-10` to `UJ-14` (DB stop/start, `down/up`, mobile HTTPS, port isolation, ApacheBench 30 concurrent users) and capture screenshots for the UAS Report.
- [ ] **Exit Criteria:** All automated tests pass, public HTTPS works on mobile cellular data, and UAS Report placeholders are filled.