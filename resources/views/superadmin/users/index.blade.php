@extends('layouts.app')

@section('title', 'All Users Master | Super Admin')
@section('header_title', 'All Users / सभी उपयोगकर्ता')
@section('breadcrumb', 'Super Admin / Users')

@section('content')
<div class="space-y-6" x-data="{
    addModalOpen: false,
    editModalOpen: false,
    editUser: {
        id: null,
        name: '',
        email: '',
        phone: '',
        role: 'dairy_admin',
        dairy_id: '',
        password: '',
        status: 'active'
    },
    openEdit(user) {
        this.editUser = {
            id: user.id,
            name: user.name || '',
            email: user.email || '',
            phone: user.phone || '',
            role: user.role || 'dairy_admin',
            dairy_id: user.dairy_id || '',
            password: '',
            status: user.status || 'active'
        };
        this.editModalOpen = true;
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

    @if(session('error'))
        <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-xl flex items-center justify-between text-xs shadow-xs">
            <div class="flex items-center gap-2">
                <i data-lucide="alert-circle" class="w-4 h-4 text-rose-600"></i>
                <span>{{ session('error') }}</span>
            </div>
            <button type="button" @click="$el.parentElement.remove()" class="text-rose-500 hover:text-rose-700">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>
    @endif

    <!-- Header Card -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white p-5 rounded-2xl border border-slate-200 shadow-2xs">
        <div>
            <div class="flex items-center gap-2">
                <span class="px-2.5 py-0.5 rounded-md text-xs font-bold uppercase bg-purple-100 text-purple-700 border border-purple-200">
                    Platform User Master
                </span>
                <span class="text-xs text-slate-500">Super Admin Access Control</span>
            </div>
            <h1 class="text-xl font-bold text-slate-900 mt-1">All Users & Roles / सभी उपयोगकर्ता</h1>
            <p class="text-xs text-slate-500">View and manage accounts for Super Admins, Dairy Owners, Operators, Accountants, and Delivery Staff.</p>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" @click="addModalOpen = true" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-semibold text-white bg-purple-600 hover:bg-purple-700 transition shadow-xs">
                <i data-lucide="user-plus" class="w-4 h-4"></i>
                <span>Add New User / नया यूज़र जोड़ें</span>
            </button>
        </div>
    </div>

    <!-- Summary Stats -->
    <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
        <div class="bg-white p-3.5 rounded-2xl border border-slate-200 shadow-2xs">
            <p class="text-[11px] font-medium text-slate-500">Total Users</p>
            <p class="text-xl font-bold text-slate-900 mt-1">{{ number_format($totalUsers) }}</p>
        </div>
        <div class="bg-white p-3.5 rounded-2xl border border-slate-200 shadow-2xs">
            <p class="text-[11px] font-medium text-slate-500">Super Admins</p>
            <p class="text-xl font-bold text-purple-700 mt-1">{{ number_format($superAdminsCount) }}</p>
        </div>
        <div class="bg-white p-3.5 rounded-2xl border border-slate-200 shadow-2xs">
            <p class="text-[11px] font-medium text-slate-500">Dairy Owners</p>
            <p class="text-xl font-bold text-emerald-700 mt-1">{{ number_format($dairyAdminsCount) }}</p>
        </div>
        <div class="bg-white p-3.5 rounded-2xl border border-slate-200 shadow-2xs">
            <p class="text-[11px] font-medium text-slate-500">Staff Members</p>
            <p class="text-xl font-bold text-blue-700 mt-1">{{ number_format($staffCount) }}</p>
        </div>
        <div class="bg-white p-3.5 rounded-2xl border border-slate-200 shadow-2xs">
            <p class="text-[11px] font-medium text-slate-500">Blocked Accounts</p>
            <p class="text-xl font-bold text-rose-600 mt-1">{{ number_format($blockedCount) }}</p>
        </div>
    </div>

    <!-- Search & Filter Bar -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs">
        <form method="GET" action="{{ route('superadmin.users.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
            <div class="sm:col-span-4 relative">
                <i data-lucide="search" class="w-4 h-4 absolute left-3 top-3 text-slate-400"></i>
                <input type="text" name="search" value="{{ $search }}" placeholder="Search by name, email, or mobile..." class="w-full pl-9 pr-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-purple-500">
            </div>

            <div class="sm:col-span-3">
                <select name="role" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-purple-500">
                    <option value="">All Roles / सभी पद</option>
                    <option value="super_admin" {{ $role === 'super_admin' ? 'selected' : '' }}>Super Admin</option>
                    <option value="dairy_admin" {{ $role === 'dairy_admin' ? 'selected' : '' }}>Dairy Admin / Owner</option>
                    <option value="collection_operator" {{ $role === 'collection_operator' ? 'selected' : '' }}>Collection Operator</option>
                    <option value="branch_manager" {{ $role === 'branch_manager' ? 'selected' : '' }}>Branch Manager</option>
                    <option value="accountant" {{ $role === 'accountant' ? 'selected' : '' }}>Accountant</option>
                    <option value="delivery_boy" {{ $role === 'delivery_boy' ? 'selected' : '' }}>Delivery Boy</option>
                    <option value="sales_operator" {{ $role === 'sales_operator' ? 'selected' : '' }}>Sales Operator</option>
                </select>
            </div>

            <div class="sm:col-span-3">
                <select name="dairy_id" class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-purple-500">
                    <option value="">All Dairies / सभी डेयरियां</option>
                    @foreach($dairies as $d)
                        <option value="{{ $d->id }}" {{ $dairyId == $d->id ? 'selected' : '' }}>{{ $d->name }} ({{ $d->code }})</option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-2 flex items-center gap-1.5">
                <button type="submit" class="w-full py-2 px-3 text-xs font-semibold text-white bg-slate-800 hover:bg-slate-900 rounded-xl transition">
                    Filter
                </button>
                @if(!empty($search) || !empty($role) || !empty($dairyId) || !empty($status))
                    <a href="{{ route('superadmin.users.index') }}" class="py-2 px-2.5 text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl transition">
                        ✕
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Users Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-500 font-semibold uppercase tracking-wider text-[10px]">
                        <th class="py-3.5 px-4"># ID & User</th>
                        <th class="py-3.5 px-4">Role / पद</th>
                        <th class="py-3.5 px-4">Assigned Dairy / संबद्ध डेयरी</th>
                        <th class="py-3.5 px-4">Contact Info</th>
                        <th class="py-3.5 px-4 text-center">Status</th>
                        <th class="py-3.5 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($users as $user)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="py-3 px-4 whitespace-nowrap">
                                <div class="flex items-center space-x-3">
                                    <div class="w-8 h-8 rounded-lg bg-purple-100 text-purple-700 font-bold flex items-center justify-center text-xs shrink-0">
                                        {{ strtoupper(substr($user->name, 0, 2)) }}
                                    </div>
                                    <div>
                                        <div class="font-bold text-slate-900 text-xs">{{ $user->name }}</div>
                                        <div class="text-[10px] text-slate-400 font-mono">ID: #{{ $user->id }}</div>
                                    </div>
                                </div>
                            </td>

                            <td class="py-3 px-4 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider {{ $user->role_badge_class }}">
                                    {{ str_replace('_', ' ', $user->role) }}
                                </span>
                            </td>

                            <td class="py-3 px-4 whitespace-nowrap">
                                @if($user->dairy)
                                    <span class="font-semibold text-slate-800">{{ $user->dairy->name }}</span>
                                    <span class="text-[10px] text-slate-400 block font-mono">{{ $user->dairy->code }}</span>
                                @elseif($user->role === 'super_admin')
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-purple-50 text-purple-700 border border-purple-200">
                                        Global Platform
                                    </span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>

                            <td class="py-3 px-4 whitespace-nowrap">
                                <div class="font-medium text-slate-800">{{ $user->email }}</div>
                                <div class="text-[11px] text-slate-400">{{ $user->phone ?: 'No phone' }}</div>
                            </td>

                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                @if($user->status === 'active')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1"></span> Active
                                    </span>
                                @elseif($user->status === 'blocked')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                        Blocked
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200">
                                        Inactive
                                    </span>
                                @endif
                            </td>

                            <td class="py-3 px-4 text-right whitespace-nowrap">
                                <div class="flex items-center justify-end gap-1">
                                    <button type="button" @click="openEdit({{ json_encode($user) }})" class="p-1.5 text-slate-500 hover:text-slate-800 hover:bg-slate-100 rounded-lg transition" title="Edit User">
                                        <i data-lucide="edit-3" class="w-4 h-4"></i>
                                    </button>
                                    @if($user->id !== auth()->id())
                                        <form method="POST" action="{{ route('superadmin.users.destroy', $user->id) }}" onsubmit="return confirm('क्या आप वास्तव में यूज़र \'{{ $user->name }}\' को हटाना चाहते हैं?');" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="p-1.5 text-rose-400 hover:text-rose-700 hover:bg-rose-50 rounded-lg transition" title="Delete User">
                                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-10 text-slate-400">No users found matching your search.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($users->total() > 0)
            <div class="p-4 border-t border-slate-200">
                {{ $users->links() }}
            </div>
        @endif
    </div>

    <!-- ========================================== -->
    <!-- ADD USER MODAL -->
    <!-- ========================================== -->
    <div x-show="addModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:p-0">
            <div x-show="addModalOpen" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs transition-opacity" @click="addModalOpen = false"></div>
            <div class="relative bg-white rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:max-w-xl sm:w-full border border-slate-200">
                <form method="POST" action="{{ route('superadmin.users.store') }}">
                    @csrf
                    <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50">
                        <h3 class="text-sm font-bold text-slate-900">Add New User / नया यूज़र जोड़ें</h3>
                        <button type="button" @click="addModalOpen = false" class="text-slate-400 hover:text-slate-600"><i data-lucide="x" class="w-5 h-5"></i></button>
                    </div>
                    <div class="p-6 space-y-4 text-xs">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Full Name / नाम <span class="text-rose-500">*</span></label>
                                <input type="text" name="name" required placeholder="e.g. Ramesh Kumar" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-purple-500">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Role / पद <span class="text-rose-500">*</span></label>
                                <select name="role" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-purple-500 font-semibold">
                                    <option value="dairy_admin">Dairy Admin (डेयरी मालिक)</option>
                                    <option value="super_admin">Super Admin (सुपर एडमिन)</option>
                                    <option value="collection_operator">Collection Operator</option>
                                    <option value="branch_manager">Branch Manager</option>
                                    <option value="accountant">Accountant</option>
                                    <option value="delivery_boy">Delivery Boy</option>
                                    <option value="sales_operator">Sales Operator</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Email / ईमेल <span class="text-rose-500">*</span></label>
                                <input type="email" name="email" required placeholder="user@smartdairywala.com" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-purple-500">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Mobile / फोन नंबर</label>
                                <input type="text" name="phone" placeholder="9876543210" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-purple-500">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Assign to Dairy (डेयरी)</label>
                                <select name="dairy_id" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-purple-500">
                                    <option value="">No Specific Dairy (Super Admin / Global)</option>
                                    @foreach($dairies as $d)
                                        <option value="{{ $d->id }}">{{ $d->name }} ({{ $d->code }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Password / पासवर्ड <span class="text-rose-500">*</span></label>
                                <input type="password" name="password" required placeholder="Min 6 characters..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-1 focus:ring-purple-500">
                            </div>
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Status</label>
                            <select name="status" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                                <option value="blocked">Blocked</option>
                            </select>
                        </div>
                    </div>
                    <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2">
                        <button type="button" @click="addModalOpen = false" class="px-4 py-2 text-xs font-semibold text-slate-700 bg-white border border-slate-200 rounded-xl">Cancel</button>
                        <button type="submit" class="px-4 py-2 text-xs font-bold text-white bg-purple-600 hover:bg-purple-700 rounded-xl">Create User</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- EDIT USER MODAL -->
    <!-- ========================================== -->
    <div x-show="editModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:p-0">
            <div x-show="editModalOpen" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs transition-opacity" @click="editModalOpen = false"></div>
            <div class="relative bg-white rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:max-w-xl sm:w-full border border-slate-200">
                <form method="POST" :action="'{{ url('superadmin/users') }}/' + editUser.id">
                    @csrf
                    @method('PUT')
                    <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50">
                        <h3 class="text-sm font-bold text-slate-900">Edit User: <span x-text="editUser.name"></span></h3>
                        <button type="button" @click="editModalOpen = false" class="text-slate-400 hover:text-slate-600"><i data-lucide="x" class="w-5 h-5"></i></button>
                    </div>
                    <div class="p-6 space-y-4 text-xs">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Full Name <span class="text-rose-500">*</span></label>
                                <input type="text" name="name" x-model="editUser.name" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Role <span class="text-rose-500">*</span></label>
                                <select name="role" x-model="editUser.role" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl font-semibold">
                                    <option value="dairy_admin">Dairy Admin (डेयरी मालिक)</option>
                                    <option value="super_admin">Super Admin (सुपर एडमिन)</option>
                                    <option value="collection_operator">Collection Operator</option>
                                    <option value="branch_manager">Branch Manager</option>
                                    <option value="accountant">Accountant</option>
                                    <option value="delivery_boy">Delivery Boy</option>
                                    <option value="sales_operator">Sales Operator</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Email <span class="text-rose-500">*</span></label>
                                <input type="email" name="email" x-model="editUser.email" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Mobile / फोन नंबर</label>
                                <input type="text" name="phone" x-model="editUser.phone" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Assign to Dairy</label>
                                <select name="dairy_id" x-model="editUser.dairy_id" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
                                    <option value="">No Specific Dairy (Super Admin / Global)</option>
                                    @foreach($dairies as $d)
                                        <option value="{{ $d->id }}">{{ $d->name }} ({{ $d->code }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">New Password (यदि बदलना हो)</label>
                                <input type="password" name="password" placeholder="Leave blank to keep unchanged" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
                            </div>
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Status</label>
                            <select name="status" x-model="editUser.status" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                                <option value="blocked">Blocked</option>
                            </select>
                        </div>
                    </div>
                    <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2">
                        <button type="button" @click="editModalOpen = false" class="px-4 py-2 text-xs font-semibold text-slate-700 bg-white border border-slate-200 rounded-xl">Cancel</button>
                        <button type="submit" class="px-4 py-2 text-xs font-bold text-white bg-purple-600 hover:bg-purple-700 rounded-xl">Update User</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

</div>
@endsection
