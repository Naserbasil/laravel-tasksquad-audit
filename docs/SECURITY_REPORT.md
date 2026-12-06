# Security Audit Report

- **Project:** TaskSquad (Laravel + Livewire 4)
- **Skill Used:** `.claude/skills/laravel-owasp-security/SKILL.md`
- **Stack Detected:** Laravel PHP + Blade + Livewire (no React/Inertia.js)
- **Dependency Check (`composer audit`):** `No security vulnerability advisories found.`

> Audit executed in read-only mode before applying any code fixes.

## Findings Table

| Issue | File & Line | Severity | Suggested Solution |
|---|---|---|---|
| Stored XSS via unescaped Blade output (`{!! $task->description !!}`) | `resources/views/livewire/support/tasks/show.blade.php:57` | Critical | Escape output with `{{ $task->description }}` instead of `{!! !!}` |
| IDOR / Missing authorization & ownership check on task deletion | `app/Livewire/Support/Tasks/Index.php:25-30` | Critical | Verify `Gate::allows('deletes_index')` and ownership (`isAdmin()` or `owner_id === Auth::id()`) before deleting |
| IDOR / Missing authorization & ownership check on project deletion | `app/Livewire/Support/Projects/Index.php:24-29` | Critical | Enforce permission and ownership check (`isAdmin()` or `owner_id === Auth::id()`) inside `deleteProjects()` |
| Missing authorization check on task/project view & status updates | `app/Livewire/Support/Tasks/Show.php:12-18`, `app/Livewire/Support/Tasks/Status.php:14-26`, `app/Livewire/Support/Projects/Show.php:12-18`, `app/Livewire/Support/Projects/Status.php:14-26` | High | Authorize access so non-admin users can only view/update items they own (`owner_id === Auth::id()`) |
| Unvalidated file upload & raw client filename used on user edit | `app/Livewire/Support/Users/Edit.php:39,90-98` | High | Validate `pic` with `nullable|image|mimes:jpg,jpeg,png,webp|max:2048` and store using `store($directory)` instead of `getClientOriginalName()` |
| Unsafe group/project filename handling (`getClientOriginalName()`) | `app/Livewire/Support/Projects/Create.php:54-62`, `app/Livewire/Support/Groups/Create.php:46-52`, `app/Livewire/Support/Users/Create.php:79-84` | Medium | Validate project `pic` as `image` and use Laravel's generated random filenames (`store()`) |
| Mass Assignment privilege escalation risk (`is_admin`, `is_staff`, `role_id` in `$fillable`) | `app/Models/User.php:23-38` | High | Remove `is_admin`, `is_staff`, and `role_id` from `$fillable` and assign roles/privileges explicitly |
| CSRF-vulnerable logout on `GET` route without session invalidation | `routes/web.php:19`, `app/Http/Controllers/AdminController.php:10-13` | Medium | Convert logout to `POST` with `@csrf`, and call `$request->session()->invalidate()` and `regenerateToken()` |
| Missing server-side Gate check on Livewire user delete & permission sync actions | `app/Livewire/Support/Users/Index.php:25-30`, `app/Livewire/Support/Users/PermissionUser.php:25-42` | High | Call `Gate::authorize('users_index')` / admin check inside Livewire action methods, not only on route middleware |
| Unvalidated `status_id` foreign ID on status update | `app/Livewire/Support/Tasks/Status.php:11-22`, `app/Livewire/Support/Projects/Status.php:11-22` | Low | Add `exists:task_statuses,id` / `exists:project_statuses,id` validation rules |

## Notes from Manual Inspection

- Blade UI hides delete/create buttons with `@can('deletes_index')`, which gives a false sense of security because Livewire component methods (`deleteTasks`, `deleteProjects`, `deleteUser`) can still be invoked directly via `/livewire/update` POST requests by any user who passes the page route middleware (`tasks_index`, `projects_index`, `users_index`).
- `Users\Index` search (`where('name', 'LIKE', "%{$this->search}%")`) was flagged as a candidate for SQL injection during initial scanning, but Laravel's query builder uses PDO parameter binding here, so it is **not** SQL injectable (documented further in the validation report).
