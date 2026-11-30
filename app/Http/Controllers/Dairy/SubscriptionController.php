<?php

namespace App\Http\Controllers\Dairy;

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
     * Display current dairy's subscription details and module status.
     */
    public function index()
    {
        DairySubscription::ensureTablesAndSeed();

        $dairy = Dairy::current() ?? Dairy::find(1);
        if (!$dairy) {
            abort(404, 'Dairy not found.');
        }

        $activeSubscription = $dairy->activeSubscription();
        $modules = SubscriptionModule::where('status', 'active')->orderBy('sort_order')->orderBy('id')->get();
        $subscribedCodes = $activeSubscription ? ($activeSubscription->modules ?? []) : [];
        if (is_string($subscribedCodes)) {
            $subscribedCodes = json_decode($subscribedCodes, true) ?: [];
        }

        // If Dairy #1 has no subscription in DB yet, fallback to all
        if ($dairy->id == 1 && !$activeSubscription) {
            $subscribedCodes = $modules->pluck('code')->toArray();
        }

        $payments = SubscriptionPayment::where('dairy_id', $dairy->id)->latest('payment_date')->take(10)->get();

        $daysRemaining = 0;
        $remainingMonths = 1;
        if ($activeSubscription && $activeSubscription->end_date) {
            $daysRemaining = max(0, Carbon::today()->diffInDays($activeSubscription->end_date, false));
            $remainingMonths = max(1, (int) ceil($daysRemaining / 30));
        } elseif ($dairy->id == 1) {
            $daysRemaining = 365 * 5; // 5 years lifetime
            $remainingMonths = 60;
        }

        $currentMonthlyRate = $modules->whereIn('code', $subscribedCodes)->sum('monthly_price');

        return view('dairy.subscription.index', compact(
            'dairy',
            'activeSubscription',
            'modules',
            'subscribedCodes',
            'payments',
            'daysRemaining',
            'remainingMonths',
            'currentMonthlyRate'
        ));
    }

    /**
     * Self-service subscription / module unlock / plan renewal for dairy
     */
    public function subscribe(Request $request)
    {
        DairySubscription::ensureTablesAndSeed();

        $dairy = Dairy::current();
        if (!$dairy) {
            return back()->with('error', 'डेयरी नहीं मिली। कृपया दोबारा लॉगिन करें।');
        }

        $validated = $request->validate([
            'action_type' => 'required|in:addon,renew,new',
            'modules' => 'nullable|array',
            'modules.*' => 'string',
            'duration_months' => 'nullable|integer|min:1|max:36',
            'payment_method' => 'nullable|string',
            'transaction_id' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        $actionType = $validated['action_type'];
        $activeSub = $dairy->activeSubscription();
        $paymentMethod = $validated['payment_method'] ?? 'online_upi';
        $transactionId = $validated['transaction_id'] ?: ('SUB-PAY-' . time() . '-' . rand(100, 999));
        $durationMonths = (int) ($validated['duration_months'] ?? 1);

        if ($actionType === 'addon') {
            // ==========================================
            // ADDON: ADD NEW MODULES TO CURRENT PLAN
            // Only charge for the newly added modules!
            // ==========================================
            $existingModules = $activeSub ? ($activeSub->modules ?? []) : [];
            if (is_string($existingModules)) {
                $existingModules = json_decode($existingModules, true) ?: [];
            }

            $requestedModules = (array) ($validated['modules'] ?? []);
            $newlyAdded = array_values(array_diff($requestedModules, $existingModules));

            if (empty($newlyAdded)) {
                return back()->with('info', 'कोई नया मॉड्यूल नहीं चुना गया या चयनित मॉड्यूल पहले से सक्रिय हैं।');
            }

            $newlyAddedModules = SubscriptionModule::whereIn('code', $newlyAdded)->get();
            $addonMonthlySum = $newlyAddedModules->sum('monthly_price');

            // Calculate billing duration for the addon (match remaining plan period or requested months)
            if ($activeSub && $activeSub->end_date && Carbon::parse($activeSub->end_date)->isFuture()) {
                $remainingDays = Carbon::today()->diffInDays($activeSub->end_date, false);
                $addonMonths = max(1, (int) ceil($remainingDays / 30));
            } else {
                $addonMonths = $durationMonths;
            }

            $addonTotalAmount = $addonMonthlySum * $addonMonths;
            $allModules = array_values(array_unique(array_merge($existingModules, $newlyAdded)));
            $allModulesList = SubscriptionModule::whereIn('code', $allModules)->get();
            $newMonthlySum = $allModulesList->sum('monthly_price');

            if ($activeSub) {
                $activeSub->modules = $allModules;
                $activeSub->price_per_month = $newMonthlySum;
                $activeSub->total_amount = (float)$activeSub->total_amount + $addonTotalAmount;
                $activeSub->status = 'active';
                if (!$activeSub->end_date || Carbon::parse($activeSub->end_date)->isPast()) {
                    $activeSub->start_date = Carbon::today()->toDateString();
                    $activeSub->end_date = Carbon::today()->addMonths($addonMonths)->toDateString();
                }
                $activeSub->save();

                $dairy->subscription_end_date = $activeSub->end_date;
                $dairy->save();
                $subId = $activeSub->id;
            } else {
                $sub = DairySubscription::create([
                    'dairy_id' => $dairy->id,
                    'plan_name' => 'Custom Dairy Plan (' . count($allModules) . ' Modules)',
                    'modules' => $allModules,
                    'price_per_month' => $newMonthlySum,
                    'total_amount' => $addonTotalAmount,
                    'start_date' => Carbon::today()->toDateString(),
                    'end_date' => Carbon::today()->addMonths($addonMonths)->toDateString(),
                    'status' => 'active',
                    'payment_status' => 'paid',
                    'notes' => 'Self-service Subscription Plan',
                ]);
                $dairy->subscription_end_date = $sub->end_date;
                $dairy->save();
                $subId = $sub->id;
            }

            // Create Payment Invoice
            SubscriptionPayment::create([
                'dairy_id' => $dairy->id,
                'dairy_subscription_id' => $subId,
                'payment_number' => 'PAY-ONL-' . date('Ymd') . '-' . rand(1000, 9999),
                'amount' => $addonTotalAmount,
                'payment_date' => Carbon::today()->toDateString(),
                'payment_method' => $paymentMethod,
                'transaction_id' => $transactionId,
                'status' => 'completed',
                'notes' => 'Self-Service Module Add-on: ' . implode(', ', $newlyAddedModules->pluck('name')->toArray()) . ' (' . $addonMonths . ' Months)',
                'received_by' => auth()->id(),
            ]);

            return back()->with('success', '🎉 बधाई हो! ' . count($newlyAdded) . ' नए मॉड्यूल सफलतापूर्वक सक्रिय हो गए हैं और आपके साइडबार में अनलॉक हो चुके हैं!');

        } elseif ($actionType === 'renew') {
            // ==========================================
            // RENEW: EXTEND VALIDITY OF ACTIVE PLAN
            // ==========================================
            if (!$activeSub) {
                return back()->with('error', 'रिन्यू करने के लिए कोई सक्रिय प्लान नहीं मिला। कृपया नया प्लान चुनें।');
            }

            $currentEnd = ($activeSub->end_date && Carbon::parse($activeSub->end_date)->isFuture())
                ? Carbon::parse($activeSub->end_date)
                : Carbon::today();

            $newEndDate = $currentEnd->copy()->addMonths($durationMonths)->toDateString();
            $monthlyRate = (float) $activeSub->price_per_month;
            if ($monthlyRate <= 0) {
                $modulesList = SubscriptionModule::whereIn('code', $activeSub->modules ?: [])->get();
                $monthlyRate = $modulesList->sum('monthly_price');
                $activeSub->price_per_month = $monthlyRate;
            }

            $renewalTotalAmount = $monthlyRate * $durationMonths;

            $activeSub->end_date = $newEndDate;
            $activeSub->total_amount = (float)$activeSub->total_amount + $renewalTotalAmount;
            $activeSub->status = 'active';
            $activeSub->save();

            $dairy->subscription_end_date = $newEndDate;
            $dairy->save();

            // Create Payment Invoice
            SubscriptionPayment::create([
                'dairy_id' => $dairy->id,
                'dairy_subscription_id' => $activeSub->id,
                'payment_number' => 'PAY-RNW-' . date('Ymd') . '-' . rand(1000, 9999),
                'amount' => $renewalTotalAmount,
                'payment_date' => Carbon::today()->toDateString(),
                'payment_method' => $paymentMethod,
                'transaction_id' => $transactionId,
                'status' => 'completed',
                'notes' => 'Self-Service Plan Renewal till ' . Carbon::parse($newEndDate)->format('d M, Y') . ' (+' . $durationMonths . ' Months)',
                'received_by' => auth()->id(),
            ]);

            return back()->with('success', '🎉 प्लान सफलतापूर्वक ' . Carbon::parse($newEndDate)->format('d M, Y') . ' तक रिन्यू कर दिया गया!');

        } elseif ($actionType === 'new') {
            // ==========================================
            // NEW PLAN SETUP
            // ==========================================
            $requestedModules = (array) ($validated['modules'] ?? []);
            if (empty($requestedModules)) {
                return back()->with('error', 'कृपया कम से कम एक मॉड्यूल चुनें।');
            }

            $modulesList = SubscriptionModule::whereIn('code', $requestedModules)->get();
            $monthlyRate = $modulesList->sum('monthly_price');
            $totalAmount = $monthlyRate * $durationMonths;
            $startDate = Carbon::today()->toDateString();
            $endDate = Carbon::today()->addMonths($durationMonths)->toDateString();

            if ($activeSub) {
                $activeSub->modules = $requestedModules;
                $activeSub->price_per_month = $monthlyRate;
                $activeSub->total_amount = (float)$activeSub->total_amount + $totalAmount;
                $activeSub->start_date = $startDate;
                $activeSub->end_date = $endDate;
                $activeSub->status = 'active';
                $activeSub->save();
                $subId = $activeSub->id;
            } else {
                $sub = DairySubscription::create([
                    'dairy_id' => $dairy->id,
                    'plan_name' => 'Dairy Modular Plan (' . count($requestedModules) . ' Modules)',
                    'modules' => $requestedModules,
                    'price_per_month' => $monthlyRate,
                    'total_amount' => $totalAmount,
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                    'status' => 'active',
                    'payment_status' => 'paid',
                ]);
                $subId = $sub->id;
            }

            $dairy->subscription_end_date = $endDate;
            $dairy->save();

            SubscriptionPayment::create([
                'dairy_id' => $dairy->id,
                'dairy_subscription_id' => $subId,
                'payment_number' => 'PAY-NEW-' . date('Ymd') . '-' . rand(1000, 9999),
                'amount' => $totalAmount,
                'payment_date' => Carbon::today()->toDateString(),
                'payment_method' => $paymentMethod,
                'transaction_id' => $transactionId,
                'status' => 'completed',
                'notes' => 'New Subscription Setup: ' . count($requestedModules) . ' Modules (' . $durationMonths . ' Months)',
                'received_by' => auth()->id(),
            ]);

            return back()->with('success', '🎉 नया सब्सक्रिप्शन प्लान सफलतापूर्वक सक्रिय हो गया है!');
        }

        return back()->with('error', 'अमान्य अनुरोध।');
    }
}
