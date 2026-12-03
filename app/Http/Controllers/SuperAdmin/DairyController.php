<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Dairy;
use App\Models\User;
use App\Models\Farmer;
use App\Models\MilkCollection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DairyController extends Controller
{
    /**
     * Display a listing of all dairies with statistics and search filters.
     */
    public function index(Request $request)
    {
        // Resiliently ensure schema exists
        Dairy::ensureMultiDairySetup();

        $search = $request->query('search');
        $status = $request->query('status');

        $query = Dairy::query()->withCount(['farmers', 'collections', 'users', 'products']);

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%")
                  ->orWhere('owner_name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('city', 'like', "%{$search}%");
            });
        }

        if (!empty($status)) {
            $query->where('status', $status);
        }

        $dairies = $query->orderBy('id', 'asc')->paginate(15)->withQueryString();

        // System-wide statistics for top cards
        $totalDairies = Dairy::count();
        $activeDairies = Dairy::where('status', 'active')->count();
        $totalFarmers = Farmer::withoutGlobalScope('dairy_scope')->count();
        $todayMilk = MilkCollection::withoutGlobalScope('dairy_scope')
            ->whereDate('collection_date', Carbon::today())
            ->sum('quantity_liters');

        return view('superadmin.dairies.index', compact(
            'dairies',
            'search',
            'status',
            'totalDairies',
            'activeDairies',
            'totalFarmers',
            'todayMilk'
        ));
    }

    /**
     * Store a newly created dairy and optionally its admin user.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:dairies,code',
            'owner_name' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'password' => 'nullable|string|min:6',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'pincode' => 'nullable|string|max:20',
            'morning_shift_time' => 'nullable|string|max:50',
            'evening_shift_time' => 'nullable|string|max:50',
            'status' => 'required|in:active,inactive,suspended',
        ]);

        $dairy = Dairy::create([
            'name' => $validated['name'],
            'code' => strtoupper(trim($validated['code'])),
            'owner_name' => $validated['owner_name'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'address' => $validated['address'] ?? null,
            'city' => $validated['city'] ?? null,
            'state' => $validated['state'] ?? null,
            'pincode' => $validated['pincode'] ?? null,
            'morning_shift_time' => $validated['morning_shift_time'] ?: '06:00 - 09:30',
            'evening_shift_time' => $validated['evening_shift_time'] ?: '17:00 - 20:30',
            'status' => $validated['status'],
        ]);

        // Create Dairy Admin User for this dairy if email or phone provided
        $loginEmail = !empty($validated['email'])
            ? $validated['email']
            : (strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $validated['code'])) . '@smartdairywala.com');

        $userExists = User::where('email', $loginEmail)->exists();
        if (!$userExists) {
            User::create([
                'name' => $validated['owner_name'] ?: ($validated['name'] . ' Admin'),
                'email' => $loginEmail,
                'phone' => $validated['phone'] ?? null,
                'password' => Hash::make($request->input('password', 'password123')),
                'role' => User::ROLE_DAIRY_ADMIN,
                'dairy_id' => $dairy->id,
                'status' => 'active',
            ]);
        }

        return redirect()->route('superadmin.dairies.index')
            ->with('success', "डेयरी '{$dairy->name}' ({$dairy->code}) सफलतापूर्वक जोड़ी गई!");
    }

    /**
     * Update the specified dairy.
     */
    public function update(Request $request, Dairy $dairy)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:dairies,code,' . $dairy->id,
            'owner_name' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'password' => 'nullable|string|min:6',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'pincode' => 'nullable|string|max:20',
            'morning_shift_time' => 'nullable|string|max:50',
            'evening_shift_time' => 'nullable|string|max:50',
            'status' => 'required|in:active,inactive,suspended',
        ]);

        $dairy->update([
            'name' => $validated['name'],
            'code' => strtoupper(trim($validated['code'])),
            'owner_name' => $validated['owner_name'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'address' => $validated['address'] ?? null,
            'city' => $validated['city'] ?? null,
            'state' => $validated['state'] ?? null,
            'pincode' => $validated['pincode'] ?? null,
            'morning_shift_time' => $validated['morning_shift_time'] ?: '06:00 - 09:30',
            'evening_shift_time' => $validated['evening_shift_time'] ?: '17:00 - 20:30',
            'status' => $validated['status'],
        ]);

        // If password is provided, update dairy admin password
        if (!empty($validated['password'])) {
            $adminUser = User::where('dairy_id', $dairy->id)->where('role', User::ROLE_DAIRY_ADMIN)->first();
            if ($adminUser) {
                $adminUser->password = Hash::make($validated['password']);
                $adminUser->save();
            }
        }

        // If currently impersonating this dairy, refresh session name
        if (session('active_dairy_id') == $dairy->id) {
            session([
                'impersonating_dairy_name' => $dairy->name,
                'impersonating_dairy_code' => $dairy->code,
            ]);
        }

        return redirect()->route('superadmin.dairies.index')
            ->with('success', "डेयरी '{$dairy->name}' का विवरण सफलतापूर्वक अपडेट किया गया!");
    }

    /**
     * Remove the specified dairy.
     */
    public function destroy(Dairy $dairy)
    {
        if ($dairy->id == 1) {
            return redirect()->route('superadmin.dairies.index')
                ->with('error', 'प्राथमिक डेयरी (Dairy #1) को हटाया नहीं जा सकता है!');
        }

        if (session('active_dairy_id') == $dairy->id) {
            session()->forget(['active_dairy_id', 'impersonating_dairy_name', 'impersonating_dairy_code']);
        }

        $dairy->delete();

        return redirect()->route('superadmin.dairies.index')
            ->with('success', "डेयरी '{$dairy->name}' हटा दी गई है।");
    }

    /**
     * Super Admin 1-Click Login into a Dairy (Impersonation).
     */
    public function impersonate(Dairy $dairy)
    {
        if (!auth()->user()->isSuperAdmin()) {
            abort(403, 'Unauthorized action. Only Super Admin can login as a dairy.');
        }

        session([
            'active_dairy_id' => $dairy->id,
            'impersonating_dairy_name' => $dairy->name,
            'impersonating_dairy_code' => $dairy->code,
        ]);

        return redirect()->route('dashboard')->with('success', "सफलतापूर्वक '{$dairy->name}' ({$dairy->code}) में लॉगिन हो चुके हैं। अब आप इस डेयरी का पूरा डेटा देख और प्रबंधित कर सकते हैं।");
    }

    /**
     * Exit Dairy view and return to Super Admin portal.
     */
    public function stopImpersonate()
    {
        $dairyName = session('impersonating_dairy_name', 'डेयरी');
        session()->forget(['active_dairy_id', 'impersonating_dairy_name', 'impersonating_dairy_code']);

        return redirect()->route('superadmin.dairies.index')
            ->with('info', "आप '{$dairyName}' से बाहर आ गए हैं और अब वापस सुपर एडमिन मोड में हैं।");
    }
}
