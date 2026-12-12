<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use App\Models\Farmer;
use App\Models\FarmerInvoice;
use App\Models\MilkCollection;
use App\Models\FarmerDeduction;
use App\Models\FarmerAdvance;
use App\Models\AuditLog;
use Carbon\Carbon;

class FarmerInvoiceController extends Controller
{
    public function __construct()
    {
        $this->ensureTableExists();
    }

    /**
     * Resiliently ensure farmer_invoices table exists on the database
     * and clean up any duplicate constructor-seeded sample advances.
     */
    private function ensureTableExists(): void
    {
        try {
            if (!Schema::hasTable('farmer_invoices')) {
                Schema::create('farmer_invoices', function (Blueprint $table) {
                    $table->id();
                    $table->string('invoice_number')->unique();
                    $table->foreignId('farmer_id')->constrained('farmers')->cascadeOnDelete();
                    $table->date('period_start');
                    $table->date('period_end');
                    $table->decimal('total_quantity', 10, 2)->default(0.00);
                    $table->decimal('milk_amount', 10, 2)->default(0.00);
                    $table->decimal('stationary_deduction', 10, 2)->default(0.00);
                    $table->decimal('feed_deduction', 10, 2)->default(0.00);
                    $table->decimal('advance_deduction', 10, 2)->default(0.00);
                    $table->decimal('other_deduction', 10, 2)->default(0.00);
                    $table->decimal('total_deduction', 10, 2)->default(0.00);
                    $table->decimal('other_credit', 10, 2)->default(0.00);
                    $table->decimal('transport_credit', 10, 2)->default(0.00);
                    $table->decimal('subsidy_credit', 10, 2)->default(0.00);
                    $table->decimal('incentive_credit', 10, 2)->default(0.00);
                    $table->decimal('total_credit', 10, 2)->default(0.00);
                    $table->decimal('total_amount', 10, 2)->default(0.00);
                    $table->decimal('round_off', 10, 2)->default(0.00);
                    $table->decimal('previous_balance', 10, 2)->default(0.00);
                    $table->decimal('net_payment', 10, 2)->default(0.00);
                    $table->string('status')->default('pending');
                    $table->boolean('is_edited')->default(false);
                    $table->string('payment_mode')->nullable()->default('Bank Transfer');
                    $table->string('payment_reference')->nullable();
                    $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                    $table->timestamps();
                });
            } else {
                $newCols = [
                    'other_credit' => "ALTER TABLE `farmer_invoices` ADD COLUMN `other_credit` DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER `total_deduction`",
                    'transport_credit' => "ALTER TABLE `farmer_invoices` ADD COLUMN `transport_credit` DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER `other_credit`",
                    'subsidy_credit' => "ALTER TABLE `farmer_invoices` ADD COLUMN `subsidy_credit` DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER `transport_credit`",
                    'incentive_credit' => "ALTER TABLE `farmer_invoices` ADD COLUMN `incentive_credit` DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER `subsidy_credit`",
                    'round_off' => "ALTER TABLE `farmer_invoices` ADD COLUMN `round_off` DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER `total_amount`",
                    'is_edited' => "ALTER TABLE `farmer_invoices` ADD COLUMN `is_edited` TINYINT(1) NOT NULL DEFAULT 0 AFTER `status`",
                    'deductions_breakdown' => "ALTER TABLE `farmer_invoices` ADD COLUMN `deductions_breakdown` LONGTEXT NULL AFTER `other_deduction`",
                ];
                foreach ($newCols as $col => $sql) {
                    if (!Schema::hasColumn('farmer_invoices', $col)) {
                        try {
                            \DB::statement($sql);
                        } catch (\Throwable $ex) {}
                    }
                }
            }

            if (Schema::hasTable('farmer_advances')) {
                $seededPurposes = [
                    '-PAID BY DR',
                    'Emergency Advance',
                    'Cattle Feed loan',
                    'Seasonal Festival Advance',
                    'Full Cleared Loan',
                ];
                \DB::table('farmer_advances')
                    ->whereIn('voucher_no', ['001', '002', '003', '004', '005'])
                    ->whereIn('purpose', $seededPurposes)
                    ->delete();
            }

            // Auto-consolidate any duplicate farmer accounts (same phone/name)
            Farmer::consolidateDuplicateFarmers();

            // Clean up empty unedited pending invoices where no milk was supplied
            FarmerInvoice::where('status', 'pending')
                ->where('is_edited', false)
                ->where('total_quantity', '<=', 0)
                ->delete();
        } catch (\Throwable $e) {
            // Ignore in constructor
        }
    }

