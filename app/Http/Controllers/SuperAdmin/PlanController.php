<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\DairySubscription;
use App\Models\SubscriptionModule;
use App\Models\SubscriptionPlan;
use Illuminate\Http\Request;

class PlanController extends Controller
{
    protected function ensureSuperAdmin(): void
    {
        if (!auth()->check() || !auth()->user()->isSuperAdmin()) {
            abort(403, 'केवल Super Admin ही प्लान्स मैनेज कर सकते हैं।');
        }
    }

    /**
     * Parse newline-separated features textarea into clean array.
     */
    protected function parseFeatures(?string $raw): array
    {
        if (!$raw) {
            return [];
        }
        $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];
        $clean = [];
        foreach ($lines as $line) {
            $line = trim(ltrim(trim($line), "•*- \t"));
            if ($line !== '') {
                $clean[] = $line;
            }
        }
        return array_values($clean);
    }

    public function index()
    {
        $this->ensureSuperAdmin();

        SubscriptionPlan::ensurePlansTableAndSeed();
        DairySubscription::ensureTablesAndSeed();

        $plans = SubscriptionPlan::orderBy('sort_order')->orderBy('id')->get();
        $modules = SubscriptionModule::where('status', 'active')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $totalPlans = $plans->count();
        $activePlans = $plans->where('is_active', true)->count();
        $trialPlans = $plans->where('is_trial', true)->where('is_active', true)->count();

        return view('superadmin.plans.index', compact(
            'plans',
            'modules',
            'totalPlans',
            'activePlans',
            'trialPlans'
        ));
    }

    public function store(Request $request)
    {
        $this->ensureSuperAdmin();
        SubscriptionPlan::ensurePlansTableAndSeed();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'billing_cycle' => 'required|string|max:60',
            'duration_days' => 'required|integer|min:1|max:3650',
            'badge' => 'nullable|string|max:60',
            'subtitle' => 'nullable|string|max:255',
            'features_text' => 'nullable|string',
            'modules' => 'nullable|array',
            'modules.*' => 'string',
            'sort_order' => 'nullable|integer|min:0|max:999',
        ]);

        $plan = SubscriptionPlan::create([
            'name' => trim($validated['name']),
            'price' => (float) $validated['price'],
            'billing_cycle' => trim($validated['billing_cycle']),
            'duration_days' => (int) $validated['duration_days'],
            'badge' => !empty($validated['badge']) ? trim($validated['badge']) : null,
            'subtitle' => !empty($validated['subtitle']) ? trim($validated['subtitle']) : null,
            'features' => $this->parseFeatures($request->input('features_text')),
            'modules' => array_values($validated['modules'] ?? []),
            'is_trial' => $request->boolean('is_trial'),
            'is_active' => $request->boolean('is_active'),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ]);

        AuditLog::log('Created Subscription Plan', 'SubscriptionPlan', $plan->id, [
            'name' => $plan->name,
            'price' => $plan->price,
        ]);

        return redirect()->route('superadmin.plans.index')
            ->with('success', "✅ प्लान '{$plan->name}' सफलतापूर्वक बनाया गया! अब यह Register पेज पर दिखेगा।");
    }

    public function update(Request $request, SubscriptionPlan $plan)
    {
        $this->ensureSuperAdmin();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'billing_cycle' => 'required|string|max:60',
            'duration_days' => 'required|integer|min:1|max:3650',
            'badge' => 'nullable|string|max:60',
            'subtitle' => 'nullable|string|max:255',
            'features_text' => 'nullable|string',
            'modules' => 'nullable|array',
            'modules.*' => 'string',
            'sort_order' => 'nullable|integer|min:0|max:999',
        ]);

        $plan->update([
            'name' => trim($validated['name']),
            'price' => (float) $validated['price'],
            'billing_cycle' => trim($validated['billing_cycle']),
            'duration_days' => (int) $validated['duration_days'],
            'badge' => !empty($validated['badge']) ? trim($validated['badge']) : null,
            'subtitle' => !empty($validated['subtitle']) ? trim($validated['subtitle']) : null,
            'features' => $this->parseFeatures($request->input('features_text')),
            'modules' => array_values($validated['modules'] ?? []),
            'is_trial' => $request->boolean('is_trial'),
            'is_active' => $request->boolean('is_active'),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ]);

        AuditLog::log('Updated Subscription Plan', 'SubscriptionPlan', $plan->id, [
            'name' => $plan->name,
            'price' => $plan->price,
        ]);

        return redirect()->route('superadmin.plans.index')
            ->with('success', "✅ प्लान '{$plan->name}' सफलतापूर्वक अपडेट हो गया!");
    }

    public function destroy(SubscriptionPlan $plan)
    {
        $this->ensureSuperAdmin();

        $name = $plan->name;
        $plan->delete();

        AuditLog::log('Deleted Subscription Plan', 'SubscriptionPlan', 0, ['name' => $name]);

        return redirect()->route('superadmin.plans.index')
            ->with('success', "🗑️ प्लान '{$name}' सफलतापूर्वक डिलीट कर दिया गया।");
    }
}
