@extends('layouts.app')

@section('title', 'My Subscription | ' . ($dairy ? $dairy->name : 'Dairy'))
@section('header_title', 'My Subscription / मेरी सदस्यता')
@section('breadcrumb', 'Settings / My Subscription')

@section('content')
<div class="space-y-6" x-data="{ upgradeModalOpen: false }">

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
                    {{ $activeSubscription ? $activeSubscription->plan_name : 'Enterprise Full Suite (Lifetime)' }}
                </h1>
                <p class="text-xs text-blue-100/80 max-w-xl">
                    Managed by <strong>{{ $dairy->name }}</strong> (Code: <code>{{ $dairy->code }}</code>). Access to dairy operations, collections, and reporting according to your subscribed modules.
                </p>
            </div>

            <!-- Expiry & Status Badge Card -->
            <div class="bg-white/10 backdrop-blur-md border border-white/20 p-4 sm:p-5 rounded-2xl flex items-center gap-4 shrink-0">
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
                            {{ $daysRemaining }} days remaining (Valid till {{ \Carbon\Carbon::parse($activeSubscription->end_date)->format('d M, Y') }})
                        @else
                            Active
                        @endif
                    </p>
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
                <p class="text-xs text-slate-500">Modules marked in green are active and unlocked in your sidebar.</p>
            </div>
            <button type="button" @click="upgradeModalOpen = true" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold text-white bg-purple-600 hover:bg-purple-700 transition shadow-xs">
                <i data-lucide="sparkles" class="w-3.5 h-3.5"></i>
                <span>Upgrade / Add More Modules</span>
            </button>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 pt-2">
            @foreach($modules as $m)
                @php
                    $isUnlocked = in_array($m->code, $subscribedCodes);
                @endphp
                <div class="p-4 rounded-2xl border transition relative flex flex-col justify-between {{ $isUnlocked ? 'border-emerald-200 bg-emerald-50/20' : 'border-slate-200 bg-slate-50/60 opacity-80' }}">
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
                            <span class="text-[11px] font-bold text-emerald-600">Active in Sidebar ✓</span>
                        @else
                            <button type="button" @click="upgradeModalOpen = true" class="text-[11px] font-bold text-purple-600 hover:text-purple-800">
                                Request Unlock &rarr;
                            </button>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Section: Payment History -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
        <div class="p-4 border-b border-slate-200">
            <h2 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                <i data-lucide="receipt" class="w-4 h-4 text-slate-600"></i>
                <span>Subscription Payment Invoices / भुगतान रसीदें</span>
            </h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-500 font-semibold uppercase tracking-wider text-[10px]">
                        <th class="py-3 px-4">Receipt #</th>
                        <th class="py-3 px-4">Date</th>
                        <th class="py-3 px-4">Amount</th>
                        <th class="py-3 px-4">Payment Method</th>
                        <th class="py-3 px-4">Transaction Ref</th>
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
                            <td class="py-3 px-4 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    {{ ucfirst($p->status) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-6 text-slate-400">No payment invoices found for this dairy.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Upgrade / Contact Super Admin Modal -->
    <div x-show="upgradeModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:p-0">
            <div x-show="upgradeModalOpen" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs transition-opacity" @click="upgradeModalOpen = false"></div>
            <div class="relative bg-white rounded-3xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:max-w-md sm:w-full border border-slate-200 p-6 space-y-4">
                <div class="w-12 h-12 rounded-2xl bg-purple-100 text-purple-700 flex items-center justify-center text-xl mx-auto font-bold">
                    <i data-lucide="sparkles" class="w-6 h-6"></i>
                </div>
                <div class="text-center">
                    <h3 class="text-base font-bold text-slate-900">Upgrade or Add Features / प्लान अपग्रेड करें</h3>
                    <p class="text-xs text-slate-500 mt-1">Contact Super Admin to activate additional feature modules or renew your plan.</p>
                </div>
                <div class="bg-purple-50 border border-purple-200 p-4 rounded-2xl text-xs space-y-2 text-purple-900">
                    <div class="flex items-center gap-2">
                        <i data-lucide="mail" class="w-4 h-4 text-purple-700"></i>
                        <span>Email: <strong>superadmin@simpledairy.com</strong></span>
                    </div>
                    <div class="flex items-center gap-2">
                        <i data-lucide="phone" class="w-4 h-4 text-purple-700"></i>
                        <span>Support: <strong>+91 9000000001 / +91 9876543210</strong></span>
                    </div>
                </div>
                <button type="button" @click="upgradeModalOpen = false" class="w-full py-2.5 bg-slate-900 hover:bg-black text-white text-xs font-bold rounded-xl transition">
                    Close / बंद करें
                </button>
            </div>
        </div>
    </div>

</div>
@endsection
