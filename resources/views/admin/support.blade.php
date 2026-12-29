@extends('admin.layout')

@section('title', 'الدعم الفني والرسائل | لوحة تحكم تومو')

@section('content')
<div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
        <h1 class="text-2xl font-black text-white flex items-center gap-3">
            <i class="fa-solid fa-headset text-brand-green"></i>
            الدعم الفني المباشر
        </h1>
        <p class="text-sm text-gray-400 mt-1">استعرض رسائل المستخدمين وأصحاب السيارات ورد عليهم مباشرة مع إشعار فوري داخل التطبيق.</p>
    </div>
    <a href="{{ route('admin.support') }}" class="px-4 py-2 rounded-xl bg-brand-card border border-brand-border text-sm font-bold text-gray-200 hover:border-brand-green transition flex items-center gap-2 w-fit">
        <i class="fa-solid fa-rotate-right"></i> تحديث المحادثات
    </a>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <!-- Conversations List -->
    <div class="lg:col-span-4 bg-brand-card border border-brand-border rounded-2xl overflow-hidden flex flex-col" style="min-height: 540px;">
        <div class="p-4 border-b border-brand-border font-bold text-white flex items-center justify-between">
            <span>المحادثات ({{ count($conversations) }})</span>
        </div>

        <div class="flex-1 overflow-y-auto divide-y divide-brand-border">
            @forelse($conversations as $conv)
                @php
                    $isActive = $activeUser && $activeUser->id === $conv['user']->id;
                @endphp
                <a href="{{ route('admin.support', ['user_id' => $conv['user']->id]) }}"
                   class="block p-4 transition {{ $isActive ? 'bg-brand-green/15 border-r-4 border-brand-green' : 'hover:bg-white/5' }}">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="font-bold text-white truncate">
                                {{ $conv['user']->name ?? 'مستخدم تومو' }}
                            </div>
                            <div class="text-xs text-gray-400 mt-0.5" dir="ltr" style="text-align: right;">
                                {{ $conv['user']->phone ?? '-' }}
                            </div>
                        </div>
                        @if($conv['unread_count'] > 0)
                            <span class="px-2 py-0.5 text-xs font-black rounded-full bg-brand-green text-black">
                                {{ $conv['unread_count'] }}
                            </span>
                        @endif
                    </div>
                    @if($conv['last_message'])
                        <div class="text-xs text-gray-300 mt-2 truncate">
                            <span class="text-brand-green font-bold">
                                {{ $conv['last_message']->sender_role === 'admin' ? 'أنت: ' : '' }}
                            </span>
                            {{ $conv['last_message']->message }}
                        </div>
                        <div class="text-[11px] text-gray-500 mt-1">
                            {{ $conv['last_message']->created_at->diffForHumans() }}
                        </div>
                    @endif
                </a>
            @empty
                <div class="p-8 text-center text-gray-400 text-sm">
                    <i class="fa-regular fa-comments text-3xl mb-3 text-gray-600 block"></i>
                    لا توجد رسائل دعم فني حتى الآن.
                </div>
            @endforelse
        </div>
    </div>

    <!-- Active Chat Thread -->
    <div class="lg:col-span-8 bg-brand-card border border-brand-border rounded-2xl overflow-hidden flex flex-col" style="min-height: 540px;">
        @if($activeUser)
            <div class="p-4 border-b border-brand-border flex items-center justify-between gap-4">
                <div>
                    <div class="font-bold text-white text-lg">{{ $activeUser->name ?? 'مستخدم تومو' }}</div>
                    <div class="text-xs text-gray-400 flex items-center gap-3 mt-0.5">
                        <span dir="ltr">{{ $activeUser->phone ?? '-' }}</span>
                        <span class="px-2 py-0.5 rounded-full bg-white/5 border border-brand-border text-brand-green font-bold">
                            {{ $activeUser->role === 'owner' ? 'صاحب سيارة' : 'مسافر' }}
                        </span>
                    </div>
                </div>
            </div>

            <div class="flex-1 p-5 overflow-y-auto space-y-4 bg-brand-dark/50" style="max-height: 420px;">
                @forelse($messages as $msg)
                    @if($msg->sender_role === 'admin')
                        <div class="flex justify-start">
                            <div class="max-w-[80%] bg-brand-green/20 border border-brand-green/40 text-white rounded-2xl rounded-tr-sm px-4 py-3">
                                <div class="text-[11px] font-bold text-brand-green mb-1">رد الدعم الفني (أنت)</div>
                                <div class="text-sm whitespace-pre-wrap leading-relaxed">{{ $msg->message }}</div>
                                <div class="text-[10px] text-gray-400 mt-1.5">{{ $msg->created_at->format('Y-m-d H:i') }}</div>
                            </div>
                        </div>
                    @else
                        <div class="flex justify-end">
                            <div class="max-w-[80%] bg-brand-card border border-brand-border text-white rounded-2xl rounded-tl-sm px-4 py-3">
                                <div class="text-[11px] font-bold text-gray-400 mb-1">{{ $activeUser->name ?? 'المستخدم' }}</div>
                                <div class="text-sm whitespace-pre-wrap leading-relaxed">{{ $msg->message }}</div>
                                <div class="text-[10px] text-gray-500 mt-1.5">{{ $msg->created_at->format('Y-m-d H:i') }}</div>
                            </div>
                        </div>
                    @endif
                @empty
                    <div class="text-center text-gray-500 text-sm py-12">لا توجد رسائل بعد في هذه المحادثة.</div>
                @endforelse
            </div>

            <form action="{{ route('admin.support.reply', $activeUser->id) }}" method="POST" class="p-4 border-t border-brand-border bg-brand-card">
                @csrf
                <div class="flex items-end gap-3">
                    <textarea name="message" rows="2" required
                              placeholder="اكتب رد الدعم الفني هنا... (سيصل للمستخدم داخل الدعم مع إشعار فوري)"
                              class="flex-1 bg-brand-dark border border-brand-border rounded-xl px-4 py-3 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-brand-green resize-none"></textarea>
                    <button type="submit"
                            class="px-5 py-3 rounded-xl bg-brand-green hover:bg-emerald-400 text-black font-black text-sm transition flex items-center gap-2 shrink-0">
                        <i class="fa-solid fa-paper-plane"></i>
                        إرسال الرد
                    </button>
                </div>
            </form>
        @else
            <div class="flex-1 flex flex-col items-center justify-center text-gray-500 p-8 text-center">
                <i class="fa-solid fa-headset text-4xl mb-3 text-gray-600"></i>
                <div class="font-bold text-gray-300">اختر محادثة من القائمة لعرضها والرد عليها</div>
            </div>
        @endif
    </div>
</div>
@endsection
