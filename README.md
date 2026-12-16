# DriveSchedule — Driving School Lesson Scheduling System

A Laravel 12 application for a driving school with three kinds of users:

| Role | What they can do |
|------|------------------|
| **Admin** | School overview dashboard (students, instructors, pending requests, revenue, slot utilisation chart, lessons by status, instructor leaderboard, popular lesson types, recent activity); create / edit / deactivate / delete accounts of any role; browse every lesson in the school and cancel any upcoming lesson with a reason. |
| **Instructor** | Publish lesson slots (single or weekly-repeating), confirm / reject booking requests, cancel lessons with a reason, mark lessons completed with written feedback and a 1-5 skill rating, view their students and each student's progress. |
| **Student** | Browse open slots (filter by instructor, lesson type, date), book a slot with a note, cancel up to 24 h before, see upcoming lessons, history, instructor feedback and progress stats (lessons done, hours driven, average rating). |

It ships with **two front doors** that share the same business rules:

* a **web UI** (Blade, session login), and
* a **REST API** (`/api/v1`, Laravel Sanctum bearer tokens) for any other client (mobile app, SPA, Postman…).

---

## 1. Requirements

* PHP **8.2+** (XAMPP's PHP works: `C:\xampp\php\php.exe`)
* Composer 2
* SQLite (default, nothing to install) **or** MySQL/MariaDB (XAMPP)

No Node.js / npm build is required — the stylesheet is plain CSS in `public/css/app.css`.

### User interface

The web UI uses a **claymorphism** design system (soft pastel surfaces, puffy rounded cards, inner + outer shadows), written by hand in `public/css/app.css` with the Nunito font:

* App shell with a sidebar (slides in on mobile) and live badge counters
* Reusable Blade components in `resources/views/components` — `x-icon` (inline SVG icons), `x-stat`, `x-modal`, `x-field`, `x-avatar`, `x-date-tile`, `x-status`, `x-type-chip`, `x-stars`, `x-empty`
* Instructor **week calendar** (`/instructor/calendar`), timeline of today's lessons, star-rating input
* Student progress ring (hours driven vs. `config/driving.php` → `recommended_hours`)
* Confirmation dialogs (`<dialog>`), auto-dismissing toast notifications, styled error pages (403/404/419/429/500/503)
* Responsive down to phone width

## 2. Setup

```powershell
cd app
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Open <http://localhost:8000>.

> On XAMPP without `php` on your PATH, use `C:\xampp\php\php.exe` instead of `php`.
> If Composer complains about the zip extension, run it as `php -d extension=zip composer.phar install`.

### Using MySQL instead of SQLite

Create a database `driving_school` in phpMyAdmin, then in `.env`:

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=driving_school
DB_USERNAME=root
DB_PASSWORD=
```

and run `php artisan migrate:fresh --seed`.

### Demo accounts (password: `password`)

| Role | Email |
|------|-------|
| Instructor | `instructor@school.test` |
| Instructor | `aline@school.test` |
| Student | `student@school.test` |
| Admin | `admin@school.test` |

### Admin accounts

Nobody can sign up as an admin — the public form and `/api/v1/register` only accept `student` or `instructor`.
Admins are created by another admin (**Users → Add user**) or, on a fresh installation, from the command line:

```powershell
php artisan app:create-admin
```

Deactivated accounts keep their lesson history but cannot log in, are signed out on their next request, and their API tokens stop working. A deactivated instructor's open slots are hidden from students. Accounts that already have lessons can only be deactivated, not deleted, and an admin can never deactivate, delete or change the role of their own account.

The seeder creates two weeks of open weekday slots, a few pending requests, and some completed lessons with feedback.

## 3. Lesson lifecycle

```
             student books                 instructor confirms          instructor completes
 AVAILABLE ───────────────► PENDING ─────────────────────► CONFIRMED ─────────────────────► COMPLETED
     ▲                        │                              │            (after start time,
     │   instructor rejects   │                              │             feedback + rating)
     ├────────────────────────┘                              │
     │   student cancels (≥ 24 h before)                     │
     └───────────────────────────────────────────────────────┘
 Instructor cancels (with reason) from AVAILABLE / PENDING / CONFIRMED ──► CANCELLED
```

Business rules enforced on the server:

* An instructor can never have two overlapping slots (also checked for every week of a repeating series).
* Lessons cannot be created in the past.
* A slot can only be booked once — the booking runs in a DB transaction with a row lock (`lockForUpdate`) so two students clicking at the same moment cannot both get it.
* A student cannot hold two overlapping pending/confirmed lessons.
* Students may cancel only ≥ 24 h before the start (`Lesson::STUDENT_CANCELLATION_HOURS`).
* Only unbooked, future slots can be edited or deleted.
* A lesson can be completed only once it has started and was confirmed.
* Users can only see/act on their own lessons (foreign lessons return 404).
* The `role` column is not mass-assignable, so it cannot be changed through profile updates.

### In-app notifications

Every step of the lesson lifecycle notifies the people involved (stored with Laravel's database notification channel):

| Event | Who is notified |
|-------|-----------------|
| Student books a slot | the instructor |
| Instructor confirms / declines | the student |
| Lesson cancelled | everyone involved except the person who cancelled (instructor, student, or both when the office cancels) |
| Lesson completed with feedback | the student |

The bell in the sidebar shows the unread count; **Notifications** lists them, opens the related lesson and marks them read.

### Publishing many slots at once

**New slot → Publish many slots at once** (or **Many slots** on the calendar) creates every chosen weekday between two dates at every chosen start time — e.g. Mon/Wed/Fri at 08:00 and 14:00 for two weeks = 12 slots. A live counter shows how many slots will be created. Times in the past or overlapping an existing lesson are skipped (and reported) instead of failing the batch. Limits: 8 weeks and 200 slots per batch.

### Activity log (audit trail)

Admins open **Activity log** to see who did what and when, with the IP address: sign-ins, sign-outs and **failed sign-in attempts** (web and API), sign-ups, every lesson step (published, edited, deleted, booked, confirmed, declined, rescheduled, cancelled, completed, expired), payments, reviews and account changes (created, updated, deactivated, reactivated, deleted). Filter by type, person, date or text, export to CSV, and see each user's recent activity on their profile. A warning appears after 5+ failed sign-ins in a day.

Only field *names* are logged for account updates — never passwords or other values. Writing the log can never break the action itself. Entries older than 180 days are deleted daily by `php artisan activity:prune` (`--days=` to change).

### Payments & receipts

* The lesson's instructor or the office clicks **Record payment** on a booked lesson (cash, mobile money, card or bank transfer, optional reference). A mistaken entry can be undone with **Mark unpaid**.
* The student is notified and gets a printable receipt (`R-2026-000042`) — **Payments** in the student sidebar lists what is due and every receipt.
* The admin dashboard shows the outstanding amount and what was collected this month; **All lessons** can be filtered by *paid / unpaid*; CSV exports include the payment columns.
* Paid lessons cannot be cancelled online (the office handles refunds), but they can be **rescheduled** — the payment moves to the new slot.

### Rescheduling

A student can move a booking to another open slot of the **same instructor** (same 24-hour rule as cancelling) via **Reschedule** on the lesson page. Slots that clash with the student's other bookings are hidden. The move runs in one locked transaction — the old slot is released only if the new one is successfully booked — and the new booking returns to *pending* so the instructor confirms the new time (they get a notification). API: `POST /api/v1/lessons/{id}/reschedule` with `slot_id`.

### Instructor reviews

After a lesson is completed, the student can rate the instructor (1–5 stars) and leave a comment — one review per lesson, editable later. The student dashboard reminds them about their latest unreviewed lesson.

* Students see an **instructor profile** (bio, average rating, star breakdown, reviews, open slots) by clicking the instructor's name on any slot.
* Reviews show only the author's first name and initial (e.g. "Eric M.").
* Instructors read their reviews under **Reviews**; the admin's instructor ranking uses the review average.
* Two different ratings exist: `lessons.rating` is the instructor's *skill score for the student*; `reviews.rating` is the student's *rating of the instructor*.

### Exports

| What | Who | Where |
|------|-----|-------|
| Lessons as CSV (Excel / Google Sheets), respecting the current filters | admin, instructor | **All lessons → Export CSV** |
| Users as CSV | admin | **Users → Export CSV** |
| One lesson as a calendar file (.ics) | student, instructor | **Add to calendar** on a lesson page |
| All upcoming lessons as .ics | student, instructor | **My lessons → Add to calendar**, Profile |
| Private calendar **subscription link** (auto-updates in Google Calendar / Outlook / Apple Calendar) | student, instructor | **Profile → Calendar sync** |

CSV files start with a UTF-8 BOM so Excel shows accents correctly, and cells that start with `= + - @` are prefixed with `'` to block spreadsheet formula injection. The subscription link contains a secret 48-character token; **Create new link** invalidates the old one, and the link stops working when the account is deactivated.

### Scheduled tasks (reminders & expiry)

| Command | Schedule | What it does |
|---------|----------|--------------|
| `php artisan lessons:send-reminders` | hourly | Notifies the student **and** the instructor about each confirmed lesson starting within 24 h (`--hours=` to change). Each lesson is reminded only once. |
| `php artisan lessons:expire-requests` | every 15 min | Booking requests the instructor never answered are closed once the lesson time has passed, and the student is told. |
| `php artisan activity:prune` | daily 03:00 | Deletes activity log entries older than 180 days. |

Run the scheduler locally with:

```powershell
php artisan schedule:work
```

On a server, add a single cron entry: `* * * * * php /path/to/app/artisan schedule:run`.

## 4. Architecture

```
app/
├── Actions/RegisterUser.php           registration shared by web + API
├── Enums/                             UserRole, LessonStatus, LessonType (PHP 8.1 backed enums)
├── Exceptions/SchedulingException.php domain error → 422 JSON or flash message
├── Http/
│   ├── Controllers/
│   │   ├── Auth/                      web login / register
│   │   ├── Instructor/                Dashboard, Lesson, Student controllers
│   │   ├── Student/                   Dashboard, Booking, Lesson controllers
│   │   ├── Api/V1/                    Auth, Lesson, Dashboard controllers (JSON)
│   │   └── ProfileController.php
│   ├── Middleware/EnsureUserHasRole.php   `role:instructor` / `role:student`
│   ├── Requests/                      Form Request validation + authorization
│   └── Resources/                     API Resources (LessonResource, UserResource)
├── Models/                            User, Lesson (scopes: upcoming, bookable, overlapping, filter…)
├── Policies/LessonPolicy.php          who may view / book / confirm / cancel / complete
└── Services/LessonService.php         every state transition lives here
```

Layers: **Route → Middleware (auth + role) → Form Request (validation + policy) → Controller (thin) → LessonService (rules, transactions) → Eloquent model**.

### Database

* `users` — `id, name, email, role, phone, license_number, bio, password, …`
* `lessons` — `id, instructor_id → users, student_id → users (nullable), type, status, starts_at, ends_at, location, vehicle, price, student_notes, instructor_feedback, rating, booked_at, confirmed_at, completed_at, cancelled_at, cancelled_by → users, cancellation_reason` (indexed on instructor/student/status + `starts_at`)
* `personal_access_tokens` — Sanctum API tokens

## 5. REST API

Base URL `http://localhost:8000/api/v1`. Send `Accept: application/json` and, after login, `Authorization: Bearer <token>`.

| Method | Endpoint | Role | Description |
|--------|----------|------|-------------|
| POST | `/register` | – | `name, email, role, password, password_confirmation, [phone, license_number]` → token |
| POST | `/login` | – | `email, password, [device_name]` → token |
| GET | `/me` | any | current user |
| POST | `/logout` | any | revoke current token |
| GET | `/dashboard` | any | role-specific stats (school-wide figures for admins) |
| GET | `/instructors` | any | list instructors |
| GET | `/notifications` | any | my notifications (`?unread=1`), with `meta.unread_count` |
| POST | `/notifications/{id}/read` | any | mark one notification as read |
| POST | `/notifications/read-all` | any | mark all as read |
| GET | `/instructors/{id}/reviews` | any | rating summary + reviews of an instructor |
| POST | `/lessons/{id}/review` | student | `rating (1-5), [comment]` — create or update the review of a completed lesson |
| GET | `/lessons` | any | my lessons (every lesson for admins) — filters `status, type, date, from, to, when=upcoming\|past, per_page` |
| GET | `/lessons/available` | any | bookable slots — filters `type, instructor_id, date, from, to` |
| GET | `/lessons/{id}` | any | lesson details (if allowed) |
| POST | `/lessons` | instructor | `type, starts_at, duration_minutes (30/45/60/90/120), location, [vehicle, price, repeat_weeks 0-12]` |
| PUT | `/lessons/{id}` | instructor | update an unbooked slot |
| DELETE | `/lessons/{id}` | instructor | delete an unbooked slot |
| POST | `/lessons/{id}/confirm` | instructor | confirm a pending booking |
| POST | `/lessons/{id}/reject` | instructor | reject → slot available again |
| POST | `/lessons/{id}/complete` | instructor | `feedback, [rating 1-5]` |
| POST | `/lessons/{id}/book` | student | `[notes]` |
| POST | `/lessons/{id}/cancel` | any | `reason` (required for instructors and admins) |

Lesson types: `theory, beginner, parking, city_driving, highway, night_driving, test_preparation`.
Each lesson in a response includes a `can` object (`book, cancel, update, confirm, complete`) telling the client which buttons to show.

Example:

```bash
curl -X POST http://localhost:8000/api/v1/login -H "Accept: application/json" \
     -d "email=student@school.test" -d "password=password"
curl http://localhost:8000/api/v1/lessons/available -H "Accept: application/json" -H "Authorization: Bearer <token>"
```

Errors: `401` unauthenticated, `403` not allowed (with message), `404` not found / not yours, `422` validation or scheduling conflict (`{"message": "...", "errors": {...}}`).

## 6. Tests

```powershell
php artisan test
```

104 feature/unit tests cover registration & roles, the instructor workflow, the student booking rules (double-booking, overlaps, 24 h rule, race condition), the admin area (account management, deactivation on web and API, self-lockout protection) and the full API flow. They run against an in-memory SQLite database by default and also pass on PostgreSQL (the production database on Vercel).

---

## 7. Deploying to Vercel (free Hobby plan)

The repository contains everything Vercel needs:

| File | Role |
|---|---|
| `Dockerfile` | Production image: PHP 8.4 + **FrankenPHP** web server, Composer packages from `composer.lock`, cached views |
| `docker/start.sh` | Start-up: runs migrations, loads demo data into an empty database, starts the server |
| `Caddyfile` | Web-server config: serves `public/` (CSS/JS) and sends everything else to Laravel |
| `vercel.json` | Uses Vercel's **Container Runtime**; daily Vercel Cron call to `/api/cron` |
| `.github/workflows/ci.yml` | Runs the tests on every push |
| `.github/workflows/migrate.yml` | Creates/updates the production tables after each push to `main` (manual run can load demo data) |
| `.github/workflows/scheduled-tasks.yml` | Calls `/api/cron` every 15 minutes: expire unanswered requests, send reminders, prune the activity log |
| `.env.production.example` | The environment variables to set in Vercel |

Vercel has no permanent disk and no cron daemon, so the app uses a hosted **Neon Postgres** database (free, added from inside
Vercel) and runs its scheduled tasks through the protected `/api/cron` endpoint.

### Step by step

1. **Import** — <https://vercel.com/new> → *Import Git Repository* → choose this repo → **Deploy**.
2. **Database** — Project → **Storage** → *Create Database* → **Neon (Postgres)** → *Free* → connect to the project.
   Vercel adds `DATABASE_URL` for you.
3. **Environment variables** — Project → **Settings → Environment Variables** (values: see `.env.production.example`):
   `APP_KEY` (run `php artisan key:generate --show`), `APP_URL` (your `https://….vercel.app` address), `CRON_SECRET` (long random string).
4. **Redeploy** (or push a commit). On start-up the container runs `docker/start.sh`, which **creates the tables
   automatically** and, on an empty database, **loads the demo accounts** (set `SEED_DEMO_DATA=false` to skip that).
5. Open your URL and sign in.

Optional — GitHub secrets (repo → Settings → Secrets and variables → Actions):
`APP_URL` + `CRON_SECRET` let the *Scheduled tasks* workflow run reminders every 15 minutes (without them Vercel Cron
runs the tasks once a day); `DATABASE_URL` lets the *Migrate production database* workflow run migrations from GitHub.

From then on every `git push` to `main` runs the tests and redeploys automatically.

> **Security:** the demo accounts use the password `password`. On a public site, change them after testing
> (or skip the demo data and create a real admin locally against the production database with `php artisan app:create-admin`).

Notes: Vercel's Container Runtime is in beta; the Hobby plan is free for personal, non-commercial projects; after a quiet period the
first request takes a second or two while an instance wakes up.

