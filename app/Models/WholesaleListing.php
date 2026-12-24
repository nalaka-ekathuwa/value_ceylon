<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class WholesaleListing extends Model
{
    protected $fillable = [
        'user_id', 'payment_id', 'category_id', 'name', 'slug', 'description',
        'thumbnail_img', 'photos', 'min_order_qty', 'unit', 'unit_price', 'published',
    ];

    public function seller()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function payment()
    {
        return $this->belongsTo(WholesalePayment::class, 'payment_id');
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    /** Where the product stands with its fee: live, pending, rejected, expired or not_paid. */
    public function state(): string
    {
        $payment = $this->payment;

        if (!$payment || $payment->status === 'unpaid') {
            return 'not_paid';
        }
        if ($payment->isRunning()) {
            return 'live';
        }

        return ['pending_approval' => 'pending', 'rejected' => 'rejected'][$payment->status] ?? 'expired';
    }

    /** What buyers can see. Expiry is checked here, so it does not depend on the scheduler. */
    public function scopeVisible($query)
    {
        return $query->where('published', true)
            ->whereHas('payment', fn ($q) => $q->running())
            ->whereHas('seller', fn ($q) => $q->where('banned', 0));
    }

    public static function makeSlug(string $name): string
    {
        return (Str::slug($name) ?: 'wholesale') . '-' . Str::lower(Str::random(6));
    }

    /** Form rules shared by the seller and admin screens. */
    public static function rules(): array
    {
        return [
            'name'          => 'required|string|max:200',
            'category_id'   => 'nullable|integer|exists:categories,id',
            'description'   => 'required|string|max:5000',
            'thumbnail_img' => 'required|integer',
            'photos'        => ['nullable', 'string', 'max:500', 'regex:/^\d+(,\d+)*$/'],
            'min_order_qty' => 'required|integer|min:1|max:100000000',
            'unit'          => 'required|string|max:30',
            'unit_price'    => 'nullable|numeric|min:0.01|max:9999999999',
        ];
    }

    public function imageIds(): array
    {
        return array_values(array_unique(array_filter(array_merge(
            [$this->thumbnail_img],
            explode(',', (string) $this->photos)
        ))));
    }
}
