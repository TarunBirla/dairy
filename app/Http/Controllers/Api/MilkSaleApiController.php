<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\BuyerInvoiceController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use App\Models\MilkSale;
use App\Models\Buyer;
use App\Models\BuyerPayment;
use App\Models\BuyerInvoice;
use App\Models\RateChart;
use App\Models\Vehicle;
use App\Models\AuditLog;
use Carbon\Carbon;

class MilkSaleApiController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | MILK SALES
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {
        $hasQuantityKg = Schema::hasTable('milk_sales') && Schema::hasColumn('milk_sales', 'quantity_kg');
        $withRelations = ['buyer'];
        if (Schema::hasTable('vehicles')) {
            $withRelations[] = 'vehicle';
        }

        $query = MilkSale::with($withRelations);

        if ($request->filled('date')) {
            $query->whereDate('sale_date', $request->date);
        } elseif ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('sale_date', [$request->start_date, $request->end_date]);
        }
        if ($request->filled('shift') && $request->shift !== 'all') {
            $query->where('shift', $request->shift);
        }
        if ($request->filled('milk_type') && $request->milk_type !== 'all') {
            $query->where('milk_type', $request->milk_type);
        }
        if ($request->filled('buyer_id')) {
            $query->where('buyer_id', $request->buyer_id);
        }
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('sale_number', 'like', "%{$search}%")
                  ->orWhereHas('buyer', fn($bq) => $bq->where('name', 'like', "%{$search}%")->orWhere('buyer_code', 'like', "%{$search}%"));
            });
        }

        $totalLiters = (clone $query)->sum('quantity_liters');
        $totalKg = $hasQuantityKg ? (clone $query)->sum('quantity_kg') : 0;
        $totalAmount = (clone $query)->sum('total_amount');
        $totalPaid = (clone $query)->sum('paid_amount');
        $totalPending = (clone $query)->sum('balance_amount');

        $sales = $query->latest('sale_date')->latest('id')->paginate((int) $request->get('per_page', 30));

        $buyers = Schema::hasTable('buyers')
            ? Buyer::whereRaw("LOWER(COALESCE(status, 'active')) = 'active'")->orderBy('name')->get()
            : [];
        $vehicles = Schema::hasTable('vehicles')
            ? Vehicle::whereIn('status', ['active', 'available', 'on_duty'])->orderBy('vehicle_number')->get()
            : [];

        return response()->json([
            'success' => true,
            'data' => $sales,
            'summary' => [
                'total_liters' => round((float) $totalLiters, 2),
                'total_kg' => round((float) $totalKg, 2),
                'total_amount' => round((float) $totalAmount, 2),
                'total_paid' => round((float) $totalPaid, 2),
                'total_pending' => round((float) $totalPending, 2),
            ],
            'meta' => [
                'buyers' => $buyers,
                'vehicles' => $vehicles,
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'sale_date' => 'required|date',
            'shift' => 'required|in:morning,evening',
            'milk_type' => 'required|in:cow,buffalo,mixed',
            'buyer_id' => 'required|exists:buyers,id',
            'quantity_liters' => 'required|numeric|min:0.01',
            'quantity_kg' => 'nullable|numeric|min:0',
            'fat_percentage' => 'nullable|numeric|min:0|max:20',
            'clr_reading' => 'nullable|numeric|min:0|max:50',
            'snf_percentage' => 'nullable|numeric|min:0|max:20',
            'rate_per_liter' => 'required|numeric|min:0.01',
            'paid_amount' => 'nullable|numeric|min:0',
            'description' => 'nullable|string',
            'vehicle_id' => 'nullable|exists:vehicles,id',
            'payment_mode' => 'nullable|string',
        ]);

        $quantity = (float) $validated['quantity_liters'];
        $rate = (float) $validated['rate_per_liter'];
        $totalAmount = round($quantity * $rate, 2);
        $paidAmount = isset($validated['paid_amount']) ? (float) $validated['paid_amount'] : 0.00;
        $balanceAmount = max(0, round($totalAmount - $paidAmount, 2));
        $saleNumber = 'SALE-' . str_pad(((MilkSale::max('id') ?? 0) + 101), 5, '0', STR_PAD_LEFT);

        $sale = MilkSale::create([
            'sale_number' => $saleNumber,
            'buyer_id' => $validated['buyer_id'],
            'vehicle_id' => $validated['vehicle_id'] ?? null,
            'sale_date' => $validated['sale_date'],
            'shift' => $validated['shift'],
            'milk_type' => $validated['milk_type'],
            'quantity_liters' => $quantity,
            'quantity_kg' => (float) ($validated['quantity_kg'] ?? 0.00),
            'fat_percentage' => $validated['fat_percentage'] ?? 0.00,
            'clr_reading' => $validated['clr_reading'] ?? 0.00,
            'snf_percentage' => $validated['snf_percentage'] ?? 0.00,
            'rate_per_liter' => $rate,
            'total_amount' => $totalAmount,
            'paid_amount' => $paidAmount,
            'balance_amount' => $balanceAmount,
            'payment_mode' => $validated['payment_mode'] ?? 'Cash',
            'description' => $validated['description'] ?? null,
            'status' => 'completed',
            'created_by' => Auth::id(),
        ]);

        if ($paidAmount > 0) {
            BuyerPayment::create([
                'receipt_number' => 'DIR-' . str_pad(((BuyerPayment::max('id') ?? 0) + 101), 4, '0', STR_PAD_LEFT),
                'buyer_id' => $validated['buyer_id'],
                'milk_sale_id' => $sale->id,
                'payment_date' => $validated['sale_date'],
                'type' => 'received',
                'amount' => $paidAmount,
                'payment_mode' => $validated['payment_mode'] ?? 'Cash',
                'comment' => "Direct payment on Milk Sale #{$saleNumber}",
                'created_by' => Auth::id(),
            ]);
        }

        $buyer = Buyer::find($validated['buyer_id']);
        if ($buyer) $buyer->recalculateBalance();

        AuditLog::log("Created Milk Sale #{$saleNumber} (API)", 'MilkSale', $sale->id);

        return response()->json([
            'success' => true,
            'message' => "Milk sale #{$saleNumber} saved successfully!",
            'data' => $sale->fresh(['buyer', 'vehicle']),
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $milkSale = MilkSale::findOrFail($id);
        $validated = $request->validate([
            'sale_date' => 'required|date',
            'shift' => 'required|in:morning,evening',
            'milk_type' => 'required|in:cow,buffalo,mixed',
            'buyer_id' => 'required|exists:buyers,id',
            'quantity_liters' => 'required|numeric|min:0.01',
            'quantity_kg' => 'nullable|numeric|min:0',
            'fat_percentage' => 'nullable|numeric|min:0|max:20',
            'clr_reading' => 'nullable|numeric|min:0|max:50',
            'snf_percentage' => 'nullable|numeric|min:0|max:20',
            'rate_per_liter' => 'required|numeric|min:0.01',
            'paid_amount' => 'nullable|numeric|min:0',
            'description' => 'nullable|string',
            'vehicle_id' => 'nullable|exists:vehicles,id',
            'payment_mode' => 'nullable|string',
        ]);

        $quantity = (float) $validated['quantity_liters'];
        $rate = (float) $validated['rate_per_liter'];
        $totalAmount = round($quantity * $rate, 2);
        $paidAmount = isset($validated['paid_amount']) ? (float) $validated['paid_amount'] : 0.00;
        $balanceAmount = max(0, round($totalAmount - $paidAmount, 2));
        $previousBuyerId = $milkSale->buyer_id;

        $milkSale->update([
            'buyer_id' => $validated['buyer_id'],
            'vehicle_id' => $validated['vehicle_id'] ?? null,
            'sale_date' => $validated['sale_date'],
            'shift' => $validated['shift'],
            'milk_type' => $validated['milk_type'],
            'quantity_liters' => $quantity,
            'quantity_kg' => (float) ($validated['quantity_kg'] ?? 0.00),
            'fat_percentage' => $validated['fat_percentage'] ?? 0.00,
            'clr_reading' => $validated['clr_reading'] ?? 0.00,
            'snf_percentage' => $validated['snf_percentage'] ?? 0.00,
            'rate_per_liter' => $rate,
            'total_amount' => $totalAmount,
            'paid_amount' => $paidAmount,
            'balance_amount' => $balanceAmount,
            'payment_mode' => $validated['payment_mode'] ?? 'Cash',
            'description' => $validated['description'] ?? null,
        ]);

        if ($buyer = Buyer::find($validated['buyer_id'])) $buyer->recalculateBalance();
        if ($previousBuyerId != $validated['buyer_id']) {
            if ($oldBuyer = Buyer::find($previousBuyerId)) $oldBuyer->recalculateBalance();
        }

        AuditLog::log("Updated Milk Sale #{$milkSale->sale_number} (API)", 'MilkSale', $milkSale->id);

        return response()->json([
            'success' => true,
            'message' => "Milk sale #{$milkSale->sale_number} updated successfully!",
            'data' => $milkSale->fresh(['buyer', 'vehicle']),
        ]);
    }

    public function destroy($id)
    {
        $milkSale = MilkSale::findOrFail($id);
        $saleNumber = $milkSale->sale_number;
        $buyerId = $milkSale->buyer_id;
        $milkSale->delete();

        if ($buyer = Buyer::find($buyerId)) $buyer->recalculateBalance();
        AuditLog::log("Deleted Milk Sale #{$saleNumber} (API)", 'MilkSale', null);

        return response()->json([
            'success' => true,
            'message' => "Milk sale #{$saleNumber} deleted successfully.",
        ]);
    }

    public function slip($id)
    {
        $sale = MilkSale::with(['buyer', 'vehicle'])->findOrFail($id);
        return response()->json(['success' => true, 'data' => $sale]);
    }

    public function calculateRate(Request $request)
    {
        $buyerId = $request->get('buyer_id');
        $buyer = $buyerId ? Buyer::find($buyerId) : null;
        $milkType = $request->get('milk_type');
        if (empty($milkType)) {
            $milkType = ($buyer && in_array($buyer->milk_type, ['cow', 'buffalo'], true))
                ? $buyer->milk_type
                : 'cow';
        }
        $fat = (float) $request->get('fat', 0);
        $clr = (float) $request->get('clr', 0);
        $snf = (float) $request->get('snf', 0);

        if ($snf <= 0 && $clr > 0) {
            $snf = round(($clr / 4) + (0.21 * $fat) + 0.36, 2);
        }

        $rate = null;
        $source = 'default_formula';
        $chartName = null;

        if ($buyer) {
            $isCow = ($milkType === 'cow');
            $rateMode = $isCow ? ($buyer->cow_rate_mode ?? 'fixed') : ($buyer->buffalo_rate_mode ?? 'fixed');
            $fixedRate = (float) ($isCow ? $buyer->cow_fixed_rate : $buyer->buffalo_fixed_rate);
            $rateChartId = $isCow ? $buyer->cow_rate_chart_id : $buyer->buffalo_rate_chart_id;
            $adjValue = (float) ($isCow ? $buyer->cow_rate_value : $buyer->buffalo_rate_value);

            if ($rateMode === 'fixed' && $fixedRate > 0) {
                $rate = $fixedRate;
                $source = 'buyer_fixed';
            } elseif ($rateMode === 'manual') {
                $rate = $adjValue > 0 ? $adjValue : 0.00;
                $source = 'buyer_manual';
            } elseif (in_array($rateMode, ['rate_chart', 'penalty', 'bonus'])) {
                $chart = $rateChartId
                    ? RateChart::where('id', $rateChartId)->where('status', 'active')->first()
                    : null;
                if (!$chart) {
                    $chart = RateChart::where('milk_type', $milkType)
                        ->where('category', 'milk_sale')
                        ->where('status', 'active')
                        ->orderByDesc('is_default')
                        ->first();
                }
                if (!$chart) {
                    $chart = RateChart::where('milk_type', $milkType)
                        ->where('status', 'active')
                        ->orderByDesc('is_default')
                        ->orderByDesc('id')
                        ->first();
                }
                if ($chart) {
                    $chartName = $chart->name;
                    $rangeError = $chart->validateInputRange($fat, $snf, $clr);
                    if ($rangeError !== null) {
                        return response()->json([
                            'success' => true,
                            'data' => [
                                'rate' => 0.00,
                                'snf' => round($snf, 2),
                                'milk_type' => $milkType,
                                'source' => 'buyer_' . $rateMode,
                                'chart_name' => $chartName,
                                'rate_error' => $rangeError,
                            ],
                        ]);
                    }
                    $baseRate = $chart->calculateRate($fat, $snf, $clr);
                    $rate = $rateMode === 'penalty' ? max(0, $baseRate - abs($adjValue)) : ($rateMode === 'bonus' ? $baseRate + abs($adjValue) : $baseRate);
                    $source = 'buyer_' . $rateMode;
                }
            }
        }

        if ($rate === null) {
            $chart = RateChart::where('category', 'milk_sale')->where('milk_type', $milkType)->where('status', 'active')->orderByDesc('is_default')->first()
                ?? RateChart::where('milk_type', $milkType)->where('status', 'active')->orderByDesc('is_default')->orderByDesc('id')->first();
            if ($chart) {
                $chartName = $chart->name;
                $source = 'rate_chart';
                $rangeError = $chart->validateInputRange($fat, $snf, $clr);
                $rate = $rangeError !== null ? 0.00 : $chart->calculateRate($fat, $snf, $clr);
            } else {
                $rate = round(($fat * 6.5) + ($snf * 4.2), 2);
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'rate' => round((float) $rate, 2),
                'snf' => round($snf, 2),
                'milk_type' => $milkType,
                'source' => $source,
                'chart_name' => $chartName,
            ],
        ]);
    }

    public function rateCharts(Request $request)
    {
        $charts = RateChart::withCount('slabs')
            ->where(function ($q) {
                $q->where('category', 'milk_sale')->orWhereNull('category');
            })
            ->when($request->filled('milk_type') && $request->milk_type !== 'all', fn($q) => $q->where('milk_type', $request->milk_type))
            ->orderByDesc('is_default')->orderByDesc('id')->get();

        return response()->json(['success' => true, 'data' => $charts]);
    }

    public function setDefaultRateChart(Request $request)
    {
        $validated = $request->validate([
            'rate_chart_id' => 'required|exists:rate_charts,id',
            'milk_type' => 'required|in:cow,buffalo,mixed',
        ]);

        $chart = RateChart::findOrFail($validated['rate_chart_id']);
        RateChart::where('milk_type', $validated['milk_type'])->where('category', 'milk_sale')->update(['is_default' => false]);
        $chart->update(['category' => 'milk_sale', 'is_default' => true]);

        return response()->json(['success' => true, 'message' => "Rate Chart '{$chart->name}' applied.", 'data' => $chart->fresh()]);
    }

    /*
    |--------------------------------------------------------------------------
    | BUYERS MASTER & KHATA
    |--------------------------------------------------------------------------
    */

    public function buyersIndex(Request $request)
    {
        $query = Buyer::with(['cowRateChart', 'buffaloRateChart']);
        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }
        if ($request->filled('milk_type') && $request->milk_type !== 'all') {
            $query->where('milk_type', $request->milk_type);
        }
        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(fn($q) => $q->where('name', 'like', "%{$s}%")->orWhere('buyer_code', 'like', "%{$s}%")->orWhere('phone', 'like', "%{$s}%"));
        }

        $buyers = $query->orderBy('name')->paginate((int) $request->get('per_page', 30));

        return response()->json([
            'success' => true,
            'data' => $buyers,
            'meta' => ['rate_charts' => RateChart::where('status', 'active')->where('category', 'milk_sale')->orderBy('name')->get()],
        ]);
    }

    public function buyersStore(Request $request)
    {
        $validated = $request->validate([
            'buyer_code' => 'required|string|max:50|unique:buyers,buyer_code',
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:100',
            'milk_type' => 'required|string|in:cow,buffalo,both',
            'cow_rate_mode' => 'nullable|string|in:fixed,rate_chart,manual,penalty,bonus',
            'cow_fixed_rate' => 'nullable|numeric|min:0',
            'cow_rate_chart_id' => 'nullable|exists:rate_charts,id',
            'cow_rate_value' => 'nullable|numeric',
            'buffalo_rate_mode' => 'nullable|string|in:fixed,rate_chart,manual,penalty,bonus',
            'buffalo_fixed_rate' => 'nullable|numeric|min:0',
            'buffalo_rate_chart_id' => 'nullable|exists:rate_charts,id',
            'buffalo_rate_value' => 'nullable|numeric',
            'address' => 'nullable|string',
            'taluka' => 'nullable|string|max:100',
            'district' => 'nullable|string|max:100',
            'details' => 'nullable|string',
            'status' => 'nullable|string|in:active,inactive',
        ]);

        $validated['cow_rate_mode'] = $validated['cow_rate_mode'] ?? 'fixed';
        $validated['cow_fixed_rate'] = $validated['cow_fixed_rate'] ?? 0;
        $validated['cow_rate_chart_id'] = $validated['cow_rate_chart_id'] ?: null;
        $validated['cow_rate_value'] = $validated['cow_rate_value'] ?? 0;
        $validated['buffalo_rate_mode'] = $validated['buffalo_rate_mode'] ?? 'fixed';
        $validated['buffalo_fixed_rate'] = $validated['buffalo_fixed_rate'] ?? 0;
        $validated['buffalo_rate_chart_id'] = $validated['buffalo_rate_chart_id'] ?: null;
        $validated['buffalo_rate_value'] = $validated['buffalo_rate_value'] ?? 0;
        $validated['status'] = $validated['status'] ?? 'active';
        $validated['created_by'] = Auth::id();

        $buyer = Buyer::create($validated);
        AuditLog::log("Registered Buyer {$buyer->name} (API)", 'Buyer', $buyer->id);

        return response()->json(['success' => true, 'message' => "Buyer {$buyer->name} created.", 'data' => $buyer], 201);
    }

    public function buyersUpdate(Request $request, $id)
    {
        $buyer = Buyer::findOrFail($id);
        $validated = $request->validate([
            'buyer_code' => "required|string|max:50|unique:buyers,buyer_code,{$buyer->id}",
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:100',
            'milk_type' => 'required|string|in:cow,buffalo,both',
            'cow_rate_mode' => 'nullable|string|in:fixed,rate_chart,manual,penalty,bonus',
            'cow_fixed_rate' => 'nullable|numeric|min:0',
            'cow_rate_chart_id' => 'nullable|exists:rate_charts,id',
            'cow_rate_value' => 'nullable|numeric',
            'buffalo_rate_mode' => 'nullable|string|in:fixed,rate_chart,manual,penalty,bonus',
            'buffalo_fixed_rate' => 'nullable|numeric|min:0',
            'buffalo_rate_chart_id' => 'nullable|exists:rate_charts,id',
            'buffalo_rate_value' => 'nullable|numeric',
            'address' => 'nullable|string',
            'taluka' => 'nullable|string|max:100',
            'district' => 'nullable|string|max:100',
            'details' => 'nullable|string',
            'status' => 'nullable|string|in:active,inactive',
        ]);

        $buyer->update($validated);
        AuditLog::log("Updated Buyer {$buyer->name} (API)", 'Buyer', $buyer->id);

        return response()->json(['success' => true, 'message' => "Buyer {$buyer->name} updated.", 'data' => $buyer->fresh()]);
    }

    public function buyersToggleStatus($id)
    {
        $buyer = Buyer::findOrFail($id);
        $buyer->update(['status' => $buyer->status === 'active' ? 'inactive' : 'active']);
        return response()->json(['success' => true, 'message' => "Buyer status set to {$buyer->status}.", 'data' => $buyer]);
    }

    public function buyersDestroy($id)
    {
        $buyer = Buyer::findOrFail($id);
        $name = $buyer->name;
        $buyer->delete();
        AuditLog::log("Deleted Buyer {$name} (API)", 'Buyer', null);
        return response()->json(['success' => true, 'message' => "Buyer {$name} deleted."]);
    }

    public function buyersKhata(Request $request)
    {
        $buyerId = $request->get('buyer_id');
        $search = trim((string) $request->get('search', ''));
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');

        $salesQuery = MilkSale::with('buyer');
        $paymentsQuery = BuyerPayment::with('buyer');

        if ($buyerId) {
            $salesQuery->where('buyer_id', $buyerId);
            $paymentsQuery->where('buyer_id', $buyerId);
        }
        if ($startDate && $endDate) {
            $salesQuery->whereBetween('sale_date', [$startDate, $endDate]);
            $paymentsQuery->whereBetween('payment_date', [$startDate, $endDate]);
        }
        if ($search !== '') {
            $salesQuery->whereHas('buyer', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('buyer_code', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
            $paymentsQuery->whereHas('buyer', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('buyer_code', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $sales = $salesQuery->get()->map(fn($s) => [
            'id' => 'sale-' . $s->id,
            'date' => $s->sale_date,
            'buyer_name' => $s->buyer->name ?? '-',
            'buyer_code' => $s->buyer->buyer_code ?? '',
            'buyer_id' => $s->buyer_id,
            'type' => 'Milk Sale',
            'reference' => $s->sale_number,
            'debit' => (float) $s->total_amount,
            'credit' => 0.0,
            'payment_mode' => $s->payment_mode ?? 'Cash',
            'comment' => $s->description ?: "Sale: {$s->quantity_liters}L {$s->milk_type}",
        ]);

        $payments = $paymentsQuery->get()->map(function ($p) {
            $isReceived = $p->type === 'received';
            return [
                'id' => 'pay-' . $p->id,
                'date' => $p->payment_date,
                'buyer_name' => $p->buyer->name ?? '-',
                'buyer_code' => $p->buyer->buyer_code ?? '',
                'buyer_id' => $p->buyer_id,
                'type' => $isReceived ? 'Received Amount' : 'Paid Amount',
                'reference' => $p->receipt_number,
                'debit' => $isReceived ? 0.0 : (float) $p->amount,
                'credit' => $isReceived ? (float) $p->amount : 0.0,
                'payment_mode' => $p->payment_mode,
                'comment' => $p->comment ?: ($isReceived ? 'Amount received from buyer' : 'Amount paid to buyer'),
            ];
        });

        $transactions = $sales->concat($payments)->sortByDesc('date')->values();
        $selectedBuyer = $buyerId ? Buyer::find($buyerId) : null;
        if ($selectedBuyer) $selectedBuyer->recalculateBalance();

        return response()->json([
            'success' => true,
            'data' => [
                'selected_buyer' => $selectedBuyer,
                'transactions' => $transactions,
                'summary' => [
                    'total_receivable' => $selectedBuyer ? (float) $selectedBuyer->current_balance : round((float) Buyer::sum('current_balance'), 2),
                    'total_sales_amount' => round((float) $sales->sum('debit'), 2),
                    'total_received_amount' => round((float) $payments->sum('credit'), 2),
                ],
            ],
        ]);
    }

    public function buyersStorePayment(Request $request)
    {
        $validated = $request->validate([
            'buyer_id' => 'required|exists:buyers,id',
            'payment_date' => 'required|date',
            'type' => 'required|in:received,paid',
            'amount' => 'required|numeric|min:0.01',
            'payment_mode' => 'required|string',
            'comment' => 'nullable|string',
        ]);

        $receiptNum = ($validated['type'] === 'received' ? 'REC-' : 'PAY-') . str_pad(((BuyerPayment::max('id') ?? 0) + 101), 4, '0', STR_PAD_LEFT);
        $payment = BuyerPayment::create([
            'receipt_number' => $receiptNum,
            'buyer_id' => $validated['buyer_id'],
            'payment_date' => $validated['payment_date'],
            'type' => $validated['type'],
            'amount' => $validated['amount'],
            'payment_mode' => $validated['payment_mode'],
            'comment' => $validated['comment'] ?? null,
            'created_by' => Auth::id(),
        ]);

        $buyer = Buyer::find($validated['buyer_id']);
        if ($buyer) $buyer->recalculateBalance();

        return response()->json(['success' => true, 'message' => "Payment #{$receiptNum} recorded.", 'data' => $payment], 201);
    }

    public function buyersBill(Request $request, $id)
    {
        $buyer = Buyer::find($id);
        if (!$buyer) {
            return response()->json(['success' => false, 'message' => 'Buyer not found.'], 404);
        }
        $buyer->recalculateBalance();

        $startDate = $request->get('start_date') ?: now()->startOfMonth()->format('Y-m-d');
        $endDate = $request->get('end_date') ?: now()->format('Y-m-d');

        $sales = MilkSale::where('buyer_id', $buyer->id)
            ->whereBetween('sale_date', [$startDate, $endDate])
            ->latest('sale_date')
            ->get();

        $payments = BuyerPayment::where('buyer_id', $buyer->id)
            ->whereBetween('payment_date', [$startDate, $endDate])
            ->latest('payment_date')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'buyer' => $buyer,
                'sales' => $sales,
                'payments' => $payments,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'summary' => [
                    'total_milk_liters' => round((float) $sales->sum('quantity_liters'), 2),
                    'total_milk_amount' => round((float) $sales->sum('total_amount'), 2),
                    'total_paid_on_sales' => round((float) $sales->sum('paid_amount'), 2),
                    'total_payments_received' => round((float) $payments->where('type', 'received')->sum('amount'), 2),
                    'net_receivable' => round((float) $buyer->current_balance, 2),
                ],
            ],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | BUYER INVOICES
    |--------------------------------------------------------------------------
    */

    public function invoicesIndex(Request $request)
    {
        $query = BuyerInvoice::with('buyer');
        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }
        if ($request->filled('buyer_id')) {
            $query->where('buyer_id', $request->buyer_id);
        }
        if ($request->filled('buyer_search')) {
            $bs = trim((string) $request->buyer_search);
            $query->whereHas('buyer', function ($q) use ($bs) {
                $q->where('name', 'like', "%{$bs}%")
                  ->orWhere('buyer_code', 'like', "%{$bs}%")
                  ->orWhere('phone', 'like', "%{$bs}%");
            });
        }
        if ($request->filled('invoice_search')) {
            $is = trim((string) $request->invoice_search);
            $query->where('invoice_number', 'like', "%{$is}%");
        }
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereDate('period_start', '>=', $request->start_date)
                  ->whereDate('period_end', '<=', $request->end_date);
        }

        $allMatching = (clone $query)->get();
        $invoices = $query->latest('id')->paginate((int) $request->get('per_page', 30));

        return response()->json([
            'success' => true,
            'data' => $invoices,
            'buyers' => Buyer::where('status', 'active')->orderBy('name')->get(['id', 'buyer_code', 'name']),
            'counts' => [
                'pending' => BuyerInvoice::where('status', 'pending')->count(),
                'generated' => BuyerInvoice::where('status', 'generated')->count(),
                'settled' => BuyerInvoice::where('status', 'settled')->count(),
            ],
            'summary' => [
                'total_quantity' => round((float) $allMatching->sum('total_quantity'), 2),
                'total_milk_amount' => round((float) $allMatching->sum('milk_amount'), 2),
                'total_other_charges' => round((float) $allMatching->sum('other_charges'), 2),
                'total_cash_received' => round((float) $allMatching->sum('cash_received'), 2),
                'total_discount' => round((float) $allMatching->sum('discount_amount'), 2),
                'total_previous_balance' => round((float) $allMatching->sum('previous_balance'), 2),
                'total_net_receivable' => round((float) $allMatching->sum('net_receivable'), 2),
            ],
        ]);
    }

    public function invoicesGenerate(Request $request)
    {
        $validated = $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'buyer_id' => 'nullable|exists:buyers,id',
        ]);

        $webCtrl = app(BuyerInvoiceController::class);
        $buyers = Buyer::where('status', 'active')
            ->when(!empty($validated['buyer_id']), fn($q) => $q->where('id', $validated['buyer_id']))
            ->get();

        $generatedCount = 0;
        foreach ($buyers as $buyer) {
            $exists = BuyerInvoice::where('buyer_id', $buyer->id)
                ->where('status', '!=', 'pending')
                ->where(function ($q) use ($validated) {
                    $q->whereBetween('period_start', [$validated['start_date'], $validated['end_date']])
                      ->orWhereBetween('period_end', [$validated['start_date'], $validated['end_date']]);
                })->exists();
            if ($exists) continue;

            $metrics = $webCtrl->calculateInvoiceMetrics($buyer->id, $validated['start_date'], $validated['end_date']);
            if (($metrics['total_quantity'] ?? 0) <= 0 && ($metrics['milk_amount'] ?? 0) <= 0) continue;

            $inv = BuyerInvoice::where('buyer_id', $buyer->id)
                ->where('status', 'pending')
                ->where('period_start', $validated['start_date'])
                ->where('period_end', $validated['end_date'])
                ->first();

            if ($inv) {
                $inv->update($metrics);
            } else {
                $invNum = 'BINV-' . str_pad(((BuyerInvoice::max('id') ?? 0) + 101), 4, '0', STR_PAD_LEFT);
                $inv = BuyerInvoice::create(array_merge($metrics, [
                    'buyer_id' => $buyer->id,
                    'period_start' => $validated['start_date'],
                    'period_end' => $validated['end_date'],
                    'invoice_number' => $invNum,
                    'status' => 'pending',
                    'is_edited' => false,
                    'created_by' => Auth::id(),
                ]));
            }
            if (Schema::hasColumn('milk_sales', 'buyer_invoice_id')) {
                MilkSale::where('buyer_id', $buyer->id)
                    ->whereBetween('sale_date', [$validated['start_date'], $validated['end_date']])
                    ->whereNull('buyer_invoice_id')
                    ->update(['buyer_invoice_id' => $inv->id]);
            }
            $generatedCount++;
        }

        return response()->json([
            'success' => true,
            'message' => "{$generatedCount} Pending Buyer Invoices generated.",
            'data' => ['generated_count' => $generatedCount],
        ], 201);
    }

    public function invoicesPreview($id)
    {
        $invoice = BuyerInvoice::with('buyer')->findOrFail($id);
        $sales = MilkSale::where('buyer_id', $invoice->buyer_id)
            ->whereBetween('sale_date', [$invoice->period_start, $invoice->period_end])
            ->orderBy('sale_date')->orderBy('shift')->get();

        return response()->json(['success' => true, 'data' => ['invoice' => $invoice, 'sales' => $sales]]);
    }

    public function invoicesVerifyAndSave(Request $request, $id)
    {
        $invoice = BuyerInvoice::findOrFail($id);
        if ($invoice->status !== 'pending') {
            return response()->json(['success' => false, 'message' => 'Only Pending invoices can be verified.'], 403);
        }
        $validated = $request->validate([
            'discount_amount' => 'nullable|numeric|min:0',
            'other_charges' => 'nullable|numeric|min:0',
            'cash_received' => 'nullable|numeric|min:0',
            'previous_balance' => 'nullable|numeric|min:0',
        ]);

        $milkAmount = (float) $invoice->milk_amount;
        $discountAmount = round((float) ($validated['discount_amount'] ?? $invoice->discount_amount), 2);
        $otherCharges = round((float) ($validated['other_charges'] ?? $invoice->other_charges), 2);
        $cashReceived = round((float) ($validated['cash_received'] ?? $invoice->cash_received), 2);
        $previousBalance = round((float) ($validated['previous_balance'] ?? $invoice->previous_balance), 2);
        $netReceivable = round(max(0, $previousBalance + $milkAmount + $otherCharges - $cashReceived - $discountAmount), 2);

        $invoice->update([
            'discount_amount' => $discountAmount,
            'other_charges' => $otherCharges,
            'cash_received' => $cashReceived,
            'previous_balance' => $previousBalance,
            'net_receivable' => $netReceivable,
            'status' => 'generated',
            'is_edited' => true,
        ]);

        return response()->json(['success' => true, 'message' => "Invoice #{$invoice->invoice_number} verified & generated.", 'data' => $invoice->fresh('buyer')]);
    }

    public function invoicesBulkApprove(Request $request)
    {
        $validated = $request->validate([
            'invoice_ids' => 'required|array|min:1',
            'invoice_ids.*' => 'exists:buyer_invoices,id',
        ]);
        $count = BuyerInvoice::whereIn('id', $validated['invoice_ids'])->update(['status' => 'generated']);
        return response()->json(['success' => true, 'message' => "{$count} Buyer Invoices approved.", 'data' => ['approved_count' => $count]]);
    }

    public function invoicesDestroy($id)
    {
        $invoice = BuyerInvoice::findOrFail($id);
        if (Schema::hasColumn('milk_sales', 'buyer_invoice_id')) {
            MilkSale::where('buyer_invoice_id', $invoice->id)->update(['buyer_invoice_id' => null]);
        }
        if ($invoice->status !== 'pending') {
            $invoice->update(['status' => 'pending', 'is_edited' => false]);
            return response()->json(['success' => true, 'message' => "Invoice #{$invoice->invoice_number} reverted to pending."]);
        }
        $invoice->delete();
        return response()->json(['success' => true, 'message' => "Pending draft invoice deleted."]);
    }

    public function salesReport(Request $request)
    {
        $startDate = $request->get('start_date') ?: now()->subDays(7)->format('Y-m-d');
        $endDate = $request->get('end_date') ?: now()->format('Y-m-d');
        $centerId = $request->get('center_id');
        $shift = $request->get('shift', 'all');
        $milkType = $request->get('milk_type', 'all');

        $query = MilkSale::with('buyer')
            ->whereBetween('sale_date', [$startDate, $endDate]);

        if (!empty($centerId) && Schema::hasColumn('milk_sales', 'collection_center_id')) {
            $query->where('collection_center_id', $centerId);
        }
        if (!empty($shift) && $shift !== 'all') {
            $query->where('shift', $shift);
        }
        if (!empty($milkType) && $milkType !== 'all') {
            $query->where('milk_type', $milkType);
        }

        $all = (clone $query)->orderByDesc('sale_date')->orderByDesc('id')->get();
        $morning = $all->where('shift', 'morning');
        $evening = $all->where('shift', 'evening');
        $centers = class_exists(\App\Models\CollectionCenter::class)
            ? \App\Models\CollectionCenter::orderBy('name')->get(['id', 'name'])
            : [];

        return response()->json([
            'success' => true,
            'data' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
                'centers' => $centers,
                'sales' => $all,
                'summary' => [
                    'total_liters' => round((float) $all->sum('quantity_liters'), 2),
                    'morning_liters' => round((float) $morning->sum('quantity_liters'), 2),
                    'morning_count' => $morning->count(),
                    'evening_liters' => round((float) $evening->sum('quantity_liters'), 2),
                    'evening_count' => $evening->count(),
                    'avg_fat' => round((float) ($all->avg('fat_percentage') ?? 0), 2),
                    'avg_snf' => round((float) ($all->avg('snf_percentage') ?? 0), 2),
                    'total_amount' => round((float) $all->sum('total_amount'), 2),
                    'total_balance' => round((float) $all->sum('balance_amount'), 2),
                ],
            ],
        ]);
    }
}
