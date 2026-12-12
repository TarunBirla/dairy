@extends('layouts.app')

@section('title', 'Farmer Invoices')
@section('breadcrumb', 'Farmer Invoices')
@section('header_title', 'Farmer Invoices & Billing')

@section('header_action')
    <div class="flex flex-wrap items-center gap-2">
        <!-- Bank Payment Print Button -->
        <a href="{{ route('farmer-invoices.bank-payment-print', ['start_date' => $startDate, 'end_date' => $endDate]) }}" target="_blank" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs font-semibold rounded-xl shadow-xs transition">
            <i data-lucide="printer" class="w-4 h-4 text-emerald-600"></i>
            <span>Bank Payment Print</span>
        </a>

        <!-- Download Excel / CSV Button -->
        <a href="{{ route('farmer-invoices.export-excel', ['start_date' => $startDate, 'end_date' => $endDate]) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs font-semibold rounded-xl shadow-xs transition">
            <i data-lucide="file-spreadsheet" class="w-4 h-4 text-emerald-600"></i>
            <span>Download Excel</span>
        </a>

        <!-- Generate Invoice Button -->
        <button type="button" onclick="openGenerateModal()" class="inline-flex items-center gap-1.5 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-xl shadow-xs transition cursor-pointer">
            <i data-lucide="plus-circle" class="w-4 h-4"></i>
            <span>Generate Invoice</span>
        </button>
    </div>
@endsection

