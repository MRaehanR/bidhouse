<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Item extends Model
{
    use HasFactory;
    protected $fillable = [
        'name',
        'description',
        'starting_price',
        'current_price',
        'min_bid_increment',
        'image_url',
        'start_time',
        'end_time',
        'status',
        'winner_id',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'starting_price' => 'decimal:2',
            'current_price' => 'decimal:2',
            'min_bid_increment' => 'decimal:2',
            'start_time' => 'datetime',
            'end_time' => 'datetime',
        ];
    }

    /**
     * Relationship: Item belongs to admin
     */
    public function admin()
    {
        return $this->belongsTo(Admin::class, 'created_by');
    }

    /**
     * Relationship: Item has many bids
     */
    public function bids()
    {
        return $this->hasMany(Bid::class);
    }

    /**
     * Relationship: Item has a winner (user)
     */
    public function winner()
    {
        return $this->belongsTo(User::class, 'winner_id');
    }

    /**
     * Get the highest bid for this item
     */
    public function highestBid()
    {
        return $this->hasOne(Bid::class)->latestOfMany('bid_amount');
    }

    /**
     * Scope: Get only active items
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active')
                     ->where('start_time', '<=', now())
                     ->where('end_time', '>', now());
    }

    /**
     * Check if item is currently active for bidding
     */
    public function isActive(): bool
    {
        return $this->status === 'active' 
            && $this->start_time <= now() 
            && $this->end_time > now();
    }
}
