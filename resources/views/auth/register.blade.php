<!DOCTYPE html>
<html lang="hi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#002e79">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('icons/icon-192x192.png') }}">
    <title>Create Dairy Account | {{ \App\Models\SystemSetting::get('dairy_name', 'SmartDairyWala') }}</title>

    <!-- Google Font: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ["'Plus Jakarta Sans'", "sans-serif"],
                    },
                    colors: {
                        brand: {
                            50:  '#eef4ff',
                            100: '#dbe8ff',
                            200: '#b8d0ff',
                            500: '#002e79',
                            600: '#002765',
                            700: '#001f52',
                            800: '#00183f',
                        }
                    }
                }
            }
        }
    </script>

    <!-- Alpine.js & Lucide Icons -->
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://unpkg.com/lucide@latest"></script>

    <!-- jQuery & Select2 for Searchable Dropdowns -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <style>
        * { font-family: 'Plus Jakarta Sans', sans-serif !important; }
        [x-cloak] { display: none !important; }
        .select2-container { width: 100% !important; }
        .select2-container--default .select2-selection--single {
            height: 38px !important;
            border: 1px solid #e2e8f0 !important;
            border-radius: 0.75rem !important;
            background-color: #ffffff !important;
            display: flex !important;
            align-items: center !important;
            padding: 0 0.5rem !important;
            font-size: 0.75rem !important;
            font-weight: 500 !important;
        }
        .select2-container--default .select2-selection--single .select2-selection__rendered {
            color: #1e293b !important;
            line-height: 1.25rem !important;
            padding-left: 0.25rem !important;
        }
        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 36px !important;
            right: 6px !important;
        }
        .select2-dropdown {
            border-color: #cbd5e1 !important;
            border-radius: 0.75rem !important;
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.12) !important;
            overflow: hidden !important;
            font-size: 0.75rem !important;
        }
        .select2-search--dropdown .select2-search__field {
            border: 1px solid #cbd5e1 !important;
            border-radius: 0.5rem !important;
            padding: 6px 10px !important;
            font-size: 0.75rem !important;
            outline: none !important;
        }
        .select2-results__option--highlighted[aria-selected] {
            background-color: #002e79 !important;
        }
    </style>
