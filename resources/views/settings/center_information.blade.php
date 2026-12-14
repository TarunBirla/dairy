@extends('layouts.app')

@section('title', 'Center Information')
@section('breadcrumb', 'Center Information')
@section('header_title')
<div class="flex items-center gap-2">
    <span class="text-xs font-semibold px-2 py-0.5 rounded bg-blue-100 text-[#002e79] font-mono">[{{ $center->code ?? 'JC4217' }}]</span>
    <span>{{ $center->name ?? \App\Models\SystemSetting::get('dairy_name', 'SmartDairyWala') }}</span>
</div>
@endsection

@section('content')
<div x-data="centerInformationApp()" class="space-y-6">

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-1.5 text-xs text-slate-500 font-medium">
            <span>Center Information</span>
            <span>-&gt;</span>
            <span class="text-slate-800 font-bold">{{ $center->name ?? \App\Models\SystemSetting::get('dairy_name', 'SmartDairyWala') }}</span>
        </div>
    </div>

    <!-- Top 4-Tab Navigation (Clean & Organized, Blue Theme) -->
    <div class="flex flex-wrap items-center gap-1.5 p-1 bg-slate-100 rounded-xl w-fit border border-slate-200/80 shadow-2xs text-xs">
        <button type="button" @click="mainTab = 'profile'"
                :class="mainTab === 'profile' ? 'bg-[#002e79] text-white font-bold shadow-xs' : 'text-slate-600 hover:text-[#002e79] font-semibold'"
                class="px-4 py-2 rounded-lg transition cursor-pointer inline-flex items-center gap-1.5">
            <i data-lucide="building-2" class="w-3.5 h-3.5"></i>
            <span>Center &amp; Billing</span>
        </button>
        <button type="button" @click="mainTab = 'settings'"
                :class="mainTab === 'settings' ? 'bg-[#002e79] text-white font-bold shadow-xs' : 'text-slate-600 hover:text-[#002e79] font-semibold'"
                class="px-4 py-2 rounded-lg transition cursor-pointer inline-flex items-center gap-1.5">
            <i data-lucide="sliders-horizontal" class="w-3.5 h-3.5"></i>
            <span>Dairy Settings</span>
        </button>
        <button type="button" @click="mainTab = 'charges'"
                :class="mainTab === 'charges' ? 'bg-[#002e79] text-white font-bold shadow-xs' : 'text-slate-600 hover:text-[#002e79] font-semibold'"
                class="px-4 py-2 rounded-lg transition cursor-pointer inline-flex items-center gap-1.5">
            <i data-lucide="wallet-cards" class="w-3.5 h-3.5"></i>
            <span>Additions &amp; Deductions</span>
        </button>
        <button type="button" @click="mainTab = 'users'"
                :class="mainTab === 'users' ? 'bg-[#002e79] text-white font-bold shadow-xs' : 'text-slate-600 hover:text-[#002e79] font-semibold'"
                class="px-4 py-2 rounded-lg transition cursor-pointer inline-flex items-center gap-1.5">
            <i data-lucide="users" class="w-3.5 h-3.5"></i>
            <span>Users &amp; Subscription</span>
        </button>
    </div>

    <!-- ==================== TAB 1: CENTER & BILLING ==================== -->
    <div x-show="mainTab === 'profile'" class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        
        <!-- LEFT COLUMN: Center + Center Logo -->
        <div class="space-y-4">
            <!-- Center Card -->
            <div class="bg-white rounded border border-slate-200 overflow-hidden shadow-2xs">
                <div class="px-3.5 py-2.5 bg-[#f8faff] border-b border-slate-200 flex items-center justify-between">
                    <span class="text-xs font-bold text-[#002e79]">Center</span>
                    <button type="button" @click="openEditCenterModal()" class="text-blue-600 hover:text-blue-800 text-xs font-semibold flex items-center gap-1 transition cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                        Edit
                    </button>
                </div>
                <div class="divide-y divide-slate-100 text-xs">
                    <div class="px-3.5 py-2 flex items-start justify-between">
                        <span class="w-1/2 font-semibold text-slate-700">Unique Id</span>
                        <span class="w-1/2 text-slate-800 font-mono" x-text="centerDetails.unique_id"></span>
                    </div>
                    <div class="px-3.5 py-2 flex items-start justify-between">
                        <span class="w-1/2 font-semibold text-slate-700">Center Name (mother tongue)</span>
                        <span class="w-1/2 text-slate-800" x-text="centerDetails.name_mother_tongue"></span>
                    </div>
                    <div class="px-3.5 py-2 flex items-start justify-between">
                        <span class="w-1/2 font-semibold text-slate-700">Center Name (English)</span>
                        <span class="w-1/2 text-slate-800" x-text="centerDetails.name_english"></span>
                    </div>
                    <div class="px-3.5 py-2 flex items-start justify-between">
                        <span class="w-1/2 font-semibold text-slate-700">Village</span>
                        <span class="w-1/2 text-slate-800" x-text="centerDetails.village || 'Bediya'"></span>
                    </div>
                    <div class="px-3.5 py-2 flex items-start justify-between">
                        <span class="w-1/2 font-semibold text-slate-700">Taluka</span>
                        <span class="w-1/2 text-slate-800" x-text="centerDetails.taluka || 'Bediya'"></span>
                    </div>
                    <div class="px-3.5 py-2 flex items-start justify-between">
                        <span class="w-1/2 font-semibold text-slate-700">District</span>
                        <span class="w-1/2 text-slate-800" x-text="centerDetails.district || 'khargone'"></span>
                    </div>
                    <div class="px-3.5 py-2 flex items-start justify-between">
                        <span class="w-1/2 font-semibold text-slate-700">State</span>
                        <span class="w-1/2 text-slate-800" x-text="centerDetails.state || 'Madhya Pradesh'"></span>
                    </div>
                    <div class="px-3.5 py-2 flex items-start justify-between">
                        <span class="w-1/2 font-semibold text-slate-700">Status</span>
                        <span class="w-1/2">
                            <span class="px-2 py-0.5 rounded text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200" x-text="centerDetails.status || 'Active'"></span>
                        </span>
                    </div>
                    <div class="px-3.5 py-2 flex items-start justify-between">
                        <span class="w-1/2 font-semibold text-slate-700">Address (mother tongue)</span>
                        <span class="w-1/2 text-slate-800" x-text="centerDetails.address_mother_tongue"></span>
                    </div>
                    <div class="px-3.5 py-2 flex items-start justify-between">
                        <span class="w-1/2 font-semibold text-slate-700">Address (English)</span>
                        <span class="w-1/2 text-slate-800" x-text="centerDetails.address_english"></span>
                    </div>
                    <div class="px-3.5 py-2 flex items-start justify-between">
                        <span class="w-1/2 font-semibold text-slate-700">Chilling Center</span>
                        <span class="w-1/2 text-slate-800" x-text="centerDetails.chilling_center || '-'"></span>
                    </div>
                    <div class="px-3.5 py-2 flex items-center justify-between">
                        <span class="w-1/2 font-semibold text-slate-700">Vehicle Route</span>
                        <div class="w-1/2 flex items-center justify-between gap-2">
                            <span class="text-slate-800 font-medium" x-text="(centerDetails.vehicle_route && centerDetails.vehicle_route !== '-') ? centerDetails.vehicle_route : defaultVehicleRoute"></span>
                            <a href="{{ route('delivery.routes') }}" class="text-[11px] font-semibold text-blue-600 hover:text-blue-800 shrink-0 underline">+ Routes</a>
                        </div>
                    </div>
                    <div class="px-3.5 py-2 flex items-start justify-between">
                        <span class="w-1/2 font-semibold text-slate-700">Block</span>
                        <span class="w-1/2 text-slate-800" x-text="centerDetails.block || '-'"></span>
                    </div>
                </div>
            </div>

            <!-- Center Logo Quick Card -->
            <div class="bg-white rounded border border-slate-200 overflow-hidden shadow-2xs">
                <div class="px-3.5 py-2.5 bg-[#f8faff] border-b border-slate-200 flex items-center justify-between">
                    <span class="text-xs font-bold text-[#002e79]">Center Logo (Bill / Receipt)</span>
                    <button type="button" @click="openModal('centerLogoModal')" class="text-blue-600 hover:text-blue-800 text-xs font-semibold flex items-center gap-1 transition cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                        Change Logo
                    </button>
                </div>
                <div class="p-3.5 flex items-center gap-4 text-xs">
                    <div class="w-16 h-16 rounded border border-slate-200 bg-slate-50 flex items-center justify-center p-1 shrink-0 overflow-hidden">
                        <img :src="centerLogoUrl" alt="Center Logo" class="max-h-full max-w-full object-contain">
                    </div>
                    <div class="space-y-1">
                        <div class="font-semibold text-slate-800">Status: <span class="text-[#002e79] font-bold" x-text="centerLogoStatus"></span></div>
                        <p class="text-[11px] text-slate-500">Printed on Farmer Milk Bills, Invoices &amp; Collection Receipts.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- RIGHT COLUMN: Billing Info + Location -->
        <div class="space-y-4">
            <!-- Billing Info Card -->
            <div class="bg-white rounded border border-slate-200 overflow-hidden shadow-2xs">
                <div class="px-3.5 py-2.5 bg-[#f8faff] border-b border-slate-200 flex items-center justify-between">
                    <span class="text-xs font-bold text-[#002e79]">Billing Info</span>
                    <button type="button" @click="openEditBillingModal()" class="text-blue-600 hover:text-blue-800 text-xs font-semibold flex items-center gap-1 transition cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                        Edit
                    </button>
                </div>
                <div class="px-3.5 py-2 text-[11px] text-slate-500 border-b border-slate-100 italic">
                    After any purchase from Mobile Dairy, the payment receipt will be created with the below mentioned details
                </div>
                <div class="divide-y divide-slate-100 text-xs">
                    <div class="px-3.5 py-2 flex items-start justify-between">
                        <span class="w-1/2 font-semibold text-slate-700">Name</span>
                        <span class="w-1/2 text-slate-800 uppercase" x-text="billingInfo.name"></span>
                    </div>
                    <div class="px-3.5 py-2 flex items-start justify-between">
                        <span class="w-1/2 font-semibold text-slate-700">Address</span>
                        <span class="w-1/2 text-slate-800" x-text="billingInfo.address"></span>
                    </div>
                    <div class="px-3.5 py-2 flex items-start justify-between">
                        <span class="w-1/2 font-semibold text-slate-700">Pincode</span>
                        <span class="w-1/2 text-slate-800" x-text="billingInfo.pincode"></span>
                    </div>
                    <div class="px-3.5 py-2 flex items-start justify-between">
                        <span class="w-1/2 font-semibold text-slate-700">Phone Number</span>
                        <span class="w-1/2 text-slate-800" x-text="billingInfo.phone"></span>
                    </div>
                    <div class="px-3.5 py-2 flex items-start justify-between">
                        <span class="w-1/2 font-semibold text-slate-700">Email</span>
                        <span class="w-1/2 text-slate-800" x-text="billingInfo.email"></span>
                    </div>
                    <div class="px-3.5 py-2 flex items-start justify-between">
                        <span class="w-1/2 font-semibold text-slate-700">GSTIN</span>
                        <span class="w-1/2 text-slate-800" x-text="billingInfo.gstin"></span>
                    </div>
                </div>
            </div>

            <!-- Location Card -->
            <div class="bg-white rounded border border-slate-200 overflow-hidden shadow-2xs">
                <div class="px-3.5 py-2.5 bg-[#f8faff] border-b border-slate-200 flex items-center justify-between">
                    <span class="text-xs font-bold text-[#002e79]">Location</span>
                    <div class="flex items-center gap-3">
                        <a :href="'https://www.google.com/maps?q=' + locationInfo.latitude + ',' + locationInfo.longitude" target="_blank" class="text-blue-600 hover:text-blue-800 text-xs font-semibold flex items-center gap-1 transition cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            View On Map
                        </a>
                        <button type="button" @click="openEditLocationModal()" class="text-blue-600 hover:text-blue-800 text-xs font-semibold flex items-center gap-1 transition cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                            Edit
                        </button>
                    </div>
                </div>
                <div class="divide-y divide-slate-100 text-xs">
                    <div class="px-3.5 py-2 flex items-start justify-between">
                        <span class="w-1/2 font-semibold text-slate-700">Latitude</span>
                        <span class="w-1/2 text-slate-800" x-text="locationInfo.latitude"></span>
                    </div>
                    <div class="px-3.5 py-2 flex items-start justify-between">
                        <span class="w-1/2 font-semibold text-slate-700">Longitude</span>
                        <span class="w-1/2 text-slate-800" x-text="locationInfo.longitude"></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ==================== TAB 3: ADDITIONS & DEDUCTIONS ==================== -->
    <div x-show="mainTab === 'charges'" x-cloak class="space-y-4">
        <div>
            <!-- Addition Type Card (Compact Multi-Column Grid) -->
            <div class="bg-white rounded-xl border border-slate-200 shadow-2xs relative">
                <div class="px-4 py-2.5 bg-[#f8faff] border-b border-slate-200 flex items-center justify-between rounded-t-xl">
                    <span class="text-xs font-bold text-[#002e79]">Addition Type</span>
                    <button type="button" @click.stop="openAddAdditionModal()" class="text-blue-600 hover:text-blue-800 text-xs font-semibold flex items-center gap-1 transition cursor-pointer">
                        <span class="text-base leading-none font-bold">+</span> Add Extra Payment
                    </button>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 divide-y md:divide-y-0 md:gap-px bg-slate-100 text-xs">
                    <template x-for="(item, idx) in additionTypes" :key="'add-' + idx">
                        <div class="bg-white px-3.5 py-2.5 flex items-center justify-between hover:bg-blue-50/40 transition relative">
                            <span class="w-1/2 font-medium text-slate-800 cursor-pointer" @click="openEditAddition(idx)" x-text="item.name"></span>
                            <span class="w-1/3 text-slate-600 font-mono text-[11px] cursor-pointer" @click="openEditAddition(idx)" x-text="item.value"></span>
                            
                            <!-- 3-Dots Action Menu Matching Image 5 -->
                            <div class="relative">
                                <button type="button" @click.stop="toggleItemMenu('addition', idx)" class="text-slate-400 hover:text-slate-800 p-1 rounded font-bold text-base leading-none cursor-pointer">
                                    &#8942;
                                </button>
                                <div x-show="activeItemMenu === 'addition-' + idx" @click.outside="activeItemMenu = null" x-cloak class="absolute right-0 top-6 z-40 bg-white border border-slate-200 rounded-lg shadow-xl py-1 w-28 text-xs font-semibold">
                                    <button type="button" @click.stop="activeItemMenu = null; openEditAddition(idx)" class="w-full text-left px-3 py-1.5 hover:bg-slate-50 text-indigo-900 flex items-center gap-2 cursor-pointer">
                                        <svg class="w-3.5 h-3.5 text-indigo-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                        Edit
                                    </button>
                                    <button type="button" @click.stop="activeItemMenu = null; deleteAddition(idx)" class="w-full text-left px-3 py-1.5 hover:bg-slate-50 text-indigo-900 flex items-center gap-2 cursor-pointer">
                                        <svg class="w-3.5 h-3.5 text-indigo-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        Delete
                                    </button>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>
        <div>
            <!-- Deduction Type Card (Compact Multi-Column Grid) -->
            <div class="bg-white rounded-xl border border-slate-200 shadow-2xs relative">
                <div class="px-4 py-2.5 bg-[#f8faff] border-b border-slate-200 flex items-center justify-between rounded-t-xl">
                    <span class="text-xs font-bold text-[#002e79]">Deduction Type</span>
                    <button type="button" @click.stop="openAddDeductionModal()" class="text-blue-600 hover:text-blue-800 text-xs font-semibold flex items-center gap-1 transition cursor-pointer">
                        <span class="text-base leading-none font-bold">+</span> Add Deduction
                    </button>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 divide-y md:divide-y-0 md:gap-px bg-slate-100 text-xs">
                    <template x-for="(item, idx) in deductionTypes" :key="'ded-' + idx">
                        <div class="bg-white px-3.5 py-2.5 flex items-center justify-between hover:bg-blue-50/40 transition relative">
                            <span class="w-1/2 font-medium text-slate-800 cursor-pointer" @click="openEditDeduction(idx)" x-text="item.name"></span>
                            <span class="w-1/3 text-slate-600 font-mono text-[11px] cursor-pointer" @click="openEditDeduction(idx)" x-text="item.value"></span>
                            
                            <!-- 3-Dots Action Menu Matching Image 5 -->
                            <div class="relative">
                                <button type="button" @click.stop="toggleItemMenu('deduction', idx)" class="text-slate-400 hover:text-slate-800 p-1 rounded font-bold text-base leading-none cursor-pointer">
                                    &#8942;
                                </button>
                                <div x-show="activeItemMenu === 'deduction-' + idx" @click.outside="activeItemMenu = null" x-cloak class="absolute right-0 top-6 z-40 bg-white border border-slate-200 rounded-lg shadow-xl py-1 w-28 text-xs font-semibold">
                                    <button type="button" @click.stop="activeItemMenu = null; openEditDeduction(idx)" class="w-full text-left px-3 py-1.5 hover:bg-slate-50 text-indigo-900 flex items-center gap-2 cursor-pointer">
                                        <svg class="w-3.5 h-3.5 text-indigo-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                        Edit
                                    </button>
                                    <button type="button" @click.stop="activeItemMenu = null; deleteDeduction(idx)" class="w-full text-left px-3 py-1.5 hover:bg-slate-50 text-indigo-900 flex items-center gap-2 cursor-pointer">
                                        <svg class="w-3.5 h-3.5 text-indigo-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        Delete
                                    </button>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>

    <!-- ==================== TAB 2: DAIRY SETTINGS ==================== -->
    <!-- Main Settings Card with Tabs -->
    <div x-show="mainTab === 'settings'" x-cloak class="bg-white rounded-xl shadow-xs border border-slate-200 overflow-hidden">
        
        <!-- Card Header Title -->
        <div class="px-5 pt-4 pb-2 border-b border-slate-100">
            <h3 class="text-sm font-bold text-slate-800">Settings</h3>
        </div>

        <!-- Horizontal Tab Bar (Parity with Mobile Dairy) -->
        <div class="flex items-center overflow-x-auto border-b border-slate-200 bg-[#f8fafc] px-2 scrollbar-none text-xs">
            
            <!-- Collection Settings Tab (Active) -->
            <button type="button" @click="activeTab = 'collection'"
                    :class="activeTab === 'collection' ? 'bg-blue-50 text-[#002e79] font-bold border-b-2 border-[#002e79]' : 'text-slate-600 hover:text-slate-900 font-medium'"
                    class="px-5 py-3 transition whitespace-nowrap">
                Collection Settings
            </button>

            <!-- SMS Settings Tab -->
            <button type="button" @click="activeTab = 'sms'"
                    :class="activeTab === 'sms' ? 'bg-blue-50 text-[#002e79] font-bold border-b-2 border-[#002e79]' : 'text-slate-600 hover:text-slate-900 font-medium'"
                    class="px-5 py-3 transition whitespace-nowrap">
                SMS Settings
            </button>

            <!-- Invoice Settings Tab -->
            <button type="button" @click="activeTab = 'invoice'"
                    :class="activeTab === 'invoice' ? 'bg-blue-50 text-[#002e79] font-bold border-b-2 border-[#002e79]' : 'text-slate-600 hover:text-slate-900 font-medium'"
                    class="px-5 py-3 transition whitespace-nowrap">
                Invoice Settings
            </button>

            <!-- Rate Chart Settings Tab -->
            <button type="button" @click="activeTab = 'rate_chart'"
                    :class="activeTab === 'rate_chart' ? 'bg-blue-50 text-[#002e79] font-bold border-b-2 border-[#002e79]' : 'text-slate-600 hover:text-slate-900 font-medium'"
                    class="px-5 py-3 transition whitespace-nowrap">
                Rate Chart Settings
            </button>

            <!-- Farmer App Settings Tab -->
            <button type="button" @click="activeTab = 'farmer_app'"
                    :class="activeTab === 'farmer_app' ? 'bg-blue-50 text-[#002e79] font-bold border-b-2 border-[#002e79]' : 'text-slate-600 hover:text-slate-900 font-medium'"
                    class="px-5 py-3 transition whitespace-nowrap">
                Farmer App Settings
            </button>

            <!-- Milk Sale Settings Tab -->
            <button type="button" @click="activeTab = 'milk_sale'"
                    :class="activeTab === 'milk_sale' ? 'bg-blue-50 text-[#002e79] font-bold border-b-2 border-[#002e79]' : 'text-slate-600 hover:text-slate-900 font-medium'"
                    class="px-5 py-3 transition whitespace-nowrap">
                Milk Sale Settings
            </button>

            <!-- Other Settings Tab -->
            <button type="button" @click="activeTab = 'other'"
                    :class="activeTab === 'other' ? 'bg-blue-50 text-[#002e79] font-bold border-b-2 border-[#002e79]' : 'text-slate-600 hover:text-slate-900 font-medium'"
                    class="px-5 py-3 transition whitespace-nowrap">
                Other Settings
            </button>
        </div>

        <!-- Tab 1: Collection Settings Panel -->
        <div x-show="activeTab === 'collection'" class="p-6">
            
            <!-- 2-Column Grid of Settings with 3-dot buttons -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-x-12 gap-y-4">
                
                <!-- 1. Collection Type -->
                <div class="flex items-center justify-between py-2 border-b border-slate-100">
                    <div>
                        <p class="text-xs font-semibold text-slate-700">Collection Type</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs font-medium text-slate-900" x-text="collectionType"></span>
                        <button type="button" @click="openModal('collectionType')" class="text-slate-400 hover:text-slate-700 p-1 rounded hover:bg-slate-100 transition">
                            <i data-lucide="more-vertical" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>

                <!-- 2. Milk Type -->
                <div class="flex items-center justify-between py-2 border-b border-slate-100">
                    <div>
                        <p class="text-xs font-semibold text-slate-700">Milk Type</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs font-medium text-slate-900" x-text="milkType"></span>
                        <button type="button" @click="openModal('milkType')" class="text-slate-400 hover:text-slate-700 p-1 rounded hover:bg-slate-100 transition">
                            <i data-lucide="more-vertical" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>

                <!-- 3. Collection Shift -->
                <div class="flex items-center justify-between py-2 border-b border-slate-100">
                    <div>
                        <p class="text-xs font-semibold text-slate-700">Collection Shift</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs font-medium text-slate-900" x-text="collectionShift"></span>
                        <button type="button" @click="openModal('collectionShift')" class="text-slate-400 hover:text-slate-700 p-1 rounded hover:bg-slate-100 transition">
                            <i data-lucide="more-vertical" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>

                <!-- 4. Show Previous Collection -->
                <div class="flex items-center justify-between py-2 border-b border-slate-100">
                    <div>
                        <p class="text-xs font-semibold text-slate-700">Show Previous Collection</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs font-medium text-slate-900" x-text="showPreviousCollection"></span>
                        <button type="button" @click="openModal('showPreviousCollection')" class="text-slate-400 hover:text-slate-700 p-1 rounded hover:bg-slate-100 transition">
                            <i data-lucide="more-vertical" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>

                <!-- 5. Collection Input -->
                <div class="flex items-center justify-between py-2 border-b border-slate-100">
                    <div>
                        <p class="text-xs font-semibold text-slate-700">Collection Input</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs font-medium text-slate-900" x-text="collectionInput"></span>
                        <button type="button" @click="openModal('collectionInput')" class="text-slate-400 hover:text-slate-700 p-1 rounded hover:bg-slate-100 transition">
                            <i data-lucide="more-vertical" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>

                <!-- 6. Offline Collection -->
                <div class="flex items-center justify-between py-2 border-b border-slate-100">
                    <div>
                        <p class="text-xs font-semibold text-slate-700">Offline Collection</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs font-medium text-slate-900" x-text="offlineCollection"></span>
                        <button type="button" @click="openModal('offlineCollection')" class="text-slate-400 hover:text-slate-700 p-1 rounded hover:bg-slate-100 transition">
                            <i data-lucide="more-vertical" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>

                <!-- 6b. Collection Amount Round Off -->
                <div class="flex items-center justify-between py-2 border-b border-slate-100">
                    <div>
                        <p class="text-xs font-semibold text-slate-700">Collection Amount Round Off</p>
                        <p class="text-[10px] text-slate-400">Paise rounding for milk collection amount</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs font-medium text-slate-900" x-text="collectionAmountRounding"></span>
                        <button type="button" @click="selectedCollectionAmountRounding = collectionAmountRounding; openModal('collectionRoundingModal')" class="text-slate-400 hover:text-slate-700 p-1 rounded hover:bg-slate-100 transition">
                            <i data-lucide="more-vertical" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>

                <!-- 7. Morning Shift Time -->
                <div class="flex items-center justify-between py-2 border-b border-slate-100">
                    <div>
                        <p class="text-xs font-semibold text-slate-700">Morning Shift Time</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs font-medium text-slate-900" x-text="morningShiftTime || 'Not Available'"></span>
                        <button type="button" @click="openModal('morningShiftTime')" class="text-slate-400 hover:text-slate-700 p-1 rounded hover:bg-slate-100 transition">
                            <i data-lucide="more-vertical" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>

                <!-- 8. Evening Shift Time -->
                <div class="flex items-center justify-between py-2 border-b border-slate-100">
                    <div>
                        <p class="text-xs font-semibold text-slate-700">Evening Shift Time</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs font-medium text-slate-900" x-text="eveningShiftTime || 'Not Available'"></span>
                        <button type="button" @click="openModal('eveningShiftTime')" class="text-slate-400 hover:text-slate-700 p-1 rounded hover:bg-slate-100 transition">
                            <i data-lucide="more-vertical" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>

                <!-- 9. Collection Print Setting -->
                <div class="flex items-center justify-between py-2 border-b border-slate-100">
                    <div>
                        <p class="text-xs font-semibold text-slate-700">Collection Print Setting</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs font-medium text-slate-900" x-text="printFormat"></span>
                        <button type="button" @click="openModal('printSetting')" class="text-slate-400 hover:text-slate-700 p-1 rounded hover:bg-slate-100 transition">
                            <i data-lucide="more-vertical" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>

                <!-- 10. Previous Shift Bonus / Penalty -->
                <div class="flex items-center justify-between py-2 border-b border-slate-100">
                    <div>
                        <p class="text-xs font-semibold text-slate-700">Previous Shift Bonus / Penalty</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs font-medium text-slate-500" x-text="bonusPenaltyStatus"></span>
                        <button type="button" @click="openModal('bonusPenalty')" class="text-slate-400 hover:text-slate-700 p-1 rounded hover:bg-slate-100 transition">
                            <i data-lucide="more-vertical" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>

                <!-- 11. Route Wise Collection -->
                <div class="flex items-center justify-between py-2 border-b border-slate-100">
                    <div>
                        <p class="text-xs font-semibold text-slate-700">Route Wise Collection</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs font-medium text-slate-900" x-text="routeWiseCollection"></span>
                        <button type="button" @click="openModal('routeWiseCollection')" class="text-slate-400 hover:text-slate-700 p-1 rounded hover:bg-slate-100 transition">
                            <i data-lucide="more-vertical" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>

                <!-- 12. Farmer Search Mode in Collection -->
                <div class="flex items-center justify-between py-2 border-b border-slate-100">
                    <div>
                        <p class="text-xs font-semibold text-slate-700">Farmer Search Mode</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs font-medium text-slate-900" x-text="farmerSearchMode"></span>
                        <button type="button" @click="openModal('farmerSearchMode')" class="text-slate-400 hover:text-slate-700 p-1 rounded hover:bg-slate-100 transition">
                            <i data-lucide="more-vertical" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>

            </div>

        </div>

        <!-- Tab 2: SMS Settings Panel (Parity with Mobile Dairy) -->
        <div x-show="activeTab === 'sms'" class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-x-12 gap-y-4">
                
                <!-- 1. SMS Type -->
                <div class="flex items-center justify-between py-2 border-b border-slate-100">
                    <div>
                        <p class="text-xs font-semibold text-slate-700">SMS Type</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs font-medium text-slate-900" x-text="smsType"></span>
                        <button type="button" @click="openModal('smsType')" class="text-slate-400 hover:text-slate-700 p-1 rounded hover:bg-slate-100 transition">
                            <i data-lucide="more-vertical" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>

                <!-- 2. Send SMS For -->
                <div class="flex items-center justify-between py-2 border-b border-slate-100">
                    <div>
                        <p class="text-xs font-semibold text-slate-700">Send SMS For</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs font-medium text-slate-900 truncate max-w-xs" x-text="sendSmsFor"></span>
                        <button type="button" @click="openModal('sendSmsFor')" class="text-slate-400 hover:text-slate-700 p-1 rounded hover:bg-slate-100 transition">
                            <i data-lucide="more-vertical" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>

                <!-- 3. Farmer App Link in SMS -->
                <div class="flex items-center justify-between py-2 border-b border-slate-100">
                    <div>
                        <p class="text-xs font-semibold text-slate-700">Farmer App Link in SMS</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs font-medium text-slate-900" x-text="farmerAppLinkInSms"></span>
                        <button type="button" @click="openModal('farmerAppLinkInSms')" class="text-slate-400 hover:text-slate-700 p-1 rounded hover:bg-slate-100 transition">
                            <i data-lucide="more-vertical" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>

                <!-- 4. Total in Collection SMS -->
                <div class="flex items-center justify-between py-2 border-b border-slate-100">
                    <div>
                        <p class="text-xs font-semibold text-slate-700">Total in Collection SMS</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs font-medium text-slate-900" x-text="totalInCollectionSms"></span>
                        <button type="button" @click="openModal('totalInCollectionSms')" class="text-slate-400 hover:text-slate-700 p-1 rounded hover:bg-slate-100 transition">
                            <i data-lucide="more-vertical" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>

                <!-- 5. Center Name in SMS -->
                <div class="flex items-center justify-between py-2 border-b border-slate-100">
                    <div>
                        <p class="text-xs font-semibold text-slate-700">Center Name in SMS</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs font-medium text-slate-900" x-text="centerNameInSms"></span>
                        <button type="button" @click="openModal('centerNameInSms')" class="text-slate-400 hover:text-slate-700 p-1 rounded hover:bg-slate-100 transition">
                            <i data-lucide="more-vertical" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>

            </div>
        </div>

        <!-- Tab 3: Invoice Settings Panel (Parity with Mobile Dairy) -->
        <div x-show="activeTab === 'invoice'" class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-x-12 gap-y-4">
                
                <!-- 1. Payment Period -->
                <div class="flex items-center justify-between py-2 border-b border-slate-100">
                    <div>
                        <p class="text-xs font-semibold text-slate-700">Payment Period</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs font-medium text-slate-900" x-text="paymentPeriod"></span>
                        <button type="button" @click="openModal('paymentPeriod')" class="text-slate-400 hover:text-slate-700 p-1 rounded hover:bg-slate-100 transition">
                            <i data-lucide="more-vertical" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>

                <!-- 2. Payment Register Print Setting -->
                <div class="flex items-center justify-between py-2 border-b border-slate-100">
                    <div>
                        <p class="text-xs font-semibold text-slate-700">Payment Register Print Setting</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs font-medium text-slate-900" x-text="paymentRegisterFormat"></span>
                        <button type="button" @click="openModal('paymentRegisterPrintSetting')" class="text-slate-400 hover:text-slate-700 p-1 rounded hover:bg-slate-100 transition">
                            <i data-lucide="more-vertical" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>

                <!-- 3. Invoice Print Setting -->
                <div class="flex items-center justify-between py-2 border-b border-slate-100">
                    <div>
                        <p class="text-xs font-semibold text-slate-700">Invoice Print Setting</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs font-medium text-slate-900" x-text="invoicePrintFormat"></span>
                        <button type="button" @click="openModal('invoicePrintSetting')" class="text-slate-400 hover:text-slate-700 p-1 rounded hover:bg-slate-100 transition">
                            <i data-lucide="more-vertical" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>

                <!-- 4. Bill / Invoice Format (Format-1 Separate vs Format-2 Combined) -->
                <div class="flex items-center justify-between py-2 border-b border-slate-100">
                    <div>
                        <p class="text-xs font-semibold text-slate-700">Bill / Invoice Format</p>
                        <p class="text-[10px] text-slate-400">Morning &amp; Evening separate or combined table</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs font-medium text-slate-900" x-text="invoiceBillFormat"></span>
                        <button type="button" @click="selectedInvoiceBillFormat = invoiceBillFormat; previewInvoiceBillFormat = invoiceBillFormat; openModal('invoiceBillFormatModal')" class="text-slate-400 hover:text-slate-700 p-1 rounded hover:bg-slate-100 transition">
                            <i data-lucide="more-vertical" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>

            </div>
        </div>

        <!-- Tab 4: Rate Chart Settings Panel (Parity with Mobile Dairy) -->
        <div x-show="activeTab === 'rate_chart'" class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-x-12 gap-y-4">
                
                <!-- 1. Rate Chart -->
                <div class="flex items-center justify-between py-2 border-b border-slate-100">
                    <div>
                        <p class="text-xs font-semibold text-slate-700">Rate Chart</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs font-medium text-slate-900" x-text="rateChartStatus"></span>
                        <button type="button" @click="openModal('rateChartModal')" class="text-slate-400 hover:text-slate-700 p-1 rounded hover:bg-slate-100 transition">
                            <i data-lucide="more-vertical" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>

                <!-- 2. Shift Wise Rate -->
                <div class="flex items-center justify-between py-2 border-b border-slate-100">
                    <div>
                        <p class="text-xs font-semibold text-slate-700">Shift Wise Rate</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs font-medium text-slate-900" x-text="'Morning ' + shiftWiseMorning + ' | Evening ' + shiftWiseEvening"></span>
                        <button type="button" @click="openModal('shiftWiseRateModal')" class="text-slate-400 hover:text-slate-700 p-1 rounded hover:bg-slate-100 transition">
                            <i data-lucide="more-vertical" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>

                <!-- 3. Farmer Wise Rate -->
                <div class="flex items-center justify-between py-2 border-b border-slate-100">
                    <div>
                        <p class="text-xs font-semibold text-slate-700">Farmer Wise Rate</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs font-medium text-slate-900" x-text="farmerWiseRate"></span>
                        <button type="button" @click="openModal('farmerWiseRateModal')" class="text-slate-400 hover:text-slate-700 p-1 rounded hover:bg-slate-100 transition">
                            <i data-lucide="more-vertical" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>

            </div>
        </div>

        <!-- Tab 5: Farmer App Settings Panel (Parity with Mobile Dairy) -->
        <div x-show="activeTab === 'farmer_app'" class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-x-12 gap-y-4">
                
                <!-- 1. Show Advance/Loan Interest Rate in Farmer App -->
                <div class="flex items-center justify-between py-2 border-b border-slate-100">
                    <div>
                        <p class="text-xs font-semibold text-slate-700">Show Advance/Loan Interest Rate In Farmer App</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs font-medium text-slate-900" x-text="showAdvanceInterestRate"></span>
                        <button type="button" @click="openModal('showAdvanceInterestRateModal')" class="text-slate-400 hover:text-slate-700 p-1 rounded hover:bg-slate-100 transition">
                            <i data-lucide="more-vertical" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>

                <!-- 2. Show Rate Chart -->
                <div class="flex items-center justify-between py-2 border-b border-slate-100">
                    <div>
                        <p class="text-xs font-semibold text-slate-700">Show Rate Chart</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs font-medium text-slate-900" x-text="showRateChart"></span>
                        <button type="button" @click="openModal('showRateChartModal')" class="text-slate-400 hover:text-slate-700 p-1 rounded hover:bg-slate-100 transition">
                            <i data-lucide="more-vertical" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>

                <!-- 3. Show Collection After Invoice Save -->
                <div class="flex items-center justify-between py-2 border-b border-slate-100">
                    <div>
                        <p class="text-xs font-semibold text-slate-700">Show Collection After Invoice Save</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs font-medium text-slate-900" x-text="showCollectionAfterInvoiceSave"></span>
                        <button type="button" @click="openModal('showCollectionAfterInvoiceSaveModal')" class="text-slate-400 hover:text-slate-700 p-1 rounded hover:bg-slate-100 transition">
                            <i data-lucide="more-vertical" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>

                <!-- 4. Show Collection After Shift Finish -->
                <div class="flex items-center justify-between py-2 border-b border-slate-100">
                    <div>
                        <p class="text-xs font-semibold text-slate-700">Show Collection After Shift Finish</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs font-medium text-slate-900" x-text="showCollectionAfterShiftFinish"></span>
                        <button type="button" @click="openModal('showCollectionAfterShiftFinishModal')" class="text-slate-400 hover:text-slate-700 p-1 rounded hover:bg-slate-100 transition">
                            <i data-lucide="more-vertical" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>

                <!-- 5. Hide Collection Rate -->
                <div class="flex items-center justify-between py-2 border-b border-slate-100">
                    <div>
                        <p class="text-xs font-semibold text-slate-700">Hide Collection Rate</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs font-medium text-slate-900" x-text="hideCollectionRate"></span>
                        <button type="button" @click="openModal('hideCollectionRateModal')" class="text-slate-400 hover:text-slate-700 p-1 rounded hover:bg-slate-100 transition">
                            <i data-lucide="more-vertical" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>

            </div>
        </div>

        <!-- Tab 6: Milk Sale Settings Panel (Parity with Mobile Dairy) -->
        <div x-show="activeTab === 'milk_sale'" class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-x-12 gap-y-4">
                
                <!-- 1. Billing Period -->
                <div class="flex items-center justify-between py-2 border-b border-slate-100">
                    <div>
                        <p class="text-xs font-semibold text-slate-700">Billing Period</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs font-medium text-slate-900" x-text="milkSaleBillingPeriod"></span>
                        <button type="button" @click="openModal('milkSaleBillingPeriodModal')" class="text-slate-400 hover:text-slate-700 p-1 rounded hover:bg-slate-100 transition">
                            <i data-lucide="more-vertical" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>

                <!-- 2. Milk Sale Bill Print Setting -->
                <div class="flex items-center justify-between py-2 border-b border-slate-100">
                    <div>
                        <p class="text-xs font-semibold text-slate-700">Milk Sale Bill Print Setting</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs font-medium text-slate-900" x-text="milkSalePrintFormat"></span>
                        <button type="button" @click="openModal('milkSalePrintModal')" class="text-slate-400 hover:text-slate-700 p-1 rounded hover:bg-slate-100 transition">
                            <i data-lucide="more-vertical" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>

            </div>
        </div>

        <!-- Tab 7: Other Settings Panel (Parity with Mobile Dairy) -->
        <div x-show="activeTab === 'other'" class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-x-12 gap-y-4">
                
                <!-- 1. Bank Details -->
                <div class="flex items-center justify-between py-2 border-b border-slate-100">
                    <div>
                        <p class="text-xs font-semibold text-slate-700">Bank Details</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs font-medium text-slate-900" x-text="otherBankDetails"></span>
                        <button type="button" @click="openModal('otherBankDetailsModal')" class="text-slate-400 hover:text-slate-700 p-1 rounded hover:bg-slate-100 transition">
                            <i data-lucide="more-vertical" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>

                <!-- 2. Weighing Scale Format -->
                <div class="flex items-center justify-between py-2 border-b border-slate-100">
                    <div>
                        <p class="text-xs font-semibold text-slate-700">Weighing Scale Format</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs font-medium text-slate-900" x-text="weighingScaleFormat"></span>
                        <button type="button" @click="openModal('weighingScaleModal')" class="text-slate-400 hover:text-slate-700 p-1 rounded hover:bg-slate-100 transition">
                            <i data-lucide="more-vertical" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>

                <!-- 3. CLR/Lacto Format -->
                <div class="flex items-center justify-between py-2 border-b border-slate-100">
                    <div>
                        <p class="text-xs font-semibold text-slate-700">CLR/Lacto Format</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs font-medium text-slate-900" x-text="clrLactoFormat"></span>
                        <button type="button" @click="openModal('clrLactoModal')" class="text-slate-400 hover:text-slate-700 p-1 rounded hover:bg-slate-100 transition">
                            <i data-lucide="more-vertical" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>

                <!-- 4. Contact Details -->
                <div class="flex items-center justify-between py-2 border-b border-slate-100">
                    <div>
                        <p class="text-xs font-semibold text-slate-700">Contact Details</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs font-medium text-slate-900 truncate max-w-[180px]" x-text="contactDetailsSummary"></span>
                        <button type="button" @click="openModal('contactDetailsModal')" class="text-slate-400 hover:text-slate-700 p-1 rounded hover:bg-slate-100 transition">
                            <i data-lucide="more-vertical" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>

                <!-- 5. FAT Format -->
                <div class="flex items-center justify-between py-2 border-b border-slate-100">
                    <div>
                        <p class="text-xs font-semibold text-slate-700">FAT Format</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs font-medium text-slate-900" x-text="fatFormat"></span>
                        <button type="button" @click="openModal('fatFormatModal')" class="text-slate-400 hover:text-slate-700 p-1 rounded hover:bg-slate-100 transition">
                            <i data-lucide="more-vertical" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>

                <!-- 6. SNF Format -->
                <div class="flex items-center justify-between py-2 border-b border-slate-100">
                    <div>
                        <p class="text-xs font-semibold text-slate-700">SNF Format</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs font-medium text-slate-900" x-text="snfFormat"></span>
                        <button type="button" @click="openModal('snfFormatModal')" class="text-slate-400 hover:text-slate-700 p-1 rounded hover:bg-slate-100 transition">
                            <i data-lucide="more-vertical" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>

                <!-- 7. Computer Login -->
                <div class="flex items-center justify-between py-2 border-b border-slate-100">
                    <div>
                        <p class="text-xs font-semibold text-slate-700">Computer Login</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs font-medium text-slate-900" x-text="computerLogin"></span>
                        <button type="button" @click="openModal('computerLoginModal')" class="text-slate-400 hover:text-slate-700 p-1 rounded hover:bg-slate-100 transition">
                            <i data-lucide="more-vertical" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>

                <!-- 8. Center Logo -->
                <div class="flex items-center justify-between py-2 border-b border-slate-100">
                    <div>
                        <p class="text-xs font-semibold text-slate-700">Center Logo</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs font-medium text-slate-900" x-text="centerLogoStatus"></span>
                        <button type="button" @click="openModal('centerLogoModal')" class="text-slate-400 hover:text-slate-700 p-1 rounded hover:bg-slate-100 transition">
                            <i data-lucide="more-vertical" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>

                <!-- 9. Annual Bonus Print Setting -->
                <div class="flex items-center justify-between py-2 border-b border-slate-100">
                    <div>
                        <p class="text-xs font-semibold text-slate-700">Annual Bonus Print Setting</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs font-medium text-slate-900" x-text="annualBonusPrintStatus"></span>
                        <button type="button" @click="openModal('annualBonusPrintModal')" class="text-slate-400 hover:text-slate-700 p-1 rounded hover:bg-slate-100 transition">
                            <i data-lucide="more-vertical" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>

            </div>
        </div>

    </div>

    <!-- ==================== TAB 4: USERS & SUBSCRIPTION ==================== -->
    <div x-show="mainTab === 'users'" x-cloak class="grid grid-cols-1 lg:grid-cols-3 gap-4 items-start">
        <div class="lg:col-span-2 bg-white rounded-xl shadow-xs border border-slate-200 overflow-hidden">
        
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-800">Center Users</h3>
            <button type="button" @click="showAddUserModal = true" class="text-xs font-bold text-blue-600 hover:text-blue-700 flex items-center gap-1">
                <span>+ Add User</span>
            </button>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50/70 text-slate-500 font-semibold">
                        <th class="py-2.5 px-5">Name</th>
                        <th class="py-2.5 px-5">Mobile</th>
                        <th class="py-2.5 px-5">Role</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-800 font-medium">
                    @forelse($centerUsers as $cUser)
                    <tr class="hover:bg-slate-50/50 transition">
                        <td class="py-3 px-5 uppercase">{{ $cUser->name }}</td>
                        <td class="py-3 px-5 font-mono text-slate-600">{{ $cUser->phone ?? 'N/A' }}</td>
                        <td class="py-3 px-5">
                            @if(in_array($cUser->role, ['dairy_admin', 'super_admin']))
                                <span class="text-rose-500 font-bold">Owner</span>
                            @elseif($cUser->role === 'collection_operator')
                                <span class="text-blue-600 font-bold">Operator</span>
                            @else
                                <span class="text-slate-600 capitalize">{{ str_replace('_', ' ', $cUser->role) }}</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="3" class="py-4 text-center text-slate-400">No center users configured yet.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        </div>

        <!-- Subscription Card (Moved cleanly into Users & Subscription tab) -->
        <div class="bg-white rounded-xl border border-slate-200 overflow-hidden shadow-xs">
            <div class="px-4 py-3 bg-[#f8faff] border-b border-slate-200 flex items-center justify-between">
                <span class="text-xs font-bold text-[#002e79]">Subscription</span>
                <div class="flex items-center gap-3">
                    <button type="button" @click="openPayNowModal()" class="text-blue-600 hover:text-blue-800 text-xs font-semibold flex items-center gap-0.5 transition cursor-pointer">
                        <span>₹</span> Pay Now
                    </button>
                    <button type="button" @click="openHistoryModal()" class="text-blue-600 hover:text-blue-800 text-xs font-semibold flex items-center gap-1 transition cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        History
                    </button>
                </div>
            </div>
            <div class="divide-y divide-slate-100 text-xs">
                <div class="px-4 py-2.5 flex items-start justify-between">
                    <span class="w-1/2 font-semibold text-slate-700">Subscription</span>
                    <span class="w-1/2 text-slate-800" x-text="subscriptionInfo.plan"></span>
                </div>
                <div class="px-4 py-2.5 flex items-start justify-between">
                    <span class="w-1/2 font-semibold text-slate-700">Period</span>
                    <span class="w-1/2 text-slate-800" x-text="subscriptionInfo.period"></span>
                </div>
                <div class="px-4 py-2.5 flex items-start justify-between">
                    <span class="w-1/2 font-semibold text-slate-700">Status</span>
                    <span class="w-1/2">
                        <span class="px-2 py-0.5 rounded text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200" x-text="subscriptionInfo.status"></span>
                    </span>
                </div>
            </div>
        </div>
    </div>


    <!-- ==================== MODALS ==================== -->

    <!-- Modal 1: Collection Type -->
    <div x-show="modal === 'collectionType'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4">
        <div @click.away="modal = null" class="bg-white rounded-lg shadow-xl border border-slate-200 max-w-sm w-full overflow-hidden">
            <div class="px-5 py-3.5 bg-[#002e79] text-white flex items-center justify-between font-bold text-sm">
                <h4>Collection Type</h4>
                <button type="button" @click="modal = null" class="text-white hover:text-slate-200 text-lg leading-none">&times;</button>
            </div>
            <div class="p-5 space-y-2.5 text-xs">
                <template x-for="item in collectionTypeOptions" :key="item">
                    <label class="flex items-center gap-2 cursor-pointer text-slate-700 hover:text-slate-900">
                        <input type="radio" name="collection_type_radio" :value="item" x-model="selectedCollectionType" class="text-[#002e79] focus:ring-[#002e79]">
                        <span x-text="item"></span>
                    </label>
                </template>
            </div>
            <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex justify-end gap-2 text-xs font-bold">
                <button type="button" @click="modal = null" class="px-4 py-1.5 rounded bg-slate-200 hover:bg-slate-300 text-slate-700">Cancel</button>
                <button type="button" @click="saveSetting('collection_type', selectedCollectionType, 'collectionType')" class="px-5 py-1.5 rounded bg-[#002e79] hover:bg-[#00225c] text-white">Save</button>
            </div>
        </div>
    </div>

    <!-- Modal 2: Milk Type -->
    <div x-show="modal === 'milkType'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4">
        <div @click.away="modal = null" class="bg-white rounded-lg shadow-xl border border-slate-200 max-w-sm w-full overflow-hidden">
            <div class="px-5 py-3.5 bg-[#002e79] text-white flex items-center justify-between font-bold text-sm">
                <h4>Milk Type</h4>
                <button type="button" @click="modal = null" class="text-white hover:text-slate-200 text-lg leading-none">&times;</button>
            </div>
            <div class="p-5 space-y-3 text-xs">
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="checkbox" value="Cow" x-model="selectedMilkTypes" class="text-[#002e79] rounded">
                    <span>Cow</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="checkbox" value="Buffalo" x-model="selectedMilkTypes" class="text-[#002e79] rounded">
                    <span>Buffalo</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="checkbox" value="Mix" x-model="selectedMilkTypes" class="text-[#002e79] rounded">
                    <span>Mix</span>
                </label>
            </div>
            <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex justify-end gap-2 text-xs font-bold">
                <button type="button" @click="modal = null" class="px-4 py-1.5 rounded bg-slate-200 hover:bg-slate-300 text-slate-700">Cancel</button>
                <button type="button" @click="saveSetting('milk_type', selectedMilkTypes.join(', '), 'milkType')" class="px-5 py-1.5 rounded bg-[#002e79] hover:bg-[#00225c] text-white">Save</button>
            </div>
        </div>
    </div>

    <!-- Modal 3: Collection Shift -->
    <div x-show="modal === 'collectionShift'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4">
        <div @click.away="modal = null" class="bg-white rounded-lg shadow-xl border border-slate-200 max-w-sm w-full overflow-hidden">
            <div class="px-5 py-3.5 bg-[#002e79] text-white flex items-center justify-between font-bold text-sm">
                <h4>Collection Shift</h4>
                <button type="button" @click="modal = null" class="text-white hover:text-slate-200 text-lg leading-none">&times;</button>
            </div>
            <div class="p-5 space-y-3 text-xs">
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="shift_radio" value="Morning" x-model="selectedCollectionShift" class="text-[#002e79]">
                    <span>Morning</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="shift_radio" value="Evening" x-model="selectedCollectionShift" class="text-[#002e79]">
                    <span>Evening</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="shift_radio" value="Morning + Evening" x-model="selectedCollectionShift" class="text-[#002e79]">
                    <span>Morning + Evening</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="shift_radio" value="Auto (Morning + Evening)" x-model="selectedCollectionShift" class="text-[#002e79]">
                    <span>Auto (Morning + Evening)</span>
                </label>
            </div>
            <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex justify-end gap-2 text-xs font-bold">
                <button type="button" @click="modal = null" class="px-4 py-1.5 rounded bg-slate-200 hover:bg-slate-300 text-slate-700">Cancel</button>
                <button type="button" @click="saveSetting('collection_shift', selectedCollectionShift, 'collectionShift')" class="px-5 py-1.5 rounded bg-[#002e79] hover:bg-[#00225c] text-white">Save</button>
            </div>
        </div>
    </div>

    <!-- Modal 4: Show Previous Collection -->
    <div x-show="modal === 'showPreviousCollection'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4">
        <div @click.away="modal = null" class="bg-white rounded-lg shadow-xl border border-slate-200 max-w-sm w-full overflow-hidden">
            <div class="px-5 py-3.5 bg-[#002e79] text-white flex items-center justify-between font-bold text-sm">
                <h4>Show Previous Collection</h4>
                <button type="button" @click="modal = null" class="text-white hover:text-slate-200 text-lg leading-none">&times;</button>
            </div>
            <div class="p-5 space-y-3 text-xs">
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="prev_col" value="Yesterday's both shift" x-model="selectedPreviousCollection" class="text-[#002e79]">
                    <span>Yesterday's both shift</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="prev_col" value="Previous Shift" x-model="selectedPreviousCollection" class="text-[#002e79]">
                    <span>Previous Shift</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="prev_col" value="None" x-model="selectedPreviousCollection" class="text-[#002e79]">
                    <span>None</span>
                </label>
            </div>
            <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex justify-end gap-2 text-xs font-bold">
                <button type="button" @click="modal = null" class="px-4 py-1.5 rounded bg-slate-200 hover:bg-slate-300 text-slate-700">Cancel</button>
                <button type="button" @click="saveSetting('show_previous_collection', selectedPreviousCollection, 'showPreviousCollection')" class="px-5 py-1.5 rounded bg-[#002e79] hover:bg-[#00225c] text-white">Save</button>
            </div>
        </div>
    </div>

    <!-- Modal 5: Collection Input -->
    <div x-show="modal === 'collectionInput'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4">
        <div @click.away="modal = null" class="bg-white rounded-lg shadow-xl border border-slate-200 max-w-sm w-full overflow-hidden">
            <div class="px-5 py-3.5 bg-[#002e79] text-white flex items-center justify-between font-bold text-sm">
                <h4>Collection Input</h4>
                <button type="button" @click="modal = null" class="text-white hover:text-slate-200 text-lg leading-none">&times;</button>
            </div>
            <div class="p-5 space-y-3 text-xs">
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="input_mode" value="Manual" x-model="selectedCollectionInput" class="text-[#002e79]">
                    <span>Manual</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="input_mode" value="Automatic" x-model="selectedCollectionInput" class="text-[#002e79]">
                    <span>Automatic</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="input_mode" value="Manual + Automatic" x-model="selectedCollectionInput" class="text-[#002e79]">
                    <span>Manual + Automatic</span>
                </label>
            </div>
            <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex justify-end gap-2 text-xs font-bold">
                <button type="button" @click="modal = null" class="px-4 py-1.5 rounded bg-slate-200 hover:bg-slate-300 text-slate-700">Cancel</button>
                <button type="button" @click="saveSetting('collection_input', selectedCollectionInput, 'collectionInput')" class="px-5 py-1.5 rounded bg-[#002e79] hover:bg-[#00225c] text-white">Save</button>
            </div>
        </div>
    </div>

    <!-- Modal 6: Offline Collection -->
    <div x-show="modal === 'offlineCollection'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4">
        <div @click.away="modal = null" class="bg-white rounded-lg shadow-xl border border-slate-200 max-w-sm w-full overflow-hidden">
            <div class="px-5 py-3.5 bg-[#002e79] text-white flex items-center justify-between font-bold text-sm">
                <h4>Offline Collection</h4>
                <button type="button" @click="modal = null" class="text-white hover:text-slate-200 text-lg leading-none">&times;</button>
            </div>
            <div class="p-5 space-y-3 text-xs">
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="offline_col" value="On" x-model="selectedOfflineCollection" class="text-[#002e79]">
                    <span>On</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="offline_col" value="Off" x-model="selectedOfflineCollection" class="text-[#002e79]">
                    <span>Off</span>
                </label>
            </div>
            <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex justify-end gap-2 text-xs font-bold">
                <button type="button" @click="modal = null" class="px-4 py-1.5 rounded bg-slate-200 hover:bg-slate-300 text-slate-700">Cancel</button>
                <button type="button" @click="saveSetting('offline_collection', selectedOfflineCollection, 'offlineCollection')" class="px-5 py-1.5 rounded bg-[#002e79] hover:bg-[#00225c] text-white">Save</button>
            </div>
        </div>
    </div>

    <!-- Modal 6B: Route Wise Collection -->
    <div x-show="modal === 'routeWiseCollection'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4">
        <div @click.away="modal = null" class="bg-white rounded-lg shadow-xl border border-slate-200 max-w-sm w-full overflow-hidden">
            <div class="px-5 py-3.5 bg-[#002e79] text-white flex items-center justify-between font-bold text-sm">
                <h4>Route Wise Collection</h4>
                <button type="button" @click="modal = null" class="text-white hover:text-slate-200 text-lg leading-none">&times;</button>
            </div>
            <div class="p-5 space-y-3 text-xs">
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="route_wise_col_radio" value="On" x-model="selectedRouteWiseCollection" class="text-[#002e79]">
                    <span>On</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="route_wise_col_radio" value="Off" x-model="selectedRouteWiseCollection" class="text-[#002e79]">
                    <span>Off</span>
                </label>
                <p class="text-[11px] text-rose-500 font-semibold pt-1">
                    Set 'On' to display Route selector and route details on the Milk Collection screen. Set 'Off' to hide route details.
                </p>
            </div>
            <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex justify-end gap-2 text-xs font-bold">
                <button type="button" @click="modal = null" class="px-4 py-1.5 rounded bg-slate-200 hover:bg-slate-300 text-slate-700">Cancel</button>
                <button type="button" @click="saveSetting('route_wise_collection', selectedRouteWiseCollection, 'routeWiseCollection')" class="px-5 py-1.5 rounded bg-[#002e79] hover:bg-[#00225c] text-white">Save</button>
            </div>
        </div>
    </div>

    <!-- Modal 6C: Farmer Search Mode in Collection -->
    <div x-show="modal === 'farmerSearchMode'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4">
        <div @click.away="modal = null" class="bg-white rounded-lg shadow-xl border border-slate-200 max-w-sm w-full overflow-hidden">
            <div class="px-5 py-3.5 bg-[#002e79] text-white flex items-center justify-between font-bold text-sm">
                <h4>Farmer Search Mode</h4>
                <button type="button" @click="modal = null" class="text-white hover:text-slate-200 text-lg leading-none">&times;</button>
            </div>
            <div class="p-5 space-y-3 text-xs">
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="farmer_search_mode_radio" value="Both" x-model="selectedFarmerSearchMode" class="text-[#002e79]">
                    <span class="font-semibold">Both (Farmer Code & Name)</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="farmer_search_mode_radio" value="Farmer Code Only" x-model="selectedFarmerSearchMode" class="text-[#002e79]">
                    <span class="font-semibold">Farmer Code Only</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="farmer_search_mode_radio" value="Farmer Name Only" x-model="selectedFarmerSearchMode" class="text-[#002e79]">
                    <span class="font-semibold">Farmer Name Only</span>
                </label>
                <p class="text-[11px] text-slate-500 pt-1">
                    Select how farmers can be searched on the Milk Collection screen. When searching, suggestions dropdown will be displayed accordingly.
                </p>
            </div>
            <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex justify-end gap-2 text-xs font-bold">
                <button type="button" @click="modal = null" class="px-4 py-1.5 rounded bg-slate-200 hover:bg-slate-300 text-slate-700">Cancel</button>
                <button type="button" @click="saveSetting('farmer_search_mode', selectedFarmerSearchMode, 'farmerSearchMode')" class="px-5 py-1.5 rounded bg-[#002e79] hover:bg-[#00225c] text-white">Save</button>
            </div>
        </div>
    </div>

    <!-- Modal 7: Morning Shift Time (Matching Screenshot 2, Top Right) -->
    <div x-show="modal === 'morningShiftTime'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4">
        <div @click.away="modal = null" class="bg-white rounded-lg shadow-xl border border-slate-200 max-w-sm w-full overflow-hidden">
            <div class="px-5 py-3.5 bg-[#002e79] text-white flex items-center justify-between font-bold text-sm">
                <h4>Morning Shift Time</h4>
                <button type="button" @click="modal = null" class="text-white hover:text-slate-200 text-lg leading-none">&times;</button>
            </div>
            <div class="p-5 space-y-4 text-xs">
                <div>
                    <label class="block text-slate-600 font-semibold mb-1">Start Time</label>
                    <div class="flex items-center gap-2">
                        <input type="text" x-model="morningStartHour" class="w-16 px-2 py-1.5 border border-slate-200 rounded text-center font-bold" placeholder="01">
                        <span>:</span>
                        <input type="text" x-model="morningStartMin" class="w-16 px-2 py-1.5 border border-slate-200 rounded text-center font-bold" placeholder="00">
                        <select x-model="morningStartAmPm" class="px-2 py-1.5 border border-slate-200 rounded font-bold">
                            <option value="AM">AM</option>
                            <option value="PM">PM</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-slate-600 font-semibold mb-1">End Time</label>
                    <div class="flex items-center gap-2">
                        <input type="text" x-model="morningEndHour" class="w-16 px-2 py-1.5 border border-slate-200 rounded text-center font-bold" placeholder="01">
                        <span>:</span>
                        <input type="text" x-model="morningEndMin" class="w-16 px-2 py-1.5 border border-slate-200 rounded text-center font-bold" placeholder="00">
                        <select x-model="morningEndAmPm" class="px-2 py-1.5 border border-slate-200 rounded font-bold">
                            <option value="AM">AM</option>
                            <option value="PM">PM</option>
                        </select>
                    </div>
                </div>

                <p class="text-[11px] text-rose-500 font-semibold">Collections can only be added at the given shift timing</p>
            </div>
            <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex justify-end gap-2 text-xs font-bold">
                <button type="button" @click="modal = null" class="px-4 py-1.5 rounded bg-slate-200 hover:bg-slate-300 text-slate-700">Cancel</button>
                <button type="button" @click="saveShiftTime('morning')" class="px-5 py-1.5 rounded bg-[#002e79] hover:bg-[#00225c] text-white">Save</button>
            </div>
        </div>
    </div>

    <!-- Modal 8: Evening Shift Time -->
    <div x-show="modal === 'eveningShiftTime'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4">
        <div @click.away="modal = null" class="bg-white rounded-lg shadow-xl border border-slate-200 max-w-sm w-full overflow-hidden">
            <div class="px-5 py-3.5 bg-[#002e79] text-white flex items-center justify-between font-bold text-sm">
                <h4>Evening Shift Time</h4>
                <button type="button" @click="modal = null" class="text-white hover:text-slate-200 text-lg leading-none">&times;</button>
            </div>
            <div class="p-5 space-y-4 text-xs">
                <div>
                    <label class="block text-slate-600 font-semibold mb-1">Start Time</label>
                    <div class="flex items-center gap-2">
                        <input type="text" x-model="eveningStartHour" class="w-16 px-2 py-1.5 border border-slate-200 rounded text-center font-bold" placeholder="05">
                        <span>:</span>
                        <input type="text" x-model="eveningStartMin" class="w-16 px-2 py-1.5 border border-slate-200 rounded text-center font-bold" placeholder="00">
                        <select x-model="eveningStartAmPm" class="px-2 py-1.5 border border-slate-200 rounded font-bold">
                            <option value="PM">PM</option>
                            <option value="AM">AM</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-slate-600 font-semibold mb-1">End Time</label>
                    <div class="flex items-center gap-2">
                        <input type="text" x-model="eveningEndHour" class="w-16 px-2 py-1.5 border border-slate-200 rounded text-center font-bold" placeholder="09">
                        <span>:</span>
                        <input type="text" x-model="eveningEndMin" class="w-16 px-2 py-1.5 border border-slate-200 rounded text-center font-bold" placeholder="00">
                        <select x-model="eveningEndAmPm" class="px-2 py-1.5 border border-slate-200 rounded font-bold">
                            <option value="PM">PM</option>
                            <option value="AM">AM</option>
                        </select>
                    </div>
                </div>

                <p class="text-[11px] text-rose-500 font-semibold">Collections can only be added at the given shift timing</p>
            </div>
            <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex justify-end gap-2 text-xs font-bold">
                <button type="button" @click="modal = null" class="px-4 py-1.5 rounded bg-slate-200 hover:bg-slate-300 text-slate-700">Cancel</button>
                <button type="button" @click="saveShiftTime('evening')" class="px-5 py-1.5 rounded bg-[#002e79] hover:bg-[#00225c] text-white">Save</button>
            </div>
        </div>
    </div>

    <!-- Modal 9: Collection Print Setting (Matching Screenshot 2, Top Left) -->
    <div x-show="modal === 'printSetting'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4">
        <div @click.away="modal = null" class="bg-white rounded-lg shadow-xl border border-slate-200 max-w-lg w-full overflow-hidden">
            <div class="px-5 py-3.5 bg-[#002e79] text-white flex items-center justify-between font-bold text-sm">
                <h4>Collection Print Setting</h4>
                <button type="button" @click="modal = null" class="text-white hover:text-slate-200 text-lg leading-none">&times;</button>
            </div>
            <div class="p-6 space-y-4 text-xs">
                
                <!-- Print Language -->
                <div class="grid grid-cols-3 items-center gap-4">
                    <span class="text-slate-700 font-semibold">Print Language</span>
                    <div class="col-span-2">
                        <select x-model="printSettings.language" class="w-full px-3 py-1.5 border border-slate-200 rounded text-xs">
                            <option value="English">English</option>
                            <option value="Hindi">Hindi</option>
                            <option value="Gujarati">Gujarati</option>
                            <option value="Marathi">Marathi</option>
                        </select>
                    </div>
                </div>

                <!-- Receipt Printing Checkboxes -->
                <div class="grid grid-cols-3 gap-4 pt-2">
                    <span class="text-slate-700 font-semibold">Receipt Printing</span>
                    <div class="col-span-2 grid grid-cols-2 gap-y-2 gap-x-4">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" x-model="printSettings.fat" class="rounded text-[#002e79]">
                            <span>FAT</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" x-model="printSettings.amount" class="rounded text-[#002e79]">
                            <span>Amount</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" x-model="printSettings.snf" class="rounded text-[#002e79]">
                            <span>SNF</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" x-model="printSettings.total_liter" class="rounded text-[#002e79]">
                            <span>Total Liter</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" x-model="printSettings.clr" class="rounded text-[#002e79]">
                            <span>CLR</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" x-model="printSettings.total_amount" class="rounded text-[#002e79]">
                            <span>Total Amount</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" x-model="printSettings.liter" class="rounded text-[#002e79]">
                            <span>Liter</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" x-model="printSettings.center_logo" class="rounded text-[#002e79]">
                            <span>Center Logo</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" x-model="printSettings.rate" class="rounded text-[#002e79]">
                            <span>Rate</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" x-model="printSettings.number_in_language" class="rounded text-[#002e79]">
                            <span>Number in language</span>
                        </label>
                    </div>
                </div>

                <!-- Note Input -->
                <div class="grid grid-cols-3 items-center gap-4 pt-2">
                    <span class="text-slate-700 font-semibold">Note</span>
                    <div class="col-span-2">
                        <input type="text" x-model="printSettings.note" placeholder="Enter Note" class="w-full px-3 py-1.5 border border-slate-200 rounded text-xs">
                    </div>
                </div>

                <!-- Print Format Radio -->
                <div class="grid grid-cols-3 items-center gap-4 pt-2">
                    <span class="text-slate-700 font-semibold">Print Format</span>
                    <div class="col-span-2 flex items-center gap-4">
                        <label class="flex items-center gap-1.5 cursor-pointer">
                            <input type="radio" value="Format-1" x-model="printSettings.format" class="text-[#002e79]">
                            <span>Format-1</span>
                        </label>
                        <label class="flex items-center gap-1.5 cursor-pointer">
                            <input type="radio" value="Format-2" x-model="printSettings.format" class="text-[#002e79]">
                            <span>Format-2</span>
                        </label>
                        <label class="flex items-center gap-1.5 cursor-pointer">
                            <input type="radio" value="Format-3" x-model="printSettings.format" class="text-[#002e79]">
                            <span>Format-3</span>
                        </label>
                    </div>
                </div>

                <!-- Preview Link -->
                <div class="text-right pt-2">
                    <button type="button" @click="showReceiptPreview = true" class="text-blue-600 hover:underline font-semibold text-xs">
                        Click here to view Print Image
                    </button>
                </div>

            </div>
            <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex justify-end gap-2 text-xs font-bold">
                <button type="button" @click="modal = null" class="px-4 py-1.5 rounded bg-slate-200 hover:bg-slate-300 text-slate-700">Cancel</button>
                <button type="button" @click="savePrintSettings()" class="px-5 py-1.5 rounded bg-[#002e79] hover:bg-[#00225c] text-white">Save</button>
            </div>
        </div>
    </div>

    <!-- Modal 10: Receipt Image Preview (Matching Screenshot 2, Bottom Left) -->
    <div x-show="showReceiptPreview" x-cloak class="fixed inset-0 flex items-center justify-center bg-black/60 backdrop-blur-xs p-4" style="z-index: 99999;">
        <div @click.away="showReceiptPreview = false" class="bg-white rounded-lg shadow-2xl border border-slate-200 max-w-sm w-full overflow-hidden">
            <div class="px-5 py-3 bg-[#002e79] text-white flex items-center justify-between font-bold text-sm">
                <h4>Collection Print Preview</h4>
                <button type="button" @click="showReceiptPreview = false" class="text-white hover:text-slate-200 text-lg leading-none">&times;</button>
            </div>
            <div class="p-6 bg-slate-50 flex justify-center">
                
                <!-- Mock Thermal Slip (Parity with screenshot) -->
                <div class="bg-white border border-slate-300 p-5 rounded shadow-sm w-64 font-mono text-[11px] leading-tight text-slate-900">
                    <div class="text-center mb-3">
                        <span class="text-cyan-700 font-extrabold text-sm tracking-wider">mobiledairy</span>
                        <h4 class="font-extrabold text-xs mt-1">SAI KRUPA</h4>
                    </div>
                    <div class="mb-2">
                        <p class="font-bold">99-Customer Name</p>
                        <p class="text-[10px] text-slate-600">01/01/2021 03:56 PM</p>
                        <div class="flex justify-between font-bold mt-1 text-[10px]">
                            <span>Morning</span>
                            <span>COW</span>
                        </div>
                    </div>
                    <div class="border-t border-b border-dashed border-slate-300 py-1.5 my-1.5 space-y-0.5">
                        <div class="flex justify-between" x-show="printSettings.fat">
                            <span>FAT</span>
                            <span class="font-bold">3.5</span>
                        </div>
                        <div class="flex justify-between" x-show="printSettings.snf">
                            <span>SNF</span>
                            <span class="font-bold">8.5</span>
                        </div>
                        <div class="flex justify-between" x-show="printSettings.clr">
                            <span>CLR</span>
                            <span class="font-bold">28.5</span>
                        </div>
                        <div class="flex justify-between" x-show="printSettings.rate">
                            <span>Rate</span>
                            <span class="font-bold">44.00</span>
                        </div>
                        <div class="flex justify-between" x-show="printSettings.liter">
                            <span>Liter</span>
                            <span class="font-bold">3.00</span>
                        </div>
                        <div class="flex justify-between" x-show="printSettings.amount">
                            <span>Amount</span>
                            <span class="font-bold">332.00</span>
                        </div>
                    </div>
                    <div class="border-b border-dashed border-slate-300 pb-1.5 mb-1.5 space-y-0.5">
                        <div class="flex justify-between" x-show="printSettings.total_liter">
                            <span>Total Liter</span>
                            <span class="font-bold">99.00</span>
                        </div>
                        <div class="flex justify-between" x-show="printSettings.total_amount">
                            <span>Total Amount</span>
                            <span class="font-bold">999.00</span>
                        </div>
                    </div>
                    <div class="text-center pt-2">
                        <p class="text-[11px] font-semibold" x-text="printSettings.note || 'Thank You :)'"></p>
                    </div>
                </div>

            </div>
            <div class="px-5 py-2.5 bg-slate-100 border-t border-slate-200 flex justify-end">
                <button type="button" @click="showReceiptPreview = false" class="px-4 py-1.5 rounded bg-slate-300 hover:bg-slate-400 text-slate-800 text-xs font-bold">Close Preview</button>
            </div>
        </div>
    </div>

    <!-- Modal 11: Previous Shift Bonus / Penalty (Matching Screenshot 2, Bottom Right) -->
    <div x-show="modal === 'bonusPenalty'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4">
        <div @click.away="modal = null" class="bg-white rounded-lg shadow-xl border border-slate-200 max-w-md w-full overflow-hidden">
            <div class="px-5 py-3.5 bg-[#002e79] text-white flex items-center justify-between font-bold text-sm">
                <h4>Previous Shift Bonus / Penalty</h4>
                <button type="button" @click="modal = null" class="text-white hover:text-slate-200 text-lg leading-none">&times;</button>
            </div>
            <div class="p-5 space-y-3.5 text-xs">
                
                <div class="text-[11px] leading-relaxed text-rose-500 font-semibold pb-2 border-b border-slate-100">
                    <p>Bonus: when previous shift collection is completed.</p>
                    <p>Penalty: when previous shift collection is pending.</p>
                    <p>Not Applicable: No bonus or penalty for this shift.</p>
                </div>

                <!-- Cow Morning -->
                <div class="flex items-center justify-between gap-2">
                    <span class="w-28 font-semibold text-slate-700">Cow Morning :</span>
                    <select x-model="bonusPenaltyData.cow_morning_type" class="px-2 py-1 border border-slate-200 rounded text-xs">
                        <option value="Bonus">Bonus</option>
                        <option value="Penalty">Penalty</option>
                        <option value="Not Applicable">Not Applicable</option>
                    </select>
                    <div class="flex items-center gap-1">
                        <span>Rs.</span>
                        <input type="number" step="0.01" x-model="bonusPenaltyData.cow_morning_rate" class="w-16 px-2 py-1 border border-slate-200 rounded text-right font-bold" placeholder="0.00">
                        <span class="text-slate-500 text-[10px]">/Liter</span>
                    </div>
                </div>

                <!-- Buff Morning -->
                <div class="flex items-center justify-between gap-2">
                    <span class="w-28 font-semibold text-slate-700">Buff Morning :</span>
                    <select x-model="bonusPenaltyData.buff_morning_type" class="px-2 py-1 border border-slate-200 rounded text-xs">
                        <option value="Bonus">Bonus</option>
                        <option value="Penalty">Penalty</option>
                        <option value="Not Applicable">Not Applicable</option>
                    </select>
                    <div class="flex items-center gap-1">
                        <span>Rs.</span>
                        <input type="number" step="0.01" x-model="bonusPenaltyData.buff_morning_rate" class="w-16 px-2 py-1 border border-slate-200 rounded text-right font-bold" placeholder="0.00">
                        <span class="text-slate-500 text-[10px]">/Liter</span>
                    </div>
                </div>

                <!-- Cow Evening -->
                <div class="flex items-center justify-between gap-2">
                    <span class="w-28 font-semibold text-slate-700">Cow Evening :</span>
                    <select x-model="bonusPenaltyData.cow_evening_type" class="px-2 py-1 border border-slate-200 rounded text-xs">
                        <option value="Bonus">Bonus</option>
                        <option value="Penalty">Penalty</option>
                        <option value="Not Applicable">Not Applicable</option>
                    </select>
                    <div class="flex items-center gap-1">
                        <span>Rs.</span>
                        <input type="number" step="0.01" x-model="bonusPenaltyData.cow_evening_rate" class="w-16 px-2 py-1 border border-slate-200 rounded text-right font-bold" placeholder="0.00">
                        <span class="text-slate-500 text-[10px]">/Liter</span>
                    </div>
                </div>

                <!-- Buff Evening -->
                <div class="flex items-center justify-between gap-2">
                    <span class="w-28 font-semibold text-slate-700">Buff Evening :</span>
                    <select x-model="bonusPenaltyData.buff_evening_type" class="px-2 py-1 border border-slate-200 rounded text-xs">
                        <option value="Bonus">Bonus</option>
                        <option value="Penalty">Penalty</option>
                        <option value="Not Applicable">Not Applicable</option>
                    </select>
                    <div class="flex items-center gap-1">
                        <span>Rs.</span>
                        <input type="number" step="0.01" x-model="bonusPenaltyData.buff_evening_rate" class="w-16 px-2 py-1 border border-slate-200 rounded text-right font-bold" placeholder="0.00">
                        <span class="text-slate-500 text-[10px]">/Liter</span>
                    </div>
                </div>

            </div>
            <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex justify-end gap-2 text-xs font-bold">
                <button type="button" @click="modal = null" class="px-4 py-1.5 rounded bg-slate-200 hover:bg-slate-300 text-slate-700">Cancel</button>
                <button type="button" @click="saveBonusPenalty()" class="px-5 py-1.5 rounded bg-[#002e79] hover:bg-[#00225c] text-white">Save</button>
            </div>
        </div>
    </div>

    <!-- ==================== SMS SETTINGS MODALS ==================== -->

    <!-- Modal: SMS Type (Matching Screenshot 1) -->
    <div x-show="modal === 'smsType'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4">
        <div @click.away="modal = null" class="bg-white rounded-lg shadow-xl border border-slate-200 max-w-md w-full overflow-hidden">
            <div class="px-5 py-3.5 bg-[#002e79] text-white flex items-center justify-between font-bold text-sm">
                <h4>SMS Type</h4>
                <button type="button" @click="modal = null" class="text-white hover:text-slate-200 text-lg leading-none">&times;</button>
            </div>
            <div class="p-5 space-y-3 text-xs">
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="checkbox" value="Farmer App" x-model="selectedSmsTypes" class="rounded text-[#002e79]">
                    <span>Farmer App</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="checkbox" value="SIM Card" x-model="selectedSmsTypes" class="rounded text-[#002e79]">
                    <span>SIM Card</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="checkbox" value="Server SMS Pack" x-model="selectedSmsTypes" class="rounded text-[#002e79]">
                    <span>Server SMS Pack</span>
                </label>

                <div class="pt-2 text-[11px] text-rose-500 font-semibold space-y-1">
                    <p>• If farmer app is installed on farmer mobile, free push message will be sent.</p>
                    <p>• If not installed then sms will be sent from Mobile SIM card.</p>
                    <p>• If mobile SIM card 100 SMS limit is exceeded, SMS will be sent from V4D Server SMS Pack.</p>
                </div>
            </div>
            <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex justify-end gap-2 text-xs font-bold">
                <button type="button" @click="modal = null" class="px-4 py-1.5 rounded bg-slate-200 hover:bg-slate-300 text-slate-700">Cancel</button>
                <button type="button" @click="saveSmsType()" class="px-5 py-1.5 rounded bg-[#002e79] hover:bg-[#00225c] text-white">Save</button>
            </div>
        </div>
    </div>

    <!-- Modal: Send SMS For (Matching Screenshot 4) -->
    <div x-show="modal === 'sendSmsFor'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4">
        <div @click.away="modal = null" class="bg-white rounded-lg shadow-xl border border-slate-200 max-w-sm w-full overflow-hidden">
            <div class="px-5 py-3.5 bg-[#002e79] text-white flex items-center justify-between font-bold text-sm">
                <h4>Send SMS For</h4>
                <button type="button" @click="modal = null" class="text-white hover:text-slate-200 text-lg leading-none">&times;</button>
            </div>
            <div class="p-5 space-y-2.5 text-xs">
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="checkbox" value="Collection" x-model="selectedSendSmsFor" class="rounded text-[#002e79]">
                    <span>Collection</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="checkbox" value="Feed" x-model="selectedSendSmsFor" class="rounded text-[#002e79]">
                    <span>Feed</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="checkbox" value="Invoice Payment" x-model="selectedSendSmsFor" class="rounded text-[#002e79]">
                    <span>Invoice Payment</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="checkbox" value="Loan" x-model="selectedSendSmsFor" class="rounded text-[#002e79]">
                    <span>Loan</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="checkbox" value="Loan Installment" x-model="selectedSendSmsFor" class="rounded text-[#002e79]">
                    <span>Loan Installment</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="checkbox" value="Milk Sale" x-model="selectedSendSmsFor" class="rounded text-[#002e79]">
                    <span>Milk Sale</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="checkbox" value="Milk Receive" x-model="selectedSendSmsFor" class="rounded text-[#002e79]">
                    <span>Milk Receive</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="checkbox" value="Milk Dispatch" x-model="selectedSendSmsFor" class="rounded text-[#002e79]">
                    <span>Milk Dispatch</span>
                </label>
            </div>
            <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex justify-end gap-2 text-xs font-bold">
                <button type="button" @click="modal = null" class="px-4 py-1.5 rounded bg-slate-200 hover:bg-slate-300 text-slate-700">Cancel</button>
                <button type="button" @click="saveSendSmsFor()" class="px-5 py-1.5 rounded bg-[#002e79] hover:bg-[#00225c] text-white">Save</button>
            </div>
        </div>
    </div>

    <!-- Modal: Farmer App Link in SMS (Matching Screenshot 2) -->
    <div x-show="modal === 'farmerAppLinkInSms'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4">
        <div @click.away="modal = null" class="bg-white rounded-lg shadow-xl border border-slate-200 max-w-sm w-full overflow-hidden">
            <div class="px-5 py-3.5 bg-[#002e79] text-white flex items-center justify-between font-bold text-sm">
                <h4>Farmer App Link In SMS</h4>
                <button type="button" @click="modal = null" class="text-white hover:text-slate-200 text-lg leading-none">&times;</button>
            </div>
            <div class="p-5 space-y-3 text-xs">
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="app_link_radio" value="On" x-model="selectedFarmerAppLinkInSms" class="text-[#002e79]">
                    <span>On</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="app_link_radio" value="Off" x-model="selectedFarmerAppLinkInSms" class="text-[#002e79]">
                    <span>Off</span>
                </label>
                <p class="text-[11px] text-rose-500 font-semibold pt-1">
                    If 'On' Farmer application install link will be included in all SMS.
                </p>
            </div>
            <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex justify-end gap-2 text-xs font-bold">
                <button type="button" @click="modal = null" class="px-4 py-1.5 rounded bg-slate-200 hover:bg-slate-300 text-slate-700">Cancel</button>
                <button type="button" @click="saveSetting('farmer_app_link_in_sms', selectedFarmerAppLinkInSms, 'farmerAppLinkInSms')" class="px-5 py-1.5 rounded bg-[#002e79] hover:bg-[#00225c] text-white">Save</button>
            </div>
        </div>
    </div>

    <!-- Modal: Total in Collection SMS (Matching Screenshot 5) -->
    <div x-show="modal === 'totalInCollectionSms'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4">
        <div @click.away="modal = null" class="bg-white rounded-lg shadow-xl border border-slate-200 max-w-sm w-full overflow-hidden">
            <div class="px-5 py-3.5 bg-[#002e79] text-white flex items-center justify-between font-bold text-sm">
                <h4>Total In Collection SMS</h4>
                <button type="button" @click="modal = null" class="text-white hover:text-slate-200 text-lg leading-none">&times;</button>
            </div>
            <div class="p-5 space-y-3 text-xs">
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="total_sms_radio" value="On" x-model="selectedTotalInCollectionSms" class="text-[#002e79]">
                    <span>On</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="total_sms_radio" value="Off" x-model="selectedTotalInCollectionSms" class="text-[#002e79]">
                    <span>Off</span>
                </label>
                <p class="text-[11px] text-rose-500 font-semibold pt-1">
                    If 'On' Milk collection SMS will included the total Liter and total Amount for invoice period.
                </p>
            </div>
            <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex justify-end gap-2 text-xs font-bold">
                <button type="button" @click="modal = null" class="px-4 py-1.5 rounded bg-slate-200 hover:bg-slate-300 text-slate-700">Cancel</button>
                <button type="button" @click="saveSetting('total_in_collection_sms', selectedTotalInCollectionSms, 'totalInCollectionSms')" class="px-5 py-1.5 rounded bg-[#002e79] hover:bg-[#00225c] text-white">Save</button>
            </div>
        </div>
    </div>

    <!-- Modal: Center Name in SMS (Matching Screenshot 3) -->
    <div x-show="modal === 'centerNameInSms'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4">
        <div @click.away="modal = null" class="bg-white rounded-lg shadow-xl border border-slate-200 max-w-sm w-full overflow-hidden">
            <div class="px-5 py-3.5 bg-[#002e79] text-white flex items-center justify-between font-bold text-sm">
                <h4>Center Name In SMS</h4>
                <button type="button" @click="modal = null" class="text-white hover:text-slate-200 text-lg leading-none">&times;</button>
            </div>
            <div class="p-5 space-y-3 text-xs">
                <div>
                    <label class="block text-slate-700 font-semibold mb-1">Name <span class="text-rose-500">*</span></label>
                    <input type="text" x-model="customCenterNameInSms" class="w-full px-3 py-1.5 border border-slate-200 rounded text-xs font-bold" placeholder="e.g. SMARTDAIRYWALA">
                </div>
            </div>
            <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex justify-end gap-2 text-xs font-bold">
                <button type="button" @click="modal = null" class="px-4 py-1.5 rounded bg-slate-200 hover:bg-slate-300 text-slate-700">Cancel</button>
                <button type="button" @click="saveSetting('center_name_in_sms', customCenterNameInSms, 'centerNameInSms')" class="px-5 py-1.5 rounded bg-[#002e79] hover:bg-[#00225c] text-white">Save</button>
            </div>
        </div>
    </div>


    <!-- ==================== INVOICE SETTINGS MODALS ==================== -->

    <!-- Modal: Payment Period (Matching Screenshot 6) -->
    <div x-show="modal === 'paymentPeriod'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4">
        <div @click.away="modal = null" class="bg-white rounded-lg shadow-xl border border-slate-200 max-w-sm w-full overflow-hidden">
            <div class="px-5 py-3.5 bg-[#002e79] text-white flex items-center justify-between font-bold text-sm">
                <h4>Payment Period</h4>
                <button type="button" @click="modal = null" class="text-white hover:text-slate-200 text-lg leading-none">&times;</button>
            </div>
            <div class="p-5 space-y-2.5 text-xs max-h-72 overflow-y-auto">
                <template x-for="p in paymentPeriodOptions" :key="p">
                    <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                        <input type="radio" name="pay_period_radio" :value="p" x-model="selectedPaymentPeriod" class="text-[#002e79]">
                        <span x-text="p"></span>
                    </label>
                </template>
            </div>
            <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex justify-end gap-2 text-xs font-bold">
                <button type="button" @click="modal = null" class="px-4 py-1.5 rounded bg-slate-200 hover:bg-slate-300 text-slate-700">Cancel</button>
                <button type="button" @click="saveSetting('payment_period', selectedPaymentPeriod, 'paymentPeriod')" class="px-5 py-1.5 rounded bg-[#002e79] hover:bg-[#00225c] text-white">Save</button>
            </div>
        </div>
    </div>

    <!-- Modal: Payment Register Print Setting (Matching Screenshot 8) -->
    <div x-show="modal === 'paymentRegisterPrintSetting'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4">
        <div @click.away="modal = null" class="bg-white rounded-lg shadow-xl border border-slate-200 max-w-md w-full overflow-hidden">
            <div class="px-5 py-3.5 bg-[#002e79] text-white flex items-center justify-between font-bold text-sm">
                <h4>Payment Register Print Setting</h4>
                <button type="button" @click="modal = null" class="text-white hover:text-slate-200 text-lg leading-none">&times;</button>
            </div>
            <div class="p-6 space-y-4 text-xs">
                
                <div class="flex items-center justify-between">
                    <span class="font-semibold text-slate-700">Signature Column</span>
                    <select x-model="paymentRegisterData.signature_column" class="w-32 px-2.5 py-1 border border-slate-200 rounded text-xs">
                        <option value="On">On</option>
                        <option value="Off">Off</option>
                    </select>
                </div>

                <div class="flex items-center justify-between">
                    <span class="font-semibold text-slate-700">Zero Amount Column</span>
                    <select x-model="paymentRegisterData.zero_amount_column" class="w-32 px-2.5 py-1 border border-slate-200 rounded text-xs">
                        <option value="Off">Off</option>
                        <option value="On">On</option>
                    </select>
                </div>

                <div class="flex items-center justify-between">
                    <span class="font-semibold text-slate-700">Farmer Name (English)</span>
                    <select x-model="paymentRegisterData.farmer_name_english" class="w-32 px-2.5 py-1 border border-slate-200 rounded text-xs">
                        <option value="Off">Off</option>
                        <option value="On">On</option>
                    </select>
                </div>

                <div class="flex items-center justify-between pt-1">
                    <span class="font-semibold text-slate-700">Print Format</span>
                    <div class="flex items-center gap-4">
                        <label class="flex items-center gap-1.5 cursor-pointer">
                            <input type="radio" value="Format-1" x-model="paymentRegisterData.format" class="text-[#002e79]">
                            <span>Format-1</span>
                        </label>
                        <label class="flex items-center gap-1.5 cursor-pointer">
                            <input type="radio" value="Format-2" x-model="paymentRegisterData.format" class="text-[#002e79]">
                            <span>Format-2</span>
                        </label>
                    </div>
                </div>

                <!-- Preview Link -->
                <div class="text-right pt-2">
                    <button type="button" @click="showPaymentRegisterPreview = true" class="text-blue-600 hover:underline font-semibold text-xs">
                        Click here to view Print Image
                    </button>
                </div>

            </div>
            <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex justify-end gap-2 text-xs font-bold">
                <button type="button" @click="modal = null" class="px-4 py-1.5 rounded bg-slate-200 hover:bg-slate-300 text-slate-700">Cancel</button>
                <button type="button" @click="savePaymentRegisterSetting()" class="px-5 py-1.5 rounded bg-[#002e79] hover:bg-[#00225c] text-white">Save</button>
            </div>
        </div>
    </div>

    <!-- Modal: Bill / Invoice Format (Format-1 vs Format-2) -->
    <div x-show="modal === 'invoiceBillFormatModal'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4">
        <div @click.away="modal = null" class="bg-white rounded-lg shadow-xl border border-slate-200 max-w-2xl w-full overflow-hidden">
            <div class="px-5 py-3.5 bg-[#002e79] text-white flex items-center justify-between font-bold text-sm">
                <h4>Bill / Invoice Format</h4>
                <button type="button" @click="modal = null" class="text-white hover:text-slate-200 text-lg leading-none">&times;</button>
            </div>
            <div class="p-5 space-y-4 text-xs max-h-[82vh] overflow-y-auto">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div @click="selectedInvoiceBillFormat = 'Format-1'; previewInvoiceBillFormat = 'Format-1'"
                         class="flex items-start justify-between gap-2 cursor-pointer text-slate-700 p-3 rounded-lg border transition"
                         :class="selectedInvoiceBillFormat === 'Format-1' ? 'border-[#002e79] bg-blue-50/50 ring-1 ring-[#002e79]' : 'border-slate-200 hover:bg-slate-50'">
                        <label class="flex items-start gap-2.5 cursor-pointer flex-1">
                            <input type="radio" name="invoice_bill_format_radio" value="Format-1" x-model="selectedInvoiceBillFormat" @change="previewInvoiceBillFormat = 'Format-1'" class="mt-0.5 text-[#002e79]">
                            <div>
                                <div class="font-bold text-slate-900">Format-1 (Shift Separate)</div>
                                <div class="text-[11px] text-slate-500 mt-0.5">Morning table alag aur Evening table alag dikhegi</div>
                            </div>
                        </label>
                        <button type="button"
                                @click.stop="previewInvoiceBillFormat = 'Format-1'"
                                class="shrink-0 px-2 py-1 rounded text-[10px] font-semibold border transition cursor-pointer"
                                :class="(previewInvoiceBillFormat || selectedInvoiceBillFormat) === 'Format-1' ? 'bg-[#002e79] text-white border-[#002e79]' : 'bg-white text-[#002e79] border-blue-200 hover:bg-blue-50'">
                            Preview
                        </button>
                    </div>

                    <div @click="selectedInvoiceBillFormat = 'Format-2'; previewInvoiceBillFormat = 'Format-2'"
                         class="flex items-start justify-between gap-2 cursor-pointer text-slate-700 p-3 rounded-lg border transition"
                         :class="selectedInvoiceBillFormat === 'Format-2' ? 'border-[#002e79] bg-blue-50/50 ring-1 ring-[#002e79]' : 'border-slate-200 hover:bg-slate-50'">
                        <label class="flex items-start gap-2.5 cursor-pointer flex-1">
                            <input type="radio" name="invoice_bill_format_radio" value="Format-2" x-model="selectedInvoiceBillFormat" @change="previewInvoiceBillFormat = 'Format-2'" class="mt-0.5 text-[#002e79]">
                            <div>
                                <div class="font-bold text-slate-900">Format-2 (Same Section / Combined)</div>
                                <div class="text-[11px] text-slate-500 mt-0.5">Morning aur Evening dono ek hi table mein date-wise dikhenge</div>
                            </div>
                        </label>
                        <button type="button"
                                @click.stop="previewInvoiceBillFormat = 'Format-2'"
                                class="shrink-0 px-2 py-1 rounded text-[10px] font-semibold border transition cursor-pointer"
                                :class="(previewInvoiceBillFormat || selectedInvoiceBillFormat) === 'Format-2' ? 'bg-[#002e79] text-white border-[#002e79]' : 'bg-white text-[#002e79] border-blue-200 hover:bg-blue-50'">
                            Preview
                        </button>
                    </div>
                </div>

                <!-- Live Format Preview -->
                <div class="border border-slate-200 rounded-lg bg-slate-50/70 p-3.5">
                    <div class="flex items-center justify-between mb-2.5">
                        <span class="text-[11px] font-bold uppercase tracking-wide text-slate-500">Bill Preview</span>
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-100 text-[#002e79]"
                              x-text="(previewInvoiceBillFormat || selectedInvoiceBillFormat) === 'Format-2' ? 'Format-2 (Combined Table)' : 'Format-1 (Shift Separate)'"></span>
                    </div>

                    <div class="bg-white border border-slate-300 rounded p-3 text-[10px] text-slate-800 shadow-2xs">
                        <div class="flex items-center justify-between border-b border-slate-300 pb-1.5 mb-2 font-bold">
                            <span>FMR0139 - FARMER NAME</span>
                            <span>Date: 08/12/2026 To 10/12/2026</span>
                        </div>

                        <!-- Format-1 Preview -->
                        <div x-show="(previewInvoiceBillFormat || selectedInvoiceBillFormat) !== 'Format-2'" class="space-y-2">
                            <div>
                                <div class="text-center font-bold text-[10px] mb-0.5">Morning</div>
                                <table class="w-full border-collapse border border-slate-400 text-[9px]">
                                    <thead class="bg-slate-50 font-bold">
                                        <tr>
                                            <th class="border border-slate-400 px-1.5 py-0.5 text-center">Date</th>
                                            <th class="border border-slate-400 px-1.5 py-0.5 text-center">Milk Type</th>
                                            <th class="border border-slate-400 px-1.5 py-0.5 text-right">Liter</th>
                                            <th class="border border-slate-400 px-1.5 py-0.5 text-right">FAT</th>
                                            <th class="border border-slate-400 px-1.5 py-0.5 text-right">CLR</th>
                                            <th class="border border-slate-400 px-1.5 py-0.5 text-right">Rate</th>
                                            <th class="border border-slate-400 px-1.5 py-0.5 text-right">Amount</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td class="border border-slate-400 px-1.5 py-0.5 text-center">08/12/2026</td>
                                            <td class="border border-slate-400 px-1.5 py-0.5 text-center">Cow</td>
                                            <td class="border border-slate-400 px-1.5 py-0.5 text-right">10.00</td>
                                            <td class="border border-slate-400 px-1.5 py-0.5 text-right">4.5</td>
                                            <td class="border border-slate-400 px-1.5 py-0.5 text-right">27.0</td>
                                            <td class="border border-slate-400 px-1.5 py-0.5 text-right">45.00</td>
                                            <td class="border border-slate-400 px-1.5 py-0.5 text-right font-semibold">450.00</td>
                                        </tr>
                                        <tr class="font-bold bg-slate-50">
                                            <td colspan="2" class="border border-slate-400 px-1.5 py-0.5 text-center">Total</td>
                                            <td class="border border-slate-400 px-1.5 py-0.5 text-right">10.00</td>
                                            <td class="border border-slate-400 px-1.5 py-0.5 text-right">4.5</td>
                                            <td class="border border-slate-400 px-1.5 py-0.5 text-right">27.0</td>
                                            <td class="border border-slate-400 px-1.5 py-0.5 text-right">45.00</td>
                                            <td class="border border-slate-400 px-1.5 py-0.5 text-right">450.00</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <div>
                                <div class="text-center font-bold text-[10px] mb-0.5">Evening</div>
                                <table class="w-full border-collapse border border-slate-400 text-[9px]">
                                    <thead class="bg-slate-50 font-bold">
                                        <tr>
                                            <th class="border border-slate-400 px-1.5 py-0.5 text-center">Date</th>
                                            <th class="border border-slate-400 px-1.5 py-0.5 text-center">Milk Type</th>
                                            <th class="border border-slate-400 px-1.5 py-0.5 text-right">Liter</th>
                                            <th class="border border-slate-400 px-1.5 py-0.5 text-right">FAT</th>
                                            <th class="border border-slate-400 px-1.5 py-0.5 text-right">CLR</th>
                                            <th class="border border-slate-400 px-1.5 py-0.5 text-right">Rate</th>
                                            <th class="border border-slate-400 px-1.5 py-0.5 text-right">Amount</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td class="border border-slate-400 px-1.5 py-0.5 text-center">08/12/2026</td>
                                            <td class="border border-slate-400 px-1.5 py-0.5 text-center">Buffalo</td>
                                            <td class="border border-slate-400 px-1.5 py-0.5 text-right">12.00</td>
                                            <td class="border border-slate-400 px-1.5 py-0.5 text-right">6.5</td>
                                            <td class="border border-slate-400 px-1.5 py-0.5 text-right">28.5</td>
                                            <td class="border border-slate-400 px-1.5 py-0.5 text-right">60.00</td>
                                            <td class="border border-slate-400 px-1.5 py-0.5 text-right font-semibold">720.00</td>
                                        </tr>
                                        <tr class="font-bold bg-slate-50">
                                            <td colspan="2" class="border border-slate-400 px-1.5 py-0.5 text-center">Total</td>
                                            <td class="border border-slate-400 px-1.5 py-0.5 text-right">12.00</td>
                                            <td class="border border-slate-400 px-1.5 py-0.5 text-right">6.5</td>
                                            <td class="border border-slate-400 px-1.5 py-0.5 text-right">28.5</td>
                                            <td class="border border-slate-400 px-1.5 py-0.5 text-right">60.00</td>
                                            <td class="border border-slate-400 px-1.5 py-0.5 text-right">720.00</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Format-2 Preview -->
                        <div x-show="(previewInvoiceBillFormat || selectedInvoiceBillFormat) === 'Format-2'">
                            <table class="w-full border-collapse border border-slate-400 text-[9px]">
                                <thead class="bg-slate-50 font-bold">
                                    <tr>
                                        <th class="border border-slate-400 px-1.5 py-0.5 text-center">Date</th>
                                        <th class="border border-slate-400 px-1.5 py-0.5 text-center">Shift</th>
                                        <th class="border border-slate-400 px-1.5 py-0.5 text-center">Milk Type</th>
                                        <th class="border border-slate-400 px-1.5 py-0.5 text-right">Liter</th>
                                        <th class="border border-slate-400 px-1.5 py-0.5 text-right">FAT</th>
                                        <th class="border border-slate-400 px-1.5 py-0.5 text-right">CLR</th>
                                        <th class="border border-slate-400 px-1.5 py-0.5 text-right">Rate</th>
                                        <th class="border border-slate-400 px-1.5 py-0.5 text-right">Amount</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td class="border border-slate-400 px-1.5 py-0.5 text-center">08/12/2026</td>
                                        <td class="border border-slate-400 px-1.5 py-0.5 text-center font-semibold">Morning</td>
                                        <td class="border border-slate-400 px-1.5 py-0.5 text-center">Cow</td>
                                        <td class="border border-slate-400 px-1.5 py-0.5 text-right">10.00</td>
                                        <td class="border border-slate-400 px-1.5 py-0.5 text-right">4.5</td>
                                        <td class="border border-slate-400 px-1.5 py-0.5 text-right">27.0</td>
                                        <td class="border border-slate-400 px-1.5 py-0.5 text-right">45.00</td>
                                        <td class="border border-slate-400 px-1.5 py-0.5 text-right font-semibold">450.00</td>
                                    </tr>
                                    <tr>
                                        <td class="border border-slate-400 px-1.5 py-0.5 text-center">08/12/2026</td>
                                        <td class="border border-slate-400 px-1.5 py-0.5 text-center font-semibold">Evening</td>
                                        <td class="border border-slate-400 px-1.5 py-0.5 text-center">Buffalo</td>
                                        <td class="border border-slate-400 px-1.5 py-0.5 text-right">12.00</td>
                                        <td class="border border-slate-400 px-1.5 py-0.5 text-right">6.5</td>
                                        <td class="border border-slate-400 px-1.5 py-0.5 text-right">28.5</td>
                                        <td class="border border-slate-400 px-1.5 py-0.5 text-right">60.00</td>
                                        <td class="border border-slate-400 px-1.5 py-0.5 text-right font-semibold">720.00</td>
                                    </tr>
                                    <tr class="font-bold bg-slate-50">
                                        <td colspan="3" class="border border-slate-400 px-1.5 py-0.5 text-center uppercase">Total Milk</td>
                                        <td class="border border-slate-400 px-1.5 py-0.5 text-right">22.00</td>
                                        <td class="border border-slate-400 px-1.5 py-0.5 text-right">5.5</td>
                                        <td class="border border-slate-400 px-1.5 py-0.5 text-right">27.8</td>
                                        <td class="border border-slate-400 px-1.5 py-0.5 text-right">53.18</td>
                                        <td class="border border-slate-400 px-1.5 py-0.5 text-right">1,170.00</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex justify-end gap-2 text-xs font-bold">
                <button type="button" @click="modal = null" class="px-4 py-1.5 rounded bg-slate-200 hover:bg-slate-300 text-slate-700">Cancel</button>
                <button type="button" @click="saveSetting('invoice_bill_format', selectedInvoiceBillFormat, 'invoiceBillFormatModal')" class="px-5 py-1.5 rounded bg-[#002e79] hover:bg-[#00225c] text-white">Save</button>
            </div>
        </div>
    </div>

    <!-- Modal: Invoice Print Setting (Matching Screenshot 7) -->
    <div x-show="modal === 'invoicePrintSetting'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4">
        <div @click.away="modal = null" class="bg-white rounded-lg shadow-xl border border-slate-200 max-w-2xl w-full overflow-hidden">
            <div class="px-5 py-3.5 bg-[#002e79] text-white flex items-center justify-between font-bold text-sm">
                <h4>Invoice Print Setting</h4>
                <button type="button" @click="modal = null" class="text-white hover:text-slate-200 text-lg leading-none">&times;</button>
            </div>
            <div class="p-6 space-y-3.5 text-xs max-h-[80vh] overflow-y-auto">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Left Column -->
                    <div class="space-y-3">
                        <div class="grid grid-cols-2 items-center gap-2">
                            <span class="font-semibold text-slate-700">Print Language</span>
                            <select x-model="invoicePrintData.language" class="w-full px-2.5 py-1 border border-slate-200 rounded text-xs">
                                <option value="English">English</option>
                                <option value="Hindi">Hindi</option>
                                <option value="Marathi">Marathi</option>
                                <option value="Gujarati">Gujarati</option>
                            </select>
                        </div>

                        <div class="grid grid-cols-2 items-center gap-2">
                            <span class="font-semibold text-slate-700">Per Paper</span>
                            <select x-model="invoicePrintData.per_paper" class="w-full px-2.5 py-1 border border-slate-200 rounded text-xs">
                                <option value="One Bill">One Bill</option>
                                <option value="Two Bill">Two Bill</option>
                                <option value="Four Bill">Four Bill</option>
                            </select>
                        </div>

                        <div class="grid grid-cols-2 items-center gap-2">
                            <span class="font-semibold text-slate-700">FAT SNF CLR Columns</span>
                            <div class="flex items-center gap-3">
                                <label class="flex items-center gap-1 cursor-pointer">
                                    <input type="checkbox" x-model="invoicePrintData.fat" class="rounded text-[#002e79]">
                                    <span>FAT</span>
                                </label>
                                <label class="flex items-center gap-1 cursor-pointer">
                                    <input type="checkbox" x-model="invoicePrintData.snf" class="rounded text-[#002e79]">
                                    <span>SNF</span>
                                </label>
                                <label class="flex items-center gap-1 cursor-pointer">
                                    <input type="checkbox" x-model="invoicePrintData.clr" class="rounded text-[#002e79]">
                                    <span>CLR</span>
                                </label>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 items-center gap-2">
                            <span class="font-semibold text-slate-700">Food Details</span>
                            <select x-model="invoicePrintData.food_details" class="w-full px-2.5 py-1 border border-slate-200 rounded text-xs">
                                <option value="On">On</option>
                                <option value="Off">Off</option>
                            </select>
                        </div>

                        <div class="grid grid-cols-2 items-center gap-2">
                            <span class="font-semibold text-slate-700">Advance Details</span>
                            <select x-model="invoicePrintData.advance_details" class="w-full px-2.5 py-1 border border-slate-200 rounded text-xs">
                                <option value="On">On</option>
                                <option value="Off">Off</option>
                            </select>
                        </div>

                        <div class="grid grid-cols-2 items-center gap-2">
                            <span class="font-semibold text-slate-700">Average in invoice</span>
                            <select x-model="invoicePrintData.average_in_invoice" class="w-full px-2.5 py-1 border border-slate-200 rounded text-xs">
                                <option value="On">On</option>
                                <option value="Off">Off</option>
                            </select>
                        </div>

                        <div class="grid grid-cols-2 items-center gap-2">
                            <span class="font-semibold text-slate-700">Plant Name</span>
                            <input type="text" x-model="invoicePrintData.plant_name" class="w-full px-2.5 py-1 border border-slate-200 rounded text-xs" placeholder="e.g. SmartDairyWala">
                        </div>
                    </div>

                    <!-- Right Column -->
                    <div class="space-y-3">
                        <div class="grid grid-cols-2 items-center gap-2">
                            <span class="font-semibold text-slate-700">Separate Cow/Buffalo</span>
                            <select x-model="invoicePrintData.separate_cow_buff" class="w-full px-2.5 py-1 border border-slate-200 rounded text-xs">
                                <option value="On">On</option>
                                <option value="Off">Off</option>
                            </select>
                        </div>

                        <div class="grid grid-cols-2 items-center gap-2">
                            <span class="font-semibold text-slate-700">Number in language</span>
                            <select x-model="invoicePrintData.number_in_language" class="w-full px-2.5 py-1 border border-slate-200 rounded text-xs">
                                <option value="On">On</option>
                                <option value="Off">Off</option>
                            </select>
                        </div>

                        <div class="grid grid-cols-2 items-center gap-2">
                            <span class="font-semibold text-slate-700">Rate Column</span>
                            <select x-model="invoicePrintData.rate_column" class="w-full px-2.5 py-1 border border-slate-200 rounded text-xs">
                                <option value="On">On</option>
                                <option value="Off">Off</option>
                            </select>
                        </div>

                        <div class="grid grid-cols-2 items-center gap-2">
                            <span class="font-semibold text-slate-700">Note</span>
                            <input type="text" x-model="invoicePrintData.note" class="w-full px-2.5 py-1 border border-slate-200 rounded text-xs" placeholder="e.g. priye dudh utpadak bandu namaste">
                        </div>

                        <div class="grid grid-cols-2 items-center gap-2">
                            <span class="font-semibold text-slate-700">Printer</span>
                            <select x-model="invoicePrintData.printer" class="w-full px-2.5 py-1 border border-slate-200 rounded text-xs">
                                <option value="Laser">Laser</option>
                                <option value="Thermal">Thermal</option>
                                <option value="Dot Matrix">Dot Matrix</option>
                            </select>
                        </div>

                        <div class="grid grid-cols-2 items-center gap-2">
                            <span class="font-semibold text-slate-700">Print Format</span>
                            <div class="flex items-center gap-3">
                                <label class="flex items-center gap-1 cursor-pointer">
                                    <input type="radio" value="Format-1" x-model="invoicePrintData.format" class="text-[#002e79]">
                                    <span>Format-1</span>
                                </label>
                                <label class="flex items-center gap-1 cursor-pointer">
                                    <input type="radio" value="Format-2" x-model="invoicePrintData.format" class="text-[#002e79]">
                                    <span>Format-2</span>
                                </label>
                                <label class="flex items-center gap-1 cursor-pointer">
                                    <input type="radio" value="Format-3" x-model="invoicePrintData.format" class="text-[#002e79]">
                                    <span>Format-3</span>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
            <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex justify-end gap-2 text-xs font-bold">
                <button type="button" @click="modal = null" class="px-4 py-1.5 rounded bg-slate-200 hover:bg-slate-300 text-slate-700">Cancel</button>
                <button type="button" @click="saveInvoicePrintSetting()" class="px-5 py-1.5 rounded bg-[#002e79] hover:bg-[#00225c] text-white">Save</button>
            </div>
        </div>
    </div>

    <!-- Modal: Payment Register Print Preview (Matching Screenshot 9) -->
    <div x-show="showPaymentRegisterPreview" x-cloak class="fixed inset-0 flex items-center justify-center bg-black/60 backdrop-blur-xs p-4" style="z-index: 99999;">
        <div @click.away="showPaymentRegisterPreview = false" class="bg-white rounded-lg shadow-2xl border border-slate-200 max-w-3xl w-full overflow-hidden">
            <div class="px-5 py-3 bg-[#002e79] text-white flex items-center justify-between font-bold text-sm">
                <h4>Payment Register Print Preview</h4>
                <button type="button" @click="showPaymentRegisterPreview = false" class="text-white hover:text-slate-200 text-lg leading-none">&times;</button>
            </div>
            <div class="p-6 bg-slate-100 flex justify-center max-h-[75vh] overflow-y-auto">
                
                <!-- Mock Payment Register Sheet -->
                <div class="bg-white border border-slate-300 p-6 rounded shadow-sm w-full font-sans text-xs text-slate-800">
                    <div class="text-center pb-3 border-b border-slate-200">
                        <h3 class="text-sm font-black text-slate-900 tracking-wide uppercase">Mobile Dairy Dudh Sankalan Kendra</h3>
                        <p class="text-[11px] text-slate-600">Sangamner, Ahmadnagar</p>
                    </div>

                    <div class="py-2.5 flex justify-between items-center text-[11px] font-bold text-slate-700">
                        <span>Date: 16 Feb 2022 To 20 Feb 2022</span>
                        <span class="text-slate-500 font-normal">Format-1</span>
                    </div>

                    <!-- Register Table -->
                    <table class="w-full border-collapse border border-slate-300 text-[10px] text-center">
                        <thead class="bg-slate-50 font-bold">
                            <tr>
                                <th class="border border-slate-300 px-1.5 py-1">Code</th>
                                <th class="border border-slate-300 px-2 py-1 text-left">Name</th>
                                <th class="border border-slate-300 px-1.5 py-1">Liter</th>
                                <th class="border border-slate-300 px-1.5 py-1">Rate</th>
                                <th class="border border-slate-300 px-1.5 py-1">Amount</th>
                                <th class="border border-slate-300 px-1.5 py-1">Transport</th>
                                <th class="border border-slate-300 px-1.5 py-1">Other Payment</th>
                                <th class="border border-slate-300 px-1.5 py-1">Advance</th>
                                <th class="border border-slate-300 px-1.5 py-1">Grant</th>
                                <th class="border border-slate-300 px-1.5 py-1">Feed</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="border border-slate-300 px-1 py-1">156</td>
                                <td class="border border-slate-300 px-2 py-1 text-left font-medium">विपिन</td>
                                <td class="border border-slate-300 px-1 py-1">477.10</td>
                                <td class="border border-slate-300 px-1 py-1">28.79</td>
                                <td class="border border-slate-300 px-1 py-1 font-bold">13735.16</td>
                                <td class="border border-slate-300 px-1 py-1"></td>
                                <td class="border border-slate-300 px-1 py-1"></td>
                                <td class="border border-slate-300 px-1 py-1">8026.50</td>
                                <td class="border border-slate-300 px-1 py-1"></td>
                                <td class="border border-slate-300 px-1 py-1">5160.00</td>
                            </tr>
                            <tr>
                                <td class="border border-slate-300 px-1 py-1">157</td>
                                <td class="border border-slate-300 px-2 py-1 text-left font-medium">अनिता त्रिपुटी</td>
                                <td class="border border-slate-300 px-1 py-1"></td>
                                <td class="border border-slate-300 px-1 py-1"></td>
                                <td class="border border-slate-300 px-1 py-1"></td>
                                <td class="border border-slate-300 px-1 py-1"></td>
                                <td class="border border-slate-300 px-1 py-1"></td>
                                <td class="border border-slate-300 px-1 py-1"></td>
                                <td class="border border-slate-300 px-1 py-1"></td>
                                <td class="border border-slate-300 px-1 py-1"></td>
                            </tr>
                            <tr>
                                <td class="border border-slate-300 px-1 py-1">158</td>
                                <td class="border border-slate-300 px-2 py-1 text-left font-medium">सर्वेश्र्वर</td>
                                <td class="border border-slate-300 px-1 py-1">742.10</td>
                                <td class="border border-slate-300 px-1 py-1">27.79</td>
                                <td class="border border-slate-300 px-1 py-1 font-bold">20622.27</td>
                                <td class="border border-slate-300 px-1 py-1"></td>
                                <td class="border border-slate-300 px-1 py-1"></td>
                                <td class="border border-slate-300 px-1 py-1">18268.88</td>
                                <td class="border border-slate-300 px-1 py-1"></td>
                                <td class="border border-slate-300 px-1 py-1">1580.00</td>
                            </tr>
                            <tr>
                                <td class="border border-slate-300 px-1 py-1">159</td>
                                <td class="border border-slate-300 px-2 py-1 text-left font-medium">मांगीलाल प्रभाकर</td>
                                <td class="border border-slate-300 px-1 py-1">239.10</td>
                                <td class="border border-slate-300 px-1 py-1">29.08</td>
                                <td class="border border-slate-300 px-1 py-1 font-bold">6954.16</td>
                                <td class="border border-slate-300 px-1 py-1"></td>
                                <td class="border border-slate-300 px-1 py-1"></td>
                                <td class="border border-slate-300 px-1 py-1">6679.22</td>
                                <td class="border border-slate-300 px-1 py-1"></td>
                                <td class="border border-slate-300 px-1 py-1"></td>
                            </tr>
                            <tr>
                                <td class="border border-slate-300 px-1 py-1">161</td>
                                <td class="border border-slate-300 px-2 py-1 text-left font-medium">बलिराम साहेबराव</td>
                                <td class="border border-slate-300 px-1 py-1"></td>
                                <td class="border border-slate-300 px-1 py-1"></td>
                                <td class="border border-slate-300 px-1 py-1"></td>
                                <td class="border border-slate-300 px-1 py-1"></td>
                                <td class="border border-slate-300 px-1 py-1"></td>
                                <td class="border border-slate-300 px-1 py-1"></td>
                                <td class="border border-slate-300 px-1 py-1"></td>
                                <td class="border border-slate-300 px-1 py-1"></td>
                            </tr>
                        </tbody>
                        <tfoot class="bg-slate-100 font-bold">
                            <tr>
                                <td class="border border-slate-300 px-1 py-1">125</td>
                                <td class="border border-slate-300 px-2 py-1 text-right">Total</td>
                                <td class="border border-slate-300 px-1 py-1 font-black">22217.80</td>
                                <td class="border border-slate-300 px-1 py-1">28.57</td>
                                <td class="border border-slate-300 px-1 py-1 font-black">634709.76</td>
                                <td class="border border-slate-300 px-1 py-1"></td>
                                <td class="border border-slate-300 px-1 py-1"></td>
                                <td class="border border-slate-300 px-1 py-1 font-black">231868.48</td>
                                <td class="border border-slate-300 px-1 py-1"></td>
                                <td class="border border-slate-300 px-1 py-1 font-black">164502.49</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

            </div>
            <div class="px-5 py-2.5 bg-slate-100 border-t border-slate-200 flex justify-end">
                <button type="button" @click="showPaymentRegisterPreview = false" class="px-4 py-1.5 rounded bg-slate-300 hover:bg-slate-400 text-slate-800 text-xs font-bold">Close Preview</button>
            </div>
        </div>
    </div>

    <!-- ==================== RATE CHART SETTINGS MODALS ==================== -->

    <!-- Modal: Rate Chart (Matching Screenshot 2) -->
    <div x-show="modal === 'rateChartModal'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4">
        <div @click.away="modal = null" class="bg-white rounded-lg shadow-xl border border-slate-200 max-w-sm w-full overflow-hidden">
            <div class="px-5 py-3.5 bg-[#002e79] text-white flex items-center justify-between font-bold text-sm">
                <h4>Rate Chart</h4>
                <button type="button" @click="modal = null" class="text-white hover:text-slate-200 text-lg leading-none">&times;</button>
            </div>
            <div class="p-5 space-y-3 text-xs">
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="rate_chart_status_radio" value="On" x-model="selectedRateChartStatus" class="text-[#002e79]">
                    <span>On</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="rate_chart_status_radio" value="Off" x-model="selectedRateChartStatus" class="text-[#002e79]">
                    <span>Off</span>
                </label>
                <p class="text-[11px] text-rose-500 font-semibold pt-1">
                    Set 'Off' to stop rate chart temporarily.
                </p>
            </div>
            <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex justify-end gap-2 text-xs font-bold">
                <button type="button" @click="modal = null" class="px-4 py-1.5 rounded bg-slate-200 hover:bg-slate-300 text-slate-700">Cancel</button>
                <button type="button" @click="saveSetting('rate_chart_status', selectedRateChartStatus, 'rateChartModal')" class="px-5 py-1.5 rounded bg-[#002e79] hover:bg-[#00225c] text-white">Save</button>
            </div>
        </div>
    </div>

    <!-- Modal: Farmer Wise Rate (Matching Screenshot 3) -->
    <div x-show="modal === 'farmerWiseRateModal'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4">
        <div @click.away="modal = null" class="bg-white rounded-lg shadow-xl border border-slate-200 max-w-sm w-full overflow-hidden">
            <div class="px-5 py-3.5 bg-[#002e79] text-white flex items-center justify-between font-bold text-sm">
                <h4>Farmer Wise Rate</h4>
                <button type="button" @click="modal = null" class="text-white hover:text-slate-200 text-lg leading-none">&times;</button>
            </div>
            <div class="p-5 space-y-3 text-xs">
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="farmer_wise_radio" value="As per Rate Chart" x-model="selectedFarmerWiseRate" class="text-[#002e79]">
                    <span>As per Rate Chart</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="farmer_wise_radio" value="Rate Wise" x-model="selectedFarmerWiseRate" class="text-[#002e79]">
                    <span>Rate Wise</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="farmer_wise_radio" value="Fat Wise" x-model="selectedFarmerWiseRate" class="text-[#002e79]">
                    <span>Fat Wise</span>
                </label>
                <p class="text-[11px] text-rose-500 font-semibold pt-1">
                    Farmers milk rate can be set more or less by 'Rate Wise' or 'FAT Wise'.
                </p>
            </div>
            <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex justify-end gap-2 text-xs font-bold">
                <button type="button" @click="modal = null" class="px-4 py-1.5 rounded bg-slate-200 hover:bg-slate-300 text-slate-700">Cancel</button>
                <button type="button" @click="saveSetting('farmer_wise_rate', selectedFarmerWiseRate, 'farmerWiseRateModal')" class="px-5 py-1.5 rounded bg-[#002e79] hover:bg-[#00225c] text-white">Save</button>
            </div>
        </div>
    </div>

    <!-- Modal: Shift Wise Rate (Matching Screenshot 4) -->
    <div x-show="modal === 'shiftWiseRateModal'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4">
        <div @click.away="modal = null" class="bg-white rounded-lg shadow-xl border border-slate-200 max-w-sm w-full overflow-hidden">
            <div class="px-5 py-3.5 bg-[#002e79] text-white flex items-center justify-between font-bold text-sm">
                <h4>Shift Wise Rate</h4>
                <button type="button" @click="modal = null" class="text-white hover:text-slate-200 text-lg leading-none">&times;</button>
            </div>
            <div class="p-5 space-y-3.5 text-xs">
                <div class="flex items-center justify-between gap-4">
                    <label class="font-semibold text-slate-700">Morning:</label>
                    <input type="number" step="0.01" x-model="selectedShiftWiseMorning" class="w-32 px-3 py-1.5 border border-slate-200 rounded text-right font-bold" placeholder="0.0">
                </div>

                <div class="flex items-center justify-between gap-4">
                    <label class="font-semibold text-slate-700">Evening:</label>
                    <input type="number" step="0.01" x-model="selectedShiftWiseEvening" class="w-32 px-3 py-1.5 border border-slate-200 rounded text-right font-bold" placeholder="0.0">
                </div>

                <div class="pt-2">
                    <label class="flex items-start gap-2 cursor-pointer text-slate-700 text-[11px]">
                        <input type="checkbox" x-model="shiftWiseEveningCondition" class="rounded text-[#002e79] mt-0.5">
                        <span>I want to apply evening bonus only when there is a morning collection for the farmer on same date</span>
                    </label>
                </div>

                <p class="text-[11px] text-rose-500 font-semibold">
                    The amount will be added or subtracted according to the selected shift
                </p>
            </div>
            <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex justify-end gap-2 text-xs font-bold">
                <button type="button" @click="modal = null" class="px-4 py-1.5 rounded bg-slate-200 hover:bg-slate-300 text-slate-700">Cancel</button>
                <button type="button" @click="saveShiftWiseRate()" class="px-5 py-1.5 rounded bg-[#002e79] hover:bg-[#00225c] text-white">Save</button>
            </div>
        </div>
    </div>


    <!-- ==================== FARMER APP SETTINGS MODALS ==================== -->

    <!-- Modal: Show Advance/Loan Interest Rate in Farmer App (Matching Screenshot 5) -->
    <div x-show="modal === 'showAdvanceInterestRateModal'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4">
        <div @click.away="modal = null" class="bg-white rounded-lg shadow-xl border border-slate-200 max-w-sm w-full overflow-hidden">
            <div class="px-5 py-3.5 bg-[#002e79] text-white flex items-center justify-between font-bold text-sm">
                <h4>Show Advance/Loan Interest Rate In Farmer App</h4>
                <button type="button" @click="modal = null" class="text-white hover:text-slate-200 text-lg leading-none">&times;</button>
            </div>
            <div class="p-5 space-y-3 text-xs">
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="adv_interest_radio" value="On" x-model="selectedShowAdvanceInterestRate" class="text-[#002e79]">
                    <span>On</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="adv_interest_radio" value="Off" x-model="selectedShowAdvanceInterestRate" class="text-[#002e79]">
                    <span>Off</span>
                </label>
                <p class="text-[11px] text-rose-500 font-semibold pt-1">
                    Set 'On' to display Advance/Loan interest rate in farmer application.
                </p>
            </div>
            <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex justify-end gap-2 text-xs font-bold">
                <button type="button" @click="modal = null" class="px-4 py-1.5 rounded bg-slate-200 hover:bg-slate-300 text-slate-700">Cancel</button>
                <button type="button" @click="saveSetting('show_advance_interest_rate_farmer_app', selectedShowAdvanceInterestRate, 'showAdvanceInterestRateModal')" class="px-5 py-1.5 rounded bg-[#002e79] hover:bg-[#00225c] text-white">Save</button>
            </div>
        </div>
    </div>

    <!-- Modal: Show Rate Chart in Farmer App -->
    <div x-show="modal === 'showRateChartModal'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4">
        <div @click.away="modal = null" class="bg-white rounded-lg shadow-xl border border-slate-200 max-w-sm w-full overflow-hidden">
            <div class="px-5 py-3.5 bg-[#002e79] text-white flex items-center justify-between font-bold text-sm">
                <h4>Show Rate Chart In Farmer App</h4>
                <button type="button" @click="modal = null" class="text-white hover:text-slate-200 text-lg leading-none">&times;</button>
            </div>
            <div class="p-5 space-y-3 text-xs">
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="show_rc_radio" value="On" x-model="selectedShowRateChart" class="text-[#002e79]">
                    <span>On</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="show_rc_radio" value="Off" x-model="selectedShowRateChart" class="text-[#002e79]">
                    <span>Off</span>
                </label>
                <p class="text-[11px] text-rose-500 font-semibold pt-1">
                    Set 'On' to show rate chart in farmer application.
                </p>
            </div>
            <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex justify-end gap-2 text-xs font-bold">
                <button type="button" @click="modal = null" class="px-4 py-1.5 rounded bg-slate-200 hover:bg-slate-300 text-slate-700">Cancel</button>
                <button type="button" @click="saveSetting('show_rate_chart_farmer_app', selectedShowRateChart, 'showRateChartModal')" class="px-5 py-1.5 rounded bg-[#002e79] hover:bg-[#00225c] text-white">Save</button>
            </div>
        </div>
    </div>

    <!-- Modal: Show Collection After Invoice Save (Matching Screenshot 6) -->
    <div x-show="modal === 'showCollectionAfterInvoiceSaveModal'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4">
        <div @click.away="modal = null" class="bg-white rounded-lg shadow-xl border border-slate-200 max-w-sm w-full overflow-hidden">
            <div class="px-5 py-3.5 bg-[#002e79] text-white flex items-center justify-between font-bold text-sm">
                <h4>Show Collection After Invoice Save</h4>
                <button type="button" @click="modal = null" class="text-white hover:text-slate-200 text-lg leading-none">&times;</button>
            </div>
            <div class="p-5 space-y-3 text-xs">
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="show_after_inv_radio" value="On" x-model="selectedShowCollectionAfterInvoiceSave" class="text-[#002e79]">
                    <span>On</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="show_after_inv_radio" value="Off" x-model="selectedShowCollectionAfterInvoiceSave" class="text-[#002e79]">
                    <span>Off</span>
                </label>
                <p class="text-[11px] text-rose-500 font-semibold pt-1">
                    Set 'On' to show the collection to farmer after saving the bill.
                </p>
            </div>
            <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex justify-end gap-2 text-xs font-bold">
                <button type="button" @click="modal = null" class="px-4 py-1.5 rounded bg-slate-200 hover:bg-slate-300 text-slate-700">Cancel</button>
                <button type="button" @click="saveSetting('show_collection_after_invoice_save', selectedShowCollectionAfterInvoiceSave, 'showCollectionAfterInvoiceSaveModal')" class="px-5 py-1.5 rounded bg-[#002e79] hover:bg-[#00225c] text-white">Save</button>
            </div>
        </div>
    </div>

    <!-- Modal: Show Collection After Shift Finish -->
    <div x-show="modal === 'showCollectionAfterShiftFinishModal'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4">
        <div @click.away="modal = null" class="bg-white rounded-lg shadow-xl border border-slate-200 max-w-sm w-full overflow-hidden">
            <div class="px-5 py-3.5 bg-[#002e79] text-white flex items-center justify-between font-bold text-sm">
                <h4>Show Collection After Shift Finish</h4>
                <button type="button" @click="modal = null" class="text-white hover:text-slate-200 text-lg leading-none">&times;</button>
            </div>
            <div class="p-5 space-y-3 text-xs">
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="show_after_shift_radio" value="On" x-model="selectedShowCollectionAfterShiftFinish" class="text-[#002e79]">
                    <span>On</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="show_after_shift_radio" value="Off" x-model="selectedShowCollectionAfterShiftFinish" class="text-[#002e79]">
                    <span>Off</span>
                </label>
                <p class="text-[11px] text-rose-500 font-semibold pt-1">
                    Set 'On' to show collection in farmer application only after the shift collection is finished.
                </p>
            </div>
            <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex justify-end gap-2 text-xs font-bold">
                <button type="button" @click="modal = null" class="px-4 py-1.5 rounded bg-slate-200 hover:bg-slate-300 text-slate-700">Cancel</button>
                <button type="button" @click="saveSetting('show_collection_after_shift_finish', selectedShowCollectionAfterShiftFinish, 'showCollectionAfterShiftFinishModal')" class="px-5 py-1.5 rounded bg-[#002e79] hover:bg-[#00225c] text-white">Save</button>
            </div>
        </div>
    </div>

    <!-- Modal: Hide Collection Rate (Matching Screenshot 7) -->
    <div x-show="modal === 'hideCollectionRateModal'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4">
        <div @click.away="modal = null" class="bg-white rounded-lg shadow-xl border border-slate-200 max-w-sm w-full overflow-hidden">
            <div class="px-5 py-3.5 bg-[#002e79] text-white flex items-center justify-between font-bold text-sm">
                <h4>Hide Collection Rate</h4>
                <button type="button" @click="modal = null" class="text-white hover:text-slate-200 text-lg leading-none">&times;</button>
            </div>
            <div class="p-5 space-y-3 text-xs">
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="hide_rate_radio" value="On" x-model="selectedHideCollectionRate" class="text-[#002e79]">
                    <span>On</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="hide_rate_radio" value="Off" x-model="selectedHideCollectionRate" class="text-[#002e79]">
                    <span>Off</span>
                </label>
                <p class="text-[11px] text-rose-500 font-semibold pt-1">
                    Set 'On' to hide collection rate in farmer application.
                </p>
            </div>
            <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex justify-end gap-2 text-xs font-bold">
                <button type="button" @click="modal = null" class="px-4 py-1.5 rounded bg-slate-200 hover:bg-slate-300 text-slate-700">Cancel</button>
                <button type="button" @click="saveSetting('hide_collection_rate_farmer_app', selectedHideCollectionRate, 'hideCollectionRateModal')" class="px-5 py-1.5 rounded bg-[#002e79] hover:bg-[#00225c] text-white">Save</button>
            </div>
        </div>
    </div>

    <!-- ==================== MILK SALE SETTINGS MODALS ==================== -->

    <!-- Modal: Billing Period (Milk Sale) -->
    <div x-show="modal === 'milkSaleBillingPeriodModal'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4">
        <div @click.away="modal = null" class="bg-white rounded-lg shadow-xl border border-slate-200 max-w-sm w-full overflow-hidden">
            <div class="px-5 py-3.5 bg-[#002e79] text-white flex items-center justify-between font-bold text-sm">
                <h4>Billing Period</h4>
                <button type="button" @click="modal = null" class="text-white hover:text-slate-200 text-lg leading-none">&times;</button>
            </div>
            <div class="p-5 space-y-2.5 text-xs max-h-72 overflow-y-auto">
                <template x-for="p in milkSaleBillingPeriodOptions" :key="p">
                    <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                        <input type="radio" name="milk_sale_period_radio" :value="p" x-model="selectedMilkSaleBillingPeriod" class="text-[#002e79]">
                        <span x-text="p"></span>
                    </label>
                </template>
            </div>
            <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex justify-end gap-2 text-xs font-bold">
                <button type="button" @click="modal = null" class="px-4 py-1.5 rounded bg-slate-200 hover:bg-slate-300 text-slate-700">Cancel</button>
                <button type="button" @click="saveSetting('milk_sale_billing_period', selectedMilkSaleBillingPeriod, 'milkSaleBillingPeriodModal')" class="px-5 py-1.5 rounded bg-[#002e79] hover:bg-[#00225c] text-white">Save</button>
            </div>
        </div>
    </div>

    <!-- Modal: Milk Sale Bill Print Setting -->
    <div x-show="modal === 'milkSalePrintModal'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4">
        <div @click.away="modal = null" class="bg-white rounded-lg shadow-xl border border-slate-200 max-w-md w-full overflow-hidden">
            <div class="px-5 py-3.5 bg-[#002e79] text-white flex items-center justify-between font-bold text-sm">
                <h4>Milk Sale Bill Print Setting</h4>
                <button type="button" @click="modal = null" class="text-white hover:text-slate-200 text-lg leading-none">&times;</button>
            </div>
            <div class="p-5 space-y-3.5 text-xs">
                <div class="flex items-center justify-between">
                    <span class="font-semibold text-slate-700">Print Language</span>
                    <select x-model="milkSalePrintData.language" class="w-40 px-2.5 py-1 border border-slate-200 rounded text-xs">
                        <option value="English">English</option>
                        <option value="Hindi">Hindi</option>
                    </select>
                </div>

                <div class="flex items-center justify-between">
                    <span class="font-semibold text-slate-700">Number in language</span>
                    <select x-model="milkSalePrintData.number_in_language" class="w-40 px-2.5 py-1 border border-slate-200 rounded text-xs">
                        <option value="On">On</option>
                        <option value="Off">Off</option>
                    </select>
                </div>

                <div class="flex items-center justify-between">
                    <span class="font-semibold text-slate-700">Printer</span>
                    <select x-model="milkSalePrintData.printer" class="w-40 px-2.5 py-1 border border-slate-200 rounded text-xs">
                        <option value="Laser">Laser</option>
                        <option value="Thermal">Thermal</option>
                    </select>
                </div>

                <div class="flex items-center justify-between">
                    <span class="font-semibold text-slate-700">Print Format</span>
                    <div class="flex items-center gap-4">
                        <label class="flex items-center gap-1.5 cursor-pointer">
                            <input type="radio" value="Format-1" x-model="milkSalePrintData.format" class="text-[#002e79]">
                            <span>Format-1</span>
                        </label>
                        <label class="flex items-center gap-1.5 cursor-pointer">
                            <input type="radio" value="Format-2" x-model="milkSalePrintData.format" class="text-[#002e79]">
                            <span>Format-2</span>
                        </label>
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Note</label>
                    <input type="text" x-model="milkSalePrintData.note" placeholder="Enter Note" class="w-full px-3 py-1.5 border border-slate-200 rounded text-xs">
                </div>
            </div>
            <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex justify-end gap-2 text-xs font-bold">
                <button type="button" @click="modal = null" class="px-4 py-1.5 rounded bg-slate-200 hover:bg-slate-300 text-slate-700">Cancel</button>
                <button type="button" @click="saveMilkSalePrintSetting()" class="px-5 py-1.5 rounded bg-[#002e79] hover:bg-[#00225c] text-white">Save</button>
            </div>
        </div>
    </div>


    <!-- ==================== OTHER SETTINGS MODALS ==================== -->

    <!-- Modal: Bank Details (Other Settings) -->
    <div x-show="modal === 'otherBankDetailsModal'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4">
        <div @click.away="modal = null" class="bg-white rounded-lg shadow-xl border border-slate-200 max-w-sm w-full overflow-hidden">
            <div class="px-5 py-3.5 bg-[#002e79] text-white flex items-center justify-between font-bold text-sm">
                <h4>Bank Details</h4>
                <button type="button" @click="modal = null" class="text-white hover:text-slate-200 text-lg leading-none">&times;</button>
            </div>
            <div class="p-5 space-y-3 text-xs">
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="bank_det_radio" value="On" x-model="selectedOtherBankDetails" class="text-[#002e79]">
                    <span>On</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="bank_det_radio" value="Off" x-model="selectedOtherBankDetails" class="text-[#002e79]">
                    <span>Off</span>
                </label>
            </div>
            <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex justify-end gap-2 text-xs font-bold">
                <button type="button" @click="modal = null" class="px-4 py-1.5 rounded bg-slate-200 hover:bg-slate-300 text-slate-700">Cancel</button>
                <button type="button" @click="saveSetting('other_bank_details', selectedOtherBankDetails, 'otherBankDetailsModal')" class="px-5 py-1.5 rounded bg-[#002e79] hover:bg-[#00225c] text-white">Save</button>
            </div>
        </div>
    </div>

    <!-- Modal: Weighing Scale Format (Other Settings) -->
    <div x-show="modal === 'weighingScaleModal'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4">
        <div @click.away="modal = null" class="bg-white rounded-lg shadow-xl border border-slate-200 max-w-sm w-full overflow-hidden">
            <div class="px-5 py-3.5 bg-[#002e79] text-white flex items-center justify-between font-bold text-sm">
                <h4>Weighing Scale Format</h4>
                <button type="button" @click="modal = null" class="text-white hover:text-slate-200 text-lg leading-none">&times;</button>
            </div>
            <div class="p-5 space-y-3 text-xs">
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="ws_format_radio" value="As per Weighing Scale" x-model="selectedWeighingScaleFormat" class="text-[#002e79]">
                    <span>As per Weighing Scale</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="ws_format_radio" value="Zero digit (00)" x-model="selectedWeighingScaleFormat" class="text-[#002e79]">
                    <span>Zero digit (00)</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="ws_format_radio" value="One digit (00.0)" x-model="selectedWeighingScaleFormat" class="text-[#002e79]">
                    <span>One digit (00.0)</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="ws_format_radio" value="Two digit (00.00)" x-model="selectedWeighingScaleFormat" class="text-[#002e79]">
                    <span>Two digit (00.00)</span>
                </label>
                <p class="text-[11px] text-rose-500 font-semibold pt-1">
                    This option is applicable only if Auto/Online input from weighing scale is in use
                </p>
            </div>
            <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex justify-end gap-2 text-xs font-bold">
                <button type="button" @click="modal = null" class="px-4 py-1.5 rounded bg-slate-200 hover:bg-slate-300 text-slate-700">Cancel</button>
                <button type="button" @click="saveSetting('weighing_scale_format', selectedWeighingScaleFormat, 'weighingScaleModal')" class="px-5 py-1.5 rounded bg-[#002e79] hover:bg-[#00225c] text-white">Save</button>
            </div>
        </div>
    </div>

    <!-- Modal: CLR/Lacto Format (Other Settings) -->
    <div x-show="modal === 'clrLactoModal'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4">
        <div @click.away="modal = null" class="bg-white rounded-lg shadow-xl border border-slate-200 max-w-sm w-full overflow-hidden">
            <div class="px-5 py-3.5 bg-[#002e79] text-white flex items-center justify-between font-bold text-sm">
                <h4>CLR/Lacto Format</h4>
                <button type="button" @click="modal = null" class="text-white hover:text-slate-200 text-lg leading-none">&times;</button>
            </div>
            <div class="p-5 space-y-3 text-xs">
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="clr_lacto_radio" value="As per analyser" x-model="selectedClrLactoFormat" class="text-[#002e79]">
                    <span>As per analyser</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="clr_lacto_radio" value="One digit(00)" x-model="selectedClrLactoFormat" class="text-[#002e79]">
                    <span>One digit(00)</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="clr_lacto_radio" value="Step (00.5)" x-model="selectedClrLactoFormat" class="text-[#002e79]">
                    <span>Step (00.5)</span>
                </label>
                <p class="text-[11px] text-rose-500 font-semibold pt-1">
                    This option is applicable only if Auto/Online input from Milk Analyzer is in use
                </p>
            </div>
            <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex justify-end gap-2 text-xs font-bold">
                <button type="button" @click="modal = null" class="px-4 py-1.5 rounded bg-slate-200 hover:bg-slate-300 text-slate-700">Cancel</button>
                <button type="button" @click="saveSetting('clr_lacto_format', selectedClrLactoFormat, 'clrLactoModal')" class="px-5 py-1.5 rounded bg-[#002e79] hover:bg-[#00225c] text-white">Save</button>
            </div>
        </div>
    </div>

    <!-- Modal: Contact Details (Other Settings) -->
    <div x-show="modal === 'contactDetailsModal'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4">
        <div @click.away="modal = null" class="bg-white rounded-lg shadow-xl border border-slate-200 max-w-sm w-full overflow-hidden">
            <div class="px-5 py-3.5 bg-[#002e79] text-white flex items-center justify-between font-bold text-sm">
                <h4>Contact Details</h4>
                <button type="button" @click="modal = null" class="text-white hover:text-slate-200 text-lg leading-none">&times;</button>
            </div>
            <div class="p-5 space-y-3.5 text-xs">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Name <span class="text-rose-500">*</span></label>
                    <input type="text" x-model="contactDetailsData.name" class="w-full px-3 py-1.5 border border-slate-200 rounded text-xs" placeholder="Owner Name">
                    <p class="text-[10px] text-rose-500 mt-0.5">this field should not be empty.</p>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Phone Number <span class="text-rose-500">*</span></label>
                    <input type="text" x-model="contactDetailsData.phone" class="w-full px-3 py-1.5 border border-slate-200 rounded text-xs" placeholder="Mobile Number">
                    <p class="text-[10px] text-rose-500 mt-0.5">this field should not be empty.</p>
                </div>

                <p class="text-[11px] text-rose-500 leading-tight">
                    Contact information to be printed on invoice print. If left blank, center owner name and mobile number will be printed.
                </p>
            </div>
            <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex justify-end gap-2 text-xs font-bold">
                <button type="button" @click="modal = null" class="px-4 py-1.5 rounded bg-slate-200 hover:bg-slate-300 text-slate-700">Cancel</button>
                <button type="button" @click="saveContactDetails()" class="px-5 py-1.5 rounded bg-[#002e79] hover:bg-[#00225c] text-white">Save</button>
            </div>
        </div>
    </div>

    <!-- Modal: Collection Amount Round Off (Collection Settings) -->
    <div x-show="modal === 'collectionRoundingModal'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4">
        <div @click.away="modal = null" class="bg-white rounded-lg shadow-xl border border-slate-200 max-w-sm w-full overflow-hidden">
            <div class="px-5 py-3.5 bg-[#002e79] text-white flex items-center justify-between font-bold text-sm">
                <h4>Collection Amount Round Off</h4>
                <button type="button" @click="modal = null" class="text-white hover:text-slate-200 text-lg leading-none">&times;</button>
            </div>
            <div class="p-5 space-y-3 text-xs">
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="collection_rounding_radio" value="None" x-model="selectedCollectionAmountRounding" class="text-[#002e79]">
                    <span>None (Exact Paise)</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="collection_rounding_radio" value="Round" x-model="selectedCollectionAmountRounding" class="text-[#002e79]">
                    <span>Round (Nearest Rupee)</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="collection_rounding_radio" value="Round Up" x-model="selectedCollectionAmountRounding" class="text-[#002e79]">
                    <span>Round Up</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="collection_rounding_radio" value="Round Down" x-model="selectedCollectionAmountRounding" class="text-[#002e79]">
                    <span>Round Down</span>
                </label>
                <div class="text-[10px] text-slate-500 leading-tight pt-1 border-t border-slate-100">
                    <p class="font-semibold text-slate-600 mb-0.5">Examples:</p>
                    <p>None: 100.87 &rarr; 100.87</p>
                    <p>Round: 100.49 &rarr; 100.00, 100.50 &rarr; 101.00</p>
                    <p>Round Up: 100.01 &rarr; 101.00</p>
                    <p>Round Down: 100.99 &rarr; 100.00</p>
                </div>
            </div>
            <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex justify-end gap-2 text-xs font-bold">
                <button type="button" @click="modal = null" class="px-4 py-1.5 rounded bg-slate-200 hover:bg-slate-300 text-slate-700">Cancel</button>
                <button type="button" @click="saveSetting('collection_amount_rounding', selectedCollectionAmountRounding, 'collectionRoundingModal')" class="px-5 py-1.5 rounded bg-[#002e79] hover:bg-[#00225c] text-white">Save</button>
            </div>
        </div>
    </div>

    <!-- Modal: FAT Format (Other Settings) -->
    <div x-show="modal === 'fatFormatModal'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4">
        <div @click.away="modal = null" class="bg-white rounded-lg shadow-xl border border-slate-200 max-w-sm w-full overflow-hidden">
            <div class="px-5 py-3.5 bg-[#002e79] text-white flex items-center justify-between font-bold text-sm">
                <h4>FAT Format</h4>
                <button type="button" @click="modal = null" class="text-white hover:text-slate-200 text-lg leading-none">&times;</button>
            </div>
            <div class="p-5 space-y-3 text-xs">
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="fat_format_radio" value="Round Down" x-model="selectedFatFormat" class="text-[#002e79]">
                    <span>Round Down</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="fat_format_radio" value="Round Up" x-model="selectedFatFormat" class="text-[#002e79]">
                    <span>Round Up</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="fat_format_radio" value="Round" x-model="selectedFatFormat" class="text-[#002e79]">
                    <span>Round</span>
                </label>
                <p class="text-[11px] text-rose-500 font-semibold pt-1">
                    This option is applicable only if Auto/Online input from Milk Analyzer is in use
                </p>
                <div class="text-[10px] text-slate-500 leading-tight">
                    <p>Examples:</p>
                    <p>Round Up: 5.51 -> 5.6</p>
                    <p>Round Down: 5.59 -> 5.5</p>
                    <p>Round: 5.51 -> 5.5, 5.55 -> 5.6</p>
                </div>
            </div>
            <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex justify-end gap-2 text-xs font-bold">
                <button type="button" @click="modal = null" class="px-4 py-1.5 rounded bg-slate-200 hover:bg-slate-300 text-slate-700">Cancel</button>
                <button type="button" @click="saveSetting('fat_format', selectedFatFormat, 'fatFormatModal')" class="px-5 py-1.5 rounded bg-[#002e79] hover:bg-[#00225c] text-white">Save</button>
            </div>
        </div>
    </div>

    <!-- Modal: SNF Format (Other Settings) -->
    <div x-show="modal === 'snfFormatModal'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4">
        <div @click.away="modal = null" class="bg-white rounded-lg shadow-xl border border-slate-200 max-w-sm w-full overflow-hidden">
            <div class="px-5 py-3.5 bg-[#002e79] text-white flex items-center justify-between font-bold text-sm">
                <h4>SNF Format</h4>
                <button type="button" @click="modal = null" class="text-white hover:text-slate-200 text-lg leading-none">&times;</button>
            </div>
            <div class="p-5 space-y-3 text-xs">
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="snf_format_radio" value="Round Down" x-model="selectedSnfFormat" class="text-[#002e79]">
                    <span>Round Down</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="snf_format_radio" value="Round Up" x-model="selectedSnfFormat" class="text-[#002e79]">
                    <span>Round Up</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="snf_format_radio" value="Round" x-model="selectedSnfFormat" class="text-[#002e79]">
                    <span>Round</span>
                </label>
                <p class="text-[11px] text-rose-500 font-semibold pt-1">
                    This option is applicable only if Auto/Online input from Milk Analyzer is in use
                </p>
                <div class="text-[10px] text-slate-500 leading-tight">
                    <p>Examples:</p>
                    <p>Round Up: 5.51 -> 5.6</p>
                    <p>Round Down: 5.59 -> 5.5</p>
                    <p>Round: 5.51 -> 5.5, 5.55 -> 5.6</p>
                </div>
            </div>
            <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex justify-end gap-2 text-xs font-bold">
                <button type="button" @click="modal = null" class="px-4 py-1.5 rounded bg-slate-200 hover:bg-slate-300 text-slate-700">Cancel</button>
                <button type="button" @click="saveSetting('snf_format', selectedSnfFormat, 'snfFormatModal')" class="px-5 py-1.5 rounded bg-[#002e79] hover:bg-[#00225c] text-white">Save</button>
            </div>
        </div>
    </div>

    <!-- Modal: Computer Login (Other Settings) -->
    <div x-show="modal === 'computerLoginModal'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4">
        <div @click.away="modal = null" class="bg-white rounded-lg shadow-xl border border-slate-200 max-w-sm w-full overflow-hidden">
            <div class="px-5 py-3.5 bg-[#002e79] text-white flex items-center justify-between font-bold text-sm">
                <h4>Computer Login</h4>
                <button type="button" @click="modal = null" class="text-white hover:text-slate-200 text-lg leading-none">&times;</button>
            </div>
            <div class="p-5 space-y-3 text-xs">
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="comp_login_radio" value="On" x-model="selectedComputerLogin" class="text-[#002e79]">
                    <span>On</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer text-slate-700">
                    <input type="radio" name="comp_login_radio" value="Off" x-model="selectedComputerLogin" class="text-[#002e79]">
                    <span>Off</span>
                </label>
            </div>
            <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex justify-end gap-2 text-xs font-bold">
                <button type="button" @click="modal = null" class="px-4 py-1.5 rounded bg-slate-200 hover:bg-slate-300 text-slate-700">Cancel</button>
                <button type="button" @click="saveSetting('computer_login', selectedComputerLogin, 'computerLoginModal')" class="px-5 py-1.5 rounded bg-[#002e79] hover:bg-[#00225c] text-white">Save</button>
            </div>
        </div>
    </div>

    <!-- Modal: Center Logo (Other Settings) -->
    <div x-show="modal === 'centerLogoModal'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4">
        <div @click.away="modal = null" class="bg-white rounded-lg shadow-xl border border-slate-200 max-w-sm w-full overflow-hidden">
            <div class="px-5 py-3.5 bg-[#002e79] text-white flex items-center justify-between font-bold text-sm">
                <h4>Center Logo</h4>
                <button type="button" @click="modal = null" class="text-white hover:text-slate-200 text-lg leading-none">&times;</button>
            </div>
            <div class="p-6 space-y-4 text-xs text-center">
                <label class="block w-32 h-32 mx-auto border-2 border-dashed border-slate-300 rounded-lg flex flex-col items-center justify-center bg-slate-50 text-slate-400 cursor-pointer hover:border-[#002e79] overflow-hidden p-2">
                    <img :src="centerLogoPreview || centerLogoUrl" alt="Center Logo" class="max-h-full max-w-full object-contain">
                    <input type="file" accept="image/png,image/jpeg,image/webp,image/gif" class="hidden" @change="onCenterLogoSelected($event)">
                </label>
                <p class="text-[11px] text-slate-500">Click above box to choose PNG/JPG logo (max 2MB)</p>
                <p class="text-[11px] text-rose-500 font-semibold">
                    This logo will be printed on Bill, Invoice &amp; Receipt (Default: SmartDairyWala)
                </p>
            </div>
            <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex items-center justify-between gap-2 text-xs font-bold">
                <button type="button" @click="resetCenterLogo()" class="px-3 py-1.5 rounded bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200">Use Default</button>
                <div class="flex items-center gap-2">
                    <button type="button" @click="modal = null" class="px-4 py-1.5 rounded bg-slate-200 hover:bg-slate-300 text-slate-700">Cancel</button>
                    <button type="button" @click="uploadCenterLogo()" :disabled="uploadingLogo" class="px-5 py-1.5 rounded bg-[#002e79] hover:bg-[#00225c] text-white disabled:opacity-50">
                        <span x-text="uploadingLogo ? 'Uploading...' : 'Save'"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal: Annual Bonus Print Setting (Other Settings) -->
    <div x-show="modal === 'annualBonusPrintModal'" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4">
        <div @click.away="modal = null" class="bg-white rounded-lg shadow-xl border border-slate-200 max-w-2xl w-full overflow-hidden">
            <div class="px-5 py-3.5 bg-[#002e79] text-white flex items-center justify-between font-bold text-sm">
                <h4>Annual Bonus Print Setting</h4>
                <button type="button" @click="modal = null" class="text-white hover:text-slate-200 text-lg leading-none">&times;</button>
            </div>
            <div class="p-6 space-y-3.5 text-xs max-h-[75vh] overflow-y-auto">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="space-y-3">
                        <div class="grid grid-cols-2 items-center gap-2">
                            <span class="font-semibold text-slate-700">Print Language</span>
                            <select x-model="annualBonusData.language" class="w-full px-2.5 py-1 border border-slate-200 rounded text-xs">
                                <option value="English">English</option>
                                <option value="Hindi">Hindi</option>
                            </select>
                        </div>

                        <div class="grid grid-cols-2 items-center gap-2">
                            <span class="font-semibold text-slate-700">Per Paper</span>
                            <select x-model="annualBonusData.per_paper" class="w-full px-2.5 py-1 border border-slate-200 rounded text-xs">
                                <option value="One Bill">One Bill</option>
                                <option value="Two Bill">Two Bill</option>
                            </select>
                        </div>

                        <div class="grid grid-cols-2 items-center gap-2">
                            <span class="font-semibold text-slate-700">Advance Details</span>
                            <select x-model="annualBonusData.advance_details" class="w-full px-2.5 py-1 border border-slate-200 rounded text-xs">
                                <option value="On">On</option>
                                <option value="Off">Off</option>
                            </select>
                        </div>

                        <div class="grid grid-cols-2 items-center gap-2">
                            <span class="font-semibold text-slate-700">Previous Date</span>
                            <select x-model="annualBonusData.previous_date" class="w-full px-2.5 py-1 border border-slate-200 rounded text-xs">
                                <option value="On">On</option>
                                <option value="Off">Off</option>
                            </select>
                        </div>

                        <div class="grid grid-cols-2 items-center gap-2">
                            <span class="font-semibold text-slate-700">Previous Upcoming Balance</span>
                            <select x-model="annualBonusData.previous_upcoming_balance" class="w-full px-2.5 py-1 border border-slate-200 rounded text-xs">
                                <option value="On">On</option>
                                <option value="Off">Off</option>
                            </select>
                        </div>
                    </div>

                    <div class="space-y-3">
                        <div class="grid grid-cols-2 items-center gap-2">
                            <span class="font-semibold text-slate-700">Amount Column</span>
                            <select x-model="annualBonusData.amount_column" class="w-full px-2.5 py-1 border border-slate-200 rounded text-xs">
                                <option value="On">On</option>
                                <option value="Off">Off</option>
                            </select>
                        </div>

                        <div class="grid grid-cols-2 items-center gap-2">
                            <span class="font-semibold text-slate-700">Return Details</span>
                            <select x-model="annualBonusData.return_details" class="w-full px-2.5 py-1 border border-slate-200 rounded text-xs">
                                <option value="On">On</option>
                                <option value="Off">Off</option>
                            </select>
                        </div>

                        <div class="grid grid-cols-2 items-center gap-2">
                            <span class="font-semibold text-slate-700">Details Order By</span>
                            <select x-model="annualBonusData.order_by" class="w-full px-2.5 py-1 border border-slate-200 rounded text-xs">
                                <option value="Order By Date - Descending">Order By Date - Descending</option>
                                <option value="Order By Date - Ascending">Order By Date - Ascending</option>
                            </select>
                        </div>

                        <div class="grid grid-cols-2 items-center gap-2">
                            <span class="font-semibold text-slate-700">Bill Note</span>
                            <input type="text" x-model="annualBonusData.bill_note" class="w-full px-2.5 py-1 border border-slate-200 rounded text-xs" placeholder="Enter Greeting">
                        </div>
                    </div>
                </div>
            </div>
            <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex justify-end gap-2 text-xs font-bold">
                <button type="button" @click="modal = null" class="px-4 py-1.5 rounded bg-slate-200 hover:bg-slate-300 text-slate-700">Cancel</button>
                <button type="button" @click="saveAnnualBonusSetting()" class="px-5 py-1.5 rounded bg-[#002e79] hover:bg-[#00225c] text-white">Save</button>
            </div>
        </div>
    </div>

    <!-- Modal 12: Add Center User -->
    <div x-show="showAddUserModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-xs p-4">
        <div @click.away="showAddUserModal = false" class="bg-white rounded-lg shadow-xl border border-slate-200 max-w-md w-full overflow-hidden">
            <div class="px-5 py-3.5 bg-[#002e79] text-white flex items-center justify-between font-bold text-sm">
                <h4>Add Center User</h4>
                <button type="button" @click="showAddUserModal = false" class="text-white hover:text-slate-200 text-lg leading-none">&times;</button>
            </div>
            <form action="{{ route('settings.center-information.add-user') }}" method="POST" class="p-5 space-y-3 text-xs">
                @csrf
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Full Name *</label>
                    <input type="text" name="name" required class="w-full px-3 py-1.5 border border-slate-200 rounded text-xs" placeholder="e.g. Ramesh Sharma">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Mobile Number *</label>
                    <input type="text" name="mobile" required class="w-full px-3 py-1.5 border border-slate-200 rounded text-xs" placeholder="10-digit mobile number">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">User Role *</label>
                    <select name="role" required class="w-full px-3 py-1.5 border border-slate-200 rounded text-xs">
                        <option value="collection_operator">Operator</option>
                        <option value="collection_manager">Manager</option>
                        <option value="dairy_admin">Owner</option>
                        <option value="accountant">Accountant</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Password (Optional)</label>
                    <input type="password" name="password" class="w-full px-3 py-1.5 border border-slate-200 rounded text-xs" placeholder="Default: 123456">
                </div>
                <div class="pt-3 flex justify-end gap-2 font-bold">
                    <button type="button" @click="showAddUserModal = false" class="px-4 py-1.5 rounded bg-slate-200 text-slate-700 hover:bg-slate-300">Cancel</button>
                    <button type="submit" class="px-5 py-1.5 rounded bg-[#002e79] hover:bg-[#00225c] text-white">Add User</button>
                </div>
            </form>
        </div>
    </div>

    <!-- 1. Edit Center Details Modal (Matching Image 1) -->
    <div x-show="showEditCenterModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" @click="showEditCenterModal = false"></div>
        <div class="bg-white rounded-lg shadow-2xl max-w-2xl w-full overflow-hidden text-xs relative z-10" @click.stop>
            <div class="bg-[#dbeafe] text-slate-800 px-5 py-3 flex items-center justify-between font-bold text-sm border-b border-slate-200">
                <span>Edit Center Details</span>
                <button type="button" @click="showEditCenterModal = false" class="text-slate-600 hover:text-slate-900 text-xl font-bold leading-none cursor-pointer">&times;</button>
            </div>
            <form @submit.prevent="saveCenterDetails()" class="p-5 space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Left Column -->
                    <div class="space-y-3">
                        <div>
                            <label class="block text-slate-700 font-semibold mb-1">Unique Id</label>
                            <input type="text" x-model="centerDetailsData.unique_id" readonly disabled class="w-full px-3 py-2 border border-slate-300 rounded bg-[#cfd8dc]/60 text-slate-700 font-mono font-semibold cursor-not-allowed">
                        </div>
                        <div>
                            <label class="block text-slate-700 font-semibold mb-1">Center Name (mother tongue)</label>
                            <input type="text" x-model="centerDetailsData.name_mother_tongue" class="w-full px-3 py-2 border border-slate-300 rounded focus:border-[#002e79] focus:ring-1 focus:ring-[#002e79] outline-none">
                        </div>
                        <div>
                            <label class="block text-slate-700 font-semibold mb-1">Center Name (English)</label>
                            <input type="text" x-model="centerDetailsData.name_english" class="w-full px-3 py-2 border border-slate-300 rounded focus:border-[#002e79] focus:ring-1 focus:ring-[#002e79] outline-none">
                        </div>
                        <div>
                            <label class="block text-slate-700 font-semibold mb-1">Vehicle Route</label>
                            <div class="relative">
                                <select x-model="centerDetailsData.vehicle_route" class="w-full px-3 py-2 border-2 border-[#002e79] rounded bg-white text-slate-800 font-medium focus:outline-none appearance-none pr-8">
                                    <option value="-">-</option>
                                    @if(isset($routes))
                                        @foreach($routes as $rt)
                                            <option value="{{ $rt->name }}">{{ $rt->name }} ({{ $rt->code }})</option>
                                        @endforeach
                                    @endif
                                </select>
                                <div class="absolute right-2 top-2.5 flex items-center gap-1 pointer-events-none text-slate-400">
                                    <span class="text-xs">&times;</span>
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </div>
                            </div>
                        </div>
                        <div>
                            <label class="block text-slate-700 font-semibold mb-1">Block</label>
                            <div class="relative">
                                <input type="text" x-model="centerDetailsData.block" placeholder="-" class="w-full px-3 py-2 border border-slate-300 rounded focus:border-[#002e79] outline-none pr-8">
                                <div class="absolute right-2 top-2.5 flex items-center gap-1 pointer-events-none text-slate-400">
                                    <span class="text-xs">&times;</span>
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </div>
                            </div>
                        </div>
                        <div>
                            <label class="block text-slate-700 font-semibold mb-1">Status</label>
                            <select x-model="centerDetailsData.status" class="w-full px-3 py-2 border border-slate-300 rounded bg-white text-slate-800 focus:border-[#002e79] outline-none">
                                <option value="Active">Active</option>
                                <option value="Inactive">Inactive</option>
                            </select>
                        </div>
                    </div>

                    <!-- Right Column -->
                    <div class="space-y-3">
                        <div>
                            <label class="block text-slate-700 font-semibold mb-1">Village</label>
                            <input type="text" x-model="centerDetailsData.village" class="w-full px-3 py-2 border border-slate-300 rounded focus:border-[#002e79] outline-none">
                        </div>
                        <div>
                            <label class="block text-slate-700 font-semibold mb-1">Taluka</label>
                            <input type="text" x-model="centerDetailsData.taluka" class="w-full px-3 py-2 border border-slate-300 rounded focus:border-[#002e79] outline-none">
                        </div>
                        <div>
                            <label class="block text-slate-700 font-semibold mb-1">District</label>
                            <input type="text" x-model="centerDetailsData.district" class="w-full px-3 py-2 border border-slate-300 rounded focus:border-[#002e79] outline-none">
                        </div>
                        <div>
                            <label class="block text-slate-700 font-semibold mb-1">State</label>
                            <select x-model="centerDetailsData.state" class="w-full px-3 py-2 border border-slate-300 rounded bg-white text-slate-800 focus:border-[#002e79] outline-none">
                                <option value="Madhya Pradesh">Madhya Pradesh</option>
                                <option value="Maharashtra">Maharashtra</option>
                                <option value="Gujarat">Gujarat</option>
                                <option value="Rajasthan">Rajasthan</option>
                                <option value="Uttar Pradesh">Uttar Pradesh</option>
                                <option value="Punjab">Punjab</option>
                                <option value="Haryana">Haryana</option>
                                <option value="Bihar">Bihar</option>
                                <option value="Karnataka">Karnataka</option>
                                <option value="Delhi">Delhi</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-slate-700 font-semibold mb-1">Address (mother tongue)</label>
                            <input type="text" x-model="centerDetailsData.address_mother_tongue" class="w-full px-3 py-2 border border-slate-300 rounded focus:border-[#002e79] outline-none">
                        </div>
                    </div>
                </div>

                <!-- Footer Buttons matching Image 1 -->
                <div class="pt-4 flex justify-end gap-3 border-t border-slate-100">
                    <button type="button" @click="showEditCenterModal = false" class="px-6 py-2 rounded bg-[#cfd8dc] text-slate-700 hover:bg-[#b0bec5] font-semibold text-xs transition">Cancel</button>
                    <button type="submit" class="px-7 py-2 rounded bg-[#002e79] hover:bg-[#00225c] text-white font-semibold text-xs shadow-xs transition">Save</button>
                </div>
            </form>
        </div>
    </div>

    <!-- 9. Billing Info Edit Modal (Matching Image 5) -->
    <div x-show="showEditBillingModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" @click="showEditBillingModal = false"></div>
        <div class="bg-white rounded-lg shadow-2xl max-w-lg w-full overflow-hidden text-xs relative z-10" @click.stop>
            <div class="bg-[#dbeafe] text-slate-800 px-5 py-3 flex items-center justify-between font-bold text-sm border-b border-slate-200">
                <span>Billing Info Edit</span>
                <button type="button" @click="showEditBillingModal = false" class="text-slate-600 hover:text-slate-900 text-xl font-bold leading-none cursor-pointer">&times;</button>
            </div>
            <form @submit.prevent="saveBillingInfo()" class="p-5 space-y-3">
                <div class="grid grid-cols-4 items-center gap-3">
                    <label class="font-semibold text-slate-700 col-span-1">Name:</label>
                    <input type="text" x-model="billingInfoData.name" required class="col-span-3 px-3 py-1.5 border border-slate-300 rounded uppercase font-semibold focus:border-[#002e79] outline-none">
                </div>
                <div class="grid grid-cols-4 items-center gap-3">
                    <label class="font-semibold text-slate-700 col-span-1">Address:</label>
                    <input type="text" x-model="billingInfoData.address" class="col-span-3 px-3 py-1.5 border border-slate-300 rounded focus:border-[#002e79] outline-none">
                </div>
                <div class="grid grid-cols-4 items-center gap-3">
                    <label class="font-semibold text-slate-700 col-span-1">Pincode:</label>
                    <input type="text" x-model="billingInfoData.pincode" class="col-span-3 px-3 py-1.5 border border-slate-300 rounded focus:border-[#002e79] outline-none">
                </div>
                <div class="grid grid-cols-4 items-center gap-3">
                    <label class="font-semibold text-slate-700 col-span-1">Phone:</label>
                    <input type="text" x-model="billingInfoData.phone" class="col-span-3 px-3 py-1.5 border border-slate-300 rounded focus:border-[#002e79] outline-none">
                </div>
                <div class="grid grid-cols-4 items-center gap-3">
                    <label class="font-semibold text-slate-700 col-span-1">Email:</label>
                    <input type="email" x-model="billingInfoData.email" class="col-span-3 px-3 py-1.5 border border-slate-300 rounded focus:border-[#002e79] outline-none">
                </div>
                <div class="grid grid-cols-4 items-center gap-3">
                    <label class="font-semibold text-slate-700 col-span-1">GSTIN:</label>
                    <input type="text" x-model="billingInfoData.gstin" class="col-span-3 px-3 py-1.5 border border-slate-300 rounded uppercase font-semibold focus:border-[#002e79] outline-none">
                </div>

                <!-- Footer Buttons Matching Image 5 -->
                <div class="pt-4 flex justify-end gap-3 border-t border-slate-100">
                    <button type="button" @click="showEditBillingModal = false" class="px-6 py-2 rounded bg-[#cfd8dc] text-slate-700 hover:bg-[#b0bec5] font-semibold text-xs transition">Cancel</button>
                    <button type="submit" class="px-7 py-2 rounded bg-[#002e79] hover:bg-[#00225c] text-white font-semibold text-xs shadow-xs transition">Save</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Update Location Modal (Exact Mobile Dairy Style) -->
    <div x-show="showEditLocationModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" @click="showEditLocationModal = false"></div>
        <div class="bg-white rounded-lg shadow-2xl max-w-sm w-full overflow-hidden text-xs relative z-10" @click.stop>
            <div class="bg-[#dbeafe] text-slate-800 px-5 py-3 flex items-center justify-between font-bold text-sm border-b border-slate-200">
                <span>Update Location</span>
                <button type="button" @click="showEditLocationModal = false" class="text-slate-600 hover:text-slate-900 text-xl font-bold leading-none cursor-pointer">&times;</button>
            </div>
            <form @submit.prevent="saveLocationInfo()" class="p-5 space-y-3">
                <div class="space-y-1">
                    <label class="block font-semibold text-slate-700">Latitude</label>
                    <input type="text" x-model="locationInfoData.latitude" required class="w-full px-3 py-1.5 border border-slate-300 rounded font-mono focus:border-[#002e79] outline-none">
                </div>
                <div class="space-y-1">
                    <label class="block font-semibold text-slate-700">Longitude</label>
                    <input type="text" x-model="locationInfoData.longitude" required class="w-full px-3 py-1.5 border border-slate-300 rounded font-mono focus:border-[#002e79] outline-none">
                </div>
                <div class="pt-1">
                    <button type="button" @click="getCurrentLocation()" class="w-full py-1.5 px-3 border border-[#002e79] text-[#002e79] hover:bg-[#dbeafe]/20 rounded font-semibold flex items-center justify-center gap-1.5 cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/></svg>
                        Get Current GPS Location
                    </button>
                </div>
                <div class="pt-4 flex justify-end gap-3 border-t border-slate-100">
                    <button type="button" @click="showEditLocationModal = false" class="px-6 py-2 rounded bg-[#cfd8dc] text-slate-700 hover:bg-[#b0bec5] font-semibold text-xs cursor-pointer transition">Cancel</button>
                    <button type="submit" class="px-7 py-2 rounded bg-[#002e79] hover:bg-[#00225c] text-white font-semibold text-xs shadow-xs cursor-pointer transition">Save</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Subscription Pay Now Modal (Image 2 - Payment) -->
    <div x-show="showPayNowModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" @click="showPayNowModal = false"></div>
        <div class="bg-white rounded-lg shadow-2xl max-w-md w-full overflow-hidden text-xs relative z-10" @click.stop>
            <div class="bg-[#dbeafe] text-slate-800 px-5 py-3 flex items-center justify-between font-bold text-sm border-b border-slate-200">
                <span>Payment</span>
                <button type="button" @click="showPayNowModal = false" class="text-slate-600 hover:text-slate-900 text-xl font-bold leading-none cursor-pointer">&times;</button>
            </div>
            <div class="p-5 space-y-4">
                <div>
                    <h3 class="text-base font-bold text-[#4338ca] mb-3">Select Subscription</h3>
                    <div class="border border-slate-200 rounded-lg p-4 bg-slate-50/50 space-y-3">
                        <div class="flex items-center justify-between border-b border-slate-200 pb-2.5">
                            <label class="flex items-center gap-2 cursor-pointer font-bold text-slate-800">
                                <input type="checkbox" checked disabled class="w-4 h-4 text-[#002e79] rounded accent-[#002e79]">
                                <span>Advance Plan - One Year - 3200</span>
                            </label>
                            <span class="font-bold text-slate-800 text-sm">₹ 3,200.00</span>
                        </div>
                        <div class="grid grid-cols-2 gap-x-4 gap-y-2 text-slate-700 font-medium text-[11px] pt-1">
                            <div class="flex items-center gap-1.5"><span class="text-emerald-600 font-bold">✓</span> Standard Plan features</div>
                            <div class="flex items-center gap-1.5"><span class="text-emerald-600 font-bold">✓</span> Multiple collection</div>
                            <div class="flex items-center gap-1.5"><span class="text-emerald-600 font-bold">✓</span> Multiple Ratechart</div>
                            <div class="flex items-center gap-1.5"><span class="text-emerald-600 font-bold">✓</span> Ratechart Download</div>
                            <div class="flex items-center gap-1.5"><span class="text-emerald-600 font-bold">✓</span> Milk Rejection</div>
                            <div class="flex items-center gap-1.5"><span class="text-emerald-600 font-bold">✓</span> Can Management</div>
                            <div class="flex items-center gap-1.5"><span class="text-emerald-600 font-bold">✓</span> 200 Active Farmers</div>
                            <div class="flex items-center gap-1.5"><span class="text-emerald-600 font-bold">✓</span> Unlimited InActive Farmers</div>
                            <div class="flex items-center gap-1.5"><span class="text-emerald-600 font-bold">✓</span> Hardware Automation</div>
                        </div>
                    </div>
                </div>

                <div class="pt-3 flex justify-end">
                    <button type="button" @click="processSubscriptionPay()" class="px-8 py-2.5 rounded bg-[#2563eb] hover:bg-[#002e79] text-white font-bold text-xs shadow-xs cursor-pointer transition">
                        Pay Now
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Subscription History Modal (Image 3 - History) -->
    <div x-show="showHistoryModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" @click="showHistoryModal = false"></div>
        <div class="bg-white rounded-lg shadow-2xl max-w-xl w-full overflow-hidden text-xs relative z-10" @click.stop>
            <div class="bg-[#dbeafe] text-slate-800 px-5 py-3 flex items-center justify-between font-bold text-sm border-b border-slate-200">
                <span>History</span>
                <button type="button" @click="showHistoryModal = false" class="text-slate-600 hover:text-slate-900 text-xl font-bold leading-none cursor-pointer">&times;</button>
            </div>
            <div class="p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-bold text-[#4338ca]">Subscription History</h3>
                    <div class="flex items-center gap-2">
                        <span class="text-slate-600 font-medium">Search:</span>
                        <input type="text" x-model="historySearch" class="px-2.5 py-1 border border-slate-300 rounded text-xs focus:border-[#002e79] outline-none">
                    </div>
                </div>

                <div class="overflow-x-auto border border-slate-200 rounded">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 border-b border-slate-200 font-semibold text-slate-700">
                            <tr>
                                <th class="px-3 py-2.5 cursor-pointer select-none">Subscription <span class="text-slate-400">⇅</span></th>
                                <th class="px-3 py-2.5 cursor-pointer select-none">From Date <span class="text-slate-400">⇅</span></th>
                                <th class="px-3 py-2.5 cursor-pointer select-none">To Date <span class="text-slate-400">⇅</span></th>
                                <th class="px-3 py-2.5 cursor-pointer select-none">Transaction Date <span class="text-slate-400">⇅</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            <template x-for="(row, idx) in filteredHistory()" :key="idx">
                                <tr class="hover:bg-slate-50/80">
                                    <td class="px-3 py-2 font-medium" x-text="row.subscription"></td>
                                    <td class="px-3 py-2" x-text="row.from_date"></td>
                                    <td class="px-3 py-2" x-text="row.to_date"></td>
                                    <td class="px-3 py-2" x-text="row.transaction_date"></td>
                                </tr>
                            </template>
                            <tr x-show="filteredHistory().length === 0">
                                <td colspan="4" class="px-3 py-4 text-center text-slate-400">No matching records found</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="flex items-center justify-between pt-1 text-slate-500 text-[11px]">
                    <div>
                        Showing <span x-text="filteredHistory().length > 0 ? 1 : 0"></span> to <span x-text="filteredHistory().length"></span> of <span x-text="subscriptionHistory.length"></span> entries
                    </div>
                    <div class="flex gap-1">
                        <button type="button" class="px-2 py-0.5 border border-slate-200 rounded bg-slate-50 text-slate-400 cursor-not-allowed">Previous</button>
                        <button type="button" class="px-2 py-0.5 border border-[#002e79] rounded bg-[#002e79] text-white font-bold">1</button>
                        <button type="button" class="px-2 py-0.5 border border-slate-200 rounded bg-slate-50 text-slate-400 cursor-not-allowed">Next</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add / Edit Extra Payment Modal (Exact Match to Mobile Dairy Images 1 & 2) -->
    <div x-show="showAddAdditionModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" @click="showAddAdditionModal = false"></div>
        <div class="bg-white rounded-lg shadow-2xl max-w-sm w-full overflow-hidden text-xs relative z-10" @click.stop>
            <!-- Header matching Image 1 & 2 -->
            <div class="bg-[#dbeafe] text-slate-800 px-5 py-3 flex items-center justify-between font-bold text-sm border-b border-slate-200">
                <span x-text="currentAdditionForm.is_edit ? 'Edit Extra Payment' : 'Add Extra Payment'"></span>
                <button type="button" @click="showAddAdditionModal = false" class="text-slate-600 hover:text-slate-900 text-xl font-bold leading-none cursor-pointer">&times;</button>
            </div>

            <form @submit.prevent="saveAdditionForm()" class="p-5 space-y-4">
                <!-- Dropdown Row matching Image 1 & 2 -->
                <div class="flex items-center gap-3">
                    <label class="font-medium text-slate-600 shrink-0 text-xs">Addition Type:</label>
                    <div class="relative flex-1" @click.outside="additionDropdownOpen = false">
                        <button type="button" 
                                @click="additionDropdownOpen = !additionDropdownOpen" 
                                class="w-full flex items-center justify-between px-3 py-1.5 bg-white border-[1.5px] border-[#002e79] rounded text-xs text-left cursor-pointer focus:outline-none focus:ring-1 focus:ring-[#002e79]">
                            <span :class="currentAdditionForm.name ? 'text-slate-800 font-medium' : 'text-slate-600'" 
                                  x-text="currentAdditionForm.name || 'Tap To Select'"></span>
                            <svg class="w-4 h-4 text-slate-600 transition-transform shrink-0" :class="additionDropdownOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>
                        
                        <!-- Floating Dropdown Menu matching Image 2 -->
                        <div x-show="additionDropdownOpen" 
                             x-cloak 
                             class="absolute left-0 right-0 top-full mt-1 bg-white border border-slate-200 rounded shadow-xl z-50 py-1 text-xs max-h-48 overflow-y-auto">
                            <template x-for="opt in availableAdditionTypes" :key="opt">
                                <div @click="selectAdditionType(opt)" 
                                     class="px-3 py-2 text-slate-800 hover:bg-slate-50 cursor-pointer transition flex items-center justify-between"
                                     :class="currentAdditionForm.name === opt ? 'bg-blue-50 text-[#002e79] font-semibold' : ''">
                                    <span x-text="opt"></span>
                                    <span x-show="currentAdditionForm.name === opt" class="text-[#002e79]">✓</span>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                <!-- Fields that appear when a type is chosen -->
                <div x-show="currentAdditionForm.name" class="space-y-3 pt-1 border-t border-slate-100">
                    <div class="flex items-center gap-6">
                        <label class="flex items-center gap-2 cursor-pointer font-semibold text-slate-700">
                            <input type="radio" value="all_farmers" x-model="currentAdditionForm.farmer_type" class="text-[#002e79] focus:ring-[#002e79]">
                            <span>All Farmers</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer font-semibold text-slate-700">
                            <input type="radio" value="farmer_wise" x-model="currentAdditionForm.farmer_type" class="text-[#002e79] focus:ring-[#002e79]">
                            <span>Farmer Wise</span>
                        </label>
                    </div>

                    <div x-show="currentAdditionForm.farmer_type === 'all_farmers'" class="flex items-center gap-3">
                        <label class="font-medium text-slate-600 shrink-0 text-xs">Amount:</label>
                        <input type="number" step="0.01" x-model="currentAdditionForm.amount" class="flex-1 px-3 py-1.5 border border-slate-300 rounded focus:border-[#002e79] outline-none">
                    </div>

                    <div class="p-2.5 bg-slate-50 border border-slate-200 rounded text-slate-600 text-[11px] leading-relaxed">
                        <template x-if="currentAdditionForm.farmer_type === 'all_farmers'">
                            <span>For all farmers <strong class="text-slate-800" x-text="(currentAdditionForm.amount || '0.00') + (currentAdditionForm.unit || '/liter')"></strong> <strong class="text-slate-800" x-text="currentAdditionForm.name"></strong> will be added to the milk amount</span>
                        </template>
                        <template x-if="currentAdditionForm.farmer_type === 'farmer_wise'">
                            <span>For <strong class="text-slate-800" x-text="currentAdditionForm.name"></strong>, extra payment will be specified individually for each farmer</span>
                        </template>
                    </div>
                </div>

                <!-- Footer Buttons matching Image 1 & 2 -->
                <div class="pt-3 flex items-center justify-center gap-4">
                    <button type="button" @click="resetAdditionForm()" class="px-6 py-1.5 rounded bg-[#dce2e6] hover:bg-[#cfd8dc] text-slate-700 font-semibold text-xs transition cursor-pointer">
                        Reset
                    </button>
                    <button type="submit" class="px-7 py-1.5 rounded bg-[#00225c] hover:bg-[#00225c] text-white font-semibold text-xs shadow-xs transition cursor-pointer">
                        Save
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Add / Edit Deduction Modal (Exact Match to Mobile Dairy Images 3 & 4) -->
    <div x-show="showAddDeductionModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" @click="showAddDeductionModal = false"></div>
        <div class="bg-white rounded-lg shadow-2xl max-w-sm w-full overflow-hidden text-xs relative z-10" @click.stop>
            <!-- Header matching Image 3 & 4 -->
            <div class="bg-[#dbeafe] text-slate-800 px-5 py-3 flex items-center justify-between font-bold text-sm border-b border-slate-200">
                <span x-text="currentDeductionForm.is_edit ? 'Edit Deduction' : 'Add Deduction'"></span>
                <button type="button" @click="showAddDeductionModal = false" class="text-slate-600 hover:text-slate-900 text-xl font-bold leading-none cursor-pointer">&times;</button>
            </div>

            <form @submit.prevent="saveDeductionForm()" class="p-5 space-y-4">
                <!-- Dropdown Row matching Image 3 & 4 -->
                <div class="flex items-center gap-3">
                    <label class="font-medium text-slate-600 shrink-0 text-xs">Deduction Type:</label>
                    <div class="relative flex-1" @click.outside="deductionDropdownOpen = false">
                        <button type="button" 
                                @click="deductionDropdownOpen = !deductionDropdownOpen" 
                                class="w-full flex items-center justify-between px-3 py-1.5 bg-white border-[1.5px] border-[#002e79] rounded text-xs text-left cursor-pointer focus:outline-none focus:ring-1 focus:ring-[#002e79]">
                            <span :class="currentDeductionForm.name ? 'text-slate-800 font-medium' : 'text-slate-600'" 
                                  x-text="currentDeductionForm.name || 'Tap To Select'"></span>
                            <svg class="w-4 h-4 text-slate-600 transition-transform shrink-0" :class="deductionDropdownOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>
                        
                        <!-- Floating Dropdown Menu matching Image 3 -->
                        <div x-show="deductionDropdownOpen" 
                             x-cloak 
                             class="absolute left-0 right-0 top-full mt-1 bg-white border border-slate-200 rounded shadow-xl z-50 py-1 text-xs max-h-48 overflow-y-auto">
                            <template x-for="opt in availableDeductionTypes" :key="opt">
                                <div @click="selectDeductionType(opt)" 
                                     class="px-3 py-2 text-slate-800 hover:bg-slate-50 cursor-pointer transition flex items-center justify-between"
                                     :class="currentDeductionForm.name === opt ? 'bg-blue-50 text-[#002e79] font-semibold' : ''">
                                    <span x-text="opt"></span>
                                    <span x-show="currentDeductionForm.name === opt" class="text-[#002e79]">✓</span>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                <!-- Fields that appear when a type is chosen -->
                <div x-show="currentDeductionForm.name" class="space-y-3 pt-1 border-t border-slate-100">
                    <div class="flex items-center gap-6">
                        <label class="flex items-center gap-2 cursor-pointer font-semibold text-slate-700">
                            <input type="radio" value="all_farmers" x-model="currentDeductionForm.farmer_type" class="text-[#002e79] focus:ring-[#002e79]">
                            <span>All Farmers</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer font-semibold text-slate-700">
                            <input type="radio" value="farmer_wise" x-model="currentDeductionForm.farmer_type" class="text-[#002e79] focus:ring-[#002e79]">
                            <span>Farmer Wise</span>
                        </label>
                    </div>

                    <div x-show="currentDeductionForm.farmer_type === 'all_farmers'" class="flex items-center gap-3">
                        <label class="font-medium text-slate-600 shrink-0 text-xs">Amount:</label>
                        <input type="number" step="0.01" x-model="currentDeductionForm.amount" class="flex-1 px-3 py-1.5 border border-slate-300 rounded focus:border-[#002e79] outline-none">
                    </div>

                    <div class="p-2.5 bg-slate-50 border border-slate-200 rounded text-slate-600 text-[11px] leading-relaxed">
                        <template x-if="currentDeductionForm.farmer_type === 'all_farmers'">
                            <span>For all farmers <strong class="text-slate-800" x-text="(currentDeductionForm.amount || '0.00') + (currentDeductionForm.unit || '/liter')"></strong> <strong class="text-slate-800" x-text="currentDeductionForm.name"></strong> will be deducted from the milk amount</span>
                        </template>
                        <template x-if="currentDeductionForm.farmer_type === 'farmer_wise'">
                            <span>For <strong class="text-slate-800" x-text="currentDeductionForm.name"></strong>, deduction will be specified individually for each farmer</span>
                        </template>
                    </div>

                    <!-- Auto Reset Checkbox Matching Image 5 -->
                    <div class="space-y-1 pt-1">
                        <label class="flex items-start gap-2 cursor-pointer text-slate-700">
                            <input type="checkbox" x-model="currentDeductionForm.auto_reset" class="w-4 h-4 mt-0.5 rounded text-[#002e79] focus:ring-[#002e79]">
                            <span class="text-[11px] leading-tight font-medium">I want to automatically set <strong x-text="currentDeductionForm.name"></strong> to 0.00 on the below-mentioned reset date.</span>
                        </label>
                        <p class="text-[10px] text-slate-500 pl-6">Note: The deduction amount will be automatically set to 0.00 on the specified reset date.</p>
                    </div>
                </div>

                <!-- Footer Buttons matching Image 3 & 4 -->
                <div class="pt-3 flex items-center justify-center gap-4">
                    <button type="button" @click="resetDeductionForm()" class="px-6 py-1.5 rounded bg-[#dce2e6] hover:bg-[#cfd8dc] text-slate-700 font-semibold text-xs transition cursor-pointer">
                        Reset
                    </button>
                    <button type="submit" class="px-7 py-1.5 rounded bg-[#00225c] hover:bg-[#00225c] text-white font-semibold text-xs shadow-xs transition cursor-pointer">
                        Save
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>

@push('scripts')
<script>
function centerInformationApp() {
    return {
        mainTab: 'profile',
        activeTab: '{{ $activeTab ?? "collection" }}',
        modal: null,
        showReceiptPreview: false,
        showAddUserModal: false,

        // Center Details state
        showEditCenterModal: false,
        showEditBillingModal: false,
        showEditLocationModal: false,
        showPayNowModal: false,
        showHistoryModal: false,
        showAddAdditionModal: false,
        showAddDeductionModal: false,
        additionDropdownOpen: false,
        deductionDropdownOpen: false,
        activeItemMenu: null,
        historySearch: '',

        availableAdditionTypes: [
            'Misc. Add - Manual',
            'Commission In Percent/Invoice',
            'Incentive/Liter',
            'Subsidy/Liter',
            'Transport/Liter',
            'Other Payment Cr'
        ],

        availableDeductionTypes: [
            'TDS 194Q - Manual',
            'Anamat/Liter',
            'Cattle Feed/Invoice',
            'Doctor Fee/Invoice',
            'Share/Liter',
            'Transport/Liter',
            'Other Deduction Dr'
        ],

        subscriptionHistory: [
            { subscription: 'Advance Plan - One Year - 3200', from_date: '05/04/2026', to_date: '05/04/2027', transaction_date: '03/04/2026' },
            { subscription: '7 Days Trial', from_date: '29/03/2026', to_date: '05/04/2026', transaction_date: '30/03/2026' }
        ],

        currentAdditionForm: {
            is_edit: false,
            index: null,
            name: '',
            farmer_type: 'all_farmers',
            amount: '1.00',
            unit: '/liter'
        },

        currentDeductionForm: {
            is_edit: false,
            index: null,
            name: '',
            farmer_type: 'all_farmers',
            amount: '0.00',
            unit: '/liter',
            auto_reset: false
        },

        centerDetails: {!! json_encode($centerDetails) !!},
        centerDetailsData: { ...{!! json_encode($centerDetails) !!} },

        billingInfo: {!! json_encode($billingInfo) !!},
        billingInfoData: { ...{!! json_encode($billingInfo) !!} },

        subscriptionInfo: {!! json_encode($subscriptionInfo) !!},
        locationInfo: {!! json_encode($locationInfo) !!},
        locationInfoData: { ...{!! json_encode($locationInfo) !!} },

        defaultVehicleRoute: {!! json_encode(isset($routes) && $routes->isNotEmpty() ? $routes->pluck('name')->implode(', ') : '-') !!},

        additionTypes: {!! json_encode($additionTypes) !!},
        deductionTypes: {!! json_encode($deductionTypes) !!},

        newAddition: { name: '', value: '1.00', unit: '/ltr' },
        newDeduction: { name: '', value: '0.00', unit: '/ltr' },

        // Settings Values
        collectionType: {!! json_encode($settings["collection_type"] ?? "FAT only") !!},
        milkType: {!! json_encode($settings["milk_type"] ?? "Cow, Buffalo") !!},
        collectionShift: {!! json_encode($settings["collection_shift"] ?? "Auto (Morning + Evening)") !!},
        showPreviousCollection: {!! json_encode($settings["show_previous_collection"] ?? "Yesterday's both shift") !!},
        collectionInput: {!! json_encode($settings["collection_input"] ?? "Manual + Automatic") !!},
        offlineCollection: {!! json_encode($settings["offline_collection"] ?? "On") !!},
        routeWiseCollection: {!! json_encode($settings["route_wise_collection"] ?? "On") !!},
        farmerSearchMode: {!! json_encode($settings["farmer_search_mode"] ?? "Both") !!},
        morningShiftTime: {!! json_encode($settings["morning_shift_time"] ?? "Not Available") !!},
        eveningShiftTime: {!! json_encode($settings["evening_shift_time"] ?? "Not Available") !!},
        printFormat: {!! json_encode($printSetting["format"] ?? "Format-2") !!},
        bonusPenaltyStatus: {!! json_encode($settings["bonus_penalty_status"] ?? "") !!},

        // SMS Settings Values
        smsType: {!! json_encode($settings["sms_type"] ?? "Farmer App , SIM Card , Server SMS Pack") !!},
        sendSmsFor: {!! json_encode($settings["send_sms_for"] ?? "Collection , Feed , Invoice Payment , Loan , Loan Installment , Milk Sale , Milk Receive , Milk Dispatch") !!},
        farmerAppLinkInSms: {!! json_encode($settings["farmer_app_link_in_sms"] ?? "On") !!},
        totalInCollectionSms: {!! json_encode($settings["total_in_collection_sms"] ?? "On") !!},
        centerNameInSms: {!! json_encode($settings["center_name_in_sms"] ?? "SMARTDAIRYWALA") !!},
        customCenterNameInSms: {!! json_encode($settings["center_name_in_sms"] ?? "SMARTDAIRYWALA") !!},

        selectedSmsTypes: (({!! json_encode($settings["sms_type"] ?? "Farmer App , SIM Card , Server SMS Pack") !!}) || '').split(',').map(s => s.trim()).filter(Boolean),
        selectedSendSmsFor: (({!! json_encode($settings["send_sms_for"] ?? "Collection , Feed , Invoice Payment , Loan , Loan Installment , Milk Sale , Milk Receive , Milk Dispatch") !!}) || '').split(',').map(s => s.trim()).filter(Boolean),
        selectedFarmerAppLinkInSms: {!! json_encode($settings["farmer_app_link_in_sms"] ?? "On") !!},
        selectedTotalInCollectionSms: {!! json_encode($settings["total_in_collection_sms"] ?? "On") !!},

        // Invoice Settings Values
        paymentPeriod: {!! json_encode($settings["payment_period"] ?? "01-10, 11-20, 21-ME") !!},
        selectedPaymentPeriod: {!! json_encode($settings["payment_period"] ?? "01-10, 11-20, 21-ME") !!},
        paymentPeriodOptions: [
            '01-10, 11-20, 21-ME',
            '01-15, 16-ME',
            '01-ME',
            '01-05, 06-10, 11-15, 16-20, 21-25, 26-ME',
            '05-15, 16-25, 26-05',
            'Monday',
            'Tuesday',
            'Wednesday',
            'Thursday',
            'Friday',
            'Saturday',
            'Sunday'
        ],

        paymentRegisterFormat: {!! json_encode($paymentRegisterSetting["format"] ?? "Format-1") !!},
        showPaymentRegisterPreview: false,
        paymentRegisterData: {
            signature_column: {!! json_encode($paymentRegisterSetting["signature_column"] ?? "On") !!},
            zero_amount_column: {!! json_encode($paymentRegisterSetting["zero_amount_column"] ?? "Off") !!},
            farmer_name_english: {!! json_encode($paymentRegisterSetting["farmer_name_english"] ?? "Off") !!},
            format: {!! json_encode($paymentRegisterSetting["format"] ?? "Format-1") !!}
        },

        invoicePrintFormat: {!! json_encode(($invoicePrintSetting["printer"] ?? "Laser") . ' ' . ($invoicePrintSetting["format"] ?? "Format-1")) !!},
        invoicePrintData: {
            language: {!! json_encode($invoicePrintSetting["language"] ?? "English") !!},
            per_paper: {!! json_encode($invoicePrintSetting["per_paper"] ?? "One Bill") !!},
            fat: {{ isset($invoicePrintSetting['fat']) ? ($invoicePrintSetting['fat'] ? 'true' : 'false') : 'true' }},
            snf: {{ isset($invoicePrintSetting['snf']) ? ($invoicePrintSetting['snf'] ? 'true' : 'false') : 'true' }},
            clr: {{ isset($invoicePrintSetting['clr']) ? ($invoicePrintSetting['clr'] ? 'true' : 'false') : 'true' }},
            food_details: {!! json_encode($invoicePrintSetting["food_details"] ?? "On") !!},
            advance_details: {!! json_encode($invoicePrintSetting["advance_details"] ?? "On") !!},
            average_in_invoice: {!! json_encode($invoicePrintSetting["average_in_invoice"] ?? "On") !!},
            plant_name: {!! json_encode($invoicePrintSetting["plant_name"] ?? "SmartDairyWala") !!},
            separate_cow_buff: {!! json_encode($invoicePrintSetting["separate_cow_buff"] ?? "On") !!},
            number_in_language: {!! json_encode($invoicePrintSetting["number_in_language"] ?? "On") !!},
            printer: {!! json_encode($invoicePrintSetting["printer"] ?? "Laser") !!},
            format: {!! json_encode($invoicePrintSetting["format"] ?? "Format-1") !!}
        },

        // Rate Chart Settings Values
        rateChartStatus: {!! json_encode($settings["rate_chart_status"] ?? "On") !!},
        selectedRateChartStatus: {!! json_encode($settings["rate_chart_status"] ?? "On") !!},
        shiftWiseMorning: {!! json_encode($settings["shift_wise_morning"] ?? "0.00") !!},
        shiftWiseEvening: {!! json_encode($settings["shift_wise_evening"] ?? "0.00") !!},
        selectedShiftWiseMorning: {!! json_encode($settings["shift_wise_morning"] ?? "0.00") !!},
        selectedShiftWiseEvening: {!! json_encode($settings["shift_wise_evening"] ?? "0.00") !!},
        shiftWiseEveningCondition: {{ isset($settings['shift_wise_evening_condition']) && $settings['shift_wise_evening_condition'] == '1' ? 'true' : 'true' }},
        farmerWiseRate: {!! json_encode($settings["farmer_wise_rate"] ?? "As per Rate Chart") !!},
        selectedFarmerWiseRate: {!! json_encode($settings["farmer_wise_rate"] ?? "As per Rate Chart") !!},

        // Farmer App Settings Values
        showAdvanceInterestRate: {!! json_encode($settings["show_advance_interest_rate_farmer_app"] ?? "Off") !!},
        selectedShowAdvanceInterestRate: {!! json_encode($settings["show_advance_interest_rate_farmer_app"] ?? "Off") !!},
        showRateChart: {!! json_encode($settings["show_rate_chart_farmer_app"] ?? "Off") !!},
        selectedShowRateChart: {!! json_encode($settings["show_rate_chart_farmer_app"] ?? "Off") !!},
        showCollectionAfterInvoiceSave: {!! json_encode($settings["show_collection_after_invoice_save"] ?? "Off") !!},
        selectedShowCollectionAfterInvoiceSave: {!! json_encode($settings["show_collection_after_invoice_save"] ?? "Off") !!},
        showCollectionAfterShiftFinish: {!! json_encode($settings["show_collection_after_shift_finish"] ?? "Off") !!},
        selectedShowCollectionAfterShiftFinish: {!! json_encode($settings["show_collection_after_shift_finish"] ?? "Off") !!},
        hideCollectionRate: {!! json_encode($settings["hide_collection_rate_farmer_app"] ?? "On") !!},
        selectedHideCollectionRate: {!! json_encode($settings["hide_collection_rate_farmer_app"] ?? "On") !!},

        // Milk Sale Settings Values
        milkSaleBillingPeriod: {!! json_encode($settings["milk_sale_billing_period"] ?? "01-10, 11-20, 21-ME") !!},
        selectedMilkSaleBillingPeriod: {!! json_encode($settings["milk_sale_billing_period"] ?? "01-10, 11-20, 21-ME") !!},
        milkSaleBillingPeriodOptions: [
            '01-10, 11-20, 21-ME',
            '01-15, 16-ME',
            '01-ME',
            '01-05, 06-10, 11-15, 16-20, 21-25, 26-ME',
            '05-15, 16-25, 26-05',
            'Monday',
            'Tuesday',
            'Wednesday',
            'Thursday',
            'Friday',
            'Saturday',
            'Sunday'
        ],
        milkSalePrintFormat: {!! json_encode($settings["milk_sale_print_format"] ?? "Not Available") !!},
        milkSalePrintData: {
            language: {!! json_encode($settings["milk_sale_print_language"] ?? "English") !!},
            number_in_language: {!! json_encode($settings["milk_sale_print_number_in_lang"] ?? "On") !!},
            printer: {!! json_encode($settings["milk_sale_print_printer"] ?? "Laser") !!},
            format: {!! json_encode($settings["milk_sale_print_format_type"] ?? "Format-1") !!},
            note: {!! json_encode($settings["milk_sale_print_note"] ?? "") !!}
        },

        // Other Settings Values
        otherBankDetails: {!! json_encode($settings["other_bank_details"] ?? "On") !!},
        selectedOtherBankDetails: {!! json_encode($settings["other_bank_details"] ?? "On") !!},
        weighingScaleFormat: {!! json_encode($settings["weighing_scale_format"] ?? "One digit (00.0)") !!},
        selectedWeighingScaleFormat: {!! json_encode($settings["weighing_scale_format"] ?? "One digit (00.0)") !!},
        clrLactoFormat: {!! json_encode($settings["clr_lacto_format"] ?? "One digit(00)") !!},
        selectedClrLactoFormat: {!! json_encode($settings["clr_lacto_format"] ?? "One digit(00)") !!},
        contactDetailsSummary: {!! json_encode($settings["contact_details_summary"] ?? "Owner Name: Mobile") !!},
        contactDetailsData: {
            name: {!! json_encode($settings["contact_details_name"] ?? ($center->operator->name ?? "Owner Name")) !!},
            phone: {!! json_encode($settings["contact_details_phone"] ?? ($center->operator->phone ?? "9876543210")) !!}
        },
        fatFormat: {!! json_encode($settings["fat_format"] ?? "Round Down") !!},
        selectedFatFormat: {!! json_encode($settings["fat_format"] ?? "Round Down") !!},
        collectionAmountRounding: {!! json_encode($settings["collection_amount_rounding"] ?? "None") !!},
        selectedCollectionAmountRounding: {!! json_encode($settings["collection_amount_rounding"] ?? "None") !!},
        invoiceBillFormat: {!! json_encode($settings["invoice_bill_format"] ?? "Format-1") !!},
        selectedInvoiceBillFormat: {!! json_encode($settings["invoice_bill_format"] ?? "Format-1") !!},
        previewInvoiceBillFormat: {!! json_encode($settings["invoice_bill_format"] ?? "Format-1") !!},
        snfFormat: {!! json_encode($settings["snf_format"] ?? "Round Down") !!},
        selectedSnfFormat: {!! json_encode($settings["snf_format"] ?? "Round Down") !!},
        computerLogin: {!! json_encode($settings["computer_login"] ?? "On") !!},
        selectedComputerLogin: {!! json_encode($settings["computer_login"] ?? "On") !!},
        centerLogoStatus: {!! json_encode(!empty($settings["center_logo_path"]) ? "Uploaded" : ($settings["center_logo_status"] ?? "Default")) !!},
        centerLogoUrl: {!! json_encode(!empty($settings["center_logo_path"]) && file_exists(public_path($settings["center_logo_path"])) ? asset($settings["center_logo_path"]) : asset('logo.PNG')) !!},
        centerLogoPreview: null,
        centerLogoFile: null,
        uploadingLogo: false,
        annualBonusPrintStatus: {!! json_encode($settings["annual_bonus_print_status"] ?? "Not Available") !!},
        annualBonusData: {
            language: {!! json_encode($settings["annual_bonus_language"] ?? "English") !!},
            per_paper: {!! json_encode($settings["annual_bonus_per_paper"] ?? "One Bill") !!},
            advance_details: {!! json_encode($settings["annual_bonus_adv_details"] ?? "On") !!},
            previous_date: {!! json_encode($settings["annual_bonus_prev_date"] ?? "On") !!},
            previous_upcoming_balance: {!! json_encode($settings["annual_bonus_prev_upcoming"] ?? "On") !!},
            amount_column: {!! json_encode($settings["annual_bonus_amt_col"] ?? "On") !!},
            return_details: {!! json_encode($settings["annual_bonus_return_det"] ?? "On") !!},
            order_by: {!! json_encode($settings["annual_bonus_order_by"] ?? "Order By Date - Descending") !!},
            bill_note: {!! json_encode($settings["annual_bonus_note"] ?? "") !!}
        },

        // Radio & Form states
        collectionTypeOptions: [
            'FAT only',
            'CLR only',
            'FAT + SNF',
            'FAT + CLR',
            'FAT + CLR + Auto SNF',
            'FAT + SNF + Auto CLR',
            'Liter Only'
        ],
        selectedCollectionType: {!! json_encode($settings["collection_type"] ?? "FAT only") !!},
        selectedMilkTypes: (({!! json_encode($settings["milk_type"] ?? "Cow, Buffalo") !!}) || '').split(',').map(s => s.trim()).filter(Boolean),
        selectedCollectionShift: {!! json_encode($settings["collection_shift"] ?? "Auto (Morning + Evening)") !!},
        selectedPreviousCollection: {!! json_encode($settings["show_previous_collection"] ?? "Yesterday's both shift") !!},
        selectedCollectionInput: {!! json_encode($settings["collection_input"] ?? "Manual + Automatic") !!},
        selectedOfflineCollection: {!! json_encode($settings["offline_collection"] ?? "On") !!},
        selectedRouteWiseCollection: {!! json_encode($settings["route_wise_collection"] ?? "On") !!},
        selectedFarmerSearchMode: {!! json_encode($settings["farmer_search_mode"] ?? "Both") !!},

        // Shift Time Models
        morningStartHour: '01',
        morningStartMin: '00',
        morningStartAmPm: 'AM',
        morningEndHour: '01',
        morningEndMin: '00',
        morningEndAmPm: 'AM',

        eveningStartHour: '05',
        eveningStartMin: '00',
        eveningStartAmPm: 'PM',
        eveningEndHour: '09',
        eveningEndMin: '00',
        eveningEndAmPm: 'PM',

        // Print Settings Object
        printSettings: {
            language: {!! json_encode($printSetting["language"] ?? "English") !!},
            fat: {{ isset($printSetting['fat']) ? ($printSetting['fat'] ? 'true' : 'false') : 'true' }},
            amount: {{ isset($printSetting['amount']) ? ($printSetting['amount'] ? 'true' : 'false') : 'false' }},
            snf: {{ isset($printSetting['snf']) ? ($printSetting['snf'] ? 'true' : 'false') : 'true' }},
            total_liter: {{ isset($printSetting['total_liter']) ? ($printSetting['total_liter'] ? 'true' : 'false') : 'false' }},
            clr: {{ isset($printSetting['clr']) ? ($printSetting['clr'] ? 'true' : 'false') : 'true' }},
            total_amount: {{ isset($printSetting['total_amount']) ? ($printSetting['total_amount'] ? 'true' : 'false') : 'false' }},
            liter: {{ isset($printSetting['liter']) ? ($printSetting['liter'] ? 'true' : 'false') : 'true' }},
            center_logo: {{ isset($printSetting['center_logo']) ? ($printSetting['center_logo'] ? 'true' : 'false') : 'false' }},
            rate: {{ isset($printSetting['rate']) ? ($printSetting['rate'] ? 'true' : 'false') : 'true' }},
            number_in_language: {{ isset($printSetting['number_in_language']) ? ($printSetting['number_in_language'] ? 'true' : 'false') : 'false' }},
            note: {!! json_encode($printSetting["note"] ?? "") !!},
            format: {!! json_encode($printSetting["format"] ?? "Format-2") !!}
        },

        // Bonus Penalty Object
        bonusPenaltyData: {
            cow_morning_type: {!! json_encode($bonusPenalty["cow_morning_type"] ?? "Bonus") !!},
            cow_morning_rate: {!! json_encode($bonusPenalty["cow_morning_rate"] ?? "0.00") !!},
            buff_morning_type: {!! json_encode($bonusPenalty["buff_morning_type"] ?? "Bonus") !!},
            buff_morning_rate: {!! json_encode($bonusPenalty["buff_morning_rate"] ?? "0.00") !!},
            cow_evening_type: {!! json_encode($bonusPenalty["cow_evening_type"] ?? "Bonus") !!},
            cow_evening_rate: {!! json_encode($bonusPenalty["cow_evening_rate"] ?? "0.00") !!},
            buff_evening_type: {!! json_encode($bonusPenalty["buff_evening_type"] ?? "Bonus") !!},
            buff_evening_rate: {!! json_encode($bonusPenalty["buff_evening_rate"] ?? "0.00") !!}
        },

        openModal(type) {
            this.modal = type;
        },

        getTabName(tab) {
            const map = {
                'sms': 'SMS Settings',
                'invoice': 'Invoice Settings',
                'rate_chart': 'Rate Chart Settings',
                'farmer_app': 'Farmer App Settings',
                'milk_sale': 'Milk Sale Settings',
                'other': 'Other Settings'
            };
            return map[tab] || 'Settings';
        },

        async postData(payload) {
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
            const response = await fetch('{{ route("settings.center-information.save") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': token
                },
                body: JSON.stringify(payload)
            });

            const text = await response.text();
            let res;
            try {
                res = JSON.parse(text);
            } catch (e) {
                console.error("Non-JSON response:", text);
                throw new Error("Server returned invalid response format");
            }

            if (!response.ok || !res.success) {
                throw new Error(res.message || ('Server error (' + response.status + ')'));
            }
            return res;
        },

        onCenterLogoSelected(e) {
            const file = e.target.files && e.target.files[0];
            if (!file) return;
            this.centerLogoFile = file;
            const reader = new FileReader();
            reader.onload = (ev) => { this.centerLogoPreview = ev.target.result; };
            reader.readAsDataURL(file);
        },

        async uploadCenterLogo() {
            if (!this.centerLogoFile) {
                this.modal = null;
                return;
            }
            this.uploadingLogo = true;
            try {
                const fd = new FormData();
                fd.append('logo', this.centerLogoFile);
                const res = await fetch("{{ route('settings.center-information.upload-logo') }}", {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json'
                    },
                    body: fd
                });
                const data = await res.json();
                if (!res.ok || !data.success) throw new Error(data.message || 'Upload failed');
                this.centerLogoUrl = data.logo_url;
                this.centerLogoStatus = data.status || 'Uploaded';
                this.centerLogoPreview = null;
                this.centerLogoFile = null;
                this.modal = null;
            } catch (err) {
                alert(err.message || 'Failed to upload logo');
            } finally {
                this.uploadingLogo = false;
            }
        },

        async resetCenterLogo() {
            this.uploadingLogo = true;
            try {
                const fd = new FormData();
                fd.append('remove_logo', '1');
                const res = await fetch("{{ route('settings.center-information.upload-logo') }}", {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json'
                    },
                    body: fd
                });
                const data = await res.json();
                if (!res.ok || !data.success) throw new Error(data.message || 'Reset failed');
                this.centerLogoUrl = data.logo_url;
                this.centerLogoStatus = data.status || 'Default';
                this.centerLogoPreview = null;
                this.centerLogoFile = null;
                this.modal = null;
            } catch (err) {
                alert(err.message || 'Failed to reset logo');
            } finally {
                this.uploadingLogo = false;
            }
        },

        async saveSetting(key, val, modalToClose) {
            try {
                await this.postData({
                    setting_key: key,
                    setting_value: val
                });

                if (key === 'collection_type') this.collectionType = val;
                if (key === 'milk_type') this.milkType = val;
                if (key === 'collection_shift') this.collectionShift = val;
                if (key === 'show_previous_collection') this.showPreviousCollection = val;
                if (key === 'collection_input') this.collectionInput = val;
                if (key === 'offline_collection') this.offlineCollection = val;
                if (key === 'route_wise_collection') this.routeWiseCollection = val;
                if (key === 'farmer_search_mode') this.farmerSearchMode = val;
                if (key === 'farmer_app_link_in_sms') this.farmerAppLinkInSms = val;
                if (key === 'total_in_collection_sms') this.totalInCollectionSms = val;
                if (key === 'center_name_in_sms') this.centerNameInSms = val;
                if (key === 'payment_period') this.paymentPeriod = val;
                if (key === 'rate_chart_status') this.rateChartStatus = val;
                if (key === 'farmer_wise_rate') this.farmerWiseRate = val;
                if (key === 'show_advance_interest_rate_farmer_app') this.showAdvanceInterestRate = val;
                if (key === 'show_rate_chart_farmer_app') this.showRateChart = val;
                if (key === 'show_collection_after_invoice_save') this.showCollectionAfterInvoiceSave = val;
                if (key === 'show_collection_after_shift_finish') this.showCollectionAfterShiftFinish = val;
                if (key === 'hide_collection_rate_farmer_app') this.hideCollectionRate = val;
                if (key === 'milk_sale_billing_period') this.milkSaleBillingPeriod = val;
                if (key === 'other_bank_details') this.otherBankDetails = val;
                if (key === 'weighing_scale_format') this.weighingScaleFormat = val;
                if (key === 'clr_lacto_format') this.clrLactoFormat = val;
                if (key === 'fat_format') this.fatFormat = val;
                if (key === 'collection_amount_rounding') this.collectionAmountRounding = val;
                if (key === 'invoice_bill_format') this.invoiceBillFormat = val;
                if (key === 'snf_format') this.snfFormat = val;
                if (key === 'computer_login') this.computerLogin = val;
                if (key === 'center_logo') this.centerLogo = val;

                this.modal = null;
            } catch (err) {
                console.error(err);
                alert('Error saving setting: ' + err.message);
            }
        },

        async saveShiftTime(shift) {
            let val = '';
            let key = '';
            if (shift === 'morning') {
                val = `${this.morningStartHour}:${this.morningStartMin} ${this.morningStartAmPm} - ${this.morningEndHour}:${this.morningEndMin} ${this.morningEndAmPm}`;
                key = 'morning_shift_time';
            } else {
                val = `${this.eveningStartHour}:${this.eveningStartMin} ${this.eveningStartAmPm} - ${this.eveningEndHour}:${this.eveningEndMin} ${this.eveningEndAmPm}`;
                key = 'evening_shift_time';
            }
            try {
                await this.postData({ setting_key: key, setting_value: val });
                if (shift === 'morning') this.morningShiftTime = val;
                else this.eveningShiftTime = val;
                this.modal = null;
            } catch (err) {
                console.error(err);
                alert('Error saving shift time: ' + err.message);
            }
        },

        async savePrintSettings() {
            try {
                await this.postData({
                    setting_key: 'collection_print_settings',
                    ...this.printSettings
                });
                this.printFormat = this.printSettings.format;
                this.modal = null;
            } catch (err) {
                console.error(err);
                alert('Error saving print settings: ' + err.message);
            }
        },

        async saveBonusPenalty() {
            try {
                await this.postData({
                    setting_key: 'bonus_penalty_settings',
                    ...this.bonusPenaltyData
                });
                this.modal = null;
            } catch (err) {
                console.error(err);
                alert('Error saving bonus/penalty: ' + err.message);
            }
        },

        async saveSmsType() {
            const val = this.selectedSmsTypes.join(' , ');
            try {
                await this.postData({ setting_key: 'sms_type', setting_value: val });
                this.smsType = val;
                this.modal = null;
            } catch (err) {
                console.error(err);
                alert('Error saving SMS type: ' + err.message);
            }
        },

        async saveSendSmsFor() {
            const val = this.selectedSendSmsFor.join(' , ');
            try {
                await this.postData({ setting_key: 'send_sms_for', setting_value: val });
                this.sendSmsFor = val;
                this.modal = null;
            } catch (err) {
                console.error(err);
                alert('Error saving Send SMS For: ' + err.message);
            }
        },

        async savePaymentRegisterSetting() {
            try {
                await this.postData({
                    setting_key: 'payment_register_print_settings',
                    ...this.paymentRegisterData
                });
                this.paymentRegisterFormat = this.paymentRegisterData.format;
                this.modal = null;
            } catch (err) {
                console.error(err);
                alert('Error saving payment register settings: ' + err.message);
            }
        },

        async saveInvoicePrintSetting() {
            try {
                await this.postData({
                    setting_key: 'invoice_print_settings',
                    ...this.invoicePrintData
                });
                this.invoicePrintFormat = (this.invoicePrintData.printer || 'Laser') + ' ' + (this.invoicePrintData.format || 'Format-1');
                this.modal = null;
            } catch (err) {
                console.error(err);
                alert('Error saving invoice print settings: ' + err.message);
            }
        },

        async saveShiftWiseRate() {
            try {
                await this.postData({
                    shift_wise_morning: this.selectedShiftWiseMorning,
                    shift_wise_evening: this.selectedShiftWiseEvening,
                    shift_wise_evening_condition: this.shiftWiseEveningCondition ? '1' : '0'
                });
                this.shiftWiseMorning = this.selectedShiftWiseMorning;
                this.shiftWiseEvening = this.selectedShiftWiseEvening;
                this.modal = null;
            } catch (err) {
                console.error(err);
                alert('Error saving shift wise rate: ' + err.message);
            }
        },

        async saveMilkSalePrintSetting() {
            try {
                await this.postData({
                    milk_sale_print_language: this.milkSalePrintData.language,
                    milk_sale_print_number_in_lang: this.milkSalePrintData.number_in_language,
                    milk_sale_print_printer: this.milkSalePrintData.printer,
                    milk_sale_print_format_type: this.milkSalePrintData.format,
                    milk_sale_print_note: this.milkSalePrintData.note,
                    milk_sale_print_format: (this.milkSalePrintData.printer || 'Laser') + ' ' + (this.milkSalePrintData.format || 'Format-1')
                });
                this.milkSalePrintFormat = (this.milkSalePrintData.printer || 'Laser') + ' ' + (this.milkSalePrintData.format || 'Format-1');
                this.modal = null;
            } catch (err) {
                console.error(err);
                alert('Error saving milk sale print settings: ' + err.message);
            }
        },

        async saveContactDetails() {
            if (!this.contactDetailsData.name || !this.contactDetailsData.phone) {
                alert('Name and Mobile Number cannot be empty');
                return;
            }
            try {
                const summary = this.contactDetailsData.name + ': ' + this.contactDetailsData.phone;
                await this.postData({
                    contact_details_name: this.contactDetailsData.name,
                    contact_details_phone: this.contactDetailsData.phone,
                    contact_details_summary: summary
                });
                this.contactDetailsSummary = summary;
                this.modal = null;
            } catch (err) {
                console.error(err);
                alert('Error saving contact details: ' + err.message);
            }
        },

        async saveAnnualBonusSetting() {
            try {
                await this.postData({
                    annual_bonus_language: this.annualBonusData.language,
                    annual_bonus_per_paper: this.annualBonusData.per_paper,
                    annual_bonus_adv_details: this.annualBonusData.advance_details,
                    annual_bonus_prev_date: this.annualBonusData.previous_date,
                    annual_bonus_prev_upcoming: this.annualBonusData.previous_upcoming_balance,
                    annual_bonus_amt_col: this.annualBonusData.amount_column,
                    annual_bonus_return_det: this.annualBonusData.return_details,
                    annual_bonus_order_by: this.annualBonusData.order_by,
                    annual_bonus_note: this.annualBonusData.bill_note,
                    annual_bonus_print_status: 'Configured'
                });
                this.annualBonusPrintStatus = 'Configured';
                this.modal = null;
            } catch (err) {
                console.error(err);
                alert('Error saving annual bonus print settings: ' + err.message);
            }
        },

        openEditCenterModal() {
            this.centerDetailsData = JSON.parse(JSON.stringify(this.centerDetails));
            this.showEditCenterModal = true;
        },

        openEditBillingModal() {
            this.billingInfoData = JSON.parse(JSON.stringify(this.billingInfo));
            this.showEditBillingModal = true;
        },

        openEditLocationModal() {
            this.locationInfoData = JSON.parse(JSON.stringify(this.locationInfo));
            this.showEditLocationModal = true;
        },

        openPayNowModal() {
            this.showPayNowModal = true;
        },

        openHistoryModal() {
            this.historySearch = '';
            this.showHistoryModal = true;
        },

        async saveCenterDetails() {
            try {
                await this.postData({
                    setting_key: 'center_details',
                    ...this.centerDetailsData
                });
                this.centerDetails = { ...this.centerDetailsData };
                this.showEditCenterModal = false;
            } catch (err) {
                alert('Error saving center details: ' + err.message);
            }
        },

        async saveBillingInfo() {
            try {
                await this.postData({
                    setting_key: 'center_billing_info',
                    ...this.billingInfoData
                });
                this.billingInfo = { ...this.billingInfoData };
                this.showEditBillingModal = false;
            } catch (err) {
                alert('Error saving billing info: ' + err.message);
            }
        },

        async saveLocationInfo() {
            try {
                await this.postData({
                    setting_key: 'center_location_info',
                    ...this.locationInfoData
                });
                this.locationInfo = { ...this.locationInfoData };
                this.showEditLocationModal = false;
            } catch (err) {
                alert('Error saving location info: ' + err.message);
            }
        },

        getCurrentLocation() {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    (pos) => {
                        this.locationInfoData.latitude = pos.coords.latitude.toString();
                        this.locationInfoData.longitude = pos.coords.longitude.toString();
                    },
                    (err) => {
                        alert('Could not fetch location: ' + err.message);
                    }
                );
            } else {
                alert('Geolocation is not supported by your browser.');
            }
        },

        toggleItemMenu(type, idx) {
            const key = type + '-' + idx;
            this.activeItemMenu = this.activeItemMenu === key ? null : key;
        },

        filteredHistory() {
            if (!this.historySearch || !this.historySearch.trim()) {
                return this.subscriptionHistory;
            }
            const q = this.historySearch.toLowerCase().trim();
            return this.subscriptionHistory.filter(item => 
                (item.subscription && item.subscription.toLowerCase().includes(q)) ||
                (item.from_date && item.from_date.toLowerCase().includes(q)) ||
                (item.to_date && item.to_date.toLowerCase().includes(q)) ||
                (item.transaction_date && item.transaction_date.toLowerCase().includes(q))
            );
        },

        async processSubscriptionPay() {
            alert('Payment of ₹ 3,200.00 processed successfully! Advance Plan is now Active.');
            this.subscriptionInfo.status = 'Active';
            this.subscriptionInfo.plan = 'Advance Plan - One Year - 3200';
            this.subscriptionInfo.period = '05/04/2026 To 05/04/2027';
            this.showPayNowModal = false;
            try {
                await this.postData({
                    setting_key: 'center_subscription_info',
                    plan: this.subscriptionInfo.plan,
                    period: this.subscriptionInfo.period,
                    status: 'Active'
                });
            } catch (err) {
                console.error(err);
            }
        },

        // --- Addition Type Methods ---
        openAddAdditionModal() {
            this.additionDropdownOpen = false;
            this.currentAdditionForm = {
                is_edit: false,
                index: null,
                name: '',
                farmer_type: 'all_farmers',
                amount: '1.00',
                unit: '/liter'
            };
            this.showAddAdditionModal = true;
        },

        selectAdditionType(val) {
            if (!val) return;
            this.currentAdditionForm.name = val;
            this.currentAdditionForm.unit = val.includes('Percent') ? '%' : '/liter';
            this.additionDropdownOpen = false;
        },

        openEditAddition(idx) {
            const item = this.additionTypes[idx];
            if (!item) return;
            const isFarmerWise = item.farmer_type === 'farmer_wise' || item.value === 'Farmer Wise';
            let amount = item.amount || '';
            if (!amount && item.value && item.value !== 'Farmer Wise' && item.value !== '-') {
                amount = item.value.replace(/[^0-9.]/g, '');
            }
            this.currentAdditionForm = {
                is_edit: true,
                index: idx,
                name: item.name || '',
                farmer_type: isFarmerWise ? 'farmer_wise' : 'all_farmers',
                amount: amount || '1.00',
                unit: item.unit || '/liter'
            };
            this.additionDropdownOpen = false;
            this.showAddAdditionModal = true;
        },

        resetAdditionForm() {
            if (this.currentAdditionForm.is_edit) {
                this.currentAdditionForm.amount = '0.00';
                this.currentAdditionForm.farmer_type = 'all_farmers';
            } else {
                this.currentAdditionForm.name = '';
                this.currentAdditionForm.amount = '1.00';
                this.currentAdditionForm.farmer_type = 'all_farmers';
            }
            this.additionDropdownOpen = false;
        },

        async saveAdditionForm() {
            if (!this.currentAdditionForm.name) {
                alert('Please select an Addition Type');
                return;
            }
            const isFarmerWise = this.currentAdditionForm.farmer_type === 'farmer_wise';
            const valStr = isFarmerWise ? 'Farmer Wise' : ((this.currentAdditionForm.amount || '0.00') + (this.currentAdditionForm.unit || '/liter'));
            
            const record = {
                name: this.currentAdditionForm.name,
                farmer_type: this.currentAdditionForm.farmer_type,
                amount: this.currentAdditionForm.amount || '0.00',
                unit: this.currentAdditionForm.unit || '/liter',
                value: valStr
            };

            if (this.currentAdditionForm.is_edit && this.currentAdditionForm.index !== null) {
                this.additionTypes[this.currentAdditionForm.index] = record;
            } else {
                this.additionTypes.push(record);
            }

            try {
                await this.postData({
                    setting_key: 'center_addition_types',
                    setting_value: JSON.stringify(this.additionTypes)
                });
                this.showAddAdditionModal = false;
            } catch (err) {
                alert('Error saving addition: ' + err.message);
            }
        },

        async deleteAddition(idx) {
            const item = this.additionTypes[idx];
            if (!confirm(`Are you sure you want to delete "${item?.name}"?`)) return;
            this.additionTypes.splice(idx, 1);
            try {
                await this.postData({
                    setting_key: 'center_addition_types',
                    setting_value: JSON.stringify(this.additionTypes)
                });
            } catch (err) {
                alert('Error deleting addition: ' + err.message);
            }
        },

        // --- Deduction Type Methods ---
        openAddDeductionModal() {
            this.deductionDropdownOpen = false;
            this.currentDeductionForm = {
                is_edit: false,
                index: null,
                name: '',
                farmer_type: 'all_farmers',
                amount: '0.00',
                unit: '/liter',
                auto_reset: false
            };
            this.showAddDeductionModal = true;
        },

        selectDeductionType(val) {
            if (!val) return;
            this.currentDeductionForm.name = val;
            this.currentDeductionForm.unit = val.includes('Invoice') ? '/Invoice' : '/liter';
            this.deductionDropdownOpen = false;
        },

        openEditDeduction(idx) {
            const item = this.deductionTypes[idx];
            if (!item) return;
            const isFarmerWise = item.farmer_type === 'farmer_wise' || item.value === 'Farmer Wise';
            let amount = item.amount || '';
            if (!amount && item.value && item.value !== 'Farmer Wise' && item.value !== '-') {
                amount = item.value.replace(/[^0-9.]/g, '');
            }
            let unitVal = item.unit || '';
            if (!unitVal || unitVal.toLowerCase() === 'farmer wise') {
                unitVal = ((item.name || '').toLowerCase().includes('stationary') || (item.name || '').toLowerCase().includes('invoice')) ? '/Invoice' : '/liter';
            }
            this.currentDeductionForm = {
                is_edit: true,
                index: idx,
                name: item.name || '',
                farmer_type: isFarmerWise ? 'farmer_wise' : 'all_farmers',
                amount: amount || '0.00',
                unit: unitVal,
                auto_reset: !!item.auto_reset
            };
            this.deductionDropdownOpen = false;
            this.showAddDeductionModal = true;
        },

        resetDeductionForm() {
            if (this.currentDeductionForm.is_edit) {
                this.currentDeductionForm.amount = '0.00';
                this.currentDeductionForm.farmer_type = 'all_farmers';
                this.currentDeductionForm.auto_reset = false;
            } else {
                this.currentDeductionForm.name = '';
                this.currentDeductionForm.amount = '0.00';
                this.currentDeductionForm.farmer_type = 'all_farmers';
                this.currentDeductionForm.auto_reset = false;
            }
            this.deductionDropdownOpen = false;
        },

        async saveDeductionForm() {
            if (!this.currentDeductionForm.name) {
                alert('Please select a Deduction Type');
                return;
            }
            const isFarmerWise = this.currentDeductionForm.farmer_type === 'farmer_wise';
            let unitToSave = this.currentDeductionForm.unit || '/liter';
            if (!isFarmerWise && unitToSave.toLowerCase() === 'farmer wise') {
                unitToSave = ((this.currentDeductionForm.name || '').toLowerCase().includes('stationary') || (this.currentDeductionForm.name || '').toLowerCase().includes('invoice')) ? '/Invoice' : '/liter';
            }
            const valStr = isFarmerWise ? 'Farmer Wise' : ((this.currentDeductionForm.amount || '0.00') + unitToSave);
            
            const record = {
                name: this.currentDeductionForm.name,
                farmer_type: this.currentDeductionForm.farmer_type,
                amount: this.currentDeductionForm.amount || '0.00',
                unit: unitToSave,
                auto_reset: !!this.currentDeductionForm.auto_reset,
                value: valStr
            };

            if (this.currentDeductionForm.is_edit && this.currentDeductionForm.index !== null) {
                this.deductionTypes[this.currentDeductionForm.index] = record;
            } else {
                this.deductionTypes.push(record);
            }

            try {
                await this.postData({
                    setting_key: 'center_deduction_types',
                    setting_value: JSON.stringify(this.deductionTypes)
                });
                this.showAddDeductionModal = false;
            } catch (err) {
                alert('Error saving deduction: ' + err.message);
            }
        },

        async deleteDeduction(idx) {
            const item = this.deductionTypes[idx];
            if (!confirm(`Are you sure you want to delete "${item?.name}"?`)) return;
            this.deductionTypes.splice(idx, 1);
            try {
                await this.postData({
                    setting_key: 'center_deduction_types',
                    setting_value: JSON.stringify(this.deductionTypes)
                });
            } catch (err) {
                alert('Error deleting deduction: ' + err.message);
            }
        }
    };
}

if (typeof Alpine !== 'undefined') {
    Alpine.data('centerInformationApp', centerInformationApp);
} else {
    document.addEventListener('alpine:init', () => {
        Alpine.data('centerInformationApp', centerInformationApp);
    });
}
window.centerInformationApp = centerInformationApp;
</script>
@endpush
@endsection
