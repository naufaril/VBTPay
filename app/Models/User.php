<?php
namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

/**
 * @method bool hasRole(string|array $roles)
 * @method bool hasAnyRole(string|array $roles)
 * @method bool hasAllRoles(string|array $roles)
 * @method \Illuminate\Database\Eloquent\Builder role(string|array $roles)
 * @method static \Illuminate\Database\Eloquent\Builder role(string|array $roles)
 * @property-read \Illuminate\Database\Eloquent\Collection $roles
 * @property-read \Illuminate\Database\Eloquent\Collection $permissions
 */
class User extends Authenticatable
{
    use HasApiTokens, Notifiable, HasRoles;

    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'block_number',
        'house_number',
        'avatar',
        'is_active',
        'whatsapp_number',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password'          => 'hashed',
        'is_active'         => 'boolean',
    ];

    public function bills()
    {
        return $this->hasMany(Bill::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function complaints()
    {
        return $this->hasMany(Complaint::class);
    }

    public function emergencies()
    {
        return $this->hasMany(EmergencyLog::class);
    }

    public function getUnpaidBillsCountAttribute(): int
    {
        return $this->bills()->where('status', 'unpaid')->count();
    }

    public function getTotalOutstandingAttribute(): float
    {
        return $this->bills()->where('status', 'unpaid')->sum('final_amount');
    }
}