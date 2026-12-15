<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\DailyDelivery;
use App\Models\Dairy;
use App\Models\DairySubscription;
use App\Models\Expense;
use App\Models\Farmer;
use App\Models\MilkCollection;
use App\Models\Notification;
use App\Models\PosOrder;
use App\Models\Product;
use App\Models\Subscription;
use App\Models\SubscriptionModule;
use App\Models\SubscriptionPayment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class CoreApiController extends Controller
{
    /**
     * GET /api/v1/dashboard
     * Role-aware Dashboard endpoint matching DashboardController@index.
     */
    public function dashboard(Request $request)
    {
        $user = Auth::user();
        $today = Carbon::today();

        // 1. Farmer Portal Dashboard
        if ($user->isFarmer()) {
            $farmer = Farmer::where('user_id', $user->id)->first();
            $myCollections = $farmer ? MilkCollection::where('farmer_id', $farmer->id)->latest()->take(15)->get() : collect();
            $myLedgers = $farmer ? $farmer->ledgers()->latest()->take(15)->get() : collect();

            return response()->json([
                'success' => true,
                'portal_type' => 'farmer',
                'data' => [
                    'farmer' => $farmer,
                    'recent_collections' => $myCollections,
                    'recent_ledgers' => $myLedgers,
                ],
            ]);
        }

        // 2. Customer Portal Dashboard
        if ($user->isCustomer()) {
            $customer = Customer::where('user_id', $user->id)->first();
            $mySubscriptions = $customer ? Subscription::where('customer_id', $customer->id)->with('product')->get() : collect();
            $todayDelivery = $customer ? DailyDelivery::where('customer_id', $customer->id)->whereDate('delivery_date', $today)->first() : null;
            $myInvoices = $customer ? $customer->invoices()->latest()->take(10)->get() : collect();

            return response()->json([
                'success' => true,
                'portal_type' => 'customer',
                'data' => [
                    'customer' => $customer,
                    'subscriptions' => $mySubscriptions,
                    'today_delivery' => $todayDelivery,
                    'recent_invoices' => $myInvoices,
                ],
            ]);
        }

        // 3. Super Admin Platform Overview (when not impersonating a dairy)
        if ($user->isSuperAdmin() && !$request->header('X-Active-Dairy-Id') && !session()->has('active_dairy_id')) {
            $totalDairies = Dairy::count();
            $activeDairies = Dairy::where('status', 'active')->count();
            $totalFarmers = Farmer::withoutGlobalScope('dairy_scope')->count();
            $todayMilk = MilkCollection::withoutGlobalScope('dairy_scope')->whereDate('collection_date', $today)->sum('quantity_liters');
            $totalRevenue = SubscriptionPayment::where('status', 'completed')->sum('amount');

            return response()->json([
                'success' => true,
                'portal_type' => 'superadmin',
                'data' => [
                    'total_dairies' => $totalDairies,
                    'active_dairies' => $activeDairies,
                    'total_farmers' => $totalFarmers,
                    'today_milk_liters' => round((float) $todayMilk, 2),
                    'subscription_revenue' => round((float) $totalRevenue, 2),
                ],
            ]);
        }

        // 4. Dairy Operations Dashboard
        $todayCollections = MilkCollection::whereDate('collection_date', $today)->get();
        $todayCollectionLiters = round((float) $todayCollections->sum('quantity_liters'), 2);
        $todayCollectionAmount = round((float) $todayCollections->sum('net_amount'), 2);
        $todayMorningLiters = round((float) $todayCollections->where('shift', 'morning')->sum('quantity_liters'), 2);
        $todayEveningLiters = round((float) $todayCollections->where('shift', 'evening')->sum('quantity_liters'), 2);
        $todayFarmerCount = $todayCollections->pluck('farmer_id')->unique()->count();

        $todayDeliveries = DailyDelivery::whereDate('delivery_date', $today)->get();
        $deliveryTotal = $todayDeliveries->count();
        $deliveryCompleted = $todayDeliveries->where('status', 'delivered')->count();
        $deliveryPending = $todayDeliveries->where('status', 'pending')->count();
        $deliverySkipped = $todayDeliveries->where('status', 'skipped')->count();

        $todaySales = round((float) PosOrder::whereDate('created_at', $today)->sum('grand_total'), 2);
        $todayExpenses = round((float) Expense::whereDate('expense_date', $today)->sum('amount'), 2);

        $totalCustomers = Customer::where('status', 'active')->count();
        $totalFarmers = Farmer::where('status', 'active')->count();
        $customerDues = round((float) Customer::sum('current_balance'), 2);
        $farmerPayable = round((float) Farmer::sum('current_balance'), 2);

        $totalProducts = Product::count();
        $inStockProducts = Product::where('in_stock', true)->count();
        $outOfStockProducts = Product::where('in_stock', false)->count();

        $recentCollections = MilkCollection::with(['farmer', 'collectionCenter'])->latest()->take(6)->get();
        $recentDeliveries = DailyDelivery::with(['customer', 'product', 'deliveryBoy'])->latest()->take(6)->get();
        $lowStockProducts = Product::where('current_stock', '<=', 5)->take(10)->get();

        return response()->json([
            'success' => true,
            'portal_type' => $user->role === 'delivery_boy' ? 'delivery_boy' : 'dairy_admin',
            'data' => [
                'kpis' => [
                    'today_collection_liters' => $todayCollectionLiters,
                    'today_collection_amount' => $todayCollectionAmount,
                    'today_morning_liters' => $todayMorningLiters,
                    'today_evening_liters' => $todayEveningLiters,
                    'today_farmer_count' => $todayFarmerCount,
                    'delivery_total' => $deliveryTotal,
                    'delivery_completed' => $deliveryCompleted,
                    'delivery_pending' => $deliveryPending,
                    'delivery_skipped' => $deliverySkipped,
                    'today_sales' => $todaySales,
                    'today_expenses' => $todayExpenses,
                    'total_customers' => $totalCustomers,
                    'total_farmers' => $totalFarmers,
                    'customer_dues' => $customerDues,
                    'farmer_payable' => $farmerPayable,
                    'total_products' => $totalProducts,
                    'in_stock_products' => $inStockProducts,
                    'out_of_stock_products' => $outOfStockProducts,
                ],
                'recent_collections' => $recentCollections,
                'recent_deliveries' => $recentDeliveries,
                'low_stock_products' => $lowStockProducts,
            ],
        ]);
    }

    /**
     * GET /api/v1/notifications
     */
    public function notifications(Request $request)
    {
        if (!Schema::hasTable('notifications')) {
            return response()->json([
                'success' => true,
                'total_count' => 0,
                'unread_count' => 0,
                'critical_unread_count' => 0,
                'archived_count' => 0,
                'sections' => Notification::sections(),
                'section_counts' => ['all' => 0],
                'pagination' => [
                    'current_page' => 1,
                    'last_page' => 1,
                    'per_page' => 25,
                    'total' => 0,
                    'from' => 0,
                    'to' => 0,
                ],
                'data' => [],
            ]);
        }

        if (!Notification::hasInboxColumns()) {
            Notification::ensureNotificationTable();
        }

        $sections = Notification::sections();
        $activeSection = (string) $request->get('section', 'all');
        $viewFilter = (string) $request->get('view', 'active'); // active, unread, critical, archived, all
        $actionFilter = (string) $request->get('action_type', '');
        $search = trim((string) $request->get('search', ''));

        $baseQuery = Notification::forCurrentDairy();

        $totalCount = (clone $baseQuery)->where('is_archived', false)->count();
        $unreadCount = (clone $baseQuery)->where('is_archived', false)->where('is_read', false)->count();
        $criticalUnreadCount = (clone $baseQuery)->where('is_archived', false)->where('is_read', false)->where('is_critical', true)->count();
        $archivedCount = (clone $baseQuery)->where('is_archived', true)->count();

        $sectionCountsRaw = (clone $baseQuery)
            ->when($viewFilter === 'archived', fn ($q) => $q->where('is_archived', true), fn ($q) => $q->where('is_archived', false))
            ->selectRaw('module, COUNT(*) as cnt')
            ->groupBy('module')
            ->pluck('cnt', 'module')
            ->toArray();

        $sectionCounts = ['all' => (int) array_sum($sectionCountsRaw)];
        foreach (array_keys($sections) as $key) {
            if ($key !== 'all') {
                $sectionCounts[$key] = (int) ($sectionCountsRaw[$key] ?? 0);
            }
        }

        $query = Notification::forCurrentDairy()->latest('id');

        if ($viewFilter === 'archived') {
            $query->where('is_archived', true);
        } else {
            $query->where('is_archived', false);
            if ($viewFilter === 'unread') {
                $query->where('is_read', false);
            } elseif ($viewFilter === 'critical') {
                $query->where(function ($q) {
                    $q->where('is_critical', true)->orWhere('action_type', 'deleted');
                });
            }
        }

        if ($activeSection !== 'all' && array_key_exists($activeSection, $sections)) {
            $query->where('module', $activeSection);
        }

        if ($actionFilter !== '') {
            $query->where('action_type', $actionFilter);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('message', 'like', "%{$search}%")
                    ->orWhere('ref_code', 'like', "%{$search}%")
                    ->orWhere('actor_name', 'like', "%{$search}%");
            });
        }

        $perPage = min(500, max(10, (int) $request->get('per_page', 25)));
        $paginator = $query->paginate($perPage);

        $items = collect($paginator->items())->map(function (Notification $item) {
            $arr = $item->toArray();
            $arr['created_at_human'] = $item->created_at ? $item->created_at->diffForHumans() : 'Just now';
            $arr['ref_code'] = $item->ref_code ?: ('NTF-' . str_pad((string) $item->id, 5, '0', STR_PAD_LEFT));
            return $arr;
        })->values();

        return response()->json([
            'success' => true,
            'total_count' => $totalCount,
            'unread_count' => $unreadCount,
            'critical_unread_count' => $criticalUnreadCount,
            'archived_count' => $archivedCount,
            'sections' => $sections,
            'section_counts' => $sectionCounts,
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem() ?? 0,
                'to' => $paginator->lastItem() ?? 0,
            ],
            'data' => $items,
        ]);
    }

    /**
     * POST /api/v1/notifications/mark-all-read
     */
    public function markAllNotificationsRead()
    {
        if (Schema::hasTable('notifications')) {
            Notification::forCurrentDairy()
                ->where('is_archived', false)
                ->where('is_read', false)
                ->update([
                    'is_read' => true,
                    'status' => 'read',
                    'read_at' => now(),
                ]);
        }

        return response()->json(['success' => true, 'message' => 'All notifications marked as read.']);
    }

    /**
     * POST /api/v1/notifications/{id}/read
     */
    public function markNotificationRead($id)
    {
        if (Schema::hasTable('notifications')) {
            if ($id === 'all') {
                return $this->markAllNotificationsRead();
            }
            $notification = Notification::forCurrentDairy()->findOrFail($id);
            $notification->update([
                'is_read' => true,
                'status' => 'read',
                'read_at' => now(),
            ]);
        }

        return response()->json(['success' => true, 'message' => 'Notification marked as read.']);
    }

    /**
     * POST /api/v1/notifications/{id}/unread
     */
    public function markNotificationUnread($id)
    {
        if (Schema::hasTable('notifications')) {
            $notification = Notification::forCurrentDairy()->findOrFail($id);
            $notification->update([
                'is_read' => false,
                'status' => 'unread',
                'read_at' => null,
            ]);
        }

        return response()->json(['success' => true, 'message' => 'Notification marked as unread.']);
    }

    /**
     * POST /api/v1/notifications/{id}/archive
     */
    public function archiveNotification($id)
    {
        if (Schema::hasTable('notifications')) {
            $notification = Notification::forCurrentDairy()->findOrFail($id);
            $notification->update([
                'is_archived' => true,
                'is_read' => true,
                'status' => 'read',
                'read_at' => $notification->read_at ?? now(),
            ]);
        }

        return response()->json(['success' => true, 'message' => 'Notification archived.']);
    }

    /**
     * POST /api/v1/notifications/{id}/unarchive
     */
    public function unarchiveNotification($id)
    {
        if (Schema::hasTable('notifications')) {
            $notification = Notification::forCurrentDairy()->findOrFail($id);
            $notification->update([
                'is_archived' => false,
            ]);
        }

        return response()->json(['success' => true, 'message' => 'Notification restored to inbox.']);
    }

    /**
     * GET /api/v1/my-subscription
     */
    public function mySubscription()
    {
        DairySubscription::ensureTablesAndSeed();

        $dairy = Dairy::current() ?? Dairy::find(1);
        if (!$dairy) {
            return response()->json(['success' => false, 'message' => 'Dairy not found.'], 404);
        }

        $activeSubscription = $dairy->activeSubscription();
        $modules = SubscriptionModule::where('status', 'active')->orderBy('sort_order')->orderBy('id')->get();
        $subscribedCodes = $activeSubscription ? ($activeSubscription->modules ?? []) : [];
        if (is_string($subscribedCodes)) {
            $subscribedCodes = json_decode($subscribedCodes, true) ?: [];
        }
        if ($dairy->id == 1 && !$activeSubscription) {
            $subscribedCodes = $modules->pluck('code')->toArray();
        }

        $payments = SubscriptionPayment::where('dairy_id', $dairy->id)->latest('payment_date')->take(15)->get();

        $daysRemaining = 0;
        $remainingMonths = 1;
        if ($activeSubscription && $activeSubscription->end_date) {
            $daysRemaining = max(0, Carbon::today()->diffInDays($activeSubscription->end_date, false));
            $remainingMonths = max(1, (int) ceil($daysRemaining / 30));
        } elseif ($dairy->id == 1) {
            $daysRemaining = 365 * 5;
            $remainingMonths = 60;
        }

        $currentMonthlyRate = (float) $modules->whereIn('code', $subscribedCodes)->sum('monthly_price');

        return response()->json([
            'success' => true,
            'data' => [
                'dairy' => $dairy,
                'active_subscription' => $activeSubscription,
                'modules' => $modules,
                'subscribed_codes' => array_values($subscribedCodes),
                'payments' => $payments,
                'days_remaining' => $daysRemaining,
                'remaining_months' => $remainingMonths,
                'current_monthly_rate' => $currentMonthlyRate,
            ],
        ]);
    }

    /**
     * POST /api/v1/my-subscription/subscribe
     */
    public function subscribe(Request $request)
    {
        DairySubscription::ensureTablesAndSeed();

        $dairy = Dairy::current();
        if (!$dairy) {
            return response()->json(['success' => false, 'message' => 'Active dairy not found.'], 404);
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
            $existingModules = $activeSub ? ($activeSub->modules ?? []) : [];
            if (is_string($existingModules)) {
                $existingModules = json_decode($existingModules, true) ?: [];
            }

            $selectedNew = $validated['modules'] ?? [];
            $newlyAdded = array_values(array_diff($selectedNew, $existingModules));
            if (empty($newlyAdded)) {
                return response()->json(['success' => false, 'message' => 'Please select at least one new module to add.'], 422);
            }

            $allModules = array_values(array_unique(array_merge($existingModules, $newlyAdded)));
            $newMonthlySum = (float) SubscriptionModule::whereIn('code', $allModules)->sum('monthly_price');
            $addedMonthlyPrice = (float) SubscriptionModule::whereIn('code', $newlyAdded)->sum('monthly_price');

            $daysLeft = $activeSub ? max(1, Carbon::today()->diffInDays($activeSub->end_date, false)) : 30;
            $monthsToPay = max(1, (int) ceil($daysLeft / 30));
            $addonAmount = round($addedMonthlyPrice * $monthsToPay, 2);

            if ($activeSub) {
                $activeSub->modules = $allModules;
                $activeSub->price_per_month = $newMonthlySum;
                $activeSub->total_amount = (float) $activeSub->total_amount + $addonAmount;
                $activeSub->save();
                $sub = $activeSub;
            } else {
                $sub = DairySubscription::create([
                    'dairy_id' => $dairy->id,
                    'plan_name' => 'Custom Add-on Plan',
                    'modules' => $allModules,
                    'start_date' => Carbon::today()->toDateString(),
                    'end_date' => Carbon::today()->addMonths($durationMonths)->toDateString(),
                    'price_per_month' => $newMonthlySum,
                    'total_amount' => $addonAmount,
                    'payment_status' => 'paid',
                    'status' => 'active',
                ]);
            }

            SubscriptionPayment::create([
                'dairy_id' => $dairy->id,
                'dairy_subscription_id' => $sub->id,
                'payment_number' => 'PAY-' . strtoupper(substr(uniqid(), -6)),
                'amount' => $addonAmount,
                'payment_date' => Carbon::today()->toDateString(),
                'payment_method' => $paymentMethod,
                'transaction_id' => $transactionId,
                'status' => 'completed',
                'notes' => 'Add-on Modules: ' . implode(', ', $newlyAdded),
            ]);

            AuditLog::log('Subscription Add-on Purchased (API)', 'DairySubscription', $sub->id);

            return response()->json([
                'success' => true,
                'message' => 'New modules activated successfully!',
                'data' => $sub->fresh(),
            ]);
        }

        // Renew or New
        $selectedModules = !empty($validated['modules'])
            ? $validated['modules']
            : ($activeSub ? ($activeSub->modules ?? []) : SubscriptionModule::where('status', 'active')->pluck('code')->toArray());

        $monthlyRate = (float) SubscriptionModule::whereIn('code', $selectedModules)->sum('monthly_price');
        $totalPayable = round($monthlyRate * $durationMonths, 2);

        $startDate = ($actionType === 'renew' && $activeSub && Carbon::parse($activeSub->end_date)->isFuture())
            ? Carbon::parse($activeSub->end_date)
            : Carbon::today();
        $endDate = (clone $startDate)->addMonths($durationMonths);

        if ($activeSub) {
            $activeSub->update(['status' => 'expired']);
        }

        $sub = DairySubscription::create([
            'dairy_id' => $dairy->id,
            'plan_name' => $actionType === 'renew' ? 'Plan Renewal' : 'Custom Enterprise Plan',
            'modules' => $selectedModules,
            'start_date' => $startDate->toDateString(),
            'end_date' => $endDate->toDateString(),
            'price_per_month' => $monthlyRate,
            'total_amount' => $totalPayable,
            'payment_status' => 'paid',
            'status' => 'active',
            'notes' => $validated['notes'] ?? null,
        ]);

        $dairy->update(['subscription_end_date' => $endDate->toDateString()]);

        SubscriptionPayment::create([
            'dairy_id' => $dairy->id,
            'dairy_subscription_id' => $sub->id,
            'payment_number' => 'PAY-' . strtoupper(substr(uniqid(), -6)),
            'amount' => $totalPayable,
            'payment_date' => Carbon::today()->toDateString(),
            'payment_method' => $paymentMethod,
            'transaction_id' => $transactionId,
            'status' => 'completed',
            'notes' => "{$durationMonths} Month(s) Subscription",
        ]);

        AuditLog::log('Subscription Activated/Renewed (API)', 'DairySubscription', $sub->id);

        return response()->json([
            'success' => true,
            'message' => 'Subscription activated successfully!',
            'data' => $sub,
        ]);
    }
}
