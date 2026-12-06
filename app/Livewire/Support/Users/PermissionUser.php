<?php

namespace App\Livewire\Support\Users;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Validate;
use Livewire\Component;

class PermissionUser extends Component
{

    #[Validate('required|array')]
    public $permissions = [];
    #[Validate('required|array')]
    public $roles = [];
    public User $user;

    public function mount(User $user): void
    {
        Gate::authorize('users_index');
        $this->user = $user;
        $this->roles = $user->roles->pluck('id')->toArray();
        $this->permissions = $user->permissions()->pluck('id')->toArray();
    }

    public function savePermissionUser(): void
    {
        Gate::authorize('users_index');

        $this->user->roles()->sync($this->roles ?? []);
        $this->user->permissions()->sync($this->permissions ?? []);

        $this->dispatch('toastr:warning', message: 'دسترسی جدید برای کاربر ایجاد شد.');
        $this->redirectRoute('users.index');
    }

    public function render(): \Illuminate\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View|\Illuminate\View\View
    {
        return view('livewire.support.users.permissionUser');
    }
}
