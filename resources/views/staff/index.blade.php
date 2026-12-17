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
                    class="inline-flex items-center gap-1.5 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl shadow-xs transition cursor-pointer">
                <i data-lucide="user-plus" class="w-4 h-4"></i>
                <span>+ Add Staff</span>
            </button>
        @endif
    </div>
@endsection

@section('content')
<div class="space-y-6"
     x-data="staffManager()"
     x-init="init()"
     @open-add-staff.window="openAddModal()">

    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-2xl flex items-center justify-between text-xs shadow-2xs">
            <div class="flex items-center gap-2 font-semibold">
                <i data-lucide="check-circle" class="w-4 h-4 text-emerald-600 shrink-0"></i>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" @click="$el.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700"><i data-lucide="x" class="w-4 h-4"></i></button>
        </div>
    @endif

    @if(session('error'))
        <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-2xl flex items-center justify-between text-xs shadow-2xs">
            <div class="flex items-center gap-2 font-semibold">
                <i data-lucide="alert-circle" class="w-4 h-4 text-rose-600 shrink-0"></i>
                <span>{{ session('error') }}</span>
            </div>
            <button type="button" @click="$el.parentElement.remove()" class="text-rose-500 hover:text-rose-700"><i data-lucide="x" class="w-4 h-4"></i></button>
        </div>
    @endif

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
                Staff Directory, Salary &amp; Role Permissions / स्टाफ प्रबंधन
            </h2>
            <p class="text-xs text-blue-100/80 mt-0.5">
                पहले <strong>Add Staff</strong> से स्टाफ की पूरी जानकारी व बैंक विवरण सेव करें, फिर हर स्टाफ के आगे <strong>Permissions आइकन (🛡️)</strong> पर क्लिक करके उसके अधिकार सेट करें।
            </p>
        </div>
        @if(auth()->user()->hasSubPermission('staff_members', 'create'))
            <button type="button" @click="openAddModal()"
                    class="shrink-0 inline-flex items-center gap-2 px-4 py-2.5 bg-white text-[#002e79] hover:bg-blue-50 font-bold text-xs rounded-xl shadow-sm transition cursor-pointer">
                <i data-lucide="plus-circle" class="w-4 h-4"></i>
                <span>+ Add Staff / नया स्टाफ</span>
            </button>
        @endif
    </div>

    <!-- Metrics -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-2xs">
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">THIS DAIRY TEAM</span>
            <p class="text-3xl font-black text-slate-900 mt-1">{{ $totalStaff }}</p>
            <p class="text-[11px] text-slate-400 mt-0.5">Registered staff members</p>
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
                <input type="text" name="search" value="{{ $search }}" placeholder="Search staff name, work, address, phone or email..."
                       class="w-full pl-9 pr-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-blue-600">
            </div>
            <div class="sm:col-span-3">
                <select name="role" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none">
                    <option value="">All Roles / सभी पद</option>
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

    <!-- Staff List Table (Clean Directory Matching Screenshot + Permissions Icon) -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-800">Dairy Staff List</h3>
            <span class="text-[11px] text-slate-400">Scoped to {{ $dairy ? $dairy->name : 'Current Dairy' }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-emerald-50/70 border-b border-slate-200 text-[10px] uppercase font-bold text-slate-700">
                    <tr>
                        <th class="py-3 px-4">Staff Name</th>
                        <th class="py-3 px-4">Address</th>
                        <th class="py-3 px-4">Phone</th>
                        <th class="py-3 px-4">Work</th>
                        <th class="py-3 px-4">Joining Date</th>
                        <th class="py-3 px-4 text-right">Salary</th>
                        <th class="py-3 px-4">Salary Type</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-right">Permissions / Actions</th>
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
                                'address' => $s->address ?? '',
                                'work' => $s->work ?? '',
                                'joining_date' => $s->joining_date ? $s->joining_date->format('Y-m-d') : '',
                                'salary' => $s->salary !== null ? (string) ((float) $s->salary) : '',
                                'salary_type' => $s->salary_type ?? '',
                                'salary_cycle' => $s->salary_cycle ?? '',
                                'opening_balance_type' => $s->opening_balance_type ?? '',
                                'opening_balance' => $s->opening_balance !== null ? (string) ((float) $s->opening_balance) : '',
                                'assigned_shift' => $s->assigned_shift ?? '',
                                'bank_branch' => $s->bank_branch ?? '',
                                'bank_name' => $s->bank_name ?? '',
                                'account_number' => $s->account_number ?? '',
                                'ifsc_code' => $s->ifsc_code ?? '',
                                'avatar_url' => $s->avatar ? asset($s->avatar) : '',
                                'role' => $s->role,
                                'branch_id' => $s->branch_id ?? '',
                                'status' => $s->status ?? 'active',
                                'permissions' => $s->getNormalizedPermissions(),
                            ];
                            $permCount = count($s->getNormalizedPermissions());
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-2.5">
                                    @if($s->avatar)
                                        <img src="{{ asset($s->avatar) }}" alt="{{ $s->name }}" class="w-9 h-9 rounded-full object-cover border border-slate-200 shrink-0">
                                    @else
                                        <div class="w-9 h-9 rounded-full bg-blue-50 text-blue-700 font-bold flex items-center justify-center text-xs shrink-0 border border-blue-100">
                                            {{ strtoupper(mb_substr($s->name, 0, 2)) }}
                                        </div>
                                    @endif
                                    <div>
                                        <p class="font-bold text-slate-900 text-xs">{{ $s->name }}</p>
                                        <span class="text-[10px] text-slate-400">{{ ucfirst(str_replace('_', ' ', $s->role)) }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3.5 px-4 max-w-[180px] truncate text-slate-600" title="{{ $s->address }}">
                                {{ $s->address ?: '—' }}
                            </td>
                            <td class="py-3.5 px-4 font-mono text-slate-700 whitespace-nowrap">
                                {{ $s->phone ?: '—' }}
                                @if($s->assigned_shift)
                                    <span class="block text-[10px] font-sans text-slate-400">Shift: {{ $s->assigned_shift }}</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 font-medium text-slate-800">
                                {{ $s->work ?: ucfirst(str_replace('_', ' ', $s->role)) }}
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap text-slate-600">
                                {{ $s->joining_date ? $s->joining_date->format('d/m/y') : '—' }}
                            </td>
                            <td class="py-3.5 px-4 text-right font-bold text-slate-900 whitespace-nowrap">
                                ₹ {{ number_format((float) $s->salary, 2) }}
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="font-semibold text-slate-700">{{ $s->salary_type ?: 'Monthly' }}</span>
                                @if($s->salary_cycle)
                                    <span class="block text-[10px] text-slate-400">{{ $s->salary_cycle }}</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                @if($s->status === 'active')
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-emerald-600 text-white">Active</span>
                                @elseif($s->status === 'inactive')
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-slate-200 text-slate-700">Inactive</span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-rose-600 text-white">Blocked</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    @if(auth()->user()->hasSubPermission('staff_members', 'edit'))
                                        <!-- Dedicated Permissions Icon Button (After Staff Created) -->
                                        <button type="button"
                                                @click='openPermissionsModal(@json($staffPayload))'
                                                title="Assign Role & Sub-Module Permissions ({{ $permCount }} granted)"
                                                class="relative inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-[11px] font-bold transition cursor-pointer">
                                            <i data-lucide="shield-check" class="w-3.5 h-3.5 text-amber-600"></i>
                                            <span class="hidden md:inline">Permissions</span>
                                            @if($permCount > 0)
                                                <span class="px-1 py-0.2 rounded-full bg-amber-600 text-white text-[9px] leading-none">{{ $permCount }}</span>
                                            @endif
                                        </button>

                                        <!-- Edit Profile & Bank Details Button -->
                                        <button type="button"
                                                @click='openEditModal(@json($staffPayload))'
                                                title="Edit Staff Details"
                                                class="p-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 transition cursor-pointer">
                                            <i data-lucide="edit-3" class="w-4 h-4"></i>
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
                            <td colspan="9" class="py-12 text-center text-slate-400">
                                <i data-lucide="users" class="w-10 h-10 mx-auto text-slate-300 mb-2"></i>
                                <p class="text-sm font-semibold text-slate-600">इस डेयरी में अभी कोई स्टाफ नहीं मिला</p>
                                <p class="text-xs text-slate-400 mt-1">ऊपर "+ Add Staff" बटन से नया स्टाफ जोड़ें, फिर Permissions आइकन से अधिकार दें।</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($staffMembers->total() > 0)
            <div class="p-4 border-t border-slate-100">
                {{ $staffMembers->links() }}
            </div>
        @endif
    </div>

    <!-- ========================================================== -->
    <!-- MODAL 1: ADD / EDIT STAFF (Exact Screenshot Form Design)   -->
    <!-- ========================================================== -->
    <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:p-0">
            <div x-show="modalOpen" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs" @click="modalOpen = false"></div>

            <div x-show="modalOpen"
                 class="relative bg-white rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:max-w-3xl sm:w-full border border-slate-200">
                <form method="POST" :action="mode === 'add' ? '/staff' : ('/staff/' + form.id)" enctype="multipart/form-data">
                    @csrf
                    <template x-if="mode === 'edit'">
                        <input type="hidden" name="_method" value="PUT">
                    </template>

                    <!-- Blue Header matching screenshot -->
                    <div class="px-6 py-3.5 bg-gradient-to-r from-blue-700 to-blue-600 text-white flex items-center justify-between">
                        <h3 class="text-base font-bold" x-text="mode === 'add' ? 'Add Staff' : ('Edit Staff: ' + form.name)"></h3>
                        <button type="button" @click="modalOpen = false" class="text-white/80 hover:text-white p-1 cursor-pointer">
                            <i data-lucide="x" class="w-5 h-5"></i>
                        </button>
                    </div>

                    <!-- Modal Body -->
                    <div class="p-6 space-y-5 max-h-[78vh] overflow-y-auto text-xs">
                        <!-- Row 1 to 4: Exact 3-column layout matching screenshot -->
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div>
                                <label class="block font-bold text-slate-800 mb-1">Image</label>
                                <div class="flex items-center gap-2">
                                    <template x-if="mode === 'edit' && form.avatar_url">
                                        <img :src="form.avatar_url" class="w-8 h-8 rounded-full object-cover border border-slate-200 shrink-0">
                                    </template>
                                    <input type="file" name="image" accept="image/*"
                                           class="w-full px-2.5 py-1.5 text-[11px] border border-slate-300 rounded-lg bg-white file:mr-2 file:py-1 file:px-2 file:rounded file:border-0 file:text-[11px] file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200">
                                </div>
                            </div>

                            <div>
                                <label class="block font-bold text-slate-800 mb-1">Staff Name <span class="text-rose-500">*</span></label>
                                <input type="text" name="name" x-model="form.name" required placeholder="Enter staff name"
                                       class="w-full px-3 py-2 border border-slate-300 rounded-lg bg-white focus:border-blue-600 focus:ring-1 focus:ring-blue-600 outline-none">
                            </div>

                            <div>
                                <label class="block font-bold text-slate-800 mb-1">Address</label>
                                <input type="text" name="address" x-model="form.address" placeholder="Enter address"
                                       class="w-full px-3 py-2 border border-slate-300 rounded-lg bg-white focus:border-blue-600 focus:ring-1 focus:ring-blue-600 outline-none">
                            </div>

                            <div>
                                <label class="block font-bold text-slate-800 mb-1">Phone</label>
                                <input type="text" name="phone" x-model="form.phone" placeholder="Enter phone number"
                                       class="w-full px-3 py-2 border border-slate-300 rounded-lg bg-white focus:border-blue-600 focus:ring-1 focus:ring-blue-600 outline-none">
                            </div>

                            <div>
                                <label class="block font-bold text-slate-800 mb-1">Work</label>
                                <input type="text" name="work" x-model="form.work" placeholder="Enter work (e.g. Collector, Delivery)"
                                       class="w-full px-3 py-2 border border-slate-300 rounded-lg bg-white focus:border-blue-600 focus:ring-1 focus:ring-blue-600 outline-none">
                            </div>

                            <div>
                                <label class="block font-bold text-slate-800 mb-1">Joining Date</label>
                                <input type="date" name="joining_date" x-model="form.joining_date"
                                       class="w-full px-3 py-2 border border-slate-300 rounded-lg bg-white focus:border-blue-600 focus:ring-1 focus:ring-blue-600 outline-none">
                            </div>

                            <div>
                                <label class="block font-bold text-slate-800 mb-1">Salary</label>
                                <input type="number" step="0.01" min="0" name="salary" x-model="form.salary" placeholder="Enter salary"
                                       class="w-full px-3 py-2 border border-slate-300 rounded-lg bg-white focus:border-blue-600 focus:ring-1 focus:ring-blue-600 outline-none">
                            </div>

                            <div>
                                <label class="block font-bold text-slate-800 mb-1">Salary Type</label>
                                <select name="salary_type" x-model="form.salary_type"
                                        class="w-full px-3 py-2 border border-slate-300 rounded-lg bg-white focus:border-blue-600 outline-none">
                                    <option value="">Select Salary Type</option>
                                    <option value="Monthly">Monthly</option>
                                    <option value="Daily">Daily</option>
                                    <option value="Per Shift">Per Shift</option>
                                    <option value="Fixed">Fixed</option>
                                </select>
                            </div>

                            <div>
                                <label class="block font-bold text-slate-800 mb-1">Salary Cycle</label>
                                <select name="salary_cycle" x-model="form.salary_cycle"
                                        class="w-full px-3 py-2 border border-slate-300 rounded-lg bg-white focus:border-blue-600 outline-none">
                                    <option value="">Select Salary Cycle</option>
                                    <option value="Monthly">Monthly</option>
                                    <option value="15 Days">15 Days</option>
                                    <option value="10 Days">10 Days</option>
                                    <option value="Weekly">Weekly</option>
                                    <option value="Daily">Daily</option>
                                </select>
                            </div>

                            <div>
                                <label class="block font-bold text-slate-800 mb-1">Status</label>
                                <select name="status" x-model="form.status"
                                        class="w-full px-3 py-2 border border-slate-300 rounded-lg bg-white focus:border-blue-600 outline-none">
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                    <option value="blocked">Blocked</option>
                                </select>
                            </div>

                            <div>
                                <label class="block font-bold text-slate-800 mb-1">Opening Balance</label>
                                <select name="opening_balance_type" x-model="form.opening_balance_type"
                                        class="w-full px-3 py-2 border border-slate-300 rounded-lg bg-white focus:border-blue-600 outline-none">
                                    <option value="">Select Opening Balance Type</option>
                                    <option value="none">No Opening Balance</option>
                                    <option value="receivable">To Receive (Advance / Lena)</option>
                                    <option value="payable">To Pay (Due / Dena)</option>
                                </select>
                                <div x-show="form.opening_balance_type === 'receivable' || form.opening_balance_type === 'payable'" x-cloak class="mt-2">
                                    <input type="number" step="0.01" min="0" name="opening_balance" x-model="form.opening_balance" placeholder="Amount (₹)"
                                           class="w-full px-3 py-1.5 border border-slate-300 rounded-lg bg-slate-50 focus:bg-white outline-none">
                                </div>
                            </div>

                            <div>
                                <label class="block font-bold text-slate-800 mb-1">Assign Shift</label>
                                <select name="assigned_shift" x-model="form.assigned_shift"
                                        class="w-full px-3 py-2 border border-slate-300 rounded-lg bg-white focus:border-blue-600 outline-none">
                                    <option value="">Select Shift</option>
                                    <option value="Morning">Morning</option>
                                    <option value="Evening">Evening</option>
                                    <option value="Both">Both (Morning &amp; Evening)</option>
                                </select>
                            </div>
                        </div>

                        <!-- Bank Details Section -->
                        <div class="border-t border-slate-200 pt-4 space-y-3">
                            <h4 class="text-sm font-bold text-blue-700 flex items-center gap-2">
                                <i data-lucide="landmark" class="w-4 h-4"></i>
                                <span>Bank Details</span>
                            </h4>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block font-bold text-slate-800 mb-1">Branch</label>
                                    <input type="text" name="bank_branch" x-model="form.bank_branch" placeholder="Enter Branch"
                                           class="w-full px-3 py-2 border border-slate-300 rounded-lg bg-white focus:border-blue-600 outline-none">
                                </div>
                                <div>
                                    <label class="block font-bold text-slate-800 mb-1">Bank Name</label>
                                    <input type="text" name="bank_name" x-model="form.bank_name" placeholder="Enter Bank Name"
                                           class="w-full px-3 py-2 border border-slate-300 rounded-lg bg-white focus:border-blue-600 outline-none">
                                </div>
                                <div>
                                    <label class="block font-bold text-slate-800 mb-1">Account Number</label>
                                    <input type="text" name="account_number" x-model="form.account_number" placeholder="Enter Account Number"
                                           class="w-full px-3 py-2 border border-slate-300 rounded-lg bg-white focus:border-blue-600 outline-none">
                                </div>
                                <div>
                                    <label class="block font-bold text-slate-800 mb-1">IFSC Code</label>
                                    <input type="text" name="ifsc_code" x-model="form.ifsc_code" placeholder="Enter IFSC Code"
                                           class="w-full px-3 py-2 border border-slate-300 rounded-lg bg-white focus:border-blue-600 outline-none uppercase">
                                </div>
                            </div>
                        </div>

                        <div class="p-3 rounded-xl bg-blue-50/70 border border-blue-200/80 text-[11px] text-blue-900 flex items-center gap-2">
                            <i data-lucide="shield-check" class="w-4 h-4 text-blue-600 shrink-0"></i>
                            <span>नोट: स्टाफ सेव करने के बाद आप टेबल में <strong>Permissions आइकन (🛡️)</strong> पर क्लिक करके इस स्टाफ का लॉगिन ईमेल, पासवर्ड, रोल और मॉड्यूल अधिकार दे सकते हैं।</span>
                        </div>
                    </div>

                    <!-- Footer matching screenshot -->
                    <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2">
                        <button type="button" @click="modalOpen = false"
                                class="px-4 py-2 text-xs font-bold text-white bg-slate-500 hover:bg-slate-600 rounded-lg cursor-pointer">
                            Close
                        </button>
                        <button type="submit"
                                class="px-5 py-2 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 rounded-lg shadow-xs transition cursor-pointer">
                            <span x-text="mode === 'add' ? 'Save Staff' : 'Update Staff'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ========================================================== -->
    <!-- MODAL 2: ASSIGN STAFF LOGIN & PERMISSIONS (Separate Icon)  -->
    <!-- ========================================================== -->
    <div x-show="permModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:p-0">
            <div x-show="permModalOpen" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs" @click="permModalOpen = false"></div>

            <div x-show="permModalOpen"
                 class="relative bg-white rounded-3xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:max-w-4xl sm:w-full border border-slate-200">
                <form method="POST" :action="'/staff/' + permForm.id + '/permissions'">
                    @csrf

                    <!-- Header -->
                    <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50">
                        <div class="flex items-center gap-2.5">
                            <div class="w-9 h-9 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center">
                                <i data-lucide="shield-check" class="w-5 h-5"></i>
                            </div>
                            <div>
                                <h3 class="text-sm font-extrabold text-slate-900" x-text="'Staff Permissions & Login: ' + permForm.name"></h3>
                                <p class="text-[11px] text-slate-500">
                                    Work: <strong x-text="permForm.work || 'Staff'"></strong> • Phone: <strong x-text="permForm.phone || '—'"></strong>
                                </p>
                            </div>
                        </div>
                        <button type="button" @click="permModalOpen = false" class="text-slate-400 hover:text-slate-700 p-1 cursor-pointer">
                            <i data-lucide="x" class="w-5 h-5"></i>
                        </button>
                    </div>

                    <!-- Body -->
                    <div class="p-6 space-y-5 max-h-[78vh] overflow-y-auto text-xs">
                        <!-- Login Access & Role -->
                        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3.5 bg-slate-50 p-4 rounded-2xl border border-slate-200">
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Role / पद <span class="text-rose-500">*</span></label>
                                <select name="role" x-model="permForm.role" required
                                        class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl outline-none">
                                    @foreach($staffRoles as $rKey => $rLabel)
                                        <option value="{{ $rKey }}">{{ $rLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Login Email <span class="text-rose-500">*</span></label>
                                <input type="email" name="email" x-model="permForm.email" required
                                       class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl outline-none">
                            </div>
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Login Password (Optional)</label>
                                <input type="password" name="password" minlength="6" placeholder="Default: password123"
                                       class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl outline-none">
                            </div>
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Branch / शाखा</label>
                                <select name="branch_id" x-model="permForm.branch_id"
                                        class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl outline-none">
                                    <option value="">All Branches</option>
                                    @foreach($branches as $b)
                                        <option value="{{ $b->id }}">{{ $b->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <!-- Sub-Module Permissions Matrix -->
                        <div class="space-y-3">
                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                                <div>
                                    <h4 class="text-sm font-extrabold text-slate-900 flex items-center gap-2">
                                        <i data-lucide="lock" class="w-4 h-4 text-[#002e79]"></i>
                                        <span>Sub-Module Permissions Matrix / मॉड्यूल अधिकार</span>
                                    </h4>
                                    <p class="text-[11px] text-slate-500">
                                        केवल इस डेयरी के सक्रिय सब्सक्रिप्शन मॉड्यूल्स दिखाए जा रहे हैं।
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
                                                            <td class="py-2 px-4 font-semibold text-slate-700">{{ $subMeta['label'] }}</td>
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
                    </div>

                    <!-- Footer -->
                    <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2">
                        <button type="button" @click="permModalOpen = false"
                                class="px-4 py-2 text-xs font-bold text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-slate-100 cursor-pointer">
                            Close
                        </button>
                        <button type="submit"
                                class="px-5 py-2 text-xs font-bold text-white bg-[#002e79] hover:bg-[#001f52] rounded-xl shadow-xs transition cursor-pointer">
                            Save Permissions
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
        permModalOpen: false,
        mode: 'add',
        catalog: @json($permissionCatalog),
        form: {
            id: null,
            name: '',
            address: '',
            phone: '',
            work: '',
            joining_date: '{{ date('Y-m-d') }}',
            salary: '',
            salary_type: '',
            salary_cycle: '',
            status: 'active',
            opening_balance_type: '',
            opening_balance: '',
            assigned_shift: '',
            bank_branch: '',
            bank_name: '',
            account_number: '',
            ifsc_code: '',
            avatar_url: ''
        },
        permForm: {
            id: null,
            name: '',
            work: '',
            phone: '',
            email: '',
            role: 'support_staff',
            branch_id: '',
            permissions: {}
        },

        init() {
            this.$watch('modalOpen', () => {
                this.$nextTick(() => {
                    if (window.lucide) window.lucide.createIcons();
                    if (window.initDatePickers) window.initDatePickers();
                });
            });
            this.$watch('permModalOpen', () => {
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
                address: '',
                phone: '',
                work: '',
                joining_date: '{{ date('Y-m-d') }}',
                salary: '',
                salary_type: '',
                salary_cycle: '',
                status: 'active',
                opening_balance_type: '',
                opening_balance: '',
                assigned_shift: '',
                bank_branch: '',
                bank_name: '',
                account_number: '',
                ifsc_code: '',
                avatar_url: ''
            };
            this.modalOpen = true;
        },

        openEditModal(staff) {
            this.mode = 'edit';
            this.form = {
                id: staff.id,
                name: staff.name || '',
                address: staff.address || '',
                phone: staff.phone || '',
                work: staff.work || '',
                joining_date: staff.joining_date || '',
                salary: staff.salary || '',
                salary_type: staff.salary_type || '',
                salary_cycle: staff.salary_cycle || '',
                status: staff.status || 'active',
                opening_balance_type: staff.opening_balance_type || '',
                opening_balance: staff.opening_balance || '',
                assigned_shift: staff.assigned_shift || '',
                bank_branch: staff.bank_branch || '',
                bank_name: staff.bank_name || '',
                account_number: staff.account_number || '',
                ifsc_code: staff.ifsc_code || '',
                avatar_url: staff.avatar_url || ''
            };
            this.modalOpen = true;
        },

        openPermissionsModal(staff) {
            this.permForm = {
                id: staff.id,
                name: staff.name || '',
                work: staff.work || '',
                phone: staff.phone || '',
                email: staff.email || '',
                role: staff.role || 'support_staff',
                branch_id: staff.branch_id || '',
                permissions: JSON.parse(JSON.stringify(staff.permissions || {}))
            };
            this.permModalOpen = true;
        },

        hasPerm(subCode, action) {
            const entry = this.permForm.permissions[subCode];
            return !!(entry && entry[action]);
        },

        togglePerm(subCode, action, checked) {
            if (!this.permForm.permissions[subCode]) {
                this.permForm.permissions[subCode] = { view: false, create: false, edit: false, delete: false };
            }
            this.permForm.permissions[subCode][action] = checked;

            if (checked && action !== 'view') {
                this.permForm.permissions[subCode].view = true;
            }
            if (!checked && action === 'view') {
                this.permForm.permissions[subCode].create = false;
                this.permForm.permissions[subCode].edit = false;
                this.permForm.permissions[subCode].delete = false;
            }
        },

        setModulePreset(modCode, preset) {
            const mod = this.catalog[modCode];
            if (!mod || !mod.submodules) return;
            Object.keys(mod.submodules).forEach(subCode => {
                if (preset === 'none') {
                    this.permForm.permissions[subCode] = { view: false, create: false, edit: false, delete: false };
                } else if (preset === 'view') {
                    this.permForm.permissions[subCode] = { view: true, create: false, edit: false, delete: false };
                } else if (preset === 'full') {
                    this.permForm.permissions[subCode] = { view: true, create: true, edit: true, delete: true };
                }
            });
        },

        setAllViewOnly() {
            Object.keys(this.catalog).forEach(modCode => this.setModulePreset(modCode, 'view'));
        },

        clearAllPermissions() {
            this.permForm.permissions = {};
        }
    };
}
</script>
@endpush
@endsection
