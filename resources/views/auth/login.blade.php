<!DOCTYPE html>
<html lang="hi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#002e79">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="SmartDairyWala">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('icons/icon-192x192.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('icons/apple-touch-icon.png') }}">
    <title>Portal Sign In | {{ \App\Models\SystemSetting::get('dairy_name', 'SmartDairyWala') }}</title>
    
    <!-- Google Font: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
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
    <!-- Lucide Icons & Alpine.js -->
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://unpkg.com/lucide@latest"></script>

    <style>
        * { font-family: 'Plus Jakarta Sans', sans-serif !important; }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="bg-[#f0f4f9] text-slate-800 antialiased min-h-screen flex items-center justify-center p-3 sm:p-6" 
      x-data="{ 
          showPassword: false,
          loginValue: '{{ old('login', '') }}',
          passwordValue: '',
          selectedRole: null,
          fillCredentials(role, login, password) {
              this.selectedRole = role;
              this.loginValue = login;
              this.passwordValue = password;
          }
      }">

    <div class="max-w-4xl w-full grid grid-cols-1 lg:grid-cols-12 bg-white rounded-3xl shadow-2xl border border-slate-200/90 overflow-hidden">
        
        <!-- Left Column: Professional Login Form (7 Cols on desktop) -->
        <div class="lg:col-span-7 p-6 sm:p-10 flex flex-col justify-between">
            <div>
                <!-- Brand Header -->
                <div class="flex items-center justify-between mb-6">
                    <a href="{{ route('home') }}" class="inline-block transition hover:opacity-90">
                        <img src="{{ asset('logo.PNG') }}" alt="SmartDairyWala" class="h-11 sm:h-12 w-auto object-contain">
                    </a>
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-blue-50 text-[#002e79] border border-blue-200">
                        Enterprise Portal
                    </span>
                </div>

                <!-- Title & Welcome -->
                <div class="mb-5">
                    <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Portal Sign In / लॉगिन करें</h1>
                    <p class="text-xs text-slate-500 mt-1">Access dairy operations, milk collection, rate charts & billing.</p>
                </div>

                <!-- Quick Role Selector Pills for Easy Client Testing -->
                <!-- <div class="mb-5 p-3 rounded-2xl bg-slate-50 border border-slate-200">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-2 flex items-center gap-1">
                        <i data-lucide="zap" class="w-3 h-3 text-amber-500"></i>
                        <span>1-Click Quick Fill Credentials (क्विक लॉगिन):</span>
                    </p>
                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" 
                                @click="fillCredentials('super_admin', 'superadmin@simpledairy.com', 'password')"
                                :class="selectedRole === 'super_admin' ? 'bg-purple-600 text-white border-purple-600 shadow-xs' : 'bg-white text-slate-700 hover:bg-purple-50 border-slate-200'"
                                class="px-3 py-2 rounded-xl border text-xs font-bold transition flex items-center justify-center gap-1.5 cursor-pointer">
                            <span class="text-sm">👑</span>
                            <span>Super Admin</span>
                        </button>

                        <button type="button" 
                                @click="fillCredentials('dairy_admin', 'admin@simpledairy.com', 'password')"
                                :class="selectedRole === 'dairy_admin' ? 'bg-[#002e79] text-white border-[#002e79] shadow-xs' : 'bg-white text-slate-700 hover:bg-blue-50 border-slate-200'"
                                class="px-3 py-2 rounded-xl border text-xs font-bold transition flex items-center justify-center gap-1.5 cursor-pointer">
                            <span class="text-sm">🏢</span>
                            <span>Dairy Admin</span>
                        </button>
                    </div>
                </div> -->

                <!-- Error Alert Box -->
                @if($errors->any())
                    <div class="mb-4 bg-rose-50 border border-rose-200 text-rose-700 text-xs p-3.5 rounded-xl flex items-start gap-2 shadow-2xs">
                        <i data-lucide="alert-circle" class="w-4 h-4 text-rose-600 shrink-0 mt-0.5"></i>
                        <div>
                            <span class="font-bold">Login Failed:</span> {{ $errors->first() }}
                        </div>
                    </div>
                @endif

                @if(session('success'))
                    <div class="mb-4 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs p-3.5 rounded-xl flex items-center gap-2 shadow-2xs">
                        <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600 shrink-0"></i>
                        <span class="font-semibold">{{ session('success') }}</span>
                    </div>
                @endif

                @if(session('info'))
                    <div class="mb-4 bg-blue-50 border border-blue-200 text-blue-700 text-xs p-3.5 rounded-xl flex items-center gap-2">
                        <i data-lucide="info" class="w-4 h-4 text-blue-600 shrink-0"></i>
                        <span>{{ session('info') }}</span>
                    </div>
                @endif

                <!-- Login Form -->
                <form action="{{ route('login.post') }}" method="POST" class="space-y-4">
                    @csrf
                    
                    <!-- Username / Email / Mobile Input -->
                    <div>
                        <label for="login_input" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Email or Mobile Number / ईमेल या मोबाइल नंबर
                        </label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                <i data-lucide="user" class="w-4 h-4"></i>
                            </div>
                            <input 
                                type="text" 
                                id="login_input"
                                name="login" 
                                required 
                                x-model="loginValue"
                                placeholder="e.g. admin@smartdairywala.com or 9876543210" 
                                class="w-full pl-10 pr-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:ring-2 focus:ring-[#002e79]/20 focus:border-[#002e79] focus:outline-none transition font-medium"
                            >
                        </div>
                    </div>

                    <!-- Password Input -->
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="password_input" class="block text-xs font-bold text-slate-700">
                                Password / पासवर्ड
                            </label>
                            <a href="{{ route('password.request') }}" class="text-[11px] font-bold text-[#002e79] hover:underline">
                                Forgot Password? / पासवर्ड भूल गए?
                            </a>
                        </div>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                <i data-lucide="lock" class="w-4 h-4"></i>
                            </div>
                            <input 
                                :type="showPassword ? 'text' : 'password'" 
                                id="password_input"
                                name="password" 
                                required 
                                x-model="passwordValue"
                                placeholder="••••••••" 
                                class="w-full pl-10 pr-10 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:ring-2 focus:ring-[#002e79]/20 focus:border-[#002e79] focus:outline-none transition font-medium"
                            >
                            <button 
                                type="button" 
                                @click="showPassword = !showPassword" 
                                class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 transition"
                                title="Toggle password visibility"
                            >
                                <i :data-lucide="showPassword ? 'eye-off' : 'eye'" class="w-4 h-4"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Remember & Back to website -->
                    <div class="flex items-center justify-between text-xs pt-1">
                        <label class="flex items-center space-x-2 text-slate-600 cursor-pointer select-none">
                            <input type="checkbox" name="remember" class="rounded text-[#002e79] focus:ring-[#002e79] border-slate-300">
                            <span>Keep me logged in</span>
                        </label>
                        <a href="{{ route('home') }}" class="text-[#002e79] hover:underline font-semibold text-xs flex items-center gap-1">
                            <span>Website</span>
                            <i data-lucide="arrow-up-right" class="w-3 h-3"></i>
                        </a>
                    </div>

                    <!-- Submit Button -->
                    <button 
                        type="submit" 
                        class="w-full py-3 bg-[#002e79] hover:bg-[#00235b] text-white font-bold text-xs rounded-xl shadow-lg shadow-blue-900/20 transition transform hover:scale-[1.005] active:scale-[0.99] flex items-center justify-center gap-2 cursor-pointer"
                    >
                        <span>Sign In to Dashboard / लॉगिन करें</span>
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </button>

                    <!-- Create New Dairy Account Link -->
                    <div class="pt-2">
                        <a href="{{ route('register.dairy') }}"
                           class="w-full py-2.5 px-4 bg-[#eef4ff] hover:bg-[#dbe8ff] text-[#002e79] border border-[#002e79]/25 font-bold text-xs rounded-xl transition flex items-center justify-center gap-2">
                            <i data-lucide="building-2" class="w-4 h-4"></i>
                            <span>Create Dairy Account / नई डेयरी रजिस्टर करें</span>
                        </a>
                    </div>
                </form>
            </div>

            <!-- Bottom Security Note -->
            <div class="pt-6 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-400">
                <span class="flex items-center gap-1">
                    <i data-lucide="shield-check" class="w-3.5 h-3.5 text-emerald-600"></i>
                    <span>256-Bit SSL Encrypted</span>
                </span>
                <span>&copy; {{ date('Y') }} SmartDairyWala Management</span>
            </div>
        </div>

        <!-- Right Column: Premium Enterprise Branding Banner (5 Cols on desktop) -->
        <div class="lg:col-span-5 bg-gradient-to-br from-[#001f52] via-[#002e79] to-[#00183f] p-8 sm:p-10 text-white flex flex-col justify-between relative overflow-hidden">
            <!-- Decorative Background Patterns -->
            <div class="absolute -right-16 -top-16 w-56 h-56 rounded-full bg-blue-400/10 blur-2xl pointer-events-none"></div>
            <div class="absolute -left-16 -bottom-16 w-56 h-56 rounded-full bg-emerald-400/10 blur-2xl pointer-events-none"></div>

            <div class="relative z-10">
                <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-white/10 text-blue-200 border border-white/10 mb-4 backdrop-blur-xs">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                    <span>Smart Dairy Platform</span>
                </div>
                
                <h2 class="text-xl sm:text-2xl font-black text-white leading-tight">
                    Next-Gen Dairy Management Suite
                </h2>
                <p class="text-xs text-blue-100/80 mt-2 leading-relaxed">
                    Automating milk procurement, FAT/SNF rate matrix, farmer passbooks, route delivery, and retail POS counters.
                </p>

                <!-- Feature Highlights -->
                <div class="mt-6 space-y-3 text-xs">
                    <div class="flex items-center gap-3 p-2.5 rounded-xl bg-white/5 border border-white/10 backdrop-blur-xs">
                        <div class="w-8 h-8 rounded-lg bg-blue-500/20 text-blue-300 flex items-center justify-center shrink-0">
                            <i data-lucide="milk" class="w-4 h-4"></i>
                        </div>
                        <div>
                            <p class="font-bold text-white">Milk Procurement & Rates</p>
                            <p class="text-[11px] text-blue-200/70">Morning & evening shift collections</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 p-2.5 rounded-xl bg-white/5 border border-white/10 backdrop-blur-xs">
                        <div class="w-8 h-8 rounded-lg bg-emerald-500/20 text-emerald-300 flex items-center justify-center shrink-0">
                            <i data-lucide="users" class="w-4 h-4"></i>
                        </div>
                        <div>
                            <p class="font-bold text-white">Farmer Passbook & Wallets</p>
                            <p class="text-[11px] text-blue-200/70">Advances, settlements & deductions</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 p-2.5 rounded-xl bg-white/5 border border-white/10 backdrop-blur-xs">
                        <div class="w-8 h-8 rounded-lg bg-amber-500/20 text-amber-300 flex items-center justify-center shrink-0">
                            <i data-lucide="shopping-cart" class="w-4 h-4"></i>
                        </div>
                        <div>
                            <p class="font-bold text-white">POS Counter & Cashbook</p>
                            <p class="text-[11px] text-blue-200/70">Retail billing & daily counter tally</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 p-2.5 rounded-xl bg-white/5 border border-white/10 backdrop-blur-xs">
                        <div class="w-8 h-8 rounded-lg bg-purple-500/20 text-purple-300 flex items-center justify-center shrink-0">
                            <i data-lucide="building-2" class="w-4 h-4"></i>
                        </div>
                        <div>
                            <p class="font-bold text-white">Multi-Dairy SaaS Ready</p>
                            <p class="text-[11px] text-blue-200/70">Super Admin multi-tenant management</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bottom Note -->
            <div class="relative z-10 mt-6 pt-4 border-t border-white/10 text-[11px] text-blue-200/70 flex items-center justify-between">
                <span>PWA & Mobile Ready</span>
                <span>Fast & Reliable ⚡</span>
            </div>
        </div>

    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (window.lucide) {
                window.lucide.createIcons();
            }
        });
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function() {
                navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(function() {});
            });
        }
    </script>
</body>
</html>
