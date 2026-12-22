<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WholesalePayment extends Model
{
    protected $fillable = [
        'seller_id', 'amount', 'products_allowed', 'period_days', 'status',
        'payment_method', 'transaction_id', 'reject_reason', 'starts_at', 'expires_at',
    ];

    protected $casts = [
        'starts_at'  => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function seller()
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function listings()
    {
        return $this->hasMany(WholesaleListing::class, 'payment_id');
    }

    /** Active and still inside its period. */
    public function scopeRunning($query)
    {
        return $query->where('status', 'active')->where('expires_at', '>', now());
    }

    public function isRunning(): bool
    {
        return $this->status === 'active' && $this->expires_at && $this->expires_at->isFuture();
    }

    public function freeSlots(): int
    {
        return max(0, $this->products_allowed - $this->listings()->count());
    }

    /** Start the listing period. Called when the super admin approves (or posts for free). */
    public function activate(): void
    {
        $this->update([
            'status'     => 'active',
            'starts_at'  => now(),
            'expires_at' => now()->addDays($this->period_days),
        ]);
    }

    public function getStatusBadgeAttribute(): string
    {
        $status = $this->status === 'active' && !$this->isRunning() ? 'expired' : $this->status;
        $color = [
            'unpaid'           => 'secondary',
            'pending_approval' => 'warning',
            'active'           => 'success',
            'rejected'         => 'danger',
            'expired'          => 'dark',
        ][$status] ?? 'secondary';

        return '<span class="badge badge-inline badge-' . $color . '">' . translate(ucwords(str_replace('_', ' ', $status))) . '</span>';
    }
}
