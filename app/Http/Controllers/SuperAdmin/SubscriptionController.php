<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Dairy;
use App\Models\SubscriptionModule;
use App\Models\DairySubscription;
use App\Models\SubscriptionPayment;
use Carbon\Carbon;

class SubscriptionController extends Controller
{
    /**
     * Display all dairies subscriptions and module catalog.
     */
    public function index(Request $request)
    {
        DairySubscription::ensureTablesAndSeed();

        $modules = SubscriptionModule::where('status', 'active')->orderBy('sort_order')->orderBy('id')->get();
        $dairies = Dairy::with(['subscriptions' => function ($q) {
            $q->latest('id');
        }])->orderBy('id')->get();

        $totalDairies = Dairy::count();
        $activeSubsCount = DairySubscription::where('status', 'active')
            ->whereDate('end_date', '>=', Carbon::today())
            ->distinct('dairy_id')
            ->count('dairy_id');

        $expiringSoonCount = DairySubscription::where('status', 'active')
            ->whereBetween('end_date', [Carbon::today(), Carbon::today()->addDays(15)])
            ->count();

        $totalRevenue = SubscriptionPayment::where('status', 'completed')->sum('amount');

        return view('superadmin.subscriptions.index', compact(
            'modules',
            'dairies',
            'totalDairies',
            'activeSubsCount',
            'expiringSoonCount',
            'totalRevenue'
        ));
    }

