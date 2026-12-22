<?php

namespace App\Http\Controllers\Api\Driver;

use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\SupportTicket;
use App\Models\TicketReply;
use Illuminate\Http\Request;

class DriverServicesApiController extends BaseDriverApiController
{
    public function notifications(Request $request)
    {
        $user = $this->resolveAuthenticatedDriverUser($request);

        $items = Notification::where('user_id', $user->id)
            ->latest('id')
            ->paginate((int) $request->get('per_page', 30));

        return response()->json([
            'success' => true,
            'data' => $items,
        ]);
    }

    public function markAllNotificationsRead(Request $request)
    {
        $user = $this->resolveAuthenticatedDriverUser($request);
        Notification::where('user_id', $user->id)->where('is_read', false)->update(['is_read' => true]);

        return response()->json(['success' => true, 'message' => 'All notifications marked as read.']);
    }

    public function markNotificationRead(Request $request, $id)
    {
        $user = $this->resolveAuthenticatedDriverUser($request);
        $notif = Notification::where('user_id', $user->id)->findOrFail($id);
        $notif->update(['is_read' => true]);

        return response()->json(['success' => true, 'message' => 'Notification marked as read.']);
    }

    public function supportIndex(Request $request)
    {
        $user = $this->resolveAuthenticatedDriverUser($request);

        $tickets = SupportTicket::withoutGlobalScope('dairy_scope')
            ->where('user_id', $user->id)
            ->latest('id')
            ->paginate((int) $request->get('per_page', 20));

        return response()->json(['success' => true, 'data' => $tickets]);
    }

    public function supportStore(Request $request)
    {
        $user = $this->resolveAuthenticatedDriverUser($request);

        $validated = $request->validate([
            'subject' => 'required|string|max:255',
            'category' => 'nullable|string|max:100',
            'priority' => 'nullable|in:low,medium,high,urgent',
            'message' => 'required|string|max:2000',
        ]);

        $ticket = SupportTicket::create([
            'dairy_id' => $user->dairy_id,
            'user_id' => $user->id,
            'ticket_number' => 'DRV-' . strtoupper(substr(uniqid(), -6)),
            'subject' => $validated['subject'],
            'category' => $validated['category'] ?? 'delivery_issue',
            'priority' => $validated['priority'] ?? 'medium',
            'status' => 'open',
            'message' => $validated['message'],
        ]);

        AuditLog::log('Driver Created Support Ticket (App)', 'SupportTicket', $ticket->id);

        return response()->json([
            'success' => true,
            'message' => 'Support ticket submitted.',
            'data' => $ticket,
        ], 201);
    }

    public function supportShow(Request $request, $id)
    {
        $user = $this->resolveAuthenticatedDriverUser($request);
        $ticket = SupportTicket::withoutGlobalScope('dairy_scope')
            ->with('replies.user:id,name,role')
            ->where('user_id', $user->id)
            ->findOrFail($id);

        return response()->json(['success' => true, 'data' => $ticket]);
    }

    public function supportReply(Request $request, $id)
    {
        $user = $this->resolveAuthenticatedDriverUser($request);
        $ticket = SupportTicket::withoutGlobalScope('dairy_scope')
            ->where('user_id', $user->id)
            ->findOrFail($id);

        $validated = $request->validate(['message' => 'required|string|max:2000']);

        $reply = TicketReply::create([
            'support_ticket_id' => $ticket->id,
            'user_id' => $user->id,
            'message' => $validated['message'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Reply sent.',
            'data' => $reply->load('user:id,name,role'),
        ], 201);
    }
}
