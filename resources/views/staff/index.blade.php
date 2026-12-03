@extends('layouts.app')

@section('title', 'Staff Management & Permissions')
@section('breadcrumb', 'Staff & Permissions')
@section('header_title', 'Staff Management & Role Permissions / स्टाफ प्रबंधन')

@section('header_action')
    <div class="flex flex-wrap gap-2">
        @if(auth()->user()->hasSubPermission('staff_attendance', 'view'))
            <a href="{{ route('staff.attendance') }}" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl transition">
                Daily Attendance
            </a>
        @endif
        @if(auth()->user()->hasSubPermission('staff_advances', 'view'))
            <a href="{{ route('staff.advances') }}" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl transition">
                Staff Advances
            </a>
        @endif
        @if(auth()->user()->hasSubPermission('staff_salaries', 'view'))
            <a href="{{ route('staff.salaries') }}" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl transition">
                Salary List
            </a>
        @endif
        @if(auth()->user()->hasSubPermission('staff_members', 'create'))
            <button type="button" onclick="window.dispatchEvent(new CustomEvent('open-add-staff'))"
                    class="inline-flex items-center gap-1.5 px-4 py-2 bg-[#002e79] hover:bg-[#001f52] text-white font-bold text-xs rounded-xl shadow-xs transition cursor-pointer">
                <i data-lucide="user-plus" class="w-4 h-4"></i>
                <span>+ Add Staff & Permissions</span>
            </button>
        @endif
    </div>
@endsection

