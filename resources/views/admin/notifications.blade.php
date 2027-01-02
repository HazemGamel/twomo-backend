@extends('admin.layout')

@section('title', 'إرسال إشعارات جماعية | لوحة تحكم تومو')

@section('content')
<div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
        <h1 class="text-2xl font-black text-white flex items-center gap-3">
            <i class="fa-solid fa-bell text-brand-green"></i>
            إرسال إشعار لجميع المستخدمين
        </h1>
        <p class="text-sm text-gray-400 mt-1">أرسل رسالة ترحيبية أو تنبيهاً فورياً يصل لكل المستخدمين داخل التطبيق وكإشعار Push حتى لو كان التطبيق مغلقاً.</p>
    </div>
</div>

<!-- Stats Summary -->
<div class="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
    <div class="bg-brand-card border border-brand-border rounded-2xl p-4">
        <div class="text-xs text-gray-400 font-semibold">إجمالي المستخدمين</div>
        <div class="text-2xl font-black text-white mt-1">{{ $totalUsers }}</div>
    </div>
    <div class="bg-brand-card border border-brand-border rounded-2xl p-4">
        <div class="text-xs text-gray-400 font-semibold">أصحاب السيارات</div>
        <div class="text-2xl font-black text-brand-green mt-1">{{ $ownersCount }}</div>
    </div>
    <div class="bg-brand-card border border-brand-border rounded-2xl p-4">
        <div class="text-xs text-gray-400 font-semibold">المسافرين</div>
        <div class="text-2xl font-black text-sky-400 mt-1">{{ $travelersCount }}</div>
    </div>
    <div class="bg-brand-card border border-brand-border rounded-2xl p-4">
        <div class="text-xs text-gray-400 font-semibold">المشتركين الفعّالين</div>
        <div class="text-2xl font-black text-amber-400 mt-1">{{ $subscribedCount }}</div>
    </div>
    <div class="bg-brand-card border border-brand-border rounded-2xl p-4">
        <div class="text-xs text-gray-400 font-semibold">أجهزة مفعّلة للإشعارات (Push)</div>
        <div class="text-2xl font-black text-emerald-400 mt-1">{{ $pushReadyCount }}</div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <!-- Send Form -->
    <div class="lg:col-span-5 bg-brand-card border border-brand-border rounded-2xl p-6">
        <h2 class="text-lg font-bold text-white mb-4 flex items-center gap-2">
            <i class="fa-solid fa-paper-plane text-brand-green"></i>
            إشعار جديد
        </h2>

        <form action="{{ route('admin.notifications.send') }}" method="POST" class="space-y-4">
            @csrf

            <div>
                <label class="block text-sm font-bold text-gray-300 mb-2">الفئة المستهدفة</label>
                <select name="audience" class="w-full bg-brand-dark border border-brand-border rounded-xl px-4 py-3 text-sm text-white focus:outline-none focus:border-brand-green">
                    <option value="all">جميع المستخدمين ({{ $totalUsers }})</option>
                    <option value="owners">أصحاب السيارات فقط ({{ $ownersCount }})</option>
                    <option value="travelers">المسافرين فقط ({{ $travelersCount }})</option>
                    <option value="subscribed">المشتركين الفعّالين فقط ({{ $subscribedCount }})</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-bold text-gray-300 mb-2">عنوان الإشعار</label>
                <input type="text" name="title" required maxlength="120"
                       placeholder="مثال: أهلاً بك في تومو!"
                       class="w-full bg-brand-dark border border-brand-border rounded-xl px-4 py-3 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-green">
            </div>

            <div>
                <label class="block text-sm font-bold text-gray-300 mb-2">نص الرسالة</label>
                <textarea name="body" rows="4" required maxlength="500"
                          placeholder="اكتب الرسالة التي تريد إرسالها للمستخدمين..."
                          class="w-full bg-brand-dark border border-brand-border rounded-xl px-4 py-3 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-green resize-none"></textarea>
            </div>

            <button type="submit"
                    onclick="return confirm('هل أنت متأكد من إرسال هذا الإشعار الآن للفئة المختارة؟')"
                    class="w-full py-3.5 rounded-xl bg-brand-green hover:bg-emerald-400 text-black font-black text-sm transition flex items-center justify-center gap-2">
                <i class="fa-solid fa-paper-plane"></i>
                إرسال الإشعار الآن
            </button>
        </form>
    </div>

    <!-- Sent Broadcasts History -->
    <div class="lg:col-span-7 bg-brand-card border border-brand-border rounded-2xl overflow-hidden">
        <div class="p-5 border-b border-brand-border flex items-center justify-between">
            <h2 class="text-lg font-bold text-white flex items-center gap-2">
                <i class="fa-solid fa-clock-rotate-left text-brand-green"></i>
                سجل الإشعارات المرسلة
            </h2>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-right">
                <thead class="bg-brand-dark text-gray-400 text-xs">
                    <tr>
                        <th class="px-5 py-3">العنوان</th>
                        <th class="px-5 py-3">النص</th>
                        <th class="px-5 py-3">المستلمون</th>
                        <th class="px-5 py-3">وقت الإرسال</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-brand-border">
                    @forelse($recentBroadcasts as $item)
                        <tr class="hover:bg-white/5 transition">
                            <td class="px-5 py-4 font-bold text-white whitespace-nowrap">{{ $item->title }}</td>
                            <td class="px-5 py-4 text-gray-300">{{ $item->body }}</td>
                            <td class="px-5 py-4">
                                <span class="px-2.5 py-1 rounded-full bg-brand-green/15 text-brand-green font-bold text-xs">
                                    {{ $item->recipients_count }} مستخدم
                                </span>
                            </td>
                            <td class="px-5 py-4 text-xs text-gray-400 whitespace-nowrap">
                                {{ \Carbon\Carbon::parse($item->sent_at)->format('Y-m-d H:i') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-10 text-center text-gray-400">
                                لم يتم إرسال أي إشعارات جماعية بعد.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
