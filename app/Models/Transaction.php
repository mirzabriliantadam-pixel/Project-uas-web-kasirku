<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Transaction extends Model
{
    protected $guarded = [];

    /** Status pesanan (alur self-order): Menunggu Pembayaran -> Dikonfirmasi -> Diproses -> Selesai */
    public const ORDER_STATUSES = [
        'pending' => 'Menunggu Pembayaran',
        'confirmed' => 'Pembayaran Dikonfirmasi',
        'processing' => 'Sedang Diproses',
        'done' => 'Selesai',
        'cancelled' => 'Dibatalkan',
    ];

    /** Status pembayaran (kolom `status` lama): pending | paid | void */
    public const PAYMENT_STATUSES = [
        'pending' => 'Belum Bayar',
        'paid' => 'Lunas',
        'void' => 'Batal',
    ];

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
            'confirmed_at' => 'datetime',
            'completed_at' => 'datetime',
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

    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function scopePaid(Builder $q): Builder
    {
        return $q->where('status', 'paid');
    }

    public function scopeSelfOrder(Builder $q): Builder
    {
        return $q->where('order_type', 'self');
    }

    /** Pesanan yang masih berjalan (belum selesai / belum dibatalkan). */
    public function scopeActiveOrders(Builder $q): Builder
    {
        return $q->whereIn('order_status', ['pending', 'confirmed', 'processing']);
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

    public function getIsPendingPaymentAttribute(): bool
    {
        return $this->status === 'pending';
    }

    public function getIsSelfOrderAttribute(): bool
    {
        return $this->order_type === 'self';
    }

    public function getMethodLabelAttribute(): string
    {
        return config('kasirku.payment_methods')[$this->payment_method] ?? $this->payment_method;
    }

    public function getMethodIconAttribute(): string
    {
        return [
            'cash' => 'cash',
            'qris' => 'qr',
            'ewallet' => 'wallet',
            'transfer' => 'bank',
        ][$this->payment_method] ?? 'cash';
    }

    public function getItemCountAttribute(): int
    {
        return (int) $this->items->sum('qty');
    }

    public function getTableLabelAttribute(): string
    {
        return $this->table_number ? 'Meja '.$this->table_number : 'Tanpa meja';
    }

    public function getOrderStatusLabelAttribute(): string
    {
        return self::ORDER_STATUSES[$this->order_status] ?? ucfirst((string) $this->order_status);
    }

    public function getOrderStatusBadgeAttribute(): string
    {
        return [
            'pending' => 'badge-pending',
            'confirmed' => 'badge-confirmed',
            'processing' => 'badge-processing',
            'done' => 'badge-done',
            'cancelled' => 'badge-cancelled',
        ][$this->order_status] ?? 'badge-muted';
    }

    public function getPaymentStatusLabelAttribute(): string
    {
        return self::PAYMENT_STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }

    public function getPaymentStatusBadgeAttribute(): string
    {
        return [
            'pending' => 'badge-pending',
            'paid' => 'badge-ok',
            'void' => 'badge-cancelled',
        ][$this->status] ?? 'badge-muted';
    }

    /**
     * Nomor nota acak per hari: INV-YYYYMMDD-XXXXXXXX.
     *
     * Sengaja tidak berurutan agar halaman status / lacak pesanan (tanpa login)
     * tidak bisa dienumerasi hanya dengan menebak nomor nota berikutnya.
     */
    public static function nextInvoiceNo(): string
    {
        $prefix = 'INV-'.now()->format('Ymd').'-';
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $max = strlen($alphabet) - 1;

        do {
            $suffix = '';
            for ($i = 0; $i < 8; $i++) {
                $suffix .= $alphabet[random_int(0, $max)];
            }
            $invoice = $prefix.$suffix;
        } while (static::where('invoice_no', $invoice)->exists());

        return $invoice;
    }
}
