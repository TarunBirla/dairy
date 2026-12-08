<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\MilkCollection;
use App\Models\MilkSale;
use App\Models\Buyer;
use App\Models\BuyerPayment;
use App\Models\Farmer;
use App\Models\FarmerAdvance;
use App\Models\FarmerLoan;
use App\Models\FarmerDeduction;
use App\Models\FarmerInvoice;
use App\Models\Product;
use App\Models\ProductSale;
use App\Models\ProductPurchase;
use App\Models\Dealer;
use App\Models\DealerPayment;
use App\Models\CollectionCenter;
use App\Models\Customer;
use App\Models\Expense;
use Carbon\Carbon;
use Illuminate\Support\Facades\Response;

class ReportController extends Controller
{
    /**
     * Main Reports Hub Dashboard
     */
    public function index()
    {
        return view('reports.index');
    }

    /* =========================================================================
     * 1. MILK SALE REPORTS (PRIMARY)
     * ========================================================================= */

    public function milkSalesDateWise(Request $request)
    {
        $startDate = $request->get('start_date', Carbon::today()->subDays(7)->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::today()->format('Y-m-d'));
        $centers = CollectionCenter::all();

        $query = MilkSale::with('buyer')
            ->whereBetween('sale_date', [$startDate, $endDate]);

        if ($request->filled('shift') && $request->shift !== 'all') {
            $query->where('shift', $request->shift);
        }

        if ($request->filled('milk_type') && $request->milk_type !== 'all') {
            $query->where('milk_type', $request->milk_type);
        }

        if ($request->filled('center_id')) {
            // Filter by center if buyer belongs to center or milk sale has center
        }

        if ($request->get('export') === 'excel') {
            return $this->exportCsv('milk_sales_date_wise.csv', [
                'SrNo', 'Date', 'Shift', 'Buyer', 'Milk Type', 'Liters', 'FAT %', 'SNF %', 'CLR', 'Rate', 'Total Amount', 'Paid Amount', 'Balance'
            ], $query->get()->map(function ($s, $idx) {
                return [
                    $idx + 1,
                    $s->sale_date ? $s->sale_date->format('d/m/y') : '',
                    ucfirst($s->shift),
                    $s->buyer->name ?? 'Walk-in',
                    ucfirst($s->milk_type),
                    $s->quantity_liters,
                    $s->fat_percentage,
                    $s->snf_percentage,
                    $s->clr_reading,
                    $s->rate_per_liter,
                    $s->total_amount,
                    $s->paid_amount,
                    $s->balance_amount,
                ];
            }));
        }

        $totalLiters = (clone $query)->sum('quantity_liters');
        $morningLiters = (clone $query)->where('shift', 'morning')->sum('quantity_liters');
        $morningCount = (clone $query)->where('shift', 'morning')->count();
        $eveningLiters = (clone $query)->where('shift', 'evening')->sum('quantity_liters');
        $eveningCount = (clone $query)->where('shift', 'evening')->count();
        $totalAmount = (clone $query)->sum('total_amount');
        $totalPaid = (clone $query)->sum('paid_amount');
        $totalBalance = (clone $query)->sum('balance_amount');
        $avgFat = (clone $query)->avg('fat_percentage') ?: 0;
        $avgSnf = (clone $query)->avg('snf_percentage') ?: 0;

        $sales = $query->latest('sale_date')->paginate(min(500, max(10, (int) request('per_page', 25))))->withQueryString();

        return view('reports.milk_sales.date_wise', compact(
            'sales', 'centers', 'startDate', 'endDate',
            'totalLiters', 'morningLiters', 'morningCount', 'eveningLiters', 'eveningCount',
            'totalAmount', 'totalPaid', 'totalBalance', 'avgFat', 'avgSnf'
        ));
    }

    public function milkSalesCustomerWise(Request $request)
    {
        $startDate = $request->get('start_date', Carbon::today()->subDays(30)->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::today()->format('Y-m-d'));
        $buyers = Buyer::orderBy('name')->get();

        $query = MilkSale::with('buyer')
            ->whereBetween('sale_date', [$startDate, $endDate]);

        if ($request->filled('buyer_id')) {
            $query->where('buyer_id', $request->buyer_id);
        }

        if ($request->filled('shift') && $request->shift !== 'all') {
            $query->where('shift', $request->shift);
        }

        $allSales = $query->get();

        // Group by buyer
        $grouped = $allSales->groupBy('buyer_id');
        $customerSales = [];

        foreach ($grouped as $buyerId => $items) {
            $buyer = $items->first()->buyer;
            $liters = (float) $items->sum('quantity_liters');
            $totAmt = (float) $items->sum('total_amount');
            $paidAmt = (float) $items->sum('paid_amount');
            $balAmt = (float) $items->sum('balance_amount');

            $customerSales[] = [
                'id' => $buyerId,
                'name' => $buyer->name ?? 'Walk-in / Cash',
                'code' => $buyer->buyer_code ?? '-',
                'phone' => $buyer->phone ?? '-',
                'entries_count' => $items->count(),
                'liters' => $liters,
                'avg_rate' => $liters > 0 ? ($totAmt / $liters) : 0,
                'total_amount' => $totAmt,
                'paid_amount' => $paidAmt,
                'balance_amount' => $balAmt,
            ];
        }

        $totalLiters = (float) $allSales->sum('quantity_liters');
        $totalAmount = (float) $allSales->sum('total_amount');
        $totalPaid = (float) $allSales->sum('paid_amount');
        $totalBalance = (float) $allSales->sum('balance_amount');

        if ($request->get('export') === 'excel') {
            return $this->exportCsv('milk_sales_customer_wise.csv', [
                'Customer Code', 'Customer Name', 'Phone', 'Entries Count', 'Total Liters', 'Avg Rate', 'Total Billed', 'Total Paid', 'Balance Due'
            ], collect($customerSales)->map(function ($c) {
                return [
                    $c['code'], $c['name'], $c['phone'], $c['entries_count'], $c['liters'],
                    number_format($c['avg_rate'], 2), $c['total_amount'], $c['paid_amount'], $c['balance_amount']
                ];
            }));
        }

        return view('reports.milk_sales.customer_wise', compact(
            'customerSales', 'buyers', 'startDate', 'endDate',
            'totalLiters', 'totalAmount', 'totalPaid', 'totalBalance'
        ));
    }

    public function milkSalesSaleBillCustomerWise(Request $request)
    {
        $startDate = $request->get('start_date', Carbon::today()->subDays(30)->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::today()->format('Y-m-d'));
        $buyers = Buyer::orderBy('name')->get();

        $query = MilkSale::with('buyer')
            ->whereBetween('sale_date', [$startDate, $endDate]);

        if ($request->filled('buyer_id')) {
            $query->where('buyer_id', $request->buyer_id);
        }

        if ($request->get('export') === 'excel') {
            return $this->exportCsv('customer_sale_bills.csv', [
                'Bill No', 'Date', 'Customer', 'Shift', 'Milk Type', 'Liters', 'Rate', 'Total Bill', 'Paid', 'Balance'
            ], $query->get()->map(function ($b) {
                return [
                    $b->sale_number,
                    $b->sale_date ? $b->sale_date->format('d/m/y') : '',
                    $b->buyer->name ?? 'Walk-in',
                    ucfirst($b->shift),
                    ucfirst($b->milk_type),
                    $b->quantity_liters,
                    $b->rate_per_liter,
                    $b->total_amount,
                    $b->paid_amount,
                    $b->balance_amount,
                ];
            }));
        }

        $bills = $query->latest('sale_date')->paginate(min(500, max(10, (int) request('per_page', 25))))->withQueryString();

        return view('reports.milk_sales.sale_bill_customer_wise', compact('bills', 'buyers', 'startDate', 'endDate'));
    }

