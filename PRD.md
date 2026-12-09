# Product Requirements Document (PRD): SIMPJ v2 — SMKN 4

**Product Name:** SIMPJ v2 (*Sistem Informasi Manajemen Pembelajaran & Jurnal*)  
**Organization:** SMKN 4  
**Document Type:** Reverse-Engineered & Canonical PRD (Grounded in Laravel Repository Implementation)  
**Target Scale:** 36 Class Groups (*Rombel*), max. 40 students/class (~1,440 students), ~75 teachers  
**Tech Stack:** PHP ^8.3, Laravel 13, Blade + Tailwind CSS 4 + Vite 8, `spatie/laravel-permission`, `spatie/laravel-activitylog`, `phpoffice/phpspreadsheet`

---

## 1. Executive Summary & Product Scope

SIMPJ v2 is an internal school operations web application designed for SMKN 4 to digitize, monitor, and govern daily classroom attendance, block-scheduled teacher learning journals, weekly homeroom cross-checks, curriculum leadership validation, and bulk academic master data administration.

### 1.1 Core Product Pillars
1. **Daily Attendance Accountability:** One daily attendance sheet per class group (*rombel*) per effective school day, automatically assigned to the first-period teacher with a deterministic fallback chain and formal legalization (*Legalisir / Sah*).
2. **Weekly Homeroom Cross-Check:** Homeroom teachers (*Wali Kelas*) review Mon–Fri attendance sheets weekly to finalize and lock records or return them for revision.
3. **Block-Schedule Teaching Journals & Waka Validation:** Teachers record instructional delivery, substitute teaching, or teacher absences per scheduled block; Curriculum Vice Principals / Principals (*Waka/Kepsek*) review and lock or return signed journals.
4. **Tamper-Evident Governance & Auditability:** Every legalization, cross-check, validation, and return writes an immutable, append-only `signoff_logs` entry containing a SHA-256 `content_hash`, actor snapshot, role, IP address, and optional/mandatory notes, complemented by Spatie Activitylog records.
5. **Safe Master Data & Excel Staging Import:** Administrators manage academic structure, personnel, students, subjects, and conflict-checked block schedules either manually or via a preview-then-confirm Excel/CSV staging pipeline that never deletes unlisted records.

### 1.2 Explicit Scope Boundaries
- **In Scope:** Authenticated web portal for staff (`admin`, `waka_kepsek`, `guru`, `wali_kelas`), 4-KPI monitoring dashboard, attendance & journal workflows, correction request unlocking, audit logs, master data CRUD with soft deletes, and Excel bulk import.
- **Out of Scope (Explicitly Excluded in v2):** Student user accounts, student self-service login, student learning journals, and public/unauthenticated portals.

---

## 2. User Personas, Roles & Access Control (RBAC)

SIMPJ v2 uses a **hybrid RBAC model** built on `spatie/laravel-permission` (`web` guard) with **4 roles**. A single `User` account can hold multiple roles simultaneously (e.g., a teacher who is also a homeroom teacher, or a Waka who teaches classes).

### 2.1 Role Assignment Architecture
| Role Identifier | Display Name | Assignment Mechanism | Sync Trigger |
|---|---|---|---|
| `admin` | Administrator SIMPJ | **Manual** via `/admin/users` | Admin creates/updates user |
| `waka_kepsek` | Waka Kurikulum / Kepala Sekolah | **Manual** via `/admin/users` | Admin creates/updates user |
| `guru` | Guru Pengajar | **Automatic** via `RoleSyncService` | `TeacherObserver` when an active `Teacher` is linked to `user_id` (removed if unlinked, deactivated, or soft-deleted) |
| `wali_kelas` | Wali Kelas (Homeroom Teacher) | **Automatic** via `RoleSyncService` | `ClassGroupObserver` & `TeacherObserver` when an active `Teacher` is assigned as `homeroom_teacher_id` on at least one active `ClassGroup` |

> **Primary Role Resolution for Sign-off Logs:** When a multi-role user performs a sign-off action, `SignoffService` records the highest-priority role in the order: `waka_kepsek` > `wali_kelas` > `guru` > `admin` (except weekly reviews prioritize `wali_kelas` and journal validations prioritize `waka_kepsek`).

### 2.2 User Personas

#### 1. Administrator (`admin`)
- **Profile:** School IT/TU staff responsible for academic setup, data hygiene, scheduling, and user access.
- **Goals:** Configure academic years, semesters, programs, and holidays; maintain teachers, classes, students, subjects, and conflict-free schedules; bulk-import spreadsheet data safely; manage staff accounts and manual roles; assist operationally as fallback approver/signer.
- **Key Capabilities:** Full access to all `/admin/*` routes, plus full visibility and override/approval rights across attendance, weekly reviews, journal validation, correction decisions, and audit logs.

#### 2. Waka Kurikulum / Kepala Sekolah (`waka_kepsek`)
- **Profile:** Academic leadership monitoring instructional compliance and attendance health across SMKN 4.
- **Goals:** Monitor daily KPIs and unfilled journals/unassigned schedules; validate or return signed teacher journals; review and decide correction requests on locked documents; override responsible attendance teachers when operational exceptions occur; inspect sign-off and activity audit trails.
- **Key Capabilities:** Global scope across all classes and schedules; exclusive operational governance (alongside `admin`) on `/journals/validation`, `/journals/{journal}/validate`, `/corrections/{correctionRequest}/decide`, `/attendance/daily/{dailyAttendance}/override-responsible`, and `/logs`.

