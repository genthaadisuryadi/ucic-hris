<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PayrollPeriod extends Model
{
    public const STATUS_BELUM = 'BELUM_DIBAYARKAN';

    public const STATUS_SUDAH = 'SUDAH_DIBAYARKAN';

    public const PAYMENT_REGULER = 'reguler';

    public const PAYMENT_TAMBAHAN = 'tambahan';

    protected $fillable = [
        'periode',
        'status_pembayaran',
        'status_pembayaran_reguler',
        'paid_reguler_at',
        'status_pembayaran_tambahan',
        'paid_tambahan_at',
        'paid_at',
        'catatan',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'paid_at' => 'datetime',
        'paid_reguler_at' => 'datetime',
        'paid_tambahan_at' => 'datetime',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(PayrollPlanItem::class, 'payroll_period_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function getLabelPeriodeAttribute(): string
    {
        try {
            return Carbon::createFromFormat('Y-m', $this->periode)->translatedFormat('F Y');
        } catch (\Throwable) {
            return (string) $this->periode;
        }
    }

    public function isRegulerPaid(): bool
    {
        return $this->status_pembayaran_reguler === self::STATUS_SUDAH;
    }

    public function isTambahanPaid(): bool
    {
        return $this->status_pembayaran_tambahan === self::STATUS_SUDAH;
    }

    public function isPaid(): bool
    {
        return $this->status_pembayaran === self::STATUS_SUDAH
            || ($this->isRegulerPaid() && $this->isTambahanPaid());
    }

    public function getRegulerStatusLabelAttribute(): string
    {
        return $this->isRegulerPaid() ? 'Sudah Dibayarkan' : 'Belum Dibayarkan';
    }

    public function getTambahanStatusLabelAttribute(): string
    {
        return $this->isTambahanPaid() ? 'Sudah Dibayarkan' : 'Belum Dibayarkan';
    }

    public function getStatusLabelAttribute(): string
    {
        if ($this->isRegulerPaid() && $this->isTambahanPaid()) {
            return 'Sudah Dibayarkan';
        }

        if ($this->isRegulerPaid()) {
            return 'Reguler Sudah · Tambahan Belum';
        }

        if ($this->isTambahanPaid()) {
            return 'Reguler Belum · Tambahan Sudah';
        }

        return 'Belum Dibayarkan';
    }
}