    /**
     * Calculate accurate period billing figures for a farmer.
     */
    private function calculateInvoiceMetrics(int $farmerId, string $startDate, string $endDate, ?int $currentInvoiceId = null): array
    {
        $farmer = Farmer::find($farmerId);

        // 1. Identify date ranges covered by other finalized/settled invoices to prevent duplicate milk billing
        $settledRanges = FarmerInvoice::where('farmer_id', $farmerId)
            ->where(function ($q) use ($currentInvoiceId) {
                $q->whereIn('status', ['settled', 'paid', 'generated']);
                if ($currentInvoiceId) {
                    $q->where('id', '!=', $currentInvoiceId);
                }
            })
            ->get(['id', 'period_start', 'period_end']);

        $collectionsQuery = MilkCollection::where('farmer_id', $farmerId)
            ->whereBetween('collection_date', [$startDate, $endDate]);

        if (Schema::hasColumn('milk_collections', 'farmer_invoice_id')) {
            $collectionsQuery->where(function ($q) use ($currentInvoiceId) {
                $q->whereNull('farmer_invoice_id');
                if ($currentInvoiceId) {
                    $q->orWhere('farmer_invoice_id', $currentInvoiceId);
                }
            });
        }

        $allCols = $collectionsQuery->get();

        // Strictly filter out collections already covered in another invoice period
        $collections = $allCols->filter(function ($c) use ($settledRanges) {
            $colDate = $c->collection_date ? $c->collection_date->format('Y-m-d') : $c->created_at->format('Y-m-d');
            foreach ($settledRanges as $inv) {
                $pStart = $inv->period_start instanceof Carbon ? $inv->period_start->format('Y-m-d') : $inv->period_start;
                $pEnd = $inv->period_end instanceof Carbon ? $inv->period_end->format('Y-m-d') : $inv->period_end;
                if ($colDate >= $pStart && $colDate <= $pEnd) {
                    return false;
                }
            }
            return true;
        });

        $totalQuantity = round((float) $collections->sum('quantity_liters'), 2);
        // Pure milk gross amount: Quantity * Rate
        $milkAmount = round((float) $collections->sum(function ($c) {
            $gross = (float) $c->gross_amount;
            if ($gross > 0) {
                return $gross;
            }
            $rate = (float) ($c->applied_rate ?: $c->calculated_rate ?: 0);
            return round((float) $c->quantity_liters * $rate, 2);
        }), 2);

        $feedDeduction = 0.00;
        $stationaryDeduction = 0.00;
        $advanceFromDeductions = 0.00;
        $otherCredit = 0.00;
        $transportCredit = 0.00;
        $subsidyCredit = 0.00;
        $incentiveCredit = 0.00;

        if (Schema::hasTable('farmer_deductions')) {
            $deductions = FarmerDeduction::where('farmer_id', $farmerId)
                ->whereBetween('entry_date', [$startDate, $endDate])
                ->get();

            $given = $deductions->where('transaction_type', 'given');
            $productTypes = ['cattle_feed', 'store_purchase', 'ghee_butter', 'product', 'feed', 'food'];
            $feedDeduction = round((float) $given->whereIn('deduction_type', $productTypes)->sum('amount'), 2);
            $storePurchasesDue = 0.00;
            $advanceFromDeductions = round((float) $given->where('deduction_type', 'advance_recovery')->sum('amount'), 2);
            $stationaryDeduction = round((float) $given->where('deduction_type', 'stationary')->sum('amount'), 2);
            $doctorFeeDeduction = round((float) $given->where('deduction_type', 'doctor_fee')->sum('amount'), 2);
            $otherDedsByType = $given->whereNotIn('deduction_type', array_merge($productTypes, ['advance_recovery', 'stationary', 'doctor_fee']))->groupBy('deduction_type');

            // Only manual external received credits, exclude invoice recovered deductions
            $otherCredit = round((float) $deductions->where('transaction_type', 'received')
                ->filter(function ($d) {
                    $c = strtolower($d->comments ?? '');
                    return !str_contains($c, 'recovered in invoice') && !str_contains($c, 'invoice #');
                })
                ->sum('amount'), 2);
        }

        // Dynamically wire Addition Types configured in Center Information (All Farmers + Farmer Wise)
        try {
            $charges = \App\Services\CenterAdditionDeductionService::calculateForCollection($farmer, $totalQuantity, $milkAmount);
            foreach ($charges['additions'] as $add) {
                $name = strtolower($add['name'] ?? '');
                $amt = (float) ($add['amount'] ?? 0);
                if ($amt <= 0) continue;
                if (str_contains($name, 'transport')) {
                    $transportCredit += $amt;
                } elseif (str_contains($name, 'subsidy')) {
                    $subsidyCredit += $amt;
                } elseif (str_contains($name, 'incentive')) {
                    $incentiveCredit += $amt;
                } else {
                    $otherCredit += $amt;
                }
            }

            // Per-Invoice additions configured in Center Information (e.g. Commission In Percent/Invoice)
            $invAdds = \App\Services\CenterAdditionDeductionService::getInvoiceAdditions($farmer, $totalQuantity, $milkAmount);
            foreach ($invAdds['items'] as $ia) {
                $name = strtolower($ia['name'] ?? '');
                $amt = (float) ($ia['amount'] ?? 0);
                if (str_contains($name, 'transport')) {
                    $transportCredit += $amt;
                } elseif (str_contains($name, 'subsidy')) {
                    $subsidyCredit += $amt;
                } elseif (str_contains($name, 'incentive')) {
                    $incentiveCredit += $amt;
                } else {
                    $otherCredit += $amt;
                }
            }
        } catch (\Throwable $e) {}

        // Include unpaid product purchases (ProductSale) in feedDeduction
        if (Schema::hasTable('product_sales')) {
            $farmerCode = $farmer ? $farmer->farmer_code : null;
            $unpaidSalesDue = (float) \App\Models\ProductSale::where(function ($q) use ($farmerId, $farmerCode) {
                    $q->where('farmer_id', $farmerId);
                    if (!empty($farmerCode)) {
                        $q->orWhere('farmer_code', $farmerCode);
                    }
                })
                ->whereBetween('sale_date', [$startDate, $endDate])
                ->sum('remaining_amount');
            $feedDeduction = round($feedDeduction + $unpaidSalesDue, 2);
        }

        $advanceFromLoans = 0.00;
        $totalLoanPrincipal = 0.00;
        if (Schema::hasTable('farmer_advances')) {
            $advances = FarmerAdvance::where('farmer_id', $farmerId)
                ->where('status', '!=', 'recovered')
                ->get();

            $totalLoanPrincipal = round((float) $advances->sum(function ($adv) {
                return (float) $adv->principal_balance;
            }), 2);

            // Installment preference
            $instType = $farmer ? $farmer->getInstallmentDeductionType() : 'Auto';
            $instAmount = $farmer ? (float) $farmer->getInstallmentAmount() : 0.0;

            if ($instType === 'DeductionOff') {
                $advanceFromLoans = 0.00;
            } elseif ($instType === 'Fixed' && $instAmount > 0) {
                $advanceFromLoans = min($instAmount, $totalLoanPrincipal);
            } else {
                // Auto: full outstanding or up to milk amount
                $advanceFromLoans = $totalLoanPrincipal;
            }
        }

        $advanceDeduction = round($advanceFromLoans + $advanceFromDeductions, 2);

        // Per-Invoice deductions configured in Center Information (e.g. Stationary 10/Invoice, Management Charges C 100/Invoice)
        $invoiceDeductionsTotal = 0.00;
        $invoiceDeductionItems = [];
        try {
            $invDeds = \App\Services\CenterAdditionDeductionService::getInvoiceDeductions($farmer, $totalQuantity, $milkAmount);
            foreach ($invDeds['items'] as $idi) {
                if (str_contains(strtolower((string) ($idi['name'] ?? '')), 'stationary')) {
                    $stationaryDeduction = round($stationaryDeduction + (float) ($idi['amount'] ?? 0), 2);
                    continue;
                }
                $invoiceDeductionItems[] = $idi;
                $invoiceDeductionsTotal += (float) ($idi['amount'] ?? 0);
            }
        } catch (\Throwable $e) {}

        $otherDeduction = round($invoiceDeductionsTotal, 2);

        // 1. Total Product Deductions (Only actual cattle feed, store sales, store purchases)
        $totalProductDue = round((float) $feedDeduction + (float) $storePurchasesDue, 2);

        // Compile category-wise deductions breakdown matching User Request:
        // Product, Stationary, Doctor Fee, Advance / Loan, Management Charges C
        $deductionsBreakdown = [];

        // 1. Product (Only if actual product/feed purchases exist!)
        if ($totalProductDue > 0) {
            $deductionsBreakdown[] = [
                'key' => 'product',
                'name' => 'Product',
                'category' => 'Product',
                'original_balance' => $totalProductDue,
                'deducted_amount' => $totalProductDue,
                'remaining_balance' => 0.00,
                'is_wallet' => false,
                'is_editable' => true,
            ];
        }

        // 2. Stationary (Only if stationary deduction exists)
        if ($stationaryDeduction > 0) {
            $deductionsBreakdown[] = [
                'key' => 'stationary',
                'name' => 'Stationary',
                'category' => 'Stationary',
                'original_balance' => $stationaryDeduction,
                'deducted_amount' => $stationaryDeduction,
                'remaining_balance' => 0.00,
                'is_wallet' => false,
                'is_editable' => true,
            ];
        }

        // 3. Doctor Fee (Only if doctor fee deduction exists)
        if ($doctorFeeDeduction > 0) {
            $deductionsBreakdown[] = [
                'key' => 'doctor_fee',
                'name' => 'Doctor Fee',
                'category' => 'Doctor Fee',
                'original_balance' => $doctorFeeDeduction,
                'deducted_amount' => $doctorFeeDeduction,
                'remaining_balance' => 0.00,
                'is_wallet' => false,
                'is_editable' => true,
            ];
        }

        // 4. Other specific deduction types (Medicine, Equipment, etc.)
        if (!empty($otherDedsByType)) {
            foreach ($otherDedsByType as $dType => $dItems) {
                $dSum = round((float) $dItems->sum('amount'), 2);
                if ($dSum <= 0) continue;
                $label = ucfirst(str_replace('_', ' ', $dType));
                $deductionsBreakdown[] = [
                    'key' => 'ded_' . $dType,
                    'name' => $label,
                    'category' => $label,
                    'original_balance' => $dSum,
                    'deducted_amount' => $dSum,
                    'remaining_balance' => 0.00,
                    'is_wallet' => false,
                    'is_editable' => true,
                ];
            }
        }

        // 5. Advance / Loan
        if ($advanceDeduction > 0 || $totalLoanPrincipal > 0) {
            $origAdv = max($totalLoanPrincipal, $advanceDeduction);
            $instType = method_exists($farmer, 'getInstallmentDeductionType') ? $farmer->getInstallmentDeductionType() : 'Auto';
            $instAmt = method_exists($farmer, 'getInstallmentAmount') ? $farmer->getInstallmentAmount() : 0.0;
            if ($instType === 'DeductionOff') {
                $targetAdv = 0.00;
            } elseif ($instType === 'Fixed' && $instAmt > 0) {
                $targetAdv = min($instAmt, $origAdv);
            } else {
                $targetAdv = min($origAdv, $advanceDeduction ?: $origAdv);
            }
            $dedAdv = min($targetAdv, $origAdv);
            $remAdv = max(0, $origAdv - $dedAdv);
            $deductionsBreakdown[] = [
                'key' => 'advance',
                'name' => 'Advance / Loan',
                'category' => 'Advance',
                'original_balance' => $origAdv,
                'deducted_amount' => $dedAdv,
                'remaining_balance' => $remAdv,
                'is_wallet' => false,
                'is_editable' => true,
            ];
        }

        // 6. Management Charges C & Per-Invoice Fixed Dairy Charges
        foreach ($invoiceDeductionItems as $idi) {
            $deductionsBreakdown[] = [
                'key' => \Illuminate\Support\Str::slug($idi['name'], '_'),
                'name' => $idi['name'],
                'category' => $idi['category'],
                'original_balance' => $idi['original_balance'],
                'deducted_amount' => $idi['deducted_amount'],
                'remaining_balance' => $idi['remaining_balance'],
                'is_wallet' => false,
                'is_editable' => false,
            ];
        }

        // Include any outstanding Deduction Wallet categories / balance
        $walletOutstanding = 0.00;
        try {
            \App\Services\FarmerWalletService::cleanupDuplicateFeedTransactions($farmerId);
            $wallet = \App\Services\FarmerWalletService::getOrCreateWallet($farmerId);
            $catBals = $wallet->getCategoryBalances();

            $isProductCategory = function (string $cat): bool {
                $c = strtolower(str_replace(['_', '-'], ' ', $cat));
                $productTerms = ['product', 'feed', 'food', 'cattle', 'ghee', 'butter', 'store', 'pashu', 'khad', 'khal', 'churi', 'mineral', 'silage'];
                foreach ($productTerms as $term) {
                    if (str_contains($c, $term)) {
                        return true;
                    }
                }
                return false;
            };

            $hasProductBreakdown = collect($deductionsBreakdown)->contains(function ($item) {
                return ($item['key'] ?? '') === 'product' || strtolower($item['name'] ?? '') === 'product' || strtolower($item['category'] ?? '') === 'product';
            });
            $hasAdvanceBreakdown = collect($deductionsBreakdown)->contains(function ($item) {
                return ($item['key'] ?? '') === 'advance' || str_contains(strtolower($item['name'] ?? ''), 'advance') || str_contains(strtolower($item['category'] ?? ''), 'advance');
            });
            $hasStationaryBreakdown = collect($deductionsBreakdown)->contains(function ($item) {
                return ($item['key'] ?? '') === 'stationary' || str_contains(strtolower($item['name'] ?? ''), 'stationary');
            });

            foreach ($catBals as $catName => $catBal) {
                $catBal = (float) $catBal;
                if ($catBal <= 0) continue;
                $catLower = strtolower($catName);

                $alreadyCovered = false;
                if ((str_contains($catLower, 'advance') || str_contains($catLower, 'loan')) && ($hasAdvanceBreakdown || $advanceDeduction > 0 || $totalLoanPrincipal > 0)) {
                    $alreadyCovered = true;
                } elseif ($isProductCategory($catName) && ($hasProductBreakdown || $totalProductDue > 0 || $feedDeduction > 0)) {
                    $alreadyCovered = true;
                } elseif (str_contains($catLower, 'stationary') && ($hasStationaryBreakdown || $stationaryDeduction > 0)) {
                    $alreadyCovered = true;
                } else {
                    $cSlug = \Illuminate\Support\Str::slug($catName, '_');
                    $alreadyCovered = collect($deductionsBreakdown)->contains(function ($item) use ($cSlug, $catLower) {
                        return ($item['key'] ?? '') === $cSlug 
                            || ($item['key'] ?? '') === 'wallet_' . $cSlug
                            || ($item['key'] ?? '') === 'ded_' . $cSlug 
                            || strtolower($item['name'] ?? '') === $catLower 
                            || strtolower($item['category'] ?? '') === $catLower;
                    });
                }

                if (!$alreadyCovered) {
                    if ($isProductCategory($catName)) {
                        $prodIndex = null;
                        foreach ($deductionsBreakdown as $pIdx => $pItem) {
                            if (($pItem['key'] ?? '') === 'product' || strtolower($pItem['name'] ?? '') === 'product') {
                                $prodIndex = $pIdx;
                                break;
                            }
                        }
                        if ($prodIndex !== null) {
                            $deductionsBreakdown[$prodIndex]['original_balance'] += $catBal;
                            $deductionsBreakdown[$prodIndex]['deducted_amount'] += $catBal;
                        } else {
                            $deductionsBreakdown[] = [
                                'key' => 'product',
                                'name' => 'Product',
                                'category' => 'Product',
                                'original_balance' => $catBal,
                                'deducted_amount' => $catBal,
                                'remaining_balance' => 0.00,
                                'is_wallet' => true,
                                'is_editable' => true,
                            ];
                            $hasProductBreakdown = true;
                        }
                        $walletOutstanding += $catBal;
                        continue;
                    }

                    // Check if this category is Advance / Loan and farmer has installment preference
                    $defaultDed = $catBal;
                    if (str_contains($catLower, 'advance') || str_contains($catLower, 'loan')) {
                        $instType = method_exists($farmer, 'getInstallmentDeductionType') ? $farmer->getInstallmentDeductionType() : 'Auto';
                        $instAmt = method_exists($farmer, 'getInstallmentAmount') ? $farmer->getInstallmentAmount() : 0.0;
                        if ($instType === 'DeductionOff') {
                            $defaultDed = 0.00;
                        } elseif ($instType === 'Fixed' && $instAmt > 0) {
                            $defaultDed = min($instAmt, $catBal);
                        }
                    }

                    $deductionsBreakdown[] = [
                        'key' => 'wallet_' . \Illuminate\Support\Str::slug($catName, '_'),
                        'name' => $catName,
                        'category' => $catName,
                        'original_balance' => $catBal,
                        'deducted_amount' => $defaultDed,
                        'remaining_balance' => max(0, $catBal - $defaultDed),
                        'is_wallet' => true,
                        'is_editable' => true,
                    ];
                    $walletOutstanding += $catBal;
                }
            }
        } catch (\Throwable $e) {}

        $totalCredit = round($otherCredit + $transportCredit + $subsidyCredit + $incentiveCredit, 2);
        // Total Amount = Total Credit (B) + Milk Amount (C)
        $totalAmount = round($totalCredit + $milkAmount, 2);

        // Cap deductions: a farmer's deductions in an invoice cannot exceed total earnings ($totalAmount)
        $availableDeductionPool = $totalAmount;
        $totalDeductionApplied = 0.0;
        $totalRemainingBalance = 0.0;

        // Pass 1: Fixed dairy charges (non-editable, e.g. Management Charges)
        foreach ($deductionsBreakdown as &$item) {
            $origBal = (float) ($item['original_balance'] ?? 0);
            $isFixed = empty($item['is_editable']);
            if ($isFixed) {
                $ded = round(min($origBal, $availableDeductionPool), 2);
                $rem = round(max(0, $origBal - $ded), 2);
                $item['deducted_amount'] = $ded;
                $item['remaining_balance'] = $rem;
                $availableDeductionPool = max(0, $availableDeductionPool - $ded);
                $totalDeductionApplied += $ded;
                $totalRemainingBalance += $rem;
            }
        }
        unset($item);

        // Pass 2: Variable/wallet deductions (Advance, Feed, Stationary, etc.)
        foreach ($deductionsBreakdown as &$item) {
            $origBal = (float) ($item['original_balance'] ?? 0);
            $targetDed = (float) ($item['deducted_amount'] ?? $origBal);
            $isFixed = empty($item['is_editable']);
            if (!$isFixed) {
                $ded = round(min($targetDed, $availableDeductionPool), 2);
                $rem = round(max(0, $origBal - $ded), 2);
                $item['deducted_amount'] = $ded;
                $item['remaining_balance'] = $rem;
                $availableDeductionPool = max(0, $availableDeductionPool - $ded);
                $totalDeductionApplied += $ded;
                $totalRemainingBalance += $rem;
            }
        }
        unset($item);

        $totalDeduction = round($totalDeductionApplied, 2);
        $previousBalance = round($totalRemainingBalance, 2);

        // Payment (B+C-A) = Net payable amount
        $rawPayable = round(max(0, $totalAmount - $totalDeduction), 2);
        $roundOff = 0.00;
        $netPayment = $rawPayable;

        return [
            'total_quantity' => $totalQuantity,
            'milk_amount' => $milkAmount,
            'stationary_deduction' => $stationaryDeduction,
            'feed_deduction' => $feedDeduction,
            'advance_deduction' => $advanceDeduction,
            'other_deduction' => $otherDeduction,
            'deductions_breakdown' => $deductionsBreakdown,
            'total_deduction' => $totalDeduction,
            'other_credit' => $otherCredit,
            'transport_credit' => $transportCredit,
            'subsidy_credit' => $subsidyCredit,
            'incentive_credit' => $incentiveCredit,
            'total_credit' => $totalCredit,
            'total_amount' => $totalAmount,
            'round_off' => $roundOff,
            'previous_balance' => $previousBalance,
            'closing_wallet_balance' => $previousBalance,
            'net_payment' => $netPayment,
        ];
    }

