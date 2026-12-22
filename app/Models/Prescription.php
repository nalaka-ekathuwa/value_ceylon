<?php

namespace App\Models;

use App\Mail\EmailManager;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class Prescription extends Model
{
    use HasFactory;

    const MAX_FILES = 5;
    const MAX_KB = 3072;

    const STATUSES = ['new' => 'New', 'reviewed' => 'Reviewed', 'ready' => 'Ready', 'rejected' => 'Rejected'];

    const DURATIONS = [1 => 'One week', 2 => 'Two weeks', 3 => 'Three weeks', 4 => 'One month', 5 => 'Two months'];

    const DELIVERY_METHODS = [
        1 => 'Standard (1–3 business days) — Rs. 500',
        2 => 'Express (within 24 hrs, selected areas) — Rs. 550',
        3 => 'Pickup from pharmacy',
    ];

    protected $fillable = [
        'patient_name',
        'patient_age',
        'contact_number',
        'duration',
        'delivery_method',
        'address',
        'allergies',
        'gender',
        'substitutes',
        'user_id',
        'seller_id',
        'prescription',
        'files',
        'status',
        'seller_note',
        'seller_viewed_at',
    ];

    protected $casts = [
        'files' => 'array',
        'seller_viewed_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function seller()
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    /** Private disk. The deny file covers servers whose web root is the project folder. */
    public static function disk()
    {
        $disk = Storage::disk('prescriptions');

        if (!$disk->exists('.htaccess')) {
            $disk->put('.htaccess', "Require all denied\n");
        }

        return $disk;
    }

    /** Shops a customer may send a prescription to. */
    public static function eligibleShops()
    {
        return Shop::where('verification_status', 1)
            ->whereNotNull('nmra_reg_no')
            ->where('nmra_reg_no', '!=', '')
            ->whereHas('user', function ($query) {
                $query->where('user_type', 'seller')
                    ->where(function ($query) {
                        $query->whereNull('banned')->orWhere('banned', 0);
                    });
            });
    }

    public static function isSuperAdmin(User $user)
    {
        return $user->user_type === 'admin' || $user->hasRole('Super Admin');
    }

    /** Only the uploader, the chosen seller and super admin. */
    public function canBeViewedBy(User $user)
    {
        return (int) $this->user_id === (int) $user->id
            || ($user->user_type === 'seller' && (int) $this->seller_id === (int) $user->id)
            || self::isSuperAdmin($user);
    }

    public function getStatusLabelAttribute()
    {
        return self::STATUSES[$this->status] ?? self::STATUSES['new'];
    }

    public function getStatusBadgeAttribute()
    {
        $colour = ['reviewed' => 'info', 'ready' => 'success', 'rejected' => 'danger'][$this->status] ?? 'warning';

        return '<span class="badge badge-inline text-capitalize badge-' . $colour . '">' . e(translate($this->status_label)) . '</span>';
    }

    public function getDurationLabelAttribute()
    {
        return self::DURATIONS[$this->duration] ?? $this->duration;
    }

    public function getDeliveryLabelAttribute()
    {
        return self::DELIVERY_METHODS[$this->delivery_method] ?? $this->delivery_method;
    }

    /**
     * Emails carry only the reference number and a link: no patient or medical details.
     * A mail failure must not lose the upload or the status change.
     */
    public static function notify(?User $to, string $subject, string $message, string $url)
    {
        if (!$to || !$to->email) {
            return;
        }

        try {
            Mail::to($to->email)->send(new EmailManager([
                'view' => 'emails.newsletter',
                'from' => env('MAIL_FROM_ADDRESS'),
                'subject' => $subject,
                'content' => '<p>' . e($message) . '</p><p><a href="' . e($url) . '">' . e($url) . '</a></p>',
            ]));
        } catch (\Exception $e) {
            report($e);
        }
    }
}
