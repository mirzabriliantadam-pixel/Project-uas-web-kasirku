<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Transaction extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'subtotal' => 'integer',
            'discount' => 'integer',
            'total' => 'integer',
            'profit' => 'integer',
            'paid' => 'integer',
            'change_amount' => 'integer',
            'voided_at' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(TransactionItem::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function voidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function scopePaid(Builder $q): Builder
    {
        return $q->where('status', 'paid');
    }

    /** Filter tanggal (inklusif). Nilai kosong = tanpa batas. */
    public function scopeBetweenDates(Builder $q, ?string $from, ?string $to): Builder
    {
        return $q
            ->when($from, fn ($q) => $q->where('created_at', '>=', $from.' 00:00:00'))
            ->when($to, fn ($q) => $q->where('created_at', '<=', $to.' 23:59:59'));
    }

    public function getIsVoidAttribute(): bool
    {
        return $this->status === 'void';
    }

    public function getMethodLabelAttribute(): string
    {
        return config('kasirku.payment_methods')[$this->payment_method] ?? $this->payment_method;
    }

    public function getItemCountAttribute(): int
    {
        return (int) $this->items->sum('qty');
    }

    /** Nomor nota berikutnya untuk hari ini: INV-20261109-0001 */
    public static function nextInvoiceNo(): string
    {
        $prefix = 'INV-'.now()->format('Ymd').'-';
        $last = static::where('invoice_no', 'like', $prefix.'%')->max('invoice_no');
        $seq = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }
}
