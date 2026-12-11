<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SystemSetting;
use App\Models\Branch;
use App\Models\CollectionCenter;
use App\Models\AuditLog;
use App\Models\Dairy;
use App\Models\Notification;
use App\Models\User;

class SettingController extends Controller
{
    protected function activeDairy(): ?Dairy
    {
        return Dairy::current();
    }

    protected function activeDairyId(): int
    {
        return (int) ($this->activeDairy()?->id ?? session('active_dairy_id') ?? auth()->user()?->dairy_id ?? 1);
    }

    protected function scopedSettings(int $dairyId)
    {
        if (SystemSetting::hasDairyScopeColumn()) {
            return SystemSetting::withoutGlobalScope('dairy_scope')
                ->where('dairy_id', $dairyId)
                ->pluck('value', 'key');
        }

        return SystemSetting::pluck('value', 'key');
    }

    public function index()
    {
        $dairyId = $this->activeDairyId();
        $settings = $this->scopedSettings($dairyId);
        $branches = Branch::with('manager')->get();
        $centers = CollectionCenter::with('operator')->get();
        $notifications = Notification::latest()->take(20)->get();

        return view('settings.index', compact('settings', 'branches', 'centers', 'notifications'));
    }

    public function update(Request $request)
    {
        $dairyId = $this->activeDairyId();
        foreach ($request->except('_token') as $key => $value) {
            SystemSetting::set($key, $value, 'general', $dairyId);
        }

        AuditLog::log('Updated System Settings', 'SystemSetting');
        return back()->with('success', 'Platform settings saved successfully.');
    }

    public function testNotification(Request $request)
    {
        $validated = $request->validate([
            'phone' => 'required|string',
            'channel' => 'required|in:sms,whatsapp',
            'message' => 'required|string',
        ]);

        Notification::create([
            'title' => 'Test Notification',
            'message' => $validated['message'],
            'channel' => $validated['channel'],
            'recipient_phone' => $validated['phone'],
            'status' => 'sent',
        ]);

        return back()->with('success', "Simulated {$validated['channel']} notification queued and sent to {$validated['phone']}!");
    }

