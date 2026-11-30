@extends('layouts.app')

@section('title', 'My Subscription | ' . ($dairy ? $dairy->name : 'Dairy'))
@section('header_title', 'My Subscription / मेरी सदस्यता')
@section('breadcrumb', 'Settings / My Subscription')

@section('content')
<div class="space-y-6" x-data="dairySubscriptionApp()">

    <!-- Flash Alerts -->
    @if(session('success'))
    <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-center justify-between shadow-xs">
        <div class="flex items-center gap-3">
            <div class="w-8 h-8 rounded-xl bg-emerald-600 text-white flex items-center justify-center font-bold shrink-0">
                <i data-lucide="check" class="w-4 h-4"></i>
            </div>
            <p class="text-xs font-bold">{{ session('success') }}</p>
        </div>
        <button type="button" @click="$el.parentElement.remove()" class="text-emerald-600 hover:text-emerald-900 text-xs">✕</button>
    </div>
    @endif

    @if(session('error'))
    <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 flex items-center justify-between shadow-xs">
        <div class="flex items-center gap-3">
            <div class="w-8 h-8 rounded-xl bg-rose-600 text-white flex items-center justify-center font-bold shrink-0">
                <i data-lucide="alert-triangle" class="w-4 h-4"></i>
            </div>
            <p class="text-xs font-bold">{{ session('error') }}</p>
        </div>
        <button type="button" @click="$el.parentElement.remove()" class="text-rose-600 hover:text-rose-900 text-xs">✕</button>
    </div>
    @endif

    <!-- Top Plan Overview Banner -->
    <div class="bg-gradient-to-r from-[#001f52] via-[#002e79] to-[#00183f] text-white p-6 sm:p-8 rounded-3xl shadow-xl relative overflow-hidden">
        <div class="absolute -right-16 -top-16 w-56 h-56 rounded-full bg-blue-400/10 blur-2xl pointer-events-none"></div>
        <div class="absolute -left-16 -bottom-16 w-56 h-56 rounded-full bg-emerald-400/10 blur-2xl pointer-events-none"></div>

        <div class="relative z-10 flex flex-col md:flex-row md:items-center md:justify-between gap-6">
            <div class="space-y-2">
                <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-white/10 text-blue-200 border border-white/10 backdrop-blur-xs">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                    <span>Active Membership Plan</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-black text-white leading-tight">
                    {{ $activeSubscription ? $activeSubscription->plan_name : 'Enterprise Dairy Plan' }}
                </h1>
                <p class="text-xs text-blue-100/80 max-w-xl">
                    Managed by <strong>{{ $dairy->name }}</strong> (Code: <code>{{ $dairy->code }}</code>). Access to dairy operations, collections, and reporting according to your subscribed modules.
                </p>

                <!-- Quick Plan Stats -->
                <div class="flex flex-wrap items-center gap-3 pt-2">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl bg-white/10 text-white text-xs font-bold backdrop-blur-xs border border-white/10">
                        <i data-lucide="layers" class="w-3.5 h-3.5 text-blue-300"></i>
                        <span>{{ count($subscribedCodes) }} of {{ count($modules) }} Modules Active</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl bg-emerald-500/20 text-emerald-200 text-xs font-bold backdrop-blur-xs border border-emerald-400/20">
                        <i data-lucide="indian-rupee" class="w-3.5 h-3.5 text-emerald-300"></i>
                        <span>₹{{ number_format($currentMonthlyRate, 0) }}/mo Plan Value</span>
                    </span>
                </div>
            </div>

            <!-- Expiry & Status Badge Card + Quick Action Buttons -->
            <div class="flex flex-col sm:flex-row md:flex-col lg:flex-row items-stretch sm:items-center gap-3 shrink-0">
                <div class="bg-white/10 backdrop-blur-md border border-white/20 p-4 sm:p-5 rounded-2xl flex items-center gap-4">
                    <div class="w-12 h-12 rounded-xl bg-emerald-500/20 text-emerald-300 flex items-center justify-center text-xl font-bold">
                        <i data-lucide="shield-check" class="w-6 h-6"></i>
                    </div>
                    <div>
                        <p class="text-[11px] text-blue-200 uppercase font-semibold">Subscription Status</p>
                        <p class="text-lg font-black text-white">Active (सक्रिय)</p>
                        <p class="text-[11px] text-emerald-300 font-bold mt-0.5">
                            @if($dairy->id == 1)
                                ✨ Lifetime Unlimited Plan
                            @elseif($activeSubscription && $activeSubscription->end_date)
                                {{ $daysRemaining }} days remaining (Till {{ \Carbon\Carbon::parse($activeSubscription->end_date)->format('d M, Y') }})
                            @else
                                Active
                            @endif
                        </p>
                    </div>
                </div>

                <!-- Self Service Action Trigger Buttons -->
                <div class="flex flex-col gap-2">
                    <button type="button" @click="openAddon()" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold text-white bg-purple-600 hover:bg-purple-700 active:scale-98 transition shadow-lg shadow-purple-900/40 border border-purple-400/30">
                        <i data-lucide="plus-circle" class="w-4 h-4"></i>
                        <span>Add Modules / नए जोड़ें</span>
                    </button>
                    <button type="button" @click="openRenew()" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold text-emerald-950 bg-emerald-400 hover:bg-emerald-300 active:scale-98 transition shadow-lg shadow-emerald-950/40">
                        <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                        <span>Renew Plan / रिन्यू करें</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Section: Subscribed vs Available Modules Grid -->
    <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-2xs space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-slate-100 pb-4">
            <div>
                <h2 class="text-base font-bold text-slate-900 flex items-center gap-2">
                    <i data-lucide="layout-grid" class="w-5 h-5 text-purple-600"></i>
                    <span>Feature Modules & Access Privileges / मॉड्यूल की स्थिति</span>
                </h2>
                <p class="text-xs text-slate-500">हरे रंग वाले मॉड्यूल आपके साइडबार में अनलॉक हैं। लॉक मॉड्यूल को सीधे यहीं से अनलॉक करें।</p>
            </div>
            <button type="button" @click="openAddon()" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold text-white bg-purple-600 hover:bg-purple-700 transition shadow-xs">
                <i data-lucide="sparkles" class="w-3.5 h-3.5"></i>
                <span>Upgrade / Add More Modules</span>
            </button>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 pt-2">
            @foreach($modules as $m)
                @php
                    $isUnlocked = in_array($m->code, $subscribedCodes);
                @endphp
                <div class="p-4 rounded-2xl border transition relative flex flex-col justify-between {{ $isUnlocked ? 'border-emerald-200 bg-emerald-50/20' : 'border-slate-200 bg-slate-50/60 hover:border-purple-200 hover:bg-purple-50/10' }}">
                    <div>
                        <div class="flex items-center justify-between mb-3">
                            <div class="flex items-center gap-2.5">
                                <div class="w-8 h-8 rounded-xl flex items-center justify-center text-sm font-bold {{ $isUnlocked ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-500' }}">
                                    <i data-lucide="{{ $m->icon ?: 'box' }}" class="w-4 h-4"></i>
                                </div>
                                <div>
                                    <h3 class="font-bold text-xs text-slate-900">{{ $m->name }}</h3>
                                    <p class="text-[10px] text-slate-400">{{ $m->name_hi }}</p>
                                </div>
                            </div>
                            @if($isUnlocked)
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 flex items-center gap-1">
                                    <i data-lucide="check" class="w-3 h-3"></i> Unlocked
                                </span>
                            @else
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-200 text-slate-600 flex items-center gap-1">
                                    <i data-lucide="lock" class="w-3 h-3"></i> Locked
                                </span>
                            @endif
                        </div>
                        <p class="text-xs text-slate-500 line-clamp-2 leading-relaxed">{{ $m->description }}</p>
                    </div>

                    <div class="mt-4 pt-3 border-t {{ $isUnlocked ? 'border-emerald-100' : 'border-slate-200' }} flex items-center justify-between text-xs">
                        <span class="font-extrabold {{ $isUnlocked ? 'text-emerald-700' : 'text-slate-600' }}">
                            ₹{{ number_format($m->monthly_price, 0) }} <span class="text-[10px] font-normal text-slate-400">/month</span>
                        </span>
                        @if($isUnlocked)
                            <span class="text-[11px] font-bold text-emerald-600 flex items-center gap-1">
                                <i data-lucide="check-circle-2" class="w-3.5 h-3.5"></i>
                                <span>Active in Sidebar</span>
                            </span>
                        @else
                            <button type="button" @click="openAddon('{{ $m->code }}')" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-[11px] font-bold text-white bg-purple-600 hover:bg-purple-700 active:scale-95 transition shadow-2xs">
                                <i data-lucide="unlock" class="w-3 h-3"></i>
                                <span>Unlock / अनलॉक करें &rarr;</span>
                            </button>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Section: Payment History -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
        <div class="p-4 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                <i data-lucide="receipt" class="w-4 h-4 text-slate-600"></i>
                <span>Subscription Payment Invoices / भुगतान रसीदें</span>
            </h2>
            <span class="text-[11px] text-slate-400">सभी ऑनलाइन व ऑफलाइन इनवॉइस रिकॉर्ड</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-500 font-semibold uppercase tracking-wider text-[10px]">
                        <th class="py-3 px-4">Receipt #</th>
                        <th class="py-3 px-4">Date</th>
                        <th class="py-3 px-4">Amount</th>
                        <th class="py-3 px-4">Payment Method</th>
                        <th class="py-3 px-4">Transaction / Ref</th>
                        <th class="py-3 px-4">Details / Notes</th>
                        <th class="py-3 px-4 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($payments as $p)
                        <tr class="hover:bg-slate-50">
                            <td class="py-3 px-4 font-mono font-bold text-slate-900">{{ $p->payment_number }}</td>
                            <td class="py-3 px-4">{{ \Carbon\Carbon::parse($p->payment_date)->format('d M, Y') }}</td>
                            <td class="py-3 px-4 font-bold text-emerald-700">₹{{ number_format($p->amount, 2) }}</td>
                            <td class="py-3 px-4 uppercase text-[10px] font-semibold">{{ str_replace('_', ' ', $p->payment_method) }}</td>
                            <td class="py-3 px-4 font-mono text-[11px]">{{ $p->transaction_id ?: '—' }}</td>
                            <td class="py-3 px-4 text-slate-500 text-[11px] max-w-xs truncate">{{ $p->notes ?: 'Subscription Payment' }}</td>
                            <td class="py-3 px-4 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    {{ ucfirst($p->status) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-6 text-slate-400">No payment invoices found for this dairy.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- ========================================================== -->
    <!-- Self-Service Interactive Subscription / Checkout Modal     -->
    <!-- ========================================================== -->
    <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:p-0">
            <div x-show="modalOpen" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" @click="modalOpen = false"></div>
            
            <div class="relative bg-white rounded-3xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:max-w-2xl sm:w-full border border-slate-200 p-6 space-y-5">
                
                <!-- Modal Header -->
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-2xl bg-purple-100 text-purple-700 flex items-center justify-center font-bold">
                            <i data-lucide="sparkles" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-slate-900">Subscription Store / सदस्यता स्टोर</h3>
                            <p class="text-xs text-slate-500">डेयरी के लिए नए मॉड्यूल जोड़ें या वैधता रिन्यू करें</p>
                        </div>
                    </div>
                    <button type="button" @click="modalOpen = false" class="text-slate-400 hover:text-slate-700 p-1 rounded-lg">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <!-- Action Tabs -->
                <div class="grid grid-cols-2 gap-2 p-1 bg-slate-100 rounded-2xl text-xs font-bold">
                    <button type="button" 
                            @click="activeTab = 'addon'"
                            :class="activeTab === 'addon' ? 'bg-white text-purple-800 shadow-xs' : 'text-slate-500 hover:text-slate-800'"
                            class="py-2.5 rounded-xl transition flex items-center justify-center gap-2">
                        <i data-lucide="plus-circle" class="w-4 h-4"></i>
                        <span>Add Modules (नए जोड़ें)</span>
                    </button>
                    <button type="button" 
                            @click="activeTab = 'renew'"
                            :class="activeTab === 'renew' ? 'bg-white text-emerald-800 shadow-xs' : 'text-slate-500 hover:text-slate-800'"
                            class="py-2.5 rounded-xl transition flex items-center justify-center gap-2">
                        <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                        <span>Renew Plan (रिन्यू करें)</span>
                    </button>
                </div>

                <!-- Form -->
                <form action="{{ route('dairy.subscription.subscribe') }}" method="POST" class="space-y-4">
                    @csrf
                    <input type="hidden" name="action_type" :value="activeTab">

                    <!-- ======================================= -->
                    <!-- TAB 1: ADD MODULES (UPGRADE)           -->
                    <!-- ======================================= -->
                    <div x-show="activeTab === 'addon'" class="space-y-4">
                        <div class="p-3 bg-purple-50 rounded-xl border border-purple-200 text-xs text-purple-900 flex items-center justify-between">
                            <span class="flex items-center gap-2">
                                <i data-lucide="info" class="w-4 h-4 text-purple-700 shrink-0"></i>
                                <span>मौजूदा एक्टिव मॉड्यूल्स का दोबारा चार्ज <strong>नहीं</strong> लगेगा। केवल चुने गए नए मॉड्यूल ही जुड़ेंगे।</span>
                            </span>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-2">Select Modules to Add / मॉड्यूल चुनें:</label>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 max-h-64 overflow-y-auto pr-1">
                                <template x-for="m in modulesList" :key="m.code">
                                    <label class="p-3 rounded-xl border transition cursor-pointer flex items-center justify-between"
                                           :class="isSubscribed(m.code) ? 'bg-emerald-50/50 border-emerald-200 opacity-90 cursor-default' : (selectedModules.includes(m.code) ? 'bg-purple-50 border-purple-400 ring-2 ring-purple-400/20' : 'bg-slate-50 border-slate-200 hover:border-slate-300')">
                                        
                                        <div class="flex items-center gap-2.5">
                                            <input type="checkbox" 
                                                   name="modules[]" 
                                                   :value="m.code"
                                                   :checked="isSubscribed(m.code) || selectedModules.includes(m.code)"
                                                   :disabled="isSubscribed(m.code)"
                                                   @change="toggleModule(m.code)"
                                                   class="w-4 h-4 rounded text-purple-600 focus:ring-purple-500 border-slate-300">
                                            <div>
                                                <p class="text-xs font-bold text-slate-800" x-text="m.name"></p>
                                                <p class="text-[10px] text-slate-400" x-text="m.name_hi"></p>
                                            </div>
                                        </div>

                                        <div class="text-right">
                                            <template x-if="isSubscribed(m.code)">
                                                <span class="text-[10px] font-bold text-emerald-700 bg-emerald-100 px-2 py-0.5 rounded-full">✓ Active</span>
                                            </template>
                                            <template x-if="!isSubscribed(m.code)">
                                                <span class="text-xs font-extrabold text-purple-700" x-text="'₹' + Number(m.monthly_price).toLocaleString() + '/mo'"></span>
                                            </template>
                                        </div>
                                    </label>
                                </template>
                            </div>
                        </div>

                        <!-- Real-time Cost Calculation Box -->
                        <div class="p-4 rounded-2xl bg-gradient-to-r from-purple-50 to-indigo-50 border border-purple-200 space-y-2">
                            <div class="flex items-center justify-between text-xs">
                                <span class="text-slate-600">Currently Active Modules:</span>
                                <span class="font-bold text-emerald-700" x-text="subscribedCodes.length + ' Modules (Paid)'"></span>
                            </div>
                            <div class="flex items-center justify-between text-xs">
                                <span class="text-slate-600">Newly Selected Add-ons:</span>
                                <span class="font-bold text-purple-700" x-text="getNewModulesCount() + ' Modules selected'"></span>
                            </div>
                            <div class="flex items-center justify-between text-xs">
                                <span class="text-slate-600">Add-on Rate:</span>
                                <span class="font-bold text-slate-800" x-text="'₹' + getAddonMonthlyTotal().toLocaleString() + '/month'"></span>
                            </div>
                            <div class="flex items-center justify-between text-xs">
                                <span class="text-slate-600">Plan Period (Remaining):</span>
                                <span class="font-bold text-slate-800" x-text="remainingMonths + ' Month(s)'"></span>
                            </div>
                            <div class="pt-2 border-t border-purple-200 flex items-center justify-between text-sm">
                                <span class="font-extrabold text-purple-900">Total Payable / कुल देय:</span>
                                <span class="text-base font-black text-purple-700" x-text="'₹' + getAddonGrandTotal().toLocaleString()"></span>
                            </div>
                        </div>
                    </div>

                    <!-- ======================================= -->
                    <!-- TAB 2: RENEW PLAN                      -->
                    <!-- ======================================= -->
                    <div x-show="activeTab === 'renew'" class="space-y-4">
                        <div class="p-3 bg-emerald-50 rounded-xl border border-emerald-200 text-xs text-emerald-900 flex items-center gap-2">
                            <i data-lucide="check-circle" class="w-4 h-4 text-emerald-700 shrink-0"></i>
                            <span>अपने मौजूदा प्लान की वैधता को आसानी से 1 महीना, 3 महीने, 6 महीने या 1 साल के लिए आगे बढ़ाएं।</span>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-2">Select Renewal Duration / वैधता चुनें:</label>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                                <template x-for="d in [1, 3, 6, 12]" :key="d">
                                    <button type="button" 
                                            @click="renewMonths = d"
                                            :class="renewMonths === d ? 'border-emerald-600 bg-emerald-50 text-emerald-800 ring-2 ring-emerald-500/20 font-bold' : 'border-slate-200 bg-white text-slate-600 hover:border-slate-300'"
                                            class="p-3 rounded-xl border text-center transition">
                                        <p class="text-xs" x-text="d === 12 ? '1 Year' : (d + ' Months')"></p>
                                        <p class="text-[11px] font-extrabold text-emerald-700 mt-1" x-text="'₹' + (currentMonthlyRate * d).toLocaleString()"></p>
                                    </button>
                                </template>
                            </div>
                            <input type="hidden" name="duration_months" :value="activeTab === 'renew' ? renewMonths : remainingMonths">
                        </div>

                        <div class="p-4 rounded-2xl bg-gradient-to-r from-emerald-50 to-teal-50 border border-emerald-200 space-y-2">
                            <div class="flex items-center justify-between text-xs">
                                <span class="text-slate-600">Active Modules:</span>
                                <span class="font-bold text-slate-800" x-text="subscribedCodes.length + ' Modules'"></span>
                            </div>
                            <div class="flex items-center justify-between text-xs">
                                <span class="text-slate-600">Monthly Plan Rate:</span>
                                <span class="font-bold text-slate-800" x-text="'₹' + currentMonthlyRate.toLocaleString() + '/month'"></span>
                            </div>
                            <div class="flex items-center justify-between text-xs">
                                <span class="text-slate-600">Renewal Period:</span>
                                <span class="font-bold text-emerald-700" x-text="'+' + renewMonths + ' Month(s)'"></span>
                            </div>
                            <div class="pt-2 border-t border-emerald-200 flex items-center justify-between text-sm">
                                <span class="font-extrabold text-emerald-950">Total Renewal Amount:</span>
                                <span class="text-base font-black text-emerald-700" x-text="'₹' + getRenewTotal().toLocaleString()"></span>
                            </div>
                        </div>
                    </div>

                    <!-- ======================================= -->
                    <!-- PAYMENT METHOD & CONFIRMATION           -->
                    <!-- ======================================= -->
                    <div class="pt-2 border-t border-slate-100 space-y-3">
                        <label class="block text-xs font-bold text-slate-700">Payment Method / भुगतान का माध्यम:</label>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                            <label class="p-2.5 rounded-xl border cursor-pointer flex flex-col items-center justify-center text-center transition"
                                   :class="paymentMethod === 'online_upi' ? 'border-purple-600 bg-purple-50 text-purple-900 font-bold' : 'border-slate-200 text-slate-600 hover:border-slate-300'">
                                <input type="radio" name="payment_method" value="online_upi" x-model="paymentMethod" class="sr-only">
                                <i data-lucide="smartphone" class="w-4 h-4 mb-1 text-purple-600"></i>
                                <span class="text-[11px]">UPI / QR</span>
                            </label>

                            <label class="p-2.5 rounded-xl border cursor-pointer flex flex-col items-center justify-center text-center transition"
                                   :class="paymentMethod === 'net_banking' ? 'border-purple-600 bg-purple-50 text-purple-900 font-bold' : 'border-slate-200 text-slate-600 hover:border-slate-300'">
                                <input type="radio" name="payment_method" value="net_banking" x-model="paymentMethod" class="sr-only">
                                <i data-lucide="building" class="w-4 h-4 mb-1 text-blue-600"></i>
                                <span class="text-[11px]">Net Banking</span>
                            </label>

                            <label class="p-2.5 rounded-xl border cursor-pointer flex flex-col items-center justify-center text-center transition"
                                   :class="paymentMethod === 'card' ? 'border-purple-600 bg-purple-50 text-purple-900 font-bold' : 'border-slate-200 text-slate-600 hover:border-slate-300'">
                                <input type="radio" name="payment_method" value="card" x-model="paymentMethod" class="sr-only">
                                <i data-lucide="credit-card" class="w-4 h-4 mb-1 text-emerald-600"></i>
                                <span class="text-[11px]">Card / Debit</span>
                            </label>

                            <label class="p-2.5 rounded-xl border cursor-pointer flex flex-col items-center justify-center text-center transition"
                                   :class="paymentMethod === 'cash' ? 'border-purple-600 bg-purple-50 text-purple-900 font-bold' : 'border-slate-200 text-slate-600 hover:border-slate-300'">
                                <input type="radio" name="payment_method" value="cash" x-model="paymentMethod" class="sr-only">
                                <i data-lucide="banknote" class="w-4 h-4 mb-1 text-amber-600"></i>
                                <span class="text-[11px]">Cash / Counter</span>
                            </label>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-500 mb-1">Transaction Ref / UTR # (वैकल्पिक):</label>
                                <input type="text" 
                                       name="transaction_id" 
                                       x-model="transactionId" 
                                       placeholder="UPI-1234567890" 
                                       class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-purple-500 focus:outline-hidden">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-500 mb-1">Notes / टिप्पणी (वैकल्पिक):</label>
                                <input type="text" 
                                       name="notes" 
                                       placeholder="e.g. Added Wholesale & Delivery" 
                                       class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-purple-500 focus:outline-hidden">
                            </div>
                        </div>
                    </div>

                    <!-- Submit Buttons -->
                    <div class="pt-3 flex items-center justify-end gap-2 border-t border-slate-100">
                        <button type="button" @click="modalOpen = false" class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 transition">
                            Cancel / रद्द करें
                        </button>

                        <button type="submit" 
                                :disabled="activeTab === 'addon' && getNewModulesCount() === 0"
                                :class="activeTab === 'addon' && getNewModulesCount() === 0 ? 'opacity-50 cursor-not-allowed bg-slate-400' : 'bg-purple-600 hover:bg-purple-700 active:scale-98'"
                                class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl text-xs font-bold text-white transition shadow-md shadow-purple-600/30">
                            <i data-lucide="check" class="w-4 h-4"></i>
                            <span x-text="activeTab === 'addon' ? ('Confirm & Unlock Now (Pay ₹' + getAddonGrandTotal().toLocaleString() + ')') : ('Renew Plan (Pay ₹' + getRenewTotal().toLocaleString() + ')')"></span>
                        </button>
                    </div>
                </form>

            </div>
        </div>
    </div>

