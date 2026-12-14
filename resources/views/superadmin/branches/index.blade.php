@extends('layouts.app')

@section('title', 'Branches & Requests | Super Admin')
@section('header_title', 'All Branches & Requests / शाखाएं')
@section('breadcrumb', 'Super Admin / Branches')

@section('content')
<div class="space-y-6" x-data="{
    activeTab: '{{ $tab === 'requests' ? 'requests' : 'branches' }}',
    addModalOpen: {{ ($errors->any() && old('_form_mode') === 'add') ? 'true' : 'false' }},
    editModalOpen: false,
    approveModalOpen: false,
    rejectModalOpen: false,
    editBranch: {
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
        morning_shift_time: '06:00 - 09:30',
        evening_shift_time: '17:00 - 20:30',
        status: 'active'
    },
    approveReq: {
        id: null,
        dairy_name: '',
        name: '',
        code: '',
        owner_name: '',
        phone: '',
        email: '',
        password: '',
        admin_remark: ''
    },
    rejectReq: {
        id: null,
        branch_name: '',
        admin_remark: ''
    },
    openEdit(b) {
        this.editBranch = {
            id: b.id,
            name: b.name || '',
            code: b.code || '',
            owner_name: b.owner_name || '',
            phone: b.phone || '',
            email: b.admin_email || b.email || '',
            password: '',
            address: b.address || '',
            city: b.city || '',
            state: b.state || '',
            pincode: b.pincode || '',
            morning_shift_time: b.morning_shift_time || '06:00 - 09:30',
            evening_shift_time: b.evening_shift_time || '17:00 - 20:30',
            status: b.status || 'active'
        };
        this.editModalOpen = true;
    },
    openApprove(r) {
        this.approveReq = {
            id: r.id,
            dairy_name: r.dairy_name || '',
            name: r.branch_name || '',
            code: r.branch_code || '',
            owner_name: r.manager_name || '',
            phone: r.phone || '',
            email: r.email || '',
            password: '',
            admin_remark: ''
        };
        this.approveModalOpen = true;
    },
    openReject(r) {
        this.rejectReq = {
            id: r.id,
            branch_name: r.branch_name || '',
            admin_remark: ''
        };
        this.rejectModalOpen = true;
    }
}">

    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl flex items-center justify-between text-sm shadow-2xs">
            <div class="flex items-center gap-2">
                <i data-lucide="check-circle" class="w-5 h-5 text-emerald-600 shrink-0"></i>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" @click="$el.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700"><i data-lucide="x" class="w-4 h-4"></i></button>
        </div>
    @endif

    @if(session('error'))
        <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-xl flex items-center justify-between text-sm shadow-2xs">
            <div class="flex items-center gap-2">
                <i data-lucide="alert-circle" class="w-5 h-5 text-rose-600 shrink-0"></i>
                <span>{{ session('error') }}</span>
            </div>
            <button type="button" @click="$el.parentElement.remove()" class="text-rose-500 hover:text-rose-700"><i data-lucide="x" class="w-4 h-4"></i></button>
        </div>
    @endif

    @if(session('info'))
        <div class="bg-blue-50 border border-blue-200 text-blue-800 px-4 py-3 rounded-xl flex items-center justify-between text-sm shadow-2xs">
            <div class="flex items-center gap-2">
                <i data-lucide="info" class="w-5 h-5 text-blue-600 shrink-0"></i>
                <span>{{ session('info') }}</span>
            </div>
            <button type="button" @click="$el.parentElement.remove()" class="text-blue-500 hover:text-blue-700"><i data-lucide="x" class="w-4 h-4"></i></button>
        </div>
    @endif

    @if($errors->any())
        <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-xl text-xs shadow-2xs">
            <p class="font-bold mb-1">कृपया नीचे दी गई त्रुटियां सुधारें:</p>
            <ul class="list-disc list-inside space-y-0.5 pl-1">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white p-5 rounded-2xl border border-slate-200 shadow-2xs">
        <div>
            <div class="flex items-center gap-2">
                <span class="px-2.5 py-0.5 rounded-md text-xs font-bold uppercase bg-purple-100 text-purple-700 border border-purple-200">
                    Super Admin Console
                </span>
                <span class="text-xs text-slate-500">Multi-Dairy &amp; Multi-Branch Management</span>
            </div>
            <h1 class="text-xl font-bold text-slate-900 mt-1">All Branches &amp; Requests / सभी शाखाएं</h1>
            <p class="text-xs text-slate-500">डेयरी की ब्रांच रिक्वेस्ट स्वीकृत करें, सीधे किसी भी डेयरी के अंदर ब्रांच बनाएं, या <strong>Login as Branch</strong> से ब्रांच में प्रवेश करें।</p>
        </div>
        <div class="flex items-center gap-2 flex-wrap">
            <a href="{{ url('/migrate-branches') }}" target="_blank"
               class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 border border-slate-200 transition">
                <i data-lucide="database" class="w-3.5 h-3.5 text-slate-600"></i>
                <span>Branch DB Sync</span>
            </a>
            <button type="button" @click="addModalOpen = true"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-semibold text-white bg-purple-600 hover:bg-purple-700 transition shadow-xs cursor-pointer">
                <i data-lucide="plus" class="w-4 h-4"></i>
                <span>Create Branch / नई ब्रांच जोड़ें</span>
            </button>
        </div>
    </div>

    <!-- Stats -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs">
            <p class="text-xs font-medium text-slate-500">Total Branches</p>
            <p class="text-2xl font-bold text-slate-900 mt-1">{{ number_format($totalBranches) }}</p>
            <p class="text-[11px] text-slate-400">Across all dairies</p>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs">
            <p class="text-xs font-medium text-slate-500">Active Branches</p>
            <p class="text-2xl font-bold text-emerald-700 mt-1">{{ number_format($activeBranches) }}</p>
            <p class="text-[11px] text-slate-400">Operational</p>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs">
            <p class="text-xs font-medium text-slate-500">Pending Requests</p>
            <p class="text-2xl font-bold text-amber-600 mt-1">{{ number_format($pendingRequestsCount) }}</p>
            <p class="text-[11px] text-slate-400">Needs approval</p>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs">
            <p class="text-xs font-medium text-slate-500">Main Dairies</p>
            <p class="text-2xl font-bold text-purple-700 mt-1">{{ number_format($mainDairiesCount) }}</p>
            <p class="text-[11px] text-slate-400">Parent organizations</p>
        </div>
    </div>

    <!-- Filters & Tabs -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs space-y-3">
        <div class="flex flex-wrap items-center gap-2 border-b border-slate-100 pb-3">
            <button type="button" @click="activeTab = 'branches'"
                    :class="activeTab === 'branches' ? 'bg-purple-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                    class="px-4 py-2 rounded-xl text-xs font-bold transition cursor-pointer">
                All Branches ({{ $totalBranches }})
            </button>
            <button type="button" @click="activeTab = 'requests'"
                    :class="activeTab === 'requests' ? 'bg-purple-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                    class="px-4 py-2 rounded-xl text-xs font-bold transition cursor-pointer flex items-center gap-1.5">
                <span>Branch Requests ({{ $requests->count() }})</span>
                @if($pendingRequestsCount > 0)
                    <span class="px-1.5 py-0.2 rounded-full text-[10px] font-bold bg-amber-400 text-slate-900">{{ $pendingRequestsCount }} Pending</span>
                @endif
            </button>
        </div>

        <form method="GET" action="{{ route('superadmin.branches.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
            <input type="hidden" name="tab" :value="activeTab">
            <div class="sm:col-span-4 relative">
                <i data-lucide="search" class="w-4 h-4 absolute left-3 top-2.5 text-slate-400"></i>
                <input type="text" name="search" value="{{ $search }}" placeholder="Search branch name, code, city, phone..."
                       class="w-full pl-9 pr-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white outline-none">
            </div>
            <div class="sm:col-span-3">
                <select name="parent_dairy_id" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl">
                    <option value="">All Parent Dairies</option>
                    @foreach($mainDairies as $md)
                        <option value="{{ $md->id }}" {{ (string) $parentDairyId === (string) $md->id ? 'selected' : '' }}>
                            {{ $md->name }} ({{ $md->code }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <select name="status" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl">
                    <option value="">All Status</option>
                    <option value="active" {{ $status === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ $status === 'inactive' ? 'selected' : '' }}>Inactive</option>
                    <option value="suspended" {{ $status === 'suspended' ? 'selected' : '' }}>Suspended</option>
                </select>
            </div>
            <div class="sm:col-span-3 flex items-center gap-2">
                <button type="submit" class="flex-1 py-2 px-3 text-xs font-semibold text-white bg-slate-800 hover:bg-slate-900 rounded-xl transition">Filter</button>
                @if(!empty($search) || !empty($parentDairyId) || !empty($status))
                    <a href="{{ route('superadmin.branches.index') }}" class="py-2 px-3 text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl transition">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <!-- ALL BRANCHES TABLE -->
    <div x-show="activeTab === 'branches'" class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-500 font-semibold uppercase tracking-wider text-[10px]">
                        <th class="py-3.5 px-4"># ID &amp; Code</th>
                        <th class="py-3.5 px-4">Parent Dairy</th>
                        <th class="py-3.5 px-4">Branch Details</th>
                        <th class="py-3.5 px-4">Manager &amp; Login</th>
                        <th class="py-3.5 px-4 text-center">Farmers</th>
                        <th class="py-3.5 px-4 text-center">Collections</th>
                        <th class="py-3.5 px-4 text-center">Status</th>
                        <th class="py-3.5 px-4 text-right">Actions / लॉगिन</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($branches as $branch)
                        @php
                            $linkedAdmin = $branch->users->first();
                            $displayEmail = $linkedAdmin?->email ?: $branch->email;
                            $displayPhone = $branch->phone ?: $linkedAdmin?->phone;
                            $branchPayload = array_merge($branch->toArray(), [
                                'admin_email' => $displayEmail,
                                'phone' => $displayPhone,
                            ]);
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="font-bold text-slate-900">#{{ $branch->id }}</span>
                                <span class="ml-1 px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                    {{ $branch->code }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4">
                                @if($branch->parentDairy)
                                    <span class="font-bold text-purple-800">{{ $branch->parentDairy->name }}</span>
                                    <span class="block text-[10px] text-slate-400 font-mono">{{ $branch->parentDairy->code }}</span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-slate-900 text-sm">{{ $branch->name }}</div>
                                <div class="text-[11px] text-slate-500 mt-0.5">
                                    {{ $branch->address ?: '—' }} @if($branch->city) • {{ $branch->city }} @endif
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-semibold text-slate-800">{{ $branch->owner_name ?: '—' }}</div>
                                <div class="text-[11px] text-slate-500 mt-0.5">
                                    @if($displayPhone) {{ $displayPhone }} • @endif {{ $displayEmail }}
                                </div>
                            </td>
                            <td class="py-3.5 px-4 text-center font-bold text-slate-900">{{ number_format($branch->farmers_count) }}</td>
                            <td class="py-3.5 px-4 text-center font-bold text-slate-900">{{ number_format($branch->collections_count) }}</td>
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                @if($branch->status === 'active')
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">Active</span>
                                @elseif($branch->status === 'inactive')
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-600 border border-slate-200">Inactive</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">Suspended</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a href="{{ route('superadmin.branches.impersonate', $branch->id) }}"
                                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-emerald-600 hover:bg-emerald-700 text-white shadow-2xs transition">
                                        <i data-lucide="key" class="w-3.5 h-3.5"></i>
                                        <span>Login as Branch</span>
                                    </a>
                                    <button type="button" @click='openEdit(@json($branchPayload))'
                                            title="Edit Branch" class="p-1.5 text-slate-500 hover:text-slate-800 hover:bg-slate-100 rounded-lg transition cursor-pointer">
                                        <i data-lucide="edit-3" class="w-4 h-4"></i>
                                    </button>
                                    <form method="POST" action="{{ route('superadmin.branches.destroy', $branch->id) }}"
                                          onsubmit="return confirm('क्या आप निश्चित रूप से ब्रांच ' + @js($branch->name) + ' को हटाना चाहते हैं?');" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" title="Delete Branch" class="p-1.5 text-rose-400 hover:text-rose-700 hover:bg-rose-50 rounded-lg transition cursor-pointer">
                                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-12 text-slate-400">
                                <i data-lucide="git-branch" class="w-10 h-10 mx-auto text-slate-300 mb-2"></i>
                                <p class="text-sm font-semibold text-slate-600">No Branches Found</p>
                                <p class="text-xs text-slate-400 mt-1">डेयरी की Branch Request Approve करें या ऊपर Create Branch बटन का उपयोग करें।</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($branches->total() > 0)
            <div class="p-4 border-t border-slate-200">{{ $branches->links() }}</div>
        @endif
    </div>

    <!-- BRANCH REQUESTS TABLE -->
    <div x-show="activeTab === 'requests'" x-cloak class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-500 font-semibold uppercase tracking-wider text-[10px]">
                        <th class="py-3.5 px-4">Date</th>
                        <th class="py-3.5 px-4">Parent Dairy</th>
                        <th class="py-3.5 px-4">Requested Branch</th>
                        <th class="py-3.5 px-4">Manager &amp; Login</th>
                        <th class="py-3.5 px-4">Location</th>
                        <th class="py-3.5 px-4 text-center">Status</th>
                        <th class="py-3.5 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($requests as $req)
                        @php
                            $reqPayload = [
                                'id' => $req->id,
                                'dairy_name' => $req->parentDairy?->name ?: 'Dairy #' . $req->dairy_id,
                                'branch_name' => $req->branch_name,
                                'branch_code' => $req->branch_code,
                                'manager_name' => $req->manager_name,
                                'phone' => $req->phone,
                                'email' => $req->email,
                            ];
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition {{ $req->status === 'pending' ? 'bg-amber-50/30' : '' }}">
                            <td class="py-3.5 px-4 whitespace-nowrap text-slate-500">{{ $req->created_at?->format('d/m/y') }}</td>
                            <td class="py-3.5 px-4">
                                <span class="font-bold text-purple-800">{{ $req->parentDairy?->name ?: '—' }}</span>
                                <span class="block text-[10px] text-slate-400 font-mono">{{ $req->parentDairy?->code }}</span>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-slate-900">{{ $req->branch_name }}</div>
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold bg-slate-100 text-slate-700">{{ $req->branch_code }}</span>
                                @if($req->notes)
                                    <p class="text-[10px] text-slate-500 mt-0.5">{{ $req->notes }}</p>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-semibold text-slate-800">{{ $req->manager_name }}</div>
                                <div class="text-[11px] text-slate-500">{{ $req->phone }} • {{ $req->email }}</div>
                            </td>
                            <td class="py-3.5 px-4 text-[11px] text-slate-600">{{ $req->address }}, {{ $req->city }}</td>
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                @if($req->status === 'approved')
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Approved</span>
                                @elseif($req->status === 'rejected')
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">Rejected</span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200">Pending</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                @if($req->status === 'pending')
                                    <div class="flex items-center justify-end gap-1.5">
                                        <button type="button" @click='openApprove(@json($reqPayload))'
                                                class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white cursor-pointer">
                                            <i data-lucide="check" class="w-3.5 h-3.5"></i> Approve &amp; Create
                                        </button>
                                        <button type="button" @click='openReject(@json($reqPayload))'
                                                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-bold bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 cursor-pointer">
                                            <i data-lucide="x" class="w-3.5 h-3.5"></i> Reject
                                        </button>
                                    </div>
                                @elseif($req->status === 'approved' && $req->createdBranchDairy)
                                    <a href="{{ route('superadmin.branches.impersonate', $req->createdBranchDairy->id) }}"
                                       class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white">
                                        <i data-lucide="key" class="w-3.5 h-3.5"></i> Login as Branch
                                    </a>
                                @else
                                    <span class="text-[11px] text-slate-400">{{ $req->admin_remark ?: '—' }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-10 text-slate-400">कोई Branch Request उपलब्ध नहीं है।</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- CREATE BRANCH MODAL (Super Admin Direct Create) -->
    <div x-show="addModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen px-4 py-6">
            <div x-show="addModalOpen" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs" @click="addModalOpen = false"></div>
            <div x-show="addModalOpen" class="relative bg-white rounded-2xl shadow-xl border border-slate-200 max-w-2xl w-full overflow-hidden">
                <form method="POST" action="{{ route('superadmin.branches.store') }}">
                    @csrf
                    <input type="hidden" name="_form_mode" value="add">
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50">
                        <div>
                            <h3 class="text-base font-bold text-slate-900">Create Branch Under Dairy / नई ब्रांच बनाएं</h3>
                            <p class="text-[11px] text-slate-500">चयनित डेयरी के अंतर्गत अलग डेटा वाली नई ब्रांच बनाएं।</p>
                        </div>
                        <button type="button" @click="addModalOpen = false" class="text-slate-400 hover:text-slate-700 p-1"><i data-lucide="x" class="w-5 h-5"></i></button>
                    </div>
                    <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div class="sm:col-span-2">
                            <label class="block font-bold text-slate-700 mb-1">Parent Dairy <span class="text-rose-500">*</span></label>
                            <select name="parent_dairy_id" required class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-slate-50">
                                <option value="">Select Main Dairy...</option>
                                @foreach($mainDairies as $md)
                                    <option value="{{ $md->id }}" {{ old('parent_dairy_id') == $md->id ? 'selected' : '' }}>
                                        {{ $md->name }} ({{ $md->code }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Branch Name <span class="text-rose-500">*</span></label>
                            <input type="text" name="name" value="{{ old('name') }}" required placeholder="e.g. Ujjain Branch"
                                   class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-slate-50">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Branch Code <span class="text-rose-500">*</span></label>
                            <input type="text" name="code" value="{{ old('code') }}" required placeholder="e.g. DAIRY-BR1"
                                   class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-slate-50 uppercase font-mono">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Manager Name</label>
                            <input type="text" name="owner_name" value="{{ old('owner_name') }}" placeholder="Manager name"
                                   class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-slate-50">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Phone</label>
                            <input type="text" name="phone" value="{{ old('phone') }}" placeholder="Mobile number"
                                   class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-slate-50">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Login Email</label>
                            <input type="email" name="email" value="{{ old('email') }}" placeholder="Auto-generated if blank"
                                   class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-slate-50">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Login Password</label>
                            <input type="password" name="password" placeholder="Default: password123"
                                   class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-slate-50">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">City</label>
                            <input type="text" name="city" value="{{ old('city') }}"
                                   class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-slate-50">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Status</label>
                            <select name="status" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-slate-50">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                                <option value="suspended">Suspended</option>
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block font-bold text-slate-700 mb-1">Address</label>
                            <textarea name="address" rows="2" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-slate-50">{{ old('address') }}</textarea>
                        </div>
                    </div>
                    <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex justify-end gap-2">
                        <button type="button" @click="addModalOpen = false" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 bg-white border border-slate-200">Cancel</button>
                        <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold text-white bg-purple-600 hover:bg-purple-700">Create Branch</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- EDIT BRANCH MODAL -->
    <div x-show="editModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen px-4 py-6">
            <div x-show="editModalOpen" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs" @click="editModalOpen = false"></div>
            <div x-show="editModalOpen" class="relative bg-white rounded-2xl shadow-xl border border-slate-200 max-w-2xl w-full overflow-hidden">
                <form method="POST" :action="'/superadmin/branches/' + editBranch.id">
                    @csrf
                    @method('PUT')
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50">
                        <h3 class="text-base font-bold text-slate-900">Edit Branch / ब्रांच अपडेट करें</h3>
                        <button type="button" @click="editModalOpen = false" class="text-slate-400 hover:text-slate-700 p-1"><i data-lucide="x" class="w-5 h-5"></i></button>
                    </div>
                    <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Branch Name <span class="text-rose-500">*</span></label>
                            <input type="text" name="name" x-model="editBranch.name" required class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-slate-50">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Branch Code <span class="text-rose-500">*</span></label>
                            <input type="text" name="code" x-model="editBranch.code" required class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-slate-50 uppercase font-mono">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Manager Name</label>
                            <input type="text" name="owner_name" x-model="editBranch.owner_name" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-slate-50">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Phone</label>
                            <input type="text" name="phone" x-model="editBranch.phone" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-slate-50">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Login Email</label>
                            <input type="email" name="email" x-model="editBranch.email" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-slate-50">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">New Password (Optional)</label>
                            <input type="password" name="password" x-model="editBranch.password" placeholder="Leave blank to keep unchanged" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-slate-50">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">City</label>
                            <input type="text" name="city" x-model="editBranch.city" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-slate-50">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Status</label>
                            <select name="status" x-model="editBranch.status" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-slate-50">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                                <option value="suspended">Suspended</option>
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block font-bold text-slate-700 mb-1">Address</label>
                            <textarea name="address" rows="2" x-model="editBranch.address" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-slate-50"></textarea>
                        </div>
                    </div>
                    <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex justify-end gap-2">
                        <button type="button" @click="editModalOpen = false" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 bg-white border border-slate-200">Cancel</button>
                        <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold text-white bg-slate-900 hover:bg-black">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- APPROVE BRANCH REQUEST MODAL -->
    <div x-show="approveModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen px-4 py-6">
            <div x-show="approveModalOpen" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs" @click="approveModalOpen = false"></div>
            <div x-show="approveModalOpen" class="relative bg-white rounded-2xl shadow-xl border border-slate-200 max-w-lg w-full overflow-hidden">
                <form method="POST" :action="'/superadmin/branch-requests/' + approveReq.id + '/approve'">
                    @csrf
                    <div class="px-6 py-4 border-b border-slate-100 bg-emerald-50 flex items-center justify-between">
                        <div>
                            <h3 class="text-base font-bold text-emerald-900">Approve &amp; Create Branch</h3>
                            <p class="text-[11px] text-emerald-700" x-text="'Parent Dairy: ' + approveReq.dairy_name"></p>
                        </div>
                        <button type="button" @click="approveModalOpen = false" class="text-emerald-700 p-1"><i data-lucide="x" class="w-5 h-5"></i></button>
                    </div>
                    <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Branch Name</label>
                            <input type="text" name="name" x-model="approveReq.name" required class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-slate-50">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Branch Code</label>
                            <input type="text" name="code" x-model="approveReq.code" required class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-slate-50 uppercase font-mono">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Manager Name</label>
                            <input type="text" name="owner_name" x-model="approveReq.owner_name" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-slate-50">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Phone</label>
                            <input type="text" name="phone" x-model="approveReq.phone" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-slate-50">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Login Email</label>
                            <input type="email" name="email" x-model="approveReq.email" required class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-slate-50">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Override Password (Optional)</label>
                            <input type="password" name="password" x-model="approveReq.password" placeholder="Uses requested or default" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-slate-50">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block font-bold text-slate-700 mb-1">Admin Remark (Optional)</label>
                            <input type="text" name="admin_remark" x-model="approveReq.admin_remark" placeholder="Approved notes..." class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-slate-50">
                        </div>
                    </div>
                    <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex justify-end gap-2">
                        <button type="button" @click="approveModalOpen = false" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 bg-white border border-slate-200">Cancel</button>
                        <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700">Approve &amp; Provision Branch</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- REJECT BRANCH REQUEST MODAL -->
    <div x-show="rejectModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen px-4 py-6">
            <div x-show="rejectModalOpen" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs" @click="rejectModalOpen = false"></div>
            <div x-show="rejectModalOpen" class="relative bg-white rounded-2xl shadow-xl border border-slate-200 max-w-md w-full overflow-hidden">
                <form method="POST" :action="'/superadmin/branch-requests/' + rejectReq.id + '/reject'">
                    @csrf
                    <div class="px-6 py-4 border-b border-slate-100 bg-rose-50 flex items-center justify-between">
                        <h3 class="text-base font-bold text-rose-900" x-text="'Reject: ' + rejectReq.branch_name"></h3>
                        <button type="button" @click="rejectModalOpen = false" class="text-rose-700 p-1"><i data-lucide="x" class="w-5 h-5"></i></button>
                    </div>
                    <div class="p-6 text-xs">
                        <label class="block font-bold text-slate-700 mb-1">Rejection Reason / टिप्पणी</label>
                        <textarea name="admin_remark" rows="3" required x-model="rejectReq.admin_remark" placeholder="कारण लिखें..."
                                  class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-slate-50"></textarea>
                    </div>
                    <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex justify-end gap-2">
                        <button type="button" @click="rejectModalOpen = false" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 bg-white border border-slate-200">Cancel</button>
                        <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold text-white bg-rose-600 hover:bg-rose-700">Confirm Reject</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

</div>
@endsection
