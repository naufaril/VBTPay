<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class EmergencyLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'handled_by',
        'type',
        'description',
        'latitude',
        'longitude',
        'location_desc',
        'status',
        'responded_at',
        'resolved_at',
    ];

    protected $casts = [
        'responded_at' => 'datetime',
        'resolved_at'  => 'datetime',
        'latitude'     => 'decimal:8',
        'longitude'    => 'decimal:8',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function handler()
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}