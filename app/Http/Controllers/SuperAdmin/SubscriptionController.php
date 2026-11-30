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

        $modules = SubscriptionModule::where('status', 'active')->orderBy('id')->get();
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
     * Assign or update modular subscription for a specific dairy.
     */
    public function assign(Request $request, Dairy $dairy)
    {
        $validated = $request->validate([
            'plan_name' => 'required|string|max:255',
            'modules' => 'required|array|min:1',
            'modules.*' => 'string',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'price_per_month' => 'nullable|numeric|min:0',
            'total_amount' => 'nullable|numeric|min:0',
            'payment_status' => 'required|in:paid,pending,partial',
            'notes' => 'nullable|string',
        ]);

        // Calculate total amount if not explicitly given
        $modulesList = SubscriptionModule::whereIn('code', $validated['modules'])->get();
        $monthlySum = $modulesList->sum('monthly_price');
        $pricePerMonth = $validated['price_per_month'] ?? $monthlySum;

        $startDate = Carbon::parse($validated['start_date']);
        $endDate = Carbon::parse($validated['end_date']);
        $months = max(1, $startDate->diffInMonths($endDate) ?: 1);

        $totalAmount = $validated['total_amount'] ?? ($pricePerMonth * $months);

        // Deactivate previous active subscriptions for this dairy
        DairySubscription::where('dairy_id', $dairy->id)->update(['status' => 'inactive']);

        $subscription = DairySubscription::create([
            'dairy_id' => $dairy->id,
            'plan_name' => $validated['plan_name'],
            'modules' => $validated['modules'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'price_per_month' => $pricePerMonth,
            'total_amount' => $totalAmount,
            'payment_status' => $validated['payment_status'],
            'status' => 'active',
            'notes' => $validated['notes'] ?? null,
        ]);

        // Update subscription_end_date on dairy
        $dairy->subscription_end_date = $validated['end_date'];
        $dairy->save();

        // If payment status is marked as paid, automatically create a payment record
        if ($validated['payment_status'] === 'paid' && $totalAmount > 0) {
            SubscriptionPayment::create([
                'dairy_id' => $dairy->id,
                'dairy_subscription_id' => $subscription->id,
                'payment_number' => 'PAY-' . date('Ymd') . '-' . rand(1000, 9999),
                'amount' => $totalAmount,
                'payment_date' => Carbon::today()->toDateString(),
                'payment_method' => $request->input('payment_method', 'cash'),
                'transaction_id' => $request->input('transaction_id') ?: ('SUB-' . $subscription->id),
                'status' => 'completed',
                'notes' => 'Automatic payment entry on subscription assignment',
                'received_by' => auth()->id(),
            ]);
        }

        return redirect()->route('superadmin.subscriptions.index')
            ->with('success', "डेयरी '{$dairy->name}' को '{$subscription->plan_name}' (" . count($validated['modules']) . " मॉड्यूल्स) सफलतापूर्वक असाइन किया गया!");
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
