# Security Checklist & Testing Verification Plan

This document specifies the security controls (Chapter 3.10) and the 15 mandatory application test scenarios (`UJ-01` to `UJ-15`, Chapter 4.3.3) that must pass before the UAS demonstration.

---

## 1. Security Implementation Checklist

1. **Authentication & Sessions:**
   * Password hashing: Bcrypt (`Hash::make()` / `password_hash()`), minimum 8 characters on registration/update.
   * Session cookies: `SESSION_HTTP_ONLY=true`, `SESSION_SAME_SITE=lax`, and `SESSION_SECURE_COOKIE=true` when behind HTTPS.
   * Regenerate session ID on login (`$request->session()->regenerate()`) and invalidate on logout (`$request->session()->invalidate()`).
   * Inactive users (`is_active = 0`) MUST be blocked from logging in with message `"Akun Anda tidak aktif. Hubungi administrator."`.
2. **Authorization (RBAC & Ownership):**
   * Enforce role middleware on all routes.
   * Enforce Laravel Policies on every resource action (a student cannot view/edit another student's appointment; a lecturer cannot edit/delete another lecturer's schedule or queue).
   * Unauthorized access returns HTTP `403`.
3. **Input Validation & Injection Protection:**
   * Validate all inputs via Laravel Form Requests (required fields, valid email format, `max:150` on `topik`, time range checks).
   * Escape all Blade output (`{{ }}`) to neutralize XSS payloads like `<script>alert(1)</script>`.
   * Use Eloquent/PDO bindings exclusively to prevent SQL Injection (`' OR '1'='1`).
   * Enforce CSRF tokens on all state-changing requests.
4. **Error Handling:**
   * Set `APP_DEBUG=false` for demo.
   * Provide a friendly custom `503` / `500` Blade error page in Indonesian (`"Layanan sedang mengalami gangguan. Silakan coba beberapa saat lagi."`) so database outages (`UJ-10`) never leak credentials or stack traces.

---

## 2. Automated & Manual Test Plan (`UJ-01` – `UJ-15`)

AI Agents should implement automated Laravel Feature Tests (`tests/Feature/*`) covering `UJ-01` through `UJ-09`.

| Code | Test Scenario | Expected Result | Verification Method |
| :--- | :--- | :--- | :--- |
| **UJ-01** | Schedule CRUD by Lecturer | Create/Read/Update/Delete succeed; deleting a slot with existing appointments is blocked. | Feature Test + Manual |
| **UJ-02** | Reservation CRUD by Student | Create/Edit topic/Delete succeed for `menunggu`; editing/deleting non-`menunggu` is blocked. | Feature Test + Manual |
| **UJ-03** | User CRUD by Admin | Create/Edit/Deactivate/Delete succeed; deleting a user with history is blocked (`RESTRICT`). | Feature Test + Manual |
| **UJ-04** | Input Validation & XSS | Empty forms, invalid email, oversized text, and `<script>` tags are rejected or safely escaped. | Feature Test + Manual |
| **UJ-05** | SQL Injection | Entering `' OR '1'='1` in login and lecturer search fails safely with zero data leakage. | Feature Test + Manual |
| **UJ-06** | RBAC & Ownership | Student opening `/dosen/*` or Lecturer editing another Lecturer's slot returns `403`. | Feature Test + Manual |
| **UJ-07** | Auth & Rate Limiting | Repeated failed logins hit HTTP `429`; protected pages redirect to `/login` after logout. | Feature Test + `curl` |
| **UJ-08** | Concurrency / Last Quota | Two (or 30) students booking the last quota simultaneously: exact quota succeeds, no duplicate `no_antrean`. | Concurrency Test Script |
| **UJ-09** | Status State Machine | Valid transitions succeed & create `appointment_logs`; invalid transitions (e.g., `menunggu` -> `selesai`) are rejected. | Feature Test |
| **UJ-10** | Database Outage Recovery | `docker compose stop db` shows friendly error (no stack trace); `start db` restores service. | Manual Docker Test |
| **UJ-11** | Data Persistence | `docker compose down` then `up -d` preserves all users, schedules, and appointments in `db_data`. | Manual Docker Test |
| **UJ-12** | Public Mobile HTTPS | Opening public Cloudflare Tunnel URL on mobile cellular data loads via valid HTTPS without warnings. | Manual Mobile Test |
| **UJ-13** | Network Isolation | Accessing host LAN IP on ports `8080` or `3306` from another device is refused. | Manual Network Test |
| **UJ-14** | Load Test (30 Users) | `ab -n 300 -c 30 http://127.0.0.1:8080/login` achieves average response time `<= 3s` with zero `5xx` errors. | ApacheBench (`ab`) |
| **UJ-15** | UAT / SUS Questionnaire | Usability survey distributed to lecturers & students achieves target acceptance (`>= 80%`). | Manual Survey |

---

## 3. Demo Database Seeder (`DatabaseSeeder.php`)

To speed up testing and UAS live demonstration, create a seeder with realistic Indonesian dummy data:
* **1 Admin:** `admin@temudosen.test` (NIM/NIP: `ADM001`)
* **3 Lecturers** (with `lecturer_profiles`): e.g., `dosen1@temudosen.test`, `dosen2@temudosen.test`, `dosen3@temudosen.test`
* **5 Students:** e.g., `mhs1@temudosen.test` to `mhs5@temudosen.test`
* **Sample Schedules & Appointments** across different statuses (`menunggu`, `disetujui`, `selesai`, `ditolak`) so screenshots and live demos look immediately populated.