@section('content')
<div class="space-y-5">

    @if(session('success'))
        <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-xl bg-emerald-100 flex items-center justify-center text-emerald-600 shrink-0">
                    <i data-lucide="check-circle" class="w-4 h-4"></i>
                </div>
                <span class="text-xs font-semibold">{{ session('success') }}</span>
            </div>
            <button onclick="this.parentElement.remove()" class="text-slate-400 hover:text-slate-600">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>
    @endif

    @if(session('error'))
        <div class="p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-xl bg-rose-100 flex items-center justify-center text-rose-600 shrink-0">
                    <i data-lucide="alert-triangle" class="w-4 h-4"></i>
                </div>
                <span class="text-xs font-semibold">{{ session('error') }}</span>
            </div>
            <button onclick="this.parentElement.remove()" class="text-slate-400 hover:text-slate-600">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>
    @endif

    <!-- Top Filter Bar -->
    <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-xs">
        <form method="GET" action="{{ route('farmer-invoices.index') }}" class="flex flex-wrap items-end gap-3.5">
            <input type="hidden" name="status_tab" value="{{ $statusTab }}">
            <div x-data="{
                     iso: '{{ $startDate }}',
                     disp: '{{ \Carbon\Carbon::parse($startDate)->format('d/m/y') }}',
                     toDisp(v) { if (!v || !/^\d{4}-\d{2}-\d{2}$/.test(v)) return ''; const p = v.split('-'); return p[2]+'/'+p[1]+'/'+p[0].slice(-2); },
                     onDisp() {
                         const m = this.disp.match(/^(\d{2})\/(\d{2})\/(\d{2,4})$/);
                         if (m) this.iso = (m[3].length === 2 ? '20' + m[3] : m[3])+'-'+m[2]+'-'+m[1];
                     }
                 }">
                <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Start Date</label>
                <div class="relative flex items-center">
                    <input type="hidden" name="start_date" :value="iso">
                    <input type="text" x-model="disp" @input="onDisp()" @blur="disp = toDisp(iso)" placeholder="DD/MM/YY" maxlength="8"
                           class="w-36 pl-3 pr-8 py-2 text-xs border border-slate-200 rounded-xl bg-slate-50 focus:bg-white focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none font-medium text-slate-700">
                    <button type="button" @click="$refs.pkStart.showPicker ? $refs.pkStart.showPicker() : $refs.pkStart.click()" class="absolute right-2.5 text-slate-400 hover:text-emerald-600 cursor-pointer" tabindex="-1">
                        <i data-lucide="calendar" class="w-3.5 h-3.5"></i>
                    </button>
                    <input type="date" x-ref="pkStart" x-model="iso" @change="disp = toDisp(iso)" class="sr-only" tabindex="-1">
                </div>
            </div>

            <div x-data="{
                     iso: '{{ $endDate }}',
                     disp: '{{ \Carbon\Carbon::parse($endDate)->format('d/m/y') }}',
                     toDisp(v) { if (!v || !/^\d{4}-\d{2}-\d{2}$/.test(v)) return ''; const p = v.split('-'); return p[2]+'/'+p[1]+'/'+p[0].slice(-2); },
                     onDisp() {
                         const m = this.disp.match(/^(\d{2})\/(\d{2})\/(\d{2,4})$/);
                         if (m) this.iso = (m[3].length === 2 ? '20' + m[3] : m[3])+'-'+m[2]+'-'+m[1];
                     }
                 }">
                <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">End Date</label>
                <div class="relative flex items-center">
                    <input type="hidden" name="end_date" :value="iso">
                    <input type="text" x-model="disp" @input="onDisp()" @blur="disp = toDisp(iso)" placeholder="DD/MM/YY" maxlength="8"
                           class="w-36 pl-3 pr-8 py-2 text-xs border border-slate-200 rounded-xl bg-slate-50 focus:bg-white focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none font-medium text-slate-700">
                    <button type="button" @click="$refs.pkEnd.showPicker ? $refs.pkEnd.showPicker() : $refs.pkEnd.click()" class="absolute right-2.5 text-slate-400 hover:text-emerald-600 cursor-pointer" tabindex="-1">
                        <i data-lucide="calendar" class="w-3.5 h-3.5"></i>
                    </button>
                    <input type="date" x-ref="pkEnd" x-model="iso" @change="disp = toDisp(iso)" class="sr-only" tabindex="-1">
                </div>
            </div>

            <div class="min-w-[200px] flex-1 sm:flex-initial">
                <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Search Farmer</label>
                <div class="relative">
                    <input type="text" name="farmer_search" value="{{ $farmerSearch }}" placeholder="Name, Code, Phone..." class="w-full pl-9 pr-3 py-2 text-xs border border-slate-200 rounded-xl bg-slate-50 focus:bg-white focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none">
                    <i data-lucide="user" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-2.5"></i>
                </div>
            </div>

            <div class="min-w-[160px]">
                <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Invoice / Bill #</label>
                <div class="relative">
                    <input type="text" name="invoice_search" value="{{ $invoiceSearch }}" placeholder="BILL-0101..." class="w-full pl-9 pr-3 py-2 text-xs border border-slate-200 rounded-xl bg-slate-50 focus:bg-white focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none">
                    <i data-lucide="hash" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-2.5"></i>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-xs transition flex items-center gap-1.5 h-[38px] cursor-pointer">
                    <i data-lucide="filter" class="w-3.5 h-3.5"></i>
                    <span>Apply Filter</span>
                </button>
                <a href="{{ route('farmer-invoices.index') }}" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-semibold rounded-xl transition h-[38px] flex items-center">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Status Workflow Tabs: Pending Invoices vs Generated Invoices -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-200 pb-3">
        <div class="flex items-center gap-2">
            <a href="{{ route('farmer-invoices.index', ['start_date' => $startDate, 'end_date' => $endDate, 'farmer_search' => $farmerSearch, 'invoice_search' => $invoiceSearch, 'status_tab' => 'pending']) }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold transition {{ $statusTab === 'pending' ? 'bg-amber-500 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
                <i data-lucide="clock" class="w-4 h-4"></i>
                <span>Pending Invoices (Review & Verify)</span>
                <span class="px-2 py-0.5 rounded-full text-[11px] font-extrabold {{ $statusTab === 'pending' ? 'bg-white text-amber-700' : 'bg-amber-100 text-amber-800' }}">
                    {{ $pendingCount }}
                </span>
            </a>

            <a href="{{ route('farmer-invoices.index', ['start_date' => $startDate, 'end_date' => $endDate, 'farmer_search' => $farmerSearch, 'invoice_search' => $invoiceSearch, 'status_tab' => 'generated']) }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold transition {{ $statusTab === 'generated' ? 'bg-emerald-600 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
                <i data-lucide="check-circle-2" class="w-4 h-4"></i>
                <span>Generated Invoices (Finalized)</span>
                <span class="px-2 py-0.5 rounded-full text-[11px] font-extrabold {{ $statusTab === 'generated' ? 'bg-white text-emerald-700' : 'bg-emerald-100 text-emerald-800' }}">
                    {{ $generatedCount }}
                </span>
            </a>
        </div>

        <!-- Quick Review All Button when invoices exist (Pending tab only) -->
        @if(count($allTabIds) > 0 && $statusTab === 'pending')
            <div class="flex items-center gap-2">
                <button type="button" onclick="openReviewAllInTab()"
                        class="inline-flex items-center gap-1.5 px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold rounded-xl shadow-xs transition cursor-pointer">
                    <i data-lucide="sliders-horizontal" class="w-3.5 h-3.5 text-emerald-400"></i>
                    <span>Review & Verify All Pending (1 / {{ count($allTabIds) }})</span>
                </button>
            </div>
        @elseif($statusTab === 'generated')
            <div class="flex items-center gap-2">
                <a href="{{ route('settlements.index', ['tab' => 'pending', 'start_date' => $startDate, 'end_date' => $endDate]) }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-xs transition">
                    <i data-lucide="credit-card" class="w-3.5 h-3.5 text-white"></i>
                    <span>Farmer Settlements (भुगतान सेटल करें) &rarr;</span>
                </a>
            </div>
        @endif
    </div>

    <!-- Bulk Selection Action Bar (Shown when 1 or more checkboxes are checked) -->
    <div id="bulkActionBar" class="hidden bg-slate-900 text-white p-3.5 px-5 rounded-2xl shadow-lg flex flex-wrap items-center justify-between gap-4 transition-all duration-200">
        <div class="flex items-center gap-3">
            <span class="w-6 h-6 rounded-full bg-emerald-500 text-white text-xs font-bold flex items-center justify-center" id="selectedCountBadge">0</span>
            <span class="text-xs font-semibold text-slate-200">Selected: <b id="selectedCountText" class="text-white">0</b></span>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if($statusTab === 'pending')
                <!-- Step-by-Step 1-by-1 Review & Modify Selected (Pending Only) -->
                <button type="button" onclick="openReviewSelected()" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold rounded-xl transition cursor-pointer shadow-xs">
                    <i data-lucide="file-Edit" class="w-3.5 h-3.5"></i>
                    <span>Review & Modify Selected (<span id="selectedReviewBtnCount">0</span>) One-by-One</span>
                </button>

                <!-- Direct Bulk Approve to Generated -->
                <button type="button" onclick="submitBulkApprove()" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl transition cursor-pointer">
                    <i data-lucide="check-check" class="w-3.5 h-3.5"></i>
                    <span>Approve & Generate Selected</span>
                </button>
            @endif

            <button type="button" onclick="printSelectedBankSheet()" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-slate-700 hover:bg-slate-600 text-white text-xs font-bold rounded-xl transition cursor-pointer">
                <i data-lucide="printer" class="w-3.5 h-3.5"></i>
                <span>Bank Payment Print</span>
            </button>
            <button type="button" onclick="submitBulkDelete()" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-xl transition cursor-pointer">
                <i data-lucide="{{ $statusTab === 'pending' ? 'trash-2' : 'undo-2' }}" class="w-3.5 h-3.5"></i>
                <span>{{ $statusTab === 'pending' ? 'Delete Selected' : 'Delete (Revert to Pending) Selected' }}</span>
            </button>
            <button type="button" onclick="deselectAll()" class="px-2.5 py-1.5 text-xs text-slate-400 hover:text-white transition cursor-pointer">
                Deselect
            </button>
        </div>
    </div>

    <!-- Farmer Invoices Grouped Table Card matching Reference Screenshot -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3 bg-slate-50/50">
            <div class="flex items-center gap-3">
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 flex items-center gap-2">
                        @if($statusTab === 'pending')
                            <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                            <span>List of Projected / Pending Invoices ({{ $pendingCount }})</span>
                        @else
                            <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                            <span>List of Generated Invoices ({{ $generatedCount }})</span>
                        @endif
                    </h3>
                    <p class="text-[11px] text-slate-500 mt-0.5">
                        Date Range: <span class="font-bold text-slate-700">{{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }} - {{ \Carbon\Carbon::parse($endDate)->format('d/m/Y') }}</span>
                    </p>
                </div>
            </div>

            <div class="text-xs font-bold text-slate-600">
                (Projected Invoice Selected: <span id="headerSelectedCounter" class="text-emerald-700">0</span>)
            </div>

            <div class="text-[11px] text-slate-500 flex items-center gap-2">
                <span>Showing {{ $invoices->firstItem() ?? 0 }}-{{ $invoices->lastItem() ?? 0 }} of {{ $invoices->total() }}</span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <!-- Top Tier Header -->
                    <tr class="bg-slate-100/80 text-slate-700 font-bold border-b border-slate-200 uppercase tracking-wider text-[10px]">
                        <th class="py-2.5 px-3 text-center border-r border-slate-200 w-10">
                            <input type="checkbox" id="selectAllCheckbox" onchange="toggleSelectAll(this)" class="w-4 h-4 rounded text-emerald-600 focus:ring-emerald-500 border-slate-300 cursor-pointer">
                        </th>
                        <th colspan="2" class="py-2.5 px-3 border-r border-slate-200 text-center bg-slate-100">Farmer Info</th>
                        <th class="py-2.5 px-3 border-r border-slate-200 text-center bg-sky-50 text-sky-900">Milks</th>
                        <th colspan="{{ 4 + count($dynamicDeductionColumns ?? []) }}" class="py-2.5 px-3 border-r border-slate-200 text-center bg-rose-50 text-rose-900">Deduction</th>
                        <th colspan="4" class="py-2.5 px-3 border-r border-slate-200 text-center bg-amber-50 text-amber-900">Credit</th>
                        <th colspan="4" class="py-2.5 px-3 border-r border-slate-200 text-center bg-emerald-50 text-emerald-900">Payment</th>
                        <th class="py-2.5 px-3 text-center">Actions</th>
                    </tr>

                    <!-- Sub Tier Header -->
                    <tr class="bg-slate-50 text-slate-600 font-semibold border-b border-slate-200 text-[11px]">
                        <th class="py-2.5 px-3 text-center border-r border-slate-100">#</th>
                        <th class="py-2.5 px-3 border-r border-slate-100">Code</th>
                        <th class="py-2.5 px-3 border-r border-slate-100 min-w-[140px]">Name</th>
                        <th class="py-2.5 px-3 border-r border-slate-100 text-right bg-sky-50/50">Quantity (L)</th>
                        <th class="py-2.5 px-3 border-r border-slate-100 text-right bg-rose-50/30">Stationary</th>
                        <th class="py-2.5 px-3 border-r border-slate-100 text-right bg-rose-50/30">Feed</th>
                        <th class="py-2.5 px-3 border-r border-slate-100 text-right bg-rose-50/30">Advance</th>
                        @foreach($dynamicDeductionColumns ?? [] as $dCol)
                            <th class="py-2.5 px-3 border-r border-slate-100 text-right bg-rose-50/30">{{ $dCol['name'] }}</th>
                        @endforeach
                        <th class="py-2.5 px-3 border-r border-slate-100 text-right bg-rose-100/50 font-bold text-rose-800">Total Deduction (A)</th>
                        <th class="py-2.5 px-3 border-r border-slate-100 text-right bg-amber-50/20">Transport</th>
                        <th class="py-2.5 px-3 border-r border-slate-100 text-right bg-amber-50/20">Subsidy</th>
                        <th class="py-2.5 px-3 border-r border-slate-100 text-right bg-amber-50/20">Incentive</th>
                        <th class="py-2.5 px-3 border-r border-slate-100 text-right bg-amber-50/60 font-bold text-amber-800">Total Credit (B)</th>
                        <th class="py-2.5 px-3 border-r border-slate-100 text-right bg-emerald-50/30">Milk Amount (C)</th>
                        <th class="py-2.5 px-3 border-r border-slate-100 text-right bg-emerald-50/30 font-semibold text-slate-700">Total Amount (B+C)</th>
                        <th class="py-2.5 px-3 border-r border-slate-100 text-right bg-slate-50">Balance (वॉलेट शेष)</th>
                        <th class="py-2.5 px-3 border-r border-slate-100 text-right bg-emerald-100/60 font-bold text-emerald-900">Payment (B+C-A)</th>
                        <th class="py-2.5 px-3 text-center min-w-[145px]">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700 font-medium">
                    @forelse($invoices as $index => $inv)
                        <tr class="hover:bg-slate-50/80 transition-colors group" id="row-{{ $inv->id }}">
                            <td class="py-3 px-3 text-center border-r border-slate-100">
                                <input type="checkbox" value="{{ $inv->id }}" data-settled="{{ ($inv->status === 'settled' && (float)$inv->net_payment > 0) ? 'true' : 'false' }}" onchange="handleRowSelect()" class="row-checkbox w-4 h-4 rounded text-emerald-600 focus:ring-emerald-500 border-slate-300 cursor-pointer">
                            </td>
                            <td class="py-3 px-3 border-r border-slate-100 font-mono text-[11px] font-bold text-slate-800">
                                {{ $inv->farmer->farmer_code ?? '-' }}
                            </td>
                            <td class="py-3 px-3 border-r border-slate-100">
                                <div class="font-bold text-slate-900 leading-tight uppercase">{{ $inv->farmer->name ?? 'Unknown Farmer' }}</div>
                                @if(!empty($inv->farmer->phone))
                                    <div class="text-[10px] text-slate-400">{{ $inv->farmer->phone }}</div>
                                @endif
                                <div class="flex items-center gap-1.5 mt-0.5 flex-wrap">
                                    <span class="text-[9px] text-slate-400 font-mono">{{ $inv->invoice_number }}</span>
                                    @if($inv->status === 'pending')
                                        <span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-slate-100 text-slate-700 border border-slate-200">Pending</span>
                                    @elseif($inv->status === 'settled' || (float)$inv->net_payment <= 0)
                                        <span class="px-1.5 py-0.5 rounded text-[9px] font-black bg-emerald-100 text-emerald-800 border border-emerald-300 inline-flex items-center gap-1" title="Invoice Settled (Paid / Fully Deducted)">
                                            <i data-lucide="check-circle-2" class="w-2.5 h-2.5 text-emerald-700"></i>
                                            <span>Settled</span>
                                        </span>
                                    @else
                                        <span class="px-1.5 py-0.5 rounded text-[9px] font-black bg-amber-100 text-amber-800 border border-amber-300 inline-flex items-center gap-1" title="Generated - Awaiting Settlement">
                                            <i data-lucide="clock" class="w-2.5 h-2.5 text-amber-700"></i>
                                            <span>Not Settled</span>
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td data-col="total_quantity" class="py-3 px-3 border-r border-slate-100 text-right font-mono bg-sky-50/30 font-semibold text-sky-900">
                                {{ number_format($inv->total_quantity, 2) }}
                            </td>
                            <td class="py-3 px-3 border-r border-slate-100 text-right font-mono text-slate-600">
                                {{ number_format($inv->stationary_deduction, 2) }}
                            </td>
                            <td class="py-3 px-3 border-r border-slate-100 text-right font-mono text-slate-600">
                                {{ number_format($inv->feed_deduction, 2) }}
                            </td>
                            <td class="py-3 px-3 border-r border-slate-100 text-right font-mono text-slate-600">
                                {{ number_format($inv->advance_deduction, 2) }}
                            </td>
                            @foreach($dynamicDeductionColumns ?? [] as $dCol)
                                @php $dVal = (float) (($inv->dynamic_category_deductions[$dCol['code']] ?? 0)); @endphp
                                <td class="py-3 px-3 border-r border-slate-100 text-right font-mono {{ $dVal > 0 ? 'text-slate-900 font-semibold' : 'text-slate-400' }}">
                                    {{ number_format($dVal, 2) }}
                                </td>
                            @endforeach
                            <td class="py-3 px-3 border-r border-slate-100 text-right font-mono bg-rose-50/40 font-bold text-rose-700">
                                {{ number_format($inv->total_deduction, 2) }}
                            </td>
                            <td class="py-3 px-3 border-r border-slate-100 text-right font-mono text-slate-600">
                                {{ number_format($inv->transport_credit ?? 0, 2) }}
                            </td>
                            <td class="py-3 px-3 border-r border-slate-100 text-right font-mono text-slate-600">
                                {{ number_format($inv->subsidy_credit ?? 0, 2) }}
                            </td>
                            <td class="py-3 px-3 border-r border-slate-100 text-right font-mono text-slate-600">
                                {{ number_format($inv->incentive_credit ?? 0, 2) }}
                            </td>
                            <td class="py-3 px-3 border-r border-slate-100 text-right font-mono bg-amber-50/40 font-bold text-amber-700">
                                {{ number_format($inv->total_credit, 2) }}
                            </td>
                            <td data-col="milk_amount" class="py-3 px-3 border-r border-slate-100 text-right font-mono text-slate-700">
                                {{ number_format($inv->milk_amount, 2) }}
                            </td>
                            <td data-col="total_amount" class="py-3 px-3 border-r border-slate-100 text-right font-mono font-semibold text-slate-800">
                                {{ number_format($inv->total_amount, 2) }}
                            </td>
                            <td class="py-3 px-3 border-r border-slate-100 text-right font-mono">
                                @php
                                    if ($inv->status === 'pending') {
                                        $displayWalletBal = (float) (
                                            ($inv->farmer && $inv->farmer->wallet)
                                                ? $inv->farmer->wallet->balance
                                                : ($inv->closing_wallet_balance ?? $inv->previous_balance ?? 0)
                                        );
                                    } else {
                                        if ($inv->closing_wallet_balance !== null) {
                                            $displayWalletBal = (float) $inv->closing_wallet_balance;
                                        } elseif ($inv->previous_balance !== null) {
                                            $displayWalletBal = (float) $inv->previous_balance;
                                        } elseif (!empty($inv->deductions_breakdown) && is_array($inv->deductions_breakdown)) {
                                            $displayWalletBal = (float) collect($inv->deductions_breakdown)->sum('remaining_balance');
                                        } else {
                                            $displayWalletBal = (float) ($inv->farmer?->wallet?->balance ?? 0);
                                        }
                                    }
                                @endphp
                                @if($displayWalletBal > 0)
                                    <span class="px-2 py-0.5 rounded font-black text-rose-700 bg-rose-50 border border-rose-200 text-xs inline-block" title="बकाया डिडक्शन - डिडक्शन वॉलेट में शेष रहेगा">
                                        ₹{{ number_format($displayWalletBal, 2) }}
                                    </span>
                                @else
                                    <span class="text-slate-400 font-semibold text-xs">
                                        ₹0.00
                                    </span>
                                @endif
                            </td>
                            <td data-col="net_payment" class="py-3 px-3 border-r border-slate-100 text-right font-mono {{ $inv->net_payment < 0 ? 'bg-rose-50/60 font-black text-rose-700' : 'bg-emerald-50/60 font-black text-emerald-700' }} text-xs">
                                {{ $inv->net_payment < 0 ? '-₹' . number_format(abs($inv->net_payment), 2) : '₹' . number_format($inv->net_payment, 2) }}
                            </td>
                            <td class="py-3 px-3 text-center">
                                <div class="flex items-center justify-center gap-1">
                                    @if($inv->status === 'pending')
                                        <!-- Review, Modify & Verify Button (Pending Invoices Only) -->
                                        <button type="button" onclick="openReviewQueue([{{ $inv->id }}])"
                                                title="Verify, Correct & Save Invoice"
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[10px] font-bold bg-amber-500 hover:bg-amber-600 text-white shadow-2xs transition cursor-pointer">
                                            <i data-lucide="sliders-horizontal" class="w-3 h-3"></i>
                                            <span>Verify</span>
                                        </button>
                                    @elseif($inv->status === 'generated' && (float)$inv->net_payment > 0)
                                        <!-- Direct Settle Button (Takes directly to settlements page to settle payout) -->
                                        <a href="{{ route('settlements.index', ['tab' => 'pending', 'search' => $inv->invoice_number, 'auto_open' => $inv->id]) }}"
                                           title="Settle Payment (भुगतान सेटल करें)"
                                           class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[10px] font-bold bg-emerald-600 hover:bg-emerald-700 text-white shadow-2xs transition">
                                            <i data-lucide="credit-card" class="w-3 h-3"></i>
                                            <span>Settle</span>
                                        </a>
                                    @endif

                                    <!-- In-page Quick Preview Modal button (Allowed for ALL) -->
                                    <button type="button" onclick="openInvoicePreviewModal({{ $inv->id }})" title="Quick Bill Preview" class="p-1.5 text-slate-500 hover:text-emerald-700 hover:bg-emerald-50 rounded-lg transition cursor-pointer">
                                        <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                    </button>

                                    <!-- Direct Print Bill (Allowed for ALL) -->
                                    <a href="{{ route('farmer-invoices.print', $inv->id) }}" target="_blank" title="Print Bill" class="p-1.5 text-slate-500 hover:text-emerald-700 hover:bg-emerald-50 rounded-lg transition">
                                        <i data-lucide="printer" class="w-3.5 h-3.5"></i>
                                    </a>

                                    @if($inv->status === 'settled' && (float)$inv->net_payment > 0)
                                        <!-- Settled Lock Badge: Cannot delete or revert! Must delete settlement first! -->
                                        <span class="p-1.5 text-emerald-600 cursor-default" title="सेटल हो चुकी इनवॉइस डिलीट या रिवर्ट नहीं की जा सकती। यदि बदलाव करना है तो पहले इसका सेटलमेंट डिलीट करें।">
                                            <i data-lucide="lock" class="w-3.5 h-3.5"></i>
                                        </span>
                                    @else
                                        <!-- Delete / Revert Button (Only for Pending, Not Settled, or Auto-Settled Zero Invoice) -->
                                        <form method="POST" action="{{ route('farmer-invoices.destroy', $inv->id) }}" class="inline"
                                              onsubmit="return confirmRevertInvoice('{{ $inv->invoice_number }}', '{{ $inv->status }}');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    title="{{ $inv->status === 'pending' ? 'Delete Pending Invoice' : 'Delete (Revert to Pending)' }}"
                                                    class="p-1.5 {{ $inv->status === 'pending' ? 'text-slate-400 hover:text-rose-600 hover:bg-rose-50' : 'text-amber-600 hover:text-amber-700 hover:bg-amber-50' }} rounded-lg transition cursor-pointer">
                                                <i data-lucide="{{ $inv->status === 'pending' ? 'trash-2' : 'undo-2' }}" class="w-3.5 h-3.5"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="17" class="py-12 text-center text-slate-400">
                                <div class="flex flex-col items-center justify-center gap-2">
                                    <i data-lucide="file-question" class="w-8 h-8 text-slate-300"></i>
                                    @if($statusTab === 'pending')
                                        <p class="text-xs font-semibold text-slate-500">No pending invoices awaiting review for the selected period.</p>
                                        @if($generatedCount > 0)
                                            <a href="{{ route('farmer-invoices.index', ['start_date' => $startDate, 'end_date' => $endDate, 'status_tab' => 'generated']) }}"
                                               class="mt-1 inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-bold rounded-xl">
                                                <span>View {{ $generatedCount }} Generated Invoices &rarr;</span>
                                            </a>
                                        @else
                                            <button type="button" onclick="openGenerateModal()" class="mt-2 inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-emerald-600 text-white text-xs font-bold rounded-xl shadow-xs cursor-pointer">
                                                <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                                                <span>Generate Invoices Now</span>
                                            </button>
                                        @endif
                                    @else
                                        <p class="text-xs font-semibold text-slate-500">No generated invoices found for the selected period.</p>
                                        @if($pendingCount > 0)
                                            <a href="{{ route('farmer-invoices.index', ['start_date' => $startDate, 'end_date' => $endDate, 'status_tab' => 'pending']) }}"
                                               class="mt-1 inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-amber-500 text-white text-xs font-bold rounded-xl shadow-xs">
                                                <span>Review {{ $pendingCount }} Pending Invoices &rarr;</span>
                                            </a>
                                        @else
                                            <button type="button" onclick="openGenerateModal()" class="mt-2 inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-emerald-600 text-white text-xs font-bold rounded-xl shadow-xs cursor-pointer">
                                                <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                                                <span>Generate Invoices Now</span>
                                            </button>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                <!-- Table Footer Totals Row -->
                @if($invoices->isNotEmpty())
                    <tfoot>
                        <tr class="bg-slate-100 font-bold text-slate-800 border-t-2 border-slate-300 text-xs">
                            <td colspan="3" class="py-3 px-4 border-r border-slate-200 text-left font-black uppercase tracking-wider text-[11px]">
                                Total (All Filtered)
                            </td>
                            <td class="py-3 px-3 border-r border-slate-200 text-right font-mono bg-sky-100/70 text-sky-900 font-black">
                                {{ number_format($totalQuantity, 2) }}
                            </td>
                            <td class="py-3 px-3 border-r border-slate-200 text-right font-mono text-slate-700">
                                {{ number_format($totalStationary, 2) }}
                            </td>
                            <td class="py-3 px-3 border-r border-slate-200 text-right font-mono text-slate-700">
                                {{ number_format($totalFeed, 2) }}
                            </td>
                            <td class="py-3 px-3 border-r border-slate-200 text-right font-mono text-slate-700">
                                {{ number_format($totalAdvance, 2) }}
                            </td>
                            @foreach($dynamicDeductionColumns ?? [] as $dCol)
                                <td class="py-3 px-3 border-r border-slate-200 text-right font-mono text-slate-700">
                                    {{ number_format((float) ($dynamicCategoryTotals[$dCol['code']] ?? 0), 2) }}
                                </td>
                            @endforeach
                            <td class="py-3 px-3 border-r border-slate-200 text-right font-mono bg-rose-100/70 font-black text-rose-800">
                                {{ number_format($totalDeduction, 2) }}
                            </td>
                            <td colspan="3" class="py-3 px-3 border-r border-slate-200 text-right font-mono text-slate-500 text-[10px] uppercase">
                                Credits Sum &rarr;
                            </td>
                            <td class="py-3 px-3 border-r border-slate-200 text-right font-mono bg-amber-100/70 font-black text-amber-800">
                                {{ number_format($totalCredit, 2) }}
                            </td>
                            <td class="py-3 px-3 border-r border-slate-200 text-right font-mono text-slate-800 font-black">
                                {{ number_format($totalMilkAmount, 2) }}
                            </td>
                            <td class="py-3 px-3 border-r border-slate-200 text-right font-mono text-slate-900 font-black">
                                {{ number_format($totalAmount, 2) }}
                            </td>
                            <td class="py-3 px-3 border-r border-slate-200 text-right font-mono text-slate-600 font-bold">
                                {{ number_format($totalBalance, 2) }}
                            </td>
                            <td class="py-3 px-3 border-r border-slate-200 text-right font-mono bg-emerald-200/80 font-black text-emerald-900 text-sm">
                                ₹{{ number_format($totalPayment, 2) }}
                            </td>
                            <td class="py-3 px-3 text-center"></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>

        @if($invoices->total() > 0)
            <div class="p-4 border-t border-slate-100">
                {{ $invoices->links() }}
            </div>
        @endif
    </div>
</div>

