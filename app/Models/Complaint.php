<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Complaint extends Model
{
    protected $fillable = [
        'user_id', 'assigned_to', 'ticket_number', 'title',
        'description', 'category', 'priority', 'status',
        'attachment', 'resolved_at', 'rating', 'feedback',
    ];

    protected $casts = ['resolved_at' => 'datetime'];

    public function user() { return $this->belongsTo(User::class); }
    public function assignee() { return $this->belongsTo(User::class, 'assigned_to'); }
    public function activities() { return $this->hasMany(ComplaintActivity::class); }

    public static function generateTicketNumber(): string
    {
        $prefix = 'TKT';
        $date = now()->format('Ymd');
        $count = self::whereDate('created_at', today())->count() + 1;
        return "{$prefix}-{$date}-" . str_pad($count, 3, '0', STR_PAD_LEFT);
    }
}