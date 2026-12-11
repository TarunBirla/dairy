<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Mobile - Bill #{{ $invoice->invoice_number }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
    </style>
</head>
<body class="bg-slate-100 min-h-screen flex items-center justify-center p-4">
    @php
        $dairyId = $invoice->dairy_id ?? 1;
        $logoPath = \App\Models\SystemSetting::withoutGlobalScopes()
            ->where('dairy_id', $dairyId)
            ->where('key', 'center_logo_path')
            ->value('value');
        $logoUrl = (!empty($logoPath) && file_exists(public_path($logoPath)))
            ? asset($logoPath)
            : asset('logo.PNG');
        $billingRaw = json_decode((string) \App\Models\SystemSetting::withoutGlobalScopes()
            ->where('dairy_id', $dairyId)
            ->where('key', 'center_billing_info')
            ->value('value'), true) ?: [];
        $dairyName = $billingRaw['name'] ?? (\App\Models\Dairy::find($dairyId)?->name ?? 'SmartDairyWala');
    @endphp

    <div class="max-w-md w-full bg-white rounded-3xl border border-slate-200 shadow-xl p-6 sm:p-8 space-y-5">
        <div class="text-center space-y-2">
            <img src="{{ $logoUrl }}" alt="Logo" class="h-14 w-auto mx-auto object-contain" onerror="this.style.display='none'">
            <h1 class="text-base font-extrabold uppercase text-slate-900">{{ $dairyName }}</h1>
            <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold">
                Bill #{{ $invoice->invoice_number }}
            </div>
        </div>

        <div class="bg-slate-50 border border-slate-200 rounded-2xl p-4 text-center space-y-1">
            <p class="text-xs font-bold text-slate-800">Verify Your Mobile Number / मोबाइल नंबर दर्ज करें</p>
            <p class="text-[11px] text-slate-500">
                Apna registered 10-digit mobile number daalein taaki aap apna Milk Bill dekh sakein.
            </p>
        </div>

        @if(session('error'))
            <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-bold text-center">
                {{ session('error') }}
            </div>
        @endif

        <form method="POST" action="{{ route('public.farmer-bill.verify', ['invoiceId' => $invoice->id, 'token' => $token]) }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">Registered Mobile Number <span class="text-rose-500">*</span></label>
                <input type="tel"
                       name="phone"
                       value="{{ old('phone') }}"
                       required
                       autofocus
                       placeholder="Enter 10-digit mobile number"
                       class="w-full px-4 py-3 text-sm font-mono font-bold border border-slate-300 rounded-xl bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
            </div>

            <button type="submit"
                    class="w-full py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-sm transition cursor-pointer">
                View My Bill / बिल देखें
            </button>
        </form>
    </div>
</body>
</html>
