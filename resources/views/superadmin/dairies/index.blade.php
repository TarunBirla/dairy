@extends('layouts.app')

@section('title', 'Dairy Management | Super Admin')
@section('header_title', 'All Dairies / डेयरियां')
@section('breadcrumb', 'Super Admin / Dairies')

@section('content')
<div class="space-y-6" x-data="{ 
    addModalOpen: {{ ($errors->any() && old('_form_mode') === 'add') ? 'true' : 'false' }}, 
    editModalOpen: false,
    editDairy: {
        id: null,
        name: '',
        code: '',
        owner_name: '',
        phone: '',
        email: '',
        password: '',
        address: '',
        city: '',
        state: '',
        pincode: '',
        morning_shift_time: '',
        evening_shift_time: '',
        status: 'active'
    },
    openEdit(dairy) {
        this.editDairy = {
            id: dairy.id,
            name: dairy.name || '',
            code: dairy.code || '',
            owner_name: dairy.owner_name || '',
            phone: dairy.phone || '',
            email: dairy.admin_email || dairy.email || '',
            password: '',
            address: dairy.address || '',
            city: dairy.city || '',
            state: dairy.state || '',
            pincode: dairy.pincode || '',
            morning_shift_time: dairy.morning_shift_time || '06:00 - 09:30',
            evening_shift_time: dairy.evening_shift_time || '17:00 - 20:30',
            status: dairy.status || 'active'
        };
        this.editModalOpen = true;
    }
}">

    <!-- Top Alert Messages -->
    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl flex items-center justify-between text-sm shadow-xs">
            <div class="flex items-center gap-2">
                <i data-lucide="check-circle" class="w-5 h-5 text-emerald-600"></i>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" @click="$el.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>
    @endif

    @if(session('error'))
        <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-xl flex items-center justify-between text-sm shadow-xs">
            <div class="flex items-center gap-2">
                <i data-lucide="alert-circle" class="w-5 h-5 text-rose-600"></i>
                <span>{{ session('error') }}</span>
            </div>
            <button type="button" @click="$el.parentElement.remove()" class="text-rose-500 hover:text-rose-700">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>
    @endif

    @if($errors->any())
        <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-xl text-xs shadow-xs">
            <div class="flex items-center justify-between font-bold mb-1">
                <span class="flex items-center gap-2"><i data-lucide="alert-triangle" class="w-4 h-4 text-rose-600"></i> कृपया नीचे दी गई त्रुटियां सुधारें:</span>
                <button type="button" @click="$el.parentElement.parentElement.remove()" class="text-rose-500 hover:text-rose-700">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
            <ul class="list-disc list-inside space-y-0.5 pl-1">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if(session('info'))
        <div class="bg-blue-50 border border-blue-200 text-blue-800 px-4 py-3 rounded-xl flex items-center justify-between text-sm shadow-xs">
            <div class="flex items-center gap-2">
                <i data-lucide="info" class="w-5 h-5 text-blue-600"></i>
                <span>{{ session('info') }}</span>
            </div>
            <button type="button" @click="$el.parentElement.remove()" class="text-blue-500 hover:text-blue-700">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>
    @endif

    <!-- Page Header & Action Buttons -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white p-5 rounded-2xl border border-slate-200 shadow-2xs">
        <div>
            <div class="flex items-center gap-2">
                <span class="px-2.5 py-0.5 rounded-md text-xs font-bold uppercase bg-purple-100 text-purple-700 border border-purple-200">
                    Super Admin Console
                </span>
                <span class="text-xs text-slate-500">Multi-Tenant Dairy Platform</span>
            </div>
            <h1 class="text-xl font-bold text-slate-900 mt-1">Dairy Management / सभी डेयरियां</h1>
            <p class="text-xs text-slate-500">Register new dairies, manage owner credentials, or click <strong>Login as Dairy</strong> to inspect & manage any dairy.</p>
        </div>
        <div class="flex items-center gap-2 flex-wrap">
            <a href="{{ url('/migrate-multi-dairy') }}" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 border border-slate-200 transition">
                <i data-lucide="database" class="w-3.5 h-3.5 text-slate-600"></i>
                <span>Database Sync Status</span>
            </a>
            <button type="button" @click="addModalOpen = true" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-semibold text-white bg-purple-600 hover:bg-purple-700 transition shadow-xs">
                <i data-lucide="plus" class="w-4 h-4"></i>
                <span>Add New Dairy / नई डेयरी जोड़ें</span>
            </button>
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
            <p class="text-[11px] text-slate-400 mt-0.5">Registered organizations</p>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-medium text-slate-500">Active Dairies</p>
                <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <i data-lucide="check-circle-2" class="w-4 h-4"></i>
                </div>
            </div>
            <p class="text-2xl font-bold text-emerald-700 mt-2">{{ number_format($activeDairies) }}</p>
            <p class="text-[11px] text-slate-400 mt-0.5">Operational right now</p>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-medium text-slate-500">Total Farmers</p>
                <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
                    <i data-lucide="users" class="w-4 h-4"></i>
                </div>
            </div>
            <p class="text-2xl font-bold text-slate-900 mt-2">{{ number_format($totalFarmers) }}</p>
            <p class="text-[11px] text-slate-400 mt-0.5">Across all dairies</p>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-medium text-slate-500">Today's Total Milk</p>
                <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center">
                    <i data-lucide="milk" class="w-4 h-4"></i>
                </div>
            </div>
            <p class="text-2xl font-bold text-slate-900 mt-2">{{ number_format($todayMilk, 1) }} L</p>
            <p class="text-[11px] text-slate-400 mt-0.5">Global daily collection</p>
        </div>
    </div>

    <!-- Search & Filter Card -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs">
        <form method="GET" action="{{ route('superadmin.dairies.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
            <div class="sm:col-span-6 relative">
                <i data-lucide="search" class="w-4 h-4 absolute left-3 top-3 text-slate-400"></i>
                <input 
                    type="text" 
                    name="search" 
                    value="{{ $search }}" 
                    placeholder="Search by Dairy Name, Code, Owner, Phone or City..."
                    class="w-full pl-9 pr-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-purple-500"
                >
            </div>
            <div class="sm:col-span-3">
                <select 
                    name="status" 
                    class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-purple-500"
                >
                    <option value="">All Status / सभी स्थिति</option>
                    <option value="active" {{ $status === 'active' ? 'selected' : '' }}>Active (सक्रिय)</option>
                    <option value="inactive" {{ $status === 'inactive' ? 'selected' : '' }}>Inactive (निष्क्रिय)</option>
                    <option value="suspended" {{ $status === 'suspended' ? 'selected' : '' }}>Suspended</option>
                </select>
            </div>
            <div class="sm:col-span-3 flex items-center gap-2">
                <button type="submit" class="flex-1 py-2 px-3 text-xs font-semibold text-white bg-slate-800 hover:bg-slate-900 rounded-xl transition">
                    Filter
                </button>
                @if(!empty($search) || !empty($status))
                    <a href="{{ route('superadmin.dairies.index') }}" class="py-2 px-3 text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl transition">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Dairies Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-500 font-semibold uppercase tracking-wider text-[10px]">
                        <th class="py-3.5 px-4"># ID & Code</th>
                        <th class="py-3.5 px-4">Dairy Details</th>
                        <th class="py-3.5 px-4">Owner & Contact</th>
                        <th class="py-3.5 px-4">Shift Timings</th>
                        <th class="py-3.5 px-4 text-center">Farmers</th>
                        <th class="py-3.5 px-4 text-center">Collections</th>
                        <th class="py-3.5 px-4 text-center">Status</th>
                        <th class="py-3.5 px-4 text-right">Actions / लॉगिन</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($dairies as $dairy)
                        @php
                            $isCurrentImpersonating = session('active_dairy_id') == $dairy->id;
                            $linkedAdmin = $dairy->users->first();
                            $displayEmail = $linkedAdmin?->email ?: $dairy->email;
                            $displayPhone = $dairy->phone ?: $linkedAdmin?->phone;
                            $dairyPayload = array_merge($dairy->toArray(), [
                                'admin_email' => $displayEmail,
                                'phone' => $displayPhone,
                            ]);
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition {{ $isCurrentImpersonating ? 'bg-amber-50/40' : '' }}">
                            <!-- ID & Code -->
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <div class="flex items-center gap-2">
                                    <span class="font-bold text-slate-900">#{{ $dairy->id }}</span>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-slate-100 text-slate-700 border border-slate-200">
                                        {{ $dairy->code }}
                                    </span>
                                </div>
                                @if($dairy->id == 1)
                                    <span class="inline-block mt-1 text-[9px] font-bold text-emerald-700 bg-emerald-50 px-1.5 py-0.2 rounded border border-emerald-200">
                                        Primary Dairy
                                    </span>
                                @endif
                            </td>

                            <!-- Dairy Details -->
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-slate-900 text-sm flex items-center gap-1.5">
                                    <span>{{ $dairy->name }}</span>
                                    @if($isCurrentImpersonating)
                                        <span class="px-1.5 py-0.5 rounded text-[9px] font-bold uppercase bg-amber-500 text-white animate-pulse">
                                            Currently Active
                                        </span>
                                    @endif
                                </div>
                                <div class="text-[11px] text-slate-500 truncate max-w-xs mt-0.5">
                                    {{ $dairy->address ?: 'Address not set' }}
                                    @if($dairy->city) • {{ $dairy->city }} @endif
                                </div>
                                @if(($dairy->branches_count ?? 0) > 0)
                                    <a href="{{ route('superadmin.branches.index', ['parent_dairy_id' => $dairy->id]) }}"
                                       class="inline-flex items-center gap-1 mt-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200 hover:bg-indigo-100 transition">
                                        <i data-lucide="git-branch" class="w-3 h-3"></i>
                                        <span>{{ $dairy->branches_count }} {{ $dairy->branches_count == 1 ? 'Branch' : 'Branches' }}</span>
                                    </a>
                                @endif
                            </td>

                            <!-- Owner & Contact -->
                            <td class="py-3.5 px-4">
                                <div class="font-semibold text-slate-800">{{ $dairy->owner_name ?: '—' }}</div>
                                <div class="text-[11px] text-slate-500 flex flex-wrap items-center gap-2 mt-0.5">
                                    @if($displayPhone)
                                        <span class="flex items-center gap-1"><i data-lucide="phone" class="w-3 h-3 text-slate-400"></i> {{ $displayPhone }}</span>
                                    @endif
                                    @if($displayEmail)
                                        <span class="flex items-center gap-1 text-slate-500 font-medium">• {{ $displayEmail }}</span>
                                    @endif
                                </div>
                            </td>

                            <!-- Shift Timings -->
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <div class="text-[11px] text-slate-600 flex items-center gap-1">
                                    <span class="text-amber-500">☀️</span> M: {{ $dairy->morning_shift_time ?: '06:00 - 09:30' }}
                                </div>
                                <div class="text-[11px] text-slate-600 flex items-center gap-1 mt-0.5">
                                    <span class="text-indigo-500">🌙</span> E: {{ $dairy->evening_shift_time ?: '17:00 - 20:30' }}
                                </div>
                            </td>

                            <!-- Farmers Count -->
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <span class="font-bold text-slate-900">{{ number_format($dairy->farmers_count) }}</span>
                                <span class="text-[10px] text-slate-400 block">Farmers</span>
                            </td>

                            <!-- Collections Count -->
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <span class="font-bold text-slate-900">{{ number_format($dairy->collections_count) }}</span>
                                <span class="text-[10px] text-slate-400 block">Entries</span>
                            </td>

                            <!-- Status Badge -->
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                @if($dairy->status === 'active')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1"></span>
                                        Active
                                    </span>
                                @elseif($dairy->status === 'inactive')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-600 border border-slate-200">
                                        Inactive
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                        Suspended
                                    </span>
                                @endif
                            </td>

                            <!-- Action Buttons / Login as Dairy -->
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <div class="flex items-center justify-end gap-1.5">
                                    <!-- 🔑 LOGIN AS DAIRY BUTTON (Requested Feature) -->
                                    @if($isCurrentImpersonating)
                                        <a href="{{ route('superadmin.dairies.stop-impersonate') }}" 
                                           title="Exit this dairy" 
                                           class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold bg-amber-500 hover:bg-amber-600 text-white shadow-2xs transition">
                                            <i data-lucide="log-out" class="w-3.5 h-3.5"></i>
                                            <span>Exit Dairy</span>
                                        </a>
                                    @else
                                        <a href="{{ route('superadmin.dairies.impersonate', $dairy->id) }}" 
                                           title="Login into this dairy's account directly" 
                                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-emerald-600 hover:bg-emerald-700 text-white shadow-2xs transition">
                                            <i data-lucide="key" class="w-3.5 h-3.5"></i>
                                            <span>Login as Dairy / प्रवेश करें</span>
                                        </a>
                                    @endif

                                    <!-- Edit Button -->
                                    <button 
                                        type="button" 
                                        @click='openEdit(@json($dairyPayload))' 
                                        title="Edit Dairy Details" 
                                        class="p-1.5 text-slate-500 hover:text-slate-800 hover:bg-slate-100 rounded-lg transition cursor-pointer"
                                    >
                                        <i data-lucide="edit-3" class="w-4 h-4"></i>
                                    </button>

                                    <!-- Delete Button (Only for dairies other than #1) -->
                                    @if($dairy->id > 1)
                                        <form method="POST" action="/superadmin/dairies/{{ $dairy->id }}" onsubmit="return confirm('क्या आप निश्चित रूप से डेयरी ' + @js($dairy->name) + ' को हटाना चाहते हैं?');" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" title="Delete Dairy" class="p-1.5 text-rose-400 hover:text-rose-700 hover:bg-rose-50 rounded-lg transition cursor-pointer">
                                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-12 text-slate-400">
                                <i data-lucide="building-2" class="w-10 h-10 mx-auto text-slate-300 mb-2"></i>
                                <p class="text-sm font-semibold text-slate-600">No Dairies Found</p>
                                <p class="text-xs text-slate-400 mt-1">Click the button above to register a new dairy.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($dairies->total() > 0)
            <div class="p-4 border-t border-slate-200">
                {{ $dairies->links() }}
            </div>
        @endif
    </div>

    <!-- ========================================== -->
    <!-- ADD NEW DAIRY MODAL -->
    <!-- ========================================== -->
    <div x-show="addModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:p-0">
            <div x-show="addModalOpen" 
                 x-transition:enter="ease-out duration-300" 
                 x-transition:enter-start="opacity-0" 
                 x-transition:enter-end="opacity-100" 
                 x-transition:leave="ease-in duration-200" 
                 x-transition:leave-start="opacity-100" 
                 x-transition:leave-end="opacity-0" 
                 class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs transition-opacity" 
                 @click="addModalOpen = false"></div>

            <div x-show="addModalOpen" 
                 x-transition:enter="ease-out duration-300" 
                 x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" 
                 x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100" 
                 x-transition:leave="ease-in duration-200" 
                 x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100" 
                 x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" 
                 class="relative bg-white rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:max-w-2xl sm:w-full border border-slate-200">
                
                <form method="POST" action="/superadmin/dairies">
                    @csrf
                    <input type="hidden" name="_form_mode" value="add">
                    <!-- Modal Header -->
                    <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50">
                        <div class="flex items-center gap-2">
                            <div class="w-8 h-8 rounded-lg bg-purple-100 text-purple-700 flex items-center justify-center">
                                <i data-lucide="building-2" class="w-4 h-4"></i>
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-900">Add New Dairy / नई डेयरी जोड़ें</h3>
                                <p class="text-[11px] text-slate-500">Register a new tenant dairy and set initial admin credentials</p>
                            </div>
                        </div>
                        <button type="button" @click="addModalOpen = false" class="text-slate-400 hover:text-slate-600 p-1">
                            <i data-lucide="x" class="w-5 h-5"></i>
                        </button>
                    </div>

                    <!-- Modal Body -->
                    <div class="p-6 space-y-4 max-h-[75vh] overflow-y-auto text-xs">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <!-- Dairy Name -->
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Dairy Name / डेयरी का नाम <span class="text-rose-500">*</span></label>
                                <input type="text" name="name" value="{{ old('name') }}" required placeholder="e.g. Radhe Krishna Dudh Dairy" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-purple-500">
                            </div>

                            <!-- Dairy Code -->
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Dairy Code (Unique) <span class="text-rose-500">*</span></label>
                                <input type="text" name="code" value="{{ old('code') }}" required placeholder="e.g. RKD-02" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-purple-500 uppercase">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <!-- Owner Name -->
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Owner Name / मालिक का नाम</label>
                                <input type="text" name="owner_name" value="{{ old('owner_name') }}" placeholder="e.g. Ramesh Patel" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-purple-500">
                            </div>

                            <!-- Phone -->
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Phone / Mobile Number</label>
                                <input type="text" name="phone" value="{{ old('phone') }}" placeholder="e.g. 9826012345" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-purple-500">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <!-- Email -->
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Login Email / ईमेल</label>
                                <input type="email" name="email" value="{{ old('email') }}" placeholder="e.g. admin@rkmdairy.com" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-purple-500">
                                <span class="text-[10px] text-slate-400">Used for Dairy Admin login & Forgot Password</span>
                            </div>

                            <!-- Initial Password -->
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Admin Password / पासवर्ड</label>
                                <input type="password" name="password" placeholder="Default: password123" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-purple-500">
                                <span class="text-[10px] text-slate-400">Min 6 characters (default: password123)</span>
                            </div>
                        </div>

                        <!-- Address -->
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Address / पता</label>
                            <textarea name="address" rows="2" placeholder="Full address or village name..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-purple-500">{{ old('address') }}</textarea>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <!-- City -->
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">City / शहर</label>
                                <input type="text" name="city" value="{{ old('city') }}" placeholder="e.g. Indore" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-purple-500">
                            </div>

                            <!-- State -->
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">State / राज्य</label>
                                <input type="text" name="state" value="{{ old('state') }}" placeholder="e.g. Madhya Pradesh" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-purple-500">
                            </div>

                            <!-- Pincode -->
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Pincode</label>
                                <input type="text" name="pincode" value="{{ old('pincode') }}" placeholder="e.g. 452001" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-purple-500">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <!-- Morning Shift -->
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">☀️ Morning Shift Time</label>
                                <input type="text" name="morning_shift_time" value="06:00 - 09:30" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-purple-500">
                            </div>

                            <!-- Evening Shift -->
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">🌙 Evening Shift Time</label>
                                <input type="text" name="evening_shift_time" value="17:00 - 20:30" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-purple-500">
                            </div>

                            <!-- Status -->
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Status / स्थिति <span class="text-rose-500">*</span></label>
                                <select name="status" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-purple-500">
                                    <option value="active">Active (सक्रिय)</option>
                                    <option value="inactive">Inactive (निष्क्रिय)</option>
                                    <option value="suspended">Suspended</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Modal Footer -->
                    <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2">
                        <button type="button" @click="addModalOpen = false" class="px-4 py-2 text-xs font-semibold text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-slate-100 transition">
                            Cancel
                        </button>
                        <button type="submit" class="px-4 py-2 text-xs font-semibold text-white bg-purple-600 hover:bg-purple-700 rounded-xl transition shadow-xs">
                            Save Dairy / सुरक्षित करें
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- EDIT DAIRY MODAL -->
    <!-- ========================================== -->
    <div x-show="editModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:p-0">
            <div x-show="editModalOpen" 
                 x-transition:enter="ease-out duration-300" 
                 x-transition:enter-start="opacity-0" 
                 x-transition:enter-end="opacity-100" 
                 x-transition:leave="ease-in duration-200" 
                 x-transition:leave-start="opacity-100" 
                 x-transition:leave-end="opacity-0" 
                 class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs transition-opacity" 
                 @click="editModalOpen = false"></div>

            <div x-show="editModalOpen" 
                 x-transition:enter="ease-out duration-300" 
                 x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" 
                 x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100" 
                 x-transition:leave="ease-in duration-200" 
                 x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100" 
                 x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" 
                 class="relative bg-white rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:max-w-2xl sm:w-full border border-slate-200">
                
                <form method="POST" :action="'/superadmin/dairies/' + editDairy.id">
                    @csrf
                    @method('PUT')
                    <!-- Modal Header -->
                    <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50">
                        <div class="flex items-center gap-2">
                            <div class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center">
                                <i data-lucide="edit-3" class="w-4 h-4"></i>
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-900">Edit Dairy / डेयरी एडिट करें</h3>
                                <p class="text-[11px] text-slate-500">Update dairy parameters and contact information</p>
                            </div>
                        </div>
                        <button type="button" @click="editModalOpen = false" class="text-slate-400 hover:text-slate-600 p-1">
                            <i data-lucide="x" class="w-5 h-5"></i>
                        </button>
                    </div>

                    <!-- Modal Body -->
                    <div class="p-6 space-y-4 max-h-[75vh] overflow-y-auto text-xs">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <!-- Dairy Name -->
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Dairy Name / डेयरी का नाम <span class="text-rose-500">*</span></label>
                                <input type="text" name="name" x-model="editDairy.name" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-emerald-500">
                            </div>

                            <!-- Dairy Code -->
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Dairy Code <span class="text-rose-500">*</span></label>
                                <input type="text" name="code" x-model="editDairy.code" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-emerald-500 uppercase">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <!-- Owner Name -->
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Owner Name / मालिक का नाम</label>
                                <input type="text" name="owner_name" x-model="editDairy.owner_name" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-emerald-500">
                            </div>

                            <!-- Phone -->
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Phone / Mobile Number</label>
                                <input type="text" name="phone" x-model="editDairy.phone" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-emerald-500">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <!-- Email -->
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Login Email / ईमेल</label>
                                <input type="email" name="email" x-model="editDairy.email" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-emerald-500">
                            </div>

                            <!-- New Password -->
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">New Password (यदि बदलना हो)</label>
                                <input type="password" name="password" placeholder="Leave blank to keep unchanged" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-emerald-500">
                            </div>
                        </div>

                        <!-- Address -->
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Address / पता</label>
                            <textarea name="address" x-model="editDairy.address" rows="2" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-emerald-500"></textarea>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <!-- City -->
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">City / शहर</label>
                                <input type="text" name="city" x-model="editDairy.city" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-emerald-500">
                            </div>

                            <!-- State -->
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">State / राज्य</label>
                                <input type="text" name="state" x-model="editDairy.state" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-emerald-500">
                            </div>

                            <!-- Pincode -->
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Pincode</label>
                                <input type="text" name="pincode" x-model="editDairy.pincode" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-emerald-500">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <!-- Morning Shift -->
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">☀️ Morning Shift Time</label>
                                <input type="text" name="morning_shift_time" x-model="editDairy.morning_shift_time" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-emerald-500">
                            </div>

                            <!-- Evening Shift -->
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">🌙 Evening Shift Time</label>
                                <input type="text" name="evening_shift_time" x-model="editDairy.evening_shift_time" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-emerald-500">
                            </div>

                            <!-- Status -->
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Status / स्थिति <span class="text-rose-500">*</span></label>
                                <select name="status" x-model="editDairy.status" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-emerald-500">
                                    <option value="active">Active (सक्रिय)</option>
                                    <option value="inactive">Inactive (निष्क्रिय)</option>
                                    <option value="suspended">Suspended</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Modal Footer -->
                    <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2">
                        <button type="button" @click="editModalOpen = false" class="px-4 py-2 text-xs font-semibold text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-slate-100 transition">
                            Cancel
                        </button>
                        <button type="submit" class="px-4 py-2 text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-xl transition shadow-xs">
                            Update Dairy / अपडेट करें
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

</div>
@endsection
