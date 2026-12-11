<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Models\MilkCollection;
use App\Models\Farmer;
use App\Models\CollectionCenter;
use App\Models\RateChart;
use App\Models\FarmerLedger;
use App\Models\Notification;
use App\Models\AuditLog;
use App\Models\SystemSetting;
use App\Models\FarmerInvoice;
use Carbon\Carbon;

class MilkCollectionController extends Controller
{
    /**
     * Build Collection & Rate configuration from SystemSetting (Center Information)
     */
    protected function getCollectionConfig(): array
    {
        $collectionType = SystemSetting::get('collection_type', 'FAT only');
        $milkTypeSetting = SystemSetting::get('milk_type', 'Cow, Buffalo');
        $shiftSetting = SystemSetting::get('collection_shift', 'Morning + Evening');
        $showPreviousCollection = SystemSetting::get('show_previous_collection', "Yesterday's both shift");
        $routeWiseCollection = SystemSetting::get('route_wise_collection', 'On');
        $farmerSearchMode = SystemSetting::get('farmer_search_mode', 'Both');
        $rateChartStatus = SystemSetting::get('rate_chart_status', 'On');
        $farmerWiseRate = SystemSetting::get('farmer_wise_rate', 'As per Rate Chart');
        $shiftMorningBonus = (float) SystemSetting::get('shift_wise_morning', '0.00');
        $shiftEveningBonus = (float) SystemSetting::get('shift_wise_evening', '0.00');

        $weighingFormat = SystemSetting::get('weighing_scale_format', 'Automatic + Manual');
        $fatFormat = SystemSetting::get('fat_format', 'Automatic + Manual');
        $snfFormat = SystemSetting::get('snf_format', 'Automatic + Manual');
        $clrFormat = SystemSetting::get('clr_lacto_format', 'Automatic + Manual');
        $amountRounding = SystemSetting::get('collection_amount_rounding', 'None');

        $centerDetails = json_decode(SystemSetting::get('center_details', '{}'), true) ?: [];
        $centerVehicleRoute = (!empty($centerDetails['vehicle_route']) && trim($centerDetails['vehicle_route']) !== '-')
            ? trim($centerDetails['vehicle_route'])
            : null;

        $additionTypes = \App\Services\CenterAdditionDeductionService::getAdditionTypes();
        $deductionTypes = \App\Services\CenterAdditionDeductionService::getDeductionTypes();

        $perLiterAddition = 0.0;
        foreach ($additionTypes as $add) {
            if ($add['is_all_farmers'] && (str_contains(strtolower($add['unit'] ?? ''), 'ltr') || str_contains(strtolower($add['unit'] ?? ''), 'liter'))) {
                $perLiterAddition += (float) $add['amount'];
            }
        }

        $perLiterDeduction = 0.0;
        foreach ($deductionTypes as $ded) {
            if ($ded['is_all_farmers'] && (str_contains(strtolower($ded['unit'] ?? ''), 'ltr') || str_contains(strtolower($ded['unit'] ?? ''), 'liter'))) {
                $perLiterDeduction += (float) $ded['amount'];
            }
        }

        $showFat = in_array($collectionType, [
            'FAT only',
            'FAT + SNF',
            'FAT + CLR',
            'FAT + CLR + Auto SNF',
            'FAT + SNF + Auto CLR',
        ]);

        $showClr = in_array($collectionType, [
            'CLR only',
            'FAT + CLR',
            'FAT + CLR + Auto SNF',
            'FAT + SNF + Auto CLR',
        ]);

        $showSnf = in_array($collectionType, [
            'FAT + SNF',
            'FAT + CLR + Auto SNF',
            'FAT + SNF + Auto CLR',
        ]);

        $autoSnf = ($collectionType === 'FAT + CLR + Auto SNF');
        $autoClr = ($collectionType === 'FAT + SNF + Auto CLR');

        if ($milkTypeSetting === 'Cow') {
            $allowedMilkTypes = ['cow'];
            $defaultMilkType = 'cow';
        } elseif ($milkTypeSetting === 'Buffalo') {
            $allowedMilkTypes = ['buffalo'];
            $defaultMilkType = 'buffalo';
        } else {
            $allowedMilkTypes = ['cow', 'buffalo'];
            $defaultMilkType = 'cow';
            // Respect default collection rate chart if user set Buffalo as default (and no Cow default exists)
            $hasCowDefault = RateChart::where('status', 'active')
                ->where(function ($q) { $q->where('category', 'collection')->orWhereNull('category')->orWhere('category', ''); })
                ->where('milk_type', 'cow')
                ->where('is_default', true)
                ->exists();
            $hasBuffaloDefault = RateChart::where('status', 'active')
                ->where(function ($q) { $q->where('category', 'collection')->orWhereNull('category')->orWhere('category', ''); })
                ->where('milk_type', 'buffalo')
                ->where('is_default', true)
                ->exists();
            if ($hasBuffaloDefault && !$hasCowDefault) {
                $defaultMilkType = 'buffalo';
            }
        }

        $autoShift = (date('H') >= 14) ? 'evening' : 'morning';
        if ($shiftSetting === 'Morning') {
            $allowedShifts = ['morning'];
            $defaultShift = 'morning';
        } elseif ($shiftSetting === 'Evening') {
            $allowedShifts = ['evening'];
            $defaultShift = 'evening';
        } else {
            $allowedShifts = ['morning', 'evening'];
            $defaultShift = $autoShift;
        }

        return [
            'collection_type' => $collectionType,
            'milk_type_setting' => $milkTypeSetting,
            'allowed_milk_types' => $allowedMilkTypes,
            'default_milk_type' => $defaultMilkType,
            'collection_shift_setting' => $shiftSetting,
            'allowed_shifts' => $allowedShifts,
            'default_shift' => $defaultShift,
            'show_previous_collection' => $showPreviousCollection,
            'route_wise_collection' => $routeWiseCollection,
            'farmer_search_mode' => $farmerSearchMode,
            'center_vehicle_route' => $centerVehicleRoute,
            'rate_chart_status' => $rateChartStatus,
            'farmer_wise_rate' => $farmerWiseRate,
            'shift_wise_morning' => $shiftMorningBonus,
            'shift_wise_evening' => $shiftEveningBonus,
            'weighing_scale_format' => $weighingFormat,
            'fat_format' => $fatFormat,
            'snf_format' => $snfFormat,
            'clr_lacto_format' => $clrFormat,
            'amount_rounding' => $amountRounding,
            'show_fat' => $showFat,
            'show_clr' => $showClr,
            'show_snf' => $showSnf,
            'auto_snf' => $autoSnf,
            'auto_clr' => $autoClr,
            'per_liter_addition' => round($perLiterAddition, 2),
            'per_liter_deduction' => round($perLiterDeduction, 2),
            'addition_types' => $additionTypes,
            'deduction_types' => $deductionTypes,
        ];
    }

    private function applyAmountRounding(float $amount, ?string $mode = null): float
    {
        $mode = $mode ?? SystemSetting::get('collection_amount_rounding', 'None');
        return match ($mode) {
            'Round' => (float) round($amount, 0),
            'Round Up' => (float) ceil($amount),
            'Round Down' => (float) floor($amount),
            default => round($amount, 2),
        };
    }

