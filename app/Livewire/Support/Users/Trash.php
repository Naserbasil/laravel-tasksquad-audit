<?php

namespace App\Livewire\Support\Users;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithPagination;

class Trash extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';
    public $readyToLoad = true;

    public function loadUsers(): void
    {
        $this->readyToLoad = true;
    }

    public function deleteTrash($id): void
    {
        Gate::authorize('users_index');
        $user = User::withTrashed()->findOrFail($id);

        if ($user->pic && Storage::exists($user->pic)) {
            Storage::delete($user->pic);
        }

        $user->forceDelete();
        $this->dispatch('toastr:success', message: 'کاربر با موفقیت حذف شد');
    }

    public function recoveryUser($id): void
    {
        Gate::authorize('users_index');
        $user = User::withTrashed()->findOrFail($id);
        $user->restore();
        $this->dispatch('toastr:success', message: 'کاربر با موفقیت بازیابی شد');
    }

    public function render(): \Illuminate\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View|\Illuminate\View\View
    {
        $users = $this->readyToLoad ? DB::table('users')->whereNotNull('deleted_at')->latest()->paginate(15) : [];
        return view('livewire.support.users.trash', compact('users'));
    }
}
