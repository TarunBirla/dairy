@extends('layouts.app')

@section('title', 'Collection History')
@section('breadcrumb', 'Collection History')
@section('header_title', 'Procurement / Collection History')

@php
    $canSeeMilkSalesTab = auth()->user()->hasSubPermission('milk_sales_entry', 'view');
    $canSeeProductSalesTab = auth()->user()->hasSubPermission('product_sales', 'view');
    $canSeeDeductionsTab = auth()->user()->hasSubPermission('deductions', 'view');
@endphp

@section('header_action')
    @if(Route::has('collections.history.round-off'))
        <button type="button"
                onclick="window.dispatchEvent(new CustomEvent('open-round-off-modal'))"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-[#002e79] hover:bg-[#00225c] text-white text-xs font-semibold rounded-lg shadow-2xs transition cursor-pointer">
            <i data-lucide="calculator" class="w-3.5 h-3.5"></i>
            <span>Round Off Amount</span>
        </button>
    @endif
@endsection

@section('content')
<div class="space-y-3 w-full max-w-full" x-data="{ showRoundModal: false }" @open-round-off-modal.window="showRoundModal = true">

    <!-- Top Navigation Tabs -->
    <div class="flex flex-wrap items-center gap-1.5 p-1 bg-slate-100 rounded-2xl w-fit border border-slate-200/80 shadow-2xs">
        <a href="{{ route('collections.index') }}"
           class="px-4 py-2 rounded-xl text-xs transition inline-flex items-center gap-2 text-slate-600 hover:text-slate-900 font-semibold">
            <i data-lucide="milk" class="w-4 h-4 text-emerald-600"></i>
            <span>Collections</span>
        </a>

        <a href="{{ route('collections.history') }}"
           class="px-4 py-2 rounded-xl text-xs transition inline-flex items-center gap-2 bg-white text-emerald-800 shadow-xs font-bold border border-slate-200/60">
            <i data-lucide="history" class="w-4 h-4 text-sky-600"></i>
            <span>Collection History</span>
        </a>

        @if($canSeeMilkSalesTab)
        <a href="{{ route('collections.index', ['tab' => 'milk_sales']) }}"
           class="px-4 py-2 rounded-xl text-xs transition inline-flex items-center gap-2 text-slate-600 hover:text-slate-900 font-semibold">
            <i data-lucide="shopping-cart" class="w-4 h-4 text-emerald-600"></i>
            <span>Milk Sale</span>
        </a>
        @endif

        @if($canSeeProductSalesTab)
        <a href="{{ route('collections.index', ['tab' => 'product_sales']) }}"
           class="px-4 py-2 rounded-xl text-xs transition inline-flex items-center gap-2 text-slate-600 hover:text-slate-900 font-semibold">
            <i data-lucide="package" class="w-4 h-4 text-indigo-600"></i>
            <span>Product Sale</span>
        </a>
        @endif

        @if($canSeeDeductionsTab)
        <a href="{{ route('collections.index', ['tab' => 'deductions']) }}"
           class="px-4 py-2 rounded-xl text-xs transition inline-flex items-center gap-2 text-slate-600 hover:text-slate-900 font-semibold">
            <i data-lucide="receipt" class="w-4 h-4 text-rose-600"></i>
            <span>Deductions</span>
        </a>
        @endif
    </div>

    <!-- Summary KPI Strip -->
    <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
        <div class="bg-white rounded-xl border border-slate-200/80 px-3 py-2 shadow-2xs">
            <div class="text-[10px] font-bold uppercase text-slate-400">Entries</div>
            <div class="text-sm font-black text-slate-900 font-mono">{{ number_format($collections->total()) }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200/80 px-3 py-2 shadow-2xs">
            <div class="text-[10px] font-bold uppercase text-slate-400">Total Milk (Ltr.)</div>
            <div class="text-sm font-black text-emerald-700 font-mono">{{ number_format($totalLiters, 2) }} L</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200/80 px-3 py-2 shadow-2xs">
            <div class="text-[10px] font-bold uppercase text-slate-400">Avg FAT (%)</div>
            <div class="text-sm font-black text-amber-700 font-mono">{{ number_format($avgFat, 2) }}%</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200/80 px-3 py-2 shadow-2xs">
            <div class="text-[10px] font-bold uppercase text-slate-400">Avg SNF (%)</div>
            <div class="text-sm font-black text-indigo-700 font-mono">{{ number_format($avgSnf, 2) }}%</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200/80 px-3 py-2 shadow-2xs col-span-2 sm:col-span-1">
            <div class="text-[10px] font-bold uppercase text-slate-400">Total Amount</div>
            <div class="text-sm font-black text-slate-900 font-mono">₹{{ number_format($totalAmount, 2) }}</div>
        </div>
    </div>

    <!-- Collection History Table Card -->
    <div class="bg-white rounded-xl border border-slate-200/80 shadow-xs overflow-hidden w-full max-w-full">
        <div class="px-3 py-2 border-b border-slate-100 flex flex-wrap xl:flex-nowrap items-center justify-between gap-2">
            <div class="flex items-center gap-2 shrink-0 whitespace-nowrap">
                <h3 class="text-xs font-bold text-slate-900">
                    Collection History / दूध संकलन इतिहास
                </h3>
                <span class="px-2 py-0.5 text-[10px] rounded-full bg-slate-100 text-slate-700 border border-slate-200 font-mono font-bold">{{ $collections->total() }}</span>
            </div>

            <form method="GET" action="{{ route('collections.history') }}" class="flex flex-wrap lg:flex-nowrap items-center gap-1 text-xs min-w-0">
                <!-- Search -->
                <div class="relative shrink-0">
                    <i data-lucide="search" class="w-3 h-3 text-slate-400 absolute left-2 top-1/2 -translate-y-1/2"></i>
                    <input type="text"
                           name="search"
                           value="{{ request('search') }}"
                           placeholder="Search farmer, code, receipt..."
                           class="h-7 pl-6 pr-2 text-[11px] bg-slate-50 border border-slate-200 rounded-md text-slate-700 placeholder-slate-400 w-36 xl:w-40 focus:outline-none focus:ring-1 focus:ring-emerald-500 focus:bg-white transition">
                </div>

                <!-- From Date -->
                <div x-data="{
                         iso: '{{ request('from_date') }}',
                         disp: '{{ request('from_date') ? \Carbon\Carbon::parse(request('from_date'))->format('d/m/y') : '' }}',
                         toDisp(v) { if (!v || !/^\d{4}-\d{2}-\d{2}$/.test(v)) return ''; const p = v.split('-'); return p[2]+'/'+p[1]+'/'+p[0].slice(-2); },
                         onDisp() {
                             const m = this.disp.match(/^(\d{2})\/(\d{2})\/(\d{2,4})$/);
                             if (m) this.iso = (m[3].length === 2 ? '20' + m[3] : m[3])+'-'+m[2]+'-'+m[1];
                             else if (!this.disp.trim()) this.iso = '';
                         }
                     }" class="relative flex items-center shrink-0">
                    <input type="hidden" name="from_date" :value="iso">
                    <input type="text" x-model="disp" @input="onDisp()" placeholder="dd/mm/yy" maxlength="8" title="From Date (DD/MM/YY)"
                           class="h-7 w-[86px] pl-1.5 pr-5 text-[11px] border border-slate-200 rounded-md bg-slate-50 focus:bg-white text-slate-700 focus:outline-none focus:ring-1 focus:ring-emerald-500 transition">
                    <button type="button" @click="$refs.pkFromH.showPicker ? $refs.pkFromH.showPicker() : $refs.pkFromH.click()" class="absolute right-1 text-slate-400 hover:text-emerald-600 cursor-pointer" tabindex="-1">
                        <i data-lucide="calendar" class="w-3 h-3"></i>
                    </button>
                    <input type="date" x-ref="pkFromH" x-model="iso" @change="disp = toDisp(iso)" class="sr-only" tabindex="-1">
                </div>

                <!-- To Date -->
                <div x-data="{
                         iso: '{{ request('to_date') }}',
                         disp: '{{ request('to_date') ? \Carbon\Carbon::parse(request('to_date'))->format('d/m/y') : '' }}',
                         toDisp(v) { if (!v || !/^\d{4}-\d{2}-\d{2}$/.test(v)) return ''; const p = v.split('-'); return p[2]+'/'+p[1]+'/'+p[0].slice(-2); },
                         onDisp() {
                             const m = this.disp.match(/^(\d{2})\/(\d{2})\/(\d{2,4})$/);
                             if (m) this.iso = (m[3].length === 2 ? '20' + m[3] : m[3])+'-'+m[2]+'-'+m[1];
                             else if (!this.disp.trim()) this.iso = '';
                         }
                     }" class="relative flex items-center shrink-0">
                    <input type="hidden" name="to_date" :value="iso">
                    <input type="text" x-model="disp" @input="onDisp()" placeholder="dd/mm/yy" maxlength="8" title="To Date (DD/MM/YY)"
                           class="h-7 w-[86px] pl-1.5 pr-5 text-[11px] border border-slate-200 rounded-md bg-slate-50 focus:bg-white text-slate-700 focus:outline-none focus:ring-1 focus:ring-emerald-500 transition">
                    <button type="button" @click="$refs.pkToH.showPicker ? $refs.pkToH.showPicker() : $refs.pkToH.click()" class="absolute right-1 text-slate-400 hover:text-emerald-600 cursor-pointer" tabindex="-1">
                        <i data-lucide="calendar" class="w-3 h-3"></i>
                    </button>
                    <input type="date" x-ref="pkToH" x-model="iso" @change="disp = toDisp(iso)" class="sr-only" tabindex="-1">
                </div>

                <!-- From Time & To Time -->
                <input type="time" name="from_time" value="{{ request('from_time') }}" title="From Time"
                       class="h-7 !w-auto px-1.5 text-[11px] border border-slate-200 rounded-md bg-slate-50 focus:bg-white text-slate-700 focus:outline-none focus:ring-1 focus:ring-emerald-500 transition shrink-0">
                <input type="time" name="to_time" value="{{ request('to_time') }}" title="To Time"
                       class="h-7 !w-auto px-1.5 text-[11px] border border-slate-200 rounded-md bg-slate-50 focus:bg-white text-slate-700 focus:outline-none focus:ring-1 focus:ring-emerald-500 transition shrink-0">

                <!-- Shift -->
                <select name="shift" style="width: auto;" class="h-7 !w-auto max-w-[105px] shrink-0 px-1.5 text-[11px] border border-slate-200 rounded-md bg-slate-50 focus:bg-white text-slate-700 focus:outline-none focus:ring-1 focus:ring-emerald-500 transition">
                    <option value="">All Shifts</option>
                    <option value="morning" {{ request('shift') === 'morning' ? 'selected' : '' }}>☀️ Morning</option>
                    <option value="evening" {{ request('shift') === 'evening' ? 'selected' : '' }}>🌙 Evening</option>
                </select>

                <!-- Milk Type -->
                <select name="milk_type" style="width: auto;" class="h-7 !w-auto max-w-[110px] shrink-0 px-1.5 text-[11px] border border-slate-200 rounded-md bg-slate-50 focus:bg-white text-slate-700 focus:outline-none focus:ring-1 focus:ring-emerald-500 transition">
                    <option value="">All Types</option>
                    <option value="cow" {{ request('milk_type') === 'cow' ? 'selected' : '' }}>🐄 Cow</option>
                    <option value="buffalo" {{ request('milk_type') === 'buffalo' ? 'selected' : '' }}>🐃 Buffalo</option>
                </select>

                <!-- Route -->
                @if(isset($routes) && $routes->count() > 0)
                <select name="route_id" style="width: auto;" class="h-7 !w-auto max-w-[115px] shrink-0 px-1.5 text-[11px] border border-slate-200 rounded-md bg-slate-50 focus:bg-white text-slate-700 focus:outline-none focus:ring-1 focus:ring-emerald-500 transition">
                    <option value="">All Routes</option>
                    @foreach($routes as $rt)
                        <option value="{{ $rt->id }}" {{ (string) request('route_id') === (string) $rt->id ? 'selected' : '' }}>{{ $rt->name }}</option>
                    @endforeach
                </select>
                @endif

                <button type="submit" class="h-7 px-2.5 shrink-0 whitespace-nowrap text-[11px] font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-md shadow-2xs transition flex items-center gap-1">
                    <i data-lucide="filter" class="w-3 h-3"></i>
                    <span>Apply</span>
                </button>

                @if(request()->anyFilled(['search', 'shift', 'milk_type', 'route_id', 'from_date', 'to_date', 'from_time', 'to_time']))
                    <a href="{{ route('collections.history') }}" class="h-7 px-2 shrink-0 whitespace-nowrap text-[11px] font-semibold text-slate-600 hover:text-slate-900 bg-slate-100 hover:bg-slate-200 rounded-md flex items-center transition">
                        Reset
                    </a>
                @endif

                <button type="submit" name="export" value="csv" class="h-7 shrink-0 whitespace-nowrap inline-flex items-center gap-1 px-2 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-300 text-[11px] font-semibold rounded-md transition">
                    <i data-lucide="download" class="w-3 h-3 text-emerald-600"></i>
                    <span>CSV</span>
                </button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 border-b border-slate-200/80 text-[11px] font-bold text-slate-600 tracking-wider">
                    <tr>
                        <th class="py-2 px-2.5 text-center w-12">#</th>
                        <th class="py-2 px-2.5">Receipt</th>
                        <th class="py-2 px-2.5">Date &amp; Time</th>
                        <th class="py-2 px-2.5">Farmer Code</th>
                        <th class="py-2 px-2.5">Farmer Name</th>
                        <th class="py-2 px-2.5">Route</th>
                        <th class="py-2 px-2.5">Shift</th>
                        <th class="py-2 px-2.5">Milk Type</th>
                        <th class="py-2 px-2.5 text-right">Milk (Ltr.)</th>
                        <th class="py-2 px-2.5 text-center">FAT (%)</th>
                        <th class="py-2 px-2.5 text-center">CLR</th>
                        <th class="py-2 px-2.5 text-center">SNF (%)</th>
                        <th class="py-2 px-2.5 text-right">Rate (₹)</th>
                        <th class="py-2 px-2.5 text-right">Amount (₹)</th>
                        <th class="py-2 px-2.5 text-center pr-3 w-20">Slip</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($collections as $idx => $col)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="py-1.5 px-2.5 text-center text-slate-500 font-medium">
                                {{ $collections->total() - (($collections->currentPage() - 1) * $collections->perPage()) - $idx }}
                            </td>
                            <td class="py-1.5 px-2.5 font-mono text-[11px] text-slate-700 whitespace-nowrap">
                                {{ $col->receipt_number }}
                            </td>
                            <td class="py-1.5 px-2.5 whitespace-nowrap">
                                <div class="font-semibold text-slate-800 font-mono text-[11px]">{{ $col->collection_date ? $col->collection_date->format('d/m/Y') : '—' }}</div>
                                <div class="text-[10px] text-slate-400 font-mono">{{ $col->created_at ? $col->created_at->format('h:i A') : '' }}</div>
                            </td>
                            <td class="py-1.5 px-2.5 font-mono font-bold text-slate-900 whitespace-nowrap">
                                <span class="px-1.5 py-0.5 bg-slate-100 rounded text-slate-800 text-[11px] font-mono border border-slate-200">
                                    {{ $col->farmer->farmer_code ?? '—' }}
                                </span>
                            </td>
                            <td class="py-1.5 px-2.5">
                                <a href="{{ $col->farmer ? route('farmers.show', $col->farmer) : '#' }}" class="font-bold text-slate-900 hover:text-emerald-700 transition">
                                    {{ $col->farmer->name ?? 'N/A' }}
                                </a>
                            </td>
                            <td class="py-1.5 px-2.5 text-[11px] text-slate-600 whitespace-nowrap">
                                {{ $col->farmer->route->name ?? '—' }}
                            </td>
                            <td class="py-1.5 px-2.5 whitespace-nowrap">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold {{ $col->shift === 'morning' ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'bg-indigo-50 text-indigo-800 border border-indigo-200' }}">
                                    {{ $col->shift === 'morning' ? '☀️ Morning' : '🌙 Evening' }}
                                </span>
                            </td>
                            <td class="py-1.5 px-2.5 whitespace-nowrap">
                                @if($col->milk_type === 'cow')
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200">🐄 Cow (CM)</span>
                                @elseif($col->milk_type === 'buffalo')
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold bg-indigo-50 text-indigo-800 border border-indigo-200">🐃 Buffalo</span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">🥛 Mixed</span>
                                @endif
                            </td>
                            <td class="py-1.5 px-2.5 text-right font-bold text-slate-900 font-mono">
                                {{ number_format($col->quantity_liters, 2) }}
                            </td>
                            <td class="py-1.5 px-2.5 text-center font-mono text-slate-700">
                                {{ number_format($col->fat, 2) }}
                            </td>
                            <td class="py-1.5 px-2.5 text-center font-mono text-slate-700">
                                {{ $col->clr ? number_format($col->clr, 2) : '0.00' }}
                            </td>
                            <td class="py-1.5 px-2.5 text-center font-mono text-slate-700">
                                {{ number_format($col->snf, 2) }}
                            </td>
                            <td class="py-1.5 px-2.5 text-right font-mono text-slate-700">
                                {{ number_format($col->applied_rate, 2) }}
                            </td>
                            <td class="py-1.5 px-2.5 text-right font-bold text-emerald-700 font-mono">
                                {{ number_format($col->net_amount, 2) }}
                            </td>
                            <td class="py-1.5 px-2.5 text-center pr-3">
                                <a href="{{ route('collections.slip', $col) }}" target="_blank" title="Print Slip"
                                   class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-slate-100 hover:bg-emerald-50 text-slate-600 hover:text-emerald-700 transition">
                                    <i data-lucide="printer" class="w-3.5 h-3.5"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="15" class="py-10 text-center text-slate-400 text-xs">
                                No collection history entries found for the selected filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($collections->total() > 0)
            <div class="px-3 py-2 border-t border-slate-100 bg-slate-50/40">
                {{ $collections->links() }}
            </div>
        @endif
    </div>

    @if(Route::has('collections.history.round-off'))
    <!-- Round Off Previous Collection Amounts Modal -->
    <div x-show="showRoundModal"
         x-cloak
         @click.self="showRoundModal = false"
         @keydown.escape.window="showRoundModal = false"
         class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200 space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-lg bg-sky-50 text-[#002e79] flex items-center justify-center">
                        <i data-lucide="calculator" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Round Off Collection Amount</h3>
                        <p class="text-[11px] text-slate-500">Purani entries ka amount date range ke hisaab se round karein</p>
                    </div>
                </div>
                <button type="button" @click="showRoundModal = false" class="w-7 h-7 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 flex items-center justify-center">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>

            <form method="POST" action="{{ route('collections.history.round-off') }}" class="space-y-4 text-xs">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">From Date <span class="text-rose-500">*</span></label>
                        <input type="date" name="from_date" value="{{ request('from_date', date('Y-m-01')) }}" required
                               class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-slate-50 focus:bg-white focus:border-emerald-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">To Date <span class="text-rose-500">*</span></label>
                        <input type="date" name="to_date" value="{{ request('to_date', date('Y-m-d')) }}" required
                               class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-slate-50 focus:bg-white focus:border-emerald-500 outline-none">
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">Rounding Option <span class="text-rose-500">*</span></label>
                    <select name="rounding_mode" required class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-slate-50 focus:bg-white focus:border-emerald-500 outline-none font-semibold">
                        <option value="Round">Round (Nearest Rupee — 100.49 → 100, 100.50 → 101)</option>
                        <option value="Round Up">Round Up (100.01 → 101)</option>
                        <option value="Round Down">Round Down (100.99 → 100)</option>
                        <option value="None">Revert to Exact (Original Paise — e.g. 253.00 → 253.13)</option>
                    </select>
                </div>

                <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-[11px] text-amber-800 leading-relaxed">
                    Selected dates ke beech ki sabhi unsettled collection entries ka amount update hoga aur farmer ledger / balance automatic sync ho jayega.
                </div>

                <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button" @click="showRoundModal = false" class="px-4 py-2 rounded-xl border border-slate-200 font-semibold text-slate-600 hover:bg-slate-50">Cancel</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-[#002e79] hover:bg-[#00225c] text-white font-bold shadow-xs">Update Amount</button>
                </div>
            </form>
        </div>
    </div>
    @endif
</div>
@endsection