    public function milkSalesCustomerKhata(Request $request)
    {
        $startDate = $request->get('start_date', Carbon::today()->subDays(30)->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::today()->format('Y-m-d'));
        $buyers = Buyer::orderBy('name')->get();

        $selectedBuyer = null;
        $transactions = [];

        if ($request->filled('buyer_id')) {
            $selectedBuyer = Buyer::find($request->buyer_id);

            if ($selectedBuyer) {
                // Fetch sales (debits)
                $sales = MilkSale::where('buyer_id', $selectedBuyer->id)
                    ->whereBetween('sale_date', [$startDate, $endDate])
                    ->get();

                // Fetch payments (credits)
                $payments = BuyerPayment::where('buyer_id', $selectedBuyer->id)
                    ->whereBetween('payment_date', [$startDate, $endDate])
                    ->get();

                $all = collect();

                foreach ($sales as $s) {
                    $all->push([
                        'date' => $s->sale_date ? $s->sale_date->format('d/m/y') : '',
                        'raw_date' => $s->sale_date ? $s->sale_date->format('Y-m-d') : '',
                        'ref' => $s->sale_number,
                        'description' => "Milk Sale (" . ucfirst($s->shift) . " " . ucfirst($s->milk_type) . " " . number_format($s->quantity_liters, 2) . "L @ ₹" . number_format($s->rate_per_liter, 2) . ")",
                        'debit' => (float) $s->total_amount,
                        'credit' => (float) $s->paid_amount,
                    ]);
                }

                foreach ($payments as $p) {
                    $all->push([
                        'date' => $p->payment_date ? Carbon::parse($p->payment_date)->format('d/m/y') : '',
                        'raw_date' => $p->payment_date ? Carbon::parse($p->payment_date)->format('Y-m-d') : '',
                        'ref' => 'PAY-' . str_pad($p->id, 4, '0', STR_PAD_LEFT),
                        'description' => "Payment Received (" . ucfirst($p->payment_mode ?? 'Cash') . ") - " . ($p->notes ?? ''),
                        'debit' => 0.0,
                        'credit' => (float) $p->amount,
                    ]);
                }

                $running = 0.0;
                $sorted = $all->sortBy('raw_date');

                foreach ($sorted as $item) {
                    $running += ($item['debit'] - $item['credit']);
                    $item['balance'] = $running;
                    $transactions[] = $item;
                }
            }
        }

        if ($request->get('export') === 'excel' && $selectedBuyer) {
            return $this->exportCsv("khata_{$selectedBuyer->buyer_code}.csv", [
                'Date', 'Ref / Voucher', 'Description', 'Debit (Billed)', 'Credit (Paid)', 'Running Balance'
            ], collect($transactions)->map(function ($t) {
                return [$t['date'], $t['ref'], $t['description'], $t['debit'], $t['credit'], $t['balance']];
            }));
        }

        return view('reports.milk_sales.customer_khata', compact(
            'buyers', 'selectedBuyer', 'transactions', 'startDate', 'endDate'
        ));
    }

    /* =========================================================================
     * 2. COLLECTION REPORTS
     * ========================================================================= */

    protected function buildCollectionSummaryCards($items, array $leadingCards = [], array $trailingCards = []): array
    {
        $totLiters = (float) $items->sum('quantity_liters');
        $morningItems = $items->filter(fn ($i) => strtolower((string) ($i->shift ?? '')) === 'morning');
        $eveningItems = $items->filter(fn ($i) => strtolower((string) ($i->shift ?? '')) === 'evening');
        $morningLiters = (float) $morningItems->sum('quantity_liters');
        $eveningLiters = (float) $eveningItems->sum('quantity_liters');
        $morningCount = $morningItems->count();
        $eveningCount = $eveningItems->count();
        $totAmt = (float) $items->sum('net_amount');

        return array_merge(
            $leadingCards,
            [
                ['label' => 'Total Liters Procured', 'value' => number_format($totLiters, 2) . ' Ltr', 'color' => 'text-slate-900'],
                ['label' => 'Morning Milk (Count)', 'value' => number_format($morningLiters, 2) . ' Ltr (' . $morningCount . ')', 'color' => 'text-amber-700'],
                ['label' => 'Evening Milk (Count)', 'value' => number_format($eveningLiters, 2) . ' Ltr (' . $eveningCount . ')', 'color' => 'text-indigo-700'],
                ['label' => 'Total Farmer Payout', 'value' => '₹ ' . number_format($totAmt, 2), 'color' => 'text-emerald-700'],
            ],
            $trailingCards
        );
    }

