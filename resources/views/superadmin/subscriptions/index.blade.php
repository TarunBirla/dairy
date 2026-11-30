@extends('layouts.app')

@section('title', 'Subscription Management | Super Admin')
@section('header_title', 'Subscriptions & Modules / सदस्यता प्रबंधन')
@section('breadcrumb', 'Super Admin / Subscriptions')

@section('content')
<div class="space-y-6" x-data="{
    assignModalOpen: false,
    priceModalOpen: false,
    selectedDairy: {
        id: null,
        name: '',
        code: ''
    },
    activeSub: null,
    actionType: 'upgrade', // 'upgrade', 'renew', 'fresh'
    existingModules: [],
    daysRemaining: 0,
    remainingMonths: 1,
    newModulesCount: 0,
    newModulesMonthlySum: 0,
    renewDurationMonths: 12,
    planData: {
        dairy_id: null,
        action_type: 'upgrade',
        plan_name: 'Custom Plan',
        modules: ['procurement', 'pos_billing'],
        start_date: '{{ date('Y-m-d') }}',
        end_date: '{{ date('Y-m-d', strtotime('+1 year')) }}',
        price_per_month: 0,
        total_amount: 0,
        payment_status: 'paid',
        payment_method: 'cash',
        notes: ''
    },
    selectedModule: {
        id: null,
        name: '',
        monthly_price: 0,
        status: 'active'
    },
    modulesCatalog: {{ json_encode($modules) }},

    openAssign(dairy, existingSub = null) {
        this.selectedDairy = dairy;
        this.activeSub = existingSub;
        this.planData.dairy_id = dairy.id;

        if (existingSub && existingSub.status === 'active') {
            let mods = existingSub.modules;
            if (typeof mods === 'string') {
                try { mods = JSON.parse(mods); } catch (e) { mods = []; }
            }
            this.existingModules = Array.isArray(mods) ? mods : [];
            this.actionType = 'upgrade';
            this.planData.action_type = 'upgrade';
            this.planData.plan_name = existingSub.plan_name || 'Standard Dairy Plan';
            this.planData.start_date = existingSub.start_date || '{{ date('Y-m-d') }}';
            this.planData.end_date = existingSub.end_date || '{{ date('Y-m-d', strtotime('+1 year')) }}';
            this.planData.modules = [...this.existingModules];
            this.planData.payment_status = 'paid';
            this.planData.payment_method = 'cash';
            this.planData.notes = '';

            // Calculate remaining days & months on active plan
            const today = new Date();
            const end = new Date(this.planData.end_date);
            const diffTime = end - today;
            const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
            this.daysRemaining = Math.max(0, diffDays);
            this.remainingMonths = Math.max(1, Math.round(this.daysRemaining / 30.4));

            this.recalculateUpgrade();
        } else {
            this.existingModules = [];
            this.actionType = 'fresh';
            this.planData.action_type = 'fresh';
            this.planData.plan_name = 'Enterprise Dairy Plan';
            this.planData.modules = ['procurement', 'pos_billing', 'products'];
            this.planData.start_date = '{{ date('Y-m-d') }}';
            this.planData.end_date = '{{ date('Y-m-d', strtotime('+1 year')) }}';
            this.planData.payment_status = 'paid';
            this.planData.payment_method = 'cash';
            this.planData.notes = '';
            this.recalculateFresh();
        }
        this.assignModalOpen = true;
    },

    setActionType(type) {
        this.actionType = type;
        this.planData.action_type = type;
        if (type === 'upgrade') {
            this.recalculateUpgrade();
        } else if (type === 'renew') {
            this.setRenewDuration(this.renewDurationMonths);
        } else {
            this.recalculateFresh();
        }
    },

    toggleModule(code) {
        if (this.actionType === 'upgrade' && this.existingModules.includes(code)) {
            // Already paid & active module, do not uncheck during upgrade
            return;
        }

        if (this.planData.modules.includes(code)) {
            this.planData.modules = this.planData.modules.filter(m => m !== code);
        } else {
            this.planData.modules.push(code);
        }

        if (this.actionType === 'upgrade') {
            this.recalculateUpgrade();
        } else {
            this.recalculateFresh();
        }
    },

    recalculateUpgrade() {
        let newMonthlySum = 0;
        let newCount = 0;
        this.modulesCatalog.forEach(m => {
            if (this.planData.modules.includes(m.code) && !this.existingModules.includes(m.code)) {
                newMonthlySum += parseFloat(m.monthly_price || 0);
                newCount++;
            }
        });
        this.newModulesCount = newCount;
        this.newModulesMonthlySum = newMonthlySum;
        this.planData.price_per_month = newMonthlySum;
        // Charge ONLY for the newly added modules for the remaining duration of the active subscription
        this.planData.total_amount = Math.round(newMonthlySum * this.remainingMonths);
    },

    setRenewDuration(months) {
        this.renewDurationMonths = months;
        let baseDate = new Date();
        if (this.activeSub && this.activeSub.end_date) {
            const curEnd = new Date(this.activeSub.end_date);
            if (curEnd > baseDate) {
                baseDate = curEnd;
            }
        }
        const newEnd = new Date(baseDate);
        newEnd.setMonth(newEnd.getMonth() + parseInt(months));
        this.planData.end_date = newEnd.toISOString().split('T')[0];

        let sum = 0;
        this.modulesCatalog.forEach(m => {
            if (this.planData.modules.includes(m.code)) {
                sum += parseFloat(m.monthly_price || 0);
            }
        });
        this.planData.price_per_month = sum;
        this.planData.total_amount = Math.round(sum * months);
    },

    recalculateFresh() {
        let sum = 0;
        this.modulesCatalog.forEach(m => {
            if (this.planData.modules.includes(m.code)) {
                sum += parseFloat(m.monthly_price || 0);
            }
        });
        this.planData.price_per_month = sum;

        const start = new Date(this.planData.start_date);
        const end = new Date(this.planData.end_date);
        const months = Math.max(1, Math.round((end - start) / (1000 * 60 * 60 * 24 * 30.4)));
        this.planData.total_amount = Math.round(sum * months);
    },

    openEditPrice(module) {
        this.selectedModule = {
            id: module.id,
            name: module.name,
            monthly_price: module.monthly_price,
            status: module.status
        };
        this.priceModalOpen = true;
    }
}">

    <!-- Alerts -->
    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl flex items-center justify-between text-xs shadow-xs">
            <div class="flex items-center gap-2">
                <i data-lucide="check-circle" class="w-4 h-4 text-emerald-600"></i>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" @click="$el.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>
    @endif

    @if(session('error'))
        <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-xl flex items-center justify-between text-xs shadow-xs">
            <div class="flex items-center gap-2">
                <i data-lucide="alert-circle" class="w-4 h-4 text-rose-600"></i>
                <span>{{ session('error') }}</span>
            </div>
            <button type="button" @click="$el.parentElement.remove()" class="text-rose-500 hover:text-rose-700">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>
    @endif

    <!-- Header Card -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white p-5 rounded-2xl border border-slate-200 shadow-2xs">
        <div>
            <div class="flex items-center gap-2">
                <span class="px-2.5 py-0.5 rounded-md text-xs font-bold uppercase bg-purple-100 text-purple-700 border border-purple-200">
                    SaaS Modular Billing
                </span>
                <span class="text-xs text-slate-500">Super Admin Multi-Tenant Controls</span>
            </div>
            <h1 class="text-xl font-bold text-slate-900 mt-1">Subscriptions & Feature Modules / सदस्यता एवं मॉड्यूल</h1>
            <p class="text-xs text-slate-500">Define per-module pricing and assign modular subscriptions to dairies. Each dairy will only see their subscribed modules in their sidebar.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('superadmin.payments.index') }}" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 border border-slate-200 transition">
                <i data-lucide="receipt" class="w-3.5 h-3.5 text-slate-600"></i>
                <span>Payment Records</span>
            </a>
            <a href="{{ route('superadmin.dairies.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold text-white bg-purple-600 hover:bg-purple-700 transition shadow-xs">
                <i data-lucide="building-2" class="w-3.5 h-3.5"></i>
                <span>All Dairies</span>
            </a>
        </div>
    </div>

    <!-- Summary Stats Cards -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-medium text-slate-500">Total Dairies</p>
                <div class="w-8 h-8 rounded-lg bg-purple-50 text-purple-600 flex items-center justify-center">
                    <i data-lucide="building-2" class="w-4 h-4"></i>
                </div>
            </div>
            <p class="text-2xl font-bold text-slate-900 mt-2">{{ number_format($totalDairies) }}</p>
            <p class="text-[11px] text-slate-400 mt-0.5">Registered tenants</p>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-medium text-slate-500">Active Subscriptions</p>
                <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <i data-lucide="badge-check" class="w-4 h-4"></i>
                </div>
            </div>
            <p class="text-2xl font-bold text-emerald-700 mt-2">{{ number_format($activeSubsCount) }}</p>
            <p class="text-[11px] text-slate-400 mt-0.5">Dairies running active plans</p>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-medium text-slate-500">Expiring Soon</p>
                <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center">
                    <i data-lucide="clock" class="w-4 h-4"></i>
                </div>
            </div>
            <p class="text-2xl font-bold text-amber-600 mt-2">{{ number_format($expiringSoonCount) }}</p>
            <p class="text-[11px] text-slate-400 mt-0.5">Within next 15 days</p>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-medium text-slate-500">Total Subscription Revenue</p>
                <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
                    <i data-lucide="indian-rupee" class="w-4 h-4"></i>
                </div>
            </div>
            <p class="text-2xl font-bold text-slate-900 mt-2">₹{{ number_format($totalRevenue, 2) }}</p>
            <p class="text-[11px] text-slate-400 mt-0.5">Lifetime platform earnings</p>
        </div>
    </div>

    <!-- Section 1: Standard Modules Catalog (Rate List) -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-2xs space-y-4">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                    <i data-lucide="layers" class="w-4 h-4 text-purple-600"></i>
                    <span>Available Feature Modules & Monthly Rates (मॉड्यूल दर सूची)</span>
                </h2>
                <p class="text-[11px] text-slate-500 mt-0.5">Each module can be assigned independently to any dairy.</p>
            </div>
            <span class="text-xs font-bold text-purple-700 bg-purple-50 px-2.5 py-1 rounded-lg border border-purple-200">
                9 Standard Modules
            </span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
            @foreach($modules as $m)
                <div class="p-3.5 rounded-xl border border-slate-200 bg-slate-50/50 hover:bg-white hover:border-purple-300 hover:shadow-xs transition flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <div class="flex items-center gap-2">
                                <div class="w-7 h-7 rounded-lg bg-purple-100 text-purple-700 flex items-center justify-center text-xs font-bold">
                                    <i data-lucide="{{ $m->icon ?: 'box' }}" class="w-3.5 h-3.5"></i>
                                </div>
                                <div>
                                    <h3 class="font-bold text-slate-900 text-xs">{{ $m->name }}</h3>
                                    <p class="text-[10px] text-slate-500">{{ $m->name_hi }}</p>
                                </div>
                            </div>
                            <span class="font-extrabold text-xs text-purple-700 bg-purple-50 px-2 py-0.5 rounded border border-purple-200">
                                ₹{{ number_format($m->monthly_price, 0) }}/mo
                            </span>
                        </div>
                        <p class="text-[11px] text-slate-500 line-clamp-2 leading-relaxed">{{ $m->description }}</p>
                    </div>

                    <div class="mt-3 pt-2 border-t border-slate-200/80 flex items-center justify-between text-[11px]">
                        <span class="text-slate-400 font-mono text-[10px]">code: {{ $m->code }}</span>
                        <button type="button" @click="openEditPrice({{ json_encode($m) }})" class="text-purple-600 hover:text-purple-800 font-bold flex items-center gap-1">
                            <i data-lucide="edit-2" class="w-3 h-3"></i>
                            <span>Edit Rate</span>
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Section 2: Dairies & Their Subscription Status Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
        <div class="p-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h2 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                    <i data-lucide="building-2" class="w-4 h-4 text-emerald-600"></i>
                    <span>Dairy Subscription Status / डेयरियों की सदस्यता स्थिति</span>
                </h2>
                <p class="text-[11px] text-slate-500">Manage plan assignments and active modules for each dairy.</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-500 font-semibold uppercase tracking-wider text-[10px]">
                        <th class="py-3.5 px-4"># ID & Dairy</th>
                        <th class="py-3.5 px-4">Active Plan</th>
                        <th class="py-3.5 px-4">Subscribed Modules (सक्रिय मॉड्यूल)</th>
                        <th class="py-3.5 px-4">Validity / समाप्ति तिथि</th>
                        <th class="py-3.5 px-4 text-center">Status</th>
                        <th class="py-3.5 px-4 text-right">Actions / असाइन करें</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($dairies as $dairy)
                        @php
                            $sub = $dairy->subscriptions->where('status', 'active')->first() ?? $dairy->subscriptions->first();
                            $activeModulesCount = $sub && is_array($sub->modules) ? count($sub->modules) : 0;
                            $isPrimary = $dairy->id == 1;
                            $isExpired = $sub && $sub->end_date && \Carbon\Carbon::parse($sub->end_date)->isPast() && !$isPrimary;
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition">
                            <!-- Dairy ID & Name -->
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <div class="font-bold text-slate-900 text-sm flex items-center gap-2">
                                    <span>{{ $dairy->name }}</span>
                                    @if($isPrimary)
                                        <span class="text-[9px] font-bold text-emerald-700 bg-emerald-50 px-1.5 py-0.2 rounded border border-emerald-200">
                                            Primary Dairy
                                        </span>
                                    @endif
                                </div>
                                <div class="text-[11px] text-slate-500 flex items-center gap-2 mt-0.5">
                                    <span class="font-mono text-slate-700">{{ $dairy->code }}</span>
                                    @if($dairy->city) • <span>{{ $dairy->city }}</span> @endif
                                    @if($dairy->phone) • <span>{{ $dairy->phone }}</span> @endif
                                </div>
                            </td>

                            <!-- Plan Name -->
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                @if($sub)
                                    <div class="font-bold text-slate-800">{{ $sub->plan_name }}</div>
                                    <div class="text-[11px] text-slate-500 mt-0.5">₹{{ number_format($sub->price_per_month, 0) }}/mo</div>
                                @elseif($isPrimary)
                                    <div class="font-bold text-emerald-700">Full Enterprise Lifetime</div>
                                    <div class="text-[11px] text-slate-400">All Modules Unlocked</div>
                                @else
                                    <span class="text-slate-400 italic">No Subscription Yet</span>
                                @endif
                            </td>

                            <!-- Subscribed Modules Badges -->
                            <td class="py-3.5 px-4">
                                @if($isPrimary)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                        <i data-lucide="check-circle-2" class="w-3 h-3 text-emerald-600"></i>
                                        <span>All 9 Modules Unlocked (Full Access)</span>
                                    </span>
                                @elseif($sub && is_array($sub->modules) && count($sub->modules) > 0)
                                    <div class="flex flex-wrap gap-1 max-w-sm">
                                        @foreach($sub->modules as $code)
                                            @php
                                                $modObj = $modules->where('code', $code)->first();
                                            @endphp
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold bg-purple-50 text-purple-700 border border-purple-200" title="{{ $modObj ? $modObj->name : $code }}">
                                                <i data-lucide="{{ $modObj ? ($modObj->icon ?: 'check') : 'check' }}" class="w-2.5 h-2.5"></i>
                                                <span>{{ $modObj ? $modObj->name : $code }}</span>
                                            </span>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="text-rose-500 font-semibold text-[11px]">No active modules assigned</span>
                                @endif
                            </td>

                            <!-- Validity & End Date -->
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                @if($isPrimary)
                                    <span class="font-semibold text-emerald-700">Lifetime Active</span>
                                    <span class="text-[10px] text-slate-400 block">Unlimited access</span>
                                @elseif($sub && $sub->end_date)
                                    <div class="font-bold text-slate-900">{{ \Carbon\Carbon::parse($sub->end_date)->format('d M, Y') }}</div>
                                    @php
                                        $daysLeft = \Carbon\Carbon::today()->diffInDays(\Carbon\Carbon::parse($sub->end_date), false);
                                    @endphp
                                    @if($daysLeft > 0)
                                        <span class="text-[10px] text-emerald-600 font-bold block">{{ $daysLeft }} days remaining</span>
                                    @else
                                        <span class="text-[10px] text-rose-600 font-bold block">Expired {{ abs($daysLeft) }} days ago</span>
                                    @endif
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>

                            <!-- Status Badge -->
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                @if($isPrimary || ($sub && $sub->status === 'active' && !$isExpired))
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1.5"></span>
                                        Active
                                    </span>
                                @elseif($isExpired)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                        Expired
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200">
                                        Pending
                                    </span>
                                @endif
                            </td>

                            <!-- Actions -->
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <button type="button" 
                                        @click="openAssign({{ json_encode($dairy) }}, {{ json_encode($sub) }})" 
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold text-white bg-purple-600 hover:bg-purple-700 transition shadow-2xs">
                                    <i data-lucide="clipboard-pen" class="w-3.5 h-3.5"></i>
                                    <span>Assign Modules / रिन्यू करें</span>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-10 text-slate-400">No dairies registered yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- ASSIGN, UPGRADE & RENEW SUBSCRIPTION MODAL -->
    <!-- ========================================== -->
    <div x-show="assignModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:p-0">
            <div x-show="assignModalOpen" 
                 x-transition:enter="ease-out duration-300" 
                 x-transition:enter-start="opacity-0" 
                 x-transition:enter-end="opacity-100" 
                 class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs transition-opacity" 
                 @click="assignModalOpen = false"></div>

            <div x-show="assignModalOpen" 
                 x-transition:enter="ease-out duration-300" 
                 x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" 
                 x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100" 
                 class="relative bg-white rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:max-w-2xl sm:w-full border border-slate-200">
                
                <form method="POST" :action="'{{ url('superadmin/subscriptions/assign') }}/' + planData.dairy_id">
                    @csrf
                    <input type="hidden" name="action_type" :value="actionType">

                    <!-- Modal Header -->
                    <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50">
                        <div class="flex items-center gap-2">
                            <div class="w-8 h-8 rounded-lg bg-purple-100 text-purple-700 flex items-center justify-center">
                                <i data-lucide="sparkles" class="w-4 h-4"></i>
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-900">
                                    Subscription Manager: <span class="text-purple-700" x-text="selectedDairy.name"></span>
                                </h3>
                                <p class="text-[11px] text-slate-500">Upgrade features, add new modules without double paying, or renew validity.</p>
                            </div>
                        </div>
                        <button type="button" @click="assignModalOpen = false" class="text-slate-400 hover:text-slate-600 p-1">
                            <i data-lucide="x" class="w-5 h-5"></i>
                        </button>
                    </div>

                    <!-- Mode Selector (When Dairy has existing active subscription) -->
                    <template x-if="activeSub">
                        <div class="px-6 pt-4 pb-0 bg-slate-50/60 border-b border-slate-200 flex items-center gap-2">
                            <button type="button" 
                                    @click="setActionType('upgrade')"
                                    :class="actionType === 'upgrade' ? 'bg-white text-purple-700 font-bold border-b-2 border-purple-600 shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                                    class="px-4 py-2 text-xs rounded-t-xl transition flex items-center gap-1.5 cursor-pointer">
                                <i data-lucide="plus-circle" class="w-3.5 h-3.5 text-purple-600"></i>
                                <span>Add Modules / अपग्रेड (नए मॉड्यूल जोड़ें)</span>
                            </button>
                            <button type="button" 
                                    @click="setActionType('renew')"
                                    :class="actionType === 'renew' ? 'bg-white text-purple-700 font-bold border-b-2 border-purple-600 shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                                    class="px-4 py-2 text-xs rounded-t-xl transition flex items-center gap-1.5 cursor-pointer">
                                <i data-lucide="refresh-cw" class="w-3.5 h-3.5 text-emerald-600"></i>
                                <span>Renew Plan (वैधता बढ़ाएं)</span>
                            </button>
                            <button type="button" 
                                    @click="setActionType('fresh')"
                                    :class="actionType === 'fresh' ? 'bg-white text-purple-700 font-bold border-b-2 border-purple-600 shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                                    class="px-4 py-2 text-xs rounded-t-xl transition flex items-center gap-1.5 cursor-pointer">
                                <i data-lucide="layers" class="w-3.5 h-3.5 text-slate-500"></i>
                                <span>New / Change Plan</span>
                            </button>
                        </div>
                    </template>

                    <!-- Modal Body -->
                    <div class="p-6 space-y-4 max-h-[75vh] overflow-y-auto text-xs">

                        <!-- UPGRADE MODE HELPER BANNER -->
                        <template x-if="actionType === 'upgrade' && activeSub">
                            <div class="bg-gradient-to-r from-purple-50 to-indigo-50 border border-purple-200 p-3.5 rounded-xl space-y-1.5">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-bold text-purple-900 flex items-center gap-1.5">
                                        <i data-lucide="check-circle" class="w-4 h-4 text-emerald-600"></i>
                                        <span>Current Plan: <span x-text="activeSub.plan_name"></span></span>
                                    </span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-200 text-purple-800" x-text="remainingMonths + ' months remaining'"></span>
                                </div>
                                <p class="text-[11px] text-purple-700 leading-relaxed">
                                    डेयरी के पास वर्तमान में <strong x-text="existingModules.length + ' मॉड्यूल'"></strong> पहले से सक्रिय हैं। नीचे दिए गए अनसब्सक्राइब्ड मॉड्यूल्स में से नए मॉड्यूल चुनें। <strong>केवल नए जोड़े गए मॉड्यूल्स का शेष <span x-text="remainingMonths"></span> माह के लिए शुल्क लगेगा</strong> (पुराने सक्रिय मॉड्यूल्स का दोबारा शुल्क नहीं कटेगा)।
                                </p>
                            </div>
                        </template>

                        <!-- RENEW MODE HELPER BANNER -->
                        <template x-if="actionType === 'renew' && activeSub">
                            <div class="bg-emerald-50 border border-emerald-200 p-3.5 rounded-xl space-y-2">
                                <div class="flex items-center justify-between">
                                    <span class="font-bold text-emerald-900">Renew Plan: <span x-text="activeSub.plan_name"></span></span>
                                    <span class="text-[11px] text-emerald-700">Expires: <strong x-text="planData.end_date"></strong></span>
                                </div>
                                <div>
                                    <label class="block font-semibold text-emerald-900 mb-1.5">Extend Duration / रिन्यू करने की अवधि चुनें:</label>
                                    <div class="flex flex-wrap gap-2">
                                        <button type="button" @click="setRenewDuration(1)" :class="renewDurationMonths === 1 ? 'bg-emerald-700 text-white' : 'bg-white text-emerald-800 border border-emerald-200'" class="px-3 py-1.5 rounded-lg font-bold text-xs cursor-pointer shadow-2xs">+1 Month</button>
                                        <button type="button" @click="setRenewDuration(3)" :class="renewDurationMonths === 3 ? 'bg-emerald-700 text-white' : 'bg-white text-emerald-800 border border-emerald-200'" class="px-3 py-1.5 rounded-lg font-bold text-xs cursor-pointer shadow-2xs">+3 Months</button>
                                        <button type="button" @click="setRenewDuration(6)" :class="renewDurationMonths === 6 ? 'bg-emerald-700 text-white' : 'bg-white text-emerald-800 border border-emerald-200'" class="px-3 py-1.5 rounded-lg font-bold text-xs cursor-pointer shadow-2xs">+6 Months</button>
                                        <button type="button" @click="setRenewDuration(12)" :class="renewDurationMonths === 12 ? 'bg-emerald-700 text-white' : 'bg-white text-emerald-800 border border-emerald-200'" class="px-3 py-1.5 rounded-lg font-bold text-xs cursor-pointer shadow-2xs">+1 Year (12 Months)</button>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <!-- Plan Name -->
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Plan Name / प्लान का नाम <span class="text-rose-500">*</span></label>
                            <input type="text" name="plan_name" x-model="planData.plan_name" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-purple-500 font-medium">
                        </div>

                        <!-- Modules Checkbox Selection Grid -->
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <label class="block font-bold text-slate-900">
                                    <span x-show="actionType === 'upgrade'">Select Additional Modules / नए मॉड्यूल चुनें</span>
                                    <span x-show="actionType !== 'upgrade'">Active Modules / सक्रिय मॉड्यूल चुनें</span>
                                    <span class="text-rose-500">*</span>
                                </label>
                                <span class="text-[11px] text-purple-700 font-bold" x-text="planData.modules.length + ' modules in plan'"></span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                <template x-for="m in modulesCatalog" :key="m.code">
                                    <div @click="toggleModule(m.code)" 
                                         :class="{
                                             'bg-emerald-50/90 border-emerald-300 text-emerald-900': actionType === 'upgrade' && existingModules.includes(m.code),
                                             'bg-purple-50/80 border-purple-400 text-purple-900 ring-1 ring-purple-400': planData.modules.includes(m.code) && !(actionType === 'upgrade' && existingModules.includes(m.code)),
                                             'bg-slate-50 border-slate-200 text-slate-700 hover:bg-white': !planData.modules.includes(m.code)
                                         }"
                                         class="p-2.5 rounded-xl border flex items-center justify-between cursor-pointer transition select-none">
                                        
                                        <div class="flex items-center gap-2">
                                            <input type="checkbox" 
                                                   name="modules[]" 
                                                   :value="m.code" 
                                                   :checked="planData.modules.includes(m.code)"
                                                   class="rounded text-purple-600 focus:ring-purple-500 border-slate-300">
                                            <div>
                                                <div class="flex items-center gap-1.5">
                                                    <p class="font-bold text-xs" x-text="m.name"></p>
                                                    <template x-if="actionType === 'upgrade' && existingModules.includes(m.code)">
                                                        <span class="text-[9px] px-1.5 py-0.2 rounded font-bold bg-emerald-100 text-emerald-800">
                                                            Active (Paid)
                                                        </span>
                                                    </template>
                                                    <template x-if="actionType === 'upgrade' && !existingModules.includes(m.code) && planData.modules.includes(m.code)">
                                                        <span class="text-[9px] px-1.5 py-0.2 rounded font-bold bg-purple-100 text-purple-800">
                                                            + New Add-on
                                                        </span>
                                                    </template>
                                                </div>
                                                <span class="text-[10px] text-slate-500" x-text="m.name_hi"></span>
                                            </div>
                                        </div>

                                        <div class="text-right">
                                            <span class="text-[11px] font-bold text-purple-700 whitespace-nowrap" x-text="'₹' + parseFloat(m.monthly_price).toFixed(0) + '/mo'"></span>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <!-- Real-time Cost Calculation Box for UPGRADE -->
                        <template x-if="actionType === 'upgrade' && activeSub">
                            <div class="p-3.5 bg-slate-100/80 rounded-xl border border-slate-200 space-y-1.5">
                                <div class="font-bold text-slate-900 text-xs flex items-center justify-between">
                                    <span>Upgrade Pricing Breakdown:</span>
                                    <span class="text-emerald-700 font-extrabold" x-text="'₹' + planData.total_amount"></span>
                                </div>
                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-[11px] text-slate-600 pt-1">
                                    <div class="bg-white p-2 rounded-lg border border-slate-200">
                                        <p class="text-[10px] text-slate-400">Already Active</p>
                                        <p class="font-bold text-emerald-700" x-text="existingModules.length + ' modules (Free)'"></p>
                                    </div>
                                    <div class="bg-white p-2 rounded-lg border border-slate-200">
                                        <p class="text-[10px] text-slate-400">Newly Added</p>
                                        <p class="font-bold text-purple-700" x-text="newModulesCount + ' modules'"></p>
                                    </div>
                                    <div class="bg-white p-2 rounded-lg border border-slate-200">
                                        <p class="text-[10px] text-slate-400">Add-on Rate</p>
                                        <p class="font-bold text-slate-800" x-text="'₹' + newModulesMonthlySum + '/mo'"></p>
                                    </div>
                                    <div class="bg-white p-2 rounded-lg border border-slate-200">
                                        <p class="text-[10px] text-slate-400">Remaining Months</p>
                                        <p class="font-bold text-slate-800" x-text="remainingMonths + ' months'"></p>
                                    </div>
                                </div>
                                <p class="text-[10px] text-slate-500 italic pt-0.5">
                                    * केवल नए जोड़े गए <strong x-text="newModulesCount"></strong> मॉड्यूल्स का शुल्क (<span x-text="'₹' + newModulesMonthlySum"></span> × <span x-text="remainingMonths"></span> माह) जोड़ा गया है।
                                </p>
                            </div>
                        </template>

                        <!-- Dates Row -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1">
                            <!-- Start Date -->
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Start Date / प्रारंभ तिथि <span class="text-rose-500">*</span></label>
                                <input type="date" name="start_date" x-model="planData.start_date" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-purple-500">
                            </div>

                            <!-- End Date -->
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">End Date / समाप्ति तिथि <span class="text-rose-500">*</span></label>
                                <input type="date" name="end_date" x-model="planData.end_date" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-purple-500">
                            </div>
                        </div>

                        <!-- Price & Payment Row -->
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <!-- Monthly Price -->
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Monthly Rate (₹/माह)</label>
                                <input type="number" step="0.01" name="price_per_month" x-model="planData.price_per_month" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-purple-500 font-bold">
                            </div>

                            <!-- Total Amount -->
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">
                                    <span x-show="actionType === 'upgrade'">Add-on Fee / केवल नए मॉड्यूल का शुल्क (₹)</span>
                                    <span x-show="actionType === 'renew'">Renewal Fee / रिन्यू शुल्क (₹)</span>
                                    <span x-show="actionType === 'fresh'">Total Fee / कुल शुल्क (₹)</span>
                                </label>
                                <input type="number" step="0.01" name="total_amount" x-model="planData.total_amount" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-purple-500 font-bold text-purple-700">
                            </div>

                            <!-- Payment Status -->
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Payment Status <span class="text-rose-500">*</span></label>
                                <select name="payment_status" x-model="planData.payment_status" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-purple-500">
                                    <option value="paid">Paid (पूर्ण भुगतान)</option>
                                    <option value="pending">Pending (लंबित)</option>
                                    <option value="partial">Partial</option>
                                </select>
                            </div>
                        </div>

                        <!-- Payment Method (shown if paid) -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Payment Mode / भुगतान माध्यम</label>
                                <select name="payment_method" x-model="planData.payment_method" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-purple-500">
                                    <option value="cash">Cash (नकद)</option>
                                    <option value="upi">UPI / QR Code</option>
                                    <option value="bank_transfer">Bank Transfer / IMPS</option>
                                    <option value="cheque">Cheque</option>
                                    <option value="online">Online Payment</option>
                                </select>
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Transaction Ref / UTR / Cheque #</label>
                                <input type="text" name="transaction_id" placeholder="Optional ref number..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-purple-500">
                            </div>
                        </div>

                        <!-- Notes -->
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Notes / विवरण</label>
                            <textarea name="notes" x-model="planData.notes" rows="2" placeholder="e.g. Added POS and Delivery modules for remaining 6 months..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-purple-500"></textarea>
                        </div>
                    </div>

                    <!-- Modal Footer -->
                    <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-between">
                        <div class="text-[11px] text-slate-500 font-medium">
                            <span x-show="actionType === 'upgrade'">Action: <strong>Add Modules (Upgrade)</strong></span>
                            <span x-show="actionType === 'renew'">Action: <strong>Renewal</strong></span>
                            <span x-show="actionType === 'fresh'">Action: <strong>Fresh Plan</strong></span>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="assignModalOpen = false" class="px-4 py-2 text-xs font-semibold text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-slate-100 transition">
                                Cancel
                            </button>
                            <button type="submit" class="px-5 py-2 text-xs font-bold text-white bg-purple-600 hover:bg-purple-700 rounded-xl transition shadow-xs flex items-center gap-1.5">
                                <i data-lucide="check" class="w-4 h-4"></i>
                                <span x-show="actionType === 'upgrade'">Save & Unlock New Modules</span>
                                <span x-show="actionType === 'renew'">Renew Subscription</span>
                                <span x-show="actionType === 'fresh'">Save Subscription</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- EDIT MODULE PRICE MODAL -->
    <!-- ========================================== -->
    <div x-show="priceModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:p-0">
            <div x-show="priceModalOpen" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs transition-opacity" @click="priceModalOpen = false"></div>
            <div class="relative bg-white rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:max-w-md sm:w-full border border-slate-200">
                <form method="POST" :action="'{{ url('superadmin/subscriptions/module-price') }}/' + selectedModule.id">
                    @csrf
                    <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50">
                        <h3 class="text-sm font-bold text-slate-900">Edit Module Rate: <span x-text="selectedModule.name"></span></h3>
                        <button type="button" @click="priceModalOpen = false" class="text-slate-400 hover:text-slate-600"><i data-lucide="x" class="w-5 h-5"></i></button>
                    </div>
                    <div class="p-6 space-y-4 text-xs">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Monthly Price (₹/माह) <span class="text-rose-500">*</span></label>
                            <input type="number" step="0.01" name="monthly_price" x-model="selectedModule.monthly_price" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-bold">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Status</label>
                            <select name="status" x-model="selectedModule.status" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                    </div>
                    <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2">
                        <button type="button" @click="priceModalOpen = false" class="px-4 py-2 text-xs font-semibold text-slate-700 bg-white border border-slate-200 rounded-xl">Cancel</button>
                        <button type="submit" class="px-4 py-2 text-xs font-bold text-white bg-purple-600 hover:bg-purple-700 rounded-xl">Update Rate</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

</div>
@endsection
