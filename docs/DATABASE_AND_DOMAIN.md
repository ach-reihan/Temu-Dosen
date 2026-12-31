# Database Schema & Business Domain Specification

This document defines the exact relational database schema (MariaDB 11.4, InnoDB) and core business rules for **TemuDosen**. All table names, column names, constraints, and state transitions **MUST** match this specification.

---

## 1. Database Schema (6 Tables — Multi-Tenant SaaS)

> **Important for Laravel:** Use Laravel Migrations that produce this exact schema, including raw `CHECK` constraints and explicit `ON DELETE` rules. Disable Laravel's default `updated_at` on tables that do not have it (`const UPDATED_AT = null;`).

### 1.0 `tenants`
| Column | Type | Constraints | Notes |
| :--- | :--- | :--- | :--- |
| `id` | `INT UNSIGNED` | PK, AUTO_INCREMENT | Primary key. |
| `kode` | `VARCHAR(30)` | NOT NULL, UNIQUE | Unique study program / institution code (e.g., `TI-ULM`, `TE-ULM`). |
| `nama` | `VARCHAR(150)` | NOT NULL | Study program / institution display name. |
| `slug` | `VARCHAR(100)` | NOT NULL, UNIQUE | URL-safe tenant identifier. |
| `fakultas_institusi` | `VARCHAR(150)` | NULL | Optional faculty and university name. |
| `is_active` | `TINYINT(1)` | NOT NULL, DEFAULT `1` | Active flag; inactive tenants block login and active sessions. |
| `created_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP | No `updated_at` column. |

### 1.1 `users`
| Column | Type | Constraints | Notes |
| :--- | :--- | :--- | :--- |
| `id` | `INT UNSIGNED` | PK, AUTO_INCREMENT | Primary key. |
| `tenant_id` | `INT UNSIGNED` | FK -> `tenants.id`, NOT NULL, INDEX | Isolates every user to a single tenant. `ON DELETE RESTRICT`. |
| `nama` | `VARCHAR(100)` | NOT NULL | Full name. |
| `nim_nip` | `VARCHAR(30)` | NOT NULL, UNIQUE | Student NIM or Lecturer NIP/NIDN. |
| `email` | `VARCHAR(100)` | NOT NULL, UNIQUE | Login email. |
| `no_wa` | `VARCHAR(20)` | NULL | Optional WhatsApp number. |
| `password_hash` | `VARCHAR(255)` | NOT NULL | Bcrypt hash. **Override `getAuthPassword()` in `User` model to return `$this->password_hash`.** |
| `role` | `ENUM` | `'admin','dosen','mahasiswa'` | User role. |
| `is_active` | `TINYINT(1)` | NOT NULL, DEFAULT `1` | Active flag; inactive users cannot log in. |
| `created_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP | No `updated_at` column. |

### 1.2 `lecturer_profiles`
| Column | Type | Constraints | Notes |
| :--- | :--- | :--- | :--- |
| `id` | `INT UNSIGNED` | PK, AUTO_INCREMENT | Primary key. |
| `user_id` | `INT UNSIGNED` | FK -> `users.id`, UNIQUE | 1:1 relation. `ON DELETE RESTRICT`. |
| `nidn` | `VARCHAR(20)` | NULL | National Lecturer ID. |
| `bidang_keahlian` | `VARCHAR(150)` | NULL | Expertise area (searchable). |
| `ruang_kerja` | `VARCHAR(100)` | NULL | Office room location. |

