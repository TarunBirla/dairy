<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use App\Models\Product;
use App\Models\Category;
use App\Models\ProductPurchase;
use App\Models\ProductSale;
use App\Models\InventoryTransaction;
use App\Models\BottleTracking;
use App\Models\Dealer;
use App\Models\DealerPayment;
use App\Models\Farmer;
use App\Models\Customer;
use App\Models\AuditLog;

class InventoryApiController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | PRODUCTS & CATEGORIES
    |--------------------------------------------------------------------------
    */

    public function productsIndex(Request $request)
    {
        $query = Product::with('category');
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }
        if ($request->filled('product_for') && $request->product_for !== 'all') {
            $query->where('product_for', $request->product_for);
        }
        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(fn($q) => $q->where('name', 'like', "%{$s}%")->orWhere('code', 'like', "%{$s}%"));
        }

        $products = $query->orderBy('name')->paginate((int) $request->get('per_page', 30));
        return response()->json([
            'success' => true,
            'data' => $products,
            'meta' => ['categories' => Category::orderBy('name')->get()],
        ]);
    }

    public function productsStore(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|unique:products,code',
            'product_for' => 'nullable|in:farmer,customer,both',
            'category_id' => 'nullable|exists:categories,id',
            'product_type' => 'nullable|string|max:50',
            'unit' => 'required|string|max:50',
            'pack_size' => 'nullable|string|max:100',
            'price' => 'required|numeric|min:0',
            'subscription_price' => 'nullable|numeric|min:0',
            'cost_price' => 'nullable|numeric|min:0',
            'current_stock' => 'nullable|numeric|min:0',
            'min_stock_alert' => 'nullable|numeric|min:0',
            'description' => 'nullable|string',
        ]);

        $validated['product_for'] = $validated['product_for'] ?? 'customer';
        $validated['product_type'] = $validated['product_type'] ?? 'milk';
        $validated['manage_stock'] = $request->boolean('manage_stock', true);
        $validated['allow_counter_sales'] = $request->boolean('allow_counter_sales', true);
        $validated['show_on_customer_app'] = $request->boolean('show_on_customer_app', true);
        $validated['in_stock'] = $request->has('in_stock') ? $request->boolean('in_stock') : (($validated['current_stock'] ?? 0) > 0);
        $validated['allow_onetime_orders'] = $request->boolean('allow_onetime_orders', true);
        $validated['allow_subscription'] = $request->boolean('allow_subscription', true);

        $product = Product::create($validated);

        if (($validated['current_stock'] ?? 0) > 0) {
            InventoryTransaction::create([
                'product_id' => $product->id,
                'transaction_type' => 'purchase_inward',
                'quantity' => $validated['current_stock'],
                'unit_cost' => $validated['cost_price'] ?? 0,
                'balance_after' => $validated['current_stock'],
                'recorded_by' => Auth::id(),
                'notes' => 'Opening Stock entry (API)',
            ]);
        }

        AuditLog::log('Created Product (API)', 'Product', $product->id);
        return response()->json(['success' => true, 'message' => "Product {$product->name} created.", 'data' => $product->load('category')], 201);
    }

    public function productsUpdate(Request $request, $id)
    {
        $product = Product::findOrFail($id);
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => "required|string|unique:products,code,{$product->id}",
            'product_for' => 'nullable|in:farmer,customer,both',
            'category_id' => 'nullable|exists:categories,id',
            'product_type' => 'nullable|string|max:50',
            'unit' => 'required|string|max:50',
            'pack_size' => 'nullable|string|max:100',
            'price' => 'required|numeric|min:0',
            'subscription_price' => 'nullable|numeric|min:0',
            'cost_price' => 'nullable|numeric|min:0',
            'current_stock' => 'nullable|numeric|min:0',
            'min_stock_alert' => 'nullable|numeric|min:0',
            'description' => 'nullable|string',
            'in_stock' => 'nullable|boolean',
            'allow_counter_sales' => 'nullable|boolean',
            'allow_subscription' => 'nullable|boolean',
        ]);

        $product->update($validated);
        AuditLog::log('Updated Product (API)', 'Product', $product->id);
        return response()->json(['success' => true, 'message' => "Product {$product->name} updated.", 'data' => $product->fresh('category')]);
    }

    public function productsDestroy($id)
    {
        $product = Product::findOrFail($id);
        $name = $product->name;
        $product->delete();
        return response()->json(['success' => true, 'message' => "Product {$name} deleted."]);
    }

    public function productsToggleStock($id)
    {
        $product = Product::findOrFail($id);
        $product->update(['in_stock' => !$product->in_stock]);
        return response()->json(['success' => true, 'message' => 'Stock status updated.', 'data' => $product]);
    }

    public function categoriesIndex()
    {
        return response()->json(['success' => true, 'data' => Category::withCount('products')->orderBy('name')->get()]);
    }

    public function categoriesStore(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:categories,name',
            'description' => 'nullable|string|max:500',
        ]);
        $category = Category::create([
            'name' => trim($validated['name']),
            'slug' => Str::slug($validated['name']),
            'description' => $validated['description'] ?? null,
        ]);
        return response()->json(['success' => true, 'message' => "Category '{$category->name}' created.", 'data' => $category], 201);
    }

    public function categoriesUpdate(Request $request, $id)
    {
        $category = Category::findOrFail($id);
        $validated = $request->validate([
            'name' => "required|string|max:255|unique:categories,name,{$category->id}",
            'description' => 'nullable|string|max:500',
        ]);
        $category->update([
            'name' => trim($validated['name']),
            'slug' => Str::slug($validated['name']),
            'description' => $validated['description'] ?? null,
        ]);
        return response()->json(['success' => true, 'message' => "Category updated.", 'data' => $category->fresh()]);
    }

    public function categoriesDestroy($id)
    {
        $category = Category::findOrFail($id);
        $category->delete();
        return response()->json(['success' => true, 'message' => 'Category deleted.']);
    }

    /*
    |--------------------------------------------------------------------------
    | PURCHASES (BUY PRODUCTS)
    |--------------------------------------------------------------------------
    */

    public function purchasesIndex(Request $request)
    {
        $query = ProductPurchase::with(['dealer', 'product']);
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('purchase_date', [$request->start_date, $request->end_date]);
        }
        if ($request->filled('dealer_id')) {
            $query->where('dealer_id', $request->dealer_id);
        }
        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(fn($q) => $q->where('purchase_number', 'like', "%{$s}%")->orWhere('product_name', 'like', "%{$s}%")->orWhere('dealer_name', 'like', "%{$s}%"));
        }

        $totalAmount = (clone $query)->sum('total_amount');
        $totalPaid = (clone $query)->sum('paid_amount');
        $totalRemaining = (clone $query)->sum('remaining_amount');
        $purchases = $query->latest('purchase_date')->latest('id')->paginate((int) $request->get('per_page', 30));

        return response()->json([
            'success' => true,
            'data' => $purchases,
            'summary' => [
                'total_amount' => round((float) $totalAmount, 2),
                'total_paid' => round((float) $totalPaid, 2),
                'total_remaining' => round((float) $totalRemaining, 2),
            ],
            'meta' => [
                'dealers' => Dealer::where('status', 'active')->orderBy('name')->get(),
                'products' => Product::orderBy('name')->get(),
            ],
        ]);
    }

    public function purchasesStore(Request $request)
    {
        $validated = $request->validate([
            'purchase_date' => 'required|date',
            'shift' => 'required|in:morning,evening',
            'dealer_id' => 'nullable|exists:dealers,id',
            'dealer_name' => 'nullable|string|max:255',
            'product_id' => 'required|exists:products,id',
            'unit' => 'required|string|max:50',
            'quantity' => 'required|numeric|min:0.01',
            'rate' => 'required|numeric|min:0',
            'sale_rate' => 'nullable|numeric|min:0',
            'paid_amount' => 'nullable|numeric|min:0',
            'advance_amount' => 'nullable|numeric|min:0',
            'note' => 'nullable|string|max:1000',
        ]);

        $dealer = !empty($validated['dealer_id']) ? Dealer::find($validated['dealer_id']) : null;
        $product = Product::findOrFail($validated['product_id']);
        $quantity = (float) $validated['quantity'];
        $rate = (float) $validated['rate'];
        $totalAmount = round($quantity * $rate, 2);
        $paidAmount = (float) ($validated['paid_amount'] ?? 0);
        $remainingAmount = max(0.00, round($totalAmount - $paidAmount, 2));
        $purchaseNumber = 'PUR-' . date('ymd') . '-' . sprintf('%03d', (ProductPurchase::count() + 1));

        $purchase = ProductPurchase::create([
            'purchase_number' => $purchaseNumber,
            'purchase_date' => $validated['purchase_date'],
            'shift' => $validated['shift'],
            'dealer_id' => $dealer ? $dealer->id : null,
            'dealer_code' => $dealer ? $dealer->code : null,
            'dealer_name' => $dealer ? $dealer->name : ($validated['dealer_name'] ?? 'Direct Supplier'),
            'product_id' => $product->id,
            'product_name' => $product->name,
            'unit' => $validated['unit'] ?: ($product->unit ?: 'kg'),
            'quantity' => $quantity,
            'rate' => $rate,
            'sale_rate' => !empty($validated['sale_rate']) ? (float) $validated['sale_rate'] : ($product->price ?? 0),
            'total_amount' => $totalAmount,
            'paid_amount' => $paidAmount,
            'remaining_amount' => $remainingAmount,
            'advance_amount' => (float) ($validated['advance_amount'] ?? 0),
            'note' => $validated['note'] ?? null,
            'recorded_by' => Auth::id(),
        ]);

        $newStock = (float) $product->current_stock + $quantity;
        $product->update(['current_stock' => $newStock, 'in_stock' => $newStock > 0, 'cost_price' => $rate]);

        InventoryTransaction::create([
            'product_id' => $product->id,
            'transaction_type' => 'purchase_inward',
            'quantity' => $quantity,
            'unit_cost' => $rate,
            'balance_after' => $newStock,
            'reference_type' => 'product_purchase',
            'reference_id' => $purchase->id,
            'recorded_by' => Auth::id(),
            'notes' => "Buy Product #{$purchaseNumber} (API)",
        ]);

        return response()->json(['success' => true, 'message' => "Purchase #{$purchaseNumber} recorded.", 'data' => $purchase->load(['dealer', 'product'])], 201);
    }

    public function purchasesDestroy($id)
    {
        $purchase = ProductPurchase::findOrFail($id);
        $product = Product::find($purchase->product_id);
        if ($product) {
            $newStock = max(0, (float) $product->current_stock - (float) $purchase->quantity);
            $product->update(['current_stock' => $newStock, 'in_stock' => $newStock > 0]);
        }
        $num = $purchase->purchase_number;
        $purchase->delete();
        return response()->json(['success' => true, 'message' => "Purchase #{$num} deleted and stock reverted."]);
    }

    /*
    |--------------------------------------------------------------------------
    | PRODUCT SALES (FARMER FEED / SUPPLIES)
    |--------------------------------------------------------------------------
    */

    public function productSalesIndex(Request $request)
    {
        $query = ProductSale::with(['farmer', 'product']);
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('sale_date', [$request->start_date, $request->end_date]);
        }
        if ($request->filled('farmer_id')) {
            $query->where('farmer_id', $request->farmer_id);
        }
        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(fn($q) => $q->where('sale_number', 'like', "%{$s}%")->orWhere('farmer_name', 'like', "%{$s}%")->orWhere('product_name', 'like', "%{$s}%"));
        }

        $totalAmount = (clone $query)->sum('total_amount');
        $totalPaid = (clone $query)->sum('paid_amount');
        $totalPending = (clone $query)->sum('remaining_amount');
        $sales = $query->latest('sale_date')->latest('id')->paginate((int) $request->get('per_page', 30));

        return response()->json([
            'success' => true,
            'data' => $sales,
            'summary' => [
                'total_amount' => round((float) $totalAmount, 2),
                'total_paid' => round((float) $totalPaid, 2),
                'total_pending' => round((float) $totalPending, 2),
            ],
            'meta' => [
                'farmers' => Farmer::where('status', 'active')->orderBy('name')->get(),
                'products' => Product::where('current_stock', '>', 0)->orderBy('name')->get(),
            ],
        ]);
    }

    public function productSalesStore(Request $request)
    {
        $saleDate = $request->input('sale_date', now()->format('Y-m-d'));
        $paymentMode = $request->input('payment_mode', 'Ledger');
        if (strcasecmp($paymentMode, 'Credit') === 0) $paymentMode = 'Ledger';

        $items = $request->input('items', []);
        if (empty($items) && $request->filled('product_id')) {
            $items = [[
                'product_id' => $request->input('product_id'),
                'unit' => $request->input('unit', 'kg'),
                'quantity' => (float) $request->input('quantity', 1),
                'rate' => (float) $request->input('rate', 0),
            ]];
        }
        if (empty($items)) {
            return response()->json(['success' => false, 'message' => 'Please add at least one product.'], 422);
        }

        $farmer = $request->filled('farmer_id') ? Farmer::find($request->farmer_id) : null;
        $farmerName = $farmer ? $farmer->name : ($request->input('farmer_name') ?: 'Direct Farmer');
        $farmerCode = $farmer ? $farmer->farmer_code : ($request->input('farmer_code') ?: null);

        $prepared = [];
        $grandTotal = 0.0;
        foreach ($items as $itm) {
            $product = Product::find($itm['product_id'] ?? 0);
            if (!$product) return response()->json(['success' => false, 'message' => 'Product not found.'], 404);
            $qty = (float) ($itm['quantity'] ?? 0);
            if ($qty <= 0) return response()->json(['success' => false, 'message' => 'Quantity must be > 0.'], 422);
            if ($product->current_stock < $qty) {
                return response()->json(['success' => false, 'message' => "Insufficient stock for {$product->name}. Available: {$product->current_stock}"], 422);
            }
            $rate = (float) ($itm['rate'] ?? $product->price);
            $lineTotal = round($qty * $rate, 2);
            $grandTotal += $lineTotal;
            $prepared[] = ['product' => $product, 'unit' => $itm['unit'] ?? $product->unit, 'quantity' => $qty, 'rate' => $rate, 'total' => $lineTotal];
        }

        $isPaid = $request->boolean('is_paid', $paymentMode !== 'Ledger');
        $totalPaid = $isPaid ? min((float) $request->input('paid_amount', $grandTotal), $grandTotal) : 0.00;
        $totalRemaining = round(max(0, $grandTotal - $totalPaid), 2);
        $baseNum = 'SAL-' . date('ymd') . '-' . sprintf('%03d', (ProductSale::count() + 1));
        $remainingAlloc = $totalPaid;
        $created = [];

        foreach ($prepared as $idx => $pItem) {
            $product = $pItem['product'];
            $lineTotal = $pItem['total'];
            $saleNum = count($prepared) > 1 ? "{$baseNum}-" . ($idx + 1) : $baseNum;
            $itemPaid = !$isPaid ? 0.0 : ($idx === count($prepared) - 1 ? round($remainingAlloc, 2) : round(min($remainingAlloc, $totalPaid * ($grandTotal > 0 ? $lineTotal / $grandTotal : 0)), 2));
            $remainingAlloc = max(0, $remainingAlloc - $itemPaid);
            $itemRemaining = round(max(0, $lineTotal - $itemPaid), 2);

            $sale = ProductSale::create([
                'sale_number' => $saleNum,
                'group_sale_number' => count($prepared) > 1 ? $baseNum : null,
                'sale_date' => $saleDate,
                'farmer_id' => $farmer?->id,
                'farmer_code' => $farmerCode,
                'farmer_name' => $farmerName,
                'product_id' => $product->id,
                'product_name' => $product->name,
                'unit' => $pItem['unit'],
                'quantity' => $pItem['quantity'],
                'rate' => $pItem['rate'],
                'total_amount' => $lineTotal,
                'is_paid' => ($itemRemaining <= 0),
                'paid_amount' => $itemPaid,
                'remaining_amount' => $itemRemaining,
                'payment_mode' => $paymentMode,
                'remarks' => $request->input('remarks'),
                'recorded_by' => Auth::id(),
            ]);

            $newStock = max(0, (float) $product->current_stock - $pItem['quantity']);
            $product->update(['current_stock' => $newStock, 'in_stock' => $newStock > 0]);
            InventoryTransaction::create([
                'product_id' => $product->id,
                'transaction_type' => 'sale_outward',
                'quantity' => $pItem['quantity'],
                'unit_cost' => $pItem['rate'],
                'balance_after' => $newStock,
                'reference_type' => 'product_sale',
                'reference_id' => $sale->id,
                'recorded_by' => Auth::id(),
                'notes' => "Sale #{$saleNum} (API)",
            ]);
            $created[] = $sale;
        }

        if ($farmer && $totalRemaining > 0) {
            try {
                \App\Services\FarmerWalletService::addDeduction($farmer, 'Cattle Feed', $totalRemaining, "Product/Feed Sale #{$baseNum}", Auth::id());
                $farmer->recalculateBalance();
            } catch (\Throwable $e) {}
        }

        return response()->json(['success' => true, 'message' => "Product Sale #{$baseNum} recorded.", 'data' => $created], 201);
    }

    public function productSalesMarkPaid(Request $request, $id)
    {
        $sale = ProductSale::findOrFail($id);
        $sale->update(['is_paid' => true, 'paid_amount' => $sale->total_amount, 'remaining_amount' => 0]);
        return response()->json(['success' => true, 'message' => "Sale #{$sale->sale_number} marked as paid.", 'data' => $sale->fresh()]);
    }

    public function productSalesDestroy($id)
    {
        $sale = ProductSale::findOrFail($id);
        if ($product = Product::find($sale->product_id)) {
            $newStock = (float) $product->current_stock + (float) $sale->quantity;
            $product->update(['current_stock' => $newStock, 'in_stock' => true]);
        }
        $num = $sale->sale_number;
        $sale->delete();
        return response()->json(['success' => true, 'message' => "Sale #{$num} deleted and stock restored."]);
    }

    /*
    |--------------------------------------------------------------------------
    | INVENTORY & BOTTLES
    |--------------------------------------------------------------------------
    */

    public function inventoryIndex(Request $request)
    {
        $products = Product::with('category')
            ->when($request->filled('search'), fn($q) => $q->where('name', 'like', '%' . $request->search . '%')->orWhere('code', 'like', '%' . $request->search . '%'))
            ->when($request->boolean('low_stock'), fn($q) => $q->whereColumn('current_stock', '<=', 'min_stock_alert'))
            ->orderBy('name')->get();

        $transactions = InventoryTransaction::with(['product', 'recorder'])
            ->latest('id')->take(50)->get();

        $totalValue = $products->sum(fn($p) => (float) $p->current_stock * (float) ($p->cost_price ?: $p->price));
        $lowStockCount = $products->filter(fn($p) => (float) $p->current_stock <= (float) $p->min_stock_alert)->count();

        return response()->json([
            'success' => true,
            'data' => [
                'products' => $products,
                'transactions' => $transactions,
                'summary' => [
                    'total_products' => $products->count(),
                    'low_stock_count' => $lowStockCount,
                    'total_stock_value' => round((float) $totalValue, 2),
                ],
            ],
        ]);
    }

    public function inventoryUpdateStock(Request $request, $id)
    {
        $product = Product::findOrFail($id);
        $validated = $request->validate([
            'cost_price' => 'required|numeric|min:0',
            'price' => 'required|numeric|min:0',
            'current_stock' => 'required|numeric|min:0',
            'notes' => 'nullable|string|max:500',
        ]);

        $oldStock = (float) $product->current_stock;
        $newStock = (float) $validated['current_stock'];
        $diff = $newStock - $oldStock;

        $product->update([
            'cost_price' => $validated['cost_price'],
            'price' => $validated['price'],
            'current_stock' => $newStock,
            'in_stock' => $newStock > 0,
        ]);

        if (abs($diff) > 0.001) {
            InventoryTransaction::create([
                'product_id' => $product->id,
                'transaction_type' => 'adjustment',
                'quantity' => abs($diff),
                'unit_cost' => $validated['cost_price'],
                'balance_after' => $newStock,
                'recorded_by' => Auth::id(),
                'notes' => $validated['notes'] ?? "Manual stock adjustment: {$oldStock} -> {$newStock} (API)",
            ]);
        }

        return response()->json(['success' => true, 'message' => "Stock updated for {$product->name}.", 'data' => $product->fresh()]);
    }

    public function bottlesIndex()
    {
        $bottles = BottleTracking::with('customer')->get();
        return response()->json([
            'success' => true,
            'data' => $bottles,
            'summary' => [
                'total_issued' => (int) $bottles->sum('issued_count'),
                'total_returned' => (int) $bottles->sum('returned_count'),
                'total_broken' => (int) $bottles->sum('broken_count'),
                'total_balance' => (int) $bottles->sum('balance_bottles'),
            ],
            'meta' => ['customers' => Customer::where('status', 'active')->orderBy('name')->get()],
        ]);
    }

    public function bottlesUpdate(Request $request)
    {
        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'action_type' => 'required|in:issue,return,breakage',
            'count' => 'required|integer|min:1',
        ]);

        $tracking = BottleTracking::firstOrCreate(['customer_id' => $validated['customer_id']]);
        if ($validated['action_type'] === 'issue') {
            $tracking->issued_count += $validated['count'];
            $tracking->balance_bottles += $validated['count'];
        } elseif ($validated['action_type'] === 'return') {
            $tracking->returned_count += $validated['count'];
            $tracking->balance_bottles = max(0, $tracking->balance_bottles - $validated['count']);
        } else {
            $tracking->broken_count += $validated['count'];
            $tracking->balance_bottles = max(0, $tracking->balance_bottles - $validated['count']);
        }
        $tracking->save();

        return response()->json(['success' => true, 'message' => 'Bottle tracking updated.', 'data' => $tracking->load('customer')]);
    }

    /*
    |--------------------------------------------------------------------------
    | DEALERS & DEALER PAYMENTS
    |--------------------------------------------------------------------------
    */

    public function dealersIndex(Request $request)
    {
        $query = Dealer::query();
        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(fn($q) => $q->where('name', 'like', "%{$s}%")->orWhere('code', 'like', "%{$s}%")->orWhere('phone', 'like', "%{$s}%"));
        }
        $dealers = $query->orderBy('name')->get()->map(function ($d) {
            $d->total_purchased = $d->total_purchased;
            $d->total_paid = $d->total_paid;
            $d->dues_amount = $d->dues_amount;
            return $d;
        });

        return response()->json(['success' => true, 'data' => $dealers]);
    }

    public function dealersStore(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:50|unique:dealers,code',
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:30',
            'address' => 'nullable|string',
            'details' => 'nullable|string',
            'branch' => 'nullable|string|max:255',
            'bank_name' => 'nullable|string|max:255',
            'account_number' => 'nullable|string|max:50',
            'ifsc_code' => 'nullable|string|max:50',
            'status' => 'nullable|in:active,inactive',
        ]);
        $validated['status'] = $validated['status'] ?? 'active';
        $cols = Schema::getColumnListing('dealers');
        $dealer = Dealer::create(array_intersect_key($validated, array_flip($cols)));

        return response()->json(['success' => true, 'message' => "Dealer {$dealer->name} created.", 'data' => $dealer], 201);
    }

    public function dealersUpdate(Request $request, $id)
    {
        $dealer = Dealer::findOrFail($id);
        $validated = $request->validate([
            'code' => "required|string|max:50|unique:dealers,code,{$dealer->id}",
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:30',
            'address' => 'nullable|string',
            'details' => 'nullable|string',
            'branch' => 'nullable|string|max:255',
            'bank_name' => 'nullable|string|max:255',
            'account_number' => 'nullable|string|max:50',
            'ifsc_code' => 'nullable|string|max:50',
            'status' => 'nullable|in:active,inactive',
        ]);
        $cols = Schema::getColumnListing('dealers');
        $dealer->update(array_intersect_key($validated, array_flip($cols)));

        return response()->json(['success' => true, 'message' => "Dealer {$dealer->name} updated.", 'data' => $dealer->fresh()]);
    }

    public function dealersDestroy($id)
    {
        $dealer = Dealer::findOrFail($id);
        $name = $dealer->name;
        $dealer->delete();
        return response()->json(['success' => true, 'message' => "Dealer {$name} deleted."]);
    }

    public function dealerPaymentsIndex(Request $request)
    {
        $dealers = Dealer::with(['purchases', 'payments'])->orderBy('name')->get()->map(function ($dealer) {
            $totalAmount = (float) $dealer->purchases()->sum('total_amount');
            $payAmount = (float) $dealer->purchases()->sum('paid_amount') + (float) $dealer->payments()->sum('pay_amount');
            return [
                'dealer_id' => $dealer->id,
                'dealer_code' => $dealer->code,
                'dealer_name' => $dealer->name,
                'phone' => $dealer->phone,
                'total_amount' => round($totalAmount, 2),
                'pay_amount' => round($payAmount, 2),
                'dues_amount' => round(max(0, $totalAmount - $payAmount), 2),
            ];
        });

        $recent = DealerPayment::with(['dealer', 'recorder'])
            ->when($request->filled('dealer_id'), fn($q) => $q->where('dealer_id', $request->dealer_id))
            ->latest('payment_date')->take(50)->get();

        return response()->json([
            'success' => true,
            'data' => [
                'dealer_summary' => $dealers,
                'recent_payments' => $recent,
            ],
        ]);
    }

    public function dealerPaymentsStore(Request $request)
    {
        $validated = $request->validate([
            'dealer_id' => 'required|exists:dealers,id',
            'payment_date' => 'required|date',
            'pay_amount' => 'required|numeric|min:0.01',
            'payment_mode' => 'required|string|in:UPI,Cash,Bank Transfer,Cheque,NEFT/RTGS',
            'comment' => 'nullable|string|max:500',
        ]);

        $dealer = Dealer::findOrFail($validated['dealer_id']);
        $currentDues = $dealer->dues_amount;
        $payment = DealerPayment::create([
            'dealer_id' => $dealer->id,
            'dealer_code' => $dealer->code,
            'dealer_name' => $dealer->name,
            'payment_date' => $validated['payment_date'],
            'dues_amount' => $currentDues,
            'pay_amount' => $validated['pay_amount'],
            'remaining_dues' => max(0, $currentDues - $validated['pay_amount']),
            'payment_mode' => $validated['payment_mode'],
            'comment' => $validated['comment'] ?? null,
            'recorded_by' => Auth::id(),
        ]);

        return response()->json(['success' => true, 'message' => "Payment of ₹{$payment->pay_amount} recorded.", 'data' => $payment], 201);
    }
}
