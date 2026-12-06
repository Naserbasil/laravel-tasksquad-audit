<?php

namespace App\Livewire\Support\Tasks;

use App\Models\Task;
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

    public function loadTasks(): void
    {
        $this->readyToLoad = true;
    }

    public function deleteTasks($id): void
    {
        $user = Auth::user();
        abort_unless($user && ($user->isAdmin() || Gate::allows('deletes_index')), 403);

        $task = Task::findOrFail($id);
        abort_unless($user->isAdmin() || (int) $task->owner_id === (int) $user->id, 403);

        $task->delete();
        $this->dispatch('toastr:success', message: 'وظیفه با موفقیت حذف شد');
    }

    public function render(): \Illuminate\Foundation\Application|\Illuminate\Contracts\View\View|\Illuminate\Contracts\View\Factory|\Illuminate\View\View
    {
        $tasks = Task::with('status')
            ->when(!Auth::user()->isAdmin(), function ($query) {
                $query->where('owner_id', Auth::id());
            })
            ->when(filled($this->search), function ($query) {
                $query->where('title', 'LIKE', "%{$this->search}%");
            })
            ->latest()
            ->paginate(10);

        return view('livewire.support.tasks.index', compact('tasks'));
    }
}