#### 3. Guru Pengajar (`guru`)
- **Profile:** Subject teacher linked to a `teachers` master record (`user_id`).
- **Goals:** Fill and legalize daily student attendance when assigned as the responsible first-period teacher; record and legalize teaching journals for scheduled blocks (including substitute or absent sessions); request corrections if a locked document needs revision; view personal daily schedule and semester attendance recaps.
- **Key Capabilities:** Scoped view of own schedules/journals (plus unassigned schedules); edit/sign daily attendance only when resolved as `responsible_teacher_id` (or homeroom teacher); submit correction requests and track own submitted requests.

#### 4. Wali Kelas (`wali_kelas`)
- **Profile:** Active teacher assigned as `homeroom_teacher_id` for one or more active class groups.
- **Goals:** Cross-check Mon–Fri daily attendance sheets for their assigned class group(s) every week; approve and lock the week's attendance (`final`) or send it back (`needs_correction`) with notes; step in to edit/sign daily attendance for their homeroom class if needed.
- **Key Capabilities:** Inherits `guru` capabilities plus access to `/attendance/weekly` and `/attendance/weekly/{weeklyReview}/decide` scoped strictly to their own homeroom class group(s), plus ability to edit/sign daily attendance for their own class group (with `sign_on_behalf` logging when signing for another responsible teacher).

#### 5. Guest (Unauthenticated)
- **Access:** Restricted strictly to `/login` (`GET`/`POST`) and `/up` health check. All other routes redirect to `/login`.

### 2.3 Role-to-Feature Access Matrix

| Feature / Module | `guru` | `wali_kelas` | `waka_kepsek` | `admin` |
|---|:---:|:---:|:---:|:---:|
| Login / Logout & Session | Yes | Yes | Yes | Yes |
| Dashboard KPI & Alerts | View (own schedule + global KPIs) | View (+ pending weekly badge) | View (+ validation & correction badges) | View (+ admin schedule link) |
| Daily Attendance List & Detail | View all classes; Edit/Sign if Responsible Teacher | View all; Edit/Sign if Responsible or Homeroom Teacher | View all; Edit/Sign (`on_behalf`); Override PJ | View all; Edit/Sign (`on_behalf`); Override PJ |
| Weekly Attendance Cross-Check | No (403) | Own homeroom class(es) only | All classes | All classes |
| Semester Attendance Recap | View all classes | View all classes | View all classes | View all classes |
| Teacher Journals (List, Edit, Sign) | Own + unassigned schedules | Own + unassigned schedules | All schedules; Sign (`on_behalf`) | All schedules; Sign (`on_behalf`) |
| Journal Validation Queue & Decide | No (403) | No (403) | Yes (Validate / Return) | Yes (Validate / Return) |
| Correction Requests | Submit; View own | Submit; View own | Submit; View all; Approve/Reject | Submit; View all; Approve/Reject |
| Sign-off & Activity Audit Logs | No (403) | No (403) | View | View |
| Master Data & Excel Imports (`/admin/*`) | No (403) | No (403) | No (403) | Full Access |

---

## 3. Complete Route Specification

All application routes are defined in `routes/web.php` (60 routes) plus the Laravel health endpoint in `bootstrap/app.php` (1 route).

### 3.1 Entry, Health & Authentication
| Method | URI | Route Name | Controller `@action` | Middleware / Auth | Description |
|---|---|---|---|---|---|
| `GET` | `/up` | — | Laravel Health | None | Application health check endpoint |
| `GET` | `/` | — | Closure | None | Redirects authenticated users to `dashboard`, guests to `login` |
| `GET` | `/login` | `login` | `AuthController@showLogin` | `guest` | Render login page |
| `POST` | `/login` | `login.attempt` | `AuthController@login` | `guest` | Authenticate active user (`is_active = true`), regenerate session, stamp `last_login_at` |
| `POST` | `/logout` | `logout` | `AuthController@logout` | `auth` | Invalidate session & CSRF token, redirect to `login` |

### 3.2 Monitoring Dashboard
| Method | URI | Route Name | Controller `@action` | Middleware / Auth | Description |
|---|---|---|---|---|---|
| `GET` | `/dashboard` | `dashboard` | `DashboardController@index` | `auth` | Display 4 KPIs for `?date=YYYY-MM-DD`, role action badges, teacher's schedules, unassigned schedules, and unfilled journals |

