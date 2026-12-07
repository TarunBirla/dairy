@extends('layouts.app')

@section('title', 'All Subscription Payments | Super Admin')
@section('header_title', 'All Payments / भुगतान रिकॉर्ड')
@section('breadcrumb', 'Super Admin / Payments')

@section('content')
<div class="space-y-6" x-data="{
    addModalOpen: false,
    newPayment: {
        dairy_id: '',
        amount: '',
        payment_date: '{{ date('Y-m-d') }}',
        payment_method: 'upi',
        transaction_id: '',
        status: 'completed',
        notes: ''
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

    <!-- Header Card -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white p-5 rounded-2xl border border-slate-200 shadow-2xs">
        <div>
            <div class="flex items-center gap-2">
                <span class="px-2.5 py-0.5 rounded-md text-xs font-bold uppercase bg-purple-100 text-purple-700 border border-purple-200">
                    Revenue & Ledger
                </span>
                <span class="text-xs text-slate-500">Super Admin Payments Master</span>
            </div>
            <h1 class="text-xl font-bold text-slate-900 mt-1">Subscription Payments / डेयरियों से प्राप्त भुगतान</h1>
            <p class="text-xs text-slate-500">Track and record subscription collections, invoices, and transaction receipts across all tenant dairies.</p>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" @click="addModalOpen = true" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-semibold text-white bg-purple-600 hover:bg-purple-700 transition shadow-xs">
                <i data-lucide="plus-circle" class="w-4 h-4"></i>
                <span>Record New Payment / भुगतान दर्ज करें</span>
            </button>
        </div>
    </div>

    <!-- Summary Stats -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-medium text-slate-500">Total Collected</p>
                <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <i data-lucide="indian-rupee" class="w-4 h-4"></i>
                </div>
            </div>
            <p class="text-2xl font-bold text-emerald-700 mt-2">₹{{ number_format($totalCollected, 2) }}</p>
            <p class="text-[11px] text-slate-400 mt-0.5">All-time cleared receipts</p>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-medium text-slate-500">This Month Revenue</p>
                <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
                    <i data-lucide="calendar" class="w-4 h-4"></i>
                </div>
            </div>
            <p class="text-2xl font-bold text-blue-700 mt-2">₹{{ number_format($thisMonthCollected, 2) }}</p>
            <p class="text-[11px] text-slate-400 mt-0.5">{{ date('F Y') }} collections</p>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-medium text-slate-500">Total Transactions</p>
                <div class="w-8 h-8 rounded-lg bg-purple-50 text-purple-600 flex items-center justify-center">
                    <i data-lucide="receipt" class="w-4 h-4"></i>
                </div>
            </div>
            <p class="text-2xl font-bold text-purple-700 mt-2">{{ number_format($totalTransactions) }}</p>
            <p class="text-[11px] text-slate-400 mt-0.5">Payment entries recorded</p>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-medium text-slate-500">Pending Dues</p>
                <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center">
                    <i data-lucide="clock" class="w-4 h-4"></i>
                </div>
            </div>
            <p class="text-2xl font-bold text-amber-600 mt-2">{{ number_format($pendingPayments) }}</p>
            <p class="text-[11px] text-slate-400 mt-0.5">Awaiting settlement</p>
        </div>
    </div>

    <!-- Search & Filter Bar -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs">
        <form method="GET" action="{{ route('superadmin.payments.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
            <div class="sm:col-span-4 relative">
                <i data-lucide="search" class="w-4 h-4 absolute left-3 top-3 text-slate-400"></i>
                <input type="text" name="search" value="{{ $search }}" placeholder="Search by Receipt No, Txn ID, or Dairy..." class="w-full pl-9 pr-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-purple-500">
            </div>

            <div class="sm:col-span-3">
                <select name="dairy_id" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-purple-500">
                    <option value="">All Dairies / सभी डेयरियां</option>
                    @foreach($dairies as $d)
                        <option value="{{ $d->id }}" {{ $dairyId == $d->id ? 'selected' : '' }}>{{ $d->name }} ({{ $d->code }})</option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-3">
                <select name="method" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-purple-500">
                    <option value="">All Methods / सभी माध्यम</option>
                    <option value="upi" {{ $method === 'upi' ? 'selected' : '' }}>UPI / QR Code</option>
                    <option value="cash" {{ $method === 'cash' ? 'selected' : '' }}>Cash (नकद)</option>
                    <option value="bank_transfer" {{ $method === 'bank_transfer' ? 'selected' : '' }}>Bank NEFT/RTGS</option>
                    <option value="cheque" {{ $method === 'cheque' ? 'selected' : '' }}>Cheque</option>
                    <option value="online" {{ $method === 'online' ? 'selected' : '' }}>Online Payment Gateway</option>
                </select>
            </div>

            <div class="sm:col-span-2 flex items-center gap-1.5">
                <button type="submit" class="w-full py-2 px-3 text-xs font-semibold text-white bg-slate-800 hover:bg-slate-900 rounded-xl transition">
                    Filter
                </button>
                @if(!empty($search) || !empty($dairyId) || !empty($method) || !empty($status))
                    <a href="{{ route('superadmin.payments.index') }}" class="py-2 px-2.5 text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl transition">
                        ✕
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Payments Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-500 font-semibold uppercase tracking-wider text-[10px]">
                        <th class="py-3.5 px-4">Receipt #</th>
                        <th class="py-3.5 px-4">Dairy / संगठन</th>
                        <th class="py-3.5 px-4">Amount / राशि</th>
                        <th class="py-3.5 px-4">Date & Method</th>
                        <th class="py-3.5 px-4">Transaction Details</th>
                        <th class="py-3.5 px-4 text-center">Status</th>
                        <th class="py-3.5 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($payments as $p)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="py-3 px-4 whitespace-nowrap">
                                <span class="font-mono font-bold text-slate-900">{{ $p->payment_number }}</span>
                                <span class="text-[10px] text-slate-400 block font-mono">ID: #{{ $p->id }}</span>
                            </td>

                            <td class="py-3 px-4 whitespace-nowrap">
                                @if($p->dairy)
                                    <div class="font-bold text-slate-900">{{ $p->dairy->name }}</div>
                                    <span class="text-[10px] text-slate-400 font-mono">{{ $p->dairy->code }}</span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>

                            <td class="py-3 px-4 whitespace-nowrap">
                                <span class="text-sm font-extrabold text-emerald-700">₹{{ number_format($p->amount, 2) }}</span>
                            </td>

                            <td class="py-3 px-4 whitespace-nowrap">
                                <div class="font-semibold text-slate-800">{{ \Carbon\Carbon::parse($p->payment_date)->format('d M, Y') }}</div>
                                <span class="inline-block mt-0.5 px-2 py-0.2 rounded text-[9px] font-bold uppercase bg-slate-100 text-slate-600 border border-slate-200">
                                    {{ str_replace('_', ' ', $p->payment_method) }}
                                </span>
                            </td>

                            <td class="py-3 px-4">
                                <div class="font-mono text-slate-700 text-[11px]">{{ $p->transaction_id ?: '—' }}</div>
                                @if($p->notes)
                                    <span class="text-[10px] text-slate-400 block truncate max-w-xs">{{ $p->notes }}</span>
                                @endif
                            </td>

                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                @if($p->status === 'completed')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1"></span> Paid
                                    </span>
                                @elseif($p->status === 'pending')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                        Pending
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                        Failed
                                    </span>
                                @endif
                            </td>

                            <td class="py-3 px-4 text-right whitespace-nowrap">
                                <form method="POST" action="{{ route('superadmin.payments.destroy', $p->id) }}" onsubmit="return confirm('क्या आप इस भुगतान रिकॉर्ड को हटाना चाहते हैं?');" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-1.5 text-rose-400 hover:text-rose-700 hover:bg-rose-50 rounded-lg transition" title="Delete Payment Record">
                                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-10 text-slate-400">No payment records found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($payments->total() > 0)
            <div class="p-4 border-t border-slate-200">
                {{ $payments->links() }}
            </div>
        @endif
    </div>

    <!-- ========================================== -->
    <!-- RECORD PAYMENT MODAL -->
    <!-- ========================================== -->
    <div x-show="addModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:p-0">
            <div x-show="addModalOpen" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs transition-opacity" @click="addModalOpen = false"></div>
            <div class="relative bg-white rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:max-w-lg sm:w-full border border-slate-200">
                <form method="POST" action="{{ route('superadmin.payments.store') }}">
                    @csrf
                    <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50">
                        <h3 class="text-sm font-bold text-slate-900">Record Subscription Payment / भुगतान रसीद दर्ज करें</h3>
                        <button type="button" @click="addModalOpen = false" class="text-slate-400 hover:text-slate-600"><i data-lucide="x" class="w-5 h-5"></i></button>
                    </div>
                    <div class="p-6 space-y-4 text-xs">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Select Dairy / डेयरी चुनें <span class="text-rose-500">*</span></label>
                            <select name="dairy_id" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-bold">
                                <option value="">-- Choose Dairy --</option>
                                @foreach($dairies as $d)
                                    <option value="{{ $d->id }}">{{ $d->name }} ({{ $d->code }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Amount / राशि (₹) <span class="text-rose-500">*</span></label>
                                <input type="number" step="0.01" name="amount" required placeholder="e.g. 5000" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-bold text-emerald-700">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Payment Date / दिनांक <span class="text-rose-500">*</span></label>
                                <input type="date" name="payment_date" value="{{ date('Y-m-d') }}" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Payment Method <span class="text-rose-500">*</span></label>
                                <select name="payment_method" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-semibold">
                                    <option value="upi">UPI / PhonePe / GPay</option>
                                    <option value="cash">Cash (नकद)</option>
                                    <option value="bank_transfer">Bank Transfer (NEFT/IMPS)</option>
                                    <option value="cheque">Cheque</option>
                                    <option value="online">Online Payment</option>
                                </select>
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Transaction Ref / UTR No.</label>
                                <input type="text" name="transaction_id" placeholder="e.g. UPI-983726482" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-mono">
                            </div>
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Status</label>
                            <select name="status" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
                                <option value="completed">Completed (सफल)</option>
                                <option value="pending">Pending</option>
                                <option value="failed">Failed</option>
                            </select>
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Notes / टिप्पणी</label>
                            <textarea name="notes" rows="2" placeholder="e.g. Annual renewal payment for POS and milk procurement..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl"></textarea>
                        </div>
                    </div>
                    <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2">
                        <button type="button" @click="addModalOpen = false" class="px-4 py-2 text-xs font-semibold text-slate-700 bg-white border border-slate-200 rounded-xl">Cancel</button>
                        <button type="submit" class="px-4 py-2 text-xs font-bold text-white bg-purple-600 hover:bg-purple-700 rounded-xl">Save Payment / दर्ज करें</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

</div>
@endsection
