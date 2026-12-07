<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * Display the Dairy Notifications Inbox with section counts, filters, and KPI cards.
     */
    public function index(Request $request)
    {
        if (!Notification::hasInboxColumns()) {
            Notification::ensureNotificationTable();
        }

        $sections = Notification::sections();
        $activeSection = $request->get('section', 'all');
        $viewFilter = $request->get('view', 'active'); // active, unread, critical, archived, all
        $actionFilter = $request->get('action_type', '');
        $search = trim((string) $request->get('search', ''));

        $baseQuery = Notification::forCurrentDairy();

        // KPI Card counts
        $totalCount = (clone $baseQuery)->where('is_archived', false)->count();
        $unreadCount = (clone $baseQuery)->where('is_archived', false)->where('is_read', false)->count();
        $criticalUnreadCount = (clone $baseQuery)->where('is_archived', false)->where('is_read', false)->where('is_critical', true)->count();
        $archivedCount = (clone $baseQuery)->where('is_archived', true)->count();

        // Section-wise counts (on unarchived notifications, or archived if viewing archived)
        $sectionCountsRaw = (clone $baseQuery)
            ->when($viewFilter === 'archived', fn ($q) => $q->where('is_archived', true), fn ($q) => $q->where('is_archived', false))
            ->selectRaw('module, COUNT(*) as cnt')
            ->groupBy('module')
            ->pluck('cnt', 'module')
            ->toArray();

        $sectionCounts = ['all' => array_sum($sectionCountsRaw)];
        foreach (array_keys($sections) as $key) {
            if ($key !== 'all') {
                $sectionCounts[$key] = (int) ($sectionCountsRaw[$key] ?? 0);
            }
        }

        // Filtered query for list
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

        if (!empty($actionFilter)) {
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

        $notifications = $query->paginate(min(500, max(10, (int) request('per_page', 25))))->withQueryString();

        return view('notifications.index', compact(
            'notifications',
            'sections',
            'sectionCounts',
            'activeSection',
            'viewFilter',
            'actionFilter',
            'search',
            'totalCount',
            'unreadCount',
            'criticalUnreadCount',
            'archivedCount'
        ));
    }

    public function markRead($id)
    {
        $notification = Notification::forCurrentDairy()->findOrFail($id);
        $notification->update([
            'is_read' => true,
            'status' => 'read',
            'read_at' => now(),
        ]);

        return back()->with('success', 'Notification marked as read.');
    }

    public function markUnread($id)
    {
        $notification = Notification::forCurrentDairy()->findOrFail($id);
        $notification->update([
            'is_read' => false,
            'status' => 'unread',
            'read_at' => null,
        ]);

        return back()->with('success', 'Notification marked as unread.');
    }

    public function archive($id)
    {
        $notification = Notification::forCurrentDairy()->findOrFail($id);
        $notification->update([
            'is_archived' => true,
            'is_read' => true,
            'status' => 'read',
            'read_at' => $notification->read_at ?? now(),
        ]);

        return back()->with('success', 'Notification archived.');
    }

    public function unarchive($id)
    {
        $notification = Notification::forCurrentDairy()->findOrFail($id);
        $notification->update([
            'is_archived' => false,
        ]);

        return back()->with('success', 'Notification restored to inbox.');
    }

    public function markAllRead()
    {
        Notification::forCurrentDairy()
            ->where('is_archived', false)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'status' => 'read',
                'read_at' => now(),
            ]);

        return back()->with('success', 'All notifications marked as read.');
    }
}
