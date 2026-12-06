<?php

namespace App\Livewire\Support\Roles;

use App\Models\Roles;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';
    public $search;
    protected $queryString = ['search'];
    public $readyToLoad = true;

    public function loadRoles(): void
    {
        $this->readyToLoad = true;
    }

    public function deleteRole($id): void
    {
        $role = Roles::find($id);
        $role->delete();
        $this->dispatch('toastr:success', message: 'مقام با موفقیت حذف شد');
    }

    public function render(): \Illuminate\Foundation\Application|\Illuminate\Contracts\View\View|\Illuminate\Contracts\View\Factory|\Illuminate\View\View
    {
        $roles = $this->readyToLoad
            ? Roles::query()
                ->when(filled($this->search), function ($query) {
                    $term = "%{$this->search}%";
                    $query->where(function ($q) use ($term) {
                        $q->where('title', 'LIKE', $term)
                            ->orWhere('value', 'LIKE', $term)
                            ->orWhere('id', $this->search);
                    });
                })
                ->latest()
                ->paginate(15)
            : [];

        return view('livewire.support.roles.index', compact('roles'));
    }
}