### 3.3 Daily Attendance, Weekly Cross-Check & Semester Recap
| Method | URI | Route Name | Controller `@action` | Middleware / Auth | Description |
|---|---|---|---|---|---|
| `GET` | `/attendance/daily` | `attendance.daily.index` | `DailyAttendanceController@index` | `auth` | List active class groups for `?date` with attendance status and resolved responsible teacher |
| `GET` | `/attendance/daily/{classGroup}` | `attendance.daily.show` | `DailyAttendanceController@show` | `auth` | View/fill daily attendance sheet for a class group on `?date` (auto-creates draft on effective days) |
| `POST` | `/attendance/daily/{dailyAttendance}/save` | `attendance.daily.save` | `DailyAttendanceController@save` | `auth` + Responsible/Homeroom/Waka/Admin check | Save student `H/I/S/A/D` statuses, per-student notes, and daily class note |
| `POST` | `/attendance/daily/{dailyAttendance}/sign` | `attendance.daily.sign` | `DailyAttendanceController@sign` | `auth` + Responsible/Homeroom/Waka/Admin check | Legalize ("Sah") attendance sheet and write append-only `signoff_logs` entry |
| `POST` | `/attendance/daily/{dailyAttendance}/override-responsible` | `attendance.daily.override-responsible` | `DailyAttendanceController@overrideResponsible` | `auth`, `role:admin\|waka_kepsek` | Manually override `responsible_teacher_id` with mandatory reason logged to Activitylog |
| `GET` | `/attendance/weekly` | `attendance.weekly.index` | `WeeklyAttendanceReviewController@index` | `auth`, `role:wali_kelas\|waka_kepsek\|admin` | Weekly Mon–Fri attendance summary & cross-check screen (`?week_date`, `?class_group_id`) |
| `POST` | `/attendance/weekly/{weeklyReview}/decide` | `attendance.weekly.decide` | `WeeklyAttendanceReviewController@decide` | `auth`, `role:wali_kelas\|waka_kepsek\|admin` + Homeroom check | Submit weekly cross-check decision (`approve` or `needs_correction`) |
| `GET` | `/attendance/recap` | `attendance.recap` | `WeeklyAttendanceReviewController@semesterRecap` | `auth` | Aggregated `H/I/S/A/D` attendance totals per student across a selected semester & class group |

### 3.4 Teacher Learning Journals & Waka Validation
| Method | URI | Route Name | Controller `@action` | Middleware / Auth | Description |
|---|---|---|---|---|---|
| `GET` | `/journals` | `journals.index` | `TeacherJournalController@index` | `auth` | List scheduled blocks for `?date` and `?scope=mine\|all` with journal statuses |
| `GET` | `/journals/validation` | `journals.validation` | `TeacherJournalController@validationQueue` | `auth`, `role:waka_kepsek\|admin` | Paginated validation queue filtered by `?status=signed\|validated\|returned\|all` |
| `POST` | `/journals/{journal}/validate` | `journals.validate` | `TeacherJournalController@validateDecision` | `auth`, `role:waka_kepsek\|admin` | Validate (`validated`) or return (`returned`, note required) a signed journal |
| `GET` | `/journals/schedule/{schedule}` | `journals.edit` | `TeacherJournalController@edit` | `auth` | View/edit learning journal form for a schedule block on `?date` |
| `POST` | `/journals/schedule/{schedule}/save` | `journals.save` | `TeacherJournalController@save` | `auth` | Create or update draft/returned learning journal for a schedule & date |
| `POST` | `/journals/{journal}/sign` | `journals.sign` | `TeacherJournalController@sign` | `auth` | Legalize ("Sah") journal to `signed` status for Waka validation |

### 3.5 Correction Requests & Governance Logs
| Method | URI | Route Name | Controller `@action` | Middleware / Auth | Description |
|---|---|---|---|---|---|
| `GET` | `/corrections` | `corrections.index` | `CorrectionRequestController@index` | `auth` | List correction requests (all for Waka/Admin; own only for others), pending-first |
| `POST` | `/corrections` | `corrections.store` | `CorrectionRequestController@store` | `auth` | Submit correction request for a locked `daily_attendance` (`final`) or `teacher_journal` (`validated`) |
| `POST` | `/corrections/{correctionRequest}/decide` | `corrections.decide` | `CorrectionRequestController@decide` | `auth`, `role:waka_kepsek\|admin` | Approve (reopens document) or reject a pending correction request |
| `GET` | `/logs` | `logs.index` | `SignoffLogController@index` | `auth`, `role:waka_kepsek\|admin` | Dual-tab audit viewer: immutable `signoff_logs` (filterable by `document_type`, `action`) & Spatie `activity_log` |

