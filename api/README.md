# InfiJanConnect360 — Core PHP API (Sprint 1 + Cases)

Pure **procedural Core PHP** (no Laravel, no OOP classes, no Composer needed) with **MySQL/MariaDB** and built-in **HS256 JWT Bearer auth**.

## Folder Structure
```text
api/
├── .env                  # Local DB & JWT config
├── .env.example          # Example config template
├── .htaccess             # Apache rewrite + blocks internal folders
├── index.php             # Front controller & route table
├── router.php            # Dev server router (php -S)
├── config/
│   └── config.php        # Env loader & PDO get_db()
├── helpers/
│   ├── helpers.php       # UUID, JWT, validation, cursor pagination, audit/outbox/idempotency
│   └── auth.php          # Session verification, permissions & ward scope checks
├── routes/
│   ├── auth.php          # Login, session, workspace switch, sign-out, options
│   ├── workspaces.php    # Platform workspaces CRUD/transitions
│   ├── users.php         # Users & role grants
│   ├── masters.php       # 10 master registers & translated labels
│   ├── geography.php     # Geography tree, wards & polling parts
│   ├── residents.php     # Citizen register & append-only consents
│   ├── cases.php         # Requests/cases, timeline, transitions, bulk assign, feedback
│   ├── public.php        # Unauthenticated public intake & secret tracking
│   ├── audit.php         # Read-only audit log
│   ├── visits.php        # Sprint 2: Field visits & evidence verification
│   ├── tasks.php         # Sprint 2: Team tasks & review workflow
│   ├── households.php    # Sprint 2: Households, reviews & family connections
│   ├── appointments.php  # Sprint 2: Appointments & Janata Darbar booking
│   ├── welfare.php       # Sprint 3: Welfare schemes & assistance screening
│   ├── blood.php         # Sprint 3: Blood donor registry & requests
│   ├── jobs.php          # Sprint 3: Jobs, applications & work profiles
│   ├── projects.php      # Sprint 4: Development works, progress & 5/50-yr plans
│   ├── programmes.php    # Sprint 4: Community programmes & registrations
│   ├── notices.php       # Sprint 4: Notices, translations & citizen inbox
│   ├── communications.php# Sprint 4: Campaigns & delivery simulator
│   ├── reports.php       # Sprint 4: Dashboards & operational reports
│   ├── files.php         # Sprint 5: Private file uploads & downloads
│   ├── office_extras.php # Sprint 5: Correspondence, teams, directory, recaps, population, assistant
│   ├── platform_extras.php# Sprint 5: FAQs, 4-step setup wizard & user invites
│   └── imports.php       # Sprint 5: Source connectors, import batches, exports & webhooks
└── database/
    ├── schema.sql        # MySQL/MariaDB schema (InnoDB, utf8mb4, composite tenant FKs)
    ├── seed.php          # CLI seed script (creates panaji-demo workspace)
    └── migrations/
        ├── sprint2.sql   # Sprint 2 tables (field_visits, tasks, appointments, households...)
        ├── sprint3.sql   # Sprint 3 tables (schemes, blood, jobs, work_profiles...)
        ├── sprint4.sql   # Sprint 4 tables (projects, programmes, notices, campaigns...)
        └── sprint5.sql   # Sprint 5 tables (files, correspondence, faqs, imports, exports...)
```

## Setup (XAMPP)
1. Start **Apache** and **MySQL** in XAMPP Control Panel.
2. Import `api/database/schema.sql` into MySQL (phpMyAdmin or CLI):
   ```powershell
   C:\xampp\mysql\bin\mysql.exe -u root < api\database\schema.sql
   C:\xampp\mysql\bin\mysql.exe -u root < api\database\migrations\sprint2.sql
   C:\xampp\mysql\bin\mysql.exe -u root < api\database\migrations\sprint3.sql
   C:\xampp\mysql\bin\mysql.exe -u root < api\database\migrations\sprint4.sql
   C:\xampp\mysql\bin\mysql.exe -u root < api\database\migrations\sprint5.sql
   ```
3. Run the seed script:
   ```powershell
   php api\database\seed.php
   ```
4. Test the health endpoint:
   ```
   http://localhost/janConnect360/api/v1/health
   ```
   *(Or without Apache: `php -S localhost:8080 -t api api/router.php` → `http://localhost:8080/v1/health`)*

## Demo Accounts (Workspace: `panaji-demo`, Password: `Password@123`)
| Email | Role | Scope |
|---|---|---|
| `admin@panaji-demo.example` | `platform_admin` | platform |
| `mla@panaji-demo.example` | `representative` | workspace |
| `supervisor@panaji-demo.example` | `office_supervisor` | workspace |
| `officer@panaji-demo.example` | `case_officer` | ward (`W-01`) |
| `field@panaji-demo.example` | `field_coordinator` | assigned |
| `citizen@panaji-demo.example` | `citizen` | self |

## Key API Conventions
- **Base path:** `/api/v1` (all routes return JSON with `X-Request-Id`).
- **Auth:** `Authorization: Bearer <access_token>` from `POST /v1/auth/login`.
- **Optimistic locking:** `GET` returns `ETag: "<row_version>"`. `PATCH` and state transitions require `If-Match: "<row_version>"` (`428` if missing, `412` if stale).
- **Idempotency:** `POST /v1/cases` and `POST /v1/platform/workspaces` support `Idempotency-Key`.
- **Pagination:** Keyset cursor (`?limit=25&cursor=...`), returns `{ items, next_cursor }`.
- **Localization:** Pass `Accept-Language: en|hi|mr|kok|kn|tcy` for translated master labels.