<!-- ================= MODAL 1: GENERATE INVOICES MODAL ================= -->
<div id="generateModal" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto">
    <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl border border-slate-200/80 animate-in fade-in zoom-in-95 duration-150">
        <div class="flex items-center justify-between pb-4 border-b border-slate-100">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-emerald-100 flex items-center justify-center text-emerald-700">
                    <i data-lucide="calculator" class="w-5 h-5"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold text-slate-900">Generate Farmer Invoices</h3>
                    <p class="text-xs text-slate-500">Creates projected bills in Pending tab for review & verification</p>
                </div>
            </div>
            <button type="button" onclick="closeGenerateModal()" class="w-8 h-8 rounded-xl bg-slate-100 text-slate-400 hover:text-slate-600 flex items-center justify-center cursor-pointer">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <form method="POST" action="{{ route('farmer-invoices.generate') }}" class="mt-5 space-y-4">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div x-data="{
                         iso: '{{ $startDate }}',
                         disp: '{{ \Carbon\Carbon::parse($startDate)->format('d/m/y') }}',
                         toDisp(v) { if (!v || !/^\d{4}-\d{2}-\d{2}$/.test(v)) return ''; const p = v.split('-'); return p[2]+'/'+p[1]+'/'+p[0].slice(-2); },
                         onDisp() {
                             let v = (this.disp || '').replace(/[^\d/]/g, '');
                             const d = v.replace(/\//g, '');
                             if (d.length >= 2 && d.length <= 4 && !v.includes('/')) v = d.slice(0,2)+'/'+d.slice(2);
                             else if (d.length > 4 && v.split('/').length < 3) v = d.slice(0,2)+'/'+d.slice(2,4)+'/'+d.slice(4,8);
                             this.disp = v;
                             const m = v.match(/^(\d{2})\/(\d{2})\/(\d{2,4})$/);
                             if (m) this.iso = (m[3].length === 2 ? '20' + m[3] : m[3])+'-'+m[2]+'-'+m[1];
                         }
                     }">
                    <label class="block text-xs font-bold text-slate-700 mb-1">Start Date <span class="text-rose-500">*</span></label>
                    <div class="relative flex items-center">
                        <input type="hidden" name="start_date" :value="iso" required>
                        <input type="text" x-model="disp" @input="onDisp()" @blur="disp = toDisp(iso)" placeholder="DD/MM/YY" maxlength="8" required
                               class="w-full pl-3.5 pr-9 py-2.5 text-xs border border-slate-200 rounded-xl bg-slate-50 focus:bg-white focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none font-medium">
                        <button type="button" @click="$refs.genStart.showPicker ? $refs.genStart.showPicker() : $refs.genStart.click()" class="absolute right-3 text-slate-400 hover:text-emerald-600 cursor-pointer" tabindex="-1">
                            <i data-lucide="calendar" class="w-4 h-4"></i>
                        </button>
                        <input type="date" x-ref="genStart" x-model="iso" @change="disp = toDisp(iso)" class="sr-only" tabindex="-1">
                    </div>
                </div>
                <div x-data="{
                         iso: '{{ $endDate }}',
                         disp: '{{ \Carbon\Carbon::parse($endDate)->format('d/m/y') }}',
                         toDisp(v) { if (!v || !/^\d{4}-\d{2}-\d{2}$/.test(v)) return ''; const p = v.split('-'); return p[2]+'/'+p[1]+'/'+p[0].slice(-2); },
                         onDisp() {
                             let v = (this.disp || '').replace(/[^\d/]/g, '');
                             const d = v.replace(/\//g, '');
                             if (d.length >= 2 && d.length <= 4 && !v.includes('/')) v = d.slice(0,2)+'/'+d.slice(2);
                             else if (d.length > 4 && v.split('/').length < 3) v = d.slice(0,2)+'/'+d.slice(2,4)+'/'+d.slice(4,8);
                             this.disp = v;
                             const m = v.match(/^(\d{2})\/(\d{2})\/(\d{2,4})$/);
                             if (m) this.iso = (m[3].length === 2 ? '20' + m[3] : m[3])+'-'+m[2]+'-'+m[1];
                         }
                     }">
                    <label class="block text-xs font-bold text-slate-700 mb-1">End Date <span class="text-rose-500">*</span></label>
                    <div class="relative flex items-center">
                        <input type="hidden" name="end_date" :value="iso" required>
                        <input type="text" x-model="disp" @input="onDisp()" @blur="disp = toDisp(iso)" placeholder="DD/MM/YY" maxlength="8" required
                               class="w-full pl-3.5 pr-9 py-2.5 text-xs border border-slate-200 rounded-xl bg-slate-50 focus:bg-white focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none font-medium">
                        <button type="button" @click="$refs.genEnd.showPicker ? $refs.genEnd.showPicker() : $refs.genEnd.click()" class="absolute right-3 text-slate-400 hover:text-emerald-600 cursor-pointer" tabindex="-1">
                            <i data-lucide="calendar" class="w-4 h-4"></i>
                        </button>
                        <input type="date" x-ref="genEnd" x-model="iso" @change="disp = toDisp(iso)" class="sr-only" tabindex="-1">
                    </div>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Farmer Selection</label>
                <select name="farmer_id" class="w-full px-3.5 py-2.5 text-xs border border-slate-200 rounded-xl bg-slate-50 focus:bg-white focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none font-medium">
                    <option value="">All Active Farmers (Bulk Generation)</option>
                    @foreach($farmers as $f)
                        <option value="{{ $f->id }}">[{{ $f->farmer_code }}] {{ $f->name }} ({{ $f->phone ?? 'No Phone' }})</option>
                    @endforeach
                </select>
                <p class="text-[11px] text-slate-400 mt-1">Leave as "All Active Farmers" to prepare pending invoices for every farmer with activity in this period.</p>
            </div>

            <div class="p-3.5 bg-amber-50 rounded-2xl border border-amber-200/80 text-[11px] text-amber-800 space-y-1">
                <div class="font-bold flex items-center gap-1.5">
                    <i data-lucide="info" class="w-3.5 h-3.5"></i>
                    <span>2-Step Verification Workflow:</span>
                </div>
                <ul class="list-disc list-inside space-y-0.5 text-amber-900/90 pl-1">
                    <li>Invoices are first placed in the <b>Pending Invoices</b> tab</li>
                    <li>Select single or multiple invoices to inspect collections, additions & deductions</li>
                    <li>Make any needed corrections and click <b>Save Invoice</b> to move to <b>Generated</b> state</li>
                </ul>
            </div>

            <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-3">
                <button type="button" onclick="closeGenerateModal()" class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-bold rounded-xl transition cursor-pointer">
                    Cancel
                </button>
                <button type="submit" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-xs transition flex items-center gap-1.5 cursor-pointer">
                    <i data-lucide="sparkles" class="w-4 h-4"></i>
                    <span>Generate Pending Invoices</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ================= MODAL 2: PENDING INVOICE 1-BY-1 REVIEW, CORRECTION & SAVE MODAL (Matching Reference Screenshots) ================= -->
<div id="invoiceReviewModal" class="fixed inset-0 z-50 hidden bg-slate-900/70 backdrop-blur-xs flex items-center justify-center p-2 sm:p-4 overflow-y-auto">
    <div class="bg-slate-50 rounded-2xl max-w-7xl w-full shadow-2xl border border-slate-200 max-h-[95vh] flex flex-col overflow-hidden">

        <!-- Top Navigation & Queue Header Bar (Matching reference media_1791776887935.png & media_1791776927135.png) -->
        <div class="bg-white px-5 py-3.5 border-b border-slate-200 flex flex-wrap items-center justify-between gap-4 shrink-0">
            <div class="flex items-center gap-3">
                <button type="button" onclick="closeReviewModal()" class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-700 hover:text-emerald-700 transition cursor-pointer">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i>
                    <span>Pending Invoice</span>
                </button>
                <span class="text-slate-300">|</span>
                <div>
                    <div class="text-xs sm:text-sm font-extrabold text-slate-900" id="revFarmerHeader">
                        Farmer : —
                    </div>
                    <div class="text-[11px] font-semibold text-slate-500" id="revDateHeader">
                        Date : —
                    </div>
                </div>
            </div>

            <!-- Right Queue Stepper: < Invoices ( 1 / N ) > -->
            <div class="flex items-center gap-3">
                <div id="revToast" class="hidden px-3 py-1 rounded-lg bg-emerald-100 text-emerald-800 text-xs font-bold border border-emerald-200">
                    Saved!
                </div>
                <div class="inline-flex items-center gap-2 bg-slate-100 p-1 rounded-xl border border-slate-200">
                    <button type="button" id="revPrevBtn" onclick="stepReviewQueue(-1)" class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 disabled:opacity-40 text-xs font-bold cursor-pointer">
                        &lsaquo;
                    </button>
                    <span class="px-2 text-xs font-extrabold text-slate-800" id="revQueueCounter">
                        Invoices ( 1 / 1 )
                    </span>
                    <button type="button" id="revNextBtn" onclick="stepReviewQueue(1)" class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 disabled:opacity-40 text-xs font-bold cursor-pointer">
                        &rsaquo;
                    </button>
                </div>
                <button type="button" onclick="closeReviewModal()" class="w-8 h-8 rounded-xl bg-slate-100 text-slate-500 hover:text-slate-800 flex items-center justify-center cursor-pointer">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
        </div>

        <!-- Main 2-Column Review & Edit Body -->
        <div class="p-4 sm:p-5 overflow-y-auto flex-1 grid grid-cols-1 lg:grid-cols-12 gap-5">

            <!-- LEFT 7 COLUMNS: Collections Table & Cattle Feeds Table -->
            <div class="lg:col-span-7 space-y-5">

                <!-- 1. Collections Card -->
                <div class="bg-white rounded-xl border border-slate-200 shadow-2xs overflow-hidden">
                    <div class="px-4 py-2.5 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2 bg-slate-50/70">
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-extrabold text-slate-800">Collections</span>
                            <div class="inline-flex rounded-lg bg-slate-200/70 p-0.5 text-[11px] font-bold">
                                <button type="button" onclick="setReviewShiftFilter('all')" id="revShiftAll" class="px-2 py-0.5 rounded-md bg-white text-slate-900 shadow-2xs cursor-pointer">All</button>
                                <button type="button" onclick="setReviewShiftFilter('morning')" id="revShiftMorning" class="px-2 py-0.5 rounded-md text-slate-600 hover:text-slate-900 cursor-pointer">&#9728; Morn</button>
                                <button type="button" onclick="setReviewShiftFilter('evening')" id="revShiftEvening" class="px-2 py-0.5 rounded-md text-slate-600 hover:text-slate-900 cursor-pointer">&#9790; Even</button>
                            </div>
                        </div>

                        <div class="text-[11px] font-bold text-slate-600" id="revPresentShiftText">
                            Present Shift : 0/0
                        </div>

                        <button type="button" id="revEditCollectionsBtn" onclick="openInlineCollectionsEditor()" class="inline-flex items-center gap-1 text-xs font-bold text-sky-600 hover:text-sky-700 cursor-pointer">
                            <i data-lucide="pencil" class="w-3 h-3"></i>
                            <span>Edit</span>
                        </button>
                    </div>

                    <div class="overflow-x-auto max-h-[290px]">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead class="bg-slate-50 text-slate-600 font-bold border-b border-slate-200 text-[11px] sticky top-0">
                                <tr>
                                    <th class="py-2 px-3 border-r border-slate-100">Date</th>
                                    <th class="py-2 px-3 border-r border-slate-100">Shift</th>
                                    <th class="py-2 px-3 border-r border-slate-100">Milk</th>
                                    <th class="py-2 px-3 border-r border-slate-100 text-right">Quantity</th>
                                    <th class="py-2 px-3 border-r border-slate-100 text-right">FAT</th>
                                    <th class="py-2 px-3 border-r border-slate-100 text-right">SNF</th>
                                    <th class="py-2 px-3 border-r border-slate-100 text-right">CLR</th>
                                    <th class="py-2 px-3 border-r border-slate-100 text-right">Rate</th>
                                    <th class="py-2 px-3 text-right">Amount</th>
                                </tr>
                            </thead>
                            <tbody id="revCollectionsTbody" class="divide-y divide-slate-100 text-slate-700">
                                <tr><td colspan="9" class="py-6 text-center text-slate-400">Loading...</td></tr>
                            </tbody>
                            <tfoot id="revCollectionsTfoot" class="bg-slate-50 font-extrabold text-slate-900 border-t border-slate-200 text-xs sticky bottom-0">
                            </tfoot>
                        </table>
                    </div>
                </div>

                <!-- 2. Cattle Feeds / Purchases Card -->
                <div class="bg-white rounded-xl border border-slate-200 shadow-2xs overflow-hidden">
                    <div class="px-4 py-2.5 border-b border-slate-200 flex items-center justify-between bg-slate-50/70">
                        <span class="text-xs font-extrabold text-slate-800">Cattle Feeds</span>
                        <a href="#" id="revEditFeedsLink" target="_blank" class="inline-flex items-center gap-1 text-xs font-bold text-sky-600 hover:text-sky-700">
                            <i data-lucide="pencil" class="w-3 h-3"></i>
                            <span>Edit</span>
                        </a>
                    </div>
                    <div id="revCattleFeedsContainer" class="p-4 text-center text-slate-500 text-xs">
                        No Records Found.
                    </div>
                    <div class="px-4 py-2 bg-slate-50 border-t border-slate-200 text-xs font-bold text-slate-700 flex items-center justify-between">
                        <span>Payment Received : <b id="revFeedPaymentReceived">0.00</b></span>
                        <span>Balance Due : <b id="revFeedBalanceDue" class="text-rose-600">0.00</b></span>
                    </div>
                </div>

                <!-- 3. All Deductions & Purchases Detailed Table (Left-Side Detailed Breakdown matching User Request) -->
                <div class="bg-white rounded-xl border border-slate-200 shadow-2xs overflow-hidden">
                    <div class="px-4 py-2.5 border-b border-slate-200 flex items-center justify-between bg-slate-50/70">
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-extrabold text-slate-800">Deductions Breakdown</span>
                            <span class="text-[10px] text-slate-500 font-medium">(कटौती एवं खरीदारी विवरण)</span>
                        </div>
                        <span class="text-[11px] font-bold text-slate-600 bg-slate-100 px-2 py-0.5 rounded-md" id="revDetailedDeductionsCount">0 Records</span>
                    </div>
                    <div class="overflow-x-auto max-h-[300px]">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead class="bg-slate-50 text-slate-600 font-bold border-b border-slate-200 text-[11px] sticky top-0">
                                <tr>
                                    <th class="py-2 px-3 border-r border-slate-100">Date</th>
                                    <th class="py-2 px-3 border-r border-slate-100">Type / Category</th>
                                    <th class="py-2 px-3 border-r border-slate-100">Particulars / Remarks</th>
                                    <th class="py-2 px-3 border-r border-slate-100 text-right">Amount (₹)</th>
                                    <th class="py-2 px-3 border-r border-slate-100 text-right">Deducted in Bill (₹)</th>
                                    <th class="py-2 px-3 text-right">Balance Due (₹)</th>
                                </tr>
                            </thead>
                            <tbody id="revDetailedDeductionsTbody" class="divide-y divide-slate-100 text-slate-700 font-medium">
                                <tr><td colspan="6" class="py-6 text-center text-slate-400">Loading deductions breakdown...</td></tr>
                            </tbody>
                            <tfoot id="revDetailedDeductionsTfoot" class="bg-slate-50 font-extrabold text-slate-900 border-t border-slate-200 text-xs sticky bottom-0">
                                <tr>
                                    <td colspan="3" class="py-2 px-3 border-r border-slate-100 text-right text-slate-700 font-bold">Total Deductions Details:</td>
                                    <td class="py-2 px-3 border-r border-slate-100 text-right font-mono font-bold" id="revDetailedTotalOrig">₹0.00</td>
                                    <td class="py-2 px-3 border-r border-slate-100 text-right font-mono font-bold text-rose-600" id="revDetailedTotalDeducted">₹0.00</td>
                                    <td class="py-2 px-3 text-right font-mono font-bold text-amber-600" id="revDetailedTotalBalance">₹0.00</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

            </div>

            <!-- RIGHT 5 COLUMNS: Additions, Deductions & Invoice Summary with Save Invoice Button -->
            <div class="lg:col-span-5 space-y-4">

                <!-- 1. Additions (Credits) Editable Table -->
                <div class="bg-white rounded-xl border border-slate-200 shadow-2xs overflow-hidden">
                    <div class="px-4 py-2.5 border-b border-slate-200 bg-slate-50/70">
                        <span class="text-xs font-extrabold text-slate-800">Additions</span>
                    </div>
                    <table class="w-full text-left border-collapse text-xs">
                        <thead class="bg-slate-50/60 text-slate-500 font-bold border-b border-slate-200 text-[11px]">
                            <tr>
                                <th class="py-2 px-4 border-r border-slate-100">Addition Type</th>
                                <th class="py-2 px-4 text-right w-40">Additions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700 font-semibold">
                            <tr>
                                <td class="py-2 px-4 border-r border-slate-100">Other Payment Cr</td>
                                <td class="py-1.5 px-3 text-right">
                                    <input type="number" step="0.01" min="0" id="revInputOtherCredit" oninput="recalcReviewSummary()"
                                           class="w-full text-right px-2.5 py-1 text-xs font-mono font-bold text-sky-700 bg-sky-50/40 border border-slate-200 rounded-lg focus:outline-none focus:ring-1 focus:ring-emerald-500">
                                </td>
                            </tr>
                            <tr>
                                <td class="py-2 px-4 border-r border-slate-100">Transport</td>
                                <td class="py-1.5 px-3 text-right">
                                    <input type="number" step="0.01" min="0" id="revInputTransportCredit" oninput="recalcReviewSummary()"
                                           class="w-full text-right px-2.5 py-1 text-xs font-mono font-bold text-slate-800 bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-1 focus:ring-emerald-500">
                                </td>
                            </tr>
                            <tr>
                                <td class="py-2 px-4 border-r border-slate-100">Subsidy</td>
                                <td class="py-1.5 px-3 text-right">
                                    <input type="number" step="0.01" min="0" id="revInputSubsidyCredit" oninput="recalcReviewSummary()"
                                           class="w-full text-right px-2.5 py-1 text-xs font-mono font-bold text-slate-800 bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-1 focus:ring-emerald-500">
                                </td>
                            </tr>
                            <tr>
                                <td class="py-2 px-4 border-r border-slate-100">Incentive</td>
                                <td class="py-1.5 px-3 text-right">
                                    <input type="number" step="0.01" min="0" id="revInputIncentiveCredit" oninput="recalcReviewSummary()"
                                           class="w-full text-right px-2.5 py-1 text-xs font-mono font-bold text-slate-800 bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-1 focus:ring-emerald-500">
                                </td>
                            </tr>
                        </tbody>
                        <tfoot class="bg-slate-50 font-extrabold text-slate-900 border-t border-slate-200 text-xs">
                            <tr>
                                <td class="py-2 px-4 border-r border-slate-100">Total</td>
                                <td class="py-2 px-4 text-right font-mono" id="revTotalAdditionsCell">0.00</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <!-- 2. Deductions Editable Table (Category-Wise with Partial Deductions & Remaining Balances) -->
                <div class="bg-white rounded-xl border border-slate-200 shadow-2xs overflow-hidden">
                    <div class="px-4 py-2.5 border-b border-slate-200 bg-slate-50/70 flex items-center justify-between">
                        <span class="text-xs font-extrabold text-slate-800">Deductions (Category-Wise)</span>
                        <span class="text-[10px] text-slate-400 font-medium">Original Bal. &rarr; Deduct Amount &rarr; Remaining Bal.</span>
                    </div>
                    <table class="w-full text-left border-collapse text-xs">
                        <thead class="bg-slate-50/60 text-slate-500 font-bold border-b border-slate-200 text-[11px]">
                            <tr>
                                <th class="py-2 px-3 border-r border-slate-100">Deduction Type</th>
                                <th class="py-2 px-2.5 border-r border-slate-100 text-right w-24">Original Bal.</th>
                                <th class="py-2 px-2 border-r border-slate-100 text-right w-28">Deduct Amount</th>
                                <th class="py-2 px-2.5 border-r border-slate-100 text-right w-24">Remaining Bal.</th>
                                <th class="py-2 px-2.5 text-right w-20">Deposit</th>
                            </tr>
                        </thead>
                        <tbody id="revDeductionsTbody" class="divide-y divide-slate-100 text-slate-700 font-semibold">
                            <!-- Populated dynamically by renderReviewDeductionsTable() -->
                        </tbody>
                        <tfoot class="bg-slate-50 font-extrabold text-slate-900 border-t border-slate-200 text-xs">
                            <tr>
                                <td class="py-2 px-3 border-r border-slate-100">Total</td>
                                <td class="py-2 px-2.5 border-r border-slate-100 text-right font-mono" id="revTotalOrigBalanceCell">0.00</td>
                                <td class="py-2 px-2 border-r border-slate-100 text-right font-mono text-rose-700" id="revTotalDeductionsCell">0.00</td>
                                <td class="py-2 px-2.5 border-r border-slate-100 text-right font-mono text-amber-700" id="revTotalRemainingBalanceCell">0.00</td>
                                <td class="py-2 px-2.5 text-right font-mono text-slate-500" id="revTotalDepositCell">0.00</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <!-- 3. Invoice Summary Card + Save Invoice Button (Matching reference media_1791776927135.png) -->
                <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-2xs">
                    <h4 class="text-sm font-bold text-slate-800 mb-3">Invoice Summary</h4>
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-4 items-center">
                        <div class="sm:col-span-7 space-y-2 text-xs border-r border-slate-100 pr-4">
                            <div class="flex justify-between text-slate-600 font-semibold">
                                <span>Milk Amount</span>
                                <span class="font-mono font-bold text-slate-900" id="revSummaryMilkAmount">0.00</span>
                            </div>
                            <div class="flex justify-between text-slate-600 font-semibold">
                                <span>Additions</span>
                                <span class="font-mono font-bold text-slate-900" id="revSummaryAdditions">0.00</span>
                            </div>
                            <div class="flex justify-between text-slate-800 font-bold pt-1 border-t border-slate-100">
                                <span>Total Amount</span>
                                <span class="font-mono font-extrabold text-slate-900" id="revSummaryTotalAmount">0.00</span>
                            </div>
                            <div class="flex justify-between text-slate-600 font-semibold pt-1 border-t border-slate-100">
                                <span>Total Deduction</span>
                                <span class="font-mono font-bold text-rose-600" id="revSummaryTotalDeduction">0.00</span>
                            </div>
                            <div class="flex justify-between text-slate-600 font-semibold">
                                <span>Round Off</span>
                                <span class="font-mono font-bold text-indigo-600" id="revSummaryRoundOff">0.00</span>
                            </div>
                        </div>

                        <div class="sm:col-span-5 flex flex-col justify-between items-end gap-3">
                            <div class="w-full space-y-1.5 border-b border-slate-100 pb-2">
                                <div class="w-full flex items-baseline justify-between">
                                    <span class="text-xs font-bold text-emerald-700">Payment</span>
                                    <span class="text-lg font-black text-emerald-600 font-mono" id="revSummaryNetPayment">₹0.00</span>
                                </div>
                                <div class="w-full flex items-baseline justify-between">
                                    <span class="text-xs font-bold text-rose-600">Balance</span>
                                    <span class="text-sm font-bold text-rose-600 font-mono" id="revSummaryBalance">0.00</span>
                                </div>
                            </div>

                            <button type="button" id="revSaveInvoiceBtn" onclick="saveAndVerifyCurrentInvoice()"
                                    class="w-full inline-flex items-center justify-center gap-1.5 px-4 py-2.5 bg-white hover:bg-emerald-600 text-emerald-700 hover:text-white border-2 border-emerald-600 text-xs font-extrabold rounded-xl shadow-xs transition cursor-pointer">
                                <i data-lucide="save" class="w-4 h-4"></i>
                                <span id="revSaveBtnText">Save Invoice</span>
                            </button>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<!-- ================= INLINE COLLECTIONS EDITOR MODAL (SAME-PAGE AJAX) ================= -->
