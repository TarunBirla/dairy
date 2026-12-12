@extends('layouts.app')

@section('title', 'Branches Management | ' . ($mainDairy->name ?? 'Dairy'))
@section('header_title', 'Dairy Branches / मेरी शाखाएं')
@section('breadcrumb', 'Branches')

@section('content')
<div class="space-y-6" x-data="{
    requestModalOpen: {{ $errors->any() ? 'true' : 'false' }},
    activeTab: '{{ $pendingCount > 0 && $branches->isEmpty() ? 'requests' : 'branches' }}'
}">

    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl flex items-center justify-between text-sm shadow-2xs">
            <div class="flex items-center gap-2">
                <i data-lucide="check-circle" class="w-5 h-5 text-emerald-600 shrink-0"></i>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" @click="$el.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>
    @endif

    @if(session('error'))
        <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-xl flex items-center justify-between text-sm shadow-2xs">
            <div class="flex items-center gap-2">
                <i data-lucide="alert-circle" class="w-5 h-5 text-rose-600 shrink-0"></i>
                <span>{{ session('error') }}</span>
            </div>
            <button type="button" @click="$el.parentElement.remove()" class="text-rose-500 hover:text-rose-700">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>
    @endif

    @if(session('info'))
        <div class="bg-blue-50 border border-blue-200 text-blue-800 px-4 py-3 rounded-xl flex items-center justify-between text-sm shadow-2xs">
            <div class="flex items-center gap-2">
                <i data-lucide="info" class="w-5 h-5 text-blue-600 shrink-0"></i>
                <span>{{ session('info') }}</span>
            </div>
            <button type="button" @click="$el.parentElement.remove()" class="text-blue-500 hover:text-blue-700">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>
    @endif

    @if($errors->any())
        <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-xl text-xs shadow-2xs">
            <p class="font-bold mb-1 flex items-center gap-1.5">
                <i data-lucide="alert-triangle" class="w-4 h-4 text-rose-600"></i>
                <span>कृपया नीचे दी गई त्रुटियां सुधारें:</span>
            </p>
            <ul class="list-disc list-inside space-y-0.5 pl-1">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Header Card -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-2xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="px-2.5 py-0.5 rounded-md text-[11px] font-bold uppercase bg-indigo-50 text-indigo-700 border border-indigo-200">
                    {{ $mainDairy->name }} ({{ $mainDairy->code }})
                </span>
                <span class="text-xs text-slate-500">Multi-Branch Isolation</span>
            </div>
            <h1 class="text-xl font-bold text-slate-900 mt-1">Dairy Branches &amp; Requests / शाखा प्रबंधन</h1>
            <p class="text-xs text-slate-500">
                नई ब्रांच के लिए Super Admin को रिक्वेस्ट भेजें। स्वीकृत ब्रांच यहाँ दिखेगी और आप सीधे <strong>Login</strong> कर पाएंगे (हर ब्रांच का डेटा 100% अलग रहेगा)।
            </p>
        </div>
        <button type="button" @click="requestModalOpen = true"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold text-white bg-[#002e79] hover:bg-[#001f52] transition shadow-xs cursor-pointer shrink-0">
            <i data-lucide="git-branch-plus" class="w-4 h-4"></i>
            <span>Request New Branch / नई ब्रांच रिक्वेस्ट</span>
        </button>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs">
            <p class="text-xs font-medium text-slate-500">My Branches (कुल शाखाएं)</p>
            <p class="text-2xl font-bold text-slate-900 mt-1">{{ $branches->count() }}</p>
            <p class="text-[11px] text-slate-400">Under {{ $mainDairy->name }}</p>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs">
            <p class="text-xs font-medium text-slate-500">Active Branches (सक्रिय)</p>
            <p class="text-2xl font-bold text-emerald-700 mt-1">{{ $activeBranchesCount }}</p>
            <p class="text-[11px] text-slate-400">Ready for 1-click login</p>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs">
            <p class="text-xs font-medium text-slate-500">Pending Requests (लंबित)</p>
            <p class="text-2xl font-bold text-amber-600 mt-1">{{ $pendingCount }}</p>
            <p class="text-[11px] text-slate-400">Awaiting Super Admin approval</p>
        </div>
    </div>

    <!-- Tabs -->
    <div class="flex items-center gap-2 border-b border-slate-200">
        <button type="button" @click="activeTab = 'branches'"
                :class="activeTab === 'branches' ? 'border-[#002e79] text-[#002e79] bg-white' : 'border-transparent text-slate-500 hover:text-slate-800'"
                class="px-4 py-2.5 text-xs font-bold border-b-2 rounded-t-xl transition cursor-pointer flex items-center gap-1.5">
            <i data-lucide="git-branch" class="w-3.5 h-3.5"></i>
            <span>My Branches ({{ $branches->count() }})</span>
        </button>
        <button type="button" @click="activeTab = 'requests'"
                :class="activeTab === 'requests' ? 'border-[#002e79] text-[#002e79] bg-white' : 'border-transparent text-slate-500 hover:text-slate-800'"
                class="px-4 py-2.5 text-xs font-bold border-b-2 rounded-t-xl transition cursor-pointer flex items-center gap-1.5">
            <i data-lucide="send" class="w-3.5 h-3.5"></i>
            <span>Branch Requests ({{ $requests->count() }})</span>
            @if($pendingCount > 0)
                <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">{{ $pendingCount }}</span>
            @endif
        </button>
    </div>

    <!-- MY BRANCHES TABLE -->
    <div x-show="activeTab === 'branches'" class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-500 font-semibold uppercase tracking-wider text-[10px]">
                        <th class="py-3.5 px-4"># Code</th>
                        <th class="py-3.5 px-4">Branch Name &amp; Address</th>
                        <th class="py-3.5 px-4">Branch Manager &amp; Login</th>
                        <th class="py-3.5 px-4">Shift Timings</th>
                        <th class="py-3.5 px-4 text-center">Farmers</th>
                        <th class="py-3.5 px-4 text-center">Collections</th>
                        <th class="py-3.5 px-4 text-center">Status</th>
                        <th class="py-3.5 px-4 text-right">Action / लॉगिन</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($branches as $branch)
                        @php
                            $branchAdmin = $branch->users->first();
                            $loginEmail = $branchAdmin?->email ?: $branch->email;
                            $loginPhone = $branch->phone ?: $branchAdmin?->phone;
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="font-bold text-slate-900">#{{ $branch->id }}</span>
                                <span class="ml-1 px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                    {{ $branch->code }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-slate-900 text-sm">{{ $branch->name }}</div>
                                <div class="text-[11px] text-slate-500 mt-0.5">
                                    {{ $branch->address ?: '—' }}
                                    @if($branch->city) • {{ $branch->city }} @endif
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-semibold text-slate-800">{{ $branch->owner_name ?: 'Branch Manager' }}</div>
                                <div class="text-[11px] text-slate-500 mt-0.5">
                                    @if($loginPhone) {{ $loginPhone }} • @endif {{ $loginEmail }}
                                </div>
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap text-[11px] text-slate-600">
                                <div>☀️ M: {{ $branch->morning_shift_time ?: '06:00 - 09:30' }}</div>
                                <div>🌙 E: {{ $branch->evening_shift_time ?: '17:00 - 20:30' }}</div>
                            </td>
                            <td class="py-3.5 px-4 text-center font-bold text-slate-900">{{ number_format($branch->farmers_count) }}</td>
                            <td class="py-3.5 px-4 text-center font-bold text-slate-900">{{ number_format($branch->collections_count) }}</td>
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                @if($branch->status === 'active')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">Active</span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">{{ ucfirst($branch->status) }}</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <a href="{{ route('branches.impersonate', $branch->id) }}"
                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white shadow-2xs transition">
                                    <i data-lucide="log-in" class="w-3.5 h-3.5"></i>
                                    <span>Login to Branch</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-12 text-slate-400">
                                <i data-lucide="git-branch" class="w-10 h-10 mx-auto text-slate-300 mb-2"></i>
                                <p class="text-sm font-semibold text-slate-600">अभी कोई Branch मौजूद नहीं है</p>
                                <p class="text-xs text-slate-400 mt-1">ऊपर <strong>Request New Branch</strong> बटन से Super Admin को नई ब्रांच बनाने की रिक्वेस्ट भेजें।</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- BRANCH REQUESTS HISTORY TABLE -->
    <div x-show="activeTab === 'requests'" x-cloak class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-500 font-semibold uppercase tracking-wider text-[10px]">
                        <th class="py-3.5 px-4">Date</th>
                        <th class="py-3.5 px-4">Requested Branch</th>
                        <th class="py-3.5 px-4">Manager &amp; Contact</th>
                        <th class="py-3.5 px-4">Location</th>
                        <th class="py-3.5 px-4 text-center">Status</th>
                        <th class="py-3.5 px-4">Remark / Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($requests as $req)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="py-3.5 px-4 whitespace-nowrap text-slate-500">{{ $req->created_at?->format('d/m/y') }}</td>
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-slate-900">{{ $req->branch_name }}</div>
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold bg-slate-100 text-slate-700">{{ $req->branch_code }}</span>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-semibold text-slate-800">{{ $req->manager_name }}</div>
                                <div class="text-[11px] text-slate-500">{{ $req->phone }} • {{ $req->email }}</div>
                            </td>
                            <td class="py-3.5 px-4 text-[11px] text-slate-600">
                                {{ $req->address }}, {{ $req->city }}
                            </td>
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                @if($req->status === 'approved')
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Approved</span>
                                @elseif($req->status === 'rejected')
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">Rejected</span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">Pending</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                @if($req->status === 'approved' && $req->createdBranchDairy)
                                    <a href="{{ route('branches.impersonate', $req->createdBranchDairy->id) }}"
                                       class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-emerald-600 hover:bg-emerald-700 text-white">
                                        <i data-lucide="log-in" class="w-3 h-3"></i> Login
                                    </a>
                                @else
                                    <span class="text-[11px] text-slate-500">{{ $req->admin_remark ?: ($req->notes ?: '—') }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-10 text-slate-400">कोई Branch Request नहीं भेजी गई है।</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- REQUEST NEW BRANCH MODAL -->
    <div x-show="requestModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen px-4 py-6">
            <div x-show="requestModalOpen" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs" @click="requestModalOpen = false"></div>

            <div x-show="requestModalOpen" class="relative bg-white rounded-2xl shadow-xl border border-slate-200 max-w-2xl w-full overflow-hidden">
                <form method="POST" action="{{ route('branches.request.store') }}">
                    @csrf
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50">
                        <div>
                            <h3 class="text-base font-bold text-slate-900">Request New Branch / नई ब्रांच रिक्वेस्ट</h3>
                            <p class="text-[11px] text-slate-500">ब्रांच की पूरी जानकारी भरें — Super Admin स्वीकृत करते ही ब्रांच चालू हो जाएगी।</p>
                        </div>
                        <button type="button" @click="requestModalOpen = false" class="text-slate-400 hover:text-slate-700 p-1">
                            <i data-lucide="x" class="w-5 h-5"></i>
                        </button>
                    </div>

                    <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Branch Name <span class="text-rose-500">*</span></label>
                            <input type="text" name="branch_name" value="{{ old('branch_name') }}" required placeholder="e.g. Indore Branch"
                                   class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-slate-50 focus:bg-white focus:border-[#002e79] outline-none">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Branch Code <span class="text-rose-500">*</span></label>
                            <input type="text" name="branch_code" value="{{ old('branch_code') }}" required placeholder="e.g. {{ $mainDairy->code }}-BR1"
                                   class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-slate-50 focus:bg-white focus:border-[#002e79] outline-none uppercase font-mono">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Branch Manager Name <span class="text-rose-500">*</span></label>
                            <input type="text" name="manager_name" value="{{ old('manager_name') }}" required placeholder="Manager full name"
                                   class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-slate-50 focus:bg-white focus:border-[#002e79] outline-none">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Phone / Mobile <span class="text-rose-500">*</span></label>
                            <input type="text" name="phone" value="{{ old('phone') }}" required placeholder="10-digit mobile number"
                                   class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-slate-50 focus:bg-white focus:border-[#002e79] outline-none">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Branch Login Email <span class="text-rose-500">*</span></label>
                            <input type="email" name="email" value="{{ old('email') }}" required placeholder="branch1@yourdomain.com"
                                   class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-slate-50 focus:bg-white focus:border-[#002e79] outline-none">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Login Password (Optional)</label>
                            <input type="password" name="password" placeholder="Default: password123"
                                   class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-slate-50 focus:bg-white focus:border-[#002e79] outline-none">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">City / शहर <span class="text-rose-500">*</span></label>
                            <input type="text" name="city" value="{{ old('city') }}" required placeholder="City name"
                                   class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-slate-50 focus:bg-white focus:border-[#002e79] outline-none">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">State / राज्य</label>
                            <input type="text" name="state" value="{{ old('state', $mainDairy->state) }}" placeholder="State name"
                                   class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-slate-50 focus:bg-white focus:border-[#002e79] outline-none">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block font-bold text-slate-700 mb-1">Full Address / पूरा पता <span class="text-rose-500">*</span></label>
                            <textarea name="address" rows="2" required placeholder="Complete branch address"
                                      class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-slate-50 focus:bg-white focus:border-[#002e79] outline-none">{{ old('address') }}</textarea>
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Morning Shift Timing</label>
                            <input type="text" name="morning_shift_time" value="{{ old('morning_shift_time', $mainDairy->morning_shift_time ?: '06:00 - 09:30') }}"
                                   class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-slate-50 focus:bg-white focus:border-[#002e79] outline-none">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Evening Shift Timing</label>
                            <input type="text" name="evening_shift_time" value="{{ old('evening_shift_time', $mainDairy->evening_shift_time ?: '17:00 - 20:30') }}"
                                   class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-slate-50 focus:bg-white focus:border-[#002e79] outline-none">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block font-bold text-slate-700 mb-1">Notes for Super Admin (Optional)</label>
                            <input type="text" name="notes" value="{{ old('notes') }}" placeholder="Any remarks or details..."
                                   class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-slate-50 focus:bg-white focus:border-[#002e79] outline-none">
                        </div>
                    </div>

                    <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-2">
                        <button type="button" @click="requestModalOpen = false"
                                class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 bg-white border border-slate-200 hover:bg-slate-100">
                            Cancel
                        </button>
                        <button type="submit"
                                class="px-5 py-2 rounded-xl text-xs font-bold text-white bg-[#002e79] hover:bg-[#001f52] shadow-xs">
                            Submit Branch Request
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

</div>
@endsection
