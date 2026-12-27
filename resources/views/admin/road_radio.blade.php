@extends('admin.layout')

@section('title', 'راديو الطريق | لوحة تحكم تومو')

@section('content')
<div class="space-y-8">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <h1 class="text-2xl font-black text-white flex items-center gap-2">
                <i class="fa-solid fa-tower-broadcast text-brand-green"></i> لوحة متابعة راديو الطريق
            </h1>
            <p class="text-sm text-gray-400 mt-1">متابعة البلاغات اليومية، نسبة التأكيد الجماعي، وأثر الميزة على تجديد الاشتراكات</p>
        </div>
    </div>

    <!-- KPI Cards -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-brand-card p-5 rounded-3xl border border-brand-border">
            <div class="text-xs font-bold text-gray-400 mb-2">البلاغات اليومية</div>
            <div class="text-3xl font-black text-white">{{ $todayAlertsCount }}</div>
            <div class="text-[11px] text-gray-500 mt-1">من إجمالي {{ $totalAlertsCount }} بلاغ</div>
        </div>

        <div class="bg-brand-card p-5 rounded-3xl border border-brand-border">
            <div class="text-xs font-bold text-gray-400 mb-2">تنبيهات نشطة الآن</div>
            <div class="text-3xl font-black text-brand-green">{{ $activeAlertsCount }}</div>
            <div class="text-[11px] text-gray-500 mt-1">تصل صوتياً للسائقين خلفها</div>
        </div>

        <div class="bg-brand-card p-5 rounded-3xl border border-brand-border">
            <div class="text-xs font-bold text-gray-400 mb-2">نسبة التنبيهات المؤكدة</div>
            <div class="text-3xl font-black text-blue-400">{{ $confirmedRate }}%</div>
            <div class="text-[11px] text-gray-500 mt-1">{{ $confirmedAlertsCount }} تنبيه مؤكّد («لسى موجود»)</div>
        </div>

        <div class="bg-brand-card p-5 rounded-3xl border border-brand-border">
            <div class="text-xs font-bold text-gray-400 mb-2">تجديد مستخدمي الراديو</div>
            <div class="text-3xl font-black text-brand-gold">{{ $radioRenewalRate }}%</div>
            <div class="text-[11px] text-gray-500 mt-1">مقابل {{ $nonRadioRenewalRate }}% لغير المستخدمين</div>
        </div>
    </div>

    <!-- Subscription Impact Comparison & Breakdown -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="bg-brand-card rounded-3xl border border-brand-border p-6">
            <h2 class="text-base font-bold text-white mb-4 flex items-center gap-2">
                <i class="fa-solid fa-chart-line text-brand-gold"></i> أثر راديو الطريق على تجديد الاشتراكات
            </h2>
            <div class="space-y-4">
                <div>
                    <div class="flex justify-between text-xs font-bold mb-1.5">
                        <span class="text-brand-green">مستخدمو راديو الطريق ({{ $radioPaidCount }}/{{ $radioUsersCount }} مشترك مدفوع)</span>
                        <span class="text-white">{{ $radioRenewalRate }}%</span>
                    </div>
                    <div class="w-full bg-[#0F1726] rounded-full h-3 overflow-hidden">
                        <div class="bg-brand-green h-3 rounded-full" style="width: {{ min(100, $radioRenewalRate) }}%"></div>
                    </div>
                </div>

                <div>
                    <div class="flex justify-between text-xs font-bold mb-1.5">
                        <span class="text-gray-400">غير مستخدمي راديو الطريق ({{ $nonRadioPaidCount }}/{{ $nonRadioUsersCount }} مشترك مدفوع)</span>
                        <span class="text-white">{{ $nonRadioRenewalRate }}%</span>
                    </div>
                    <div class="w-full bg-[#0F1726] rounded-full h-3 overflow-hidden">
                        <div class="bg-gray-500 h-3 rounded-full" style="width: {{ min(100, $nonRadioRenewalRate) }}%"></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-brand-card rounded-3xl border border-brand-border p-6">
            <h2 class="text-base font-bold text-white mb-4 flex items-center gap-2">
                <i class="fa-solid fa-road text-blue-400"></i> توزيع البلاغات حسب المنفذ والنوع
            </h2>
            <div class="grid grid-cols-3 gap-3 mb-4">
                @foreach($corridors as $cid => $c)
                    <div class="bg-[#0F1726] p-3 rounded-2xl border border-brand-border text-center">
                        <div class="text-xs font-bold text-gray-300">{{ $c['name_ar'] }}</div>
                        <div class="text-xl font-black text-brand-green mt-1">{{ $byCorridor[$cid] ?? 0 }}</div>
                    </div>
                @endforeach
            </div>
            <div class="flex flex-wrap gap-2">
                @foreach($typeLabels as $tid => $t)
                    <span class="px-2.5 py-1 rounded-full bg-[#0F1726] border border-brand-border text-[11px] text-gray-200 font-semibold">
                        {{ $t['label_ar'] }}: <strong class="text-brand-gold">{{ $byType[$tid] ?? 0 }}</strong>
                    </span>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Live Alerts Table -->
    <div class="bg-brand-card rounded-3xl border border-brand-border overflow-hidden">
        <div class="p-5 border-b border-brand-border flex justify-between items-center">
            <h2 class="text-base font-bold text-white flex items-center gap-2">
                <i class="fa-solid fa-list text-brand-green"></i> سجل تنبيهات راديو الطريق ({{ $alerts->total() }})
            </h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-right text-xs">
                <thead class="text-gray-400 bg-[#0F1726] border-b border-brand-border">
                    <tr>
                        <th class="p-4">#</th>
                        <th class="p-4">نوع التنبيه</th>
                        <th class="p-4">المنفذ والاتجاه</th>
                        <th class="p-4">المُبلّغ</th>
                        <th class="p-4">التأكيد / الانتهاء</th>
                        <th class="p-4">صوت</th>
                        <th class="p-4">الحالة</th>
                        <th class="p-4">إجراء</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-brand-border/40 text-gray-200">
                    @forelse($alerts as $a)
                        <tr class="hover:bg-brand-dark/30 transition">
                            <td class="p-4 text-gray-500 font-mono">{{ $a->id }}</td>
                            <td class="p-4 font-bold text-white">
                                {{ $typeLabels[$a->alert_type]['label_ar'] ?? $a->alert_type }}
                                <div class="text-[10px] text-gray-500 font-mono mt-0.5">{{ $a->created_at?->format('Y-m-d H:i') }}</div>
                            </td>
                            <td class="p-4">
                                <div>{{ $corridors[$a->corridor]['name_ar'] ?? $a->corridor }}</div>
                                <div class="text-[10px] text-brand-gold font-bold mt-0.5">
                                    {{ $a->direction === 'to_jordan' ? 'رايح الأردن' : 'راجع السعودية' }}
                                </div>
                            </td>
                            <td class="p-4">{{ $a->user->name ?? 'مستخدم' }}</td>
                            <td class="p-4">
                                <span class="text-emerald-400 font-bold">لسى موجود: {{ $a->confirm_count }}</span>
                                <span class="mx-1 text-gray-600">|</span>
                                <span class="text-red-400 font-bold">انتهى: {{ $a->clear_count }}</span>
                            </td>
                            <td class="p-4">
                                @if($a->audio_url)
                                    <audio controls preload="none" class="h-8 w-40">
                                        <source src="{{ $a->audio_url }}">
                                    </audio>
                                @else
                                    <span class="text-gray-600">—</span>
                                @endif
                            </td>
                            <td class="p-4">
                                @if($a->status === 'active')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-500/15 text-emerald-400">نشط</span>
                                @elseif($a->status === 'cleared')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-blue-500/15 text-blue-400">مغلق بالتأكيد</span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-gray-500/15 text-gray-400">منتهي تلقائياً</span>
                                @endif
                            </td>
                            <td class="p-4">
                                <form action="{{ route('admin.road_radio.delete', $a->id) }}" method="POST" onsubmit="return confirm('هل تريد حذف هذا التنبيه؟')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-red-500/10 text-red-400 border border-red-500/30 hover:bg-red-500/20 text-[11px] font-bold">
                                        حذف
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="p-8 text-center text-gray-500">لا توجد بلاغات مسجلة على راديو الطريق حتى الآن</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-brand-border">
            {{ $alerts->links() }}
        </div>
    </div>
</div>
@endsection
