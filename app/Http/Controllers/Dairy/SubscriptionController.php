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
        $modules = SubscriptionModule::where('status', 'active')->orderBy('id')->get();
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
        if ($activeSubscription && $activeSubscription->end_date) {
            $daysRemaining = max(0, Carbon::today()->diffInDays($activeSubscription->end_date, false));
        } elseif ($dairy->id == 1) {
            $daysRemaining = 365 * 5; // 5 years lifetime
        }

        return view('dairy.subscription.index', compact(
            'dairy',
            'activeSubscription',
            'modules',
            'subscribedCodes',
            'payments',
            'daysRemaining'
        ));
    }
}