<div id="inlineCollectionsModal" class="fixed inset-0 z-[60] hidden bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-2 sm:p-5 overflow-y-auto">
    <div class="bg-white rounded-2xl max-w-6xl w-full shadow-2xl border border-slate-200 max-h-[90vh] flex flex-col overflow-hidden">
        <!-- Header -->
        <div class="px-5 py-3.5 bg-[#002e79] text-white flex flex-wrap items-center justify-between gap-3 shrink-0">
            <div>
                <h4 class="text-sm font-extrabold">Edit / Add Milk Collections</h4>
                <p class="text-[11px] text-blue-100 mt-0.5" id="inlineColSubtitle">Farmer Collections</p>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" onclick="addInlineCollectionRow()"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white text-[#002e79] hover:bg-blue-50 text-xs font-extrabold shadow-xs transition cursor-pointer">
                    <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                    <span>Add Collection</span>
                </button>
                <button type="button" onclick="closeInlineCollectionsEditor()"
                        class="text-white/80 hover:text-white p-1 rounded-lg hover:bg-white/10 transition cursor-pointer">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
        </div>

        <!-- Error / Status Banner -->
        <div id="inlineColAlert" class="hidden mx-5 mt-3 px-3.5 py-2 rounded-lg text-xs font-semibold"></div>

        <!-- Editable Table -->
        <div class="p-4 sm:p-5 overflow-auto flex-1">
            <table class="w-full text-left border-collapse text-xs min-w-[820px]">
                <thead class="bg-slate-50 text-slate-600 font-bold border-b border-slate-200 text-[11px] sticky top-0 z-10">
                    <tr>
                        <th class="py-2 px-2 border-r border-slate-200 w-32">Date</th>
                        <th class="py-2 px-2 border-r border-slate-200 w-24">Shift</th>
                        <th class="py-2 px-2 border-r border-slate-200 w-24">Milk</th>
                        <th class="py-2 px-2 border-r border-slate-200 text-right w-24">Qty (L)</th>
                        <th class="py-2 px-2 border-r border-slate-200 text-right w-20">FAT</th>
                        <th class="py-2 px-2 border-r border-slate-200 text-right w-20">SNF</th>
                        <th class="py-2 px-2 border-r border-slate-200 text-right w-20">CLR</th>
                        <th class="py-2 px-2 border-r border-slate-200 text-right w-24">Rate</th>
                        <th class="py-2 px-2 border-r border-slate-200 text-right w-28">Amount</th>
                        <th class="py-2 px-2 text-center w-14">Del</th>
                    </tr>
                </thead>
                <tbody id="inlineColTbody" class="divide-y divide-slate-100 text-slate-700">
                </tbody>
            </table>
        </div>

        <!-- Footer -->
        <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-200 flex flex-wrap items-center justify-between gap-3 shrink-0">
            <div class="flex items-center gap-4 text-xs font-bold text-slate-700">
                <span>Total Qty: <span id="inlineColTotalQty" class="font-mono text-[#002e79]">0.00</span> L</span>
                <span>Total Amount: <span id="inlineColTotalAmt" class="font-mono text-emerald-700">₹0.00</span></span>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" onclick="closeInlineCollectionsEditor()"
                        class="px-4 py-2 rounded-lg bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-bold transition cursor-pointer">
                    Cancel
                </button>
                <button type="button" id="inlineColSaveBtn" onclick="saveInlineCollections()"
                        class="inline-flex items-center gap-1.5 px-5 py-2 rounded-lg bg-[#002e79] hover:bg-[#00225c] text-white text-xs font-extrabold shadow-xs transition cursor-pointer">
                    <i data-lucide="save" class="w-3.5 h-3.5"></i>
                    <span id="inlineColSaveBtnText">Save &amp; Update Invoice</span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ================= MODAL 3: IN-PAGE INVOICE PREVIEW MODAL ================= -->
<div id="invoicePreviewModal" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-6 overflow-y-auto">
    <div class="bg-white rounded-3xl max-w-4xl w-full p-5 sm:p-7 shadow-2xl border border-slate-200/80 max-h-[92vh] flex flex-col animate-in fade-in zoom-in-95 duration-150">
        <!-- Modal Top Bar -->
        <div class="flex items-center justify-between pb-4 border-b border-slate-100 shrink-0">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-emerald-100 flex items-center justify-center text-emerald-700">
                    <i data-lucide="receipt" class="w-5 h-5"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold text-slate-900" id="previewTitle">Farmer Bill Preview</h3>
                    <p class="text-xs text-slate-500" id="previewSubtitle">Invoice loading...</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" id="previewPrintBtn" onclick="printFromPreviewModal()" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-xs transition cursor-pointer">
                    <i data-lucide="printer" class="w-3.5 h-3.5"></i>
                    <span>Print Bill</span>
                </button>
                <button type="button" onclick="closeInvoicePreviewModal()" class="w-8 h-8 rounded-xl bg-slate-100 text-slate-400 hover:text-slate-600 flex items-center justify-center cursor-pointer">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
        </div>

        <!-- Scrollable Bill Content Body -->
        <div id="previewModalContent" class="overflow-y-auto py-4 space-y-5 flex-1 pr-1">
            <div class="flex items-center justify-center py-12 text-slate-400">
                <i data-lucide="loader-2" class="w-6 h-6 animate-spin text-emerald-600 mr-2"></i>
                <span>Loading bill details...</span>
            </div>
        </div>

        <!-- Modal Footer -->
        <div class="pt-4 border-t border-slate-100 shrink-0 flex items-center justify-between">
            <span class="text-[11px] text-slate-400">Generated by Smart Dairy ERP</span>
            <div class="flex items-center gap-2">
                <button type="button" onclick="closeInvoicePreviewModal()" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-bold rounded-xl transition cursor-pointer">
                    Close
                </button>
                <button type="button" onclick="printFromPreviewModal()" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-xs transition flex items-center gap-1.5 cursor-pointer">
                    <i data-lucide="printer" class="w-3.5 h-3.5"></i>
                    <span>Print</span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Bulk Delete Hidden Form -->
<form id="bulkDeleteForm" method="POST" action="{{ route('farmer-invoices.bulk-delete') }}" class="hidden">
    @csrf
    <div id="bulkDeleteInputs"></div>
</form>

<!-- Bulk Approve Hidden Form -->
<form id="bulkApproveForm" method="POST" action="{{ route('farmer-invoices.bulk-approve') }}" class="hidden">
    @csrf
    <input type="hidden" name="start_date" value="{{ $startDate }}">
    <input type="hidden" name="end_date" value="{{ $endDate }}">
    <div id="bulkApproveInputs"></div>
</form>

@endsection