</div>

@push('scripts')
<script>
function dairySubscriptionApp() {
    return {
        modalOpen: false,
        activeTab: 'addon',
        modulesList: @json($modules),
        subscribedCodes: @json($subscribedCodes),
        selectedModules: [],
        remainingMonths: {{ (int) $remainingMonths }},
        currentMonthlyRate: {{ (float) $currentMonthlyRate }},
        renewMonths: 1,
        paymentMethod: 'online_upi',
        transactionId: '',

        init() {
            // Re-render lucide icons when modal toggles
            this.$watch('modalOpen', () => {
                this.$nextTick(() => {
                    if (window.lucide) {
                        window.lucide.createIcons();
                    }
                });
            });
            this.$watch('activeTab', () => {
                this.$nextTick(() => {
                    if (window.lucide) {
                        window.lucide.createIcons();
                    }
                });
            });
        },

        isSubscribed(code) {
            return this.subscribedCodes.includes(code);
        },

        openAddon(moduleCode = null) {
            this.activeTab = 'addon';
            if (moduleCode && !this.isSubscribed(moduleCode)) {
                if (!this.selectedModules.includes(moduleCode)) {
                    this.selectedModules.push(moduleCode);
                }
            }
            this.modalOpen = true;
        },

        openRenew() {
            this.activeTab = 'renew';
            this.modalOpen = true;
        },

        toggleModule(code) {
            if (this.isSubscribed(code)) return;
            const index = this.selectedModules.indexOf(code);
            if (index > -1) {
                this.selectedModules.splice(index, 1);
            } else {
                this.selectedModules.push(code);
            }
        },

        getNewModulesCount() {
            return this.selectedModules.filter(c => !this.isSubscribed(c)).length;
        },

        getAddonMonthlyTotal() {
            let sum = 0;
            const newCodes = this.selectedModules.filter(c => !this.isSubscribed(c));
            this.modulesList.forEach(m => {
                if (newCodes.includes(m.code)) {
                    sum += Number(m.monthly_price || 0);
                }
            });
            return sum;
        },

        getAddonGrandTotal() {
            return this.getAddonMonthlyTotal() * Math.max(1, this.remainingMonths);
        },

        getRenewTotal() {
            return this.currentMonthlyRate * Math.max(1, this.renewMonths);
        }
    };
}
</script>
@endpush
@endsection