    /**
     * Synchronize a FarmerInvoice record with live collections, deductions, and advances
     * ONLY if it has not been manually edited/verified by admin.
     */
    private function syncInvoice(FarmerInvoice $invoice): FarmerInvoice
    {
        if ($invoice->is_edited) {
            return $invoice;
        }

        $start = $invoice->period_start instanceof Carbon
            ? $invoice->period_start->format('Y-m-d')
            : Carbon::parse($invoice->period_start)->format('Y-m-d');
        $end = $invoice->period_end instanceof Carbon
            ? $invoice->period_end->format('Y-m-d')
            : Carbon::parse($invoice->period_end)->format('Y-m-d');

        $metrics = $this->calculateInvoiceMetrics((int) $invoice->farmer_id, $start, $end, $invoice->id);

        $needsUpdate = false;
        foreach ($metrics as $key => $val) {
            if (round((float) ($invoice->{$key} ?? 0), 2) !== round((float) $val, 2)) {
                $needsUpdate = true;
                break;
            }
        }

        if ($needsUpdate) {
            $invoice->update($metrics);
        }

        if ($invoice->status === 'pending') {
            $invoice->deductions_breakdown = $metrics['deductions_breakdown'];
            $invoice->save();
            try {
                $wallet = \App\Services\FarmerWalletService::getOrCreateWallet($invoice->farmer_id);
                $wallet->recalculateBalance();
                $invoice->update(['closing_wallet_balance' => (float) $wallet->balance]);
            } catch (\Throwable $e) {}
        }

        return $invoice;
    }