### 3.6 Administration — Academic Structure, Master Data & Excel Imports (`/admin/*`, `role:admin`)
| Method | URI | Route Name | Controller `@action` | Description |
|---|---|---|---|---|
| `GET` | `/admin/academic` | `admin.academic.index` | `Admin\AcademicStructureController@index` | Manage academic years, semesters, programs, and holidays |
| `POST` | `/admin/academic/years` | `admin.academic.years.store` | `Admin\AcademicStructureController@storeAcademicYear` | Create academic year (e.g., `2026/2027`) |
| `POST` | `/admin/academic/years/{academicYear}/current` | `admin.academic.years.current` | `Admin\AcademicStructureController@setCurrentAcademicYear` | Set active academic year (auto-unsets others) |
| `POST` | `/admin/academic/semesters` | `admin.academic.semesters.store` | `Admin\AcademicStructureController@storeSemester` | Upsert `Ganjil`/`Genap` semester under an academic year |
| `POST` | `/admin/academic/semesters/{semester}/current` | `admin.academic.semesters.current` | `Admin\AcademicStructureController@setCurrentSemester` | Set active semester (auto-unsets others) |
| `POST` | `/admin/academic/programs` | `admin.academic.programs.store` | `Admin\AcademicStructureController@storeProgram` | Create vocational program (code uppercased, e.g., `TM`, `RPL`) |
| `DELETE` | `/admin/academic/programs/{program}` | `admin.academic.programs.destroy` | `Admin\AcademicStructureController@destroyProgram` | Soft-delete vocational program |
| `POST` | `/admin/academic/holidays` | `admin.academic.holidays.store` | `Admin\AcademicStructureController@storeHoliday` | Upsert non-effective date (`libur`, `ujian`, `kegiatan`) for a semester |
| `DELETE` | `/admin/academic/holidays/{holiday}` | `admin.academic.holidays.destroy` | `Admin\AcademicStructureController@destroyHoliday` | Delete holiday record |
| `GET` | `/admin/teachers` | `admin.teachers.index` | `Admin\TeacherController@index` | Paginated teacher directory with `?q` search (name/NIP) |
| `POST` | `/admin/teachers` | `admin.teachers.store` | `Admin\TeacherController@store` | Create teacher; optionally link existing user or auto-create user account |
| `PUT` | `/admin/teachers/{teacher}` | `admin.teachers.update` | `Admin\TeacherController@update` | Update teacher details, linked account, and active status (triggers role sync) |
| `DELETE` | `/admin/teachers/{teacher}` | `admin.teachers.destroy` | `Admin\TeacherController@destroy` | Soft-delete teacher (triggers auto-role revocation) |
| `GET` | `/admin/class-groups` | `admin.class-groups.index` | `Admin\ClassGroupController@index` | Paginated class groups with student counts and homeroom teachers |
| `POST` | `/admin/class-groups` | `admin.class-groups.store` | `Admin\ClassGroupController@store` | Create class group (`grade` 10/11/12; unique name per academic year) |
| `PUT` | `/admin/class-groups/{classGroup}` | `admin.class-groups.update` | `Admin\ClassGroupController@update` | Update class group & homeroom teacher (triggers `wali_kelas` sync) |
| `DELETE` | `/admin/class-groups/{classGroup}` | `admin.class-groups.destroy` | `Admin\ClassGroupController@destroy` | Soft-delete class group (triggers `wali_kelas` sync) |
| `GET` | `/admin/students` | `admin.students.index` | `Admin\StudentController@index` | Paginated student list with `?q` search (name/NIS) and `?class_group_id` filter |
| `POST` | `/admin/students` | `admin.students.store` | `Admin\StudentController@store` | Create student under a class group |
| `PUT` | `/admin/students/{student}` | `admin.students.update` | `Admin\StudentController@update` | Update student info, class assignment, or active flag |
| `DELETE` | `/admin/students/{student}` | `admin.students.destroy` | `Admin\StudentController@destroy` | Soft-delete student |
| `GET` | `/admin/subjects` | `admin.subjects.index` | `Admin\SubjectController@index` | Paginated subject list by grade and program |
| `POST` | `/admin/subjects` | `admin.subjects.store` | `Admin\SubjectController@store` | Create subject (`umum`/`kejuruan`/`pilihan`/`mulok`, `grade` 10/11/12, optional program) |
| `DELETE` | `/admin/subjects/{subject}` | `admin.subjects.destroy` | `Admin\SubjectController@destroy` | Soft-delete subject |
| `GET` | `/admin/schedules` | `admin.schedules.index` | `Admin\ScheduleController@index` | Paginated block schedules filtered by `?semester_id`, `?class_group_id`, `?without_teacher` |
| `POST` | `/admin/schedules` | `admin.schedules.store` | `Admin\ScheduleController@store` | Create block schedule with conflict checking (hard errors vs. room warnings) |
| `PUT` | `/admin/schedules/{schedule}` | `admin.schedules.update` | `Admin\ScheduleController@update` | Update schedule `teacher_id`, `room`, and `active` flag with conflict re-check |
| `DELETE` | `/admin/schedules/{schedule}` | `admin.schedules.destroy` | `Admin\ScheduleController@destroy` | Soft-delete block schedule |
| `GET` | `/admin/users` | `admin.users.index` | `Admin\UserController@index` | Paginated user accounts with assigned roles and linked teacher profiles |
| `POST` | `/admin/users` | `admin.users.store` | `Admin\UserController@store` | Create user account, assign manual roles (`admin`, `waka_kepsek`), optionally link teacher |
| `PUT` | `/admin/users/{user}` | `admin.users.update` | `Admin\UserController@update` | Update user name/email/active status and manual roles; re-syncs auto roles |
| `GET` | `/admin/imports` | `admin.imports.index` | `Admin\ImportController@index` | Import hub listing 6 import types, template download links, upload form, and batch history |
| `GET` | `/admin/imports/template/{type}` | `admin.imports.template` | `Admin\ImportController@template` | Stream dynamically generated `.xlsx` template with header & sample row |
| `POST` | `/admin/imports/upload` | `admin.imports.upload` | `Admin\ImportController@upload` | Upload `.xlsx`/`.xls`/`.csv` (max 5 MB) into staging preview batch |
| `GET` | `/admin/imports/{importBatch}` | `admin.imports.show` | `Admin\ImportController@show` | Inspect staged batch summary (`total_rows`, `valid_rows`, `error_rows`) and paginated row errors |
| `POST` | `/admin/imports/{importBatch}/confirm` | `admin.imports.confirm` | `Admin\ImportController@confirm` | Transactionally upsert all valid rows to master tables and re-sync roles |
| `POST` | `/admin/imports/{importBatch}/cancel` | `admin.imports.cancel` | `Admin\ImportController@cancel` | Mark preview batch `cancelled` without mutating master tables |

