<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $fillable = ['name', 'icon', 'sort_order'];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /** Emoji kategori untuk tampilan chip menu. */
    public function getEmojiAttribute(): string
    {
        if ($this->icon) {
            return $this->icon;
        }

        $name = mb_strtolower($this->name);

        return match (true) {
            str_contains($name, 'kopi') || str_contains($name, 'coffee') => '☕',
            str_contains($name, 'teh') || str_contains($name, 'tea') || str_contains($name, 'minum') => '🧋',
            str_contains($name, 'makan') || str_contains($name, 'food') => '🍛',
            str_contains($name, 'snack') || str_contains($name, 'camil') || str_contains($name, 'dessert') || str_contains($name, 'kue') => '🍟',
            default => '🍽️',
        };
    }
}
