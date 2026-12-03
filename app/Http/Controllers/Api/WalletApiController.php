<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\DeductionCategory;
use App\Models\Farmer;
use App\Models\FarmerWallet;
use App\Models\FarmerWalletTransaction;
use App\Services\FarmerWalletService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class WalletApiController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | DEDUCTION CATEGORIES MASTER API
    |--------------------------------------------------------------------------
    */

    public function categoriesIndex(Request $request)
    {
        DeductionCategory::ensureTableExistsAndSeeded();

        $search = trim((string) $request->get('search', ''));
        $status = $request->get('status', 'all');

        $query = DeductionCategory::query();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('name_hi', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($status && $status !== 'all') {
            $query->where('status', $status);
        }

        $perPage = min(max((int) $request->get('per_page', 25), 1), 200);
        $categories = $query->latest('id')->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => 'Deduction categories fetched successfully.',
            'summary' => [
                'total' => DeductionCategory::count(),
                'active' => DeductionCategory::where('status', 'active')->count(),
                'inactive' => DeductionCategory::where('status', 'inactive')->count(),
            ],
            'data' => $categories->items(),
            'meta' => [
                'current_page' => $categories->currentPage(),
                'per_page' => $categories->perPage(),
                'total' => $categories->total(),
                'last_page' => $categories->lastPage(),
            ],
        ]);
    }

    public function categoriesStore(Request $request)
    {
        DeductionCategory::ensureTableExistsAndSeeded();

        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'name_hi' => 'nullable|string|max:150',
            'code' => 'nullable|string|max:100|unique:deduction_categories,code',
            'description' => 'nullable|string|max:500',
            'status' => 'required|in:active,inactive',
        ]);

        if (empty($validated['code'])) {
            $baseCode = Str::slug($validated['name'], '_');
            $code = $baseCode;
            $counter = 1;
            while (DeductionCategory::where('code', $code)->exists()) {
                $code = $baseCode . '_' . $counter++;
            }
            $validated['code'] = $code;
        } else {
            $validated['code'] = Str::slug($validated['code'], '_');
        }

        $validated['created_by'] = Auth::id();
        $category = DeductionCategory::create($validated);
        AuditLog::log("Added Deduction Category {$category->name} (API)", 'DeductionCategory', $category->id);

        return response()->json([
            'success' => true,
            'message' => "Deduction Category '{$category->name}' created successfully!",
            'data' => $category,
        ], 201);
    }

    public function categoriesUpdate(Request $request, $id)
    {
        DeductionCategory::ensureTableExistsAndSeeded();
        $category = DeductionCategory::find($id);
        if (!$category) {
            return response()->json(['success' => false, 'message' => 'Category not found.'], 404);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'name_hi' => 'nullable|string|max:150',
            'code' => "required|string|max:100|unique:deduction_categories,code,{$category->id}",
            'description' => 'nullable|string|max:500',
            'status' => 'required|in:active,inactive',
        ]);

        $validated['code'] = Str::slug($validated['code'], '_');
        $category->update($validated);
        AuditLog::log("Updated Deduction Category {$category->name} (API)", 'DeductionCategory', $category->id);

        return response()->json([
            'success' => true,
            'message' => "Deduction Category '{$category->name}' updated successfully!",
            'data' => $category->fresh(),
        ]);
    }

    public function categoriesDestroy($id)
    {
        DeductionCategory::ensureTableExistsAndSeeded();
        $category = DeductionCategory::find($id);
        if (!$category) {
            return response()->json(['success' => false, 'message' => 'Category not found.'], 404);
        }

        $name = $category->name;
        $category->delete();
        AuditLog::log("Deleted Deduction Category {$name} (API)", 'DeductionCategory', (int) $id);

        return response()->json([
            'success' => true,
            'message' => "Deduction Category '{$name}' deleted successfully!",
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | FARMER DEDUCTION WALLETS API
    |--------------------------------------------------------------------------
    */

    public function walletsIndex(Request $request)
    {
        if (Gate::denies('wallet.view')) {
            return response()->json(['success' => false, 'message' => 'Unauthorized access to farmer deduction wallets.'], 403);
        }

        FarmerWalletService::ensureSchemaMigrated();

        $search = trim((string) $request->get('search', ''));
        $perPage = min(max((int) $request->get('per_page', 25), 1), 200);

        $query = Farmer::where('status', 'active')->with(['wallet', 'collectionCenter']);
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('farmer_code', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        try {
            $allActive = Farmer::where('status', 'active')->get();
            foreach ($allActive as $af) {
                FarmerWalletService::syncWalletFromAllSources($af);
            }
        } catch (\Throwable $e) {}

        $farmers = $query->orderBy('farmer_code')->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => 'Farmer deduction wallets fetched successfully.',
            'summary' => [
                'total_wallets' => Farmer::where('status', 'active')->count(),
                'total_outstanding' => round((float) FarmerWallet::sum('balance'), 2),
                'farmers_with_dues' => FarmerWallet::where('balance', '>', 0)->count(),
            ],
            'available_categories' => [
                'Cattle Feed', 'Advance / Loan', 'Doctor Fee', 'Stationary',
                'Management Charges', 'Medicine', 'Store Purchase', 'Equipment',
                'General Adjustment', 'Other',
            ],
            'data' => $farmers->items(),
            'meta' => [
                'current_page' => $farmers->currentPage(),
                'per_page' => $farmers->perPage(),
                'total' => $farmers->total(),
                'last_page' => $farmers->lastPage(),
            ],
        ]);
    }

    public function walletsShow($farmerId)
    {
        $farmer = is_numeric($farmerId)
            ? Farmer::find((int) $farmerId)
            : Farmer::where('farmer_code', $farmerId)->first();

        if (!$farmer) {
            return response()->json(['success' => false, 'message' => 'Farmer not found.'], 404);
        }

        if (Gate::denies('wallet.view', $farmer)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized access to farmer deduction wallet.'], 403);
        }

        FarmerWalletService::ensureSchemaMigrated();
        FarmerWalletService::syncWalletFromAllSources($farmer);
        $summary = FarmerWalletService::getWalletSummary($farmer);
        $wallet = $summary['wallet'];

        $transactions = FarmerWalletTransaction::where('wallet_id', $wallet->id)
            ->with(['creator', 'invoice'])
            ->orderBy('id', 'desc')
            ->take(100)
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'farmer' => $farmer,
                'wallet' => $wallet,
                'category_balances' => $summary['category_balances'] ?? [],
                'transactions' => $transactions,
            ],
        ]);
    }

    public function walletsAddDeduction(Request $request, $farmerId)
    {
        if (Gate::denies('wallet.add')) {
            return response()->json(['success' => false, 'message' => 'Unauthorized to add deductions to wallet.'], 403);
        }

        $farmer = Farmer::find($farmerId);
        if (!$farmer) {
            return response()->json(['success' => false, 'message' => 'Farmer not found.'], 404);
        }

        $validated = $request->validate([
            'category' => 'required|string|max:100',
            'amount' => 'required|numeric|min:0.01',
            'remarks' => 'nullable|string|max:500',
        ]);

        $tx = FarmerWalletService::addDeduction(
            $farmer,
            $validated['category'],
            (float) $validated['amount'],
            'manual_wallet',
            null,
            $validated['remarks'] ?? null,
            Auth::id()
        );

        AuditLog::log('Added Wallet Deduction (API)', 'FarmerWallet', $tx->wallet_id, [
            'farmer' => $farmer->name,
            'category' => $validated['category'],
            'amount' => $validated['amount'],
        ]);

        return response()->json([
            'success' => true,
            'message' => '₹' . number_format((float) $validated['amount'], 2) . ' added to farmer deduction wallet.',
            'data' => $tx,
        ], 201);
    }

    public function walletsAdjust(Request $request, $farmerId)
    {
        if (Gate::denies('wallet.edit')) {
            return response()->json(['success' => false, 'message' => 'Unauthorized to adjust wallet balance.'], 403);
        }

        $farmer = Farmer::find($farmerId);
        if (!$farmer) {
            return response()->json(['success' => false, 'message' => 'Farmer not found.'], 404);
        }

        $validated = $request->validate([
            'action_type' => 'required|in:credit,debit,reversal',
            'category' => 'required|string|max:100',
            'amount' => 'required|numeric|min:0.01',
            'remarks' => 'required|string|max:500',
        ]);

        $tx = FarmerWalletService::manualAdjust(
            $farmer,
            $validated['action_type'],
            $validated['category'],
            (float) $validated['amount'],
            $validated['remarks'],
            Auth::id()
        );

        AuditLog::log('Adjusted Farmer Wallet (API)', 'FarmerWallet', $tx->wallet_id, $validated);

        return response()->json([
            'success' => true,
            'message' => 'Farmer deduction wallet adjusted successfully.',
            'data' => $tx,
        ]);
    }

    public function walletsRecalculate($farmerId)
    {
        if (Gate::denies('wallet.edit')) {
            return response()->json(['success' => false, 'message' => 'Unauthorized to recalculate wallet.'], 403);
        }

        $farmer = Farmer::find($farmerId);
        if (!$farmer) {
            return response()->json(['success' => false, 'message' => 'Farmer not found.'], 404);
        }

        $wallet = FarmerWalletService::getOrCreateWallet($farmer);
        $balance = $wallet->recalculateBalance();

        return response()->json([
            'success' => true,
            'message' => 'Wallet balance recalculated: ₹' . number_format($balance, 2),
            'balance' => $balance,
        ]);
    }
}
