<?php

namespace App\Http\Controllers\Api\Driver;

use App\Models\AuditLog;
use App\Models\MilkDispatch;
use App\Models\Product;
use App\Models\ProductLoad;
use App\Models\ProductLoadItem;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DriverLogisticsApiController extends BaseDriverApiController
{
    public function loads(Request $request)
    {
        $user = $this->resolveAuthenticatedDriverUser($request);

        $query = ProductLoad::withoutGlobalScope('dairy_scope')
            ->with('items')
            ->when($user->dairy_id, fn ($q) => $q->where('dairy_id', $user->dairy_id))
            ->where('delivery_person_id', $user->id);

        if ($request->filled('date')) {
            $query->whereDate('date', $request->date);
        }
        if ($request->filled('shift') && strtolower($request->shift) !== 'all') {
            $query->where('shift', $request->shift);
        }

        $loads = $query->latest('date')->latest('id')->paginate((int) $request->get('per_page', 20));

        return response()->json([
            'success' => true,
            'data' => $loads,
            'meta' => [
                'products' => Product::withoutGlobalScope('dairy_scope')
                    ->when($user->dairy_id, fn ($q) => $q->where('dairy_id', $user->dairy_id))
                    ->where(fn ($q) => $q->where('status', 'active')->orWhereNull('status'))
                    ->orderBy('name')
                    ->get(['id', 'name', 'unit']),
            ],
        ]);
    }

    public function storeReturnLoad(Request $request)
    {
        $user = $this->resolveAuthenticatedDriverUser($request);

        $validated = $request->validate([
            'date' => 'nullable|date',
            'shift' => 'required|string|in:morning,evening',
            'products' => 'required|array|min:1',
            'products.*.product_id' => 'nullable|integer',
            'products.*.name' => 'required|string|max:255',
            'products.*.quantity' => 'required|numeric|min:0.01',
            'remark' => 'nullable|string|max:500',
        ]);

        $load = ProductLoad::create([
            'dairy_id' => $user->dairy_id,
            'load_type' => 'delivery_sale',
            'date' => $validated['date'] ?? Carbon::today()->format('Y-m-d'),
            'delivery_person_id' => $user->id,
            'delivery_person_name' => $user->name,
            'delivery_person_phone' => $user->phone ?? '',
            'shift' => $validated['shift'],
            'remark' => $validated['remark'] ?? 'Return / Unload submitted via Driver App',
            'created_by' => $user->id,
        ]);

        foreach ($validated['products'] as $item) {
            ProductLoadItem::create([
                'product_load_id' => $load->id,
                'product_id' => $item['product_id'] ?? null,
                'product_name' => $item['name'],
                'quantity' => $item['quantity'],
            ]);
        }

        AuditLog::log('Driver Submitted Load/Return (App)', 'ProductLoad', $load->id);

        return response()->json([
            'success' => true,
            'message' => 'Load/return record saved.',
            'data' => $load->load('items'),
        ], 201);
    }

    public function dispatches(Request $request)
    {
        $user = $this->resolveAuthenticatedDriverUser($request);
        $driver = $this->resolveLinkedDriver($user);
        $scope = $this->resolveDriverScope($user, $driver);

        $query = MilkDispatch::withoutGlobalScope('dairy_scope')
            ->with(['route', 'branch'])
            ->when($user->dairy_id, fn ($q) => $q->where('dairy_id', $user->dairy_id))
            ->where(function ($q) use ($user, $scope) {
                $q->where('delivery_boy_id', $user->id);
                if (!empty($scope['route_ids'])) {
                    $q->orWhereIn('route_id', $scope['route_ids']);
                }
                if (!empty($scope['vehicle_numbers'])) {
                    $q->orWhereIn('vehicle_number', $scope['vehicle_numbers']);
                }
            });

        if ($request->filled('date')) {
            $query->whereDate('dispatch_date', $request->date);
        }
        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        $dispatches = $query->latest('dispatch_date')->latest('id')->paginate((int) $request->get('per_page', 20));

        return response()->json([
            'success' => true,
            'data' => $dispatches,
        ]);
    }

    public function updateDispatchStatus(Request $request, $id)
    {
        $user = $this->resolveAuthenticatedDriverUser($request);
        $driver = $this->resolveLinkedDriver($user);
        $scope = $this->resolveDriverScope($user, $driver);

        $validated = $request->validate([
            'status' => 'required|in:in_transit,delivered,returned',
            'notes' => 'nullable|string|max:500',
        ]);

        $dispatch = MilkDispatch::withoutGlobalScope('dairy_scope')
            ->when($user->dairy_id, fn ($q) => $q->where('dairy_id', $user->dairy_id))
            ->where('id', (int) $id)
            ->where(function ($q) use ($user, $scope) {
                $q->where('delivery_boy_id', $user->id);
                if (!empty($scope['route_ids'])) {
                    $q->orWhereIn('route_id', $scope['route_ids']);
                }
                if (!empty($scope['vehicle_numbers'])) {
                    $q->orWhereIn('vehicle_number', $scope['vehicle_numbers']);
                }
            })
            ->firstOrFail();

        $updates = ['status' => $validated['status']];
        if ($validated['status'] === 'in_transit' && empty($dispatch->dispatched_at)) {
            $updates['dispatched_at'] = Carbon::now()->format('H:i:s');
        }
        if ($validated['status'] === 'returned' && empty($dispatch->returned_at)) {
            $updates['returned_at'] = Carbon::now()->format('H:i:s');
        }
        if (array_key_exists('notes', $validated)) {
            $updates['notes'] = $validated['notes'];
        }

        $dispatch->update($updates);
        AuditLog::log('Driver Updated Dispatch Status (App)', 'MilkDispatch', $dispatch->id, $updates);

        return response()->json([
            'success' => true,
            'message' => 'Dispatch status updated.',
            'data' => $dispatch->fresh(['route', 'branch']),
        ]);
    }
}
