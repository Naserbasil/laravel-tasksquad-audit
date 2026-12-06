# Code Review & Architecture Report

- **Project:** TaskSquad (Laravel + Livewire 4)
- **Skill Used:** `.claude/skills/laravel-best-practices/SKILL.md`

> Audit executed in read-only mode to identify architectural issues, runtime bugs, and maintainability gaps.

## Findings Table

| Issue | File & Line | Severity | Suggested Solution |
|---|---|---|---|
| Permission names seeded (`created_index`, `deleted_index`) do not match routes/Blade checks (`creates_index`, `deletes_index`) | `database/seeders/PermissionsSeeder.php:23-24`, `routes/web.php:32,37,42,47,54`, `resources/views/livewire/support/tasks/index.blade.php:7,36` | High | Align permission titles across seeder, routes, and views (`creates_index`, `deletes_index`) |
| `Tasks\Show` & `Projects\Show` overwrite `$this->task`/`$this->project` with `find($this->id)` where `$this->id` is never assigned in `mount($id)` | `app/Livewire/Support/Tasks/Show.php:12-22`, `app/Livewire/Support/Projects/Show.php:12-22` | Critical | Remove redundant `loadTasks()`/`loadProjects()` and load via `findOrFail($id)` in `mount($id)` |
| Task & Project search inputs (`wire:model.live="search"`) are ignored by `render()` | `app/Livewire/Support/Tasks/Index.php:16,34-36`, `app/Livewire/Support/Projects/Index.php:15,33-35` | Medium | Apply `->when(filled($this->search), ...)` filtering by `title` in `render()` |
| Invalid relationship property assignment in `PermissionUser::savePermissionUser()` | `app/Livewire/Support/Users/PermissionUser.php:35-38` | High | Remove `$user->roles()->role_id = ...` and `$user->permissions()->user_id = ...`; rely on `sync()` |
| Copy-paste toast message says "Project created" when deleting a project | `app/Livewire/Support/Projects/Index.php:28` | Low | Fix message text to indicate deletion (`پروژه با موفقیت حذف شد`) |
| Null pointer crash risk when deleting missing record (`Task::find($id)->delete()`) or missing status relation (`$row->status->value`) | `app/Livewire/Support/Tasks/Index.php:27-28`, `app/Livewire/Support/Projects/Index.php:26-27`, `resources/views/livewire/support/tasks/index.blade.php:31` | Medium | Use `findOrFail($id)` in delete handlers and null-safe `$row->status?->value` in Blade |
| Duplicate semicolon typo in route definition | `routes/web.php:41` | Low | Remove extra semicolon (`;;` -> `;`) |
| `Roles::permissions()` omits explicit pivot table name (`permissions_role`) unlike `Permissions::roles()` | `app/Models/Roles.php:22-25`, `app/Models/Permissions.php:21-24` | Low | Explicitly specify `'permissions_role', 'role_id', 'permission_id'` if used |
| `Users\Trash::deleteTrash()` mixes `public_path("users/$user->pic")` while `Users\Create` stores via `storeAs("users/$year/$month", ...)` on default disk | `app/Livewire/Support/Users/Trash.php:25-29` | Medium | Use `Storage::delete($user->pic)` consistently with how files are stored |

## Architectural Observations

- Business logic and authorization are currently split awkwardly between route middleware (`can:tasks_index`) and Blade directives (`@can`), leaving Livewire public actions unprotected.
- `Admin\Index` fetches `User::all()` even though the dashboard Blade file queries counts directly via static `Model::count()` calls instead of receiving data from the component class.
- `Tasks\Create` and `Projects\Create` call `User::where('is_staff', 1)->get()` on every keystroke (`wire:model` / `updated()`) because there is no caching or `#[Computed]` property.