    public function collectionsDateWise(Request $request)
    {
        $startDate = $request->get('start_date', Carbon::today()->subDays(9)->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::today()->format('Y-m-d'));
        $centers = CollectionCenter::all();
        $drillDate = $request->get('drill_date');

        $baseQuery = MilkCollection::with(['farmer', 'collectionCenter'])
            ->whereBetween('collection_date', [$drillDate ?: $startDate, $drillDate ?: $endDate]);

        if ($request->filled('shift') && $request->shift !== 'all') {
            $baseQuery->where('shift', $request->shift);
        } elseif ($request->filled('start_shift') && $request->start_shift !== 'all' && $request->filled('end_shift') && $request->end_shift !== 'all' && $request->start_shift === $request->end_shift) {
            $baseQuery->where('shift', $request->start_shift);
        }

        if ($request->filled('milk_type') && $request->milk_type !== 'all') {
            $baseQuery->where('milk_type', $request->milk_type);
        }

        $zeroType = $request->get('zero_type', 'non_zeros');
        if ($zeroType === 'non_zeros') {
            $baseQuery->where('quantity_liters', '>', 0);
        } elseif ($zeroType === 'zeros') {
            $baseQuery->where('quantity_liters', '<=', 0);
        }

        if ($request->filled('farmer_id')) {
            $baseQuery->where('farmer_id', $request->farmer_id);
        }

        // Drill-down: clicked a specific date row -> show farmer-level entries for that date
        if (!empty($drillDate)) {
            $paginator = (clone $baseQuery)->orderBy('shift')->orderBy('id')->paginate(min(500, max(10, (int) request('per_page', 25))))->withQueryString();
            $items = ($request->get('export') === 'excel') ? (clone $baseQuery)->orderBy('shift')->orderBy('id')->get() : collect($paginator->items());

            $rows = $items->map(function ($c, $idx) use ($paginator, $request) {
                $sr = ($request->get('export') === 'excel') ? ($idx + 1) : ($paginator->firstItem() + $idx);
                return [
                    'sr_no' => $sr,
                    'date' => $c->collection_date ? Carbon::parse($c->collection_date)->format('d/m/y') : '-',
                    'shift' => ucfirst($c->shift),
                    'farmer' => '<b>' . ($c->farmer->name ?? 'N/A') . '</b> <span class="text-[10px] text-slate-400 font-mono">(' . ($c->farmer->farmer_code ?? '') . ')</span>',
                    'milk_type' => ucfirst($c->milk_type),
                    'liters' => number_format((float) $c->quantity_liters, 2),
                    'fat' => number_format((float) $c->fat, 1),
                    'snf' => number_format((float) $c->snf, 1),
                    'clr' => number_format((float) ($c->clr ?? 0), 1),
                    'rate' => number_format((float) ($c->applied_rate ?: $c->rate ?: 0), 2),
                    'amount' => '<b class="text-emerald-700">' . number_format((float) $c->net_amount, 2) . '</b>',
                ];
            });

            $columns = [
                ['key' => 'sr_no', 'label' => 'SrNo', 'align' => 'center'],
                ['key' => 'date', 'label' => 'Date'],
                ['key' => 'shift', 'label' => 'Shift'],
                ['key' => 'farmer', 'label' => 'Farmer Name & Code'],
                ['key' => 'milk_type', 'label' => 'Milk Type'],
                ['key' => 'liters', 'label' => 'Liter', 'align' => 'right'],
                ['key' => 'fat', 'label' => 'FAT', 'align' => 'right'],
                ['key' => 'snf', 'label' => 'SNF', 'align' => 'right'],
                ['key' => 'clr', 'label' => 'CLR', 'align' => 'right'],
                ['key' => 'rate', 'label' => 'Rate', 'align' => 'right'],
                ['key' => 'amount', 'label' => 'Amount', 'align' => 'right'],
            ];

            $allDrillItems = (clone $baseQuery)->get();
            $totLiters = (float) $allDrillItems->sum('quantity_liters');
            $totAmt = (float) $allDrillItems->sum('net_amount');
            $avgFat = (float) ($allDrillItems->avg('fat') ?: 0);
            $avgSnf = (float) ($allDrillItems->avg('snf') ?: 0);
            $avgClr = (float) ($allDrillItems->avg('clr') ?: 0);
            $avgRate = $totLiters > 0 ? round($totAmt / $totLiters, 2) : 0;

            $totalsRow = [
                'sr_no' => '',
                'date' => 'Total',
                'shift' => '',
                'farmer' => $allDrillItems->count() . ' Entries',
                'milk_type' => '',
                'liters' => number_format($totLiters, 2),
                'fat' => number_format($avgFat, 1),
                'snf' => number_format($avgSnf, 1),
                'clr' => number_format($avgClr, 1),
                'rate' => number_format($avgRate, 2),
                'amount' => number_format($totAmt, 2),
            ];

            $backUrl = url()->current() . '?' . http_build_query($request->except(['drill_date', 'page']));

            return $this->renderGenericReport($request, [
                'title' => 'Date Wise (' . Carbon::parse($drillDate)->format('d/m/y') . ')',
                'subtitle' => 'Collection Report (Date Drill-Down)',
                'backToSummaryUrl' => $backUrl,
                'category' => 'Collection Reports',
                'filterType' => 'date_wise',
                'startDate' => $startDate,
                'endDate' => $endDate,
                'hasCenterFilter' => true,
                'hasShiftFilter' => true,
                'hasMilkTypeFilter' => true,
                'centers' => $centers,
                'farmers' => Farmer::orderBy('name')->get(),
                'columns' => $columns,
                'rows' => $rows,
                'totalsRow' => $totalsRow,
                'paginator' => $paginator,
                'summaryCards' => $this->buildCollectionSummaryCards($allDrillItems, [], [
                    ['label' => 'Average FAT / SNF', 'value' => number_format($avgFat, 1) . '% / ' . number_format($avgSnf, 1) . '%', 'color' => 'text-slate-900'],
                ]),
            ]);
        }

        // Default View: Date-wise grouped summary with Morning & Evening milk breakdown
        $allItems = (clone $baseQuery)->orderBy('collection_date', 'asc')->get();
        $grouped = $allItems->groupBy(fn($c) => $c->collection_date ? Carbon::parse($c->collection_date)->format('Y-m-d') : 'unknown');

        $rows = [];
        $sumFarmerCount = 0;
        $sumLiters = 0.0;
        $sumMorningLiters = 0.0;
        $sumMorningCount = 0;
        $sumEveningLiters = 0.0;
        $sumEveningCount = 0;
        $sumAmount = 0.0;

        foreach ($grouped as $dKey => $items) {
            if ($dKey === 'unknown') continue;
            $fCount = $items->pluck('farmer_id')->unique()->count();
            $liters = (float) $items->sum('quantity_liters');
            $mItems = $items->filter(fn ($i) => strtolower((string) ($i->shift ?? '')) === 'morning');
            $eItems = $items->filter(fn ($i) => strtolower((string) ($i->shift ?? '')) === 'evening');
            $mLiters = (float) $mItems->sum('quantity_liters');
            $eLiters = (float) $eItems->sum('quantity_liters');
            $mCnt = $mItems->count();
            $eCnt = $eItems->count();
            $amt = (float) $items->sum('net_amount');
            $avgFat = $liters > 0 ? ($items->sum(fn($i) => (float) $i->fat * (float) $i->quantity_liters) / $liters) : ($items->avg('fat') ?: 0);
            $avgSnf = $liters > 0 ? ($items->sum(fn($i) => (float) $i->snf * (float) $i->quantity_liters) / $liters) : ($items->avg('snf') ?: 0);
            $avgClr = $liters > 0 ? ($items->sum(fn($i) => (float) ($i->clr ?? 0) * (float) $i->quantity_liters) / $liters) : ($items->avg('clr') ?: 0);
            $avgRate = $liters > 0 ? ($amt / $liters) : 0;

            $sumFarmerCount += $fCount;
            $sumLiters += $liters;
            $sumMorningLiters += $mLiters;
            $sumMorningCount += $mCnt;
            $sumEveningLiters += $eLiters;
            $sumEveningCount += $eCnt;
            $sumAmount += $amt;

            $drillUrl = url()->current() . '?' . http_build_query(array_merge($request->except(['page']), ['drill_date' => $dKey]));
            $dispDate = Carbon::parse($dKey)->format('d/m/y');

            $rows[] = [
                'date' => '<a href="' . e($drillUrl) . '" class="text-emerald-700 font-bold hover:underline">' . $dispDate . '</a>',
                'farmer_count' => $fCount,
                'morning' => number_format($mLiters, 2) . ' L <span class="text-[10px] text-slate-400">(' . $mCnt . ')</span>',
                'evening' => number_format($eLiters, 2) . ' L <span class="text-[10px] text-slate-400">(' . $eCnt . ')</span>',
                'liters' => '<b class="text-slate-900">' . number_format($liters, 2) . '</b>',
                'fat' => number_format($avgFat, 1),
                'snf' => number_format($avgSnf, 1),
                'clr' => number_format($avgClr, 1),
                'rate' => number_format($avgRate, 2),
                'amount' => '<b class="text-slate-900">' . number_format($amt, 2) . '</b>',
            ];
        }

        $grandFat = $sumLiters > 0 ? ($allItems->sum(fn($i) => (float) $i->fat * (float) $i->quantity_liters) / $sumLiters) : ($allItems->avg('fat') ?: 0);
        $grandSnf = $sumLiters > 0 ? ($allItems->sum(fn($i) => (float) $i->snf * (float) $i->quantity_liters) / $sumLiters) : ($allItems->avg('snf') ?: 0);
        $grandClr = $sumLiters > 0 ? ($allItems->sum(fn($i) => (float) ($i->clr ?? 0) * (float) $i->quantity_liters) / $sumLiters) : ($allItems->avg('clr') ?: 0);
        $grandRate = $sumLiters > 0 ? ($sumAmount / $sumLiters) : 0;

        $columns = [
            ['key' => 'date', 'label' => 'Date'],
            ['key' => 'farmer_count', 'label' => 'Farmer Count', 'align' => 'right'],
            ['key' => 'morning', 'label' => 'Morning (L / Cnt)', 'align' => 'right'],
            ['key' => 'evening', 'label' => 'Evening (L / Cnt)', 'align' => 'right'],
            ['key' => 'liters', 'label' => 'Total Liter', 'align' => 'right'],
            ['key' => 'fat', 'label' => 'FAT', 'align' => 'right'],
            ['key' => 'snf', 'label' => 'SNF', 'align' => 'right'],
            ['key' => 'clr', 'label' => 'CLR', 'align' => 'right'],
            ['key' => 'rate', 'label' => 'Rate', 'align' => 'right'],
            ['key' => 'amount', 'label' => 'Amount', 'align' => 'right'],
        ];

        $totalsRow = [
            'date' => 'Total',
            'farmer_count' => $sumFarmerCount,
            'morning' => number_format($sumMorningLiters, 2) . ' L (' . $sumMorningCount . ')',
            'evening' => number_format($sumEveningLiters, 2) . ' L (' . $sumEveningCount . ')',
            'liters' => number_format($sumLiters, 2),
            'fat' => number_format($grandFat, 1),
            'snf' => number_format($grandSnf, 1),
            'clr' => number_format($grandClr, 1),
            'rate' => number_format($grandRate, 2),
            'amount' => number_format($sumAmount, 2),
        ];

        $summaryCards = $this->buildCollectionSummaryCards($allItems, [], [
            ['label' => 'Average FAT / SNF', 'value' => number_format($grandFat, 1) . '% / ' . number_format($grandSnf, 1) . '%', 'color' => 'text-slate-900'],
        ]);

        return $this->renderGenericReport($request, [
            'title' => 'Date Wise',
            'subtitle' => 'Collection Report (Center Level)',
            'category' => 'Collection Reports',
            'filterType' => 'date_wise',
            'startDate' => $startDate,
            'endDate' => $endDate,
            'hasCenterFilter' => true,
            'hasShiftFilter' => true,
            'hasMilkTypeFilter' => true,
            'centers' => $centers,
            'farmers' => Farmer::orderBy('name')->get(),
            'columns' => $columns,
            'rows' => $rows,
            'totalsRow' => $totalsRow,
            'paginator' => null,
            'summaryCards' => $summaryCards,
        ]);
    }

