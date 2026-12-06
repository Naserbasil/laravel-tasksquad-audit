<?php

namespace App\Livewire\Support\Admin;

use App\Models\Groups;
use App\Models\Permissions;
use App\Models\Project;
use App\Models\Roles;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Livewire\Component;

class Index extends Component
{
    public function render(): \Illuminate\Foundation\Application|\Illuminate\Contracts\View\View|\Illuminate\Contracts\View\Factory|\Illuminate\View\View
    {
        $user = Auth::user();

        if ($user->isAdmin()) {
            $stats = Cache::remember('admin.dashboard_stats', 60, static fn () => [
                'users' => User::count(),
                'groups' => Groups::count(),
                'roles' => Roles::count(),
                'permissions' => Permissions::count(),
                'tasks' => Task::count(),
                'projects' => Project::count(),
            ]);
        } else {
            $userId = $user->id;
            $stats = Cache::remember("user.{$userId}.dashboard_stats", 60, static fn () => [
                'tasks' => Task::where('owner_id', $userId)->count(),
                'projects' => Project::where('owner_id', $userId)->count(),
            ]);
        }

        return view('livewire.support.admin.index', compact('stats'));
    }
}
