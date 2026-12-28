<?php

namespace App\Models;

use App\Services\FcmService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

class Notification extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'data' => 'array',
        'is_read' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::created(function (Notification $notification) {
            try {
                $user = $notification->user()->first(['id', 'fcm_token']);
                if (!$user || empty($user->fcm_token)) {
                    return;
                }

                $payload = array_merge(
                    is_array($notification->data) ? $notification->data : [],
                    [
                        'notification_id' => $notification->id,
                        'type' => $notification->type ?? 'general',
                    ]
                );

                FcmService::sendToToken(
                    $user->fcm_token,
                    (string) ($notification->title ?? 'TWOMO'),
                    (string) ($notification->body ?? ''),
                    $payload
                );
            } catch (\Throwable $e) {
                Log::warning('Notification FCM dispatch error: ' . $e->getMessage());
            }
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