    public function collectionsFarmerWise(Request $request)
    {
        $startDate = $request->get('start_date', Carbon::today()->subDays(7)->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::today()->format('Y-m-d'));
        $centers = CollectionCenter::all();
        $farmers = Farmer::orderBy('name')->get();

        $query = MilkCollection::with(['farmer', 'collectionCenter'])
            ->whereBetween('collection_date', [$startDate, $endDate]);

        if ($request->filled('shift') && $request->shift !== 'all') {
            $query->where('shift', $request->shift);
        }

        if ($request->filled('milk_type') && $request->milk_type !== 'all') {
            $query->where('milk_type', $request->milk_type);
        }

        if ($request->filled('farmer_id')) {
            $query->where('farmer_id', $request->farmer_id);
        }

        $sortBy = $request->get('sort_by', 'date');
        $orderBy = $request->get('order_by', 'asc');
        $dir = strtolower($orderBy) === 'desc' ? 'desc' : 'asc';

        if ($sortBy === 'farmer_code') {
            $query->join('farmers', 'milk_collections.farmer_id', '=', 'farmers.id')
                  ->orderBy('farmers.farmer_code', $dir)
                  ->select('milk_collections.*');
        } elseif ($sortBy === 'farmer_name') {
            $query->join('farmers', 'milk_collections.farmer_id', '=', 'farmers.id')
                  ->orderBy('farmers.name', $dir)
                  ->select('milk_collections.*');
        } else {
            $query->orderBy('collection_date', $dir);
        }

        $paginator = $query->paginate(min(500, max(10, (int) request('per_page', 25))))->withQueryString();

        $rows = collect($paginator->items())->map(function ($c, $idx) use ($paginator) {
            return [
                'sr_no' => $paginator->firstItem() + $idx,
                'date' => $c->collection_date ? Carbon::parse($c->collection_date)->format('d/m/y') : '-',
                'shift' => ucfirst($c->shift),
                'farmer' => '<b>' . ($c->farmer->name ?? 'N/A') . '</b><br><span class="text-[10px] text-slate-400 font-mono">' . ($c->farmer->farmer_code ?? '') . '</span>',
                'milk_type' => ucfirst($c->milk_type),
                'liters' => number_format((float) $c->quantity_liters, 2),
                'fat' => number_format((float) $c->fat, 2) . '%',
                'snf' => number_format((float) $c->snf, 2) . '%',
                'clr' => number_format((float) ($c->clr ?? 0), 1),
                'rate' => '₹ ' . number_format((float) ($c->applied_rate ?: $c->rate ?: 0), 2),
                'amount' => '<b class="text-emerald-700">₹ ' . number_format((float) $c->net_amount, 2) . '</b>',
            ];
        });

        $columns = [
            ['key' => 'sr_no', 'label' => 'SrNo', 'align' => 'center'],
            ['key' => 'date', 'label' => 'Date'],
            ['key' => 'shift', 'label' => 'Shift'],
            ['key' => 'farmer', 'label' => 'Farmer Name & Code'],
            ['key' => 'milk_type', 'label' => 'Milk Type'],
            ['key' => 'liters', 'label' => 'Liter', 'align' => 'right'],
            ['key' => 'fat', 'label' => 'FAT', 'align' => 'right'],
            ['key' => 'snf', 'label' => 'SNF', 'align' => 'right'],
            ['key' => 'clr', 'label' => 'CLR', 'align' => 'right'],
            ['key' => 'rate', 'label' => 'Rate', 'align' => 'right'],
            ['key' => 'amount', 'label' => 'Net Amount', 'align' => 'right'],
        ];

        $allFarmerWiseItems = (clone $query)->reorder()->get();

        return $this->renderGenericReport($request, [
            'title' => 'Farmer Wise',
            'category' => 'Collection Reports',
            'filterType' => 'farmer_wise',
            'startDate' => $startDate,
            'endDate' => $endDate,
            'centers' => $centers,
            'farmers' => $farmers,
            'columns' => $columns,
            'rows' => $rows,
            'paginator' => $paginator,
            'summaryCards' => $this->buildCollectionSummaryCards($allFarmerWiseItems),
        ]);
    }

    public function collectionsFarmerSummary(Request $request)
    {
        $startDate = $request->get('start_date', Carbon::today()->subDays(10)->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::today()->format('Y-m-d'));
        $centers = CollectionCenter::all();
        $farmers = Farmer::orderBy('name')->get();

        $query = MilkCollection::with(['farmer', 'collectionCenter'])
            ->whereBetween('collection_date', [$startDate, $endDate]);

        if ($request->filled('center_id')) {
            $query->where('collection_center_id', $request->center_id);
        }

        if ($request->filled('shift') && $request->shift !== 'all') {
            $query->where('shift', $request->shift);
        }

        if ($request->filled('milk_type') && $request->milk_type !== 'all') {
            $query->where('milk_type', $request->milk_type);
        }

        $allItems = $query->get();
        $grouped = $allItems->groupBy('farmer_id');
        $rows = [];
        $sumMorningLiters = 0.0;
        $sumMorningCount = 0;
        $sumEveningLiters = 0.0;
        $sumEveningCount = 0;
        $sumTotalLiters = 0.0;
        $sumTotalAmount = 0.0;

        foreach ($grouped as $farmerId => $items) {
            $farmer = $items->first()->farmer;
            $liters = (float) $items->sum('quantity_liters');
            $mItems = $items->filter(fn ($i) => strtolower((string) ($i->shift ?? '')) === 'morning');
            $eItems = $items->filter(fn ($i) => strtolower((string) ($i->shift ?? '')) === 'evening');
            $mLiters = (float) $mItems->sum('quantity_liters');
            $eLiters = (float) $eItems->sum('quantity_liters');
            $mCnt = $mItems->count();
            $eCnt = $eItems->count();
            $amt = (float) $items->sum('net_amount');
            $avgFat = $items->avg('fat') ?: 0;
            $avgSnf = $items->avg('snf') ?: 0;

            $sumMorningLiters += $mLiters;
            $sumMorningCount += $mCnt;
            $sumEveningLiters += $eLiters;
            $sumEveningCount += $eCnt;
            $sumTotalLiters += $liters;
            $sumTotalAmount += $amt;

            $rows[] = [
                'code' => $farmer->farmer_code ?? '-',
                'name' => '<b>' . ($farmer->name ?? 'N/A') . '</b>',
                'phone' => $farmer->phone ?? '-',
                'shifts_count' => $items->count(),
                'morning' => number_format($mLiters, 2) . ' L (' . $mCnt . ')',
                'evening' => number_format($eLiters, 2) . ' L (' . $eCnt . ')',
                'liters' => number_format($liters, 2),
                'fat' => number_format($avgFat, 2) . '%',
                'snf' => number_format($avgSnf, 2) . '%',
                'amount' => '<b class="text-emerald-700">₹ ' . number_format($amt, 2) . '</b>',
            ];
        }

        $columns = [
            ['key' => 'code', 'label' => 'Farmer Code'],
            ['key' => 'name', 'label' => 'Farmer Name'],
            ['key' => 'phone', 'label' => 'Phone'],
            ['key' => 'shifts_count', 'label' => 'Shifts', 'align' => 'right'],
            ['key' => 'morning', 'label' => 'Morning (L / Cnt)', 'align' => 'right'],
            ['key' => 'evening', 'label' => 'Evening (L / Cnt)', 'align' => 'right'],
            ['key' => 'liters', 'label' => 'Total Milk (Ltr)', 'align' => 'right'],
            ['key' => 'fat', 'label' => 'Avg FAT', 'align' => 'right'],
            ['key' => 'snf', 'label' => 'Avg SNF', 'align' => 'right'],
            ['key' => 'amount', 'label' => 'Total Payout', 'align' => 'right'],
        ];

        return $this->renderGenericReport($request, [
            'title' => 'Farmer Wise Summary',
            'category' => 'Collection Reports',
            'filterType' => 'farmer_summary',
            'startDate' => $startDate,
            'endDate' => $endDate,
            'centers' => $centers,
            'farmers' => $farmers,
            'columns' => $columns,
            'rows' => $rows,
            'totalsRow' => [
                'code' => 'Total',
                'name' => count($rows) . ' Farmers',
                'phone' => '',
                'shifts_count' => $allItems->count(),
                'morning' => number_format($sumMorningLiters, 2) . ' L (' . $sumMorningCount . ')',
                'evening' => number_format($sumEveningLiters, 2) . ' L (' . $sumEveningCount . ')',
                'liters' => number_format($sumTotalLiters, 2),
                'fat' => '',
                'snf' => '',
                'amount' => '₹ ' . number_format($sumTotalAmount, 2),
            ],
            'paginator' => null,
            'summaryCards' => $this->buildCollectionSummaryCards($allItems, [
                ['label' => 'Farmers Active', 'value' => count($rows), 'color' => 'text-slate-900'],
            ]),
        ]);
    }

