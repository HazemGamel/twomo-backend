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

        if ($action === 'activate_paid') {
            $end = now()->addDays(30);
            $user->update([
                'subscription_status' => 'active',
                'subscription_plan' => '30_days',
                'has_used_trial' => true,
                'subscription_ends_at' => $end,
                'is_subscribed' => true,
            ]);
            Payment::create([
                'user_id' => $user->id,
                'plan_id' => '30_days',
                'amount' => 39.00,
                'currency' => 'SAR',
                'payment_method' => 'admin_manual',
                'moyasar_payment_id' => 'adm_' . Str::upper(Str::random(10)),
                'status' => 'paid',
                'is_sandbox' => true,
                'card_brand' => $user->card_brand ?? 'admin',
                'card_last4' => $user->card_last4,
                'notes' => 'تفعيل يدوي من لوحة التحكم (باقة 30 يوم)',
            ]);
            return back()->with('success', "تم تفعيل باقة 30 يوم المدفوعة للمستخدم ({$user->name}).");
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

        $moyasarMode = AppSetting::getValue('moyasar_mode', env('MOYASAR_MODE', 'sandbox'));
        $moyasarPublishable = AppSetting::getValue('moyasar_publishable_key', env('MOYASAR_PUBLISHABLE_KEY', 'pk_test_twomo_sandbox_placeholder'));
        $moyasarSecret = AppSetting::getValue('moyasar_secret_key', env('MOYASAR_SECRET_KEY', ''));

        return view('admin.subscriptions', compact(
            'payments',
            'trialUsersCount',
            'paidUsersCount',
            'expiredUsersCount',
            'noneUsersCount',
            'totalRevenue',
            'moyasarMode',
            'moyasarPublishable',
            'moyasarSecret'
        ));
    }

    // Save Moyasar Keys & Mode from Dashboard
    public function saveMoyasarSettings(Request $request)
    {
        if (!$this->checkAuth($request))
            return redirect()->route('admin.login');

        $request->validate([
            'moyasar_mode' => 'required|in:sandbox,live',
            'moyasar_publishable_key' => 'nullable|string|max:255',
            'moyasar_secret_key' => 'nullable|string|max:255',
        ]);

        AppSetting::setValue('moyasar_mode', $request->moyasar_mode);
        if ($request->filled('moyasar_publishable_key')) {
            AppSetting::setValue('moyasar_publishable_key', trim($request->moyasar_publishable_key));
        }
        if ($request->filled('moyasar_secret_key')) {
            AppSetting::setValue('moyasar_secret_key', trim($request->moyasar_secret_key));
        }

        return back()->with('success', 'تم حفظ إعدادات بوابة ميسّر (Moyasar) بنجاح!');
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
                $imageUrl = 'https://twomo-api.onrender.com/uploads/banners/' . $filename;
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
