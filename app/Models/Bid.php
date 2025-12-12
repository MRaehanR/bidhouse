<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Bid extends Model
{
    use HasFactory;
    protected $fillable = [
        'item_id',
        'user_id',
        'bid_amount',
    ];

    protected function casts(): array
    {
        return [
            'bid_amount' => 'decimal:2',
        ];
    }

    /**
     * Relationship: Bid belongs to item
     */
    public function item()
    {
        return $this->belongsTo(Item::class);
    }

    /**
     * Relationship: Bid belongs to user
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