---

## 4. Functional Requirements by Feature

### F1: Authentication & Session Security
- **Login Enforcement:** Users authenticate with `email` and `password` (`remember` optional). Authentication explicitly requires `is_active = true`; deactivated accounts receive a generic error (`Email atau kata sandi salah, atau akun sedang nonaktif.`).
- **Session Hygiene:** Successful login regenerates session ID and records `users.last_login_at`. Logout invalidates the session and regenerates the CSRF token.
- **Navigation Adaptation:** Top navigation dynamically renders menu links based on roles (`Cek Mingguan` for `wali_kelas|waka_kepsek|admin`; `Validasi Waka` and `Log Audit` for `waka_kepsek|admin`; `Master & Import` dropdown for `admin` only).

### F2: Monitoring Dashboard & 4 Core KPIs (`/dashboard`)
- **Date & Semester Resolution:** Accepts `?date=YYYY-MM-DD` (defaults to today). Resolves the semester whose `[starts_on, ends_on]` encompasses the date, falling back to `Semester::current()`.
- **Effective School Day Rule:** A date is effective (`is_effective_day = true`) if and only if it is Monday–Friday (`dayOfWeekIso <= 5`) **and** no `Holiday` (`libur`, `ujian`, or `kegiatan`) exists for that semester and date.
- **The 4 KPIs (`DashboardKpiService`):**
  1. **Kehadiran Guru (Teacher Attendance):** Distinct `teacher_id` with a `TeacherJournal` on the selected date where `session_status` ∈ `{held, replaced}` divided by distinct scheduled `teacher_id` on that weekday in the active semester.
  2. **Kehadiran Siswa (Student Attendance):** Count of `attendance_records` with `status = 'H'` divided by total `attendance_records` on the selected date, displaying full breakdown (`H`, `D` Dispensasi highlighted, `S`, `I`, `A`).
  3. **Ketersediaan Guru (Teacher Availability):** Active semester schedules with `teacher_id IS NOT NULL` divided by total active semester schedules (evaluated across the entire active semester regardless of effective day).
  4. **Pelaksanaan Jurnal (Journal Execution):** Selected-date journals with `status` ∈ `{signed, validated}` divided by total active schedules on that weekday.
- **Role-Aware Task Badges & Operational Lists:**
  - `waka_kepsek`/`admin`: Pending journal validations (`status = signed`) and pending correction requests (`status = pending`).
  - `wali_kelas` (teachers assigned to homeroom classes): Pending/needs-correction weekly attendance reviews.
  - Logged-in teachers: "Jadwal Mengajar Saya" table for the selected date with direct `Isi Jurnal` / `Buka Jurnal` links.
  - Global exception widgets: **Jadwal Tanpa Guru** (`teacher_id IS NULL`) and **Jurnal Belum Diisi** (scheduled blocks on selected date with no journal row yet).

### F3: Daily Student Attendance & Responsible Teacher Resolution (`/attendance/daily`)
- **Effective Day Guard:** Viewing a class group on a weekend or holiday displays a non-effective day notice and prevents creating an attendance record.
- **Auto-Provisioning (`DailyAttendanceService`):** Opening `/attendance/daily/{classGroup}` on an effective day automatically:
  1. Finds or creates the parent `WeeklyAttendanceReview` (Monday to Friday of that week, `status = pending`).
  2. Creates a `DailyAttendance` record (`status = draft`) linked to the resolved `responsible_teacher_id`.
  3. Ensures every active student in the class group has an `AttendanceRecord` defaulting to `H` (*Hadir*).
- **Attendance Status Codes:** `H` (Hadir), `I` (Izin), `S` (Sakit), `A` (Alpa), `D` (Dispensasi), plus optional per-student `note` (max 255 chars) and daily class `note` (max 2,000 chars).
- **Responsible Teacher Resolution Chain (`ResponsibleTeacherResolver`):**
  1. Non-effective day → `weekend` or `holiday` (`teacher = null`).
  2. Iterate active schedules for the class group on that weekday ordered by `period_start`:
     - If a journal exists for that schedule on that date and `session_status = teacher_absent`, skip to next period.
     - If a journal exists with `session_status = replaced` and a `teacher`, resolve to that replacement teacher (`source = replacement_teacher`).
     - Otherwise, resolve to the journal's teacher or scheduled teacher (`source = first_period` for index 0, `next_period` for later blocks).
  3. If no scheduled teacher is found → fallback to `classGroup->homeroomTeacher` (`source = homeroom_fallback`), else `unassigned`.