    /**
     * Resolve milk rate based on Collection Settings, Rate Chart Settings, Farmer Override & Charges
     */
    protected function resolveCollectionRate(
        float $fat,
        float $snf,
        float $clr,
        string $milkType,
        ?Farmer $farmer = null,
        ?int $centerId = null,
        string $shift = 'morning'
    ): array {
        $config = $this->getCollectionConfig();
        $collectionType = $config['collection_type'];

        // Normalize parameters according to active collection_type
        if (!$config['show_fat']) {
            $fat = 0.0;
        }
        if ($config['auto_snf'] && $fat > 0 && $clr > 0) {
            $snf = round(($clr / 4.0) + (0.21 * $fat) + 0.36, 2);
        } elseif ($config['auto_clr'] && $fat > 0 && $snf > 0) {
            $clr = round(($snf - (0.21 * $fat) - 0.36) * 4.0, 2);
        }
        if (!$config['show_snf']) {
            $snf = 0.0;
        }
        if (!$config['show_clr']) {
            $clr = 0.0;
        }

        $chartName = 'Standard Dairy Formula';
        $rate = 0.0;
        $pricingType = 'rate_chart';
        $chartId = null;

        // 1. Check if farmer is configured for Fixed Rate
        $isFixedPricing = false;
        if ($farmer) {
            if ($farmer->pricing_type === 'fixed_rate') {
                $isFixedPricing = true;
            } elseif (empty($farmer->pricing_type) && ($farmer->cow_milk_rate > 0 || $farmer->buffalo_milk_rate > 0) && !$farmer->rate_chart_id) {
                $isFixedPricing = true;
            }
        }

        if ($farmer && $isFixedPricing) {
            $pricingType = 'fixed_rate';
            $fixedRate = ($milkType === 'buffalo') ? (float)$farmer->buffalo_milk_rate : (float)$farmer->cow_milk_rate;
            if ($fixedRate <= 0) {
                $fixedRate = (float)($farmer->cow_milk_rate ?: $farmer->buffalo_milk_rate ?: 0);
            }
            $rate = round($fixedRate, 2);
            $chartName = "Fixed Rate (" . ucfirst($milkType) . " Milk)";
            $chartId = null;
            $effectiveDate = date('d/m/y');
            $rateStructure = "Fixed Rate • ₹" . number_format($rate, 2) . "/Ltr";
            $chartDetails = [
                'id' => null,
                'name' => "Fixed Rate (" . ucfirst($milkType) . ")",
                'milk_type' => ucfirst($milkType),
                'format' => 'Fixed Rate',
                'type' => 'Flat Rate',
                'effective_date' => $effectiveDate,
                'base_rate' => $rate,
                'fat_factor' => 0,
                'snf_factor' => 0,
                'fat_steps' => [],
                'snf_steps' => [],
                'fat_rules' => [],
                'snf_rules' => [],
            ];
        } elseif ($farmer && $farmer->custom_rate_override > 0 && $config['farmer_wise_rate'] !== 'As per Rate Chart') {
            if ($config['farmer_wise_rate'] === 'Fat Wise' && $fat > 0) {
                $rate = round($fat * (float) $farmer->custom_rate_override, 2);
                $chartName = "Farmer Fat Wise (₹{$farmer->custom_rate_override}/FAT)";
            } else {
                $rate = round((float) $farmer->custom_rate_override, 2);
                $chartName = "Custom Farmer Rate (₹" . number_format($rate, 2) . ")";
            }
        } elseif ($farmer && $farmer->custom_rate_override > 0 && $config['rate_chart_status'] === 'Off') {
            $rate = round((float) $farmer->custom_rate_override, 2);
            $chartName = "Custom Farmer Rate (₹" . number_format($rate, 2) . ")";
        } else {
            // 2. Match RateChart according to Dairy + Fat Range Auto-Detection + Farmer -> Center -> Default
            $chart = null;
            $allowed = true;
            $rateError = null;
            $detectedMilkType = $milkType;
            $autoDetected = false;

            if ($config['rate_chart_status'] !== 'Off') {
                $preferredFormat = match ($collectionType) {
                    'FAT only' => 'fat_only',
                    'FAT + CLR', 'CLR only' => 'fat_clr',
                    'Liter Only' => 'fixed_rate',
                    default => 'fat_snf',
                };

                $collectionChartsQuery = function () {
                    return RateChart::where('status', 'active')
                        ->where(function ($q) {
                            $q->where('category', 'collection')
                                ->orWhereNull('category')
                                ->orWhere('category', '');
                        });
                };

                $hasAnyChart = $collectionChartsQuery()->exists();

                if (!$hasAnyChart) {
                    $allowed = false;
                    $rate = 0.0;
                    $chartName = 'No Rate Chart Saved';
                    $chartId = null;
                    $effectiveDate = date('d/m/y');
                    $rateStructure = 'Rate Chart Missing';
                    $chartDetails = null;
                    $rateError = 'इस डेयरी के लिए कोई Rate Chart सेव नहीं है। Collection Entry करने से पहले कृपया Rate Chart बनाएं।';
                } else {
                    $findChart = function (string $targetType) use ($collectionChartsQuery, $preferredFormat, $farmer, $centerId) {
                        if ($farmer && $farmer->rate_chart_id) {
                            $assignedChart = $collectionChartsQuery()
                                ->where('id', $farmer->rate_chart_id)
                                ->where('milk_type', $targetType)
                                ->first();
                            if ($assignedChart) return $assignedChart;
                        }
                        if ($centerId || ($farmer && $farmer->collection_center_id)) {
                            $cid = $centerId ?: $farmer->collection_center_id;
                            $center = CollectionCenter::find($cid);
                            if ($center && $center->rate_chart_id) {
                                $centerChart = $collectionChartsQuery()
                                    ->where('id', $center->rate_chart_id)
                                    ->where('milk_type', $targetType)
                                    ->first();
                                if ($centerChart) return $centerChart;
                            }
                        }
                        return $collectionChartsQuery()
                            ->where('milk_type', $targetType)
                            ->where('is_default', true)
                            ->orderByRaw('CASE WHEN format = ? THEN 0 ELSE 1 END', [$preferredFormat])
                            ->latest('id')
                            ->first()
                            ?? $collectionChartsQuery()
                                ->where('milk_type', $targetType)
                                ->where('format', $preferredFormat)
                                ->latest('id')
                                ->first()
                            ?? $collectionChartsQuery()
                                ->where('milk_type', $targetType)
                                ->latest('id')
                                ->first();
                    };

                    $cowChart = $findChart('cow');
                    $buffaloChart = $findChart('buffalo');
                    $mixedChart = $findChart('mixed');

                    if ($collectionType !== 'Liter Only' && $fat > 0) {
                        // Auto-detect Milk Type from configured Fat Ranges of Cow & Buffalo Rate Charts
                        $cowMatches = $cowChart && $cowChart->supportsFat($fat);
                        $buffaloMatches = $buffaloChart && $buffaloChart->supportsFat($fat);
                        $mixedMatches = $mixedChart && $mixedChart->supportsFat($fat);

                        if ($cowMatches && !$buffaloMatches) {
                            $chart = $cowChart;
                            $detectedMilkType = 'cow';
                            $autoDetected = true;
                        } elseif ($buffaloMatches && !$cowMatches) {
                            $chart = $buffaloChart;
                            $detectedMilkType = 'buffalo';
                            $autoDetected = true;
                        } elseif ($cowMatches && $buffaloMatches) {
                            // Both match (overlapping ranges): respect requested milkType
                            if ($milkType === 'buffalo') {
                                $chart = $buffaloChart;
                                $detectedMilkType = 'buffalo';
                            } else {
                                $chart = $cowChart;
                                $detectedMilkType = 'cow';
                            }
                            $autoDetected = true;
                        } elseif ($mixedMatches) {
                            $chart = $mixedChart;
                            $detectedMilkType = in_array($milkType, ['cow', 'buffalo']) ? $milkType : 'cow';
                            $autoDetected = true;
                        } else {
                            // Fat does not fall in ANY configured Rate Chart range for this dairy
                            $allowed = false;
                            $rate = 0.0;
                            $chart = null;
                            $chartName = 'Fat Out of Range';
                            $chartId = null;
                            $effectiveDate = date('d/m/y');
                            $rateStructure = 'No Matching Rate Chart';
                            $chartDetails = null;
                            $ranges = [];
                            if ($cowChart) {
                                $r = $cowChart->getFatRange();
                                $ranges[] = "Cow: {$r['min']}–{$r['max']}";
                            }
                            if ($buffaloChart) {
                                $r = $buffaloChart->getFatRange();
                                $ranges[] = "Buffalo: {$r['min']}–{$r['max']}";
                            }
                            $rangeText = !empty($ranges) ? ' (' . implode(', ', $ranges) . ')' : '';
                            $rateError = "Fat {$fat}% इस डेयरी के किसी भी सक्रिय Rate Chart की निर्धारित Fat Range में नहीं है{$rangeText}।";
                        }
                    } else {
                        // Liter Only OR Fat = 0 (initial page load before Fat entry)
                        $chart = ($milkType === 'buffalo' ? $buffaloChart : $cowChart) ?? $mixedChart;
                        if (!$chart && $collectionType === 'Liter Only') {
                            $allowed = false;
                            $rate = 0.0;
                            $chartName = ucfirst($milkType) . ' Rate Chart Missing';
                            $chartId = null;
                            $effectiveDate = date('d/m/y');
                            $rateStructure = 'Rate Chart Missing';
                            $chartDetails = null;
                            $rateError = ucfirst($milkType) . " Milk के लिए इस डेयरी में कोई सक्रिय Rate Chart सेव नहीं है।";
                        } elseif (!$chart) {
                            $chart = $cowChart ?? $buffaloChart ?? $mixedChart;
                            if ($chart && in_array($chart->milk_type, ['cow', 'buffalo'])) {
                                $detectedMilkType = $chart->milk_type;
                            }
                        }
                    }
                }
            }

            if ($chart && $allowed) {
                $rate = ($fat > 0 || $collectionType === 'Liter Only' || $chart->format === 'fixed_rate' || $chart->calculation_type === 'flat')
                    ? $chart->calculateRate($fat, $snf, $clr, $collectionType)
                    : 0.00;
                $chartName = $chart->name;
                $chartId = $chart->id;
                $effectiveDate = $chart->effective_date ? $chart->effective_date->format('d/m/y') : date('d/m/y');

                $formatLabel = match ($chart->format) {
                    'fat_only' => 'FAT Only',
                    'fat_clr' => 'FAT + CLR',
                    'fixed_rate' => 'Fixed Rate',
                    default => 'FAT + SNF',
                };
                $typeLabel = match ($chart->type) {
                    'rate_per_kg' => 'Rate Per Kg',
                    'increase_per_point' => 'Increase / 0.1 Pt',
                    'matrix_slab' => 'Matrix Slab',
                    'flat' => 'Flat Rate',
                    default => ($chart->calculation_type === 'flat' ? 'Flat Rate' : 'Formula (FAT×' . ($chart->fat_factor ?: 6.5) . ' + SNF×' . ($chart->snf_factor ?: 4.2) . ')'),
                };
                $rateStructure = ($collectionType === 'Liter Only')
                    ? "Liter Only • Fixed ₹" . number_format($rate, 2) . "/Ltr"
                    : "{$formatLabel} • {$typeLabel}";

                $chartDetails = [
                    'id' => $chart->id,
                    'name' => $chart->name,
                    'milk_type' => ucfirst($chart->milk_type),
                    'format' => $formatLabel,
                    'type' => $typeLabel,
                    'effective_date' => $effectiveDate,
                    'base_rate' => (float) ($chart->fixed_rate > 0 ? $chart->fixed_rate : ($chart->starting_amount > 0 ? $chart->starting_amount : $chart->base_rate)),
                    'fat_factor' => (float) ($chart->fat_factor ?: 6.5),
                    'snf_factor' => (float) ($chart->snf_factor ?: 4.2),
                    'fat_range' => $chart->getFatRange(),
                    'fat_steps' => is_array($chart->fat_steps) ? $chart->fat_steps : (json_decode($chart->fat_steps ?? '[]', true) ?: []),
                    'snf_steps' => is_array($chart->snf_steps) ? $chart->snf_steps : (json_decode($chart->snf_steps ?? '[]', true) ?: []),
                    'fat_rules' => is_array($chart->fat_rules) ? $chart->fat_rules : (json_decode($chart->fat_rules ?? '[]', true) ?: []),
                    'snf_rules' => is_array($chart->snf_rules) ? $chart->snf_rules : (json_decode($chart->snf_rules ?? '[]', true) ?: []),
                ];
            } elseif ($allowed && $config['rate_chart_status'] === 'Off') {
                // Only when Rate Chart is explicitly turned OFF in settings
                if ($collectionType === 'Liter Only') {
                    $rate = ($milkType === 'buffalo') ? 55.00 : 38.00;
                } elseif ($collectionType === 'FAT only') {
                    $rate = round($fat * ($milkType === 'buffalo' ? 10.50 : 9.50), 2);
                } elseif ($collectionType === 'CLR only') {
                    $rate = round($clr * ($milkType === 'buffalo' ? 1.85 : 1.45), 2);
                } else {
                    $effectiveSnf = $snf > 0 ? $snf : (($clr > 0 && $fat > 0) ? (($clr / 4.0) + (0.21 * $fat) + 0.36) : 8.5);
                    $rate = ($milkType === 'buffalo')
                        ? (($fat * 7.2) + ($effectiveSnf * 4.5))
                        : (($fat * 6.8) + ($effectiveSnf * 4.1));
                    $rate = round($rate, 2);
                }
                $chartName = ucfirst($milkType) . ' Standard Rate (Chart Off)';
                $chartId = null;
                $effectiveDate = date('d/m/y');
                $rateStructure = $collectionType . ' • Standard Rate';
                $chartDetails = null;
            }
        }

        if (!isset($allowed)) {
            $allowed = true;
            $rateError = null;
            $detectedMilkType = $milkType;
            $autoDetected = false;
        }

        if (!isset($effectiveDate)) {
            $effectiveDate = date('d/m/y');
            $rateStructure = $collectionType . ' • Custom Farmer Override';
            $chartDetails = null;
        }

        // 4. Apply Shift-wise Rate Bonus from Rate Chart Settings
        $shiftBonus = ($shift === 'evening') ? $config['shift_wise_evening'] : $config['shift_wise_morning'];
        if ($allowed && $rate > 0 && $shiftBonus != 0) {
            $rate = max(0.0, round($rate + $shiftBonus, 2));
            $sign = $shiftBonus > 0 ? '+' : '';
            $chartName .= " ({$sign}₹" . number_format($shiftBonus, 2) . " {$shift})";
        }

        return [
            'allowed' => $allowed,
            'rate_error' => $rateError,
            'detected_milk_type' => $detectedMilkType,
            'milk_type' => $detectedMilkType,
            'auto_detected' => $autoDetected,
            'rate' => round($rate, 2),
            'pricing_type' => $pricingType,
            'fat' => $fat,
            'snf' => $snf,
            'clr' => $clr,
            'chart_id' => $chartId ?? null,
            'chart_name' => $chartName,
            'effective_date' => $effectiveDate,
            'rate_structure' => $rateStructure,
            'chart_details' => $chartDetails,
            'collection_type' => $collectionType,
            'per_liter_addition' => $config['per_liter_addition'],
            'per_liter_deduction' => $config['per_liter_deduction'],
        ];
    }