</head>
<body class="bg-[#f0f4f9] text-slate-800 antialiased min-h-screen py-6 px-3 sm:px-6 flex flex-col items-center justify-center"
      x-data="dairyRegistrationWizard()"
      x-init="init()">

    <div class="max-w-5xl w-full space-y-4">

        <!-- Top Centered Header -->
        <div class="flex flex-col items-center text-center gap-2">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-2 transition hover:opacity-90">
                <img src="{{ asset('logo.PNG') }}" alt="SmartDairyWala" class="h-10 sm:h-11 w-auto object-contain">
            </a>
            <h1 class="text-xl sm:text-2xl font-extrabold text-[#002e79] tracking-tight">
                Create an Account / नई डेयरी रजिस्टर करें
            </h1>
        </div>

        <!-- Validation / Server Error Banner -->
        @if($errors->any())
            <div class="bg-rose-50 border border-rose-200 text-rose-800 text-xs p-3.5 rounded-2xl shadow-2xs flex items-start gap-2.5">
                <i data-lucide="alert-circle" class="w-4 h-4 text-rose-600 shrink-0 mt-0.5"></i>
                <div>
                    <p class="font-bold">कृपया नीचे दी गई जानकारी जांचें:</p>
                    <ul class="list-disc list-inside mt-0.5 space-y-0.5">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        <!-- Main 2-Column Registration Card -->
        <div class="bg-white rounded-3xl shadow-xl border border-slate-200/90 overflow-hidden grid grid-cols-1 lg:grid-cols-12">

            <!-- LEFT COLUMN (6 cols): Application Charges & Plans (Matching SmartDairyWala Theme) -->
            <div class="lg:col-span-6 p-6 sm:p-8 bg-white border-b lg:border-b-0 lg:border-r border-slate-200 flex flex-col justify-between">
                <div class="space-y-5">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-base sm:text-lg font-extrabold text-[#002e79]">Application Charges:</h2>
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200">
                            7 Days Free Trial Included
                        </span>
                    </div>

                    @forelse($plans as $plan)
                        @php
                            $features = is_array($plan->features) ? $plan->features : [];
                            $useTwoCols = count($features) >= 4;
                        @endphp
                        <div class="p-4 rounded-2xl {{ $plan->is_trial ? 'bg-[#eef4ff]/60 border border-[#002e79]/20' : 'bg-slate-50 border border-slate-200/80' }} space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center flex-wrap gap-1.5">
                                    <span class="font-extrabold text-sm text-slate-900">{{ $plan->name }}</span>
                                    @if($plan->badge)
                                        <span class="px-2 py-0.5 rounded-full text-[9px] font-bold uppercase {{ $plan->is_trial ? 'bg-emerald-100 text-emerald-800' : 'bg-blue-100 text-[#002e79]' }}">
                                            {{ $plan->badge }}
                                        </span>
                                    @endif
                                </div>
                                <span class="font-extrabold text-sm {{ $plan->is_trial ? 'text-[#002e79]' : 'text-slate-800' }} shrink-0">
                                    ₹ {{ number_format((float) $plan->price, 2) }}
                                </span>
                            </div>

                            @if($plan->subtitle)
                                <p class="text-[11px] text-slate-500">{{ $plan->subtitle }}</p>
                            @endif

                            @if(!empty($features))
                                @if($useTwoCols)
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-4 gap-y-1 text-xs text-slate-600">
                                        @foreach($features as $feat)
                                            <div class="flex items-center gap-1.5">
                                                <span class="w-1.5 h-1.5 rounded-full bg-[#002e79] shrink-0"></span>
                                                <span>{{ $feat }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <ul class="text-xs text-slate-600 list-disc list-inside space-y-0.5">
                                        @foreach($features as $feat)
                                            <li>{{ $feat }}</li>
                                        @endforeach
                                    </ul>
                                @endif
                            @endif
                        </div>
                    @empty
                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 text-xs text-slate-500">
                            7 Days Free Trial with SmartDairyWala features is active on registration.
                        </div>
                    @endforelse

                    @if($modules->isNotEmpty())
                        <div class="pt-1">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-2">
                                Included in Your 7-Day Free Trial ({{ $modules->count() }} Modules):
                            </p>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach($modules as $mod)
                                    <span class="px-2 py-0.5 rounded-md bg-blue-50 text-[#002e79] border border-blue-100 text-[10px] font-semibold">
                                        {{ $mod->name }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                <div class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-400">
                    <span class="flex items-center gap-1">
                        <i data-lucide="shield-check" class="w-3.5 h-3.5 text-emerald-600"></i>
                        <span>Instant Dairy Activation</span>
                    </span>
                    <span>SmartDairyWala Cloud</span>
                </div>
            </div>

            <!-- RIGHT COLUMN (6 cols): 3-Step Wizard Form -->
            <div class="lg:col-span-6 p-6 sm:p-8 bg-[#f7faff] flex flex-col justify-between">
                <form action="{{ route('register.dairy.submit') }}" method="POST" id="dairyRegisterForm" class="flex-1 flex flex-col justify-between space-y-5">
                    @csrf

                    <div>
                        <!-- 3-Step Indicator Header -->
                        <div class="grid grid-cols-3 gap-2 mb-6 pb-4 border-b border-slate-200/80">
                            <!-- Step 1 Indicator -->
                            <button type="button" @click="goToStep(1)" class="flex flex-col items-center text-center group cursor-pointer focus:outline-none">
                                <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-extrabold border-2 transition"
                                     :class="step === 1 ? 'bg-[#002e79] text-white border-[#002e79] shadow-sm' : (step > 1 ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-slate-500 border-slate-300')">
                                    <span x-show="step <= 1">1</span>
                                    <span x-show="step > 1">✓</span>
                                </div>
                                <span class="mt-1.5 text-[11px] font-bold transition"
                                      :class="step === 1 ? 'text-[#002e79]' : (step > 1 ? 'text-emerald-700' : 'text-slate-500')">
                                    Personal Details
                                </span>
                            </button>

                            <!-- Step 2 Indicator -->
                            <button type="button" @click="if (otpVerified) goToStep(2)" class="flex flex-col items-center text-center group focus:outline-none"
                                    :class="otpVerified ? 'cursor-pointer' : 'cursor-not-allowed'">
                                <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-extrabold border-2 transition"
                                     :class="step === 2 ? 'bg-[#002e79] text-white border-[#002e79] shadow-sm' : (step > 2 ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-slate-500 border-slate-300')">
                                    <span x-show="step <= 2">2</span>
                                    <span x-show="step > 2">✓</span>
                                </div>
                                <span class="mt-1.5 text-[11px] font-bold transition"
                                      :class="step === 2 ? 'text-[#002e79]' : (step > 2 ? 'text-emerald-700' : 'text-slate-500')">
                                    Center Details
                                </span>
                            </button>

                            <!-- Step 3 Indicator -->
                            <button type="button" @click="if (otpVerified && step2Valid()) goToStep(3)" class="flex flex-col items-center text-center group focus:outline-none"
                                    :class="(otpVerified && step2Valid()) ? 'cursor-pointer' : 'cursor-not-allowed'">
                                <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-extrabold border-2 transition"
                                     :class="step === 3 ? 'bg-[#002e79] text-white border-[#002e79] shadow-sm' : 'bg-white text-slate-500 border-slate-300'">
                                    3
                                </div>
                                <span class="mt-1.5 text-[11px] font-bold transition"
                                      :class="step === 3 ? 'text-[#002e79]' : 'text-slate-500'">
                                    Center Settings
                                </span>
                            </button>
                        </div>

                        <!-- Inline Step Error / Status Box -->
                        <div x-show="clientError" x-cloak class="mb-4 bg-rose-50 border border-rose-200 text-rose-700 text-xs px-3.5 py-2.5 rounded-xl flex items-center gap-2">
                            <i data-lucide="alert-circle" class="w-4 h-4 text-rose-600 shrink-0"></i>
                            <span x-text="clientError" class="font-semibold"></span>
                        </div>
                        <div x-show="otpMessage" x-cloak class="mb-4 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs px-3.5 py-2.5 rounded-xl flex items-center gap-2">
                            <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600 shrink-0"></i>
                            <span x-text="otpMessage" class="font-semibold"></span>
                        </div>

                        <!-- ==================== STEP 1: PERSONAL DETAILS ==================== -->
                        <div x-show="step === 1" class="space-y-3.5">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">First Name <span class="text-rose-500">*</span></label>
                                    <input type="text" name="first_name" x-model="form.first_name" placeholder="First Name"
                                           class="w-full px-3.5 py-2.5 text-xs bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-[#002e79]/20 focus:border-[#002e79] focus:outline-none font-medium">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Last Name <span class="text-rose-500">*</span></label>
                                    <input type="text" name="last_name" x-model="form.last_name" placeholder="Last Name"
                                           class="w-full px-3.5 py-2.5 text-xs bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-[#002e79]/20 focus:border-[#002e79] focus:outline-none font-medium">
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">
                                    Email (लॉगिन के लिए ईमेल) <span class="text-rose-500">*</span>
                                </label>
                                <input type="email" name="email" x-model="form.email" placeholder="example@dairy.com"
                                       class="w-full px-3.5 py-2.5 text-xs bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-[#002e79]/20 focus:border-[#002e79] focus:outline-none font-medium">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Mobile <span class="text-rose-500">*</span></label>
                                <input type="tel" name="mobile" x-model="form.mobile" maxlength="10" placeholder="10-digit Mobile Number"
                                       class="w-full px-3.5 py-2.5 text-xs bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-[#002e79]/20 focus:border-[#002e79] focus:outline-none font-medium font-mono">
                            </div>

                            <!-- Checkboxes matching reference -->
                            <div class="space-y-2 pt-1 text-xs">
                                <label class="flex items-center gap-2 cursor-pointer select-none">
                                    <input type="checkbox" name="accept_terms" value="1" x-model="form.accept_terms"
                                           class="rounded text-[#002e79] focus:ring-[#002e79] border-slate-300">
                                    <span class="text-slate-700">
                                        I have read and agreed to the
                                        <button type="button" @click="legalModal = 'terms'" class="text-[#002e79] font-bold hover:underline">Terms &amp; Conditions</button>
                                    </span>
                                </label>

                                <label class="flex items-center gap-2 cursor-pointer select-none">
                                    <input type="checkbox" name="accept_privacy" value="1" x-model="form.accept_privacy"
                                           class="rounded text-[#002e79] focus:ring-[#002e79] border-slate-300">
                                    <span class="text-slate-700">
                                        I have read and understood the
                                        <button type="button" @click="legalModal = 'privacy'" class="text-[#002e79] font-bold hover:underline">Privacy Policy</button>
                                    </span>
                                </label>

                                <label class="flex items-center gap-2 cursor-pointer select-none">
                                    <input type="checkbox" x-model="hasReferral"
                                           class="rounded text-[#002e79] focus:ring-[#002e79] border-slate-300">
                                    <span class="text-slate-700">I have a referral code / Dealer Code / Promo Code</span>
                                </label>

                                <div x-show="hasReferral" x-cloak class="pt-1">
                                    <input type="text" name="referral_code" x-model="form.referral_code" placeholder="Enter Referral / Dealer / Promo Code"
                                           class="w-full px-3.5 py-2 text-xs bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-[#002e79]/20 focus:border-[#002e79] focus:outline-none uppercase font-mono">
                                </div>
                            </div>

                            <!-- Step 1 Request OTP Button Row -->
                            <div class="flex items-center justify-between pt-2">
                                <a href="{{ route('login') }}" class="text-xs font-bold text-[#002e79] hover:underline flex items-center gap-1">
                                    <span>&larr; Back to Login</span>
                                </a>

                                <button type="button"
                                        @click="requestOtp()"
                                        :disabled="otpLoading"
                                        class="px-5 py-2.5 rounded-xl text-xs font-bold transition flex items-center gap-2 cursor-pointer shadow-sm"
                                        :class="step1BasicReady() ? 'bg-[#002e79] hover:bg-[#001f52] text-white' : 'bg-[#002e79]/60 hover:bg-[#002e79]/80 text-white'">
                                    <span x-show="!otpLoading" x-text="otpRequested ? 'Resend OTP' : 'Request OTP'"></span>
                                    <span x-show="otpLoading" x-cloak>Sending...</span>
                                </button>
                            </div>

                            <!-- OTP & Password Section (Opens below after clicking Request OTP) -->
                            <div x-show="otpRequested" x-cloak class="mt-3 p-4 rounded-2xl bg-white border border-[#002e79]/25 shadow-xs space-y-3">
                                <div class="flex items-center justify-between">
                                    <p class="text-[11px] font-extrabold text-[#002e79] uppercase tracking-wider">
                                        OTP Verification &amp; Password Setup
                                    </p>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                        Default OTP: 1234
                                    </span>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Enter OTP <span class="text-rose-500">*</span></label>
                                    <input type="text" name="otp" x-model="form.otp" maxlength="6" placeholder="Enter 4-digit OTP (1234)"
                                           class="w-full px-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:ring-2 focus:ring-[#002e79]/20 focus:border-[#002e79] focus:outline-none font-mono font-bold tracking-widest">
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Set Password <span class="text-rose-500">*</span></label>
                                        <div class="relative">
                                            <input :type="showPass ? 'text' : 'password'" name="password" x-model="form.password" placeholder="Min 6 characters"
                                                   class="w-full px-3.5 pr-9 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:ring-2 focus:ring-[#002e79]/20 focus:border-[#002e79] focus:outline-none">
                                            <button type="button" @click="showPass = !showPass" class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-slate-400 hover:text-slate-600">
                                                <i :data-lucide="showPass ? 'eye-off' : 'eye'" class="w-4 h-4"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Confirm Password <span class="text-rose-500">*</span></label>
                                        <div class="relative">
                                            <input :type="showConfirmPass ? 'text' : 'password'" name="password_confirmation" x-model="form.password_confirmation" placeholder="Re-enter password"
                                                   class="w-full px-3.5 pr-9 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:ring-2 focus:ring-[#002e79]/20 focus:border-[#002e79] focus:outline-none">
                                            <button type="button" @click="showConfirmPass = !showConfirmPass" class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-slate-400 hover:text-slate-600">
                                                <i :data-lucide="showConfirmPass ? 'eye-off' : 'eye'" class="w-4 h-4"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <div class="flex justify-end pt-1">
                                    <button type="button" @click="verifyStep1AndNext()"
                                            class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-sm transition cursor-pointer flex items-center gap-1.5">
                                        <span>Verify &amp; Next</span>
                                        <span>&rarr;</span>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- ==================== STEP 2: CENTER DETAILS ==================== -->
                        <div x-show="step === 2" x-cloak class="space-y-3.5">
                            <p class="text-[11px] text-slate-500 leading-relaxed">
                                Location information is collected to identify your dairy center and provide location-specific services.
                            </p>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Dairy name <span class="text-rose-500">*</span></label>
                                <input type="text" name="dairy_name" x-model="form.dairy_name" placeholder="e.g. Gopal Milk Dairy"
                                       class="w-full px-3.5 py-2.5 text-xs bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-[#002e79]/20 focus:border-[#002e79] focus:outline-none font-medium">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Village <span class="text-rose-500">*</span></label>
                                <input type="text" name="village" x-model="form.village" placeholder="Village / Town"
                                       class="w-full px-3.5 py-2.5 text-xs bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-[#002e79]/20 focus:border-[#002e79] focus:outline-none font-medium">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Taluka</label>
                                <input type="text" name="taluka" x-model="form.taluka" placeholder="Taluka / Tehsil"
                                       class="w-full px-3.5 py-2.5 text-xs bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-[#002e79]/20 focus:border-[#002e79] focus:outline-none font-medium">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">District <span class="text-rose-500">*</span></label>
                                <input type="text" name="district" x-model="form.district" placeholder="District"
                                       class="w-full px-3.5 py-2.5 text-xs bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-[#002e79]/20 focus:border-[#002e79] focus:outline-none font-medium">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">State <span class="text-rose-500">*</span></label>
                                <select name="state" x-model="form.state"
                                        class="w-full px-3.5 py-2.5 text-xs bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-[#002e79]/20 focus:border-[#002e79] focus:outline-none font-medium">
                                    <option value="">Tap To Select</option>
                                    @foreach($states as $st)
                                        <option value="{{ $st }}">{{ $st }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="flex items-center justify-between pt-3">
                                <button type="button" @click="goToStep(1)"
                                        class="px-4 py-2.5 bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-bold rounded-xl transition cursor-pointer">
                                    &larr; Back
                                </button>
                                <button type="button" @click="goStep3()"
                                        class="px-6 py-2.5 bg-[#002e79] hover:bg-[#001f52] text-white text-xs font-bold rounded-xl shadow-sm transition cursor-pointer">
                                    Next &rarr;
                                </button>
                            </div>
                        </div>

                        <!-- ==================== STEP 3: CENTER SETTINGS ==================== -->
                        <div x-show="step === 3" x-cloak class="space-y-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Collection Type <span class="text-rose-500">*</span></label>
                                <select name="collection_type" x-model="form.collection_type"
                                        class="w-full px-3.5 py-2.5 text-xs bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-[#002e79]/20 focus:border-[#002e79] focus:outline-none font-medium">
                                    <option value="">Tap To Select</option>
                                    @foreach($collectionTypes as $ct)
                                        <option value="{{ $ct }}">{{ $ct }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Milk Type <span class="text-rose-500">*</span></label>
                                <select name="milk_type" x-model="form.milk_type"
                                        class="w-full px-3.5 py-2.5 text-xs bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-[#002e79]/20 focus:border-[#002e79] focus:outline-none font-medium">
                                    <option value="">Tap To Select</option>
                                    @foreach($milkTypes as $mt)
                                        <option value="{{ $mt }}">{{ $mt }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Collection Shift <span class="text-rose-500">*</span></label>
                                <select name="collection_shift" x-model="form.collection_shift"
                                        class="w-full px-3.5 py-2.5 text-xs bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-[#002e79]/20 focus:border-[#002e79] focus:outline-none font-medium">
                                    <option value="">Tap To Select</option>
                                    @foreach($collectionShifts as $cs)
                                        <option value="{{ $cs }}">{{ $cs }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Payment Period <span class="text-rose-500">*</span></label>
                                <select name="payment_period" x-model="form.payment_period"
                                        class="w-full px-3.5 py-2.5 text-xs bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-[#002e79]/20 focus:border-[#002e79] focus:outline-none font-medium">
                                    <option value="">Tap To Select</option>
                                    @foreach($paymentPeriods as $pp)
                                        <option value="{{ $pp }}">{{ $pp }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="flex items-center justify-between pt-4">
                                <button type="button" @click="goToStep(2)"
                                        class="px-4 py-2.5 bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-bold rounded-xl transition cursor-pointer">
                                    &larr; Back
                                </button>
                                <button type="button" @click="submitFinish()"
                                        :disabled="submitting"
                                        class="px-6 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-md transition cursor-pointer flex items-center gap-1.5">
                                    <span x-show="!submitting">Finish &amp; Create Dairy ✓</span>
                                    <span x-show="submitting" x-cloak>Creating Dairy...</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Bottom Important Note Box (Matching Reference Screenshots) -->
        <div class="bg-white rounded-2xl border border-slate-200/90 px-5 py-4 shadow-2xs text-xs text-slate-700 space-y-2 leading-relaxed">
            <p>
                <span class="font-bold text-rose-600">Note :</span>
                This application is useful/developed for Milk Collection Dairy/Center owners only. With this application, owner can manage dairy account including Daily milk collection, Cattle Feed, Advance/Loan, Farmer payments.
            </p>
            <p class="text-slate-600">
                If you are the farmer or milk producer then this application is not useful for you.
            </p>
        </div>
    </div>

    <!-- Terms & Privacy Info Modal -->
    <div x-show="legalModal !== null" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
        <div @click.away="legalModal = null" class="bg-white rounded-2xl border border-slate-200 shadow-2xl max-w-md w-full overflow-hidden">
            <div class="px-5 py-3.5 bg-[#002e79] text-white flex items-center justify-between">
                <h3 class="text-sm font-bold" x-text="legalModal === 'terms' ? 'Terms & Conditions' : 'Privacy Policy'"></h3>
                <button type="button" @click="legalModal = null" class="text-white/80 hover:text-white text-lg leading-none">&times;</button>
            </div>
            <div class="p-5 text-xs text-slate-600 space-y-2.5 leading-relaxed">
                <template x-if="legalModal === 'terms'">
                    <div class="space-y-2">
                        <p>SmartDairyWala is a cloud dairy management platform intended strictly for Milk Collection Centers, Dairy Owners, and Dairy Staff.</p>
                        <p>Your account includes a 7-day free trial. Dairy records remain isolated per registered dairy tenant.</p>
                    </div>
                </template>
                <template x-if="legalModal === 'privacy'">
                    <div class="space-y-2">
                        <p>Your name, email, mobile number, and center location are used exclusively for authentication, password recovery, center setup, and billing support.</p>
                        <p>We do not sell or share your dairy or farmer data with third parties.</p>
                    </div>
                </template>
            </div>
            <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex justify-end">
                <button type="button" @click="legalModal = null" class="px-4 py-1.5 bg-[#002e79] text-white text-xs font-bold rounded-lg cursor-pointer">Close</button>
            </div>
        </div>
    </div>

    <script>
        function dairyRegistrationWizard() {
            return {
                step: 1,
                otpRequested: {{ old('otp') || $errors->hasAny(['otp', 'password', 'dairy_name', 'village', 'district', 'state', 'collection_type', 'milk_type', 'collection_shift', 'payment_period']) ? 'true' : 'false' }},
                otpVerified: {{ $errors->hasAny(['dairy_name', 'village', 'district', 'state', 'collection_type', 'milk_type', 'collection_shift', 'payment_period']) ? 'true' : 'false' }},
                otpLoading: false,
                submitting: false,
                hasReferral: {{ old('referral_code') ? 'true' : 'false' }},
                showPass: false,
                showConfirmPass: false,
                legalModal: null,
                clientError: '',
                otpMessage: '',
                form: {
                    first_name: @json(old('first_name', '')),
                    last_name: @json(old('last_name', '')),
                    email: @json(old('email', '')),
                    mobile: @json(old('mobile', '')),
                    accept_terms: {{ old('accept_terms', true) ? 'true' : 'false' }},
                    accept_privacy: {{ old('accept_privacy', true) ? 'true' : 'false' }},
                    referral_code: @json(old('referral_code', '')),
                    otp: @json(old('otp', '')),
                    password: '',
                    password_confirmation: '',
                    dairy_name: @json(old('dairy_name', '')),
                    village: @json(old('village', '')),
                    taluka: @json(old('taluka', '')),
                    district: @json(old('district', '')),
                    state: @json(old('state', '')),
                    collection_type: @json(old('collection_type', '')),
                    milk_type: @json(old('milk_type', '')),
                    collection_shift: @json(old('collection_shift', '')),
                    payment_period: @json(old('payment_period', '')),
                },
                init() {
                    @if($errors->hasAny(['collection_type', 'milk_type', 'collection_shift', 'payment_period']))
                        this.step = 3;
                    @elseif($errors->hasAny(['dairy_name', 'village', 'taluka', 'district', 'state']))
                        this.step = 2;
                    @else
                        this.step = 1;
                    @endif
                    this.$nextTick(() => {
                        if (window.lucide) window.lucide.createIcons();
                    });
                },
                step1BasicReady() {
                    const digits = (this.form.mobile || '').replace(/\D/g, '');
                    return this.form.first_name.trim() !== ''
                        && this.form.last_name.trim() !== ''
                        && this.form.email.trim() !== ''
                        && digits.length >= 10
                        && this.form.accept_terms
                        && this.form.accept_privacy;
                },
                step2Valid() {
                    return this.form.dairy_name.trim() !== ''
                        && this.form.village.trim() !== ''
                        && this.form.district.trim() !== ''
                        && this.form.state.trim() !== '';
                },
                goToStep(target) {
                    this.clientError = '';
                    this.step = target;
                },
                async requestOtp() {
                    this.clientError = '';
                    this.otpMessage = '';

                    if (!this.form.first_name.trim() || !this.form.last_name.trim()) {
                        this.clientError = 'कृपया First Name और Last Name दर्ज करें।';
                        return;
                    }
                    if (!this.form.email.trim() || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(this.form.email.trim())) {
                        this.clientError = 'कृपया सही Email पता दर्ज करें (लॉगिन के लिए)।';
                        return;
                    }
                    const digits = (this.form.mobile || '').replace(/\D/g, '');
                    if (digits.length < 10) {
                        this.clientError = 'कृपया 10 अंकों का Mobile नंबर दर्ज करें।';
                        return;
                    }
                    if (!this.form.accept_terms || !this.form.accept_privacy) {
                        this.clientError = 'कृपया Terms & Conditions और Privacy Policy स्वीकार करें।';
                        return;
                    }

                    this.otpLoading = true;
                    try {
                        const res = await fetch(@json(route('register.dairy.send-otp')), {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                            },
                            body: JSON.stringify({
                                first_name: this.form.first_name,
                                last_name: this.form.last_name,
                                email: this.form.email,
                                mobile: digits.slice(-10),
                                accept_terms: this.form.accept_terms ? 1 : 0,
                                accept_privacy: this.form.accept_privacy ? 1 : 0,
                                referral_code: this.hasReferral ? this.form.referral_code : '',
                            }),
                        });

                        const data = await res.json();
                        if (!res.ok || !data.success) {
                            this.clientError = data.message || 'OTP अनुरोध में त्रुटि आई।';
                            return;
                        }

                        this.otpRequested = true;
                        this.otpMessage = data.message || 'OTP तैयार है (Default OTP: 1234)। कृपया नीचे OTP और पासवर्ड दर्ज करें।';
                        this.$nextTick(() => {
                            if (window.lucide) window.lucide.createIcons();
                        });
                    } catch (e) {
                        this.clientError = 'नेटवर्क त्रुटि। कृपया पुनः प्रयास करें।';
                    } finally {
                        this.otpLoading = false;
                    }
                },
                verifyStep1AndNext() {
                    this.clientError = '';
                    this.otpMessage = '';

                    if ((this.form.otp || '').trim() !== '1234') {
                        this.clientError = 'कृपया सही OTP दर्ज करें (Default OTP: 1234)।';
                        return;
                    }
                    if (!this.form.password || this.form.password.length < 6) {
                        this.clientError = 'पासवर्ड कम से कम 6 अक्षरों का होना चाहिए।';
                        return;
                    }
                    if (this.form.password !== this.form.password_confirmation) {
                        this.clientError = 'Password और Confirm Password मेल नहीं खा रहे हैं।';
                        return;
                    }

                    this.otpVerified = true;
                    this.step = 2;
                },
                goStep3() {
                    this.clientError = '';
                    if (!this.form.dairy_name.trim()) {
                        this.clientError = 'कृपया अपनी Dairy का नाम दर्ज करें।';
                        return;
                    }
                    if (!this.form.village.trim()) {
                        this.clientError = 'कृपया Village दर्ज करें।';
                        return;
                    }
                    if (!this.form.district.trim()) {
                        this.clientError = 'कृपया District दर्ज करें।';
                        return;
                    }
                    if (!this.form.state.trim()) {
                        this.clientError = 'कृपया State चुनें।';
                        return;
                    }
                    this.step = 3;
                },
                submitFinish() {
                    this.clientError = '';
                    if (!this.form.collection_type) {
                        this.clientError = 'कृपया Collection Type चुनें।';
                        return;
                    }
                    if (!this.form.milk_type) {
                        this.clientError = 'कृपया Milk Type चुनें।';
                        return;
                    }
                    if (!this.form.collection_shift) {
                        this.clientError = 'कृपया Collection Shift चुनें।';
                        return;
                    }
                    if (!this.form.payment_period) {
                        this.clientError = 'कृपया Payment Period चुनें।';
                        return;
                    }

                    this.submitting = true;
                    document.getElementById('dairyRegisterForm').submit();
                }
            };
        }

        document.addEventListener('DOMContentLoaded', function() {
            if (window.lucide) window.lucide.createIcons();
            if (window.jQuery && jQuery.fn.select2) {
                jQuery('select').each(function() {
                    const $sel = jQuery(this);
                    if ($sel.hasClass('select2-hidden-accessible')) return;
                    $sel.select2({
                        width: '100%',
                        minimumResultsForSearch: 0,
                        placeholder: 'Tap To Select'
                    });
                    $sel.on('select2:open', function() {
                        setTimeout(function() {
                            const f = document.querySelector('.select2-container--open .select2-search__field');
                            if (f) f.focus();
                        }, 15);
                    });
                    $sel.on('select2:select select2:clear', function() {
                        const nativeEl = this;
                        if (nativeEl._x_model && typeof nativeEl._x_model.set === 'function') {
                            nativeEl._x_model.set(nativeEl.value);
                        }
                        nativeEl.dispatchEvent(new Event('input', { bubbles: true }));
                        nativeEl.dispatchEvent(new Event('change', { bubbles: true }));
                    });
                });
            }
        });
    </script>
</body>
</html>
