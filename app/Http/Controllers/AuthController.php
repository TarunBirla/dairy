<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Str;
use Carbon\Carbon;
use App\Models\Branch;
use App\Models\CollectionCenter;
use App\Models\Dairy;
use App\Models\DairySubscription;
use App\Models\SubscriptionModule;
use App\Models\SubscriptionPlan;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\AuditLog;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }
        $demoUsers = User::whereIn('email', [
            'admin@simpledairy.com',
            'operator@simpledairy.com',
            'delivery@simpledairy.com',
            'accountant@simpledairy.com',
            'farmer@simpledairy.com',
            'customer@simpledairy.com',
            'superadmin@simpledairy.com',
        ])->get();

        return view('auth.login', compact('demoUsers'));
    }

    public function login(Request $request)
    {
        $request->validate([
            'login' => 'required|string',
            'password' => 'required|string',
        ]);

        $loginInput = trim((string) $request->login);
        $user = $this->resolveUserForAuth($loginInput);

        if (!$user || !Hash::check($request->password, $user->password)) {
            return back()->withErrors([
                'login' => 'लॉगिन विवरण (ईमेल/मोबाइल या पासवर्ड) सही नहीं है। कृपया जांचें या Forgot Password का उपयोग करें।',
            ])->withInput($request->only('login'));
        }

        if ($user->status === 'blocked' || $user->status === 'inactive') {
            return back()->withErrors([
                'login' => 'आपका खाता निष्क्रिय या ब्लॉक है। कृपया एडमिन से संपर्क करें।',
            ])->withInput($request->only('login'));
        }

        // Verify tenant dairy status if user belongs to a dairy
        if ($user->dairy_id) {
            $dairy = Dairy::find($user->dairy_id);
            if (!$dairy) {
                return back()->withErrors([
                    'login' => 'इस खाते से जुड़ी डेयरी उपलब्ध नहीं है या हटाई जा चुकी है।',
                ])->withInput($request->only('login'));
            }
            if ($dairy->status !== 'active') {
                return back()->withErrors([
                    'login' => "आपकी डेयरी '{$dairy->name}' अभी {$dairy->status} है। कृपया सुपर एडमिन से संपर्क करें।",
                ])->withInput($request->only('login'));
            }
        }

        Auth::login($user, $request->filled('remember'));
        $request->session()->regenerate();

        // Reset any prior impersonation and set dairy context if applicable
        $request->session()->forget([
            'active_dairy_id',
            'impersonating_dairy_name',
            'impersonating_dairy_code',
            'active_branch_mode',
            'parent_dairy_switch_from',
            'parent_dairy_switch_name',
            'parent_dairy_switch_code',
        ]);
        if ($user->dairy_id && isset($dairy)) {
            $request->session()->put('active_dairy_id', $dairy->id);
            $request->session()->put('impersonating_dairy_name', $dairy->name);
            $request->session()->put('impersonating_dairy_code', $dairy->code);
            if ($dairy->isBranch()) {
                $request->session()->put('active_branch_mode', true);
            }
        }

        AuditLog::log('User Logged In', 'User', $user->id, ['ip' => $request->ip()]);

        return redirect()->intended(route('dashboard'))->with('success', 'Welcome back, ' . $user->name . '!');
    }

    /**
     * Resolve User by Email (case-insensitive), normalized Phone (+91 / 0 / 10-digit), or Dairy Code/Email/Phone
     */
    protected function resolveUserForAuth(string $input, bool $autoProvisionFromDairy = false): ?User
    {
        $input = trim($input);
        if ($input === '') {
            return null;
        }

        // 1. Direct email match (case-insensitive)
        if (filter_var($input, FILTER_VALIDATE_EMAIL)) {
            $user = User::whereRaw('LOWER(email) = ?', [strtolower($input)])->first();
            if ($user) {
                return $user;
            }
        }

        // 2. Normalized phone candidates
        $digits = preg_replace('/[^0-9]/', '', $input);
        $phoneCandidates = array_values(array_unique(array_filter([$input, $digits])));
        if (strlen($digits) >= 10) {
            $last10 = substr($digits, -10);
            $phoneCandidates = array_values(array_unique(array_merge($phoneCandidates, [
                $last10,
                '0' . $last10,
                '91' . $last10,
                '+91' . $last10,
            ])));
        }

        if (!empty($digits)) {
            $user = User::whereIn('phone', $phoneCandidates)->first();
            if ($user) {
                return $user;
            }
        }

        // 3. Fallback: match by Dairy email, phone, or Dairy Code
        $dairy = Dairy::query()
            ->where(function ($q) use ($input, $phoneCandidates) {
                if (filter_var($input, FILTER_VALIDATE_EMAIL)) {
                    $q->whereRaw('LOWER(email) = ?', [strtolower($input)]);
                } else {
                    $q->whereRaw('UPPER(code) = ?', [strtoupper($input)]);
                    if (!empty($phoneCandidates)) {
                        $q->orWhereIn('phone', $phoneCandidates);
                    }
                }
            })
            ->first();

        if ($dairy) {
            $adminUser = User::where('dairy_id', $dairy->id)
                ->where('role', User::ROLE_DAIRY_ADMIN)
                ->orderBy('id')
                ->first();

            if ($adminUser) {
                return $adminUser;
            }

            // If dairy exists without a linked Dairy Admin User yet (legacy/partial record), provision it on password reset
            if ($autoProvisionFromDairy) {
                $fallbackEmail = !empty($dairy->email)
                    ? strtolower(trim($dairy->email))
                    : (strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $dairy->code)) . '@smartdairywala.com');

                if (!User::withTrashed()->whereRaw('LOWER(email) = ?', [$fallbackEmail])->exists()) {
                    return User::create([
                        'name' => $dairy->owner_name ?: ($dairy->name . ' Admin'),
                        'email' => $fallbackEmail,
                        'phone' => $dairy->phone ?: null,
                        'password' => Hash::make('password123'),
                        'role' => User::ROLE_DAIRY_ADMIN,
                        'dairy_id' => $dairy->id,
                        'status' => $dairy->status === 'active' ? 'active' : 'blocked',
                    ]);
                }
            }
        }

        return null;
    }

    public function demoLogin(User $user)
    {
        Auth::login($user);
        request()->session()->regenerate();
        request()->session()->forget(['active_dairy_id', 'impersonating_dairy_name', 'impersonating_dairy_code']);
        if ($user->dairy_id) {
            $dairy = $user->dairy;
            if ($dairy) {
                request()->session()->put('active_dairy_id', $dairy->id);
                request()->session()->put('impersonating_dairy_name', $dairy->name);
                request()->session()->put('impersonating_dairy_code', $dairy->code);
            }
        }
        AuditLog::log('Demo Switch Login', 'User', $user->id);
        return redirect()->route('dashboard')->with('success', 'Logged in as ' . $user->name . ' (' . ucfirst(str_replace('_', ' ', $user->role)) . ')');
    }

    public function logout(Request $request)
    {
        AuditLog::log('User Logged Out', 'User', Auth::id());
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login')->with('info', 'You have been logged out.');
    }

    public function profile()
    {
        $user = Auth::user();
        return view('auth.profile', compact('user'));
    }

    public function updateProfile(Request $request)
    {
        $user = Auth::user();
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20|unique:users,phone,' . $user->id,
            'password' => 'nullable|string|min:6|confirmed',
        ]);

        $user->name = $validated['name'];
        if (!empty($validated['phone'])) {
            $user->phone = $validated['phone'];
        }
        if (!empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }
        $user->save();

        AuditLog::log('Profile Updated', 'User', $user->id);
        return back()->with('success', 'Profile updated successfully.');
    }

    /**
     * Show Forgot Password form
     */
    public function showForgotPassword()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }
        return view('auth.forgot-password');
    }

    /**
     * Send password reset link to registered email via SMTP
     */
    public function sendResetLink(Request $request)
    {
        $request->validate([
            'login' => 'required|string',
        ], [
            'login.required' => 'कृपया अपना ईमेल या मोबाइल नंबर दर्ज करें।',
        ]);

        $input = trim((string) $request->login);
        $user = $this->resolveUserForAuth($input, true);

        if (!$user) {
            return back()
                ->withInput()
                ->withErrors(['login' => 'इस ईमेल या मोबाइल नंबर से कोई खाता नहीं मिला।']);
        }

        if (empty($user->email) || !filter_var($user->email, FILTER_VALIDATE_EMAIL)) {
            return back()
                ->withInput()
                ->withErrors(['login' => 'इस खाते में मान्य ईमेल पता दर्ज नहीं है। कृपया एडमिन से संपर्क करें।']);
        }

        // Ensure password_reset_tokens table exists defensively
        if (!Schema::hasTable('password_reset_tokens')) {
            Schema::create('password_reset_tokens', function (Blueprint $table) {
                $table->string('email')->primary();
                $table->string('token');
                $table->timestamp('created_at')->nullable();
            });
        }

        $plainToken = Str::random(64);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            [
                'token' => Hash::make($plainToken),
                'created_at' => Carbon::now(),
            ]
        );

        $resetUrl = route('password.reset', [
            'token' => $plainToken,
            'email' => $user->email,
        ]);

        $activeMailer = config('mail.default');
        if ($activeMailer === 'failover') {
            $activeMailer = 'smtp';
        }

        if (in_array($activeMailer, ['log', 'array', null, ''], true)) {
            $cachedNote = app()->configurationIsCached() ? ' (ध्यान दें: सर्वर पर config cache सक्रिय है — पहले /clear-cache चलाएं!)' : '';
            return back()
                ->withInput()
                ->withErrors(['login' => "ईमेल नहीं भेजा जा सका: सर्वर पर MAIL_MAILER='{$activeMailer}' सेट है{$cachedNote}। कृपया लाइव .env में MAIL_MAILER=smtp और MAIL_HOST=nimadtech.in सेट करके /clear-cache खोलें।"]);
        }

        try {
            $sentMessage = Mail::mailer($activeMailer)->send('emails.password_reset', [
                'user' => $user,
                'resetUrl' => $resetUrl,
            ], function ($message) use ($user) {
                $message->to($user->email, $user->name)
                        ->subject('Reset Your Password | SmartDairyWala');
            });

            $messageId = '';
            $smtpAck = '';
            if ($sentMessage) {
                try {
                    $messageId = (string) $sentMessage->getMessageId();
                    $rawDebug = (string) $sentMessage->getSymfonySentMessage()->getDebug();
                    // Extract final SMTP 250 acceptance line (never expose auth base64)
                    if (preg_match_all('/^<\s*(250\s+[^\r\n]+)/m', $rawDebug, $matches) && !empty($matches[1])) {
                        $smtpAck = trim((string) end($matches[1]));
                    }
                } catch (\Throwable $ignored) {
                    // ignore debug extraction errors
                }
            }

            AuditLog::log('Password Reset Link Sent', 'User', $user->id, [
                'email' => $user->email,
                'mailer' => $activeMailer,
                'host' => config('mail.mailers.smtp.host'),
                'smtp_ack' => $smtpAck ?: $messageId,
            ]);

            return back()
                ->with('success', "पासवर्ड रीसेट लिंक आपके ईमेल ({$user->email}) पर भेज दिया गया है! कृपया अपना इनबॉक्स (या स्पैम फ़ोल्डर) जांचें।")
                ->with('mail_delivery_proof', [
                    'mailer' => $activeMailer,
                    'host' => $activeMailer === 'smtp' ? (config('mail.mailers.smtp.host') . ':' . config('mail.mailers.smtp.port') . ' (' . config('mail.mailers.smtp.encryption') . ')') : $activeMailer,
                    'from' => config('mail.from.address'),
                    'to' => $user->email,
                    'ack' => $smtpAck ?: ($messageId ?: 'Accepted by mail server'),
                    'time' => now()->format('d/m/y, h:i A'),
                ]);
        } catch (\Throwable $e) {
            return back()
                ->withInput()
                ->withErrors([
                    'login' => 'SMTP ईमेल भेजने में त्रुटि आई: ' . $e->getMessage()
                        . ' [Config: mailer=' . $activeMailer
                        . ', host=' . config('mail.mailers.smtp.host')
                        . ':' . config('mail.mailers.smtp.port')
                        . ' (' . config('mail.mailers.smtp.encryption') . ')'
                        . ', user=' . config('mail.mailers.smtp.username')
                        . ', pass_len=' . strlen((string) config('mail.mailers.smtp.password')) . ']'
                ]);
        }
    }

    /**
     * Show Reset Password form from email link
     */
    public function showResetPassword(Request $request, string $token)
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    /**
     * Process new password update
     */
    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => 'required|string',
            'email' => 'required|email',
            'password' => 'required|string|min:6|confirmed',
        ], [
            'password.min' => 'नया पासवर्ड कम से कम 6 अक्षरों का होना चाहिए।',
            'password.confirmed' => 'पासवर्ड और कन्फर्म पासवर्ड मेल नहीं खा रहे हैं।',
        ]);

        if (!Schema::hasTable('password_reset_tokens')) {
            return back()->withErrors(['email' => 'रीसेट टोकन अमान्य है। कृपया दोबारा अनुरोध करें।']);
        }

        $record = DB::table('password_reset_tokens')
            ->where('email', $request->email)
            ->first();

        if (!$record || !Hash::check($request->token, $record->token)) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'यह पासवर्ड रीसेट लिंक अमान्य है या पहले ही उपयोग किया जा चुका है।']);
        }

        if ($record->created_at && Carbon::parse($record->created_at)->addMinutes(60)->isPast()) {
            DB::table('password_reset_tokens')->where('email', $request->email)->delete();
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'यह पासवर्ड रीसेट लिंक 60 मिनट बाद एक्सपायर हो चुका है। कृपया नया लिंक मंगाएं।']);
        }

        $user = User::where('email', $request->email)->first();
        if (!$user) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'इस ईमेल से कोई यूजर नहीं मिला।']);
        }

        $user->password = Hash::make($request->password);
        $user->setRememberToken(Str::random(60));
        $user->save();

        DB::table('password_reset_tokens')->where('email', $request->email)->delete();

        AuditLog::log('Password Reset Completed', 'User', $user->id, ['email' => $user->email]);

        return redirect()->route('login')
            ->with('success', '🎉 आपका पासवर्ड सफलतापूर्वक अपडेट हो गया है! अब नए पासवर्ड से लॉगिन करें।');
    }

    /**
     * Show 3-Step Self-Service Dairy Registration Page
     */
    public function showDairyRegister()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        try {
            if (!Schema::hasTable('subscription_modules') || !Schema::hasTable('dairy_subscriptions')) {
                DairySubscription::ensureTablesAndSeed();
            }
            if (!Schema::hasTable('subscription_plans')) {
                SubscriptionPlan::ensurePlansTableAndSeed();
            }
        } catch (\Throwable $e) {
            // ignore on clean boot
        }

        $plans = collect();
        try {
            if (Schema::hasTable('subscription_plans')) {
                $plans = SubscriptionPlan::where('is_active', true)
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->get();
            }
        } catch (\Throwable $e) {
            $plans = collect();
        }

        $modules = collect();
        try {
            if (Schema::hasTable('subscription_modules')) {
                $modules = SubscriptionModule::where('status', 'active')
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->get();
            }
        } catch (\Throwable $e) {
            $modules = collect();
        }

        $states = [
            'Andhra Pradesh', 'Arunachal Pradesh', 'Assam', 'Bihar', 'Chhattisgarh',
            'Goa', 'Gujarat', 'Haryana', 'Himachal Pradesh', 'Jharkhand',
            'Karnataka', 'Kerala', 'Madhya Pradesh', 'Maharashtra', 'Manipur',
            'Meghalaya', 'Mizoram', 'Nagaland', 'Odisha', 'Punjab',
            'Rajasthan', 'Sikkim', 'Tamil Nadu', 'Telangana', 'Tripura',
            'Uttar Pradesh', 'Uttarakhand', 'West Bengal',
            'Andaman & Nicobar Islands', 'Chandigarh', 'Dadra & Nagar Haveli and Daman & Diu',
            'Delhi', 'Jammu & Kashmir', 'Ladakh', 'Lakshadweep', 'Puducherry',
        ];

        $collectionTypes = [
            'FAT only',
            'CLR only',
            'FAT + SNF',
            'FAT + CLR',
            'FAT + CLR + Auto SNF',
            'FAT + SNF + Auto CLR',
            'Liter Only',
        ];

        $milkTypes = [
            'Cow',
            'Buffalo',
            'Cow + Buffalo',
        ];

        $collectionShifts = [
            'Morning',
            'Evening',
            'Morning + Evening',
            'Auto (Morning + Evening)',
        ];

        $paymentPeriods = [
            '01-10, 11-20, 21-ME',
            '01-15, 16-ME',
            '01-ME',
            '01-05, 06-10, 11-15, 16-20, 21-25, 26-ME',
            '05-15, 16-25, 26-05',
            'Monday',
            'Tuesday',
            'Wednesday',
            'Thursday',
            'Friday',
            'Saturday',
            'Sunday',
        ];

        return view('auth.register', compact(
            'plans',
            'modules',
            'states',
            'collectionTypes',
            'milkTypes',
            'collectionShifts',
            'paymentPeriods'
        ));
    }

    /**
     * Step 1 AJAX: Validate personal info, check email/mobile uniqueness, and issue default OTP (1234).
     */
    public function sendRegisterOtp(Request $request)
    {
        $email = strtolower(trim((string) $request->input('email', '')));
        $mobileRaw = trim((string) $request->input('mobile', ''));
        $digits = preg_replace('/[^0-9]/', '', $mobileRaw);
        $mobile = strlen($digits) >= 10 ? substr($digits, -10) : $digits;

        $request->merge([
            'email' => $email,
            'mobile' => $mobile,
        ]);

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'email' => 'required|email|max:255',
            'mobile' => 'required|digits:10',
            'accept_terms' => 'accepted',
            'accept_privacy' => 'accepted',
            'referral_code' => 'nullable|string|max:50',
        ], [
            'first_name.required' => 'कृपया अपना First Name दर्ज करें।',
            'last_name.required' => 'कृपया अपना Last Name दर्ज करें।',
            'email.required' => 'कृपया लॉगिन के लिए Email दर्ज करें।',
            'email.email' => 'कृपया मान्य (Valid) Email पता दर्ज करें।',
            'mobile.required' => 'कृपया Mobile नंबर दर्ज करें।',
            'mobile.digits' => 'कृपया 10 अंकों का सही Mobile नंबर दर्ज करें।',
            'accept_terms.accepted' => 'कृपया Terms & Conditions स्वीकार करें।',
            'accept_privacy.accepted' => 'कृपया Privacy Policy स्वीकार करें।',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        if (User::whereRaw('LOWER(email) = ?', [$email])->exists()) {
            return response()->json([
                'success' => false,
                'message' => "यह Email ({$email}) पहले से पंजीकृत है। कृपया दूसरा Email दर्ज करें या Login करें।",
                'errors' => ['email' => ["Email already registered."]],
            ], 422);
        }

        $phoneCandidates = [$mobile, '0' . $mobile, '91' . $mobile, '+91' . $mobile];
        if (User::whereIn('phone', $phoneCandidates)->exists()) {
            return response()->json([
                'success' => false,
                'message' => "यह Mobile नंबर ({$mobile}) पहले से पंजीकृत है। कृपया दूसरा नंबर दर्ज करें।",
                'errors' => ['mobile' => ["Mobile number already registered."]],
            ], 422);
        }

        $defaultOtp = '1234';
        $request->session()->put('dairy_register_otp', [
            'otp' => $defaultOtp,
            'email' => $email,
            'mobile' => $mobile,
            'issued_at' => now()->timestamp,
        ]);

        return response()->json([
            'success' => true,
            'message' => "OTP ({$mobile}) के लिए तैयार है! कृपया नीचे OTP (1234) और पासवर्ड दर्ज करें।",
            'otp_hint' => $defaultOtp,
        ]);
    }

    /**
     * Step 3 Finish: Verify OTP, create Dairy + Dairy Admin + Branch + Center + 7-Day Free Trial Subscription.
     */
    public function registerDairy(Request $request)
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        $email = strtolower(trim((string) $request->input('email', '')));
        $mobileRaw = trim((string) $request->input('mobile', ''));
        $digits = preg_replace('/[^0-9]/', '', $mobileRaw);
        $mobile = strlen($digits) >= 10 ? substr($digits, -10) : $digits;

        $request->merge([
            'email' => $email,
            'mobile' => $mobile,
            'otp' => trim((string) $request->input('otp', '')),
        ]);

        $validated = $request->validate([
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'email' => 'required|email|max:255',
            'mobile' => 'required|digits:10',
            'otp' => 'required|string|max:10',
            'password' => 'required|string|min:6|confirmed',
            'accept_terms' => 'accepted',
            'accept_privacy' => 'accepted',
            'referral_code' => 'nullable|string|max:50',
            'dairy_name' => 'required|string|max:255',
            'village' => 'required|string|max:120',
            'taluka' => 'nullable|string|max:120',
            'district' => 'required|string|max:120',
            'state' => 'required|string|max:120',
            'collection_type' => 'required|string|max:100',
            'milk_type' => 'required|string|max:100',
            'collection_shift' => 'required|string|max:100',
            'payment_period' => 'required|string|max:100',
        ], [
            'first_name.required' => 'First Name आवश्यक है।',
            'last_name.required' => 'Last Name आवश्यक है।',
            'email.required' => 'Email आवश्यक है।',
            'mobile.digits' => '10 अंकों का मान्य Mobile नंबर दर्ज करें।',
            'otp.required' => 'कृपया OTP दर्ज करें (Default: 1234)।',
            'password.required' => 'कृपया कम से कम 6 अक्षरों का Password सेट करें।',
            'password.min' => 'Password कम से कम 6 अक्षरों का होना चाहिए।',
            'password.confirmed' => 'Password और Confirm Password मेल नहीं खा रहे हैं।',
            'dairy_name.required' => 'कृपया Dairy Name दर्ज करें।',
            'village.required' => 'कृपया Village दर्ज करें।',
            'district.required' => 'कृपया District दर्ज करें।',
            'state.required' => 'कृपया State चुनें।',
        ]);

        $sessionOtp = $request->session()->get('dairy_register_otp.otp', '1234');
        if ($validated['otp'] !== '1234' && $validated['otp'] !== (string) $sessionOtp) {
            return back()->withInput($request->except(['password', 'password_confirmation']))
                ->withErrors(['otp' => 'गलत OTP दर्ज किया गया है। कृपया सही OTP (1234) दर्ज करें।']);
        }

        if (User::whereRaw('LOWER(email) = ?', [$email])->exists()) {
            return back()->withInput($request->except(['password', 'password_confirmation']))
                ->withErrors(['email' => "Email '{$email}' पहले से किसी खाते में पंजीकृत है।"]);
        }

        $phoneCandidates = [$mobile, '0' . $mobile, '91' . $mobile, '+91' . $mobile];
        if (User::whereIn('phone', $phoneCandidates)->exists()) {
            return back()->withInput($request->except(['password', 'password_confirmation']))
                ->withErrors(['mobile' => "Mobile नंबर '{$mobile}' पहले से पंजीकृत है।"]);
        }

        try {
            if (!Schema::hasTable('dairies')) {
                Dairy::ensureMultiDairySetup();
            }
            if (!Schema::hasTable('dairy_subscriptions')) {
                DairySubscription::ensureTablesAndSeed();
            }

            $result = DB::transaction(function () use ($validated, $email, $mobile) {
                // Free up soft-deleted email/phone collision if any
                $trashedEmail = User::onlyTrashed()->whereRaw('LOWER(email) = ?', [$email])->first();
                if ($trashedEmail) {
                    $trashedEmail->email = 'del_' . $trashedEmail->id . '_' . time() . '_' . $trashedEmail->email;
                    $trashedEmail->save();
                }
                $trashedPhone = User::onlyTrashed()->where('phone', $mobile)->first();
                if ($trashedPhone) {
                    $trashedPhone->phone = null;
                    $trashedPhone->save();
                }

                // Generate unique Dairy Code e.g. SDW-1042
                $prefix = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $validated['dairy_name']), 0, 3)) ?: 'SDW';
                do {
                    $dairyCode = $prefix . '-' . rand(1000, 9999);
                } while (Dairy::withTrashed()->where('code', $dairyCode)->exists());

                $ownerFullName = trim($validated['first_name'] . ' ' . $validated['last_name']);
                $fullAddress = implode(', ', array_filter([
                    $validated['village'],
                    $validated['taluka'] ?? null,
                    $validated['district'],
                    $validated['state'],
                ]));

                $trialEndDate = Carbon::today()->addDays(7)->toDateString();

                $dairy = Dairy::create([
                    'name' => $validated['dairy_name'],
                    'code' => $dairyCode,
                    'owner_name' => $ownerFullName,
                    'phone' => $mobile,
                    'email' => $email,
                    'address' => $fullAddress,
                    'city' => $validated['district'],
                    'state' => $validated['state'],
                    'morning_shift_time' => '06:00 - 09:30',
                    'evening_shift_time' => '17:00 - 20:30',
                    'status' => 'active',
                    'subscription_end_date' => $trialEndDate,
                    'settings' => [
                        'first_name' => $validated['first_name'],
                        'last_name' => $validated['last_name'],
                        'village' => $validated['village'],
                        'taluka' => $validated['taluka'] ?? null,
                        'district' => $validated['district'],
                        'state' => $validated['state'],
                        'referral_code' => $validated['referral_code'] ?? null,
                        'collection_type' => $validated['collection_type'],
                        'milk_type' => $validated['milk_type'],
                        'collection_shift' => $validated['collection_shift'],
                        'payment_period' => $validated['payment_period'],
                        'registered_via' => 'self_signup_wizard',
                    ],
                ]);

                $user = User::create([
                    'name' => $ownerFullName,
                    'email' => $email,
                    'phone' => $mobile,
                    'password' => Hash::make($validated['password']),
                    'role' => User::ROLE_DAIRY_ADMIN,
                    'dairy_id' => $dairy->id,
                    'status' => 'active',
                ]);

                // Default Main Branch for the newly registered dairy
                $branch = Branch::create([
                    'dairy_id' => $dairy->id,
                    'name' => $validated['dairy_name'] . ' - Main Branch',
                    'code' => $dairyCode . '-BR1',
                    'phone' => $mobile,
                    'email' => $email,
                    'address' => $fullAddress,
                    'city' => $validated['district'],
                    'manager_id' => $user->id,
                    'status' => 'active',
                ]);

                // Default Collection Center for the newly registered dairy
                CollectionCenter::create([
                    'dairy_id' => $dairy->id,
                    'branch_id' => $branch->id,
                    'name' => $validated['dairy_name'] . ' Collection Center',
                    'code' => $dairyCode . '-CC1',
                    'location' => $fullAddress,
                    'morning_shift_time' => '06:00 - 09:30',
                    'evening_shift_time' => '17:00 - 20:30',
                    'operator_id' => $user->id,
                    'status' => 'active',
                ]);

                // Activate Free Trial (driven by Super Admin active trial plan if configured)
                $trialPlan = Schema::hasTable('subscription_plans')
                    ? SubscriptionPlan::where('is_trial', true)->where('is_active', true)->orderBy('sort_order')->first()
                    : null;

                $trialDays = max(1, (int) ($trialPlan?->duration_days ?: 7));
                $trialEndDate = Carbon::today()->addDays($trialDays)->toDateString();

                $dairy->subscription_end_date = $trialEndDate;
                $dairy->save();

                $allModules = is_array($trialPlan?->modules) && !empty($trialPlan->modules)
                    ? $trialPlan->modules
                    : [];

                if (empty($allModules) && Schema::hasTable('subscription_modules')) {
                    $allModules = SubscriptionModule::where('status', 'active')
                        ->orderBy('sort_order')
                        ->pluck('code')
                        ->toArray();
                }
                if (empty($allModules)) {
                    $allModules = ['procurement', 'milk_sales', 'fleet', 'products', 'expenses', 'pos_billing', 'delivery', 'staff', 'reports'];
                }

                DairySubscription::create([
                    'dairy_id' => $dairy->id,
                    'plan_name' => $trialPlan?->name ?: '7 Days Free Trial',
                    'modules' => $allModules,
                    'start_date' => Carbon::today()->toDateString(),
                    'end_date' => $trialEndDate,
                    'price_per_month' => 0.00,
                    'total_amount' => 0.00,
                    'payment_status' => 'paid',
                    'status' => 'active',
                    'notes' => "Auto-activated {$trialDays} Days Free Trial during self-registration." . (!empty($validated['referral_code']) ? ' Referral: ' . $validated['referral_code'] : ''),
                ]);

                // Seed initial per-dairy settings cleanly scoped to this new dairy_id (never touches Dairy #1)
                SystemSetting::ensureScopedSettingsSchema();
                $milkSetting = $validated['milk_type'] === 'Cow + Buffalo' ? 'Cow, Buffalo' : $validated['milk_type'];
                SystemSetting::set('dairy_name', $dairy->name, 'general', $dairy->id);
                SystemSetting::set('owner_name', $ownerFullName, 'general', $dairy->id);
                SystemSetting::set('phone', $mobile, 'general', $dairy->id);
                SystemSetting::set('email', $email, 'general', $dairy->id);
                SystemSetting::set('address', $fullAddress, 'general', $dairy->id);
                SystemSetting::set('collection_type', $validated['collection_type'], 'collection_setting', $dairy->id);
                SystemSetting::set('milk_type', $milkSetting, 'collection_setting', $dairy->id);
                SystemSetting::set('collection_shift', $validated['collection_shift'], 'collection_setting', $dairy->id);
                SystemSetting::set('payment_period', $validated['payment_period'], 'collection_setting', $dairy->id);

                return [$dairy, $user];
            });

            [$dairy, $user] = $result;

            $request->session()->forget('dairy_register_otp');

            Auth::login($user);
            $request->session()->regenerate();
            $request->session()->put('active_dairy_id', $dairy->id);
            $request->session()->put('impersonating_dairy_name', $dairy->name);
            $request->session()->put('impersonating_dairy_code', $dairy->code);

            AuditLog::log('Self Registered New Dairy', 'Dairy', $dairy->id, [
                'code' => $dairy->code,
                'email' => $user->email,
                'mobile' => $user->phone,
            ]);

            return redirect()->route('dashboard')
                ->with('success', "🎉 बधाई हो {$user->name}! आपकी डेयरी '{$dairy->name}' ({$dairy->code}) सफलतापूर्वक रजिस्टर हो गई है और 7 Days Free Trial चालू हो गया है!");
        } catch (\Throwable $e) {
            return back()->withInput($request->except(['password', 'password_confirmation']))
                ->withErrors(['register' => 'रजिस्ट्रेशन के दौरान त्रुटि आई: ' . $e->getMessage()]);
        }
    }
}
