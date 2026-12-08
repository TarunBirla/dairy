@extends('layouts.app')

@section('title', 'Farmer Advance List')
@section('breadcrumb', 'Advance & Loans')
@section('header_title', 'Farmer Advance & Loan Management')

@section('header_action')
    <div class="flex items-center gap-2">
        <button type="button" @click="openReceiveModal()" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-xl shadow-xs transition">
            <i data-lucide="arrow-down-left" class="w-4 h-4"></i>
            <span>Receive</span>
        </button>
        <button type="button" @click="openCreateModal()" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-300 text-xs font-semibold rounded-xl shadow-xs transition">
            <i data-lucide="plus" class="w-4 h-4 text-emerald-600"></i>
            <span>+ Add New Advance</span>
        </button>
        <button type="button" @click="showImportModal = true" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-xl shadow-xs transition">
            <i data-lucide="upload" class="w-4 h-4 text-slate-500"></i>
            <span>Import Advance</span>
        </button>
    </div>
@endsection

@section('content')
<div class="space-y-6" x-data="advanceManager()">

    <!-- Stat Summary Cards matching media_1791384816027.png -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <!-- Total Advance -->
        <div class="bg-gradient-to-r from-blue-50/70 to-blue-100/30 p-5 rounded-2xl border border-blue-200/80 shadow-xs flex items-center justify-between">
            <div>
                <span class="text-[10px] font-bold text-blue-600 uppercase tracking-wider">TOTAL ADVANCE</span>
                <p class="text-3xl font-extrabold text-blue-900 mt-1">Rs. {{ number_format($totalAdvance, 2) }}</p>
                <p class="text-[11px] text-blue-500 mt-0.5">Total outgoing loans & advances</p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-blue-100/80 text-blue-700 flex items-center justify-center">
                <i data-lucide="hand-coins" class="w-6 h-6"></i>
            </div>
        </div>

        <!-- Total Paid -->
        <div class="bg-gradient-to-r from-emerald-50/70 to-emerald-100/30 p-5 rounded-2xl border border-emerald-200/80 shadow-xs flex items-center justify-between">
            <div>
                <span class="text-[10px] font-bold text-emerald-600 uppercase tracking-wider">TOTAL PAID</span>
                <p class="text-3xl font-extrabold text-emerald-800 mt-1">Rs. {{ number_format($totalPaid, 2) }}</p>
                <p class="text-[11px] text-emerald-600 mt-0.5">Recovered from milk or cash payments</p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-emerald-100/80 text-emerald-700 flex items-center justify-center">
                <i data-lucide="check-circle-2" class="w-6 h-6"></i>
            </div>
        </div>

        <!-- Total Balance -->
        <div class="bg-gradient-to-r from-rose-50/70 to-rose-100/30 p-5 rounded-2xl border border-rose-200/80 shadow-xs flex items-center justify-between">
            <div>
                <span class="text-[10px] font-bold text-rose-600 uppercase tracking-wider">TOTAL BALANCE</span>
                <p class="text-3xl font-extrabold text-rose-700 mt-1">Rs. {{ number_format($totalBalance, 2) }}</p>
                <p class="text-[11px] text-rose-500 mt-0.5">Outstanding advance dues</p>
            </div>
            <div class="w-12 h-12 rounded-xl bg-rose-100/80 text-rose-700 flex items-center justify-center">
                <i data-lucide="alert-circle" class="w-6 h-6"></i>
            </div>
        </div>
    </div>

    <!-- Farmer Advance List Card Matching Reference Layout media_1791384816027.png -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        
        <!-- Header Banner & Filter Bar -->
        <div class="p-5 border-b border-slate-100 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Farmer Advance List / किसान अग्रिम सूची</h3>
                    <p class="text-xs text-slate-400">Overview of all active outgoing advances, repayments, and live balance per supplier</p>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" @click="openReceiveModal()" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-lg shadow-xs transition">
                        <i data-lucide="arrow-down-left" class="w-3.5 h-3.5"></i>
                        <span>Receive</span>
                    </button>
                    <button type="button" @click="openCreateModal()" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-300 text-xs font-semibold rounded-lg shadow-xs transition">
                        <i data-lucide="plus" class="w-3.5 h-3.5 text-emerald-600"></i>
                        <span>+ Add New Advance</span>
                    </button>
                    <button type="button" @click="showImportModal = true" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg shadow-xs transition">
                        <i data-lucide="upload" class="w-3.5 h-3.5 text-slate-500"></i>
                        <span>Import Advance</span>
                    </button>
                </div>
            </div>

            <!-- Filter Bar: All Farmers, Date Range, Search input, Search, Reset, Print -->
            <form method="GET" action="{{ route('advances.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 pt-2 items-end">
                <!-- Farmer Dropdown matching reference -->
                <div class="sm:col-span-3 md:col-span-3">
                    <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">Farmer Filter</label>
                    <select name="farmer_id" class="w-full px-2.5 py-1.5 text-xs border border-slate-200 rounded-lg bg-slate-50 focus:bg-white focus:outline-none focus:ring-1 focus:ring-emerald-500 transition">
                        <option value="">All Farmers</option>
                        @foreach($allFarmers as $f)
                            <option value="{{ $f->id }}" {{ request('farmer_id') == $f->id ? 'selected' : '' }}>
                                {{ $f->farmer_code }} - {{ $f->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Start Date -->
                <div class="sm:col-span-2 md:col-span-2">
                    <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">Start Date</label>
                    <input 
                        type="date" 
                        name="start_date" 
                        value="{{ request('start_date') }}"
                        class="w-full px-2.5 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg text-slate-700 focus:outline-none focus:ring-1 focus:ring-emerald-500 focus:bg-white transition"
                    >
                </div>

                <!-- End Date -->
                <div class="sm:col-span-2 md:col-span-2">
                    <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">End Date</label>
                    <input 
                        type="date" 
                        name="end_date" 
                        value="{{ request('end_date') }}"
                        class="w-full px-2.5 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg text-slate-700 focus:outline-none focus:ring-1 focus:ring-emerald-500 focus:bg-white transition"
                    >
                </div>

                <!-- Search Input: Search farmer, phone, voucher... -->
                <div class="sm:col-span-3 md:col-span-3">
                    <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">Search</label>
                    <div class="relative">
                        <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2"></i>
                        <input 
                            type="text" 
                            name="search" 
                            value="{{ request('search') }}"
                            placeholder="Search farmer, voucher..." 
                            class="w-full pl-7 pr-2.5 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg text-slate-700 placeholder-slate-400 focus:outline-none focus:ring-1 focus:ring-emerald-500 focus:bg-white transition"
                        >
                    </div>
                </div>

                <!-- Buttons: Search, Reset, Print matching reference -->
                <div class="sm:col-span-2 md:col-span-2 flex items-center gap-1.5 justify-end">
                    <button type="submit" class="px-3 py-1.5 text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg shadow-xs transition flex items-center gap-1">
                        <i data-lucide="search" class="w-3.5 h-3.5"></i>
                        <span>Search</span>
                    </button>
                    <a href="{{ route('advances.index') }}" class="px-2.5 py-1.5 text-xs font-semibold text-slate-600 hover:text-slate-900 bg-slate-100 hover:bg-slate-200 rounded-lg transition">
                        Reset
                    </a>
                    <a href="{{ route('advances.print', request()->query()) }}" target="_blank" class="px-2.5 py-1.5 text-xs font-semibold text-amber-800 bg-amber-100 hover:bg-amber-200 rounded-lg transition flex items-center gap-1" title="Print Advances">
                        <i data-lucide="printer" class="w-3.5 h-3.5"></i>
                    </a>
                </div>
            </form>
        </div>

        <!-- Table Matching Columns in media_1791384816027.png & media_1791384906809.png -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 border-b border-slate-200/80 text-[11px] font-bold text-slate-600 tracking-wider">
                    <tr>
                        <th class="py-3 px-3 w-12 text-center">S.No</th>
                        <th class="py-3 px-4">Farmer Code</th>
                        <th class="py-3 px-4">Farmer Name</th>
                        <th class="py-3 px-4">Advance Amount</th>
                        <th class="py-3 px-4">Paid</th>
                        <th class="py-3 px-4">Total Balance</th>
                        <th class="py-3 px-4">Installment</th>
                        <th class="py-3 px-4 text-center pr-6 w-36">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($farmers as $index => $farmer)
                        @php
                            $farmerAdvTotal = (float) $farmer->advances->sum('amount');
                            $farmerPaidTotal = (float) $farmer->advances->sum(function($a) { return $a->total_paid; });
                            $farmerBalTotal = max(0, $farmerAdvTotal - $farmerPaidTotal);
                        @endphp
                        <!-- Main Farmer Row -->
                        <tr class="hover:bg-slate-50/70 transition group">
                            <!-- S.No -->
                            <td class="py-3.5 px-3 text-center text-slate-500 font-medium">
                                {{ $farmers->firstItem() + $index }}
                            </td>

                            <!-- Farmer Code matching screenshot -->
                            <td class="py-3.5 px-4 font-mono font-bold text-slate-900">
                                <span class="px-2 py-0.5 bg-slate-100 rounded text-slate-800 text-[11px] font-mono border border-slate-200">
                                    {{ $farmer->farmer_code }}
                                </span>
                            </td>

                            <!-- Farmer Name matching screenshot -->
                            <td class="py-3.5 px-4 font-bold text-emerald-800">
                                <a href="{{ route('advances.ledger', $farmer) }}" class="hover:underline">
                                    {{ $farmer->name }}
                                </a>
                                @if($farmer->name_hi)
                                    <span class="text-[10px] text-slate-400 font-normal">({{ $farmer->name_hi }})</span>
                                @endif
                            </td>

                            <!-- Advance Amount -->
                            <td class="py-3.5 px-4 font-bold text-slate-900">
                                Rs. {{ number_format($farmerAdvTotal, 2) }}
                            </td>

                            <!-- Paid -->
                            <td class="py-3.5 px-4 font-bold text-emerald-700">
                                Rs. {{ number_format($farmerPaidTotal, 2) }}
                            </td>

                            <!-- Total Balance in red matching screenshot -->
                            <td class="py-3.5 px-4 font-bold text-rose-600">
                                Rs. {{ number_format($farmerBalTotal, 2) }}
                            </td>

                            <!-- Installment (Image 4 Style) -->
                            <td class="py-3.5 px-4 font-mono">
                                <div onclick="openFarmerInstallmentModal({{ $farmer->id }}, '{{ addslashes($farmer->name) }}', '{{ $farmer->getInstallmentDeductionType() }}', {{ (float)$farmer->getInstallmentAmount() }})"
                                     class="inline-flex items-center gap-2 px-2.5 py-1.5 bg-white hover:bg-slate-50 border border-slate-300 hover:border-teal-500 rounded-lg text-xs font-mono font-bold text-slate-800 shadow-2xs cursor-pointer transition"
                                     title="Click to configure Installment">
                                    <span id="adv-inst-{{ $farmer->id }}">
                                        @if($farmer->getInstallmentDeductionType() === 'Fixed')
                                            {{ number_format($farmer->getInstallmentAmount(), 2) }} ₹
                                        @else
                                            {{ $farmer->getInstallmentDeductionType() }}
                                        @endif
                                    </span>
                                    <span class="text-sky-500 hover:text-sky-700 transition" title="Edit Installment">
                                        <svg class="w-3.5 h-3.5 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                        </svg>
                                    </span>
                                </div>
                            </td>

                            <!-- Action: Eye accordion toggle & Ledger button matching screenshot -->
                            <td class="py-3.5 px-4 text-center pr-6">
                                <div class="flex items-center justify-center gap-1.5">
                                    <!-- Eye icon: Expands inline sub-table (Image 5) -->
                                    <button type="button" 
                                            @click="toggleExpand({{ $farmer->id }})"
                                            title="View Vouchers Details" 
                                            class="w-7 h-7 flex items-center justify-center rounded-lg bg-sky-50 text-sky-600 hover:bg-sky-100 border border-sky-200 transition">
                                        <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                    </button>

                                    <!-- Ledger button matching reference screenshot -->
                                    <a href="{{ route('advances.ledger', $farmer) }}"
                                       title="Advance Ledger" 
                                       class="px-2.5 py-1 rounded-lg bg-cyan-500 hover:bg-cyan-600 text-white font-bold text-[11px] shadow-xs transition">
                                        Ledger
                                    </a>
                                </div>
                            </td>
                        </tr>

                        <!-- Accordion Sub-table Row matching media_1791384906809.png -->
                        <tr x-show="expandedRows.includes({{ $farmer->id }})" x-cloak class="bg-slate-50/80">
                            <td colspan="8" class="p-3 pl-12 pr-6">
                                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-2xs">
                                    <table class="w-full text-left text-xs">
                                        <thead class="bg-slate-100/70 text-[10px] uppercase font-bold text-slate-500 border-b border-slate-200">
                                            <tr>
                                                <th class="py-2 px-3">Date</th>
                                                <th class="py-2 px-3">Voucher</th>
                                                <th class="py-2 px-3">Amount</th>
                                                <th class="py-2 px-3">Paid</th>
                                                <th class="py-2 px-3">Balance</th>
                                                <th class="py-2 px-3 text-center w-28">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100">
                                            @forelse($farmer->advances as $adv)
                                                <tr class="hover:bg-slate-50">
                                                    <td class="py-2 px-3 font-mono text-slate-700">
                                                        {{ $adv->advance_date->format('Y-m-d') }}
                                                    </td>
                                                    <td class="py-2 px-3 font-mono font-bold text-slate-800">
                                                        {{ $adv->voucher_no ?: str_pad($adv->id, 3, '0', STR_PAD_LEFT) }}
                                                    </td>
                                                    <td class="py-2 px-3 font-bold text-slate-900">
                                                        Rs. {{ number_format($adv->amount, 2) }}
                                                    </td>
                                                    <td class="py-2 px-3 font-semibold text-emerald-700">
                                                        Rs. {{ number_format($adv->total_paid, 2) }}
                                                    </td>
                                                    <td class="py-2 px-3 font-bold text-rose-600">
                                                        Rs. {{ number_format($adv->total_balance, 2) }}
                                                    </td>
                                                    <td class="py-2 px-3 text-center">
                                                        <div class="flex items-center justify-center gap-1">
                                                            <!-- Edit Button -->
                                                            <button type="button" 
                                                                    @click="openEditModal({
                                                                        id: {{ $adv->id }},
                                                                        date: '{{ $adv->advance_date->format('Y-m-d') }}',
                                                                        voucher: '{{ $adv->voucher_no }}',
                                                                        amount: '{{ $adv->amount }}',
                                                                        interest: '{{ $adv->interest_rate }}',
                                                                        mode: '{{ $adv->payment_mode }}',
                                                                        remark: '{{ addslashes($adv->notes ?? '') }}'
                                                                    })"
                                                                    title="Edit Voucher"
                                                                    class="w-6 h-6 rounded bg-blue-50 text-blue-600 hover:bg-blue-100 flex items-center justify-center">
                                                                <i data-lucide="edit-3" class="w-3 h-3"></i>
                                                            </button>

                                                            <!-- Delete Button -->
                                                            <form action="{{ route('advances.destroy', $adv) }}" method="POST" class="inline" onsubmit="return confirm('Delete advance voucher #{{ $adv->voucher_no }}?');">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button type="submit" title="Delete" class="w-6 h-6 rounded bg-rose-50 text-rose-600 hover:bg-rose-100 flex items-center justify-center">
                                                                    <i data-lucide="trash-2" class="w-3 h-3"></i>
                                                                </button>
                                                            </form>
                                                        </div>
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="6" class="py-3 text-center text-slate-400">No advance vouchers on record.</td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12 text-center text-slate-400">
                                <div class="flex flex-col items-center justify-center">
                                    <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mb-2">
                                        <i data-lucide="hand-coins" class="w-6 h-6"></i>
                                    </div>
                                    <span class="text-sm font-semibold text-slate-600">No farmer advances found.</span>
                                    <p class="text-xs text-slate-400 mt-0.5">Click "+ Add New Advance" to issue advances to suppliers.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($farmers->total() > 0)
            <div class="p-4 border-t border-slate-100">
                {{ $farmers->links() }}
            </div>
        @endif
    </div>

    <!-- ============================================================== -->
    <!-- IN-PAGE POPUP MODAL: ADD NEW ADVANCE                           -->
    <!-- Matching Reference media_1791384816027.png in Our Theme        -->
    <!-- ============================================================== -->
    <div x-show="showCreateModal" 
         x-cloak 
         class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 overflow-y-auto"
         @keydown.escape.window="showCreateModal = false">

        <div class="bg-white rounded-2xl max-w-xl w-full p-6 shadow-2xl border border-slate-100 relative my-6"
             @click.away="showCreateModal = false">

            <!-- Modal Header matching screenshot -->
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                        <i data-lucide="plus-circle" class="w-4 h-4"></i>
                    </div>
                    <h3 class="text-sm font-bold text-slate-900">Add New Advance / नया अग्रिम जोड़ें</h3>
                </div>
                <button type="button" @click="showCreateModal = false" class="w-7 h-7 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center transition">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <!-- Form matching exact fields in media_1791384816027.png -->
            <form action="{{ route('advances.store') }}" method="POST" @submit.prevent="submitCreateForm($event)" class="mt-4 space-y-4">
                @csrf

                <div x-show="farmerError" x-cloak class="px-3 py-2 bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold rounded-lg">
                    <span x-text="farmerError"></span>
                </div>

                <!-- Row 1: Farmer, Date, Amount -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <!-- Searchable Farmer Dropdown -->
                    <div class="relative" @click.away="farmerDropdownOpen = false">
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Farmer <span class="text-rose-500">*</span></label>
                        <input type="hidden" name="farmer_id" :value="form.farmer_id">

                        <div @click="toggleFarmerDropdown()"
                             class="w-full min-h-[34px] px-3 py-1.5 text-xs bg-white border rounded-lg flex items-center justify-between cursor-pointer transition select-none"
                             :class="farmerDropdownOpen ? 'border-emerald-500 ring-1 ring-emerald-500' : 'border-slate-200 hover:border-slate-300'">
                            <span class="truncate" :class="form.farmer_id ? 'text-slate-900 font-semibold' : 'text-slate-400'" x-text="selectedFarmerLabel || 'Select / Search Farmer'"></span>
                            <div class="flex items-center gap-1 shrink-0 ml-1.5">
                                <button type="button" x-show="form.farmer_id" @click.stop="form.farmer_id = ''; farmerSearch = '';" title="Clear" class="text-slate-400 hover:text-rose-500 p-0.5 rounded">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                </button>
                                <svg class="w-3.5 h-3.5 text-slate-400 transition-transform duration-150" :class="farmerDropdownOpen ? 'rotate-180 text-emerald-600' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                </svg>
                            </div>
                        </div>

                        <div x-show="farmerDropdownOpen" x-cloak x-transition.opacity.duration.150ms
                             class="absolute left-0 right-0 sm:w-72 top-full mt-1 z-[70] bg-white border border-slate-200 rounded-xl shadow-xl overflow-hidden">
                            <div class="p-2 border-b border-slate-100 bg-slate-50/70">
                                <div class="relative">
                                    <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                                    <input type="text"
                                           x-ref="farmerSearchInput"
                                           x-model="farmerSearch"
                                           @keydown.escape.stop="farmerDropdownOpen = false"
                                           @keydown.enter.prevent="selectFirstFilteredFarmer()"
                                           placeholder="Search name, code, mobile..."
                                           class="w-full pl-8 pr-3 py-1.5 text-xs bg-white border border-slate-200 rounded-lg focus:outline-none focus:border-emerald-600 focus:ring-1 focus:ring-emerald-500">
                                </div>
                            </div>
                            <div class="max-h-56 overflow-y-auto divide-y divide-slate-50 py-1">
                                <template x-for="f in filteredFarmers" :key="f.id">
                                    <div @click="selectFarmer(f)"
                                         class="px-3 py-2 text-xs cursor-pointer transition flex items-center justify-between gap-2"
                                         :class="String(form.farmer_id) === String(f.id) ? 'bg-emerald-50 text-emerald-800 font-bold' : 'text-slate-700 hover:bg-emerald-600 hover:text-white'">
                                        <div class="min-w-0">
                                            <p class="truncate font-semibold" x-text="(f.farmer_code ? f.farmer_code + ' - ' : '') + f.name"></p>
                                            <p class="text-[10px] opacity-75 truncate" x-show="f.phone || f.village" x-text="[f.phone, f.village].filter(Boolean).join(' • ')"></p>
                                        </div>
                                        <svg x-show="String(form.farmer_id) === String(f.id)" class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                                    </div>
                                </template>
                                <div x-show="filteredFarmers.length === 0" class="px-3 py-4 text-center text-xs text-slate-400">
                                    कोई किसान नहीं मिला
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Date -->
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Date</label>
                        <input type="date" name="advance_date" x-model="form.advance_date" required
                               class="w-full px-3 py-1.5 text-xs bg-white border border-slate-200 rounded-lg focus:ring-1 focus:ring-emerald-500 focus:outline-none">
                    </div>

                    <!-- Amount -->
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Amount <span class="text-rose-500">*</span></label>
                        <input type="number" step="0.01" min="1" name="amount" x-model="form.amount" required placeholder="Enter Amount"
                               class="w-full px-3 py-1.5 text-xs font-bold bg-white border border-slate-200 rounded-lg focus:ring-1 focus:ring-emerald-500 focus:outline-none">
                    </div>
                </div>

                <!-- Row 2: Voucher, Interest Rate, Remark -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <!-- Voucher -->
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Voucher</label>
                        <input type="text" name="voucher_no" x-model="form.voucher_no" placeholder="Voucher No"
                               class="w-full px-3 py-1.5 text-xs font-mono font-bold bg-white border border-slate-200 rounded-lg focus:ring-1 focus:ring-emerald-500 focus:outline-none">
                    </div>

                    <!-- Interest Rate -->
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Interest Rate (%)</label>
                        <input type="number" step="0.01" min="0" max="100" name="interest_rate" x-model="form.interest_rate" placeholder="0"
                               class="w-full px-3 py-1.5 text-xs bg-white border border-slate-200 rounded-lg focus:ring-1 focus:ring-emerald-500 focus:outline-none">
                    </div>

                    <!-- Payment Mode -->
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Payment Mode</label>
                        <select name="payment_mode" x-model="form.payment_mode" class="w-full px-3 py-1.5 text-xs bg-white border border-slate-200 rounded-lg focus:ring-1 focus:ring-emerald-500 focus:outline-none">
                            <option value="Cash">Cash</option>
                            <option value="UPI">UPI</option>
                            <option value="Bank Transfer">Bank Transfer</option>
                            <option value="Cheque">Cheque</option>
                        </select>
                    </div>
                </div>

                <!-- Remark / Textarea matching screenshot -->
                <div>
                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">Remark</label>
                    <textarea name="remark" x-model="form.remark" rows="2" placeholder="Enter Remark e.g. -PAID BY DR"
                              class="w-full px-3 py-1.5 text-xs bg-white border border-slate-200 rounded-lg focus:ring-1 focus:ring-emerald-500 focus:outline-none"></textarea>
                </div>

                <!-- Modal Actions matching reference: Reset & Save -->
                <div class="flex items-center justify-between pt-3 border-t border-slate-100">
                    <button type="button" @click="resetForm()" class="px-3.5 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-xl transition">
                        Reset
                    </button>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="showCreateModal = false" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-xl transition">
                            Cancel
                        </button>
                        <button type="submit" class="px-5 py-2 text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 rounded-xl shadow-xs transition flex items-center gap-1.5">
                            <i data-lucide="check" class="w-4 h-4"></i>
                            <span>Save</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- ============================================================== -->
    <!-- IN-PAGE POPUP MODAL: RECEIVE ADVANCE PAYMENT                   -->
    <!-- Matching Reference media_1791384875810.png in Our Theme        -->
    <!-- ============================================================== -->
    <div x-show="showReceiveModal" 
         x-cloak 
         class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 overflow-y-auto"
         @keydown.escape.window="showReceiveModal = false">

        <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-slate-100 relative my-6"
             @click.away="showReceiveModal = false">

            <!-- Modal Header matching screenshot -->
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center">
                        <i data-lucide="arrow-down-left" class="w-4 h-4"></i>
                    </div>
                    <h3 class="text-sm font-bold text-slate-900">Receive Advance Payment / अग्रिम भुगतान प्राप्त करें</h3>
                </div>
                <button type="button" @click="showReceiveModal = false" class="w-7 h-7 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center transition">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <!-- Form matching exact fields in media_1791384875810.png -->
            <form action="{{ route('advances.receive') }}" method="POST" class="mt-4 space-y-4">
                @csrf

                <!-- Row 1: Advance & Receive Amount -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <!-- Advance Selection -->
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Advance <span class="text-rose-500">*</span></label>
                        <select name="advance_id" x-model="receiveForm.advance_id" required class="w-full px-3 py-1.5 text-xs bg-white border border-slate-200 rounded-lg focus:ring-1 focus:ring-emerald-500 focus:outline-none">
                            <option value="">Select Advance</option>
                            @foreach($activeAdvances as $adv)
                                <option value="{{ $adv->id }}">
                                    {{ $adv->farmer->name }} (Voucher #{{ $adv->voucher_no }} - Dues: ₹{{ number_format($adv->total_balance, 2) }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Receive Amount -->
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Receive Amount <span class="text-rose-500">*</span></label>
                        <input type="number" step="0.01" min="0.01" name="receive_amount" x-model="receiveForm.receive_amount" required placeholder="Enter Receive Amount"
                               class="w-full px-3 py-1.5 text-xs font-bold bg-white border border-slate-200 rounded-lg focus:ring-1 focus:ring-emerald-500 focus:outline-none">
                    </div>
                </div>

                <!-- Row 2: Payment Mode & Date -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <!-- Payment Mode -->
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Payment Mode <span class="text-rose-500">*</span></label>
                        <select name="payment_mode" x-model="receiveForm.payment_mode" class="w-full px-3 py-1.5 text-xs bg-white border border-slate-200 rounded-lg focus:ring-1 focus:ring-emerald-500 focus:outline-none">
                            <option value="Cash">Cash</option>
                            <option value="UPI">UPI</option>
                            <option value="Bank Transfer">Bank Transfer</option>
                            <option value="Cheque">Cheque</option>
                        </select>
                    </div>

                    <!-- Repayment Date -->
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Date</label>
                        <input type="date" name="repayment_date" x-model="receiveForm.repayment_date"
                               class="w-full px-3 py-1.5 text-xs bg-white border border-slate-200 rounded-lg focus:ring-1 focus:ring-emerald-500 focus:outline-none">
                    </div>
                </div>

                <!-- Remark -->
                <div>
                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">Remark</label>
                    <textarea name="remark" x-model="receiveForm.remark" rows="2" placeholder="Enter Remark / payment notes"
                              class="w-full px-3 py-1.5 text-xs bg-white border border-slate-200 rounded-lg focus:ring-1 focus:ring-emerald-500 focus:outline-none"></textarea>
                </div>

                <!-- Modal Actions matching reference: Cancel & Receive -->
                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" @click="showReceiveModal = false" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-xl transition">
                        Cancel
                    </button>
                    <button type="submit" class="px-5 py-2 text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 rounded-xl shadow-xs transition flex items-center gap-1.5">
                        <i data-lucide="check" class="w-4 h-4"></i>
                        <span>Receive</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ============================================================== -->
    <!-- IN-PAGE POPUP MODAL: IMPORT ADVANCE                            -->
    <!-- Matching Reference media_1791384860249.png in Our Theme        -->
    <!-- ============================================================== -->
    <div x-show="showImportModal" 
         x-cloak 
         class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 overflow-y-auto"
         @keydown.escape.window="showImportModal = false">

        <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-slate-100 relative my-6"
             @click.away="showImportModal = false">

            <!-- Modal Header -->
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center">
                        <i data-lucide="file-spreadsheet" class="w-4 h-4"></i>
                    </div>
                    <h3 class="text-sm font-bold text-slate-900">Import Advance / बल्क अग्रिम आयात</h3>
                </div>
                <button type="button" @click="showImportModal = false" class="w-7 h-7 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center transition">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <!-- Modal Form matching media_1791384860249.png -->
            <form action="{{ route('advances.import') }}" method="POST" enctype="multipart/form-data" class="mt-4 space-y-4">
                @csrf
                <div class="p-6 border-2 border-dashed border-emerald-200 rounded-2xl bg-emerald-50/30 text-center space-y-3">
                    <div class="w-12 h-12 mx-auto rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center">
                        <i data-lucide="cloud-upload" class="w-6 h-6"></i>
                    </div>
                    <h4 class="text-xs font-bold text-slate-800">Select Advance CSV File</h4>
                    
                    <div class="max-w-xs mx-auto">
                        <input type="file" name="file" required accept=".csv,text/csv"
                               class="w-full text-xs text-slate-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-emerald-600 file:text-white hover:file:bg-emerald-700 bg-white border border-slate-200 rounded-lg p-1">
                    </div>

                    <div class="pt-2">
                        <a href="{{ route('advances.sample-template') }}" class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-emerald-700 hover:text-emerald-800 underline">
                            <i data-lucide="download" class="w-3.5 h-3.5"></i>
                            <span>Download Sample</span>
                        </a>
                    </div>
                </div>

                <!-- Modal Actions -->
                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" @click="showImportModal = false" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-xl transition">
                        Cancel
                    </button>
                    <button type="submit" class="px-5 py-2 text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 rounded-xl shadow-xs transition flex items-center gap-1.5">
                        <i data-lucide="upload" class="w-4 h-4"></i>
                        <span>Upload & Import</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ============================================================== -->
    <!-- IN-PAGE POPUP MODAL: EDIT ADVANCE                              -->
    <!-- ============================================================== -->
    <div x-show="showEditModal" 
         x-cloak 
         class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 overflow-y-auto"
         @keydown.escape.window="showEditModal = false">

        <div class="bg-white rounded-2xl max-w-xl w-full p-6 shadow-2xl border border-slate-100 relative my-6"
             @click.away="showEditModal = false">

            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h3 class="text-sm font-bold text-slate-900">Edit Advance Voucher</h3>
                <button type="button" @click="showEditModal = false" class="w-7 h-7 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center transition">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <form :action="'/advances/' + editForm.id" method="POST" class="mt-4 space-y-4">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Date</label>
                        <input type="date" name="advance_date" x-model="editForm.date" required class="w-full px-3 py-1.5 text-xs bg-white border border-slate-200 rounded-lg">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Voucher No</label>
                        <input type="text" name="voucher_no" x-model="editForm.voucher" class="w-full px-3 py-1.5 text-xs font-mono font-bold bg-white border border-slate-200 rounded-lg">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Amount</label>
                        <input type="number" step="0.01" name="amount" x-model="editForm.amount" required class="w-full px-3 py-1.5 text-xs font-bold bg-white border border-slate-200 rounded-lg">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Payment Mode</label>
                        <select name="payment_mode" x-model="editForm.mode" class="w-full px-3 py-1.5 text-xs bg-white border border-slate-200 rounded-lg">
                            <option value="Cash">Cash</option>
                            <option value="UPI">UPI</option>
                            <option value="Bank Transfer">Bank Transfer</option>
                            <option value="Cheque">Cheque</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Interest Rate (%)</label>
                        <input type="number" step="0.01" name="interest_rate" x-model="editForm.interest" class="w-full px-3 py-1.5 text-xs bg-white border border-slate-200 rounded-lg">
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">Remark</label>
                    <textarea name="remark" x-model="editForm.remark" rows="2" class="w-full px-3 py-1.5 text-xs bg-white border border-slate-200 rounded-lg"></textarea>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" @click="showEditModal = false" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-xl transition">
                        Cancel
                    </button>
                    <button type="submit" class="px-5 py-2 text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 rounded-xl shadow-xs transition">
                        Update Advance
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>

<!-- Extra Information Modal (Matching Images 1, 2, 3) -->
<div id="advExtraInfoModal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4 hidden" style="z-index: 99999 !important;">
    <div class="bg-white rounded-2xl max-w-sm w-full shadow-2xl border border-slate-200 overflow-hidden" onclick="event.stopPropagation()">
        <!-- Header: #98d8c8 mint/teal -->
        <div class="px-5 py-3.5 flex items-center justify-between" style="background-color: #98d8c8;">
            <h3 class="text-sm font-bold text-slate-800 tracking-wide">Extra Information</h3>
            <button type="button" onclick="closeFarmerInstallmentModal()" class="text-slate-600 hover:text-slate-900 font-bold text-lg leading-none">
                &times;
            </button>
        </div>

        <!-- Body -->
        <div class="p-5 space-y-4 text-xs">
            <div class="flex items-center justify-between gap-4">
                <span class="font-bold text-slate-700">Name :</span>
                <span class="font-bold text-slate-900">Installment</span>
            </div>

            <div class="flex items-center justify-between gap-4">
                <label class="font-bold text-slate-700">Deduction Type :</label>
                <select id="advModalDeductionType" onchange="toggleAdvModalAmountField()" class="w-36 px-2.5 py-1.5 border border-slate-300 rounded-lg bg-white font-medium text-slate-800 outline-none focus:ring-1 focus:ring-teal-500">
                    <option value="Auto">Auto</option>
                    <option value="DeductionOff">DeductionOff</option>
                    <option value="Fixed">Fixed</option>
                </select>
            </div>

            <div id="advModalAmountRow" class="flex items-center justify-between gap-4">
                <label class="font-bold text-slate-700">Amount :</label>
                <input type="number" step="0.01" min="0" id="advModalAmountInput" placeholder="0.00" class="w-36 px-2.5 py-1.5 border border-slate-300 rounded-lg bg-white font-mono font-bold text-slate-900 outline-none focus:ring-1 focus:ring-teal-500">
            </div>
        </div>

        <!-- Footer Buttons: No (grey) and Save (teal #388e7e) -->
        <div class="p-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-2.5">
            <button type="button" onclick="closeFarmerInstallmentModal()" class="px-4 py-1.5 bg-slate-300 hover:bg-slate-400 text-slate-800 font-bold text-xs rounded-lg transition">
                No
            </button>
            <button type="button" onclick="saveFarmerInstallmentModal()" id="advModalSaveBtn" class="px-5 py-1.5 text-white font-bold text-xs rounded-lg shadow-xs transition" style="background-color: #388e7e;">
                Save
            </button>
        </div>
    </div>
</div>

<script>
let currentFarmerInstallmentId = null;

function openFarmerInstallmentModal(farmerId, farmerName, deductionType, amount) {
    currentFarmerInstallmentId = farmerId;
    document.getElementById('advModalDeductionType').value = deductionType || 'Fixed';
    document.getElementById('advModalAmountInput').value = amount > 0 ? parseFloat(amount).toFixed(2) : '0.00';
    toggleAdvModalAmountField();
    document.getElementById('advExtraInfoModal').classList.remove('hidden');
}

function closeFarmerInstallmentModal() {
    document.getElementById('advExtraInfoModal').classList.add('hidden');
    currentFarmerInstallmentId = null;
}

function toggleAdvModalAmountField() {
    const type = document.getElementById('advModalDeductionType').value;
    const row = document.getElementById('advModalAmountRow');
    if (type === 'Fixed') {
        row.style.display = 'flex';
    } else {
        row.style.display = 'none';
    }
}

function saveFarmerInstallmentModal() {
    if (!currentFarmerInstallmentId) return;

    const btn = document.getElementById('advModalSaveBtn');
    const originalText = btn.textContent;
    btn.textContent = 'Saving...';
    btn.disabled = true;

    const type = document.getElementById('advModalDeductionType').value;
    const amount = parseFloat(document.getElementById('advModalAmountInput').value) || 0;

    fetch(`/farmers/${currentFarmerInstallmentId}/installment`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            deduction_type: type,
            installment: amount
        })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            const displayEl = document.getElementById('adv-inst-' + currentFarmerInstallmentId);
            if (displayEl) {
                displayEl.textContent = data.display_text;
            }
            closeFarmerInstallmentModal();
        } else {
            alert('Failed to save installment preference.');
        }
    })
    .catch(err => {
        alert('Network error while saving installment preference.');
    })
    .finally(() => {
        btn.textContent = originalText;
        btn.disabled = false;
    });
}
</script>