    /**
     * Force-recalculate a pending invoice's milk totals after inline collection edits/adds.
     */
    public function syncCollections(FarmerInvoice $invoice)
    {
        if ($invoice->status !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'Only pending invoices can be updated.',
            ], 422);
        }

        $start = $invoice->period_start instanceof Carbon
            ? $invoice->period_start->format('Y-m-d')
            : Carbon::parse($invoice->period_start)->format('Y-m-d');
        $end = $invoice->period_end instanceof Carbon
            ? $invoice->period_end->format('Y-m-d')
            : Carbon::parse($invoice->period_end)->format('Y-m-d');

        $metrics = $this->calculateInvoiceMetrics((int) $invoice->farmer_id, $start, $end, $invoice->id);

        if (!$invoice->is_edited) {
            $invoice->update($metrics);
        } else {
            $milkAmount = round((float) ($metrics['milk_amount'] ?? 0), 2);
            $totalCredit = round((float) ($invoice->total_credit ?? 0), 2);
            $totalAmount = round($milkAmount + $totalCredit, 2);
            $totalDeduction = round((float) ($invoice->total_deduction ?? 0), 2);
            $netPayment = round($totalAmount - $totalDeduction, 2);

            $invoice->update([
                'total_quantity' => round((float) ($metrics['total_quantity'] ?? 0), 2),
                'milk_amount' => $milkAmount,
                'total_amount' => $totalAmount,
                'net_payment' => $netPayment,
            ]);
        }

        $invoice->refresh();

        return response()->json([
            'success' => true,
            'invoice' => [
                'id' => $invoice->id,
                'total_quantity' => round((float) $invoice->total_quantity, 2),
                'milk_amount' => round((float) $invoice->milk_amount, 2),
                'total_amount' => round((float) $invoice->total_amount, 2),
                'net_payment' => round((float) $invoice->net_payment, 2),
            ],
        ]);
    }

    /**
     * Display Farmer Invoice Listing with Pending Invoices & Generated Invoices Tabs
     */
    public function index(Request $request)
    {
        $startDate = $request->get('start_date', Carbon::now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::today()->format('Y-m-d'));
        $farmerSearch = $request->get('farmer_search');
        $invoiceSearch = $request->get('invoice_search');
        $perPage = (int) $request->get('per_page', 50);

        // Auto-consolidate duplicate farmer records (same phone/name)
        Farmer::consolidateDuplicateFarmers();

        // Clean up unedited draft pending invoices that have 0 milk quantity
        FarmerInvoice::where('status', 'pending')
            ->where('is_edited', false)
            ->where('total_quantity', '<=', 0)
            ->delete();

        // Consolidate duplicate pending draft invoices for the same farmer into ONE master invoice
        try {
            $pendingFarmerIds = FarmerInvoice::where('status', 'pending')
                ->distinct()
                ->pluck('farmer_id');

            foreach ($pendingFarmerIds as $fId) {
                $farmerPendingInvs = FarmerInvoice::where('farmer_id', $fId)
                    ->where('status', 'pending')
                    ->orderBy('id', 'desc')
                    ->get();

                if ($farmerPendingInvs->count() > 1) {
                    $masterInv = $farmerPendingInvs->first();
                    $extraInvs = $farmerPendingInvs->slice(1);

                    // Reassign all collections attached to any pending draft to the master invoice
                    if (Schema::hasColumn('milk_collections', 'farmer_invoice_id')) {
                        MilkCollection::whereIn('farmer_invoice_id', $farmerPendingInvs->pluck('id'))
                            ->update(['farmer_invoice_id' => $masterInv->id, 'payment_status' => 'invoiced']);
                    }

                    // Delete extra pending invoices
                    FarmerInvoice::whereIn('id', $extraInvs->pluck('id'))->delete();

                    // Expand master invoice date range to encompass all collections
                    $earliestStart = $farmerPendingInvs->min('period_start');
                    $latestEnd = $farmerPendingInvs->max('period_end');
                    $masterInv->update([
                        'period_start' => $earliestStart,
                        'period_end' => $latestEnd,
                    ]);

                    // Re-sync master invoice metrics with all combined collections
                    $this->syncInvoice($masterInv);
                }
            }
        } catch (\Throwable $e) {}

        $baseQuery = FarmerInvoice::with('farmer');

        if ($startDate && $endDate) {
            $baseQuery->whereDate('period_start', '>=', $startDate)
                      ->whereDate('period_end', '<=', $endDate);
        }

        if (!empty($farmerSearch)) {
            $baseQuery->whereHas('farmer', function ($q) use ($farmerSearch) {
                $q->where('name', 'like', "%{$farmerSearch}%")
                  ->orWhere('farmer_code', 'like', "%{$farmerSearch}%")
                  ->orWhere('phone', 'like', "%{$farmerSearch}%");
            });
        }

        if (!empty($invoiceSearch)) {
            $baseQuery->where('invoice_number', 'like', "%{$invoiceSearch}%");
        }

        // Deduplicate overlapping invoices for the same farmer & period_start (keep latest)
        $matchingInvoices = (clone $baseQuery)->orderBy('id', 'desc')->get();
        $seenFarmerPeriod = [];
        foreach ($matchingInvoices as $inv) {
            $key = $inv->farmer_id . '_' . ($inv->period_start instanceof Carbon ? $inv->period_start->format('Y-m-d') : $inv->period_start);
            if (isset($seenFarmerPeriod[$key])) {
                $inv->delete();
                continue;
            }
            $seenFarmerPeriod[$key] = true;
            $this->syncInvoice($inv);
        }

        // Auto-sync any invoices that already have matching paid settlements in farmer_settlements
        try {
            FarmerInvoice::where('status', 'generated')
                ->whereExists(function ($sq) {
                    $sq->select(DB::raw(1))
                        ->from('farmer_settlements')
                        ->whereColumn('farmer_settlements.farmer_id', 'farmer_invoices.farmer_id')
                        ->whereColumn('farmer_settlements.period_start', 'farmer_invoices.period_start')
                        ->whereColumn('farmer_settlements.period_end', 'farmer_invoices.period_end')
                        ->where('farmer_settlements.status', 'paid');
                })
                ->update(['status' => 'settled']);

            // Unlock any invoices still marked settled after their settlement record was deleted
            FarmerInvoice::reconcileOrphanedSettledInvoices();

            // Auto-settle any generated invoices where net payable amount is zero (fully deducted against loans/deductions)
            $zeroInvs = FarmerInvoice::where('status', 'generated')
                ->where('net_payment', '<=', 0)
                ->get();
            foreach ($zeroInvs as $zInv) {
                self::autoSettleZeroInvoice($zInv);
            }
        } catch (\Throwable $e) {
            // Ignore if table or columns unavailable
        }

        // Auto-sync any generated invoice where deductions were not applied or wallet balance mismatch
        try {
            $genInvs = FarmerInvoice::with('farmer.wallet')
                ->where('status', '!=', 'pending')
                ->get();
            foreach ($genInvs as $gInv) {
                $hasWalletTx = \App\Models\FarmerWalletTransaction::where('farmer_invoice_id', $gInv->id)->exists();
                $bList = $gInv->deductions_breakdown;

                if (!$hasWalletTx && (float) $gInv->total_deduction > 0) {
                    \App\Services\FarmerWalletService::applyInvoiceDeductions($gInv, is_array($bList) ? $bList : [], null);
                } elseif (is_array($bList) && !empty($bList)) {
                    $rem = round((float) collect($bList)->sum('remaining_balance'), 2);
                    if ($rem >= 0 && abs((float) ($gInv->closing_wallet_balance ?? -1) - $rem) > 0.05) {
                        $gInv->update([
                            'closing_wallet_balance' => $rem,
                            'previous_balance' => $rem,
                        ]);
                        $w = $gInv->farmer?->wallet;
                        if ($w) {
                            $w->recalculateBalance();
                        }
                    }
                }
            }
        } catch (\Throwable $e) {}

        $pendingCount = (clone $baseQuery)->where('status', 'pending')->count();
        $generatedCount = (clone $baseQuery)->where('status', '!=', 'pending')->count();

        // Default to 'pending' tab if explicitly requested or if pending invoices exist; otherwise 'generated'
        if ($request->filled('status_tab')) {
            $statusTab = $request->get('status_tab') === 'generated' ? 'generated' : 'pending';
        } else {
            $statusTab = $pendingCount > 0 ? 'pending' : 'generated';
        }

        $query = clone $baseQuery;
        if ($statusTab === 'pending') {
            $query->where('status', 'pending');
        } else {
            $query->where('status', '!=', 'pending');
        }

        $allTabIds = (clone $query)->orderBy('id', 'asc')->pluck('id')->toArray();

        $invoices = $query->with(['farmer.wallet'])->orderBy('id', 'asc')->paginate($perPage)->withQueryString();

        // Calculate System Totals for Table Summary Row
        $summaryQuery = clone $query;
        $totalQuantity = (float) $summaryQuery->sum('total_quantity');
        $totalStationary = (float) $summaryQuery->sum('stationary_deduction');
        $totalFeed = (float) $summaryQuery->sum('feed_deduction');
        $totalAdvance = (float) $summaryQuery->sum('advance_deduction');
        $totalDeduction = (float) $summaryQuery->sum('total_deduction');
        $totalCredit = (float) $summaryQuery->sum('total_credit');
        $totalMilkAmount = (float) $summaryQuery->sum('milk_amount');
        $totalAmount = (float) $summaryQuery->sum('total_amount');
        $totalBalance = (float) $invoices->sum(function ($inv) use ($statusTab) {
            if ($statusTab === 'pending') {
                return (float) (
                    ($inv->farmer && $inv->farmer->wallet)
                        ? $inv->farmer->wallet->balance
                        : ($inv->closing_wallet_balance ?? $inv->previous_balance ?? 0)
                );
            }
            if ($inv->closing_wallet_balance !== null) {
                return (float) $inv->closing_wallet_balance;
            }
            if ($inv->previous_balance !== null) {
                return (float) $inv->previous_balance;
            }
            if (!empty($inv->deductions_breakdown) && is_array($inv->deductions_breakdown)) {
                return (float) collect($inv->deductions_breakdown)->sum('remaining_balance');
            }
            return (float) ($inv->farmer?->wallet?->balance ?? 0);
        });
        $totalPayment = (float) $summaryQuery->sum('net_payment');

        // Dynamic Deduction Category columns (e.g. CASH, Medicine, Doctor Fee, etc.)
        $dynamicDeductionColumns = [];
        $dynamicCategoryTotals = [];
        $builtInCatCodes = ['stationary', 'cattle_feed', 'feed', 'food', 'product', 'store_purchase', 'ghee_butter', 'advance', 'advance_recovery', 'loan', 'management', 'management_charges'];
        try {
            if (Schema::hasTable('deduction_categories')) {
                $activeCats = \App\Models\DeductionCategory::where('status', 'active')->orderBy('name')->get();
                foreach ($activeCats as $cat) {
                    $cCode = strtolower(trim((string) $cat->code));
                    if ($cCode === '' || in_array($cCode, $builtInCatCodes, true)) {
                        continue;
                    }
                    $dynamicDeductionColumns[] = [
                        'code' => $cCode,
                        'name' => $cat->name,
                    ];
                    $dynamicCategoryTotals[$cCode] = 0.0;
                }
            }
        } catch (\Throwable $e) {}

        $extractCatAmount = function ($inv, string $cCode, string $cName): float {
            $bList = $inv->deductions_breakdown;
            if (is_array($bList) && !empty($bList)) {
                $cNameLow = strtolower(trim($cName));
                $sum = 0.0;
                foreach ($bList as $bItem) {
                    $bKey = strtolower((string) ($bItem['key'] ?? ''));
                    $bName = strtolower(trim((string) ($bItem['name'] ?? '')));
                    $bCat = strtolower(trim((string) ($bItem['category'] ?? '')));
                    if (
                        $bKey === $cCode
                        || $bKey === 'wallet_' . $cCode
                        || $bKey === 'ded_' . $cCode
                        || $bName === $cNameLow
                        || $bCat === $cNameLow
                    ) {
                        $sum += (float) ($bItem['deducted_amount'] ?? 0);
                    }
                }
                return round($sum, 2);
            }

            if ($inv->status === 'pending' && Schema::hasTable('farmer_deductions')) {
                $given = (float) \App\Models\FarmerDeduction::where('farmer_id', $inv->farmer_id)
                    ->where('deduction_type', $cCode)
                    ->where('transaction_type', 'given')
                    ->sum('amount');
                $rec = (float) \App\Models\FarmerDeduction::where('farmer_id', $inv->farmer_id)
                    ->where('deduction_type', $cCode)
                    ->where('transaction_type', 'received')
                    ->sum('amount');
                return max(0.0, round($given - $rec, 2));
            }

            return 0.0;
        };

        if (!empty($dynamicDeductionColumns)) {
            $allFilteredInvs = (clone $summaryQuery)->get(['id', 'farmer_id', 'status', 'deductions_breakdown']);
            foreach ($allFilteredInvs as $fInv) {
                foreach ($dynamicDeductionColumns as $dCol) {
                    $dynamicCategoryTotals[$dCol['code']] += $extractCatAmount($fInv, $dCol['code'], $dCol['name']);
                }
            }

            // Only show category columns where at least one farmer has a deduction > 0
            $dynamicDeductionColumns = array_values(array_filter(
                $dynamicDeductionColumns,
                fn ($dCol) => ($dynamicCategoryTotals[$dCol['code']] ?? 0.0) > 0.0
            ));

            foreach ($invoices as $inv) {
                $catMap = [];
                foreach ($dynamicDeductionColumns as $dCol) {
                    $catMap[$dCol['code']] = $extractCatAmount($inv, $dCol['code'], $dCol['name']);
                }
                $inv->dynamic_category_deductions = $catMap;
            }
        }

        // All active farmers for generate filter
        $farmers = Farmer::where('status', 'active')->orderBy('name')->get();

        return view('farmers.invoices.index', compact(
            'invoices',
            'farmers',
            'startDate',
            'endDate',
            'farmerSearch',
            'invoiceSearch',
            'perPage',
            'statusTab',
            'pendingCount',
            'generatedCount',
            'allTabIds',
            'totalQuantity',
            'totalStationary',
            'totalFeed',
            'totalAdvance',
            'totalDeduction',
            'totalCredit',
            'totalMilkAmount',
            'totalAmount',
            'totalBalance',
            'totalPayment',
            'dynamicDeductionColumns',
            'dynamicCategoryTotals'
        ));
    }

    /**
     * Generate Invoices for period -> Pushes first into 'pending' tab section for admin review & correction
     */
    public function generate(Request $request)
    {
        $validated = $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'farmer_id' => 'nullable|exists:farmers,id',
        ]);

        $startDate = $validated['start_date'];
        $endDate = $validated['end_date'];

        // Ensure duplicate farmer accounts are consolidated prior to generation
        Farmer::consolidateDuplicateFarmers();

        $farmersQuery = Farmer::where('status', 'active');
        if (!empty($validated['farmer_id'])) {
            $farmersQuery->where('id', $validated['farmer_id']);
        }

        $farmers = $farmersQuery->get();
        $generatedCount = 0;

        foreach ($farmers as $farmer) {
            // Check if farmer has an unsettled previous invoice (generated and net_payment > 0)
            $hasUnsettled = FarmerInvoice::where('farmer_id', $farmer->id)
                ->where('status', 'generated')
                ->where('net_payment', '>', 0)
                ->where('period_start', '<', $startDate)
                ->exists();

            if ($hasUnsettled) {
                if (!empty($validated['farmer_id'])) {
                    return back()->with('error', "किसान {$farmer->name} ({$farmer->farmer_code}) का पिछला जनरेटेड इनवॉइस अभी सेटल (Paid) नहीं हुआ है। नया इनवॉइस बनाने से पहले पिछला इनवॉइस सेटल करें।");
                }
                continue;
            }

            // Check if farmer already has a settled invoice covering this period
            $lastSettled = FarmerInvoice::where('farmer_id', $farmer->id)
                ->whereIn('status', ['settled', 'paid'])
                ->latest('period_end')
                ->first();

            $effStartDate = $startDate;
            if ($lastSettled && $lastSettled->period_end) {
                $lastEndDate = $lastSettled->period_end instanceof Carbon ? $lastSettled->period_end->format('Y-m-d') : $lastSettled->period_end;
                // If user entered startDate on or before last settled invoice's end date, auto-adjust to day after
                if ($effStartDate <= $lastEndDate) {
                    $effStartDate = Carbon::parse($lastEndDate)->addDay()->format('Y-m-d');
                }
            }

            // If the entire period requested is already covered by settled bills, skip
            if ($effStartDate > $endDate) {
                if (!empty($validated['farmer_id'])) {
                    return back()->with('error', "किसान {$farmer->name} ({$farmer->farmer_code}) का {$endDate} तक का दूध पहले ही इनवॉइस #{$lastSettled->invoice_number} में सेटल हो चुका है।");
                }
                continue;
            }

            // Find existing pending invoice for same farmer to avoid duplicate pending bills
            $existing = FarmerInvoice::where('farmer_id', $farmer->id)
                ->where('status', 'pending')
                ->orderBy('id', 'desc')
                ->first();

            // Release any pending invoice collection links so all eligible collections are freshly evaluated together
            if (Schema::hasColumn('milk_collections', 'farmer_invoice_id')) {
                $pendingIds = FarmerInvoice::where('farmer_id', $farmer->id)
                    ->where('status', 'pending')
                    ->pluck('id');
                if ($pendingIds->isNotEmpty()) {
                    MilkCollection::whereIn('farmer_invoice_id', $pendingIds)
                        ->update(['farmer_invoice_id' => null, 'payment_status' => 'pending']);
                }
            }

            $metrics = $this->calculateInvoiceMetrics((int) $farmer->id, $effStartDate, $endDate, $existing?->id);

            // Skip farmers with no milk collection (milk invoices are only generated for farmers who supplied milk)
            if ($metrics['total_quantity'] <= 0) {
                continue;
            }

            $targetInvoice = null;
            if ($existing) {
                $existing->update(array_merge($metrics, [
                    'period_start' => $effStartDate,
                    'period_end' => $endDate,
                    'status' => 'pending',
                    'is_edited' => false,
                    'created_by' => Auth::id(),
                ]));
                FarmerInvoice::where('farmer_id', $farmer->id)
                    ->where('status', 'pending')
                    ->where('id', '!=', $existing->id)
                    ->delete();
                $targetInvoice = $existing;
            } else {
                $invNum = FarmerInvoice::generateNextInvoiceNumber();
                $targetInvoice = FarmerInvoice::create(array_merge($metrics, [
                    'farmer_id' => $farmer->id,
                    'period_start' => $effStartDate,
                    'period_end' => $endDate,
                    'invoice_number' => $invNum,
                    'status' => 'pending',
                    'is_edited' => false,
                    'created_by' => Auth::id(),
                ]));
            }

            // Link matching un-invoiced milk collections to this invoice (prevents duplicate invoicing)
            if (Schema::hasColumn('milk_collections', 'farmer_invoice_id')) {
                MilkCollection::where('farmer_id', $farmer->id)
                    ->whereBetween('collection_date', [$effStartDate, $endDate])
                    ->where(function ($q) use ($targetInvoice) {
                        $q->whereNull('farmer_invoice_id')
                          ->orWhere('farmer_invoice_id', $targetInvoice->id);
                    })
                    ->update([
                        'farmer_invoice_id' => $targetInvoice->id,
                        'payment_status' => 'invoiced',
                    ]);
            }

            // Synchronize with Farmer Deduction Wallet (Opening balance, deducted, remaining closing balance)
            try {
                \App\Services\FarmerWalletService::applyInvoiceDeductions($targetInvoice, [], Auth::id());
            } catch (\Throwable $ex) {}

            $generatedCount++;
        }

        AuditLog::log("Generated {$generatedCount} Pending Farmer Invoices", 'FarmerInvoice', null, [
            'period' => "{$startDate} to {$endDate}",
            'count' => $generatedCount
        ]);

        return redirect()->route('farmer-invoices.index', [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'status_tab' => 'pending',
        ])->with('success', "Prepared {$generatedCount} Pending Invoices ({$startDate} to {$endDate}). Review, modify if needed, and click 'Save Invoice' to move them to Generated state!");
    }

    /**
     * Display Invoice Details full page
     */
    public function show(FarmerInvoice $invoice)
    {
        $this->syncInvoice($invoice);
        $invoice->load(['farmer', 'creator']);
        $farmer = $invoice->farmer;

        $collections = $invoice->milk_collections;
        $deductions = $invoice->deductions_list;
        $cattleFeeds = $invoice->cattle_feeds_list;

        $walletSummary = [];
        try {
            $walletSummary = \App\Services\FarmerWalletService::getWalletSummary($farmer);
        } catch (\Throwable $e) {}

        return view('farmers.invoices.show', compact(
            'invoice',
            'farmer',
            'collections',
            'deductions',
            'cattleFeeds',
            'walletSummary'
        ));
    }

    /**
     * Return JSON data for Invoice Preview & 1-by-1 Pending Invoice Review/Correction Modal
     */
    public function previewData(FarmerInvoice $invoice)
    {
        $this->syncInvoice($invoice);
        $invoice->load('farmer');
        $farmer = $invoice->farmer;

        $collections = $invoice->milk_collections;
        $deductions = $invoice->deductions_list;
        $cattleFeeds = $invoice->cattle_feeds_list;

        $daysInPeriod = max(1, $invoice->period_start->diffInDays($invoice->period_end) + 1);
        $totalPossibleShifts = $daysInPeriod * 2;
        $presentShifts = $collections->count();

        $avgFat = $collections->count() > 0 ? round((float) $collections->avg('fat'), 2) : 0.0;
        $avgSnf = $collections->count() > 0 ? round((float) $collections->avg('snf'), 2) : 0.0;
        $avgClr = $collections->count() > 0 ? round((float) $collections->avg('clr'), 2) : 0.0;
        $avgRate = (float) $invoice->total_quantity > 0
            ? round((float) $invoice->milk_amount / (float) $invoice->total_quantity, 2)
            : 0.0;

        $feedPaymentReceived = round((float) $cattleFeeds->sum('paid_amount'), 2);
        $feedRemainingBalance = round((float) $cattleFeeds->sum('remaining_amount'), 2);

        // Fetch dynamic category breakdown
        $categoriesBreakdown = $invoice->getCategoryDeductionsBreakdown();

        $formattedCollections = $collections->map(function ($c) {
            $dt = $c->collection_date instanceof Carbon ? $c->collection_date : Carbon::parse($c->collection_date);
            $gross = (float) $c->gross_amount;
            if ($gross <= 0) {
                $rate = (float) ($c->applied_rate ?: $c->calculated_rate ?: 0);
                $gross = round((float) $c->quantity_liters * $rate, 2);
            }
            $rawNotes = trim((string) ($c->notes ?? ''));
            $isEdited = $rawNotes !== '' && (str_contains($rawNotes, '[Admin Edited') || str_contains($rawNotes, '[Admin Added'));
            $editNote = '';
            if ($isEdited && preg_match('/\[(Admin (?:Edited|Added)[^\]]*)\]/', $rawNotes, $m)) {
                $editNote = trim($m[1]);
            }
            return [
                'id' => $c->id,
                'collection_date' => $dt->format('Y-m-d'),
                'day_num' => $dt->format('d'),
                'date_display' => $dt->format('d/m/y'),
                'shift' => ucfirst($c->shift),
                'milk_type' => ucfirst($c->milk_type),
                'quantity_liters' => (float) $c->quantity_liters,
                'fat' => (float) ($c->fat ?? 0),
                'snf' => (float) ($c->snf ?? 0),
                'clr' => (float) ($c->clr ?? 0),
                'applied_rate' => (float) ($c->applied_rate ?: $c->calculated_rate ?: 0),
                'milk_amount' => $gross,
                'net_amount' => (float) $c->net_amount,
                'notes' => $rawNotes,
                'is_edited' => $isEdited,
                'edit_note' => $editNote,
            ];
        });

        $walletSummary = [];
        try {
            $walletSummary = \App\Services\FarmerWalletService::getWalletSummary($farmer);
        } catch (\Throwable $e) {}

        // Prepare comprehensive line-by-line deduction breakdown for Left-Side Table
        $detailedDeductions = [];

        // 1. Product Sales (Store Purchases / Feed)
        if (Schema::hasTable('product_sales')) {
            $farmerCode = $farmer ? $farmer->farmer_code : null;
            $sales = \App\Models\ProductSale::where(function ($q) use ($farmer, $farmerCode) {
                    $q->where('farmer_id', $farmer->id);
                    if (!empty($farmerCode)) $q->orWhere('farmer_code', $farmerCode);
                })
                ->whereBetween('sale_date', [$invoice->period_start, $invoice->period_end])
                ->latest('sale_date')
                ->get();

            foreach ($sales as $s) {
                $rem = (float) $s->remaining_amount;
                $tot = (float) $s->total_amount;
                $detailedDeductions[] = [
                    'key' => 'product',
                    'date' => $s->sale_date ? $s->sale_date->format('Y-m-d') : $invoice->period_start->format('Y-m-d'),
                    'category' => 'Product',
                    'type_badge' => 'bg-emerald-100 text-emerald-800',
                    'particulars' => "Store Sale #{$s->sale_number} — {$s->product_name} (" . (float)$s->quantity . " " . ($s->unit ?: 'Bag') . ")",
                    'original_amount' => $tot,
                    'deducted_amount' => $rem,
                    'remaining_balance' => 0.00,
                ];
            }
        }

        // 2. Farmer Deductions (Deduction table records: cattle feed, medicine, stationary, etc.)
        if (Schema::hasTable('farmer_deductions')) {
            $fDeds = \App\Models\FarmerDeduction::where('farmer_id', $farmer->id)
                ->where('transaction_type', 'given')
                ->where('deduction_type', '!=', 'advance_recovery')
                ->whereBetween('entry_date', [$invoice->period_start, $invoice->period_end])
                ->latest('entry_date')
                ->get();

            foreach ($fDeds as $fd) {
                $dType = $fd->deduction_type;
                $productTypes = ['cattle_feed', 'store_purchase', 'ghee_butter', 'product', 'feed', 'food'];
                if (in_array($dType, $productTypes)) {
                    $catName = 'Product';
                    $catKey = 'product';
                    $badge = 'bg-emerald-100 text-emerald-800';
                } elseif ($dType === 'stationary') {
                    $catName = 'Stationary';
                    $catKey = 'stationary';
                    $badge = 'bg-amber-100 text-amber-800';
                } elseif ($dType === 'doctor_fee') {
                    $catName = 'Doctor Fee';
                    $catKey = 'wallet_doctor_fee';
                    $badge = 'bg-blue-100 text-blue-800';
                } else {
                    $catName = $fd->type_label ?? ucfirst(str_replace('_', ' ', $dType));
                    $catKey = \Illuminate\Support\Str::slug($catName, '_');
                    $badge = 'bg-slate-100 text-slate-800';
                }

                $amt = (float) $fd->amount;
                // Find matching deduction amount applied in breakdown
                $matchingDed = collect($categoriesBreakdown)->first(function ($c) use ($catName, $dType) {
                    $k = strtolower($c['name'] ?? $c['key'] ?? '');
                    return str_contains($k, strtolower($catName)) || str_contains($k, $dType);
                });
                $dedAmt = $matchingDed ? min($amt, (float) ($matchingDed['deducted_amount'] ?? $amt)) : $amt;
                $remBal = max(0, $amt - $dedAmt);

                $detailedDeductions[] = [
                    'key' => $matchingDed ? ($matchingDed['key'] ?? $catKey) : $catKey,
                    'date' => $fd->entry_date ? $fd->entry_date->format('Y-m-d') : $invoice->period_start->format('Y-m-d'),
                    'category' => $catName,
                    'type_badge' => $badge,
                    'particulars' => ($fd->type_label ?? ucfirst(str_replace('_', ' ', $fd->deduction_type))) . ($fd->comments ? " — {$fd->comments}" : ''),
                    'original_amount' => $amt,
                    'deducted_amount' => $dedAmt,
                    'remaining_balance' => $remBal,
                ];
            }
        }

        // 3. Farmer Advances / Loans
        if (Schema::hasTable('farmer_advances')) {
            $fAdvs = \App\Models\FarmerAdvance::where('farmer_id', $farmer->id)
                ->where('status', '!=', 'recovered')
                ->get();

            $matchingAdv = collect($categoriesBreakdown)->firstWhere('key', 'advance');
            $appliedAdvDed = $matchingAdv ? (float) ($matchingAdv['deducted_amount'] ?? 0) : 0.0;

            foreach ($fAdvs as $adv) {
                $bal = (float) $adv->principal_balance;
                if ($bal <= 0) continue;
                $dedAmt = min($bal, $appliedAdvDed);
                $remBal = max(0, $bal - $dedAmt);
                $detailedDeductions[] = [
                    'key' => 'advance',
                    'date' => $adv->advance_date ? $adv->advance_date->format('Y-m-d') : $invoice->period_start->format('Y-m-d'),
                    'category' => 'Advance / Loan',
                    'type_badge' => 'bg-violet-100 text-violet-800',
                    'particulars' => ($adv->voucher_no ? "Voucher #{$adv->voucher_no} — " : '') . ($adv->purpose ?: ($adv->notes ?: 'Farmer Advance Loan')),
                    'original_amount' => $bal,
                    'deducted_amount' => $dedAmt,
                    'remaining_balance' => $remBal,
                ];
            }
        }

        // 4. Center Charges (Management Charges C, etc. from Center Settings only)
        try {
            $invDeds = \App\Services\CenterAdditionDeductionService::getInvoiceDeductions($farmer, (float)$invoice->total_quantity, (float)$invoice->milk_amount);
            foreach ($invDeds['items'] as $idi) {
                $cKey = \Illuminate\Support\Str::slug($idi['name'], '_');
                $matchingCat = collect($categoriesBreakdown)->first(function ($c) use ($idi, $cKey) {
                    return ($c['key'] ?? '') === $cKey || strtolower($c['name'] ?? '') === strtolower($idi['name']);
                });
                $dedAmt = $matchingCat ? (float) ($matchingCat['deducted_amount'] ?? $idi['deducted_amount']) : (float) $idi['deducted_amount'];
                $remBal = $matchingCat ? (float) ($matchingCat['remaining_balance'] ?? 0) : (float) $idi['remaining_balance'];

                $detailedDeductions[] = [
                    'key' => $matchingCat ? ($matchingCat['key'] ?? $cKey) : $cKey,
                    'date' => $invoice->period_end ? $invoice->period_end->format('Y-m-d') : date('Y-m-d'),
                    'category' => $idi['name'],
                    'type_badge' => 'bg-sky-100 text-sky-800',
                    'particulars' => $idi['name'] . ' (Center Information Fixed Dairy Charge)',
                    'original_amount' => (float) $idi['original_balance'],
                    'deducted_amount' => $dedAmt,
                    'remaining_balance' => $remBal,
                ];
            }
        } catch (\Throwable $e) {}

        return response()->json([
            'id' => $invoice->id,
            'invoice_number' => $invoice->invoice_number,
            'status' => $invoice->status,
            'is_edited' => (bool) $invoice->is_edited,
            'wallet' => $walletSummary,
            'period_start' => $invoice->period_start->format('Y-m-d'),
            'period_end' => $invoice->period_end->format('Y-m-d'),
            'period_start_display' => $invoice->period_start->format('d/m/y'),
            'period_end_display' => $invoice->period_end->format('d/m/y'),
            'present_shifts' => $presentShifts,
            'total_shifts' => $totalPossibleShifts,
            'farmer' => [
                'id' => $farmer->id,
                'name' => $farmer->name,
                'name_hi' => $farmer->name_hi ?? '',
                'code' => $farmer->farmer_code,
                'phone' => $farmer->phone ?? '',
                'bank_name' => $farmer->bank_name ?? 'N/A',
                'account_number' => $farmer->account_number ?? 'N/A',
                'ifsc_code' => $farmer->ifsc_code ?? 'N/A',
                'anamat' => (float) ($farmer->anamat ?? 0),
            ],
            'collections' => $formattedCollections,
            'cattle_feeds' => $cattleFeeds->values(),
            'feed_payment_received' => $feedPaymentReceived,
            'feed_remaining_balance' => $feedRemainingBalance,
            'deductions' => $deductions->values(),
            'categories_breakdown' => $categoriesBreakdown,
            'detailed_deductions' => $detailedDeductions,
            'additions' => [
                'other_credit' => (float) ($invoice->other_credit ?? 0),
                'transport_credit' => (float) ($invoice->transport_credit ?? 0),
                'subsidy_credit' => (float) ($invoice->subsidy_credit ?? 0),
                'incentive_credit' => (float) ($invoice->incentive_credit ?? 0),
                'total_credit' => (float) ($invoice->total_credit ?? 0),
            ],
            'deduction_inputs' => [
                'stationary_deduction' => (float) ($invoice->stationary_deduction ?? 0),
                'feed_deduction' => (float) ($invoice->feed_deduction ?? 0),
                'advance_deduction' => (float) ($invoice->advance_deduction ?? 0),
                'total_deduction' => (float) ($invoice->total_deduction ?? 0),
            ],
            'totals' => [
                'total_quantity' => (float) $invoice->total_quantity,
                'avg_fat' => $avgFat,
                'avg_snf' => $avgSnf,
                'avg_clr' => $avgClr,
                'avg_rate' => $avgRate,
                'milk_amount' => (float) $invoice->milk_amount,
                'total_credit' => (float) $invoice->total_credit,
                'total_amount' => (float) $invoice->total_amount,
                'total_deduction' => (float) $invoice->total_deduction,
                'round_off' => (float) ($invoice->round_off ?? 0),
                'previous_balance' => (float) $invoice->previous_balance,
                'net_payment' => (float) $invoice->net_payment,
            ]
        ]);
    }

    /**
     * Save Corrections & Verify Invoice (Moves invoice from 'pending' to 'generated')
     */
    public function verifyAndSave(Request $request, FarmerInvoice $invoice)
    {
        if ($invoice->status === 'generated') {
            $msg = 'जनरेटेड इनवॉइस को सीधे संशोधित नहीं किया जा सकता। बदलाव करने के लिए पहले इनवॉइस को डिलीट (वापस पेंडिंग) करें, फिर आवश्यक सुधार कर सेव करें।';
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->with('error', $msg);
        }

        $validated = $request->validate([
            'other_credit' => 'nullable|numeric|min:0',
            'transport_credit' => 'nullable|numeric|min:0',
            'subsidy_credit' => 'nullable|numeric|min:0',
            'incentive_credit' => 'nullable|numeric|min:0',
            'stationary_deduction' => 'nullable|numeric|min:0',
            'feed_deduction' => 'nullable|numeric|min:0',
            'advance_deduction' => 'nullable|numeric|min:0',
            'round_off' => 'nullable|numeric',
            'category_deductions' => 'nullable|array',
        ]);

        $otherCredit = round((float) ($validated['other_credit'] ?? 0), 2);
        $transportCredit = round((float) ($validated['transport_credit'] ?? 0), 2);
        $subsidyCredit = round((float) ($validated['subsidy_credit'] ?? 0), 2);
        $incentiveCredit = round((float) ($validated['incentive_credit'] ?? 0), 2);
        $totalCredit = round($otherCredit + $transportCredit + $subsidyCredit + $incentiveCredit, 2);

        $stationaryDeduction = round((float) ($validated['stationary_deduction'] ?? 0), 2);
        $feedDeduction = round((float) ($validated['feed_deduction'] ?? 0), 2);
        $advanceDeduction = round((float) ($validated['advance_deduction'] ?? 0), 2);

        // Process category-wise deductions if sent from UI
        $breakdown = $invoice->getCategoryDeductionsBreakdown();
        $walletDeductionsToApply = [];

        if ($request->has('category_deductions') && is_array($request->input('category_deductions'))) {
            $catInputs = $request->input('category_deductions');
            $customTotalDed = 0.0;
            $newBreakdown = [];

            $stationaryDeduction = 0.0;
            $feedDeduction = 0.0;
            $advanceDeduction = 0.0;
            $otherDeduction = 0.0;

            foreach ($breakdown as $idx => $bItem) {
                $cKey = $bItem['key'] ?? ('cat_' . $idx);
                $cName = $bItem['name'] ?? '';
                $cCat = $bItem['category'] ?? '';
                $cSlug = \Illuminate\Support\Str::slug($cName, '_');

                // Robust lookup: match by key, slug, name, category, or indexed key
                $dedAmt = null;
                if (array_key_exists($cKey, $catInputs)) {
                    $dedAmt = (float) $catInputs[$cKey];
                } elseif (array_key_exists($cSlug, $catInputs)) {
                    $dedAmt = (float) $catInputs[$cSlug];
                } elseif (array_key_exists($cName, $catInputs)) {
                    $dedAmt = (float) $catInputs[$cName];
                } elseif (array_key_exists($cCat, $catInputs)) {
                    $dedAmt = (float) $catInputs[$cCat];
                } elseif (array_key_exists('cat_' . $idx, $catInputs)) {
                    $dedAmt = (float) $catInputs['cat_' . $idx];
                } else {
                    $dedAmt = (float) ($bItem['deducted_amount'] ?? 0);
                }

                $origBal = (float) ($bItem['original_balance'] ?? 0);
                if ($origBal > 0) {
                    $dedAmt = min($dedAmt, $origBal);
                }
                $dedAmt = round(max(0, $dedAmt), 2);
                $remBal = round(max(0, $origBal - $dedAmt), 2);

                $isWallet = !empty($bItem['is_wallet']) || str_starts_with($cKey, 'wallet_') || str_contains(strtolower($cName), 'wallet');

                $newBreakdown[] = [
                    'key' => $cKey,
                    'name' => $cName,
                    'category' => $cCat,
                    'original_balance' => $origBal,
                    'deducted_amount' => $dedAmt,
                    'remaining_balance' => $remBal,
                    'is_wallet' => $isWallet,
                ];

                $customTotalDed += $dedAmt;

                if ($isWallet) {
                    $walletDeductionsToApply[$cCat] = $dedAmt;
                }

                // Sync with individual category columns
                $searchStr = strtolower($cKey . ' ' . $cName . ' ' . $cCat);
                if (str_contains($searchStr, 'advance') || str_contains($searchStr, 'loan')) {
                    $advanceDeduction += $dedAmt;
                } elseif (str_contains($searchStr, 'feed') || str_contains($searchStr, 'food') || str_contains($searchStr, 'product') || str_contains($searchStr, 'store') || str_contains($searchStr, 'butter') || str_contains($searchStr, 'ghee')) {
                    $feedDeduction += $dedAmt;
                } elseif (str_contains($searchStr, 'stationary')) {
                    $stationaryDeduction += $dedAmt;
                } else {
                    $otherDeduction += $dedAmt;
                }
            }
            $breakdown = $newBreakdown;
            $totalDeduction = round($customTotalDed, 2);
        } else {
            $totalDeduction = round($stationaryDeduction + $feedDeduction + $advanceDeduction, 2);
        }

        $milkAmount = round((float) $invoice->milk_amount, 2);
        $totalAmount = round($milkAmount + $totalCredit, 2);

        // Deductions CANNOT exceed total earnings ($totalAmount)
        if ($totalDeduction > $totalAmount) {
            $excess = round($totalDeduction - $totalAmount, 2);
            for ($i = count($breakdown) - 1; $i >= 0; $i--) {
                if ($excess <= 0) break;
                if (!empty($breakdown[$i]['is_editable']) || !empty($breakdown[$i]['is_wallet'])) {
                    $curDed = (float) $breakdown[$i]['deducted_amount'];
                    $reduceBy = min($curDed, $excess);
                    $breakdown[$i]['deducted_amount'] = round($curDed - $reduceBy, 2);
                    $breakdown[$i]['remaining_balance'] = round((float)$breakdown[$i]['original_balance'] - $breakdown[$i]['deducted_amount'], 2);
                    $excess -= $reduceBy;
                }
            }
            $totalDeduction = round(collect($breakdown)->sum('deducted_amount'), 2);
        }

        $totalRemainingBalance = round((float) collect($breakdown)->sum('remaining_balance'), 2);
        $previousBalance = $totalRemainingBalance;
        $rawPayable = round(max(0, $totalAmount - $totalDeduction), 2);

        if (isset($validated['round_off']) && $validated['round_off'] !== null && $validated['round_off'] !== '') {
            $roundOff = round((float) $validated['round_off'], 2);
        } else {
            $roundOff = round(round($rawPayable) - $rawPayable, 2);
        }

        $netPayment = round(max(0, $rawPayable + $roundOff), 2);

        $targetStatus = ($netPayment <= 0) ? 'settled' : 'generated';

        $invoice->update([
            'other_credit' => $otherCredit,
            'transport_credit' => $transportCredit,
            'subsidy_credit' => $subsidyCredit,
            'incentive_credit' => $incentiveCredit,
            'total_credit' => $totalCredit,
            'stationary_deduction' => $stationaryDeduction,
            'feed_deduction' => $feedDeduction,
            'advance_deduction' => $advanceDeduction,
            'other_deduction' => $otherDeduction,
            'deductions_breakdown' => $breakdown,
            'total_deduction' => $totalDeduction,
            'total_amount' => $totalAmount,
            'round_off' => $roundOff,
            'previous_balance' => $previousBalance,
            'closing_wallet_balance' => $previousBalance,
            'net_payment' => $netPayment,
            'status' => $targetStatus,
            'is_edited' => true,
        ]);

        if ($netPayment <= 0) {
            self::autoSettleZeroInvoice($invoice);
        }

        // Synchronize wallet deductions (applies to FarmerAdvance, ProductSale, and FarmerWallet)
        try {
            \App\Services\FarmerWalletService::applyInvoiceDeductions(
                $invoice,
                $breakdown,
                Auth::id()
            );
        } catch (\Throwable $e) {}

        // Live synchronize farmer ledger balance
        try {
            $invoice->farmer?->recalculateBalance();
        } catch (\Throwable $e) {}

        AuditLog::log('Verified & Saved Farmer Invoice', 'FarmerInvoice', $invoice->id, [
            'invoice_number' => $invoice->invoice_number,
            'net_payment' => $netPayment,
            'status' => 'generated',
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Invoice #{$invoice->invoice_number} saved and moved to Generated state!",
                'invoice' => $invoice->fresh('farmer'),
            ]);
        }

        return redirect()->route('farmer-invoices.index', [
            'start_date' => $invoice->period_start->format('Y-m-d'),
            'end_date' => $invoice->period_end->format('Y-m-d'),
            'status_tab' => 'generated',
        ])->with('success', "Invoice #{$invoice->invoice_number} verified and generated successfully!");
    }

    /**
     * Bulk Approve Selected Pending Invoices to Generated State
     */
    public function bulkApprove(Request $request)
    {
        $validated = $request->validate([
            'invoice_ids' => 'required|array',
            'invoice_ids.*' => 'exists:farmer_invoices,id',
        ]);

        $invoices = FarmerInvoice::whereIn('id', $validated['invoice_ids'])->get();
        $count = 0;
        foreach ($invoices as $inv) {
            $targetStatus = ((float) $inv->net_payment <= 0) ? 'settled' : 'generated';
            $inv->update([
                'status' => $targetStatus,
            ]);
            try {
                \App\Services\FarmerWalletService::applyInvoiceDeductions($inv, [], Auth::id());
                $inv->farmer?->recalculateBalance();
            } catch (\Throwable $e) {}

            if ((float) $inv->net_payment <= 0) {
                self::autoSettleZeroInvoice($inv);
            }
            $count++;
        }

        AuditLog::log("Bulk Approved {$count} Pending Invoices to Generated", 'FarmerInvoice', null);

        return redirect()->route('farmer-invoices.index', [
            'start_date' => $request->input('start_date'),
            'end_date' => $request->input('end_date'),
            'status_tab' => 'generated',
        ])->with('success', "Successfully approved and generated {$count} selected invoices!");
    }

    /**
     * Printable view of single invoice matching Screenshot 2 & 3
     */
    public function print(FarmerInvoice $invoice)
    {
        $this->syncInvoice($invoice);
        $invoice->load('farmer');
        $farmer = $invoice->farmer;
        $collections = $invoice->milk_collections;
        $deductions = $invoice->deductions_list;

        return view('farmers.invoices.print', compact('invoice', 'farmer', 'collections', 'deductions'));
    }

    /**
     * Public Farmer Bill page (shows phone verification gate first, then printable bill).
     */
    public function publicBill($invoiceId, string $token)
    {
        $invoice = FarmerInvoice::withoutGlobalScopes()->find($invoiceId);
        if (!$invoice || !hash_equals($invoice->getPublicShareToken(), $token)) {
            abort(403, 'You are not able to access this bill.');
        }

        $farmer = Farmer::withoutGlobalScopes()->find($invoice->farmer_id);
        if (!$farmer) {
            abort(403, 'You are not able to access this bill.');
        }

        if (!session()->get('public_bill_verified_' . $invoice->id, false)) {
            return view('farmers.invoices.public_verify', compact('invoice', 'farmer', 'token'));
        }

        $collections = MilkCollection::withoutGlobalScopes()
            ->where(function ($q) use ($invoice) {
                if (Schema::hasColumn('milk_collections', 'farmer_invoice_id')) {
                    $q->where('farmer_invoice_id', $invoice->id);
                } else {
                    $q->where('farmer_id', $invoice->farmer_id)
                      ->whereBetween('collection_date', [$invoice->period_start, $invoice->period_end]);
                }
            })
            ->orderBy('collection_date', 'asc')
            ->orderByRaw("CASE WHEN LOWER(shift) = 'morning' THEN 0 WHEN LOWER(shift) = 'evening' THEN 1 ELSE 2 END ASC")
            ->orderBy('id', 'asc')
            ->get();

        if ($collections->isEmpty()) {
            $collections = MilkCollection::withoutGlobalScopes()
                ->where('farmer_id', $invoice->farmer_id)
                ->whereBetween('collection_date', [$invoice->period_start, $invoice->period_end])
                ->orderBy('collection_date', 'asc')
                ->orderByRaw("CASE WHEN LOWER(shift) = 'morning' THEN 0 WHEN LOWER(shift) = 'evening' THEN 1 ELSE 2 END ASC")
                ->orderBy('id', 'asc')
                ->get();
        }

        $deductions = collect();
        $isPublicView = true;

        return view('farmers.invoices.print', compact('invoice', 'farmer', 'collections', 'deductions', 'isPublicView'));
    }

    /**
     * Verify farmer's registered mobile number before unlocking public bill.
     */
    public function verifyPublicBill(Request $request, $invoiceId, string $token)
    {
        $invoice = FarmerInvoice::withoutGlobalScopes()->find($invoiceId);
        if (!$invoice || !hash_equals($invoice->getPublicShareToken(), $token)) {
            abort(403, 'You are not able to access this bill.');
        }

        $farmer = Farmer::withoutGlobalScopes()->find($invoice->farmer_id);
        if (!$farmer) {
            abort(403, 'You are not able to access this bill.');
        }

        $request->validate([
            'phone' => 'required|string|max:30',
        ]);

        $inputDigits = preg_replace('/\D+/', '', (string) $request->input('phone'));
        $farmerDigits = preg_replace('/\D+/', '', (string) ($farmer->phone ?? ''));

        $inputNorm = strlen($inputDigits) > 10 ? substr($inputDigits, -10) : $inputDigits;
        $farmerNorm = strlen($farmerDigits) > 10 ? substr($farmerDigits, -10) : $farmerDigits;

        if ($farmerNorm === '' || $inputNorm === '' || $inputNorm !== $farmerNorm) {
            return back()->withInput()->with('error', 'You are not able to access this bill. Entered mobile number does not match our records.');
        }

        session(['public_bill_verified_' . $invoice->id => true]);

        return redirect()->route('public.farmer-bill', ['invoiceId' => $invoice->id, 'token' => $token]);
    }

    /**
     * Bank Payment Print View matching "Bank Payment Print" button in Screenshot 1
     */
    public function bankPaymentPrint(Request $request)
    {
        $startDate = $request->get('start_date', Carbon::now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::today()->format('Y-m-d'));

        $query = FarmerInvoice::with('farmer')
            ->whereDate('period_start', '>=', $startDate)
            ->whereDate('period_end', '<=', $endDate);

        if ($request->filled('selected_ids')) {
            $ids = explode(',', $request->selected_ids);
            $query->whereIn('id', $ids);
        }

        $invoices = $query->get()->map(function ($inv) {
            return $this->syncInvoice($inv);
        });
        $totalPayment = $invoices->sum('net_payment');

        return view('farmers.invoices.bank_payment_print', compact('invoices', 'startDate', 'endDate', 'totalPayment'));
    }

    /**
     * Export Excel / CSV matching "Download Excel" button in Screenshot 1
     */
    public function exportExcel(Request $request)
    {
        $startDate = $request->get('start_date', Carbon::now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::today()->format('Y-m-d'));

        $invoices = FarmerInvoice::with('farmer')
            ->whereDate('period_start', '>=', $startDate)
            ->whereDate('period_end', '<=', $endDate)
            ->get()
            ->map(function ($inv) {
                return $this->syncInvoice($inv);
            });

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"farmer_invoices_{$startDate}_to_{$endDate}.csv\"",
        ];

        $columns = [
            'Farmer Code',
            'Farmer Name',
            'Milk Quantity (L)',
            'Stationary',
            'Feed',
            'In Hand Advance',
            'Total Deduction (A)',
            'Total Credit (B)',
            'Milk Amount (C)',
            'Total Amount (B+C)',
            'Balance',
            'Payment (B+C-A)',
        ];

        $callback = function () use ($columns, $invoices) {
            $output = fopen('php://output', 'w');
            fputs($output, "\xEF\xBB\xBF");
            fputcsv($output, $columns);

            foreach ($invoices as $inv) {
                fputcsv($output, [
                    $inv->farmer->farmer_code ?? '-',
                    $inv->farmer->name ?? '-',
                    number_format($inv->total_quantity, 2, '.', ''),
                    number_format($inv->stationary_deduction, 2, '.', ''),
                    number_format($inv->feed_deduction, 2, '.', ''),
                    number_format($inv->advance_deduction, 2, '.', ''),
                    number_format($inv->total_deduction, 2, '.', ''),
                    number_format($inv->total_credit, 2, '.', ''),
                    number_format($inv->milk_amount, 2, '.', ''),
                    number_format($inv->total_amount, 2, '.', ''),
                    number_format($inv->previous_balance, 2, '.', ''),
                    number_format($inv->net_payment, 2, '.', ''),
                ]);
            }
            fclose($output);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Add missing milk entry to an existing invoice.
     * Automatically calculates rate via Rate Chart, updates totals, and links collection.
     */
    public function addMilkEntry(Request $request, FarmerInvoice $invoice)
    {
        $validated = $request->validate([
            'collection_date' => 'required|date',
            'shift' => 'required|in:morning,evening',
            'milk_type' => 'required|in:cow,buffalo',
            'quantity_liters' => 'required|numeric|min:0.01',
            'fat' => 'required|numeric|min:0|max:15',
            'snf' => 'nullable|numeric|min:0|max:15',
            'clr' => 'nullable|numeric|min:0|max:50',
        ]);

        try {
            $entry = \App\Services\FarmerInvoiceService::addMissingMilkEntry($invoice, $validated, Auth::id());

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Missing milk collection entry added and invoice updated successfully!',
                    'entry' => $entry,
                    'invoice' => $invoice->fresh('farmer'),
                ]);
            }

            return back()->with('success', 'Missing milk collection entry added and invoice updated successfully!');
        } catch (\InvalidArgumentException $e) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
            return back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Failed to add milk entry: ' . $e->getMessage()], 500);
            }
            return back()->with('error', 'Failed to add milk entry: ' . $e->getMessage());
        }
    }

    /**
     * Auto-settle an invoice when net payable amount is zero (fully deducted against loans/wallet/supplies).
     */
    public static function autoSettleZeroInvoice(FarmerInvoice $invoice): void
    {
        if ((float) $invoice->net_payment > 0 || $invoice->status === 'pending') {
            return;
        }

        $settleNumber = 'SETTLE-AUTO-' . $invoice->id;

        // 1. Create or update FarmerSettlement record if table exists
        if (Schema::hasTable('farmer_settlements')) {
            try {
                \App\Models\FarmerSettlement::firstOrCreate(
                    [
                        'farmer_id' => $invoice->farmer_id,
                        'period_start' => $invoice->period_start,
                        'period_end' => $invoice->period_end,
                    ],
                    [
                        'settlement_number' => $settleNumber,
                        'total_liters' => (float) $invoice->total_quantity,
                        'gross_amount' => (float) $invoice->total_amount,
                        'bonus_amount' => (float) $invoice->total_credit,
                        'deduction_amount' => max(0, round((float) $invoice->total_deduction - (float) $invoice->advance_deduction, 2)),
                        'advance_recovered' => (float) $invoice->advance_deduction,
                        'net_payable' => 0.00,
                        'paid_amount' => 0.00,
                        'payment_mode' => 'Adjusted',
                        'payment_reference' => 'Zero Payout (Fully Deducted)',
                        'status' => 'paid',
                        'settled_by' => Auth::id() ?? 1,
                        'settled_at' => now(),
                    ]
                );
            } catch (\Throwable $e) {}
        }

        // 2. Mark invoice as settled
        $invoice->update([
            'status' => 'settled',
            'payment_mode' => $invoice->payment_mode ?: 'Adjusted',
            'payment_reference' => $invoice->payment_reference ?: 'Zero Payout (Fully Deducted)',
        ]);

        // 3. Mark milk collections as settled
        if (Schema::hasTable('milk_collections')) {
            try {
                \App\Models\MilkCollection::where('farmer_id', $invoice->farmer_id)
                    ->where(function ($q) use ($invoice) {
                        $q->where('farmer_invoice_id', $invoice->id)
                          ->orWhereBetween('collection_date', [$invoice->period_start, $invoice->period_end]);
                    })
                    ->update([
                        'payment_status' => 'settled',
                        'farmer_invoice_id' => $invoice->id,
                    ]);
            } catch (\Throwable $e) {}
        }
    }

    /**
     * Delete an invoice:
     * - If status === 'generated' (finalized):
     *   DO NOT permanently delete from database! Revert status back to 'pending',
     *   reverse wallet deductions, and restore linked collections to pending state.
     *   The user can then modify and re-generate.
     * - If status === 'pending':
     *   Permanently deletes the draft pending invoice and restores collections.
     */
    public function destroy(FarmerInvoice $invoice)
    {
        $invNum = $invoice->invoice_number;
        $farmerName = $invoice->farmer->name ?? 'Farmer';

        // Requirement 4: Settled invoice with an active settlement CANNOT be deleted or reverted unless it was a zero-payout auto-settlement.
        if (in_array($invoice->status, ['settled', 'paid'], true)) {
            if ((float) $invoice->net_payment <= 0) {
                // If it's a zero payout auto-settlement, allow reverting by removing the zero settlement record
                try {
                    \App\Models\FarmerSettlement::where('farmer_id', $invoice->farmer_id)
                        ->where('paid_amount', '<=', 0)
                        ->whereDate('period_start', $invoice->period_start)
                        ->whereDate('period_end', $invoice->period_end)
                        ->delete();
                } catch (\Throwable $e) {}
            } elseif ($invoice->hasActiveSettlement()) {
                return back()->with('error', "यह इनवॉइस (#{$invNum}) सेटल (Paid) हो चुका है। इनवॉइस डिलीट या रिवर्ट करने से पहले कृपया इसका सेटलमेंट डिलीट करें।");
            }
        }

        if ($invoice->status !== 'pending') {
            // Revert Generated Invoice to Pending State (DO NOT DELETE RECORD)
            \App\Services\FarmerWalletService::reverseInvoiceDeductions(
                $invoice,
                "Invoice #{$invNum} reverted to pending by admin",
                Auth::id()
            );

            // Re-sync wallet balance
            $wallet = \App\Services\FarmerWalletService::getOrCreateWallet($invoice->farmer_id);
            $restoredBalance = (float) $wallet->balance;

            // Reset status to pending and reset wallet columns
            $invoice->update([
                'status' => 'pending',
                'is_edited' => false,
                'wallet_deducted_amount' => 0.00,
                'closing_wallet_balance' => $restoredBalance,
            ]);

            // Restore linked collections to pending status
            if (Schema::hasColumn('milk_collections', 'farmer_invoice_id')) {
                MilkCollection::where('farmer_invoice_id', $invoice->id)->update([
                    'payment_status' => 'pending',
                ]);
            }
            MilkCollection::where('farmer_id', $invoice->farmer_id)
                ->whereBetween('collection_date', [$invoice->period_start, $invoice->period_end])
                ->update([
                    'payment_status' => 'pending',
                ]);

            // Re-sync invoice metrics with restored data
            $this->syncInvoice($invoice);
            try { $invoice->farmer?->recalculateBalance(); } catch (\Throwable $e) {}

            AuditLog::log('Reverted Generated Farmer Invoice to Pending', 'FarmerInvoice', $invoice->id, ['number' => $invNum]);

            return redirect()->route('farmer-invoices.index', [
                'start_date' => $invoice->period_start->format('Y-m-d'),
                'end_date' => $invoice->period_end->format('Y-m-d'),
                'status_tab' => 'pending',
            ])->with('success', "जनरेटेड इनवॉइस #{$invNum} ({$farmerName}) को सफलतापूर्वक वापस पेंडिंग (Review & Verify) में भेज दिया गया है। डिडक्शन वॉलेट का बैलेंस वापस रीस्टोर कर दिया गया है।");
        }

        // Pending draft invoice deletion
        \App\Services\FarmerInvoiceService::deleteInvoice($invoice);

        AuditLog::log('Deleted Pending Farmer Invoice', 'FarmerInvoice', $invoice->id, ['number' => $invNum]);

        return redirect()->route('farmer-invoices.index', [
            'start_date' => $invoice->period_start->format('Y-m-d'),
            'end_date' => $invoice->period_end->format('Y-m-d'),
            'status_tab' => 'pending',
        ])->with('success', "पेंडिंग इनवॉइस #{$invNum} हटा दिया गया है।");
    }

    /**
     * Bulk Delete Invoices:
     * - Reverts generated invoices back to pending
     * - Deletes pending draft invoices
     */
    public function bulkDelete(Request $request)
    {
        $validated = $request->validate([
            'invoice_ids' => 'required|array',
            'invoice_ids.*' => 'exists:farmer_invoices,id',
        ]);

        $invoices = FarmerInvoice::whereIn('id', $validated['invoice_ids'])->get();
        $revertedCount = 0;
        $deletedCount = 0;
        $settledSkipped = 0;

        foreach ($invoices as $inv) {
            // Settled invoice with active settlement CANNOT be deleted or reverted. Must delete settlement first!
            if ($inv->hasActiveSettlement()) {
                $settledSkipped++;
                continue;
            }

            if ($inv->status !== 'pending') {
                // Revert generated invoice to pending
                \App\Services\FarmerWalletService::reverseInvoiceDeductions(
                    $inv,
                    "Invoice #{$inv->invoice_number} bulk reverted to pending",
                    Auth::id()
                );
                $wallet = \App\Services\FarmerWalletService::getOrCreateWallet($inv->farmer_id);
                $inv->update([
                    'status' => 'pending',
                    'is_edited' => false,
                    'wallet_deducted_amount' => 0.00,
                    'closing_wallet_balance' => (float) $wallet->balance,
                ]);
                if (Schema::hasColumn('milk_collections', 'farmer_invoice_id')) {
                    MilkCollection::where('farmer_invoice_id', $inv->id)->update([
                        'payment_status' => 'pending',
                    ]);
                }
                MilkCollection::where('farmer_id', $inv->farmer_id)
                    ->whereBetween('collection_date', [$inv->period_start, $inv->period_end])
                    ->update([
                        'payment_status' => 'pending',
                    ]);
                $this->syncInvoice($inv);
                try { $inv->farmer?->recalculateBalance(); } catch (\Throwable $e) {}
                $revertedCount++;
            } else {
                $fModel = $inv->farmer;
                \App\Services\FarmerInvoiceService::deleteInvoice($inv);
                try { $fModel?->recalculateBalance(); } catch (\Throwable $e) {}
                $deletedCount++;
            }
        }

        $msg = [];
        if ($revertedCount > 0) {
            $msg[] = "{$revertedCount} जनरेटेड इनवॉइस को वापस पेंडिंग (Review & Verify) में भेज दिया गया है और डिडक्शन वॉलेट रीस्टोर कर दिया गया है।";
        }
        if ($deletedCount > 0) {
            $msg[] = "{$deletedCount} पेंडिंग इनवॉइस हटा दिए गए हैं।";
        }
        if ($settledSkipped > 0) {
            $msg[] = "({$settledSkipped} सेटल्ड इनवॉइस को नहीं हटाया गया, क्योंकि उनका सेटलमेंट पूरा हो चुका है। रिवर्ट करने से पहले सेटलमेंट डिलीट करें।)";
        }

        return redirect()->route('farmer-invoices.index', [
            'start_date' => $request->input('start_date'),
            'end_date' => $request->input('end_date'),
            'status_tab' => 'pending',
        ])->with('success', implode(' ', $msg));
    }
}