- **Manual Override (`override-responsible`):** `admin` and `waka_kepsek` can override `responsible_teacher_id` with a mandatory `reason` (max 500 chars); old/new IDs and reason are logged via Activitylog.
- **Edit & Sign Authorization (`authorizeAttendanceEdit`):** Permitted only for `admin`, `waka_kepsek`, the assigned `responsible_teacher_id`, or the class group's `homeroom_teacher_id`.
- **Legalization ("Sah"):** Uses the global confirmation modal (`confirm-modal`). If the signer is not the assigned `responsible_teacher_id` (and holds `admin`, `waka_kepsek`, or `wali_kelas`), `on_behalf = true` is enforced and a confirmation **note is mandatory**, logging action `sign_on_behalf`. Re-signing a `reopened` attendance logs `resign`.

```mermaid
stateDiagram-v2
    [*] --> draft : Auto-created on effective day
    draft --> signed : Teacher / Authorized user clicks "Sah"
    signed --> draft : Wali Kelas chooses "needs_correction"
    signed --> final : Wali Kelas approves Weekly Review
    final --> reopened : Waka/Admin approves Correction Request
    reopened --> signed : Teacher re-signs (action: resign)
```

### F4: Weekly Attendance Cross-Check & Semester Recap (`/attendance/weekly`, `/attendance/recap`)
- **Weekly Window:** Normalized from `?week_date` to Monday (`week_start`) through Friday (`week_end`).
- **Role Scoping:** `wali_kelas` only sees and decides reviews for class groups where they are `homeroom_teacher_id`; `waka_kepsek` and `admin` can inspect and decide all active class groups.
- **Decision Side Effects (`SignoffService::reviewWeeklyAttendance`):**
  - `approve`: Sets `weekly_attendance_reviews.status = approved`, locks **all** `daily_attendances` in that class & Mon–Fri range to `status = final`, and writes `signoff_logs` (`action = cross_check`).
  - `needs_correction`: Requires non-empty `note`; sets review `status = needs_correction`, reverts `signed` daily attendances in that week back to `draft` so teachers can edit, and writes `signoff_logs` (`action = request_correction`).
- **Semester Recap (`/attendance/recap`):** Aggregates `H`, `I`, `S`, `A`, `D` counts per active student across `[semester.starts_on, semester.ends_on]` for any selected semester and class group via SQL `LEFT JOIN` (`AttendanceRecapService`).

### F5: Teacher Learning Journals & Waka Validation (`/journals`)
- **Schedule Scoping (`/journals`):** Accepts `?date` and `?scope` (`mine` default for teachers, `all` default for Waka/Admin). Non-Waka/Admin teachers can only view their own scheduled blocks or unassigned (`teacher_id IS NULL`) blocks.
- **Date & Calendar Integrity (`TeacherJournalService`):** Saving a journal enforces:
  1. Weekday only (`dayOfWeekIso <= 5`).
  2. Date's weekday matches `schedule.day_of_week`.
  3. Date is not a registered `Holiday` for the schedule's semester.
  4. Existing journal must be editable (`status` ∈ `{draft, returned}`).
- **Session Execution Modes (`session_status`):**
  - `held` (*Terlaksana*): Requires `teacher_id`, `topic`, and `activity`.
  - `replaced` (*Digantikan*): Requires actual substitute `teacher_id`, `topic`, and `activity`.
  - `teacher_absent` (*Guru Berhalangan*): Requires `absence_reason` ∈ `{izin, sakit, dinas, tanpa_keterangan}`; `topic` and `activity` are optional and `teacher_id` may be null.
