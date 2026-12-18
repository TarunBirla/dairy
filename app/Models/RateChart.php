<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToDairy;

class RateChart extends Model
{
    use HasFactory, BelongsToDairy;

    protected $fillable = [
        'dairy_id',
        'name',
        'category',
        'milk_type',
        'shift',
        'format',
        'type',
        'calculation_type',
        'starting_amount',
        'fixed_rate',
        'base_rate',
        'fat_steps',
        'snf_steps',
        'fat_rules',
        'snf_rules',
        'min_fat',
        'max_fat',
        'min_snf',
        'max_snf',
        'fat_factor',
        'snf_factor',
        'effective_date',
        'is_default',
        'status',
    ];

    protected $casts = [
        'is_default' => 'boolean',
        'effective_date' => 'date',
        'starting_amount' => 'decimal:2',
        'fixed_rate' => 'decimal:2',
        'base_rate' => 'decimal:2',
        'min_fat' => 'decimal:2',
        'max_fat' => 'decimal:2',
        'min_snf' => 'decimal:2',
        'max_snf' => 'decimal:2',
        'fat_factor' => 'decimal:2',
        'snf_factor' => 'decimal:2',
        'fat_steps' => 'array',
        'snf_steps' => 'array',
        'fat_rules' => 'array',
        'snf_rules' => 'array',
    ];

    public function slabs()
    {
        return $this->hasMany(RateChartSlab::class);
    }

    public function farmers()
    {
        return $this->hasMany(Farmer::class);
    }

    public function collections()
    {
        return $this->hasMany(MilkCollection::class);
    }

    public function collectionCenters()
    {
        return $this->hasMany(CollectionCenter::class);
    }

    public function corrections()
    {
        return $this->hasMany(RateCorrection::class);
    }

    /**
     * Get the configured [min, max] Fat Range for this Rate Chart.
     * Uses Matrix Slabs -> Fat Steps -> min_fat/max_fat columns.
     */
    public function getFatRange(): array
    {
        if (($this->calculation_type === 'matrix' || $this->type === 'matrix_slab') && $this->slabs()->exists()) {
            $min = (float) $this->slabs()->min('fat_from');
            $max = (float) $this->slabs()->max('fat_to');
            return ['min' => round($min, 2), 'max' => round($max, 2)];
        }

        $fatSteps = is_array($this->fat_steps) ? $this->fat_steps : (json_decode($this->fat_steps ?? '[]', true) ?: []);
        if (!empty($fatSteps)) {
            $mins = [];
            $maxs = [];
            foreach ($fatSteps as $step) {
                $from = (float) ($step['from'] ?? $step['step'] ?? 0);
                $to = isset($step['to']) && $step['to'] !== '' && (float) $step['to'] > 0
                    ? (float) $step['to']
                    : ((float) $this->max_fat > 0 ? (float) $this->max_fat : $from);
                $mins[] = $from;
                $maxs[] = max($from, $to);
            }
            if (!empty($mins)) {
                return ['min' => round(min($mins), 2), 'max' => round(max($maxs), 2)];
            }
        }

        $min = (float) ($this->min_fat ?? 0);
        $max = (float) ($this->max_fat ?? 0);
        if ($max <= 0) {
            $max = 15.0;
        }
        return ['min' => round($min, 2), 'max' => round($max, 2)];
    }

