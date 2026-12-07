<?php

namespace App\Http\Controllers\Api\Farmer;

use App\Models\FarmerAdvance;
use App\Models\FarmerDeduction;
use App\Models\FarmerInvoice;
use App\Models\FarmerLoan;
use App\Models\FarmerSettlement;
use App\Models\FarmerWalletTransaction;
use App\Models\MilkCollection;
use App\Services\FarmerAccountingService;
use App\Services\FarmerWalletService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class FarmerFinanceApiController extends BaseFarmerApiController
{
    /**
     * GET /api/v1/farmer/passbook
     */
    public function passbook(Request $request)
    {
        $farmer = $this->resolveAuthenticatedFarmer($request);
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $summary = FarmerAccountingService::getFinancialSummary($farmer);
        $passbook = FarmerAccountingService::getReconciledPassbook($farmer, $startDate, $endDate);

        return response()->json([
            'success' => true,
            'data' => [
                'financial_summary' => $summary,
                'passbook' => $passbook,
            ],
        ]);
    }

    /**
     * GET /api/v1/farmer/invoices
     */
    public function invoices(Request $request)
    {
        $farmer = $this->resolveAuthenticatedFarmer($request);

        $query = FarmerInvoice::withoutGlobalScope('dairy_scope')
            ->where('farmer_id', $farmer->id);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('start_date')) {
            $query->whereDate('period_start', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('period_end', '<=', $request->end_date);
        }

        $perPage = min(max((int) $request->input('per_page', 20), 1), 100);
        $invoices = $query->orderByDesc('period_end')->orderByDesc('id')->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $invoices,
        ]);
    }

    /**
     * GET /api/v1/farmer/invoices/{id}
     */
    public function invoiceShow(Request $request, int $id)
    {
        $farmer = $this->resolveAuthenticatedFarmer($request);

        $invoice = FarmerInvoice::withoutGlobalScope('dairy_scope')
            ->where('farmer_id', $farmer->id)
            ->find($id);

        if (!$invoice) {
            return response()->json([
                'success' => false,
                'message' => 'Invoice not found.',
            ], 404);
        }

        $collections = MilkCollection::withoutGlobalScope('dairy_scope')
            ->where('farmer_id', $farmer->id)
            ->where(function ($q) use ($invoice) {
                $q->where('farmer_invoice_id', $invoice->id)
                  ->orWhereBetween('collection_date', [$invoice->period_start, $invoice->period_end]);
            })
            ->orderBy('collection_date')
            ->orderBy('shift')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'invoice' => $invoice,
                'farmer' => $this->formatFarmerProfile($farmer),
                'collections' => $collections,
            ],
        ]);
    }

    /**
     * GET /api/v1/farmer/settlements
     */
    public function settlements(Request $request)
    {
        $farmer = $this->resolveAuthenticatedFarmer($request);

        $query = FarmerSettlement::withoutGlobalScope('dairy_scope')
            ->where('farmer_id', $farmer->id);

        if ($request->filled('start_date')) {
            $query->whereDate('period_start', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('period_end', '<=', $request->end_date);
        }

        $perPage = min(max((int) $request->input('per_page', 20), 1), 100);
        $settlements = $query->orderByDesc('settled_at')->orderByDesc('id')->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $settlements,
        ]);
    }

    /**
     * GET /api/v1/farmer/advances
     * Returns farmer advances (with repayments) and structured loans.
     */
    public function advances(Request $request)
    {
        $farmer = $this->resolveAuthenticatedFarmer($request);

        $advances = FarmerAdvance::withoutGlobalScope('dairy_scope')
            ->with(['repayments' => fn ($q) => $q->orderByDesc('repayment_date')])
            ->where('farmer_id', $farmer->id)
            ->orderByDesc('advance_date')
            ->orderByDesc('id')
            ->get();

        $loans = Schema::hasTable('farmer_loans')
            ? FarmerLoan::where('farmer_id', $farmer->id)->orderByDesc('start_date')->get()
            : collect();

        $totalTaken = round((float) $advances->sum('amount'), 2);
        $totalRepaid = round((float) $advances->sum(fn ($a) => (float) $a->paid_amount + (float) $a->deducted_amount), 2);
        $totalRemaining = round((float) $advances->where('status', '!=', 'recovered')->sum(
            fn ($a) => max(0, (float) $a->amount - (float) $a->paid_amount - (float) $a->deducted_amount)
        ), 2);

        return response()->json([
            'success' => true,
            'summary' => [
                'total_taken' => $totalTaken,
                'total_repaid' => $totalRepaid,
                'total_remaining' => $totalRemaining,
                'active_count' => $advances->where('status', '!=', 'recovered')->count(),
            ],
            'data' => [
                'advances' => $advances,
                'loans' => $loans,
            ],
        ]);
    }

    /**
     * GET /api/v1/farmer/wallet
     * Returns deduction wallet balance, category breakdown, wallet transactions, and deductions.
     */
    public function wallet(Request $request)
    {
        $farmer = $this->resolveAuthenticatedFarmer($request);

        FarmerWalletService::syncWalletFromAllSources($farmer);
        $wallet = FarmerWalletService::getOrCreateWallet($farmer);
        if ($wallet) {
            $wallet->recalculateBalance();
        }

        $transactions = $wallet
            ? FarmerWalletTransaction::where('wallet_id', $wallet->id)
                ->orderByDesc('id')
                ->take(100)
                ->get()
            : collect();

        $deductions = FarmerDeduction::withoutGlobalScope('dairy_scope')
            ->where('farmer_id', $farmer->id)
            ->orderByDesc('entry_date')
            ->orderByDesc('id')
            ->take(100)
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'wallet_balance' => round((float) ($wallet ? $wallet->balance : 0), 2),
                'category_balances' => $wallet ? $wallet->getCategoryBalances() : [],
                'transactions' => $transactions,
                'deductions' => $deductions,
            ],
        ]);
    }
}
