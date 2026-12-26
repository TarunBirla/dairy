<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\Farmer;
use App\Models\Customer;
use App\Models\MilkCollection;
use App\Models\RateChart;
use App\Models\RateCorrection;
use App\Models\FarmerSettlement;
use App\Models\FarmerAdvance;
use App\Models\FarmerAdvanceRepayment;
use App\Models\FarmerDeduction;
use App\Models\FarmerInvoice;
use App\Models\FarmerLedger;
use App\Models\CollectionCenter;
use App\Models\DeliveryRoute;
use App\Models\Branch;
use App\Models\SystemSetting;
use App\Models\Notification;
use App\Models\AuditLog;

class ProcurementApiController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | 1. COLLECTION HISTORY & INTAKE (collections)
    |--------------------------------------------------------------------------
    */

    /**
     * Exact parity with MilkCollectionController::getCollectionConfig()
     */
    protected function getCollectionConfigArray(): array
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

        $centerDetails = json_decode(SystemSetting::get('center_details', '{}'), true) ?: [];
        $centerVehicleRoute = (!empty($centerDetails['vehicle_route']) && trim($centerDetails['vehicle_route']) !== '-')
            ? trim($centerDetails['vehicle_route'])
            : null;

        $additionTypes = \App\Services\CenterAdditionDeductionService::getAdditionTypes();
        $deductionTypes = \App\Services\CenterAdditionDeductionService::getDeductionTypes();

        $perLiterAddition = 0.0;
        foreach ($additionTypes as $add) {
            if (!empty($add['is_all_farmers']) && (str_contains(strtolower($add['unit'] ?? ''), 'ltr') || str_contains(strtolower($add['unit'] ?? ''), 'liter'))) {
                $perLiterAddition += (float) ($add['amount'] ?? 0);
            }
        }
        $perLiterDeduction = 0.0;
        foreach ($deductionTypes as $ded) {
            if (!empty($ded['is_all_farmers']) && (str_contains(strtolower($ded['unit'] ?? ''), 'ltr') || str_contains(strtolower($ded['unit'] ?? ''), 'liter'))) {
                $perLiterDeduction += (float) ($ded['amount'] ?? 0);
            }
        }

        $showFat = in_array($collectionType, ['FAT only', 'FAT + SNF', 'FAT + CLR', 'FAT + CLR + Auto SNF', 'FAT + SNF + Auto CLR']);
        $showClr = in_array($collectionType, ['CLR only', 'FAT + CLR', 'FAT + CLR + Auto SNF', 'FAT + SNF + Auto CLR']);
        $showSnf = in_array($collectionType, ['FAT + SNF', 'FAT + CLR + Auto SNF', 'FAT + SNF + Auto CLR']);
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

    /**
     * Exact parity with MilkCollectionController::resolveCollectionRate()
     */
    protected function resolveCollectionRateArray(
        float $fat,
        float $snf,
        float $clr,
        string $milkType,
        ?Farmer $farmer = null,
        ?int $centerId = null,
        string $shift = 'morning'
    ): array {
        $config = $this->getCollectionConfigArray();
        $collectionType = $config['collection_type'];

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
        $effectiveDate = date('d/m/y');
        $rateStructure = $collectionType . ' • Standard Rate';
        $chartDetails = null;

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
            $fixedRate = ($milkType === 'buffalo') ? (float) $farmer->buffalo_milk_rate : (float) $farmer->cow_milk_rate;
            if ($fixedRate <= 0) {
                $fixedRate = (float) ($farmer->cow_milk_rate ?: $farmer->buffalo_milk_rate ?: 0);
            }
            $rate = round($fixedRate, 2);
            $chartName = 'Fixed Rate (' . ucfirst($milkType) . ' Milk)';
            $rateStructure = 'Fixed Rate • ₹' . number_format($rate, 2) . '/Ltr';
            $chartDetails = [
                'id' => null,
                'name' => 'Fixed Rate (' . ucfirst($milkType) . ')',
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
                $chartName = 'Custom Farmer Rate (₹' . number_format($rate, 2) . ')';
            }
            $rateStructure = $collectionType . ' • Custom Farmer Override';
        } elseif ($farmer && $farmer->custom_rate_override > 0 && $config['rate_chart_status'] === 'Off') {
            $rate = round((float) $farmer->custom_rate_override, 2);
            $chartName = 'Custom Farmer Rate (₹' . number_format($rate, 2) . ')';
            $rateStructure = $collectionType . ' • Custom Farmer Override';
        } else {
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

                if (!$collectionChartsQuery()->exists()) {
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
                        $chart = ($milkType === 'buffalo' ? $buffaloChart : $cowChart) ?? $mixedChart;
                        if (!$chart && $collectionType === 'Liter Only') {
                            $allowed = false;
                            $rate = 0.0;
                            $chartName = ucfirst($milkType) . ' Rate Chart Missing';
                            $chartId = null;
                            $effectiveDate = date('d/m/y');
                            $rateStructure = 'Rate Chart Missing';
                            $chartDetails = null;
                            $rateError = ucfirst($milkType) . ' Milk के लिए इस डेयरी में कोई सक्रिय Rate Chart सेव नहीं है।';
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
                    ? 'Liter Only • Fixed ₹' . number_format($rate, 2) . '/Ltr'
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
                if ($collectionType === 'Liter Only') {
                    $rate = ($milkType === 'buffalo') ? 55.00 : 38.00;
                } elseif ($collectionType === 'FAT only') {
                    $rate = round($fat * ($milkType === 'buffalo' ? 10.50 : 9.50), 2);
                } elseif ($collectionType === 'CLR only') {
                    $rate = round($clr * ($milkType === 'buffalo' ? 1.85 : 1.45), 2);
                } else {
                    $effectiveSnf = $snf > 0 ? $snf : (($clr > 0 && $fat > 0) ? (($clr / 4.0) + (0.21 * $fat) + 0.36) : 8.5);
                    $rate = ($milkType === 'buffalo') ? (($fat * 7.2) + ($effectiveSnf * 4.5)) : (($fat * 6.8) + ($effectiveSnf * 4.1));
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
            'chart_id' => $chartId,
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
     * Exact parity with MilkCollectionController::getShiftAndPreviousStats()
     */
    protected function getShiftAndPreviousStatsArray(string $date, string $shift, ?int $farmerId = null): array
    {
        try {
            $targetDate = Carbon::parse($date);
        } catch (\Throwable $e) {
            $targetDate = Carbon::today();
        }
        $dateStr = $targetDate->format('Y-m-d');
        $shift = in_array($shift, ['morning', 'evening']) ? $shift : 'morning';

        $shiftBase = MilkCollection::whereDate('collection_date', $dateStr)->where('shift', $shift);
        $cowQuery = (clone $shiftBase)->where('milk_type', 'cow');
        $bufQuery = (clone $shiftBase)->where('milk_type', 'buffalo');

        $cowMembers = (clone $cowQuery)->distinct('farmer_id')->count('farmer_id');
        $cowMilk = round((float) (clone $cowQuery)->sum('quantity_liters'), 2);
        $cowFat = round((float) ((clone $cowQuery)->avg('fat') ?? 0), 1);
        $cowSnf = round((float) ((clone $cowQuery)->avg('snf') ?? 0), 1);
        $cowAmount = round((float) (clone $cowQuery)->sum('net_amount'), 2);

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

        $showPrevSetting = SystemSetting::get('show_previous_collection', "Yesterday's both shift");
        $yesterday = $targetDate->copy()->subDay();
        $yesterdayStr = $yesterday->format('Y-m-d');
        $fiveDaysStart = $targetDate->copy()->subDays(5)->format('Y-m-d');

        $prevShiftDateObj = ($shift === 'evening') ? $targetDate->copy() : $yesterday->copy();
        $prevShiftDateStr = $prevShiftDateObj->format('Y-m-d');
        $prevShiftType = ($shift === 'evening') ? 'morning' : 'evening';

        if ($farmerId) {
            $mCol = MilkCollection::where('farmer_id', $farmerId)->whereDate('collection_date', $yesterdayStr)->where('shift', 'morning')->latest('id')->first();
            $eCol = MilkCollection::where('farmer_id', $farmerId)->whereDate('collection_date', $yesterdayStr)->where('shift', 'evening')->latest('id')->first();
            $pCol = MilkCollection::where('farmer_id', $farmerId)->whereDate('collection_date', $prevShiftDateStr)->where('shift', $prevShiftType)->latest('id')->first();

            $fmtCol = function ($col) {
                if (!$col) return 'No entry';
                return number_format((float) $col->quantity_liters, 1) . ' L | FAT: ' . number_format((float) ($col->fat ?? 0), 1) . '% | CLR: ' . number_format((float) ($col->clr ?? 0), 1) . ' (₹' . number_format((float) $col->net_amount, 2) . ')';
            };
            $morningText = $fmtCol($mCol);
            $eveningText = $fmtCol($eCol);
            $prevShiftText = $fmtCol($pCol);

            $avgFat5Days = round((float) (MilkCollection::where('farmer_id', $farmerId)->whereBetween('collection_date', [$fiveDaysStart, $dateStr])->where('fat', '>', 0)->avg('fat') ?? 0), 2);
            $avgClr5Days = round((float) (MilkCollection::where('farmer_id', $farmerId)->whereBetween('collection_date', [$fiveDaysStart, $dateStr])->where('clr', '>', 0)->avg('clr') ?? 0), 1);
        } else {
            $fmtAgg = function ($q) {
                $ltr = (float) (clone $q)->sum('quantity_liters');
                if ($ltr <= 0) return 'No entry';
                $fat = (float) ((clone $q)->avg('fat') ?? 0);
                $clr = (float) ((clone $q)->avg('clr') ?? 0);
                $amt = (float) (clone $q)->sum('net_amount');
                return number_format($ltr, 1) . ' L | FAT: ' . number_format($fat, 1) . '% | CLR: ' . number_format($clr, 1) . ' (₹' . number_format($amt, 2) . ')';
            };
            $morningText = $fmtAgg(MilkCollection::whereDate('collection_date', $yesterdayStr)->where('shift', 'morning'));
            $eveningText = $fmtAgg(MilkCollection::whereDate('collection_date', $yesterdayStr)->where('shift', 'evening'));
            $prevShiftText = $fmtAgg(MilkCollection::whereDate('collection_date', $prevShiftDateStr)->where('shift', $prevShiftType));

            $avgFat5Days = round((float) (MilkCollection::whereBetween('collection_date', [$fiveDaysStart, $dateStr])->where('fat', '>', 0)->avg('fat') ?? 0), 2);
            $avgClr5Days = round((float) (MilkCollection::whereBetween('collection_date', [$fiveDaysStart, $dateStr])->where('clr', '>', 0)->avg('clr') ?? 0), 1);
        }

        return [
            'sample_no' => $sampleNo,
            'shift_summary' => [
                'date_label' => Carbon::parse($dateStr)->format('d/m/y') . ' - ' . ucfirst($shift),
                'date' => $dateStr,
                'shift' => $shift,
                'total_entries' => (int) (clone $shiftBase)->count(),
                'total_liters' => $totalMilk,
                'total_amount' => $totalAmount,
                'avg_fat' => $totalFat,
                'avg_snf' => $totalSnf,
                'cow_liters' => $cowMilk,
                'buffalo_liters' => $bufMilk,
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
     * GET /api/v1/procurement/collections
     * List milk collections with filters, KPIs, shift summary, and previous collection info.
     */
    public function collectionsIndex(Request $request)
    {
        $query = MilkCollection::with(['farmer.route', 'collectionCenter', 'operator', 'rateChart']);

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('collection_date', [$request->start_date, $request->end_date]);
        } elseif ($request->filled('from_date') && $request->filled('to_date')) {
            $query->whereBetween('collection_date', [$request->from_date, $request->to_date]);
        } elseif ($request->filled('from_date')) {
            $query->whereDate('collection_date', '>=', $request->from_date);
        } elseif ($request->filled('to_date')) {
            $query->whereDate('collection_date', '<=', $request->to_date);
        } elseif ($request->filled('date')) {
            $query->whereDate('collection_date', $request->date);
        } elseif (!$request->boolean('all_dates')) {
            // Match website MilkCollectionController::index default: show today's collections
            $query->whereDate('collection_date', Carbon::today());
        }
        if ($request->filled('shift') && $request->shift !== 'all') {
            $query->where('shift', $request->shift);
        }
        if ($request->filled('milk_type') && $request->milk_type !== 'all') {
            $query->where('milk_type', $request->milk_type);
        }
        if ($request->filled('farmer_id')) {
            $query->where('farmer_id', $request->farmer_id);
        }
        if ($request->filled('center_id')) {
            $query->where('collection_center_id', $request->center_id);
        }
        if ($request->filled('route_id')) {
            $routeId = (int) $request->route_id;
            $query->whereHas('farmer', function ($fq) use ($routeId) {
                $fq->where('route_id', $routeId);
            });
        }
        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('receipt_number', 'like', "%{$search}%")
                  ->orWhereHas('farmer', function ($fq) use ($search) {
                      $fq->where('name', 'like', "%{$search}%")
                         ->orWhere('farmer_code', 'like', "%{$search}%")
                         ->orWhere('phone', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->get('export') === 'csv') {
            $rows = (clone $query)->latest('collection_date')->latest('id')->get();
            $csvLines = ["Sample/Receipt,Date,Shift,Farmer Code,Farmer Name,Milk Type,Ltr,FAT (%),CLR,SNF (%),Rate (Rs),Amount (Rs)"];
            foreach ($rows as $r) {
                $csvLines[] = implode(',', [
                    '"' . ($r->receipt_number ?? '') . '"',
                    '"' . ($r->collection_date ? $r->collection_date->format('d/m/y') : '') . '"',
                    '"' . ucfirst($r->shift ?? '') . '"',
                    '"' . ($r->farmer->farmer_code ?? '') . '"',
                    '"' . str_replace('"', '""', $r->farmer->name ?? '') . '"',
                    '"' . ucfirst($r->milk_type ?? '') . '"',
                    $r->quantity_liters,
                    $r->fat,
                    $r->clr ?? '',
                    $r->snf,
                    $r->applied_rate,
                    $r->net_amount,
                ]);
            }
            return response()->json([
                'success' => true,
                'filename' => 'milk_collections_' . date('Y_m_d_His') . '.csv',
                'csv' => implode("\n", $csvLines),
            ]);
        }

        $perPage = min(max((int) $request->get('per_page', 50), 1), 200);
        $collections = $query->latest('collection_date')->latest('id')->paginate($perPage);

        $totalRows = $collections->total();
        $currentPage = $collections->currentPage();
        $items = collect($collections->items())->values()->map(function ($col, $idx) use ($totalRows, $currentPage, $perPage) {
            $arr = $col->toArray();
            $arr['sample_no'] = max(1, $totalRows - (($currentPage - 1) * $perPage) - $idx);
            $arr['rate'] = (float) ($col->applied_rate ?? $col->calculated_rate ?? 0);
            return $arr;
        })->all();

        $config = $this->getCollectionConfigArray();
        $today = $request->get('date', Carbon::today()->format('Y-m-d'));
        $todayShift = ($request->filled('shift') && $request->shift !== 'all') ? $request->shift : $config['default_shift'];
        $stats = $this->getShiftAndPreviousStatsArray($today, $todayShift, null);

        return response()->json([
            'success' => true,
            'message' => 'Milk collections fetched successfully.',
            'sample_no' => $stats['sample_no'],
            'next_receipt' => MilkCollection::generateNextReceiptNumber(),
            'shift_summary' => $stats['shift_summary'],
            'previous_collection' => $stats['previous_collection'],
            'data' => $items,
            'pagination' => [
                'current_page' => $collections->currentPage(),
                'per_page' => $collections->perPage(),
                'total' => $collections->total(),
                'last_page' => $collections->lastPage(),
            ],
        ]);
    }

    /**
     * GET /api/v1/procurement/collections/meta
     * Return full dropdown metadata, Center configuration, live stats & initial rate chart for collection screen.
     */
    public function collectionsMeta(Request $request)
    {
        $farmers = Farmer::with('route')->where('status', 'active')->orderBy('farmer_code')->get();
        $routes = DeliveryRoute::orderBy('name')->get();
        $centers = CollectionCenter::where('status', 'active')->orderBy('name')->get();
        if ($centers->isEmpty()) {
            $centers = CollectionCenter::all();
        }
        $rateCharts = RateChart::where('status', 'active')->orderBy('name')->get();
        $config = $this->getCollectionConfigArray();
        $today = $request->get('date', Carbon::today()->format('Y-m-d'));
        $shift = $request->get('shift', $config['default_shift']);

        $liveStats = $this->getShiftAndPreviousStatsArray($today, $shift, null);
        $initialRateInfo = $this->resolveCollectionRateArray(
            4.0,
            8.5,
            28.0,
            $config['default_milk_type'],
            null,
            $centers->first()->id ?? null,
            $shift
        );

        $buyers = [];
        try {
            if (Schema::hasTable('buyers')) {
                $buyers = \App\Models\Buyer::whereRaw("LOWER(COALESCE(status, 'active')) = 'active'")
                    ->orderBy('name')
                    ->get();
            }
        } catch (\Throwable $e) {}

        $vehicles = [];
        try {
            if (Schema::hasTable('vehicles')) {
                $vehicles = \App\Models\Vehicle::whereIn('status', ['active', 'available', 'on_duty'])
                    ->orderBy('vehicle_number')
                    ->get();
            }
        } catch (\Throwable $e) {}

        $recentMilkSales = [];
        try {
            if (Schema::hasTable('milk_sales')) {
                $recentMilkSales = \App\Models\MilkSale::with(['buyer', 'vehicle'])
                    ->latest('sale_date')
                    ->latest('id')
                    ->take(30)
                    ->get();
            }
        } catch (\Throwable $e) {}

        $products = [];
        try {
            if (Schema::hasTable('products')) {
                $products = \App\Models\Product::orderBy('name')->get();
            }
        } catch (\Throwable $e) {}

        $recentProductSales = [];
        try {
            if (Schema::hasTable('product_sales')) {
                $recentProductSales = \App\Models\ProductSale::with(['product', 'farmer'])
                    ->latest('id')
                    ->take(30)
                    ->get();
            }
        } catch (\Throwable $e) {}

        return response()->json([
            'success' => true,
            'data' => [
                'farmers' => $farmers,
                'routes' => $routes,
                'collection_centers' => $centers,
                'rate_charts' => $rateCharts,
                'buyers' => $buyers,
                'vehicles' => $vehicles,
                'recent_milk_sales' => $recentMilkSales,
                'products' => $products,
                'recent_product_sales' => $recentProductSales,
                'next_receipt' => MilkCollection::generateNextReceiptNumber(),
                'collection_config' => $config,
                'live_stats' => $liveStats,
                'initial_rate_info' => $initialRateInfo,
                'dairy' => [
                    'dairy_name' => SystemSetting::get('dairy_name', 'SMARTDAIRYWALA'),
                    'address' => SystemSetting::get('address', 'Dairy Processing Zone, Indore'),
                    'phone' => SystemSetting::get('phone', '+91 98765 43210'),
                ],
            ],
        ]);
    }

    /**
     * Helper to resolve MilkCollection by ID or Receipt Number
     */
    protected function resolveCollection($id): ?MilkCollection
    {
        if ($id instanceof MilkCollection) {
            return $id;
        }

        if (is_numeric($id)) {
            $found = MilkCollection::find((int) $id);
            if ($found) return $found;
        }

        if (Schema::hasColumn('milk_collections', 'receipt_number')) {
            return MilkCollection::where('receipt_number', $id)->first();
        }

        return null;
    }

    /**
     * GET /api/v1/procurement/collections/{collection}
     * View single milk collection slip details.
     */
    public function collectionsShow($collection)
    {
        $item = $this->resolveCollection($collection);
        if (!$item) {
            return response()->json([
                'success' => false,
                'message' => "Milk collection record not found for ID/Receipt: '{$collection}'. Please run 'Create Milk Collection Entry' first or specify an existing ID.",
            ], 404);
        }

        $item->load(['farmer.route', 'collectionCenter', 'operator', 'rateChart']);
        if ($item->farmer) {
            $item->farmer->recalculateBalance();
            $item->farmer->refresh();
        }
        return response()->json([
            'success' => true,
            'data' => $item,
            'dairy' => [
                'dairy_name' => SystemSetting::get('dairy_name', 'SMARTDAIRYWALA'),
                'address' => SystemSetting::get('address', 'Dairy Processing Zone, Indore'),
                'phone' => SystemSetting::get('phone', '+91 98765 43210'),
            ],
            'slip_url' => url("/collections/slip/{$item->id}"),
        ]);
    }

    /**
     * PUT /api/v1/procurement/collections/{collection}
     * Update an existing milk collection entry and sync farmer ledger balance (exact parity with MilkCollectionController).
     */
    public function collectionsUpdate(Request $request, $collection)
    {
        $item = $this->resolveCollection($collection);
        if (!$item) {
            return response()->json([
                'success' => false,
                'message' => "Milk collection record not found for ID/Receipt: '{$collection}'.",
            ], 404);
        }

        $config = $this->getCollectionConfigArray();
        $validated = $request->validate([
            'farmer_id' => 'nullable|exists:farmers,id',
            'collection_center_id' => 'nullable|exists:collection_centers,id',
            'collection_date' => 'nullable|date',
            'shift' => 'nullable|in:morning,evening',
            'milk_type' => 'required|in:cow,buffalo,mixed',
            'quantity_liters' => 'required|numeric|min:0.1',
            'fat' => $config['show_fat'] ? 'nullable|numeric|min:0.5|max:20' : 'nullable|numeric|min:0|max:20',
            'fat_percentage' => 'nullable|numeric|min:0|max:20',
            'clr' => ($config['show_clr'] && !$config['auto_clr']) ? 'nullable|numeric|min:5|max:50' : 'nullable|numeric|min:0|max:50',
            'snf' => ($config['show_snf'] && !$config['auto_snf']) ? 'nullable|numeric|min:2|max:20' : 'nullable|numeric|min:0|max:20',
            'snf_percentage' => 'nullable|numeric|min:0|max:20',
            'applied_rate' => 'nullable|numeric|min:0',
            'bonus' => 'nullable|numeric|min:0',
            'bonus_amount' => 'nullable|numeric|min:0',
            'deduction' => 'nullable|numeric|min:0',
            'deduction_amount' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:500',
            'deduction_reason' => 'nullable|string|max:500',
            'can_details' => 'nullable|string',
        ]);

        $oldFarmer = $item->farmer;
        $oldNetAmount = (float) $item->net_amount;
        $newFarmer = !empty($validated['farmer_id']) ? Farmer::findOrFail($validated['farmer_id']) : ($oldFarmer ?: Farmer::findOrFail($item->farmer_id));
        $centerId = !empty($validated['collection_center_id']) ? (int) $validated['collection_center_id'] : $newFarmer->collection_center_id;

        $oldDate = $item->collection_date ? $item->collection_date->format('Y-m-d') : null;
        $newDate = $validated['collection_date'] ?? ($oldDate ?: Carbon::today()->format('Y-m-d'));
        $newShift = $validated['shift'] ?? $item->shift;

        $locking = ($oldDate ? FarmerInvoice::getLockingInvoice($item->farmer_id, $oldDate) : null)
            ?: FarmerInvoice::getLockingInvoice($newFarmer->id, $newDate);
        if ($locking) {
            return response()->json([
                'success' => false,
                'message' => "यह दूध कलेक्शन जनरेटेड इनवॉइस (#{$locking->invoice_number}) में शामिल है। इस अवधि का कलेक्शन संशोधित नहीं किया जा सकता। बदलाव के लिए पहले इनवॉइस को डिलीट (वापस पेंडिंग) करें।",
            ], 422);
        }

        $fat = (float) ($request->input('fat') ?? $request->input('fat_percentage') ?? $item->fat ?? 0);
        $clr = (float) ($validated['clr'] ?? $item->clr ?? 0);
        $snf = (float) ($request->input('snf') ?? $request->input('snf_percentage') ?? $item->snf ?? 0);

        $resolved = $this->resolveCollectionRateArray($fat, $snf, $clr, $validated['milk_type'], $newFarmer, $centerId, $newShift);
        if (!($resolved['allowed'] ?? true)) {
            return response()->json([
                'success' => false,
                'message' => $resolved['rate_error'] ?? 'इस डेयरी के लिए Rate Chart उपलब्ध नहीं है या Fat निर्धारित सीमा से बाहर है।',
            ], 422);
        }
        $calcRate = $resolved['rate'];
        $fat = $resolved['fat'];
        $snf = $resolved['snf'];
        $clr = $resolved['clr'];

        $reqRate = (float) ($request->input('applied_rate') ?? $request->input('rate') ?? 0);
        $appliedRate = $reqRate > 0 ? $reqRate : $calcRate;

        if ($appliedRate <= 0) {
            return response()->json([
                'success' => false,
                'message' => 'Rate could not be resolved or is ₹0.00. Please assign an active rate chart or fixed rate to this farmer.',
            ], 422);
        }

        $liters = (float) $validated['quantity_liters'];
        $grossAmount = round($liters * $appliedRate, 2);
        $charges = \App\Services\CenterAdditionDeductionService::calculateForCollection($newFarmer, $liters, $grossAmount);

        $bonusInput = $request->input('bonus') ?? $request->input('bonus_amount');
        $dedInput = $request->input('deduction') ?? $request->input('deduction_amount');
        $bonus = ($bonusInput !== null && $bonusInput !== '') ? (float) $bonusInput : $charges['total_additions'];
        $deduction = ($dedInput !== null && $dedInput !== '') ? (float) $dedInput : $charges['total_deductions'];
        $notes = $request->input('notes') ?? $request->input('deduction_reason') ?? $item->notes;
        $newNetAmount = max(0, round($grossAmount + $bonus - $deduction, 2));

        $updateData = [
            'farmer_id' => $newFarmer->id,
            'collection_center_id' => $centerId,
            'pricing_type' => $resolved['pricing_type'] ?? 'rate_chart',
            'rate_chart_id' => $resolved['chart_id'] ?? null,
            'collection_date' => $newDate,
            'shift' => $newShift,
            'milk_type' => $resolved['milk_type'] ?? $validated['milk_type'],
            'quantity_liters' => $liters,
            'fat' => $fat,
            'clr' => $clr > 0 ? $clr : null,
            'snf' => $snf,
            'calculated_rate' => $calcRate,
            'applied_rate' => $appliedRate,
            'gross_amount' => $grossAmount,
            'bonus' => $bonus,
            'deduction' => $deduction,
            'net_amount' => $newNetAmount,
            'notes' => $notes,
        ];

        try {
            $tableCols = Schema::getColumnListing('milk_collections');
            if (in_array('fat_percentage', $tableCols)) $updateData['fat_percentage'] = $fat;
            if (in_array('snf_percentage', $tableCols)) $updateData['snf_percentage'] = $snf;
            if (in_array('bonus_amount', $tableCols)) $updateData['bonus_amount'] = $bonus;
            if (in_array('deduction_amount', $tableCols)) $updateData['deduction_amount'] = $deduction;
            if (in_array('deduction_reason', $tableCols)) $updateData['deduction_reason'] = $notes;
            if (in_array('quantity_kg', $tableCols)) $updateData['quantity_kg'] = round($liters * 1.03, 2);
            if (in_array('can_details', $tableCols) && $request->has('can_details')) $updateData['can_details'] = $validated['can_details'];
        } catch (\Throwable $e) {}

        $item->update($updateData);

        $receiptNum = $item->receipt_number ?? $item->slip_number ?? $item->id;
        $ledger = FarmerLedger::where('reference_type', 'milk_collection')->where('reference_id', $item->id)->first();
        if ($ledger) {
            $ledger->update([
                'farmer_id' => $newFarmer->id,
                'transaction_date' => $newDate,
                'amount' => $newNetAmount,
                'description' => "Milk Collection {$newShift} ({$liters} Ltr @ ₹{$appliedRate}/Ltr) [Updated]",
            ]);
        } else {
            FarmerLedger::create([
                'farmer_id' => $newFarmer->id,
                'transaction_date' => $newDate,
                'type' => 'credit',
                'amount' => $newNetAmount,
                'balance' => 0,
                'reference_type' => 'milk_collection',
                'reference_id' => $item->id,
                'description' => "Milk Collection {$newShift} ({$liters} Ltr @ ₹{$appliedRate}/Ltr) [Updated]",
            ]);
        }

        if ($oldFarmer && $oldFarmer->id !== $newFarmer->id) {
            $oldFarmer->recalculateBalance();
        }
        $newBalance = $newFarmer->recalculateBalance();

        AuditLog::log('Updated Milk Collection (API)', 'MilkCollection', $item->id, [
            'receipt' => $receiptNum,
            'old_net' => $oldNetAmount,
            'new_net' => $newNetAmount,
        ]);

        $stats = $this->getShiftAndPreviousStatsArray($newDate, $newShift, null);

        return response()->json(array_merge([
            'success' => true,
            'message' => "Collection {$receiptNum} updated successfully! Amount: ₹{$newNetAmount}",
            'data' => $item->fresh(['farmer.route', 'collectionCenter', 'operator', 'rateChart']),
            'dairy' => [
                'dairy_name' => SystemSetting::get('dairy_name', 'SMARTDAIRYWALA'),
                'address' => SystemSetting::get('address', 'Dairy Processing Zone, Indore'),
                'phone' => SystemSetting::get('phone', '+91 98765 43210'),
            ],
            'slip_url' => url("/collections/slip/{$item->id}"),
        ], $stats));
    }

    /**
     * DELETE /api/v1/procurement/collections/{collection}
     * Delete a milk collection entry and revert farmer balance.
     */
    public function collectionsDestroy($collection)
    {
        $item = $this->resolveCollection($collection);
        if (!$item) {
            return response()->json([
                'success' => false,
                'message' => "Milk collection record not found for ID/Receipt: '{$collection}'.",
            ], 404);
        }

        $colDate = $item->collection_date ? $item->collection_date->format('Y-m-d') : date('Y-m-d');
        $colShift = $item->shift ?: 'morning';
        $locking = FarmerInvoice::getLockingInvoice($item->farmer_id, $colDate);
        if ($locking) {
            return response()->json([
                'success' => false,
                'message' => "यह दूध कलेक्शन जनरेटेड इनवॉइस (#{$locking->invoice_number}) का हिस्सा है और सीधे डिलीट नहीं किया जा सकता। बदलाव के लिए पहले इनवॉइस को डिलीट (वापस पेंडिंग) करें।",
            ], 422);
        }

        $slip = $item->receipt_number ?? $item->slip_number ?? ('ID-' . $item->id);
        $farmer = $item->farmer;
        $netAmount = (float) $item->net_amount;

        if ($farmer) {
            $newBalance = round((float) $farmer->current_balance - $netAmount, 2);
            $farmer->update(['current_balance' => $newBalance]);
        }

        FarmerLedger::where('reference_type', 'milk_collection')
            ->where('reference_id', $item->id)
            ->delete();

        $item->delete();

        AuditLog::log('Deleted Milk Collection (API)', 'MilkCollection', $item->id, ['receipt' => $slip]);

        $stats = $this->getShiftAndPreviousStatsArray($colDate, $colShift, null);

        return response()->json(array_merge([
            'success' => true,
            'message' => "Milk collection {$slip} deleted successfully.",
        ], $stats));
    }

    /**
     * POST /api/v1/procurement/collections/calculate-rate
     * Live Rate, Active Chart Details, Shift Summary & Previous Collection stats matching web controller.
     */
    public function collectionsCalculateRate(Request $request)
    {
        $milkType = $request->get('milk_type', 'cow');
        $fat = (float) ($request->get('fat') ?? $request->get('fat_percentage') ?? 0);
        $clr = (float) $request->get('clr', 0);
        $snf = (float) ($request->get('snf') ?? $request->get('snf_percentage') ?? 0);
        $liters = (float) $request->get('quantity_liters', $request->get('liters', 0));
        $farmerId = $request->get('farmer_id') ? (int) $request->get('farmer_id') : null;
        $centerId = $request->get('collection_center_id') ? (int) $request->get('collection_center_id') : null;
        $shift = $request->get('shift', 'morning');
        $collectionDate = $request->get('collection_date', Carbon::today()->format('Y-m-d'));

        $farmer = $farmerId ? Farmer::find($farmerId) : null;
        $resolved = $this->resolveCollectionRateArray($fat, $snf, $clr, $milkType, $farmer, $centerId, $shift);
        $stats = $this->getShiftAndPreviousStatsArray($collectionDate, $shift, $farmerId);

        $rate = (float) ($resolved['rate'] ?? 0);
        $gross = round($liters * $rate, 2);

        if ($liters <= 0) {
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
            $charges = \App\Services\CenterAdditionDeductionService::calculateForCollection($farmer, $liters, $gross);
            $bonus = (float) ($charges['total_additions'] ?? 0);
            $deduction = (float) ($charges['total_deductions'] ?? 0);
            $net = max(0, round($gross + $bonus - $deduction, 2));
        }

        return response()->json([
            'success' => true,
            'data' => array_merge($resolved, $stats, [
                'gross_amount' => $gross,
                'charges' => $charges,
                'suggested_bonus' => $bonus,
                'suggested_deduction' => $deduction,
                'net_amount' => $net,
            ]),
        ]);
    }

    /**
     * POST /api/v1/procurement/collections
     * Create a new milk collection entry (exact parity with MilkCollectionController::store).
     */
    public function collectionsStore(Request $request)
    {
        $config = $this->getCollectionConfigArray();

        $validated = $request->validate([
            'collection_date' => 'required|date',
            'shift' => 'required|in:morning,evening',
            'farmer_id' => 'required|exists:farmers,id',
            'collection_center_id' => 'nullable|exists:collection_centers,id',
            'milk_type' => 'required|in:cow,buffalo,mixed',
            'quantity_liters' => 'required|numeric|min:0.1',
            'fat' => $config['show_fat'] ? 'required|numeric|min:0.5|max:20' : 'nullable|numeric|min:0|max:20',
            'fat_percentage' => 'nullable|numeric|min:0|max:20',
            'clr' => ($config['show_clr'] && !$config['auto_clr']) ? 'required|numeric|min:5|max:50' : 'nullable|numeric|min:0|max:50',
            'snf' => ($config['show_snf'] && !$config['auto_snf']) ? 'required|numeric|min:2|max:20' : 'nullable|numeric|min:0|max:20',
            'snf_percentage' => 'nullable|numeric|min:0|max:20',
            'applied_rate' => 'nullable|numeric|min:0',
            'bonus' => 'nullable|numeric|min:0',
            'bonus_amount' => 'nullable|numeric|min:0',
            'deduction' => 'nullable|numeric|min:0',
            'deduction_amount' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:500',
            'deduction_reason' => 'nullable|string|max:500',
            'receipt_number' => 'nullable|string|max:50',
            'slip_number' => 'nullable|string|max:50',
            'sample_no' => 'nullable|string|max:50',
            'can_details' => 'nullable|string',
        ]);

        $farmer = Farmer::findOrFail($validated['farmer_id']);
        $centerId = !empty($validated['collection_center_id']) ? (int) $validated['collection_center_id'] : $farmer->collection_center_id;

        $lockingInvoice = FarmerInvoice::getLockingInvoice($farmer->id, $validated['collection_date']);
        if ($lockingInvoice) {
            return response()->json([
                'success' => false,
                'message' => "दिनांक {$validated['collection_date']} का इनवॉइस (#{$lockingInvoice->invoice_number}) पहले ही जनरेट (Finalize) हो चुका है। इस बिलिंग अवधि में नया दूध कलेक्शन नहीं जोड़ा जा सकता। यदि बदलाव करना है तो पहले इनवॉइस को डिलीट (वापस पेंडिंग) करें।",
            ], 422);
        }

        $fat = (float) ($request->input('fat') ?? $request->input('fat_percentage') ?? 0);
        $clr = (float) ($validated['clr'] ?? 0);
        $snf = (float) ($request->input('snf') ?? $request->input('snf_percentage') ?? 0);

        $resolved = $this->resolveCollectionRateArray($fat, $snf, $clr, $validated['milk_type'], $farmer, $centerId, $validated['shift']);
        if (!($resolved['allowed'] ?? true)) {
            return response()->json([
                'success' => false,
                'message' => $resolved['rate_error'] ?? 'इस डेयरी के लिए Rate Chart उपलब्ध नहीं है या Fat निर्धारित सीमा से बाहर है।',
            ], 422);
        }
        $calcRate = $resolved['rate'];
        $fat = $resolved['fat'];
        $snf = $resolved['snf'];
        $clr = $resolved['clr'];

        $reqRate = (float) ($request->input('applied_rate') ?? $request->input('rate') ?? 0);
        $appliedRate = $reqRate > 0 ? $reqRate : $calcRate;

        if ($appliedRate <= 0) {
            return response()->json([
                'success' => false,
                'message' => 'Rate could not be resolved or is ₹0.00. Please assign an active rate chart or fixed rate to this farmer.',
            ], 422);
        }

        $liters = (float) $validated['quantity_liters'];
        $grossAmount = round($liters * $appliedRate, 2);
        $charges = \App\Services\CenterAdditionDeductionService::calculateForCollection($farmer, $liters, $grossAmount);

        $bonusInput = $request->input('bonus') ?? $request->input('bonus_amount');
        $dedInput = $request->input('deduction') ?? $request->input('deduction_amount');
        $bonus = ($bonusInput !== null && $bonusInput !== '') ? (float) $bonusInput : $charges['total_additions'];
        $deduction = ($dedInput !== null && $dedInput !== '') ? (float) $dedInput : $charges['total_deductions'];
        $notes = $request->input('notes') ?? $request->input('deduction_reason') ?? null;
        $netAmount = max(0, round($grossAmount + $bonus - $deduction, 2));

        $receiptNumber = $request->input('receipt_number') ?: $request->input('slip_number');
        if (empty($receiptNumber)) {
            $receiptNumber = MilkCollection::generateNextReceiptNumber();
        }

        $collection = new MilkCollection();
        $collection->receipt_number = $receiptNumber;
        $collection->farmer_id = $farmer->id;
        $collection->collection_center_id = $centerId;
        $collection->operator_id = Auth::id();
        $collection->pricing_type = $resolved['pricing_type'] ?? 'rate_chart';
        $collection->rate_chart_id = $resolved['chart_id'] ?? null;
        $collection->collection_date = $validated['collection_date'];
        $collection->shift = $validated['shift'];
        $collection->milk_type = $resolved['milk_type'] ?? $validated['milk_type'];
        $collection->quantity_liters = $liters;
        $collection->fat = $fat;
        $collection->clr = $clr > 0 ? $clr : null;
        $collection->snf = $snf;
        $collection->calculated_rate = $calcRate;
        $collection->applied_rate = $appliedRate;
        $collection->gross_amount = $grossAmount;
        $collection->bonus = $bonus;
        $collection->deduction = $deduction;
        $collection->net_amount = $netAmount;
        $collection->payment_status = 'pending';
        $collection->notes = $notes;

        try {
            $tableCols = Schema::getColumnListing('milk_collections');
            if (in_array('slip_number', $tableCols)) $collection->slip_number = $receiptNumber;
            if (in_array('collected_by', $tableCols)) $collection->collected_by = Auth::id();
            if (in_array('fat_percentage', $tableCols)) $collection->fat_percentage = $fat;
            if (in_array('snf_percentage', $tableCols)) $collection->snf_percentage = $snf;
            if (in_array('bonus_amount', $tableCols)) $collection->bonus_amount = $bonus;
            if (in_array('deduction_amount', $tableCols)) $collection->deduction_amount = $deduction;
            if (in_array('deduction_reason', $tableCols)) $collection->deduction_reason = $notes;
            if (in_array('quantity_kg', $tableCols)) $collection->quantity_kg = round($liters * 1.03, 2);
            if (in_array('sample_no', $tableCols) && !empty($validated['sample_no'])) $collection->sample_no = $validated['sample_no'];
            if (in_array('can_details', $tableCols) && !empty($validated['can_details'])) $collection->can_details = $validated['can_details'];
        } catch (\Throwable $e) {}

        $collection->save();

        $newBalance = $farmer->recalculateBalance();
        $farmer->refresh();

        FarmerLedger::create([
            'farmer_id' => $farmer->id,
            'transaction_date' => $validated['collection_date'],
            'type' => 'credit',
            'amount' => $netAmount,
            'balance' => $newBalance,
            'reference_type' => 'milk_collection',
            'reference_id' => $collection->id,
            'description' => "Milk Collection {$validated['shift']} ({$liters} Ltr @ ₹{$appliedRate}/Ltr)",
        ]);

        if ($farmer->user_id) {
            Notification::create([
                'user_id' => $farmer->user_id,
                'title' => "Milk Slip: {$receiptNumber}",
                'message' => "Milk Recorded: {$liters} Ltr ({$validated['milk_type']}), FAT: {$fat}%, SNF: {$snf}%, Rate: ₹{$appliedRate}, Net: ₹{$netAmount} credited to your ledger.",
                'channel' => 'whatsapp',
                'type' => 'success',
                'recipient_phone' => $farmer->phone,
                'status' => 'sent',
            ]);
        }

        AuditLog::log('Created Milk Collection (API)', 'MilkCollection', $collection->id, [
            'receipt' => $receiptNumber,
            'farmer' => $farmer->name,
            'liters' => $liters,
            'rate' => $appliedRate,
            'net' => $netAmount,
            'collection_type' => $config['collection_type'],
        ]);

        $collection->load(['farmer.route', 'collectionCenter', 'operator', 'rateChart']);
        $stats = $this->getShiftAndPreviousStatsArray($validated['collection_date'], $validated['shift'], null);

        return response()->json(array_merge([
            'success' => true,
            'message' => "Collection {$receiptNumber} saved successfully! Amount: ₹{$netAmount}",
            'next_receipt' => MilkCollection::generateNextReceiptNumber(),
            'data' => $collection,
            'dairy' => [
                'dairy_name' => SystemSetting::get('dairy_name', 'SMARTDAIRYWALA'),
                'address' => SystemSetting::get('address', 'Dairy Processing Zone, Indore'),
                'phone' => SystemSetting::get('phone', '+91 98765 43210'),
            ],
            'slip_url' => url("/collections/slip/{$collection->id}"),
        ], $stats), 201);
    }



    /*
    |--------------------------------------------------------------------------
    | 2. FARMERS MASTER (farmers)
    |--------------------------------------------------------------------------
    */

    /**
     * GET /api/v1/procurement/farmers
     * List farmers with filters, sorting, and KPIs.
     */
    public function farmersIndex(Request $request)
    {
        $query = Farmer::with(['collectionCenter', 'rateChart', 'route']);

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('name_hi', 'like', "%{$search}%")
                  ->orWhere('farmer_code', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('village', 'like', "%{$search}%")
                  ->orWhere('vehicle', 'like', "%{$search}%");
            });
        }

        if ($request->filled('animal_type')) {
            $query->where('animal_type', $request->animal_type);
        }
        if ($request->filled('route_id')) {
            $query->where('route_id', $request->route_id);
        }
        if ($request->filled('center_id')) {
            $query->where('collection_center_id', $request->center_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('balance_status')) {
            if ($request->balance_status === 'due') {
                $query->where('current_balance', '>', 0);
            } elseif ($request->balance_status === 'advance') {
                $query->where('current_balance', '<', 0);
            } elseif ($request->balance_status === 'zero') {
                $query->where('current_balance', '=', 0);
            }
        }

        $sort = $request->get('sort', 'latest');
        switch ($sort) {
            case 'code_asc':
                $query->orderBy('farmer_code', 'asc');
                break;
            case 'code_desc':
                $query->orderBy('farmer_code', 'desc');
                break;
            case 'name_asc':
                $query->orderBy('name', 'asc');
                break;
            case 'name_desc':
                $query->orderBy('name', 'desc');
                break;
            case 'balance_desc':
                $query->orderBy('current_balance', 'desc');
                break;
            case 'balance_asc':
                $query->orderBy('current_balance', 'asc');
                break;
            default:
                $query->latest('id');
                break;
        }

        $perPage = min(max((int) $request->get('per_page', 25), 1), 200);
        $farmers = $query->paginate($perPage);

        $dairyId = \App\Traits\BelongsToDairy::resolveCurrentDairyId() ?: 1;
        $nextCode = Farmer::generateUniqueCode($dairyId);

        $metaRoutes = [];
        $metaVehicles = [];
        $metaCenters = [];
        $metaRateCharts = [];
        $farmerWiseAdditions = [];
        $farmerWiseDeductions = [];
        $allFarmersAdditions = [];
        $allFarmersDeductions = [];

        try {
            $metaRoutes = \App\Models\DeliveryRoute::orderBy('name')
                ->get(['id', 'name', 'code']);
        } catch (\Throwable $e) {
        }
        try {
            $metaVehicles = \App\Models\Vehicle::with('route')
                ->orderBy('vehicle_number')
                ->get()
                ->map(function ($v) {
                    return [
                        'id' => $v->id,
                        'vehicle_number' => $v->vehicle_number,
                        'vehicle_type' => $v->vehicle_type ?? '',
                        'driver_name' => $v->driver_name ?? '',
                        'route_id' => $v->route_id,
                        'assigned_route' => $v->route ? $v->route->name : '',
                    ];
                });
        } catch (\Throwable $e) {
        }
        try {
            $metaCenters = CollectionCenter::all(['id', 'name', 'code']);
        } catch (\Throwable $e) {
        }
        try {
            $metaRateCharts = RateChart::where('status', 'active')
                ->get(['id', 'name', 'milk_type', 'fixed_rate']);
        } catch (\Throwable $e) {
        }
        try {
            $farmerWiseAdditions = \App\Services\CenterAdditionDeductionService::getFarmerWiseAdditions();
            $farmerWiseDeductions = \App\Services\CenterAdditionDeductionService::getFarmerWiseDeductions();
            $allFarmersAdditions = \App\Services\CenterAdditionDeductionService::getAllFarmersAdditions();
            $allFarmersDeductions = \App\Services\CenterAdditionDeductionService::getAllFarmersDeductions();
        } catch (\Throwable $e) {
        }

        return response()->json([
            'success' => true,
            'message' => 'Farmers fetched successfully.',
            'summary' => [
                'total_farmers' => Farmer::count(),
                'active_farmers' => Farmer::where('status', 'active')->count(),
                'inactive_farmers' => Farmer::where('status', '!=', 'active')->count(),
                'total_payable_balance' => round((float) Farmer::where('current_balance', '>', 0)->sum('current_balance'), 2),
                'next_farmer_code' => $nextCode,
            ],
            'data' => $farmers->items(),
            'meta' => [
                'routes' => $metaRoutes,
                'vehicles' => $metaVehicles,
                'collection_centers' => $metaCenters,
                'rate_charts' => $metaRateCharts,
                'farmer_wise_additions' => $farmerWiseAdditions,
                'farmer_wise_deductions' => $farmerWiseDeductions,
                'all_farmers_additions' => $allFarmersAdditions,
                'all_farmers_deductions' => $allFarmersDeductions,
            ],
            'pagination' => [
                'current_page' => $farmers->currentPage(),
                'per_page' => $farmers->perPage(),
                'total' => $farmers->total(),
                'last_page' => $farmers->lastPage(),
            ],
        ]);
    }

    /**
     * POST /api/v1/procurement/farmers
     * Register a new farmer.
     */
    public function farmersStore(Request $request)
    {
        if (!Farmer::hasScopedCodeIndex()) {
            Farmer::ensureScopedCodeSchema();
        }

        $dairyId = \App\Traits\BelongsToDairy::resolveCurrentDairyId() ?: 1;
        $rawCode = strtoupper(trim((string) $request->input('farmer_code', '')));
        if ($rawCode === '') {
            $rawCode = Farmer::generateUniqueCode($dairyId, $request->input('name'));
        }
        $request->merge(['farmer_code' => $rawCode]);

        $trashedFarmer = Farmer::withoutGlobalScope('dairy_scope')->onlyTrashed()
            ->where('dairy_id', $dairyId)
            ->where('farmer_code', $rawCode)
            ->first();
        if ($trashedFarmer) {
            $trashedFarmer->farmer_code = $trashedFarmer->farmer_code . '_DEL_' . $trashedFarmer->id . '_' . time();
            $trashedFarmer->saveQuietly();
        }

        $validated = $request->validate([
            'farmer_code' => [
                'required',
                'string',
                'max:50',
                \Illuminate\Validation\Rule::unique('farmers', 'farmer_code')
                    ->where(fn ($q) => $q->where('dairy_id', $dairyId))
                    ->whereNull('deleted_at'),
            ],
            'name' => 'required|string|max:255',
            'name_hi' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:20',
            'village' => 'nullable|string|max:255',
            'address' => 'nullable|string',
            'vehicle' => 'nullable|string|max:100',
            'route_id' => 'nullable|integer',
            'branch_id' => 'nullable|exists:branches,id',
            'collection_center_id' => 'nullable|exists:collection_centers,id',
            'pricing_type' => 'nullable|in:rate_chart,fixed_rate',
            'rate_chart_id' => 'nullable|exists:rate_charts,id',
            'animal_type' => 'required|in:cow,buffalo,mixed',
            'cow_milk_rate' => 'nullable|numeric|min:0',
            'buffalo_milk_rate' => 'nullable|numeric|min:0',
            'branch_name' => 'nullable|string|max:255',
            'bank_name' => 'nullable|string|max:255',
            'account_number' => 'nullable|string|max:50',
            'ifsc_code' => 'nullable|string|max:50',
            'upi_id' => 'nullable|string|max:100',
            'anamat' => 'nullable|numeric|min:0',
            'building_fund' => 'nullable|numeric|min:0',
            'installment' => 'nullable|numeric|min:0',
            'installment_deduction_type' => 'nullable|string|in:Auto,DeductionOff,Fixed',
            'etc_amount' => 'nullable|numeric|min:0',
            'grant_amount' => 'nullable|numeric|min:0',
            'extra_rates' => 'nullable|array',
            'status' => 'nullable|in:active,inactive,blocked',
            'photo' => 'nullable|image|max:3072',
            'password' => 'nullable|string|min:6|max:100',
        ]);

        $validated['status'] = $validated['status'] ?? 'active';

        if ($request->hasFile('photo')) {
            $path = $request->file('photo')->store('farmers', 'public');
            $validated['photo'] = $path;
        }

        $extraRates = [];
        if ($request->has('extra_rates') && is_array($request->input('extra_rates'))) {
            foreach ($request->input('extra_rates') as $k => $v) {
                $cleanK = trim((string) $k);
                if ($cleanK !== '') {
                    $extraRates[$cleanK] = ($v !== '' && $v !== null) ? (float) $v : 0.0;
                }
            }
        }
        if ($request->filled('installment_deduction_type')) {
            $extraRates['installment_deduction_type'] = $request->input('installment_deduction_type');
        }
        if ($request->has('installment')) {
            $extraRates['Installment'] = (float) $request->input('installment', 0);
        }
        if (!empty($extraRates)) {
            $validated['extra_rates'] = $extraRates;
        }

        $legacySync = [
            'anamat' => ['Anamat'],
            'building_fund' => ['Building fund', 'Building Fund'],
            'grant_amount' => ['Grant', 'Grant Amount'],
            'installment' => ['Installment'],
            'etc_amount' => ['Etc', 'Etc Amount'],
        ];
        foreach ($legacySync as $col => $catNames) {
            foreach ($catNames as $catName) {
                if (isset($extraRates[$catName])) {
                    $validated[$col] = $extraRates[$catName];
                    break;
                }
            }
        }

        unset($validated['password']);
        if ($request->filled('password')) {
            $phoneErr = Farmer::validateLoginPasswordPhone($validated['phone'] ?? null);
            if ($phoneErr !== null) {
                return response()->json([
                    'success' => false,
                    'message' => $phoneErr,
                    'errors' => ['password' => [$phoneErr]],
                ], 422);
            }
        }

        try {
            $tableColumns = Schema::getColumnListing('farmers');
            $saveData = array_intersect_key($validated, array_flip($tableColumns));
        } catch (\Throwable $e) {
            $saveData = $validated;
        }

        $farmer = Farmer::create($saveData);
        if ($request->filled('password')) {
            $farmer->syncLoginPassword($request->input('password'));
        }
        AuditLog::log('Created Farmer (API)', 'Farmer', $farmer->id, ['code' => $farmer->farmer_code, 'name' => $farmer->name]);

        return response()->json([
            'success' => true,
            'message' => "Farmer {$farmer->name} ({$farmer->farmer_code}) registered successfully.",
            'data' => $farmer->load(['collectionCenter', 'rateChart', 'route']),
        ], 201);
    }

    /**
     * Helper to resolve Farmer by ID or Farmer Code
     */
    protected function resolveFarmer($id): ?Farmer
    {
        if ($id instanceof Farmer) {
            return $id;
        }

        if (is_numeric($id)) {
            $found = Farmer::find((int) $id);
            if ($found) return $found;
        }

        if (Schema::hasColumn('farmers', 'farmer_code')) {
            return Farmer::where('farmer_code', $id)->first();
        }

        return null;
    }

    /**
     * GET /api/v1/procurement/farmers/{farmer}
     * Get single farmer profile with summary, recent collections, advances, deductions, and ledgers.
     */
    public function farmersShow($farmer)
    {
        $farmerRecord = $this->resolveFarmer($farmer);
        if (!$farmerRecord) {
            return response()->json([
                'success' => false,
                'message' => "Farmer record not found for ID/Code: '{$farmer}'. Please check the ID or create a new farmer.",
            ], 404);
        }

        $farmerRecord->load(['collectionCenter', 'rateChart', 'route', 'advances.repayments', 'settlements']);

        $recentCollections = MilkCollection::where('farmer_id', $farmerRecord->id)->latest('collection_date')->latest('id')->take(30)->get();
        $recentLedgers = FarmerLedger::where('farmer_id', $farmerRecord->id)->latest('transaction_date')->latest('id')->take(30)->get();
        $deductions = Schema::hasTable('farmer_deductions')
            ? FarmerDeduction::where('farmer_id', $farmerRecord->id)->latest('entry_date')->get()
            : collect();

        $totalMilkLiters = round((float) MilkCollection::where('farmer_id', $farmerRecord->id)->sum('quantity_liters'), 2);
        $totalGrossEarned = round((float) MilkCollection::where('farmer_id', $farmerRecord->id)->sum('net_amount'), 2);

        return response()->json([
            'success' => true,
            'data' => [
                'farmer' => $farmerRecord,
                'kpis' => [
                    'total_milk_liters' => $totalMilkLiters,
                    'total_gross_earned' => $totalGrossEarned,
                    'current_balance' => (float) $farmerRecord->current_balance,
                    'total_advances' => round((float) $farmerRecord->advances->sum('amount'), 2),
                    'total_deductions_given' => round((float) $deductions->where('transaction_type', 'given')->sum('amount'), 2),
                ],
                'recent_collections' => $recentCollections,
                'recent_ledgers' => $recentLedgers,
                'deductions' => $deductions,
            ],
        ]);
    }

    /**
     * GET /api/v1/procurement/farmers/{farmer}/passbook
     * Get farmer passbook statement for a date range.
     */
    public function farmersPassbook(Request $request, $farmer)
    {
        $farmerRecord = $this->resolveFarmer($farmer);
        if (!$farmerRecord) {
            return response()->json([
                'success' => false,
                'message' => "Farmer record not found for ID/Code: '{$farmer}'.",
            ], 404);
        }

        $startDate = $request->get('start_date', Carbon::now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::today()->format('Y-m-d'));

        $collections = MilkCollection::where('farmer_id', $farmerRecord->id)
            ->whereBetween('collection_date', [$startDate, $endDate])
            ->orderBy('collection_date')
            ->get();

        $advances = FarmerAdvance::where('farmer_id', $farmerRecord->id)
            ->whereBetween('advance_date', [$startDate, $endDate])
            ->orderBy('advance_date')
            ->get();

        $deductions = Schema::hasTable('farmer_deductions')
            ? FarmerDeduction::where('farmer_id', $farmerRecord->id)
                ->whereBetween('entry_date', [$startDate, $endDate])
                ->orderBy('entry_date')
                ->get()
            : collect();

        $settlements = FarmerSettlement::where('farmer_id', $farmerRecord->id)
            ->whereBetween('period_start', [$startDate, $endDate])
            ->orderBy('period_start')
            ->get();

        $ledgers = FarmerLedger::where('farmer_id', $farmerRecord->id)
            ->whereBetween('transaction_date', [$startDate, $endDate])
            ->orderBy('transaction_date')
            ->orderBy('id')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'farmer' => [
                    'id' => $farmerRecord->id,
                    'farmer_code' => $farmerRecord->farmer_code,
                    'name' => $farmerRecord->name,
                    'phone' => $farmerRecord->phone,
                    'village' => $farmerRecord->village,
                    'current_balance' => (float) $farmerRecord->current_balance,
                ],
                'period' => [
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                ],
                'summary' => [
                    'total_milk_liters' => round((float) $collections->sum('quantity_liters'), 2),
                    'total_milk_amount' => round((float) $collections->sum('net_amount'), 2),
                    'total_advances' => round((float) $advances->sum('amount'), 2),
                    'total_deductions' => round((float) $deductions->where('transaction_type', 'given')->sum('amount'), 2),
                    'total_settled' => round((float) $settlements->sum('paid_amount'), 2),
                ],
                'collections' => $collections,
                'advances' => $advances,
                'deductions' => $deductions,
                'settlements' => $settlements,
                'ledgers' => $ledgers,
            ],
        ]);
    }

    /**
     * PUT /api/v1/procurement/farmers/{farmer}
     * Update an existing farmer profile.
     */
    public function farmersUpdate(Request $request, $farmer)
    {
        $farmerRecord = $this->resolveFarmer($farmer);
        if (!$farmerRecord) {
            return response()->json([
                'success' => false,
                'message' => "Farmer record not found for ID/Code: '{$farmer}'.",
            ], 404);
        }

        if (!Farmer::hasScopedCodeIndex()) {
            Farmer::ensureScopedCodeSchema();
        }

        $dairyId = (int) ($farmerRecord->dairy_id ?: \App\Traits\BelongsToDairy::resolveCurrentDairyId() ?: 1);
        if ($request->has('farmer_code')) {
            $rawCode = strtoupper(trim((string) $request->input('farmer_code', '')));
            if ($rawCode === '') {
                $rawCode = Farmer::generateUniqueCode($dairyId, $request->input('name', $farmerRecord->name));
            }
            $request->merge(['farmer_code' => $rawCode]);
        }

        $validated = $request->validate([
            'farmer_code' => [
                'sometimes',
                'required',
                'string',
                'max:50',
                \Illuminate\Validation\Rule::unique('farmers', 'farmer_code')
                    ->where(fn ($q) => $q->where('dairy_id', $dairyId))
                    ->ignore($farmerRecord->id)
                    ->whereNull('deleted_at'),
            ],
            'name' => 'required|string|max:255',
            'name_hi' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:20',
            'village' => 'nullable|string|max:255',
            'address' => 'nullable|string',
            'vehicle' => 'nullable|string|max:100',
            'route_id' => 'nullable|integer',
            'branch_id' => 'nullable|exists:branches,id',
            'collection_center_id' => 'nullable|exists:collection_centers,id',
            'pricing_type' => 'nullable|in:rate_chart,fixed_rate',
            'rate_chart_id' => 'nullable|exists:rate_charts,id',
            'animal_type' => 'required|in:cow,buffalo,mixed',
            'cow_milk_rate' => 'nullable|numeric|min:0',
            'buffalo_milk_rate' => 'nullable|numeric|min:0',
            'branch_name' => 'nullable|string|max:255',
            'bank_name' => 'nullable|string|max:255',
            'account_number' => 'nullable|string|max:50',
            'ifsc_code' => 'nullable|string|max:50',
            'upi_id' => 'nullable|string|max:100',
            'anamat' => 'nullable|numeric|min:0',
            'building_fund' => 'nullable|numeric|min:0',
            'installment' => 'nullable|numeric|min:0',
            'installment_deduction_type' => 'nullable|string|in:Auto,DeductionOff,Fixed',
            'etc_amount' => 'nullable|numeric|min:0',
            'grant_amount' => 'nullable|numeric|min:0',
            'extra_rates' => 'nullable|array',
            'status' => 'nullable|in:active,inactive,blocked',
            'photo' => 'nullable|image|max:3072',
            'password' => 'nullable|string|min:6|max:100',
        ]);

        if ($request->hasFile('photo')) {
            $path = $request->file('photo')->store('farmers', 'public');
            $validated['photo'] = $path;
        }

        $extraRates = is_array($farmerRecord->extra_rates) ? $farmerRecord->extra_rates : [];
        if ($request->has('extra_rates') && is_array($request->input('extra_rates'))) {
            foreach ($request->input('extra_rates') as $k => $v) {
                $cleanK = trim((string) $k);
                if ($cleanK !== '') {
                    $extraRates[$cleanK] = ($v !== '' && $v !== null) ? (float) $v : 0.0;
                }
            }
        }
        if ($request->filled('installment_deduction_type')) {
            $extraRates['installment_deduction_type'] = $request->input('installment_deduction_type');
        }
        if ($request->has('installment')) {
            $extraRates['Installment'] = (float) $request->input('installment', 0);
        }
        if (!empty($extraRates)) {
            $validated['extra_rates'] = $extraRates;
        }

        $legacySync = [
            'anamat' => ['Anamat'],
            'building_fund' => ['Building fund', 'Building Fund'],
            'grant_amount' => ['Grant', 'Grant Amount'],
            'installment' => ['Installment'],
            'etc_amount' => ['Etc', 'Etc Amount'],
        ];
        foreach ($legacySync as $col => $catNames) {
            foreach ($catNames as $catName) {
                if (isset($extraRates[$catName])) {
                    $validated[$col] = $extraRates[$catName];
                    break;
                }
            }
        }

        unset($validated['password']);
        if ($request->filled('password')) {
            $effectivePhone = $validated['phone'] ?? $farmerRecord->phone;
            $phoneErr = Farmer::validateLoginPasswordPhone($effectivePhone, $farmerRecord->user_id ? (int) $farmerRecord->user_id : null);
            if ($phoneErr !== null) {
                return response()->json([
                    'success' => false,
                    'message' => $phoneErr,
                    'errors' => ['password' => [$phoneErr]],
                ], 422);
            }
        }

        try {
            $tableColumns = Schema::getColumnListing('farmers');
            $saveData = array_intersect_key($validated, array_flip($tableColumns));
        } catch (\Throwable $e) {
            $saveData = $validated;
        }

        $farmerRecord->update($saveData);
        if ($request->filled('password')) {
            $farmerRecord->syncLoginPassword($request->input('password'));
        }
        AuditLog::log('Updated Farmer (API)', 'Farmer', $farmerRecord->id);

        return response()->json([
            'success' => true,
            'message' => "Farmer {$farmerRecord->name} updated successfully.",
            'data' => $farmerRecord->fresh(['collectionCenter', 'rateChart', 'route']),
        ]);
    }

    /**
     * DELETE /api/v1/procurement/farmers/{farmer}
     * Delete a farmer record.
     */
    public function farmersDestroy($farmer)
    {
        $farmerRecord = $this->resolveFarmer($farmer);
        if (!$farmerRecord) {
            return response()->json([
                'success' => false,
                'message' => "Farmer record not found for ID/Code: '{$farmer}'.",
            ], 404);
        }

        $name = $farmerRecord->name;
        $code = $farmerRecord->farmer_code;
        $id = $farmerRecord->id;
        $farmerRecord->delete();

        AuditLog::log('Deleted Farmer (API)', 'Farmer', $id, ['code' => $code, 'name' => $name]);

        return response()->json([
            'success' => true,
            'message' => "Farmer {$name} ({$code}) deleted successfully.",
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 3. RATE CHARTS (FAT/SNF) (rate-charts)
    |--------------------------------------------------------------------------
    */

    /**
     * GET /api/v1/procurement/rate-charts
     * List all rate charts with filters.
     */
    public function rateChartsIndex(Request $request)
    {
        $relations = ['farmers', 'slabs'];
        if (Schema::hasColumn('collection_centers', 'rate_chart_id')) {
            $relations[] = 'collectionCenters';
        }
        $query = RateChart::withCount($relations);

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }
        if ($request->filled('category') && $request->category !== 'all' && Schema::hasColumn('rate_charts', 'category')) {
            $query->where('category', $request->category);
        }
        if ($request->filled('milk_type') && $request->milk_type !== 'all') {
            $query->where('milk_type', $request->milk_type);
        }
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('category', 'like', "%{$search}%")
                  ->orWhere('milk_type', 'like', "%{$search}%");
            });
        }

        $perPage = min(max((int) $request->get('per_page', 25), 1), 200);
        $rateCharts = $query->latest('id')->paginate($perPage);

        $farmerColumns = ['id', 'farmer_code', 'name'];
        foreach (['name_hi', 'phone', 'village', 'animal_type', 'rate_chart_id'] as $col) {
            if (Schema::hasColumn('farmers', $col)) $farmerColumns[] = $col;
        }
        $farmers = Farmer::where('status', 'active')->orderBy('name')->get($farmerColumns);

        $customerColumns = ['id', 'customer_code', 'name'];
        if (Schema::hasColumn('customers', 'rate_chart_id')) $customerColumns[] = 'rate_chart_id';
        $customers = Customer::where('status', 'active')->orderBy('name')->get($customerColumns);

        $centerColumns = ['id', 'code', 'name'];
        if (Schema::hasColumn('collection_centers', 'rate_chart_id')) $centerColumns[] = 'rate_chart_id';
        $collectionCenters = CollectionCenter::where('status', 'active')->orderBy('name')->get($centerColumns);

        $activeCharts = RateChart::where('status', 'active')->orderBy('name')->get(['id', 'name', 'milk_type', 'category']);

        return response()->json([
            'success' => true,
            'message' => 'Rate charts fetched successfully.',
            'data' => $rateCharts->items(),
            'pagination' => [
                'current_page' => $rateCharts->currentPage(),
                'per_page' => $rateCharts->perPage(),
                'total' => $rateCharts->total(),
                'last_page' => $rateCharts->lastPage(),
            ],
            'meta' => [
                'farmers' => $farmers,
                'customers' => $customers,
                'collection_centers' => $collectionCenters,
                'active_rate_charts' => $activeCharts,
            ],
        ]);
    }

    /**
     * POST /api/v1/procurement/rate-charts
     * Create a new Rate Chart.
     */
    public function rateChartsStore(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'nullable|string|in:collection,milk_sale,chilling_center',
            'milk_type' => 'required|in:cow,buffalo,mixed',
            'format' => 'nullable|string|in:fat_snf,fat_clr,fat_only,clr_only,fixed_rate',
            'type' => 'nullable|string|in:rate_per_kg,increase_per_point,matrix_slab,flat',
            'calculation_type' => 'nullable|string|in:fat_snf_formula,matrix,flat,rate_per_kg',
            'starting_amount' => 'nullable|numeric|min:0',
            'fixed_rate' => 'nullable|numeric|min:0',
            'base_rate' => 'nullable|numeric|min:0',
            'fat_factor' => 'nullable|numeric|min:0',
            'snf_factor' => 'nullable|numeric|min:0',
            'min_fat' => 'nullable|numeric|min:0',
            'max_fat' => 'nullable|numeric|min:0',
            'min_snf' => 'nullable|numeric|min:0',
            'max_snf' => 'nullable|numeric|min:0',
            'effective_date' => 'nullable|date',
            'is_default' => 'nullable|boolean',
            'status' => 'nullable|in:active,inactive',
            'fat_steps' => 'nullable',
            'snf_steps' => 'nullable',
            'fat_rules' => 'nullable',
            'snf_rules' => 'nullable',
        ]);

        $validated['category'] = $validated['category'] ?? 'collection';
        $validated['format'] = $validated['format'] ?? 'fat_clr';
        $validated['type'] = $validated['type'] ?? 'rate_per_kg';
        $validated['calculation_type'] = $validated['calculation_type'] ?? ($validated['type'] === 'matrix_slab' ? 'matrix' : ($validated['format'] === 'fixed_rate' ? 'flat' : ($validated['type'] === 'rate_per_kg' ? 'rate_per_kg' : 'fat_snf_formula')));
        $validated['starting_amount'] = (float) ($validated['starting_amount'] ?? 0);
        $validated['fixed_rate'] = (float) ($validated['fixed_rate'] ?? 0);
        $validated['base_rate'] = (float) ($validated['base_rate'] ?? ($validated['starting_amount'] > 0 ? $validated['starting_amount'] : ($validated['fixed_rate'] > 0 ? $validated['fixed_rate'] : 35.00)));
        $validated['fat_factor'] = (float) ($validated['fat_factor'] ?? 6.50);
        $validated['snf_factor'] = (float) ($validated['snf_factor'] ?? 4.20);
        $validated['min_fat'] = (float) ($validated['min_fat'] ?? 3.0);
        $validated['max_fat'] = (float) ($validated['max_fat'] ?? 10.0);
        $validated['min_snf'] = (float) ($validated['min_snf'] ?? 8.0);
        $validated['max_snf'] = (float) ($validated['max_snf'] ?? 10.0);
        $validated['effective_date'] = $validated['effective_date'] ?? date('Y-m-d');
        $validated['status'] = $validated['status'] ?? 'active';
        $validated['is_default'] = $request->boolean('is_default');

        foreach (['fat_steps', 'snf_steps', 'fat_rules', 'snf_rules'] as $field) {
            $val = $request->input($field);
            $validated[$field] = is_string($val) ? (json_decode($val, true) ?: []) : (is_array($val) ? $val : []);
        }

        if ($validated['is_default']) {
            RateChart::where('milk_type', $validated['milk_type'])
                ->where('category', $validated['category'])
                ->update(['is_default' => false]);
        }

        $chart = RateChart::create($validated);
        AuditLog::log('Created Rate Chart (API)', 'RateChart', $chart->id);

        return response()->json([
            'success' => true,
            'message' => "Rate chart '{$chart->name}' created successfully.",
            'data' => $chart,
        ], 201);
    }

    /**
     * Helper to resolve RateChart by ID or Name
     */
    protected function resolveRateChart($id): ?RateChart
    {
        if ($id instanceof RateChart) {
            return $id;
        }

        if (is_numeric($id)) {
            $found = RateChart::find((int) $id);
            if ($found) return $found;
        }

        return RateChart::where('name', $id)->first();
    }

    /**
     * GET /api/v1/procurement/rate-charts/{rate}
     * View single Rate Chart with assigned farmers and centers.
     */
    public function rateChartsShow($rate)
    {
        $rateChart = $this->resolveRateChart($rate);
        if (!$rateChart) {
            return response()->json([
                'success' => false,
                'message' => "Rate Chart not found for ID/Code: '{$rate}'.",
            ], 404);
        }

        $rateChart->load(['farmers:id,farmer_code,name,phone,animal_type,rate_chart_id', 'slabs']);
        return response()->json([
            'success' => true,
            'data' => $rateChart,
        ]);
    }

    /**
     * PUT /api/v1/procurement/rate-charts/{rate}
     * Update an existing Rate Chart.
     */
    public function rateChartsUpdate(Request $request, $rate)
    {
        $rateChart = $this->resolveRateChart($rate);
        if (!$rateChart) {
            return response()->json([
                'success' => false,
                'message' => "Rate Chart not found for ID/Code: '{$rate}'.",
            ], 404);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'nullable|string|in:collection,milk_sale,chilling_center',
            'milk_type' => 'required|in:cow,buffalo,mixed',
            'format' => 'nullable|string|in:fat_snf,fat_clr,fat_only,clr_only,fixed_rate',
            'type' => 'nullable|string|in:rate_per_kg,increase_per_point,matrix_slab,flat',
            'calculation_type' => 'nullable|string|in:fat_snf_formula,matrix,flat,rate_per_kg',
            'starting_amount' => 'nullable|numeric|min:0',
            'fixed_rate' => 'nullable|numeric|min:0',
            'base_rate' => 'nullable|numeric|min:0',
            'fat_factor' => 'nullable|numeric|min:0',
            'snf_factor' => 'nullable|numeric|min:0',
            'min_fat' => 'nullable|numeric|min:0',
            'max_fat' => 'nullable|numeric|min:0',
            'min_snf' => 'nullable|numeric|min:0',
            'max_snf' => 'nullable|numeric|min:0',
            'effective_date' => 'nullable|date',
            'is_default' => 'nullable|boolean',
            'status' => 'nullable|in:active,inactive',
            'fat_steps' => 'nullable',
            'snf_steps' => 'nullable',
            'fat_rules' => 'nullable',
            'snf_rules' => 'nullable',
        ]);

        $validated['category'] = $validated['category'] ?? $rateChart->category ?? 'collection';
        $validated['format'] = $validated['format'] ?? $rateChart->format ?? 'fat_clr';
        $validated['type'] = $validated['type'] ?? $rateChart->type ?? 'rate_per_kg';
        $validated['status'] = $validated['status'] ?? $rateChart->status ?? 'active';

        foreach (['fat_steps', 'snf_steps', 'fat_rules', 'snf_rules'] as $field) {
            if ($request->has($field)) {
                $val = $request->input($field);
                $validated[$field] = is_string($val) ? (json_decode($val, true) ?: []) : (is_array($val) ? $val : []);
            }
        }

        if ($request->has('is_default')) {
            $validated['is_default'] = $request->boolean('is_default');
            if ($validated['is_default']) {
                RateChart::where('milk_type', $validated['milk_type'])
                    ->where('category', $validated['category'])
                    ->where('id', '!=', $rateChart->id)
                    ->update(['is_default' => false]);
            }
        }

        $rateChart->update($validated);
        AuditLog::log('Updated Rate Chart (API)', 'RateChart', $rateChart->id);

        return response()->json([
            'success' => true,
            'message' => "Rate chart '{$rateChart->name}' updated successfully.",
            'data' => $rateChart->fresh(),
        ]);
    }

    /**
     * DELETE /api/v1/procurement/rate-charts/{rate}
     * Delete a Rate Chart and unassign farmers/centers.
     */
    public function rateChartsDestroy($rate)
    {
        $rateChart = $this->resolveRateChart($rate);
        if (!$rateChart) {
            return response()->json([
                'success' => false,
                'message' => "Rate Chart not found for ID/Code: '{$rate}'.",
            ], 404);
        }

        $name = $rateChart->name;
        $id = $rateChart->id;

        Farmer::where('rate_chart_id', $rateChart->id)->update(['rate_chart_id' => null]);
        if (Schema::hasColumn('collection_centers', 'rate_chart_id')) {
            CollectionCenter::where('rate_chart_id', $rateChart->id)->update(['rate_chart_id' => null]);
        }
        $rateChart->delete();

        AuditLog::log('Deleted Rate Chart (API)', 'RateChart', $id);

        return response()->json([
            'success' => true,
            'message' => "Rate chart '{$name}' deleted successfully.",
        ]);
    }

    /**
     * POST /api/v1/procurement/rate-charts/{rate}/assign
     * Assign Rate Chart to Farmers and/or Collection Centers.
     */
    public function rateChartsAssign(Request $request, $rate)
    {
        $rateChart = $this->resolveRateChart($rate);
        if (!$rateChart) {
            return response()->json([
                'success' => false,
                'message' => "Rate Chart not found for ID/Code: '{$rate}'.",
            ], 404);
        }
        if ($rateChart->status !== 'active') {
            return response()->json([
                'success' => false,
                'message' => "Cannot assign inactive rate chart '{$rateChart->name}'. Please activate it first.",
            ], 422);
        }

        $validated = $request->validate([
            'farmer_ids' => 'nullable|array',
            'farmer_ids.*' => 'exists:farmers,id',
            'center_ids' => 'nullable|array',
            'center_ids.*' => 'exists:collection_centers,id',
            'assign_all' => 'nullable',
            'shift' => 'nullable|string',
            'activate_mode' => 'nullable|string',
            'activate_date' => 'nullable|date',
            'activate_shift' => 'nullable|string',
        ]);

        $assignAll = filter_var($request->input('assign_all'), FILTER_VALIDATE_BOOLEAN)
            || $request->input('assign_all') === '1'
            || $request->input('assign_all') === 'true';

        $farmerIds = $assignAll
            ? Farmer::where('status', 'active')->pluck('id')->toArray()
            : ($validated['farmer_ids'] ?? []);
        $centerIds = $validated['center_ids'] ?? [];

        if (empty($farmerIds) && empty($centerIds)) {
            return response()->json([
                'success' => false,
                'message' => 'Please select at least one farmer or collection center to assign.',
            ], 422);
        }

        DB::transaction(function () use ($rateChart, $farmerIds, $centerIds, $request) {
            $updates = [];
            if ($request->filled('activate_mode')) {
                if ($request->activate_mode === 'later' && $request->filled('activate_date')) {
                    $updates['effective_date'] = $request->activate_date;
                } elseif ($request->activate_mode === 'now') {
                    $updates['effective_date'] = now()->toDateString();
                }
            }
            if ($request->filled('shift') && Schema::hasColumn('rate_charts', 'shift')) {
                $updates['shift'] = $request->shift;
            }
            if (!empty($updates)) {
                $rateChart->update($updates);
            }

            if (!empty($farmerIds)) {
                $farmerUpdates = ['rate_chart_id' => $rateChart->id];
                if (Schema::hasColumn('farmers', 'pricing_type')) {
                    $farmerUpdates['pricing_type'] = 'rate_chart';
                }
                Farmer::whereIn('id', $farmerIds)->update($farmerUpdates);
            }

            if (!empty($centerIds) && Schema::hasColumn('collection_centers', 'rate_chart_id')) {
                CollectionCenter::whereIn('id', $centerIds)->update(['rate_chart_id' => $rateChart->id]);
            }
        });

        AuditLog::log('Assigned Rate Chart (API)', 'RateChart', $rateChart->id);

        return response()->json([
            'success' => true,
            'message' => "Rate chart '{$rateChart->name}' assigned to " . count($centerIds) . " center(s) and " . count($farmerIds) . " farmer(s).",
            'data' => [
                'rate_chart_id' => $rateChart->id,
                'assigned_farmers_count' => Farmer::where('rate_chart_id', $rateChart->id)->count(),
                'assigned_centers_count' => Schema::hasColumn('collection_centers', 'rate_chart_id')
                    ? CollectionCenter::where('rate_chart_id', $rateChart->id)->count()
                    : 0,
            ],
        ]);
    }

    /**
     * POST /api/v1/procurement/rate-charts/apply-correction
     * Apply historical rate correction across a date range and recalculate milk collections.
     */
    public function rateChartsApplyCorrection(Request $request)
    {
        $validated = $request->validate([
            'rate_chart_id' => 'required',
            'category' => 'nullable|string',
            'filter_type' => 'nullable|string',
            'milk_type' => 'nullable|string',
            'start_date' => 'nullable|date',
            'from_date' => 'nullable|date',
            'end_date' => 'nullable|date',
            'to_date' => 'nullable|date',
            'start_shift' => 'nullable|string',
            'end_shift' => 'nullable|string',
            'shift' => 'nullable|string',
            'farmer_ids' => 'nullable|array',
            'center_ids' => 'nullable|array',
            'selected_ids' => 'nullable|array',
        ]);

        $chart = $this->resolveRateChart($validated['rate_chart_id']);
        if (!$chart) {
            return response()->json([
                'success' => false,
                'message' => "Rate Chart not found for ID/Code: '{$validated['rate_chart_id']}'.",
            ], 404);
        }

        $category = $validated['category'] ?? $validated['filter_type'] ?? 'collection';
        $milkType = $validated['milk_type'] ?? $chart->milk_type ?? 'cow';
        $startDate = $validated['start_date'] ?? $validated['from_date'] ?? Carbon::today()->format('Y-m-d');
        $endDate = $validated['end_date'] ?? $validated['to_date'] ?? $startDate;
        $startShift = $validated['start_shift'] ?? $validated['shift'] ?? 'morning';
        $endShift = $validated['end_shift'] ?? $validated['shift'] ?? 'evening';
        $shift = $validated['shift'] ?? (($startShift === $endShift) ? $startShift : 'morning_evening');

        $farmerIds = $validated['farmer_ids'] ?? $validated['selected_ids'] ?? [];
        $centerIds = $validated['center_ids'] ?? [];

        $updatedCount = 0;
        $totalDifference = 0.0;

        if ($category === 'collection') {
            $query = MilkCollection::whereBetween('collection_date', [$startDate, $endDate]);

            if ($shift === 'morning' || $shift === 'evening') {
                $query->where('shift', $shift);
            }

            if ($milkType !== 'all') {
                $milkSearch = $milkType === 'mix' ? 'mixed' : $milkType;
                $query->where('milk_type', $milkSearch);
            }

            if (!empty($farmerIds)) {
                $query->whereIn('farmer_id', $farmerIds);
            }
            if (!empty($centerIds)) {
                $query->whereIn('collection_center_id', $centerIds);
            }

            $collections = $query->get();
            foreach ($collections as $collection) {
                $oldNet = (float) $collection->net_amount;
                $fatVal = (float) ($collection->fat ?? $collection->fat_percentage ?? 0);
                $snfVal = (float) ($collection->snf ?? $collection->snf_percentage ?? 0);

                $newRate = $chart->calculateRate($fatVal, $snfVal);
                $newGross = round((float) $collection->quantity_liters * $newRate, 2);
                $bonus = (float) ($collection->bonus ?? $collection->bonus_amount ?? 0);
                $ded = (float) ($collection->deduction ?? $collection->deduction_amount ?? 0);
                $newNet = round($newGross + $bonus - $ded, 2);
                $diff = round($newNet - $oldNet, 2);
                $totalDifference += $diff;

                $updateData = [
                    'calculated_rate' => $newRate,
                    'applied_rate' => $newRate,
                    'gross_amount' => $newGross,
                    'net_amount' => $newNet,
                ];

                if (Schema::hasColumn('milk_collections', 'notes')) {
                    $notePrefix = $collection->notes ? $collection->notes . "\n" : '';
                    $updateData['notes'] = trim($notePrefix . "Rate correction applied [Chart: {$chart->name}, New Rate: ₹{$newRate}]");
                }

                $collection->update($updateData);

                if ($collection->farmer && $diff != 0) {
                    try {
                        $collection->farmer->increment('current_balance', $diff);
                    } catch (\Throwable $e) {
                        // ignore balance sync failure if not supported
                    }
                }

                $updatedCount++;
            }
        }

        if (Schema::hasTable('rate_corrections')) {
            $selectedPeople = !empty($farmerIds) ? $farmerIds : (!empty($centerIds) ? $centerIds : null);
            $correctionData = [
                'from_date' => $startDate,
                'to_date' => $endDate,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'filter_type' => $category,
                'category' => $category,
                'apply_to' => 'farmer',
                'shift' => $shift,
                'milk_type' => $milkType,
                'rate_chart_id' => $chart->id,
                'selected_ids' => $selectedPeople,
                'farmer_ids' => $farmerIds,
                'records_updated' => $updatedCount,
                'total_difference' => round($totalDifference, 2),
                'applied_by' => Auth::id(),
            ];

            try {
                $cols = Schema::getColumnListing('rate_corrections');
                $filtered = array_intersect_key($correctionData, array_flip($cols));
                if (isset($filtered['selected_ids']) && is_array($filtered['selected_ids'])) {
                    $filtered['selected_ids'] = json_encode($filtered['selected_ids']);
                }
                if (isset($filtered['farmer_ids']) && is_array($filtered['farmer_ids'])) {
                    $filtered['farmer_ids'] = json_encode($filtered['farmer_ids']);
                }
                if (!isset($filtered['created_at']) && in_array('created_at', $cols)) {
                    $filtered['created_at'] = Carbon::now();
                }
                if (!isset($filtered['updated_at']) && in_array('updated_at', $cols)) {
                    $filtered['updated_at'] = Carbon::now();
                }

                DB::table('rate_corrections')->insert($filtered);
            } catch (\Throwable $e) {
                // Fail gracefully so main correction response succeeds
            }
        }

        AuditLog::log("Applied Rate Correction: {$chart->name} ({$updatedCount} records, diff: ₹{$totalDifference})", 'RateChart', $chart->id);

        return response()->json([
            'success' => true,
            'message' => "Rate correction applied using '{$chart->name}'. {$updatedCount} collection record(s) recalculated.",
            'data' => [
                'rate_chart_id' => $chart->id,
                'rate_chart_name' => $chart->name,
                'records_updated' => $updatedCount,
                'total_difference' => round($totalDifference, 2),
            ],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 4. FARMER SETTLEMENTS (settlements)
    |--------------------------------------------------------------------------
    */

    /**
     * GET /api/v1/procurement/settlements
     * List farmer settlements with filters and summary.
     */
    public function settlementsIndex(Request $request)
    {
        $query = FarmerSettlement::with(['farmer', 'settler']);

        if ($request->filled('farmer_id')) {
            $query->where('farmer_id', $request->farmer_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('period_start', [$request->start_date, $request->end_date]);
        }
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('settlement_number', 'like', "%{$search}%")
                  ->orWhereHas('farmer', function ($fq) use ($search) {
                      $fq->where('name', 'like', "%{$search}%")
                         ->orWhere('farmer_code', 'like', "%{$search}%");
                  });
            });
        }

        $perPage = min(max((int) $request->get('per_page', 25), 1), 200);
        $settlements = $query->latest('id')->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => 'Farmer settlements fetched successfully.',
            'summary' => [
                'total_settlements' => FarmerSettlement::count(),
                'total_settled_amount' => round((float) FarmerSettlement::where('status', 'paid')->sum('paid_amount'), 2),
            ],
            'data' => $settlements->items(),
            'pagination' => [
                'current_page' => $settlements->currentPage(),
                'per_page' => $settlements->perPage(),
                'total' => $settlements->total(),
                'last_page' => $settlements->lastPage(),
            ],
        ]);
    }

    /**
     * GET /api/v1/procurement/settlements/preview
     * Preview pending collections, advances, and net payable for a farmer before settling.
     */
    public function settlementsPreview(Request $request)
    {
        $validated = $request->validate([
            'farmer_id' => 'required',
            'period_start' => 'nullable|date',
            'period_end' => 'nullable|date',
        ]);

        $farmer = $this->resolveFarmer($validated['farmer_id']);
        if (!$farmer) {
            return response()->json([
                'success' => false,
                'message' => 'Selected farmer not found.',
            ], 404);
        }
        $periodStart = $validated['period_start'] ?? Carbon::now()->startOfMonth()->format('Y-m-d');
        $periodEnd = $validated['period_end'] ?? Carbon::today()->format('Y-m-d');

        $collections = MilkCollection::where('farmer_id', $farmer->id)
            ->whereBetween('collection_date', [$periodStart, $periodEnd])
            ->where('payment_status', 'pending')
            ->orderBy('collection_date')
            ->get();

        $totalLiters = round((float) $collections->sum('quantity_liters'), 2);
        $grossAmount = round((float) $collections->sum('net_amount'), 2);
        $pendingAdvance = round((float) FarmerAdvance::where('farmer_id', $farmer->id)
            ->where('status', 'pending')
            ->sum('amount'), 2);

        return response()->json([
            'success' => true,
            'data' => [
                'farmer' => [
                    'id' => $farmer->id,
                    'farmer_code' => $farmer->farmer_code,
                    'name' => $farmer->name,
                    'current_balance' => (float) $farmer->current_balance,
                ],
                'period_start' => $periodStart,
                'period_end' => $periodEnd,
                'pending_collections_count' => $collections->count(),
                'total_liters' => $totalLiters,
                'gross_amount' => $grossAmount,
                'pending_advance' => $pendingAdvance,
                'estimated_net_payable' => round(max(0, $grossAmount - $pendingAdvance), 2),
                'collections' => $collections,
            ],
        ]);
    }

    /**
     * POST /api/v1/procurement/settlements
     * Process and record a farmer settlement.
     */
    public function settlementsStore(Request $request)
    {
        $validated = $request->validate([
            'farmer_id' => 'required',
            'period_start' => 'required|date',
            'period_end' => 'required|date|after_or_equal:period_start',
            'advance_recovered' => 'nullable|numeric|min:0',
            'bonus_amount' => 'nullable|numeric|min:0',
            'deduction_amount' => 'nullable|numeric|min:0',
            'payment_mode' => 'required|in:Cash,UPI,Bank Transfer,Cheque',
            'payment_reference' => 'nullable|string',
        ]);

        $farmer = $this->resolveFarmer($validated['farmer_id']);
        if (!$farmer) {
            return response()->json([
                'success' => false,
                'message' => 'Selected farmer not found.',
            ], 404);
        }
        $collections = MilkCollection::where('farmer_id', $farmer->id)
            ->whereBetween('collection_date', [$validated['period_start'], $validated['period_end']])
            ->where('payment_status', 'pending')
            ->get();

        $totalLiters = round((float) $collections->sum('quantity_liters'), 2);
        $grossAmount = round((float) $collections->sum('net_amount'), 2);
        $advance = (float) ($validated['advance_recovered'] ?? 0);
        $bonus = (float) ($validated['bonus_amount'] ?? 0);
        $deduction = (float) ($validated['deduction_amount'] ?? 0);

        $netPayable = round($grossAmount + $bonus - $deduction - $advance, 2);
        $settlementNumber = 'SETTLE-' . ((FarmerSettlement::max('id') ?? 0) + 101);

        $settlement = FarmerSettlement::create([
            'settlement_number' => $settlementNumber,
            'farmer_id' => $farmer->id,
            'period_start' => $validated['period_start'],
            'period_end' => $validated['period_end'],
            'total_liters' => $totalLiters,
            'gross_amount' => $grossAmount,
            'bonus_amount' => $bonus,
            'deduction_amount' => $deduction,
            'advance_recovered' => $advance,
            'net_payable' => $netPayable,
            'paid_amount' => $netPayable,
            'payment_mode' => $validated['payment_mode'],
            'payment_reference' => $validated['payment_reference'] ?? null,
            'status' => 'paid',
            'settled_by' => Auth::id(),
            'settled_at' => Carbon::now(),
        ]);

        if ($collections->isNotEmpty()) {
            MilkCollection::whereIn('id', $collections->pluck('id'))->update(['payment_status' => 'settled']);
        }

        if ($advance > 0) {
            FarmerAdvance::where('farmer_id', $farmer->id)
                ->where('status', 'pending')
                ->take(1)
                ->update(['status' => 'recovered', 'deducted_amount' => $advance]);
        }

        $newBalance = max(0, (float) $farmer->current_balance - $grossAmount);
        $farmer->update(['current_balance' => $newBalance]);

        FarmerLedger::create([
            'farmer_id' => $farmer->id,
            'transaction_date' => Carbon::today(),
            'type' => 'debit',
            'amount' => $netPayable,
            'balance' => $newBalance,
            'reference_type' => 'settlement',
            'reference_id' => $settlement->id,
            'description' => "Period Settlement {$settlementNumber} Paid via {$validated['payment_mode']}",
        ]);

        AuditLog::log('Generated Farmer Settlement (API)', 'FarmerSettlement', $settlement->id, ['net' => $netPayable]);

        return response()->json([
            'success' => true,
            'message' => "Settlement {$settlementNumber} for ₹" . number_format($netPayable, 2) . " processed successfully.",
            'data' => $settlement->load(['farmer', 'settler']),
        ], 201);
    }

    /**
     * Helper to resolve FarmerSettlement by ID or Settlement Number
     */
    protected function resolveSettlement($id): ?FarmerSettlement
    {
        if ($id instanceof FarmerSettlement) {
            return $id;
        }

        if (is_numeric($id)) {
            $found = FarmerSettlement::find((int) $id);
            if ($found) return $found;
        }

        if (Schema::hasColumn('farmer_settlements', 'settlement_number')) {
            return FarmerSettlement::where('settlement_number', $id)->first();
        }

        return null;
    }

    /**
     * GET /api/v1/procurement/settlements/bulk-queue
     * Bulk Payout Stepper queue matching web /settlements/bulk.
     */
    public function settlementsBulkQueue(Request $request)
    {
        $periodStart = $request->get(
            'start_date',
            Carbon::now()->startOfMonth()->format('Y-m-d')
        );
        $periodEnd = $request->get(
            'end_date',
            Carbon::today()->format('Y-m-d')
        );

        $farmers = Farmer::with('route')
            ->where('status', 'active')
            ->whereIn('id', function ($query) use ($periodStart, $periodEnd) {
                $query->select('farmer_id')
                    ->from('milk_collections')
                    ->whereBetween('collection_date', [$periodStart, $periodEnd])
                    ->where('payment_status', 'pending')
                    ->groupBy('farmer_id')
                    ->havingRaw('SUM(quantity_liters) != 0');
            })
            ->orderBy('farmer_code')
            ->get();

        $totalCount = $farmers->count();
        $currentIndex = (int) $request->get('index', 0);
        if ($currentIndex < 0) {
            $currentIndex = 0;
        }
        if ($totalCount > 0 && $currentIndex >= $totalCount) {
            $currentIndex = $totalCount - 1;
        }

        $selectedFarmer = $totalCount > 0 ? $farmers->get($currentIndex) : null;
        $selectedPayload = null;

        if ($selectedFarmer) {
            $collections = MilkCollection::where('farmer_id', $selectedFarmer->id)
                ->whereBetween('collection_date', [$periodStart, $periodEnd])
                ->where('payment_status', 'pending')
                ->get();

            $totalLiters = round((float) $collections->sum('quantity_liters'), 2);
            $grossAmount = round((float) $collections->sum('net_amount'), 2);
            $pendingAdvance = round((float) FarmerAdvance::where('farmer_id', $selectedFarmer->id)
                ->where('status', 'pending')
                ->sum('amount'), 2);

            $deductionType = method_exists($selectedFarmer, 'getInstallmentDeductionType')
                ? $selectedFarmer->getInstallmentDeductionType()
                : ($selectedFarmer->extra_rates['installment_deduction_type'] ?? 'Auto');
            $installmentAmount = (float) ($selectedFarmer->installment ?? 0);

            if ($deductionType === 'DeductionOff') {
                $defaultAdvanceRecovered = 0.0;
            } elseif ($deductionType === 'Fixed' && $installmentAmount > 0) {
                $defaultAdvanceRecovered = min($installmentAmount, $pendingAdvance, $grossAmount);
            } else {
                $defaultAdvanceRecovered = min($pendingAdvance, $grossAmount);
            }

            $selectedPayload = [
                'farmer' => [
                    'id' => $selectedFarmer->id,
                    'farmer_code' => $selectedFarmer->farmer_code,
                    'name' => $selectedFarmer->name,
                    'name_hi' => $selectedFarmer->name_hi ?? '',
                    'phone' => $selectedFarmer->phone ?? '',
                    'route_name' => $selectedFarmer->route ? $selectedFarmer->route->name : 'Center Direct',
                    'bank_name' => $selectedFarmer->bank_name ?? '',
                    'account_number' => $selectedFarmer->account_number ?? '',
                    'upi_id' => $selectedFarmer->upi_id ?? '',
                    'installment' => $installmentAmount,
                    'installment_deduction_type' => $deductionType,
                ],
                'shifts_count' => $collections->count(),
                'total_liters' => $totalLiters,
                'gross_amount' => $grossAmount,
                'avg_rate' => $totalLiters > 0 ? round($grossAmount / $totalLiters, 2) : 0.0,
                'pending_advance' => $pendingAdvance,
                'default_advance_recovered' => round($defaultAdvanceRecovered, 2),
                'net_payable' => round(max(0, $grossAmount - $defaultAdvanceRecovered), 2),
            ];
        }

        return response()->json([
            'success' => true,
            'data' => [
                'period_start' => $periodStart,
                'period_end' => $periodEnd,
                'total_count' => $totalCount,
                'current_index' => $currentIndex,
                'farmers' => $farmers->map(function ($f) {
                    return [
                        'id' => $f->id,
                        'farmer_code' => $f->farmer_code,
                        'name' => $f->name,
                        'name_hi' => $f->name_hi ?? '',
                    ];
                })->values(),
                'selected' => $selectedPayload,
            ],
        ]);
    }

    /**
     * GET /api/v1/procurement/settlements/{settlement}
     * View single farmer settlement details.
     */
    public function settlementsShow($settlement)
    {
        $item = $this->resolveSettlement($settlement);
        if (!$item) {
            return response()->json([
                'success' => false,
                'message' => "Farmer settlement not found for ID/Number: '{$settlement}'.",
            ], 404);
        }

        $item->load(['farmer', 'settler']);
        return response()->json([
            'success' => true,
            'data' => $item,
        ]);
    }

    /**
     * DELETE /api/v1/procurement/settlements/{settlement}
     * Delete a farmer settlement record.
     */
    public function settlementsDestroy($settlement)
    {
        $item = $this->resolveSettlement($settlement);
        if (!$item) {
            return response()->json([
                'success' => false,
                'message' => "Farmer settlement not found for ID/Number: '{$settlement}'.",
            ], 404);
        }

        $num = $item->settlement_number;
        $id = $item->id;
        $item->delete();

        AuditLog::log('Deleted Farmer Settlement (API)', 'FarmerSettlement', $id, ['settlement_number' => $num]);

        return response()->json([
            'success' => true,
            'message' => "Settlement {$num} deleted successfully.",
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 5. ADVANCE & LOANS (advances)
    |--------------------------------------------------------------------------
    */

    /**
     * GET /api/v1/procurement/advances
     * List farmer advances & loans with summary KPIs.
     */
    public function advancesIndex(Request $request)
    {
        $query = FarmerAdvance::with(['farmer', 'repayments']);

        if ($request->filled('farmer_id')) {
            $query->where('farmer_id', $request->farmer_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('advance_date', [$request->start_date, $request->end_date]);
        }
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('voucher_no', 'like', "%{$search}%")
                  ->orWhere('purpose', 'like', "%{$search}%")
                  ->orWhere('notes', 'like', "%{$search}%")
                  ->orWhereHas('farmer', function ($fq) use ($search) {
                      $fq->where('name', 'like', "%{$search}%")
                         ->orWhere('farmer_code', 'like', "%{$search}%")
                         ->orWhere('phone', 'like', "%{$search}%");
                  });
            });
        }

        $perPage = min(max((int) $request->get('per_page', 25), 1), 200);
        $advances = $query->latest('advance_date')->latest('id')->paginate($perPage);

        $totalAdvance = round((float) FarmerAdvance::sum('amount'), 2);
        $totalPaid = round((float) (FarmerAdvance::sum('paid_amount') ?: FarmerAdvance::sum('deducted_amount')), 2);
        $totalBalance = round(max(0, $totalAdvance - $totalPaid), 2);
        $nextVoucherNum = (FarmerAdvance::max('id') ?: 0) + 1;

        return response()->json([
            'success' => true,
            'message' => 'Farmer advances fetched successfully.',
            'summary' => [
                'total_advance_issued' => $totalAdvance,
                'total_paid_recovered' => $totalPaid,
                'total_outstanding_balance' => $totalBalance,
                'next_voucher_no' => str_pad($nextVoucherNum, 3, '0', STR_PAD_LEFT),
            ],
            'data' => $advances->items(),
            'pagination' => [
                'current_page' => $advances->currentPage(),
                'per_page' => $advances->perPage(),
                'total' => $advances->total(),
                'last_page' => $advances->lastPage(),
            ],
        ]);
    }

    /**
     * POST /api/v1/procurement/advances
     * Issue a new advance/loan to a farmer.
     */
    public function advancesStore(Request $request)
    {
        $validated = $request->validate([
            'farmer_id' => 'required|exists:farmers,id',
            'advance_date' => 'required|date',
            'amount' => 'required|numeric|min:1',
            'voucher_no' => 'nullable|string|max:50',
            'interest_rate' => 'nullable|numeric|min:0|max:100',
            'payment_mode' => 'nullable|string|in:Cash,UPI,Bank Transfer,Cheque',
            'purpose' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:1000',
        ]);

        $farmer = Farmer::findOrFail($validated['farmer_id']);

        $voucherNo = $validated['voucher_no'] ?? null;
        if (empty($voucherNo)) {
            $nextNum = (FarmerAdvance::max('id') ?: 0) + 1;
            $voucherNo = str_pad($nextNum, 3, '0', STR_PAD_LEFT);
        }

        $interestRate = (float) ($validated['interest_rate'] ?? 0);
        $amount = (float) $validated['amount'];
        $paymentMode = $validated['payment_mode'] ?? 'Cash';
        $notes = $validated['notes'] ?? $validated['purpose'] ?? "-PAID BY {$paymentMode}";

        $advance = FarmerAdvance::create([
            'farmer_id' => $farmer->id,
            'advance_date' => $validated['advance_date'],
            'voucher_no' => $voucherNo,
            'amount' => $amount,
            'interest_rate' => $interestRate,
            'deducted_amount' => 0.00,
            'paid_amount' => 0.00,
            'interest_balance' => 0.00,
            'payment_mode' => $paymentMode,
            'purpose' => $validated['purpose'] ?? 'Cash Advance',
            'status' => 'pending',
            'notes' => $notes,
            'issued_by' => Auth::id(),
        ]);

        try {
            \App\Services\FarmerWalletService::addDeduction(
                $farmer,
                'Advance / Loan',
                $amount,
                "Advance Voucher #{$voucherNo} ({$paymentMode}) - {$notes}",
                Auth::id(),
                'farmer_advances',
                (string) $advance->id
            );
        } catch (\Throwable $e) {}

        $farmer->recalculateBalance();

        FarmerLedger::create([
            'farmer_id' => $farmer->id,
            'transaction_date' => $validated['advance_date'],
            'type' => 'debit',
            'amount' => $amount,
            'balance' => $farmer->current_balance,
            'reference_type' => 'advance',
            'reference_id' => $advance->id,
            'description' => "Advance Voucher #{$voucherNo} ({$paymentMode}) - {$notes}",
        ]);

        AuditLog::log('Issued Farmer Advance (API)', 'FarmerAdvance', $advance->id, [
            'farmer' => $farmer->name,
            'voucher' => $voucherNo,
            'amount' => $amount,
        ]);

        return response()->json([
            'success' => true,
            'message' => "Advance Voucher #{$voucherNo} of ₹" . number_format($amount, 2) . " issued to {$farmer->name}.",
            'data' => $advance->load('farmer'),
        ], 201);
    }

    /**
     * Helper to resolve FarmerAdvance by ID or Voucher Number
     */
    protected function resolveAdvance($id): ?FarmerAdvance
    {
        if ($id instanceof FarmerAdvance) {
            return $id;
        }

        if (is_numeric($id)) {
            $found = FarmerAdvance::find((int) $id);
            if ($found) return $found;
        }

        if (Schema::hasColumn('farmer_advances', 'voucher_no')) {
            return FarmerAdvance::where('voucher_no', $id)->first();
        }

        return null;
    }

    /**
     * GET /api/v1/procurement/advances/{advance}
     * View single advance details with repayments.
     */
    public function advancesShow($advance)
    {
        $item = $this->resolveAdvance($advance);
        if (!$item) {
            return response()->json([
                'success' => false,
                'message' => "Farmer advance not found for ID/Voucher: '{$advance}'.",
            ], 404);
        }

        $item->load(['farmer', 'repayments']);
        return response()->json([
            'success' => true,
            'data' => $item,
        ]);
    }

    /**
     * PUT /api/v1/procurement/advances/{advance}
     * Update an existing farmer advance.
     */
    public function advancesUpdate(Request $request, $advance)
    {
        $item = $this->resolveAdvance($advance);
        if (!$item) {
            return response()->json([
                'success' => false,
                'message' => "Farmer advance not found for ID/Voucher: '{$advance}'.",
            ], 404);
        }

        $validated = $request->validate([
            'advance_date' => 'required|date',
            'voucher_no' => 'nullable|string|max:50',
            'amount' => 'required|numeric|min:1',
            'interest_rate' => 'nullable|numeric|min:0|max:100',
            'paid_amount' => 'nullable|numeric|min:0',
            'payment_mode' => 'nullable|string|in:Cash,UPI,Bank Transfer,Cheque',
            'notes' => 'nullable|string|max:1000',
        ]);

        $amount = (float) $validated['amount'];
        $paidAmount = isset($validated['paid_amount']) ? (float) $validated['paid_amount'] : (float) $item->paid_amount;
        $status = $paidAmount >= $amount ? 'recovered' : ($paidAmount > 0 ? 'partial' : 'pending');

        $item->update([
            'advance_date' => $validated['advance_date'],
            'voucher_no' => $validated['voucher_no'] ?? $item->voucher_no,
            'amount' => $amount,
            'interest_rate' => (float) ($validated['interest_rate'] ?? $item->interest_rate),
            'paid_amount' => $paidAmount,
            'deducted_amount' => $paidAmount,
            'payment_mode' => $validated['payment_mode'] ?? $item->payment_mode,
            'notes' => $validated['notes'] ?? $item->notes,
            'status' => $status,
        ]);

        AuditLog::log('Updated Farmer Advance (API)', 'FarmerAdvance', $item->id, [
            'voucher' => $item->voucher_no,
            'amount' => $amount,
            'paid' => $paidAmount,
        ]);

        return response()->json([
            'success' => true,
            'message' => "Advance Voucher #{$item->voucher_no} updated successfully.",
            'data' => $item->fresh(['farmer', 'repayments']),
        ]);
    }

    /**
     * DELETE /api/v1/procurement/advances/{advance}
     * Delete an advance record.
     */
    public function advancesDestroy($advance)
    {
        $item = $this->resolveAdvance($advance);
        if (!$item) {
            return response()->json([
                'success' => false,
                'message' => "Farmer advance not found for ID/Voucher: '{$advance}'.",
            ], 404);
        }

        $voucher = $item->voucher_no;
        $id = $item->id;
        $item->delete();

        AuditLog::log('Deleted Farmer Advance (API)', 'FarmerAdvance', $id, ['voucher' => $voucher]);

        return response()->json([
            'success' => true,
            'message' => "Advance Voucher #{$voucher} deleted successfully.",
        ]);
    }

    /**
     * POST /api/v1/procurement/advances/receive
     * Receive repayment against an active farmer advance.
     */
    public function advancesReceive(Request $request)
    {
        $validated = $request->validate([
            'farmer_advance_id' => 'required|exists:farmer_advances,id',
            'repayment_date' => 'required|date',
            'amount' => 'required|numeric|min:1',
            'payment_mode' => 'nullable|string|in:Cash,UPI,Bank Transfer,Cheque,Milk Deduction',
            'remark' => 'nullable|string|max:500',
        ]);

        $advance = FarmerAdvance::with('farmer')->findOrFail($validated['farmer_advance_id']);
        $farmer = $advance->farmer;
        $payAmount = (float) $validated['amount'];

        $currentPaid = (float) ($advance->paid_amount ?: $advance->deducted_amount);
        $newPaid = $currentPaid + $payAmount;
        $status = $newPaid >= (float) $advance->amount ? 'recovered' : 'partial';

        $advance->update([
            'paid_amount' => $newPaid,
            'deducted_amount' => $newPaid,
            'paid_date' => $validated['repayment_date'],
            'status' => $status,
        ]);

        $repayment = null;
        if (Schema::hasTable('farmer_advance_repayments')) {
            $repayment = FarmerAdvanceRepayment::create([
                'farmer_advance_id' => $advance->id,
                'farmer_id' => $farmer->id,
                'repayment_date' => $validated['repayment_date'],
                'amount' => $payAmount,
                'payment_mode' => $validated['payment_mode'] ?? 'Cash',
                'remark' => $validated['remark'] ?? 'Payment Received',
                'recorded_by' => Auth::id(),
            ]);
        }

        FarmerLedger::create([
            'farmer_id' => $farmer->id,
            'transaction_date' => $validated['repayment_date'],
            'type' => 'credit',
            'amount' => $payAmount,
            'balance' => $farmer->current_balance + $payAmount,
            'reference_type' => 'advance_repayment',
            'reference_id' => $advance->id,
            'description' => "Advance Repayment for Voucher #{$advance->voucher_no} (" . ($validated['payment_mode'] ?? 'Cash') . ")",
        ]);

        $farmer->update([
            'current_balance' => $farmer->current_balance + $payAmount,
        ]);

        AuditLog::log('Received Advance Payment (API)', 'FarmerAdvance', $advance->id, [
            'farmer' => $farmer->name,
            'voucher' => $advance->voucher_no,
            'received' => $payAmount,
        ]);

        return response()->json([
            'success' => true,
            'message' => "Payment of ₹" . number_format($payAmount, 2) . " received against Voucher #{$advance->voucher_no}.",
            'data' => [
                'advance' => $advance->fresh(['farmer', 'repayments']),
                'repayment' => $repayment,
            ],
        ]);
    }

    /**
     * GET /api/v1/procurement/advances/ledger/{farmer}
     * View complete advance ledger for a specific farmer.
     */
    public function advancesLedger($farmer)
    {
        $farmerRecord = $this->resolveFarmer($farmer);
        if (!$farmerRecord) {
            return response()->json([
                'success' => false,
                'message' => "Farmer record not found for ID/Code: '{$farmer}'.",
            ], 404);
        }

        $advances = FarmerAdvance::with('repayments')
            ->where('farmer_id', $farmerRecord->id)
            ->orderBy('advance_date', 'desc')
            ->get();

        $totalAdvance = round((float) $advances->sum('amount'), 2);
        $totalPaid = round((float) $advances->sum(fn($a) => $a->total_paid), 2);
        $totalPrincipal = round((float) $advances->sum(fn($a) => $a->principal_balance), 2);
        $totalInterest = round((float) $advances->sum('interest_balance'), 2);
        $totalBalance = round((float) $advances->sum(fn($a) => $a->total_balance), 2);

        return response()->json([
            'success' => true,
            'data' => [
                'farmer' => [
                    'id' => $farmerRecord->id,
                    'farmer_code' => $farmerRecord->farmer_code,
                    'name' => $farmerRecord->name,
                    'phone' => $farmerRecord->phone,
                ],
                'summary' => [
                    'total_advance' => $totalAdvance,
                    'total_paid' => $totalPaid,
                    'principal_balance' => $totalPrincipal,
                    'interest_balance' => $totalInterest,
                    'total_balance' => $totalBalance,
                ],
                'advances' => $advances,
            ],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 6. DEDUCTIONS (deductions)
    |--------------------------------------------------------------------------
    */

    /**
     * GET /api/v1/procurement/deductions
     * List farmer deductions with filters and summary totals.
     */
    public function deductionsIndex(Request $request)
    {
        $query = FarmerDeduction::with('farmer');

        if ($request->filled('farmer_id')) {
            $query->where('farmer_id', $request->farmer_id);
        }
        if ($request->filled('deduction_type') && $request->deduction_type !== 'all') {
            $query->where('deduction_type', $request->deduction_type);
        }
        if ($request->filled('transaction_type') && $request->transaction_type !== 'all') {
            $query->where('transaction_type', $request->transaction_type);
        }
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('entry_date', [$request->start_date, $request->end_date]);
        }
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('comments', 'like', "%{$search}%")
                  ->orWhere('deduction_type', 'like', "%{$search}%")
                  ->orWhereHas('farmer', function ($fq) use ($search) {
                      $fq->where('name', 'like', "%{$search}%")
                         ->orWhere('farmer_code', 'like', "%{$search}%")
                         ->orWhere('phone', 'like', "%{$search}%");
                  });
            });
        }

        $perPage = min(max((int) $request->get('per_page', 25), 1), 200);
        $deductions = $query->latest('entry_date')->latest('id')->paginate($perPage);

        $totalGiven = round((float) FarmerDeduction::where('transaction_type', 'given')->sum('amount'), 2);
        $totalReceived = round((float) FarmerDeduction::where('transaction_type', 'received')->sum('amount'), 2);

        return response()->json([
            'success' => true,
            'message' => 'Farmer deductions fetched successfully.',
            'summary' => [
                'total_given' => $totalGiven,
                'total_received' => $totalReceived,
                'net_deduction_balance' => round($totalGiven - $totalReceived, 2),
            ],
            'deduction_types' => [
                'cattle_feed' => 'Cattle Feed (पशु आहार)',
                'medicine' => 'Medicine (दवाई)',
                'ghee_butter' => 'Ghee / Butter',
                'doctor_fee' => 'Doctor Fee',
                'insurance' => 'Insurance',
                'advance_recovery' => 'Advance Recovery',
                'store_purchase' => 'Store Purchase',
                'equipment' => 'Equipment / बर्तन',
                'other' => 'Other (अन्य)',
            ],
            'data' => $deductions->items(),
            'pagination' => [
                'current_page' => $deductions->currentPage(),
                'per_page' => $deductions->perPage(),
                'total' => $deductions->total(),
                'last_page' => $deductions->lastPage(),
            ],
        ]);
    }

    /**
     * POST /api/v1/procurement/deductions
     * Record a new farmer deduction or credit entry.
     */
    public function deductionsStore(Request $request)
    {
        $validated = $request->validate([
            'farmer_id' => 'required|exists:farmers,id',
            'entry_date' => 'required|date',
            'deduction_type' => 'required|string|max:100',
            'transaction_type' => 'required|in:given,received',
            'amount' => 'required|numeric|min:0.01',
            'comments' => 'nullable|string|max:1000',
        ]);

        $farmer = Farmer::findOrFail($validated['farmer_id']);

        $deduction = FarmerDeduction::create([
            'farmer_id' => $farmer->id,
            'entry_date' => $validated['entry_date'],
            'deduction_type' => $validated['deduction_type'],
            'transaction_type' => $validated['transaction_type'],
            'amount' => $validated['amount'],
            'comments' => $validated['comments'] ?? null,
            'created_by' => Auth::id(),
        ]);

        $amount = (float) $validated['amount'];
        $isGiven = $validated['transaction_type'] === 'given';
        $newBalance = $isGiven ? ($farmer->current_balance - $amount) : ($farmer->current_balance + $amount);
        $farmer->update(['current_balance' => $newBalance]);

        $typeLabel = ucfirst(str_replace('_', ' ', $validated['deduction_type']));
        FarmerLedger::create([
            'farmer_id' => $farmer->id,
            'transaction_date' => $validated['entry_date'],
            'type' => $isGiven ? 'debit' : 'credit',
            'amount' => $amount,
            'balance' => $newBalance,
            'reference_type' => 'deduction',
            'reference_id' => $deduction->id,
            'description' => "Deduction ({$typeLabel} - " . ucfirst($validated['transaction_type']) . "): " . ($validated['comments'] ?? ''),
        ]);

        AuditLog::log('Recorded Farmer Deduction (API)', 'FarmerDeduction', $deduction->id, [
            'farmer' => $farmer->name,
            'type' => $deduction->deduction_type,
            'amount' => $deduction->amount,
        ]);

        return response()->json([
            'success' => true,
            'message' => "Deduction of ₹" . number_format($deduction->amount, 2) . " for {$farmer->name} recorded successfully.",
            'data' => $deduction->load('farmer'),
        ], 201);
    }

    /**
     * Helper to resolve FarmerDeduction by ID
     */
    protected function resolveDeduction($id): ?FarmerDeduction
    {
        if ($id instanceof FarmerDeduction) {
            return $id;
        }

        if (is_numeric($id)) {
            return FarmerDeduction::find((int) $id);
        }

        return null;
    }

    /**
     * GET /api/v1/procurement/deductions/{deduction}
     * View single deduction record.
     */
    public function deductionsShow($deduction)
    {
        $item = $this->resolveDeduction($deduction);
        if (!$item) {
            return response()->json([
                'success' => false,
                'message' => "Farmer deduction record not found for ID: '{$deduction}'.",
            ], 404);
        }

        $item->load('farmer');
        return response()->json([
            'success' => true,
            'data' => $item,
        ]);
    }

    /**
     * PUT /api/v1/procurement/deductions/{deduction}
     * Update an existing deduction record.
     */
    public function deductionsUpdate(Request $request, $deduction)
    {
        $item = $this->resolveDeduction($deduction);
        if (!$item) {
            return response()->json([
                'success' => false,
                'message' => "Farmer deduction record not found for ID: '{$deduction}'.",
            ], 404);
        }

        $validated = $request->validate([
            'entry_date' => 'required|date',
            'deduction_type' => 'required|string|max:100',
            'transaction_type' => 'required|in:given,received',
            'amount' => 'required|numeric|min:0.01',
            'comments' => 'nullable|string|max:1000',
        ]);

        $farmer = $item->farmer;
        if ($farmer) {
            $oldAmount = (float) $item->amount;
            $revertedBalance = $item->transaction_type === 'given'
                ? ($farmer->current_balance + $oldAmount)
                : ($farmer->current_balance - $oldAmount);

            $newAmount = (float) $validated['amount'];
            $newBalance = $validated['transaction_type'] === 'given'
                ? ($revertedBalance - $newAmount)
                : ($revertedBalance + $newAmount);

            $farmer->update(['current_balance' => $newBalance]);
        }

        $item->update($validated);
        AuditLog::log('Updated Farmer Deduction (API)', 'FarmerDeduction', $item->id);

        return response()->json([
            'success' => true,
            'message' => 'Deduction updated successfully.',
            'data' => $item->fresh('farmer'),
        ]);
    }

    /**
     * DELETE /api/v1/procurement/deductions/{deduction}
     * Delete a deduction entry and revert farmer balance.
     */
    public function deductionsDestroy($deduction)
    {
        $item = $this->resolveDeduction($deduction);
        if (!$item) {
            return response()->json([
                'success' => false,
                'message' => "Farmer deduction record not found for ID: '{$deduction}'.",
            ], 404);
        }

        $farmer = $item->farmer;
        if ($farmer) {
            $oldAmount = (float) $item->amount;
            $revertedBalance = $item->transaction_type === 'given'
                ? ($farmer->current_balance + $oldAmount)
                : ($farmer->current_balance - $oldAmount);
            $farmer->update(['current_balance' => $revertedBalance]);
        }

        FarmerLedger::where('reference_type', 'deduction')
            ->where('reference_id', $item->id)
            ->delete();

        $id = $item->id;
        $item->delete();

        AuditLog::log('Deleted Farmer Deduction (API)', 'FarmerDeduction', $id);

        return response()->json([
            'success' => true,
            'message' => 'Deduction entry deleted successfully.',
        ]);
    }

    /**
     * GET /api/v1/procurement/deductions/farmer/{farmer}
     * Get all deductions for a specific farmer.
     */
    public function deductionsFarmerHistory($farmer)
    {
        $farmerRecord = $this->resolveFarmer($farmer);
        if (!$farmerRecord) {
            return response()->json([
                'success' => false,
                'message' => "Farmer record not found for ID/Code: '{$farmer}'.",
            ], 404);
        }

        $deductions = FarmerDeduction::where('farmer_id', $farmerRecord->id)
            ->orderBy('entry_date', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $totalGiven = round((float) $deductions->where('transaction_type', 'given')->sum('amount'), 2);
        $totalReceived = round((float) $deductions->where('transaction_type', 'received')->sum('amount'), 2);

        return response()->json([
            'success' => true,
            'data' => [
                'farmer' => [
                    'id' => $farmerRecord->id,
                    'farmer_code' => $farmerRecord->farmer_code,
                    'name' => $farmerRecord->name,
                    'phone' => $farmerRecord->phone,
                ],
                'summary' => [
                    'total_given' => $totalGiven,
                    'total_received' => $totalReceived,
                    'net_balance' => round($totalGiven - $totalReceived, 2),
                ],
                'deductions' => $deductions,
            ],
        ]);
    }

    /**
     * POST /api/v1/procurement/deductions/import
     * Bulk import farmer deductions from CSV/TXT file.
     */
    public function deductionsImport(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt|max:5120',
        ]);

        $file = $request->file('file');
        $count = 0;

        if (($handle = fopen($file->getRealPath(), 'r')) !== false) {
            $header = null;
            while (($data = fgetcsv($handle, 2000, ',')) !== false) {
                if (!array_filter($data)) {
                    continue;
                }
                if (!$header) {
                    $header = array_map(function ($h) {
                        return strtolower(trim(preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $h)));
                    }, $data);
                } else {
                    $row = [];
                    foreach ($header as $i => $col) {
                        $row[$col] = isset($data[$i]) ? trim($data[$i]) : null;
                    }

                    $farmerCode = $row['farmer_code'] ?? $row['code'] ?? null;
                    $farmer = $farmerCode ? Farmer::where('farmer_code', $farmerCode)->first() : null;
                    if (!$farmer && !empty($row['farmer_name'])) {
                        $farmer = Farmer::where('name', 'like', "%{$row['farmer_name']}%")->first();
                    }

                    if ($farmer && !empty($row['amount']) && is_numeric($row['amount'])) {
                        $date = !empty($row['date']) ? Carbon::parse($row['date'])->format('Y-m-d') : now()->format('Y-m-d');
                        $type = $row['deduction_type'] ?? $row['type'] ?? 'cattle_feed';
                        $transType = strtolower($row['transaction_type'] ?? $row['trans_type'] ?? 'given');
                        if (!in_array($transType, ['given', 'received'], true)) {
                            $transType = 'given';
                        }
                        $amount = (float) $row['amount'];
                        $comments = $row['comments'] ?? $row['remark'] ?? 'Bulk Imported Deduction';

                        $deduction = FarmerDeduction::create([
                            'farmer_id' => $farmer->id,
                            'entry_date' => $date,
                            'deduction_type' => $type,
                            'transaction_type' => $transType,
                            'amount' => $amount,
                            'comments' => $comments,
                            'created_by' => Auth::id(),
                        ]);

                        $newBal = $transType === 'given' ? ($farmer->current_balance - $amount) : ($farmer->current_balance + $amount);
                        $farmer->update(['current_balance' => $newBal]);

                        FarmerLedger::create([
                            'farmer_id' => $farmer->id,
                            'transaction_date' => $date,
                            'type' => $transType === 'given' ? 'debit' : 'credit',
                            'amount' => $amount,
                            'balance' => $newBal,
                            'reference_type' => 'deduction',
                            'reference_id' => $deduction->id,
                            'description' => "Imported Deduction ({$type} - {$transType}): {$comments}",
                        ]);

                        $count++;

                        try {
                            \App\Services\FarmerWalletService::syncWalletFromAllSources($farmer);
                        } catch (\Throwable $e) {
                        }
                    }
                }
            }
            fclose($handle);
        }

        return response()->json([
            'success' => true,
            'message' => "Import Complete: Successfully imported {$count} deduction records!",
            'imported_count' => $count,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 7. FARMER INVOICES & BILLING (farmer-invoices)
    |--------------------------------------------------------------------------
    */

    /**
     * Helper: Calculate accurate period billing figures for a farmer.
     */
    private function calculateInvoiceMetrics(int $farmerId, string $startDate, string $endDate): array
    {
        $farmer = Farmer::find($farmerId);

        $collections = MilkCollection::where('farmer_id', $farmerId)
            ->whereBetween('collection_date', [$startDate, $endDate])
            ->get();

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
            $feedDeduction = round((float) $given->where('deduction_type', 'cattle_feed')->sum('amount'), 2);
            $advanceFromDeductions = round((float) $given->where('deduction_type', 'advance_recovery')->sum('amount'), 2);
            $stationaryDeduction = round((float) $given->whereNotIn('deduction_type', ['cattle_feed', 'advance_recovery'])->sum('amount'), 2);
            // Only manual external received credits, exclude invoice recovered deductions
            $otherCredit = round((float) $deductions->where('transaction_type', 'received')
                ->filter(function ($d) {
                    $c = strtolower($d->comments ?? '');
                    return !str_contains($c, 'recovered in invoice') && !str_contains($c, 'invoice #');
                })
                ->sum('amount'), 2);
        }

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
        if (Schema::hasTable('farmer_advances')) {
            $advances = FarmerAdvance::where('farmer_id', $farmerId)
                ->whereBetween('advance_date', [$startDate, $endDate])
                ->where('status', '!=', 'recovered')
                ->get();

            $advanceFromLoans = round((float) $advances->sum(function ($adv) {
                return (float) $adv->principal_balance;
            }), 2);
        }

        $advanceDeduction = round($advanceFromLoans + $advanceFromDeductions, 2);

        // Per-Invoice additions and deductions from Center Information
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

        $invoiceDeductionsTotal = 0.00;
        $invoiceDeductionItems = [];
        try {
            $invDeds = \App\Services\CenterAdditionDeductionService::getInvoiceDeductions($farmer, $totalQuantity, $milkAmount);
            $invoiceDeductionItems = $invDeds['items'];
            $invoiceDeductionsTotal = (float) $invDeds['total'];
        } catch (\Throwable $e) {}

        $otherDeduction = round($invoiceDeductionsTotal, 2);

        // Compile category-wise deductions breakdown
        $deductionsBreakdown = [];
        if ($stationaryDeduction > 0) {
            $deductionsBreakdown[] = [
                'name' => 'Stationary',
                'category' => 'Stationary',
                'original_balance' => $stationaryDeduction,
                'deducted_amount' => $stationaryDeduction,
                'remaining_balance' => 0.00,
            ];
        }
        if ($feedDeduction > 0) {
            $deductionsBreakdown[] = [
                'name' => 'Food / Feed',
                'category' => 'Feed',
                'original_balance' => $feedDeduction,
                'deducted_amount' => $feedDeduction,
                'remaining_balance' => 0.00,
            ];
        }
        if ($advanceDeduction > 0) {
            $deductionsBreakdown[] = [
                'name' => 'Advance / Loan',
                'category' => 'Advance',
                'original_balance' => $advanceDeduction,
                'deducted_amount' => $advanceDeduction,
                'remaining_balance' => 0.00,
            ];
        }
        foreach ($invoiceDeductionItems as $idi) {
            $deductionsBreakdown[] = [
                'name' => $idi['name'],
                'category' => $idi['category'],
                'original_balance' => $idi['original_balance'],
                'deducted_amount' => $idi['deducted_amount'],
                'remaining_balance' => $idi['remaining_balance'],
            ];
        }

        $totalCredit = round($otherCredit + $transportCredit + $subsidyCredit + $incentiveCredit, 2);
        $totalDeduction = round($stationaryDeduction + $feedDeduction + $advanceDeduction + $otherDeduction, 2);
        $totalAmount = round($totalCredit + $milkAmount, 2);
        $previousBalance = round(max(0, $totalDeduction - $totalAmount), 2);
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
            'net_payment' => $netPayment,
        ];
    }

    /**
     * GET /api/v1/procurement/farmer-invoices
     * List farmer invoices (pending & generated) with summary totals.
     */
    public function invoicesIndex(Request $request)
    {
        $query = FarmerInvoice::with(['farmer.wallet']);

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }
        if ($request->filled('farmer_id')) {
            $query->where('farmer_id', $request->farmer_id);
        }
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $startDate = $request->start_date;
            $endDate = $request->end_date;
            $query->where(function ($q) use ($startDate, $endDate) {
                $q->whereBetween('period_start', [$startDate, $endDate])
                  ->orWhereBetween('period_end', [$startDate, $endDate]);
            });
        }
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                  ->orWhereHas('farmer', function ($fq) use ($search) {
                      $fq->where('name', 'like', "%{$search}%")
                         ->orWhere('farmer_code', 'like', "%{$search}%")
                         ->orWhere('phone', 'like', "%{$search}%");
                  });
            });
        }

        $perPage = min(max((int) $request->get('per_page', 50), 1), 200);
        $invoices = $query->orderBy('invoice_number', 'desc')->paginate($perPage);

        $allMatching = (clone $query)->get();

        return response()->json([
            'success' => true,
            'message' => 'Farmer invoices fetched successfully.',
            'summary' => [
                'total_invoices' => $allMatching->count(),
                'pending_count' => $allMatching->where('status', 'pending')->count(),
                'generated_count' => $allMatching->where('status', 'generated')->count(),
                'total_quantity' => round((float) $allMatching->sum('total_quantity'), 2),
                'total_milk_amount' => round((float) $allMatching->sum('milk_amount'), 2),
                'total_deduction' => round((float) $allMatching->sum('total_deduction'), 2),
                'total_credit' => round((float) $allMatching->sum('total_credit'), 2),
                'total_net_payment' => round((float) $allMatching->sum('net_payment'), 2),
            ],
            'data' => $invoices->items(),
            'pagination' => [
                'current_page' => $invoices->currentPage(),
                'per_page' => $invoices->perPage(),
                'total' => $invoices->total(),
                'last_page' => $invoices->lastPage(),
            ],
        ]);
    }

    /**
     * POST /api/v1/procurement/farmer-invoices/generate
     * Generate or refresh pending invoices for active farmers for a given period.
     */
    public function invoicesGenerate(Request $request)
    {
        $validated = $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'farmer_ids' => 'nullable|array',
            'farmer_ids.*' => 'exists:farmers,id',
        ]);

        $startDate = $validated['start_date'];
        $endDate = $validated['end_date'];

        $farmersQuery = Farmer::where('status', 'active');
        if (!empty($validated['farmer_ids'])) {
            $farmersQuery->whereIn('id', $validated['farmer_ids']);
        }
        $farmers = $farmersQuery->get();

        $createdCount = 0;
        $updatedCount = 0;

        foreach ($farmers as $farmer) {
            $metrics = $this->calculateInvoiceMetrics($farmer->id, $startDate, $endDate);

            $existing = FarmerInvoice::where('farmer_id', $farmer->id)
                ->where('period_start', $startDate)
                ->where('period_end', $endDate)
                ->first();

            if ($existing) {
                if (!$existing->is_edited) {
                    $existing->update($metrics);
                    $updatedCount++;
                }
            } else {
                $nextNum = (FarmerInvoice::max('id') ?: 0) + 1;
                $invNo = str_pad($nextNum, 2, '0', STR_PAD_LEFT);
                while (FarmerInvoice::where('invoice_number', $invNo)->exists()) {
                    $nextNum++;
                    $invNo = str_pad($nextNum, 2, '0', STR_PAD_LEFT);
                }

                FarmerInvoice::create(array_merge([
                    'invoice_number' => $invNo,
                    'farmer_id' => $farmer->id,
                    'period_start' => $startDate,
                    'period_end' => $endDate,
                    'status' => 'pending',
                    'is_edited' => false,
                    'payment_mode' => 'Bank Transfer',
                    'created_by' => Auth::id(),
                ], $metrics));

                $createdCount++;
            }
        }

        return response()->json([
            'success' => true,
            'message' => "Invoices processed for period {$startDate} to {$endDate}: {$createdCount} created, {$updatedCount} refreshed.",
            'data' => [
                'period_start' => $startDate,
                'period_end' => $endDate,
                'created_count' => $createdCount,
                'updated_count' => $updatedCount,
            ],
        ]);
    }

    /**
     * Helper to resolve FarmerInvoice by ID or Invoice Number
     */
    protected function resolveInvoice($id): ?FarmerInvoice
    {
        if ($id instanceof FarmerInvoice) {
            return $id;
        }

        if (is_numeric($id)) {
            $found = FarmerInvoice::find((int) $id);
            if ($found) return $found;
        }

        if (Schema::hasColumn('farmer_invoices', 'invoice_number')) {
            return FarmerInvoice::where('invoice_number', $id)->first();
        }

        return null;
    }

    /**
     * GET /api/v1/procurement/farmer-invoices/{invoice}
     * View single farmer invoice with breakdown of collections, deductions, and advances.
     */
    public function invoicesShow($invoice)
    {
        $item = $this->resolveInvoice($invoice);
        if (!$item) {
            return response()->json([
                'success' => false,
                'message' => "Farmer invoice not found for ID/Number: '{$invoice}'.",
            ], 404);
        }

        $item->load('farmer');
        $start = Carbon::parse($item->period_start)->format('Y-m-d');
        $end = Carbon::parse($item->period_end)->format('Y-m-d');

        $collections = MilkCollection::where('farmer_id', $item->farmer_id)
            ->whereBetween('collection_date', [$start, $end])
            ->orderBy('collection_date')
            ->get();

        $deductions = Schema::hasTable('farmer_deductions')
            ? FarmerDeduction::where('farmer_id', $item->farmer_id)
                ->whereBetween('entry_date', [$start, $end])
                ->get()
            : collect();

        $advances = Schema::hasTable('farmer_advances')
            ? FarmerAdvance::where('farmer_id', $item->farmer_id)
                ->whereBetween('advance_date', [$start, $end])
                ->get()
            : collect();

        return response()->json([
            'success' => true,
            'data' => [
                'invoice' => $item,
                'collections' => $collections,
                'deductions' => $deductions,
                'advances' => $advances,
            ],
        ]);
    }

    /**
     * GET /api/v1/procurement/farmer-invoices/{invoice}/preview
     * Return JSON preview payload for invoice verification modal / slip.
     */
    public function invoicesPreview($invoice)
    {
        $item = $this->resolveInvoice($invoice);
        if (!$item) {
            return response()->json([
                'success' => false,
                'message' => "Farmer invoice not found for ID/Number: '{$invoice}'.",
            ], 404);
        }

        $previewResponse = app(\App\Http\Controllers\FarmerInvoiceController::class)->previewData($item);
        $previewData = $previewResponse->getData(true);

        return response()->json([
            'success' => true,
            'data' => $previewData,
        ]);
    }

    /**
     * POST /api/v1/procurement/farmer-invoices/{invoice}/verify-save
     * Verify, adjust credits/deductions, and save/approve a farmer invoice.
     */
    public function invoicesVerifyAndSave(Request $request, $invoice)
    {
        $item = $this->resolveInvoice($invoice);
        if (!$item) {
            return response()->json([
                'success' => false,
                'message' => "Farmer invoice not found for ID/Number: '{$invoice}'.",
            ], 404);
        }

        $validated = $request->validate([
            'stationary_deduction' => 'nullable|numeric|min:0',
            'feed_deduction' => 'nullable|numeric|min:0',
            'advance_deduction' => 'nullable|numeric|min:0',
            'other_deduction' => 'nullable|numeric|min:0',
            'other_credit' => 'nullable|numeric|min:0',
            'transport_credit' => 'nullable|numeric|min:0',
            'subsidy_credit' => 'nullable|numeric|min:0',
            'incentive_credit' => 'nullable|numeric|min:0',
            'round_off' => 'nullable|numeric',
            'status' => 'nullable|in:pending,generated',
            'payment_mode' => 'nullable|string|max:100',
            'payment_reference' => 'nullable|string|max:255',
            'category_deductions' => 'nullable|array',
        ]);

        $breakdown = $item->getCategoryDeductionsBreakdown();
        if ($request->has('category_deductions') && is_array($request->input('category_deductions'))) {
            $catInputs = $request->input('category_deductions');
            $customTotalDed = 0.0;
            $newBreakdown = [];

            foreach ($breakdown as $bItem) {
                $cKey = $bItem['key'] ?? $bItem['name'];
                $dedAmt = isset($catInputs[$cKey]) ? round((float)$catInputs[$cKey], 2) : (float)$bItem['deducted_amount'];
                $origBal = (float)$bItem['original_balance'];
                if ($origBal > 0) {
                    $dedAmt = min($dedAmt, $origBal);
                }
                $dedAmt = max(0, $dedAmt);
                $remBal = max(0, $origBal - $dedAmt);

                $newBreakdown[] = [
                    'key' => $cKey,
                    'name' => $bItem['name'],
                    'category' => $bItem['category'],
                    'original_balance' => $origBal,
                    'deducted_amount' => $dedAmt,
                    'remaining_balance' => $remBal,
                ];
                $customTotalDed += $dedAmt;

                if ($cKey === 'advance' || str_contains(strtolower($cKey), 'advance') || str_contains(strtolower($cKey), 'loan')) {
                    $validated['advance_deduction'] = $dedAmt;
                } elseif ($cKey === 'feed' || str_contains(strtolower($cKey), 'feed') || str_contains(strtolower($cKey), 'food')) {
                    $validated['feed_deduction'] = $dedAmt;
                } elseif ($cKey === 'stationary' || str_contains(strtolower($cKey), 'stationary')) {
                    $validated['stationary_deduction'] = $dedAmt;
                }
            }
            $breakdown = $newBreakdown;
            $totalDeduction = round($customTotalDed, 2);
        } else {
            $stationary = (float) ($validated['stationary_deduction'] ?? $item->stationary_deduction);
            $feed = (float) ($validated['feed_deduction'] ?? $item->feed_deduction);
            $advance = (float) ($validated['advance_deduction'] ?? $item->advance_deduction);
            $otherDed = (float) ($validated['other_deduction'] ?? $item->other_deduction);
            $totalDeduction = round($stationary + $feed + $advance + $otherDed, 2);
        }

        $stationary = (float) ($validated['stationary_deduction'] ?? $item->stationary_deduction);
        $feed = (float) ($validated['feed_deduction'] ?? $item->feed_deduction);
        $advance = (float) ($validated['advance_deduction'] ?? $item->advance_deduction);
        $otherDed = (float) ($validated['other_deduction'] ?? $item->other_deduction);

        $otherCred = (float) ($validated['other_credit'] ?? $item->other_credit);
        $transport = (float) ($validated['transport_credit'] ?? $item->transport_credit);
        $subsidy = (float) ($validated['subsidy_credit'] ?? $item->subsidy_credit);
        $incentive = (float) ($validated['incentive_credit'] ?? $item->incentive_credit);
        $roundOff = (float) ($validated['round_off'] ?? $item->round_off ?? 0);

        $milkAmount = (float) $item->milk_amount;
        $totalDeduction = round($stationary + $feed + $advance + $otherDed, 2);
        $totalCredit = round($otherCred + $transport + $subsidy + $incentive, 2);
        $totalAmount = round($milkAmount + $totalCredit, 2);
        $rawPayable = round($totalAmount - $totalDeduction, 2);
        $previousBalance = $rawPayable < 0 ? abs($rawPayable) : 0.00;
        $netPayment = round($rawPayable + $roundOff, 2);

        $item->update([
            'stationary_deduction' => $stationary,
            'feed_deduction' => $feed,
            'advance_deduction' => $advance,
            'other_deduction' => $otherDed,
            'deductions_breakdown' => $breakdown,
            'total_deduction' => $totalDeduction,
            'other_credit' => $otherCred,
            'transport_credit' => $transport,
            'subsidy_credit' => $subsidy,
            'incentive_credit' => $incentive,
            'total_credit' => $totalCredit,
            'total_amount' => $totalAmount,
            'round_off' => $roundOff,
            'previous_balance' => $previousBalance,
            'net_payment' => $netPayment,
            'status' => $validated['status'] ?? 'generated',
            'is_edited' => true,
            'payment_mode' => $validated['payment_mode'] ?? $item->payment_mode,
            'payment_reference' => $validated['payment_reference'] ?? $item->payment_reference,
        ]);

        // Synchronize wallet deductions
        try {
            \App\Services\FarmerWalletService::applyInvoiceDeductions(
                $item,
                $request->input('category_deductions', []),
                auth()->id() ?? 1
            );
        } catch (\Throwable $e) {}

        AuditLog::log('Verified & Saved Farmer Invoice (API)', 'FarmerInvoice', $item->id, [
            'invoice_number' => $item->invoice_number,
            'net_payment' => $netPayment,
        ]);

        return response()->json([
            'success' => true,
            'message' => "Invoice #{$item->invoice_number} verified and saved successfully.",
            'data' => $item->fresh('farmer'),
        ]);
    }

    /**
     * POST /api/v1/procurement/farmer-invoices/bulk-approve
     * Approve multiple pending farmer invoices and mark them as generated.
     */
    public function invoicesBulkApprove(Request $request)
    {
        $validated = $request->validate([
            'invoice_ids' => 'required|array|min:1',
            'invoice_ids.*' => 'exists:farmer_invoices,id',
        ]);

        $count = FarmerInvoice::whereIn('id', $validated['invoice_ids'])
            ->update(['status' => 'generated']);

        AuditLog::log('Bulk Approved Farmer Invoices (API)', 'FarmerInvoice', null, [
            'count' => $count,
            'ids' => $validated['invoice_ids'],
        ]);

        return response()->json([
            'success' => true,
            'message' => "{$count} invoice(s) approved and moved to Generated Invoices.",
            'data' => ['approved_count' => $count],
        ]);
    }

    /**
     * POST /api/v1/procurement/farmer-invoices/bulk-delete
     * Delete multiple farmer invoices.
     */
    public function invoicesBulkDelete(Request $request)
    {
        $validated = $request->validate([
            'invoice_ids' => 'required|array|min:1',
            'invoice_ids.*' => 'exists:farmer_invoices,id',
        ]);

        $invoices = FarmerInvoice::whereIn('id', $validated['invoice_ids'])->get();
        $count = 0;
        foreach ($invoices as $inv) {
            \App\Services\FarmerInvoiceService::deleteInvoice($inv);
            $count++;
        }

        AuditLog::log('Bulk Deleted Farmer Invoices (API)', 'FarmerInvoice', null, [
            'count' => $count,
        ]);

        return response()->json([
            'success' => true,
            'message' => "{$count} invoice(s) deleted successfully.",
            'data' => ['deleted_count' => $count],
        ]);
    }

    /**
     * DELETE /api/v1/procurement/farmer-invoices/{invoice}
     * Delete a single farmer invoice.
     */
    public function invoicesDestroy($invoice)
    {
        $item = $this->resolveInvoice($invoice);
        if (!$item) {
            return response()->json([
                'success' => false,
                'message' => "Farmer invoice not found for ID/Number: '{$invoice}'.",
            ], 404);
        }

        $num = $item->invoice_number;
        $id = $item->id;
        \App\Services\FarmerInvoiceService::deleteInvoice($item);

        AuditLog::log('Deleted Farmer Invoice (API)', 'FarmerInvoice', $id, ['invoice_number' => $num]);

        return response()->json([
            'success' => true,
            'message' => "Invoice #{$num} deleted successfully.",
        ]);
    }

    /**
     * GET /api/v1/procurement/collections/check-duplicate
     */
    public function collectionsCheckDuplicate(Request $request)
    {
        $farmerId = $request->get('farmer_id');
        $date = $request->get('collection_date', Carbon::today()->format('Y-m-d'));
        $shift = $request->get('shift', 'morning');

        if (!$farmerId) {
            return response()->json([
                'success' => true,
                'data' => ['exists' => false, 'count' => 0, 'collections' => []],
            ]);
        }

        $existing = MilkCollection::where('farmer_id', $farmerId)
            ->whereDate('collection_date', $date)
            ->where('shift', $shift)
            ->latest('id')
            ->get(['id', 'receipt_number', 'farmer_id', 'quantity_liters', 'fat', 'snf', 'clr', 'net_amount', 'created_at', 'milk_type']);

        return response()->json([
            'success' => true,
            'data' => [
                'exists' => $existing->isNotEmpty(),
                'count' => $existing->count(),
                'collections' => $existing,
            ],
        ]);
    }

    /**
     * POST /api/v1/procurement/farmers/bulk-import
     */
    public function farmersBulkImport(Request $request)
    {
        $request->validate([
            'file' => 'required|file|max:10240',
        ]);

        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension());
        $rows = [];

        if (in_array($ext, ['csv', 'txt'])) {
            if (($handle = fopen($file->getRealPath(), 'r')) !== false) {
                $header = null;
                while (($data = fgetcsv($handle, 2000, ',')) !== false) {
                    if (!array_filter($data)) continue;
                    if (!$header) {
                        $header = array_map(fn($h) => strtolower(trim(preg_replace('/[\x00-\x1F\x80-\xFF]/', '', (string) $h))), $data);
                    } else {
                        $row = [];
                        foreach ($header as $i => $col) {
                            $row[$col] = isset($data[$i]) ? trim((string) $data[$i]) : null;
                        }
                        $rows[] = $row;
                    }
                }
                fclose($handle);
            }
        } elseif ($ext === 'xlsx') {
            $rawRows = $this->parseXlsxRows($file->getRealPath());
            if (!empty($rawRows)) {
                $header = array_map(fn($h) => strtolower(trim((string) $h)), $rawRows[0]);
                for ($r = 1; $r < count($rawRows); $r++) {
                    $row = [];
                    foreach ($header as $i => $col) {
                        $row[$col] = isset($rawRows[$r][$i]) ? trim((string) $rawRows[$r][$i]) : null;
                    }
                    $rows[] = $row;
                }
            }
        } else {
            return response()->json(['success' => false, 'message' => 'Invalid file type. Upload .csv or .xlsx.'], 422);
        }

        if (empty($rows)) {
            return response()->json(['success' => false, 'message' => 'No valid farmer rows found in the uploaded file.'], 422);
        }

        $tableColumns = Schema::getColumnListing('farmers');
        $created = 0;
        $updated = 0;

        foreach ($rows as $r) {
            $name = $r['name'] ?? $r['farmer_name'] ?? $r['farmer name'] ?? null;
            if (!$name) continue;

            $code = $r['farmer_code'] ?? $r['code'] ?? null;
            if (!$code) {
                $nextNum = (Farmer::max('id') ?? 0) + 1;
                $code = 'FMR' . str_pad($nextNum, 4, '0', STR_PAD_LEFT);
            }

            $farmerData = [
                'name' => $name,
                'name_hi' => $r['name_hi'] ?? $r['kisan_name'] ?? $r['hindi_name'] ?? null,
                'phone' => $r['phone'] ?? $r['phone_number'] ?? $r['mobile'] ?? null,
                'village' => $r['village'] ?? null,
                'address' => $r['address'] ?? null,
                'vehicle' => $r['vehicle'] ?? null,
                'animal_type' => in_array(strtolower($r['animal_type'] ?? ''), ['cow', 'buffalo', 'mixed']) ? strtolower($r['animal_type']) : 'cow',
                'cow_milk_rate' => is_numeric($r['cow_milk_rate'] ?? null) ? $r['cow_milk_rate'] : null,
                'buffalo_milk_rate' => is_numeric($r['buffalo_milk_rate'] ?? null) ? $r['buffalo_milk_rate'] : null,
                'branch_name' => $r['branch_name'] ?? $r['branch'] ?? null,
                'bank_name' => $r['bank_name'] ?? $r['bank'] ?? null,
                'account_number' => $r['account_number'] ?? $r['account'] ?? null,
                'ifsc_code' => $r['ifsc_code'] ?? $r['ifsc'] ?? null,
                'upi_id' => $r['upi_id'] ?? $r['upi'] ?? null,
                'anamat' => is_numeric($r['anamat'] ?? null) ? $r['anamat'] : 0,
                'building_fund' => is_numeric($r['building_fund'] ?? null) ? $r['building_fund'] : 0,
                'installment' => is_numeric($r['installment'] ?? null) ? $r['installment'] : 0,
                'etc_amount' => is_numeric($r['etc_amount'] ?? null) ? $r['etc_amount'] : 0,
                'grant_amount' => is_numeric($r['grant_amount'] ?? null) ? $r['grant_amount'] : 0,
                'status' => in_array(strtolower($r['status'] ?? ''), ['active', 'inactive', 'blocked']) ? strtolower($r['status']) : 'active',
            ];

            if (!empty($r['route']) || !empty($r['assigned_route'])) {
                $routeName = $r['route'] ?? $r['assigned_route'];
                $routeObj = DeliveryRoute::where('name', 'like', "%{$routeName}%")->first();
                if ($routeObj) $farmerData['route_id'] = $routeObj->id;
            }

            $filteredData = !empty($tableColumns) ? array_intersect_key($farmerData, array_flip($tableColumns)) : $farmerData;

            $existing = Farmer::where('farmer_code', $code)->first();
            if ($existing) {
                $existing->update($filteredData);
                $updated++;
            } else {
                $filteredData['farmer_code'] = $code;
                Farmer::create($filteredData);
                $created++;
            }
        }

        AuditLog::log('Bulk Imported Farmers (API)', 'Farmer', null, ['created' => $created, 'updated' => $updated]);

        return response()->json([
            'success' => true,
            'message' => "Bulk Import Complete: {$created} farmers created, {$updated} updated successfully.",
            'data' => ['created' => $created, 'updated' => $updated],
        ]);
    }

    /**
     * POST /api/v1/procurement/rate-charts/{rate}/set-default
     */
    public function rateChartsSetDefault($rate)
    {
        $rateChart = $this->resolveRateChart($rate);
        if (!$rateChart) {
            return response()->json(['success' => false, 'message' => "Rate Chart not found for ID/Code: '{$rate}'."], 404);
        }

        $category = $rateChart->category ?? 'collection';
        RateChart::where('milk_type', $rateChart->milk_type)
            ->where('category', $category)
            ->where('id', '!=', $rateChart->id)
            ->update(['is_default' => false]);

        $rateChart->update(['is_default' => true]);
        AuditLog::log('Set Default Rate Chart (API)', 'RateChart', $rateChart->id);

        return response()->json([
            'success' => true,
            'message' => "Rate Chart '{$rateChart->name}' is now set as default.",
            'data' => $rateChart->fresh(),
        ]);
    }

    /**
     * GET /api/v1/procurement/rate-charts/{rate}/assigned-farmers
     */
    public function rateChartsAssignedFarmers($rate)
    {
        $rateChart = $this->resolveRateChart($rate);
        if (!$rateChart) {
            return response()->json(['success' => false, 'message' => "Rate Chart not found for ID/Code: '{$rate}'."], 404);
        }

        $farmers = Farmer::where('rate_chart_id', $rateChart->id)->orderBy('farmer_code')->get();
        $centers = Schema::hasColumn('collection_centers', 'rate_chart_id')
            ? CollectionCenter::where('rate_chart_id', $rateChart->id)->orderBy('name')->get()
            : collect();

        return response()->json([
            'success' => true,
            'data' => [
                'rate_chart' => $rateChart,
                'farmers' => $farmers,
                'collection_centers' => $centers,
            ],
        ]);
    }

    /**
     * DELETE /api/v1/procurement/rate-charts/{rate}/unassign/{farmer}
     */
    public function rateChartsUnassignFarmer($rate, $farmerId)
    {
        $rateChart = $this->resolveRateChart($rate);
        $farmer = $this->resolveFarmer($farmerId);
        if (!$rateChart || !$farmer) {
            return response()->json(['success' => false, 'message' => 'Rate chart or farmer not found.'], 404);
        }

        if ((int) $farmer->rate_chart_id === (int) $rateChart->id) {
            $farmer->update(['rate_chart_id' => null]);
            AuditLog::log("Unassigned Farmer {$farmer->name} from Rate Chart {$rateChart->name} (API)", 'RateChart', $rateChart->id);
        }

        return response()->json([
            'success' => true,
            'message' => "Farmer '{$farmer->name}' unassigned from rate chart '{$rateChart->name}'.",
            'data' => ['remaining_count' => Farmer::where('rate_chart_id', $rateChart->id)->count()],
        ]);
    }

    /**
     * GET /api/v1/procurement/rate-charts/sample-template
     */
    public function rateChartsSampleTemplate(Request $request)
    {
        $type = $request->get('format', 'matrix');
        $lines = [];
        if ($type === 'columnar') {
            $lines[] = 'FAT,CLR,RATE';
            for ($fat = 2.0; $fat <= 10.0; $fat += 0.5) {
                for ($clr = 20.0; $clr <= 30.0; $clr += 2.0) {
                    $rate = round(10.0 + (($fat - 2.0) * 9.4) + (($clr - 20.0) * 0.5), 2);
                    $lines[] = number_format($fat, 1) . ',' . number_format($clr, 1) . ',' . number_format($rate, 2);
                }
            }
        } elseif ($type === 'fat_snf') {
            $header = ['FAT/SNF'];
            for ($s = 70; $s <= 100; $s += 5) $header[] = number_format($s / 10.0, 1);
            $lines[] = implode(',', $header);
            for ($f = 20; $f <= 60; $f += 5) {
                $fat = $f / 10.0;
                $row = [number_format($fat, 1)];
                for ($s = 70; $s <= 100; $s += 5) {
                    $snf = $s / 10.0;
                    $row[] = number_format(round(15.0 + (($fat - 2.0) * 8.5) + (($snf - 7.0) * 2.0), 2), 2);
                }
                $lines[] = implode(',', $row);
            }
        } else {
            $header = ['FAT/CLR'];
            for ($c = 20; $c <= 30; $c++) $header[] = number_format($c, 1);
            $lines[] = implode(',', $header);
            for ($f = 20; $f <= 60; $f += 5) {
                $fat = $f / 10.0;
                $row = [number_format($fat, 1)];
                for ($c = 20; $c <= 30; $c++) {
                    $row[] = number_format(round(10.0 + (($fat - 2.0) * 9.4) + (($c - 20.0) * 0.3), 2), 2);
                }
                $lines[] = implode(',', $row);
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'format' => $type,
                'filename' => $type === 'columnar'
                    ? 'rate_chart_columnar_template.csv'
                    : ($type === 'fat_snf' ? 'rate_chart_fat_snf_matrix_template.csv' : 'rate_chart_fat_clr_matrix_template.csv'),
                'csv' => implode("\n", $lines),
            ],
        ]);
    }

    /**
     * POST /api/v1/procurement/rate-charts/import
     */
    public function rateChartsImport(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'required|in:collection,milk_sale,chilling_center',
            'milk_type' => 'required|in:cow,buffalo,mixed',
            'format' => 'required|in:fat_clr,fat_snf,fat_only',
            'file' => 'nullable|file|max:15360',
            'csv_content' => 'nullable|string',
            'is_default' => 'nullable|boolean',
        ]);

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $ext = strtolower($file->getClientOriginalExtension());
            if (!in_array($ext, ['csv', 'txt', 'xlsx'])) {
                return response()->json(['success' => false, 'message' => 'Only CSV and Excel (.xlsx) files are supported.'], 422);
            }
            $rows = $ext === 'xlsx' ? $this->parseXlsxRows($file->getRealPath()) : $this->parseCsvRows($file->getRealPath());
        } elseif (!empty($validated['csv_content'])) {
            $rows = [];
            foreach (preg_split("/\r\n|\n|\r/", trim($validated['csv_content'])) as $line) {
                if (trim($line) === '') continue;
                $rows[] = array_map('trim', str_getcsv($line));
            }
        } else {
            return response()->json(['success' => false, 'message' => 'Please upload a CSV/XLSX file or paste CSV data.'], 422);
        }

        $rows = array_values(array_filter($rows, fn($r) => is_array($r) && count(array_filter($r, fn($v) => $v !== null && $v !== '')) > 0));

        if (count($rows) < 2) {
            return response()->json(['success' => false, 'message' => 'File must contain a header row and at least one data row.'], 422);
        }

        $header = $rows[0];
        $isDefault = $request->boolean('is_default');
        $numNumericCols = 0;
        for ($i = 1; $i < count($header); $i++) {
            if (is_numeric(trim((string) $header[$i]))) $numNumericCols++;
        }
        $isMatrix = ($numNumericCols >= 2);

        $chart = RateChart::create([
            'name' => $validated['name'],
            'category' => $validated['category'],
            'milk_type' => $validated['milk_type'],
            'format' => $validated['format'],
            'type' => 'matrix_slab',
            'calculation_type' => 'matrix',
            'status' => 'active',
            'is_default' => $isDefault,
            'effective_date' => now()->toDateString(),
        ]);

        if ($isDefault) {
            RateChart::where('milk_type', $validated['milk_type'])
                ->where('category', $validated['category'])
                ->where('id', '!=', $chart->id)
                ->update(['is_default' => false]);
        }

        $slabs = [];
        $now = now();
        if ($isMatrix) {
            $secValues = [];
            for ($c = 1; $c < count($header); $c++) {
                $val = trim((string) $header[$c]);
                if (is_numeric($val)) $secValues[$c] = (float) $val;
            }
            for ($r = 1; $r < count($rows); $r++) {
                $row = $rows[$r];
                $fatVal = trim((string) ($row[0] ?? ''));
                if (!is_numeric($fatVal)) continue;
                $fat = (float) $fatVal;
                foreach ($secValues as $colIdx => $secVal) {
                    $rateVal = trim((string) ($row[$colIdx] ?? ''));
                    if ($rateVal === '' || !is_numeric($rateVal)) continue;
                    $slabs[] = [
                        'rate_chart_id' => $chart->id,
                        'fat_from' => $fat, 'fat_to' => $fat,
                        'snf_from' => $secVal, 'snf_to' => $secVal,
                        'rate' => (float) $rateVal,
                        'created_at' => $now, 'updated_at' => $now,
                    ];
                }
            }
        } else {
            $fatIdx = 0; $secIdx = 1; $rateIdx = 2;
            foreach ($header as $i => $h) {
                $low = strtolower(trim((string) $h));
                if (str_contains($low, 'fat')) $fatIdx = $i;
                elseif (str_contains($low, 'clr') || str_contains($low, 'snf')) $secIdx = $i;
                elseif (str_contains($low, 'rate') || str_contains($low, 'price') || str_contains($low, 'amount')) $rateIdx = $i;
            }
            for ($r = 1; $r < count($rows); $r++) {
                $row = $rows[$r];
                if (!isset($row[$rateIdx]) || !is_numeric(trim((string) $row[$rateIdx]))) continue;
                $fat = isset($row[$fatIdx]) && is_numeric(trim((string) $row[$fatIdx])) ? (float) trim((string) $row[$fatIdx]) : 0.0;
                $sec = isset($row[$secIdx]) && is_numeric(trim((string) $row[$secIdx])) ? (float) trim((string) $row[$secIdx]) : 0.0;
                $slabs[] = [
                    'rate_chart_id' => $chart->id,
                    'fat_from' => $fat, 'fat_to' => $fat,
                    'snf_from' => $sec, 'snf_to' => $sec,
                    'rate' => (float) trim((string) $row[$rateIdx]),
                    'created_at' => $now, 'updated_at' => $now,
                ];
            }
        }

        if (empty($slabs)) {
            $chart->delete();
            return response()->json(['success' => false, 'message' => 'No valid rate slab data found in the uploaded file.'], 422);
        }

        foreach (array_chunk($slabs, 500) as $chunk) {
            \App\Models\RateChartSlab::insert($chunk);
        }

        AuditLog::log("Imported Rate Chart {$chart->name} (API)", 'RateChart', $chart->id);

        return response()->json([
            'success' => true,
            'message' => "Rate Chart '{$chart->name}' imported successfully with " . count($slabs) . " slabs.",
            'data' => $chart->loadCount('slabs'),
        ], 201);
    }

    /**
     * GET /api/v1/procurement/settlements/pending-invoices
     */
    public function settlementsPendingInvoices(Request $request)
    {
        $query = FarmerInvoice::with(['farmer', 'farmer.wallet'])
            ->where('status', 'generated')
            ->where('net_payment', '>', 0);

        if ($request->filled('start_date')) {
            $query->whereDate('period_start', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('period_end', '<=', $request->end_date);
        }
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                  ->orWhereHas('farmer', function ($fq) use ($search) {
                      $fq->where('name', 'like', "%{$search}%")
                         ->orWhere('farmer_code', 'like', "%{$search}%")
                         ->orWhere('phone', 'like', "%{$search}%")
                         ->orWhere('village', 'like', "%{$search}%");
                  });
            });
        }

        $totalPendingPayable = (clone $query)->sum('net_payment');
        $pendingCount = (clone $query)->count();
        $invoices = $query->latest('period_end')->latest('id')->paginate((int) $request->get('per_page', 50));

        return response()->json([
            'success' => true,
            'data' => $invoices,
            'summary' => [
                'pending_count' => $pendingCount,
                'total_pending_payable' => round((float) $totalPendingPayable, 2),
                'settled_count' => FarmerSettlement::count(),
            ],
        ]);
    }

    /**
     * POST /api/v1/procurement/settlements/settle-invoices
     */
    public function settlementsSettleInvoices(Request $request)
    {
        $validated = $request->validate([
            'invoice_ids' => 'required|array|min:1',
            'invoice_ids.*' => 'required|integer|exists:farmer_invoices,id',
            'payment_mode' => 'required|in:Cash,UPI,Bank Transfer,Cheque',
            'payment_reference' => 'nullable|string|max:100',
            'settlement_date' => 'nullable|date',
        ]);

        $mode = $validated['payment_mode'];
        $reference = ($mode === 'Cash') ? null : ($validated['payment_reference'] ?? null);
        $settleDate = !empty($validated['settlement_date']) ? Carbon::parse($validated['settlement_date']) : Carbon::now();

        $invoices = FarmerInvoice::with('farmer')
            ->whereIn('id', $validated['invoice_ids'])
            ->where('status', 'generated')
            ->get();

        if ($invoices->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'Selected invoices are already settled or unavailable.'], 422);
        }

        $settledCount = 0;
        $totalPaid = 0.0;
        $created = [];

        DB::transaction(function () use ($invoices, $mode, $reference, $settleDate, &$settledCount, &$totalPaid, &$created) {
            $maxId = FarmerSettlement::max('id') ?? 100;
            foreach ($invoices as $inv) {
                $maxId++;
                $settleNumber = 'SETTLE-' . $maxId;
                $settlement = FarmerSettlement::create([
                    'settlement_number' => $settleNumber,
                    'farmer_id' => $inv->farmer_id,
                    'period_start' => $inv->period_start,
                    'period_end' => $inv->period_end,
                    'total_liters' => $inv->total_quantity,
                    'gross_amount' => $inv->total_amount,
                    'bonus_amount' => $inv->total_credit,
                    'deduction_amount' => max(0, round((float) $inv->total_deduction - (float) $inv->advance_deduction, 2)),
                    'advance_recovered' => (float) $inv->advance_deduction,
                    'net_payable' => $inv->net_payment,
                    'paid_amount' => $inv->net_payment,
                    'payment_mode' => $mode,
                    'payment_reference' => $reference,
                    'status' => 'paid',
                    'settled_by' => Auth::id(),
                    'settled_at' => $settleDate,
                ]);

                $inv->update([
                    'status' => 'settled',
                    'payment_mode' => $mode,
                    'payment_reference' => $reference ?: $settleNumber,
                ]);

                MilkCollection::where('farmer_id', $inv->farmer_id)
                    ->where(function ($q) use ($inv) {
                        $q->where('farmer_invoice_id', $inv->id)
                          ->orWhereBetween('collection_date', [$inv->period_start, $inv->period_end]);
                    })
                    ->update([
                        'payment_status' => 'settled',
                        'farmer_invoice_id' => $inv->id,
                    ]);

                $farmer = $inv->farmer;
                $currentBal = $farmer ? (float) $farmer->current_balance : 0;
                $newBal = max(0, $currentBal - (float) $inv->net_payment);
                if ($farmer) {
                    $farmer->update(['current_balance' => $newBal]);
                }

                FarmerLedger::create([
                    'farmer_id' => $inv->farmer_id,
                    'transaction_date' => $settleDate->toDateString(),
                    'type' => 'debit',
                    'amount' => $inv->net_payment,
                    'balance' => $newBal,
                    'reference_type' => 'settlement',
                    'reference_id' => $settlement->id,
                    'description' => "Invoice #{$inv->invoice_number} Paid via {$mode}" . ($reference ? " (Ref: {$reference})" : ''),
                ]);

                AuditLog::log('Settled Farmer Invoice (API)', 'FarmerSettlement', $settlement->id, [
                    'invoice_number' => $inv->invoice_number,
                    'amount' => $inv->net_payment,
                    'payment_mode' => $mode,
                ]);

                $settledCount++;
                $totalPaid += (float) $inv->net_payment;
                $created[] = $settlement;
            }
        });

        return response()->json([
            'success' => true,
            'message' => "{$settledCount} invoice(s) settled successfully totaling ₹" . number_format($totalPaid, 2) . '.',
            'data' => [
                'settled_count' => $settledCount,
                'total_paid' => round($totalPaid, 2),
                'settlements' => $created,
            ],
        ], 201);
    }

    /**
     * POST /api/v1/procurement/farmer-invoices/{invoice}/add-milk-entry
     */
    public function invoicesAddMilkEntry(Request $request, $invoice)
    {
        $item = $this->resolveInvoice($invoice);
        if (!$item) {
            return response()->json(['success' => false, 'message' => "Farmer invoice not found for ID/Number: '{$invoice}'."], 404);
        }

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
            $entry = \App\Services\FarmerInvoiceService::addMissingMilkEntry($item, $validated, Auth::id());
            return response()->json([
                'success' => true,
                'message' => 'Missing milk collection entry added and invoice updated successfully!',
                'data' => [
                    'entry' => $entry,
                    'invoice' => $item->fresh('farmer'),
                ],
            ], 201);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    private function parseCsvRows(string $filePath): array
    {
        $rows = [];
        if (($handle = fopen($filePath, 'r')) !== false) {
            while (($data = fgetcsv($handle, 3000, ',')) !== false) {
                if (count($data) === 1 && str_contains($data[0], ';')) $data = str_getcsv($data[0], ';');
                elseif (count($data) === 1 && str_contains($data[0], "\t")) $data = str_getcsv($data[0], "\t");
                $rows[] = array_map('trim', $data);
            }
            fclose($handle);
        }
        return $rows;
    }

    private function parseXlsxRows(string $filePath): array
    {
        $rows = [];
        $zip = new \ZipArchive();
        if ($zip->open($filePath) === true) {
            $sharedStrings = [];
            if ($ssXml = $zip->getFromName('xl/sharedStrings.xml')) {
                $xml = simplexml_load_string($ssXml);
                if ($xml && isset($xml->si)) {
                    foreach ($xml->si as $si) {
                        $sharedStrings[] = (string) ($si->t ?? ($si->r ? $si->r->t : ''));
                    }
                }
            }
            if ($sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml')) {
                $xml = simplexml_load_string($sheetXml);
                if ($xml && isset($xml->sheetData->row)) {
                    foreach ($xml->sheetData->row as $r) {
                        $row = [];
                        foreach ($r->c as $c) {
                            $val = (string) $c->v;
                            if ((string) $c['t'] === 's' && isset($sharedStrings[(int) $val])) {
                                $val = $sharedStrings[(int) $val];
                            }
                            $row[] = trim($val);
                        }
                        $rows[] = $row;
                    }
                }
            }
            $zip->close();
        }
        return $rows;
    }
}
