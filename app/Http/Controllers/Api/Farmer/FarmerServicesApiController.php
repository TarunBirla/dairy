<?php

namespace App\Http\Controllers\Api\Farmer;

use App\Models\FarmerEmergencyFund;
use App\Models\Notification;
use App\Models\Product;
use App\Models\ProductSale;
use App\Models\SupportTicket;
use App\Models\TicketReply;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class FarmerServicesApiController extends BaseFarmerApiController
{
    /**
     * GET /api/v1/farmer/products
     * List active dairy products / cattle feed available for farmers.
     */
    public function products(Request $request)
    {
        $farmer = $this->resolveAuthenticatedFarmer($request);

        $query = Product::withoutGlobalScope('dairy_scope')
            ->with('category:id,name')
            ->where('dairy_id', $farmer->dairy_id)
            ->where('status', 'active');

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('code', 'like', "%{$s}%");
            });
        }

        $products = $query->orderBy('name')->get();

        return response()->json([
            'success' => true,
            'data' => $products,
        ]);
    }

    /**
     * GET /api/v1/farmer/product-sales
     */
    public function productSales(Request $request)
    {
        $farmer = $this->resolveAuthenticatedFarmer($request);

        $sales = ProductSale::withoutGlobalScope('dairy_scope')
            ->with('product:id,name,unit,pack_size')
            ->where(function ($q) use ($farmer) {
                $q->where('farmer_id', $farmer->id);
                if (!empty($farmer->farmer_code)) {
                    $q->orWhere(function ($sub) use ($farmer) {
                        $sub->where('dairy_id', $farmer->dairy_id)
                            ->where('farmer_code', $farmer->farmer_code);
                    });
                }
            })
            ->orderByDesc('sale_date')
            ->orderByDesc('id')
            ->paginate(30);

        return response()->json([
            'success' => true,
            'data' => $sales,
        ]);
    }

    /**
     * POST /api/v1/farmer/product-orders
     * Submit a cattle feed / product order request to the dairy admin.
     */
    public function storeProductOrder(Request $request)
    {
        $farmer = $this->resolveAuthenticatedFarmer($request);

        $validated = $request->validate([
            'product_id' => 'required|integer|exists:products,id',
            'quantity' => 'required|numeric|min:0.5|max:1000',
            'notes' => 'nullable|string|max:500',
        ]);

        $product = Product::withoutGlobalScope('dairy_scope')
            ->where('dairy_id', $farmer->dairy_id)
            ->find($validated['product_id']);

        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Product not found in your dairy.',
            ], 404);
        }

        $qty = (float) $validated['quantity'];
        $estimatedTotal = round($qty * (float) $product->price, 2);
        $ticketNumber = 'ORD-FEED-' . now()->format('ymd') . '-' . strtoupper(Str::random(4));

        $ticket = SupportTicket::withoutGlobalScope('dairy_scope')->create([
            'dairy_id' => $farmer->dairy_id,
            'ticket_number' => $ticketNumber,
            'farmer_id' => $farmer->id,
            'category' => 'product_order',
            'subject' => "Feed/Product Order: {$product->name} x {$qty} {$product->unit}",
            'description' => "Product: {$product->name} ({$product->code})\nQuantity: {$qty} {$product->unit}\nUnit Price: ₹{$product->price}\nEstimated Total: ₹{$estimatedTotal}\nNotes: " . ($validated['notes'] ?? '-'),
            'priority' => 'medium',
            'status' => 'open',
        ]);

        if (Schema::hasTable('notifications')) {
            Notification::withoutGlobalScope('dairy_scope')->create([
                'dairy_id' => $farmer->dairy_id,
                'title' => "New Feed Order: {$farmer->name}",
                'message' => "{$farmer->name} ({$farmer->farmer_code}) requested {$qty} {$product->unit} of {$product->name}.",
                'channel' => 'web',
                'type' => 'info',
                'module' => 'products',
                'action_type' => 'order',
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
            'message' => 'Product order request submitted successfully.',
            'data' => $ticket,
        ], 201);
    }

    /**
     * GET /api/v1/farmer/emergency-requests
     */
    public function emergencyRequests(Request $request)
    {
        $farmer = $this->resolveAuthenticatedFarmer($request);

        $requests = FarmerEmergencyFund::withoutGlobalScope('dairy_scope')
            ->where('farmer_id', $farmer->id)
            ->orderByDesc('request_date')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $requests,
        ]);
    }

    /**
     * POST /api/v1/farmer/emergency-requests
     */
    public function storeEmergencyRequest(Request $request)
    {
        $farmer = $this->resolveAuthenticatedFarmer($request);

        $validated = $request->validate([
            'amount' => 'required|numeric|min:100|max:500000',
            'reason' => 'required|string|max:500',
            'payment_mode' => 'nullable|string|in:Cash,Bank Transfer,UPI',
        ]);

        $requestNo = 'EMG-' . now()->format('ymd') . '-' . strtoupper(Str::random(4));

        $fund = FarmerEmergencyFund::withoutGlobalScope('dairy_scope')->create([
            'dairy_id' => $farmer->dairy_id,
            'farmer_id' => $farmer->id,
            'request_no' => $requestNo,
            'request_date' => now()->toDateString(),
            'amount' => round((float) $validated['amount'], 2),
            'reason' => $validated['reason'],
            'status' => 'pending',
            'recovered_amount' => 0,
            'payment_mode' => $validated['payment_mode'] ?? 'Cash',
        ]);

        if (Schema::hasTable('notifications')) {
            Notification::withoutGlobalScope('dairy_scope')->create([
                'dairy_id' => $farmer->dairy_id,
                'title' => "Emergency Fund Request: {$farmer->name}",
                'message' => "{$farmer->name} ({$farmer->farmer_code}) requested ₹{$fund->amount} emergency fund ({$requestNo}).",
                'channel' => 'web',
                'type' => 'warning',
                'module' => 'procurement',
                'action_type' => 'request',
                'model_type' => 'FarmerEmergencyFund',
                'model_id' => $fund->id,
                'ref_code' => $requestNo,
                'actor_name' => $farmer->name,
                'actor_id' => $request->user()->id,
                'status' => 'sent',
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Emergency fund request submitted for approval.',
            'data' => $fund,
        ], 201);
    }

    /**
     * GET /api/v1/farmer/support
     */
    public function supportIndex(Request $request)
    {
        $farmer = $this->resolveAuthenticatedFarmer($request);

        $tickets = SupportTicket::withoutGlobalScope('dairy_scope')
            ->where('farmer_id', $farmer->id)
            ->orderByDesc('id')
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $tickets,
        ]);
    }

    /**
     * POST /api/v1/farmer/support
     */
    public function supportStore(Request $request)
    {
        $farmer = $this->resolveAuthenticatedFarmer($request);

        $validated = $request->validate([
            'category' => 'required|string|max:50',
            'subject' => 'required|string|max:255',
            'description' => 'required|string|max:2000',
            'priority' => 'nullable|in:low,medium,high',
        ]);

        $ticketNumber = 'TKT-' . now()->format('ymd') . '-' . strtoupper(Str::random(4));

        $ticket = SupportTicket::withoutGlobalScope('dairy_scope')->create([
            'dairy_id' => $farmer->dairy_id,
            'ticket_number' => $ticketNumber,
            'farmer_id' => $farmer->id,
            'category' => $validated['category'],
            'subject' => $validated['subject'],
            'description' => $validated['description'],
            'priority' => $validated['priority'] ?? 'medium',
            'status' => 'open',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Support ticket created.',
            'data' => $ticket,
        ], 201);
    }

    /**
     * GET /api/v1/farmer/support/{id}
     */
    public function supportShow(Request $request, int $id)
    {
        $farmer = $this->resolveAuthenticatedFarmer($request);

        $ticket = SupportTicket::withoutGlobalScope('dairy_scope')
            ->with(['replies' => fn ($q) => $q->where('is_internal_note', false)->with('user:id,name,role')->orderBy('created_at')])
            ->where('farmer_id', $farmer->id)
            ->find($id);

        if (!$ticket) {
            return response()->json([
                'success' => false,
                'message' => 'Support ticket not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $ticket,
        ]);
    }

    /**
     * POST /api/v1/farmer/support/{id}/reply
     */
    public function supportReply(Request $request, int $id)
    {
        $farmer = $this->resolveAuthenticatedFarmer($request);

        $ticket = SupportTicket::withoutGlobalScope('dairy_scope')
            ->where('farmer_id', $farmer->id)
            ->find($id);

        if (!$ticket) {
            return response()->json([
                'success' => false,
                'message' => 'Support ticket not found.',
            ], 404);
        }

        $validated = $request->validate([
            'message' => 'required|string|max:2000',
        ]);

        $reply = TicketReply::create([
            'support_ticket_id' => $ticket->id,
            'user_id' => $request->user()->id,
            'message' => $validated['message'],
            'is_internal_note' => false,
        ]);

        if ($ticket->status === 'resolved' || $ticket->status === 'closed') {
            $ticket->status = 'open';
            $ticket->save();
        }

        return response()->json([
            'success' => true,
            'message' => 'Reply sent.',
            'data' => $reply->load('user:id,name,role'),
        ], 201);
    }

    /**
     * GET /api/v1/farmer/notifications
     */
    public function notifications(Request $request)
    {
        $farmer = $this->resolveAuthenticatedFarmer($request);

        $notifications = Notification::withoutGlobalScope('dairy_scope')
            ->where('user_id', $request->user()->id)
            ->where('is_archived', false)
            ->orderByDesc('id')
            ->paginate(30);

        return response()->json([
            'success' => true,
            'data' => $notifications,
        ]);
    }

    /**
     * POST /api/v1/farmer/notifications/{id}/read
     */
    public function markNotificationRead(Request $request, int $id)
    {
        $this->resolveAuthenticatedFarmer($request);

        $notification = Notification::withoutGlobalScope('dairy_scope')
            ->where('user_id', $request->user()->id)
            ->find($id);

        if (!$notification) {
            return response()->json([
                'success' => false,
                'message' => 'Notification not found.',
            ], 404);
        }

        $notification->update([
            'is_read' => true,
            'read_at' => now(),
            'status' => 'read',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Notification marked as read.',
        ]);
    }

    /**
     * POST /api/v1/farmer/notifications/read-all
     */
    public function markAllNotificationsRead(Request $request)
    {
        $this->resolveAuthenticatedFarmer($request);

        Notification::withoutGlobalScope('dairy_scope')
            ->where('user_id', $request->user()->id)
            ->where('is_archived', false)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
                'status' => 'read',
            ]);

        return response()->json([
            'success' => true,
            'message' => 'All notifications marked as read.',
        ]);
    }

    /**
     * DELETE /api/v1/farmer/notifications/{id}
     */
    public function deleteNotification(Request $request, int $id)
    {
        $this->resolveAuthenticatedFarmer($request);

        $notification = Notification::withoutGlobalScope('dairy_scope')
            ->where('user_id', $request->user()->id)
            ->where('is_archived', false)
            ->find($id);

        if (!$notification) {
            return response()->json([
                'success' => false,
                'message' => 'Notification not found.',
            ], 404);
        }

        $notification->update([
            'is_archived' => true,
            'is_read' => true,
            'read_at' => $notification->read_at ?? now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Notification deleted.',
        ]);
    }

    /**
     * DELETE /api/v1/farmer/notifications
     */
    public function clearAllNotifications(Request $request)
    {
        $this->resolveAuthenticatedFarmer($request);

        Notification::withoutGlobalScope('dairy_scope')
            ->where('user_id', $request->user()->id)
            ->where('is_archived', false)
            ->update([
                'is_archived' => true,
                'is_read' => true,
                'read_at' => now(),
            ]);

        return response()->json([
            'success' => true,
            'message' => 'All notifications cleared.',
        ]);
    }
}
