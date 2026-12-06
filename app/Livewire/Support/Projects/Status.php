<?php

namespace App\Livewire\Support\Projects;

use App\Models\Project;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Validate;
use Livewire\Component;

class Status extends Component
{
    #[Validate('required|exists:project_statuses,id')]
    public $status_id;
    public Project $project;

    public function mount($id): void
    {
        $this->project = Project::findOrFail($id);
        $this->authorizeProjectAccess();
        $this->status_id = $this->project->status_id;
    }

    public function statusProject(): void
    {
        $this->authorizeProjectAccess();
        $this->validate();

        $this->project->update(['status_id' => $this->status_id]);

        $this->dispatch('toastr:success', message: 'وضعیت با موفقیت به روز رسانی شد');
        $this->redirectRoute('projects.index');
    }

    protected function authorizeProjectAccess(): void
    {
        $user = Auth::user();
        abort_unless(
            $user && ($user->isAdmin() || (int) $this->project->owner_id === (int) $user->id),
            403
        );
    }

    public function render(): \Illuminate\Foundation\Application|\Illuminate\Contracts\View\View|\Illuminate\Contracts\View\Factory|\Illuminate\View\View
    {
        return view('livewire.support.projects.status');
    }
}
