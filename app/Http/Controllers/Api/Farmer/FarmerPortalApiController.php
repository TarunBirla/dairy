<?php

namespace App\Http\Controllers\Api\Farmer;

use App\Models\AuditLog;
use App\Models\Farmer;
use App\Models\MilkCollection;
use App\Models\Notification;
use App\Models\RateChart;
use App\Models\RateCorrection;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\FarmerAccountingService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FarmerPortalApiController extends BaseFarmerApiController
{
    /**
     * GET /api/v1/farmer/dashboard
     */
    public function dashboard(Request $request)
    {
        $farmer = $this->resolveAuthenticatedFarmer($request);
        $today = Carbon::today();
        $todayStr = $today->toDateString();

        $todayCollections = MilkCollection::withoutGlobalScope('dairy_scope')
            ->where('farmer_id', $farmer->id)
            ->whereDate('collection_date', $todayStr)
            ->orderBy('id', 'desc')
            ->get();

        $morningCols = $todayCollections->where('shift', 'morning');
        $eveningCols = $todayCollections->where('shift', 'evening');

        $financialSummary = FarmerAccountingService::getFinancialSummary($farmer);

        // Last 7 days pouring trend
        $weekStart = $today->copy()->subDays(6)->toDateString();
        $weekCollections = MilkCollection::withoutGlobalScope('dairy_scope')
            ->where('farmer_id', $farmer->id)
            ->whereBetween('collection_date', [$weekStart, $todayStr])
            ->orderBy('collection_date', 'asc')
            ->get()
            ->groupBy(fn ($c) => Carbon::parse($c->collection_date)->toDateString());

        $weeklyTrend = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = $today->copy()->subDays($i)->toDateString();
            $dayRows = $weekCollections->get($d, collect());
            $weeklyTrend[] = [
                'date' => $d,
                'liters' => round((float) $dayRows->sum('quantity_liters'), 2),
                'amount' => round((float) $dayRows->sum('net_amount'), 2),
                'avg_fat' => $dayRows->count() > 0 ? round((float) $dayRows->avg('fat'), 2) : 0.0,
            ];
        }

        $unreadNotifications = 0;
        if (Schema::hasTable('notifications')) {
            $unreadNotifications = Notification::withoutGlobalScope('dairy_scope')
                ->where('user_id', $request->user()->id)
                ->where('is_read', false)
                ->where('is_archived', false)
                ->count();
        }

        return response()->json([
            'success' => true,
            'data' => [
                'farmer' => $this->formatFarmerProfile($farmer),
                'financial_summary' => $financialSummary,
                'today' => [
                    'date' => $todayStr,
                    'total_liters' => round((float) $todayCollections->sum('quantity_liters'), 2),
                    'total_amount' => round((float) $todayCollections->sum('net_amount'), 2),
                    'morning' => [
                        'liters' => round((float) $morningCols->sum('quantity_liters'), 2),
                        'amount' => round((float) $morningCols->sum('net_amount'), 2),
                        'avg_fat' => $morningCols->count() > 0 ? round((float) $morningCols->avg('fat'), 2) : 0.0,
                        'avg_snf' => $morningCols->count() > 0 ? round((float) $morningCols->avg('snf'), 2) : 0.0,
                        'avg_clr' => $morningCols->whereNotNull('clr')->count() > 0 ? round((float) $morningCols->whereNotNull('clr')->avg('clr'), 2) : null,
                    ],
                    'evening' => [
                        'liters' => round((float) $eveningCols->sum('quantity_liters'), 2),
                        'amount' => round((float) $eveningCols->sum('net_amount'), 2),
                        'avg_fat' => $eveningCols->count() > 0 ? round((float) $eveningCols->avg('fat'), 2) : 0.0,
                        'avg_snf' => $eveningCols->count() > 0 ? round((float) $eveningCols->avg('snf'), 2) : 0.0,
                        'avg_clr' => $eveningCols->whereNotNull('clr')->count() > 0 ? round((float) $eveningCols->whereNotNull('clr')->avg('clr'), 2) : null,
                    ],
                    'entries' => $todayCollections->values(),
                ],
                'weekly_trend' => $weeklyTrend,
                'unread_notifications' => $unreadNotifications,
            ],
        ]);
    }

    /**
     * GET /api/v1/farmer/profile
     */
    public function profile(Request $request)
    {
        $farmer = $this->resolveAuthenticatedFarmer($request);

        return response()->json([
            'success' => true,
            'data' => $this->formatFarmerProfile($farmer),
        ]);
    }

    /**
     * POST /api/v1/farmer/profile
     * Update farmer's own name, Hindi name, mobile number, and profile photo.
     */
    public function updateProfile(Request $request)
    {
        $farmer = $this->resolveAuthenticatedFarmer($request);
        $user = $request->user();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'name_hi' => 'nullable|string|max:255',
            'phone' => 'required|string|max:30',
            'photo' => 'nullable|image|max:3072',
        ]);

        $phone = trim($validated['phone']);
        $normalized = $this->normalizePhone($phone);

        // Ensure mobile number is not used by another user
        $conflictUser = User::where('id', '!=', $user->id)
            ->where(function ($q) use ($phone, $normalized) {
                $q->where('phone', $phone);
                if (strlen($normalized) === 10) {
                    $q->orWhere('phone', $normalized)
                      ->orWhere('phone', '+91' . $normalized)
                      ->orWhere('phone', 'like', "%{$normalized}");
                }
            })
            ->first();

        if ($conflictUser) {
            return response()->json([
                'success' => false,
                'message' => 'This mobile number is already registered with another account.',
            ], 422);
        }

        if ($request->hasFile('photo')) {
            if (!empty($farmer->photo) && Storage::disk('public')->exists($farmer->photo)) {
                Storage::disk('public')->delete($farmer->photo);
            }
            $farmer->photo = $request->file('photo')->store('farmers', 'public');
        }

        $farmer->name = trim($validated['name']);
        $farmer->name_hi = isset($validated['name_hi']) ? trim((string) $validated['name_hi']) : $farmer->name_hi;
        $farmer->phone = $phone;
        $farmer->save();

        $user->name = $farmer->name;
        $user->phone = $phone;
        $user->save();

        AuditLog::log('Farmer Profile Updated', 'Farmer', $farmer->id, [
            'farmer_code' => $farmer->farmer_code,
            'phone' => $phone,
        ]);

        $farmer->refresh();

        return response()->json([
            'success' => true,
            'message' => 'Profile updated successfully.',
            'data' => $this->formatFarmerProfile($farmer),
        ]);
    }

    /**
     * POST /api/v1/farmer/profile/bank-update-request
     * Submit a bank/UPI update request to Dairy Admin via SupportTicket.
     */
    public function requestBankUpdate(Request $request)
    {
        $farmer = $this->resolveAuthenticatedFarmer($request);

        $validated = $request->validate([
            'bank_name' => 'nullable|string|max:255',
            'branch_name' => 'nullable|string|max:255',
            'account_number' => 'nullable|string|max:60',
            'ifsc_code' => 'nullable|string|max:30',
            'upi_id' => 'nullable|string|max:100',
            'remarks' => 'nullable|string|max:500',
        ]);

        if (
            empty($validated['bank_name']) &&
            empty($validated['account_number']) &&
            empty($validated['upi_id'])
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Please provide at least Bank Account or UPI details to update.',
            ], 422);
        }

        $ticketNumber = 'TKT-BNK-' . now()->format('ymd') . '-' . strtoupper(Str::random(4));
        $details = collect([
            'Bank Name' => $validated['bank_name'] ?? '-',
            'Branch' => $validated['branch_name'] ?? '-',
            'Account No' => $validated['account_number'] ?? '-',
            'IFSC' => $validated['ifsc_code'] ?? '-',
            'UPI ID' => $validated['upi_id'] ?? '-',
            'Remarks' => $validated['remarks'] ?? '-',
        ])->map(fn ($v, $k) => "{$k}: {$v}")->implode("\n");

        $ticket = SupportTicket::withoutGlobalScope('dairy_scope')->create([
            'dairy_id' => $farmer->dairy_id,
            'ticket_number' => $ticketNumber,
            'farmer_id' => $farmer->id,
            'category' => 'bank_update',
            'subject' => "Bank / UPI Update Request ({$farmer->farmer_code})",
            'description' => $details,
            'priority' => 'medium',
            'status' => 'open',
        ]);

        if (Schema::hasTable('notifications')) {
            Notification::withoutGlobalScope('dairy_scope')->create([
                'dairy_id' => $farmer->dairy_id,
                'title' => "Bank Update Request: {$farmer->name}",
                'message' => "{$farmer->name} ({$farmer->farmer_code}) requested a Bank/UPI update ({$ticketNumber}).",
                'channel' => 'web',
                'type' => 'info',
                'module' => 'procurement',
                'action_type' => 'request',
                'model_type' => 'SupportTicket',
                'model_id' => $ticket->id,
                'ref_code' => $ticketNumber,
                'actor_name' => $farmer->name,
                'actor_id' => $request->user()->id,
                'status' => 'sent',
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Bank/UPI update request submitted to your dairy admin.',
            'data' => $ticket,
        ], 201);
    }

    /**
     * GET /api/v1/farmer/collections
     */
    public function collections(Request $request)
    {
        $farmer = $this->resolveAuthenticatedFarmer($request);

        $query = MilkCollection::withoutGlobalScope('dairy_scope')
            ->with(['collectionCenter:id,name,code'])
            ->where('farmer_id', $farmer->id);

        if ($request->filled('start_date')) {
            $query->whereDate('collection_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('collection_date', '<=', $request->end_date);
        }
        if ($request->filled('shift') && in_array($request->shift, ['morning', 'evening'])) {
            $query->where('shift', $request->shift);
        }
        if ($request->filled('milk_type')) {
            $query->where('milk_type', strtolower($request->milk_type));
        }
        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }

        $summaryQuery = clone $query;
        $totals = [
            'count' => (int) $summaryQuery->count(),
            'total_liters' => round((float) $summaryQuery->sum('quantity_liters'), 2),
            'avg_fat' => round((float) ($summaryQuery->avg('fat') ?? 0), 2),
            'avg_snf' => round((float) ($summaryQuery->avg('snf') ?? 0), 2),
            'gross_amount' => round((float) $summaryQuery->sum('gross_amount'), 2),
            'bonus' => round((float) $summaryQuery->sum('bonus'), 2),
            'deduction' => round((float) $summaryQuery->sum('deduction'), 2),
            'net_amount' => round((float) $summaryQuery->sum('net_amount'), 2),
        ];

        $perPage = min(max((int) $request->input('per_page', 30), 1), 100);
        $collections = $query->orderBy('collection_date', 'desc')
            ->orderBy('id', 'desc')
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'summary' => $totals,
            'data' => $collections,
        ]);
    }

    /**
     * GET /api/v1/farmer/collections/{id}/slip
     */
    public function collectionSlip(Request $request, int $id)
    {
        $farmer = $this->resolveAuthenticatedFarmer($request);

        $collection = MilkCollection::withoutGlobalScope('dairy_scope')
            ->with(['collectionCenter', 'rateChart'])
            ->where('farmer_id', $farmer->id)
            ->find($id);

        if (!$collection) {
            return response()->json([
                'success' => false,
                'message' => 'Milk collection receipt not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'collection' => $collection,
                'farmer' => $this->formatFarmerProfile($farmer),
            ],
        ]);
    }

    /**
     * Resolve the active RateChart for a farmer & milk type.
     */
    protected function resolveFarmerRateChart(Farmer $farmer, string $milkType = 'cow'): ?RateChart
    {
        if ($farmer->rate_chart_id) {
            $chart = RateChart::withoutGlobalScope('dairy_scope')->with('slabs')->find($farmer->rate_chart_id);
            if ($chart && $chart->status === 'active') {
                return $chart;
            }
        }

        if ($farmer->collectionCenter && $farmer->collectionCenter->rate_chart_id) {
            $chart = RateChart::withoutGlobalScope('dairy_scope')->with('slabs')->find($farmer->collectionCenter->rate_chart_id);
            if ($chart && $chart->status === 'active') {
                return $chart;
            }
        }

        return RateChart::withoutGlobalScope('dairy_scope')
            ->with('slabs')
            ->where('dairy_id', $farmer->dairy_id)
            ->where('status', 'active')
            ->whereIn('category', ['collection', 'Collection'])
            ->where(function ($q) use ($milkType) {
                $q->where('milk_type', $milkType)
                  ->orWhere('milk_type', 'both')
                  ->orWhere('milk_type', 'mix');
            })
            ->orderByDesc('is_default')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * GET /api/v1/farmer/rate-chart
     */
    public function rateChart(Request $request)
    {
        $farmer = $this->resolveAuthenticatedFarmer($request);
        $milkType = strtolower($request->input('milk_type', $farmer->animal_type === 'buffalo' ? 'buffalo' : 'cow'));

        $cowChart = $this->resolveFarmerRateChart($farmer, 'cow');
        $buffaloChart = $this->resolveFarmerRateChart($farmer, 'buffalo');

        $recentCorrections = [];
        if (Schema::hasTable('rate_corrections')) {
            $chartIds = collect([$cowChart?->id, $buffaloChart?->id])->filter()->unique()->values();
            if ($chartIds->isNotEmpty()) {
                $recentCorrections = RateCorrection::whereIn('rate_chart_id', $chartIds)
                    ->latest()
                    ->take(5)
                    ->get();
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'pricing_type' => $farmer->pricing_type,
                'cow_milk_rate' => (float) ($farmer->cow_milk_rate ?? 0),
                'buffalo_milk_rate' => (float) ($farmer->buffalo_milk_rate ?? 0),
                'custom_rate_override' => $farmer->custom_rate_override !== null ? (float) $farmer->custom_rate_override : null,
                'requested_milk_type' => $milkType,
                'charts' => [
                    'cow' => $cowChart,
                    'buffalo' => $buffaloChart,
                ],
                'recent_corrections' => $recentCorrections,
            ],
        ]);
    }

    /**
     * POST /api/v1/farmer/calculate-rate
     */
    public function calculateRate(Request $request)
    {
        $farmer = $this->resolveAuthenticatedFarmer($request);

        $validated = $request->validate([
            'milk_type' => 'required|in:cow,buffalo,mix,mixed',
            'fat' => 'required|numeric|min:0|max:15',
            'snf' => 'nullable|numeric|min:0|max:15',
            'clr' => 'nullable|numeric|min:0|max:45',
            'quantity_liters' => 'nullable|numeric|min:0.1|max:5000',
        ]);

        $milkType = $validated['milk_type'] === 'mixed' ? 'mix' : $validated['milk_type'];
        $fat = (float) $validated['fat'];
        $snf = $validated['snf'] ?? null;
        $clr = $validated['clr'] ?? null;

        if ($snf === null && $clr !== null) {
            $snf = round(($clr / 4.0) + (0.21 * $fat) + 0.36, 2);
        } elseif ($clr === null && $snf !== null) {
            $clr = round(($snf - (0.21 * $fat) - 0.36) * 4.0, 2);
        }

        $snf = (float) ($snf ?? 8.5);
        $clr = (float) ($clr ?? 28.0);
        $qty = (float) ($validated['quantity_liters'] ?? 1.0);

        $rateSource = 'rate_chart';
        $rate = 0.0;
        $chartName = null;

        if ($farmer->pricing_type === 'fixed_rate') {
            $rateSource = 'farmer_fixed_rate';
            $rate = $milkType === 'buffalo'
                ? (float) ($farmer->buffalo_milk_rate ?? $farmer->cow_milk_rate ?? 0)
                : (float) ($farmer->cow_milk_rate ?? 0);
        } elseif (($farmer->custom_rate_override ?? 0) > 0) {
            $rateSource = 'custom_override';
            $rate = (float) $farmer->custom_rate_override;
        } else {
            $chart = $this->resolveFarmerRateChart($farmer, $milkType);
            if ($chart) {
                $chartName = $chart->name;
                $rate = (float) $chart->calculateRate($fat, $snf, $clr, $milkType);
            }
        }

        $rate = round($rate, 2);
        $gross = round($rate * $qty, 2);

        return response()->json([
            'success' => true,
            'data' => [
                'milk_type' => $milkType,
                'fat' => $fat,
                'snf' => $snf,
                'clr' => $clr,
                'quantity_liters' => $qty,
                'rate_per_liter' => $rate,
                'estimated_amount' => $gross,
                'rate_source' => $rateSource,
                'rate_chart_name' => $chartName,
            ],
        ]);
    }
}
