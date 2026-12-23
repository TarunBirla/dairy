@extends('layouts.app')

@section('title', 'Edit ' . $farmer->name . ' / किसान विवरण संपादित करें')
@section('breadcrumb', 'Edit Farmer')
@section('header_title', 'Farmers / Edit: ' . $farmer->name)

@section('content')
<div class="max-w-4xl mx-auto bg-white p-6 sm:p-8 rounded-3xl border border-slate-200/80 shadow-xs">
    <div class="border-b border-slate-100 pb-4 mb-6 flex items-center justify-between">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold">
                <i data-lucide="user-cog" class="w-5 h-5"></i>
            </div>
            <div>
                <h3 class="text-base font-bold text-slate-900">Edit Farmer Profile / किसान विवरण संपादित करें</h3>
                <p class="text-xs text-slate-500">Update supplier code, dual language names, vehicle, route, rates (RO/RF), banking, and anamat deposit.</p>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('farmers.show', $farmer) }}" class="text-xs text-slate-500 hover:text-slate-700 font-medium">Cancel</a>
            <a href="{{ route('farmers.index') }}" class="text-xs text-emerald-600 font-bold hover:underline">All Farmers</a>
        </div>
    </div>

    @if($errors->any())
        <div class="mb-5 p-3.5 bg-rose-50 border border-rose-200 text-rose-700 text-xs rounded-xl">
            <ul class="list-disc pl-4 space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('farmers.update', $farmer) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @method('PUT')

        <!-- SECTION 1: PERSONAL DETAILS / व्यक्तिगत जानकारी -->
        <div class="bg-slate-50/70 rounded-2xl p-5 border border-slate-200/80 space-y-3.5">
            <div class="flex items-center gap-2 pb-2 border-b border-slate-200 text-emerald-800 font-bold text-xs uppercase tracking-wider">
                <i data-lucide="user" class="w-4 h-4 text-emerald-600"></i>
                <span>Personal Details / व्यक्तिगत जानकारी</span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3.5 pt-1">
                <!-- Farmer Code -->
                <div>
                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                        Farmer Code / किसान कोड <span class="text-rose-500">*</span>
                    </label>
                    <div class="flex items-center gap-1.5">
                        <input type="text" id="edit_farmer_code" name="farmer_code" value="{{ old('farmer_code', $farmer->farmer_code) }}" required placeholder="e.g. VG0001 / FMR0023"
                               class="w-full px-3 py-2 text-xs font-mono font-bold bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 focus:outline-none transition uppercase">
                        <button type="button" id="btnAutoEditCode" title="Generate unique code from farmer name"
                                class="px-2.5 py-2 text-[10px] font-bold bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 rounded-xl shrink-0 cursor-pointer">
                            Auto
                        </button>
                    </div>
                    <span id="editCodeDupWarn" class="hidden text-[10px] text-rose-600 font-semibold mt-0.5 block">यह कोड किसी दूसरे किसान के पास पहले से है — बदलें या Auto दबाएं।</span>
                    <span class="text-[10px] text-slate-400">Custom code or click Auto from name</span>
                </div>

                <!-- Farmer Image Upload -->
                <div>
                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                        Farmer Photo / किसान फोटो
                    </label>
                    <div class="flex items-center gap-2">
                        @if($farmer->photo_url)
                            <img src="{{ $farmer->photo_url }}" class="w-8 h-8 rounded-lg object-cover border border-slate-200" alt="Farmer">
                        @endif
                        <input type="file" name="photo" accept="image/*"
                               class="w-full text-xs text-slate-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 bg-white border border-slate-200 rounded-xl">
                    </div>
                </div>

                <!-- Full Name (English) -->
                <div>
                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                        Name (English) / नाम (अंग्रेजी) <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="name" value="{{ old('name', $farmer->name) }}" required placeholder="e.g. SANJAY NIGWAL"
                           class="w-full px-3 py-2 text-xs bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 focus:outline-none transition">
                </div>

                <!-- नाम (हिंदी) -->
                <div>
                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                        नाम (हिंदी) / Hindi Name
                    </label>
                    <input type="text" name="name_hi" value="{{ old('name_hi', $farmer->name_hi) }}" placeholder="उदा. संजय निगवाल"
                           class="w-full px-3 py-2 text-xs bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 focus:outline-none transition">
                </div>

                <!-- Mobile Phone -->
                <div>
                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                        Mobile Number / मोबाइल नंबर
                    </label>
                    <input type="text" name="phone" value="{{ old('phone', $farmer->phone) }}" placeholder="e.g. 9753441810"
                           class="w-full px-3 py-2 text-xs font-mono bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 focus:outline-none transition">
                </div>

                <!-- Farmer App Password -->
                <div x-data="{ showPassword: false }">
                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                        Farmer Password / किसान पासवर्ड
                    </label>
                    <div class="relative">
                        <input :type="showPassword ? 'text' : 'password'"
                               name="password"
                               autocomplete="new-password"
                               placeholder="Leave blank to keep current password"
                               class="w-full pl-3 pr-9 py-2 text-xs bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 focus:outline-none transition">
                        <button type="button"
                                @click="showPassword = !showPassword"
                                :aria-label="showPassword ? 'Hide password' : 'Show password'"
                                class="absolute inset-y-0 right-0 px-2.5 flex items-center text-slate-400 hover:text-slate-600 focus:outline-none">
                            <svg x-show="!showPassword" xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg x-show="showPassword" style="display: none;" xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" x2="22" y1="2" y2="22"/></svg>
                        </button>
                    </div>
                    <span class="text-[9.5px] text-slate-400 mt-0.5 block">Optional: enter new password to reset farmer login.</span>
                </div>

                <!-- Village / Tehsil -->
                <div>
                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                        Village / गाँव
                    </label>
                    <input type="text" name="village" value="{{ old('village', $farmer->village) }}" placeholder="e.g. Bediya / Khargone"
                           class="w-full px-3 py-2 text-xs bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 focus:outline-none transition">
                </div>

                <!-- Vehicle & Route Selector (Searchable & Auto-Assign) -->
                <div class="contents" x-data="{
                    vehicleSearch: '',
                    vehicleDropdownOpen: false,
                    selectedVehicle: '{{ old('vehicle', $farmer->vehicle ?? '') }}',
                    routeSearch: '',
                    routeDropdownOpen: false,
                    selectedRouteId: '{{ old('route_id', $farmer->route_id ?? '') }}',
                    vehiclesList: window.__VEHICLES_LIST__ || [],
                    routesList: window.__ROUTES_LIST__ || [],
                    get filteredVehicles() {
                        if (!this.vehicleSearch) return this.vehiclesList;
                        const s = this.vehicleSearch.toLowerCase();
                        return this.vehiclesList.filter(v => 
                            (v.vehicle_number && v.vehicle_number.toLowerCase().includes(s)) ||
                            (v.vehicle_type && v.vehicle_type.toLowerCase().includes(s)) ||
                            (v.driver_name && v.driver_name.toLowerCase().includes(s))
                        );
                    },
                    get filteredRoutes() {
                        if (!this.routeSearch) return this.routesList;
                        const s = this.routeSearch.toLowerCase();
                        return this.routesList.filter(r => 
                            (r.name && r.name.toLowerCase().includes(s)) ||
                            (r.code && r.code.toLowerCase().includes(s))
                        );
                    },
                    selectVehicle(veh) {
                        if (!veh) {
                            this.selectedVehicle = '';
                            this.vehicleDropdownOpen = false;
                            this.vehicleSearch = '';
                            return;
                        }
                        this.selectedVehicle = veh.vehicle_number;
                        this.vehicleDropdownOpen = false;
                        this.vehicleSearch = '';
                        if (veh.route_id) {
                            this.selectedRouteId = veh.route_id;
                        } else if (veh.assigned_route) {
                            const matched = this.routesList.find(r => r.name.toLowerCase() === veh.assigned_route.toLowerCase());
                            if (matched) this.selectedRouteId = matched.id;
                        }
                    },
                    selectRoute(rt) {
                        this.selectedRouteId = rt ? rt.id : '';
                        this.routeDropdownOpen = false;
                        this.routeSearch = '';
                    },
                    get selectedRouteName() {
                        if (!this.selectedRouteId) return '';
                        const found = this.routesList.find(r => String(r.id) === String(this.selectedRouteId));
                        return found ? `${found.name} (${found.code || 'RT-' + found.id})` : '';
                    }
                }">
                    <!-- Vehicle / वाहन -->
                    <div class="relative" @click.outside="vehicleDropdownOpen = false">
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                            Vehicle / वाहन
                        </label>
                        <input type="hidden" name="vehicle" :value="selectedVehicle">
                        <button type="button" 
                                @click="vehicleDropdownOpen = !vehicleDropdownOpen; if(vehicleDropdownOpen) $nextTick(() => $refs.vehSearchInput?.focus())" 
                                class="w-full px-3 py-2 text-xs bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 focus:outline-none flex items-center justify-between text-left transition">
                            <span x-text="selectedVehicle ? selectedVehicle : 'Select Vehicle'" :class="selectedVehicle ? 'text-slate-900 font-semibold' : 'text-slate-400'"></span>
                            <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-400"></i>
                        </button>

                        <div x-show="vehicleDropdownOpen" 
                             x-transition 
                             class="absolute z-50 left-0 right-0 mt-1 bg-white border border-slate-200 rounded-xl shadow-lg p-2 max-h-56 overflow-y-auto" 
                             style="display: none;">
                            <input type="text" 
                                   x-ref="vehSearchInput"
                                   x-model="vehicleSearch" 
                                   placeholder="Search vehicle number..." 
                                   class="w-full px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs bg-slate-50 focus:bg-white outline-none mb-2">
                            <div class="space-y-1">
                                <button type="button" @click="selectVehicle(null)" class="w-full text-left px-2 py-1 text-xs rounded hover:bg-slate-100 text-slate-500">
                                    -- None / No Vehicle --
                                </button>
                                <template x-for="v in filteredVehicles" :key="v.id">
                                    <button type="button" 
                                            @click="selectVehicle(v)" 
                                            class="w-full text-left px-2 py-1.5 text-xs rounded hover:bg-emerald-50 hover:text-emerald-800 flex items-center justify-between transition">
                                        <div>
                                            <span class="font-bold text-slate-900" x-text="v.vehicle_number"></span>
                                            <span class="text-[10px] text-slate-400 block" x-text="(v.vehicle_type || '') + (v.driver_name ? ' · ' + v.driver_name : '')"></span>
                                        </div>
                                        <span class="text-[10px] text-emerald-700 bg-emerald-50 border border-emerald-200 px-1.5 py-0.5 rounded" x-text="v.assigned_route" x-show="v.assigned_route"></span>
                                    </button>
                                </template>
                                <div x-show="filteredVehicles.length === 0" class="text-center py-2 text-xs text-slate-400">
                                    No vehicle found
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Assign Route / मार्ग असाइन करें -->
                    <div class="sm:col-span-2 relative" @click.outside="routeDropdownOpen = false">
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                            Assign Route / मार्ग असाइन करें
                        </label>
                        <input type="hidden" name="route_id" :value="selectedRouteId">
                        <button type="button" 
                                @click="routeDropdownOpen = !routeDropdownOpen; if(routeDropdownOpen) $nextTick(() => $refs.rtSearchInput?.focus())" 
                                class="w-full px-3 py-2 text-xs bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 focus:outline-none flex items-center justify-between text-left transition">
                            <span x-text="selectedRouteName ? selectedRouteName : 'Select Route'" :class="selectedRouteName ? 'text-slate-900 font-semibold' : 'text-slate-400'"></span>
                            <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-400"></i>
                        </button>

                        <div x-show="routeDropdownOpen" 
                             x-transition 
                             class="absolute z-50 left-0 right-0 mt-1 bg-white border border-slate-200 rounded-xl shadow-lg p-2 max-h-56 overflow-y-auto" 
                             style="display: none;">
                            <input type="text" 
                                   x-ref="rtSearchInput"
                                   x-model="routeSearch" 
                                   placeholder="Search route by name or code..." 
                                   class="w-full px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs bg-slate-50 focus:bg-white outline-none mb-2">
                            <div class="space-y-1">
                                <button type="button" @click="selectRoute(null)" class="w-full text-left px-2 py-1 text-xs rounded hover:bg-slate-100 text-slate-500">
                                    -- None / No Route --
                                </button>
                                <template x-for="r in filteredRoutes" :key="r.id">
                                    <button type="button" 
                                            @click="selectRoute(r)" 
                                            class="w-full text-left px-2 py-1.5 text-xs rounded hover:bg-emerald-50 hover:text-emerald-800 flex items-center justify-between transition">
                                        <span class="font-medium" x-text="r.name"></span>
                                        <span class="text-[10px] text-slate-400 bg-slate-100 px-1.5 py-0.5 rounded" x-text="r.code" x-show="r.code"></span>
                                    </button>
                                </template>
                                <div x-show="filteredRoutes.length === 0" class="text-center py-2 text-xs text-slate-400">
                                    No route found
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- SECTION 2: MILK DETAILS & RATES / दूध एवं दर विवरण -->
        <div class="bg-slate-50/70 rounded-2xl p-5 border border-slate-200/80 space-y-3.5" x-data="{ pricingType: '{{ old('pricing_type', $farmer->pricing_type ?: ($farmer->rate_chart_id ? 'rate_chart' : ($farmer->cow_milk_rate > 0 || $farmer->buffalo_milk_rate > 0 ? 'fixed_rate' : 'rate_chart'))) }}' }">
            <div class="flex items-center gap-2 pb-2 border-b border-slate-200 text-emerald-800 font-bold text-xs uppercase tracking-wider">
                <i data-lucide="milk" class="w-4 h-4 text-emerald-600"></i>
                <span>Milk Details & Rates (Pricing Scheme) / दूध एवं दर विवरण</span>
            </div>

            <!-- Pricing Scheme Selector -->
            <div class="bg-white p-3.5 rounded-xl border border-slate-200 shadow-2xs">
                <label class="block text-[11px] font-bold text-slate-800 mb-2">
                    Pricing Type / दर निर्धारण का प्रकार <span class="text-rose-500">*</span>
                </label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <label class="flex items-center gap-2.5 p-3 rounded-xl border cursor-pointer transition"
                           :class="pricingType === 'rate_chart' ? 'bg-emerald-50/90 border-emerald-500 text-emerald-950 font-bold shadow-xs' : 'bg-slate-50 border-slate-200 text-slate-600 hover:bg-slate-100/70'">
                        <input type="radio" name="pricing_type" value="rate_chart" x-model="pricingType" class="text-emerald-600 focus:ring-emerald-500 w-4 h-4">
                        <div>
                            <span class="text-xs block font-bold text-slate-900">📊 Rate Chart (दर चार्ट)</span>
                            <span class="text-[10px] text-slate-500 font-normal">FAT / SNF Quality Formula Chart</span>
                        </div>
                    </label>

                    <label class="flex items-center gap-2.5 p-3 rounded-xl border cursor-pointer transition"
                           :class="pricingType === 'fixed_rate' ? 'bg-emerald-50/90 border-emerald-500 text-emerald-950 font-bold shadow-xs' : 'bg-slate-50 border-slate-200 text-slate-600 hover:bg-slate-100/70'">
                        <input type="radio" name="pricing_type" value="fixed_rate" x-model="pricingType" class="text-emerald-600 focus:ring-emerald-500 w-4 h-4">
                        <div>
                            <span class="text-xs block font-bold text-slate-900">💵 Fixed Rate (निश्चित दर)</span>
                            <span class="text-[10px] text-slate-500 font-normal">Direct Per-Liter Rate for Cow / Buffalo</span>
                        </div>
                    </label>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5 pt-1">
                <!-- Animal Classification -->
                <div>
                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                        Milk Type / दूध का प्रकार <span class="text-rose-500">*</span>
                    </label>
                    <select name="animal_type" required class="w-full px-3 py-2 text-xs bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 focus:outline-none transition">
                        <option value="cow" {{ old('animal_type', $farmer->animal_type) === 'cow' ? 'selected' : '' }}>Cow Milk (गाय का दूध)</option>
                        <option value="buffalo" {{ old('animal_type', $farmer->animal_type) === 'buffalo' ? 'selected' : '' }}>Buffalo Milk (भैंस का दूध)</option>
                        <option value="mixed" {{ old('animal_type', $farmer->animal_type) === 'mixed' ? 'selected' : '' }}>Cow + Buffalo / Mixed (गाय + भैंस / मिश्रित)</option>
                    </select>
                </div>

                <!-- If Rate Chart Selected: Active Rate Charts Dropdown -->
                <div class="sm:col-span-2" x-show="pricingType === 'rate_chart'">
                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                        Select Rate Chart / दर चार्ट चुनें
                    </label>
                    <select name="rate_chart_id" class="w-full px-3 py-2 text-xs bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 focus:outline-none transition font-semibold">
                        <option value="">-- Standard Quality Chart (मानक दर चार्ट) --</option>
                        @foreach($rateCharts as $rc)
                            @if($rc->status === 'active' || old('rate_chart_id', $farmer->rate_chart_id) == $rc->id)
                                <option value="{{ $rc->id }}" {{ old('rate_chart_id', $farmer->rate_chart_id) == $rc->id ? 'selected' : '' }}>
                                    {{ $rc->name }} ({{ ucfirst($rc->milk_type) }} • ₹{{ number_format((float)$rc->fixed_rate, 2) }}/L) {{ $rc->status !== 'active' ? '[Inactive]' : '' }}
                                </option>
                            @endif
                        @endforeach
                    </select>
                    <span class="text-[10px] text-slate-400 mt-0.5 block">Only active rate charts can be saved. If empty, center standard rate chart will be used.</span>
                </div>

                <!-- If Fixed Rate Selected: Cow & Buffalo Milk Rates -->
                <div class="sm:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-3" x-show="pricingType === 'fixed_rate'">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                            Cow Milk Rate (₹/L) / गाय दर <span class="text-rose-500">*</span>
                        </label>
                        <input type="number" step="0.01" min="0" name="cow_milk_rate" value="{{ old('cow_milk_rate', $farmer->cow_milk_rate) }}" placeholder="e.g. 60.00"
                               class="w-full px-3 py-2 text-xs bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 focus:outline-none transition font-semibold text-slate-900">
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                            Buffalo Milk Rate (₹/L) / भैंस दर <span class="text-rose-500">*</span>
                        </label>
                        <input type="number" step="0.01" min="0" name="buffalo_milk_rate" value="{{ old('buffalo_milk_rate', $farmer->buffalo_milk_rate) }}" placeholder="e.g. 70.00"
                               class="w-full px-3 py-2 text-xs bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 focus:outline-none transition font-semibold text-slate-900">
                    </div>
                </div>

                <!-- Collection Center -->
                <div>
                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                        Collection Center / संकलन केंद्र
                    </label>
                    <select name="collection_center_id" class="w-full px-3 py-2 text-xs bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 focus:outline-none transition">
                        <option value="">Main Center</option>
                        @foreach($centers as $c)
                            <option value="{{ $c->id }}" {{ old('collection_center_id', $farmer->collection_center_id) == $c->id ? 'selected' : '' }}>
                                {{ $c->name }} ({{ $c->code }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <!-- SECTION 3: BANK DETAILS / बैंक विवरण -->
        <div class="bg-slate-50/70 rounded-2xl p-5 border border-slate-200/80 space-y-3.5">
            <div class="flex items-center gap-2 pb-2 border-b border-slate-200 text-emerald-800 font-bold text-xs uppercase tracking-wider">
                <i data-lucide="landmark" class="w-4 h-4 text-emerald-600"></i>
                <span>Bank Details / बैंक विवरण</span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3.5 pt-1">
                <!-- Branch Name -->
                <div>
                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                        Branch Name / शाखा
                    </label>
                    <input type="text" name="branch_name" value="{{ old('branch_name', $farmer->branch_name) }}" placeholder="e.g. Bediya Branch"
                           class="w-full px-3 py-2 text-xs bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 focus:outline-none transition">
                </div>

                <!-- Bank Name -->
                <div>
                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                        Bank Name / बैंक का नाम
                    </label>
                    <input type="text" name="bank_name" value="{{ old('bank_name', $farmer->bank_name) }}" placeholder="e.g. State Bank of India"
                           class="w-full px-3 py-2 text-xs bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 focus:outline-none transition">
                </div>

                <!-- Account Number -->
                <div>
                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                        Account Number / खाता संख्या
                    </label>
                    <input type="text" name="account_number" value="{{ old('account_number', $farmer->account_number) }}" placeholder="e.g. 30891283712"
                           class="w-full px-3 py-2 text-xs font-mono bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 focus:outline-none transition">
                </div>

                <!-- Confirm Account Number -->
                <div>
                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                        Confirm Account Number / खाता संख्या पुष्टि
                    </label>
                    <input type="text" name="confirm_account_number" value="{{ old('confirm_account_number', $farmer->account_number) }}" placeholder="Re-enter Account Number"
                           class="w-full px-3 py-2 text-xs font-mono bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 focus:outline-none transition">
                </div>

                <!-- IFSC Code -->
                <div>
                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                        IFSC Code / आईएफएससी कोड
                    </label>
                    <input type="text" name="ifsc_code" value="{{ old('ifsc_code', $farmer->ifsc_code) }}" placeholder="e.g. SBIN0001234"
                           class="w-full px-3 py-2 text-xs font-mono uppercase bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 focus:outline-none transition">
                </div>

                <!-- UPI ID -->
                <div>
                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                        UPI ID / यूपीआई आईडी
                    </label>
                    <input type="text" name="upi_id" value="{{ old('upi_id', $farmer->upi_id) }}" placeholder="e.g. 9826011111@upi"
                           class="w-full px-3 py-2 text-xs bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 focus:outline-none transition">
                </div>
            </div>
        </div>

        <!-- SECTION 4: EXTRA INFORMATION (DYNAMIC ADDITIONS & DEDUCTIONS) / अतिरिक्त जानकारी -->
        <div class="bg-slate-50/70 rounded-2xl p-5 border border-slate-200/80 space-y-4">
            <div class="flex items-center justify-between pb-2 border-b border-slate-200">
                <div class="flex items-center gap-2 text-emerald-800 font-bold text-xs uppercase tracking-wider">
                    <i data-lucide="sliders" class="w-4 h-4 text-emerald-600"></i>
                    <span>Extra Information / अतिरिक्त जानकारी (Dynamic Additions & Deductions)</span>
                </div>
                <a href="{{ route('settings.center-information') }}" target="_blank" class="text-[11px] text-emerald-700 hover:underline flex items-center gap-1 font-semibold">
                    <i data-lucide="settings" class="w-3 h-3"></i>
                    <span>Center Settings</span>
                </a>
            </div>

            <p class="text-xs text-slate-500">
                The fields below are dynamically generated based on categories configured as <strong>"Farmer Wise"</strong> in <strong>Settings → Center Information</strong>.
                Categories configured for <strong>"All Farmers"</strong> are managed centrally and applied automatically.
            </p>

            @php
                $hasFarmerWiseAdditions = !empty($farmerWiseAdditions);
                $hasFarmerWiseDeductions = !empty($farmerWiseDeductions);
            @endphp

            @if($hasFarmerWiseAdditions)
                <div class="space-y-2 pt-1">
                    <h4 class="text-[11px] font-bold text-emerald-800 uppercase tracking-wider flex items-center gap-1.5">
                        <i data-lucide="plus-circle" class="w-3.5 h-3.5 text-emerald-600"></i>
                        <span>Farmer-Wise Additions / किसान-वार जोड़ (Incentive, Subsidy, etc.)</span>
                    </h4>
                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3.5">
                        @foreach($farmerWiseAdditions as $add)
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                                    {{ $add['name'] }} (₹ {{ $add['unit'] ? '/ ' . ltrim($add['unit'], '/') : '' }})
                                </label>
                                <div class="relative">
                                    <input type="number" step="0.01" min="0" 
                                           name="extra_rates[{{ $add['name'] }}]" 
                                           value="{{ old('extra_rates.' . $add['name'], $farmer->getFarmerWiseRate($add['name'])) }}" 
                                           placeholder="0.00"
                                           class="w-full px-3 py-2 text-xs bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 focus:outline-none transition font-semibold text-slate-900">
                                </div>
                                <span class="text-[10px] text-slate-400">Applied per {{ ltrim($add['unit'] ?? 'ltr', '/') }} for this farmer</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if($hasFarmerWiseDeductions)
                <div class="space-y-2 pt-2 border-t border-slate-200/60">
                    <h4 class="text-[11px] font-bold text-rose-800 uppercase tracking-wider flex items-center gap-1.5">
                        <i data-lucide="minus-circle" class="w-3.5 h-3.5 text-rose-600"></i>
                        <span>Farmer-Wise Deductions / किसान-वार कटौती (Building Fund, Grant, etc.)</span>
                    </h4>
                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3.5">
                        @foreach($farmerWiseDeductions as $ded)
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                                    {{ $ded['name'] }} (₹ {{ $ded['unit'] ? '/ ' . ltrim($ded['unit'], '/') : '' }})
                                </label>
                                <div class="relative">
                                    <input type="number" step="0.01" min="0" 
                                           name="extra_rates[{{ $ded['name'] }}]" 
                                           value="{{ old('extra_rates.' . $ded['name'], $farmer->getFarmerWiseRate($ded['name'])) }}" 
                                           placeholder="0.00"
                                           class="w-full px-3 py-2 text-xs bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 focus:outline-none transition font-semibold text-slate-900">
                                </div>
                                <span class="text-[10px] text-slate-400">Applied as {{ $ded['unit'] ?? 'fixed' }} deduction</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if(!$hasFarmerWiseAdditions && !$hasFarmerWiseDeductions)
                <div class="p-3 bg-amber-50 rounded-xl border border-amber-200 text-xs text-amber-800 flex items-center gap-2">
                    <i data-lucide="info" class="w-4 h-4 text-amber-600 shrink-0"></i>
                    <span>All Addition and Deduction types are currently configured as <strong>"All Farmers"</strong> under Center Information. No farmer-specific fields are required.</span>
                </div>
            @endif

            <!-- Central "All Farmers" Notice Banner for Transparency -->
            @if(!empty($allFarmersAdditions) || !empty($allFarmersDeductions))
                <div class="p-3 bg-slate-100/80 rounded-xl border border-slate-200 text-[11px] text-slate-600 space-y-1">
                    <div class="flex items-center gap-1.5 font-bold text-slate-700">
                        <i data-lucide="globe" class="w-3.5 h-3.5 text-emerald-600"></i>
                        <span>Center-Wide Auto Rules (All Farmers):</span>
                    </div>
                    <div class="flex flex-wrap gap-2 pt-0.5">
                        @foreach($allFarmersAdditions as $afa)
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-emerald-50 text-emerald-700 border border-emerald-200 rounded text-[10px] font-bold">
                                + {{ $afa['name'] }}: ₹{{ $afa['amount'] }}{{ $afa['unit'] ?? '/ltr' }}
                            </span>
                        @endforeach
                        @foreach($allFarmersDeductions as $afd)
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-rose-50 text-rose-700 border border-rose-200 rounded text-[10px] font-bold">
                                - {{ $afd['name'] }}: ₹{{ $afd['amount'] }}{{ $afd['unit'] ?? '/ltr' }}
                            </span>
                        @endforeach
                    </div>
                    <span class="text-[10px] text-slate-400 block">These center-wide rates apply automatically to all milk collections and cannot be overridden individually.</span>
                </div>
            @endif

            <!-- INSTALLMENT DEDUCTION PREFERENCE (Matching Reference Images 1-4) -->
            <div class="pt-3 border-t border-slate-200/80">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3.5 bg-white rounded-xl border border-slate-200 shadow-2xs">
                    <div>
                        <span class="text-xs font-bold text-slate-800">Installment Deduction Preference / ऋण किश्त कटौती</span>
                        <p class="text-[11px] text-slate-400">Configure loan / advance repayment deduction on period settlements</p>
                    </div>

                    <!-- Image 4 Style: Installment : [ 1000.00 ₹  ✏️ ] -->
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-bold text-slate-700">Installment :</span>
                        <div onclick="openExtraInfoModal()" 
                             class="inline-flex items-center gap-2.5 px-3 py-1.5 bg-white hover:bg-slate-50 border border-slate-300 hover:border-teal-500 rounded-lg text-xs font-mono font-bold text-slate-900 shadow-2xs cursor-pointer transition"
                             title="Click to edit Installment">
                            <span id="installmentDisplay">
                                @if($farmer->getInstallmentDeductionType() === 'Fixed')
                                    {{ number_format($farmer->getInstallmentAmount(), 2) }} ₹
                                @else
                                    {{ $farmer->getInstallmentDeductionType() }}
                                @endif
                            </span>
                            <span class="text-sky-500 hover:text-sky-700 transition" title="Edit Installment">
                                <svg class="w-3.5 h-3.5 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                </svg>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Hidden inputs for form submission -->
                <input type="hidden" name="installment" id="form_installment" value="{{ old('installment', $farmer->installment ?? 0) }}">
                <input type="hidden" name="installment_deduction_type" id="form_deduction_type" value="{{ old('installment_deduction_type', $farmer->getInstallmentDeductionType()) }}">
            </div>
        </div>

        <!-- SECTION 5: ACCOUNT STATUS, BRANCH & ADDRESS / स्थिति एवं पता -->
        <div class="bg-slate-50/70 rounded-2xl p-5 border border-slate-200/80 space-y-3.5">
            <div class="flex items-center gap-2 pb-2 border-b border-slate-200 text-emerald-800 font-bold text-xs uppercase tracking-wider">
                <i data-lucide="map-pin" class="w-4 h-4 text-emerald-600"></i>
                <span>Account Status & Address / स्थिति एवं पता</span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3.5 pt-1">
                <!-- Status -->
                <div>
                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                        Account Status / स्थिति <span class="text-rose-500">*</span>
                    </label>
                    <select name="status" required class="w-full px-3 py-2 text-xs bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 focus:outline-none transition">
                        <option value="active" {{ old('status', $farmer->status) === 'active' ? 'selected' : '' }}>Active (सक्रिय)</option>
                        <option value="inactive" {{ old('status', $farmer->status) === 'inactive' ? 'selected' : '' }}>Inactive (निष्क्रिय)</option>
                        <option value="blocked" {{ old('status', $farmer->status) === 'blocked' ? 'selected' : '' }}>Blocked (अवरुद्ध)</option>
                    </select>
                </div>

                <!-- Dairy Branch -->
                <div>
                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                        Dairy Branch / मुख्य शाखा
                    </label>
                    <select name="branch_id" class="w-full px-3 py-2 text-xs bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 focus:outline-none transition">
                        <option value="">All Dairy / Main Branch</option>
                        @foreach($branches as $b)
                            <option value="{{ $b->id }}" {{ old('branch_id', $farmer->branch_id) == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Anamat / Security Deposit (if not in deductions) -->
                <div>
                    <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                        Anamat / अमानत (₹)
                    </label>
                    <input type="number" step="0.01" name="anamat" value="{{ old('anamat', $farmer->anamat ?? '0.00') }}" placeholder="0.00"
                           class="w-full px-3 py-2 text-xs bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 focus:outline-none transition">
                    <span class="text-[10px] text-slate-400">Security deposit balance</span>
                </div>
            </div>

            <!-- Address -->
            <div class="pt-1">
                <label class="block text-[11px] font-semibold text-slate-700 mb-1">
                    Full Postal Address / पूरा पता
                </label>
                <textarea name="address" rows="2" placeholder="Full residential village address"
                          class="w-full px-3.5 py-2.5 text-xs bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 focus:outline-none transition">{{ old('address', $farmer->address) }}</textarea>
            </div>
        </div>

        <div class="pt-4 flex items-center justify-between border-t border-slate-100">
            <a href="{{ route('farmers.show', $farmer) }}" class="px-5 py-2.5 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-xl transition">Back</a>
            <div class="flex gap-2">
                <a href="{{ route('farmers.index') }}" class="px-5 py-2.5 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-xl transition">Cancel</a>
                <button type="submit" class="px-6 py-2.5 text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 rounded-xl shadow-xs transition flex items-center gap-2">
                    <i data-lucide="check" class="w-4 h-4"></i>
                    <span>Update Farmer Profile / किसान प्रोफाइल अपडेट करें</span>
                </button>
            </div>
        </div>
    </form>
</div>

<!-- Extra Information Modal (Matching Images 1, 2, 3) -->
<div id="extraInfoModal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4 hidden" style="z-index: 99999 !important;">
    <div class="bg-white rounded-2xl max-w-sm w-full shadow-2xl border border-slate-200 overflow-hidden" onclick="event.stopPropagation()">
        <!-- Header: #002e79 mint/teal -->
        <div class="px-5 py-3.5 flex items-center justify-between" style="background-color: #002e79; color: #ffffff;">
            <h3 class="text-sm font-bold text-white tracking-wide">Extra Information</h3>
            <button type="button" onclick="closeExtraInfoModal()" class="text-white/80 hover:text-white font-bold text-lg leading-none">
                &times;
            </button>
        </div>

        <!-- Body -->
        <div class="p-5 space-y-4 text-xs">
            <div class="flex items-center justify-between gap-4">
                <span class="font-bold text-slate-700">Name :</span>
                <span class="font-bold text-slate-900">Installment</span>
            </div>

            <div class="flex items-center justify-between gap-4">
                <label class="font-bold text-slate-700">Deduction Type :</label>
                <select id="modalDeductionType" onchange="toggleModalAmountField()" class="w-36 px-2.5 py-1.5 border border-slate-300 rounded-lg bg-white font-medium text-slate-800 outline-none focus:ring-1 focus:ring-[#002e79]">
                    <option value="Auto">Auto</option>
                    <option value="DeductionOff">DeductionOff</option>
                    <option value="Fixed">Fixed</option>
                </select>
            </div>

            <div id="modalAmountRow" class="flex items-center justify-between gap-4">
                <label class="font-bold text-slate-700">Amount :</label>
                <input type="number" step="0.01" min="0" id="modalAmountInput" placeholder="0.00" class="w-36 px-2.5 py-1.5 border border-slate-300 rounded-lg bg-white font-mono font-bold text-slate-900 outline-none focus:ring-1 focus:ring-[#002e79]">
            </div>
        </div>

        <!-- Footer Buttons: No (grey) and Save (teal #002e79) -->
        <div class="p-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-2.5">
            <button type="button" onclick="closeExtraInfoModal()" class="px-4 py-1.5 bg-slate-300 hover:bg-slate-400 text-slate-800 font-bold text-xs rounded-lg transition">
                No
            </button>
            <button type="button" onclick="saveExtraInfoModal()" class="px-5 py-1.5 text-white font-bold text-xs rounded-lg shadow-xs transition" style="background-color: #002e79;">
                Save
            </button>
        </div>
    </div>
</div>

<script>
    window.__VEHICLES_LIST__ = {!! json_encode($vehicles->map(fn($v) => [
        'id' => $v->id,
        'vehicle_number' => $v->vehicle_number,
        'vehicle_type' => $v->vehicle_type,
        'route_id' => $v->route_id,
        'assigned_route' => $v->assigned_route ?: ($v->route ? $v->route->name : ''),
        'driver_name' => $v->driver_name ?? '',
    ])) !!};
    window.__ROUTES_LIST__ = {!! json_encode($routes->map(fn($r) => ['id' => $r->id, 'name' => $r->name, 'code' => $r->code])) !!};

    window.openExtraInfoModal = function() {
        const type = document.getElementById('form_deduction_type').value || 'Fixed';
        const amount = document.getElementById('form_installment').value || '0.00';

        document.getElementById('modalDeductionType').value = type;
        document.getElementById('modalAmountInput').value = amount;
        window.toggleModalAmountField();
        document.getElementById('extraInfoModal').classList.remove('hidden');
    };

    window.closeExtraInfoModal = function() {
        document.getElementById('extraInfoModal').classList.add('hidden');
    };

    window.toggleModalAmountField = function() {
        const type = document.getElementById('modalDeductionType').value;
        const row = document.getElementById('modalAmountRow');
        if (type === 'Fixed') {
            row.style.display = 'flex';
        } else {
            row.style.display = 'none';
        }
    };

    window.saveExtraInfoModal = function() {
        const type = document.getElementById('modalDeductionType').value;
        const amount = parseFloat(document.getElementById('modalAmountInput').value) || 0;

        document.getElementById('form_deduction_type').value = type;
        document.getElementById('form_installment').value = (type === 'Fixed') ? amount.toFixed(2) : '0.00';

        const displayEl = document.getElementById('installmentDisplay');
        if (displayEl) {
            displayEl.textContent = (type === 'Fixed') ? amount.toFixed(2) + ' ₹' : type;
        }

        window.closeExtraInfoModal();
    };

    (function() {
        const existingCodes = new Set((@json($existingFarmerCodes ?? [])).map(c => String(c).toUpperCase().trim()));
        const baseSeq = {{ (int) ($nextSeq ?? 1) }};
        const usedNums = new Set();
        existingCodes.forEach(c => {
            const m = c.match(/^(?:[A-Z]{0,6})0*(\d{1,5})(?:_DEL_.*)?$/);
            if (m) usedNums.add(parseInt(m[1], 10));
        });

        const nameEl = document.querySelector('input[name="name"]');
        const codeEl = document.getElementById('edit_farmer_code');
        const autoBtn = document.getElementById('btnAutoEditCode');
        const dupWarn = document.getElementById('editCodeDupWarn');
        if (!codeEl) return;

        function derivePrefix(name) {
            const ascii = String(name || '').toUpperCase().replace(/[^A-Z0-9\s]+/g, ' ').trim();
            const words = ascii ? ascii.split(/\s+/).filter(Boolean) : [];
            if (words.length >= 2) {
                const first = words[0];
                const last = words[words.length - 1];
                const combined = first.slice(0, Math.min(3, first.length)) + last.slice(0, 1);
                if (combined.length >= 2) return combined;
            } else if (words.length === 1 && words[0].length >= 2) {
                return words[0].slice(0, 3);
            }
            return 'FMR';
        }

        function findUnusedCode(name) {
            const prefix = derivePrefix(name);
            let num = Math.max(baseSeq || 1, 1);
            while (num <= 999999) {
                const candidate = prefix + String(num).padStart(4, '0');
                if (!existingCodes.has(candidate) && !usedNums.has(num)) return candidate;
                num++;
            }
            return prefix + Date.now();
        }

        function checkDup() {
            if (!dupWarn) return;
            const val = String(codeEl.value || '').toUpperCase().trim();
            const dup = val !== '' && existingCodes.has(val);
            dupWarn.classList.toggle('hidden', !dup);
        }

        codeEl.addEventListener('input', checkDup);
        if (autoBtn) {
            autoBtn.addEventListener('click', function() {
                codeEl.value = findUnusedCode(nameEl ? nameEl.value : '');
                checkDup();
            });
        }
        checkDup();
    })();
</script>
@endpush
@endsection
