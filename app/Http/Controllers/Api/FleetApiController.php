<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Models\Driver;
use App\Models\Vehicle;
use App\Models\VehicleAdvance;
use App\Models\VehicleAdvanceRepayment;
use App\Models\DeliveryRoute;
use App\Models\AuditLog;

class FleetApiController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | DRIVERS
    |--------------------------------------------------------------------------
    */

    public function driversIndex(Request $request)
    {
        $query = Driver::query();
        if (Schema::hasTable('vehicles') && Schema::hasColumn('vehicles', 'driver_id')) {
            $query->with('vehicles');
        }
        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(fn($q) => $q->where('name', 'like', "%{$s}%")
                ->orWhere('driver_code', 'like', "%{$s}%")
                ->orWhere('phone', 'like', "%{$s}%")
                ->orWhere('license_number', 'like', "%{$s}%")
                ->orWhere('aadhaar_card_no', 'like', "%{$s}%"));
        }
        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        $drivers = $query->latest('id')->paginate((int) $request->get('per_page', 30));
        $nextCode = 'DRV' . str_pad(((Driver::withoutGlobalScope('dairy_scope')->max('id') ?? 0) + 1), 3, '0', STR_PAD_LEFT);

        return response()->json([
            'success' => true,
            'data' => $drivers,
            'meta' => ['next_code' => $nextCode],
        ]);
    }

    public function driversStore(Request $request)
    {
        $validated = $request->validate([
            'driver_code' => 'required|string|max:50|unique:drivers,driver_code',
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'password' => 'required|string|min:6',
            'license_number' => 'nullable|string|max:100',
            'aadhaar_card_no' => 'nullable|string|max:50',
            'pan_card_no' => 'nullable|string|max:50',
            'account_holder' => 'nullable|string|max:150',
            'account_number' => 'nullable|string|max:50',
            'bank_name' => 'nullable|string|max:100',
            'ifsc_code' => 'nullable|string|max:50',
            'bank_branch' => 'nullable|string|max:100',
            'status' => 'nullable|string|in:active,inactive',
            'address' => 'nullable|string',
        ]);

        $password = $validated['password'];
        unset($validated['password']);

        Driver::assertUniquePhoneForLogin($validated['phone']);

        $validated['status'] = $validated['status'] ?? 'active';
        $validated['created_by'] = Auth::id();
        $driver = DB::transaction(function () use ($validated, $password) {
            $driver = Driver::create($validated);
            $driver->syncLoginAccount($password, Auth::user()?->dairy_id, Auth::user()?->branch_id);
            return $driver;
        });

        AuditLog::log("Registered Driver {$driver->name} (API)", 'Driver', $driver->id);
        return response()->json(['success' => true, 'message' => "Driver {$driver->name} created.", 'data' => $driver], 201);
    }

    public function driversUpdate(Request $request, $id)
    {
        $driver = Driver::findOrFail($id);
        $validated = $request->validate([
            'driver_code' => "required|string|max:50|unique:drivers,driver_code,{$driver->id}",
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'password' => 'nullable|string|min:6',
            'license_number' => 'nullable|string|max:100',
            'aadhaar_card_no' => 'nullable|string|max:50',
            'pan_card_no' => 'nullable|string|max:50',
            'account_holder' => 'nullable|string|max:150',
            'account_number' => 'nullable|string|max:50',
            'bank_name' => 'nullable|string|max:100',
            'ifsc_code' => 'nullable|string|max:50',
            'bank_branch' => 'nullable|string|max:100',
            'status' => 'nullable|string|in:active,inactive',
            'address' => 'nullable|string',
        ]);

        $password = $validated['password'] ?? null;
        unset($validated['password']);

        if ($driver->user_id || !empty($password)) {
            Driver::assertUniquePhoneForLogin($validated['phone'], $driver->user_id);
        }

        DB::transaction(function () use ($driver, $validated, $password) {
            $driver->update($validated);
            $driver->syncLoginAccount($password, Auth::user()?->dairy_id, Auth::user()?->branch_id);
        });
        AuditLog::log("Updated Driver {$driver->name} (API)", 'Driver', $driver->id);
        return response()->json(['success' => true, 'message' => "Driver {$driver->name} updated.", 'data' => $driver->fresh()]);
    }

    public function driversDestroy($id)
    {
        $driver = Driver::findOrFail($id);
        $name = $driver->name;
        $driver->delete();
        AuditLog::log("Deleted Driver {$name} (API)", 'Driver', null);
        return response()->json(['success' => true, 'message' => "Driver {$name} deleted."]);
    }

    /*
    |--------------------------------------------------------------------------
    | VEHICLES
    |--------------------------------------------------------------------------
    */

    public function vehiclesIndex(Request $request)
    {
        $query = Vehicle::query();
        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(fn($q) => $q->where('vehicle_number', 'like', "%{$s}%")
                ->orWhere('driver_name', 'like', "%{$s}%")
                ->orWhere('driver_phone', 'like', "%{$s}%")
                ->orWhere('vehicle_type', 'like', "%{$s}%"));
        }
        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }
        if ($request->filled('route') && $request->route !== 'all') {
            $query->where('assigned_route', $request->route);
        }

        $vehicles = $query->latest('id')->paginate((int) $request->get('per_page', 30));

        return response()->json([
            'success' => true,
            'data' => $vehicles,
            'meta' => [
                'routes' => DeliveryRoute::where('status', 'active')->orderBy('name')->get(),
                'drivers' => Driver::where('status', 'active')->orderBy('name')->get(),
            ],
        ]);
    }

    public function vehiclesStore(Request $request)
    {
        $validated = $request->validate([
            'vehicle_number' => 'required|string|max:50|unique:vehicles,vehicle_number',
            'vehicle_type' => 'required|string|max:50',
            'driver_name' => 'nullable|string|max:100',
            'driver_phone' => 'nullable|string|max:20',
            'driver_id' => 'nullable|exists:drivers,id',
            'capacity' => 'nullable|numeric|min:0',
            'current_km' => 'nullable|numeric|min:0',
            'per_km_rate' => 'nullable|numeric|min:0',
            'assigned_route' => 'nullable|string|max:150',
            'route_id' => 'nullable|exists:delivery_routes,id',
            'status' => 'nullable|string|in:available,on_duty,maintenance,inactive',
            'notes' => 'nullable|string',
        ]);

        $validated['capacity'] = $validated['capacity'] ?? 0;
        $validated['current_km'] = $validated['current_km'] ?? 0;
        $validated['per_km_rate'] = $validated['per_km_rate'] ?? 0;
        $validated['status'] = $validated['status'] ?? 'available';
        $validated['created_by'] = Auth::id();

        if (!empty($validated['route_id']) && empty($validated['assigned_route'])) {
            if ($rt = DeliveryRoute::find($validated['route_id'])) $validated['assigned_route'] = $rt->name;
        }
        if (!empty($validated['driver_id']) && empty($validated['driver_name'])) {
            if ($drv = Driver::find($validated['driver_id'])) {
                $validated['driver_name'] = $drv->name;
                $validated['driver_phone'] = $drv->phone;
            }
        }

        $vehicle = Vehicle::create($validated);
        AuditLog::log("Added Vehicle {$vehicle->vehicle_number} (API)", 'Vehicle', $vehicle->id);
        return response()->json(['success' => true, 'message' => "Vehicle {$vehicle->vehicle_number} created.", 'data' => $vehicle], 201);
    }

    public function vehiclesUpdate(Request $request, $id)
    {
        $vehicle = Vehicle::findOrFail($id);
        $validated = $request->validate([
            'vehicle_number' => "required|string|max:50|unique:vehicles,vehicle_number,{$vehicle->id}",
            'vehicle_type' => 'required|string|max:50',
            'driver_name' => 'nullable|string|max:100',
            'driver_phone' => 'nullable|string|max:20',
            'driver_id' => 'nullable|exists:drivers,id',
            'capacity' => 'nullable|numeric|min:0',
            'current_km' => 'nullable|numeric|min:0',
            'per_km_rate' => 'nullable|numeric|min:0',
            'assigned_route' => 'nullable|string|max:150',
            'route_id' => 'nullable|exists:delivery_routes,id',
            'status' => 'nullable|string|in:available,on_duty,maintenance,inactive',
            'notes' => 'nullable|string',
        ]);

        if (!empty($validated['route_id'])) {
            if ($rt = DeliveryRoute::find($validated['route_id'])) $validated['assigned_route'] = $rt->name;
        }
        $vehicle->update($validated);
        AuditLog::log("Updated Vehicle {$vehicle->vehicle_number} (API)", 'Vehicle', $vehicle->id);
        return response()->json(['success' => true, 'message' => "Vehicle {$vehicle->vehicle_number} updated.", 'data' => $vehicle->fresh()]);
    }

    public function vehiclesDestroy($id)
    {
        $vehicle = Vehicle::findOrFail($id);
        $num = $vehicle->vehicle_number;
        $vehicle->delete();
        AuditLog::log("Deleted Vehicle {$num} (API)", 'Vehicle', null);
        return response()->json(['success' => true, 'message' => "Vehicle {$num} deleted."]);
    }

    /*
    |--------------------------------------------------------------------------
    | VEHICLE ADVANCES
    |--------------------------------------------------------------------------
    */

    public function advancesIndex(Request $request)
    {
        $query = VehicleAdvance::with(['vehicle', 'driver', 'repayments']);
        if ($request->filled('vehicle_id')) {
            $query->where('vehicle_id', $request->vehicle_id);
        }
        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(fn($q) => $q->where('voucher_no', 'like', "%{$s}%")
                ->orWhereHas('vehicle', fn($vq) => $vq->where('vehicle_number', 'like', "%{$s}%"))
                ->orWhereHas('driver', fn($dq) => $dq->where('name', 'like', "%{$s}%")));
        }

        $totalAdvance = (clone $query)->sum('amount');
        $totalPaid = (clone $query)->sum('paid_amount');
        $totalBalance = (clone $query)->sum('balance_amount');
        $advances = $query->latest('advance_date')->latest('id')->paginate((int) $request->get('per_page', 30));
        $nextVoucher = 'VADV-' . str_pad(((VehicleAdvance::max('id') ?? 0) + 101), 4, '0', STR_PAD_LEFT);

        return response()->json([
            'success' => true,
            'data' => $advances,
            'summary' => [
                'total_advance' => round((float) $totalAdvance, 2),
                'total_paid' => round((float) $totalPaid, 2),
                'total_balance' => round((float) $totalBalance, 2),
            ],
            'meta' => [
                'next_voucher' => $nextVoucher,
                'vehicles' => Vehicle::orderBy('vehicle_number')->get(),
                'drivers' => Driver::orderBy('name')->get(),
            ],
        ]);
    }

    public function advancesStore(Request $request)
    {
        $validated = $request->validate([
            'vehicle_id' => 'required|exists:vehicles,id',
            'driver_id' => 'nullable|exists:drivers,id',
            'advance_date' => 'required|date',
            'amount' => 'required|numeric|min:0.01',
            'voucher_no' => 'nullable|string|max:50|unique:vehicle_advances,voucher_no',
            'interest_rate' => 'nullable|numeric|min:0',
            'remarks' => 'nullable|string',
        ]);

        $vehicle = Vehicle::find($validated['vehicle_id']);
        $voucherNo = $validated['voucher_no'] ?? ('VADV-' . str_pad(((VehicleAdvance::max('id') ?? 0) + 101), 4, '0', STR_PAD_LEFT));
        $amount = (float) $validated['amount'];

        $advance = VehicleAdvance::create([
            'voucher_no' => $voucherNo,
            'vehicle_id' => $validated['vehicle_id'],
            'driver_id' => $validated['driver_id'] ?? ($vehicle->driver_id ?? null),
            'advance_date' => $validated['advance_date'],
            'amount' => $amount,
            'interest_rate' => $validated['interest_rate'] ?? 0.00,
            'paid_amount' => 0.00,
            'balance_amount' => $amount,
            'remarks' => $validated['remarks'] ?? null,
            'status' => 'active',
            'created_by' => Auth::id(),
        ]);

        AuditLog::log("Issued Vehicle Advance #{$advance->voucher_no} (API)", 'VehicleAdvance', $advance->id);
        return response()->json(['success' => true, 'message' => "Advance #{$advance->voucher_no} issued.", 'data' => $advance->load(['vehicle', 'driver'])], 201);
    }

    public function advancesUpdate(Request $request, $id)
    {
        $advance = VehicleAdvance::findOrFail($id);
        $validated = $request->validate([
            'vehicle_id' => 'required|exists:vehicles,id',
            'driver_id' => 'nullable|exists:drivers,id',
            'advance_date' => 'required|date',
            'amount' => 'required|numeric|min:0.01',
            'voucher_no' => "required|string|max:50|unique:vehicle_advances,voucher_no,{$advance->id}",
            'interest_rate' => 'nullable|numeric|min:0',
            'remarks' => 'nullable|string',
        ]);

        $amount = (float) $validated['amount'];
        $balance = max(0, $amount - (float) $advance->paid_amount);
        $advance->update([
            'vehicle_id' => $validated['vehicle_id'],
            'driver_id' => $validated['driver_id'] ?? $advance->driver_id,
            'advance_date' => $validated['advance_date'],
            'amount' => $amount,
            'voucher_no' => $validated['voucher_no'],
            'interest_rate' => $validated['interest_rate'] ?? 0.00,
            'balance_amount' => $balance,
            'remarks' => $validated['remarks'] ?? null,
            'status' => $balance <= 0 ? 'settled' : 'active',
        ]);

        return response()->json(['success' => true, 'message' => "Advance #{$advance->voucher_no} updated.", 'data' => $advance->fresh(['vehicle', 'driver'])]);
    }

    public function advancesRepay(Request $request)
    {
        $validated = $request->validate([
            'vehicle_advance_id' => 'required|exists:vehicle_advances,id',
            'repayment_date' => 'required|date',
            'amount' => 'required|numeric|min:0.01',
            'payment_mode' => 'required|string',
            'remarks' => 'nullable|string',
        ]);

        $advance = VehicleAdvance::findOrFail($validated['vehicle_advance_id']);
        $receiptNo = 'VREC-' . str_pad(((VehicleAdvanceRepayment::max('id') ?? 0) + 101), 4, '0', STR_PAD_LEFT);

        $repayment = VehicleAdvanceRepayment::create([
            'receipt_no' => $receiptNo,
            'vehicle_advance_id' => $advance->id,
            'repayment_date' => $validated['repayment_date'],
            'amount' => $validated['amount'],
            'payment_mode' => $validated['payment_mode'],
            'remarks' => $validated['remarks'] ?? null,
            'created_by' => Auth::id(),
        ]);

        $newPaid = (float) $advance->paid_amount + (float) $validated['amount'];
        $newBalance = max(0, (float) $advance->amount - $newPaid);
        $advance->update([
            'paid_amount' => $newPaid,
            'balance_amount' => $newBalance,
            'status' => $newBalance <= 0 ? 'settled' : 'active',
        ]);

        return response()->json(['success' => true, 'message' => "Repayment #{$receiptNo} recorded.", 'data' => ['repayment' => $repayment, 'advance' => $advance->fresh()]]);
    }

    public function advancesDestroy($id)
    {
        $advance = VehicleAdvance::findOrFail($id);
        $vNo = $advance->voucher_no;
        $advance->repayments()->delete();
        $advance->delete();
        return response()->json(['success' => true, 'message' => "Advance #{$vNo} deleted."]);
    }

    public function advancesImport(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt|max:5120',
        ]);

        $path = $request->file('file')->getRealPath();
        $rows = array_map('str_getcsv', file($path));
        $imported = 0;

        foreach ($rows as $idx => $row) {
            if ($idx === 0 && isset($row[0]) && stripos($row[0], 'vehicle') !== false) {
                continue;
            }
            if (count($row) < 3) {
                continue;
            }
            $vehicleNum = trim((string) ($row[0] ?? ''));
            $date = trim((string) ($row[1] ?? now()->format('Y-m-d')));
            $amount = (float) ($row[2] ?? 0);
            $interest = (float) ($row[3] ?? 0);
            $remarks = trim((string) ($row[4] ?? 'Imported via CSV'));

            $vehicle = Vehicle::where('vehicle_number', $vehicleNum)->first();
            if (!$vehicle || $amount <= 0) {
                continue;
            }

            $voucherNo = 'VADV-' . str_pad(((VehicleAdvance::max('id') ?? 0) + 101), 4, '0', STR_PAD_LEFT);
            VehicleAdvance::create([
                'voucher_no' => $voucherNo,
                'vehicle_id' => $vehicle->id,
                'driver_id' => $vehicle->driver_id,
                'advance_date' => $date ?: now()->format('Y-m-d'),
                'amount' => $amount,
                'interest_rate' => $interest,
                'paid_amount' => 0.00,
                'balance_amount' => $amount,
                'remarks' => $remarks,
                'status' => 'active',
                'created_by' => Auth::id(),
            ]);
            $imported++;
        }

        return response()->json([
            'success' => true,
            'message' => "{$imported} vehicle advance(s) imported successfully.",
            'data' => ['imported' => $imported],
        ], 201);
    }
}