    /**
     * Get summary of active collection Rate Charts for the current Dairy.
     */
    protected function getDairyRateChartSummary(): array
    {
        $charts = RateChart::where('status', 'active')
            ->where(function ($q) {
                $q->where('category', 'collection')
                    ->orWhereNull('category')
                    ->orWhere('category', '');
            })
            ->orderByDesc('is_default')
            ->latest('id')
            ->get();

        $cowChart = $charts->firstWhere('milk_type', 'cow');
        $buffaloChart = $charts->firstWhere('milk_type', 'buffalo');
        $mixedChart = $charts->firstWhere('milk_type', 'mixed');

        return [
            'has_any' => $charts->isNotEmpty(),
            'has_cow' => (bool) ($cowChart || $mixedChart),
            'has_buffalo' => (bool) ($buffaloChart || $mixedChart),
            'cow_chart_name' => $cowChart?->name ?? $mixedChart?->name,
            'buffalo_chart_name' => $buffaloChart?->name ?? $mixedChart?->name,
            'cow_range' => $cowChart ? $cowChart->getFatRange() : ($mixedChart ? $mixedChart->getFatRange() : null),
            'buffalo_range' => $buffaloChart ? $buffaloChart->getFatRange() : ($mixedChart ? $mixedChart->getFatRange() : null),
        ];
    }

