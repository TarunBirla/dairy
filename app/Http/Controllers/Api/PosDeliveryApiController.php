<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Carbon\Carbon;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\PosOrder;
use App\Models\PosOrderItem;
use App\Models\PosCounter;
use App\Models\CounterCashbook;
use App\Models\Product;
use App\Models\Category;
use App\Models\ProductSale;
use App\Models\MilkCollection;
use App\Models\MilkSale;
use App\Models\BuyerPayment;
use App\Models\InventoryTransaction;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\CustomerGroup;
use App\Models\CustomerLedger;
use App\Models\CustomerVacation;
use App\Models\BottleTracking;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Models\DeliveryRoute;
use App\Models\DailyDelivery;
use App\Models\Subscription;
use App\Models\ProductBooking;
use App\Models\ProductLoad;
use App\Models\ProductLoadItem;
use App\Models\MilkDispatch;
use App\Models\Branch;
use App\Models\User;
use App\Models\AuditLog;

class PosDeliveryApiController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | EXPENSES & PROFIT/LOSS
    |--------------------------------------------------------------------------
    */

    public function expensesIndex(Request $request)
    {
        $query = Expense::with(['category', 'branch', 'recorder']);
        if ($request->filled('category_id')) $query->where('expense_category_id', $request->category_id);
        if ($request->filled('month')) {
            $date = Carbon::parse($request->month);
            $query->whereYear('expense_date', $date->year)->whereMonth('expense_date', $date->month);
        }

        $totalExpenses = (clone $query)->sum('amount');
        $expenses = $query->latest('expense_date')->latest('id')->paginate((int) $request->get('per_page', 30));

        return response()->json([
            'success' => true,
            'data' => $expenses,
            'summary' => ['total_expenses' => round((float) $totalExpenses, 2)],
            'meta' => [
                'categories' => ExpenseCategory::orderBy('name')->get(),
                'branches' => Branch::where('status', 'active')->orderBy('name')->get(),
            ],
        ]);
    }

    public function expensesStore(Request $request)
    {
        $validated = $request->validate([
            'expense_category_id' => 'required|exists:expense_categories,id',
            'amount' => 'required|numeric|min:1',
            'expense_date' => 'required|date',
            'payment_mode' => 'required|in:cash,upi,bank_transfer',
            'vendor_name' => 'nullable|string',
            'description' => 'required|string',
            'branch_id' => 'nullable|exists:branches,id',
        ]);

        $expense = Expense::create(array_merge($validated, [
            'recorded_by' => Auth::id(),
            'approved_by' => Auth::id(),
            'status' => 'approved',
        ]));
        AuditLog::log('Created Expense (API)', 'Expense', $expense->id);

        return response()->json(['success' => true, 'message' => 'Expense recorded.', 'data' => $expense->load(['category', 'branch'])], 201);
    }

    public function expenseCategoryStore(Request $request)
    {
        $validated = $request->validate(['name' => 'required|string|max:255', 'description' => 'nullable|string|max:500']);
        $category = ExpenseCategory::firstOrCreate(
            ['name' => trim($validated['name'])],
            ['slug' => Str::slug($validated['name']), 'description' => $validated['description'] ?? null]
        );
        return response()->json(['success' => true, 'message' => 'Expense category saved.', 'data' => $category], 201);
    }

    public function profitLoss(Request $request)
    {
        $month = $request->get('month', Carbon::today()->format('Y-m'));
        $date = Carbon::parse($month . '-01');
        $start = $date->copy()->startOfMonth();
        $end = $date->copy()->endOfMonth();

        $posRevenue = (float) PosOrder::whereBetween('created_at', [$start, $end])->sum('grand_total');
        $milkSalesRevenue = (float) MilkSale::whereBetween('sale_date', [$start, $end])->sum('total_amount');
        $milkProcurementCost = (float) MilkCollection::whereBetween('collection_date', [$start, $end])->sum('net_amount');
        $operatingExpenses = (float) Expense::whereBetween('expense_date', [$start, $end])->sum('amount');

        $totalRevenue = $posRevenue + $milkSalesRevenue;
        $totalCosts = $milkProcurementCost + $operatingExpenses;
        $netProfit = $totalRevenue - $totalCosts;

        $breakdown = Expense::whereBetween('expense_date', [$start, $end])
            ->join('expense_categories', 'expenses.expense_category_id', '=', 'expense_categories.id')
            ->selectRaw('expense_categories.name, sum(expenses.amount) as total')
            ->groupBy('expense_categories.name')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'month' => $month,
                'pos_revenue' => round($posRevenue, 2),
                'milk_sales_revenue' => round($milkSalesRevenue, 2),
                'milk_procurement_cost' => round($milkProcurementCost, 2),
                'operating_expenses' => round($operatingExpenses, 2),
                'total_revenue' => round($totalRevenue, 2),
                'total_costs' => round($totalCosts, 2),
                'net_profit' => round($netProfit, 2),
                'expense_breakdown' => $breakdown,
            ],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | POS TERMINAL, ORDERS & CASHBOOK
    |--------------------------------------------------------------------------
    */

    public function posTerminal()
    {
        $products = Product::with('category')
            ->where('status', 'active')
            ->where('in_stock', true)
            ->orderBy('name')
            ->get();
        $categories = Category::orderBy('name')->get();
        $customers = Customer::where('status', 'active')->orderBy('name')->get();
        $counters = PosCounter::all();

        return response()->json([
            'success' => true,
            'data' => [
                'products' => $products,
                'categories' => $categories,
                'customers' => $customers,
                'counters' => $counters,
            ],
        ]);
    }

    public function posHub(Request $request)
    {
        $salesFilter = $request->input('sales_filter', 'last_7_days');
        $chartLabels = [];
        $chartValues = [];

        if ($salesFilter === 'this_month') {
            $startDate = Carbon::now()->startOfMonth();
            $endDate = Carbon::now()->endOfMonth();
            $periodOrders = PosOrder::whereBetween('created_at', [$startDate, $endDate])->get();
            $overallSalesTotal = $periodOrders->sum('grand_total');
            $daysInMonth = Carbon::now()->daysInMonth;
            for ($d = 1; $d <= $daysInMonth; $d++) {
                $dt = Carbon::now()->day($d);
                $chartLabels[] = $dt->format('d/m');
                $chartValues[] = (float) $periodOrders->filter(fn ($o) => $o->created_at->isSameDay($dt))->sum('grand_total');
            }
        } elseif ($salesFilter === 'last_6_months') {
            $startDate = Carbon::now()->subMonths(5)->startOfMonth();
            $periodOrders = PosOrder::where('created_at', '>=', $startDate)->get();
            $overallSalesTotal = $periodOrders->sum('grand_total');
            for ($m = 5; $m >= 0; $m--) {
                $dt = Carbon::now()->subMonths($m);
                $chartLabels[] = $dt->format('M Y');
                $chartValues[] = (float) $periodOrders->filter(fn ($o) => $o->created_at->format('Y-m') === $dt->format('Y-m'))->sum('grand_total');
            }
        } elseif ($salesFilter === 'year_2026') {
            $year = 2026;
            $periodOrders = PosOrder::whereYear('created_at', $year)->get();
            $overallSalesTotal = $periodOrders->sum('grand_total');
            for ($m = 1; $m <= 12; $m++) {
                $dt = Carbon::create($year, $m, 1);
                $chartLabels[] = $dt->format('M');
                $chartValues[] = (float) $periodOrders->filter(fn ($o) => (int) $o->created_at->year === $year && (int) $o->created_at->month === $m)->sum('grand_total');
            }
        } else {
            $salesFilter = 'last_7_days';
            $startDate = Carbon::today()->subDays(6)->startOfDay();
            $periodOrders = PosOrder::where('created_at', '>=', $startDate)->get();
            $overallSalesTotal = $periodOrders->sum('grand_total');
            for ($i = 6; $i >= 0; $i--) {
                $dt = Carbon::today()->subDays($i);
                $chartLabels[] = $dt->format('d/m');
                $chartValues[] = (float) $periodOrders->filter(fn ($o) => $o->created_at->isSameDay($dt))->sum('grand_total');
            }
        }

        $mixFilter = $request->input('mix_filter', 'today');
        $orderItems = PosOrderItem::with('product')
            ->whereHas('order', function ($q) use ($mixFilter) {
                if ($mixFilter === 'yesterday') {
                    $q->whereDate('created_at', Carbon::yesterday());
                } elseif ($mixFilter === 'this_week') {
                    $q->whereBetween('created_at', [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()]);
                } elseif ($mixFilter === 'last_week') {
                    $q->whereBetween('created_at', [Carbon::now()->subWeek()->startOfWeek(), Carbon::now()->subWeek()->endOfWeek()]);
                } elseif ($mixFilter === 'this_month') {
                    $q->whereMonth('created_at', Carbon::now()->month)->whereYear('created_at', Carbon::now()->year);
                } elseif ($mixFilter === 'last_3_months') {
                    $q->where('created_at', '>=', Carbon::now()->subMonths(3)->startOfDay());
                } elseif ($mixFilter === 'last_6_months') {
                    $q->where('created_at', '>=', Carbon::now()->subMonths(6)->startOfDay());
                } elseif ($mixFilter === 'year_2026') {
                    $q->whereYear('created_at', 2026);
                } else {
                    $q->whereDate('created_at', Carbon::today());
                }
            })->get();

        $mixTotalAmount = (float) $orderItems->sum('total_price');
        $productGroups = $orderItems->groupBy(fn ($item) => $item->product ? $item->product->name : 'Other Item')
            ->map(fn ($items, $name) => [
                'name' => $name,
                'amount' => round((float) $items->sum('total_price'), 2),
                'quantity' => (float) $items->sum('quantity'),
            ])
            ->sortByDesc('amount')
            ->values();

        $colors = ['#38bdf8', '#1e40af', '#67e8f9', '#a5f3fc', '#14b8a6', '#10b981', '#f59e0b', '#ec4899', '#8b5cf6'];
        $mixLegend = [];
        foreach ($productGroups as $idx => $pg) {
            $mixLegend[] = [
                'name' => $pg['name'],
                'amount' => $pg['amount'],
                'quantity' => $pg['quantity'],
                'color' => $colors[$idx % count($colors)],
            ];
        }

        return response()->json([
            'success' => true,
            'data' => [
                'sales_filter' => $salesFilter,
                'overall_sales_total' => round((float) $overallSalesTotal, 2),
                'chart_labels' => $chartLabels,
                'chart_values' => $chartValues,
                'mix_filter' => $mixFilter,
                'mix_total_amount' => round($mixTotalAmount, 2),
                'mix_legend' => $mixLegend,
            ],
        ]);
    }

    public function posOrdersIndex(Request $request)
    {
        $query = PosOrder::with(['customer', 'items.product', 'operator', 'counter']);
        if ($request->filled('date')) {
            $query->whereDate('created_at', $request->date);
        }
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        if ($startDate && $endDate) {
            $query->whereBetween('created_at', [
                Carbon::parse($startDate)->startOfDay(),
                Carbon::parse($endDate)->endOfDay(),
            ]);
        } elseif ($startDate) {
            $query->whereDate('created_at', '>=', $startDate);
        } elseif ($endDate) {
            $query->whereDate('created_at', '<=', $endDate);
        }
        if ($request->filled('payment_mode') && $request->payment_mode !== 'all') {
            $query->where('payment_mode', $request->payment_mode);
        }
        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(fn ($q) => $q->where('order_number', 'like', "%{$s}%")->orWhere('customer_name', 'like', "%{$s}%")->orWhere('customer_phone', 'like', "%{$s}%"));
        }

        $todaySales = (float) PosOrder::whereDate('created_at', Carbon::today())->sum('grand_total');
        $filteredTotal = (float) (clone $query)->sum('grand_total');
        $filteredCount = (int) (clone $query)->count();
        $byMode = (clone $query)
            ->selectRaw('payment_mode, count(*) as count, sum(grand_total) as total')
            ->groupBy('payment_mode')
            ->get();

        $orders = $query->latest()->paginate((int) $request->get('per_page', 25));

        return response()->json([
            'success' => true,
            'data' => $orders,
            'summary' => [
                'today_sales' => round($todaySales, 2),
                'total_amount' => round($filteredTotal, 2),
                'total_sales' => $filteredCount,
                'by_mode' => $byMode,
            ],
        ]);
    }

    public function posOrdersStore(Request $request)
    {
        $validated = $request->validate([
            'customer_id' => 'nullable|exists:customers,id',
            'customer_name' => 'nullable|string|max:255',
            'customer_phone' => 'nullable|string|max:20',
            'customer_email' => 'nullable|email|max:255',
            'payment_mode' => 'required|in:cash,upi,card,credit',
            'counter_id' => 'nullable|exists:pos_counters,id',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0',
            'discount_amount' => 'nullable|numeric|min:0',
            'sale_date' => 'nullable|date',
            'notes' => 'nullable|string',
        ]);

        $subtotal = 0;
        foreach ($validated['items'] as $item) {
            $subtotal += ($item['quantity'] * $item['unit_price']);
        }
        $discount = (float) ($validated['discount_amount'] ?? 0);
        $grandTotal = max(0, $subtotal - $discount);
        $orderNumber = 'POS-' . date('Ymd') . '-' . sprintf('%03d', PosOrder::whereDate('created_at', Carbon::today())->count() + 1);
        $customer = !empty($validated['customer_id']) ? Customer::find($validated['customer_id']) : null;

        $order = PosOrder::create([
            'order_number' => $orderNumber,
            'branch_id' => $customer?->branch_id,
            'counter_id' => $validated['counter_id'] ?? null,
            'customer_id' => $customer?->id,
            'customer_name' => $customer ? $customer->name : (!empty($validated['customer_name']) ? trim($validated['customer_name']) : 'Walk-in Customer'),
            'customer_phone' => $customer ? $customer->phone : ($validated['customer_phone'] ?? null),
            'customer_email' => $customer ? $customer->email : ($validated['customer_email'] ?? null),
            'subtotal' => $subtotal,
            'discount_amount' => $discount,
            'tax_amount' => 0.00,
            'grand_total' => $grandTotal,
            'payment_mode' => $validated['payment_mode'],
            'payment_status' => ($validated['payment_mode'] === 'credit') ? 'credit' : 'paid',
            'operator_id' => Auth::id(),
            'notes' => $validated['notes'] ?? null,
        ]);

        foreach ($validated['items'] as $item) {
            PosOrderItem::create([
                'pos_order_id' => $order->id,
                'product_id' => $item['product_id'],
                'quantity' => $item['quantity'],
                'unit_price' => $item['unit_price'],
                'total_price' => round($item['quantity'] * $item['unit_price'], 2),
            ]);

            if ($prod = Product::find($item['product_id'])) {
                $newStock = max(0, (float) $prod->current_stock - $item['quantity']);
                $prod->update(['current_stock' => $newStock, 'in_stock' => $newStock > 0]);
                InventoryTransaction::create([
                    'product_id' => $prod->id,
                    'transaction_type' => 'sale_outward',
                    'quantity' => $item['quantity'],
                    'balance_after' => $newStock,
                    'reference_type' => 'pos_order',
                    'reference_id' => $order->id,
                    'recorded_by' => Auth::id(),
                    'notes' => "POS Bill #{$orderNumber} (API)",
                ]);
            }
        }

        if ($validated['payment_mode'] === 'credit' && $customer) {
            $newBal = (float) $customer->current_balance + $grandTotal;
            $customer->update(['current_balance' => $newBal]);
            CustomerLedger::create([
                'customer_id' => $customer->id,
                'transaction_date' => Carbon::today(),
                'type' => 'debit',
                'amount' => $grandTotal,
                'balance' => $newBal,
                'reference_type' => 'pos_credit_sale',
                'reference_id' => $order->id,
                'description' => "POS Counter Bill on Credit {$orderNumber}",
            ]);
        }

        return response()->json(['success' => true, 'message' => "POS Sale {$orderNumber} completed.", 'data' => $order->load('items.product')], 201);
    }

    public function posOrdersDestroy($id)
    {
        $order = PosOrder::with('items')->findOrFail($id);
        foreach ($order->items as $item) {
            if ($prod = Product::find($item->product_id)) {
                $newStock = (float) $prod->current_stock + (float) $item->quantity;
                $prod->update(['current_stock' => $newStock, 'in_stock' => true]);
                InventoryTransaction::create([
                    'product_id' => $prod->id,
                    'transaction_type' => 'adjustment_add',
                    'quantity' => $item->quantity,
                    'balance_after' => $newStock,
                    'reference_type' => 'pos_order_cancelled',
                    'reference_id' => $order->id,
                    'recorded_by' => Auth::id(),
                    'notes' => "Stock restored upon deleting POS bill #{$order->order_number} (API)",
                ]);
            }
        }
        if ($order->payment_mode === 'credit' && $order->customer_id) {
            if ($customer = Customer::find($order->customer_id)) {
                $customer->decrement('current_balance', $order->grand_total);
            }
        }
        $num = $order->order_number;
        $order->items()->delete();
        $order->delete();
        return response()->json(['success' => true, 'message' => "Counter sale #{$num} deleted and product stock restored."]);
    }

    public function posCashbook()
    {
        $today = Carbon::today();
        $cashbook = CounterCashbook::whereDate('entry_date', $today)->first();
        $posCash = Schema::hasTable('pos_orders') ? (float) PosOrder::whereDate('created_at', $today)->whereIn('payment_mode', ['cash', 'Cash'])->sum('grand_total') : 0.0;
        $milkCash = Schema::hasTable('milk_sales') ? (float) MilkSale::whereDate('sale_date', $today)->whereIn('payment_mode', ['cash', 'Cash'])->sum('paid_amount') : 0.0;
        $buyerCash = Schema::hasTable('buyer_payments') ? (float) BuyerPayment::whereDate('payment_date', $today)->where('type', 'received')->whereIn('payment_mode', ['cash', 'Cash'])->sum('amount') : 0.0;
        $custCash = Schema::hasTable('payments') ? (float) Payment::whereDate('payment_date', $today)->whereIn('payment_mode', ['cash', 'Cash'])->sum('amount') : 0.0;
        $prodCash = Schema::hasTable('product_sales') ? (float) ProductSale::whereDate('sale_date', $today)->whereIn('payment_mode', ['cash', 'Cash'])->sum('paid_amount') : 0.0;
        $cashExpenses = Schema::hasTable('expenses') ? (float) Expense::whereDate('expense_date', $today)->whereIn('payment_mode', ['cash', 'Cash'])->sum('amount') : 0.0;

        return response()->json([
            'success' => true,
            'data' => [
                'today_cashbook' => $cashbook,
                'today_cash_sales' => round($posCash + $milkCash + $buyerCash + $custCash + $prodCash, 2),
                'today_cash_expenses' => round($cashExpenses, 2),
                'breakdown' => [
                    'pos_cash_sales' => round($posCash, 2),
                    'milk_cash_sales' => round($milkCash, 2),
                    'buyer_cash_payments' => round($buyerCash, 2),
                    'customer_cash_payments' => round($custCash, 2),
                    'product_cash_sales' => round($prodCash, 2),
                ],
                'recent_cashbooks' => CounterCashbook::latest()->take(20)->get(),
            ],
        ]);
    }

    public function posCashbookStore(Request $request)
    {
        $validated = $request->validate([
            'opening_cash' => 'nullable|numeric|min:0',
            'cash_sales' => 'nullable|numeric|min:0',
            'cash_expenses' => 'nullable|numeric|min:0',
            'actual_counted_cash' => 'nullable|numeric|min:0',
            'denominations' => 'nullable|array',
            'notes' => 'nullable|string',
        ]);
        $today = Carbon::today();
        $closing = ($validated['opening_cash'] ?? 0) + ($validated['cash_sales'] ?? 0) - ($validated['cash_expenses'] ?? 0);
        $counted = (float) ($validated['actual_counted_cash'] ?? $closing);

        $cb = CounterCashbook::updateOrCreate(['entry_date' => $today], [
            'opening_cash' => $validated['opening_cash'] ?? 0,
            'cash_sales' => $validated['cash_sales'] ?? 0,
            'cash_expenses' => $validated['cash_expenses'] ?? 0,
            'closing_cash' => $closing,
            'actual_counted_cash' => $counted,
            'variance' => $counted - $closing,
            'denominations' => $validated['denominations'] ?? null,
            'status' => 'closed',
            'notes' => $validated['notes'] ?? null,
            'operator_id' => Auth::id(),
        ]);

        return response()->json(['success' => true, 'message' => 'Counter cashbook saved.', 'data' => $cb]);
    }

    /*
    |--------------------------------------------------------------------------
    | CUSTOMERS, CUSTOMER GROUPS, INVOICES & PAYMENTS
    |--------------------------------------------------------------------------
    */

    public function customersIndex(Request $request)
    {
        $query = Customer::with(['route', 'groups']);
        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(fn ($q) => $q->where('name', 'like', "%{$s}%")->orWhere('customer_code', 'like', "%{$s}%")->orWhere('phone', 'like', "%{$s}%")->orWhere('locality', 'like', "%{$s}%"));
        }
        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }
        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }
        if ($request->filled('route_id')) {
            $query->where('route_id', $request->route_id);
        }

        $totalCustomers = Customer::count();
        $activeSubUsers = Subscription::where('status', 'active')->distinct('customer_id')->count('customer_id');
        if ($activeSubUsers === 0) {
            $activeSubUsers = Customer::where('status', 'active')->count();
        }
        $outstandingDues = (float) Customer::sum('current_balance');
        $lastId = (int) (Customer::max('id') ?? 200);
        $nextCode = 'CUST-' . ($lastId + 201);

        $customers = $query->orderBy('name')->paginate((int) $request->get('per_page', 25));
        return response()->json([
            'success' => true,
            'data' => $customers,
            'summary' => [
                'total_customers' => $totalCustomers,
                'active_subscription_users' => $activeSubUsers,
                'outstanding_dues' => round($outstandingDues, 2),
            ],
            'meta' => [
                'next_code' => $nextCode,
                'routes' => DeliveryRoute::with('deliveryBoy')->where('status', 'active')->orderBy('name')->get(),
                'groups' => CustomerGroup::orderBy('name')->get(),
                'products' => $allProducts = Product::where('status', 'active')->orderBy('name')->get(),
                'bottle_products' => $allProducts->filter(fn ($p) => method_exists($p, 'isBottleProduct') ? $p->isBottleProduct() : stripos((string) $p->unit, 'bottle') !== false)->values(),
            ],
        ]);
    }

    public function customersStore(Request $request)
    {
        $validated = $request->validate([
            'customer_code' => 'required|string|unique:customers,customer_code',
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email',
            'password' => 'nullable|string|min:4|max:100',
            'address' => 'required|string',
            'locality' => 'nullable|string',
            'route_id' => 'nullable|exists:delivery_routes,id',
            'category' => 'required|in:household,retail,hotel,shop,institution',
            'billing_period' => 'nullable|string',
            'account_type' => 'nullable|string',
            'credit_limit' => 'nullable|numeric|min:0',
            'opening_balance' => 'nullable|numeric',
            'min_balance' => 'nullable|numeric',
            'stop_delivery_on_min_balance' => 'nullable|boolean',
            'delivery_instructions' => 'nullable|string',
            'status' => 'nullable|in:active,paused,inactive,blocked',
        ]);

        $validated['status'] = $validated['status'] ?? 'active';
        $validated['billing_period'] = $validated['billing_period'] ?? 'monthly';
        $validated['account_type'] = $validated['account_type'] ?? 'postpaid';
        $validated['credit_limit'] = $validated['credit_limit'] ?? 0;
        $validated['min_balance'] = $request->input('min_balance', 0) ?? 0;
        $validated['stop_delivery_on_min_balance'] = $request->boolean('stop_delivery_on_min_balance');
        $validated['current_balance'] = $request->input('opening_balance', 0) ?? 0;

        $customer = Customer::create($validated);
        if ($request->filled('password') && method_exists($customer, 'syncLoginPassword')) {
            $customer->syncLoginPassword($request->input('password'));
        }
        CustomerAddress::create([
            'customer_id' => $customer->id,
            'address_type' => 'home',
            'address_line' => $customer->address,
            'landmark' => $customer->locality,
            'is_default' => true,
        ]);
        BottleTracking::create(['customer_id' => $customer->id, 'issued_count' => 0, 'returned_count' => 0, 'balance_bottles' => 0]);

        if ($request->has('group_ids') && is_array($request->group_ids)) {
            $customer->groups()->sync($request->input('group_ids', []));
        }

        if ($request->filled('special_product_id')) {
            if ($spProduct = Product::find($request->special_product_id)) {
                $rateType = $request->input('special_rate_type', 'variable');
                $delta = (float) $request->input('special_delta_amount', 0);
                $fixedPrice = (float) $request->input('special_price', $spProduct->price);
                $specialPrice = ($rateType === 'variable') ? max(0, $spProduct->price + $delta) : $fixedPrice;
                \App\Models\CustomerSpecialRate::create([
                    'customer_id' => $customer->id,
                    'product_id' => $spProduct->id,
                    'rate_type' => $rateType,
                    'delta_amount' => $delta,
                    'special_price' => $specialPrice,
                    'is_active' => true,
                ]);
            }
        }

        if ($request->has('bottles') && is_array($request->bottles)) {
            foreach ($request->input('bottles', []) as $prodId => $count) {
                if ((int) $count > 0) {
                    \App\Models\CustomerBottleOpening::create([
                        'customer_id' => $customer->id,
                        'product_id' => $prodId,
                        'opening_count' => (int) $count,
                        'is_locked' => true,
                    ]);
                }
            }
        }

        if ($request->has('schedules') && is_array($request->schedules)) {
            foreach ($request->schedules as $sched) {
                if (!empty($sched['product_id']) && !empty($sched['quantity']) && (float) $sched['quantity'] > 0) {
                    if ($prod = Product::find($sched['product_id'])) {
                        $stopOnDate = !empty($sched['stop_on_date']);
                        $endDate = ($stopOnDate && !empty($sched['end_date'])) ? $sched['end_date'] : null;
                        $frequency = $sched['frequency'] ?? 'daily';
                        $customDays = in_array($frequency, ['weekdays', 'custom_days']) ? ($sched['custom_days'] ?? ['mon', 'tue', 'wed', 'thu', 'fri']) : null;
                        Subscription::create([
                            'subscription_code' => 'SUB-' . strtoupper(uniqid()),
                            'customer_id' => $customer->id,
                            'product_id' => $prod->id,
                            'route_id' => $customer->route_id,
                            'quantity' => $sched['quantity'],
                            'frequency' => $frequency,
                            'custom_days' => $customDays,
                            'shift' => $sched['shift'] ?? 'morning',
                            'unit_price' => $prod->subscription_price ?? $prod->price,
                            'start_date' => $sched['start_date'] ?? now()->toDateString(),
                            'end_date' => $endDate,
                            'status' => 'active',
                        ]);
                    }
                }
            }
        }

        return response()->json(['success' => true, 'message' => "Customer {$customer->name} created.", 'data' => $customer->load('route')], 201);
    }

    public function customersShow($id)
    {
        $customer = Customer::with(['route', 'groups', 'addresses', 'subscriptions.product', 'ledgers' => fn($q) => $q->latest()->take(50)])->findOrFail($id);
        return response()->json(['success' => true, 'data' => $customer]);
    }

    public function customersUpdate(Request $request, $id)
    {
        $customer = Customer::findOrFail($id);
        $validated = $request->validate([
            'customer_code' => "required|string|unique:customers,customer_code,{$customer->id}",
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email',
            'address' => 'required|string',
            'locality' => 'nullable|string',
            'route_id' => 'nullable|exists:delivery_routes,id',
            'category' => 'required|in:household,retail,hotel,shop,institution',
            'billing_period' => 'nullable|string',
            'account_type' => 'nullable|string',
            'credit_limit' => 'nullable|numeric|min:0',
            'status' => 'nullable|in:active,paused,inactive,blocked',
        ]);
        $customer->update($validated);
        return response()->json(['success' => true, 'message' => "Customer {$customer->name} updated.", 'data' => $customer->fresh('route')]);
    }

    public function customersDestroy($id)
    {
        $customer = Customer::findOrFail($id);
        $name = $customer->name;
        $customer->delete();
        return response()->json(['success' => true, 'message' => "Customer {$name} deleted."]);
    }

    public function customerGroupsIndex()
    {
        return response()->json(['success' => true, 'data' => CustomerGroup::withCount('customers')->orderBy('name')->get()]);
    }

    public function customerGroupsStore(Request $request)
    {
        $validated = $request->validate(['name' => 'required|string|max:255|unique:customer_groups,name', 'description' => 'nullable|string']);
        $group = CustomerGroup::create($validated);
        return response()->json(['success' => true, 'message' => "Group '{$group->name}' created.", 'data' => $group], 201);
    }

    public function customerGroupsDestroy($id)
    {
        $group = CustomerGroup::findOrFail($id);
        $group->delete();
        return response()->json(['success' => true, 'message' => 'Group deleted.']);
    }

    public function invoicesIndex(Request $request)
    {
        $query = Invoice::with(['customer', 'items.product']);
        if ($request->filled('customer_id')) $query->where('customer_id', $request->customer_id);
        if ($request->filled('status') && $request->status !== 'all') $query->where('status', $request->status);
        $invoices = $query->latest()->paginate((int) $request->get('per_page', 30));

        $totalInvoiced = (float) Invoice::sum('total_amount');
        $paymentsCollected = (float) Invoice::sum('paid_amount');
        $pendingOutstanding = (float) Invoice::sum('balance_due');

        return response()->json([
            'success' => true,
            'data' => $invoices,
            'summary' => [
                'total_invoiced' => round($totalInvoiced, 2),
                'payments_collected' => round($paymentsCollected, 2),
                'pending_outstanding' => round($pendingOutstanding, 2),
            ],
            'meta' => ['customers' => Customer::where('status', 'active')->orderBy('name')->get()],
        ]);
    }

    public function invoicesGenerate(Request $request)
    {
        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'period_start' => 'required|date',
            'period_end' => 'required|date|after_or_equal:period_start',
            'due_date' => 'required|date',
        ]);

        $customer = Customer::findOrFail($validated['customer_id']);
        $deliveries = DailyDelivery::where('customer_id', $customer->id)
            ->whereBetween('delivery_date', [$validated['period_start'], $validated['period_end']])
            ->where('status', 'delivered')
            ->with('product')->get();

        $subtotal = (float) $deliveries->sum('total_amount');
        if ($subtotal <= 0) {
            return response()->json(['success' => false, 'message' => 'No delivered items found for this period.'], 422);
        }

        $prevDue = (float) $customer->current_balance;
        $total = $subtotal + $prevDue;
        $invNum = 'INV-' . date('Ym') . '-' . sprintf('%03d', (Invoice::max('id') ?? 0) + 1);

        $invoice = Invoice::create([
            'invoice_number' => $invNum,
            'customer_id' => $customer->id,
            'branch_id' => $customer->branch_id,
            'period_start' => $validated['period_start'],
            'period_end' => $validated['period_end'],
            'invoice_date' => Carbon::today(),
            'due_date' => $validated['due_date'],
            'subtotal' => $subtotal,
            'tax_amount' => 0,
            'discount_amount' => 0,
            'previous_due' => $prevDue,
            'total_amount' => $total,
            'paid_amount' => 0,
            'balance_due' => $total,
            'status' => 'unpaid',
            'billing_type' => 'subscription',
        ]);

        foreach ($deliveries->groupBy('product_id') as $prodId => $items) {
            $prod = $items->first()->product;
            $qty = $items->sum('delivered_quantity');
            $itemTotal = $items->sum('total_amount');
            InvoiceItem::create([
                'invoice_id' => $invoice->id,
                'product_id' => $prodId,
                'description' => ($prod ? $prod->name : 'Milk') . " ({$items->count()} Deliveries)",
                'quantity' => $qty,
                'unit_price' => $qty > 0 ? round($itemTotal / $qty, 2) : 0,
                'total_price' => $itemTotal,
            ]);
        }

        $newBal = $prevDue + $subtotal;
        $customer->update(['current_balance' => $newBal]);
        CustomerLedger::create([
            'customer_id' => $customer->id,
            'transaction_date' => Carbon::today(),
            'type' => 'debit',
            'amount' => $subtotal,
            'balance' => $newBal,
            'reference_type' => 'invoice',
            'reference_id' => $invoice->id,
            'description' => "Customer Invoice #{$invNum} (API)",
        ]);

        return response()->json(['success' => true, 'message' => "Invoice {$invNum} generated.", 'data' => $invoice->load(['customer', 'items'])], 201);
    }

    public function paymentsIndex(Request $request)
    {
        $payments = Payment::with(['customer', 'invoice', 'collector'])
            ->when($request->filled('customer_id'), fn($q) => $q->where('customer_id', $request->customer_id))
            ->latest()->paginate((int) $request->get('per_page', 30));

        return response()->json([
            'success' => true,
            'data' => $payments,
            'summary' => ['total_collected' => round((float) Payment::sum('amount'), 2)],
            'meta' => ['customers' => Customer::where('status', 'active')->orderBy('name')->get()],
        ]);
    }

    public function paymentsStore(Request $request)
    {
        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'invoice_id' => 'nullable|exists:invoices,id',
            'amount' => 'required|numeric|min:1',
            'payment_mode' => 'required|in:cash,upi,card,bank_transfer',
            'transaction_reference' => 'nullable|string',
            'payment_date' => 'required|date',
            'notes' => 'nullable|string',
        ]);

        $customer = Customer::findOrFail($validated['customer_id']);
        $amount = (float) $validated['amount'];
        $payNum = 'PAY-' . date('Ymd') . '-' . sprintf('%03d', Payment::whereDate('created_at', Carbon::today())->count() + 1);

        $payment = Payment::create([
            'payment_number' => $payNum,
            'customer_id' => $customer->id,
            'invoice_id' => $validated['invoice_id'] ?? null,
            'amount' => $amount,
            'payment_mode' => $validated['payment_mode'],
            'transaction_reference' => $validated['transaction_reference'] ?? null,
            'payment_date' => $validated['payment_date'],
            'collected_by' => Auth::id(),
            'notes' => $validated['notes'] ?? null,
        ]);

        if (!empty($validated['invoice_id']) && ($inv = Invoice::find($validated['invoice_id']))) {
            $newPaid = (float) $inv->paid_amount + $amount;
            $due = max(0, (float) $inv->total_amount - $newPaid);
            $inv->update(['paid_amount' => $newPaid, 'balance_due' => $due, 'status' => $due <= 0 ? 'paid' : 'partial']);
        }

        $newBal = max(0, (float) $customer->current_balance - $amount);
        $customer->update(['current_balance' => $newBal]);
        CustomerLedger::create([
            'customer_id' => $customer->id,
            'transaction_date' => $validated['payment_date'],
            'type' => 'credit',
            'amount' => $amount,
            'balance' => $newBal,
            'reference_type' => 'payment',
            'reference_id' => $payment->id,
            'description' => "Payment received ({$validated['payment_mode']}) ref: {$payNum}",
        ]);

        return response()->json(['success' => true, 'message' => "Payment {$payNum} recorded.", 'data' => $payment->load('customer')], 201);
    }

    /*
    |--------------------------------------------------------------------------
    | DELIVERY BOARD, BOY APP, ROUTES, SUBSCRIPTIONS, VACATIONS, BOOKINGS, LOAD/UNLOAD, DISPATCH
    |--------------------------------------------------------------------------
    */

    public function deliveryBoard(Request $request)
    {
        $date = $request->get('date', Carbon::today()->format('Y-m-d'));
        $shift = $request->get('shift', (date('H') >= 14) ? 'evening' : 'morning');
        $carbonDate = Carbon::parse($date);

        $query = DailyDelivery::with(['customer.vacations', 'customer.groups', 'product', 'route'])
            ->whereDate('delivery_date', $date)->where('shift', $shift);
        if ($request->filled('route_id')) $query->where('route_id', $request->route_id);
        if ($request->filled('group_id')) {
            $gId = $request->group_id;
            $query->whereHas('customer.groups', fn($gq) => $gq->where('customer_groups.id', $gId));
        }
        if ($request->filled('delivery_boy_id')) $query->where('delivery_boy_id', $request->delivery_boy_id);

        $user = Auth::user();
        if ($user && $user->role === User::ROLE_DELIVERY_BOY) {
            $query->where('delivery_boy_id', $user->id);
        }

        $deliveries = $query->get()->sortBy(fn($d) => $d->customer->delivery_sequence ?? 999999);
        $customersData = [];
        foreach ($deliveries as $del) {
            $c = $del->customer;
            if (!$c) continue;
            $cId = $c->id;
            if (!isset($customersData[$cId])) {
                $isVac = method_exists($c, 'isOnVacation') ? $c->isOnVacation($carbonDate, $shift) : false;
                $customersData[$cId] = [
                    'id' => $c->id,
                    'code' => $c->customer_code,
                    'name' => $c->name,
                    'phone' => $c->phone,
                    'address' => $c->address,
                    'locality' => $c->locality ?: ($c->route->name ?? ''),
                    'current_balance' => (float) ($c->current_balance ?? 0),
                    'route_id' => $c->route_id,
                    'route_name' => $c->route->name ?? '',
                    'group_ids' => $c->groups ? $c->groups->pluck('id')->values()->all() : [],
                    'is_on_vacation' => $isVac,
                    'items' => [],
                    'status' => 'pending',
                    'cash_collected' => 0.0,
                ];
            }
            $customersData[$cId]['items'][] = [
                'id' => $del->id,
                'product_id' => $del->product_id,
                'product_name' => $del->product->name ?? 'Milk',
                'product_unit' => $del->product->unit ?? 'Ltr',
                'quantity' => (float) $del->quantity,
                'unit_price' => (float) $del->unit_price,
                'total_amount' => (float) $del->total_amount,
                'status' => $del->status,
                'cash_collected' => (float) $del->cash_collected,
            ];
            $customersData[$cId]['cash_collected'] += (float) $del->cash_collected;
        }

        foreach ($customersData as &$cd) {
            $statuses = array_unique(array_column($cd['items'], 'status'));
            if ($cd['is_on_vacation']) $cd['status'] = 'on_leave';
            elseif (count($statuses) === 1 && $statuses[0] === 'delivered') $cd['status'] = 'delivered';
            elseif (in_array('skipped', $statuses)) $cd['status'] = 'skipped';
        }
        unset($cd);

        $list = array_values($customersData);
        return response()->json([
            'success' => true,
            'data' => [
                'date' => $date,
                'shift' => $shift,
                'customers' => $list,
                'stats' => [
                    'total' => count($list),
                    'delivered' => count(array_filter($list, fn($x) => $x['status'] === 'delivered')),
                    'pending' => count(array_filter($list, fn($x) => $x['status'] === 'pending')),
                    'on_leave' => count(array_filter($list, fn($x) => in_array($x['status'], ['on_leave', 'skipped']))),
                    'cash_collected' => round((float) $deliveries->sum('cash_collected'), 2),
                    'total_quantity' => round((float) $deliveries->sum('quantity'), 2),
                ],
                'routes' => DeliveryRoute::where('status', 'active')->orderBy('name')->get(['id', 'name', 'code']),
                'groups' => CustomerGroup::orderBy('name')->get(['id', 'name']),
                'delivery_boys' => User::where('role', User::ROLE_DELIVERY_BOY)->orderBy('name')->get(['id', 'name', 'phone']),
                'products' => Product::where('status', 'active')->select('id', 'name', 'unit', 'price', 'subscription_price')->get(),
            ],
        ]);
    }

    public function deliveryGenerateSchedule(Request $request)
    {
        $date = Carbon::parse($request->get('date', Carbon::today()));
        $shift = $request->get('shift', 'morning');
        $subscriptions = Subscription::where('status', 'active')->with(['customer.vacations', 'route'])->get();
        $count = 0;

        foreach ($subscriptions as $sub) {
            $customer = $sub->customer;
            if (!$customer) continue;
            $isVac = method_exists($customer, 'isOnVacation') ? $customer->isOnVacation($date, $shift) : false;
            if (method_exists($sub, 'shouldDeliverOn') && !$sub->shouldDeliverOn($date, $shift) && !$isVac) continue;

            $exists = DailyDelivery::where('subscription_id', $sub->id)->whereDate('delivery_date', $date)->where('shift', $shift)->exists();
            if (!$exists) {
                DailyDelivery::create([
                    'delivery_date' => $date->format('Y-m-d'),
                    'shift' => $shift,
                    'route_id' => $sub->route_id ?: $customer->route_id,
                    'delivery_boy_id' => $sub->route?->delivery_boy_id ?? $customer->route?->delivery_boy_id,
                    'customer_id' => $sub->customer_id,
                    'subscription_id' => $sub->id,
                    'product_id' => $sub->product_id,
                    'quantity' => $sub->quantity,
                    'unit_price' => $sub->unit_price,
                    'total_amount' => round($sub->quantity * $sub->unit_price, 2),
                    'status' => $isVac ? 'skipped' : 'pending',
                ]);
                $count++;
            }
        }

        return response()->json(['success' => true, 'message' => "Generated {$count} delivery stops.", 'data' => ['generated' => $count]]);
    }

    public function deliveryDeliverCustomer(Request $request, $customerId)
    {
        $customer = Customer::findOrFail($customerId);
        $date = $request->input('date', Carbon::today()->format('Y-m-d'));
        $shift = $request->input('shift', 'morning');
        $cash = (float) $request->input('cash_collected', 0);

        $deliveries = DailyDelivery::where('customer_id', $customer->id)->whereDate('delivery_date', $date)->where('shift', $shift)->get();
        foreach ($deliveries as $del) {
            $del->update(['status' => 'delivered', 'delivered_quantity' => $del->quantity, 'delivered_at' => Carbon::now()]);
        }

        if ($cash > 0) {
            $newBal = (float) $customer->current_balance - $cash;
            $customer->update(['current_balance' => $newBal]);
            CustomerLedger::create([
                'customer_id' => $customer->id,
                'transaction_date' => $date,
                'type' => 'credit',
                'amount' => $cash,
                'balance' => $newBal,
                'reference_type' => 'delivery_cash',
                'reference_id' => $deliveries->first()?->id,
                'description' => 'Cash collected upon doorstep delivery (API)',
            ]);
            if ($deliveries->isNotEmpty()) $deliveries->first()->update(['cash_collected' => $cash]);
        }

        return response()->json(['success' => true, 'message' => 'Marked as delivered.', 'data' => ['new_balance' => (float) $customer->fresh()->current_balance]]);
    }

    public function deliveryUndoCustomer(Request $request, $customerId)
    {
        $date = $request->input('date', Carbon::today()->format('Y-m-d'));
        $shift = $request->input('shift', 'morning');
        DailyDelivery::where('customer_id', $customerId)->whereDate('delivery_date', $date)->where('shift', $shift)->where('status', 'delivered')
            ->update(['status' => 'pending', 'delivered_quantity' => 0, 'delivered_at' => null]);
        return response()->json(['success' => true, 'message' => 'Delivery reset to pending.']);
    }

    public function deliverySkipCustomer(Request $request, $customerId)
    {
        $date = $request->input('date', Carbon::today()->format('Y-m-d'));
        $shift = $request->input('shift', 'morning');
        DailyDelivery::where('customer_id', $customerId)->whereDate('delivery_date', $date)->where('shift', $shift)
            ->update(['status' => 'skipped', 'failure_reason' => $request->input('reason', 'Skipped by staff')]);
        return response()->json(['success' => true, 'message' => 'Customer delivery skipped.']);
    }

    public function deliveryBulkDeliver(Request $request)
    {
        $customerIds = $request->input('customer_ids', []);
        if (empty($customerIds)) return response()->json(['success' => false, 'message' => 'No customers selected.'], 422);
        $date = $request->input('date', Carbon::today()->format('Y-m-d'));
        $shift = $request->input('shift', 'morning');

        $count = DailyDelivery::whereIn('customer_id', $customerIds)->whereDate('delivery_date', $date)->where('shift', $shift)->where('status', 'pending')
            ->update(['status' => 'delivered', 'delivered_quantity' => DB::raw('quantity'), 'delivered_at' => Carbon::now()]);

        return response()->json(['success' => true, 'message' => "{$count} items delivered.", 'data' => ['count' => $count]]);
    }

    public function deliveryRoutesIndex()
    {
        $routes = DeliveryRoute::with(['deliveryBoy', 'branch'])
            ->withCount('customers')
            ->orderBy('code')
            ->orderBy('name')
            ->get();

        $nextCode = 'RT-' . str_pad((string) ($routes->count() + 1), 3, '0', STR_PAD_LEFT);

        return response()->json([
            'success' => true,
            'data' => $routes,
            'meta' => [
                'delivery_boys' => User::where('role', User::ROLE_DELIVERY_BOY)
                    ->orderBy('name')
                    ->get(['id', 'name', 'phone', 'email', 'role']),
                'branches' => Branch::where('status', 'active')
                    ->orderBy('name')
                    ->get(['id', 'name', 'code']),
                'next_code' => $nextCode,
            ],
        ]);
    }

    public function deliveryRoutesStore(Request $request)
    {
        // Support both web field names (code, area_name) and legacy API keys (route_code, area)
        $codeInput = trim((string) ($request->input('code') ?? $request->input('route_code') ?? ''));
        $areaInput = trim((string) ($request->input('area_name') ?? $request->input('area') ?? ''));

        $request->merge([
            'code' => $codeInput !== '' ? $codeInput : null,
            'area_name' => $areaInput !== '' ? $areaInput : null,
        ]);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50|unique:delivery_routes,code',
            'area_name' => 'nullable|string|max:255',
            'delivery_boy_id' => 'nullable|exists:users,id',
            'branch_id' => 'nullable|exists:branches,id',
            'description' => 'nullable|string',
        ]);

        if (empty($validated['code'])) {
            $seq = DeliveryRoute::count() + 1;
            do {
                $candidate = 'RT-' . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
                $seq++;
            } while (DeliveryRoute::where('code', $candidate)->exists());
            $validated['code'] = $candidate;
        }

        $route = DeliveryRoute::create([
            'name' => $validated['name'],
            'code' => $validated['code'],
            'area_name' => $validated['area_name'] ?? '',
            'delivery_boy_id' => $validated['delivery_boy_id'] ?? null,
            'branch_id' => $validated['branch_id'] ?? null,
            'description' => $validated['description'] ?? null,
            'status' => 'active',
        ]);

        AuditLog::log('Created Delivery Route', 'DeliveryRoute', $route->id);

        return response()->json([
            'success' => true,
            'message' => "Delivery route {$route->name} created!",
            'data' => $route->load(['deliveryBoy', 'branch'])->loadCount('customers'),
        ], 201);
    }

    public function deliveryBoysStore(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|unique:users,phone',
            'email' => 'nullable|email|unique:users,email',
            'password' => 'nullable|string|min:6',
            'branch_id' => 'nullable|exists:branches,id',
        ]);

        $email = !empty($validated['email'])
            ? $validated['email']
            : 'delivery.' . preg_replace('/[^0-9]/', '', $validated['phone']) . '@smartdairywala.com';

        $user = User::create([
            'name' => $validated['name'],
            'phone' => $validated['phone'],
            'email' => $email,
            'role' => User::ROLE_DELIVERY_BOY,
            'status' => 'active',
            'branch_id' => $validated['branch_id'] ?? null,
            'password' => Hash::make(!empty($validated['password']) ? $validated['password'] : '123456'),
        ]);

        AuditLog::log('Created Delivery Boy via API', 'User', $user->id);

        return response()->json([
            'success' => true,
            'message' => "Delivery Boy {$user->name} created successfully!",
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'phone' => $user->phone,
                'email' => $user->email,
                'role' => $user->role,
            ],
            'delivery_boy' => [
                'id' => $user->id,
                'name' => $user->name,
                'phone' => $user->phone,
            ],
        ], 201);
    }

    public function subscriptionsIndex(Request $request)
    {
        $query = Subscription::with(['customer', 'product', 'route']);
        if ($request->filled('status') && $request->status !== 'all') $query->where('status', $request->status);
        $subs = $query->latest()->paginate((int) $request->get('per_page', 30));

        return response()->json([
            'success' => true,
            'data' => $subs,
            'summary' => [
                'active' => Subscription::where('status', 'active')->count(),
                'paused' => Subscription::where('status', 'paused')->count(),
            ],
            'meta' => [
                'customers' => Customer::where('status', 'active')->orderBy('name')->get(),
                'products' => Product::where('status', 'active')->orderBy('name')->get(),
                'routes' => DeliveryRoute::where('status', 'active')->orderBy('name')->get(),
            ],
        ]);
    }

    public function subscriptionsStore(Request $request)
    {
        $validated = $request->validate([
            'subscription_code' => 'nullable|string|unique:subscriptions,subscription_code',
            'customer_id' => 'required|exists:customers,id',
            'product_id' => 'required|exists:products,id',
            'route_id' => 'nullable|exists:delivery_routes,id',
            'quantity' => 'required|numeric|min:0.25',
            'frequency' => 'required|in:daily,alternate_day,every_3rd_day,weekdays,custom_days',
            'shift' => 'required|in:morning,evening,both',
            'unit_price' => 'required|numeric|min:1',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);
        $customer = Customer::findOrFail($validated['customer_id']);
        $validated['subscription_code'] = $validated['subscription_code'] ?? ('SUB-' . ((Subscription::max('id') ?? 0) + 101));
        $validated['route_id'] = $validated['route_id'] ?? $customer->route_id;
        $validated['status'] = 'active';
        $sub = Subscription::create($validated);

        return response()->json(['success' => true, 'message' => "Subscription {$sub->subscription_code} created.", 'data' => $sub->load(['customer', 'product'])], 201);
    }

    public function subscriptionsTogglePause(Request $request, $id)
    {
        $sub = Subscription::findOrFail($id);
        if ($sub->status === 'active') {
            $sub->update(['status' => 'paused', 'pause_from' => $request->input('pause_from', Carbon::today()), 'pause_until' => $request->input('pause_until', Carbon::today()->addDays(7))]);
        } else {
            $sub->update(['status' => 'active', 'pause_from' => null, 'pause_until' => null]);
        }
        return response()->json(['success' => true, 'message' => "Subscription {$sub->status}.", 'data' => $sub->fresh()]);
    }

    public function subscriptionsDestroy($id)
    {
        Subscription::findOrFail($id)->delete();
        return response()->json(['success' => true, 'message' => 'Subscription deleted.']);
    }

    public function vacationsIndex(Request $request)
    {
        $today = Carbon::today();
        $quickRange = $request->get('quick_range', 'today');

        if ($request->filled('from_date') && $request->filled('to_date')) {
            $fromDate = Carbon::parse($request->from_date);
            $toDate = Carbon::parse($request->to_date);
        } else {
            switch ($quickRange) {
                case 'tomorrow':
                    $fromDate = $today->copy()->addDay();
                    $toDate = $today->copy()->addDay();
                    break;
                case 'this_week':
                    $fromDate = $today->copy()->startOfWeek();
                    $toDate = $today->copy()->endOfWeek();
                    break;
                case 'this_month':
                    $fromDate = $today->copy()->startOfMonth();
                    $toDate = $today->copy()->endOfMonth();
                    break;
                case 'next_30_days':
                    $fromDate = $today->copy();
                    $toDate = $today->copy()->addDays(30);
                    break;
                case 'today':
                default:
                    $fromDate = $today->copy();
                    $toDate = $today->copy();
                    break;
            }
        }

        $query = CustomerVacation::with('customer')->where('status', 'active');
        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }
        $f = $fromDate->toDateString();
        $t = $toDate->toDateString();
        $query->where(function ($q) use ($f, $t) {
            $q->whereBetween('from_date', [$f, $t])
                ->orWhereBetween('to_date', [$f, $t])
                ->orWhere(fn ($sub) => $sub->where('from_date', '<=', $f)->where('to_date', '>=', $t));
        });

        $activeRange = (clone $query)->get();
        $totalDays = 0;
        $uniqueCustomerIds = [];
        foreach ($activeRange as $v) {
            $totalDays += (int) ($v->days_count ?? (Carbon::parse($v->from_date)->diffInDays(Carbon::parse($v->to_date)) + 1));
            $uniqueCustomerIds[$v->customer_id] = true;
        }

        $onVacationToday = CustomerVacation::where('status', 'active')
            ->whereDate('from_date', '<=', $today->toDateString())
            ->whereDate('to_date', '>=', $today->toDateString())
            ->distinct('customer_id')
            ->count('customer_id');

        $upcomingCount = CustomerVacation::where('status', 'active')
            ->whereDate('from_date', '>', $today->toDateString())
            ->count();

        $calMonth = $request->filled('cal_month') ? Carbon::parse($request->cal_month . '-01') : $today->copy();
        $mStart = $calMonth->copy()->startOfMonth()->toDateString();
        $mEnd = $calMonth->copy()->endOfMonth()->toDateString();
        $monthVacations = CustomerVacation::where('status', 'active')
            ->where(fn ($q) => $q->whereBetween('from_date', [$mStart, $mEnd])
                ->orWhereBetween('to_date', [$mStart, $mEnd])
                ->orWhere(fn ($sub) => $sub->where('from_date', '<=', $mStart)->where('to_date', '>=', $mEnd)))
            ->get();

        $calendarDates = [];
        foreach ($monthVacations as $mv) {
            $curr = Carbon::parse($mv->from_date);
            $end = Carbon::parse($mv->to_date);
            while ($curr->lte($end)) {
                $calendarDates[$curr->toDateString()] = true;
                $curr->addDay();
            }
        }

        $vacations = $query->orderBy('from_date', 'desc')->paginate((int) $request->get('per_page', 30));
        return response()->json([
            'success' => true,
            'data' => $vacations,
            'summary' => [
                'total_days' => $totalDays,
                'unique_customers' => count($uniqueCustomerIds),
                'on_vacation_today' => $onVacationToday,
                'upcoming' => $upcomingCount,
                'from_date' => $f,
                'to_date' => $t,
                'calendar_dates' => array_keys($calendarDates),
            ],
            'meta' => ['customers' => Customer::where('status', 'active')->orderBy('name')->get()],
        ]);
    }

    public function vacationsStore(Request $request)
    {
        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'from_date' => 'required|date',
            'to_date' => 'required|date|after_or_equal:from_date',
            'shift' => 'required|in:morning,evening,full_day',
            'reason' => 'nullable|string|max:255',
        ]);
        $vacation = CustomerVacation::create(array_merge($validated, [
            'reason' => $validated['reason'] ?: 'Not available / Leave',
            'added_by' => Auth::user()?->role === 'customer' ? 'Customer' : 'Admin',
            'status' => 'active',
        ]));

        $deliveriesQuery = DailyDelivery::where('customer_id', $validated['customer_id'])
            ->whereBetween('delivery_date', [$validated['from_date'], $validated['to_date']])
            ->where('status', 'pending');
        if ($validated['shift'] !== 'full_day') {
            $deliveriesQuery->where('shift', $validated['shift']);
        }
        $deliveriesQuery->update([
            'status' => 'skipped',
            'failure_reason' => 'On Vacation: ' . ($validated['reason'] ?: 'Customer on leave'),
        ]);

        return response()->json(['success' => true, 'message' => 'Vacation scheduled.', 'data' => $vacation->load('customer')], 201);
    }

    public function vacationsDestroy($id)
    {
        $vacation = CustomerVacation::findOrFail($id);
        DailyDelivery::where('customer_id', $vacation->customer_id)
            ->whereBetween('delivery_date', [Carbon::parse($vacation->from_date)->toDateString(), Carbon::parse($vacation->to_date)->toDateString()])
            ->where('status', 'skipped')
            ->where('delivery_date', '>=', now()->toDateString())
            ->where('failure_reason', 'like', '%On Vacation%')
            ->update(['status' => 'pending', 'failure_reason' => null]);
        $vacation->delete();
        return response()->json(['success' => true, 'message' => 'Vacation cancelled.']);
    }

    public function vacationsCancelRange(Request $request)
    {
        $validated = $request->validate([
            'from_date' => 'required|date',
            'to_date' => 'required|date|after_or_equal:from_date',
            'customer_id' => 'nullable|exists:customers,id',
        ]);
        $query = CustomerVacation::where('status', 'active')
            ->whereBetween('from_date', [$validated['from_date'], $validated['to_date']]);
        if (!empty($validated['customer_id'])) {
            $query->where('customer_id', $validated['customer_id']);
        }
        $vacations = $query->get();
        foreach ($vacations as $v) {
            DailyDelivery::where('customer_id', $v->customer_id)
                ->whereBetween('delivery_date', [Carbon::parse($v->from_date)->toDateString(), Carbon::parse($v->to_date)->toDateString()])
                ->where('status', 'skipped')
                ->where('delivery_date', '>=', now()->toDateString())
                ->where('failure_reason', 'like', '%On Vacation%')
                ->update(['status' => 'pending', 'failure_reason' => null]);
            $v->delete();
        }
        return response()->json(['success' => true, 'message' => "Cancelled {$vacations->count()} vacation records."]);
    }

    public function bookingsIndex()
    {
        $bookings = ProductBooking::with(['product', 'customer'])->latest()->paginate(30);
        return response()->json([
            'success' => true,
            'data' => $bookings,
            'summary' => [
                'total_bookings' => ProductBooking::count(),
                'confirmed_count' => ProductBooking::where('status', 'confirmed')->count(),
            ],
            'meta' => [
                'products' => Product::where('status', 'active')->get(),
                'customers' => Customer::where('status', 'active')->get(),
            ],
        ]);
    }

    public function bookingsStore(Request $request)
    {
        $validated = $request->validate([
            'customer_name' => 'required|string|max:255',
            'customer_phone' => 'required|string|max:20',
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|numeric|min:0.5',
            'unit_price' => 'required|numeric|min:0',
            'advance_paid' => 'nullable|numeric|min:0',
            'delivery_date' => 'required|date',
            'shift' => 'required|in:morning,evening,any',
            'delivery_address' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);
        $bookingNumber = 'BKG-' . date('Ymd') . '-' . sprintf('%03d', ProductBooking::whereDate('created_at', Carbon::today())->count() + 1);
        $booking = ProductBooking::create(array_merge($validated, [
            'booking_number' => $bookingNumber,
            'booking_date' => Carbon::today(),
            'total_amount' => $validated['quantity'] * $validated['unit_price'],
            'status' => 'confirmed',
        ]));

        return response()->json(['success' => true, 'message' => "Booking {$bookingNumber} created.", 'data' => $booking], 201);
    }

    public function loadUnloadIndex(Request $request)
    {
        $query = ProductLoad::with('items');
        if ($request->filled('load_type')) {
            $query->where('load_type', $request->load_type);
        }
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('delivery_person_name', 'like', "%{$search}%")
                  ->orWhere('delivery_person_phone', 'like', "%{$search}%")
                  ->orWhereHas('items', function ($iq) use ($search) {
                      $iq->where('product_name', 'like', "%{$search}%");
                  });
            });
        }
        if ($request->filled('from_date')) {
            $query->whereDate('date', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $query->whereDate('date', '<=', $request->to_date);
        }
        if ($request->filled('shift') && strtolower($request->shift) !== 'all') {
            $query->where('shift', $request->shift);
        }
        $loads = $query->latest('id')->paginate(30);
        $staff = User::whereIn('role', ['delivery_boy', 'staff', 'sales_operator', 'admin', 'dairy_admin', 'super_admin'])
            ->orderBy('name')
            ->get(['id', 'name', 'phone']);
        if ($staff->isEmpty()) {
            $staff = User::orderBy('name')->take(20)->get(['id', 'name', 'phone']);
        }
        return response()->json([
            'success' => true,
            'data' => $loads,
            'meta' => [
                'products' => Product::where('status', 'active')->orWhereNull('status')->orderBy('name')->get(['id', 'name', 'unit']),
                'staff' => $staff,
            ],
        ]);
    }

    public function loadUnloadStore(Request $request)
    {
        $validated = $request->validate([
            'load_type' => 'required|in:counter_sale,delivery_sale',
            'date' => 'required|date',
            'delivery_person' => 'required',
            'shift' => 'required|string',
            'products' => 'required|array|min:1',
            'products.*.name' => 'required|string',
            'products.*.quantity' => 'required|numeric|min:0.01',
            'remark' => 'nullable|string|max:500',
        ]);

        $personId = is_numeric($request->delivery_person) ? $request->delivery_person : null;
        $user = $personId ? User::find($personId) : null;

        $load = ProductLoad::create([
            'load_type' => $validated['load_type'],
            'date' => $validated['date'],
            'delivery_person_id' => $user?->id,
            'delivery_person_name' => $user ? $user->name : (string) $request->delivery_person,
            'delivery_person_phone' => $user?->phone ?? '',
            'shift' => $validated['shift'],
            'remark' => $validated['remark'] ?? null,
            'created_by' => Auth::id(),
        ]);

        foreach ($validated['products'] as $item) {
            ProductLoadItem::create([
                'product_load_id' => $load->id,
                'product_id' => $item['product_id'] ?? null,
                'product_name' => $item['name'],
                'quantity' => $item['quantity'],
            ]);
        }

        return response()->json(['success' => true, 'message' => 'Load record saved.', 'data' => $load->load('items')], 201);
    }

    public function loadUnloadDestroy($id)
    {
        ProductLoad::findOrFail($id)->delete();
        return response()->json(['success' => true, 'message' => 'Load record deleted.']);
    }

    public function dispatchIndex(Request $request)
    {
        $query = MilkDispatch::query();

        if ($request->filled('from_date') && $request->filled('to_date')) {
            $from = $request->from_date;
            $to = $request->to_date;
            $query->where(function ($q) use ($from, $to) {
                $q->whereBetween('challan_date', [$from, $to])
                  ->orWhereBetween('from_date', [$from, $to])
                  ->orWhereBetween('to_date', [$from, $to])
                  ->orWhereBetween('dispatch_date', [$from, $to]);
            });
        } elseif ($request->filled('from_date')) {
            $from = $request->from_date;
            $query->where(function ($q) use ($from) {
                $q->whereDate('challan_date', '>=', $from)
                  ->orWhereDate('from_date', '>=', $from)
                  ->orWhereDate('dispatch_date', '>=', $from);
            });
        } elseif ($request->filled('to_date')) {
            $to = $request->to_date;
            $query->where(function ($q) use ($to) {
                $q->whereDate('challan_date', '<=', $to)
                  ->orWhereDate('to_date', '<=', $to)
                  ->orWhereDate('dispatch_date', '<=', $to);
            });
        }

        if ($request->filled('shift') && strtolower($request->shift) !== 'all') {
            $shift = strtolower(trim($request->shift));
            $query->where(function ($q) use ($shift) {
                $q->whereRaw('LOWER(from_shift) = ?', [$shift])
                  ->orWhereRaw('LOWER(to_shift) = ?', [$shift])
                  ->orWhereRaw('LOWER(shift) = ?', [$shift]);
            });
        }

        if ($request->filled('drop_location')) {
            $search = trim($request->drop_location);
            $query->where(function ($q) use ($search) {
                $q->where('drop_location', 'like', "%{$search}%")
                  ->orWhere('route_name', 'like', "%{$search}%")
                  ->orWhere('challan_number', 'like', "%{$search}%")
                  ->orWhere('dispatch_number', 'like', "%{$search}%")
                  ->orWhere('vehicle_number', 'like', "%{$search}%")
                  ->orWhere('milk_type', 'like', "%{$search}%");
            });
        }

        $totalDispatch = (clone $query)->count();
        $totalQty = (clone $query)->sum('quantity_ltr');
        if ($totalQty == 0) {
            $totalQty = (clone $query)->sum('total_milk_quantity');
        }
        $totalAmount = (clone $query)->sum('amount');
        $totalVehicles = (clone $query)
            ->whereNotNull('vehicle_number')
            ->where('vehicle_number', '!=', '')
            ->distinct('vehicle_number')
            ->count('vehicle_number');
        if ($totalVehicles == 0 && $totalDispatch > 0) {
            $totalVehicles = 1;
        }

        $routes = \App\Models\DeliveryRoute::where('status', 'active')->orderBy('name')->get(['id', 'name', 'code']);
        if ($routes->isEmpty()) {
            $routes = \App\Models\DeliveryRoute::orderBy('name')->get(['id', 'name', 'code']);
        }
        $vehicles = \App\Models\Vehicle::orderBy('vehicle_number')->get(['id', 'vehicle_number', 'driver_name']);

        return response()->json([
            'success' => true,
            'data' => $query->latest('id')->paginate(30),
            'summary' => [
                'total_dispatch' => $totalDispatch,
                'total_quantity' => (float) $totalQty,
                'total_amount' => (float) $totalAmount,
                'total_vehicles' => $totalVehicles,
            ],
            'meta' => [
                'routes' => $routes,
                'vehicles' => $vehicles,
                'next_challan_no' => 'CH' . (MilkDispatch::count() + 101),
            ],
        ]);
    }

    public function dispatchStore(Request $request)
    {
        $validated = $request->validate([
            'from_date' => 'required|date',
            'from_shift' => 'required|string',
            'to_date' => 'required|date',
            'to_shift' => 'required|string',
            'challan_date' => 'required|date',
            'challan_number' => 'nullable|string|max:50',
            'dispatch_type' => 'required|string|max:30',
            'drop_location' => 'nullable|string|max:191',
            'milk_type' => 'required|string|max:30',
            'purchase_qty' => 'nullable|numeric|min:0',
            'milk_quality' => 'nullable|string|max:30',
            'quantity_ltr' => 'required|numeric|min:0',
            'prev_balance' => 'nullable|numeric',
            'balance' => 'nullable|numeric',
            'loss' => 'nullable|numeric',
            'fat' => 'nullable|numeric',
            'snf' => 'nullable|numeric',
            'clr' => 'nullable|numeric',
            'can_number' => 'nullable|string|max:50',
            'temperature' => 'nullable|numeric',
            'acidity' => 'nullable|numeric',
            'amount' => 'nullable|numeric',
            'route_name' => 'nullable|string|max:191',
            'vehicle_number' => 'nullable|string|max:50',
            'vehicle_in_time' => 'nullable|string|max:20',
            'vehicle_out_time' => 'nullable|string|max:20',
            'seal_number' => 'nullable|string|max:50',
            'chamber_number' => 'nullable|string|max:50',
            'headload_kms' => 'nullable|numeric',
            'difference' => 'nullable|numeric',
        ]);

        $dispatchNumber = 'DSP-' . date('Ymd') . '-' . sprintf('%03d', MilkDispatch::whereDate('created_at', Carbon::today())->count() + 1);
        $base = array_merge($validated, [
            'dispatch_number' => $dispatchNumber,
            'dispatch_date' => $request->from_date,
            'shift' => strtolower($request->from_shift) === 'evening' ? 'evening' : 'morning',
            'total_milk_quantity' => $request->quantity_ltr,
            'created_by' => Auth::id(),
        ]);

        try {
            $dispatch = MilkDispatch::create(array_merge($base, ['status' => 'completed']));
        } catch (\Throwable $e) {
            $dispatch = MilkDispatch::create(array_merge($base, ['status' => 'delivered']));
        }

        return response()->json(['success' => true, 'message' => "Milk Dispatch #{$dispatchNumber} created.", 'data' => $dispatch], 201);
    }

    public function dispatchUpdate(Request $request, $id)
    {
        $dispatch = MilkDispatch::findOrFail($id);
        $validated = $request->validate([
            'from_date' => 'required|date',
            'from_shift' => 'required|string',
            'to_date' => 'required|date',
            'to_shift' => 'required|string',
            'challan_date' => 'required|date',
            'challan_number' => 'nullable|string|max:50',
            'dispatch_type' => 'required|string|max:30',
            'drop_location' => 'nullable|string|max:191',
            'milk_type' => 'required|string|max:30',
            'purchase_qty' => 'nullable|numeric|min:0',
            'milk_quality' => 'nullable|string|max:30',
            'quantity_ltr' => 'required|numeric|min:0',
            'prev_balance' => 'nullable|numeric',
            'balance' => 'nullable|numeric',
            'loss' => 'nullable|numeric',
            'fat' => 'nullable|numeric',
            'snf' => 'nullable|numeric',
            'clr' => 'nullable|numeric',
            'can_number' => 'nullable|string|max:50',
            'temperature' => 'nullable|numeric',
            'acidity' => 'nullable|numeric',
            'amount' => 'nullable|numeric',
            'route_name' => 'nullable|string|max:191',
            'vehicle_number' => 'nullable|string|max:50',
            'vehicle_in_time' => 'nullable|string|max:20',
            'vehicle_out_time' => 'nullable|string|max:20',
            'seal_number' => 'nullable|string|max:50',
            'chamber_number' => 'nullable|string|max:50',
            'headload_kms' => 'nullable|numeric',
            'difference' => 'nullable|numeric',
        ]);

        $dispatch->update(array_merge($validated, [
            'dispatch_date' => $request->from_date,
            'shift' => strtolower($request->from_shift) === 'evening' ? 'evening' : 'morning',
            'total_milk_quantity' => $request->quantity_ltr,
        ]));

        return response()->json(['success' => true, 'message' => 'Dispatch updated.', 'data' => $dispatch]);
    }

    public function dispatchDestroy($id)
    {
        MilkDispatch::findOrFail($id)->delete();
        return response()->json(['success' => true, 'message' => 'Dispatch record deleted.']);
    }
}
