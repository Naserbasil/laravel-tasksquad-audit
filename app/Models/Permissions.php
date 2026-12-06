<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Permissions extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::saved(static fn () => Cache::forget('auth.permissions'));
        static::deleted(static fn () => Cache::forget('auth.permissions'));
    }

    protected $fillable=[
        'title',
        'value'
    ];

    public function users(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(User::class, 'permissions_user', 'permission_id','user_id');
    }
    public function roles(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Roles::class, 'permissions_role', 'permission_id','role_id');
    }
}
