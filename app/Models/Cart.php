<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cart extends Model
{
    use HasFactory;

    protected $fillable = ['user_id'];

    // Relationships

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function itemsWithProduct(): HasMany
    {
        return $this->hasMany(CartItem::class)->with('product.vendor');
    }

    // Item Sum Helpers

    public function getTotalAttribute(): float
    {
        return $this->items->sum(fn (CartItem $item) => $item->subtotal);
    }

    public function isEmpty(): bool
    {
        return $this->items->isEmpty();
    }

    // Return cart items grouped by vendor_id.

    public function groupedByVendor(): \Illuminate\Support\Collection
    {
        return $this->items
            ->load('product.vendor')
            ->groupBy(fn (CartItem $item) => $item->product->vendor_id);
    }

}
