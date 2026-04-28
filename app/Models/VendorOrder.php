<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class VendorOrder extends Model
{
    use HasFactory;

    protected $fillable = [
        'vendor_id', 'user_id', 'description',
        'schedule_at', 'notes', 'status',
    ];

    protected $casts = ['schedule_at' => 'datetime'];

    public function vendor() { return $this->belongsTo(Vendor::class); }
    public function user() { return $this->belongsTo(User::class); }
}