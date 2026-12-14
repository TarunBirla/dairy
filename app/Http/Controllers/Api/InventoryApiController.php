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
        if ($request->filled('stock_status')) {
            if ($request->stock_status === 'in_stock') {
                $query->where('in_stock', true);
            } elseif ($request->stock_status === 'out_of_stock') {
                $query->where('in_stock', false);
            }
        }
        if ($request->filled('product_for') && in_array($request->product_for, ['farmer', 'customer', 'both'])) {
            if ($request->product_for === 'farmer') {
                $query->whereIn('product_for', ['farmer', 'both']);
            } elseif ($request->product_for === 'customer') {
                $query->whereIn('product_for', ['customer', 'both']);
            } elseif ($request->product_for === 'both') {
                $query->where('product_for', 'both');
            }
        }
        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('code', 'like', "%{$s}%")
                  ->orWhere('description', 'like', "%{$s}%")
                  ->orWhereHas('category', fn($cq) => $cq->where('name', 'like', "%{$s}%"));
            });
        }

        $products = $query->orderBy('id', 'asc')->paginate((int) $request->get('per_page', 30));
        $nextCode = 'PRD-' . sprintf('%03d', (Product::max('id') ?? 0) + 1);

        return response()->json([
            'success' => true,
            'data' => $products,
            'summary' => [
                'total_products' => Product::count(),
                'in_stock_count' => Product::where('in_stock', true)->count(),
                'out_of_stock_count' => Product::where('in_stock', false)->count(),
            ],
            'meta' => [
                'categories' => Category::orderBy('name')->get(),
                'next_code' => $nextCode,
            ],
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
        $validated['schedule_booking_cutoff'] = $request->boolean('schedule_booking_cutoff', false);
        $validated['booking_cutoff_morning_day'] = $request->input('booking_cutoff_morning_day');
        $validated['booking_cutoff_morning_time'] = $request->input('booking_cutoff_morning_time');
        $validated['booking_cutoff_evening_day'] = $request->input('booking_cutoff_evening_day');
        $validated['booking_cutoff_evening_time'] = $request->input('booking_cutoff_evening_time');
        $validated['allow_subscription'] = $request->boolean('allow_subscription', true);
        $validated['allow_subscription_change'] = $request->boolean('allow_subscription_change', true);
        $validated['allow_subscription_cancellation'] = $request->boolean('allow_subscription_cancellation', true);
        $validated['allow_booking_after_subscription'] = $request->boolean('allow_booking_after_subscription', true);
        $validated['subscription_cutoff_morning_day'] = $request->input('subscription_cutoff_morning_day');
        $validated['subscription_cutoff_morning_time'] = $request->input('subscription_cutoff_morning_time');
        $validated['subscription_cutoff_evening_day'] = $request->input('subscription_cutoff_evening_day');
        $validated['subscription_cutoff_evening_time'] = $request->input('subscription_cutoff_evening_time');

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
            'manage_stock' => 'nullable|boolean',
            'in_stock' => 'nullable|boolean',
            'allow_counter_sales' => 'nullable|boolean',
            'show_on_customer_app' => 'nullable|boolean',
            'allow_onetime_orders' => 'nullable|boolean',
            'schedule_booking_cutoff' => 'nullable|boolean',
            'booking_cutoff_morning_day' => 'nullable|string|max:50',
            'booking_cutoff_morning_time' => 'nullable|string|max:20',
            'booking_cutoff_evening_day' => 'nullable|string|max:50',
            'booking_cutoff_evening_time' => 'nullable|string|max:20',
            'allow_subscription' => 'nullable|boolean',
            'allow_subscription_change' => 'nullable|boolean',
            'allow_subscription_cancellation' => 'nullable|boolean',
            'allow_booking_after_subscription' => 'nullable|boolean',
            'subscription_cutoff_morning_day' => 'nullable|string|max:50',
            'subscription_cutoff_morning_time' => 'nullable|string|max:20',
            'subscription_cutoff_evening_day' => 'nullable|string|max:50',
            'subscription_cutoff_evening_time' => 'nullable|string|max:20',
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

    public function productsQuickStock(Request $request, $id)
    {
        $product = Product::findOrFail($id);
        $validated = $request->validate([
            'quantity' => 'required|numeric|min:0.1',
            'notes' => 'nullable|string|max:500',
        ]);

        $newStock = $product->current_stock + (float) $validated['quantity'];
        $product->update([
            'current_stock' => $newStock,
            'in_stock' => $newStock > 0,
        ]);

        InventoryTransaction::create([
            'product_id' => $product->id,
            'transaction_type' => 'production_inward',
            'quantity' => $validated['quantity'],
            'balance_after' => $newStock,
            'recorded_by' => Auth::id(),
            'notes' => $validated['notes'] ?? 'Quick stock top-up from catalog (API)',
        ]);

        AuditLog::log('Quick Stock Added (API)', 'Product', $product->id, ['added' => $validated['quantity']]);
        return response()->json([
            'success' => true,
            'message' => "Added {$validated['quantity']} {$product->unit} to {$product->name}! New stock: {$newStock} {$product->unit}",
            'data' => $product->fresh('category'),
        ]);
    }

    public function categoriesIndex(Request $request)
    {
        $query = Category::withCount('products');
        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('description', 'like', "%{$s}%")
                  ->orWhere('slug', 'like', "%{$s}%");
            });
        }
        return response()->json([
            'success' => true,
            'data' => $query->orderBy('name')->get(),
            'summary' => [
                'total_categories' => Category::count(),
                'total_products_categorized' => Product::whereNotNull('category_id')->count(),
            ],
        ]);
    }

    public function categoriesStore(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:categories,name',
            'description' => 'nullable|string|max:500',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp,gif|max:3072',
        ]);
        $imagePath = null;
        if ($request->hasFile('image')) {
            $destPath = public_path('uploads/categories');
            if (!file_exists($destPath)) {
                @mkdir($destPath, 0755, true);
            }
            $filename = 'cat_' . time() . '_' . uniqid() . '.' . $request->file('image')->getClientOriginalExtension();
            $request->file('image')->move($destPath, $filename);
            $imagePath = 'uploads/categories/' . $filename;
        }
        $category = Category::create([
            'name' => trim($validated['name']),
            'slug' => Str::slug($validated['name']),
            'description' => $validated['description'] ?? null,
            'image' => $imagePath,
        ]);
        return response()->json(['success' => true, 'message' => "Category '{$category->name}' created.", 'data' => $category], 201);
    }

    public function categoriesUpdate(Request $request, $id)
    {
        $category = Category::findOrFail($id);
        $validated = $request->validate([
            'name' => "required|string|max:255|unique:categories,name,{$category->id}",
            'description' => 'nullable|string|max:500',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp,gif|max:3072',
        ]);
        $data = [
            'name' => trim($validated['name']),
            'slug' => Str::slug($validated['name']),
            'description' => $validated['description'] ?? null,
        ];
        if ($request->hasFile('image')) {
            $destPath = public_path('uploads/categories');
            if (!file_exists($destPath)) {
                @mkdir($destPath, 0755, true);
            }
            $filename = 'cat_' . time() . '_' . uniqid() . '.' . $request->file('image')->getClientOriginalExtension();
            $request->file('image')->move($destPath, $filename);
            $data['image'] = 'uploads/categories/' . $filename;
        } elseif ($request->boolean('remove_image')) {
            $data['image'] = null;
        }
        $category->update($data);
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
        if ($request->filled('date')) {
            $query->whereDate('purchase_date', $request->date);
        }
        if ($request->filled('shift') && in_array($request->shift, ['morning', 'evening'])) {
            $query->where('shift', $request->shift);
        }
        if ($request->filled('dealer_id')) {
            $query->where('dealer_id', $request->dealer_id);
        }
        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('purchase_number', 'like', "%{$s}%")
                  ->orWhere('product_name', 'like', "%{$s}%")
                  ->orWhere('dealer_name', 'like', "%{$s}%")
                  ->orWhere('dealer_code', 'like', "%{$s}%")
                  ->orWhere('note', 'like', "%{$s}%");
            });
        }

        $totalQuantity = (clone $query)->sum('quantity');
        $totalAmount = (clone $query)->sum('total_amount');
        $totalPaid = (clone $query)->sum('paid_amount');
        $totalRemaining = (clone $query)->sum('remaining_amount');
        $purchases = $query->latest('purchase_date')->latest('id')->paginate((int) $request->get('per_page', 30));

        return response()->json([
            'success' => true,
            'data' => $purchases,
            'summary' => [
                'total_quantity' => round((float) $totalQuantity, 2),
                'total_amount' => round((float) $totalAmount, 2),
                'total_paid' => round((float) $totalPaid, 2),
                'total_remaining' => round((float) $totalRemaining, 2),
            ],
            'meta' => [
                'dealers' => Dealer::orderBy('name')->get(),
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

    public function purchasesUpdate(Request $request, $id)
    {
        $purchase = ProductPurchase::findOrFail($id);
        $validated = $request->validate([
            'purchase_date' => 'required|date',
            'shift' => 'required|in:morning,evening',
            'dealer_id' => 'nullable|exists:dealers,id',
            'dealer_name' => 'nullable|string|max:255',
            'dealer_code' => 'nullable|string|max:50',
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
        $newQty = (float) $validated['quantity'];
        $oldQty = (float) $purchase->quantity;
        $rate = (float) $validated['rate'];
        $totalAmount = round($newQty * $rate, 2);
        $paidAmount = (float) ($validated['paid_amount'] ?? 0);
        $remainingAmount = max(0.00, round($totalAmount - $paidAmount, 2));

        if ($purchase->product_id == $product->id) {
            $newStock = max(0, (float) $product->current_stock + ($newQty - $oldQty));
            $product->update(['current_stock' => $newStock, 'in_stock' => $newStock > 0]);
        } else {
            $oldProd = Product::find($purchase->product_id);
            if ($oldProd) {
                $oldStock = max(0, (float) $oldProd->current_stock - $oldQty);
                $oldProd->update(['current_stock' => $oldStock, 'in_stock' => $oldStock > 0]);
            }
            $newStock = (float) $product->current_stock + $newQty;
            $product->update(['current_stock' => $newStock, 'in_stock' => $newStock > 0]);
        }

        $purchase->update([
            'purchase_date' => $validated['purchase_date'],
            'shift' => $validated['shift'],
            'dealer_id' => $dealer?->id,
            'dealer_code' => $dealer ? $dealer->code : ($validated['dealer_code'] ?? $purchase->dealer_code),
            'dealer_name' => $dealer ? $dealer->name : ($validated['dealer_name'] ?? $purchase->dealer_name),
            'product_id' => $product->id,
            'product_name' => $product->name,
            'unit' => $validated['unit'] ?: ($product->unit ?: 'kg'),
            'quantity' => $newQty,
            'rate' => $rate,
            'sale_rate' => isset($validated['sale_rate']) ? (float) $validated['sale_rate'] : ($purchase->sale_rate ?? 0),
            'total_amount' => $totalAmount,
            'paid_amount' => $paidAmount,
            'remaining_amount' => $remainingAmount,
            'advance_amount' => (float) ($validated['advance_amount'] ?? 0),
            'note' => $validated['note'] ?? null,
        ]);

        return response()->json(['success' => true, 'message' => "Purchase #{$purchase->purchase_number} updated.", 'data' => $purchase->fresh(['dealer', 'product'])]);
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
        if ($request->filled('date')) {
            $query->whereDate('sale_date', $request->date);
        } elseif ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('sale_date', [$request->start_date, $request->end_date]);
        }
        if ($request->filled('payment_mode') && $request->payment_mode !== 'all') {
            $query->where('payment_mode', $request->payment_mode);
        }
        if ($request->filled('farmer_id')) {
            $query->where('farmer_id', $request->farmer_id);
        }
        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('sale_number', 'like', "%{$s}%")
                  ->orWhere('farmer_name', 'like', "%{$s}%")
                  ->orWhere('farmer_code', 'like', "%{$s}%")
                  ->orWhere('product_name', 'like', "%{$s}%")
                  ->orWhereHas('farmer', fn($fq) => $fq->where('phone', 'like', "%{$s}%"));
            });
        }

        $totalQuantity = (clone $query)->sum('quantity');
        $totalAmount = (clone $query)->sum('total_amount');
        $totalPaid = (clone $query)->sum('paid_amount');
        $totalPending = (clone $query)->sum('remaining_amount');
        $sales = $query->latest('sale_date')->latest('id')->paginate((int) $request->get('per_page', 30));

        return response()->json([
            'success' => true,
            'data' => $sales,
            'summary' => [
                'total_quantity' => round((float) $totalQuantity, 2),
                'total_amount' => round((float) $totalAmount, 2),
                'total_paid' => round((float) $totalPaid, 2),
                'total_pending' => round((float) $totalPending, 2),
            ],
            'meta' => [
                'farmers' => Farmer::where('status', 'active')->orderBy('name')->get(),
                'products' => Product::orderBy('name')->get(),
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

    public function productSalesUpdate(Request $request, $id)
    {
        $sale = ProductSale::findOrFail($id);
        $validated = $request->validate([
            'sale_date' => 'required|date',
            'farmer_id' => 'nullable|exists:farmers,id',
            'farmer_name' => 'nullable|string|max:255',
            'farmer_code' => 'nullable|string|max:50',
            'product_id' => 'required|exists:products,id',
            'unit' => 'required|string|max:50',
            'quantity' => 'required|numeric|min:0.01',
            'rate' => 'required|numeric|min:0',
            'is_paid' => 'nullable|boolean',
            'paid_amount' => 'nullable|numeric|min:0',
            'payment_mode' => 'required|string|in:Cash,UPI,Bank Transfer,Ledger',
            'remarks' => 'nullable|string|max:1000',
        ]);

        $product = Product::findOrFail($validated['product_id']);
        $newQuantity = (float) $validated['quantity'];
        $oldQuantity = (float) $sale->quantity;
        $rate = (float) $validated['rate'];
        $totalAmount = round($newQuantity * $rate, 2);

        if ((int) $sale->product_id === (int) $product->id) {
            $diff = $newQuantity - $oldQuantity;
            if ($diff > 0 && $product->current_stock < $diff) {
                return response()->json([
                    'success' => false,
                    'message' => "Insufficient stock for {$product->name}. Additional needed: {$diff}, available: {$product->current_stock}",
                ], 422);
            }
            $newStock = max(0, (float) $product->current_stock - $diff);
            $product->update(['current_stock' => $newStock, 'in_stock' => $newStock > 0]);
        } else {
            if ($oldProd = Product::find($sale->product_id)) {
                $restored = (float) $oldProd->current_stock + $oldQuantity;
                $oldProd->update(['current_stock' => $restored, 'in_stock' => true]);
            }
            if ($product->current_stock < $newQuantity) {
                return response()->json([
                    'success' => false,
                    'message' => "Insufficient stock for {$product->name}. Available: {$product->current_stock}",
                ], 422);
            }
            $newStock = max(0, (float) $product->current_stock - $newQuantity);
            $product->update(['current_stock' => $newStock, 'in_stock' => $newStock > 0]);
        }

        $isPaid = $request->boolean('is_paid', $validated['payment_mode'] !== 'Ledger');
        $paidAmount = $isPaid ? min((float) ($validated['paid_amount'] ?? $totalAmount), $totalAmount) : 0.00;
        $remainingAmount = round(max(0, $totalAmount - $paidAmount), 2);
        $farmer = !empty($validated['farmer_id']) ? Farmer::find($validated['farmer_id']) : null;

        $sale->update([
            'sale_date' => $validated['sale_date'],
            'farmer_id' => $farmer?->id,
            'farmer_code' => $farmer ? $farmer->farmer_code : ($validated['farmer_code'] ?? $sale->farmer_code),
            'farmer_name' => $farmer ? $farmer->name : ($validated['farmer_name'] ?? $sale->farmer_name),
            'product_id' => $product->id,
            'product_name' => $product->name,
            'unit' => $validated['unit'],
            'quantity' => $newQuantity,
            'rate' => $rate,
            'total_amount' => $totalAmount,
            'is_paid' => ($remainingAmount <= 0),
            'paid_amount' => $paidAmount,
            'remaining_amount' => $remainingAmount,
            'payment_mode' => $validated['payment_mode'],
            'remarks' => $validated['remarks'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => "Product Sale #{$sale->sale_number} updated successfully.",
            'data' => $sale->fresh(['farmer', 'product']),
        ]);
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
        $stockQuery = Product::with('category');
        if ($request->filled('search')) {
            $s = trim($request->search);
            $stockQuery->where(fn($q) => $q->where('name', 'like', "%{$s}%")->orWhere('code', 'like', "%{$s}%"));
        }
        if ($request->filled('category_id')) {
            $stockQuery->where('category_id', $request->category_id);
        }
        if ($request->filled('product_for') && in_array($request->product_for, ['farmer', 'customer', 'both'])) {
            $stockQuery->where(fn($q) => $q->where('product_for', $request->product_for)->orWhere('product_for', 'both'));
        }
        if ($request->filled('stock_status') || $request->boolean('low_stock')) {
            $st = $request->get('stock_status', $request->boolean('low_stock') ? 'low_stock' : '');
            if ($st === 'in_stock') {
                $stockQuery->where('current_stock', '>', 0);
            } elseif ($st === 'low_stock') {
                $stockQuery->whereColumn('current_stock', '<=', 'min_stock_alert')->where('current_stock', '>', 0);
            } elseif ($st === 'out_of_stock') {
                $stockQuery->where('current_stock', '<=', 0);
            } elseif ($st === 'negative') {
                $stockQuery->where('current_stock', '<', 0);
            }
        }

        switch ($request->get('sort', 'name_asc')) {
            case 'name_desc': $stockQuery->orderBy('name', 'desc'); break;
            case 'stock_asc': $stockQuery->orderBy('current_stock', 'asc'); break;
            case 'stock_desc': $stockQuery->orderBy('current_stock', 'desc'); break;
            case 'buy_desc': $stockQuery->orderBy('cost_price', 'desc'); break;
            case 'rate_desc': $stockQuery->orderBy('price', 'desc'); break;
            default: $stockQuery->orderBy('name', 'asc'); break;
        }

        $products = $stockQuery->get();
        $productIds = $products->pluck('id')->toArray();

        $purchaseData = Schema::hasTable('product_purchases') && !empty($productIds)
            ? ProductPurchase::whereIn('product_id', $productIds)
                ->selectRaw('product_id, SUM(quantity) as qty, SUM(paid_amount) as paid, MAX(dealer_id) as latest_dealer_id, MAX(dealer_code) as latest_dealer_code, MAX(dealer_name) as latest_dealer_name')
                ->groupBy('product_id')->get()->keyBy('product_id')
            : collect([]);

        $inwardTxData = !empty($productIds)
            ? InventoryTransaction::whereIn('product_id', $productIds)
                ->whereIn('transaction_type', ['purchase_inward', 'production_inward'])->whereNull('reference_type')
                ->selectRaw('product_id, SUM(quantity) as qty')->groupBy('product_id')->pluck('qty', 'product_id')
            : collect([]);

        $farmerSalesData = Schema::hasTable('product_sales') && !empty($productIds)
            ? ProductSale::whereIn('product_id', $productIds)
                ->selectRaw('product_id, SUM(quantity) as qty')->groupBy('product_id')->pluck('qty', 'product_id')
            : collect([]);

        $posSalesData = Schema::hasTable('pos_order_items') && !empty($productIds)
            ? \App\Models\PosOrderItem::whereIn('product_id', $productIds)
                ->selectRaw('product_id, SUM(quantity) as qty')->groupBy('product_id')->pluck('qty', 'product_id')
            : collect([]);

        $outwardTxData = !empty($productIds)
            ? InventoryTransaction::whereIn('product_id', $productIds)
                ->whereIn('transaction_type', ['sale_outward', 'wastage'])->whereNull('reference_type')
                ->selectRaw('product_id, SUM(quantity) as qty')->groupBy('product_id')->pluck('qty', 'product_id')
            : collect([]);

        $dealers = Schema::hasTable('dealers') ? Dealer::orderBy('name')->get() : collect([]);

        $products->transform(function ($product) use ($purchaseData, $inwardTxData, $farmerSalesData, $posSalesData, $outwardTxData, $dealers) {
            $purchasedQty = (float) ($purchaseData[$product->id]->qty ?? 0) + (float) ($inwardTxData[$product->id] ?? 0);
            $totalSold = (float) ($farmerSalesData[$product->id] ?? 0) + (float) ($posSalesData[$product->id] ?? 0) + (float) ($outwardTxData[$product->id] ?? 0);
            $inwardQty = ($purchasedQty <= 0 && $product->current_stock > 0) ? ((float) $product->current_stock + $totalSold) : $purchasedQty;

            $product->inward_qty = round($inwardQty, 2);
            $product->sold_qty = round($totalSold, 2);
            $product->stock_balance = round((float) $product->current_stock, 2);
            $product->dealer_id = $purchaseData[$product->id]->latest_dealer_id ?? null;
            $product->dealer_code = $purchaseData[$product->id]->latest_dealer_code ?? ($dealers->first()->code ?? '001');
            $product->dealer_name = $purchaseData[$product->id]->latest_dealer_name ?? ($dealers->first()->name ?? 'Primary Dealer');
            $product->paid_amount = round((float) ($purchaseData[$product->id]->paid ?? 0), 2);
            return $product;
        });

        $txQuery = InventoryTransaction::with(['product', 'recorder']);
        if ($request->filled('tx_type')) {
            if ($request->tx_type === 'inward') {
                $txQuery->whereIn('transaction_type', ['purchase_inward', 'production_inward']);
            } elseif ($request->tx_type === 'outward') {
                $txQuery->whereIn('transaction_type', ['sale_outward', 'wastage']);
            } else {
                $txQuery->where('transaction_type', $request->tx_type);
            }
        }
        if ($request->filled('tx_product_id')) {
            $txQuery->where('product_id', $request->tx_product_id);
        }
        $transactions = $txQuery->latest('id')->take(100)->get();

        $allActive = Product::all();
        $totalCurrentStock = (float) $allActive->sum('current_stock');
        $totalPurchasedQty = (Schema::hasTable('product_purchases') ? (float) ProductPurchase::sum('quantity') : 0)
            + (float) InventoryTransaction::whereIn('transaction_type', ['purchase_inward', 'production_inward'])->whereNull('reference_type')->sum('quantity');
        $totalSoldQty = (Schema::hasTable('product_sales') ? (float) ProductSale::sum('quantity') : 0)
            + (Schema::hasTable('pos_order_items') ? (float) \App\Models\PosOrderItem::sum('quantity') : 0)
            + (float) InventoryTransaction::whereIn('transaction_type', ['sale_outward', 'wastage'])->whereNull('reference_type')->sum('quantity');
        $totalInward = max($totalPurchasedQty, $totalCurrentStock + $totalSoldQty);
        $totalValue = (float) $allActive->filter(fn($p) => (float) $p->current_stock > 0)->sum(fn($p) => (float) $p->current_stock * (float) $p->cost_price);
        $lowStockCount = $allActive->filter(fn($p) => (float) $p->current_stock <= (float) $p->min_stock_alert || (float) $p->current_stock <= 0)->count();

        return response()->json([
            'success' => true,
            'data' => [
                'products' => $products,
                'transactions' => $transactions,
                'summary' => [
                    'total_products' => $allActive->count(),
                    'total_inward' => round($totalInward, 2),
                    'total_sold' => round($totalSoldQty, 2),
                    'total_current_stock' => round($totalCurrentStock, 2),
                    'low_stock_count' => $lowStockCount,
                    'total_stock_value' => round($totalValue, 2),
                ],
                'meta' => [
                    'categories' => Category::orderBy('name')->get(),
                    'dealers' => $dealers,
                    'all_products' => Product::orderBy('name')->get(['id', 'name', 'code', 'unit', 'cost_price', 'current_stock']),
                ],
            ],
        ]);
    }

    public function inventoryStoreTransaction(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'transaction_type' => 'required|in:purchase_inward,production_inward,sale_outward,wastage,adjustment',
            'quantity' => 'required|numeric|min:0.1',
            'unit_cost' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:500',
        ]);

        $product = Product::findOrFail($validated['product_id']);
        $isInward = in_array($validated['transaction_type'], ['purchase_inward', 'production_inward']);
        if (!$isInward && $validated['transaction_type'] !== 'adjustment' && $product->current_stock < $validated['quantity']) {
            return response()->json([
                'success' => false,
                'message' => "Insufficient stock. Available: {$product->current_stock} {$product->unit}",
            ], 422);
        }

        $newStock = $isInward
            ? (float) $product->current_stock + (float) $validated['quantity']
            : (float) $product->current_stock - (float) $validated['quantity'];

        $product->update(['current_stock' => $newStock, 'in_stock' => $newStock > 0]);
        $tx = InventoryTransaction::create([
            'product_id' => $product->id,
            'transaction_type' => $validated['transaction_type'],
            'quantity' => $validated['quantity'],
            'unit_cost' => $validated['unit_cost'] ?? $product->cost_price,
            'balance_after' => $newStock,
            'recorded_by' => Auth::id(),
            'notes' => $validated['notes'] ?? null,
        ]);

        return response()->json(['success' => true, 'message' => 'Stock movement recorded.', 'data' => $tx->load(['product', 'recorder'])], 201);
    }

    public function inventoryProductDetails($id)
    {
        $product = Product::with('category')->findOrFail($id);
        $purchases = Schema::hasTable('product_purchases') ? ProductPurchase::where('product_id', $product->id)->latest()->take(5)->get() : collect([]);
        $sales = Schema::hasTable('product_sales') ? ProductSale::where('product_id', $product->id)->latest()->take(5)->get() : collect([]);
        $recentTransactions = InventoryTransaction::where('product_id', $product->id)->latest()->take(8)->get();

        $totalPurchased = Schema::hasTable('product_purchases') ? (float) ProductPurchase::where('product_id', $product->id)->sum('quantity') : 0;
        $totalPaid = Schema::hasTable('product_purchases') ? (float) ProductPurchase::where('product_id', $product->id)->sum('paid_amount') : 0;
        $farmerSold = Schema::hasTable('product_sales') ? (float) ProductSale::where('product_id', $product->id)->sum('quantity') : 0;
        $posSold = Schema::hasTable('pos_order_items') ? (float) \App\Models\PosOrderItem::where('product_id', $product->id)->sum('quantity') : 0;
        $totalSold = $farmerSold + $posSold;
        $inward = max($totalPurchased, (float) $product->current_stock + $totalSold);

        return response()->json([
            'success' => true,
            'product' => [
                'id' => $product->id,
                'name' => $product->name,
                'code' => $product->code,
                'category' => $product->category ? $product->category->name : 'Uncategorized',
                'product_for' => ucfirst($product->product_for ?? 'both'),
                'unit' => $product->unit,
                'cost_price' => (float) $product->cost_price,
                'price' => (float) $product->price,
                'current_stock' => (float) $product->current_stock,
                'min_stock_alert' => (float) $product->min_stock_alert,
                'inward_quantity' => $inward,
                'total_sold' => $totalSold,
                'farmer_sold' => $farmerSold,
                'pos_sold' => $posSold,
                'stock_value' => max(0, (float) $product->current_stock) * (float) $product->cost_price,
                'sales_value' => max(0, (float) $product->current_stock) * (float) $product->price,
                'total_paid' => $totalPaid,
            ],
            'recent_purchases' => $purchases,
            'recent_sales' => $sales,
            'recent_transactions' => $recentTransactions,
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
            $query->where(fn($q) => $q->where('name', 'like', "%{$s}%")
                ->orWhere('code', 'like', "%{$s}%")
                ->orWhere('phone', 'like', "%{$s}%")
                ->orWhere('address', 'like', "%{$s}%")
                ->orWhere('bank_name', 'like', "%{$s}%"));
        }
        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }
        $dealers = $query->latest('id')->get()->map(function ($d) {
            $d->total_purchased = $d->total_purchased;
            $d->total_paid = $d->total_paid;
            $d->dues_amount = $d->dues_amount;
            return $d;
        });
        $nextCode = sprintf('%03d', (Dealer::max('id') ?? 0) + 1);

        return response()->json([
            'success' => true,
            'data' => $dealers,
            'meta' => [
                'next_code' => $nextCode,
                'total' => Dealer::count(),
                'active' => Dealer::where('status', 'active')->count(),
            ],
        ]);
    }

    public function dealersStore(Request $request)
    {
        $validated = $request->validate([
            'code' => 'nullable|string|max:50|unique:dealers,code',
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
        if (empty($validated['code'])) {
            $validated['code'] = sprintf('%03d', (Dealer::max('id') ?? 0) + 1);
        }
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
        $search = trim((string) $request->get('search', ''));
        $date = trim((string) $request->get('date', ''));

        $dealersQuery = Dealer::with(['purchases', 'payments'])->orderBy('name');
        if ($search !== '') {
            $dealersQuery->where(fn($q) => $q->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"));
        }

        $dealers = $dealersQuery->get()->map(function ($dealer) {
            $totalAmount = (float) $dealer->purchases()->sum('total_amount');
            $payAmount = (float) $dealer->purchases()->sum('paid_amount') + (float) $dealer->payments()->sum('pay_amount');
            return [
                'dealer_id' => $dealer->id,
                'dealer_code' => $dealer->code,
                'dealer_name' => $dealer->name,
                'phone' => $dealer->phone,
                'address' => $dealer->address,
                'details' => $dealer->details,
                'bank_name' => $dealer->bank_name,
                'branch' => $dealer->branch,
                'account_number' => $dealer->account_number,
                'ifsc_code' => $dealer->ifsc_code,
                'status' => $dealer->status,
                'total_amount' => round($totalAmount, 2),
                'pay_amount' => round($payAmount, 2),
                'dues_amount' => round(max(0, $totalAmount - $payAmount), 2),
            ];
        });

        $recent = DealerPayment::with(['dealer', 'recorder'])
            ->when($request->filled('dealer_id'), fn($q) => $q->where('dealer_id', $request->dealer_id))
            ->when($date !== '', fn($q) => $q->whereDate('payment_date', $date))
            ->when($search !== '', fn($q) => $q->where(fn($sq) => $sq->where('dealer_name', 'like', "%{$search}%")->orWhere('dealer_code', 'like', "%{$search}%")))
            ->latest('payment_date')->take(50)->get();

        return response()->json([
            'success' => true,
            'data' => [
                'dealer_summary' => $dealers,
                'recent_payments' => $recent,
                'summary' => [
                    'total_purchases' => round((float) $dealers->sum('total_amount'), 2),
                    'total_paid_amount' => round((float) $dealers->sum('pay_amount'), 2),
                    'total_outstanding_dues' => round((float) $dealers->sum('dues_amount'), 2),
                ],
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

    public function dealerTransactions($dealerId)
    {
        $dealer = Dealer::findOrFail($dealerId);
        $purchases = $dealer->purchases()
            ->latest('purchase_date')
            ->take(50)
            ->get()
            ->map(function ($p) {
                return [
                    'id' => $p->id,
                    'purchase_date' => $p->purchase_date ? \Carbon\Carbon::parse($p->purchase_date)->format('Y-m-d') : '—',
                    'purchase_number' => $p->purchase_number ?? ('PUR-' . $p->id),
                    'product_name' => $p->product_name ?? '—',
                    'quantity' => $p->quantity ?? 0,
                    'unit' => $p->unit ?? '',
                    'total_amount' => round((float) ($p->total_amount ?? 0), 2),
                ];
            });

        $payments = $dealer->payments()
            ->latest('payment_date')
            ->take(50)
            ->get()
            ->map(function ($pay) {
                return [
                    'id' => $pay->id,
                    'payment_date' => $pay->payment_date ? \Carbon\Carbon::parse($pay->payment_date)->format('Y-m-d') : '—',
                    'payment_mode' => $pay->payment_mode ?? '—',
                    'comment' => $pay->comment ?? '',
                    'pay_amount' => round((float) ($pay->pay_amount ?? 0), 2),
                ];
            });

        $totalPurchased = round((float) $dealer->purchases()->sum('total_amount'), 2);
        $totalPaid = round((float) $dealer->purchases()->sum('paid_amount') + (float) $dealer->payments()->sum('pay_amount'), 2);

        return response()->json([
            'success' => true,
            'data' => [
                'dealer' => $dealer,
                'total_purchased' => $totalPurchased,
                'total_paid' => $totalPaid,
                'dues_amount' => round(max(0, $totalPurchased - $totalPaid), 2),
                'purchases' => $purchases,
                'payments' => $payments,
            ],
        ]);
    }
}