    /**
     * Assign, upgrade, or renew modular subscription for a specific dairy.
     */
    public function assign(Request $request, Dairy $dairy)
    {
        $actionType = $request->input('action_type', 'fresh'); // upgrade, renew, fresh

        $validated = $request->validate([
            'action_type' => 'nullable|in:upgrade,renew,fresh',
            'plan_name' => 'required|string|max:255',
            'modules' => 'required|array|min:1',
            'modules.*' => 'string',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'price_per_month' => 'nullable|numeric|min:0',
            'total_amount' => 'nullable|numeric|min:0',
            'payment_status' => 'required|in:paid,pending,partial',
            'payment_method' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        $activeSub = $dairy->activeSubscription();
        $totalAmount = (float) ($validated['total_amount'] ?? 0);
        $paymentMethod = $request->input('payment_method', 'cash');

        if ($actionType === 'upgrade' && $activeSub) {
            // ==========================================
            // UPGRADE MODE: ADD NEW MODULES TO EXISTING PLAN
            // Only charge for the newly added modules!
            // ==========================================
            $existingModules = $activeSub->modules ?? [];
            if (is_string($existingModules)) {
                $existingModules = json_decode($existingModules, true) ?: [];
            }

            // Union of existing and newly selected modules
            $allModules = array_values(array_unique(array_merge($existingModules, $validated['modules'])));
            $newlyAdded = array_values(array_diff($validated['modules'], $existingModules));

            $allModulesList = SubscriptionModule::whereIn('code', $allModules)->get();
            $newMonthlySum = $allModulesList->sum('monthly_price');

            // Update existing subscription with expanded modules
            $activeSub->modules = $allModules;
            $activeSub->price_per_month = $newMonthlySum;
            $activeSub->total_amount = (float)$activeSub->total_amount + $totalAmount;
            
            // If user extended end_date during upgrade
            if (Carbon::parse($validated['end_date'])->greaterThan(Carbon::parse($activeSub->end_date))) {
                $activeSub->end_date = $validated['end_date'];
            }

            $addonNote = !empty($newlyAdded) 
                ? "Added " . count($newlyAdded) . " new module(s): [" . implode(', ', $newlyAdded) . "]" 
                : "Plan modules updated";
            $activeSub->notes = trim(($activeSub->notes ?? '') . "\n" . ($validated['notes'] ? $validated['notes'] . " ({$addonNote})" : $addonNote));
            $activeSub->save();

            $dairy->subscription_end_date = $activeSub->end_date;
            $dairy->save();

            $subscription = $activeSub;

            // Record payment invoice for the newly added modules only
            if ($validated['payment_status'] === 'paid' && $totalAmount > 0) {
                SubscriptionPayment::create([
                    'dairy_id' => $dairy->id,
                    'dairy_subscription_id' => $subscription->id,
                    'payment_number' => 'PAY-ADDON-' . date('Ymd') . '-' . rand(1000, 9999),
                    'amount' => $totalAmount,
                    'payment_date' => Carbon::today()->toDateString(),
                    'payment_method' => $paymentMethod,
                    'transaction_id' => $request->input('transaction_id') ?: ('UPG-' . $subscription->id . '-' . time()),
                    'status' => 'completed',
                    'notes' => 'Module Add-on (अपग्रेड): ' . $addonNote,
                    'received_by' => auth()->id(),
                ]);
            }

            $msg = "डेयरी '{$dairy->name}' में " . count($newlyAdded) . " नए मॉड्यूल सफलतापूर्वक जोड़ दिए गए! कुल सक्रिय मॉड्यूल: " . count($allModules) . "।";
        } elseif ($actionType === 'renew' && $activeSub) {
            // ==========================================
            // RENEW MODE: EXTEND VALIDITY OF ACTIVE PLAN
            // ==========================================
            $activeSub->end_date = $validated['end_date'];
            $activeSub->total_amount = (float)$activeSub->total_amount + $totalAmount;
            $activeSub->status = 'active';
            $activeSub->notes = trim(($activeSub->notes ?? '') . "\nPlan renewed till " . $validated['end_date'] . ($validated['notes'] ? " - " . $validated['notes'] : ''));
            $activeSub->save();

            $dairy->subscription_end_date = $validated['end_date'];
            $dairy->save();

            $subscription = $activeSub;

            // Record renewal payment
            if ($validated['payment_status'] === 'paid' && $totalAmount > 0) {
                SubscriptionPayment::create([
                    'dairy_id' => $dairy->id,
                    'dairy_subscription_id' => $subscription->id,
                    'payment_number' => 'PAY-RNW-' . date('Ymd') . '-' . rand(1000, 9999),
                    'amount' => $totalAmount,
                    'payment_date' => Carbon::today()->toDateString(),
                    'payment_method' => $paymentMethod,
                    'transaction_id' => $request->input('transaction_id') ?: ('RNW-' . $subscription->id . '-' . time()),
                    'status' => 'completed',
                    'notes' => 'Subscription Renewal (वैधता नवीनीकरण): Extended till ' . Carbon::parse($validated['end_date'])->format('d M, Y'),
                    'received_by' => auth()->id(),
                ]);
            }

            $msg = "डेयरी '{$dairy->name}' का प्लान सफलतापूर्वक " . Carbon::parse($validated['end_date'])->format('d M, Y') . " तक रिन्यू कर दिया गया!";
        } else {
            // ==========================================
            // FRESH / NEW PLAN MODE
            // ==========================================
            $modulesList = SubscriptionModule::whereIn('code', $validated['modules'])->get();
            $monthlySum = $modulesList->sum('monthly_price');
            $pricePerMonth = $validated['price_per_month'] ?? $monthlySum;

            $startDate = Carbon::parse($validated['start_date']);
            $endDate = Carbon::parse($validated['end_date']);
            $months = max(1, $startDate->diffInMonths($endDate) ?: 1);

            $calculatedTotal = $totalAmount > 0 ? $totalAmount : ($pricePerMonth * $months);

            // Deactivate previous subscriptions for this dairy
            DairySubscription::where('dairy_id', $dairy->id)->update(['status' => 'inactive']);

            $subscription = DairySubscription::create([
                'dairy_id' => $dairy->id,
                'plan_name' => $validated['plan_name'],
                'modules' => $validated['modules'],
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
                'price_per_month' => $pricePerMonth,
                'total_amount' => $calculatedTotal,
                'payment_status' => $validated['payment_status'],
                'status' => 'active',
                'notes' => $validated['notes'] ?? null,
            ]);

            $dairy->subscription_end_date = $validated['end_date'];
            $dairy->save();

            // Record initial full payment
            if ($validated['payment_status'] === 'paid' && $calculatedTotal > 0) {
                SubscriptionPayment::create([
                    'dairy_id' => $dairy->id,
                    'dairy_subscription_id' => $subscription->id,
                    'payment_number' => 'PAY-' . date('Ymd') . '-' . rand(1000, 9999),
                    'amount' => $calculatedTotal,
                    'payment_date' => Carbon::today()->toDateString(),
                    'payment_method' => $paymentMethod,
                    'transaction_id' => $request->input('transaction_id') ?: ('SUB-' . $subscription->id),
                    'status' => 'completed',
                    'notes' => 'New Subscription Setup: ' . count($validated['modules']) . ' module(s)',
                    'received_by' => auth()->id(),
                ]);
            }

            $msg = "डेयरी '{$dairy->name}' को '{$subscription->plan_name}' (" . count($validated['modules']) . " मॉड्यूल्स) सफलतापूर्वक असाइन किया गया!";
        }

        return redirect()->route('superadmin.subscriptions.index')
            ->with('success', $msg);
    }

    /**
     * Update price or status of a subscription module.
     */
    public function updateModulePrice(Request $request, SubscriptionModule $module)
    {
        $validated = $request->validate([
            'monthly_price' => 'required|numeric|min:0',
            'status' => 'required|in:active,inactive',
        ]);

        $module->update($validated);

        return redirect()->route('superadmin.subscriptions.index')
            ->with('success', "मॉड्यूल '{$module->name}' की दर सफलतापूर्वक ₹{$module->monthly_price}/माह अपडेट की गई!");
    }
}