    public function collectionsCenterSummary(Request $request)
    {
        $startDate = $request->get('start_date', Carbon::today()->subDays(10)->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::today()->format('Y-m-d'));
        $centers = CollectionCenter::all();

        $query = MilkCollection::with('collectionCenter')
            ->whereBetween('collection_date', [$startDate, $endDate]);

        if ($request->filled('milk_type') && $request->milk_type !== 'all') {
            $query->where('milk_type', $request->milk_type);
        }

        $allItems = $query->get();
        $grouped = $allItems->groupBy('collection_center_id');
        $rows = [];
        $sumMorningLiters = 0.0;
        $sumMorningCount = 0;
        $sumEveningLiters = 0.0;
        $sumEveningCount = 0;
        $sumTotalLiters = 0.0;
        $sumTotalAmount = 0.0;

        foreach ($grouped as $centerId => $items) {
            $center = $items->first()->collectionCenter;
            $liters = (float) $items->sum('quantity_liters');
            $mItems = $items->filter(fn ($i) => strtolower((string) ($i->shift ?? '')) === 'morning');
            $eItems = $items->filter(fn ($i) => strtolower((string) ($i->shift ?? '')) === 'evening');
            $mLiters = (float) $mItems->sum('quantity_liters');
            $eLiters = (float) $eItems->sum('quantity_liters');
            $mCnt = $mItems->count();
            $eCnt = $eItems->count();
            $amt = (float) $items->sum('net_amount');
            $avgFat = $items->avg('fat') ?: 0;
            $avgSnf = $items->avg('snf') ?: 0;

            $sumMorningLiters += $mLiters;
            $sumMorningCount += $mCnt;
            $sumEveningLiters += $eLiters;
            $sumEveningCount += $eCnt;
            $sumTotalLiters += $liters;
            $sumTotalAmount += $amt;

            $rows[] = [
                'center_name' => '<b>' . ($center->name ?? 'Main Center') . '</b>',
                'collections_count' => $items->count(),
                'morning' => number_format($mLiters, 2) . ' L (' . $mCnt . ')',
                'evening' => number_format($eLiters, 2) . ' L (' . $eCnt . ')',
                'liters' => number_format($liters, 2),
                'fat' => number_format($avgFat, 2) . '%',
                'snf' => number_format($avgSnf, 2) . '%',
                'amount' => '<b class="text-emerald-700">₹ ' . number_format($amt, 2) . '</b>',
            ];
        }

        $columns = [
            ['key' => 'center_name', 'label' => 'Collection Center'],
            ['key' => 'collections_count', 'label' => 'Total Entries', 'align' => 'right'],
            ['key' => 'morning', 'label' => 'Morning (L / Cnt)', 'align' => 'right'],
            ['key' => 'evening', 'label' => 'Evening (L / Cnt)', 'align' => 'right'],
            ['key' => 'liters', 'label' => 'Total Milk (Ltr)', 'align' => 'right'],
            ['key' => 'fat', 'label' => 'Avg FAT', 'align' => 'right'],
            ['key' => 'snf', 'label' => 'Avg SNF', 'align' => 'right'],
            ['key' => 'amount', 'label' => 'Total Payout', 'align' => 'right'],
        ];

        return $this->renderGenericReport($request, [
            'title' => 'Center Wise Summary',
            'category' => 'Collection Reports',
            'filterType' => 'center_summary',
            'startDate' => $startDate,
            'endDate' => $endDate,
            'centers' => $centers,
            'columns' => $columns,
            'rows' => $rows,
            'totalsRow' => [
                'center_name' => 'Total',
                'collections_count' => $allItems->count(),
                'morning' => number_format($sumMorningLiters, 2) . ' L (' . $sumMorningCount . ')',
                'evening' => number_format($sumEveningLiters, 2) . ' L (' . $sumEveningCount . ')',
                'liters' => number_format($sumTotalLiters, 2),
                'fat' => '',
                'snf' => '',
                'amount' => '₹ ' . number_format($sumTotalAmount, 2),
            ],
            'paginator' => null,
            'summaryCards' => $this->buildCollectionSummaryCards($allItems, [
                ['label' => 'Centers Active', 'value' => count($rows), 'color' => 'text-slate-900'],
            ]),
        ]);
    }

    public function collectionsWindow(Request $request)
    {
        return $this->collectionsDateWise($request);
    }

    /* =========================================================================
     * 3. BILL REPORTS
     * ========================================================================= */

    protected function scopedBillInvoicesQuery(string $startDate, string $endDate)
    {
        return FarmerInvoice::with('farmer')
            ->where(function ($q) use ($startDate, $endDate) {
                $q->whereBetween('period_start', [$startDate, $endDate])
                  ->orWhereBetween('period_end', [$startDate, $endDate]);
            });
    }

    protected function renderStandardBillReport(Request $request, string $title)
    {
        $startDate = $request->get('start_date', Carbon::today()->subDays(30)->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::today()->format('Y-m-d'));

        $baseQuery = $this->scopedBillInvoicesQuery($startDate, $endDate);
        $totMilk = (float) (clone $baseQuery)->sum('milk_amount');
        $totDed = (float) (clone $baseQuery)->sum('total_deduction');
        $totNet = (float) (clone $baseQuery)->sum('net_payment');

        $invoices = $baseQuery
            ->orderByDesc('period_start')
            ->latest('id')
            ->paginate(min(500, max(10, (int) request('per_page', 25))))
            ->withQueryString();

        $rows = collect($invoices->items())->map(function ($inv) {
            $pStart = $inv->period_start ? Carbon::parse($inv->period_start)->format('d/m/y') : '-';
            $pEnd = $inv->period_end ? Carbon::parse($inv->period_end)->format('d/m/y') : '-';

            return [
                'invoice_no' => $inv->invoice_number,
                'farmer' => trim(($inv->farmer->farmer_code ?? '') . ' - ' . ($inv->farmer->name ?? ''), ' -'),
                'period' => $pStart . ' - ' . $pEnd,
                'qty' => number_format((float) $inv->total_quantity, 2) . ' L',
                'milk_total' => '₹ ' . number_format((float) $inv->milk_amount, 2),
                'deductions' => '₹ ' . number_format((float) $inv->total_deduction, 2),
                'net_payment' => '<b class="text-emerald-700">₹ ' . number_format((float) $inv->net_payment, 2) . '</b>',
                'status' => ucfirst($inv->status ?? 'generated'),
            ];
        });

        $columns = [
            ['key' => 'invoice_no', 'label' => 'Bill No'],
            ['key' => 'farmer', 'label' => 'Farmer'],
            ['key' => 'period', 'label' => 'Billing Period'],
            ['key' => 'qty', 'label' => 'Milk (L)', 'align' => 'right'],
            ['key' => 'milk_total', 'label' => 'Milk Total', 'align' => 'right'],
            ['key' => 'deductions', 'label' => 'Deductions', 'align' => 'right'],
            ['key' => 'net_payment', 'label' => 'Net Payable', 'align' => 'right'],
            ['key' => 'status', 'label' => 'Status'],
        ];

        return $this->renderGenericReport($request, [
            'title' => $title,
            'category' => 'Bill Reports',
            'startDate' => $startDate,
            'endDate' => $endDate,
            'columns' => $columns,
            'rows' => $rows,
            'paginator' => $invoices,
            'totalsRow' => [
                'invoice_no' => '<b>TOTAL</b>',
                'farmer' => '',
                'period' => '',
                'qty' => '',
                'milk_total' => '<b>₹ ' . number_format($totMilk, 2) . '</b>',
                'deductions' => '<b>₹ ' . number_format($totDed, 2) . '</b>',
                'net_payment' => '<b class="text-emerald-700">₹ ' . number_format($totNet, 2) . '</b>',
                'status' => '',
            ],
        ]);
    }

    public function billsDateWise(Request $request)
    {
        return $this->renderStandardBillReport($request, 'Date Wise Bill Report');
    }

    public function billsFarmerWise(Request $request)
    {
        $startDate = $request->get('start_date', Carbon::today()->subDays(30)->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::today()->format('Y-m-d'));

        $invoices = $this->scopedBillInvoicesQuery($startDate, $endDate)->get();
        $grouped = $invoices->groupBy('farmer_id');

        $rows = $grouped->map(function ($list) {
            $first = $list->first();
            $farmer = $first?->farmer;
            return [
                'farmer' => trim(($farmer->farmer_code ?? '') . ' - ' . ($farmer->name ?? 'Unknown'), ' -'),
                'bills_count' => $list->count(),
                'qty' => number_format((float) $list->sum('total_quantity'), 2) . ' L',
                'milk_total' => '₹ ' . number_format((float) $list->sum('milk_amount'), 2),
                'credits' => '₹ ' . number_format((float) $list->sum('total_credit'), 2),
                'deductions' => '₹ ' . number_format((float) $list->sum('total_deduction'), 2),
                'net_payment' => '<b class="text-emerald-700">₹ ' . number_format((float) $list->sum('net_payment'), 2) . '</b>',
            ];
        })->values();

        $columns = [
            ['key' => 'farmer', 'label' => 'Farmer'],
            ['key' => 'bills_count', 'label' => 'Total Bills', 'align' => 'right'],
            ['key' => 'qty', 'label' => 'Total Milk (L)', 'align' => 'right'],
            ['key' => 'milk_total', 'label' => 'Milk Total', 'align' => 'right'],
            ['key' => 'credits', 'label' => 'Additions', 'align' => 'right'],
            ['key' => 'deductions', 'label' => 'Deductions', 'align' => 'right'],
            ['key' => 'net_payment', 'label' => 'Net Payable', 'align' => 'right'],
        ];

        return $this->renderGenericReport($request, [
            'title' => 'Farmer Wise Bill Summary',
            'category' => 'Bill Reports',
            'startDate' => $startDate,
            'endDate' => $endDate,
            'columns' => $columns,
            'rows' => $rows,
            'paginator' => null,
        ]);
    }

    public function billsFarmerBills(Request $request)
    {
        return $this->renderStandardBillReport($request, 'Farmer Wise Bills');
    }

