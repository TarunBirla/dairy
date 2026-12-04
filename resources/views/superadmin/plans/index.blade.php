@extends('layouts.app')

@section('title', 'Subscription Plans (CRUD) | Super Admin')
@section('header_title', 'Subscription Plans Management / प्लान्स प्रबंधन')
@section('breadcrumb', 'Super Admin / Plans')

@section('header_action')
    <button type="button" onclick="window.dispatchEvent(new CustomEvent('open-create-plan'))"
            class="inline-flex items-center gap-1.5 px-4 py-2 bg-[#002e79] hover:bg-[#001f52] text-white font-bold text-xs rounded-xl shadow-xs transition cursor-pointer">
        <i data-lucide="plus-circle" class="w-4 h-4"></i>
        <span>+ Create New Plan</span>
    </button>
@endsection

@section('content')
<div class="space-y-6"
     x-data="plansManager()"
     x-init="init()"
     @open-create-plan.window="openCreate()">

    <!-- Validation Error Banner -->
    @if($errors->any())
        <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-2xl text-xs">
            <p class="font-bold mb-1">कृपया नीचे दी गई त्रुटियां ठीक करें:</p>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Hero Info Banner -->
    <div class="bg-gradient-to-r from-[#001f52] via-[#002e79] to-purple-800 text-white p-5 rounded-2xl shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-white/15 text-blue-100 border border-white/15">
                    Public Registration Plans
                </span>
                <a href="{{ route('register.dairy') }}" target="_blank" class="text-[11px] underline text-emerald-200 hover:text-white flex items-center gap-1">
                    <span>Preview /register Page</span>
                    <i data-lucide="external-link" class="w-3 h-3"></i>
                </a>
            </div>
            <h2 class="text-base sm:text-lg font-extrabold mt-1">
                डेयरी रजिस्ट्रेशन प्लान्स व पैकेज (Dynamic Pricing &amp; Features)
            </h2>
            <p class="text-xs text-blue-100/80 mt-0.5">
                यहाँ से बनाए गए या अपडेट किए गए सभी एक्टिव प्लान्स सीधे <code class="bg-white/15 px-1.5 py-0.5 rounded">/register</code> पेज पर दिखते हैं।
            </p>
        </div>
        <button type="button" @click="openCreate()"
                class="shrink-0 inline-flex items-center gap-2 px-4 py-2.5 bg-white text-[#002e79] hover:bg-blue-50 font-bold text-xs rounded-xl shadow-sm transition cursor-pointer">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>नया प्लान जोड़ें</span>
        </button>
    </div>

    <!-- KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-2xs">
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">TOTAL PLANS</span>
            <p class="text-3xl font-black text-slate-900 mt-1">{{ $totalPlans }}</p>
            <p class="text-[11px] text-slate-400 mt-0.5">Configured subscription packages</p>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-2xs">
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">ACTIVE ON /REGISTER</span>
            <p class="text-3xl font-black text-emerald-600 mt-1">{{ $activePlans }}</p>
            <p class="text-[11px] text-slate-400 mt-0.5">Visible to new dairy owners</p>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-2xs">
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">ACTIVE TRIAL PLANS</span>
            <p class="text-3xl font-black text-[#002e79] mt-1">{{ $trialPlans }}</p>
            <p class="text-[11px] text-slate-400 mt-0.5">Auto-assigned on new signup</p>
        </div>
    </div>

    <!-- Plans Cards Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @forelse($plans as $plan)
            @php
                $planPayload = [
                    'id' => $plan->id,
                    'name' => $plan->name,
                    'price' => (float) $plan->price,
                    'billing_cycle' => $plan->billing_cycle,
                    'duration_days' => (int) $plan->duration_days,
                    'badge' => $plan->badge ?? '',
                    'subtitle' => $plan->subtitle ?? '',
                    'features_text' => implode("\n", is_array($plan->features) ? $plan->features : []),
                    'modules' => is_array($plan->modules) ? $plan->modules : [],
                    'is_trial' => (bool) $plan->is_trial,
                    'is_active' => (bool) $plan->is_active,
                    'sort_order' => (int) $plan->sort_order,
                ];
            @endphp
            <div class="bg-white rounded-2xl border {{ $plan->is_active ? 'border-slate-200' : 'border-rose-200 opacity-75' }} shadow-2xs p-5 flex flex-col justify-between space-y-4">
                <div class="space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="flex flex-wrap items-center gap-1.5 mb-1">
                                @if($plan->badge)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $plan->is_trial ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-blue-50 text-[#002e79] border border-blue-200' }}">
                                        {{ $plan->badge }}
                                    </span>
                                @endif
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $plan->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                    {{ $plan->is_active ? 'Active' : 'Hidden' }}
                                </span>
                                <span class="text-[10px] text-slate-400 font-mono">#{{ $plan->sort_order }}</span>
                            </div>
                            <h3 class="text-sm font-extrabold text-slate-900">{{ $plan->name }}</h3>
                            @if($plan->subtitle)
                                <p class="text-[11px] text-slate-500 mt-0.5">{{ $plan->subtitle }}</p>
                            @endif
                        </div>
                        <div class="text-right shrink-0">
                            <p class="text-lg font-black text-[#002e79]">₹ {{ number_format((float) $plan->price, 2) }}</p>
                            <span class="text-[10px] font-semibold text-slate-400">{{ $plan->billing_cycle }} ({{ $plan->duration_days }}d)</span>
                        </div>
                    </div>

                    @if(!empty($plan->features))
                        <div class="bg-slate-50 rounded-xl p-3 border border-slate-100">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1.5">Features</p>
                            <ul class="space-y-1 text-xs text-slate-700">
                                @foreach($plan->features as $feat)
                                    <li class="flex items-start gap-1.5">
                                        <span class="text-emerald-600 font-bold mt-0.5">•</span>
                                        <span>{{ $feat }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if(!empty($plan->modules))
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Included Modules ({{ count($plan->modules) }})</p>
                            <div class="flex flex-wrap gap-1">
                                @foreach($plan->modules as $modCode)
                                    <span class="px-1.5 py-0.5 rounded bg-purple-50 text-purple-800 border border-purple-100 text-[10px] font-semibold">
                                        {{ $modCode }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button type="button"
                            @click='openEdit(@json($planPayload))'
                            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-[#eef4ff] hover:bg-blue-100 text-[#002e79] text-xs font-bold transition cursor-pointer">
                        <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                        <span>Edit Plan</span>
                    </button>

                    <form method="POST" action="{{ route('superadmin.plans.destroy', $plan->id) }}"
                          onsubmit="return confirm('क्या आप निश्चित रूप से प्लान ' + @js($plan->name) + ' को हटाना चाहते हैं?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                                class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold transition cursor-pointer">
                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                            <span>Delete</span>
                        </button>
                    </form>
                </div>
            </div>
        @empty
            <div class="col-span-full bg-white rounded-2xl border border-slate-200 p-10 text-center">
                <p class="text-sm font-bold text-slate-700">अभी कोई प्लान नहीं बनाया गया है।</p>
                <p class="text-xs text-slate-400 mt-1">ऊपर "+ Create New Plan" पर क्लिक करके पहला प्लान बनाएं।</p>
            </div>
        @endforelse
    </div>

    <!-- Create / Edit Plan Modal -->
    <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-3 sm:p-6 overflow-y-auto">
        <div @click.away="modalOpen = false" class="bg-white rounded-3xl border border-slate-200 shadow-2xl w-full max-w-2xl overflow-hidden my-auto">
            <div class="px-6 py-4 bg-gradient-to-r from-[#001f52] to-[#002e79] text-white flex items-center justify-between">
                <div>
                    <h3 class="text-base font-extrabold" x-text="isEdit ? 'Edit Subscription Plan' : 'Create New Subscription Plan'"></h3>
                    <p class="text-[11px] text-blue-100/80">यहाँ से सेव किया गया प्लान तुरंत /register पेज पर दिखाई देगा।</p>
                </div>
                <button type="button" @click="modalOpen = false" class="text-white/80 hover:text-white text-xl leading-none cursor-pointer">&times;</button>
            </div>

            <form :action="isEdit ? ('/superadmin/plans/' + form.id) : '{{ route('superadmin.plans.store') }}'" method="POST" class="p-6 space-y-4 max-h-[82vh] overflow-y-auto">
                @csrf
                <template x-if="isEdit">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Plan Name *</label>
                        <input type="text" name="name" x-model="form.name" required placeholder="e.g. Advance Plan - One Year - 3200"
                               class="w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:ring-2 focus:ring-[#002e79]/20 focus:border-[#002e79] focus:outline-none font-semibold">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Price (₹) *</label>
                        <input type="number" step="0.01" min="0" name="price" x-model="form.price" required placeholder="0.00"
                               class="w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:ring-2 focus:ring-[#002e79]/20 focus:border-[#002e79] focus:outline-none font-mono font-bold">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Billing Cycle Label *</label>
                        <input type="text" name="billing_cycle" x-model="form.billing_cycle" required placeholder="One Year / 7 Days / Monthly"
                               class="w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:ring-2 focus:ring-[#002e79]/20 focus:border-[#002e79] focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Duration (Days) *</label>
                        <input type="number" min="1" name="duration_days" x-model="form.duration_days" required placeholder="365"
                               class="w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:ring-2 focus:ring-[#002e79]/20 focus:border-[#002e79] focus:outline-none font-mono">
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Badge</label>
                            <input type="text" name="badge" x-model="form.badge" placeholder="Popular / Free Trial"
                                   class="w-full px-3 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:ring-2 focus:ring-[#002e79]/20 focus:border-[#002e79] focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Sort Order</label>
                            <input type="number" min="0" name="sort_order" x-model="form.sort_order"
                                   class="w-full px-3 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:ring-2 focus:ring-[#002e79]/20 focus:border-[#002e79] focus:outline-none font-mono">
                        </div>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Short Subtitle (Optional)</label>
                        <input type="text" name="subtitle" x-model="form.subtitle" placeholder="Short description for dairy owners"
                               class="w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:ring-2 focus:ring-[#002e79]/20 focus:border-[#002e79] focus:outline-none">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            Plan Features (हर लाइन में एक फीचर लिखें)
                        </label>
                        <textarea name="features_text" rows="5" x-model="form.features_text"
                                  placeholder="Standard Plan all features&#10;Multiple Collection&#10;Multiple Rate Chart (Fat/SNF)&#10;POS Counter & Can Management"
                                  class="w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:ring-2 focus:ring-[#002e79]/20 focus:border-[#002e79] focus:outline-none leading-relaxed"></textarea>
                    </div>
                </div>

                <!-- Modules Included -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-2">Included Modules in This Plan</label>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                        @foreach($modules as $mod)
                            <label class="flex items-center gap-2 px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 hover:bg-blue-50/50 cursor-pointer text-xs">
                                <input type="checkbox" name="modules[]" value="{{ $mod->code }}" x-model="form.modules"
                                       class="rounded text-[#002e79] focus:ring-[#002e79] border-slate-300">
                                <span class="font-semibold text-slate-700 truncate">{{ $mod->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <!-- Status Toggles -->
                <div class="flex flex-wrap items-center gap-6 pt-1">
                    <label class="flex items-center gap-2 cursor-pointer text-xs font-bold text-slate-700">
                        <input type="checkbox" name="is_active" value="1" x-model="form.is_active"
                               class="rounded text-emerald-600 focus:ring-emerald-600 border-slate-300">
                        <span>Active (Show on /register page)</span>
                    </label>

                    <label class="flex items-center gap-2 cursor-pointer text-xs font-bold text-slate-700">
                        <input type="checkbox" name="is_trial" value="1" x-model="form.is_trial"
                               class="rounded text-[#002e79] focus:ring-[#002e79] border-slate-300">
                        <span>Is Free Trial Plan</span>
                    </label>
                </div>

                <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button type="button" @click="modalOpen = false"
                            class="px-4 py-2 bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-bold rounded-xl cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit"
                            class="px-5 py-2 bg-[#002e79] hover:bg-[#001f52] text-white text-xs font-bold rounded-xl shadow-sm cursor-pointer">
                        <span x-text="isEdit ? 'Update Plan ✓' : 'Save New Plan ✓'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
function plansManager() {
    return {
        modalOpen: false,
        isEdit: false,
        form: {
            id: null,
            name: '',
            price: 0,
            billing_cycle: 'One Year',
            duration_days: 365,
            badge: '',
            subtitle: '',
            features_text: '',
            modules: [],
            is_trial: false,
            is_active: true,
            sort_order: 1,
        },
        init() {
            if (window.lucide) window.lucide.createIcons();
        },
        openCreate() {
            this.isEdit = false;
            this.form = {
                id: null,
                name: '',
                price: '',
                billing_cycle: 'One Year',
                duration_days: 365,
                badge: '',
                subtitle: '',
                features_text: '',
                modules: ['procurement', 'milk_sales', 'pos_billing', 'reports'],
                is_trial: false,
                is_active: true,
                sort_order: {{ $totalPlans + 1 }},
            };
            this.modalOpen = true;
            this.$nextTick(() => {
                if (window.lucide) window.lucide.createIcons();
            });
        },
        openEdit(plan) {
            this.isEdit = true;
            this.form = {
                id: plan.id,
                name: plan.name || '',
                price: plan.price ?? 0,
                billing_cycle: plan.billing_cycle || 'One Year',
                duration_days: plan.duration_days || 365,
                badge: plan.badge || '',
                subtitle: plan.subtitle || '',
                features_text: plan.features_text || '',
                modules: Array.isArray(plan.modules) ? [...plan.modules] : [],
                is_trial: !!plan.is_trial,
                is_active: !!plan.is_active,
                sort_order: plan.sort_order ?? 0,
            };
            this.modalOpen = true;
            this.$nextTick(() => {
                if (window.lucide) window.lucide.createIcons();
            });
        },
    };
}
</script>
@endpush