    public function centerInformation(Request $request)
    {
        $dairy = $this->activeDairy();
        $dairyId = $this->activeDairyId();
        $dairyMeta = is_array($dairy?->settings) ? $dairy->settings : [];
        $activeSub = $dairy?->activeSubscription();

        $settings = $this->scopedSettings($dairyId);
        $center = CollectionCenter::with('operator')->first();
        
        // Fetch users belonging strictly to this active dairy
        $centerUsers = User::where('dairy_id', $dairyId)
            ->whereIn('role', [
                User::ROLE_DAIRY_ADMIN,
                User::ROLE_BRANCH_MANAGER,
                User::ROLE_COLLECTION_MANAGER,
                User::ROLE_COLLECTION_OPERATOR,
            ])->get();

        // If no specific operator roles found, fallback to active staff of this dairy
        if ($centerUsers->isEmpty()) {
            $centerUsers = User::where('dairy_id', $dairyId)
                ->whereNotIn('role', [User::ROLE_SUPER_ADMIN, User::ROLE_CUSTOMER, User::ROLE_FARMER])
                ->take(10)
                ->get();
        }

        // Active tab, defaults to 'collection'
        $activeTab = $request->query('tab', 'collection');

        // Parse settings stored as JSON
        $printSetting = json_decode($settings['collection_print_settings'] ?? '{}', true);
        $bonusPenalty = json_decode($settings['bonus_penalty_settings'] ?? '{}', true);
        $smsSettings = json_decode($settings['sms_settings'] ?? '{}', true);
        $invoicePrintSetting = json_decode($settings['invoice_print_settings'] ?? '{}', true);
        $paymentRegisterSetting = json_decode($settings['payment_register_print_settings'] ?? '{}', true);

        // Center Details (Scoped cleanly to active Dairy defaults)
        $centerDetailsRaw = json_decode($settings['center_details'] ?? '{}', true) ?: [];
        $centerDetails = array_merge([
            'unique_id' => $center->code ?? $dairy?->code ?? 'SDW-01',
            'name_mother_tongue' => $dairy?->name ?? 'SmartDairyWala',
            'name_english' => $center->name ?? $dairy?->name ?? 'SmartDairyWala',
            'village' => $dairyMeta['village'] ?? ($dairy?->city ?? '-'),
            'taluka' => $dairyMeta['taluka'] ?? '-',
            'district' => $dairyMeta['district'] ?? ($dairy?->city ?? '-'),
            'state' => $dairyMeta['state'] ?? ($dairy?->state ?? '-'),
            'status' => ucfirst($dairy?->status ?? 'active'),
            'address_mother_tongue' => $dairy?->address ?? '-',
            'address_english' => $dairy?->address ?? '-',
            'chilling_center' => '-',
            'vehicle_route' => '-',
            'block' => '-',
        ], $centerDetailsRaw);

        $billingInfoRaw = json_decode($settings['center_billing_info'] ?? '{}', true) ?: [];
        $billingInfo = array_merge([
            'name' => strtoupper((string) ($dairy?->name ?? 'SMARTDAIRYWALA')),
            'address' => $dairy?->address ?? '-',
            'pincode' => $dairy?->pincode ?? '-',
            'phone' => $dairy?->phone ?? '-',
            'email' => $dairy?->email ?? '-',
            'gstin' => '-',
        ], $billingInfoRaw);

        $subscriptionInfoRaw = json_decode($settings['center_subscription_info'] ?? '{}', true) ?: [];
        $subPeriod = $activeSub
            ? ($activeSub->start_date?->format('d/m/y') . ' To ' . $activeSub->end_date?->format('d/m/y'))
            : '-';
        $subscriptionInfo = array_merge([
            'plan' => $activeSub?->plan_name ?? '7 Days Free Trial',
            'period' => $subPeriod,
            'status' => ucfirst($activeSub?->status ?? 'active'),
        ], $subscriptionInfoRaw);

        $locationInfoRaw = json_decode($settings['center_location_info'] ?? '{}', true) ?: [];
        $locationInfo = array_merge([
            'latitude' => '',
            'longitude' => '',
        ], $locationInfoRaw);

        $additionTypes = json_decode($settings['center_addition_types'] ?? '[]', true);
        if (empty($additionTypes)) {
            $additionTypes = [
                ['name' => 'Incentive', 'value' => 'Farmer Wise', 'farmer_type' => 'farmer_wise', 'amount' => '0', 'unit' => '/ltr'],
                ['name' => 'Incentive Day', 'value' => '-', 'farmer_type' => 'all_farmers', 'amount' => '0', 'unit' => '-'],
                ['name' => 'Subsidy', 'value' => '-', 'farmer_type' => 'all_farmers', 'amount' => '0', 'unit' => '/ltr'],
                ['name' => 'Transport', 'value' => '-', 'farmer_type' => 'all_farmers', 'amount' => '0', 'unit' => '/ltr'],
                ['name' => 'Other Payment Cr', 'value' => '-', 'farmer_type' => 'all_farmers', 'amount' => '0', 'unit' => '-'],
                ['name' => 'Commission', 'value' => '0.00/ltr', 'farmer_type' => 'all_farmers', 'amount' => '0.00', 'unit' => '/ltr'],
            ];
        }

        $deductionTypes = json_decode($settings['center_deduction_types'] ?? '[]', true);
        if (empty($deductionTypes)) {
            $deductionTypes = [
                ['name' => 'Anamat', 'value' => '0.00/ltr', 'farmer_type' => 'all_farmers', 'amount' => '0', 'unit' => '/ltr', 'auto_reset' => false],
                ['name' => 'Food', 'value' => '-', 'farmer_type' => 'all_farmers', 'amount' => '0', 'unit' => '-', 'auto_reset' => false],
                ['name' => 'Advance', 'value' => '-', 'farmer_type' => 'all_farmers', 'amount' => '0', 'unit' => '-', 'auto_reset' => false],
                ['name' => 'Grocery', 'value' => '-', 'farmer_type' => 'all_farmers', 'amount' => '0', 'unit' => '-', 'auto_reset' => false],
                ['name' => 'Etc', 'value' => '0.00/ltr', 'farmer_type' => 'all_farmers', 'amount' => '0.00', 'unit' => '/ltr', 'auto_reset' => false],
                ['name' => 'Building fund', 'value' => 'Farmer Wise', 'farmer_type' => 'farmer_wise', 'amount' => '0', 'unit' => 'Farmer Wise', 'auto_reset' => false],
                ['name' => 'Grant', 'value' => 'Farmer Wise', 'farmer_type' => 'farmer_wise', 'amount' => '0', 'unit' => 'Farmer Wise', 'auto_reset' => false],
                ['name' => 'Transport-Dr', 'value' => '0.00/ltr', 'farmer_type' => 'all_farmers', 'amount' => '0.00', 'unit' => '/ltr', 'auto_reset' => false],
                ['name' => 'Management Charges C', 'value' => '0.00/Invoice', 'farmer_type' => 'all_farmers', 'amount' => '0.00', 'unit' => '/Invoice', 'auto_reset' => false],
                ['name' => 'DPMCU', 'value' => '0.00/ltr', 'farmer_type' => 'all_farmers', 'amount' => '0.00', 'unit' => '/ltr', 'auto_reset' => false],
                ['name' => 'Penalty', 'value' => '-', 'farmer_type' => 'all_farmers', 'amount' => '0', 'unit' => '-', 'auto_reset' => false],
                ['name' => 'Doctor', 'value' => '-', 'farmer_type' => 'all_farmers', 'amount' => '0', 'unit' => '-', 'auto_reset' => false],
                ['name' => 'Contribution', 'value' => '-', 'farmer_type' => 'all_farmers', 'amount' => '0', 'unit' => '-', 'auto_reset' => false],
                ['name' => 'Diesel Expenses', 'value' => '-', 'farmer_type' => 'all_farmers', 'amount' => '0', 'unit' => '-', 'auto_reset' => false],
                ['name' => 'Stationary', 'value' => 'Farmer Wise', 'farmer_type' => 'farmer_wise', 'amount' => '0', 'unit' => 'Farmer Wise', 'auto_reset' => false],
                ['name' => 'Handling', 'value' => '0.00/ltr', 'farmer_type' => 'all_farmers', 'amount' => '0.00', 'unit' => '/ltr', 'auto_reset' => false],
                ['name' => 'Management Charges', 'value' => '0.00/ltr', 'farmer_type' => 'all_farmers', 'amount' => '0.00', 'unit' => '/ltr', 'auto_reset' => false],
                ['name' => 'TDS SEC 194Q', 'value' => '-', 'farmer_type' => 'all_farmers', 'amount' => '0', 'unit' => '-', 'auto_reset' => false],
                ['name' => 'Milk Sale', 'value' => '-', 'farmer_type' => 'all_farmers', 'amount' => '0', 'unit' => '-', 'auto_reset' => false],
                ['name' => 'Rate Difference', 'value' => '-', 'farmer_type' => 'all_farmers', 'amount' => '0', 'unit' => '-', 'auto_reset' => false],
                ['name' => 'Other Payment', 'value' => '-', 'farmer_type' => 'all_farmers', 'amount' => '0', 'unit' => '-', 'auto_reset' => false],
                ['name' => 'Management Other', 'value' => '-', 'farmer_type' => 'all_farmers', 'amount' => '0', 'unit' => '-', 'auto_reset' => false],
                ['name' => 'Round Off', 'value' => 'Round down', 'farmer_type' => 'all_farmers', 'amount' => '0', 'unit' => 'Round down', 'auto_reset' => false],
                ['name' => 'Bank Andvance', 'value' => '-', 'farmer_type' => 'all_farmers', 'amount' => '0', 'unit' => '-', 'auto_reset' => false],
                ['name' => 'Fixed Advance', 'value' => '-', 'farmer_type' => 'all_farmers', 'amount' => '0', 'unit' => '-', 'auto_reset' => false],
                ['name' => 'In Hand Advance', 'value' => '-', 'farmer_type' => 'all_farmers', 'amount' => '0', 'unit' => '-', 'auto_reset' => false],
            ];
        }

        $routes = \App\Models\DeliveryRoute::orderBy('name')->get();

        return view('settings.center_information', compact(
            'settings',
            'center',
            'centerUsers',
            'activeTab',
            'printSetting',
            'bonusPenalty',
            'smsSettings',
            'invoicePrintSetting',
            'paymentRegisterSetting',
            'centerDetails',
            'billingInfo',
            'subscriptionInfo',
            'locationInfo',
            'additionTypes',
            'deductionTypes',
            'routes'
        ));
    }