    /**
     * Check whether a given Fat % is supported by this Rate Chart's configured Fat Range.
     */
    public function supportsFat(float $fat): bool
    {
        if ($fat <= 0) {
            return false;
        }
        $eps = 0.0001;

        if (($this->calculation_type === 'matrix' || $this->type === 'matrix_slab') && $this->slabs()->exists()) {
            return $this->slabs()
                ->where('fat_from', '<=', $fat + $eps)
                ->where('fat_to', '>=', $fat - $eps)
                ->exists();
        }

        $fatSteps = is_array($this->fat_steps) ? $this->fat_steps : (json_decode($this->fat_steps ?? '[]', true) ?: []);
        if (!empty($fatSteps)) {
            $sorted = collect($fatSteps)->sortBy(fn($s) => (float) ($s['from'] ?? $s['step'] ?? 0))->values()->all();
            $count = count($sorted);
            for ($i = 0; $i < $count; $i++) {
                $from = (float) ($sorted[$i]['from'] ?? $sorted[$i]['step'] ?? 0);
                if (isset($sorted[$i]['to']) && $sorted[$i]['to'] !== '' && (float) $sorted[$i]['to'] > 0) {
                    $to = (float) $sorted[$i]['to'];
                } elseif ($i + 1 < $count) {
                    $nextFrom = (float) ($sorted[$i + 1]['from'] ?? $sorted[$i + 1]['step'] ?? 0);
                    $to = max($from, $nextFrom);
                } else {
                    $to = ((float) $this->max_fat > 0) ? (float) $this->max_fat : 15.0;
                }
                if ($fat >= ($from - $eps) && $fat <= ($to + $eps)) {
                    return true;
                }
            }
            return false;
        }

        $range = $this->getFatRange();
        return $fat >= ($range['min'] - $eps) && $fat <= ($range['max'] + $eps);
    }

    /**
     * Validate whether given FAT / SNF / CLR values fall within this chart's configured range.
     * Returns an error message string if out of range, or null if valid.
     */
    public function validateInputRange(float $fat = 0, float $snf = 0, float $clr = 0): ?string
    {
        if ($this->format === 'fixed_rate' || $this->calculation_type === 'flat') {
            return null;
        }

        $fatSteps = is_array($this->fat_steps) ? $this->fat_steps : (json_decode($this->fat_steps ?? '[]', true) ?: []);
        $snfSteps = is_array($this->snf_steps) ? $this->snf_steps : (json_decode($this->snf_steps ?? '[]', true) ?: []);

        // 1. Validate FAT range
        if ($fat > 0 && $this->format !== 'clr_only') {
            $minFat = (float) ($this->min_fat ?? 0);
            $maxFat = (float) ($this->max_fat ?? 0);
            if (($minFat <= 0 || $maxFat <= 0) && !empty($fatSteps)) {
                $froms = array_map(fn($s) => (float) ($s['from'] ?? $s['step'] ?? 0), $fatSteps);
                $tos = array_map(fn($s) => (float) ($s['to'] ?? 999), $fatSteps);
                $minFat = $minFat > 0 ? $minFat : min($froms);
                $maxFat = $maxFat > 0 ? $maxFat : max($tos);
            }
            if ($maxFat > 0 && ($fat < $minFat || $fat > $maxFat)) {
                return "FAT {$fat}% out of range ({$minFat} - {$maxFat}%)";
            }
        }

        // 2. Validate CLR / SNF range
        $firstSnfFrom = !empty($snfSteps) ? (float) ($snfSteps[0]['from'] ?? $snfSteps[0]['step'] ?? 0) : 0;
        $usesClr = ($this->format === 'fat_clr' || $this->format === 'clr_only' || $firstSnfFrom >= 15);

        if ($usesClr && $clr > 0 && !empty($snfSteps)) {
            $froms = array_map(fn($s) => (float) ($s['from'] ?? $s['step'] ?? 0), $snfSteps);
            $tos = array_map(fn($s) => (float) ($s['to'] ?? 999), $snfSteps);
            $minClr = min($froms);
            $maxClr = max($tos);
            if ($maxClr > 0 && ($clr < $minClr || $clr > $maxClr)) {
                return "CLR {$clr} out of range ({$minClr} - {$maxClr})";
            }
        } elseif (!$usesClr && $snf > 0 && $this->format !== 'fat_only') {
            $minSnf = (float) ($this->min_snf ?? 0);
            $maxSnf = (float) ($this->max_snf ?? 0);
            if (($minSnf <= 0 || $maxSnf <= 0) && !empty($snfSteps)) {
                $froms = array_map(fn($s) => (float) ($s['from'] ?? $s['step'] ?? 0), $snfSteps);
                $tos = array_map(fn($s) => (float) ($s['to'] ?? 999), $snfSteps);
                $minSnf = $minSnf > 0 ? $minSnf : min($froms);
                $maxSnf = $maxSnf > 0 ? $maxSnf : max($tos);
            }
            if ($maxSnf > 0 && ($snf < $minSnf || $snf > $maxSnf)) {
                return "SNF {$snf}% out of range ({$minSnf} - {$maxSnf}%)";
            }
        }

        return null;
    }

