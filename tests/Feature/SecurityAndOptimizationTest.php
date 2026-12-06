<?php

namespace Tests\Feature;

use App\Livewire\Support\Tasks\Index as TasksIndex;
use App\Livewire\Support\Tasks\Show as TasksShow;
use App\Livewire\Support\Users\Edit as UsersEdit;
use App\Models\Permissions;
use App\Models\Roles;
use App\Models\Task;
use App\Models\TaskStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class SecurityAndOptimizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\DatabaseSeeder::class);
    }

    public function test_guests_cannot_access_admin_routes(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $this->get('/admin/tasks')->assertRedirect('/login');
    }

    public function test_logout_requires_post_and_invalidates_session(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/admin/logout')->assertStatus(405);

        $this->actingAs($user)
            ->post('/admin/logout')
            ->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_non_owner_cannot_view_or_delete_another_users_task(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $otherUser->givePermission('tasks_index');
        $otherUser->givePermission('deletes_index');

        $status = TaskStatus::first();
        $task = Task::create([
            'type_id' => 1,
            'title' => 'Private Owner Task',
            'description' => 'Secret task notes',
            'user_id' => $owner->id,
            'owner_id' => $owner->id,
            'priority_id' => 1,
            'status_id' => $status->id,
        ]);

        $this->actingAs($otherUser)
            ->get(route('tasks.show', $task->id))
            ->assertForbidden();

        Livewire::actingAs($otherUser)
            ->test(TasksIndex::class)
            ->call('deleteTasks', $task->id)
            ->assertForbidden();

        $this->assertDatabaseHas('tasks', ['id' => $task->id]);
    }

    public function test_owner_can_view_and_delete_own_task_when_permitted(): void
    {
        $owner = User::factory()->create();
        $owner->givePermission('tasks_index');
        $owner->givePermission('deletes_index');

        $status = TaskStatus::first();
        $task = Task::create([
            'type_id' => 1,
            'title' => 'Owner Task',
            'description' => 'Visible details',
            'user_id' => $owner->id,
            'owner_id' => $owner->id,
            'priority_id' => 1,
            'status_id' => $status->id,
        ]);

        $this->actingAs($owner)
            ->get(route('tasks.show', $task->id))
            ->assertOk()
            ->assertSee('Owner Task');

        Livewire::actingAs($owner)
            ->test(TasksIndex::class)
            ->call('deleteTasks', $task->id)
            ->assertOk();

        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
    }

    public function test_task_description_escapes_html_to_prevent_stored_xss(): void
    {
        $admin = User::factory()->create();
        $adminRole = Roles::where('title', 'isAdmin')->first();
        $admin->roles()->attach($adminRole->id);

        $status = TaskStatus::first();
        $task = Task::create([
            'type_id' => 1,
            'title' => 'XSS Check Task',
            'description' => '<script>alert("xss")</script>',
            'user_id' => $admin->id,
            'owner_id' => $admin->id,
            'priority_id' => 1,
            'status_id' => $status->id,
        ]);

        Livewire::actingAs($admin)
            ->test(TasksShow::class, ['id' => $task->id])
            ->assertDontSee('<script>alert("xss")</script>', false)
            ->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', false);
    }

    public function test_user_mass_assignment_cannot_escalate_privileges(): void
    {
        $user = User::create([
            'name' => 'Regular User',
            'email' => 'regular@example.com',
            'password' => 'secret1234',
            'is_admin' => 1,
            'is_staff' => 1,
            'role_id' => 1,
        ]);

        $this->assertNull($user->is_admin);
        $this->assertNull($user->role_id);
        $this->assertFalse($user->isAdmin());
    }

    public function test_user_edit_rejects_non_image_upload(): void
    {
        $admin = User::factory()->create();
        $adminRole = Roles::where('title', 'isAdmin')->first();
        $admin->roles()->attach($adminRole->id);

        $target = User::factory()->create();
        $fakePhp = UploadedFile::fake()->create('shell.php', 10, 'application/x-php');

        Livewire::actingAs($admin)
            ->test(UsersEdit::class, ['user' => $target])
            ->set('pic', $fakePhp)
            ->call('editUser')
            ->assertHasErrors(['pic']);
    }

    public function test_tasks_index_avoids_n_plus_one_and_filters_by_search(): void
    {
        $admin = User::factory()->create();
        $adminRole = Roles::where('title', 'isAdmin')->first();
        $admin->roles()->attach($adminRole->id);

        $status = TaskStatus::first();
        for ($i = 1; $i <= 10; $i++) {
            Task::create([
                'type_id' => 1,
                'title' => $i === 1 ? 'Urgent Invoice Fix' : "Routine Task {$i}",
                'description' => "Details {$i}",
                'user_id' => $admin->id,
                'owner_id' => $admin->id,
                'priority_id' => 1,
                'status_id' => $status->id,
            ]);
        }

        DB::flushQueryLog();
        DB::enableQueryLog();

        $component = Livewire::actingAs($admin)->test(TasksIndex::class);

        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThanOrEqual(8, $queryCount);

        $component
            ->set('search', 'Urgent Invoice')
            ->assertSee('Urgent Invoice Fix')
            ->assertDontSee('Routine Task 2');
    }

    public function test_admin_dashboard_renders_layout_and_sidebar(): void
    {
        $admin = User::factory()->create();
        $adminRole = Roles::where('title', 'isAdmin')->first();
        $admin->roles()->attach($adminRole->id);

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('TaskSquad');
    }
}
