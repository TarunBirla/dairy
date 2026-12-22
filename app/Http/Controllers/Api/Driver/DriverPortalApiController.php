<?php

namespace App\Http\Controllers\Api\Driver;

use App\Models\AuditLog;
use App\Models\BottleTracking;
use App\Models\DailyDelivery;
use App\Models\MilkDispatch;
use App\Models\Notification;
use App\Models\ProductLoad;
use App\Models\StaffAttendance;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DriverPortalApiController extends BaseDriverApiController
{
    public function dashboard(Request $request)
    {
        $user = $this->resolveAuthenticatedDriverUser($request);
        $driver = $this->resolveLinkedDriver($user);
        $scope = $this->resolveDriverScope($user, $driver);

        $today = Carbon::today()->format('Y-m-d');
        $shift = $request->get('shift', (date('H') >= 14) ? 'evening' : 'morning');

        $deliveriesQuery = DailyDelivery::withoutGlobalScope('dairy_scope')
            ->when($user->dairy_id, fn ($q) => $q->where('dairy_id', $user->dairy_id))
            ->whereDate('delivery_date', $today)
            ->where('shift', $shift)
            ->where(function ($q) use ($user, $scope) {
                $q->where('delivery_boy_id', $user->id);
                if (!empty($scope['route_ids'])) {
                    $q->orWhereIn('route_id', $scope['route_ids']);
                }
            });

        $deliveries = $deliveriesQuery->get();
        $totalStops = $deliveries->pluck('customer_id')->unique()->count();
        $deliveredStops = $deliveries->where('status', 'delivered')->pluck('customer_id')->unique()->count();
        $skippedStops = $deliveries->where('status', 'skipped')->pluck('customer_id')->unique()->count();
        $pendingStops = max(0, $totalStops - $deliveredStops - $skippedStops);

        $todayCash = (float) DailyDelivery::withoutGlobalScope('dairy_scope')
            ->when($user->dairy_id, fn ($q) => $q->where('dairy_id', $user->dairy_id))
            ->whereDate('delivery_date', $today)
            ->where(function ($q) use ($user, $scope) {
                $q->where('delivery_boy_id', $user->id);
                if (!empty($scope['route_ids'])) {
                    $q->orWhereIn('route_id', $scope['route_ids']);
                }
            })
            ->sum('cash_collected');

        $monthCash = (float) DailyDelivery::withoutGlobalScope('dairy_scope')
            ->when($user->dairy_id, fn ($q) => $q->where('dairy_id', $user->dairy_id))
            ->whereMonth('delivery_date', Carbon::today()->month)
            ->whereYear('delivery_date', Carbon::today()->year)
            ->where(function ($q) use ($user, $scope) {
                $q->where('delivery_boy_id', $user->id);
                if (!empty($scope['route_ids'])) {
                    $q->orWhereIn('route_id', $scope['route_ids']);
                }
            })
            ->sum('cash_collected');

        $activeDispatches = MilkDispatch::withoutGlobalScope('dairy_scope')
            ->when($user->dairy_id, fn ($q) => $q->where('dairy_id', $user->dairy_id))
            ->whereDate('dispatch_date', $today)
            ->where(function ($q) use ($user, $scope) {
                $q->where('delivery_boy_id', $user->id);
                if (!empty($scope['route_ids'])) {
                    $q->orWhereIn('route_id', $scope['route_ids']);
                }
                if (!empty($scope['vehicle_numbers'])) {
                    $q->orWhereIn('vehicle_number', $scope['vehicle_numbers']);
                }
            })
            ->count();

        $todayLoads = ProductLoad::withoutGlobalScope('dairy_scope')
            ->when($user->dairy_id, fn ($q) => $q->where('dairy_id', $user->dairy_id))
            ->whereDate('date', $today)
            ->where('delivery_person_id', $user->id)
            ->count();

        $attendance = StaffAttendance::withoutGlobalScope('dairy_scope')
            ->where('user_id', $user->id)
            ->whereDate('date', $today)
            ->first();

        $unreadNotifications = Notification::where('user_id', $user->id)
            ->where('is_read', false)
            ->count();

        return response()->json([
            'success' => true,
            'data' => [
                'date' => $today,
                'shift' => $shift,
                'driver' => $this->formatDriverProfile($user, $driver),
                'shift_stats' => [
                    'total_stops' => $totalStops,
                    'delivered_stops' => $deliveredStops,
                    'pending_stops' => $pendingStops,
                    'skipped_stops' => $skippedStops,
                    'total_quantity' => round((float) $deliveries->sum('quantity'), 2),
                    'delivered_quantity' => round((float) $deliveries->sum('delivered_quantity'), 2),
                ],
                'cash' => [
                    'today_collected' => round($todayCash, 2),
                    'month_collected' => round($monthCash, 2),
                ],
                'logistics' => [
                    'today_dispatches' => $activeDispatches,
                    'today_loads' => $todayLoads,
                ],
                'attendance' => $attendance ? [
                    'id' => $attendance->id,
                    'date' => $attendance->date,
                    'status' => $attendance->status,
                    'check_in' => $attendance->check_in,
                    'check_out' => $attendance->check_out,
                ] : null,
                'unread_notifications' => $unreadNotifications,
            ],
        ]);
    }

    public function profile(Request $request)
    {
        $user = $this->resolveAuthenticatedDriverUser($request);
        $driver = $this->resolveLinkedDriver($user);

        return response()->json([
            'success' => true,
            'data' => $this->formatDriverProfile($user, $driver),
        ]);
    }

    public function updateProfile(Request $request)
    {
        $user = $this->resolveAuthenticatedDriverUser($request);
        $driver = $this->resolveLinkedDriver($user);

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'address' => 'nullable|string|max:500',
            'license_number' => 'nullable|string|max:100',
        ]);

        if (isset($validated['name'])) {
            $user->name = $validated['name'];
        }
        if (array_key_exists('address', $validated)) {
            $user->address = $validated['address'];
        }
        $user->save();

        if ($driver) {
            if (isset($validated['name'])) {
                $driver->name = $validated['name'];
            }
            if (array_key_exists('address', $validated)) {
                $driver->address = $validated['address'];
            }
            if (array_key_exists('license_number', $validated)) {
                $driver->license_number = $validated['license_number'];
            }
            $driver->save();
        }

        AuditLog::log('Driver Updated Profile (App)', 'User', $user->id);

        return response()->json([
            'success' => true,
            'message' => 'Profile updated successfully.',
            'data' => $this->formatDriverProfile($user->fresh(), $driver?->fresh(['dairy', 'vehicles.route'])),
        ]);
    }

    public function attendance(Request $request)
    {
        $user = $this->resolveAuthenticatedDriverUser($request);

        $records = StaffAttendance::withoutGlobalScope('dairy_scope')
            ->where('user_id', $user->id)
            ->orderByDesc('date')
            ->limit((int) $request->get('limit', 30))
            ->get();

        return response()->json([
            'success' => true,
            'data' => $records,
        ]);
    }

    public function checkIn(Request $request)
    {
        $user = $this->resolveAuthenticatedDriverUser($request);
        $today = Carbon::today()->format('Y-m-d');
        $nowTime = Carbon::now()->format('H:i:s');

        $attendance = StaffAttendance::withoutGlobalScope('dairy_scope')
            ->firstOrNew([
                'user_id' => $user->id,
                'date' => $today,
            ]);

        if ($attendance->exists && !empty($attendance->check_in)) {
            return response()->json([
                'success' => true,
                'message' => 'Already checked in today.',
                'data' => $attendance,
            ]);
        }

        $attendance->dairy_id = $user->dairy_id;
        $attendance->status = 'present';
        $attendance->check_in = $nowTime;
        $attendance->notes = $request->input('notes', 'Checked in via Driver App');
        $attendance->save();

        AuditLog::log('Driver Shift Check-In (App)', 'StaffAttendance', $attendance->id);

        return response()->json([
            'success' => true,
            'message' => 'Checked in successfully.',
            'data' => $attendance,
        ]);
    }

    public function checkOut(Request $request)
    {
        $user = $this->resolveAuthenticatedDriverUser($request);
        $today = Carbon::today()->format('Y-m-d');
        $nowTime = Carbon::now()->format('H:i:s');

        $attendance = StaffAttendance::withoutGlobalScope('dairy_scope')
            ->where('user_id', $user->id)
            ->whereDate('date', $today)
            ->first();

        if (!$attendance) {
            $attendance = new StaffAttendance([
                'dairy_id' => $user->dairy_id,
                'user_id' => $user->id,
                'date' => $today,
                'status' => 'present',
                'check_in' => $nowTime,
            ]);
        }

        $attendance->check_out = $nowTime;
        if ($request->filled('notes')) {
            $attendance->notes = $request->input('notes');
        }
        $attendance->save();

        AuditLog::log('Driver Shift Check-Out (App)', 'StaffAttendance', $attendance->id);

        return response()->json([
            'success' => true,
            'message' => 'Checked out successfully.',
            'data' => $attendance,
        ]);
    }
}