@push('scripts')
<script>
    const allTabInvoiceIds = @json($allTabIds ?? []);
    const csrfToken = "{{ csrf_token() }}";

    function confirmRevertInvoice(invoiceNumber, status) {
        if (status === 'pending') {
            return confirm('क्या आप इस पेंडिंग इनवॉइस #' + invoiceNumber + ' को हटाना चाहते हैं?');
        }
        return confirm('क्या आप इस जनरेटेड इनवॉइस #' + invoiceNumber + ' को Revert करके वापस Pending (Review & Verify) में भेजना चाहते हैं?\n\nRevert करने पर डिडक्शन वॉलेट का बैलेंस वापस रीस्टोर हो जाएगा और दूध कलेक्शन अनलॉक हो जाएगा।');
    }

    let currentPreviewInvoiceId = null;

    // Review Queue State (for 1-by-1 single or multi-invoice verification & modification)
    let reviewQueueIds = [];
    let reviewQueueIndex = 0;
    let currentReviewData = null;
    let currentReviewShiftFilter = 'all';
    let hasSavedAnyInQueue = false;

    function openGenerateModal() {
        document.getElementById('generateModal').classList.remove('hidden');
    }
    function closeGenerateModal() {
        document.getElementById('generateModal').classList.add('hidden');
    }

    // Toggle Select All Checkboxes
    function toggleSelectAll(masterCheckbox) {
        const checkboxes = document.querySelectorAll('.row-checkbox');
        checkboxes.forEach(cb => cb.checked = masterCheckbox.checked);
        handleRowSelect();
    }

    function deselectAll() {
        const master = document.getElementById('selectAllCheckbox');
        if (master) master.checked = false;
        document.querySelectorAll('.row-checkbox').forEach(cb => cb.checked = false);
        handleRowSelect();
    }

    // Handle Individual Row Selection
    function handleRowSelect() {
        const selected = Array.from(document.querySelectorAll('.row-checkbox:checked')).map(cb => parseInt(cb.value, 10));
        const count = selected.length;
        const bar = document.getElementById('bulkActionBar');
        const countBadge = document.getElementById('selectedCountBadge');
        const countText = document.getElementById('selectedCountText');
        const reviewBtnCount = document.getElementById('selectedReviewBtnCount');
        const headerCounter = document.getElementById('headerSelectedCounter');

        if (headerCounter) headerCounter.textContent = count;

        if (count > 0) {
            bar.classList.remove('hidden');
            countBadge.textContent = count;
            countText.textContent = count;
            if (reviewBtnCount) reviewBtnCount.textContent = count;
        } else {
            bar.classList.add('hidden');
        }
    }

    // Open 1-by-1 Review Modal for Selected Checkboxes
    function openReviewSelected() {
        const selected = Array.from(document.querySelectorAll('.row-checkbox:checked')).map(cb => parseInt(cb.value, 10));
        if (selected.length === 0) {
            alert('Please select at least one invoice checkbox to review.');
            return;
        }
        openReviewQueue(selected);
    }

    // Open 1-by-1 Review Modal for All Invoices in Current Tab
    function openReviewAllInTab() {
        if (!allTabInvoiceIds || allTabInvoiceIds.length === 0) return;
        openReviewQueue(allTabInvoiceIds);
    }

    // Launch Review Queue with 1 or more Invoice IDs
    function openReviewQueue(idsArray) {
        if (!idsArray || idsArray.length === 0) return;
        reviewQueueIds = idsArray;
        reviewQueueIndex = 0;
        hasSavedAnyInQueue = false;
        document.getElementById('invoiceReviewModal').classList.remove('hidden');
        loadCurrentReviewInvoice();
    }

    function closeReviewModal() {
        document.getElementById('invoiceReviewModal').classList.add('hidden');
        if (hasSavedAnyInQueue) {
            window.location.reload();
        }
    }

    function stepReviewQueue(delta) {
        const nextIdx = reviewQueueIndex + delta;
        if (nextIdx < 0 || nextIdx >= reviewQueueIds.length) return;
        reviewQueueIndex = nextIdx;
        loadCurrentReviewInvoice();
    }

    function loadCurrentReviewInvoice() {
        const invoiceId = reviewQueueIds[reviewQueueIndex];
        const totalInQueue = reviewQueueIds.length;

        document.getElementById('revQueueCounter').textContent = `Invoices ( ${reviewQueueIndex + 1} / ${totalInQueue} )`;
        document.getElementById('revPrevBtn').disabled = (reviewQueueIndex <= 0);
        document.getElementById('revNextBtn').disabled = (reviewQueueIndex >= totalInQueue - 1);

        document.getElementById('revCollectionsTbody').innerHTML = `
            <tr><td colspan="9" class="py-8 text-center text-slate-400">Loading invoice details...</td></tr>
        `;

        fetch(`/farmer-invoices/preview/${invoiceId}`)
            .then(res => res.json())
            .then(data => {
                currentReviewData = data;
                currentReviewShiftFilter = 'all';
                updateShiftFilterButtonsUI();

                // Header
                document.getElementById('revFarmerHeader').textContent = `Farmer : ${data.farmer.code} - ${data.farmer.name}`;
                document.getElementById('revDateHeader').textContent = `Date : ${data.period_start_display} To ${data.period_end_display}`;
                document.getElementById('revPresentShiftText').textContent = `Present Shift : ${data.present_shifts}/${data.total_shifts}`;

                // Edit links
                document.getElementById('revEditFeedsLink').href = `/farmers/${data.farmer.id}?tab=purchases`;

                // Render Collections Table
                renderReviewCollectionsTable();

                // Render Cattle Feeds Table
                renderReviewCattleFeedsTable();

                // Render Detailed Deductions Table (Left Side)
                renderReviewDetailedDeductionsTable();

                // Render Dynamic Category-Wise Deductions Table (Requirement 1, 2, 3, 4)
                renderReviewDeductionsTable();

                // Populate Additions inputs
                document.getElementById('revInputOtherCredit').value = parseFloat(data.additions.other_credit || 0).toFixed(2);
                document.getElementById('revInputTransportCredit').value = parseFloat(data.additions.transport_credit || 0).toFixed(2);
                document.getElementById('revInputSubsidyCredit').value = parseFloat(data.additions.subsidy_credit || 0).toFixed(2);
                document.getElementById('revInputIncentiveCredit').value = parseFloat(data.additions.incentive_credit || 0).toFixed(2);

                document.getElementById('revTotalDepositCell').textContent = data.farmer.anamat > 0 ? parseFloat(data.farmer.anamat).toFixed(2) : '0.00';

                recalcReviewSummary();

                if (window.lucide) window.lucide.createIcons();
            });
    }

    function isFixedDairyCharge(cat) {
        if (cat.is_editable === true) return false;
        if (cat.is_editable === false) return true;
        const nameLower = (cat.name || '').toLowerCase();
        const keyLower = (cat.key || '').toLowerCase();
        const catLower = (cat.category || '').toLowerCase();
        const full = `${nameLower} ${keyLower} ${catLower}`;

        // Only dairy management charges per invoice are non-editable fixed charges
        if (full.includes('management') || full.includes('mgmt')) {
            return true;
        }
        return false;
    }

    function renderReviewDetailedDeductionsTable() {
        if (!currentReviewData) return;
        const tbody = document.getElementById('revDetailedDeductionsTbody');
        const countBadge = document.getElementById('revDetailedDeductionsCount');
        if (!tbody) return;

        const items = currentReviewData.detailed_deductions || [];
        if (countBadge) countBadge.textContent = `${items.length} Records`;

        if (items.length === 0) {
            tbody.innerHTML = `<tr><td colspan="6" class="py-6 text-center text-slate-400 text-xs font-semibold">कोई कटौती या खरीदारी रिकॉर्ड नहीं मिला।</td></tr>`;
            document.getElementById('revDetailedTotalOrig').textContent = '₹0.00';
            document.getElementById('revDetailedTotalDeducted').textContent = '₹0.00';
            document.getElementById('revDetailedTotalBalance').textContent = '₹0.00';
            return;
        }

        let totOrig = 0, totDed = 0, totBal = 0;
        let html = '';

        items.forEach((item, idx) => {
            const orig = parseFloat(item.original_amount || 0);
            const ded = parseFloat(item.deducted_amount || 0);
            const bal = parseFloat(item.remaining_balance || 0);
            totOrig += orig;
            totDed += ded;
            totBal += bal;

            const badgeCls = item.type_badge || 'bg-slate-100 text-slate-800';

            html += `
                <tr class="hover:bg-slate-50 transition-colors" data-item-key="${item.key || ''}">
                    <td class="py-2 px-3 border-r border-slate-100 font-mono text-slate-600">${item.date || '-'}</td>
                    <td class="py-2 px-3 border-r border-slate-100">
                        <span class="inline-block px-2 py-0.5 rounded text-[10px] font-bold ${badgeCls}">
                            ${item.category}
                        </span>
                    </td>
                    <td class="py-2 px-3 border-r border-slate-100 font-semibold text-slate-800">${item.particulars || '-'}</td>
                    <td class="py-2 px-3 border-r border-slate-100 text-right font-mono font-bold text-slate-900">₹${orig.toFixed(2)}</td>
                    <td class="py-2 px-3 border-r border-slate-100 text-right font-mono font-bold text-rose-600" id="det_ded_${idx}">₹${ded.toFixed(2)}</td>
                    <td class="py-2 px-3 text-right font-mono font-bold text-amber-600" id="det_bal_${idx}">₹${bal.toFixed(2)}</td>
                </tr>
            `;
        });

        tbody.innerHTML = html;
        document.getElementById('revDetailedTotalOrig').textContent = '₹' + totOrig.toFixed(2);
        document.getElementById('revDetailedTotalDeducted').textContent = '₹' + totDed.toFixed(2);
        document.getElementById('revDetailedTotalBalance').textContent = '₹' + totBal.toFixed(2);
    }

    function renderReviewDeductionsTable() {
        if (!currentReviewData) return;
        const tbody = document.getElementById('revDeductionsTbody');
        if (!tbody) return;

        const cats = currentReviewData.categories_breakdown || [];
        if (cats.length === 0) {
            tbody.innerHTML = `<tr><td colspan="5" class="py-4 text-center text-slate-400 text-xs">No pending loan or deduction records found for this farmer.</td></tr>`;
            return;
        }

        let html = '';
        cats.forEach((cat, idx) => {
            const key = cat.key || ('cat_' + idx);
            const origBal = parseFloat(cat.original_balance || 0);
            const dedAmt = parseFloat(cat.deducted_amount || 0);
            const remBal = Math.max(0, origBal - dedAmt);
            const isFixed = isFixedDairyCharge(cat);

            let inputHtml = '';
            if (isFixed) {
                inputHtml = `
                    <div class="flex items-center justify-between px-2.5 py-1 text-xs font-mono font-bold text-slate-700 bg-slate-100 border border-slate-200 rounded-lg select-none" title="Dairy Fixed Charge (Non-Editable)">
                        <span class="text-[9.5px] uppercase tracking-wider text-slate-400 font-bold">Fixed</span>
                        <span>${dedAmt.toFixed(2)}</span>
                    </div>
                    <input type="hidden" id="input_ded_${key}" value="${dedAmt.toFixed(2)}" data-orig="${origBal}" data-key="${key}" data-fixed="true">
                `;
            } else {
                inputHtml = `
                    <input type="number" step="0.01" min="0" max="${origBal > 0 ? origBal : ''}"
                           id="input_ded_${key}" 
                           value="${dedAmt.toFixed(2)}"
                           data-orig="${origBal}"
                           data-key="${key}"
                           oninput="onDeductAmountChanged('${key}')"
                           placeholder="0.00"
                           title="Enter amount to deduct in current invoice (original balance is preserved)"
                           class="w-full text-right px-2 py-1 text-xs font-mono font-bold text-rose-700 bg-rose-50/50 border border-slate-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-rose-500">
                    <div id="err_ded_${key}" class="text-[9.5px] text-rose-600 font-bold mt-0.5 hidden text-left leading-tight"></div>
                `;
            }

            html += `
                <tr class="hover:bg-slate-50/70 transition-colors" data-key="${key}">
                    <td class="py-2 px-3 border-r border-slate-100 font-semibold text-slate-800">
                        ${cat.name}
                        ${isFixed ? '<span class="ml-1 text-[9px] px-1.5 py-0.5 rounded bg-slate-100 text-slate-500 font-medium">Standard</span>' : ''}
                    </td>
                    <td class="py-2 px-2.5 border-r border-slate-100 text-right font-mono font-bold text-slate-600" id="orig_bal_${key}">
                        ${origBal.toFixed(2)}
                    </td>
                    <td class="py-1 px-2 border-r border-slate-100 text-right">
                        ${inputHtml}
                    </td>
                    <td class="py-2 px-2.5 border-r border-slate-100 text-right font-mono font-bold text-amber-700" id="rem_bal_${key}">
                        ${remBal.toFixed(2)}
                    </td>
                    <td class="py-2 px-2.5 text-right font-mono text-slate-400 text-[11px]">
                        ${key === 'advance' && currentReviewData.farmer.anamat > 0 ? parseFloat(currentReviewData.farmer.anamat).toFixed(2) : '-'}
                    </td>
                </tr>
            `;
        });

        tbody.innerHTML = html;
    }

    function formatDeductNum(n) {
        if (isNaN(n) || n === null) return '0';
        if (Math.abs(n - Math.round(n)) < 0.001) {
            return Math.round(n).toString();
        }
        return n.toFixed(2);
    }

    function onDeductAmountChanged(key) {
        recalcReviewSummary(key);
    }

    function setReviewShiftFilter(shift) {
        currentReviewShiftFilter = shift;
        updateShiftFilterButtonsUI();
        renderReviewCollectionsTable();
    }

    function updateShiftFilterButtonsUI() {
        const btnAll = document.getElementById('revShiftAll');
        const btnMorn = document.getElementById('revShiftMorning');
        const btnEven = document.getElementById('revShiftEvening');

        [btnAll, btnMorn, btnEven].forEach(b => {
            b.className = 'px-2 py-0.5 rounded-md text-slate-600 hover:text-slate-900 cursor-pointer';
        });

        const activeBtn = currentReviewShiftFilter === 'morning' ? btnMorn : (currentReviewShiftFilter === 'evening' ? btnEven : btnAll);
        activeBtn.className = 'px-2 py-0.5 rounded-md bg-white text-slate-900 shadow-2xs cursor-pointer font-bold';
    }

    function renderReviewCollectionsTable() {
        if (!currentReviewData) return;
        const tbody = document.getElementById('revCollectionsTbody');
        const tfoot = document.getElementById('revCollectionsTfoot');

        const filtered = (currentReviewData.collections || []).filter(c => {
            if (currentReviewShiftFilter === 'all') return true;
            return (c.shift || '').toLowerCase() === currentReviewShiftFilter;
        });

        if (filtered.length === 0) {
            tbody.innerHTML = `<tr><td colspan="9" class="py-8 text-center text-slate-400">No collection entries for this shift filter.</td></tr>`;
        } else {
            let html = '';
            filtered.forEach(c => {
                const editedRowCls = c.is_edited ? 'bg-amber-50/90 hover:bg-amber-100/70 border-l-4 border-l-amber-500' : 'hover:bg-slate-50';
                const editBadgeHtml = c.is_edited
                    ? `<div class="mt-0.5 text-[10px] font-semibold text-amber-800 bg-amber-100/90 border border-amber-200 rounded px-1.5 py-0.5 inline-block" title="${(c.edit_note || '').replace(/"/g, '&quot;')}">${c.edit_note || 'Admin Edited'}</div>`
                    : '';
                html += `
                    <tr class="${editedRowCls}">
                        <td class="py-2 px-3 border-r border-slate-100 font-mono font-semibold">
                            <div>${c.day_num}</div>
                            ${editBadgeHtml}
                        </td>
                        <td class="py-2 px-3 border-r border-slate-100">${c.shift}</td>
                        <td class="py-2 px-3 border-r border-slate-100">${c.milk_type}</td>
                        <td class="py-2 px-3 border-r border-slate-100 text-right font-mono font-bold">${parseFloat(c.quantity_liters).toFixed(2)}</td>
                        <td class="py-2 px-3 border-r border-slate-100 text-right font-mono text-emerald-700 font-bold">${parseFloat(c.fat).toFixed(1)}</td>
                        <td class="py-2 px-3 border-r border-slate-100 text-right font-mono">${parseFloat(c.snf).toFixed(1)}</td>
                        <td class="py-2 px-3 border-r border-slate-100 text-right font-mono">${parseFloat(c.clr).toFixed(1)}</td>
                        <td class="py-2 px-3 border-r border-slate-100 text-right font-mono">${parseFloat(c.applied_rate).toFixed(2)}</td>
                        <td class="py-2 px-3 text-right font-mono font-bold text-slate-900">${parseFloat(c.milk_amount !== undefined ? c.milk_amount : (c.gross_amount || (c.quantity_liters * c.applied_rate))).toFixed(2)}</td>
                    </tr>
                `;
            });
            tbody.innerHTML = html;
        }

        const t = currentReviewData.totals;
        tfoot.innerHTML = `
            <tr>
                <td class="py-2 px-3 border-r border-slate-200">Total</td>
                <td class="py-2 px-3 border-r border-slate-200">-</td>
                <td class="py-2 px-3 border-r border-slate-200">-</td>
                <td class="py-2 px-3 border-r border-slate-200 text-right font-mono">${parseFloat(t.total_quantity).toFixed(2)}</td>
                <td class="py-2 px-3 border-r border-slate-200 text-right font-mono">${parseFloat(t.avg_fat).toFixed(1)}</td>
                <td class="py-2 px-3 border-r border-slate-200 text-right font-mono">${parseFloat(t.avg_snf).toFixed(1)}</td>
                <td class="py-2 px-3 border-r border-slate-200 text-right font-mono">${parseFloat(t.avg_clr).toFixed(1)}</td>
                <td class="py-2 px-3 border-r border-slate-200 text-right font-mono">${parseFloat(t.avg_rate).toFixed(2)}</td>
                <td class="py-2 px-3 text-right font-mono">${parseFloat(t.milk_amount).toFixed(2)}</td>
            </tr>
        `;
    }

    function renderReviewCattleFeedsTable() {
        if (!currentReviewData) return;
        const container = document.getElementById('revCattleFeedsContainer');
        document.getElementById('revFeedPaymentReceived').textContent = parseFloat(currentReviewData.feed_payment_received || 0).toFixed(2);
        document.getElementById('revFeedBalanceDue').textContent = parseFloat(currentReviewData.feed_remaining_balance || 0).toFixed(2);

        const feeds = currentReviewData.cattle_feeds || [];
        if (feeds.length === 0) {
            container.innerHTML = `<div class="py-6 text-center text-slate-500 font-semibold text-sm">No Records Found.</div>`;
            return;
        }

        let rows = '';
        feeds.forEach(f => {
            rows += `
                <tr class="border-b border-slate-100 text-left">
                    <td class="py-2 px-3 font-mono">${f.entry_date || '-'}</td>
                    <td class="py-2 px-3 font-semibold text-slate-800">${f.item_name}</td>
                    <td class="py-2 px-3 text-right font-mono">${parseFloat(f.quantity || 1).toFixed(2)} ${f.unit || ''}</td>
                    <td class="py-2 px-3 text-right font-mono">₹${parseFloat(f.amount || 0).toFixed(2)}</td>
                    <td class="py-2 px-3 text-right font-mono text-emerald-700">₹${parseFloat(f.paid_amount || 0).toFixed(2)}</td>
                    <td class="py-2 px-3 text-right font-mono font-bold text-rose-600">₹${parseFloat(f.remaining_amount || 0).toFixed(2)}</td>
                </tr>
            `;
        });

        container.innerHTML = `
            <div class="overflow-x-auto -m-4">
                <table class="w-full text-xs border-collapse">
                    <thead class="bg-slate-50 text-slate-500 font-bold border-b border-slate-200 text-[11px] text-left">
                        <tr>
                            <th class="py-2 px-3">Date</th>
                            <th class="py-2 px-3">Product / Item</th>
                            <th class="py-2 px-3 text-right">Qty</th>
                            <th class="py-2 px-3 text-right">Total</th>
                            <th class="py-2 px-3 text-right">Paid</th>
                            <th class="py-2 px-3 text-right">Balance Due</th>
                        </tr>
                    </thead>
                    <tbody>${rows}</tbody>
                </table>
            </div>
        `;
    }

    function recalcReviewSummary() {
        if (!currentReviewData) return;

        const milkAmount = parseFloat(currentReviewData.totals.milk_amount || 0);

        const otherCr = parseFloat(document.getElementById('revInputOtherCredit').value || 0);
        const transportCr = parseFloat(document.getElementById('revInputTransportCredit').value || 0);
        const subsidyCr = parseFloat(document.getElementById('revInputSubsidyCredit').value || 0);
        const incentiveCr = parseFloat(document.getElementById('revInputIncentiveCredit').value || 0);
        const totalAdditions = otherCr + transportCr + subsidyCr + incentiveCr;
        const totalAmount = milkAmount + totalAdditions;

        // Calculate dynamic category deductions
        let totalDeductions = 0.0;
        let totalOrigBal = 0.0;
        let totalRemainingBal = 0.0;
        let hasValidationError = false;

        const dedInputs = Array.from(document.querySelectorAll('#revDeductionsTbody input[id^="input_ded_"]'));
        if (dedInputs.length > 0) {
            const inputsData = dedInputs.map(inp => {
                const key = inp.dataset.key;
                const orig = parseFloat(inp.dataset.orig || 0);
                const raw = parseFloat(inp.value);
                const val = (isNaN(raw) || raw < 0) ? 0 : raw;
                return { inp, key, orig, val, rawIsNaN: isNaN(raw) };
            });

            inputsData.forEach(item => {
                totalOrigBal += item.orig;
                const isFixed = item.inp.dataset.fixed === "true";

                if (isFixed) {
                    // Fixed dairy charges (Stationery, Management Charges) are always applied
                    totalDeductions += item.val;
                    const remBal = Math.max(0, item.orig - item.val);
                    totalRemainingBal += remBal;
                    const remCell = document.getElementById('rem_bal_' + item.key);
                    if (remCell) remCell.textContent = remBal.toFixed(2);
                    return;
                }

                // Sum deductions of all OTHER inputs
                const otherSum = inputsData
                    .filter(o => o.key !== item.key)
                    .reduce((sum, o) => {
                        const oVal = (o.orig > 0 && o.val > o.orig) ? 0 : o.val;
                        return sum + oVal;
                    }, 0);

                const availablePayment = Math.max(0, totalAmount - otherSum);
                const maxAllowed = item.orig > 0 ? Math.min(item.orig, availablePayment) : 0;

                const errDiv = document.getElementById('err_ded_' + item.key);
                if (item.orig > 0 && item.val > item.orig) {
                    hasValidationError = true;
                    if (errDiv) {
                        errDiv.textContent = `Deduction ${formatDeductNum(item.val)} must be <= ${formatDeductNum(item.orig)}`;
                        errDiv.classList.remove('hidden');
                    }
                    item.inp.classList.add('border-rose-500', 'bg-rose-50');
                } else if (item.val > maxAllowed && totalAmount > 0) {
                    hasValidationError = true;
                    if (errDiv) {
                        errDiv.textContent = `Cannot exceed total bill amount. Max allowed: ${formatDeductNum(maxAllowed)}`;
                        errDiv.classList.remove('hidden');
                    }
                    item.inp.classList.add('border-rose-500', 'bg-rose-50');
                } else {
                    if (errDiv) {
                        errDiv.textContent = '';
                        errDiv.classList.add('hidden');
                    }
                    item.inp.classList.remove('border-rose-500', 'bg-rose-50');
                }

                const appliedDed = (item.orig > 0 && item.val > item.orig) ? 0 : item.val;
                const remBal = Math.max(0, item.orig - appliedDed);

                totalDeductions += appliedDed;
                totalRemainingBal += remBal;

                const remCell = document.getElementById('rem_bal_' + item.key);
                if (remCell) {
                    remCell.textContent = remBal.toFixed(2);
                }
            });

            // Live synchronize left-side detailed deductions table
            if (currentReviewData && currentReviewData.detailed_deductions) {
                let detTotDed = 0;
                let detTotBal = 0;

                // Track remaining deductible pool per category key
                const poolByKey = {};
                inputsData.forEach(inp => {
                    const ik = (inp.key || '').toLowerCase();
                    poolByKey[ik] = (inp.orig > 0 && inp.val > inp.orig) ? 0 : inp.val;
                });

                currentReviewData.detailed_deductions.forEach((dItem, idx) => {
                    const orig = parseFloat(dItem.original_amount || 0);
                    let ded = parseFloat(dItem.deducted_amount || 0);

                    // Find matching input key
                    const dk = (dItem.key || '').toLowerCase();
                    const dc = (dItem.category || '').toLowerCase();
                    const matchedInp = inputsData.find(inp => {
                        const ik = (inp.key || '').toLowerCase();
                        return (dk && ik === dk) || (dc && ik === dc) || (dc && ik.includes(dc)) || (dk && dk.includes(ik)) || (dc && dc.includes(ik));
                    });

                    if (matchedInp) {
                        const ik = (matchedInp.key || '').toLowerCase();
                        const avail = poolByKey[ik] !== undefined ? poolByKey[ik] : orig;
                        ded = Math.min(orig, Math.max(0, avail));
                        if (poolByKey[ik] !== undefined) {
                            poolByKey[ik] = Math.max(0, poolByKey[ik] - ded);
                        }
                    }
                    const bal = Math.max(0, orig - ded);
                    detTotDed += ded;
                    detTotBal += bal;

                    const cDed = document.getElementById('det_ded_' + idx);
                    const cBal = document.getElementById('det_bal_' + idx);
                    if (cDed) cDed.textContent = '₹' + ded.toFixed(2);
                    if (cBal) cBal.textContent = '₹' + bal.toFixed(2);
                });

                const totalDedElem = document.getElementById('revDetailedTotalDeducted');
                const totalBalElem = document.getElementById('revDetailedTotalBalance');
                if (totalDedElem) totalDedElem.textContent = '₹' + detTotDed.toFixed(2);
                if (totalBalElem) totalBalElem.textContent = '₹' + detTotBal.toFixed(2);
            }
        } else {
            const feedDed = parseFloat(document.getElementById('revInputFeedDeduction') ? document.getElementById('revInputFeedDeduction').value : 0);
            const advDed = parseFloat(document.getElementById('revInputAdvanceDeduction') ? document.getElementById('revInputAdvanceDeduction').value : 0);
            const statDed = parseFloat(document.getElementById('revInputStationaryDeduction') ? document.getElementById('revInputStationaryDeduction').value : 0);
            totalDeductions = feedDed + advDed + statDed;
        }

        const rawPayable = Math.max(0, totalAmount - totalDeductions);
        const roundedPayable = Math.round(rawPayable);
        const roundOff = roundedPayable - rawPayable;

        document.getElementById('revTotalAdditionsCell').textContent = totalAdditions.toFixed(2);
        document.getElementById('revTotalOrigBalanceCell').textContent = totalOrigBal.toFixed(2);
        document.getElementById('revTotalDeductionsCell').textContent = totalDeductions.toFixed(2);
        document.getElementById('revTotalRemainingBalanceCell').textContent = totalRemainingBal.toFixed(2);
        document.getElementById('revTotalDepositCell').textContent = parseFloat(currentReviewData.farmer.anamat || 0).toFixed(2);

        document.getElementById('revSummaryMilkAmount').textContent = milkAmount.toFixed(2);
        document.getElementById('revSummaryAdditions').textContent = totalAdditions.toFixed(2);
        document.getElementById('revSummaryTotalAmount').textContent = totalAmount.toFixed(2);
        document.getElementById('revSummaryTotalDeduction').textContent = totalDeductions.toFixed(2);
        document.getElementById('revSummaryRoundOff').textContent = (roundOff >= 0 ? '+' : '') + roundOff.toFixed(2);

        const netElem = document.getElementById('revSummaryNetPayment');
        if (netElem) {
            netElem.textContent = '₹' + roundedPayable.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            netElem.className = 'text-lg font-black text-emerald-600 font-mono';
        }

        const balElem = document.getElementById('revSummaryBalance');
        if (balElem) {
            balElem.textContent = totalRemainingBal.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        const saveBtn = document.getElementById('revSaveInvoiceBtn');
        if (saveBtn) {
            if (hasValidationError) {
                saveBtn.disabled = true;
                saveBtn.classList.add('opacity-50', 'cursor-not-allowed');
            } else {
                saveBtn.disabled = false;
                saveBtn.classList.remove('opacity-50', 'cursor-not-allowed');
            }
        }
    }

    function saveAndVerifyCurrentInvoice() {
        if (!currentReviewData) return;

        const saveSubmitBtn = document.getElementById('revSaveInvoiceBtn');
        if (saveSubmitBtn && saveSubmitBtn.disabled && saveSubmitBtn.classList.contains('cursor-not-allowed')) {
            alert('Please fix deduction amounts before saving.');
            return;
        }

        const saveSubmitBtnText = document.getElementById('revSaveBtnText');
        if (saveSubmitBtn) saveSubmitBtn.disabled = true;
        if (saveSubmitBtnText) saveSubmitBtnText.textContent = 'Saving...';

        const categoryDeductions = {};
        let feedDed = 0, advDed = 0, statDed = 0;
        const dedInputs = document.querySelectorAll('#revDeductionsTbody input[id^="input_ded_"]');
        dedInputs.forEach(inp => {
            const key = inp.dataset.key;
            if (key) {
                const val = parseFloat(inp.value || 0);
                categoryDeductions[key] = val;
                const kLower = key.toLowerCase();
                if (kLower.includes('advance') || kLower.includes('loan')) {
                    advDed += val;
                } else if (kLower.includes('feed') || kLower.includes('food') || kLower.includes('product')) {
                    feedDed += val;
                } else if (kLower.includes('stationary')) {
                    statDed += val;
                }
            }
        });

        const payload = {
            other_credit: parseFloat(document.getElementById('revInputOtherCredit').value || 0),
            transport_credit: parseFloat(document.getElementById('revInputTransportCredit').value || 0),
            subsidy_credit: parseFloat(document.getElementById('revInputSubsidyCredit').value || 0),
            incentive_credit: parseFloat(document.getElementById('revInputIncentiveCredit').value || 0),
            feed_deduction: feedDed,
            advance_deduction: advDed,
            stationary_deduction: statDed,
            category_deductions: categoryDeductions,
        };

        fetch(`/farmer-invoices/verify-save/${currentReviewData.id}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify(payload)
        })
        .then(res => res.json())
        .then(resp => {
            if (saveSubmitBtn) saveSubmitBtn.disabled = false;
            if (saveSubmitBtnText) saveSubmitBtnText.textContent = 'Save Invoice';
            hasSavedAnyInQueue = true;

            const toast = document.getElementById('revToast');
            if (reviewQueueIndex < reviewQueueIds.length - 1) {
                // Move automatically to the next invoice one-by-one!
                toast.textContent = `Saved #${currentReviewData.invoice_number}! Loading next (${reviewQueueIndex + 2}/${reviewQueueIds.length})...`;
                toast.classList.remove('hidden');
                setTimeout(() => {
                    toast.classList.add('hidden');
                }, 1800);
                reviewQueueIndex++;
                loadCurrentReviewInvoice();
            } else {
                // All invoices in the selected queue have been verified & saved
                toast.textContent = `All ${reviewQueueIds.length} invoice(s) verified & moved to Generated state!`;
                toast.classList.remove('hidden');
                setTimeout(() => {
                    window.location.href = "{{ route('farmer-invoices.index', ['start_date' => $startDate, 'end_date' => $endDate, 'status_tab' => 'generated']) }}";
                }, 600);
            }
        })
        .catch(() => {
            if (saveSubmitBtn) saveSubmitBtn.disabled = false;
            if (saveSubmitBtnText) saveSubmitBtnText.textContent = 'Save Invoice';
            alert('Failed to save invoice. Please check values and try again.');
        });
    }

    // Print Bank Sheet for Selected Checkboxes
    function printSelectedBankSheet() {
        const selected = Array.from(document.querySelectorAll('.row-checkbox:checked')).map(cb => cb.value);
        if (selected.length === 0) {
            alert('Please select at least one invoice.');
            return;
        }
        const url = "{{ route('farmer-invoices.bank-payment-print') }}?selected_ids=" + encodeURIComponent(selected.join(',')) + "&start_date={{ $startDate }}&end_date={{ $endDate }}";
        window.open(url, '_blank');
    }

    // Bulk Approve Selected Pending Invoices
    function submitBulkApprove() {
        const selected = Array.from(document.querySelectorAll('.row-checkbox:checked')).map(cb => cb.value);
        if (selected.length === 0) return;

        const form = document.getElementById('bulkApproveForm');
        const inputsContainer = document.getElementById('bulkApproveInputs');
        inputsContainer.innerHTML = '';
        selected.forEach(id => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'invoice_ids[]';
            input.value = id;
            inputsContainer.appendChild(input);
        });
        form.submit();
    }

    // Bulk Delete Action
    function submitBulkDelete() {
        const checkedBoxes = Array.from(document.querySelectorAll('.row-checkbox:checked'));
        if (checkedBoxes.length === 0) return;

        const isGeneratedTab = '{{ $statusTab }}' === 'generated';
        if (isGeneratedTab) {
            const settledBoxes = checkedBoxes.filter(cb => cb.getAttribute('data-settled') === 'true');
            if (settledBoxes.length > 0) {
                alert('चुनी गई इनवॉइस में ' + settledBoxes.length + ' सेटल (Paid) इनवॉइस शामिल हैं। सेटल हो चुकी इनवॉइस को डिलीट या रिवर्ट नहीं किया जा सकता। कृपया पहले सेटलमेंट डिलीट करें या केवल अनसेटल इनवॉइस चुनें।');
                return;
            }
        }

        const selected = checkedBoxes.map(cb => cb.value);
        const confirmMsg = isGeneratedTab
            ? ('क्या आप चुने गए ' + selected.length + ' जनरेटेड इनवॉइस को Revert करके वापस Pending में भेजना चाहते हैं?\n\nRevert करने पर डिडक्शन वॉलेट का बैलेंस वापस रीस्टोर हो जाएगा।')
            : ('क्या आप चुने गए ' + selected.length + ' पेंडिंग इनवॉइस को हटाना चाहते हैं?');
        if (!confirm(confirmMsg)) return;

        const form = document.getElementById('bulkDeleteForm');
        const inputsContainer = document.getElementById('bulkDeleteInputs');
        inputsContainer.innerHTML = '';
        selected.forEach(id => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'invoice_ids[]';
            input.value = id;
            inputsContainer.appendChild(input);
        });
        form.submit();
    }

    // ================= Quick In-Page Preview Modal =================
    function openInvoicePreviewModal(invoiceId) {
        currentPreviewInvoiceId = invoiceId;
        const modal = document.getElementById('invoicePreviewModal');
        const content = document.getElementById('previewModalContent');
        const title = document.getElementById('previewTitle');
        const subtitle = document.getElementById('previewSubtitle');

        modal.classList.remove('hidden');
        content.innerHTML = `
            <div class="flex items-center justify-center py-12 text-slate-400">
                <i data-lucide="loader-2" class="w-6 h-6 animate-spin text-emerald-600 mr-2"></i>
                <span class="text-xs">Loading invoice details...</span>
            </div>
        `;
        if (window.lucide) window.lucide.createIcons();

        fetch(`/farmer-invoices/preview/${invoiceId}`)
            .then(res => res.json())
            .then(data => {
                title.textContent = `Invoice #${data.invoice_number} - ${data.farmer.name}`;
                subtitle.textContent = `Billing Period: ${data.period_start} to ${data.period_end}`;

                let collectionsRows = '';
                if (data.collections && data.collections.length > 0) {
                    data.collections.forEach(c => {
                        const rowCls = c.is_edited ? 'border-b border-amber-200 bg-amber-50/90 text-slate-800 border-l-4 border-l-amber-500' : 'border-b border-slate-100 text-slate-700';
                        const noteHtml = c.is_edited
                            ? `<div class="mt-0.5 text-[10px] font-semibold text-amber-800">${c.edit_note || 'Admin Edited'}</div>`
                            : '';
                        collectionsRows += `
                            <tr class="${rowCls}">
                                <td class="py-1.5 px-2 font-mono">
                                    <div>${c.collection_date}</div>
                                    ${noteHtml}
                                </td>
                                <td class="py-1.5 px-2 capitalize">${c.shift || '-'}</td>
                                <td class="py-1.5 px-2 capitalize">${c.milk_type || '-'}</td>
                                <td class="py-1.5 px-2 text-right font-mono font-semibold">${parseFloat(c.quantity_liters || 0).toFixed(2)}</td>
                                <td class="py-1.5 px-2 text-right font-mono">${parseFloat(c.fat || 0).toFixed(1)}</td>
                                <td class="py-1.5 px-2 text-right font-mono">${parseFloat(c.clr || 0).toFixed(1)} / ${parseFloat(c.snf || 0).toFixed(1)}</td>
                                <td class="py-1.5 px-2 text-right font-mono">₹${parseFloat(c.applied_rate || 0).toFixed(2)}</td>
                                <td class="py-1.5 px-2 text-right font-mono font-bold text-slate-900">₹${parseFloat(c.net_amount || 0).toFixed(2)}</td>
                            </tr>
                        `;
                    });
                } else {
                    collectionsRows = `<tr><td colspan="8" class="py-3 text-center text-slate-400 text-xs">No milk collection entries in this period</td></tr>`;
                }

                let deductionsRows = '';
                if (data.categories_breakdown && data.categories_breakdown.length > 0) {
                    data.categories_breakdown.forEach(cat => {
                        const orig = parseFloat(cat.original_balance || 0);
                        const ded = parseFloat(cat.deducted_amount || 0);
                        const rem = parseFloat(cat.remaining_balance || 0);
                        if (orig > 0 || ded > 0) {
                            deductionsRows += `
                                <tr class="border-b border-slate-100 text-slate-700">
                                    <td class="py-1.5 px-2 font-semibold">${cat.name}</td>
                                    <td class="py-1.5 px-2 text-right font-mono text-slate-500">₹${orig.toFixed(2)}</td>
                                    <td class="py-1.5 px-2 text-right font-mono font-bold text-rose-700">- ₹${ded.toFixed(2)}</td>
                                    <td class="py-1.5 px-2 text-right font-mono font-bold text-amber-700">₹${rem.toFixed(2)}</td>
                                </tr>
                            `;
                        }
                    });
                } else if (data.deductions && data.deductions.length > 0) {
                    data.deductions.forEach(d => {
                        const dDate = (d.entry_date || '-').toString().substring(0, 10);
                        const dRemark = d.comments || d.remarks || '-';
                        deductionsRows += `
                            <tr class="border-b border-slate-100 text-slate-700">
                                <td class="py-1.5 px-2 font-medium capitalize">${(d.deduction_type || 'Deduction').replace(/_/g, ' ')}</td>
                                <td class="py-1.5 px-2 text-right font-mono text-slate-500">₹${parseFloat(d.amount || 0).toFixed(2)}</td>
                                <td class="py-1.5 px-2 text-right font-mono font-bold text-rose-700">- ₹${parseFloat(d.amount || 0).toFixed(2)}</td>
                                <td class="py-1.5 px-2 text-right font-mono font-bold text-amber-700">₹0.00</td>
                            </tr>
                        `;
                    });
                }
                if (!deductionsRows) {
                    deductionsRows = `<tr><td colspan="4" class="py-3 text-center text-slate-400 text-xs">No deductions recorded</td></tr>`;
                }

                content.innerHTML = `
                    <div class="border border-slate-200 rounded-2xl p-4 sm:p-6 bg-white space-y-5 font-sans">
                        <div class="flex flex-wrap items-start justify-between pb-4 border-b border-slate-200 gap-4">
                            <div>
                                <h2 class="text-lg font-black text-slate-900 tracking-tight">DAIRY ERP BILLING</h2>
                                <p class="text-xs text-slate-500">Official Milk Procurement & Settlement Voucher</p>
                            </div>
                            <div class="text-right">
                                <span class="px-2.5 py-1 bg-emerald-100 text-emerald-800 text-xs font-mono font-bold rounded-lg">${data.invoice_number}</span>
                                <div class="text-[11px] text-slate-500 mt-1">Period: <span class="font-bold text-slate-700">${data.period_start}</span> to <span class="font-bold text-slate-700">${data.period_end}</span></div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 bg-slate-50 p-4 rounded-xl text-xs border border-slate-100">
                            <div>
                                <div class="text-slate-400 font-bold uppercase text-[10px]">Farmer Information</div>
                                <div class="font-bold text-slate-900 text-sm mt-0.5">${data.farmer.name} ${data.farmer.name_hi ? ' (' + data.farmer.name_hi + ')' : ''}</div>
                                <div class="text-slate-600 mt-0.5">Code: <span class="font-bold font-mono text-slate-800">${data.farmer.code}</span> | Phone: ${data.farmer.phone || 'N/A'}</div>
                            </div>
                            <div>
                                <div class="text-slate-400 font-bold uppercase text-[10px]">Bank Transfer Details</div>
                                <div class="text-slate-700 mt-0.5">Bank: <span class="font-semibold text-slate-900">${data.farmer.bank_name || 'N/A'}</span></div>
                                <div class="text-slate-700">A/C No: <span class="font-mono font-bold text-slate-900">${data.farmer.account_number || 'N/A'}</span></div>
                                <div class="text-slate-700">IFSC: <span class="font-mono font-semibold text-slate-900">${data.farmer.ifsc_code || 'N/A'}</span></div>
                            </div>
                        </div>

                        <div>
                            <div class="text-xs font-bold uppercase tracking-wider text-slate-700 mb-2 flex items-center gap-1.5">
                                <i data-lucide="milk" class="w-4 h-4 text-sky-600"></i>
                                <span>Milk Collections (${data.collections ? data.collections.length : 0} Entries)</span>
                            </div>
                            <div class="overflow-x-auto border border-slate-200 rounded-xl">
                                <table class="w-full text-xs text-left">
                                    <thead class="bg-slate-100/80 text-slate-600 font-bold border-b border-slate-200 text-[11px]">
                                        <tr>
                                            <th class="py-2 px-2">Date</th>
                                            <th class="py-2 px-2">Shift</th>
                                            <th class="py-2 px-2">Milk</th>
                                            <th class="py-2 px-2 text-right">Liter</th>
                                            <th class="py-2 px-2 text-right">FAT %</th>
                                            <th class="py-2 px-2 text-right">CLR/SNF</th>
                                            <th class="py-2 px-2 text-right">Rate</th>
                                            <th class="py-2 px-2 text-right">Amount</th>
                                        </tr>
                                    </thead>
                                    <tbody>${collectionsRows}</tbody>
                                    <tfoot class="bg-slate-50 font-bold border-t border-slate-200">
                                        <tr>
                                            <td colspan="3" class="py-2 px-2">Total Milk</td>
                                            <td class="py-2 px-2 text-right font-mono font-black text-sky-900">${data.totals.total_quantity.toFixed(2)} L</td>
                                            <td colspan="3"></td>
                                            <td class="py-2 px-2 text-right font-mono font-black text-slate-900">₹${data.totals.milk_amount.toFixed(2)}</td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>

                        <div>
                            <div class="text-xs font-bold uppercase tracking-wider text-slate-700 mb-2 flex items-center gap-1.5">
                                <i data-lucide="minus-circle" class="w-4 h-4 text-rose-600"></i>
                                <span>Deductions & Deposits</span>
                            </div>
                            <div class="overflow-x-auto border border-slate-200 rounded-xl">
                                <table class="w-full text-xs text-left">
                                    <thead class="bg-slate-100/80 text-slate-600 font-bold border-b border-slate-200 text-[11px]">
                                        <tr>
                                            <th class="py-2 px-2">Deduction Category</th>
                                            <th class="py-2 px-2 text-right">Original Balance</th>
                                            <th class="py-2 px-2 text-right">Deducted In Bill</th>
                                            <th class="py-2 px-2 text-right">Remaining Balance</th>
                                        </tr>
                                    </thead>
                                    <tbody>${deductionsRows}</tbody>
                                </table>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 bg-emerald-50/60 p-4 rounded-2xl border border-emerald-200 text-xs">
                            <div class="p-2 bg-white rounded-xl border border-emerald-100">
                                <span class="text-[10px] font-bold text-slate-400 uppercase">Milk Amount (C)</span>
                                <div class="text-sm font-black text-slate-900 font-mono mt-0.5">₹${data.totals.milk_amount.toFixed(2)}</div>
                            </div>
                            <div class="p-2 bg-white rounded-xl border border-emerald-100">
                                <span class="text-[10px] font-bold text-slate-400 uppercase">Total Credit (B)</span>
                                <div class="text-sm font-black text-amber-700 font-mono mt-0.5">+ ₹${data.totals.total_credit.toFixed(2)}</div>
                            </div>
                            <div class="p-2 bg-white rounded-xl border border-emerald-100">
                                <span class="text-[10px] font-bold text-slate-400 uppercase">Deductions (A)</span>
                                <div class="text-sm font-black text-rose-700 font-mono mt-0.5">- ₹${data.totals.total_deduction.toFixed(2)}</div>
                            </div>
                            <div class="p-2 bg-emerald-600 text-white rounded-xl shadow-xs">
                                <span class="text-[10px] font-bold uppercase opacity-90">Net Payment</span>
                                <div class="text-base font-black font-mono mt-0.5">₹${data.totals.net_payment.toFixed(2)}</div>
                            </div>
                        </div>
                    </div>
                `;

                if (window.lucide) window.lucide.createIcons();
            });
    }

    function closeInvoicePreviewModal() {
        document.getElementById('invoicePreviewModal').classList.add('hidden');
    }

    function printFromPreviewModal() {
        if (currentPreviewInvoiceId) {
            window.open(`/farmer-invoices/print/${currentPreviewInvoiceId}`, '_blank');
        }
    }

    // ================= INLINE COLLECTIONS EDITOR (SAME-PAGE AJAX) =================
    let inlineColRows = [];
    let inlineColDeletedIds = [];
    let inlineRateTimers = {};

    function openInlineCollectionsEditor() {
        const invoiceId = reviewQueueIds[reviewQueueIndex];
        if (!currentReviewData || !invoiceId) return;

        document.getElementById('inlineColSubtitle').textContent =
            `Farmer: ${currentReviewData.farmer.code} - ${currentReviewData.farmer.name} | Period: ${currentReviewData.period_start_display} To ${currentReviewData.period_end_display}`;

        inlineColDeletedIds = [];
        inlineColRows = (currentReviewData.collections || []).map(c => ({
            id: c.id,
            collection_date: c.collection_date,
            shift: (c.shift || 'morning').toLowerCase(),
            milk_type: (c.milk_type || 'cow').toLowerCase(),
            quantity_liters: parseFloat(c.quantity_liters || 0),
            fat: parseFloat(c.fat || 0),
            snf: parseFloat(c.snf || 0),
            clr: parseFloat(c.clr || 0),
            applied_rate: parseFloat(c.applied_rate || 0),
            milk_amount: parseFloat(c.milk_amount || 0),
            notes: c.notes || '',
            orig: {
                collection_date: c.collection_date,
                shift: (c.shift || 'morning').toLowerCase(),
                milk_type: (c.milk_type || 'cow').toLowerCase(),
                quantity_liters: parseFloat(c.quantity_liters || 0),
                fat: parseFloat(c.fat || 0),
                snf: parseFloat(c.snf || 0),
                clr: parseFloat(c.clr || 0),
                applied_rate: parseFloat(c.applied_rate || 0),
            },
            dirty: false,
            isNew: false,
        }));

        hideInlineColAlert();
        renderInlineCollectionsRows();
        document.getElementById('inlineCollectionsModal').classList.remove('hidden');
        if (window.lucide) window.lucide.createIcons();
    }

    function closeInlineCollectionsEditor() {
        document.getElementById('inlineCollectionsModal').classList.add('hidden');
    }

    function showInlineColAlert(msg, isError = true) {
        const el = document.getElementById('inlineColAlert');
        el.textContent = msg;
        el.className = isError
            ? 'mx-5 mt-3 px-3.5 py-2 rounded-lg text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200'
            : 'mx-5 mt-3 px-3.5 py-2 rounded-lg text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200';
        el.classList.remove('hidden');
    }

    function hideInlineColAlert() {
        document.getElementById('inlineColAlert').classList.add('hidden');
    }

    function addInlineCollectionRow() {
        if (!currentReviewData) return;
        const defaultDate = currentReviewData.period_end || currentReviewData.period_start;
        inlineColRows.push({
            id: null,
            collection_date: defaultDate,
            shift: 'morning',
            milk_type: 'cow',
            quantity_liters: '',
            fat: '',
            snf: '',
            clr: '',
            applied_rate: '',
            milk_amount: 0,
            dirty: true,
            isNew: true,
        });
        renderInlineCollectionsRows();
        if (window.lucide) window.lucide.createIcons();
    }

    function removeInlineCollectionRow(idx) {
        const row = inlineColRows[idx];
        if (!row) return;
        if (!row.isNew && row.id) {
            inlineColDeletedIds.push(row.id);
        }
        inlineColRows.splice(idx, 1);
        renderInlineCollectionsRows();
        if (window.lucide) window.lucide.createIcons();
    }

    function onInlineColFieldChange(idx, field, value, triggerRate = false) {
        const row = inlineColRows[idx];
        if (!row) return;
        row[field] = value;
        row.dirty = true;

        if (field === 'quantity_liters' || field === 'applied_rate') {
            const qty = parseFloat(row.quantity_liters || 0);
            const rate = parseFloat(row.applied_rate || 0);
            row.milk_amount = +(qty * rate).toFixed(2);
            const amtEl = document.getElementById(`inlineColAmt_${idx}`);
            if (amtEl) amtEl.textContent = row.milk_amount.toFixed(2);
            recalcInlineCollectionsTotals();
        }

        if (triggerRate) {
            clearTimeout(inlineRateTimers[idx]);
            inlineRateTimers[idx] = setTimeout(() => fetchInlineRowRate(idx), 250);
        }
    }

    function fetchInlineRowRate(idx) {
        const row = inlineColRows[idx];
        if (!row || !currentReviewData) return;

        const fat = parseFloat(row.fat || 0);
        const snf = parseFloat(row.snf || 0);
        const clr = parseFloat(row.clr || 0);
        if (fat <= 0 && snf <= 0 && clr <= 0) return;

        fetch(`{{ route('collections.calc-rate') }}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
            },
            body: JSON.stringify({
                farmer_id: currentReviewData.farmer.id,
                fat: fat,
                snf: snf,
                clr: clr,
                milk_type: row.milk_type || 'cow',
                shift: row.shift || 'morning',
                quantity_liters: parseFloat(row.quantity_liters || 0),
            })
        })
        .then(r => r.json())
        .then(res => {
            if (res && res.rate !== undefined && parseFloat(res.rate) > 0) {
                row.applied_rate = parseFloat(res.rate).toFixed(2);
                if (res.snf !== undefined && parseFloat(res.snf) > 0) row.snf = parseFloat(res.snf).toFixed(1);
                if (res.clr !== undefined && parseFloat(res.clr) > 0) row.clr = parseFloat(res.clr).toFixed(1);

                const qty = parseFloat(row.quantity_liters || 0);
                row.milk_amount = res.gross_amount !== undefined && qty > 0
                    ? parseFloat(res.gross_amount)
                    : +(qty * parseFloat(row.applied_rate)).toFixed(2);

                const rateEl = document.getElementById(`inlineColRate_${idx}`);
                const snfEl = document.getElementById(`inlineColSnf_${idx}`);
                const clrEl = document.getElementById(`inlineColClr_${idx}`);
                const amtEl = document.getElementById(`inlineColAmt_${idx}`);
                if (rateEl) rateEl.value = row.applied_rate;
                if (snfEl && row.snf !== '') snfEl.value = row.snf;
                if (clrEl && row.clr !== '') clrEl.value = row.clr;
                if (amtEl) amtEl.textContent = row.milk_amount.toFixed(2);
                recalcInlineCollectionsTotals();
            }
        })
        .catch(() => {});
    }

    function recalcInlineCollectionsTotals() {
        let totalQty = 0, totalAmt = 0;
        inlineColRows.forEach(r => {
            totalQty += parseFloat(r.quantity_liters || 0);
            totalAmt += parseFloat(r.milk_amount || 0);
        });
        document.getElementById('inlineColTotalQty').textContent = totalQty.toFixed(2);
        document.getElementById('inlineColTotalAmt').textContent = '₹' + totalAmt.toFixed(2);
    }

    function renderInlineCollectionsRows() {
        const tbody = document.getElementById('inlineColTbody');
        if (inlineColRows.length === 0) {
            tbody.innerHTML = `<tr><td colspan="10" class="py-6 text-center text-slate-400 font-semibold">No collection rows. Click "+ Add Collection" to add one.</td></tr>`;
            recalcInlineCollectionsTotals();
            return;
        }

        let html = '';
        inlineColRows.forEach((r, idx) => {
            const rowBg = r.isNew ? 'bg-blue-50/40' : (r.dirty ? 'bg-amber-50/30' : 'hover:bg-slate-50');
            html += `
                <tr class="${rowBg}">
                    <td class="py-1.5 px-1.5 border-r border-slate-100">
                        <input type="date" value="${r.collection_date || ''}"
                               onchange="onInlineColFieldChange(${idx}, 'collection_date', this.value)"
                               class="w-full px-1.5 py-1 border border-slate-200 rounded text-[11px] font-mono">
                    </td>
                    <td class="py-1.5 px-1.5 border-r border-slate-100">
                        <select onchange="onInlineColFieldChange(${idx}, 'shift', this.value, true)"
                                class="w-full px-1.5 py-1 border border-slate-200 rounded text-[11px]">
                            <option value="morning" ${r.shift === 'morning' ? 'selected' : ''}>Morning</option>
                            <option value="evening" ${r.shift === 'evening' ? 'selected' : ''}>Evening</option>
                        </select>
                    </td>
                    <td class="py-1.5 px-1.5 border-r border-slate-100">
                        <select onchange="onInlineColFieldChange(${idx}, 'milk_type', this.value, true)"
                                class="w-full px-1.5 py-1 border border-slate-200 rounded text-[11px]">
                            <option value="cow" ${r.milk_type === 'cow' ? 'selected' : ''}>Cow</option>
                            <option value="buffalo" ${r.milk_type === 'buffalo' ? 'selected' : ''}>Buffalo</option>
                            <option value="mixed" ${r.milk_type === 'mixed' ? 'selected' : ''}>Mixed</option>
                        </select>
                    </td>
                    <td class="py-1.5 px-1.5 border-r border-slate-100">
                        <input type="number" step="0.01" min="0.1" value="${r.quantity_liters}"
                               oninput="onInlineColFieldChange(${idx}, 'quantity_liters', this.value)"
                               class="w-full px-1.5 py-1 border border-slate-200 rounded text-[11px] text-right font-mono font-bold">
                    </td>
                    <td class="py-1.5 px-1.5 border-r border-slate-100">
                        <input type="number" step="0.1" min="0" value="${r.fat}"
                               oninput="onInlineColFieldChange(${idx}, 'fat', this.value, true)"
                               class="w-full px-1.5 py-1 border border-slate-200 rounded text-[11px] text-right font-mono">
                    </td>
                    <td class="py-1.5 px-1.5 border-r border-slate-100">
                        <input type="number" step="0.1" min="0" id="inlineColSnf_${idx}" value="${r.snf}"
                               oninput="onInlineColFieldChange(${idx}, 'snf', this.value, true)"
                               class="w-full px-1.5 py-1 border border-slate-200 rounded text-[11px] text-right font-mono">
                    </td>
                    <td class="py-1.5 px-1.5 border-r border-slate-100">
                        <input type="number" step="0.1" min="0" id="inlineColClr_${idx}" value="${r.clr}"
                               oninput="onInlineColFieldChange(${idx}, 'clr', this.value, true)"
                               class="w-full px-1.5 py-1 border border-slate-200 rounded text-[11px] text-right font-mono">
                    </td>
                    <td class="py-1.5 px-1.5 border-r border-slate-100">
                        <input type="number" step="0.01" min="0" id="inlineColRate_${idx}" value="${r.applied_rate}"
                               oninput="onInlineColFieldChange(${idx}, 'applied_rate', this.value)"
                               class="w-full px-1.5 py-1 border border-slate-200 rounded text-[11px] text-right font-mono">
                    </td>
                    <td class="py-1.5 px-2 border-r border-slate-100 text-right font-mono font-bold text-slate-900">
                        <span id="inlineColAmt_${idx}">${parseFloat(r.milk_amount || 0).toFixed(2)}</span>
                    </td>
                    <td class="py-1.5 px-1.5 text-center">
                        <button type="button" onclick="removeInlineCollectionRow(${idx})" title="Remove Row"
                                class="p-1 text-rose-500 hover:text-rose-700 hover:bg-rose-50 rounded cursor-pointer">
                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                        </button>
                    </td>
                </tr>
            `;
        });

        tbody.innerHTML = html;
        recalcInlineCollectionsTotals();
    }

    async function saveInlineCollections() {
        const invoiceId = reviewQueueIds[reviewQueueIndex];
        if (!currentReviewData || !invoiceId) return;
        hideInlineColAlert();

        const btn = document.getElementById('inlineColSaveBtn');
        const btnText = document.getElementById('inlineColSaveBtnText');
        btn.disabled = true;
        btnText.textContent = 'Saving...';

        const headers = {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json',
        };

        try {
            // 1. Delete removed existing rows
            for (const delId of inlineColDeletedIds) {
                const res = await fetch(`/collections/${delId}`, { method: 'DELETE', headers });
                const data = await res.json();
                if (!res.ok || data.success === false) {
                    throw new Error(data.message || 'Failed to delete collection row.');
                }
            }
            inlineColDeletedIds = [];

            // 2. Save modified & new rows
            for (let i = 0; i < inlineColRows.length; i++) {
                const r = inlineColRows[i];
                if (!r.dirty && !r.isNew) continue;

                if (!r.collection_date || !r.quantity_liters || parseFloat(r.quantity_liters) <= 0) {
                    throw new Error(`Row ${i + 1}: Please enter a valid Date and Quantity (> 0).`);
                }

                let autoNote = r.notes || '';
                if (r.isNew) {
                    autoNote = '[Admin Added via Invoice]';
                } else if (r.orig) {
                    const changes = [];
                    if (r.collection_date !== r.orig.collection_date) changes.push(`Date ${r.orig.collection_date}→${r.collection_date}`);
                    if ((r.shift || '') !== (r.orig.shift || '')) changes.push(`Shift ${r.orig.shift}→${r.shift}`);
                    if ((r.milk_type || '') !== (r.orig.milk_type || '')) changes.push(`Milk ${r.orig.milk_type}→${r.milk_type}`);
                    if (parseFloat(r.quantity_liters || 0).toFixed(2) !== parseFloat(r.orig.quantity_liters || 0).toFixed(2)) {
                        changes.push(`Qty ${parseFloat(r.orig.quantity_liters || 0).toFixed(2)}→${parseFloat(r.quantity_liters || 0).toFixed(2)}`);
                    }
                    if (parseFloat(r.fat || 0).toFixed(1) !== parseFloat(r.orig.fat || 0).toFixed(1)) {
                        changes.push(`FAT ${parseFloat(r.orig.fat || 0).toFixed(1)}→${parseFloat(r.fat || 0).toFixed(1)}`);
                    }
                    if (parseFloat(r.snf || 0).toFixed(1) !== parseFloat(r.orig.snf || 0).toFixed(1)) {
                        changes.push(`SNF ${parseFloat(r.orig.snf || 0).toFixed(1)}→${parseFloat(r.snf || 0).toFixed(1)}`);
                    }
                    if (parseFloat(r.clr || 0).toFixed(1) !== parseFloat(r.orig.clr || 0).toFixed(1)) {
                        changes.push(`CLR ${parseFloat(r.orig.clr || 0).toFixed(1)}→${parseFloat(r.clr || 0).toFixed(1)}`);
                    }
                    if (parseFloat(r.applied_rate || 0).toFixed(2) !== parseFloat(r.orig.applied_rate || 0).toFixed(2)) {
                        changes.push(`Rate ${parseFloat(r.orig.applied_rate || 0).toFixed(2)}→${parseFloat(r.applied_rate || 0).toFixed(2)}`);
                    }
                    if (changes.length > 0) {
                        autoNote = `[Admin Edited: ${changes.join(', ')}]`;
                    }
                }

                const payload = {
                    farmer_id: currentReviewData.farmer.id,
                    collection_date: r.collection_date,
                    shift: r.shift || 'morning',
                    milk_type: r.milk_type || 'cow',
                    quantity_liters: parseFloat(r.quantity_liters),
                    fat: r.fat !== '' && r.fat !== null ? parseFloat(r.fat) : 0,
                    snf: r.snf !== '' && r.snf !== null ? parseFloat(r.snf) : 0,
                    clr: r.clr !== '' && r.clr !== null && parseFloat(r.clr) > 0 ? parseFloat(r.clr) : null,
                    applied_rate: r.applied_rate !== '' && r.applied_rate !== null ? parseFloat(r.applied_rate) : null,
                    notes: autoNote,
                };

                const url = r.isNew ? `/collections` : `/collections/${r.id}`;
                const method = r.isNew ? 'POST' : 'PUT';

                const res = await fetch(url, { method, headers, body: JSON.stringify(payload) });
                const data = await res.json();
                if (!res.ok || data.success === false) {
                    const errDetail = data.errors ? Object.values(data.errors).flat().join(' ') : (data.message || 'Validation error');
                    throw new Error(`Row ${i + 1}: ${errDetail}`);
                }

                r.dirty = false;
                r.isNew = false;
                if (data.collection && data.collection.id) {
                    r.id = data.collection.id;
                }
            }

            // 3. Sync Pending Invoice in DB
            const syncRes = await fetch(`/farmer-invoices/${invoiceId}/sync-collections`, {
                method: 'POST',
                headers,
            });
            const syncData = await syncRes.json();
            if (!syncRes.ok || syncData.success === false) {
                throw new Error(syncData.message || 'Failed to sync invoice totals.');
            }

            // 4. Update background Pending Invoices table row without reload
            if (syncData.invoice) {
                const tr = document.getElementById(`row-${syncData.invoice.id}`);
                if (tr) {
                    const fmt = (n) => parseFloat(n || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                    const qCell = tr.querySelector('[data-col="total_quantity"]');
                    const mCell = tr.querySelector('[data-col="milk_amount"]');
                    const tCell = tr.querySelector('[data-col="total_amount"]');
                    const pCell = tr.querySelector('[data-col="net_payment"]');
                    if (qCell) qCell.textContent = fmt(syncData.invoice.total_quantity);
                    if (mCell) mCell.textContent = fmt(syncData.invoice.milk_amount);
                    if (tCell) tCell.textContent = fmt(syncData.invoice.total_amount);
                    if (pCell) {
                        const np = parseFloat(syncData.invoice.net_payment || 0);
                        pCell.textContent = np < 0 ? '-₹' + fmt(Math.abs(np)) : '₹' + fmt(np);
                    }
                }
            }

            // 5. Close inline editor and reload Pending Invoice modal via AJAX
            closeInlineCollectionsEditor();
            loadCurrentReviewInvoice();
        } catch (err) {
            showInlineColAlert(err.message || 'Error saving collections.', true);
        } finally {
            btn.disabled = false;
            btnText.textContent = 'Save & Update Invoice';
        }
    }
</script>
@endpush
