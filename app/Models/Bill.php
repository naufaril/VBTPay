<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Bill extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'type', 'base_amount', 'dynamic_amount',
        'final_amount', 'billing_month', 'billing_year',
        'due_date', 'status', 'invoice_number', 'pricing_breakdown',
    ];

    protected $casts = [
        'due_date' => 'date',
        'pricing_breakdown' => 'array',
        'base_amount' => 'decimal:2',
        'final_amount' => 'decimal:2',
    ];

    public function user() { return $this->belongsTo(User::class); }
    public function payment() { return $this->hasOne(Payment::class); }

    public function getIsOverdueAttribute(): bool
    {
        return $this->status === 'unpaid' && $this->due_date->isPast();
    }

    public static function generateInvoiceNumber(string $type, int $month, int $year): string
    {
        $prefix = strtoupper(substr($type, 0, 3));
        $count = self::where('billing_month', $month)->where('billing_year', $year)->count() + 1;
        return "VBT-{$prefix}-{$year}{$month}-" . str_pad($count, 4, '0', STR_PAD_LEFT);
    }
}