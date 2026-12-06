<?php

namespace App\Livewire\Support\Users;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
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

    public function loadUsers(): void
    {
        $this->readyToLoad = true;
    }

    public function deleteUser($id): void
    {
        $actor = Auth::user();
        abort_unless($actor && ($actor->isAdmin() || Gate::allows('users_index')), 403);
        abort_if((int) $id === (int) $actor->id, 403);

        $user = User::findOrFail($id);
        $user->delete();
        Cache::forget('users.trashed_count');
        $this->dispatch('toastr:warning', message: 'کاربر به زباله دان فرستاده شد.');
    }

    public function render(): \Illuminate\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View|\Illuminate\View\View
    {
        $users = $this->readyToLoad
            ? User::query()
                ->when(filled($this->search), function ($query) {
                    $term = "%{$this->search}%";
                    $query->where(function ($q) use ($term) {
                        $q->where('name', 'LIKE', $term)
                            ->orWhere('email', 'LIKE', $term)
                            ->orWhere('mobile', 'LIKE', $term)
                            ->orWhere('phone', 'LIKE', $term)
                            ->orWhere('position', 'LIKE', $term)
                            ->orWhere('id', $this->search);
                    });
                })
                ->latest()
                ->paginate(5)
            : [];

        $trashedCount = Cache::remember('users.trashed_count', 60, static fn () => User::onlyTrashed()->count());

        return view('livewire.support.users.index', compact('users', 'trashedCount'));
    }

}
