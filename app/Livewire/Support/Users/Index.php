<?php

namespace App\Livewire\Support\Users;

use App\Models\User;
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
        $this->dispatch('toastr:warning', message: 'کاربر به زباله دان فرستاده شد.');
    }

    public function render(): \Illuminate\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View|\Illuminate\View\View
    {
        $users = $this->readyToLoad ? User::where('name','LIKE',"%{$this->search}%")->
        orWhere('email','LIKE',"%{$this->search}%")->
        orWhere('mobile','LIKE',"%{$this->search}%")->
        orWhere('phone','LIKE',"%{$this->search}%")->
        orWhere('position','LIKE',"%{$this->search}%")->
        orWhere('id',$this->search)->latest()->paginate(5) : [];
        return view('livewire.support.users.index', compact('users'));
    }

}