@php
    $farmersJsonList = $allFarmers->map(fn($f) => [
        'id' => $f->id,
        'farmer_code' => $f->farmer_code ?? '',
        'name' => $f->name ?? '',
        'phone' => $f->phone ?? '',
        'village' => $f->village ?? '',
    ])->values();
@endphp
<script>
function advanceManager() {
    return {
        showCreateModal: false,
        showReceiveModal: false,
        showImportModal: false,
        showEditModal: false,
        farmerDropdownOpen: false,
        farmerSearch: '',
        farmerError: '',
        farmersList: @json($farmersJsonList),

        expandedRows: [],

        get filteredFarmers() {
            const q = (this.farmerSearch || '').trim().toLowerCase();
            if (!q) return this.farmersList;
            return this.farmersList.filter(f =>
                (f.name || '').toLowerCase().includes(q)
                || (f.farmer_code || '').toLowerCase().includes(q)
                || (f.phone || '').toLowerCase().includes(q)
                || (f.village || '').toLowerCase().includes(q)
            );
        },

        get selectedFarmerLabel() {
            if (!this.form.farmer_id) return '';
            const f = this.farmersList.find(item => String(item.id) === String(this.form.farmer_id));
            return f ? ((f.farmer_code ? f.farmer_code + ' - ' : '') + f.name) : '';
        },

        toggleFarmerDropdown() {
            this.farmerDropdownOpen = !this.farmerDropdownOpen;
            this.farmerError = '';
            if (this.farmerDropdownOpen) {
                this.farmerSearch = '';
                this.$nextTick(() => {
                    if (this.$refs.farmerSearchInput) this.$refs.farmerSearchInput.focus();
                });
            }
        },

        selectFarmer(f) {
            this.form.farmer_id = String(f.id);
            this.farmerDropdownOpen = false;
            this.farmerSearch = '';
            this.farmerError = '';
        },

        selectFirstFilteredFarmer() {
            if (this.filteredFarmers.length > 0) {
                this.selectFarmer(this.filteredFarmers[0]);
            }
        },

        submitCreateForm(e) {
            this.farmerError = '';
            if (!this.form.farmer_id) {
                this.farmerError = 'कृपया सूची से Farmer चुनें।';
                this.farmerDropdownOpen = true;
                this.$nextTick(() => {
                    if (this.$refs.farmerSearchInput) this.$refs.farmerSearchInput.focus();
                });
                return;
            }
            e.target.submit();
        },

        form: {
            farmer_id: '',
            advance_date: new Date().toISOString().split('T')[0],
            amount: '',
            voucher_no: '{{ $nextVoucher }}',
            interest_rate: '0',
            payment_mode: 'Cash',
            remark: '-PAID BY DR'
        },

        receiveForm: {
            advance_id: '',
            receive_amount: '',
            payment_mode: 'Cash',
            repayment_date: new Date().toISOString().split('T')[0],
            remark: 'Advance payment received'
        },

        editForm: {
            id: null,
            date: '',
            voucher: '',
            amount: '',
            interest: '',
            mode: 'Cash',
            remark: ''
        },

        toggleExpand(farmerId) {
            if (this.expandedRows.includes(farmerId)) {
                this.expandedRows = this.expandedRows.filter(id => id !== farmerId);
            } else {
                this.expandedRows.push(farmerId);
            }
            this.$nextTick(() => {
                if (window.lucide) window.lucide.createIcons();
            });
        },

        openCreateModal() {
            this.resetForm();
            this.farmerDropdownOpen = false;
            this.farmerSearch = '';
            this.farmerError = '';
            this.showCreateModal = true;
            this.$nextTick(() => {
                if (window.lucide) window.lucide.createIcons();
            });
        },

        openReceiveModal() {
            this.showReceiveModal = true;
            this.$nextTick(() => {
                if (window.lucide) window.lucide.createIcons();
            });
        },

        openEditModal(adv) {
            this.editForm = { ...adv };
            this.showEditModal = true;
            this.$nextTick(() => {
                if (window.lucide) window.lucide.createIcons();
            });
        },

        resetForm() {
            this.form = {
                farmer_id: '',
                advance_date: new Date().toISOString().split('T')[0],
                amount: '',
                voucher_no: '{{ $nextVoucher }}',
                interest_rate: '0',
                payment_mode: 'Cash',
                remark: '-PAID BY DR'
            };
        }
    };
}
</script>
@endsection
