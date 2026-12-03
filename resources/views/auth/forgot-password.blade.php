<!DOCTYPE html>
<html lang="hi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#002e79">
    <title>Forgot Password | {{ \App\Models\SystemSetting::get('dairy_name', 'SmartDairyWala') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        * { font-family: 'Plus Jakarta Sans', sans-serif !important; }
    </style>
</head>
<body class="bg-[#f0f4f9] text-slate-800 antialiased min-h-screen flex items-center justify-center p-4">

    <div class="max-w-md w-full bg-white rounded-3xl shadow-2xl border border-slate-200/90 p-6 sm:p-8 space-y-6">
        <div class="flex items-center justify-between">
            <a href="{{ route('home') }}">
                <img src="{{ asset('logo.PNG') }}" alt="SmartDairyWala" class="h-10 w-auto object-contain">
            </a>
            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-blue-50 text-[#002e79] border border-blue-200">
                Account Recovery
            </span>
        </div>

        <div>
            <h1 class="text-xl font-extrabold text-slate-900 tracking-tight">Forgot Password / पासवर्ड रीसेट</h1>
            <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                अपना पंजीकृत ईमेल पता या मोबाइल नंबर दर्ज करें। हम आपके ईमेल पर पासवर्ड बदलने का सुरक्षित लिंक भेज देंगे।
            </p>
        </div>

        @if(session('success'))
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs p-3.5 rounded-xl space-y-2">
                <div class="flex items-start gap-2.5">
                    <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600 shrink-0 mt-0.5"></i>
                    <span class="font-semibold">{{ session('success') }}</span>
                </div>
                @if(session('mail_delivery_proof'))
                    @php $proof = session('mail_delivery_proof'); @endphp
                    <div class="bg-white/80 border border-emerald-200/80 rounded-lg p-2.5 text-[11px] font-mono text-slate-700 space-y-1">
                        <div class="font-bold text-emerald-800 font-sans">✅ Server Delivery Confirmation:</div>
                        <div>• Mailer: <strong>{{ $proof['host'] }}</strong></div>
                        <div>• From: {{ $proof['from'] }} &rarr; To: {{ $proof['to'] }}</div>
                        <div class="break-all text-emerald-700">• Server Response: <strong>{{ $proof['ack'] }}</strong></div>
                    </div>
                @endif
            </div>
        @endif

        @if($errors->any())
            <div class="bg-rose-50 border border-rose-200 text-rose-700 text-xs p-3.5 rounded-xl flex items-start gap-2.5 break-words">
                <i data-lucide="alert-circle" class="w-4 h-4 text-rose-600 shrink-0 mt-0.5"></i>
                <span class="leading-relaxed">{{ $errors->first() }}</span>
            </div>
        @endif

        <form action="{{ route('password.email') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label for="login_input" class="block text-xs font-bold text-slate-700 mb-1.5">
                    Registered Email or Mobile / पंजीकृत ईमेल या मोबाइल
                </label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                        <i data-lucide="mail" class="w-4 h-4"></i>
                    </div>
                    <input type="text"
                           id="login_input"
                           name="login"
                           value="{{ old('login') }}"
                           required
                           autofocus
                           placeholder="e.g. admin@smartdairywala.com or 9876543210"
                           class="w-full pl-10 pr-3.5 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:ring-2 focus:ring-[#002e79]/20 focus:border-[#002e79] focus:outline-none font-medium">
                </div>
            </div>

            <button type="submit"
                    class="w-full py-3 bg-[#002e79] hover:bg-[#001f52] text-white font-bold text-xs rounded-xl shadow-lg shadow-blue-900/20 transition flex items-center justify-center gap-2 cursor-pointer">
                <i data-lucide="send" class="w-4 h-4"></i>
                <span>Send Reset Link on Email / लिंक भेजें</span>
            </button>
        </form>

        <div class="pt-4 border-t border-slate-100 flex items-center justify-between text-xs">
            <a href="{{ route('login') }}" class="text-[#002e79] hover:underline font-bold flex items-center gap-1">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                <span>Back to Login / लॉगिन पर जाएं</span>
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
