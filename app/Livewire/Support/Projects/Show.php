<?php

namespace App\Livewire\Support\Projects;

use App\Models\Project;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Show extends Component
{
    public $id;
    public Project $project;

    public function mount($id): void
    {
        $this->id = $id;
        $this->project = Project::with(['status', 'user', 'owner'])->findOrFail($id);

        $user = Auth::user();
        abort_unless(
            $user && ($user->isAdmin() || (int) $this->project->owner_id === (int) $user->id || (int) $this->project->user_id === (int) $user->id),
            403
        );
    }

    public function render(): \Illuminate\Foundation\Application|\Illuminate\Contracts\View\View|\Illuminate\Contracts\View\Factory|\Illuminate\View\View
    {
        return view('livewire.support.projects.show');
    }
}
