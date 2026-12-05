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

    protected $fillable = [
        'periode',
        'status_pembayaran',
        'paid_at',
        'catatan',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'paid_at' => 'datetime',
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

    public function getStatusLabelAttribute(): string
    {
        return $this->status_pembayaran === self::STATUS_SUDAH
            ? 'Sudah Dibayarkan'
            : 'Belum Dibayarkan';
    }

    public function isPaid(): bool
    {
        return $this->status_pembayaran === self::STATUS_SUDAH;
    }
}