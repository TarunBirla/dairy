@extends('layouts.app')

@section('title', 'Notifications Inbox')
@section('header_title', 'Notifications Inbox')
@section('breadcrumb', 'Notifications')

@section('content')
<div class="space-y-5">

    <!-- Top Header Bar matching Reference + SmartDairyWala Navy Theme -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">Notifications Inbox</h1>
            <p class="text-xs text-slate-500 mt-0.5">
                Live activity inbox for all dairy additions, updates, deletions, billing and workflow alerts.
            </p>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            <a href="{{ request()->fullUrl() }}"
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold shadow-2xs transition">
                <i data-lucide="refresh-cw" class="w-3.5 h-3.5 text-slate-500"></i>
                <span>Refresh</span>
            </a>

            <form action="{{ route('notifications.mark-all-read') }}" method="POST" class="inline">
                @csrf
                <button type="submit"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#002e79] hover:bg-[#001f52] text-white text-xs font-bold shadow-sm transition cursor-pointer">
                    <i data-lucide="check" class="w-3.5 h-3.5"></i>
                    <span>Mark all read</span>
                </button>
            </form>
        </div>
    </div>

    <!-- 4 KPI Summary Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
        <!-- Total -->
        <a href="{{ route('notifications.index', ['view' => 'active', 'section' => $activeSection]) }}"
           class="bg-white p-4 rounded-2xl border transition shadow-2xs hover:shadow-sm {{ $viewFilter === 'active' || $viewFilter === 'all' ? 'border-[#002e79] ring-2 ring-[#002e79]/10' : 'border-slate-200 hover:border-slate-300' }}">
            <div class="flex items-center justify-between mb-2">
                <div class="w-8 h-8 rounded-xl bg-[#eef4ff] text-[#002e79] flex items-center justify-center">
                    <i data-lucide="bell" class="w-4 h-4"></i>
                </div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">TOTAL</span>
            </div>
            <p class="text-2xl font-black text-slate-900 leading-none">{{ number_format($totalCount) }}</p>
            <p class="text-[11px] text-slate-400 mt-1.5">all notifications</p>
        </a>

        <!-- Unread -->
        <a href="{{ route('notifications.index', ['view' => 'unread', 'section' => $activeSection]) }}"
           class="bg-white p-4 rounded-2xl border transition shadow-2xs hover:shadow-sm {{ $viewFilter === 'unread' ? 'border-amber-500 ring-2 ring-amber-500/15' : 'border-slate-200 hover:border-slate-300' }}">
            <div class="flex items-center justify-between mb-2">
                <div class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                    <i data-lucide="mail" class="w-4 h-4"></i>
                </div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">UNREAD</span>
            </div>
            <p class="text-2xl font-black text-slate-900 leading-none">{{ number_format($unreadCount) }}</p>
            <p class="text-[11px] text-slate-400 mt-1.5">needs attention</p>
        </a>

        <!-- Critical / Deletions -->
        <a href="{{ route('notifications.index', ['view' => 'critical', 'section' => $activeSection]) }}"
           class="bg-white p-4 rounded-2xl border transition shadow-2xs hover:shadow-sm {{ $viewFilter === 'critical' ? 'border-rose-500 ring-2 ring-rose-500/15' : 'border-slate-200 hover:border-slate-300' }}">
            <div class="flex items-center justify-between mb-2">
                <div class="w-8 h-8 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center">
                    <i data-lucide="alert-triangle" class="w-4 h-4"></i>
                </div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">CRITICAL UNREAD</span>
            </div>
            <p class="text-2xl font-black text-slate-900 leading-none">{{ number_format($criticalUnreadCount) }}</p>
            <p class="text-[11px] text-slate-400 mt-1.5">deletions & priority alerts</p>
        </a>

        <!-- Archived -->
        <a href="{{ route('notifications.index', ['view' => 'archived', 'section' => $activeSection]) }}"
           class="bg-white p-4 rounded-2xl border transition shadow-2xs hover:shadow-sm {{ $viewFilter === 'archived' ? 'border-slate-600 ring-2 ring-slate-400/20' : 'border-slate-200 hover:border-slate-300' }}">
            <div class="flex items-center justify-between mb-2">
                <div class="w-8 h-8 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center">
                    <i data-lucide="archive" class="w-4 h-4"></i>
                </div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">ARCHIVED</span>
            </div>
            <p class="text-2xl font-black text-slate-900 leading-none">{{ number_format($archivedCount) }}</p>
            <p class="text-[11px] text-slate-400 mt-1.5">saved notifications</p>
        </a>
    </div>

    <!-- Filter Notifications Bar -->
    <div x-data="{ showFilters: {{ ($search !== '' || $actionFilter !== '') ? 'true' : 'false' }} }"
         class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
        <div class="px-4 py-3 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 text-xs font-bold text-slate-800">
                <span class="w-7 h-7 rounded-lg bg-[#eef4ff] text-[#002e79] flex items-center justify-center">
                    <i data-lucide="filter" class="w-3.5 h-3.5"></i>
                </span>
                <span>Filter Notifications</span>
                @if($search !== '' || $actionFilter !== '' || $viewFilter !== 'active')
                    <span class="px-2 py-0.5 rounded-full text-[10px] bg-blue-50 text-[#002e79] border border-blue-200 font-bold">
                        Filtered
                    </span>
                @endif
            </div>

            <button type="button"
                    @click="showFilters = !showFilters"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-200 hover:bg-slate-50 text-xs font-semibold text-slate-600 transition cursor-pointer">
                <span>Filter options</span>
                <i data-lucide="chevron-down" class="w-3.5 h-3.5 transition-transform" :class="showFilters ? 'rotate-180' : ''"></i>
            </button>
        </div>

        <form method="GET" action="{{ route('notifications.index') }}"
              x-show="showFilters" x-cloak
              class="px-4 pb-4 pt-2 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-12 gap-3 items-end bg-slate-50/50">
            <input type="hidden" name="section" value="{{ $activeSection }}">
            <input type="hidden" name="view" value="{{ $viewFilter }}">

            <div class="sm:col-span-6">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Search Activity / खोजें</label>
                <input type="text"
                       name="search"
                       value="{{ $search }}"
                       placeholder="Search farmer, customer, invoice, NTF code or user..."
                       class="w-full px-3 py-2 text-xs bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#002e79]/20 focus:border-[#002e79]">
            </div>

            <div class="sm:col-span-3">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Action Type</label>
                <select name="action_type"
                        class="w-full px-3 py-2 text-xs bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#002e79]/20 focus:border-[#002e79]">
                    <option value="">All Actions (Add/Edit/Delete)</option>
                    <option value="created" {{ $actionFilter === 'created' ? 'selected' : '' }}>Added (Created)</option>
                    <option value="updated" {{ $actionFilter === 'updated' ? 'selected' : '' }}>Updated (Edited)</option>
                    <option value="deleted" {{ $actionFilter === 'deleted' ? 'selected' : '' }}>Deleted (Removed)</option>
                    <option value="info" {{ $actionFilter === 'info' ? 'selected' : '' }}>System / Info</option>
                </select>
            </div>

            <div class="sm:col-span-3 flex items-center gap-2">
                <button type="submit"
                        class="flex-1 py-2 px-3 rounded-xl bg-[#002e79] hover:bg-[#001f52] text-white text-xs font-bold transition cursor-pointer">
                    Apply
                </button>
                <a href="{{ route('notifications.index') }}"
                   class="py-2 px-3 rounded-xl border border-slate-200 bg-white hover:bg-slate-100 text-slate-600 text-xs font-bold transition">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Section Tabs Bar (Exact Screenshot Horizontal Pills) -->
    <div class="flex flex-wrap items-center gap-2">
        @foreach($sections as $key => $meta)
            @php
                $count = $sectionCounts[$key] ?? 0;
                $isActive = $activeSection === $key;
            @endphp
            <a href="{{ route('notifications.index', ['section' => $key, 'view' => $viewFilter, 'action_type' => $actionFilter, 'search' => $search]) }}"
               class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold transition border {{ $isActive ? 'bg-[#002e79] text-white border-[#002e79] shadow-sm' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50 hover:text-slate-900' }}">
                <span>{{ $meta['label'] }}</span>
                <span class="px-1.5 py-0.5 rounded-md text-[10px] font-extrabold {{ $isActive ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">
                    {{ $count }}
                </span>
            </a>
        @endforeach
    </div>

    <!-- Notifications List Feed -->
    <div class="space-y-3">
        @forelse($notifications as $item)
            @php
                $sectionKey = $item->module && isset($sections[$item->module]) ? $item->module : 'settings';
                $sectionMeta = $sections[$sectionKey];
                $isUnread = !$item->is_read;
                $isDeleted = $item->action_type === 'deleted' || $item->is_critical;

                $borderClass = $isDeleted
                    ? 'border-l-4 border-l-rose-500 border-slate-200'
                    : ($isUnread ? 'border-l-4 border-l-[#002e79] border-slate-200' : 'border-slate-200 opacity-85');

                $actionBadge = match($item->action_type) {
                    'created' => ['label' => 'Added', 'cls' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
                    'updated' => ['label' => 'Updated', 'cls' => 'bg-blue-50 text-[#002e79] border-blue-200'],
                    'deleted' => ['label' => 'Deleted', 'cls' => 'bg-rose-50 text-rose-700 border-rose-200'],
                    default => ['label' => ucfirst($item->action_type ?? 'Info'), 'cls' => 'bg-slate-100 text-slate-700 border-slate-200'],
                };
            @endphp

            <div class="bg-white rounded-2xl border {{ $borderClass }} p-4 shadow-2xs hover:shadow-sm transition flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <!-- Left Content -->
                <div class="flex items-start gap-3.5 min-w-0 flex-1">
                    <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 {{ $isDeleted ? 'bg-rose-50 text-rose-600' : ($isUnread ? 'bg-[#eef4ff] text-[#002e79]' : 'bg-slate-100 text-slate-500') }}">
                        <i data-lucide="{{ $sectionMeta['icon'] }}" class="w-4 h-4"></i>
                    </div>

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-xs sm:text-sm font-bold text-slate-900">{{ $item->title }}</h3>
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200">
                                {{ $sectionMeta['label'] }}
                            </span>
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold border {{ $actionBadge['cls'] }}">
                                {{ $actionBadge['label'] }}
                            </span>
                        </div>

                        <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                            {{ $item->message }}
                        </p>

                        <div class="flex flex-wrap items-center gap-2 mt-2 text-[11px] text-slate-400 font-medium">
                            <span class="font-mono text-slate-500">{{ $item->ref_code ?: ('NTF-' . str_pad($item->id, 5, '0', STR_PAD_LEFT)) }}</span>
                            <span>•</span>
                            <span title="{{ $item->created_at }}">{{ $item->created_at ? $item->created_at->diffForHumans() : 'Just now' }}</span>
                            @if($item->actor_name)
                                <span>•</span>
                                <span>By <strong class="text-slate-600">{{ $item->actor_name }}</strong></span>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Right Controls -->
                <div class="flex flex-wrap items-center gap-2 shrink-0 sm:pl-4">
                    @if($isUnread)
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-blue-50 text-[#002e79] border border-blue-200">
                            Unread
                        </span>
                        <form action="{{ route('notifications.read', $item->id) }}" method="POST" class="inline">
                            @csrf
                            <button type="submit"
                                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-emerald-50 hover:border-emerald-200 hover:text-emerald-800 text-slate-700 text-xs font-bold transition cursor-pointer">
                                <i data-lucide="check" class="w-3.5 h-3.5 text-emerald-600"></i>
                                <span>Mark read</span>
                            </button>
                        </form>
                    @else
                        <form action="{{ route('notifications.unread', $item->id) }}" method="POST" class="inline">
                            @csrf
                            <button type="submit"
                                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-500 text-xs font-semibold transition cursor-pointer">
                                <i data-lucide="mail" class="w-3.5 h-3.5"></i>
                                <span>Mark unread</span>
                            </button>
                        </form>
                    @endif

                    @if(!$item->is_archived)
                        <form action="{{ route('notifications.archive', $item->id) }}" method="POST" class="inline">
                            @csrf
                            <button type="submit"
                                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold transition cursor-pointer">
                                <i data-lucide="archive" class="w-3.5 h-3.5 text-slate-500"></i>
                                <span>Archive</span>
                            </button>
                        </form>
                    @else
                        <form action="{{ route('notifications.unarchive', $item->id) }}" method="POST" class="inline">
                            @csrf
                            <button type="submit"
                                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-blue-50 text-[#002e79] text-xs font-bold transition cursor-pointer">
                                <i data-lucide="archive-restore" class="w-3.5 h-3.5"></i>
                                <span>Restore</span>
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <div class="bg-white rounded-2xl border border-slate-200 p-12 text-center">
                <div class="w-12 h-12 rounded-2xl bg-[#eef4ff] text-[#002e79] flex items-center justify-center mx-auto mb-3">
                    <i data-lucide="bell-off" class="w-6 h-6"></i>
                </div>
                <h3 class="text-sm font-bold text-slate-900">No Notifications Found</h3>
                <p class="text-xs text-slate-500 mt-1">
                    Any add, update, or delete activity in your dairy will appear here automatically.
                </p>
            </div>
        @endforelse
    </div>

    <!-- Pagination -->
    @if($notifications->total() > 0)
        <div class="pt-2">
            {{ $notifications->links() }}
        </div>
    @endif

</div>
@endsection