- **Journal Metadata Captured:** Snapshot of `period_start`, `period_end`, `starts_at`, `ends_at`, actual `room`, `topic`, `objective`, `activity`, `method`, `resources`, `notes`.
- **Sign-off & Waka Validation Lifecycle:**
  - Teacher clicks **Sah** (`POST /journals/{journal}/sign`) → transitions `draft`/`returned` → `signed` (logs `sign`, `resign`, or `sign_on_behalf` with mandatory note if Waka/Admin signs on another teacher's behalf).
  - Waka/Admin opens **Validasi Waka** (`/journals/validation`), filters by `signed` (default), `validated`, `returned`, or `all`, and decides:
    - `validate`: Locks journal to `status = validated`, records `validated_by`, `validated_at`, optional `validation_note`, writes `signoff_logs` (`action = validate`).
    - `return`: Requires mandatory `validation_note`, sets `status = returned` so the teacher can revise and re-sign, writes `signoff_logs` (`action = return`).

```mermaid
stateDiagram-v2
    [*] --> draft : Teacher saves journal
    draft --> signed : Teacher clicks "Sah"
    signed --> validated : Waka/Admin clicks "Validasi" (Locked)
    signed --> returned : Waka/Admin clicks "Kembalikan" (Note required)
    returned --> signed : Teacher revises & re-signs (action: resign)
    validated --> returned : Waka/Admin approves Correction Request
```

### F6: Locked Document Correction Workflow (`/corrections`)
- **Eligibility (`CorrectionRequestService`):** Only locked documents (`daily_attendance` with `status = final`, or `teacher_journal` with `status = validated`) can have a correction request submitted.
- **Duplicate Guard:** At most one `pending` correction request is permitted per `(document_type, document_id)` at any time.
- **Visibility:** `waka_kepsek` and `admin` see all requests (pending sorted first); other users see only their own submitted requests.
- **Decision Side Effects (`POST /corrections/{correctionRequest}/decide`):**
  - `approved`:
    - For `daily_attendance`: Reopens attendance (`status = reopened`) and, if its parent `weeklyReview` was `approved`, resets the weekly review back to `pending` so the homeroom teacher must cross-check again after re-signing.
    - For `teacher_journal`: Sets journal `status = returned` and populates `validation_note` with `"Dibuka kembali melalui persetujuan koreksi: <reason>"`.
  - `rejected`: Closes request as `rejected`; document remains locked.
  - Both decisions log to Activitylog with `decided_by` and `decided_at`.

### F7: Immutable Sign-off Legalization & Audit Logs (`/logs`)
- **Append-Only Enforcement (`SignoffLog`):** Model hooks throw `LogicException` on any `updating` or `deleting` attempt. Has `created_at` only (no `updated_at`).
- **Cryptographic Integrity:** Every sign-off computes a deterministic SHA-256 `content_hash` over canonical JSON of the document's core fields (including sorted student attendance rows for `DailyAttendance`, sorted daily statuses for `WeeklyAttendanceReview`, and all instructional fields for `TeacherJournal`).
- **Recorded Actions (7):** `sign`, `sign_on_behalf`, `resign`, `cross_check`, `request_correction`, `validate`, `return`.
- **Dual-Tab Audit UI (`/logs`, `waka_kepsek|admin`):**
  - **Tab 1 (`signoff`):** Paginated `signoff_logs` filterable by `document_type` (`daily_attendance`, `weekly_review`, `teacher_journal`) and `action`.
  - **Tab 2 (`activity`):** Paginated Spatie `activity_log` tracking CRUD mutations across all domain models (`LogsActivity` with `logFillable()` + `logOnlyDirty()`).

### F8: Academic Structure, Programs & School Calendar (`/admin/academic`)
- **Academic Years:** Unique `name` (e.g., `2026/2027`), `starts_on`, `ends_on > starts_on`, and `is_current`. Setting `is_current = true` automatically resets all other academic years to `false` via Eloquent `saved` hook.
- **Semesters:** Unique `(academic_year_id, name)` where `name` ∈ `{Ganjil, Genap}`, with `starts_on`, `ends_on > starts_on`, and single-active `is_current` enforcement.
- **Programs:** Vocational skill programs (e.g., `TM`, `TG`, `AN`, `RPL`) with unique uppercase `code`, `name`, `active`, and `SoftDeletes`.
- **Holidays:** Upserted per `(semester_id, date)` with `type` ∈ `{libur, ujian, kegiatan}` and optional `note`; directly governs `is_effective_day` across KPIs, attendance, and journals.

### F9: Master Data Management & Block Schedule Conflict Engine (`/admin/*`)
- **Teachers (`/admin/teachers`):** Unique `employee_no` (NIP/NUPTK), optional 1:1 link to `users.id` (unique). Creating a teacher supports an inline `create_account` checkbox that provisions a `User` (using provided password or default `password123`) and triggers `TeacherObserver` to auto-assign `guru`. Soft-deletable.
- **Class Groups (`/admin/class-groups`):** Bound to `program_id` and `academic_year_id`, `grade` ∈ `{10, 11, 12}`, unique `name` per academic year, nullable `homeroom_teacher_id` (changes trigger `ClassGroupObserver` to grant/revoke `wali_kelas`). Soft-deletable.
- **Students (`/admin/students`):** Unique `student_no` (NIS), bound to `class_group_id`, searchable by name/NIS and filterable by class group. Soft-deletable.
- **Subjects (`/admin/subjects`):** Bound to `grade` ∈ `{10, 11, 12}`, `group_type` ∈ `{umum, kejuruan, pilihan, mulok}`, and nullable `program_id` (`null` for general subjects like Matematika). Prevents duplicates on `(name, program_id, grade)`. Soft-deletable.
- **Block Schedules (`/admin/schedules`):**
  - Represents multi-period blocks (`day_of_week` 1–5, `period_start`–`period_end` 1..15, `starts_at`–`ends_at`), nullable `teacher_id` (supports unassigned slots), and free-text `room`.
  - **Conflict Detection (`ScheduleConflictService`):** Evaluated within a DB transaction on active schedules with overlapping period ranges (`period_start <= new_end AND period_end >= new_start`) on the same semester & weekday:
    - **Hard Blocking Errors:** Invalid period/time order; overlapping block for the same `class_group_id`; overlapping block for the same `teacher_id` (when assigned).
    - **Non-Blocking Warnings:** Case-insensitive `room` overlap with another class group (saves schedule and flashes a warning banner).
- **Users & Roles (`/admin/users`):** Manage staff accounts (`name`, `email`, `is_active`), assign/revoke manual roles (`admin`, `waka_kepsek`), optionally link an unlinked `Teacher` at creation, and automatically re-sync `guru`/`wali_kelas`.

### F10: Excel Staging & Bulk Import Pipeline (`/admin/imports`)
- **Supported Master Data Types (6):** `programs`, `teachers`, `class_groups`, `students`, `subjects`, `schedules`.
- **Template Generation:** `GET /admin/imports/template/{type}` dynamically generates an `.xlsx` file with required headers and a sample row using PhpSpreadsheet.
- **Staging Workflow (`ExcelImportService`):**
  1. **Upload & Parse (`preview`):** Accepts `.xlsx`, `.xls`, `.csv` (max 5 MB). Normalizes headers (`lowercase`, spaces/hyphens → underscores), verifies required columns, skips blank rows, and validates every row into `import_batch_rows` (`valid` or `error` with pipe-delimited error messages). Checks referential integrity (e.g., academic year, program, homeroom teacher, class group, subject), in-file duplicate keys, and both database & intra-file schedule conflicts.
  2. **Inspect (`/admin/imports/{importBatch}`):** Displays batch counts (`total_rows`, `valid_rows`, `error_rows`) and paginated row-level statuses/errors.
  3. **Confirm (`confirmed`):** Atomically upserts all `valid` rows inside a DB transaction (restoring soft-deleted records on natural key match, never deleting existing records absent from the file), re-syncs auto roles for `teachers`/`class_groups` batches, and logs to Activitylog. On unexpected failure, marks batch `failed`.
  4. **Cancel (`cancelled`):** Discards a `preview` batch with zero master table mutations.

---

## 5. Data Model Overview

The relational schema comprises **16 core application tables** (plus Laravel system, Spatie Permission, and Spatie Activitylog tables):
- **Identity & Access:** `users`, Spatie `roles`/`permissions`/`model_has_roles`
- **Academic Master:** `academic_years`, `semesters`, `programs`, `holidays`, `teachers`, `class_groups`, `students`, `subjects`, `schedules` (soft deletes on `programs`, `teachers`, `class_groups`, `students`, `subjects`, `schedules`)
- **Operations:** `weekly_attendance_reviews`, `daily_attendances`, `attendance_records`, `teacher_journals`
- **Governance & Audit:** `signoff_logs` (append-only, polymorphic via morph map: `daily_attendance`, `weekly_review`, `teacher_journal`), `correction_requests` (polymorphic), `activity_log`
- **Bulk Import Staging:** `import_batches`, `import_batch_rows`

---

## 6. Non-Functional Requirements

- **Auditability & Data Integrity:** All state-changing operational flows execute within `DB::transaction`. Master entities use `SoftDeletes` with foreign key `restrictOnDelete` on historical attendance/journal references so historical reports remain intact.
- **Usability & Localization:** Indonesian (`lang="id"`) interface, responsive Tailwind CSS 4 layout, pagination (15–50 rows/page), query-string preservation on filters, and a reusable confirmation pop-up modal (`confirm-modal`) for all legalization and approval actions.
- **Performance:** Indexed lookups on `(class_group_id, date)`, `(daily_attendance_id, student_id)`, `(student_id, status)`, `(document_type, document_id)`, and `(user_id, created_at)` to comfortably serve 36 rombel / ~1,440 students / ~75 teachers.
- **Automated Verification:** Covered by PHPUnit feature tests (`SimpjRolesAndMasterTest`, `ScheduleConflictAndResolverTest`, `AttendanceAndJournalWorkflowTest`, `DashboardKpiAndExcelImportTest`, `WebRoutesSmokeTest`).

---

## 7. Observed Implementation Gaps & Recommended Follow-ups

The following gaps were identified by comparing current controller/route behavior against ideal production governance and are recommended as backlog items:

1. **Journal Edit/Sign Ownership Authorization:** Unlike `DailyAttendanceController::authorizeAttendanceEdit()`, `TeacherJournalController::save()` and `TeacherJournalController::sign()` do not currently verify that a regular `guru` is editing/signing their own schedule (or an unassigned schedule), allowing any authenticated user with a valid schedule/journal ID to post changes. **Recommendation:** Add a policy/guard restricting journal edits/signs to the scheduled teacher, replacement teacher, `waka_kepsek`, or `admin`.
2. **Correction Request Submission Authorization:** `CorrectionRequestController::store()` allows any authenticated user to submit a correction request for any locked document ID. **Recommendation:** Restrict submission to relevant teachers/homeroom teachers, `waka_kepsek`, or `admin`.
3. **Self-Service Password Management:** There is currently no password change or password reset route; `Admin\UserController::update()` also does not expose a password reset field for existing users. **Recommendation:** Add profile password change and admin password reset capabilities.
4. **Master Data Edit/Delete Completeness:** `Admin\SubjectController` currently supports `index`, `store`, and `destroy` (no `update`), and `Admin\UserController` has no `destroy`/soft-delete route (relies on `is_active = false`). **Recommendation:** Add `PUT /admin/subjects/{subject}` if subject renaming/re-categorization is needed.
5. **Semester Recap Scoping & Export:** `GET /attendance/recap` is currently open to all authenticated users for all class groups and is view-only. **Recommendation:** Confirm whether `guru`/`wali_kelas` should be scoped to their own class groups and consider adding Excel/PDF export for semester recaps and validated journals.
