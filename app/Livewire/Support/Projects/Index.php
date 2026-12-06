<?php

namespace App\Livewire\Support\Projects;

use App\Models\Project;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';
    public $search;
    protected $queryString = ['search'];
    public $readyToLoad = true;

    public function loadProjects(): void
    {
        $this->readyToLoad = true;
    }

    public function deleteProjects($id): void
    {
        $user = Auth::user();
        abort_unless($user && ($user->isAdmin() || Gate::allows('deletes_index')), 403);

        $project = Project::findOrFail($id);
        abort_unless($user->isAdmin() || (int) $project->owner_id === (int) $user->id, 403);

        $project->delete();
        $this->dispatch('toastr:success', message: 'پروژه با موفقیت حذف شد');
    }

    public function render(): \Illuminate\Foundation\Application|\Illuminate\Contracts\View\View|\Illuminate\Contracts\View\Factory|\Illuminate\View\View
    {
        $projects = Project::with('status')
            ->when(!Auth::user()->isAdmin(), function ($query) {
                $query->where('owner_id', Auth::id());
            })
            ->when(filled($this->search), function ($query) {
                $query->where('title', 'LIKE', "%{$this->search}%");
            })
            ->latest()
            ->paginate(10);

        return view('livewire.support.projects.index', compact('projects'));
    }
}
