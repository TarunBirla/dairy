<?php

namespace App\Http\Controllers\Api\Customer;

use App\Models\Notification;
use App\Models\SupportTicket;
use App\Models\TicketReply;
use Illuminate\Http\Request;

class CustomerServicesApiController extends BaseCustomerApiController
{
    /**
     * GET /api/v1/customer/notifications
     */
    public function notifications(Request $request)
    {
        $customer = $this->resolveAuthenticatedCustomer($request);
        $rows = Notification::where('dairy_id', $customer->dairy_id)
            ->where('user_id', $request->user()->id)
            ->where('is_archived', false)
            ->latest()
            ->take(50)
            ->get();

        return response()->json([
            'success' => true,
            'data' => $rows->map(fn ($n) => [
                'id' => $n->id,
                'title' => $n->title,
                'message' => $n->message,
                'type' => $n->type,
                'module' => $n->module,
                'is_read' => (bool) $n->is_read,
                'created_at' => $n->created_at?->toIso8601String(),
            ])->values()->all(),
        ]);
    }

    /**
     * POST /api/v1/customer/notifications/{id}/read
     */
    public function markNotificationRead(Request $request, int $id)
    {
        $customer = $this->resolveAuthenticatedCustomer($request);
        $notif = Notification::where('dairy_id', $customer->dairy_id)
            ->where('user_id', $request->user()->id)
            ->findOrFail($id);

        $notif->is_read = true;
        $notif->read_at = now();
        $notif->save();

        return response()->json(['success' => true]);
    }

    /**
     * GET /api/v1/customer/support
     */
    public function supportIndex(Request $request)
    {
        $customer = $this->resolveAuthenticatedCustomer($request);
        $tickets = SupportTicket::withoutGlobalScope('dairy_scope')
            ->where('customer_id', $customer->id)
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'data' => $tickets->map(fn ($t) => [
                'id' => $t->id,
                'ticket_number' => $t->ticket_number,
                'category' => $t->category,
                'subject' => $t->subject,
                'description' => $t->description,
                'priority' => $t->priority,
                'status' => $t->status,
                'created_at' => $t->created_at?->toIso8601String(),
            ])->values()->all(),
        ]);
    }

    /**
     * POST /api/v1/customer/support
     */
    public function supportStore(Request $request)
    {
        $customer = $this->resolveAuthenticatedCustomer($request);
        $validated = $request->validate([
            'category' => 'required|string|max:60',
            'subject' => 'required|string|max:255',
            'description' => 'required|string|max:2000',
            'priority' => 'nullable|in:low,medium,high',
        ]);

        $ticket = SupportTicket::create([
            'dairy_id' => $customer->dairy_id,
            'ticket_number' => 'TKT-' . strtoupper(uniqid()),
            'customer_id' => $customer->id,
            'category' => $validated['category'],
            'subject' => $validated['subject'],
            'description' => $validated['description'],
            'priority' => $validated['priority'] ?? 'medium',
            'status' => 'open',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Support ticket submitted.',
            'data' => $ticket,
        ], 201);
    }

    /**
     * GET /api/v1/customer/support/{id}
     */
    public function supportShow(Request $request, int $id)
    {
        $customer = $this->resolveAuthenticatedCustomer($request);
        $ticket = SupportTicket::withoutGlobalScope('dairy_scope')
            ->where('customer_id', $customer->id)
            ->findOrFail($id);

        $replies = TicketReply::where('support_ticket_id', $ticket->id)
            ->where('is_internal_note', false)
            ->with('user')
            ->orderBy('created_at')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $ticket->id,
                'ticket_number' => $ticket->ticket_number,
                'category' => $ticket->category,
                'subject' => $ticket->subject,
                'description' => $ticket->description,
                'priority' => $ticket->priority,
                'status' => $ticket->status,
                'created_at' => $ticket->created_at?->toIso8601String(),
                'replies' => $replies->map(fn ($r) => [
                    'id' => $r->id,
                    'sender_name' => $r->user?->name ?? 'Support',
                    'is_me' => $r->user_id === $request->user()->id,
                    'message' => $r->message,
                    'created_at' => $r->created_at?->toIso8601String(),
                ])->values()->all(),
            ],
        ]);
    }

    /**
     * POST /api/v1/customer/support/{id}/reply
     */
    public function supportReply(Request $request, int $id)
    {
        $customer = $this->resolveAuthenticatedCustomer($request);
        $ticket = SupportTicket::withoutGlobalScope('dairy_scope')
            ->where('customer_id', $customer->id)
            ->findOrFail($id);

        $validated = $request->validate([
            'message' => 'required|string|max:2000',
        ]);

        $reply = TicketReply::create([
            'support_ticket_id' => $ticket->id,
            'user_id' => $request->user()->id,
            'message' => $validated['message'],
            'is_internal_note' => false,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Reply sent.',
            'data' => $reply,
        ], 201);
    }
}
