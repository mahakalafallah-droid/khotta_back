<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;


class Book extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'price'      => 'float',
        'rating'     => 'float',
        'pages'      => 'integer',
        'stock'      => 'integer',
        'bestseller' => 'boolean',
        'is_kids'    => 'boolean',
        'hidden'     => 'boolean'
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(Author::class);
    }

    public function borrowings(): HasMany
    {
        return $this->hasMany(Borrowing::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class)->where('hidden', false);
    }

    public function scopeVisible($query)
    {
        return $query->where('hidden', false);
    }

    public function scopeBestsellers($query)
    {
        return $query->where('hidden', false)
                     ->where(function ($q) {
                         $q->where('bestseller', true)
                           ->orWhere('rating', '>=', 4.8);
                     });
    }

    public function scopeKidsOnly($query)
    {
        return $query->where('hidden', false)
                     ->where(function ($q) {
                         $q->where('is_kids', true)
                           ->orWhere('age_group', 'like', '%الصغار%');
                     });
    }
}