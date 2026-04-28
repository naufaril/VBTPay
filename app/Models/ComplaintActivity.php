<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ComplaintActivity extends Model
{
    use HasFactory;

    protected $fillable = [
        'complaint_id',
        'user_id',
        'action',
        'notes',
        'old_status',
        'new_status',
    ];

    public function complaint()
    {
        return $this->belongsTo(Complaint::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}