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
use App\Models\Dairy;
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
        $request->session()->forget(['active_dairy_id', 'impersonating_dairy_name', 'impersonating_dairy_code']);
        if ($user->dairy_id && isset($dairy)) {
            $request->session()->put('active_dairy_id', $dairy->id);
            $request->session()->put('impersonating_dairy_name', $dairy->name);
            $request->session()->put('impersonating_dairy_code', $dairy->code);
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
                    'time' => now()->format('d M Y, h:i A'),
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
}
