<?php

namespace App\Livewire\Support\Tasks;

use App\Models\Task;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Validate;
use Livewire\Component;

class Status extends Component
{
    #[Validate('required|exists:task_statuses,id')]
    public $status_id;
    public Task $task;

    public function mount($id): void
    {
        $this->task = Task::findOrFail($id);
        $this->authorizeTaskAccess();
        $this->status_id = $this->task->status_id;
    }

    public function statusProject(): void
    {
        $this->authorizeTaskAccess();
        $this->validate();

        $this->task->update(['status_id' => $this->status_id]);

        $this->dispatch('toastr:success', message: 'وضعیت با موفقیت به روز رسانی شد');
        $this->redirectRoute('tasks.index');
    }

    protected function authorizeTaskAccess(): void
    {
        $user = Auth::user();
        abort_unless(
            $user && ($user->isAdmin() || (int) $this->task->owner_id === (int) $user->id),
            403
        );
    }
    public function render(): \Illuminate\Foundation\Application|\Illuminate\Contracts\View\View|\Illuminate\Contracts\View\Factory|\Illuminate\View\View
    {
        return view('livewire.support.tasks.status');
    }
}
