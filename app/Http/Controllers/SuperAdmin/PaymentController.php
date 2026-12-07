<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\SubscriptionPayment;
use App\Models\DairySubscription;
use App\Models\Dairy;
use Carbon\Carbon;

class PaymentController extends Controller
{
    /**
     * Display a listing of all subscription payments from all dairies.
     */
    public function index(Request $request)
    {
        DairySubscription::ensureTablesAndSeed();

        $search = $request->query('search');
        $dairyId = $request->query('dairy_id');
        $method = $request->query('method');
        $status = $request->query('status');

        $query = SubscriptionPayment::with(['dairy', 'subscription', 'receiver'])->latest('payment_date');

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('payment_number', 'like', "%{$search}%")
                  ->orWhere('transaction_id', 'like', "%{$search}%")
                  ->orWhereHas('dairy', function ($dq) use ($search) {
                      $dq->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%");
                  });
            });
        }

        if (!empty($dairyId)) {
            $query->where('dairy_id', $dairyId);
        }

        if (!empty($method)) {
            $query->where('payment_method', $method);
        }

        if (!empty($status)) {
            $query->where('status', $status);
        }

        $payments = $query->paginate(min(500, max(10, (int) request('per_page', 25))))->withQueryString();
        $dairies = Dairy::orderBy('name')->get();

        // Financial Statistics
        $totalCollected = SubscriptionPayment::where('status', 'completed')->sum('amount');
        $thisMonthCollected = SubscriptionPayment::where('status', 'completed')
            ->whereMonth('payment_date', Carbon::now()->month)
            ->whereYear('payment_date', Carbon::now()->year)
            ->sum('amount');

        $totalTransactions = SubscriptionPayment::count();
        $pendingPayments = SubscriptionPayment::where('status', 'pending')->count();

        return view('superadmin.payments.index', compact(
            'payments',
            'dairies',
            'search',
            'dairyId',
            'method',
            'status',
            'totalCollected',
            'thisMonthCollected',
            'totalTransactions',
            'pendingPayments'
        ));
    }

    /**
     * Record a new subscription payment from a dairy.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'dairy_id' => 'required|exists:dairies,id',
            'amount' => 'required|numeric|min:0.01',
            'payment_date' => 'required|date',
            'payment_method' => 'required|in:cash,upi,bank_transfer,cheque,online',
            'transaction_id' => 'nullable|string|max:100',
            'status' => 'required|in:completed,pending,failed',
            'notes' => 'nullable|string',
        ]);

        $latestSub = DairySubscription::where('dairy_id', $validated['dairy_id'])->latest('id')->first();

        $paymentNumber = 'PAY-' . date('Ymd') . '-' . rand(1000, 9999);

        SubscriptionPayment::create([
            'dairy_id' => $validated['dairy_id'],
            'dairy_subscription_id' => $latestSub?->id,
            'payment_number' => $paymentNumber,
            'amount' => $validated['amount'],
            'payment_date' => $validated['payment_date'],
            'payment_method' => $validated['payment_method'],
            'transaction_id' => $validated['transaction_id'] ?? null,
            'status' => $validated['status'],
            'notes' => $validated['notes'] ?? null,
            'received_by' => auth()->id(),
        ]);

        return redirect()->route('superadmin.payments.index')
            ->with('success', "भुगतान रसीद #{$paymentNumber} (₹" . number_format($validated['amount'], 2) . ") सफलतापूर्वक दर्ज की गई!");
    }

    /**
     * Delete a payment record.
     */
    public function destroy(SubscriptionPayment $payment)
    {
        $num = $payment->payment_number;
        $payment->delete();

        return redirect()->route('superadmin.payments.index')
            ->with('success', "भुगतान रिकॉर्ड #{$num} हटा दिया गया।");
    }
}