    /**
     * Compute Shift Summary (Cow, Buffalo, Total B+C) & Previous Collection (Yesterday + 5-Day Avg Fat)
     */
    protected function getShiftAndPreviousStats(string $date, string $shift, ?int $farmerId = null): array
    {
        try {
            $targetDate = Carbon::parse($date);
        } catch (\Throwable $e) {
            $targetDate = Carbon::today();
        }
        $dateStr = $targetDate->format('Y-m-d');
        $shift = in_array($shift, ['morning', 'evening']) ? $shift : 'morning';

        // 1. Shift Summary for Date & Shift
        $shiftBase = MilkCollection::whereDate('collection_date', $dateStr)->where('shift', $shift);

        $cowQuery = (clone $shiftBase)->where('milk_type', 'cow');
        $cowMembers = (clone $cowQuery)->distinct('farmer_id')->count('farmer_id');
        $cowMilk = round((float) (clone $cowQuery)->sum('quantity_liters'), 2);
        $cowFat = round((float) ((clone $cowQuery)->avg('fat') ?? 0), 1);
        $cowSnf = round((float) ((clone $cowQuery)->avg('snf') ?? 0), 1);
        $cowAmount = round((float) (clone $cowQuery)->sum('net_amount'), 2);

        $bufQuery = (clone $shiftBase)->where('milk_type', 'buffalo');
        $bufMembers = (clone $bufQuery)->distinct('farmer_id')->count('farmer_id');
        $bufMilk = round((float) (clone $bufQuery)->sum('quantity_liters'), 2);
        $bufFat = round((float) ((clone $bufQuery)->avg('fat') ?? 0), 1);
        $bufSnf = round((float) ((clone $bufQuery)->avg('snf') ?? 0), 1);
        $bufAmount = round((float) (clone $bufQuery)->sum('net_amount'), 2);

        $totalMembers = (clone $shiftBase)->distinct('farmer_id')->count('farmer_id');
        $totalMilk = round((float) (clone $shiftBase)->sum('quantity_liters'), 2);
        $totalFat = round((float) ((clone $shiftBase)->avg('fat') ?? 0), 1);
        $totalSnf = round((float) ((clone $shiftBase)->avg('snf') ?? 0), 1);
        $totalAmount = round((float) (clone $shiftBase)->sum('net_amount'), 2);
        $sampleNo = (clone $shiftBase)->count() + 1;

        // 2. Previous Collection (Yesterday Morning, Yesterday Evening, Previous Shift, 5-Day Avg Fat)
        $showPrevSetting = SystemSetting::get('show_previous_collection', "Yesterday's both shift");
        $yesterday = $targetDate->copy()->subDay();
        $yesterdayStr = $yesterday->format('Y-m-d');
        $fiveDaysStart = $targetDate->copy()->subDays(5)->format('Y-m-d');

        $prevShiftDateObj = ($shift === 'evening') ? $targetDate->copy() : $yesterday->copy();
        $prevShiftDateStr = $prevShiftDateObj->format('Y-m-d');
        $prevShiftType = ($shift === 'evening') ? 'morning' : 'evening';

        if ($farmerId) {
            $mCol = MilkCollection::where('farmer_id', $farmerId)
                ->whereDate('collection_date', $yesterdayStr)
                ->where('shift', 'morning')
                ->latest('id')
                ->first();
            $eCol = MilkCollection::where('farmer_id', $farmerId)
                ->whereDate('collection_date', $yesterdayStr)
                ->where('shift', 'evening')
                ->latest('id')
                ->first();
            $pCol = MilkCollection::where('farmer_id', $farmerId)
                ->whereDate('collection_date', $prevShiftDateStr)
                ->where('shift', $prevShiftType)
                ->latest('id')
                ->first();

            $morningText = $mCol
                ? number_format((float) $mCol->quantity_liters, 1) . ' L | FAT: ' . number_format((float) ($mCol->fat ?? 0), 1) . '% | CLR: ' . number_format((float) ($mCol->clr ?? 0), 1) . ' (₹' . number_format((float) $mCol->net_amount, 2) . ')'
                : 'No entry';
            $eveningText = $eCol
                ? number_format((float) $eCol->quantity_liters, 1) . ' L | FAT: ' . number_format((float) ($eCol->fat ?? 0), 1) . '% | CLR: ' . number_format((float) ($eCol->clr ?? 0), 1) . ' (₹' . number_format((float) $eCol->net_amount, 2) . ')'
                : 'No entry';
            $prevShiftText = $pCol
                ? number_format((float) $pCol->quantity_liters, 1) . ' L | FAT: ' . number_format((float) ($pCol->fat ?? 0), 1) . '% | CLR: ' . number_format((float) ($pCol->clr ?? 0), 1) . ' (₹' . number_format((float) $pCol->net_amount, 2) . ')'
                : 'No entry';

            $avgFat5Days = round((float) (MilkCollection::where('farmer_id', $farmerId)
                ->whereBetween('collection_date', [$fiveDaysStart, $dateStr])
                ->where('fat', '>', 0)
                ->avg('fat') ?? 0), 2);
            $avgClr5Days = round((float) (MilkCollection::where('farmer_id', $farmerId)
                ->whereBetween('collection_date', [$fiveDaysStart, $dateStr])
                ->where('clr', '>', 0)
                ->avg('clr') ?? 0), 1);
        } else {
            $mQuery = MilkCollection::whereDate('collection_date', $yesterdayStr)->where('shift', 'morning');
            $eQuery = MilkCollection::whereDate('collection_date', $yesterdayStr)->where('shift', 'evening');
            $pQuery = MilkCollection::whereDate('collection_date', $prevShiftDateStr)->where('shift', $prevShiftType);

            $mLtr = (float) (clone $mQuery)->sum('quantity_liters');
            $mFat = (float) ((clone $mQuery)->avg('fat') ?? 0);
            $mClr = (float) ((clone $mQuery)->avg('clr') ?? 0);
            $mAmt = (float) (clone $mQuery)->sum('net_amount');

            $eLtr = (float) (clone $eQuery)->sum('quantity_liters');
            $eFat = (float) ((clone $eQuery)->avg('fat') ?? 0);
            $eClr = (float) ((clone $eQuery)->avg('clr') ?? 0);
            $eAmt = (float) (clone $eQuery)->sum('net_amount');

            $pLtr = (float) (clone $pQuery)->sum('quantity_liters');
            $pFat = (float) ((clone $pQuery)->avg('fat') ?? 0);
            $pClr = (float) ((clone $pQuery)->avg('clr') ?? 0);
            $pAmt = (float) (clone $pQuery)->sum('net_amount');

            $morningText = $mLtr > 0
                ? number_format($mLtr, 1) . ' L | FAT: ' . number_format($mFat, 1) . '% | CLR: ' . number_format($mClr, 1) . ' (₹' . number_format($mAmt, 2) . ')'
                : 'No entry';
            $eveningText = $eLtr > 0
                ? number_format($eLtr, 1) . ' L | FAT: ' . number_format($eFat, 1) . '% | CLR: ' . number_format($eClr, 1) . ' (₹' . number_format($eAmt, 2) . ')'
                : 'No entry';
            $prevShiftText = $pLtr > 0
                ? number_format($pLtr, 1) . ' L | FAT: ' . number_format($pFat, 1) . '% | CLR: ' . number_format($pClr, 1) . ' (₹' . number_format($pAmt, 2) . ')'
                : 'No entry';

            $avgFat5Days = round((float) (MilkCollection::whereBetween('collection_date', [$fiveDaysStart, $dateStr])
                ->where('fat', '>', 0)
                ->avg('fat') ?? 0), 2);
            $avgClr5Days = round((float) (MilkCollection::whereBetween('collection_date', [$fiveDaysStart, $dateStr])
                ->where('clr', '>', 0)
                ->avg('clr') ?? 0), 1);
        }

        return [
            'sample_no' => $sampleNo,
            'shift_summary' => [
                'date_label' => Carbon::parse($dateStr)->format('d/m/y') . ' - ' . ucfirst($shift),
                'cow' => [
                    'members' => $cowMembers,
                    'milk' => number_format($cowMilk, 2, '.', ''),
                    'avg_fat' => number_format($cowFat, 1, '.', ''),
                    'avg_snf' => number_format($cowSnf, 1, '.', ''),
                    'amount' => number_format($cowAmount, 2, '.', ''),
                ],
                'buffalo' => [
                    'members' => $bufMembers,
                    'milk' => number_format($bufMilk, 2, '.', ''),
                    'avg_fat' => number_format($bufFat, 1, '.', ''),
                    'avg_snf' => number_format($bufSnf, 1, '.', ''),
                    'amount' => number_format($bufAmount, 2, '.', ''),
                ],
                'total' => [
                    'members' => $totalMembers,
                    'milk' => number_format($totalMilk, 2, '.', ''),
                    'avg_fat' => number_format($totalFat, 1, '.', ''),
                    'avg_snf' => number_format($totalSnf, 1, '.', ''),
                    'amount' => number_format($totalAmount, 2, '.', ''),
                ],
            ],
            'previous_collection' => [
                'mode' => $showPrevSetting,
                'yesterday_date' => $yesterday->format('d/m/y'),
                'morning' => $morningText,
                'evening' => $eveningText,
                'prev_shift_date' => $prevShiftDateObj->format('d/m/y'),
                'prev_shift_type' => $prevShiftType,
                'prev_shift_text' => $prevShiftText,
                'avg_fat_5_days' => number_format($avgFat5Days, 2, '.', '') . '%',
                'avg_clr_5_days' => number_format($avgClr5Days, 1, '.', ''),
            ],
        ];
    }

    /**
     * Milk Collections Listing & Quick Modal Dashboard
     */
    public function index(Request $request)
    {
        $query = MilkCollection::with(['farmer.route', 'collectionCenter', 'operator']);

        // Date or Date Range Filter
        if ($request->filled('from_date') && $request->filled('to_date')) {
            $query->whereBetween('collection_date', [$request->from_date, $request->to_date]);
        } elseif ($request->filled('from_date')) {
            $query->whereDate('collection_date', '>=', $request->from_date);
        } elseif ($request->filled('to_date')) {
            $query->whereDate('collection_date', '<=', $request->to_date);
        } elseif ($request->filled('date')) {
            $query->whereDate('collection_date', $request->date);
        } else {
            // Default to today
            $query->whereDate('collection_date', Carbon::today());
        }

        // Shift Filter
        if ($request->filled('shift')) {
            $query->where('shift', $request->shift);
        }

        // Center Filter
        if ($request->filled('center_id')) {
            $query->where('collection_center_id', $request->center_id);
        }

        // Route Filter
        if ($request->filled('route_id')) {
            $query->whereHas('farmer', function ($q) use ($request) {
                $q->where('route_id', $request->route_id);
            });
        }

        // Milk Type Filter
        if ($request->filled('milk_type')) {
            $query->where('milk_type', $request->milk_type);
        }

        // Farmer Search Filter
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($outer) use ($search) {
                $outer->where('receipt_number', 'like', "%{$search}%")
                      ->orWhereHas('farmer', function ($q) use ($search) {
                          $q->where('name', 'like', "%{$search}%")
                            ->orWhere('farmer_code', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                      });
            });
        }

