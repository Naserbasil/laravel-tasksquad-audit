# Performance Audit Report

- **Project:** TaskSquad (Laravel + Livewire 4)
- **Skills Used:** `.claude/skills/cache-opportunities/SKILL.md`, `.claude/skills/livewire-audit/SKILL.md`

> Audit executed in read-only mode. Baseline numbers were collected locally on SQLite with 16 users, 5 groups, 30 tasks, and 20 projects.

## Findings Table

| Issue | File & Line | Severity | Suggested Solution |
|---|---|---|---|
| `Permissions::all()` queried on every request boot without caching | `app/Providers/AuthServiceProvider.php:31-37` | High | Cache the permissions list with `Cache::remember()` and invalidate on permission changes |
| `User::isAdmin()` triggers a DB query on every single `@can` / `Gate::before` check (13 queries per page on `/admin/tasks`) | `app/Models/User.php:101-104`, `app/Providers/AuthServiceProvider.php:26-29` | Critical | Cache the `isAdmin` result per request on the `User` model instance or check `$this->roles` when already loaded |
| Dashboard loads entire `users` table (`User::all()`) into memory without using `$user` in the view | `app/Livewire/Support/Admin/Index.php:17` | High | Remove the unused `User::all()` query and pass only needed aggregate counts |
| 6 uncached `Model::count()` queries executed directly inside the admin dashboard Blade view | `resources/views/livewire/support/admin/index.blade.php:28,36,44,52,60,68` | Medium | Move dashboard statistics into `Admin\Index` and cache counts with short TTL (`Cache::remember`) |
| `User::onlyTrashed()->count()` executed directly inside Blade view on every users table render/search | `resources/views/livewire/support/users/index.blade.php:8` | Low | Move trashed user count to `Users\Index` and cache or query cleanly |
| `Tasks\Show` and `Projects\Show` execute the same `find()` query twice in `mount()` + `loadTasks()`/`loadProjects()` | `app/Livewire/Support/Tasks/Show.php:12-22`, `app/Livewire/Support/Projects/Show.php:12-22` | Medium | Fetch once with `findOrFail($id)` and eager-load relationships (`with(['status', 'user', 'owner'])`) |
| `sidebar.blade.php` lazy-loads `auth()->user()->roles->first()` on every admin page load | `resources/views/livewire/support/admin/inc/sidebar.blade.php:13` | Low | Reuse loaded `roles` relation so `isAdmin()` and sidebar share one query |

## Baseline Measurements (Before Optimization)

Measured locally via `php artisan` / HTTP Kernel (`10` warmed requests per route):

| Route | SQL Queries | Avg Response Time |
|---|---|---|
| `/admin` | 12 | 40.50 ms |
| `/admin/tasks` | 29 | 56.26 ms |
| `/admin/projects` | 29 | 59.42 ms |
| `/admin/users` | 8 | 43.25 ms |
| **Total (4 pages)** | **78 queries** | **199.43 ms** (Peak memory: **30.00 MB**) |

Note: `/admin/tasks` alone ran 28–29 queries for just 10 rows because each row triggered both a lazy-loaded `task_statuses` query and a `roles` count query inside `@can('deletes_index')`.
