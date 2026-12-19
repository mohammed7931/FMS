<?php
namespace App\Models;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class User extends Authenticatable
{
    protected $fillable = ['name','email','password'];
    protected $hidden = ['password','remember_token'];
    protected function casts(): array { return ['password'=>'hashed','is_active'=>'boolean']; }
    public function role(): BelongsTo { return $this->belongsTo(Role::class); }
    public function hasRole(string ...$roles): bool { return $this->is_active && in_array($this->role?->code,$roles,true); }
}