    public function billsPaymentRegister(Request $request)
    {
        $startDate = $request->get('start_date', Carbon::today()->subDays(30)->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::today()->format('Y-m-d'));

        $invoices = $this->scopedBillInvoicesQuery($startDate, $endDate)
            ->orderByDesc('period_start')
            ->latest('id')
            ->paginate(min(500, max(10, (int) request('per_page', 25))))
            ->withQueryString();

        $rows = collect($invoices->items())->map(function ($inv) {
            $pStart = $inv->period_start ? Carbon::parse($inv->period_start)->format('d/m/y') : '-';
            $pEnd = $inv->period_end ? Carbon::parse($inv->period_end)->format('d/m/y') : '-';

            return [
                'invoice_no' => $inv->invoice_number,
                'farmer' => trim(($inv->farmer->farmer_code ?? '') . ' - ' . ($inv->farmer->name ?? ''), ' -'),
                'period' => $pStart . ' - ' . $pEnd,
                'payment_mode' => $inv->payment_mode ?: 'Bank Transfer',
                'reference' => $inv->payment_reference ?: '—',
                'net_payment' => '<b class="text-emerald-700">₹ ' . number_format((float) $inv->net_payment, 2) . '</b>',
                'status' => ucfirst($inv->status ?? 'generated'),
            ];
        });

        $columns = [
            ['key' => 'invoice_no', 'label' => 'Bill No'],
            ['key' => 'farmer', 'label' => 'Farmer'],
            ['key' => 'period', 'label' => 'Billing Period'],
            ['key' => 'payment_mode', 'label' => 'Payment Mode'],
            ['key' => 'reference', 'label' => 'Reference No'],
            ['key' => 'net_payment', 'label' => 'Net Payable', 'align' => 'right'],
            ['key' => 'status', 'label' => 'Status'],
        ];

        return $this->renderGenericReport($request, [
            'title' => 'Bill Payment Register',
            'category' => 'Bill Reports',
            'startDate' => $startDate,
            'endDate' => $endDate,
            'columns' => $columns,
            'rows' => $rows,
            'paginator' => $invoices,
        ]);
    }

    public function billsBankFile(Request $request)
    {
        $startDate = $request->get('start_date', Carbon::today()->subDays(30)->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::today()->format('Y-m-d'));

        $invoices = $this->scopedBillInvoicesQuery($startDate, $endDate)
            ->orderByDesc('period_start')
            ->latest('id')
            ->paginate(min(500, max(10, (int) request('per_page', 25))))
            ->withQueryString();

        $rows = collect($invoices->items())->map(function ($inv) {
            $farmer = $inv->farmer;
            return [
                'invoice_no' => $inv->invoice_number,
                'farmer_code' => $farmer->farmer_code ?? '-',
                'farmer_name' => $farmer->name ?? '-',
                'bank_name' => $farmer->bank_name ?: '—',
                'account_number' => $farmer->account_number ?: '—',
                'ifsc_code' => $farmer->ifsc_code ?: '—',
                'upi_id' => $farmer->upi_id ?: '—',
                'net_payment' => '<b class="text-emerald-700">₹ ' . number_format((float) $inv->net_payment, 2) . '</b>',
                'status' => ucfirst($inv->status ?? 'generated'),
            ];
        });

        $columns = [
            ['key' => 'invoice_no', 'label' => 'Bill No'],
            ['key' => 'farmer_code', 'label' => 'Code'],
            ['key' => 'farmer_name', 'label' => 'Farmer Name'],
            ['key' => 'bank_name', 'label' => 'Bank Name'],
            ['key' => 'account_number', 'label' => 'Account No'],
            ['key' => 'ifsc_code', 'label' => 'IFSC Code'],
            ['key' => 'upi_id', 'label' => 'UPI ID'],
            ['key' => 'net_payment', 'label' => 'Amount', 'align' => 'right'],
            ['key' => 'status', 'label' => 'Status'],
        ];

        return $this->renderGenericReport($request, [
            'title' => 'Bank Payment File Report',
            'category' => 'Bill Reports',
            'startDate' => $startDate,
            'endDate' => $endDate,
            'columns' => $columns,
            'rows' => $rows,
            'paginator' => $invoices,
        ]);
    }

    /* =========================================================================
     * 4. CATTLE FEED SALE & PURCHASE REPORTS
     * ========================================================================= */

    public function feedSalesDateWise(Request $request)
    {
        $startDate = $request->get('start_date', Carbon::today()->subDays(30)->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::today()->format('Y-m-d'));

        $sales = ProductSale::with(['farmer', 'product'])
            ->whereBetween('sale_date', [$startDate, $endDate])
            ->latest()
            ->paginate(min(500, max(10, (int) request('per_page', 25))));

        $rows = collect($sales->items())->map(function ($s) {
            return [
                'bill_no' => $s->invoice_no ?? ('FS-' . $s->id),
                'date' => $s->sale_date ? Carbon::parse($s->sale_date)->format('d/m/y') : '-',
                'farmer' => $s->farmer ? ($s->farmer->farmer_code . ' - ' . $s->farmer->name) : 'Retail Customer',
                'product' => $s->product->name ?? 'Cattle Feed',
                'quantity' => $s->quantity . ' ' . ($s->product->unit ?? 'Kg'),
                'rate' => '₹ ' . number_format($s->rate, 2),
                'total' => '<b class="text-emerald-700">₹ ' . number_format($s->total_amount, 2) . '</b>',
                'payment_mode' => ucfirst($s->payment_mode ?? 'Deduction'),
            ];
        });

        $columns = [
            ['key' => 'bill_no', 'label' => 'Bill No'],
            ['key' => 'date', 'label' => 'Date'],
            ['key' => 'farmer', 'label' => 'Farmer / Customer'],
            ['key' => 'product', 'label' => 'Feed / Product'],
            ['key' => 'quantity', 'label' => 'Quantity', 'align' => 'right'],
            ['key' => 'rate', 'label' => 'Rate', 'align' => 'right'],
            ['key' => 'total', 'label' => 'Total Amount', 'align' => 'right'],
            ['key' => 'payment_mode', 'label' => 'Mode'],
        ];

        return $this->renderGenericReport($request, [
            'title' => 'Cattle Feed Sale Date Wise',
            'category' => 'Cattle Feed Sale Reports',
            'startDate' => $startDate,
            'endDate' => $endDate,
            'columns' => $columns,
            'rows' => $rows,
            'paginator' => $sales,
        ]);
    }

    public function feedSalesFarmerWise(Request $request)
    {
        return $this->feedSalesDateWise($request);
    }

    public function feedSalesSummary(Request $request)
    {
        return $this->feedSalesDateWise($request);
    }

    public function feedSalesRegister(Request $request)
    {
        return $this->feedSalesDateWise($request);
    }

    public function feedStockSummary(Request $request)
    {
        $products = Product::where('status', 'active')->get();

        $rows = $products->map(function ($p) {
            return [
                'name' => '<b>' . $p->name . '</b>',
                'category' => $p->category->name ?? 'General',
                'unit' => $p->unit ?? 'Bag',
                'stock' => '<b class="text-slate-900">' . number_format($p->current_stock ?? 0, 2) . '</b>',
                'purchase_rate' => '₹ ' . number_format($p->purchase_price ?? 0, 2),
                'sale_rate' => '₹ ' . number_format($p->selling_price ?? 0, 2),
                'stock_value' => '<b class="text-emerald-700">₹ ' . number_format(($p->current_stock ?? 0) * ($p->purchase_price ?? 0), 2) . '</b>',
            ];
        });

        $columns = [
            ['key' => 'name', 'label' => 'Product / Feed'],
            ['key' => 'category', 'label' => 'Category'],
            ['key' => 'unit', 'label' => 'Unit'],
            ['key' => 'stock', 'label' => 'In Stock', 'align' => 'right'],
            ['key' => 'purchase_rate', 'label' => 'Purchase Price', 'align' => 'right'],
            ['key' => 'sale_rate', 'label' => 'Selling Price', 'align' => 'right'],
            ['key' => 'stock_value', 'label' => 'Stock Valuation', 'align' => 'right'],
        ];

        return $this->renderGenericReport($request, [
            'title' => 'Cattle Feed Stock Summary',
            'category' => 'Cattle Feed Purchase Reports',
            'startDate' => date('Y-m-d'),
            'endDate' => date('Y-m-d'),
            'columns' => $columns,
            'rows' => $rows,
            'paginator' => null,
        ]);
    }

