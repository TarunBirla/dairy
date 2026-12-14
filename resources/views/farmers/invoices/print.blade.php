<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bill #{{ $invoice->invoice_number }} - {{ $farmer->name }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #f1f5f9;
            color: #000000;
        }
        .font-mono {
            font-family: 'JetBrains Mono', monospace;
        }
        @page {
            size: A4 portrait;
            margin: 6mm 8mm;
        }
        @media print {
            body {
                background-color: #ffffff !important;
                color: #000000 !important;
                margin: 0 !important;
                padding: 0 !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .no-print {
                display: none !important;
            }
            .invoice-page {
                box-shadow: none !important;
                border: none !important;
                margin: 0 auto !important;
                padding: 0 !important;
                max-width: 100% !important;
                width: 100% !important;
                page-break-inside: avoid !important;
            }
        }
        .bill-table {
            width: 100%;
            border: 1.5px solid #000000;
            border-collapse: collapse;
        }
        .bill-table th, .bill-table td {
            border: 1px solid #000000;
            padding: 3px 6px;
        }
    </style>
</head>
<body class="py-4 px-2 sm:px-6">

    @php
        $invDairyId = $invoice->dairy_id ?? 1;
        $settings = \App\Models\SystemSetting::withoutGlobalScopes()
            ->where('dairy_id', $invDairyId)
            ->pluck('value', 'key');
        $billingInfoRaw = json_decode($settings['center_billing_info'] ?? '{}', true) ?: [];
        $dairyObj = \App\Models\Dairy::find($invDairyId);
        $dairyName = $billingInfoRaw['name'] ?? ($dairyObj?->name ?? 'SmartDairyWala');
        $dairyAddress = $billingInfoRaw['address'] ?? ($dairyObj?->address ?? 'Bediya, Bediya, khargone');
        $dairyPhone = $billingInfoRaw['phone'] ?? ($dairyObj?->phone ?? '9753441810');
        $contactPerson = 'KAMLESH MALVIYA';

        $catBreakdown = $invoice->getCategoryDeductionsBreakdown();

        // Calculate total remaining debt and deposits
        $totalRemainingDebt = 0.0;
        $totalDeposits = 0.0;

        $deductionRows = [];
        foreach ($catBreakdown as $b) {
            $cName = $b['name'] ?? 'Deduction';
            $orig = (float) ($b['original_balance'] ?? 0);
            $ded = (float) ($b['deducted_amount'] ?? 0);
            $rem = (float) ($b['remaining_balance'] ?? 0);
            $isWallet = !empty($b['is_wallet']);
            $cLower = strtolower($cName);

            $isDeposit = str_contains($cLower, 'grocery') || str_contains($cLower, 'tds') || str_contains($cLower, 'deposit') || str_contains($cLower, 'anamat');

            if ($isDeposit) {
                $depAmt = $orig > 0 ? $orig : $ded;
                $deductionRows[] = [
                    'type' => $cName,
                    'total_balance' => $orig > 0 ? number_format($orig, 2) : '-',
                    'deduction' => number_format($ded, 2),
                    'balance' => '-',
                    'deposit' => $depAmt > 0 ? number_format($depAmt, 2) : '-',
                ];
                $totalDeposits += $depAmt;
            } else {
                $isDebt = $orig > 0 || str_contains($cLower, 'advance') || str_contains($cLower, 'loan') || str_contains($cLower, 'feed') || str_contains($cLower, 'food') || $isWallet;

                if ($isDebt && $orig > 0) {
                    $totalRemainingDebt += $rem;
                    $deductionRows[] = [
                        'type' => $cName,
                        'total_balance' => '-' . number_format($orig, 2),
                        'deduction' => number_format($ded, 2),
                        'balance' => $rem > 0 ? '-' . number_format($rem, 2) : '-',
                        'deposit' => '-',
                    ];
                } else {
                    $deductionRows[] = [
                        'type' => $cName,
                        'total_balance' => '-',
                        'deduction' => number_format($ded, 2),
                        'balance' => '-',
                        'deposit' => '-',
                    ];
                }
            }
        }

        if ((float)($farmer->anamat ?? 0) > 0 && !collect($deductionRows)->contains(fn($r) => str_contains(strtolower($r['type']), 'anamat'))) {
            $anamatVal = (float)$farmer->anamat;
            $deductionRows[] = [
                'type' => 'Deposit / Anamat',
                'total_balance' => number_format($anamatVal, 2),
                'deduction' => '0.00',
                'balance' => '-',
                'deposit' => number_format($anamatVal, 2),
            ];
            $totalDeposits += $anamatVal;
        }

        // Group collections by Shift
        $shiftGroups = $collections->groupBy(function($c) {
            return ucfirst(strtolower($c->shift));
        });

        $grandQuantity = (float) $invoice->total_quantity;
        $grandAmount = (float) $invoice->milk_amount;
        $grandAvgFat = $collections->count() > 0 ? (float) $collections->avg('fat') : 0.0;
        $grandAvgClr = $collections->count() > 0 ? (float) ($collections->avg('clr') ?: $collections->avg('snf')) : 0.0;
        $grandAvgRate = $grandQuantity > 0 ? ($grandAmount / $grandQuantity) : 0.0;

        // Target WhatsApp mobile number: Farmer's mobile number (so clicking WhatsApp sends directly to the farmer)
        $farmerPhoneRaw = trim((string) ($farmer->phone ?? ''));
        $waPhoneDigits = ltrim(preg_replace('/[^0-9]/', '', $farmerPhoneRaw), '0');
        if (strlen($waPhoneDigits) === 10) {
            $waPhoneDigits = '91' . $waPhoneDigits;
        }
        $customLogoPath = $settings['center_logo_path'] ?? '';
        $billLogoUrl = (!empty($customLogoPath) && file_exists(public_path($customLogoPath)))
            ? asset($customLogoPath)
            : asset('logo.PNG');
        $invoiceBillFormat = $settings['invoice_bill_format'] ?? 'Format-1';
        $publicBillUrl = \Illuminate\Support\Facades\Route::has('public.farmer-bill')
            ? $invoice->getPublicShareUrl()
            : route('farmer-invoices.print', $invoice->id);

        $waLines = [
            "*" . strtoupper($dairyName) . "*",
            "*Farmer Milk Bill / किसान दूध बिल*",
            "Bill No: *" . $invoice->invoice_number . "*",
            "Farmer: " . $farmer->farmer_code . " - " . strtoupper($farmer->name),
            "Period: " . $invoice->period_start->format('d/m/Y') . " to " . $invoice->period_end->format('d/m/Y'),
            "------------------------",
            "Total Milk: *" . number_format($grandQuantity, 2) . " Ltr*",
            "Avg FAT: " . number_format($grandAvgFat, 1) . "% | CLR/SNF: " . number_format($grandAvgClr, 1),
            "Milk Amount: Rs. " . number_format($invoice->total_amount, 2),
            "Deductions: Rs. " . number_format($invoice->total_deduction, 2),
            "*Net Payment: Rs. " . number_format($invoice->net_payment, 2) . "*",
            "Current Balance: " . ($totalRemainingDebt > 0 ? "- Rs. " . number_format($totalRemainingDebt, 2) : "Rs. 0.00"),
            "------------------------",
            "View / Print Bill: " . $publicBillUrl,
        ];
        $waTextEncoded = rawurlencode(implode("\n", $waLines));
        $waShareUrl = !empty($waPhoneDigits)
            ? "https://wa.me/{$waPhoneDigits}?text={$waTextEncoded}"
            : "";
    @endphp

    <!-- Top Action Bar (hidden when printing) -->
    <div class="max-w-[210mm] mx-auto mb-3 flex flex-wrap items-center justify-between gap-2 no-print">
        @if(empty($isPublicView))
            <a href="{{ route('farmer-invoices.show', $invoice->id) }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-700 hover:text-black bg-white border border-slate-300 px-3 py-1.5 rounded-lg shadow-xs transition">
                ← Back to Invoice View
            </a>
        @else
            <div class="text-xs font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 px-3 py-1.5 rounded-lg">
                Verified Farmer Bill View
            </div>
        @endif
        <div class="flex items-center gap-2">
            @if(empty($isPublicView))
                <button type="button"
                        onclick="openWhatsAppInvoice()"
                        title="Send invoice on WhatsApp to Farmer ({{ $farmerPhoneRaw ?: 'Not Set' }})"
                        class="inline-flex items-center gap-1.5 text-xs font-bold text-white bg-[#25D366] hover:bg-[#1ebe57] px-3.5 py-1.5 rounded-lg shadow-xs transition cursor-pointer">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-4 h-4 shrink-0">
                        <path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91C2.13 13.66 2.59 15.36 3.45 16.86L2.05 22L7.3 20.62C8.75 21.41 10.38 21.83 12.04 21.83C17.5 21.83 21.95 17.38 21.95 11.92C21.95 9.27 20.92 6.78 19.05 4.91C17.18 3.03 14.69 2 12.04 2ZM17.6 15.96C17.36 16.63 16.21 17.24 15.65 17.32C15.16 17.4 14.54 17.43 13.86 17.21C13.45 17.08 12.92 16.9 12.24 16.61C9.41 15.39 7.56 12.54 7.42 12.35C7.28 12.16 6.27 10.82 6.27 9.43C6.27 8.04 7 7.36 7.26 7.08C7.52 6.8 7.82 6.73 8 6.73C8.19 6.73 8.38 6.73 8.54 6.74C8.71 6.75 8.95 6.68 9.18 7.23C9.42 7.8 9.99 9.19 10.06 9.33C10.13 9.47 10.18 9.64 10.09 9.83C10 10.02 9.95 10.14 9.81 10.3C9.67 10.46 9.51 10.66 9.39 10.78C9.25 10.92 9.11 11.07 9.27 11.34C9.43 11.61 9.98 12.51 10.8 13.24C11.86 14.18 12.75 14.47 13.02 14.61C13.29 14.75 13.45 14.73 13.61 14.55C13.77 14.37 14.3 13.75 14.49 13.47C14.68 13.19 14.87 13.24 15.13 13.34C15.39 13.44 16.79 14.12 17.08 14.27C17.37 14.41 17.56 14.48 17.63 14.6C17.7 14.72 17.7 15.29 17.6 15.96Z"/>
                    </svg>
                    <span>WhatsApp ({{ $farmerPhoneRaw ?: 'Farmer Phone' }})</span>
                </button>
            @endif
            <button onclick="window.print()" class="inline-flex items-center gap-1.5 text-xs font-bold text-white bg-black hover:bg-slate-800 px-4 py-1.5 rounded-lg shadow-xs transition cursor-pointer">
                Print Receipt
            </button>
        </div>
    </div>

    <script>
        function openWhatsAppInvoice() {
            var directUrl = @json($waShareUrl);
            if (!directUrl) {
                var num = prompt('Farmer mobile number not found. Enter 10-digit WhatsApp number:');
                if (!num) return;
                num = num.replace(/[^0-9]/g, '').replace(/^0+/, '');
                if (num.length === 10) num = '91' + num;
                directUrl = 'https://wa.me/' + num + '?text={{ $waTextEncoded }}';
            }
            window.open(directUrl, '_blank', 'noopener,noreferrer');
        }
    </script>

    <!-- Main Printable Receipt Page (Matching reference media_1795106381953_1f928e0e.png) -->
    <div class="invoice-page max-w-[210mm] mx-auto bg-white p-5 rounded-xl border border-slate-300 shadow-sm text-black text-xs leading-normal">

        <!-- 1. Dairy Header (Responsive & Print-Clean) -->
        <div class="flex flex-wrap sm:flex-nowrap items-center justify-between gap-2 pb-2 mb-2">
            <!-- Left Logo -->
            <div class="w-16 sm:w-24 shrink-0">
                <img src="{{ $billLogoUrl }}" alt="Logo" class="h-14 sm:h-16 w-auto max-w-full object-contain"
                     onerror="this.style.display='none'">
            </div>

            <!-- Center Dairy Details -->
            <div class="text-center flex-1 min-w-[150px] px-1">
                <h1 class="text-sm sm:text-base font-extrabold uppercase tracking-wide text-black leading-snug">{{ $dairyName }}</h1>
                <p class="text-[11px] sm:text-xs text-black mt-0.5 font-medium leading-snug">{{ $dairyAddress }}</p>
            </div>

            <!-- Right Bill No & Contact -->
            <div class="w-full sm:w-auto sm:min-w-[160px] shrink-0 text-center sm:text-right text-[11px] font-semibold border-t sm:border-t-0 border-slate-200 pt-1 sm:pt-0">
                <div>Bill No. <span class="font-bold">{{ $invoice->invoice_number }}</span></div>
                <div class="mt-0.5 break-words">{{ $contactPerson }}: <span class="font-mono">{{ $dairyPhone }}</span></div>
            </div>
        </div>

        <!-- 2. Farmer Name & Period Bar -->
        <div class="flex flex-wrap items-center justify-between gap-1 font-bold text-xs sm:text-[13px] border-t border-black pt-2 pb-1.5 mb-1">
            <div>
                {{ $farmer->farmer_code }} - {{ strtoupper($farmer->name) }}
            </div>
            <div>
                Date: {{ $invoice->period_start->format('d/m/Y') }} To {{ $invoice->period_end->format('d/m/Y') }}
            </div>
        </div>

        <!-- 3. Milk Collection Details Table (Format-1: Shift Grouped | Format-2: Combined Same Section) -->
        <div class="mb-3">
            @if($invoiceBillFormat === 'Format-2')
                <table class="bill-table text-[11px] mb-1">
                    <thead>
                        <tr class="font-bold text-center">
                            <th class="w-20">Date</th>
                            <th class="w-20">Shift</th>
                            <th class="w-20">Milk Type</th>
                            <th class="text-right w-24">Liter</th>
                            <th class="text-right w-16">FAT</th>
                            <th class="text-right w-16">CLR</th>
                            <th class="text-right w-20">Rate</th>
                            <th class="text-right w-28">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($collections as $c)
                            @php
                                $cMilk = (float) $c->gross_amount > 0 ? (float) $c->gross_amount : ((float) $c->quantity_liters * (float) ($c->applied_rate ?: $c->calculated_rate ?: 0));
                                $milkTypeLabel = ucfirst(strtolower(trim((string) ($c->milk_type ?: 'Cow'))));
                                $shiftLabel = ucfirst(strtolower(trim((string) ($c->shift ?: 'Morning'))));
                            @endphp
                            <tr>
                                <td class="text-center font-mono">{{ \Carbon\Carbon::parse($c->collection_date)->format('d/m/Y') }}</td>
                                <td class="text-center font-semibold">{{ $shiftLabel }}</td>
                                <td class="text-center font-bold">{{ $milkTypeLabel }}</td>
                                <td class="text-right font-mono">{{ number_format($c->quantity_liters, 2) }}</td>
                                <td class="text-right font-mono">{{ number_format($c->fat ?? 0, 1) }}</td>
                                <td class="text-right font-mono">{{ number_format(($c->clr ?: $c->snf) ?? 0, 1) }}</td>
                                <td class="text-right font-mono">{{ number_format($c->applied_rate ?: $c->calculated_rate ?: 0, 2) }}</td>
                                <td class="text-right font-mono font-bold">{{ number_format($cMilk, 2) }}</td>
                            </tr>
                        @endforeach
                        <tr class="font-bold">
                            <td colspan="3" class="text-center uppercase">Total Milk</td>
                            <td class="text-right font-mono">{{ number_format($grandQuantity, 2) }}</td>
                            <td class="text-right font-mono">{{ number_format($grandAvgFat, 1) }}</td>
                            <td class="text-right font-mono">{{ number_format($grandAvgClr, 1) }}</td>
                            <td class="text-right font-mono">{{ number_format($grandAvgRate, 2) }}</td>
                            <td class="text-right font-mono">{{ number_format($grandAmount, 2) }}</td>
                        </tr>
                    </tbody>
                </table>
            @else
                @foreach($shiftGroups as $shiftName => $sCollections)
                    @php
                        $sQty = (float) $sCollections->sum('quantity_liters');
                        $sAmount = (float) $sCollections->sum(function($c) {
                            return (float) $c->gross_amount > 0 ? (float) $c->gross_amount : ((float) $c->quantity_liters * (float) ($c->applied_rate ?: $c->calculated_rate ?: 0));
                        });
                        $sAvgFat = (float) $sCollections->avg('fat');
                        $sAvgClr = (float) ($sCollections->avg('clr') ?: $sCollections->avg('snf'));
                        $sAvgRate = $sQty > 0 ? ($sAmount / $sQty) : 0.0;
                    @endphp

                    <div class="text-center font-bold text-xs py-1">{{ $shiftName }}</div>

                    <table class="bill-table text-[11px] mb-1">
                        <thead>
                            <tr class="font-bold text-center">
                                <th class="w-12">Date</th>
                                <th class="w-20">Milk Type</th>
                                <th class="text-right w-24">Liter</th>
                                <th class="text-right w-16">FAT</th>
                                <th class="text-right w-16">CLR</th>
                                <th class="text-right w-20">Rate</th>
                                <th class="text-right w-28">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($sCollections as $c)
                                @php
                                    $cMilk = (float) $c->gross_amount > 0 ? (float) $c->gross_amount : ((float) $c->quantity_liters * (float) ($c->applied_rate ?: $c->calculated_rate ?: 0));
                                    $milkTypeLabel = ucfirst(strtolower(trim((string) ($c->milk_type ?: 'Cow'))));
                                @endphp
                                <tr>
                                    <td class="text-center font-mono">{{ \Carbon\Carbon::parse($c->collection_date)->format('d') }}</td>
                                    <td class="text-center font-bold">{{ $milkTypeLabel }}</td>
                                    <td class="text-right font-mono">{{ number_format($c->quantity_liters, 2) }}</td>
                                    <td class="text-right font-mono">{{ number_format($c->fat ?? 0, 1) }}</td>
                                    <td class="text-right font-mono">{{ number_format(($c->clr ?: $c->snf) ?? 0, 1) }}</td>
                                    <td class="text-right font-mono">{{ number_format($c->applied_rate ?: $c->calculated_rate ?: 0, 2) }}</td>
                                    <td class="text-right font-mono font-bold">{{ number_format($cMilk, 2) }}</td>
                                </tr>
                            @endforeach
                            <!-- Shift Subtotal Row -->
                            <tr class="font-bold">
                                <td colspan="2" class="text-center">Total</td>
                                <td class="text-right font-mono">{{ number_format($sQty, 2) }}</td>
                                <td class="text-right font-mono">{{ number_format($sAvgFat, 1) }}</td>
                                <td class="text-right font-mono">{{ number_format($sAvgClr, 1) }}</td>
                                <td class="text-right font-mono">{{ number_format($sAvgRate, 2) }}</td>
                                <td class="text-right font-mono">{{ number_format($sAmount, 2) }}</td>
                            </tr>
                        </tbody>
                    </table>
                @endforeach

                <!-- Grand Total Row (if more than 1 shift group or single summary) -->
                @if($shiftGroups->count() > 1)
                    <table class="bill-table text-[11px] font-bold">
                        <tbody>
                            <tr>
                                <td colspan="2" class="text-center font-bold w-32 uppercase">Total</td>
                                <td class="text-right font-mono w-24">{{ number_format($grandQuantity, 2) }}</td>
                                <td class="text-right font-mono w-16">{{ number_format($grandAvgFat, 1) }}</td>
                                <td class="text-right font-mono w-16">{{ number_format($grandAvgClr, 1) }}</td>
                                <td class="text-right font-mono w-20">{{ number_format($grandAvgRate, 2) }}</td>
                                <td class="text-right font-mono w-28">{{ number_format($grandAmount, 2) }}</td>
                            </tr>
                        </tbody>
                    </table>
                @endif
            @endif
        </div>

        <!-- 4. Deductions Table (Matching Mobile Dairy Screenshot) -->
        <div class="mb-3">
            <table class="bill-table text-[11px]">
                <thead>
                    <tr class="font-bold text-center">
                        <th class="text-left w-48">Deduction Type</th>
                        <th class="text-right w-28">Total Balance</th>
                        <th class="text-right w-24">Deduction</th>
                        <th class="text-right w-28">Balance</th>
                        <th class="text-right w-24">Deposit</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($deductionRows as $row)
                        <tr>
                            <td class="font-medium text-left">{{ $row['type'] }}</td>
                            <td class="text-right font-mono">{{ $row['total_balance'] }}</td>
                            <td class="text-right font-mono font-bold">{{ $row['deduction'] }}</td>
                            <td class="text-right font-mono">{{ $row['balance'] }}</td>
                            <td class="text-right font-mono">{{ $row['deposit'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-slate-500 py-2">No deductions recorded</td>
                        </tr>
                    @endforelse
                    <!-- Deductions Total Row -->
                    <tr class="font-bold">
                        <td class="text-left">Total</td>
                        <td class="text-right font-mono">-</td>
                        <td class="text-right font-mono">{{ number_format($invoice->total_deduction, 2) }}</td>
                        <td class="text-right font-mono">{{ $totalRemainingDebt > 0 ? '-' . number_format($totalRemainingDebt, 2) : '-' }}</td>
                        <td class="text-right font-mono">{{ $totalDeposits > 0 ? number_format($totalDeposits, 2) : '-' }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- 5. Bottom Summary Single Box (Matching reference media_1795106381953_1f928e0e.png) -->
        <div class="border-[1.5px] border-black p-2 font-bold text-[12px] flex items-center justify-between mb-2">
            <div>Amount: <span class="font-mono font-extrabold">{{ number_format($invoice->total_amount, 2) }}</span></div>
            <div>Deduction: <span class="font-mono font-extrabold">{{ number_format($invoice->total_deduction, 2) }}</span></div>
            <div>Payment: <span class="font-mono font-extrabold">{{ number_format($invoice->net_payment, 2) }}</span></div>
            <div>Current Balance: <span class="font-mono font-extrabold">{{ $totalRemainingDebt > 0 ? '- ' . number_format($totalRemainingDebt, 2) : '0.00' }}</span></div>
        </div>

        <!-- 6. Footer Hindi Legal Notice -->
        <div class="text-center font-bold text-[11px] text-black pt-1">
            प्रिय दुग्ध प्रदायक बंधु अपने बिल को अच्छी तरह से जांच ले व 10 दिनों के अन्दर त्रुटि अगर हो तो दिखाकर निदान करे
        </div>

    </div>

</body>
</html>