### 1.3 `schedules`
| Column | Type | Constraints | Notes |
| :--- | :--- | :--- | :--- |
| `id` | `INT UNSIGNED` | PK, AUTO_INCREMENT | Primary key. |
| `lecturer_id` | `INT UNSIGNED` | FK -> `users.id` | `ON DELETE RESTRICT`. |
| `tanggal` | `DATE` | NOT NULL | Consultation date. |
| `jam_mulai` | `TIME` | NOT NULL | Start time. |
| `jam_selesai` | `TIME` | NOT NULL | End time. |
| `lokasi` | `VARCHAR(100)` | NOT NULL | Meeting location. |
| `durasi_menit` | `TINYINT UNSIGNED` | NOT NULL, DEFAULT `15` | Minutes per student. |
| `kuota` | `TINYINT UNSIGNED` | NOT NULL | Max students allowed. |
| `status` | `ENUM` | `'aktif','tutup'`, DEFAULT `'aktif'` | Schedule status. |
| `created_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP | No `updated_at` column. |

**Mandatory Table-Level `CHECK` Constraints on `schedules`:**
1. `jam_selesai > jam_mulai`
2. `durasi_menit > 0 AND kuota > 0`
3. `(kuota * durasi_menit) <= TIMESTAMPDIFF(MINUTE, jam_mulai, jam_selesai)`

### 1.4 `appointments`
| Column | Type | Constraints | Notes |
| :--- | :--- | :--- | :--- |
| `id` | `INT UNSIGNED` | PK, AUTO_INCREMENT | Primary key. |
| `schedule_id` | `INT UNSIGNED` | FK -> `schedules.id` | `ON DELETE RESTRICT`. |
| `student_id` | `INT UNSIGNED` | FK -> `users.id` | `ON DELETE RESTRICT`. |
| `no_antrean` | `SMALLINT UNSIGNED` | NOT NULL | Sequential per slot. **UNIQUE `(schedule_id, no_antrean)`**. |
| `topik` | `VARCHAR(150)` | NOT NULL | Consultation topic. |
| `deskripsi` | `TEXT` | NULL | Short description. |
| `status` | `ENUM` | `'menunggu','disetujui','berlangsung','selesai','ditolak','dibatalkan'` | Default `'menunggu'`. |
| `catatan_dosen` | `TEXT` | NULL | Consultation notes OR rejection reason. |
| `created_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP | Creation time. |
| `updated_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP | Last update time. |

### 1.5 `appointment_logs`
| Column | Type | Constraints | Notes |
| :--- | :--- | :--- | :--- |
| `id` | `INT UNSIGNED` | PK, AUTO_INCREMENT | Primary key. |
| `appointment_id` | `INT UNSIGNED` | FK -> `appointments.id` | **`ON DELETE CASCADE`** (allows deleting `menunggu` appointments cleanly). |
| `status_lama` | `VARCHAR(20)` | NULL | `NULL` or empty string on initial creation. |
| `status_baru` | `VARCHAR(20)` | NOT NULL | New status. |
| `changed_by` | `INT UNSIGNED` | FK -> `users.id` | `ON DELETE RESTRICT`. |
| `created_at` | `TIMESTAMP` | DEFAULT CURRENT_TIMESTAMP | No `updated_at` column. |

---

## 2. Core Business Rules & Domain Logic

### 2.1 Concurrency-Safe Booking (`AppointmentService::bookSlot`)
To pass the 30-concurrent-users race condition test (`UJ-08` / `R-05`), booking **MUST** execute inside a `DB::transaction()`:
1. Lock the schedule row: `Schedule::where('id', $scheduleId)->lockForUpdate()->firstOrFail();`
2. Verify `$schedule->status === 'aktif'`.
3. Verify the student does **not** already have an active appointment (`status IN ('menunggu', 'disetujui', 'berlangsung')`) on this `schedule_id`.
4. Count active appointments on this slot (`status IN ('menunggu', 'disetujui', 'berlangsung', 'selesai')`). If `count >= $schedule->kuota`, throw a domain exception (`"Kuota slot ini sudah penuh."`).
5. Compute next queue number: `MAX(no_antrean) + 1` (or `1` if none). **Never reuse numbers** from rejected or cancelled appointments.
6. Insert into `appointments` with `status = 'menunggu'`.
7. Insert initial audit record into `appointment_logs` (`status_lama = null`, `status_baru = 'menunggu'`, `changed_by = $studentId`).

### 2.2 Dynamic Queue Time Estimation
When an earlier queue number is cancelled or rejected, later students move up automatically:
* **Formula:** `estimated_time = schedule.jam_mulai + (active_ahead_count * schedule.durasi_menit)`
* Where `active_ahead_count` is the count of appointments in the same `schedule_id` with `no_antrean < current.no_antrean` AND `status IN ('menunggu', 'disetujui', 'berlangsung', 'selesai')`.
* *Example:* Slot starts at `09:00`, `durasi_menit = 15`. Student #6 has 4 active queues ahead (because #2 was cancelled). Estimated time = `09:00 + (4 * 15 min) = 10:00`.

### 2.3 Strict Status State Machine
All status transitions MUST be validated by `AppointmentService::transitionStatus()`. Invalid transitions MUST be rejected with HTTP `422` or `403`.

| Current Status | Allowed Next Statuses | Allowed Actor(s) | Requirements |
| :--- | :--- | :--- | :--- |
| `menunggu` | `disetujui` | Lecturer (owner) | — |
| `menunggu` | `ditolak` | Lecturer (owner) | Rejection reason **required** (stored in `catatan_dosen`). |
| `menunggu` | `dibatalkan` | Student (owner) | — |
| `disetujui` | `berlangsung` | Lecturer (owner) | Triggered via "Panggil Antrean Berikutnya" or row action. |
| `disetujui` | `dibatalkan` | Student or Lecturer | — |
| `berlangsung` | `selesai` | Lecturer (owner) | Consultation notes stored in `catatan_dosen`. |
| `selesai`, `ditolak`, `dibatalkan` | *(None — Terminal)* | — | Reject any further status change. |

Every successful transition MUST insert a row into `appointment_logs` within the same transaction.

### 2.4 Deletion Rules
* **Schedules:** Cannot be deleted if any `appointments` exist for that `schedule_id`. UI must switch the `"Hapus"` button to `"Tutup"` (`status = 'tutup'`).
* **Appointments:** Students can only edit (`topik`, `deskripsi`) or hard-delete an appointment while `status === 'menunggu'`. Deleting cascades to `appointment_logs`.
* **Tenants:** Cannot be deleted if any `users` belong to that `tenant_id` (`ON DELETE RESTRICT`). Deactivate the tenant (`is_active = 0`) instead to suspend access cleanly.
* **Users:** Admins can only delete users within their own tenant who have no related schedules, appointments, or logs (`ON DELETE RESTRICT`). Otherwise, Admin must deactivate them (`is_active = 0`).