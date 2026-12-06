<?php

namespace App\Livewire\Support\Tasks;

use App\Models\Task;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Show extends Component
{
    public $id;
    public Task $task;

    public function mount($id): void
    {
        $this->id = $id;
        $this->task = Task::with(['status', 'user', 'owner'])->findOrFail($id);

        $user = Auth::user();
        abort_unless(
            $user && ($user->isAdmin() || (int) $this->task->owner_id === (int) $user->id || (int) $this->task->user_id === (int) $user->id),
            403
        );
    }

    public function render(): \Illuminate\Foundation\Application|\Illuminate\Contracts\View\View|\Illuminate\Contracts\View\Factory|\Illuminate\View\View
    {
        return view('livewire.support.tasks.show');
    }
}