    public function calculateRate(float $fat = 0, float $snf = 0, float $clr = 0, ?string $collectionType = null): float
    {
        // Auto-derive SNF or CLR when one is provided and the other is 0
        if ($snf <= 0 && $clr > 0 && $fat > 0) {
            $snf = round(($clr / 4.0) + (0.21 * $fat) + 0.36, 2);
        } elseif ($clr <= 0 && $snf > 0 && $fat > 0) {
            $clr = round(($snf - (0.21 * $fat) - 0.36) * 4.0, 2);
        }

        // 1. Fixed Rate format or Liter Only collection mode
        if ($this->format === 'fixed_rate' || $this->calculation_type === 'flat' || $collectionType === 'Liter Only') {
            $fixed = (float) ($this->fixed_rate > 0 ? $this->fixed_rate : ($this->starting_amount > 0 ? $this->starting_amount : $this->base_rate));
            return round($fixed > 0 ? $fixed : 40.0, 2);
        }

        // 2. Matrix Slab logic
        if ($this->calculation_type === 'matrix' || $this->type === 'matrix_slab') {
            $slabQuery = $this->slabs();
            if ($fat > 0) {
                $slabQuery->where('fat_from', '<=', $fat)->where('fat_to', '>=', $fat);
            }
            if ($snf > 0 && $collectionType !== 'FAT only') {
                $slabQuery->where('snf_from', '<=', $snf)->where('snf_to', '>=', $snf);
            }
            $slab = $slabQuery->first();

            if ($slab) {
                return round((float) $slab->rate, 2);
            }
        }

        // 3. Step/Incremental or Formula logic
        $fatSteps = is_array($this->fat_steps) ? $this->fat_steps : (json_decode($this->fat_steps ?? '[]', true) ?: []);
        $snfSteps = is_array($this->snf_steps) ? $this->snf_steps : (json_decode($this->snf_steps ?? '[]', true) ?: []);
        $fatRules = is_array($this->fat_rules) ? $this->fat_rules : (json_decode($this->fat_rules ?? '[]', true) ?: []);
        $snfRules = is_array($this->snf_rules) ? $this->snf_rules : (json_decode($this->snf_rules ?? '[]', true) ?: []);

        // Determine whether secondary steps/rules use CLR or SNF
        $firstSnfFrom = !empty($snfSteps) ? (float) ($snfSteps[0]['from'] ?? $snfSteps[0]['step'] ?? 0) : 0;
        $usesClrForSecondary = ($this->format === 'fat_clr' || $this->format === 'clr_only' || $firstSnfFrom >= 15 || in_array($collectionType, ['FAT + CLR', 'CLR only']));
        $secondaryVal = $usesClrForSecondary ? ($clr > 0 ? $clr : $snf) : ($snf > 0 ? $snf : $clr);

        // Determine if only FAT or only CLR is active based on collection setting
        $isFatOnlyMode = ($collectionType === 'FAT only' || $this->format === 'fat_only');
        $isClrOnlyMode = ($collectionType === 'CLR only' || $this->format === 'clr_only');

        $rate = 0.0;
        if ($this->type === 'rate_per_kg') {
            $fatRate = 0.0;
            if (!$isClrOnlyMode && !empty($fatSteps) && $fat > 0) {
                $matchedFat = false;
                foreach ($fatSteps as $step) {
                    $from = (float) ($step['from'] ?? $step['step'] ?? 0);
                    $to = (float) ($step['to'] ?? 999);
                    if ($fat >= $from && $fat <= $to) {
                        $amt = (float) ($step['amount'] ?? 0);
                        $fatRate = $amt / 100.0;
                        $matchedFat = true;
                        break;
                    }
                }
                if (!$matchedFat) {
                    return 0.0;
                }
            }

            $secondaryRate = 0.0;
            if (!$isFatOnlyMode && $secondaryVal > 0) {
                $stepsToSearch = !empty($snfSteps) ? $snfSteps : ($isClrOnlyMode ? $fatSteps : []);
                if (!empty($stepsToSearch)) {
                    $matchedSec = false;
                    foreach ($stepsToSearch as $step) {
                        $from = (float) ($step['from'] ?? $step['step'] ?? 0);
                        $to = (float) ($step['to'] ?? 999);
                        if ($secondaryVal >= $from && $secondaryVal <= $to) {
                            $amt = (float) ($step['amount'] ?? 0);
                            $secondaryRate = $amt / 100.0;
                            $matchedSec = true;
                            break;
                        }
                    }
                    if (!$matchedSec) {
                        return 0.0;
                    }
                }
            }

            if ($isClrOnlyMode) {
                $rate = $clr * $secondaryRate;
            } elseif ($isFatOnlyMode) {
                $rate = $fat * $fatRate;
            } else {
                $rate = ($fat * $fatRate) + ($secondaryVal * $secondaryRate);
            }
        } elseif (!empty($fatSteps) || !empty($snfSteps)) {
            $rate = (float) ($this->starting_amount > 0 ? $this->starting_amount : $this->base_rate);

            if (!$isClrOnlyMode && $fat > 0 && !empty($fatSteps)) {
                $sortedFat = collect($fatSteps)->sortBy(fn($s) => (float) ($s['from'] ?? $s['step'] ?? 0))->values()->all();
                $baseFat = (float) ($sortedFat[0]['from'] ?? $sortedFat[0]['step'] ?? 0);
                if ($fat >= $baseFat) {
                    for ($i = 0; $i < count($sortedFat); $i++) {
                        $cur = (float) ($sortedFat[$i]['from'] ?? $sortedFat[$i]['step'] ?? 0);
                        $slabEnd = INF;
                        if (!empty($sortedFat[$i]['to'])) {
                            $slabEnd = (float) $sortedFat[$i]['to'];
                        } elseif ($i + 1 < count($sortedFat)) {
                            $slabEnd = (float) ($sortedFat[$i + 1]['from'] ?? $sortedFat[$i + 1]['step'] ?? 0);
                        }
                        if ($i + 1 < count($sortedFat)) {
                            $nextFrom = (float) ($sortedFat[$i + 1]['from'] ?? $sortedFat[$i + 1]['step'] ?? 0);
                            $slabEnd = min($slabEnd, $nextFrom);
                        }

                        if ($fat > $cur) {
                            $diff = min($fat, $slabEnd) - $cur;
                            if ($diff > 0) {
                                $pts = round($diff / 0.1);
                                $amt = (float) ($sortedFat[$i]['amount'] ?? 0);
                                $rate += $pts * $amt;
                            }
                        }
                    }
                }
            }

            if (!$isFatOnlyMode && $secondaryVal > 0) {
                $stepsToSearch = !empty($snfSteps) ? $snfSteps : ($isClrOnlyMode ? $fatSteps : []);
                if (!empty($stepsToSearch)) {
                    $secStepSize = $usesClrForSecondary ? 1.0 : 0.1;
                    $sortedSec = collect($stepsToSearch)->sortBy(fn($s) => (float) ($s['from'] ?? $s['step'] ?? 0))->values()->all();
                    $baseSec = (float) ($sortedSec[0]['from'] ?? $sortedSec[0]['step'] ?? 0);
                    if ($secondaryVal >= $baseSec) {
                        for ($i = 0; $i < count($sortedSec); $i++) {
                            $cur = (float) ($sortedSec[$i]['from'] ?? $sortedSec[$i]['step'] ?? 0);
                            $slabEnd = INF;
                            if (!empty($sortedSec[$i]['to'])) {
                                $slabEnd = (float) $sortedSec[$i]['to'];
                            } elseif ($i + 1 < count($sortedSec)) {
                                $slabEnd = (float) ($sortedSec[$i + 1]['from'] ?? $sortedSec[$i + 1]['step'] ?? 0);
                            }
                            if ($i + 1 < count($sortedSec)) {
                                $nextFrom = (float) ($sortedSec[$i + 1]['from'] ?? $sortedSec[$i + 1]['step'] ?? 0);
                                $slabEnd = min($slabEnd, $nextFrom);
                            }

                            if ($secondaryVal > $cur) {
                                $diff = min($secondaryVal, $slabEnd) - $cur;
                                if ($diff > 0) {
                                    $pts = round($diff / $secStepSize);
                                    $amt = (float) ($sortedSec[$i]['amount'] ?? 0);
                                    $rate += $pts * $amt;
                                }
                            }
                        }
                    }
                }
            }
        } else {
            // Standard Indian Dairy Formula fallback
            $fatFactor = (float) ($this->fat_factor ?: 6.5);
            $snfFactor = (float) ($this->snf_factor ?: 4.2);

            if ($isClrOnlyMode) {
                $rate = $clr * 1.45;
            } elseif ($isFatOnlyMode) {
                // If SNF is not used in FAT only mode, scale by base_rate/min_fat if available or fatFactor
                if ($this->base_rate > 0 && $this->min_fat > 0) {
                    $rate = ($fat / (float) $this->min_fat) * (float) $this->base_rate;
                } else {
                    $rate = $fat * ($fatFactor > 7 ? $fatFactor : 10.0);
                }
            } elseif ($collectionType === 'FAT + CLR' && $snf <= 0) {
                $derivedSnf = ($clr > 0 && $fat > 0) ? (($clr / 4.0) + (0.21 * $fat) + 0.36) : 8.5;
                $rate = ($fat * $fatFactor) + ($derivedSnf * $snfFactor);
            } else {
                $rate = ($fat * $fatFactor) + ($snf * $snfFactor);
            }
        }

        // Apply FAT Bonus / Penalty
        if (!$isClrOnlyMode && !empty($fatRules) && $fat > 0) {
            foreach ($fatRules as $rule) {
                $from = (float) ($rule['from'] ?? 0);
                $to = (float) ($rule['to'] ?? 999);
                $amt = (float) ($rule['amount'] ?? 0);
                if ($fat >= $from && $fat <= $to) {
                    if (($rule['type'] ?? 'bonus') === 'penalty') {
                        $rate -= $amt;
                    } else {
                        $rate += $amt;
                    }
                }
            }
        }

        // Apply SNF / CLR Bonus / Penalty
        if (!$isFatOnlyMode && !empty($snfRules) && $secondaryVal > 0) {
            foreach ($snfRules as $rule) {
                $from = (float) ($rule['from'] ?? 0);
                $to = (float) ($rule['to'] ?? 999);
                $amt = (float) ($rule['amount'] ?? 0);
                if ($secondaryVal >= $from && $secondaryVal <= $to) {
                    if (($rule['type'] ?? 'bonus') === 'penalty') {
                        $rate -= $amt;
                    } else {
                        $rate += $amt;
                    }
                }
            }
        }

        return max(0.00, round($rate, 2));
    }
}
