<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RoadRadioAlert;
use App\Models\RoadRadioSession;
use App\Models\RoadRadioVote;
use App\Models\Notification;
use App\Services\FcmService;
use Illuminate\Http\Request;

class RoadRadioController extends Controller
{
    /**
     * Border crossing reference coordinates (Saudi Arabia <-> Jordan).
     */
    public const CORRIDORS = [
        'haditha' => [
            'id' => 'haditha',
            'name_ar' => 'الحديثة ⇋ العمري',
            'name_en' => 'Al-Haditha ⇋ Al-Omari',
            'lat' => 31.4847,
            'lng' => 37.1476,
            // Approximate bearing from KSA side toward Jordan side (degrees)
            'bearing_to_jordan' => 320.0,
        ],
        'halat_ammar' => [
            'id' => 'halat_ammar',
            'name_ar' => 'حالة عمار ⇋ المدورة',
            'name_en' => 'Halat Ammar ⇋ Al-Mudawara',
            'lat' => 29.1601,
            'lng' => 36.0772,
            'bearing_to_jordan' => 340.0,
        ],
        'durrah' => [
            'id' => 'durrah',
            'name_ar' => 'الدرة ⇋ العقبة',
            'name_en' => 'Al-Durrah ⇋ Aqaba',
            'lat' => 29.3547,
            'lng' => 34.9628,
            'bearing_to_jordan' => 5.0,
        ],
    ];

    /**
     * Preset alert types, labels, and default TTL in minutes.
     */
    public const ALERT_TYPES = [
        'accident' => [
            'label_ar' => 'حادث على الطريق',
            'label_en' => 'Accident ahead',
            'ttl_minutes' => 90,
            'extend_minutes' => 30,
        ],
        'detour' => [
            'label_ar' => 'تحويلة مرورية',
            'label_en' => 'Detour ahead',
            'ttl_minutes' => 240,
            'extend_minutes' => 60,
        ],
        'border_jam' => [
            'label_ar' => 'زحمة منفذ',
            'label_en' => 'Border congestion',
            'ttl_minutes' => 45,
            'extend_minutes' => 20,
        ],
        'road_closed' => [
            'label_ar' => 'إغلاق طريق',
            'label_en' => 'Road closed',
            'ttl_minutes' => 240,
            'extend_minutes' => 60,
        ],
        'fuel_closed' => [
            'label_ar' => 'محطة وقود مقفلة',
            'label_en' => 'Fuel station closed',
            'ttl_minutes' => 90,
            'extend_minutes' => 30,
        ],
        'dust' => [
            'label_ar' => 'غبار وانعدام رؤية',
            'label_en' => 'Dust / low visibility',
            'ttl_minutes' => 30,
            'extend_minutes' => 15,
        ],
        'camels' => [
            'label_ar' => 'جمال على الطريق',
            'label_en' => 'Camels on the road',
            'ttl_minutes' => 30,
            'extend_minutes' => 15,
        ],
    ];

    private function ensureSubscribed($user)
    {
        $sub = $user->resolveSubscriptionState();
        if (!($sub['is_subscribed'] ?? false)) {
            return response()->json([
                'success' => false,
                'message' => 'ميزة راديو الطريق متاحة ضمن اشتراك twomo النشط أو الشهر المجاني.',
                'requires_subscription' => true,
            ], 403);
        }
        return null;
    }

