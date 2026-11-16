<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    protected $fillable = ['product_id', 'user_id', 'type', 'qty', 'stock_after', 'note'];

    public const TYPES = [
        'in' => 'Stok masuk',
        'out' => 'Stok keluar',
        'adjust' => 'Penyesuaian',
        'sale' => 'Penjualan',
        'void' => 'Pembatalan',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    /** Catat pergerakan stok sekaligus (dipanggil setelah stok produk diubah). */
    public static function record(Product $product, string $type, int $qty, ?string $note = null, ?int $userId = null): self
    {
        return static::create([
            'product_id' => $product->id,
            'user_id' => $userId ?? auth()->id(),
            'type' => $type,
            'qty' => $qty,
            'stock_after' => $product->stock,
            'note' => $note,
        ]);
    }
}
