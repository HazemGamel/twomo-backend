<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $guarded = ['id'];

    protected $hidden = [
        'password',
        'remember_token',
        'card_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'is_subscribed' => 'boolean',
            'has_used_trial' => 'boolean',
            'trial_ends_at' => 'datetime',
            'subscription_ends_at' => 'datetime',
            'wallet_balance' => 'double',
            'rating' => 'double',
            'border_points' => 'integer',
        ];
    }

    /**
     * Evaluate real-time subscription & trial status and sync expiration automatically.
     */
    public function resolveSubscriptionState(): array
    {
        $status = $this->subscription_status ?? 'none';

        if ($status === 'trial') {
            $end = $this->trial_ends_at ?? $this->subscription_ends_at;
            if ($end && now()->greaterThanOrEqualTo($end)) {
                $status = 'expired';
                $this->subscription_status = 'expired';
                $this->is_subscribed = false;
                $this->save();
            }
        } elseif ($status === 'active') {
            $end = $this->subscription_ends_at;
            if ($end && now()->greaterThanOrEqualTo($end)) {
                $status = 'expired';
                $this->subscription_status = 'expired';
                $this->is_subscribed = false;
                $this->save();
            }
        } elseif ($status === 'none' && $this->is_subscribed) {
            // Migrate any legacy user created before paywall rollout
            if ($this->has_used_trial) {
                $status = 'expired';
                $this->subscription_status = 'expired';
                $this->is_subscribed = false;
                $this->save();
            } else {
                $this->is_subscribed = false;
                $this->save();
            }
        }

        $activeEnd = $status === 'trial'
            ? ($this->trial_ends_at ?? $this->subscription_ends_at)
            : $this->subscription_ends_at;

        $daysRemaining = 0;
        if (in_array($status, ['trial', 'active'], true) && $activeEnd && now()->lessThan($activeEnd)) {
            $daysRemaining = max(1, (int) ceil(now()->floatDiffInDays($activeEnd)));
        }

        $isCurrentlyAllowed = in_array($status, ['trial', 'active'], true);

        return [
            'status' => $status, // none | trial | active | expired
            'is_subscribed' => $isCurrentlyAllowed,
            'plan' => $this->subscription_plan,
            'has_used_trial' => (bool) $this->has_used_trial,
            'is_trial_eligible' => !$this->has_used_trial && $status === 'none',
            'trial_ends_at' => $this->trial_ends_at?->toIso8601String(),
            'subscription_ends_at' => $activeEnd?->toIso8601String(),
            'days_remaining' => $daysRemaining,
            'has_card_linked' => !empty($this->card_last4),
            'card_brand' => $this->card_brand,
            'card_last4' => $this->card_last4,
            'card_holder_name' => $this->card_holder_name,
        ];
    }

    public function trips()
    {
        return $this->hasMany(Trip::class, 'driver_id');
    }

    public function bookings()
    {
        return $this->hasMany(TripBooking::class, 'passenger_id');
    }

    public function sentShipments()
    {
        return $this->hasMany(Shipment::class, 'sender_id');
    }

    public function deliveredShipments()
    {
        return $this->hasMany(Shipment::class, 'traveler_id');
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class)->latest();
    }

    public function payments()
    {
        return $this->hasMany(Payment::class)->latest();
    }
}
