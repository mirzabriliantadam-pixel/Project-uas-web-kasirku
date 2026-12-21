<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Product extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'category_id', 'sku', 'name', 'description', 'image', 'is_featured',
        'cost_price', 'price', 'stock', 'min_stock', 'unit', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'cost_price' => 'integer',
            'price' => 'integer',
            'stock' => 'integer',
            'min_stock' => 'integer',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /** out = habis, low = menipis, ok = aman */
    public function getStockStatusAttribute(): string
    {
        if ($this->stock <= 0) {
            return 'out';
        }

        return $this->stock <= $this->min_stock ? 'low' : 'ok';
    }

    public function getIsSoldOutAttribute(): bool
    {
        return $this->stock <= 0;
    }

    public function getMarginAttribute(): int
    {
        return $this->price - $this->cost_price;
    }

    public function getImageUrlAttribute(): ?string
    {
        if (! $this->image) {
            return null;
        }

        // file lama / eksternal
        if (Str::startsWith($this->image, ['http://', 'https://', '/'])) {
            return $this->image;
        }

        return asset('storage/'.$this->image);
    }

    /** Emoji dekoratif pengganti foto jika menu belum punya gambar. */
    public function getEmojiAttribute(): string
    {
        $text = Str::lower(($this->category?->name ?? '').' '.$this->name);

        return match (true) {
            Str::contains($text, ['kopi', 'latte', 'espresso', 'americano', 'cappuccino', 'mocha']) => '☕',
            Str::contains($text, ['matcha', 'teh', 'tea']) => '🍵',
            Str::contains($text, ['jus', 'juice', 'jeruk', 'stroberi', 'mangga', 'alpukat']) => '🍹',
            Str::contains($text, ['air', 'mineral', 'soda', 'cola']) => '🥤',
            Str::contains($text, ['nasi', 'rice', 'mie', 'ayam', 'geprek', 'soto', 'pasta', 'spaghetti', 'steak']) => '🍛',
            Str::contains($text, ['roti', 'bakery', 'toast', 'croissant', 'kue', 'cake', 'waffle', 'pancake', 'donat', 'dessert']) => '🥐',
            Str::contains($text, ['pisang', 'keripik', 'snack', 'french fries', 'kentang', 'sosis', 'singkong', 'camilan']) => '🍟',
            Str::contains($text, ['pudding', 'puding', 'es krim', 'ice cream']) => '🍮',
            Str::contains($text, ['minuman', 'drink']) => '🧋',
            default => '🍽️',
        };
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    /** Stok habis atau menipis. */
    public function scopeNeedsRestock(Builder $q): Builder
    {
        return $q->whereColumn('stock', '<=', 'min_stock');
    }

    /** Menu yang bisa dipesan pelanggan: aktif dan stok masih ada. */
    public function scopeAvailable(Builder $q): Builder
    {
        return $q->where('is_active', true)->where('stock', '>', 0);
    }
}
