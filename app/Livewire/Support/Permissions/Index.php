<?php

namespace App\Livewire\Support\Permissions;

use App\Models\Permissions;
use Illuminate\Support\Facades\Cache;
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

    public function loadPermissions(): void
    {
        $this->readyToLoad = true;
    }

    public function deletePermissions($id): void
    {
        Gate::authorize('permissions_index');
        $permissions = Permissions::findOrFail($id);
        $permissions->delete();
        Cache::forget('auth.permissions');
        $this->dispatch('toastr:success', message: 'دسترسی با موفقیت حذف شد');
    }

    public function render(): \Illuminate\Foundation\Application|\Illuminate\Contracts\View\View|\Illuminate\Contracts\View\Factory|\Illuminate\View\View
    {
        $permissions = $this->readyToLoad
            ? Permissions::query()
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

        return view('livewire.support.permissions.index', compact('permissions'));
    }
}