@section('content')
<div class="space-y-6"
     x-data="staffManager()"
     x-init="init()"
     @open-add-staff.window="openAddModal()">

    <!-- Validation Error Banner -->
    @if($errors->any())
        <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-2xl text-xs shadow-xs">
            <div class="font-bold flex items-center gap-2 mb-1">
                <i data-lucide="alert-triangle" class="w-4 h-4 text-rose-600"></i>
                <span>कृपया नीचे दी गई त्रुटियां सुधारें:</span>
            </div>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Dairy Info Banner -->
    <div class="bg-gradient-to-r from-[#001f52] to-[#002e79] text-white p-5 rounded-2xl shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-white/15 text-blue-100 border border-white/15">
                    {{ $dairy ? $dairy->name : 'Dairy Team' }}
                </span>
                <span class="text-[11px] font-mono text-blue-200">{{ $dairy ? $dairy->code : '' }}</span>
            </div>
            <h2 class="text-base sm:text-lg font-extrabold mt-1">
                केवल इसी डेयरी के स्टाफ व उनके सब-मॉड्यूल अधिकार (Permissions)
            </h2>
            <p class="text-xs text-blue-100/80 mt-0.5">
                यहाँ से आप अपनी डेयरी के स्टाफ बना सकते हैं और हर स्टाफ को केवल उसके काम के सब-मॉड्यूल में <strong>View / Create / Edit / Delete</strong> की अनुमति दे सकते हैं।
            </p>
        </div>
        @if(auth()->user()->hasSubPermission('staff_members', 'create'))
            <button type="button" @click="openAddModal()"
                    class="shrink-0 inline-flex items-center gap-2 px-4 py-2.5 bg-white text-[#002e79] hover:bg-blue-50 font-bold text-xs rounded-xl shadow-sm transition cursor-pointer">
                <i data-lucide="plus-circle" class="w-4 h-4"></i>
                <span>नया स्टाफ जोड़ें</span>
            </button>
        @endif
    </div>

    <!-- Metrics -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-2xs">
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">THIS DAIRY TEAM</span>
            <p class="text-3xl font-black text-slate-900 mt-1">{{ $totalStaff }}</p>
            <p class="text-[11px] text-slate-400 mt-0.5">Active & registered users in this dairy</p>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-2xs">
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">TODAY'S ATTENDANCE</span>
            <p class="text-3xl font-black text-emerald-600 mt-1">{{ $todayPresent }} Present</p>
            <p class="text-[11px] text-slate-400 mt-0.5">Checked in today</p>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-2xs">
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">PENDING ADVANCES</span>
            <p class="text-3xl font-black text-amber-600 mt-1">₹ {{ number_format($pendingAdvances, 2) }}</p>
            <p class="text-[11px] text-slate-400 mt-0.5">Outstanding staff advances</p>
        </div>
    </div>

    <!-- Search & Filter -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs">
        <form method="GET" action="/staff" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
            <div class="sm:col-span-6 relative">
                <i data-lucide="search" class="w-4 h-4 absolute left-3 top-2.5 text-slate-400"></i>
                <input type="text" name="search" value="{{ $search }}" placeholder="Search staff name, email or mobile..."
                       class="w-full pl-9 pr-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#002e79]">
            </div>
            <div class="sm:col-span-3">
                <select name="role" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none">
                    <option value="">All Roles / सभी पद</option>
                    <option value="dairy_admin" {{ $roleFilter === 'dairy_admin' ? 'selected' : '' }}>Dairy Admin</option>
                    @foreach($staffRoles as $rKey => $rLabel)
                        <option value="{{ $rKey }}" {{ $roleFilter === $rKey ? 'selected' : '' }}>{{ $rLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-3 flex gap-2">
                <button type="submit" class="flex-1 py-2 px-3 bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold rounded-xl transition cursor-pointer">
                    Filter
                </button>
                @if($search !== '' || $roleFilter !== '')
                    <a href="/staff" class="py-2 px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Staff List Table -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-800">Dairy Staff Members & Granular Access</h3>
            <span class="text-[11px] text-slate-400">Scoped to {{ $dairy ? $dairy->name : 'Current Dairy' }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 border-b border-slate-200 text-[10px] uppercase font-bold text-slate-500">
                    <tr>
                        <th class="py-3 px-4">Staff Member</th>
                        <th class="py-3 px-4">Role & Branch</th>
                        <th class="py-3 px-4">Mobile</th>
                        <th class="py-3 px-4">Module Permissions / अधिकार</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($staffMembers as $s)
                        @php
                            $staffPayload = [
                                'id' => $s->id,
                                'name' => $s->name,
                                'email' => $s->email,
                                'phone' => $s->phone ?? '',
                                'role' => $s->role,
                                'branch_id' => $s->branch_id ?? '',
                                'status' => $s->status ?? 'active',
                                'permissions' => $s->getNormalizedPermissions(),
                            ];
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-9 h-9 rounded-full bg-[#eef4ff] text-[#002e79] font-bold flex items-center justify-center text-xs shrink-0">
                                        {{ strtoupper(mb_substr($s->name, 0, 2)) }}
                                    </div>
                                    <div>
                                        <p class="font-bold text-slate-900 text-xs">{{ $s->name }}</p>
                                        <span class="text-[11px] text-slate-400">{{ $s->email }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase border {{ $s->role_badge_class }}">
                                    {{ str_replace('_', ' ', $s->role) }}
                                </span>
                                <span class="block text-[10px] text-slate-400 mt-1">{{ $s->branch->name ?? 'All Branches' }}</span>
                            </td>
                            <td class="py-3.5 px-4 font-mono text-slate-700">{{ $s->phone ?? '—' }}</td>
                            <td class="py-3.5 px-4 max-w-xs">
                                @if($s->role === 'dairy_admin')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-200 text-[10px] font-bold">
                                        <i data-lucide="shield-check" class="w-3 h-3"></i>
                                        Full Dairy Owner Access
                                    </span>
                                @else
                                    <span class="inline-block px-2.5 py-1 rounded-lg bg-blue-50 text-[#002e79] border border-blue-200 text-[11px] font-semibold">
                                        {{ $s->getPermissionsSummary() }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $s->status === 'active' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' }}">
                                    {{ $s->status }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    @if(auth()->user()->hasSubPermission('staff_members', 'edit'))
                                        <button type="button"
                                                @click='openEditModal(@json($staffPayload))'
                                                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-[#eef4ff] hover:bg-blue-100 text-[#002e79] text-[11px] font-bold transition cursor-pointer">
                                            <i data-lucide="shield" class="w-3.5 h-3.5"></i>
                                            <span>Edit / Permissions</span>
                                        </button>
                                    @endif

                                    @if(auth()->user()->hasSubPermission('staff_members', 'delete') && $s->role !== 'dairy_admin' && $s->id !== auth()->id())
                                        <form method="POST" action="/staff/{{ $s->id }}"
                                              onsubmit="return confirm('क्या आप निश्चित रूप से स्टाफ ' + @js($s->name) + ' को हटाना चाहते हैं?');"
                                              class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="p-1.5 rounded-lg text-rose-500 hover:text-rose-700 hover:bg-rose-50 transition cursor-pointer" title="Delete Staff">
                                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-slate-400">
                                <i data-lucide="users" class="w-10 h-10 mx-auto text-slate-300 mb-2"></i>
                                <p class="text-sm font-semibold text-slate-600">इस डेयरी में अभी कोई स्टाफ नहीं मिला</p>
                                <p class="text-xs text-slate-400 mt-1">ऊपर "+ Add Staff & Permissions" पर क्लिक करके नया स्टाफ बनाएं।</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($staffMembers->hasPages())
            <div class="p-4 border-t border-slate-100">
                {{ $staffMembers->links() }}
            </div>
        @endif
    </div>

    <!-- ========================================================== -->
    <!-- ADD / EDIT STAFF & GRANULAR SUB-MODULE PERMISSIONS MODAL   -->
    <!-- ========================================================== -->
    <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:p-0">
            <div x-show="modalOpen" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs" @click="modalOpen = false"></div>

            <div x-show="modalOpen"
                 class="relative bg-white rounded-3xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:max-w-4xl sm:w-full border border-slate-200">
                <form method="POST" :action="mode === 'add' ? '/staff' : ('/staff/' + form.id)">
                    @csrf
                    <template x-if="mode === 'edit'">
                        <input type="hidden" name="_method" value="PUT">
                    </template>

                    <!-- Modal Header -->
                    <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50">
                        <div class="flex items-center gap-2.5">
                            <div class="w-9 h-9 rounded-xl bg-[#eef4ff] text-[#002e79] flex items-center justify-center">
                                <i data-lucide="user-cog" class="w-5 h-5"></i>
                            </div>
                            <div>
                                <h3 class="text-sm font-extrabold text-slate-900" x-text="mode === 'add' ? 'Add Dairy Staff & Assign Permissions / नया स्टाफ जोड़ें' : ('Edit Staff & Permissions: ' + form.name)"></h3>
                                <p class="text-[11px] text-slate-500">सिर्फ इस डेयरी के लिए स्टाफ खाता और उसके सब-मॉड्यूल के View / Create / Edit / Delete अधिकार सेट करें</p>
                            </div>
                        </div>
                        <button type="button" @click="modalOpen = false" class="text-slate-400 hover:text-slate-700 p-1 cursor-pointer">
                            <i data-lucide="x" class="w-5 h-5"></i>
                        </button>
                    </div>

                    <!-- Modal Body -->
                    <div class="p-6 space-y-5 max-h-[78vh] overflow-y-auto text-xs">

                        <!-- Section 1: Staff Account Info -->
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Full Name / पूरा नाम <span class="text-rose-500">*</span></label>
                                <input type="text" name="name" x-model="form.name" required placeholder="e.g. Suresh Verma"
                                       class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#002e79]">
                            </div>

                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Login Email / ईमेल <span class="text-rose-500">*</span></label>
                                <input type="email" name="email" x-model="form.email" required placeholder="e.g. suresh@smartdairywala.com"
                                       class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#002e79]">
                            </div>

                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Mobile Phone / मोबाइल</label>
                                <input type="text" name="phone" x-model="form.phone" placeholder="e.g. 9876543210"
                                       class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#002e79]">
                            </div>

                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Role / पद <span class="text-rose-500">*</span></label>
                                <select name="role" x-model="form.role" required
                                        class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#002e79]">
                                    <template x-if="form.role === 'dairy_admin'">
                                        <option value="dairy_admin">Dairy Owner / Admin</option>
                                    </template>
                                    @foreach($staffRoles as $rKey => $rLabel)
                                        <option value="{{ $rKey }}">{{ $rLabel }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Branch / शाखा</label>
                                <select name="branch_id" x-model="form.branch_id"
                                        class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#002e79]">
                                    <option value="">All Branches</option>
                                    @foreach($branches as $b)
                                        <option value="{{ $b->id }}">{{ $b->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Status / स्थिति</label>
                                <select name="status" x-model="form.status"
                                        class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#002e79]">
                                    <option value="active">Active (सक्रिय)</option>
                                    <option value="inactive">Inactive (निष्क्रिय)</option>
                                    <option value="blocked">Blocked (ब्लॉक)</option>
                                </select>
                            </div>

                            <div class="sm:col-span-3">
                                <label class="block font-bold text-slate-700 mb-1">
                                    <span x-text="mode === 'add' ? 'Login Password / पासवर्ड *' : 'New Password (खाली छोड़ें यदि बदलना न हो)'"></span>
                                </label>
                                <input type="password" name="password" :required="mode === 'add'" minlength="6"
                                       :placeholder="mode === 'add' ? 'Minimum 6 characters' : 'Leave blank to keep existing password'"
                                       class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-[#002e79]">
                            </div>
                        </div>

                        <!-- Section 2: Sub-Module Permissions Matrix (Only Subscribed Modules) -->
                        <div x-show="form.role !== 'dairy_admin'" class="border-t border-slate-200 pt-4 space-y-3">
                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                                <div>
                                    <h4 class="text-sm font-extrabold text-slate-900 flex items-center gap-2">
                                        <i data-lucide="shield-check" class="w-4 h-4 text-[#002e79]"></i>
                                        <span>Sub-Module Permissions Matrix / सब-मॉड्यूल अधिकार</span>
                                    </h4>
                                    <p class="text-[11px] text-slate-500">
                                        केवल इस डेयरी के सक्रिय सब्सक्रिप्शन मॉड्यूल्स दिखाए जा रहे हैं। जिस सब-मॉड्यूल का <strong>सिर्फ View</strong> देंगे, उसमें स्टाफ केवल डेटा देख सकेगा (Add/Edit/Delete बंद रहेगा)।
                                    </p>
                                </div>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <button type="button" @click="setAllViewOnly()" class="px-2.5 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-[11px] font-bold cursor-pointer">
                                        All View-Only
                                    </button>
                                    <button type="button" @click="clearAllPermissions()" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 text-[11px] font-bold cursor-pointer">
                                        Clear All
                                    </button>
                                </div>
                            </div>

                            @if(empty($permissionCatalog))
                                <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs font-semibold">
                                    इस डेयरी के लिए अभी कोई सब्सक्रिप्शन मॉड्यूल सक्रिय नहीं है।
                                </div>
                            @else
                                <div class="space-y-3">
                                    @foreach($permissionCatalog as $modCode => $modMeta)
                                        <div class="border border-slate-200 rounded-2xl overflow-hidden">
                                            <!-- Module Group Header -->
                                            <div class="bg-slate-50 px-4 py-2.5 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                                                <div>
                                                    <span class="font-extrabold text-slate-900 text-xs">{{ $modMeta['label'] }}</span>
                                                    <span class="text-[10px] text-slate-500 ml-1">({{ $modMeta['label_hi'] }})</span>
                                                </div>
                                                <div class="flex items-center gap-1.5 text-[10px] font-bold">
                                                    <button type="button" @click="setModulePreset('{{ $modCode }}', 'view')"
                                                            class="px-2 py-0.5 rounded bg-white border border-slate-200 hover:bg-blue-50 text-[#002e79] cursor-pointer">
                                                        View Only All
                                                    </button>
                                                    <button type="button" @click="setModulePreset('{{ $modCode }}', 'full')"
                                                            class="px-2 py-0.5 rounded bg-emerald-50 border border-emerald-200 hover:bg-emerald-100 text-emerald-700 cursor-pointer">
                                                        Full CRUD
                                                    </button>
                                                    <button type="button" @click="setModulePreset('{{ $modCode }}', 'none')"
                                                            class="px-2 py-0.5 rounded bg-white border border-slate-200 hover:bg-rose-50 text-rose-600 cursor-pointer">
                                                        Clear
                                                    </button>
                                                </div>
                                            </div>

                                            <!-- Sub-Modules Table -->
                                            <table class="w-full text-left text-xs">
                                                <thead class="bg-white border-b border-slate-100 text-[10px] text-slate-400 uppercase font-bold">
                                                    <tr>
                                                        <th class="py-2 px-4">Sub-Module / सेक्शन</th>
                                                        <th class="py-2 px-2 text-center w-20">View</th>
                                                        <th class="py-2 px-2 text-center w-20">Create</th>
                                                        <th class="py-2 px-2 text-center w-20">Edit</th>
                                                        <th class="py-2 px-2 text-center w-20">Delete</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-slate-100">
                                                    @foreach($modMeta['submodules'] as $subCode => $subMeta)
                                                        <tr class="hover:bg-slate-50/70">
                                                            <td class="py-2 px-4 font-semibold text-slate-700">
                                                                {{ $subMeta['label'] }}
                                                            </td>
                                                            @foreach(['view', 'create', 'edit', 'delete'] as $act)
                                                                <td class="py-2 px-2 text-center">
                                                                    <input type="checkbox"
                                                                           name="permissions[{{ $subCode }}][{{ $act }}]"
                                                                           value="1"
                                                                           :checked="hasPerm('{{ $subCode }}', '{{ $act }}')"
                                                                           @change="togglePerm('{{ $subCode }}', '{{ $act }}', $event.target.checked)"
                                                                           class="w-4 h-4 rounded border-slate-300 text-[#002e79] focus:ring-[#002e79] cursor-pointer">
                                                                </td>
                                                            @endforeach
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <div x-show="form.role === 'dairy_admin'" class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold">
                            Dairy Owner / Admin के पास इस डेयरी के सभी सब्सक्राइब्ड मॉड्यूल्स का पूर्ण अधिकार स्वतः रहता है।
                        </div>
                    </div>

                    <!-- Modal Footer -->
                    <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2">
                        <button type="button" @click="modalOpen = false" class="px-4 py-2 text-xs font-bold text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-slate-100 cursor-pointer">
                            Cancel / रद्द करें
                        </button>
                        <button type="submit" class="px-5 py-2 text-xs font-bold text-white bg-[#002e79] hover:bg-[#001f52] rounded-xl shadow-xs transition cursor-pointer">
                            <span x-text="mode === 'add' ? 'Create Staff & Save Permissions' : 'Update Staff & Permissions'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

</div>

@push('scripts')
<script>
function staffManager() {
    return {
        modalOpen: false,
        mode: 'add',
        catalog: @json($permissionCatalog),
        form: {
            id: null,
            name: '',
            email: '',
            phone: '',
            role: 'collection_operator',
            branch_id: '',
            status: 'active',
            permissions: {}
        },

        init() {
            this.$watch('modalOpen', () => {
                this.$nextTick(() => {
                    if (window.lucide) window.lucide.createIcons();
                });
            });
        },

        openAddModal() {
            this.mode = 'add';
            this.form = {
                id: null,
                name: '',
                email: '',
                phone: '',
                role: 'collection_operator',
                branch_id: '',
                status: 'active',
                permissions: {}
            };
            this.modalOpen = true;
        },

        openEditModal(staff) {
            this.mode = 'edit';
            this.form = {
                id: staff.id,
                name: staff.name || '',
                email: staff.email || '',
                phone: staff.phone || '',
                role: staff.role || 'collection_operator',
                branch_id: staff.branch_id || '',
                status: staff.status || 'active',
                permissions: JSON.parse(JSON.stringify(staff.permissions || {}))
            };
            this.modalOpen = true;
        },

        hasPerm(subCode, action) {
            const entry = this.form.permissions[subCode];
            return !!(entry && entry[action]);
        },

        togglePerm(subCode, action, checked) {
            if (!this.form.permissions[subCode]) {
                this.form.permissions[subCode] = { view: false, create: false, edit: false, delete: false };
            }
            this.form.permissions[subCode][action] = checked;

            // Auto-check View when Create/Edit/Delete is checked
            if (checked && action !== 'view') {
                this.form.permissions[subCode].view = true;
            }
            // Auto-uncheck Create/Edit/Delete when View is unchecked
            if (!checked && action === 'view') {
                this.form.permissions[subCode].create = false;
                this.form.permissions[subCode].edit = false;
                this.form.permissions[subCode].delete = false;
            }
        },

        setModulePreset(modCode, preset) {
            const mod = this.catalog[modCode];
            if (!mod || !mod.submodules) return;
            Object.keys(mod.submodules).forEach(subCode => {
                if (preset === 'none') {
                    this.form.permissions[subCode] = { view: false, create: false, edit: false, delete: false };
                } else if (preset === 'view') {
                    this.form.permissions[subCode] = { view: true, create: false, edit: false, delete: false };
                } else if (preset === 'full') {
                    this.form.permissions[subCode] = { view: true, create: true, edit: true, delete: true };
                }
            });
        },

        setAllViewOnly() {
            Object.keys(this.catalog).forEach(modCode => this.setModulePreset(modCode, 'view'));
        },

        clearAllPermissions() {
            this.form.permissions = {};
        }
    };
}
</script>
@endpush
@endsection
