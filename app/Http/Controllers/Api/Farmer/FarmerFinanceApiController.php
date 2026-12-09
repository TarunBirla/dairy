<?php

namespace App\Http\Controllers\Api\Farmer;

use App\Models\Dairy;
use App\Models\FarmerAdvance;
use App\Models\FarmerDeduction;
use App\Models\FarmerInvoice;
use App\Models\FarmerLoan;
use App\Models\FarmerSettlement;
use App\Models\FarmerWalletTransaction;
use App\Models\MilkCollection;
use App\Models\SystemSetting;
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

        $catBreakdown = method_exists($invoice, 'getCategoryDeductionsBreakdown')
            ? $invoice->getCategoryDeductionsBreakdown()
            : [];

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

            $isDeposit = str_contains($cLower, 'grocery')
                || str_contains($cLower, 'tds')
                || str_contains($cLower, 'deposit')
                || str_contains($cLower, 'anamat');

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
                $isDebt = $orig > 0
                    || str_contains($cLower, 'advance')
                    || str_contains($cLower, 'loan')
                    || str_contains($cLower, 'feed')
                    || str_contains($cLower, 'food')
                    || $isWallet;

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

        if ((float) ($farmer->anamat ?? 0) > 0 && !collect($deductionRows)->contains(fn ($r) => str_contains(strtolower($r['type']), 'anamat'))) {
            $anamatVal = (float) $farmer->anamat;
            $deductionRows[] = [
                'type' => 'Deposit / Anamat',
                'total_balance' => number_format($anamatVal, 2),
                'deduction' => '0.00',
                'balance' => '-',
                'deposit' => number_format($anamatVal, 2),
            ];
            $totalDeposits += $anamatVal;
        }

        $dairy = $farmer->dairy ?? ($farmer->dairy_id ? Dairy::find($farmer->dairy_id) : null);
        $billingInfoRaw = [];
        try {
            $setting = SystemSetting::where('dairy_id', $farmer->dairy_id)
                ->where('key', 'center_billing_info')
                ->first();
            $billingInfoRaw = $setting ? (json_decode($setting->value ?? '{}', true) ?: []) : [];
        } catch (\Throwable $e) {}

        $dairyName = $billingInfoRaw['name'] ?? ($dairy?->name ?? 'SmartDairyWala');
        $dairyAddress = $billingInfoRaw['address'] ?? trim(implode(', ', array_filter([$dairy?->address, $dairy?->city, $dairy?->state]))) ?: '-';
        $dairyPhone = $billingInfoRaw['phone'] ?? ($dairy?->phone ?? '-');
        $contactPerson = $dairy?->owner_name ?? $dairyName;

        return response()->json([
            'success' => true,
            'data' => [
                'invoice' => $invoice,
                'farmer' => $this->formatFarmerProfile($farmer),
                'collections' => $collections,
                'deductions_breakdown' => $catBreakdown,
                'print_meta' => [
                    'dairy_name' => $dairyName,
                    'dairy_address' => $dairyAddress,
                    'dairy_phone' => $dairyPhone,
                    'contact_person' => $contactPerson,
                    'deduction_rows' => $deductionRows,
                    'total_remaining_debt' => round($totalRemainingDebt, 2),
                    'total_deposits' => round($totalDeposits, 2),
                ],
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

        $txQuery = $wallet
            ? FarmerWalletTransaction::where('wallet_id', $wallet->id)
            : null;
        if ($txQuery) {
            if ($request->filled('start_date')) {
                $txQuery->whereDate('created_at', '>=', $request->start_date);
            }
            if ($request->filled('end_date')) {
                $txQuery->whereDate('created_at', '<=', $request->end_date);
            }
        }
        $transactions = $txQuery
            ? $txQuery->orderByDesc('id')->take(100)->get()
            : collect();

        $dedQuery = FarmerDeduction::withoutGlobalScope('dairy_scope')
            ->where('farmer_id', $farmer->id);
        if ($request->filled('start_date')) {
            $dedQuery->whereDate('entry_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $dedQuery->whereDate('entry_date', '<=', $request->end_date);
        }
        $deductions = $dedQuery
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