        // CSV Export Support
        if ($request->get('export') === 'csv') {
            $rows = (clone $query)->latest()->get();
            $filename = 'milk_collections_' . date('Y_m_d_His') . '.csv';
            $headers = [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            ];
            $callback = function () use ($rows) {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['Sample/Receipt', 'Date', 'Shift', 'Farmer Code', 'Farmer Name', 'Milk Type', 'Ltr', 'FAT (%)', 'CLR', 'SNF (%)', 'Rate (Rs)', 'Amount (Rs)']);
                foreach ($rows as $r) {
                    fputcsv($out, [
                        $r->receipt_number,
                        $r->collection_date ? $r->collection_date->format('d/m/y') : '',
                        ucfirst($r->shift),
                        $r->farmer->farmer_code ?? '',
                        $r->farmer->name ?? '',
                        ucfirst($r->milk_type),
                        $r->quantity_liters,
                        $r->fat,
                        $r->clr ?? '',
                        $r->snf,
                        $r->applied_rate,
                        $r->net_amount,
                    ]);
                }
                fclose($out);
            };
            return response()->stream($callback, 200, $headers);
        }

        $collections = $query->latest()->paginate(min(500, max(10, (int) request('per_page', 25))))->withQueryString();

        // Metrics Summary on Filtered Scope
        $todayTotalLiters = (clone $query)->sum('quantity_liters');
        $todayTotalAmount = (clone $query)->sum('net_amount');
        $avgFat = (clone $query)->avg('fat') ?? 0;
        $avgSnf = (clone $query)->avg('snf') ?? 0;

        // Master Data for Filters & In-Page Collection Dashboard
        $centers = CollectionCenter::where('status', 'active')->get();
        if ($centers->isEmpty()) {
            $centers = CollectionCenter::all();
        }
        $routes = \App\Models\DeliveryRoute::orderBy('name')->get();
        $farmers = Farmer::with('route')->orderBy('farmer_code')->get();
        $rateCharts = RateChart::where('status', 'active')->get();
        $collectionConfig = $this->getCollectionConfig();
        $currentShift = $collectionConfig['default_shift'];
        $today = Carbon::today()->format('Y-m-d');
        $nextReceipt = MilkCollection::generateNextReceiptNumber();

        $liveStats = $this->getShiftAndPreviousStats($today, $currentShift, null);
        $initialRateInfo = $this->resolveCollectionRate(
            0.0,
            0.0,
            0.0,
            $collectionConfig['default_milk_type'],
            null,
            $centers->first()->id ?? null,
            $currentShift
        );

        // Data for Tab 2: Milk Sales & Tab 3: Product Sales
        $buyers = \App\Models\Buyer::where('status', 'active')->orderBy('name')->get();
        $vehicles = \App\Models\Vehicle::where('status', 'available')->orWhere('status', 'on_duty')->orderBy('vehicle_number')->get();
        $recentMilkSales = \App\Models\MilkSale::with(['buyer', 'vehicle'])->latest('id')->take(30)->get();
        $products = \App\Models\Product::orderBy('name')->get();
        $recentProductSales = \App\Models\ProductSale::with(['product', 'farmer'])->latest('id')->take(30)->get();

        // Data for Tab 4: Farmer Deductions (Unified with /deductions)
        $deductionType = $request->get('deduction_type', 'all');
        $deductionSearch = $request->get('deduction_search');
        $deductionPerPage = min(500, max(10, (int) $request->get('per_page', $request->get('deduction_per_page', 25))));

        $deductionFarmersQuery = Farmer::where('status', 'active');
        if (!empty($deductionSearch)) {
            $deductionFarmersQuery->where(function ($q) use ($deductionSearch) {
                $q->where('name', 'like', "%{$deductionSearch}%")
                  ->orWhere('farmer_code', 'like', "%{$deductionSearch}%")
                  ->orWhere('phone', 'like', "%{$deductionSearch}%");
            });
        }
        $deductionFarmersQuery->where(function ($q) use ($deductionType) {
            $typeFilterSql = ($deductionType && $deductionType !== 'all') ? " AND deduction_type = ?" : "";
            $bindings = ($deductionType && $deductionType !== 'all') ? [$deductionType] : [];
            $q->whereRaw(
                "ABS(COALESCE((SELECT SUM(CASE WHEN transaction_type = 'given' THEN amount WHEN transaction_type = 'received' THEN -amount ELSE 0 END) FROM farmer_deductions WHERE farmer_deductions.farmer_id = farmers.id AND deduction_type != 'advance_recovery'{$typeFilterSql}), 0)) > 0.01",
                $bindings
            );
            if (!$deductionType || $deductionType === 'all') {
                $q->orWhereHas('productSales', function ($sq) {
                    $sq->where('remaining_amount', '>', 0);
                });
            }
        });
        $deductionFarmersQuery->with([
            'deductions' => function ($q) use ($deductionType) {
                $q->where('deduction_type', '!=', 'advance_recovery');
                if ($deductionType && $deductionType !== 'all') {
                    $q->where('deduction_type', $deductionType);
                }
                $q->latest('entry_date');
            },
            'productSales' => function ($sq) {
                $sq->where('remaining_amount', '>', 0);
            },
        ]);
        $deductionFarmers = $deductionFarmersQuery->orderBy('name')->paginate($deductionPerPage, ['*'], 'ded_page')->withQueryString();

        $deductionTotalGiven = 0;
        $deductionTotalReceived = 0;
        $deductionTotalUnpaidSales = 0;
        if (\Illuminate\Support\Facades\Schema::hasTable('farmer_deductions')) {
            $deductionTotalGiven = (float) \App\Models\FarmerDeduction::where('transaction_type', 'given')
                ->where('deduction_type', '!=', 'advance_recovery')
                ->sum('amount');
            $deductionTotalReceived = (float) \App\Models\FarmerDeduction::where('transaction_type', 'received')
                ->where('deduction_type', '!=', 'advance_recovery')
                ->sum('amount');
        }
        if (\Illuminate\Support\Facades\Schema::hasTable('product_sales')) {
            $deductionTotalUnpaidSales = (float) \App\Models\ProductSale::where('remaining_amount', '>', 0)->sum('remaining_amount');
        }
        $netDeductionBalance = max(0, round(($deductionTotalGiven - $deductionTotalReceived) + $deductionTotalUnpaidSales, 2));

        $deductionFarmerColumns = ['id', 'farmer_code', 'name', 'phone'];
        if (\Illuminate\Support\Facades\Schema::hasColumn('farmers', 'name_hi')) {
            $deductionFarmerColumns[] = 'name_hi';
        }
        $allDeductionFarmers = Farmer::where('status', 'active')->orderBy('name')->get($deductionFarmerColumns);

        \App\Models\DeductionCategory::ensureTableExistsAndSeeded();
        $deductionCategories = \App\Models\DeductionCategory::where('status', 'active')->orderBy('name')->get();
        $deductionTypesList = \App\Models\DeductionCategory::getActiveList();
        if (empty($deductionTypesList)) {
            $deductionTypesList = [
                'cattle_feed' => 'Cattle Feed (पशु आहार)',
                'medicine' => 'Medicine (दवाई)',
                'ghee_butter' => 'Ghee / Butter',
                'doctor_fee' => 'Doctor Fee',
                'insurance' => 'Insurance',
                'advance_recovery' => 'Advance Recovery',
                'store_purchase' => 'Store Purchase',
                'equipment' => 'Equipment / बर्तन',
            ];
        }

        $activeTab = $request->get('tab', 'collections');
        $rateChartSummary = $this->getDairyRateChartSummary();

        return view('collections.index', compact(
            'collections',
            'todayTotalLiters',
            'todayTotalAmount',
            'avgFat',
            'avgSnf',
            'centers',
            'routes',
            'farmers',
            'rateCharts',
            'currentShift',
            'today',
            'nextReceipt',
            'collectionConfig',
            'liveStats',
            'initialRateInfo',
            'rateChartSummary',
            'buyers',
            'vehicles',
            'recentMilkSales',
            'products',
            'recentProductSales',
            'activeTab',
            'deductionFarmers',
            'allDeductionFarmers',
            'deductionType',
            'deductionSearch',
            'deductionPerPage',
            'deductionTotalGiven',
            'deductionTotalReceived',
            'netDeductionBalance',
            'deductionTypesList',
            'deductionCategories'
        ));
    }

    /**
     * Collection History (Table-only view with Date, Time, Route, Shift, Milk Type & Search filters)
     */
    public function history(Request $request)
    {
        $query = MilkCollection::with(['farmer.route', 'collectionCenter', 'operator']);

        // Optional Date Range Filter (shows all history by default)
        if ($request->filled('from_date') && $request->filled('to_date')) {
            $query->whereBetween('collection_date', [$request->from_date, $request->to_date]);
        } elseif ($request->filled('from_date')) {
            $query->whereDate('collection_date', '>=', $request->from_date);
        } elseif ($request->filled('to_date')) {
            $query->whereDate('collection_date', '<=', $request->to_date);
        }

        // Optional Time Range Filter (on created_at time)
        if ($request->filled('from_time')) {
            $fromTime = strlen($request->from_time) === 5 ? $request->from_time . ':00' : $request->from_time;
            $query->whereTime('created_at', '>=', $fromTime);
        }
        if ($request->filled('to_time')) {
            $toTime = strlen($request->to_time) === 5 ? $request->to_time . ':59' : $request->to_time;
            $query->whereTime('created_at', '<=', $toTime);
        }

        // Shift Filter
        if ($request->filled('shift')) {
            $query->where('shift', $request->shift);
        }

        // Route Filter
        if ($request->filled('route_id')) {
            $query->whereHas('farmer', function ($q) use ($request) {
                $q->where('route_id', $request->route_id);
            });
        }

        // Milk Type Filter
        if ($request->filled('milk_type')) {
            $query->where('milk_type', $request->milk_type);
        }

        // Search Filter
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($outer) use ($search) {
                $outer->where('receipt_number', 'like', "%{$search}%")
                      ->orWhereHas('farmer', function ($q) use ($search) {
                          $q->where('name', 'like', "%{$search}%")
                            ->orWhere('farmer_code', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                      });
            });
        }

        // CSV Export Support
        if ($request->get('export') === 'csv') {
            $rows = (clone $query)->orderByDesc('collection_date')->orderByDesc('id')->get();
            $filename = 'collection_history_' . date('Y_m_d_His') . '.csv';
            $headers = [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            ];
            $callback = function () use ($rows) {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['Receipt No', 'Date', 'Time', 'Farmer Code', 'Farmer Name', 'Route', 'Shift', 'Milk Type', 'Ltr', 'FAT (%)', 'CLR', 'SNF (%)', 'Rate (Rs)', 'Amount (Rs)']);
                foreach ($rows as $r) {
                    fputcsv($out, [
                        $r->receipt_number,
                        $r->collection_date ? $r->collection_date->format('d/m/Y') : '',
                        $r->created_at ? $r->created_at->format('h:i A') : '',
                        $r->farmer->farmer_code ?? '',
                        $r->farmer->name ?? '',
                        $r->farmer->route->name ?? '',
                        ucfirst($r->shift),
                        ucfirst($r->milk_type),
                        $r->quantity_liters,
                        $r->fat,
                        $r->clr ?? '',
                        $r->snf,
                        $r->applied_rate,
                        $r->net_amount,
                    ]);
                }
                fclose($out);
            };
            return response()->stream($callback, 200, $headers);
        }

        $totalLiters = (float) (clone $query)->sum('quantity_liters');
        $totalAmount = (float) (clone $query)->sum('net_amount');
        $avgFat = (float) ((clone $query)->avg('fat') ?? 0);
        $avgSnf = (float) ((clone $query)->avg('snf') ?? 0);

        $collections = $query->orderByDesc('collection_date')
            ->orderByDesc('id')
            ->paginate(min(500, max(10, (int) $request->get('per_page', 25))))
            ->withQueryString();

        $routes = \App\Models\DeliveryRoute::orderBy('name')->get();
        $collectionConfig = $this->getCollectionConfig();

        return view('collections.history', compact(
            'collections',
            'routes',
            'collectionConfig',
            'totalLiters',
            'totalAmount',
            'avgFat',
            'avgSnf'
        ));
    }

    /**
     * Bulk round off existing milk collection amounts for a selected date range.
     */
    public function bulkRoundOff(Request $request)
    {
        @set_time_limit(300);

        $validated = $request->validate([
            'from_date' => 'required|date',
            'to_date' => 'required|date|after_or_equal:from_date',
            'rounding_mode' => 'required|in:None,Round,Round Up,Round Down',
        ]);

        $collections = MilkCollection::whereBetween('collection_date', [$validated['from_date'], $validated['to_date']])
            ->get();

        if ($collections->isEmpty()) {
            return back()->with('error', 'Selected date range mein koi milk collection entry nahi mili.');
        }

        $updatedCount = 0;
        $skippedSettled = 0;
        $affectedFarmerIds = [];

        DB::transaction(function () use ($collections, $validated, &$updatedCount, &$skippedSettled, &$affectedFarmerIds) {
            foreach ($collections as $col) {
                $colDate = $col->collection_date ? $col->collection_date->format('Y-m-d') : null;
                if ($col->payment_status === 'paid' || ($colDate && FarmerInvoice::getLockingInvoice((int) $col->farmer_id, $colDate))) {
                    $skippedSettled++;
                    continue;
                }

                $baseGross = ((float) $col->applied_rate > 0)
                    ? ((float) $col->quantity_liters * (float) $col->applied_rate)
                    : (float) $col->gross_amount;

                $newGross = $this->applyAmountRounding($baseGross, $validated['rounding_mode']);
                $newNet = max(0, $this->applyAmountRounding($newGross + (float) $col->bonus - (float) $col->deduction, $validated['rounding_mode']));

                $col->update([
                    'gross_amount' => $newGross,
                    'net_amount' => $newNet,
                ]);

                if (Schema::hasTable('farmer_ledgers')) {
                    FarmerLedger::where('reference_type', 'milk_collection')
                        ->where('reference_id', $col->id)
                        ->update(['amount' => $newNet]);
                }

                $affectedFarmerIds[(int) $col->farmer_id] = true;
                $updatedCount++;
            }

            foreach (array_keys($affectedFarmerIds) as $fId) {
                Farmer::find($fId)?->recalculateBalance();
            }
        });

        AuditLog::log('Bulk Round Off Milk Collections', 'MilkCollection', null, [
            'from_date' => $validated['from_date'],
            'to_date' => $validated['to_date'],
            'mode' => $validated['rounding_mode'],
            'updated' => $updatedCount,
            'skipped_settled' => $skippedSettled,
        ]);

        $msg = "{$updatedCount} collection entries ka amount '{$validated['rounding_mode']}' ke hisaab se update ho gaya!";
        if ($skippedSettled > 0) {
            $msg .= " ({$skippedSettled} settled/locked entries ko safe rakha gaya)";
        }

        return back()->with($updatedCount > 0 ? 'success' : 'error', $msg);
    }

    /**
     * Dedicated create page (redirects to modal or standalone)
     */
    public function create()
    {
        $farmers = Farmer::where('status', 'active')->orderBy('farmer_code')->get();
        $centers = CollectionCenter::where('status', 'active')->get();
        if ($centers->isEmpty()) {
            $centers = CollectionCenter::all();
        }
        $rateCharts = RateChart::where('status', 'active')->get();
        $collectionConfig = $this->getCollectionConfig();
        $currentShift = $collectionConfig['default_shift'];
        $today = Carbon::today()->format('Y-m-d');
        $nextReceipt = MilkCollection::generateNextReceiptNumber();

        return view('collections.create', compact('farmers', 'centers', 'rateCharts', 'currentShift', 'today', 'nextReceipt', 'collectionConfig'));
    }

    /**
     * Check if collection entry already exists for a farmer on given date and shift
     */
    public function checkDuplicate(Request $request)
    {
        $farmerId = $request->get('farmer_id');
        $date = $request->get('collection_date', Carbon::today()->format('Y-m-d'));
        $shift = $request->get('shift', 'morning');

        if (!$farmerId) {
            return response()->json([
                'exists' => false,
                'count' => 0,
                'collections' => []
            ]);
        }

        $existing = MilkCollection::where('farmer_id', $farmerId)
            ->whereDate('collection_date', $date)
            ->where('shift', $shift)
            ->latest('id')
            ->get(['id', 'receipt_number', 'farmer_id', 'quantity_liters', 'fat', 'snf', 'clr', 'net_amount', 'created_at', 'milk_type']);

        return response()->json([
            'exists' => $existing->isNotEmpty(),
            'count' => $existing->count(),
            'collections' => $existing
        ]);
    }

    /**
     * Live Rate & Shift Summary Calculation API
     */
    public function calculateRate(Request $request)
    {
        $fat = (float) $request->get('fat', 0);
        $snf = (float) $request->get('snf', 0);
        $clr = (float) $request->get('clr', 0);
        $milkType = $request->get('milk_type', 'cow');
        $shift = $request->get('shift', 'morning');
        $collectionDate = $request->get('collection_date', Carbon::today()->format('Y-m-d'));
        $farmerId = $request->get('farmer_id') ? (int) $request->get('farmer_id') : null;
        $centerId = $request->get('collection_center_id') ? (int) $request->get('collection_center_id') : null;

        $farmer = $farmerId ? Farmer::find($farmerId) : null;

        $resolved = $this->resolveCollectionRate($fat, $snf, $clr, $milkType, $farmer, $centerId, $shift);
        $stats = $this->getShiftAndPreviousStats($collectionDate, $shift, $farmerId);

        $qty = (float) $request->get('quantity_liters', 0);
        $rate = (float) ($resolved['rate'] ?? 0);
        $gross = round($qty * $rate, 2);

        if ($qty <= 0) {
            $bonus = 0.0;
            $deduction = 0.0;
            $net = 0.0;
            $charges = [
                'additions' => [],
                'total_additions' => 0.0,
                'deductions' => [],
                'total_deductions' => 0.0,
                'gross_amount' => 0.0,
                'net_amount' => 0.0,
            ];
        } else {
            $charges = \App\Services\CenterAdditionDeductionService::calculateForCollection($farmer, $qty, $gross);
            $bonus = $charges['total_additions'];
            $deduction = $charges['total_deductions'];
            $net = max(0, $this->applyAmountRounding($gross + $bonus - $deduction));
        }

        return response()->json(array_merge($resolved, $stats, [
            'charges' => $charges,
            'suggested_bonus' => $bonus,
            'suggested_deduction' => $deduction,
            'net_amount' => $net,
        ]));
    }

    /**
     * Store new collection entry
     */
    public function store(Request $request)
    {
        $config = $this->getCollectionConfig();

        $validated = $request->validate([
            'farmer_id' => 'required|exists:farmers,id',
            'collection_center_id' => 'nullable|exists:collection_centers,id',
            'collection_date' => 'required|date',
            'shift' => 'required|in:morning,evening',
            'milk_type' => 'nullable|in:cow,buffalo,mixed',
            'quantity_liters' => 'required|numeric|min:0.1',
            'fat' => $config['show_fat'] ? 'required|numeric|min:0.5|max:20' : 'nullable|numeric|min:0|max:20',
            'clr' => ($config['show_clr'] && !$config['auto_clr']) ? 'required|numeric|min:5|max:50' : 'nullable|numeric|min:0|max:50',
            'snf' => ($config['show_snf'] && !$config['auto_snf']) ? 'required|numeric|min:2|max:20' : 'nullable|numeric|min:0|max:20',
            'bonus' => 'nullable|numeric|min:0',
            'deduction' => 'nullable|numeric|min:0',
            'applied_rate' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:500',
        ]);

        $requestedMilkType = $validated['milk_type'] ?? $config['default_milk_type'] ?? 'cow';

        $farmer = Farmer::findOrFail($validated['farmer_id']);
        $centerId = !empty($validated['collection_center_id']) ? (int) $validated['collection_center_id'] : $farmer->collection_center_id;

        // Block collection entry if a generated/finalized invoice already covers this collection date
        $lockingInvoice = FarmerInvoice::getLockingInvoice($farmer->id, $validated['collection_date']);
        if ($lockingInvoice) {
            $msg = "दिनांक {$validated['collection_date']} का इनवॉइस (#{$lockingInvoice->invoice_number}) पहले ही जनरेट (Finalize) हो चुका है। इस बिलिंग अवधि में नया दूध कलेक्शन नहीं जोड़ा जा सकता। यदि बदलाव करना है तो पहले इनवॉइस को डिलीट (वापस पेंडिंग) करें।";
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->withInput()->with('error', $msg);
        }

        $fat = (float) ($validated['fat'] ?? 0);
        $snf = (float) ($validated['snf'] ?? 0);
        $clr = isset($validated['clr']) && $validated['clr'] !== '' ? (float) $validated['clr'] : 0.0;

        $resolved = $this->resolveCollectionRate($fat, $snf, $clr, $requestedMilkType, $farmer, $centerId, $validated['shift']);
        if (!($resolved['allowed'] ?? true)) {
            $errMsg = $resolved['rate_error'] ?? 'इस डेयरी के लिए Rate Chart उपलब्ध नहीं है या Fat निर्धारित सीमा से बाहर है।';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $errMsg], 422);
            }
            return back()->withInput()->with('error', $errMsg);
        }

        $detectedMilkType = $resolved['milk_type'] ?? $requestedMilkType;
        $calcRate = $resolved['rate'];
        $fat = $resolved['fat'];
        $snf = $resolved['snf'];
        $clr = $resolved['clr'];

        if (!empty($validated['applied_rate']) && (float) $validated['applied_rate'] > 0) {
            $appliedRate = (float) $validated['applied_rate'];
        } else {
            $appliedRate = $calcRate;
        }

        if ($appliedRate <= 0) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Rate could not be resolved or is ₹0.00. Please configure an active rate chart for this dairy.',
                ], 422);
            }
            return back()->withInput()->with('error', 'Rate could not be resolved or is ₹0.00. Please configure an active rate chart for this dairy.');
        }

        $qty = (float) $validated['quantity_liters'];
        $roundingMode = $config['amount_rounding'] ?? 'None';
        $gross = $this->applyAmountRounding($qty * $appliedRate, $roundingMode);

        $charges = \App\Services\CenterAdditionDeductionService::calculateForCollection($farmer, $qty, $gross);

        // Include center additions/deductions (all farmers + farmer wise) if bonus/deduction not manually overridden
        $bonus = isset($validated['bonus']) && $validated['bonus'] !== ''
            ? (float) $validated['bonus']
            : $charges['total_additions'];

        $deduction = isset($validated['deduction']) && $validated['deduction'] !== ''
            ? (float) $validated['deduction']
            : $charges['total_deductions'];

        $net = max(0, $this->applyAmountRounding($gross + $bonus - $deduction, $roundingMode));

        $receiptNumber = MilkCollection::generateNextReceiptNumber();

        $collection = MilkCollection::create([
            'receipt_number' => $receiptNumber,
            'farmer_id' => $farmer->id,
            'collection_center_id' => $centerId,
            'operator_id' => Auth::id(),
            'pricing_type' => $resolved['pricing_type'] ?? 'rate_chart',
            'rate_chart_id' => $resolved['chart_id'] ?? null,
            'collection_date' => $validated['collection_date'],
            'shift' => $validated['shift'],
            'milk_type' => $detectedMilkType,
            'quantity_liters' => $qty,
            'fat' => $fat,
            'snf' => $snf,
            'clr' => $clr > 0 ? $clr : null,
            'calculated_rate' => $calcRate,
            'applied_rate' => $appliedRate,
            'gross_amount' => $gross,
            'bonus' => $bonus,
            'deduction' => $deduction,
            'net_amount' => $net,
            'payment_status' => 'pending',
            'notes' => $validated['notes'] ?? null,
        ]);

        // Update farmer balance and ledger accurately
        FarmerLedger::create([
            'farmer_id' => $farmer->id,
            'transaction_date' => $validated['collection_date'],
            'type' => 'credit',
            'amount' => $net,
            'balance' => (float) $farmer->current_balance + $net,
            'reference_type' => 'milk_collection',
            'reference_id' => $collection->id,
            'description' => "Milk Collection {$validated['shift']} ({$qty} Ltr @ ₹{$appliedRate}/Ltr)",
        ]);
        $newBalance = $farmer->recalculateBalance();

        // Notification
        if ($farmer->user_id) {
            Notification::create([
                'user_id' => $farmer->user_id,
                'title' => "Milk Slip: {$receiptNumber}",
                'message' => "Milk Recorded: {$qty} Ltr ({$validated['milk_type']}), FAT: {$fat}%, SNF: {$snf}%, Rate: ₹{$appliedRate}, Net: ₹{$net} credited to your ledger.",
                'channel' => 'whatsapp',
                'type' => 'success',
                'recipient_phone' => $farmer->phone,
                'status' => 'sent',
            ]);
        }

        AuditLog::log('Recorded Milk Collection', 'MilkCollection', $collection->id, [
            'liters' => $qty,
            'rate' => $appliedRate,
            'net' => $net,
            'collection_type' => $config['collection_type'],
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            $collection->load(['farmer', 'collectionCenter']);
            $stats = $this->getShiftAndPreviousStats($validated['collection_date'], $validated['shift'], null);
            return response()->json(array_merge([
                'success' => true,
                'message' => "Collection {$receiptNumber} saved successfully! Amount: ₹{$net}",
                'collection' => $collection,
                'next_receipt' => MilkCollection::generateNextReceiptNumber(),
                'slip_url' => route('collections.slip', $collection),
            ], $stats));
        }

        if ($request->has('print_slip') && $request->print_slip) {
            return redirect()->route('collections.slip', $collection)->with('success', "Collection {$receiptNumber} saved! Net Amount: ₹{$net}");
        }

        return redirect()->route('collections.index')->with('success', "Collection {$receiptNumber} saved successfully! Amount: ₹{$net}");
    }

    /**
     * Update an existing collection entry
     */
    public function update(Request $request, MilkCollection $collection)
    {
        $config = $this->getCollectionConfig();

        $validated = $request->validate([
            'farmer_id' => 'required|exists:farmers,id',
            'collection_center_id' => 'nullable|exists:collection_centers,id',
            'collection_date' => 'required|date',
            'shift' => 'required|in:morning,evening',
            'milk_type' => 'nullable|in:cow,buffalo,mixed',
            'quantity_liters' => 'required|numeric|min:0.1',
            'fat' => $config['show_fat'] ? 'required|numeric|min:0.5|max:20' : 'nullable|numeric|min:0|max:20',
            'clr' => ($config['show_clr'] && !$config['auto_clr']) ? 'required|numeric|min:5|max:50' : 'nullable|numeric|min:0|max:50',
            'snf' => ($config['show_snf'] && !$config['auto_snf']) ? 'required|numeric|min:2|max:20' : 'nullable|numeric|min:0|max:20',
            'bonus' => 'nullable|numeric|min:0',
            'deduction' => 'nullable|numeric|min:0',
            'applied_rate' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:500',
        ]);

        $requestedMilkType = $validated['milk_type'] ?? $config['default_milk_type'] ?? 'cow';

        $oldFarmer = $collection->farmer;
        $oldNet = (float) $collection->net_amount;

        $newFarmer = Farmer::findOrFail($validated['farmer_id']);
        $centerId = !empty($validated['collection_center_id']) ? (int) $validated['collection_center_id'] : $newFarmer->collection_center_id;

        // Block modifying collection entry if covered by a generated invoice
        $oldDate = $collection->collection_date ? $collection->collection_date->format('Y-m-d') : null;
        $newDate = $validated['collection_date'];
        $locking = ($oldDate ? FarmerInvoice::getLockingInvoice($collection->farmer_id, $oldDate) : null)
            ?: FarmerInvoice::getLockingInvoice($newFarmer->id, $newDate);

        if ($locking) {
            $msg = "यह दूध कलेक्शन जनरेटेड इनवॉइस (#{$locking->invoice_number}) में शामिल है। इस अवधि का कलेक्शन संशोधित नहीं किया जा सकता। बदलाव के लिए पहले इनवॉइस को डिलीट (वापस पेंडिंग) करें।";
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->withInput()->with('error', $msg);
        }

        $fat = (float) ($validated['fat'] ?? 0);
        $snf = (float) ($validated['snf'] ?? 0);
        $clr = isset($validated['clr']) && $validated['clr'] !== '' ? (float) $validated['clr'] : 0.0;

        $resolved = $this->resolveCollectionRate($fat, $snf, $clr, $requestedMilkType, $newFarmer, $centerId, $validated['shift']);
        if (!($resolved['allowed'] ?? true)) {
            $errMsg = $resolved['rate_error'] ?? 'इस डेयरी के लिए Rate Chart उपलब्ध नहीं है या Fat निर्धारित सीमा से बाहर है।';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $errMsg], 422);
            }
            return back()->withInput()->with('error', $errMsg);
        }

        $detectedMilkType = $resolved['milk_type'] ?? $requestedMilkType;
        $calcRate = $resolved['rate'];
        $fat = $resolved['fat'];
        $snf = $resolved['snf'];
        $clr = $resolved['clr'];

        if (!empty($validated['applied_rate']) && (float) $validated['applied_rate'] > 0) {
            $appliedRate = (float) $validated['applied_rate'];
        } else {
            $appliedRate = $calcRate;
        }

        if ($appliedRate <= 0) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Rate could not be resolved or is ₹0.00. Please configure an active rate chart for this dairy.'], 422);
            }
            return back()->withInput()->with('error', 'Rate could not be resolved or is ₹0.00. Please configure an active rate chart for this dairy.');
        }

        $qty = (float) $validated['quantity_liters'];
        $roundingMode = SystemSetting::get('collection_amount_rounding', 'None');
        $gross = $this->applyAmountRounding($qty * $appliedRate, $roundingMode);
        $charges = \App\Services\CenterAdditionDeductionService::calculateForCollection($newFarmer, $qty, $gross);
        $bonus = isset($validated['bonus']) && $validated['bonus'] !== ''
            ? (float) $validated['bonus']
            : $charges['total_additions'];
        $deduction = isset($validated['deduction']) && $validated['deduction'] !== ''
            ? (float) $validated['deduction']
            : $charges['total_deductions'];
        $newNet = max(0, $this->applyAmountRounding($gross + $bonus - $deduction, $roundingMode));

        // Update collection
        $collection->update([
            'farmer_id' => $newFarmer->id,
            'collection_center_id' => $centerId,
            'pricing_type' => $resolved['pricing_type'] ?? 'rate_chart',
            'rate_chart_id' => $resolved['chart_id'] ?? null,
            'collection_date' => $validated['collection_date'],
            'shift' => $validated['shift'],
            'milk_type' => $detectedMilkType,
            'quantity_liters' => $qty,
            'fat' => $fat,
            'snf' => $snf,
            'clr' => $clr > 0 ? $clr : null,
            'calculated_rate' => $calcRate,
            'applied_rate' => $appliedRate,
            'gross_amount' => $gross,
            'bonus' => $bonus,
            'deduction' => $deduction,
            'net_amount' => $newNet,
            'notes' => $validated['notes'] ?? null,
        ]);

        // Update or create ledger record first, then recalculate canonical balances
        $ledger = FarmerLedger::where('reference_type', 'milk_collection')->where('reference_id', $collection->id)->first();
        if ($ledger) {
            $ledger->update([
                'farmer_id' => $newFarmer->id,
                'transaction_date' => $validated['collection_date'],
                'amount' => $newNet,
                'description' => "Milk Collection {$validated['shift']} ({$qty} Ltr @ ₹{$appliedRate}/Ltr) [Updated]",
            ]);
        } else {
            FarmerLedger::create([
                'farmer_id' => $newFarmer->id,
                'transaction_date' => $validated['collection_date'],
                'type' => 'credit',
                'amount' => $newNet,
                'balance' => 0,
                'reference_type' => 'milk_collection',
                'reference_id' => $collection->id,
                'description' => "Milk Collection {$validated['shift']} ({$qty} Ltr @ ₹{$appliedRate}/Ltr) [Updated]",
            ]);
        }

        if ($oldFarmer && $oldFarmer->id !== $newFarmer->id) {
            $oldFarmer->recalculateBalance();
        }
        $newBalance = $newFarmer->recalculateBalance();

        AuditLog::log('Updated Milk Collection', 'MilkCollection', $collection->id);

        if ($request->ajax() || $request->wantsJson()) {
            $collection->load(['farmer', 'collectionCenter']);
            $stats = $this->getShiftAndPreviousStats($validated['collection_date'], $validated['shift'], null);
            return response()->json(array_merge([
                'success' => true,
                'message' => "Collection {$collection->receipt_number} updated successfully! Amount: ₹{$newNet}",
                'collection' => $collection,
                'slip_url' => route('collections.slip', $collection),
            ], $stats));
        }

        if ($request->has('print_slip') && $request->print_slip) {
            return redirect()->route('collections.slip', $collection)->with('success', "Collection {$collection->receipt_number} updated! Amount: ₹{$newNet}");
        }

        return redirect()->route('collections.index')->with('success', "Collection {$collection->receipt_number} updated successfully! Amount: ₹{$newNet}");
    }

    /**
     * Delete a collection entry
     */
    public function destroy(MilkCollection $collection)
    {
        $farmer = $collection->farmer;
        $net = (float) $collection->net_amount;
        $colDate = $collection->collection_date ? $collection->collection_date->format('Y-m-d') : date('Y-m-d');
        $colShift = $collection->shift ?: 'morning';

        // Block deleting collection entry if covered by a generated invoice
        $locking = FarmerInvoice::getLockingInvoice($collection->farmer_id, $colDate);
        if ($locking) {
            $msg = "यह दूध कलेक्शन जनरेटेड इनवॉइस (#{$locking->invoice_number}) का हिस्सा है और सीधे डिलीट नहीं किया जा सकता। बदलाव के लिए पहले इनवॉइस को डिलीट (वापस पेंडिंग) करें।";
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return back()->with('error', $msg);
        }

        FarmerLedger::where('reference_type', 'milk_collection')
            ->where('reference_id', $collection->id)
            ->delete();

        $receipt = $collection->receipt_number;
        $collection->delete();

        if ($farmer) {
            $farmer->recalculateBalance();
        }

        AuditLog::log('Deleted Milk Collection', 'MilkCollection', $collection->id);

        if (request()->ajax() || request()->wantsJson()) {
            $stats = $this->getShiftAndPreviousStats($colDate, $colShift, null);
            return response()->json(array_merge([
                'success' => true,
                'message' => "Milk collection {$receipt} deleted successfully.",
            ], $stats));
        }

        return redirect()->route('collections.index')->with('success', "Milk collection {$receipt} deleted successfully.");
    }

    /**
     * View Printable Slip
     */
    public function slip(MilkCollection $collection)
    {
        $collection->load(['farmer', 'collectionCenter', 'operator']);
        if ($collection->farmer) {
            $collection->farmer->recalculateBalance();
            $collection->farmer->refresh();
        }
        return view('collections.slip', compact('collection'));
    }
}
