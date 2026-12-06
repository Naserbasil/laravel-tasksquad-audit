<p align="center">
    <picture>
        <source media="(prefers-color-scheme: dark)" srcset="./art/Dark_TaskSquad.png">
        <source media="(prefers-color-scheme: light)" srcset="./art/Light_TaskSquad.png">
        <img alt="TaskSquad Logo" src="./art/Light_TaskSquad.png">
    </picture>
</p>

## TaskSquad

A Tasks Management Project Based on Laravel and Livewire 

## How to use

```bash
git clone https://github.com/Rayiumir/TaskSquad.git
cd TaskSquad/
composer install
cp .env.example .env
php artisan migrate --seed
php artisan key:generate
php artisan serve
```

## ScreenShots

### Admin

<table class="table">
  <thead>
    <tr>
      <th scope="col" width="1000px">Admin Index</th>
      <th scope="col" width="1000px">Users</th>
      <th scope="col" width="1000px">Groups</th>
      <th scope="col" width="1000px">Roles</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td>
        <img src="./screenshots/admin/admin_index.png" width="100%" alt="Admin Index">
      </td>
      <td>
        <img src="./screenshots/admin/users_index.png" width="100%" alt="Users">
      </td>
      <td>
        <img src="./screenshots/admin/groups_index.png" width="100%" alt="Groups">
      </td>
      <td>
        <img src="./screenshots/admin/roles_index.png" width="100%" alt="Roles">
      </td>
    </tr>
  </tbody>
</table>
<table class="table">
  <thead>
    <tr>
      <th scope="col" width="1000px">Permissions</th>
      <th scope="col" width="1000px">Tasks</th>
      <th scope="col" width="1000px">Projects</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td>
        <img src="./screenshots/admin/permissions_index.png" width="100%" alt="Permissions">
      </td>
      <td>
        <img src="./screenshots/admin/tasks_index.png" width="100%" alt="Tasks">
      </td>
      <td>
        <img src="./screenshots/admin/projects_index.png" width="100%" alt="Projects">
      </td>
    </tr>
  </tbody>
</table>

### User

<table class="table">
  <thead>
    <tr>
      <th scope="col" width="1000px">User Index</th>
      <th scope="col" width="1000px">Tasks</th>
      <th scope="col" width="1000px">Projects</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td>
        <img src="./screenshots/user/admin_index.png" width="100%" alt="Admin Index">
      </td>
      </td>
      <td>
        <img src="./screenshots/user/tasks_index.png" width="100%" alt="Tasks">
      </td>
      <td>
        <img src="./screenshots/user/projects_index.png" width="100%" alt="Projects">
      </td>
    </tr>
  </tbody>
</table>

---

## Assignment 4 — AI-Powered Laravel Project Auditing

This repository extends the open-source **TaskSquad** project (Laravel + Livewire) with a structured security, performance, database, code quality, and testing audit.

### 1. Local Setup (Task 1)

During initial local setup on SQLite, two upstream issues blocked `php artisan migrate`:
- `AuthServiceProvider::boot()` queried `Permissions::all()` before the `permissions` table existed.
- Four Livewire components still imported the removed `LivewireAlert` trait after `composer.json` bumped `jantinnerezo/livewire-alert` to `^4.1`.

Both blockers were resolved to run migrations and seeders locally (`database/database.sqlite` is git-ignored).

To run locally:
```bash
cp .env.example .env
composer install
php artisan key:generate
php artisan migrate --seed
php artisan test
php artisan serve
```

### 2. Installed Agent Skills (Task 2)

Seven skills were reviewed and installed under `.claude/skills/` covering all five audit domains:

| Category | Installed Skill | Source Repository |
|---|---|---|
| Security Audit | `laravel-owasp-security` | `AsyrafHussin/agent-skills` |
| Performance Audit | `cache-opportunities`, `livewire-audit` | `edulazaro/laraclaude` |
| Database Optimization | `laravel-database-optimization`, `migration-index-reviewer` | `AsyrafHussin/agent-skills`, `me-shaon/agent-skills` |
| Code Review & Architecture | `laravel-best-practices` | `AsyrafHussin/agent-skills` |
| Testing & QA | `laravel-testing` | `AsyrafHussin/agent-skills` |

### 3. Audit & Validation Reports (Tasks 3 & 4)

All read-only audit findings, false positives identified during manual verification, and prioritization are documented in `docs/`:
- [docs/SECURITY_REPORT.md](docs/SECURITY_REPORT.md)
- [docs/PERFORMANCE_REPORT.md](docs/PERFORMANCE_REPORT.md)
- [docs/DATABASE_REPORT.md](docs/DATABASE_REPORT.md)
- [docs/CODE_REVIEW_REPORT.md](docs/CODE_REVIEW_REPORT.md)
- [docs/TESTING_REPORT.md](docs/TESTING_REPORT.md)
- [docs/IMPROVEMENTS.md](docs/IMPROVEMENTS.md)

### 4. Optimization Results Summary (Task 5)

| Metric | Before | After |
|---|---:|---:|
| Database Queries (4 admin pages / `/admin/tasks`) | 78 total / 29 on tasks | 26 total / 7 on tasks |
| Response Time (`/admin/tasks`, `/admin/projects`) | 56.26 ms / 59.42 ms | 45.78 ms / 43.85 ms (same-layout baseline) |
| Memory Consumption (`Admin\Index` data allocation) | 46.67 KB (`User::all()`) | 1.18 KB (cached stats) |
| Security Issues (Confirmed Critical/High) | 7 | 0 |
| Automated Tests (`php artisan test`) | 1 default smoke test | 11 tests / 31 assertions passing |

