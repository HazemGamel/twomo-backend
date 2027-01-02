<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Trip;
use App\Models\TripBooking;
use App\Models\Shipment;
use App\Models\Banner;
use App\Models\BorderStatus;
use App\Models\Payment;
use App\Models\AppSetting;
use App\Models\RoadRadioAlert;
use App\Models\RoadRadioSession;
use App\Models\SupportMessage;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AdminDashboardController extends Controller
{
    // Check simple admin session
    private function checkAuth(Request $request)
    {
        if (!$request->session()->get('is_admin')) {
            return false;
        }
        return true;
    }

    // Login page
    public function showLogin(Request $request)
    {
        if ($request->session()->get('is_admin')) {
            return redirect()->route('admin.dashboard');
        }
        return view('admin.login');
    }

    // Process login
    public function login(Request $request)
    {
        $username = $request->input('username');
        $password = $request->input('password');

        // Simple default secure credentials
        if ($username === 'admin' && $password === 'twomo2026') {
            $request->session()->put('is_admin', true);
            $request->session()->put('admin_user', 'مدير منصة تومو');
            return redirect()->route('admin.dashboard')->with('success', 'مرحباً بك في لوحة تحكم تومو!');
        }

        return back()->with('error', 'بيانات الدخول غير صحيحة. يرجى المحاولة مرة أخرى.');
    }

    // Logout
    public function logout(Request $request)
    {
        $request->session()->forget(['is_admin', 'admin_user']);
        return redirect()->route('admin.login')->with('success', 'تم تسجيل الخروج بنجاح.');
    }

    // Main Dashboard
    public function index(Request $request)
    {
        if (!$this->checkAuth($request))
            return redirect()->route('admin.login');

        $usersCount = User::count();
        $ownersCount = User::where('role', 'owner')->count();
        $travelersCount = User::where('role', 'traveler')->count();
        $tripsCount = Trip::count();
        $activeTripsCount = Trip::where('status', 'active')->count();
        $shipmentsCount = Shipment::count();
        $bookingsCount = TripBooking::count();
        $bannersCount = Banner::count();
        $trialUsersCount = User::where('subscription_status', 'trial')->count();
        $paidUsersCount = User::where('subscription_status', 'active')->count();
        $expiredUsersCount = User::where('subscription_status', 'expired')->count();
        $totalRevenue = Payment::where('status', 'paid')->sum('amount');

        $recentTrips = Trip::with('driver')->orderBy('created_at', 'desc')->take(6)->get();
        $recentUsers = User::orderBy('created_at', 'desc')->take(6)->get();
        $borders = BorderStatus::all();

        return view('admin.dashboard', compact(
            'usersCount',
            'ownersCount',
            'travelersCount',
            'tripsCount',
            'activeTripsCount',
            'shipmentsCount',
            'bookingsCount',
            'bannersCount',
            'trialUsersCount',
            'paidUsersCount',
            'expiredUsersCount',
            'totalRevenue',
            'recentTrips',
            'recentUsers',
            'borders'
        ));
    }

    // Users List
    public function users(Request $request)
    {
        if (!$this->checkAuth($request))
            return redirect()->route('admin.login');

        $query = User::query();
        if ($request->has('search') && $request->search != '') {
            $s = $request->search;
            $query->where('name', 'like', "%$s%")
                ->orWhere('phone', 'like', "%$s%");
        }
        if ($request->has('role') && $request->role != '') {
            $query->where('role', $request->role);
        }

        $users = $query->orderBy('created_at', 'desc')->paginate(15);
        return view('admin.users', compact('users'));
    }

    // Toggle User Status
    public function toggleUserStatus(Request $request, $id)
    {
        if (!$this->checkAuth($request))
            return redirect()->route('admin.login');

        $user = User::findOrFail($id);
        $user->is_verified = !$user->is_verified;
        $user->save();

        return back()->with('success', 'تم تحديث حالة المستخدم بنجاح.');
    }

    // Update User Subscription (Activate Trial / Paid / Expire / Reset for testing)
    public function updateUserSubscription(Request $request, $id)
    {
        if (!$this->checkAuth($request))
            return redirect()->route('admin.login');

        $user = User::findOrFail($id);
        $action = $request->input('action');

        if ($action === 'activate_trial') {
            $end = now()->addDays(30);
            $user->update([
                'subscription_status' => 'trial',
                'subscription_plan' => 'free_trial',
                'has_used_trial' => true,
                'trial_ends_at' => $end,
                'subscription_ends_at' => $end,
                'is_subscribed' => true,
            ]);
            return back()->with('success', "تم تفعيل الشهر المجاني للمستخدم ({$user->name}) لمدة 30 يوماً.");
        }

        if ($action === 'activate_10_days' || $action === 'activate_20_days' || $action === 'activate_30_days' || $action === 'activate_paid') {
            $planKey = match ($action) {
                'activate_10_days' => '10_days',
                'activate_20_days' => '20_days',
                default => '30_days',
            };
            $planMeta = \App\Http\Controllers\Api\SubscriptionController::PLANS[$planKey];
            $days = $planMeta['days'];
            $amount = $planMeta['price'];

            $baseDate = ($user->subscription_status === 'active' && $user->subscription_ends_at && now()->lessThan($user->subscription_ends_at))
                ? $user->subscription_ends_at
                : now();
            $end = $baseDate->copy()->addDays($days);

            $user->update([
                'subscription_status' => 'active',
                'subscription_plan' => $planKey,
                'has_used_trial' => true,
                'subscription_ends_at' => $end,
                'is_subscribed' => true,
            ]);

            Payment::create([
                'user_id' => $user->id,
                'plan_id' => $planKey,
                'amount' => $amount,
                'currency' => 'SAR',
                'payment_method' => 'whatsapp_manual',
                'moyasar_payment_id' => 'wa_' . Str::upper(Str::random(10)),
                'status' => 'paid',
                'is_sandbox' => false,
                'notes' => "تفعيل يدوي من لوحة التحكم بعد الدفع عبر واتساب ({$planMeta['name_ar']} - {$amount} ر.س)",
            ]);

            \App\Models\Notification::create([
                'user_id' => $user->id,
                'title' => 'تم تفعيل اشتراكك بنجاح! 🎉',
                'body' => "تم تأكيد الدفع وتفعيل {$planMeta['name_ar']} لحسابك حتى {$end->format('Y-m-d')}. يمكنك الآن استخدام تطبيق تومو بالكامل.",
                'type' => 'subscription',
                'is_read' => false,
            ]);

            return back()->with('success', "تم تفعيل ({$planMeta['name_ar']} - {$amount} ر.س) للمستخدم ({$user->name}) حتى {$end->format('Y-m-d')}.");
        }

        if ($action === 'expire') {
            $past = now()->subDay();
            $user->update([
                'subscription_status' => 'expired',
                'has_used_trial' => true,
                'trial_ends_at' => $past,
                'subscription_ends_at' => $past,
                'is_subscribed' => false,
            ]);
            return back()->with('success', "تم إنهاء اشتراك ({$user->name})! سيظهر له الآن تنبيه الدفع عند فتح التطبيق.");
        }

        if ($action === 'reset') {
            $user->update([
                'subscription_status' => 'none',
                'subscription_plan' => null,
                'has_used_trial' => false,
                'trial_ends_at' => null,
                'subscription_ends_at' => null,
                'is_subscribed' => false,
                'card_token' => null,
                'card_brand' => null,
                'card_last4' => null,
                'card_holder_name' => null,
                'card_expiry' => null,
            ]);
            return back()->with('success', "تمت إعادة تعيين حساب ({$user->name}) كحساب جديد لتجربة ربط البطاقة والشهر المجاني.");
        }

        return back()->with('error', 'إجراء غير معروف.');
    }

    // Subscriptions & Payments Management Page
    public function subscriptions(Request $request)
    {
        if (!$this->checkAuth($request))
            return redirect()->route('admin.login');

        $payments = Payment::with('user')->orderBy('created_at', 'desc')->paginate(20);
        $trialUsersCount = User::where('subscription_status', 'trial')->count();
        $paidUsersCount = User::where('subscription_status', 'active')->count();
        $expiredUsersCount = User::where('subscription_status', 'expired')->count();
        $noneUsersCount = User::where('subscription_status', 'none')->orWhereNull('subscription_status')->count();
        $totalRevenue = Payment::where('status', 'paid')->sum('amount');

        $whatsappNumber = AppSetting::getValue('payment_whatsapp_number', env('PAYMENT_WHATSAPP_NUMBER', '966556305663'));

        return view('admin.subscriptions', compact(
            'payments',
            'trialUsersCount',
            'paidUsersCount',
            'expiredUsersCount',
            'noneUsersCount',
            'totalRevenue',
            'whatsappNumber'
        ));
    }

    // Save WhatsApp Payment Settings from Dashboard
    public function saveMoyasarSettings(Request $request)
    {
        if (!$this->checkAuth($request))
            return redirect()->route('admin.login');

        $request->validate([
            'payment_whatsapp_number' => 'required|string|max:30',
        ]);

        $cleanNumber = preg_replace('/\D/', '', (string) $request->payment_whatsapp_number);
        if (strlen($cleanNumber) < 9) {
            return back()->with('error', 'يرجى إدخال رقم واتساب صحيح مع رمز الدولة (مثال: 966556305663).');
        }

        AppSetting::setValue('payment_whatsapp_number', $cleanNumber);

        return back()->with('success', 'تم حفظ رقم واتساب الدفع بنجاح! سيظهر الآن للمستخدمين داخل التطبيق مباشرة.');
    }

    // Trips List
    public function trips(Request $request)
    {
        if (!$this->checkAuth($request))
            return redirect()->route('admin.login');

        $trips = Trip::with('driver')->orderBy('created_at', 'desc')->paginate(15);
        return view('admin.trips', compact('trips'));
    }

    // Shipments List
    public function shipments(Request $request)
    {
        if (!$this->checkAuth($request))
            return redirect()->route('admin.login');

        $shipments = Shipment::with(['sender', 'traveler', 'trip'])->orderBy('created_at', 'desc')->paginate(15);
        return view('admin.shipments', compact('shipments'));
    }

    // Banners & Ads List
    public function banners(Request $request)
    {
        if (!$this->checkAuth($request))
            return redirect()->route('admin.login');

        $banners = Banner::orderBy('display_order', 'asc')->orderBy('created_at', 'desc')->get();
        return view('admin.banners', compact('banners'));
    }

    // Store Banner
    public function storeBanner(Request $request)
    {
        if (!$this->checkAuth($request))
            return redirect()->route('admin.login');

        $request->validate([
            'title' => 'required|string|max:255',
            'subtitle' => 'nullable|string|max:255',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp,gif|max:5120',
            'image_url' => 'nullable|string',
            'target_url' => 'nullable|string',
            'display_order' => 'nullable|integer',
        ]);

        $imageUrl = $request->input('image_url');

        if ($request->hasFile('image')) {
            try {
                $file = $request->file('image');
                $filename = time() . '_' . preg_replace('/[^a-zA-Z0-9_\.]/', '', $file->getClientOriginalName());
                $destinationPath = public_path('uploads/banners');
                if (!is_dir($destinationPath)) {
                    @mkdir($destinationPath, 0777, true);
                }
                $file->move($destinationPath, $filename);
                $imageUrl = rtrim(config('app.url'), '/') . '/uploads/banners/' . $filename;
            } catch (\Exception $e) {
                return back()->with('error', 'تعذر حفظ ملف الصورة: ' . $e->getMessage());
            }
        }

        if (empty($imageUrl)) {
            return back()->with('error', 'يرجى رفع صورة أو إدخال رابط صورة صالح للإعلان.');
        }

        Banner::create([
            'title' => $request->title,
            'subtitle' => $request->subtitle,
            'image_url' => $imageUrl,
            'target_url' => $request->target_url,
            'display_order' => $request->display_order ?? 0,
            'is_active' => true,
        ]);

        return back()->with('success', 'تمت إضافة الإعلان بنجاح وسيظهر في التطبيق فوراً!');
    }

    // Toggle Banner
    public function toggleBanner(Request $request, $id)
    {
        if (!$this->checkAuth($request))
            return redirect()->route('admin.login');

        $banner = Banner::findOrFail($id);
        $banner->is_active = !$banner->is_active;
        $banner->save();

        return back()->with('success', 'تم تحديث حالة الإعلان.');
    }

    // Delete Banner
    public function deleteBanner(Request $request, $id)
    {
        if (!$this->checkAuth($request))
            return redirect()->route('admin.login');

        $banner = Banner::findOrFail($id);
        $banner->delete();

        return back()->with('success', 'تم حذف الإعلان بنجاح.');
    }

    // Update Border Status
    public function updateBorder(Request $request, $id)
    {
        if (!$this->checkAuth($request))
            return redirect()->route('admin.login');

        $border = BorderStatus::findOrFail($id);
        $border->status_ar = $request->input('status_ar', $border->status_ar);
        $border->color_hex = $request->input('color_hex', $border->color_hex);
        $border->save();

        return back()->with('success', 'تم تحديث حالة المنفذ البري بنجاح.');
    }

    // Road Radio Analytics & Moderation Dashboard
    public function roadRadio(Request $request)
    {
        if (!$this->checkAuth($request))
            return redirect()->route('admin.login');

        // Auto-expire overdue alerts for accurate live metrics
        RoadRadioAlert::where('status', 'active')
            ->where('expires_at', '<=', now())
            ->update(['status' => 'expired']);

        $todayAlertsCount = RoadRadioAlert::whereDate('created_at', today())->count();
        $totalAlertsCount = RoadRadioAlert::count();
        $activeAlertsCount = RoadRadioAlert::where('status', 'active')->count();
        $confirmedAlertsCount = RoadRadioAlert::where('confirm_count', '>', 0)->count();
        $confirmedRate = $totalAlertsCount > 0
            ? round(($confirmedAlertsCount / $totalAlertsCount) * 100, 1)
            : 0.0;

        // Alerts grouped by type
        $byType = RoadRadioAlert::selectRaw('alert_type, COUNT(*) as total')
            ->groupBy('alert_type')
            ->pluck('total', 'alert_type');

        // Alerts grouped by corridor
        $byCorridor = RoadRadioAlert::selectRaw('corridor, COUNT(*) as total')
            ->groupBy('corridor')
            ->pluck('total', 'corridor');

        // Subscription renewal impact: compare paid users who used Road Radio vs those who didn't
        $radioUserIds = RoadRadioSession::distinct()->pluck('user_id')
            ->merge(RoadRadioAlert::distinct()->pluck('user_id'))
            ->unique()
            ->values();

        $radioUsersCount = $radioUserIds->count();
        $radioPaidCount = $radioUsersCount > 0
            ? User::whereIn('id', $radioUserIds)->where('subscription_status', 'active')->count()
            : 0;
        $radioRenewalRate = $radioUsersCount > 0
            ? round(($radioPaidCount / $radioUsersCount) * 100, 1)
            : 0.0;

        $nonRadioUsersCount = User::whereNotIn('id', $radioUserIds->isEmpty() ? [0] : $radioUserIds->all())->count();
        $nonRadioPaidCount = User::whereNotIn('id', $radioUserIds->isEmpty() ? [0] : $radioUserIds->all())
            ->where('subscription_status', 'active')
            ->count();
        $nonRadioRenewalRate = $nonRadioUsersCount > 0
            ? round(($nonRadioPaidCount / $nonRadioUsersCount) * 100, 1)
            : 0.0;

        $alerts = RoadRadioAlert::with('user')
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        $typeLabels = \App\Http\Controllers\Api\RoadRadioController::ALERT_TYPES;
        $corridors = \App\Http\Controllers\Api\RoadRadioController::CORRIDORS;

        return view('admin.road_radio', compact(
            'todayAlertsCount',
            'totalAlertsCount',
            'activeAlertsCount',
            'confirmedAlertsCount',
            'confirmedRate',
            'byType',
            'byCorridor',
            'radioUsersCount',
            'radioPaidCount',
            'radioRenewalRate',
            'nonRadioUsersCount',
            'nonRadioPaidCount',
            'nonRadioRenewalRate',
            'alerts',
            'typeLabels',
            'corridors'
        ));
    }

    public function deleteRoadRadioAlert(Request $request, $id)
    {
        if (!$this->checkAuth($request))
            return redirect()->route('admin.login');

        $alert = RoadRadioAlert::findOrFail($id);
        if (!empty($alert->audio_url)) {
            $basename = basename(parse_url($alert->audio_url, PHP_URL_PATH) ?? '');
            $filePath = public_path('uploads/road_radio/' . $basename);
            if ($basename && is_file($filePath)) {
                @unlink($filePath);
            }
        }
        $alert->delete();

        return back()->with('success', 'تم حذف تنبيه راديو الطريق بنجاح.');
    }

    // Support Tickets & Messages
    public function support(Request $request)
    {
        if (!$this->checkAuth($request))
            return redirect()->route('admin.login');

        $selectedUserId = $request->query('user_id');

        // Users who have at least one support message, sorted by latest activity
        $userIds = SupportMessage::select('user_id')
            ->selectRaw('MAX(created_at) as last_msg_at')
            ->groupBy('user_id')
            ->orderByDesc('last_msg_at')
            ->pluck('user_id');

        $conversations = [];
        foreach ($userIds as $uid) {
            $u = User::find($uid);
            if (!$u) continue;
            $lastMsg = SupportMessage::where('user_id', $uid)->latest()->first();
            $unreadCount = SupportMessage::where('user_id', $uid)
                ->where('sender_role', 'user')
                ->where('is_read', false)
                ->count();
            $conversations[] = [
                'user' => $u,
                'last_message' => $lastMsg,
                'unread_count' => $unreadCount,
            ];
        }

        if (!$selectedUserId && count($conversations) > 0) {
            $selectedUserId = $conversations[0]['user']->id;
        }

        $activeUser = null;
        $messages = collect();
        if ($selectedUserId) {
            $activeUser = User::find($selectedUserId);
            if ($activeUser) {
                SupportMessage::where('user_id', $activeUser->id)
                    ->where('sender_role', 'user')
                    ->where('is_read', false)
                    ->update(['is_read' => true]);

                $messages = SupportMessage::where('user_id', $activeUser->id)
                    ->orderBy('created_at', 'asc')
                    ->get();
            }
        }

        return view('admin.support', compact('conversations', 'activeUser', 'messages'));
    }

    public function replySupport(Request $request, $userId)
    {
        if (!$this->checkAuth($request))
            return redirect()->route('admin.login');

        $user = User::findOrFail($userId);
        $validated = $request->validate([
            'message' => 'required|string|min:1|max:2000',
        ]);

        $text = trim($validated['message']);

        SupportMessage::create([
            'user_id' => $user->id,
            'sender_role' => 'admin',
            'message' => $text,
            'is_read' => false,
        ]);

        // Notify user (automatically triggers FCM Push via Notification::created)
        Notification::create([
            'user_id' => $user->id,
            'title' => 'رد جديد من الدعم الفني',
            'body' => mb_strlen($text) > 100 ? mb_substr($text, 0, 100) . '...' : $text,
            'type' => 'support_reply',
            'data' => [
                'screen' => 'support',
                'user_id' => $user->id,
            ],
            'is_read' => false,
        ]);

        return redirect()->route('admin.support', ['user_id' => $user->id])
            ->with('success', 'تم إرسال الرد وإشعار المستخدم بنجاح.');
    }

    // Broadcast Notifications Page
    public function notifications(Request $request)
    {
        if (!$this->checkAuth($request))
            return redirect()->route('admin.login');

        $totalUsers = User::count();
        $ownersCount = User::where('role', 'owner')->count();
        $travelersCount = User::where('role', 'traveler')->count();
        $subscribedCount = User::where('is_subscribed', true)->count();
        $pushReadyCount = User::whereNotNull('fcm_token')->where('fcm_token', '!=', '')->count();

        $recentBroadcasts = Notification::where('type', 'admin_broadcast')
            ->selectRaw('title, body, MIN(created_at) as sent_at, COUNT(*) as recipients_count')
            ->groupBy('title', 'body')
            ->orderByDesc('sent_at')
            ->limit(20)
            ->get();

        return view('admin.notifications', compact(
            'totalUsers',
            'ownersCount',
            'travelersCount',
            'subscribedCount',
            'pushReadyCount',
            'recentBroadcasts'
        ));
    }

    // Send Broadcast Notification to All / Filtered Users
    public function sendBroadcastNotification(Request $request)
    {
        if (!$this->checkAuth($request))
            return redirect()->route('admin.login');

        $validated = $request->validate([
            'title' => 'required|string|min:2|max:120',
            'body' => 'required|string|min:2|max:500',
            'audience' => 'required|string|in:all,owners,travelers,subscribed',
        ]);

        $query = User::query();
        if ($validated['audience'] === 'owners') {
            $query->where('role', 'owner');
        } elseif ($validated['audience'] === 'travelers') {
            $query->where('role', 'traveler');
        } elseif ($validated['audience'] === 'subscribed') {
            $query->where('is_subscribed', true);
        }

        $users = $query->get(['id', 'fcm_token']);
        $sentCount = 0;
        $pushCount = 0;

        foreach ($users as $user) {
            Notification::create([
                'user_id' => $user->id,
                'title' => trim($validated['title']),
                'body' => trim($validated['body']),
                'type' => 'admin_broadcast',
                'data' => [
                    'type' => 'admin_broadcast',
                    'audience' => $validated['audience'],
                ],
                'is_read' => false,
            ]);
            $sentCount++;
            if (!empty($user->fcm_token)) {
                $pushCount++;
            }
        }

        return back()->with(
            'success',
            "تم إرسال الإشعار بنجاح إلى {$sentCount} مستخدم ({$pushCount} جهاز مفعّل لاستقبال إشعارات Push)."
        );
    }

    // Clean All Demo / Dummy Data
    public function cleanDemoData(Request $request)
    {
        if (!$this->checkAuth($request))
            return redirect()->route('admin.login');

        // Delete dummy seeded users with placeholder numbers
        $deletedUsers = User::where('phone', 'like', '%000 000%')
            ->orWhere('email', 'like', '%@twomo.app%')
            ->get();

        foreach ($deletedUsers as $user) {
            Trip::where('driver_id', $user->id)->delete();
            Shipment::where('sender_id', $user->id)->orWhere('traveler_id', $user->id)->delete();
            TripBooking::where('passenger_id', $user->id)->delete();
            $user->delete();
        }

        return back()->with('success', 'تم مسح وتنظيف جميع الحسابات والرحلات الوهمية بنجاح! الآن تظهر فقط بيانات المستخدمين الحقيقيين.');
    }
}
