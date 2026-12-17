<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Property extends Model
{
    use HasFactory;

    public const STATUS_OPEN = 'open';
    public const STATUS_FUNDED = 'funded';
    public const STATUS_CLOSED = 'closed';

    protected $fillable = [
        'title',
        'location',
        'description',
        'total_value',
        'price_per_unit',
        'total_units',
        'available_units',
        'expected_annual_return',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'total_value' => 'integer',
            'price_per_unit' => 'integer',
            'total_units' => 'integer',
            'available_units' => 'integer',
            'expected_annual_return' => 'decimal:2',
        ];
    }

    public function isOpen(): bool
    {
        return $this->status === self::STATUS_OPEN;
    }

    public function investments(): HasMany
    {
        return $this->hasMany(Investment::class);
    }
}
