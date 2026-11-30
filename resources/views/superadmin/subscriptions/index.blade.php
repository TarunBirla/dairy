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
    planData: {
        dairy_id: null,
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
        this.planData.dairy_id = dairy.id;
        if (existingSub) {
            this.planData.plan_name = existingSub.plan_name || 'Standard Dairy Plan';
            this.planData.modules = Array.isArray(existingSub.modules) ? existingSub.modules : [];
            this.planData.start_date = existingSub.start_date || '{{ date('Y-m-d') }}';
            this.planData.end_date = existingSub.end_date || '{{ date('Y-m-d', strtotime('+1 year')) }}';
            this.planData.price_per_month = existingSub.price_per_month || 0;
            this.planData.total_amount = existingSub.total_amount || 0;
            this.planData.payment_status = existingSub.payment_status || 'paid';
            this.planData.notes = existingSub.notes || '';
        } else {
            this.planData.plan_name = 'Enterprise Dairy Plan';
            this.planData.modules = ['procurement', 'pos_billing', 'products'];
            this.planData.start_date = '{{ date('Y-m-d') }}';
            this.planData.end_date = '{{ date('Y-m-d', strtotime('+1 year')) }}';
            this.planData.payment_status = 'paid';
            this.planData.notes = '';
            this.recalculateTotal();
        }
        this.assignModalOpen = true;
    },
    toggleModule(code) {
        if (this.planData.modules.includes(code)) {
            this.planData.modules = this.planData.modules.filter(m => m !== code);
        } else {
            this.planData.modules.push(code);
        }
        this.recalculateTotal();
    },
    recalculateTotal() {
        let sum = 0;
        this.modulesCatalog.forEach(m => {
            if (this.planData.modules.includes(m.code)) {
                sum += parseFloat(m.monthly_price || 0);
            }
        });
        this.planData.price_per_month = sum;
        this.planData.total_amount = sum * 12; // default 12 months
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
    <!-- ASSIGN SUBSCRIPTION MODAL -->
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
                    <!-- Modal Header -->
                    <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50">
                        <div class="flex items-center gap-2">
                            <div class="w-8 h-8 rounded-lg bg-purple-100 text-purple-700 flex items-center justify-center">
                                <i data-lucide="clipboard-pen" class="w-4 h-4"></i>
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-900">
                                    Assign Modular Subscription: <span class="text-purple-700" x-text="selectedDairy.name"></span>
                                </h3>
                                <p class="text-[11px] text-slate-500">Selected modules will be visible in the dairy sidebar upon login.</p>
                            </div>
                        </div>
                        <button type="button" @click="assignModalOpen = false" class="text-slate-400 hover:text-slate-600 p-1">
                            <i data-lucide="x" class="w-5 h-5"></i>
                        </button>
                    </div>

                    <!-- Modal Body -->
                    <div class="p-6 space-y-4 max-h-[75vh] overflow-y-auto text-xs">
                        <!-- Plan Name -->
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Plan Name / प्लान का नाम <span class="text-rose-500">*</span></label>
                            <input type="text" name="plan_name" x-model="planData.plan_name" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-purple-500 font-medium">
                        </div>

                        <!-- Modules Checkbox Selection Grid -->
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <label class="block font-bold text-slate-900">
                                    Select Active Modules / सक्रिय मॉड्यूल चुनें <span class="text-rose-500">*</span>
                                </label>
                                <span class="text-[11px] text-purple-700 font-bold" x-text="planData.modules.length + ' modules selected'"></span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                <template x-for="m in modulesCatalog" :key="m.code">
                                    <div @click="toggleModule(m.code)" 
                                         :class="planData.modules.includes(m.code) ? 'bg-purple-50/80 border-purple-400 text-purple-900 ring-1 ring-purple-400' : 'bg-slate-50 border-slate-200 text-slate-700 hover:bg-white'"
                                         class="p-2.5 rounded-xl border flex items-center justify-between cursor-pointer transition select-none">
                                        <div class="flex items-center gap-2">
                                            <input type="checkbox" 
                                                   name="modules[]" 
                                                   :value="m.code" 
                                                   :checked="planData.modules.includes(m.code)"
                                                   class="rounded text-purple-600 focus:ring-purple-500 border-slate-300">
                                            <div>
                                                <p class="font-bold text-xs" x-text="m.name"></p>
                                                <span class="text-[10px] text-slate-500" x-text="m.name_hi"></span>
                                            </div>
                                        </div>
                                        <span class="text-[11px] font-bold text-purple-700 whitespace-nowrap ml-2" x-text="'₹' + parseFloat(m.monthly_price).toFixed(0) + '/mo'"></span>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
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

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <!-- Monthly Price -->
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Monthly Rate (₹/माह)</label>
                                <input type="number" step="0.01" name="price_per_month" x-model="planData.price_per_month" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-purple-500 font-bold">
                            </div>

                            <!-- Total Amount -->
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Total Fee / कुल शुल्क (₹)</label>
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

                        <!-- Notes -->
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Notes / विवरण</label>
                            <textarea name="notes" x-model="planData.notes" rows="2" placeholder="e.g. 1 year advance subscription with POS and milk procurement modules..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-purple-500"></textarea>
                        </div>
                    </div>

                    <!-- Modal Footer -->
                    <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2">
                        <button type="button" @click="assignModalOpen = false" class="px-4 py-2 text-xs font-semibold text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-slate-100 transition">
                            Cancel
                        </button>
                        <button type="submit" class="px-4 py-2 text-xs font-bold text-white bg-purple-600 hover:bg-purple-700 rounded-xl transition shadow-xs">
                            Save Subscription / असाइन करें
                        </button>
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