    public function feedStockPurchase(Request $request)
    {
        $startDate = $request->get('start_date', Carbon::today()->subDays(30)->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::today()->format('Y-m-d'));

        $purchases = ProductPurchase::with(['dealer', 'product'])
            ->whereBetween('purchase_date', [$startDate, $endDate])
            ->latest()
            ->paginate(min(500, max(10, (int) request('per_page', 25))));

        $rows = collect($purchases->items())->map(function ($p) {
            return [
                'bill_no' => $p->invoice_number ?? ('PUR-' . $p->id),
                'date' => $p->purchase_date ? Carbon::parse($p->purchase_date)->format('d/m/y') : '-',
                'dealer' => $p->dealer->name ?? 'Wholesale Dealer',
                'product' => $p->product->name ?? 'Cattle Feed',
                'quantity' => $p->quantity . ' ' . ($p->product->unit ?? 'Bag'),
                'rate' => '₹ ' . number_format($p->rate, 2),
                'total' => '<b class="text-emerald-700">₹ ' . number_format($p->total_amount, 2) . '</b>',
                'paid' => '₹ ' . number_format($p->paid_amount ?? 0, 2),
            ];
        });

        $columns = [
            ['key' => 'bill_no', 'label' => 'Invoice #'],
            ['key' => 'date', 'label' => 'Date'],
            ['key' => 'dealer', 'label' => 'Dealer / Vendor'],
            ['key' => 'product', 'label' => 'Product'],
            ['key' => 'quantity', 'label' => 'Qty', 'align' => 'right'],
            ['key' => 'rate', 'label' => 'Rate', 'align' => 'right'],
            ['key' => 'total', 'label' => 'Total', 'align' => 'right'],
            ['key' => 'paid', 'label' => 'Paid', 'align' => 'right'],
        ];

        return $this->renderGenericReport($request, [
            'title' => 'Food Stock Purchase Report',
            'category' => 'Cattle Feed Purchase Reports',
            'startDate' => $startDate,
            'endDate' => $endDate,
            'columns' => $columns,
            'rows' => $rows,
            'paginator' => $purchases,
        ]);
    }

    public function feedDealerSummary(Request $request)
    {
        $dealers = Dealer::with('payments')->get();

        $rows = $dealers->map(function ($d) {
            return [
                'name' => '<b>' . $d->name . '</b>',
                'phone' => $d->phone ?? '-',
                'company' => $d->company_name ?? '-',
                'total_purchases' => '₹ ' . number_format($d->total_purchases ?? 0, 2),
                'total_paid' => '₹ ' . number_format($d->total_paid ?? 0, 2),
                'balance' => '<b class="text-rose-600">₹ ' . number_format($d->current_balance ?? 0, 2) . '</b>',
            ];
        });

        $columns = [
            ['key' => 'name', 'label' => 'Dealer Name'],
            ['key' => 'phone', 'label' => 'Phone'],
            ['key' => 'company', 'label' => 'Company'],
            ['key' => 'total_purchases', 'label' => 'Total Purchases', 'align' => 'right'],
            ['key' => 'total_paid', 'label' => 'Total Paid', 'align' => 'right'],
            ['key' => 'balance', 'label' => 'Payable Balance', 'align' => 'right'],
        ];

        return $this->renderGenericReport($request, [
            'title' => 'Dealer Payment Summary',
            'category' => 'Cattle Feed Purchase Reports',
            'startDate' => date('Y-m-d'),
            'endDate' => date('Y-m-d'),
            'columns' => $columns,
            'rows' => $rows,
            'paginator' => null,
        ]);
    }

    public function feedProfitLoss(Request $request)
    {
        return $this->feedStockSummary($request);
    }

    /* =========================================================================
     * 5. ADVANCE & LOAN REPORTS
     * ========================================================================= */

    public function advancesFarmerWise(Request $request)
    {
        $farmers = Farmer::with('advances')->has('advances')->paginate(min(500, max(10, (int) request('per_page', 25))));

        $rows = collect($farmers->items())->map(function ($f) {
            $totalAdv = $f->advances->sum('amount');
            $totalPaid = $f->advances->sum('deducted_amount');
            $bal = max(0, $totalAdv - $totalPaid);

            return [
                'code' => $f->farmer_code,
                'name' => '<b>' . $f->name . '</b>',
                'phone' => $f->phone ?: '-',
                'total_advance' => '₹ ' . number_format($totalAdv, 2),
                'total_paid' => '₹ ' . number_format($totalPaid, 2),
                'balance' => '<b class="text-rose-600">₹ ' . number_format($bal, 2) . '</b>',
            ];
        });

        $columns = [
            ['key' => 'code', 'label' => 'Farmer Code'],
            ['key' => 'name', 'label' => 'Farmer Name'],
            ['key' => 'phone', 'label' => 'Phone'],
            ['key' => 'total_advance', 'label' => 'Total Advance', 'align' => 'right'],
            ['key' => 'total_paid', 'label' => 'Total Recovered', 'align' => 'right'],
            ['key' => 'balance', 'label' => 'Outstanding Balance', 'align' => 'right'],
        ];

        return $this->renderGenericReport($request, [
            'title' => 'Farmer Wise Advance Report',
            'category' => 'Advance Reports',
            'startDate' => date('Y-m-d'),
            'endDate' => date('Y-m-d'),
            'columns' => $columns,
            'rows' => $rows,
            'paginator' => $farmers,
        ]);
    }

    public function advancesFarmerAdvanceWise(Request $request)
    {
        $advances = FarmerAdvance::with('farmer')->latest('advance_date')->paginate(min(500, max(10, (int) request('per_page', 25))));

        $rows = collect($advances->items())->map(function ($adv) {
            return [
                'voucher' => $adv->voucher_no ?: str_pad($adv->id, 3, '0', STR_PAD_LEFT),
                'date' => $adv->advance_date ? Carbon::parse($adv->advance_date)->format('d/m/y') : '-',
                'farmer' => ($adv->farmer->farmer_code ?? '') . ' - ' . ($adv->farmer->name ?? ''),
                'amount' => '₹ ' . number_format($adv->amount, 2),
                'paid' => '₹ ' . number_format($adv->total_paid ?? $adv->deducted_amount, 2),
                'balance' => '<b class="text-rose-600">₹ ' . number_format($adv->total_balance, 2) . '</b>',
                'mode' => ucfirst($adv->payment_mode ?? 'Cash'),
                'notes' => $adv->notes ?: '-',
            ];
        });

        $columns = [
            ['key' => 'voucher', 'label' => 'Voucher #'],
            ['key' => 'date', 'label' => 'Date'],
            ['key' => 'farmer', 'label' => 'Farmer'],
            ['key' => 'amount', 'label' => 'Advance Amount', 'align' => 'right'],
            ['key' => 'paid', 'label' => 'Recovered', 'align' => 'right'],
            ['key' => 'balance', 'label' => 'Balance', 'align' => 'right'],
            ['key' => 'mode', 'label' => 'Mode'],
            ['key' => 'notes', 'label' => 'Notes'],
        ];

        return $this->renderGenericReport($request, [
            'title' => 'Farmer Advance Wise Detailed Report',
            'category' => 'Advance Reports',
            'startDate' => date('Y-m-d'),
            'endDate' => date('Y-m-d'),
            'columns' => $columns,
            'rows' => $rows,
            'paginator' => $advances,
        ]);
    }

    public function advancesLoanReport(Request $request)
    {
        return $this->advancesFarmerAdvanceWise($request);
    }

    public function advancesCenterLoanSummary(Request $request)
    {
        return $this->advancesFarmerWise($request);
    }

    public function advancesFarmerLoanSummary(Request $request)
    {
        return $this->advancesFarmerWise($request);
    }

    /* =========================================================================
     * 6. MASTER REPORTS
     * ========================================================================= */

    public function masterFarmerList(Request $request)
    {
        \App\Services\FarmerAccountingService::syncAllFarmersCurrentBalance();

        $isExport = $request->get('export') === 'excel';
        $farmersQuery = Farmer::with(['route', 'collectionCenter'])->orderBy('farmer_code');
        $farmers = $isExport ? $farmersQuery->get() : $farmersQuery->paginate(min(500, max(10, (int) request('per_page', 25))));
        $farmerItems = $isExport ? $farmers : collect($farmers->items());

        $rows = $farmerItems->map(function ($f) {
            return [
                'code' => $f->farmer_code,
                'name' => '<b>' . $f->name . '</b>',
                'name_hi' => $f->name_hi ?: '-',
                'phone' => $f->phone ?: '-',
                'animal' => ucfirst($f->animal_type ?? 'Cow'),
                'village' => $f->village ?: '-',
                'balance' => '<b class="' . ($f->current_balance < 0 ? 'text-rose-600' : 'text-emerald-700') . '">₹ ' . number_format($f->current_balance, 2) . '</b>',
                'status' => ucfirst($f->status ?? 'Active'),
            ];
        });

        $columns = [
            ['key' => 'code', 'label' => 'Code'],
            ['key' => 'name', 'label' => 'Name (English)'],
            ['key' => 'name_hi', 'label' => 'Name (Hindi)'],
            ['key' => 'phone', 'label' => 'Phone'],
            ['key' => 'animal', 'label' => 'Default Cattle'],
            ['key' => 'village', 'label' => 'Village'],
            ['key' => 'balance', 'label' => 'Ledger Balance', 'align' => 'right'],
            ['key' => 'status', 'label' => 'Status'],
        ];

        return $this->renderGenericReport($request, [
            'title' => 'Master Farmer List',
            'category' => 'Master Reports',
            'startDate' => date('Y-m-d'),
            'endDate' => date('Y-m-d'),
            'columns' => $columns,
            'rows' => $rows,
            'paginator' => $isExport ? null : $farmers,
        ]);
    }

