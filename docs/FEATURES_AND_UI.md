# Functional Requirements, RBAC & UI Specifications

This document maps all 13 functional requirements (`KF-01` to `KF-13`), role-based access rules, routes, and Indonesian UI wireframes from Chapter 3 of the UAS Report.

---

## 1. Functional Requirements Mapping

| Code | Feature | Actor | CRUD | Target Tables |
| :--- | :--- | :--- | :--- | :--- |
| **KF-01** | Student self-registration | Student | C | `users` |
| **KF-02** | Login (by Email or NIM/NIP), logout, session management | All Roles | R | `users` |
| **KF-03** | User management (create, view, update, toggle active, delete) | Admin | C, R, U, D | `users`, `lecturer_profiles` |
| **KF-04** | Edit own profile & change own password | All Roles | R, U | `users`, `lecturer_profiles` |
| **KF-05** | Manage consultation schedule slots | Lecturer | C, R, U, D | `schedules` |
| **KF-06** | Search lecturers (by name/expertise) & view available slots | Student | R | `users`, `lecturer_profiles`, `schedules` |
| **KF-07** | Submit reservation & receive digital queue ticket | Student | C | `appointments`, `appointment_logs` |
| **KF-08** | View active ticket, queue status, & consultation history | Student | R | `appointments` |
| **KF-09** | Edit topic, cancel, or delete `menunggu` appointment | Student | U, D | `appointments` |
| **KF-10** | Manage queue: approve, reject (with reason), call next, complete | Lecturer | R, U | `appointments` |
| **KF-11** | Fill consultation/revision notes | Lecturer | R, U | `appointments` |
| **KF-12** | Automatic audit logging on every status change | System | C, R | `appointment_logs` |
| **KF-13** | Admin monitoring dashboard & system log viewer | Admin | R | All tables |

---

## 2. Route Structure & RBAC Enforcement

Every route group MUST be protected by `auth` and `role:{role}` middleware, plus resource-level Laravel Policies.

* **Public / Guest:**
  * `GET /login`, `POST /login` (Rate-limited)
  * `GET /register`, `POST /register` (Student registration only; forces `role = 'mahasiswa'`)
  * `POST /logout` (Authenticated)
* **Student (`/mahasiswa/*`, middleware `role:mahasiswa`):**
  * `GET /mahasiswa/dashboard` — Active ticket card, quick lecturer search, recent history.
  * `GET /mahasiswa/dosen` — Search lecturers by `nama` or `bidang_keahlian`, view active slots.
  * `GET /mahasiswa/reservasi/{schedule}` & `POST /mahasiswa/reservasi/{schedule}` — Reservation form & booking.
  * `GET /mahasiswa/tiket` — Full active tickets & history (shows `catatan_dosen` for `selesai` and rejection reason for `ditolak`).
  * `PUT /mahasiswa/reservasi/{appointment}` — Edit topic/description (`menunggu` only).
  * `PATCH /mahasiswa/reservasi/{appointment}/batal` — Cancel (`menunggu` or `disetujui`).
  * `DELETE /mahasiswa/reservasi/{appointment}` — Delete (`menunggu` only).
  * `GET /mahasiswa/api/tiket-status` — JSON endpoint for periodic polling.
* **Lecturer (`/dosen/*`, middleware `role:dosen`):**
  * `GET /dosen/dashboard` — Today's summary & active queue shortcut.
  * `GET /dosen/jadwal`, `POST /dosen/jadwal`, `PUT /dosen/jadwal/{schedule}`, `PATCH /dosen/jadwal/{schedule}/tutup`, `DELETE /dosen/jadwal/{schedule}` — Schedule CRUD.
  * `GET /dosen/antrean` — Queue panel for selected/active slot.
  * `PATCH /dosen/antrean/{appointment}/setujui` — Approve.
  * `PATCH /dosen/antrean/{appointment}/tolak` — Reject (requires `catatan_dosen`).
  * `POST /dosen/antrean/{schedule}/panggil-berikutnya` — Call next `disetujui` appointment -> `berlangsung`.
  * `PATCH /dosen/antrean/{appointment}/selesai` — Complete & save `catatan_dosen`.
  * `GET /dosen/catatan` — History of completed consultations & notes.
* **Administrator (`/admin/*`, middleware `role:admin`):**
  * `GET /admin/dashboard` — System overview stats.
  * `Resource /admin/pengguna` — Full User + Lecturer Profile CRUD & activate/deactivate toggle.
  * `GET /admin/jadwal` — Read-only view of all schedules & reservations.
  * `GET /admin/log` — Filterable view of `appointment_logs`.
* **Shared Profile (`/profil`, middleware `auth`):**
  * `GET /profil`, `PUT /profil`, `PUT /profil/sandi`.

---

## 3. UI/UX & Indonesian Copy Guidelines

Follow a clean, academic navy-and-white palette (`#1B365D` primary navy, `#F8F9FA` light background, amber/orange highlights for active queue numbers) using **Bootstrap 5**.

* **Status Badge Colors & Indonesian Labels:**
  * `menunggu` -> Secondary/Gray (`Menunggu`)
  * `disetujui` -> Success/Green (`Disetujui`)
  * `berlangsung` -> Warning/Orange (`Sedang Berlangsung`)
  * `selesai` -> Primary/Blue or Teal (`Selesai`)
  * `ditolak` -> Danger/Red (`Ditolak`)
  * `dibatalkan` -> Dark/Muted (`Dibatalkan`)
* **Queue Ticket Format:** Display queue numbers prominently (e.g., `A-03` or `04`), along with Lecturer Name, Date, Time, Room, `"Antrean di depan Anda: X"`, and `"Perkiraan jam temu: HH:MM"`.
* **Periodic Polling (Near Real-Time):**
  * On Student Dashboard / Tiket Saya and Lecturer Queue Panel, use `setInterval` (every 5–10 seconds) with `fetch()` to refresh queue status badges, remaining quota, and estimated time without full page reloads.
* **Mobile Responsiveness:**
  * All tables must be wrapped in `.table-responsive` or stacked into single-column cards on mobile viewports (`< 768px`), matching Wireframe 3.10.