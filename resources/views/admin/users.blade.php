@extends('admin.layout')

@section('title', 'إدارة المستخدمين | تومو TWOMO')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <h1 class="text-2xl font-black text-white flex items-center gap-2">
                <i class="fa-solid fa-users text-blue-400"></i> قائمة مستخدمي التطبيق ({{ $users->total() }})
            </h1>
            <p class="text-sm text-gray-400 mt-1">تفعيل باقات المستخدمين بعد الدفع عبر واتساب (10 / 20 / 30 يوم) والتحكم بحالة الاشتراك</p>
        </div>

        <!-- Filter & Search -->
        <form method="GET" class="flex flex-wrap items-center gap-3 w-full sm:w-auto">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="بحث بالاسم أو الجوال..."
                class="bg-brand-card border border-brand-border rounded-xl px-4 py-2 text-white text-xs focus:outline-none focus:border-brand-green flex-1 sm:w-64">
            <select name="role" class="bg-brand-card border border-brand-border rounded-xl px-3 py-2 text-white text-xs focus:outline-none">
                <option value="">جميع الأدوار</option>
                <option value="owner" {{ request('role') == 'owner' ? 'selected' : '' }}>أصحاب السيارات</option>
                <option value="traveler" {{ request('role') == 'traveler' ? 'selected' : '' }}>المسافرين</option>
            </select>
            <button type="submit" class="px-4 py-2 bg-brand-green/10 text-brand-green border border-brand-green/30 rounded-xl text-xs font-bold hover:bg-brand-green/20">
                بحث
            </button>
        </form>
    </div>

    <div class="bg-brand-card rounded-3xl border border-brand-border overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-right text-xs">
                <thead class="text-gray-400 bg-[#0F1726] border-b border-brand-border">
                    <tr>
                        <th class="p-4">#</th>
                        <th class="p-4">المستخدم</th>
                        <th class="p-4">الجوال</th>
                        <th class="p-4">الدور</th>
                        <th class="p-4">حالة الاشتراك</th>
                        <th class="p-4">التوثيق</th>
                        <th class="p-4">تفعيل باقة بعد الدفع عبر واتساب</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-brand-border/40 text-gray-200">
                    @forelse($users as $u)
                        @php
                            $subStatus = $u->subscription_status ?? 'none';
                            $endDate = $subStatus === 'trial' ? ($u->trial_ends_at ?? $u->subscription_ends_at) : $u->subscription_ends_at;
                        @endphp
                        <tr class="hover:bg-brand-dark/30 transition">
                            <td class="p-4 text-gray-500 font-mono">{{ $u->id }}</td>
                            <td class="p-4">
                                <div class="font-bold text-white">{{ $u->name }}</div>
                                @if($u->car_model)
                                    <div class="text-[10px] text-gray-400">{{ $u->car_model }} • {{ $u->car_plate }}</div>
                                @endif
                            </td>
                            <td class="p-4 font-mono text-gray-400" dir="ltr">{{ $u->phone }}</td>
                            <td class="p-4">
                                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold {{ $u->role == 'owner' ? 'bg-brand-green/10 text-brand-green border border-brand-green/30' : 'bg-brand-gold/10 text-brand-gold border border-brand-gold/30' }}">
                                    {{ $u->role == 'owner' ? 'صاحب سيارة' : 'مسافر' }}
                                </span>
                            </td>
                            <td class="p-4">
                                @if($subStatus === 'trial')
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-blue-500/15 text-blue-400 border border-blue-500/30">
                                        شهر مجاني
                                    </span>
                                @elseif($subStatus === 'active')
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-500/15 text-emerald-400 border border-emerald-500/30">
                                        @if($u->subscription_plan === '10_days')
                                            باقة 10 أيام
                                        @elseif($u->subscription_plan === '20_days')
                                            باقة 20 يوم
                                        @else
                                            باقة 30 يوم
                                        @endif
                                    </span>
                                @elseif($subStatus === 'expired')
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-red-500/15 text-red-400 border border-red-500/30">
                                        منتهي (مقفل للدفع)
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-gray-500/15 text-gray-400">
                                        جديد (لم يفعّل)
                                    </span>
                                @endif
                                @if($endDate)
                                    <div class="text-[10px] text-gray-400 mt-1 font-mono">ينتهي: {{ $endDate->format('Y-m-d') }}</div>
                                @endif
                            </td>
                            <td class="p-4">
                                <form action="{{ route('admin.users.toggle', $u->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="text-[11px] px-2.5 py-1 rounded-lg border {{ $u->is_verified ? 'border-emerald-500/40 text-emerald-400 bg-emerald-500/10' : 'border-gray-500/30 text-gray-400 hover:bg-gray-500/10' }}">
                                        {{ $u->is_verified ? 'موثق ✓' : 'توثيق' }}
                                    </button>
                                </form>
                            </td>
                            <td class="p-4">
                                <div class="flex flex-wrap gap-1.5">
                                    <!-- 3 Paid Packages -->
                                    <form action="{{ route('admin.users.subscription', $u->id) }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="action" value="activate_10_days">
                                        <button type="submit"
                                            class="text-[11px] px-2.5 py-1 rounded-lg bg-emerald-500/10 text-emerald-400 border border-emerald-500/30 hover:bg-emerald-500/20 font-bold">
                                            10 أيام (19 ر.س)
                                        </button>
                                    </form>
                                    <form action="{{ route('admin.users.subscription', $u->id) }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="action" value="activate_20_days">
                                        <button type="submit"
                                            class="text-[11px] px-2.5 py-1 rounded-lg bg-emerald-500/10 text-emerald-400 border border-emerald-500/30 hover:bg-emerald-500/20 font-bold">
                                            20 يوم (29 ر.س)
                                        </button>
                                    </form>
                                    <form action="{{ route('admin.users.subscription', $u->id) }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="action" value="activate_30_days">
                                        <button type="submit"
                                            class="text-[11px] px-2.5 py-1 rounded-lg bg-emerald-500/20 text-emerald-300 border border-emerald-400/50 hover:bg-emerald-500/30 font-bold">
                                            30 يوم (39 ر.س)
                                        </button>
                                    </form>

                                    <!-- Testing & Trial Controls -->
                                    <form action="{{ route('admin.users.subscription', $u->id) }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="action" value="activate_trial">
                                        <button type="submit"
                                            class="text-[11px] px-2 py-1 rounded-lg bg-blue-500/10 text-blue-400 border border-blue-500/30 hover:bg-blue-500/20 font-bold">
                                            شهر مجاني
                                        </button>
                                    </form>
                                    <form action="{{ route('admin.users.subscription', $u->id) }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="action" value="expire">
                                        <button type="submit" title="إنهاء الاشتراك فوراً لاختبار قفل الدفع عبر واتساب"
                                            class="text-[11px] px-2 py-1 rounded-lg bg-red-500/10 text-red-400 border border-red-500/30 hover:bg-red-500/20 font-bold">
                                            إنهاء
                                        </button>
                                    </form>
                                    <form action="{{ route('admin.users.subscription', $u->id) }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="action" value="reset">
                                        <button type="submit" title="تصفير الاشتراك للعودة كحساب جديد"
                                            class="text-[11px] px-2 py-1 rounded-lg bg-amber-500/10 text-amber-400 border border-amber-500/30 hover:bg-amber-500/20 font-bold">
                                            تصفير
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="p-8 text-center text-gray-500">لا يوجد مستخدمين يطابقون خيارات البحث</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-brand-border">
            {{ $users->links() }}
        </div>
    </div>
</div>
@endsection
