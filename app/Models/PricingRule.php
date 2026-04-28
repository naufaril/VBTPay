<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class PricingRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'bill_type',
        'base_price',
        'rule_type',
        'conditions',
        'modifier_value',
        'effective_from',
        'effective_until',
        'is_active',
        'description',
        'created_by',
    ];

    protected $casts = [
        'conditions'      => 'array',
        'base_price'      => 'decimal:2',
        'modifier_value'  => 'decimal:4',
        'effective_from'  => 'date',
        'effective_until' => 'date',
        'is_active'       => 'boolean',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)
            ->where('effective_from', '<=', now())
            ->where(function ($q) {
                $q->whereNull('effective_until')
                  ->orWhere('effective_until', '>=', now());
            });
    }

    public function scopeForType($query, string $type)
    {
        return $query->where('bill_type', $type);
    }
}