    public function masterMilkSaleFarmerList(Request $request)
    {
        $buyers = Buyer::orderBy('name')->paginate(min(500, max(10, (int) request('per_page', 25))));

        $rows = collect($buyers->items())->map(function ($b) {
            return [
                'code' => $b->buyer_code,
                'name' => '<b>' . $b->name . '</b>',
                'phone' => $b->phone ?: '-',
                'address' => $b->address ?: '-',
                'cow_rate' => '₹ ' . number_format($b->cow_fixed_rate ?? 0, 2),
                'buffalo_rate' => '₹ ' . number_format($b->buffalo_fixed_rate ?? 0, 2),
                'balance' => '<b class="' . ($b->current_balance > 0 ? 'text-rose-600' : 'text-emerald-700') . '">₹ ' . number_format($b->current_balance, 2) . '</b>',
            ];
        });

        $columns = [
            ['key' => 'code', 'label' => 'Buyer Code'],
            ['key' => 'name', 'label' => 'Buyer / Customer Name'],
            ['key' => 'phone', 'label' => 'Phone'],
            ['key' => 'address', 'label' => 'Address'],
            ['key' => 'cow_rate', 'label' => 'Cow Rate', 'align' => 'right'],
            ['key' => 'buffalo_rate', 'label' => 'Buff Rate', 'align' => 'right'],
            ['key' => 'balance', 'label' => 'Balance Due', 'align' => 'right'],
        ];

        return $this->renderGenericReport($request, [
            'title' => 'Milk Sale Buyer / Customer Master List',
            'category' => 'Master Reports',
            'startDate' => date('Y-m-d'),
            'endDate' => date('Y-m-d'),
            'columns' => $columns,
            'rows' => $rows,
            'paginator' => $buyers,
        ]);
    }

    public function masterFoodDealerList(Request $request)
    {
        return $this->feedDealerSummary($request);
    }

    /* =========================================================================
     * 7. OTHER REPORTS
     * ========================================================================= */

    public function otherPassbook(Request $request)
    {
        return $this->advancesFarmerWise($request);
    }

    public function otherMilkSalePurchase(Request $request)
    {
        $startDate = $request->get('start_date', Carbon::today()->subDays(30)->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::today()->format('Y-m-d'));

        $procuredLiters = MilkCollection::whereBetween('collection_date', [$startDate, $endDate])->sum('quantity_liters');
        $procuredAmt = MilkCollection::whereBetween('collection_date', [$startDate, $endDate])->sum('net_amount');

        $soldLiters = MilkSale::whereBetween('sale_date', [$startDate, $endDate])->sum('quantity_liters');
        $soldAmt = MilkSale::whereBetween('sale_date', [$startDate, $endDate])->sum('total_amount');

        $rows = [
            [
                'metric' => '<b>Milk Procurement (From Farmers)</b>',
                'volume' => number_format($procuredLiters, 2) . ' Liters',
                'avg_rate' => $procuredLiters > 0 ? ('₹ ' . number_format($procuredAmt / $procuredLiters, 2)) : '-',
                'amount' => '<b class="text-rose-600">₹ ' . number_format($procuredAmt, 2) . '</b>',
            ],
            [
                'metric' => '<b>Milk Sales (To Commercial Buyers)</b>',
                'volume' => number_format($soldLiters, 2) . ' Liters',
                'avg_rate' => $soldLiters > 0 ? ('₹ ' . number_format($soldAmt / $soldLiters, 2)) : '-',
                'amount' => '<b class="text-emerald-700">₹ ' . number_format($soldAmt, 2) . '</b>',
            ],
            [
                'metric' => '<b>Net Difference / Margin</b>',
                'volume' => number_format($soldLiters - $procuredLiters, 2) . ' Liters',
                'avg_rate' => '-',
                'amount' => '<b class="' . (($soldAmt - $procuredAmt) >= 0 ? 'text-emerald-700' : 'text-rose-600') . '">₹ ' . number_format($soldAmt - $procuredAmt, 2) . '</b>',
            ],
        ];

        $columns = [
            ['key' => 'metric', 'label' => 'Procurement vs Sale Comparison'],
            ['key' => 'volume', 'label' => 'Total Liters', 'align' => 'right'],
            ['key' => 'avg_rate', 'label' => 'Avg Rate / Liter', 'align' => 'right'],
            ['key' => 'amount', 'label' => 'Total Amount (₹)', 'align' => 'right'],
        ];

        return $this->renderGenericReport($request, [
            'title' => 'Milk Sale Purchase Comparative Report',
            'category' => 'Other Reports',
            'startDate' => $startDate,
            'endDate' => $endDate,
            'columns' => $columns,
            'rows' => $rows,
            'paginator' => null,
        ]);
    }

    public function otherMilkProfitLoss(Request $request)
    {
        return $this->otherMilkSalePurchase($request);
    }

    public function otherDairyExpense(Request $request)
    {
        $startDate = $request->get('start_date', Carbon::today()->subDays(30)->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::today()->format('Y-m-d'));

        $expenses = Expense::with('category')
            ->whereBetween('expense_date', [$startDate, $endDate])
            ->latest('expense_date')
            ->paginate(min(500, max(10, (int) request('per_page', 25))));

        $rows = collect($expenses->items())->map(function ($e) {
            return [
                'date' => $e->expense_date ? Carbon::parse($e->expense_date)->format('d/m/y') : '-',
                'category' => $e->category->name ?? 'General',
                'title' => '<b>' . $e->title . '</b>',
                'amount' => '<b class="text-rose-600">₹ ' . number_format($e->amount, 2) . '</b>',
                'mode' => ucfirst($e->payment_mode ?? 'Cash'),
                'notes' => $e->description ?: '-',
            ];
        });

        $columns = [
            ['key' => 'date', 'label' => 'Date'],
            ['key' => 'category', 'label' => 'Category'],
            ['key' => 'title', 'label' => 'Expense Description'],
            ['key' => 'amount', 'label' => 'Amount', 'align' => 'right'],
            ['key' => 'mode', 'label' => 'Payment Mode'],
            ['key' => 'notes', 'label' => 'Notes'],
        ];

        return $this->renderGenericReport($request, [
            'title' => 'Dairy Expenses Register',
            'category' => 'Other Reports',
            'startDate' => $startDate,
            'endDate' => $endDate,
            'columns' => $columns,
            'rows' => $rows,
            'paginator' => $expenses,
        ]);
    }

    public function otherIncentiveCalculator(Request $request)
    {
        return $this->collectionsFarmerSummary($request);
    }

    /* =========================================================================
     * Generic Report View / Excel Export Helper
     * ========================================================================= */
    protected function renderGenericReport(Request $request, array $data)
    {
        if ($request->get('export') === 'excel') {
            $title = $data['title'] ?? 'report';
            $slug = \Illuminate\Support\Str::slug($title, '_');
            $filename = $slug . '_' . date('Y-m-d') . '.csv';

            $columns = $data['columns'] ?? [];
            $headers = array_map(fn($c) => $c['label'] ?? ($c['key'] ?? ''), $columns);

            $exportRows = collect($data['rows'] ?? [])->map(function ($row) use ($columns) {
                $out = [];
                foreach ($columns as $col) {
                    $key = $col['key'] ?? '';
                    $val = is_array($row) ? ($row[$key] ?? '') : ($row->{$key} ?? '');
                    $clean = trim(html_entity_decode(strip_tags((string) $val), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                    $out[] = preg_replace('/\s+/', ' ', $clean);
                }
                return $out;
            });

            if (!empty($data['totalsRow']) && is_array($data['totalsRow'])) {
                $totOut = [];
                foreach ($columns as $col) {
                    $key = $col['key'] ?? '';
                    $val = $data['totalsRow'][$key] ?? '';
                    $clean = trim(html_entity_decode(strip_tags((string) $val), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                    $totOut[] = preg_replace('/\s+/', ' ', $clean);
                }
                $exportRows->push($totOut);
            }

            return $this->exportCsv($filename, $headers, $exportRows);
        }

        return view('reports.generic_report', $data);
    }

    /* =========================================================================
     * CSV Export Helper
     * ========================================================================= */
    protected function exportCsv(string $filename, array $headers, $data)
    {
        $callback = function () use ($headers, $data) {
            $file = fopen('php://output', 'w');
            fputs($file, "\xEF\xBB\xBF");
            fputcsv($file, $headers);
            foreach ($data as $row) {
                fputcsv($file, is_array($row) ? $row : (array) $row);
            }
            fclose($file);
        };

        return Response::stream($callback, 200, [
            "Content-type" => "text/csv; charset=UTF-8",
            "Content-Disposition" => "attachment; filename=\"{$filename}\"",
            "Pragma" => "no-cache",
            "Cache-Control" => "must-revalidate, post-check=0, pre-check=0",
            "Expires" => "0"
        ]);
    }
}
