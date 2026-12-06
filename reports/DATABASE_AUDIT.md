# Database Optimization Report

- **Project:** TaskSquad (Laravel + Livewire 4, SQLite local / MySQL compatible)
- **Skills Used:** `.claude/skills/laravel-database-optimization/SKILL.md`, `.claude/skills/migration-index-reviewer/SKILL.md`

> Audit executed in read-only mode using code inspection and `DB::enableQueryLog()` on `/admin/tasks` and `/admin/projects`.

## Findings Table

| Issue | File & Line | Severity | Suggested Solution |
|---|---|---|---|
| N+1 query loading `$row->status->value` on tasks list (10 extra queries per page) | `app/Livewire/Support/Tasks/Index.php:34-36`, `resources/views/livewire/support/tasks/index.blade.php:31` | Critical | Eager-load `Task::with('status')` before `paginate(10)` |
| N+1 query loading `$row->status->value` on projects list (10 extra queries per page) | `app/Livewire/Support/Projects/Index.php:33-35`, `resources/views/livewire/support/projects/index.blade.php:33` | Critical | Eager-load `Project::with('status')` before `paginate(10)` |
| Repeated `roles` join query inside `User::isAdmin()` on every Gate check | `app/Models/User.php:101-104` | Critical | Memoize `isAdmin()` per model instance / load `roles` once |
| Missing database indexes on `tasks` filter & foreign key columns (`owner_id`, `user_id`, `status_id`) | `database/migrations/2024_12_11_211513_create_tasks_table.php:18-23` | High | Add a migration indexing `owner_id`, `user_id`, and `status_id` |
| Missing database indexes on `projects` filter & foreign key columns (`owner_id`, `user_id`, `status_id`) | `database/migrations/2024_12_20_232832_create_projects_table.php:18-21` | High | Add a migration indexing `owner_id`, `user_id`, and `status_id` |
| Missing indexes on `users` lookup columns (`is_staff`, `group_id`, `role_id`) | `database/migrations/0001_01_01_000000_create_users_table.php:18-26` | Medium | Add indexes for `is_staff`, `group_id`, and `role_id` used in staff dropdowns |
| Ungrouped `OR LIKE` search queries execute full table scans even when `$search` is empty | `app/Livewire/Support/Users/Index.php:34-39`, `app/Livewire/Support/Groups/Index.php:32-34`, `app/Livewire/Support/Roles/Index.php:32-34`, `app/Livewire/Support/Permissions/Index.php:35-37` | Medium | Wrap search filters in `->when(filled($this->search), fn ($q) => $q->where(...))` |
| `PermissionUser` loads all users (`User::all()`) even though component already holds `$this->user` | `app/Livewire/Support/Users/PermissionUser.php:45` | Medium | Pass roles/permissions lists as needed instead of `User::all()` |
| Missing eager loading on `Tasks\Show` and `Projects\Show` for `user`, `owner`, `status` | `app/Livewire/Support/Tasks/Show.php:15`, `app/Livewire/Support/Projects/Show.php:15` | Low | Use `with(['user', 'owner', 'status'])->findOrFail($id)` |

## Sample Captured SQL Trace (`/admin/tasks`, 10 rows)

From `DB::getQueryLog()`:
- `select * from "tasks" limit 10 offset 0` (1 query)
- `select * from "task_statuses" where "task_statuses"."id" = ? limit 1` (repeated 10 times — N+1)
- `select count(*) as aggregate from "roles" inner join "role_user" ...` (repeated 13 times via `@can`)

Adding `->with('status')` plus memoizing `isAdmin()` eliminates 22+ redundant queries on a single 10-item page.
