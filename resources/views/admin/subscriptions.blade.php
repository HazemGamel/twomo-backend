@extends('admin.layout')

@section('title', 'الاشتراكات والدفع عبر واتساب | تومو TWOMO')

@section('content')
<div class="space-y-8">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <h1 class="text-2xl font-black text-white flex items-center gap-2">
                <i class="fa-brands fa-whatsapp text-emerald-400"></i> إدارة الاشتراكات والدفع عبر واتساب
            </h1>
            <p class="text-sm text-gray-400 mt-1">تحديد رقم واتساب استلام المدفوعات وتفعيل باقات المستخدمين (10 / 20 / 30 يوم) يدوياً بعد الدفع</p>
        </div>
        <a href="{{ route('admin.users') }}" class="px-4 py-2.5 rounded-xl bg-brand-green text-slate-950 font-bold text-xs hover:bg-emerald-400 transition flex items-center gap-2">
            <i class="fa-solid fa-user-check"></i> تفعيل اشتراك مستخدم الآن
        </a>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-brand-card p-5 rounded-3xl border border-brand-border">
            <div class="text-xs font-bold text-gray-400 mb-2">إجمالي الإيرادات</div>
            <div class="text-3xl font-black text-brand-green">{{ number_format($totalRevenue, 2) }} <span class="text-sm font-bold">ر.س</span></div>
            <div class="text-[11px] text-gray-500 mt-1">من الباقات المفعّلة</div>
        </div>
        <div class="bg-brand-card p-5 rounded-3xl border border-brand-border">
            <div class="text-xs font-bold text-gray-400 mb-2">مشتركين نشطين (مدفوع)</div>
            <div class="text-3xl font-black text-emerald-400">{{ $paidUsersCount }}</div>
            <div class="text-[11px] text-gray-500 mt-1">باقات 10 / 20 / 30 يوم</div>
        </div>
        <div class="bg-brand-card p-5 rounded-3xl border border-brand-border">
            <div class="text-xs font-bold text-gray-400 mb-2">فترة الشهر المجاني (Trial)</div>
            <div class="text-3xl font-black text-blue-400">{{ $trialUsersCount }}</div>
            <div class="text-[11px] text-gray-500 mt-1">30 يوماً مجاناً لكل مستخدم</div>
        </div>
        <div class="bg-brand-card p-5 rounded-3xl border border-brand-border">
            <div class="text-xs font-bold text-gray-400 mb-2">اشتراكات منتهية</div>
            <div class="text-3xl font-black text-red-400">{{ $expiredUsersCount }}</div>
            <div class="text-[11px] text-gray-500 mt-1">يظهر لهم قفل الدفع عبر واتساب</div>
        </div>
    </div>

    <!-- WhatsApp Payment Number Settings -->
    <div class="bg-brand-card rounded-3xl border border-brand-border p-6">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 mb-5">
            <div>
                <h2 class="text-lg font-bold text-white flex items-center gap-2">
                    <i class="fa-brands fa-whatsapp text-emerald-400 text-xl"></i> رقم واتساب استلام الدفع (الفعّال حالياً في التطبيق)
                </h2>
                <p class="text-xs text-gray-400 mt-1">عند ضغط المستخدم على «الدفع عبر واتساب»، سيُحوَّل تلقائياً لهذا الرقم مع رسالة جاهزة فيها اسمه ورقم جواله والباقة المختارة. (وسائل Google Pay و Apple Pay ومدى معروضة حالياً كـ «قريباً»)</p>
            </div>
            <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-500/15 text-emerald-400 border border-emerald-500/40">
                الدفع اليدوي عبر واتساب مفعّل
            </span>
        </div>

        <form action="{{ route('admin.subscriptions.settings') }}" method="POST" class="flex flex-col sm:flex-row items-end gap-4">
            @csrf
            <div class="flex-1 w-full">
                <label class="block text-xs font-bold text-gray-400 mb-2">رقم الواتساب مع رمز الدولة (بدون + أو مسافات)</label>
                <input type="text" name="payment_whatsapp_number" value="{{ $whatsappNumber }}" dir="ltr" required
                    placeholder="966556305663"
                    class="w-full bg-[#0F1726] border border-brand-border rounded-xl px-4 py-3 text-white text-sm font-mono focus:outline-none focus:border-brand-green">
            </div>

            <button type="submit" class="px-6 py-3 bg-brand-green text-slate-950 font-extrabold text-xs rounded-xl hover:bg-emerald-400 transition w-full sm:w-auto">
                <i class="fa-solid fa-floppy-disk ml-1"></i> حفظ رقم الواتساب
            </button>
        </form>
    </div>

    <!-- Plans Reference -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-[#0F1726] p-5 rounded-2xl border border-brand-border">
            <div class="text-xs font-bold text-gray-400">الباقة الأولى</div>
            <div class="text-lg font-black text-white mt-1">باقة 10 أيام</div>
            <div class="text-2xl font-black text-brand-green mt-1">19 <span class="text-xs">ر.س</span></div>
        </div>
        <div class="bg-[#0F1726] p-5 rounded-2xl border border-brand-border">
            <div class="text-xs font-bold text-gray-400">الباقة الثانية</div>
            <div class="text-lg font-black text-white mt-1">باقة 20 يوم</div>
            <div class="text-2xl font-black text-brand-green mt-1">29 <span class="text-xs">ر.س</span></div>
        </div>
        <div class="bg-[#0F1726] p-5 rounded-2xl border border-brand-green/40">
            <div class="text-xs font-bold text-brand-green">الباقة الثالثة (الأكثر اختياراً)</div>
            <div class="text-lg font-black text-white mt-1">باقة الشهر (30 يوم)</div>
            <div class="text-2xl font-black text-brand-green mt-1">39 <span class="text-xs">ر.س</span></div>
        </div>
    </div>

    <!-- Payments History Table -->
    <div class="bg-brand-card rounded-3xl border border-brand-border overflow-hidden">
        <div class="p-5 border-b border-brand-border flex justify-between items-center">
            <h2 class="text-base font-bold text-white flex items-center gap-2">
                <i class="fa-solid fa-receipt text-brand-green"></i> سجل الاشتراكات والتفعيلات ({{ $payments->total() }})
            </h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-right text-xs">
                <thead class="text-gray-400 bg-[#0F1726] border-b border-brand-border">
                    <tr>
                        <th class="p-4">#</th>
                        <th class="p-4">المستخدم</th>
                        <th class="p-4">الباقة</th>
                        <th class="p-4">المبلغ</th>
                        <th class="p-4">الطريقة</th>
                        <th class="p-4">ملاحظات</th>
                        <th class="p-4">الحالة</th>
                        <th class="p-4">التاريخ</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-brand-border/40 text-gray-200">
                    @forelse($payments as $p)
                        <tr class="hover:bg-brand-dark/30 transition">
                            <td class="p-4 text-gray-500 font-mono">{{ $p->id }}</td>
                            <td class="p-4">
                                <div class="font-bold text-white">{{ $p->user->name ?? 'مستخدم محذوف' }}</div>
                                <div class="text-[10px] text-gray-400 font-mono" dir="ltr">{{ $p->user->phone ?? '' }}</div>
                            </td>
                            <td class="p-4 font-bold">
                                @if($p->plan_id === 'free_trial')
                                    شهر مجاني (30 يوم)
                                @elseif($p->plan_id === '10_days')
                                    باقة 10 أيام
                                @elseif($p->plan_id === '20_days')
                                    باقة 20 يوم
                                @else
                                    باقة 30 يوم
                                @endif
                            </td>
                            <td class="p-4 font-bold text-brand-green">{{ number_format($p->amount, 2) }} ر.س</td>
                            <td class="p-4 font-mono">
                                @if($p->payment_method === 'whatsapp_manual')
                                    <span class="text-emerald-400 font-bold"><i class="fa-brands fa-whatsapp"></i> واتساب</span>
                                @elseif($p->payment_method === 'free_trial')
                                    <span class="text-blue-400 font-bold">تجريبي</span>
                                @else
                                    {{ strtoupper($p->payment_method) }}
                                @endif
                            </td>
                            <td class="p-4 text-[11px] text-gray-400">{{ $p->notes ?? '-' }}</td>
                            <td class="p-4">
                                @if($p->status === 'paid')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-500/15 text-emerald-400">مدفوع ومفعّل ✓</span>
                                @elseif($p->status === 'trial_started' || $p->status === 'trial_card_linked')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-blue-500/15 text-blue-400">شهر مجاني</span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-red-500/15 text-red-400">{{ $p->status }}</span>
                                @endif
                            </td>
                            <td class="p-4 text-gray-400 font-mono text-[11px]">{{ $p->created_at?->format('Y-m-d H:i') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="p-8 text-center text-gray-500">لا توجد عمليات مسجلة حتى الآن</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-brand-border">
            {{ $payments->links() }}
        </div>
    </div>
</div>
@endsection