    public function saveCenterSetting(Request $request)
    {
        try {
            $dairyId = $this->activeDairyId();
            $data = $request->except(['_token', 'setting_key']);
            $settingKey = $request->input('setting_key');

            if ($settingKey) {
                // Save as json or single string based on request
                if ($request->has('setting_value')) {
                    SystemSetting::set($settingKey, $request->input('setting_value'), 'collection_setting', $dairyId);
                } else {
                    SystemSetting::set($settingKey, json_encode($data), 'collection_setting', $dairyId);
                    if ($settingKey === 'center_details' && !empty($data['vehicle_route']) && trim($data['vehicle_route']) !== '-') {
                        $rName = trim($data['vehicle_route']);
                        $exists = \App\Models\DeliveryRoute::where('name', $rName)->exists();
                        if (!$exists) {
                            \App\Models\DeliveryRoute::create([
                                'dairy_id' => $dairyId,
                                'name' => $rName,
                                'code' => 'RT-' . strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $rName), 0, 4)) . rand(10, 99),
                                'area_name' => $data['address_english'] ?? 'Center Route',
                                'status' => 'active',
                            ]);
                        }
                    }
                }
            } else {
                // Bulk key-value save
                foreach ($request->except('_token') as $key => $val) {
                    if (is_array($val)) {
                        SystemSetting::set($key, json_encode($val), 'collection_setting', $dairyId);
                    } else {
                        SystemSetting::set($key, $val, 'collection_setting', $dairyId);
                    }
                }
            }

            try {
                AuditLog::log('Updated Center Settings', 'SystemSetting');
            } catch (\Throwable $e) {
                \Log::warning('AuditLog warning: ' . $e->getMessage());
            }

            return response()->json([
                'success' => true,
                'message' => 'Setting updated successfully!'
            ]);
        } catch (\Throwable $e) {
            \Log::error('Error saving center setting: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Upload or reset per-dairy Center Logo used on Bills, Invoices & Receipts.
     */
    public function uploadCenterLogo(Request $request)
    {
        try {
            $dairyId = $this->activeDairyId();

            if ($request->boolean('remove_logo')) {
                $oldPath = SystemSetting::get('center_logo_path', '', $dairyId);
                if (!empty($oldPath) && file_exists(public_path($oldPath))) {
                    @unlink(public_path($oldPath));
                }
                SystemSetting::set('center_logo_path', '', 'collection_setting', $dairyId);
                SystemSetting::set('center_logo_status', 'Default', 'collection_setting', $dairyId);

                return response()->json([
                    'success' => true,
                    'logo_url' => asset('logo.PNG'),
                    'status' => 'Default',
                    'message' => 'Logo reset to default SmartDairyWala logo.',
                ]);
            }

            $request->validate([
                'logo' => 'required|image|mimes:png,jpg,jpeg,webp,gif|max:2048',
            ]);

            $file = $request->file('logo');
            $dir = public_path('uploads/logos');
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }

            $oldPath = SystemSetting::get('center_logo_path', '', $dairyId);
            if (!empty($oldPath) && file_exists(public_path($oldPath))) {
                @unlink(public_path($oldPath));
            }

            $filename = 'dairy_' . $dairyId . '_' . time() . '.' . $file->getClientOriginalExtension();
            $file->move($dir, $filename);
            $relativePath = 'uploads/logos/' . $filename;

            SystemSetting::set('center_logo_path', $relativePath, 'collection_setting', $dairyId);
            SystemSetting::set('center_logo_status', 'Uploaded', 'collection_setting', $dairyId);

            AuditLog::log('Updated Center Logo', 'SystemSetting');

            return response()->json([
                'success' => true,
                'logo_url' => asset($relativePath),
                'status' => 'Uploaded',
                'message' => 'Center logo uploaded successfully!',
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to upload logo: ' . $e->getMessage(),
            ], 422);
        }
    }

    public function addCenterUser(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:191',
            'mobile' => 'required|string|max:20',
            'role' => 'required|string',
            'email' => 'nullable|email',
            'password' => 'nullable|string|min:4',
        ]);

        $dairyId = $this->activeDairyId();
        $user = User::create([
            'dairy_id' => $dairyId,
            'name' => $validated['name'],
            'phone' => $validated['mobile'],
            'email' => $validated['email'] ?? strtolower(str_replace(' ', '', $validated['name'])) . rand(100, 999) . '@dairy.local',
            'role' => $validated['role'],
            'password' => \Illuminate\Support\Facades\Hash::make($validated['password'] ?? '123456'),
            'status' => 'active',
        ]);

        AuditLog::log("Added Center User: {$user->name}", 'User', $user->id);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Center user added successfully!',
                'user' => $user
            ]);
        }

        return back()->with('success', 'Center user added successfully!');
    }
}
