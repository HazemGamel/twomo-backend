@extends('admin.layout')

@section('title', 'الاشتراكات وبوابة الدفع | تومو TWOMO')

@section('content')
<div class="space-y-8">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <h1 class="text-2xl font-black text-white flex items-center gap-2">
                <i class="fa-solid fa-credit-card text-brand-green"></i> إدارة الاشتراكات وبوابة ميسّر (Moyasar)
            </h1>
            <p class="text-sm text-gray-400 mt-1">متابعة المشتركين، تجربة انتهاء الشهر المجاني، وإدارة مفاتيح ميسّر (التجريبية والفعلية)</p>
        </div>
        <a href="{{ route('admin.users') }}" class="px-4 py-2.5 rounded-xl bg-blue-500/15 text-blue-400 border border-blue-500/30 font-bold text-xs hover:bg-blue-500/25 transition flex items-center gap-2">
            <i class="fa-solid fa-sliders"></i> التحكم باشتراكات المستخدمين للاختبار
        </a>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-brand-card p-5 rounded-3xl border border-brand-border">
            <div class="text-xs font-bold text-gray-400 mb-2">إجمالي الإيرادات</div>
            <div class="text-3xl font-black text-brand-green">{{ number_format($totalRevenue, 2) }} <span class="text-sm font-bold">ر.س</span></div>
            <div class="text-[11px] text-gray-500 mt-1">من الباقات المدفوعة</div>
        </div>
        <div class="bg-brand-card p-5 rounded-3xl border border-brand-border">
            <div class="text-xs font-bold text-gray-400 mb-2">مشتركين نشطين (مدفوع)</div>
            <div class="text-3xl font-black text-emerald-400">{{ $paidUsersCount }}</div>
            <div class="text-[11px] text-gray-500 mt-1">باقات 10 / 20 / 30 يوم</div>
        </div>
        <div class="bg-brand-card p-5 rounded-3xl border border-brand-border">
            <div class="text-xs font-bold text-gray-400 mb-2">فترة الشهر المجاني (Trial)</div>
            <div class="text-3xl font-black text-blue-400">{{ $trialUsersCount }}</div>
            <div class="text-[11px] text-gray-500 mt-1">ربطوا بطاقتهم بدون خصم</div>
        </div>
        <div class="bg-brand-card p-5 rounded-3xl border border-brand-border">
            <div class="text-xs font-bold text-gray-400 mb-2">اشتراكات منتهية</div>
            <div class="text-3xl font-black text-red-400">{{ $expiredUsersCount }}</div>
            <div class="text-[11px] text-gray-500 mt-1">يظهر لهم قفل الدفع بالتطبيق</div>
        </div>
    </div>

    <!-- Moyasar Gateway Settings -->
    <div class="bg-brand-card rounded-3xl border border-brand-border p-6">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 mb-5">
            <div>
                <h2 class="text-lg font-bold text-white flex items-center gap-2">
                    <i class="fa-solid fa-key text-brand-gold"></i> إعدادات بوابة الدفع (Moyasar / Apple Pay / Google Pay)
                </h2>
                <p class="text-xs text-gray-400 mt-1">يمكنك البدء بوضع التجربة (Sandbox) واستبدال المفاتيح الحقيقية هنا مباشرة وقت الإطلاق دون تعديل الكود</p>
            </div>
            <span class="px-3 py-1 rounded-full text-xs font-bold {{ $moyasarMode === 'live' ? 'bg-emerald-500/15 text-emerald-400 border border-emerald-500/40' : 'bg-amber-500/15 text-amber-400 border border-amber-500/40' }}">
                {{ $moyasarMode === 'live' ? 'وضع الإنتاج الحقيقي (LIVE)' : 'وضع الاختبار التجريبي (SANDBOX)' }}
            </span>
        </div>

        <form action="{{ route('admin.subscriptions.settings') }}" method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-4">
            @csrf
            <div>
                <label class="block text-xs font-bold text-gray-400 mb-2">وضع التشغيل (Mode)</label>
                <select name="moyasar_mode" class="w-full bg-[#0F1726] border border-brand-border rounded-xl px-4 py-2.5 text-white text-xs focus:outline-none focus:border-brand-green">
                    <option value="sandbox" {{ $moyasarMode === 'sandbox' ? 'selected' : '' }}>Sandbox (اختبار تجريبي مجاني)</option>
                    <option value="live" {{ $moyasarMode === 'live' ? 'selected' : '' }}>Live (دفع حقيقي فعلي)</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-400 mb-2">Publishable Key (pk_test_ / pk_live_)</label>
                <input type="text" name="moyasar_publishable_key" value="{{ $moyasarPublishable }}" dir="ltr"
                    placeholder="pk_test_xxxxxxxxxxxxxxxxx"
                    class="w-full bg-[#0F1726] border border-brand-border rounded-xl px-4 py-2.5 text-white text-xs font-mono focus:outline-none focus:border-brand-green">
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-400 mb-2">Secret Key (sk_test_ / sk_live_)</label>
                <input type="password" name="moyasar_secret_key" value="{{ $moyasarSecret }}" dir="ltr"
                    placeholder="sk_test_xxxxxxxxxxxxxxxxx"
                    class="w-full bg-[#0F1726] border border-brand-border rounded-xl px-4 py-2.5 text-white text-xs font-mono focus:outline-none focus:border-brand-green">
            </div>

            <div class="md:col-span-3 flex justify-end">
                <button type="submit" class="px-6 py-2.5 bg-brand-green text-slate-950 font-extrabold text-xs rounded-xl hover:bg-emerald-400 transition">
                    <i class="fa-solid fa-floppy-disk ml-1"></i> حفظ إعدادات ميسّر
                </button>
            </div>
        </form>
    </div>

    <!-- Payments History Table -->
    <div class="bg-brand-card rounded-3xl border border-brand-border overflow-hidden">
        <div class="p-5 border-b border-brand-border flex justify-between items-center">
            <h2 class="text-base font-bold text-white flex items-center gap-2">
                <i class="fa-solid fa-receipt text-brand-green"></i> سجل عمليات ربط البطاقات والدفع ({{ $payments->total() }})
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
                        <th class="p-4">وسيلة الدفع</th>
                        <th class="p-4">مرجع ميسّر</th>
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
                                    شهر مجاني (توثيق بطاقة)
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
                                {{ strtoupper($p->payment_method) }}
                                @if($p->card_last4)
                                    <span class="text-gray-400">(•••• {{ $p->card_last4 }})</span>
                                @endif
                            </td>
                            <td class="p-4 font-mono text-[11px] text-gray-400">
                                {{ $p->moyasar_payment_id ?? '-' }}
                                @if($p->is_sandbox)
                                    <span class="px-1.5 py-0.5 rounded bg-amber-500/15 text-amber-400 text-[9px] mr-1">Sandbox</span>
                                @endif
                            </td>
                            <td class="p-4">
                                @if($p->status === 'paid')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-500/15 text-emerald-400">مدفوع ✓</span>
                                @elseif($p->status === 'trial_card_linked')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-blue-500/15 text-blue-400">ربط بطاقة (0 ر.س)</span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-red-500/15 text-red-400">{{ $p->status }}</span>
                                @endif
                            </td>
                            <td class="p-4 text-gray-400 font-mono text-[11px]">{{ $p->created_at?->format('Y-m-d H:i') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="p-8 text-center text-gray-500">لا توجد عمليات دفع أو ربط بطاقات مسجلة حتى الآن</td>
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
