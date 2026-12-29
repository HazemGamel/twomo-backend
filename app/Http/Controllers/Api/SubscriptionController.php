<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\TrialDeviceClaim;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SubscriptionController extends Controller
{
    public const PLANS = [
        '10_days' => [
            'id' => '10_days',
            'name_ar' => 'باقة 10 أيام',
            'name_en' => '10-Day Plan',
            'price' => 19.00,
            'days' => 10,
            'description_ar' => 'مناسبة للرحلات السريعة والمؤقتة',
            'description_en' => 'Ideal for quick & temporary trips',
            'badge_ar' => null,
            'badge_en' => null,
        ],
        '20_days' => [
            'id' => '20_days',
            'name_ar' => 'باقة 20 يوم',
            'name_en' => '20-Day Plan',
            'price' => 29.00,
            'days' => 20,
            'description_ar' => 'توفير أكبر ومثالية للمسافرين المتكررين',
            'description_en' => 'Great savings for frequent travelers',
            'badge_ar' => 'توفير ممتاز',
            'badge_en' => 'Great Savings',
        ],
        '30_days' => [
            'id' => '30_days',
            'name_ar' => 'باقة الشهر (30 يوم)',
            'name_en' => 'Monthly (30 Days)',
            'price' => 39.00,
            'days' => 30,
            'description_ar' => 'وصول غير محدود لجميع الرحلات وخدمات وصّيني',
            'description_en' => 'Unlimited access to all trips & Wassini',
            'badge_ar' => 'الأكثر اختياراً',
            'badge_en' => 'Best Value',
        ],
    ];

    private function getMoyasarSettings(): array
    {
        $mode = AppSetting::getValue('moyasar_mode', env('MOYASAR_MODE', 'sandbox'));
        $pubKey = AppSetting::getValue('moyasar_publishable_key', env('MOYASAR_PUBLISHABLE_KEY', 'pk_test_twomo_sandbox_placeholder'));
        $secKey = AppSetting::getValue('moyasar_secret_key', env('MOYASAR_SECRET_KEY', ''));

        return [
            'mode' => $mode ?: 'sandbox',
            'publishable_key' => $pubKey ?: 'pk_test_twomo_sandbox_placeholder',
            'secret_key' => $secKey ?: '',
            'is_live_configured' => !empty($secKey) && str_starts_with($pubKey ?? '', 'pk_live_'),
        ];
    }

    /**
     * Public plans & gateway configuration (never exposes secret key).
     */
    public function plans()
    {
        $whatsappNumber = AppSetting::getValue('payment_whatsapp_number', env('PAYMENT_WHATSAPP_NUMBER', '966556305663'));
        $cleanWhatsapp = preg_replace('/\D/', '', (string) $whatsappNumber) ?: '966556305663';

        return response()->json([
            'success' => true,
            'gateway' => 'whatsapp',
            'mode' => 'whatsapp',
            'whatsapp_number' => $cleanWhatsapp,
            'trial_days' => 30,
            'plans' => array_values(self::PLANS),
            'supported_methods' => ['whatsapp', 'mada', 'apple_pay', 'google_pay'],
        ]);
    }

    /**
     * Current authenticated user's live subscription status.
     */
    public function status(Request $request)
    {
        $user = $request->user();
        $state = $user->resolveSubscriptionState();
        $recentPayments = $user->payments()->take(10)->get();

        return response()->json([
            'success' => true,
            'subscription' => $state,
            'payments' => $recentPayments,
            'user' => $user->fresh(),
        ]);
    }

    /**
     * Start the 30-day free trial immediately (no card required).
     */
    public function startTrial(Request $request)
    {
        $user = $request->user();
        $currentState = $user->resolveSubscriptionState();

        $deviceId = trim((string) $request->input('device_id', ''));
        if ($deviceId !== '' && strlen($deviceId) <= 191) {
            $alreadyClaimed = TrialDeviceClaim::where('device_id', $deviceId)->first();
            if ($alreadyClaimed) {
                return response()->json([
                    'success' => false,
                    'device_already_used' => true,
                    'message' => 'تم استخدام الفترة التجريبية المجانية مسبقاً على هذا الجهاز. يرجى اختيار إحدى الباقات والدفع عبر واتساب للمتابعة.',
                    'subscription' => $currentState,
                ], 422);
            }
        }

        if ($user->has_used_trial) {
            return response()->json([
                'success' => false,
                'message' => 'لقد استخدمت الفترة المجانية من قبل. يرجى اختيار إحدى الباقات والدفع عبر واتساب للمتابعة.',
                'subscription' => $currentState,
            ], 422);
        }

        $trialEndsAt = now()->addDays(30);

        $user->update([
            'subscription_status' => 'trial',
            'subscription_plan' => 'free_trial',
            'has_used_trial' => true,
            'trial_ends_at' => $trialEndsAt,
            'subscription_ends_at' => $trialEndsAt,
            'is_subscribed' => true,
        ]);

        if ($deviceId !== '' && strlen($deviceId) <= 191) {
            TrialDeviceClaim::firstOrCreate(
                ['device_id' => $deviceId],
                [
                    'user_id' => $user->id,
                    'phone' => $user->phone,
                    'claimed_at' => now(),
                ]
            );
        }

        $payment = Payment::create([
            'user_id' => $user->id,
            'plan_id' => 'free_trial',
            'amount' => 0.00,
            'currency' => 'SAR',
            'payment_method' => 'free_trial',
            'moyasar_payment_id' => 'trial_' . Str::upper(Str::random(10)),
            'status' => 'trial_started',
            'is_sandbox' => false,
            'notes' => 'تفعيل الشهر المجاني (30 يوماً - بدون بطاقة)',
        ]);

        Notification::create([
            'user_id' => $user->id,
            'title' => 'تم تفعيل الشهر المجاني بنجاح',
            'body' => 'مرحباً بك في تومو! تم تفعيل شهرك المجاني لمدة 30 يوماً بنجاح.',
            'type' => 'subscription',
            'is_read' => false,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'تم تفعيل الشهر المجاني (30 يوماً) بنجاح!',
            'subscription' => $user->fresh()->resolveSubscriptionState(),
            'payment' => $payment,
            'user' => $user->fresh(),
        ]);
    }

    /**
     * Pay for a selected package (10 / 20 / 30 days) via Moyasar (Card / Apple Pay / Google Pay) or Sandbox.
     */
    public function pay(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'plan_id' => 'required|string|in:10_days,20_days,30_days',
            'payment_method' => 'required|string|in:card,mada,visa,mastercard,apple_pay,google_pay',
            'moyasar_payment_id' => 'nullable|string|max:120',
            'card_brand' => 'nullable|string|max:40',
            'card_last4' => 'nullable|string|max:10',
            'card_holder_name' => 'nullable|string|max:120',
            'card_expiry' => 'nullable|string|max:16',
        ]);

        $plan = self::PLANS[$validated['plan_id']];
        $amount = $plan['price'];
        $days = $plan['days'];

        $cfg = $this->getMoyasarSettings();
        $isSandbox = $cfg['mode'] !== 'live';
        $moyasarId = $validated['moyasar_payment_id'] ?? null;

        // If real secret key is configured AND a real Moyasar payment ID was supplied, verify directly with Moyasar API
        if (!empty($cfg['secret_key']) && !empty($moyasarId) && !str_starts_with($moyasarId, 'pay_test_')) {
            try {
                $verifyRes = Http::withBasicAuth($cfg['secret_key'], '')
                    ->timeout(12)
                    ->get("https://api.moyasar.com/v1/payments/{$moyasarId}");

                if (!$verifyRes->successful()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'تعذر التحقق من عملية الدفع لدى ميسّر.',
                    ], 422);
                }

                $pData = $verifyRes->json();
                $expectedHalalas = (int) round($amount * 100);
                if (($pData['status'] ?? '') !== 'paid' || ((int) ($pData['amount'] ?? 0)) < $expectedHalalas) {
                    return response()->json([
                        'success' => false,
                        'message' => 'عملية الدفع غير مكتملة أو المبلغ غير مطابق.',
                    ], 422);
                }
            } catch (\Throwable $e) {
                Log::error('Moyasar verify error: ' . $e->getMessage());
                return response()->json([
                    'success' => false,
                    'message' => 'خطأ في الاتصال ببوابة ميسّر للتحقق من الدفع.',
                ], 500);
            }
        } else {
            // Sandbox / Test Mode verification
            if (empty($moyasarId)) {
                $moyasarId = 'pay_test_' . Str::upper(Str::random(12));
            }
        }

        // Extend from current end date if still active, or from now if expired/none
        $baseDate = ($user->subscription_status === 'active' && $user->subscription_ends_at && now()->lessThan($user->subscription_ends_at))
            ? $user->subscription_ends_at
            : now();

        $newEndDate = $baseDate->copy()->addDays($days);

        $cardBrand = strtolower($validated['card_brand'] ?? $validated['payment_method']);
        $cardLast4 = !empty($validated['card_last4'])
            ? substr(preg_replace('/\D/', '', $validated['card_last4']), -4)
            : $user->card_last4;

        $user->update([
            'subscription_status' => 'active',
            'subscription_plan' => $plan['id'],
            'has_used_trial' => true,
            'subscription_ends_at' => $newEndDate,
            'is_subscribed' => true,
            'card_brand' => $cardBrand ?: $user->card_brand,
            'card_last4' => $cardLast4 ?: $user->card_last4,
            'card_holder_name' => $validated['card_holder_name'] ?? $user->card_holder_name,
            'card_expiry' => $validated['card_expiry'] ?? $user->card_expiry,
        ]);

        $payment = Payment::create([
            'user_id' => $user->id,
            'plan_id' => $plan['id'],
            'amount' => $amount,
            'currency' => 'SAR',
            'payment_method' => $validated['payment_method'],
            'moyasar_payment_id' => $moyasarId,
            'status' => 'paid',
            'is_sandbox' => $isSandbox,
            'card_brand' => $cardBrand,
            'card_last4' => $cardLast4,
            'notes' => 'اشتراك ' . $plan['name_ar'] . ' (' . $amount . ' ر.س)',
        ]);

        Notification::create([
            'user_id' => $user->id,
            'title' => 'تم تأكيد الدفع وتفعيل الاشتراك',
            'body' => 'تم دفع ' . $amount . ' ر.س وتفعيل ' . $plan['name_ar'] . ' بنجاح. صلاحية اشتراكك حتى ' . $newEndDate->format('Y-m-d') . '.',
            'type' => 'subscription',
            'is_read' => false,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'تم تأكيد الدفع وتفعيل ' . $plan['name_ar'] . ' بنجاح!',
            'subscription' => $user->fresh()->resolveSubscriptionState(),
            'payment' => $payment,
            'user' => $user->fresh(),
        ]);
    }
}
