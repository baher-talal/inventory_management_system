<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasRoles {
        hasPermissionTo as protected hasPermissionToThroughRole;
        getAllPermissions as protected getAllPermissionsThroughRole;
    }

    protected $fillable = ['name', 'email', 'phone', 'password', 'is_active', 'permissions_are_customized'];
    protected $hidden = ['password', 'remember_token'];
    protected $casts = [
        'email_verified_at' => 'datetime',
        'is_active' => 'boolean',
        'permissions_are_customized' => 'boolean',
    ];

    public function hasPermissionTo($permission, $guardName = null): bool
    {
        if ($this->permissions_are_customized) {
            return $this->hasDirectPermission($permission);
        }

        return $this->hasPermissionToThroughRole($permission, $guardName);
    }

    public function getAllPermissions(): Collection
    {
        if ($this->permissions_are_customized) {
            return $this->getDirectPermissions();
        }

        return $this->getAllPermissionsThroughRole();
    }

    public function sales() { return $this->hasMany(Sale::class); }
    public function stockMovements() { return $this->hasMany(StockMovement::class); }
    public function attendances() { return $this->hasMany(Attendance::class); }

    public function todayAttendance()
    {
        return $this->hasOne(Attendance::class)->where('date', today());
    }
}