    private function haversineKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) * sin($dLat / 2) +
            cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
            sin($dLon / 2) * sin($dLon / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return $earthRadius * $c;
    }

    private function bearingDeg(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $lat1R = deg2rad($lat1);
        $lat2R = deg2rad($lat2);
        $dLonR = deg2rad($lon2 - $lon1);
        $y = sin($dLonR) * cos($lat2R);
        $x = cos($lat1R) * sin($lat2R) - sin($lat1R) * cos($lat2R) * cos($dLonR);
        return fmod(rad2deg(atan2($y, $x)) + 360.0, 360.0);
    }

    private function angleDiff(float $a, float $b): float
    {
        $diff = abs($a - $b) % 360;
        return $diff > 180 ? 360 - $diff : $diff;
    }

    private function detectCorridor(float $lat, float $lng): string
    {
        $bestId = 'haditha';
        $bestDist = PHP_FLOAT_MAX;

        foreach (self::CORRIDORS as $id => $corridor) {
            $dist = $this->haversineKm($lat, $lng, $corridor['lat'], $corridor['lng']);
            if ($dist < $bestDist) {
                $bestDist = $dist;
                $bestId = $id;
            }
        }

        return $bestId;
    }

    private function pruneExpiredAlerts(): void
    {
        $expired = RoadRadioAlert::where('status', 'active')
            ->where('expires_at', '<=', now())
            ->get();

        foreach ($expired as $alert) {
            // Auto-mark unconfirmed expired alerts and clean up optional audio file
            $alert->status = 'expired';
            $alert->save();

            if (!empty($alert->audio_url)) {
                $basename = basename(parse_url($alert->audio_url, PHP_URL_PATH) ?? '');
                $filePath = public_path('uploads/road_radio/' . $basename);
                if ($basename && is_file($filePath)) {
                    @unlink($filePath);
                }
            }
        }
    }

    /**
     * Activate or deactivate Road Radio before/after driving.
     */
    public function updateSession(Request $request)
    {
        $user = $request->user();
        if ($denied = $this->ensureSubscribed($user)) {
            return $denied;
        }

        $validated = $request->validate([
            'is_active' => 'required|boolean',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'corridor' => 'nullable|string|in:haditha,halat_ammar,durrah',
            'direction' => 'nullable|string|in:to_jordan,to_saudi',
        ]);

        if (!$validated['is_active']) {
            RoadRadioSession::where('user_id', $user->id)
                ->where('is_active', true)
                ->update([
                    'is_active' => false,
                    'ended_at' => now(),
                ]);

            return response()->json([
                'success' => true,
                'message' => 'تم إيقاف راديو الطريق.',
                'is_active' => false,
            ]);
        }

        $corridor = $validated['corridor'] ?? null;
        if (!$corridor && isset($validated['latitude'], $validated['longitude'])) {
            $corridor = $this->detectCorridor((float) $validated['latitude'], (float) $validated['longitude']);
        }
        $corridor = $corridor ?: 'haditha';
        $direction = $validated['direction'] ?? 'to_jordan';

        $activeSession = RoadRadioSession::where('user_id', $user->id)
            ->where('is_active', true)
            ->latest()
            ->first();

        if ($activeSession) {
            $activeSession->update([
                'corridor' => $corridor,
                'direction' => $direction,
                'last_latitude' => $validated['latitude'] ?? $activeSession->last_latitude,
                'last_longitude' => $validated['longitude'] ?? $activeSession->last_longitude,
            ]);
        } else {
            $activeSession = RoadRadioSession::create([
                'user_id' => $user->id,
                'corridor' => $corridor,
                'direction' => $direction,
                'last_latitude' => $validated['latitude'] ?? null,
                'last_longitude' => $validated['longitude'] ?? null,
                'is_active' => true,
                'started_at' => now(),
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'تم تفعيل راديو الطريق بنجاح.',
            'session' => $activeSession,
            'corridor_info' => self::CORRIDORS[$corridor],
            'corridors' => array_values(self::CORRIDORS),
        ]);
    }

    /**
     * Fetch active alerts strictly AHEAD of the driver on the same corridor & direction.
     */
    public function alerts(Request $request)
    {
        $user = $request->user();
        if ($denied = $this->ensureSubscribed($user)) {
            return $denied;
        }

        $this->pruneExpiredAlerts();

        $validated = $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'corridor' => 'nullable|string|in:haditha,halat_ammar,durrah',
            'direction' => 'required|string|in:to_jordan,to_saudi',
            'heading' => 'nullable|numeric|between:-360,360',
            'radius_km' => 'nullable|numeric|min:1|max:80',
        ]);

        $driverLat = (float) $validated['latitude'];
        $driverLng = (float) $validated['longitude'];
        $corridor = $validated['corridor'] ?? $this->detectCorridor($driverLat, $driverLng);
        $direction = $validated['direction'];
        $radiusKm = (float) ($validated['radius_km'] ?? 30.0);

        $corridorData = self::CORRIDORS[$corridor];
        $expectedTravelBearing = $direction === 'to_jordan'
            ? $corridorData['bearing_to_jordan']
            : fmod($corridorData['bearing_to_jordan'] + 180.0, 360.0);

        if (isset($validated['heading']) && $validated['heading'] >= 0) {
            $travelBearing = (float) $validated['heading'];
        } else {
            $travelBearing = $expectedTravelBearing;
        }

        // Keep active session fresh
        RoadRadioSession::where('user_id', $user->id)
            ->where('is_active', true)
            ->update([
                'corridor' => $corridor,
                'direction' => $direction,
                'last_latitude' => $driverLat,
                'last_longitude' => $driverLng,
            ]);

        $candidates = RoadRadioAlert::with('user:id,name')
            ->where('status', 'active')
            ->where('corridor', $corridor)
            ->where('direction', $direction)
            ->where('expires_at', '>', now())
            ->orderBy('created_at', 'desc')
            ->get();

        $userVotes = RoadRadioVote::where('user_id', $user->id)
            ->whereIn('alert_id', $candidates->pluck('id'))
            ->pluck('vote', 'alert_id');

        $aheadAlerts = [];

        foreach ($candidates as $alert) {
            $distKm = $this->haversineKm($driverLat, $driverLng, (float) $alert->latitude, (float) $alert->longitude);
            if ($distKm > $radiusKm) {
                continue;
            }

            // Determine whether the alert is ahead of the driver (not already passed)
            $isAhead = true;
            if ($distKm > 0.15) {
                $bearingToAlert = $this->bearingDeg($driverLat, $driverLng, (float) $alert->latitude, (float) $alert->longitude);
                $diff = $this->angleDiff($bearingToAlert, $travelBearing);
                // Accept only alerts within a forward 100° cone (±100° from travel direction)
                $isAhead = $diff <= 100.0;
            }

            // Do not send alerts the driver has already passed
            if (!$isAhead) {
                continue;
            }

            $meta = self::ALERT_TYPES[$alert->alert_type] ?? [
                'label_ar' => $alert->alert_type,
                'label_en' => $alert->alert_type,
            ];

            $aheadAlerts[] = [
                'id' => $alert->id,
                'corridor' => $alert->corridor,
                'corridor_name_ar' => $corridorData['name_ar'],
                'direction' => $alert->direction,
                'alert_type' => $alert->alert_type,
                'label_ar' => $meta['label_ar'],
                'label_en' => $meta['label_en'],
                'latitude' => $alert->latitude,
                'longitude' => $alert->longitude,
                'distance_km' => round($distKm, 1),
                'audio_url' => !empty($alert->audio_url)
                    ? str_replace('https://twomo-api.onrender.com', rtrim(config('app.url'), '/'), $alert->audio_url)
                    : null,
                'audio_duration_sec' => $alert->audio_duration_sec,
                'confirm_count' => $alert->confirm_count,
                'clear_count' => $alert->clear_count,
                'my_vote' => $userVotes[$alert->id] ?? null,
                'is_mine' => $alert->user_id === $user->id,
                'reporter_name' => $alert->user->name ?? 'سائق تومو',
                'expires_at' => $alert->expires_at->toIso8601String(),
                'minutes_left' => max(1, (int) ceil(now()->floatDiffInMinutes($alert->expires_at))),
                'created_at' => $alert->created_at?->toIso8601String(),
            ];
        }

        usort($aheadAlerts, fn ($a, $b) => $a['distance_km'] <=> $b['distance_km']);

        return response()->json([
            'success' => true,
            'corridor' => $corridor,
            'corridor_name_ar' => $corridorData['name_ar'],
            'direction' => $direction,
            'count' => count($aheadAlerts),
            'alerts' => $aheadAlerts,
        ]);
    }

    /**
     * Create a new Road Radio alert (preset type + optional short voice recording).
     */
    public function store(Request $request)
    {
        $user = $request->user();
        if ($denied = $this->ensureSubscribed($user)) {
            return $denied;
        }

        $validated = $request->validate([
            'alert_type' => 'required|string|in:' . implode(',', array_keys(self::ALERT_TYPES)),
            'direction' => 'required|string|in:to_jordan,to_saudi',
            'corridor' => 'nullable|string|in:haditha,halat_ammar,durrah',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'audio' => 'nullable|file|max:2048|mimes:m4a,mp3,wav,aac,ogg,webm,mp4',
            'audio_duration_sec' => 'nullable|integer|min:1|max:30',
        ]);

        $lat = (float) $validated['latitude'];
        $lng = (float) $validated['longitude'];
        $corridor = $validated['corridor'] ?? $this->detectCorridor($lat, $lng);
        $meta = self::ALERT_TYPES[$validated['alert_type']];

        $audioUrl = null;
        if ($request->hasFile('audio')) {
            $file = $request->file('audio');
            $ext = $file->getClientOriginalExtension() ?: 'm4a';
            $filename = 'rr_' . $user->id . '_' . time() . '_' . mt_rand(100, 999) . '.' . $ext;
            $destinationPath = public_path('uploads/road_radio');
            if (!is_dir($destinationPath)) {
                @mkdir($destinationPath, 0777, true);
            }
            $file->move($destinationPath, $filename);
            $audioUrl = rtrim(config('app.url'), '/') . '/uploads/road_radio/' . $filename;
        }

        $alert = RoadRadioAlert::create([
            'user_id' => $user->id,
            'corridor' => $corridor,
            'direction' => $validated['direction'],
            'alert_type' => $validated['alert_type'],
            'latitude' => $lat,
            'longitude' => $lng,
            'audio_url' => $audioUrl,
            'audio_duration_sec' => $validated['audio_duration_sec'] ?? null,
            'status' => 'active',
            'confirm_count' => 0,
            'clear_count' => 0,
            'expires_at' => now()->addMinutes($meta['ttl_minutes']),
        ]);

        // Notify all subscribed drivers with Road Radio active on the same corridor (open or closed app)
        $corridorData = self::CORRIDORS[$corridor];

        $activeSessions = RoadRadioSession::with('user')
            ->where('is_active', true)
            ->where('user_id', '!=', $user->id)
            ->where('corridor', $corridor)
            ->get();

        $notifiedUserIds = [];
        $pushedCount = 0;
        foreach ($activeSessions as $session) {
            $recipient = $session->user;
            if (!$recipient || in_array($recipient->id, $notifiedUserIds)) {
                continue;
            }
            if ($session->last_latitude !== null && $session->last_longitude !== null) {
                $distKm = $this->haversineKm((float) $session->last_latitude, (float) $session->last_longitude, $lat, $lng);
                if ($distKm > 30.0) {
                    continue;
                }
            }
            $notifiedUserIds[] = $recipient->id;

            // Saving to notifications table also dispatches FCM Push automatically via Notification::created
            Notification::create([
                'user_id' => $recipient->id,
                'title' => 'تنبيه راديو الطريق: ' . $meta['label_ar'],
                'body' => 'منفذ ' . $corridorData['name_ar'] . ' — انتبه أمامك على الطريق',
                'type' => 'road_radio_alert',
                'data' => [
                    'type' => 'road_radio_alert',
                    'alert_id' => $alert->id,
                    'corridor' => $corridor,
                    'direction' => $validated['direction'],
                    'alert_type' => $alert->alert_type,
                    'audio_url' => $alert->audio_url ?? '',
                ],
                'is_read' => false,
            ]);
            if (!empty($recipient->fcm_token)) {
                $pushedCount++;
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'تم إرسال تنبيه راديو الطريق للسائقين خلفك بنجاح.',
            'pushed_count' => $pushedCount,
            'alert' => [
                'id' => $alert->id,
                'corridor' => $alert->corridor,
                'direction' => $alert->direction,
                'alert_type' => $alert->alert_type,
                'label_ar' => $meta['label_ar'],
                'audio_url' => !empty($alert->audio_url)
                    ? str_replace('https://twomo-api.onrender.com', rtrim(config('app.url'), '/'), $alert->audio_url)
                    : null,
                'expires_at' => $alert->expires_at->toIso8601String(),
                'minutes_left' => $meta['ttl_minutes'],
            ],
        ], 201);
    }

    /**
     * Confirm an alert ("still_there") or mark it resolved ("cleared").
     */
    public function vote(Request $request, $id)
    {
        $user = $request->user();
        if ($denied = $this->ensureSubscribed($user)) {
            return $denied;
        }

        $validated = $request->validate([
            'vote' => 'required|string|in:still_there,cleared',
        ]);

        $alert = RoadRadioAlert::findOrFail($id);

        if ($alert->status !== 'active') {
            return response()->json([
                'success' => false,
                'message' => 'هذا التنبيه لم يعد نشطاً.',
            ], 422);
        }

        $existing = RoadRadioVote::where('alert_id', $alert->id)
            ->where('user_id', $user->id)
            ->first();

        if ($existing) {
            if ($existing->vote === $validated['vote']) {
                return response()->json([
                    'success' => true,
                    'message' => 'تم تسجيل تأكيدك مسبقاً.',
                    'alert' => $alert->fresh(),
                ]);
            }
            // Switch vote
            if ($existing->vote === 'still_there' && $alert->confirm_count > 0) {
                $alert->decrement('confirm_count');
            }
            if ($existing->vote === 'cleared' && $alert->clear_count > 0) {
                $alert->decrement('clear_count');
            }
            $existing->update(['vote' => $validated['vote']]);
        } else {
            RoadRadioVote::create([
                'alert_id' => $alert->id,
                'user_id' => $user->id,
                'vote' => $validated['vote'],
            ]);
        }

        $meta = self::ALERT_TYPES[$alert->alert_type] ?? ['extend_minutes' => 15];

        if ($validated['vote'] === 'still_there') {
            $alert->increment('confirm_count');
            // Extend expiration safely
            $newExpiry = $alert->expires_at->greaterThan(now())
                ? $alert->expires_at->copy()->addMinutes($meta['extend_minutes'])
                : now()->addMinutes($meta['extend_minutes']);
            $alert->update(['expires_at' => $newExpiry]);
            $msg = 'شكراً لتأكيدك! تم تمديد التنبيه للسائقين خلفك.';
        } else {
            $alert->increment('clear_count');
            // Close automatically when 2+ drivers report it cleared
            if ($alert->fresh()->clear_count >= 2) {
                $alert->update(['status' => 'cleared']);
                $msg = 'تم إغلاق التنبيه وإزالته بنجاح.';
            } else {
                $msg = 'شكراً لك! تم تسجيل بلاغك بانتهاء التنبيه.';
            }
        }

        return response()->json([
            'success' => true,
            'message' => $msg,
            'alert' => $alert->fresh(),
        ]);
    }
}
