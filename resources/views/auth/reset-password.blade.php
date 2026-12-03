<!DOCTYPE html>
<html lang="hi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#002e79">
    <title>Set New Password | {{ \App\Models\SystemSetting::get('dairy_name', 'SmartDairyWala') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        * { font-family: 'Plus Jakarta Sans', sans-serif !important; }
    </style>
</head>
<body class="bg-[#f0f4f9] text-slate-800 antialiased min-h-screen flex items-center justify-center p-4"
      x-data="{ showPass: false, showConfirm: false }">

    <div class="max-w-md w-full bg-white rounded-3xl shadow-2xl border border-slate-200/90 p-6 sm:p-8 space-y-6">
        <div class="flex items-center justify-between">
            <a href="{{ route('home') }}">
                <img src="{{ asset('logo.PNG') }}" alt="SmartDairyWala" class="h-10 w-auto object-contain">
            </a>
            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200">
                Secure Reset
            </span>
        </div>

        <div>
            <h1 class="text-xl font-extrabold text-slate-900 tracking-tight">Create New Password / नया पासवर्ड सेट करें</h1>
            <p class="text-xs text-slate-500 mt-1">
                कृपया अपने खाते के लिए कम से कम 6 अक्षरों का नया सुरक्षित पासवर्ड दर्ज करें।
            </p>
        </div>

        @if($errors->any())
            <div class="bg-rose-50 border border-rose-200 text-rose-700 text-xs p-3.5 rounded-xl flex items-start gap-2.5">
                <i data-lucide="alert-circle" class="w-4 h-4 text-rose-600 shrink-0 mt-0.5"></i>
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <form action="{{ route('password.update') }}" method="POST" class="space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">Email Address / ईमेल पता</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                        <i data-lucide="mail" class="w-4 h-4"></i>
                    </div>
                    <input type="email"
                           name="email"
                           value="{{ old('email', $email) }}"
                           required
                           readonly
                           class="w-full pl-10 pr-3.5 py-2.5 text-xs bg-slate-100 border border-slate-200 rounded-xl text-slate-600 font-semibold">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">New Password / नया पासवर्ड *</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                        <i data-lucide="lock" class="w-4 h-4"></i>
                    </div>
                    <input :type="showPass ? 'text' : 'password'"
                           name="password"
                           required
                           minlength="6"
                           placeholder="Minimum 6 characters"
                           class="w-full pl-10 pr-10 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:ring-2 focus:ring-[#002e79]/20 focus:border-[#002e79] focus:outline-none font-medium">
                    <button type="button" @click="showPass = !showPass" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600">
                        <i :data-lucide="showPass ? 'eye-off' : 'eye'" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">Confirm Password / पासवर्ड कन्फर्म करें *</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                        <i data-lucide="shield-check" class="w-4 h-4"></i>
                    </div>
                    <input :type="showConfirm ? 'text' : 'password'"
                           name="password_confirmation"
                           required
                           minlength="6"
                           placeholder="Re-enter new password"
                           class="w-full pl-10 pr-10 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:ring-2 focus:ring-[#002e79]/20 focus:border-[#002e79] focus:outline-none font-medium">
                    <button type="button" @click="showConfirm = !showConfirm" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600">
                        <i :data-lucide="showConfirm ? 'eye-off' : 'eye'" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>

            <button type="submit"
                    class="w-full py-3 bg-[#002e79] hover:bg-[#001f52] text-white font-bold text-xs rounded-xl shadow-lg shadow-blue-900/20 transition flex items-center justify-center gap-2 cursor-pointer">
                <i data-lucide="check-circle" class="w-4 h-4"></i>
                <span>Update Password / पासवर्ड बदलें</span>
            </button>
        </form>

        <div class="pt-4 border-t border-slate-100 flex items-center justify-between text-xs">
            <a href="{{ route('login') }}" class="text-[#002e79] hover:underline font-bold flex items-center gap-1">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                <span>Back to Login</span>
            </a>
            <span class="text-[11px] text-slate-400">&copy; {{ date('Y') }} SmartDairyWala</span>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (window.lucide) window.lucide.createIcons();
        });
    </script>
</body>
</html>
