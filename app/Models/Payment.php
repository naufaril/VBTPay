<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'bill_id',
        'user_id',
        'validated_by',
        'amount',
        'method',
        'status',
        'proof_image',
        'transaction_ref',
        'notes',
        'paid_at',
        'validated_at',
    ];

    protected $casts = [
        'paid_at'      => 'datetime',
        'validated_at' => 'datetime',
        'amount'       => 'decimal:2',
    ];

    public function bill()
    {
        return $this->belongsTo(Bill::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function validator()
    {
        return $this->belongsTo(User::class, 'validated_by');
    }
}