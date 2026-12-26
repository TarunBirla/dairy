<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FarmerController;
use App\Http\Controllers\MilkCollectionController;
use App\Http\Controllers\RateChartController;
use App\Http\Controllers\FarmerSettlementController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\DeliveryController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\CustomerGroupController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\WebsiteController;
use App\Http\Controllers\MilkDispatchController;
use App\Http\Controllers\ProductBookingController;
use App\Http\Controllers\SmsController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\ProductSaleController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SupportTicketController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\DealerController;
use App\Http\Controllers\DealerPaymentController;
use App\Http\Controllers\FarmerAdvanceController;
use App\Http\Controllers\FarmerDeductionController;
use App\Http\Controllers\FarmerInvoiceController;
use App\Http\Controllers\MilkSaleController;
use App\Http\Controllers\BuyerController;
use App\Http\Controllers\VehicleController;
use App\Http\Controllers\DriverController;
use App\Http\Controllers\VehicleAdvanceController;
use App\Http\Controllers\LoadUnloadController;
use App\Http\Controllers\MobileDairyController;
use App\Http\Controllers\DeductionCategoryController;

// Public Website Pages
Route::get('/', [WebsiteController::class, 'home'])->name('home');
Route::get('/about', [WebsiteController::class, 'about'])->name('about');
Route::get('/products-catalogue', [WebsiteController::class, 'products'])->name('products.frontend');
Route::get('/contact', [WebsiteController::class, 'contact'])->name('contact');
Route::get('/privacy-policy', [WebsiteController::class, 'privacyPolicy'])->name('privacy-policy');

// Public / Guest Auth Routes
Route::get('login', [AuthController::class, 'showLogin'])->name('login');
Route::post('login', [AuthController::class, 'login'])->name('login.post');
Route::get('register', [AuthController::class, 'showDairyRegister'])->name('register.dairy');
Route::post('register/send-otp', [AuthController::class, 'sendRegisterOtp'])->name('register.dairy.send-otp');
Route::post('register', [AuthController::class, 'registerDairy'])->name('register.dairy.submit');
Route::get('forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
Route::post('forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');
Route::get('reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
Route::post('reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
Route::get('demo-login/{user}', [AuthController::class, 'demoLogin'])->name('login.demo');
Route::post('logout', [AuthController::class, 'logout'])->name('logout');

// One-Click Live Database Setup Route (Migrate + Seed + Diagnostics)
Route::match(['get', 'post'], '/setup-database', function (\Illuminate\Http\Request $request) {
    // If action is requested or auto-run
    $run = $request->query('run', false);
    $wipe = $request->query('wipe', false);

    $logs = [];
    $status = 'idle';

    if ($run) {
        try {
            ini_set('max_execution_time', '300');
            ini_set('memory_limit', '512M');

            // Step 1: Check Connection
            \Illuminate\Support\Facades\DB::connection()->getPdo();
            $logs[] = "✅ Database connection established successfully with database: " . config('database.connections.mysql.database');

            // Step 2: Wipe or Migrate
            if ($wipe) {
                \Illuminate\Support\Facades\Artisan::call('migrate:fresh', ['--force' => true]);
                $logs[] = "🔄 Tables wiped & freshly created:\n" . trim(\Illuminate\Support\Facades\Artisan::output());
            } else {
                \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
                $logs[] = "🔄 Migrations executed:\n" . trim(\Illuminate\Support\Facades\Artisan::output());
            }

            // Step 3: Run Database Seeders
            \Illuminate\Support\Facades\Artisan::call('db:seed', ['--force' => true]);
            $logs[] = "🌱 Database seeded with all initial data:\n" . trim(\Illuminate\Support\Facades\Artisan::output());

            // Step 4: Clear & optimize cache
            \Illuminate\Support\Facades\Artisan::call('optimize:clear');
            $logs[] = "🧹 Application cache cleared successfully.";

            $status = 'success';
        } catch (\Throwable $e) {
            $logs[] = "❌ Error: " . $e->getMessage();
            $status = 'error';
        }
    }

    $tablesCount = 0;
    $usersCount = 0;
    $dbConnected = false;
    $dbError = null;

    try {
        \Illuminate\Support\Facades\DB::connection()->getPdo();
        $dbConnected = true;
        $dbName = config('database.connections.mysql.database');
        $rawTables = \Illuminate\Support\Facades\DB::select('SHOW TABLES');
        $tablesCount = count($rawTables);
        if (\Illuminate\Support\Facades\Schema::hasTable('users')) {
            $usersCount = \App\Models\User::count();
        }
    } catch (\Throwable $e) {
        $dbError = $e->getMessage();
    }

    return view('install_db', compact('status', 'logs', 'tablesCount', 'usersCount', 'dbConnected', 'dbError', 'run'));
})->name('setup.database');
Route::get('/install-db', function () {
    return redirect()->route('setup.database', ['run' => 1]);
});

// Dedicated 1-Click Route to Migrate Deduction Categories Table
Route::match(['get', 'post'], '/migrate-deduction-categories', function () {
    try {
        \App\Models\DeductionCategory::ensureTableExistsAndSeeded();
        $count = \App\Models\DeductionCategory::count();
        $categories = \App\Models\DeductionCategory::all(['id', 'name', 'name_hi', 'code', 'status']);
        return response()->json([
            'status' => 'success',
            'message' => 'Table `deduction_categories` created and default categories seeded successfully!',
            'categories_count' => $count,
            'categories' => $categories
        ]);
    } catch (\Throwable $e) {
        return response()->json([
            'status' => 'error',
            'message' => $e->getMessage()
        ], 500);
    }
})->name('migrate-deduction-categories');

// Dedicated 1-Click Route to Migrate Shift Column on Rate Charts
Route::match(['get', 'post'], '/migrate-rate-charts-shift', function () {
    try {
        if (!\Illuminate\Support\Facades\Schema::hasColumn('rate_charts', 'shift')) {
            \Illuminate\Support\Facades\Schema::table('rate_charts', function (\Illuminate\Database\Schema\Blueprint $table) {
                $table->string('shift')->default('both')->nullable()->after('milk_type');
            });
            return response()->json([
                'status' => 'success',
                'message' => 'Column `shift` added to `rate_charts` table successfully!'
            ]);
        }
        return response()->json([
            'status' => 'already_exists',
            'message' => 'Column `shift` already exists in `rate_charts` table.'
        ]);
    } catch (\Throwable $e) {
        return response()->json([
            'status' => 'error',
            'message' => $e->getMessage()
        ], 500);
    }
})->name('migrate-rate-charts-shift');

// Dedicated 1-Click Multi-Dairy Migration & Backfill Route
Route::match(['get', 'post'], '/migrate-multi-dairy', function (\Illuminate\Http\Request $request) {
    try {
        $result = \App\Models\Dairy::ensureMultiDairySetup();
        $subResult = \App\Models\DairySubscription::ensureTablesAndSeed();
        $result['logs'] = array_merge($result['logs'] ?? [], $subResult['logs'] ?? []);

        if ($request->wantsJson() || $request->query('json')) {
            return response()->json($result);
        }

        $logs = $result['logs'] ?? [];
        $logHtml = '';
        foreach ($logs as $l) {
            $logHtml .= '<div class="py-0.5">' . htmlspecialchars($l) . '</div>';
        }

        $totalDairies = \App\Models\Dairy::count();
        $primaryDairy = \App\Models\Dairy::find(1);
        $primaryName = $primaryDairy ? htmlspecialchars($primaryDairy->name) : 'SmartDairyWala';

        $html = <<<HTML
<!DOCTYPE html>
<html lang="hi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Multi-Dairy Database Migration | Complete</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>body { font-family: 'Plus Jakarta Sans', sans-serif; }</style>
</head>
<body class="bg-slate-100 min-h-screen py-10 px-4 flex items-center justify-center">
    <div class="max-w-xl w-full bg-white rounded-3xl p-6 sm:p-8 border border-slate-200 shadow-xl space-y-6">
        <div class="flex items-center gap-3.5">
            <div class="w-12 h-12 rounded-2xl bg-emerald-100 text-emerald-600 flex items-center justify-center text-2xl font-bold shrink-0">
                ✓
            </div>
            <div>
                <h1 class="text-xl font-extrabold text-slate-900 leading-tight">Multi-Dairy Migration Successful!</h1>
                <p class="text-xs text-slate-500 mt-0.5">डेटाबेस मल्टी-डेयरी (Multi-Tenant) प्रणाली के लिए सफलतापूर्वक अपडेट हो गया है।</p>
            </div>
        </div>

        <div class="bg-slate-900 text-emerald-400 p-4 rounded-2xl text-xs font-mono space-y-1 overflow-x-auto max-h-56">
            {$logHtml}
        </div>

        <div class="bg-emerald-50 border border-emerald-200 p-4 rounded-2xl text-xs space-y-2 text-emerald-950">
            <p class="font-bold text-sm text-emerald-900 flex items-center gap-1.5">
                <span>✨ मुख्य बिंदु (Key Highlights):</span>
            </p>
            <ul class="space-y-1.5 list-disc list-inside text-emerald-800">
                <li><strong>प्राथमिक डेयरी (#1):</strong> '{$primaryName}' बना दी गई है और पुराना सारा डेटा (दूध, किसान, रेट, आदि) इसी डेयरी में सुरक्षित है।</li>
                <li><strong>मल्टी-डेयरी सपोर्ट:</strong> कुल डेयरियां: <strong>{$totalDairies}</strong>. सुपर एडमिन अब नई डेयरियां बना सकता है।</li>
                <li><strong>1-क्लिक डेयरी लॉगिन:</strong> सुपर एडमिन किसी भी डेयरी के आगे <strong>'Login as Dairy'</strong> दबाकर सीधे उसमें प्रवेश कर सकता है।</li>
                <li><strong>सुपर एडमिन लॉगिन:</strong> <code>superadmin@simpledairy.com</code> (पासवर्ड: <code>password</code>)</li>
            </ul>
        </div>

        <div class="flex flex-col sm:flex-row items-center gap-3 pt-2">
            <a href="/superadmin/dairies" class="w-full sm:flex-1 py-3 px-4 text-center rounded-xl font-bold text-xs bg-purple-600 hover:bg-purple-700 text-white transition shadow-sm">
                🏢 Open Super Admin Dairy List / सभी डेयरियां
            </a>
            <a href="/dashboard" class="w-full sm:flex-1 py-3 px-4 text-center rounded-xl font-bold text-xs bg-slate-800 hover:bg-slate-900 text-white transition shadow-sm">
                📊 Go to Dashboard / डैशबोर्ड
            </a>
        </div>
    </div>
</body>
</html>
HTML;
        return response($html);
    } catch (\Throwable $e) {
        return response()->json([
            'status' => 'error',
            'message' => $e->getMessage()
        ], 500);
    }
})->name('migrate-multi-dairy');

// Dedicated 1-Click Live Server DB Setup Route for Branches & Requests
Route::match(['get', 'post'], '/migrate-branches', function (\Illuminate\Http\Request $request) {
    try {
        $result = \App\Models\Dairy::ensureBranchSetup();
        $logs = $result['logs'] ?? [];

        if ($request->wantsJson() || $request->query('json')) {
            return response()->json($result, ($result['status'] ?? 'error') === 'success' ? 200 : 500);
        }

        $logHtml = '';
        foreach ($logs as $l) {
            $logHtml .= '<div class="py-0.5">' . htmlspecialchars($l) . '</div>';
        }
        $mainCount = (int) ($result['main_dairies_count'] ?? 0);
        $branchCount = (int) ($result['branches_count'] ?? 0);
        $statusBadge = ($result['status'] ?? '') === 'success'
            ? '<span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-700 font-bold text-xs">SUCCESS</span>'
            : '<span class="px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-700 font-bold text-xs">ERROR</span>';

        $html = <<<HTML
<!DOCTYPE html>
<html lang="hi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Branch Database Migration | SmartDairyWala</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen py-10 px-4 flex items-center justify-center">
    <div class="max-w-2xl w-full bg-white rounded-3xl shadow-xl border border-slate-200 p-7 space-y-5">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-extrabold text-slate-900">Branch &amp; Multi-Dairy DB Sync</h1>
                <p class="text-xs text-slate-500">Main Dairies: {$mainCount} | Branches: {$branchCount}</p>
            </div>
            {$statusBadge}
        </div>
        <div class="bg-slate-50 border border-slate-200 rounded-2xl p-4 text-xs font-mono text-slate-700 space-y-1 max-h-80 overflow-y-auto">
            {$logHtml}
        </div>
        <div class="flex flex-wrap gap-3">
            <a href="/superadmin/branches" class="px-4 py-2.5 rounded-xl bg-purple-600 hover:bg-purple-700 text-white text-xs font-bold">Open Super Admin Branches</a>
            <a href="/branches" class="px-4 py-2.5 rounded-xl bg-[#002e79] hover:bg-[#001f52] text-white text-xs font-bold">Open Dairy Branches</a>
            <a href="/dashboard" class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold">Dashboard</a>
        </div>
    </div>
</body>
</html>
HTML;
        return response($html);
    } catch (\Throwable $e) {
        return response()->json([
            'status' => 'error',
            'message' => $e->getMessage(),
        ], 500);
    }
})->name('migrate-branches');

// Dedicated 1-Click Live Server DB Setup Route for Staff Profile, Bank & Permissions Columns
Route::match(['get', 'post'], '/migrate-staff', function (\Illuminate\Http\Request $request) {
    try {
        $result = \App\Models\StaffAttendance::ensureStaffTables();
        $logs = $result['logs'] ?? [];

        if ($request->wantsJson() || $request->query('json')) {
            return response()->json($result, ($result['status'] ?? 'error') === 'success' ? 200 : 500);
        }

        $logHtml = '';
        foreach ($logs as $l) {
            $logHtml .= '<div class="py-0.5">' . htmlspecialchars($l) . '</div>';
        }
        $statusBadge = ($result['status'] ?? '') === 'success'
            ? '<span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-700 font-bold text-xs">SUCCESS</span>'
            : '<span class="px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-700 font-bold text-xs">ERROR</span>';

        $html = <<<HTML
<!DOCTYPE html>
<html lang="hi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Database Migration | SmartDairyWala</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen py-10 px-4 flex items-center justify-center">
    <div class="max-w-2xl w-full bg-white rounded-3xl shadow-xl border border-slate-200 p-7 space-y-5">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-extrabold text-slate-900">Staff Profile &amp; Permissions DB Sync</h1>
                <p class="text-xs text-slate-500">Users staff fields, bank details, and multi-dairy staff tables</p>
            </div>
            {$statusBadge}
        </div>
        <div class="bg-slate-50 border border-slate-200 rounded-2xl p-4 text-xs font-mono text-slate-700 space-y-1 max-h-80 overflow-y-auto">
            {$logHtml}
        </div>
        <div class="flex flex-wrap gap-3">
            <a href="/staff" class="px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold">Open Staff Management</a>
            <a href="/dashboard" class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold">Dashboard</a>
        </div>
    </div>
</body>
</html>
HTML;
        return response($html);
    } catch (\Throwable $e) {
        return response()->json([
            'status' => 'error',
            'message' => $e->getMessage(),
        ], 500);
    }
})->name('migrate-staff');

// Dedicated 1-Click Live Server DB Setup Route for Light/Dark Theme Persistence
Route::match(['get', 'post'], '/migrate-theme', function (\Illuminate\Http\Request $request) {
    try {
        $result = \App\Models\User::ensureThemeSchema();
        $logs = $result['logs'] ?? [];

        if ($request->wantsJson() || $request->query('json')) {
            return response()->json($result, ($result['status'] ?? 'error') === 'success' ? 200 : 500);
        }

        $logHtml = '';
        foreach ($logs as $l) {
            $logHtml .= '<div class="py-0.5">' . htmlspecialchars($l) . '</div>';
        }
        $statusBadge = ($result['status'] ?? '') === 'success'
            ? '<span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-700 font-bold text-xs">SUCCESS</span>'
            : '<span class="px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-700 font-bold text-xs">ERROR</span>';

        $html = <<<HTML
<!DOCTYPE html>
<html lang="hi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Theme Mode Database Sync | SmartDairyWala</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen py-10 px-4 flex items-center justify-center">
    <div class="max-w-xl w-full bg-white rounded-3xl shadow-xl border border-slate-200 p-7 space-y-5">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-extrabold text-slate-900">Light / Dark Mode DB Sync</h1>
                <p class="text-xs text-slate-500">Adds theme_mode column on users &amp; dairies (default: light)</p>
            </div>
            {$statusBadge}
        </div>
        <div class="bg-slate-50 border border-slate-200 rounded-2xl p-4 text-xs font-mono text-slate-700 space-y-1 max-h-72 overflow-y-auto">
            {$logHtml}
        </div>
        <div class="flex flex-wrap gap-3">
            <a href="/dashboard" class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold">Open Dashboard</a>
        </div>
    </div>
</body>
</html>
HTML;
        return response($html);
    } catch (\Throwable $e) {
        return response()->json([
            'status' => 'error',
            'message' => $e->getMessage(),
        ], 500);
    }
})->name('migrate-theme');

// Dedicated 1-Click Live Server DB Setup Route to scope farmers.farmer_code per dairy/branch
Route::match(['get', 'post'], '/migrate-farmer-codes', function (\Illuminate\Http\Request $request) {
    try {
        $result = \App\Models\Farmer::ensureScopedCodeSchema();
        $logs = $result['logs'] ?? [];

        if ($request->wantsJson() || $request->query('json')) {
            return response()->json($result, ($result['status'] ?? 'error') === 'success' ? 200 : 500);
        }

        $logHtml = '';
        foreach ($logs as $l) {
            $logHtml .= '<div class="py-0.5">' . htmlspecialchars($l) . '</div>';
        }
        $statusBadge = ($result['status'] ?? '') === 'success'
            ? '<span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-700 font-bold text-xs">SUCCESS</span>'
            : '<span class="px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-700 font-bold text-xs">ERROR</span>';

        $html = <<<HTML
<!DOCTYPE html>
<html lang="hi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Farmer Code Per-Dairy Scope Sync | SmartDairyWala</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen py-10 px-4 flex items-center justify-center">
    <div class="max-w-xl w-full bg-white rounded-3xl shadow-xl border border-slate-200 p-7 space-y-5">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-extrabold text-slate-900">Farmer Code Multi-Dairy &amp; Branch Sync</h1>
                <p class="text-xs text-slate-500">Drops global farmer_code unique index &amp; enables per-dairy unique codes</p>
            </div>
            {$statusBadge}
        </div>
        <div class="bg-slate-50 border border-slate-200 rounded-2xl p-4 text-xs font-mono text-slate-700 space-y-1 max-h-72 overflow-y-auto">
            {$logHtml}
        </div>
        <div class="flex flex-wrap gap-3">
            <a href="/farmers" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold">Open Farmers Master</a>
            <a href="/dashboard" class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold">Dashboard</a>
        </div>
    </div>
</body>
</html>
HTML;
        return response($html);
    } catch (\Throwable $e) {
        return response()->json([
            'status' => 'error',
            'message' => $e->getMessage(),
        ], 500);
    }
})->name('migrate-farmer-codes');

// Dedicated 1-Click Route for Subscriptions & Modules Migration
Route::match(['get', 'post'], '/migrate-subscriptions', function (\Illuminate\Http\Request $request) {
    try {
        $result = \App\Models\DairySubscription::ensureTablesAndSeed();
        $dairyResult = \App\Models\Dairy::ensureMultiDairySetup();
        $logs = array_merge($result['logs'] ?? [], $dairyResult['logs'] ?? []);

        if ($request->wantsJson() || $request->query('json')) {
            return response()->json([
                'status' => 'success',
                'message' => 'Subscription modules and tables migrated successfully!',
                'logs' => $logs
            ]);
        }

        $logHtml = '';
        foreach ($logs as $l) {
            $logHtml .= '<div class="py-0.5">' . htmlspecialchars($l) . '</div>';
        }

        $html = <<<HTML
<!DOCTYPE html>
<html lang="hi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subscription & Modules Migration | Complete</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>body { font-family: 'Plus Jakarta Sans', sans-serif; }</style>
</head>
<body class="bg-slate-100 min-h-screen py-10 px-4 flex items-center justify-center">
    <div class="max-w-xl w-full bg-white rounded-3xl p-6 sm:p-8 border border-slate-200 shadow-xl space-y-6">
        <div class="flex items-center gap-3.5">
            <div class="w-12 h-12 rounded-2xl bg-purple-100 text-purple-700 flex items-center justify-center text-2xl font-bold shrink-0">
                ✓
            </div>
            <div>
                <h1 class="text-xl font-extrabold text-slate-900 leading-tight">Subscriptions & Modules Ready!</h1>
                <p class="text-xs text-slate-500 mt-0.5">मॉड्यूल-वाइज़ सब्सक्रिप्शन सिस्टम और टेबल्स सफलतापूर्वक तैयार हैं।</p>
            </div>
        </div>

        <div class="bg-slate-900 text-purple-300 p-4 rounded-2xl text-xs font-mono space-y-1 overflow-x-auto max-h-56">
            {$logHtml}
        </div>

        <div class="bg-purple-50 border border-purple-200 p-4 rounded-2xl text-xs space-y-2 text-purple-950">
            <p class="font-bold text-sm text-purple-900 flex items-center gap-1.5">
                <span>✨ मुख्य अपडेट्स (Key Highlights):</span>
            </p>
            <ul class="space-y-1.5 list-disc list-inside text-purple-800">
                <li><strong>9 मॉड्यूल्स मास्टर:</strong> दूध संकलन, बिक्री, POS बिलिंग, डिलीवरी, उत्पाद, वाहन, खर्च, स्टाफ व रिपोर्ट्स जोड़े गए।</li>
                <li><strong>डेयरी #1 सुरक्षा:</strong> प्राइमरी डेयरी (SmartDairyWala) को सभी 9 मॉड्यूल्स का लाइफटाइम फुल एक्सेस एक्टिव है।</li>
                <li><strong>सुपर एडमिन कंट्रोल:</strong> अब सुपर एडमिन किसी भी डेयरी को मनचाहे मॉड्यूल का सब्सक्रिप्शन असाइन कर सकता है।</li>
            </ul>
        </div>

        <div class="flex flex-col sm:flex-row items-center gap-3 pt-2">
            <a href="/superadmin/subscriptions" class="w-full sm:flex-1 py-3 px-4 text-center rounded-xl font-bold text-xs bg-purple-600 hover:bg-purple-700 text-white transition shadow-sm">
                📋 Subscriptions Portal / सदस्यता
            </a>
            <a href="/dashboard" class="w-full sm:flex-1 py-3 px-4 text-center rounded-xl font-bold text-xs bg-slate-800 hover:bg-slate-900 text-white transition shadow-sm">
                📊 Go to Dashboard / डैशबोर्ड
            </a>
        </div>
    </div>
</body>
</html>
HTML;
        return response($html);
    } catch (\Throwable $e) {
        return response()->json([
            'status' => 'error',
            'message' => $e->getMessage()
        ], 500);
    }
})->name('migrate-subscriptions');

// Dedicated 1-Click Route for Notifications Inbox Table Upgrade
Route::match(['get', 'post'], '/migrate-notifications', function (\Illuminate\Http\Request $request) {
    try {
        $result = \App\Models\Notification::ensureNotificationTable();
        $logs = $result['logs'] ?? [];

        if ($request->wantsJson() || $request->query('json')) {
            return response()->json($result, ($result['status'] ?? 'success') === 'success' ? 200 : 500);
        }

        $logHtml = '';
        foreach ($logs as $l) {
            $logHtml .= '<div class="py-0.5">' . htmlspecialchars($l) . '</div>';
        }

        $html = <<<HTML
<!DOCTYPE html>
<html lang="hi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications Inbox Migration | SmartDairyWala</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>body { font-family: 'Plus Jakarta Sans', sans-serif; }</style>
</head>
<body class="bg-slate-100 min-h-screen py-10 px-4 flex items-center justify-center">
    <div class="max-w-xl w-full bg-white rounded-3xl p-6 sm:p-8 border border-slate-200 shadow-xl space-y-6">
        <div class="flex items-center gap-3.5">
            <div class="w-12 h-12 rounded-2xl bg-[#eef4ff] text-[#002e79] flex items-center justify-center text-2xl font-bold shrink-0">
                ✓
            </div>
            <div>
                <h1 class="text-xl font-extrabold text-slate-900 leading-tight">Notifications Inbox Ready!</h1>
                <p class="text-xs text-slate-500 mt-0.5">डेयरी नोटिफिकेशन इनबॉक्स और ऑटो-ट्रैकिंग टेबल सफलतापूर्वक अपडेट हो गई है।</p>
            </div>
        </div>

        <div class="bg-slate-900 text-blue-300 p-4 rounded-2xl text-xs font-mono space-y-1 overflow-x-auto max-h-56">
            {$logHtml}
        </div>

        <div class="flex flex-col sm:flex-row items-center gap-3 pt-2">
            <a href="/notifications" class="w-full sm:flex-1 py-3 px-4 text-center rounded-xl font-bold text-xs bg-[#002e79] hover:bg-[#001f52] text-white transition shadow-sm">
                🔔 Open Notifications Inbox
            </a>
            <a href="/dashboard" class="w-full sm:flex-1 py-3 px-4 text-center rounded-xl font-bold text-xs bg-slate-800 hover:bg-slate-900 text-white transition shadow-sm">
                📊 Go to Dashboard
            </a>
        </div>
    </div>
</body>
</html>
HTML;
        return response($html);
    } catch (\Throwable $e) {
        return response()->json([
            'status' => 'error',
            'message' => $e->getMessage()
        ], 500);
    }
})->name('migrate-notifications');

// Dedicated 1-Click Cache Clear Route (helpful on shared cPanel without SSH)
Route::match(['get', 'post'], '/clear-cache', function () {
    $wasCached = app()->configurationIsCached();
    $results = [];
    foreach (['config:clear', 'cache:clear', 'view:clear', 'route:clear'] as $cmd) {
        try {
            \Illuminate\Support\Facades\Artisan::call($cmd);
            $results[] = "✅ {$cmd}: " . trim(\Illuminate\Support\Facades\Artisan::output() ?: 'Cleared');
        } catch (\Throwable $e) {
            $results[] = "⚠️ {$cmd}: " . $e->getMessage();
        }
    }

    // Parse live .env mail settings (masking password, showing only length)
    $envMail = [];
    $envPath = base_path('.env');
    if (is_file($envPath)) {
        foreach (file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) continue;
            if (preg_match('/^(MAIL_[A-Z0-9_]+)=(.*)$/', $line, $m)) {
                $k = $m[1];
                $v = trim($m[2]);
                if ($k === 'MAIL_PASSWORD') {
                    $clean = trim($v, "\"'");
                    $envMail[$k] = 'Length=' . strlen($clean) . (str_contains($v, '#') && !str_starts_with($v, '"') && !str_starts_with($v, "'") ? ' (⚠️ Warning: unquoted # may truncate password!)' : ' (OK)');
                } else {
                    $envMail[$k] = $v;
                }
            }
        }
    }

    $logHtml = implode('', array_map(fn ($r) => '<div class="py-0.5">' . htmlspecialchars($r) . '</div>', $results));
    $envHtml = '';
    foreach ($envMail as $k => $v) {
        $envHtml .= '<tr class="border-b border-slate-100"><td class="py-1.5 px-3 font-mono font-bold text-slate-700">' . htmlspecialchars($k) . '</td><td class="py-1.5 px-3 font-mono text-slate-900">' . htmlspecialchars($v) . '</td></tr>';
    }
    $cacheNotice = $wasCached
        ? '<div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs font-bold">⚠️ Config cache पहले सक्रिय था और अभी साफ कर दिया गया है! अब .env की नई सेटिंग्स लागू हो गई हैं।</div>'
        : '<div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold">✅ सभी कैश साफ कर दिए गए हैं।</div>';

    return response(<<<HTML
<!DOCTYPE html>
<html lang="hi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cache Cleared | SmartDairyWala</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen py-10 px-4 flex items-center justify-center">
    <div class="max-w-xl w-full bg-white rounded-3xl p-6 sm:p-8 border border-slate-200 shadow-xl space-y-5">
        <h1 class="text-xl font-extrabold text-slate-900">Server Cache & Live .env Mail Status</h1>
        {$cacheNotice}
        <div class="bg-slate-900 text-emerald-300 p-4 rounded-2xl text-xs font-mono space-y-1">{$logHtml}</div>
        <div class="border border-slate-200 rounded-2xl overflow-hidden text-xs">
            <div class="bg-slate-50 px-3 py-2 font-bold text-slate-700 border-b border-slate-200">Live Server .env Mail Configuration:</div>
            <table class="w-full text-left">{$envHtml}</table>
        </div>
        <div class="flex gap-3">
            <a href="/forgot-password" class="flex-1 py-2.5 px-4 text-center rounded-xl bg-[#002e79] text-white text-xs font-bold">Test Forgot Password</a>
            <a href="/login" class="flex-1 py-2.5 px-4 text-center rounded-xl bg-slate-800 text-white text-xs font-bold">Go to Login</a>
        </div>
    </div>
</body>
</html>
HTML);
})->name('clear-cache');

// Dedicated 1-Click Staff & Sub-Module Permissions Migration Route
Route::match(['get', 'post'], '/migrate-staff-permissions', function () {
    try {
        $result = \App\Models\StaffAttendance::ensureStaffTables();
        foreach (['config:clear', 'cache:clear', 'view:clear', 'route:clear'] as $cmd) {
            try {
                \Illuminate\Support\Facades\Artisan::call($cmd);
            } catch (\Throwable $e) {
                // ignore
            }
        }
        $logsHtml = implode('', array_map(fn ($r) => '<div class="py-1 font-mono text-xs text-slate-700">• ' . htmlspecialchars($r) . '</div>', $result['logs'] ?? []));
        $html = <<<HTML
<!DOCTYPE html>
<html lang="hi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Permissions Setup | SmartDairyWala</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen py-10 px-4 flex items-center justify-center">
    <div class="max-w-xl w-full bg-white rounded-3xl p-6 sm:p-8 border border-slate-200 shadow-xl space-y-5">
        <div class="flex items-center gap-3">
            <div class="w-11 h-11 rounded-2xl bg-emerald-100 text-emerald-700 flex items-center justify-center font-black text-lg">✓</div>
            <div>
                <h1 class="text-xl font-extrabold text-slate-900">Staff Permissions & Dairy Scoping Updated!</h1>
                <p class="text-xs text-slate-500">dairy_id & sub-module permissions schema verify aur update ho gaya hai.</p>
            </div>
        </div>
        <div class="bg-slate-50 border border-slate-200 rounded-2xl p-4 space-y-1">{$logsHtml}</div>
        <div class="flex gap-3">
            <a href="/staff" class="flex-1 py-2.5 px-4 text-center rounded-xl bg-[#002e79] text-white text-xs font-bold">Open Staff Management</a>
            <a href="/dashboard" class="flex-1 py-2.5 px-4 text-center rounded-xl bg-slate-800 text-white text-xs font-bold">Go to Dashboard</a>
        </div>
    </div>
</body>
</html>
HTML;
        return response($html);
    } catch (\Throwable $e) {
        return response()->json([
            'status' => 'error',
            'message' => $e->getMessage(),
        ], 500);
    }
})->name('migrate-staff-permissions');

// Dedicated 1-Click Subscription Plans Table & Default Seed Route
Route::match(['get', 'post'], '/migrate-plans', function () {
    try {
        $plansRes = \App\Models\SubscriptionPlan::ensurePlansTableAndSeed();
        $subsRes = \App\Models\DairySubscription::ensureTablesAndSeed();
        $logs = array_merge($plansRes['logs'] ?? [], $subsRes['logs'] ?? []);
        foreach (['config:clear', 'cache:clear', 'view:clear', 'route:clear'] as $cmd) {
            try {
                \Illuminate\Support\Facades\Artisan::call($cmd);
            } catch (\Throwable $e) {
                // ignore
            }
        }
        $logsHtml = implode('', array_map(fn ($r) => '<div class="py-1 font-mono text-xs text-slate-700">• ' . htmlspecialchars($r) . '</div>', $logs));
        $html = <<<HTML
<!DOCTYPE html>
<html lang="hi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subscription Plans Setup | SmartDairyWala</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen py-10 px-4 flex items-center justify-center">
    <div class="max-w-xl w-full bg-white rounded-3xl p-6 sm:p-8 border border-slate-200 shadow-xl space-y-5">
        <div class="flex items-center gap-3">
            <div class="w-11 h-11 rounded-2xl bg-emerald-100 text-emerald-700 flex items-center justify-center font-black text-lg">✓</div>
            <div>
                <h1 class="text-xl font-extrabold text-slate-900">Subscription Plans Table &amp; Seed Ready!</h1>
                <p class="text-xs text-slate-500">subscription_plans टेबल बन गई है और डिफ़ॉल्ट प्लान्स लोड हो गए हैं।</p>
            </div>
        </div>
        <div class="bg-slate-50 border border-slate-200 rounded-2xl p-4 space-y-1">{$logsHtml}</div>
        <div class="flex gap-3">
            <a href="/superadmin/plans" class="flex-1 py-2.5 px-4 text-center rounded-xl bg-[#002e79] text-white text-xs font-bold">Manage Plans (Super Admin)</a>
            <a href="/register" class="flex-1 py-2.5 px-4 text-center rounded-xl bg-emerald-600 text-white text-xs font-bold">Open Register Page</a>
        </div>
    </div>
</body>
</html>
HTML;
        return response($html);
    } catch (\Throwable $e) {
        return response()->json([
            'status' => 'error',
            'message' => $e->getMessage(),
        ], 500);
    }
})->name('migrate-plans');

// Dedicated 1-Click Per-Dairy System Settings Isolation Route
Route::match(['get', 'post'], '/migrate-settings-scope', function () {
    try {
        $result = \App\Models\SystemSetting::ensureScopedSettingsSchema();
        foreach (['config:clear', 'cache:clear', 'view:clear', 'route:clear'] as $cmd) {
            try {
                \Illuminate\Support\Facades\Artisan::call($cmd);
            } catch (\Throwable $e) {
                // ignore
            }
        }
        $logsHtml = implode('', array_map(fn ($r) => '<div class="py-1 font-mono text-xs text-slate-700">• ' . htmlspecialchars($r) . '</div>', $result['logs'] ?? []));
        $html = <<<HTML
<!DOCTYPE html>
<html lang="hi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Per-Dairy Settings Isolation | SmartDairyWala</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen py-10 px-4 flex items-center justify-center">
    <div class="max-w-xl w-full bg-white rounded-3xl p-6 sm:p-8 border border-slate-200 shadow-xl space-y-5">
        <div class="flex items-center gap-3">
            <div class="w-11 h-11 rounded-2xl bg-emerald-100 text-emerald-700 flex items-center justify-center font-black text-lg">✓</div>
            <div>
                <h1 class="text-xl font-extrabold text-slate-900">Per-Dairy Settings Isolation Complete!</h1>
                <p class="text-xs text-slate-500">अब हर डेयरी की Center Information, Additions, Deductions व अन्य सेटिंग्स अलग-अलग रहेंगी।</p>
            </div>
        </div>
        <div class="bg-slate-50 border border-slate-200 rounded-2xl p-4 space-y-1">{$logsHtml}</div>
        <div class="flex gap-3">
            <a href="/settings/center-information" class="flex-1 py-2.5 px-4 text-center rounded-xl bg-[#002e79] text-white text-xs font-bold">Open Center Information</a>
            <a href="/farmers/create" class="flex-1 py-2.5 px-4 text-center rounded-xl bg-emerald-600 text-white text-xs font-bold">Check Farmer Form</a>
        </div>
    </div>
</body>
</html>
HTML;
        return response($html);
    } catch (\Throwable $e) {
        return response()->json([
            'status' => 'error',
            'message' => $e->getMessage(),
        ], 500);
    }
})->name('migrate-settings-scope');

// Dedicated 1-Click Per-Dairy Products SKU Scope Upgrade Route
Route::match(['get', 'post'], '/migrate-products-scope', function () {
    try {
        $result = \App\Models\Product::ensureScopedCodeSchema();
        foreach (['config:clear', 'cache:clear', 'view:clear', 'route:clear'] as $cmd) {
            try {
                \Illuminate\Support\Facades\Artisan::call($cmd);
            } catch (\Throwable $e) {
                // ignore
            }
        }
        $logsHtml = implode('', array_map(fn ($r) => '<div class="py-1 font-mono text-xs text-slate-700">• ' . htmlspecialchars($r) . '</div>', $result['logs'] ?? []));
        $html = <<<HTML
<!DOCTYPE html>
<html lang="hi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products SKU Isolation | SmartDairyWala</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen py-10 px-4 flex items-center justify-center">
    <div class="max-w-xl w-full bg-white rounded-3xl p-6 sm:p-8 border border-slate-200 shadow-xl space-y-5">
        <div class="flex items-center gap-3">
            <div class="w-11 h-11 rounded-2xl bg-emerald-100 text-emerald-700 flex items-center justify-center font-black text-lg">✓</div>
            <div>
                <h1 class="text-xl font-extrabold text-slate-900">Products Table Per-Dairy SKU Updated!</h1>
                <p class="text-xs text-slate-500">अब हर डेयरी में Product Code / SKU अलग-अलग रहेंगे और डुप्लीकेट कोड की समस्या नहीं आएगी।</p>
            </div>
        </div>
        <div class="bg-slate-50 border border-slate-200 rounded-2xl p-4 space-y-1">{$logsHtml}</div>
        <div class="flex gap-3">
            <a href="/products?open_create=1" class="flex-1 py-2.5 px-4 text-center rounded-xl bg-[#002e79] text-white text-xs font-bold">Add New Product</a>
            <a href="/products" class="flex-1 py-2.5 px-4 text-center rounded-xl bg-emerald-600 text-white text-xs font-bold">Open Products List</a>
        </div>
    </div>
</body>
</html>
HTML;
        return response($html);
    } catch (\Throwable $e) {
        return response()->json([
            'status' => 'error',
            'message' => $e->getMessage(),
        ], 500);
    }
})->name('migrate-products-scope');


// Public Farmer Bill Link (Phone-Verified Access from WhatsApp)
Route::get('/bill/{invoiceId}/{token}', [\App\Http\Controllers\FarmerInvoiceController::class, 'publicBill'])->name('public.farmer-bill');
Route::post('/bill/{invoiceId}/{token}', [\App\Http\Controllers\FarmerInvoiceController::class, 'verifyPublicBill'])->name('public.farmer-bill.verify');

// Dedicated 1-Click Direct SQL Sync for Existing Farmers -> Users Table
Route::match(['get', 'post'], '/sync-farmer-users', function () {
    @set_time_limit(300);
    ini_set('memory_limit', '512M');

    try {
        $db = \Illuminate\Support\Facades\DB::connection();
        $now = now()->format('Y-m-d H:i:s');

        $validUserIds = $db->table('users')->whereNull('deleted_at')->pluck('id')->all();
        $validUserSet = array_flip($validUserIds);

        $farmers = $db->table('farmers')
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->get();

        $totalChecked = count($farmers);
        $alreadyLinked = 0;
        $created = 0;
        $linked = 0;
        $skippedNoPhone = 0;
        $skippedConflict = 0;
        $errorLogs = [];

        foreach ($farmers as $f) {
            if (!empty($f->user_id) && isset($validUserSet[(int) $f->user_id])) {
                $alreadyLinked++;
                continue;
            }

            $phone = trim((string) ($f->phone ?? ''));
            $digits = preg_replace('/\D+/', '', $phone);
            if (strlen($digits) < 6) {
                $skippedNoPhone++;
                continue;
            }

            $normalized = strlen($digits) >= 10 ? substr($digits, -10) : $digits;
            $phoneCandidates = array_values(array_unique(array_filter([
                $phone,
                $digits,
                $normalized,
                '91' . $normalized,
                '+91' . $normalized,
            ])));

            try {
                $existingUser = $db->table('users')
                    ->whereIn('phone', $phoneCandidates)
                    ->first();

                if ($existingUser) {
                    if ($existingUser->deleted_at === null && $existingUser->role === 'farmer') {
                        $db->table('farmers')->where('id', $f->id)->update([
                            'user_id' => $existingUser->id,
                            'updated_at' => $now,
                        ]);
                        $validUserSet[(int) $existingUser->id] = true;
                        $linked++;
                    } else {
                        $skippedConflict++;
                    }
                    continue;
                }

                $email = 'farmer.' . $normalized . '@smartdairywala.com';
                if ($db->table('users')->where('email', $email)->exists()) {
                    $email = 'farmer.' . $f->id . '.' . $normalized . '@smartdairywala.com';
                    if ($db->table('users')->where('email', $email)->exists()) {
                        $email = 'farmer.' . $f->id . '.' . mt_rand(1000, 9999) . '@smartdairywala.com';
                    }
                }

                $hashedPassword = \Illuminate\Support\Facades\Hash::make($normalized, ['rounds' => 10]);
                $userStatus = (($f->status ?? 'active') === 'active') ? 'active' : 'inactive';

                $newUserId = $db->table('users')->insertGetId([
                    'name' => trim((string) ($f->name ?? '')) ?: ('Farmer ' . ($f->farmer_code ?? $f->id)),
                    'email' => $email,
                    'phone' => $phone,
                    'role' => 'farmer',
                    'dairy_id' => $f->dairy_id,
                    'branch_id' => $f->branch_id,
                    'status' => $userStatus,
                    'password' => $hashedPassword,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                $db->table('farmers')->where('id', $f->id)->update([
                    'user_id' => $newUserId,
                    'updated_at' => $now,
                ]);

                $validUserSet[(int) $newUserId] = true;
                $created++;
            } catch (\Throwable $e) {
                $skippedConflict++;
                if (count($errorLogs) < 10) {
                    $errorLogs[] = "Farmer #{$f->id} ({$f->name}): " . $e->getMessage();
                }
            }
        }

        foreach (['config:clear', 'cache:clear', 'view:clear', 'route:clear'] as $cmd) {
            try {
                \Illuminate\Support\Facades\Artisan::call($cmd);
            } catch (\Throwable $e) {
                // ignore
            }
        }

        $errHtml = empty($errorLogs)
            ? '<div class="py-1 font-mono text-xs text-emerald-700">• No SQL errors encountered.</div>'
            : implode('', array_map(fn ($r) => '<div class="py-1 font-mono text-xs text-rose-700">• ' . htmlspecialchars($r) . '</div>', $errorLogs));

        $html = <<<HTML
<!DOCTYPE html>
<html lang="hi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sync Farmer Users | SmartDairyWala</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen py-10 px-4 flex items-center justify-center">
    <div class="max-w-xl w-full bg-white rounded-3xl p-6 sm:p-8 border border-slate-200 shadow-xl space-y-5">
        <div class="flex items-center gap-3">
            <div class="w-11 h-11 rounded-2xl bg-emerald-100 text-emerald-700 flex items-center justify-center font-black text-lg">✓</div>
            <div>
                <h1 class="text-xl font-extrabold text-slate-900">Farmer → Users SQL Sync Complete!</h1>
                <p class="text-xs text-slate-500">सभी मौजूदा किसानों के लॉगिन अकाउंट सीधे users टेबल में बन/लिंक हो गए हैं। (Default Password = 10-digit Mobile)</p>
            </div>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-center">
            <div class="bg-slate-50 border border-slate-200 rounded-2xl p-3">
                <div class="text-2xl font-black text-slate-800">{$totalChecked}</div>
                <div class="text-[11px] font-bold text-slate-500 uppercase">Total Farmers</div>
            </div>
            <div class="bg-emerald-50 border border-emerald-200 rounded-2xl p-3">
                <div class="text-2xl font-black text-emerald-700">{$created}</div>
                <div class="text-[11px] font-bold text-emerald-600 uppercase">New Users Created</div>
            </div>
            <div class="bg-blue-50 border border-blue-200 rounded-2xl p-3">
                <div class="text-2xl font-black text-blue-700">{$linked}</div>
                <div class="text-[11px] font-bold text-blue-600 uppercase">Existing Linked</div>
            </div>
            <div class="bg-slate-50 border border-slate-200 rounded-2xl p-3">
                <div class="text-2xl font-black text-slate-700">{$alreadyLinked}</div>
                <div class="text-[11px] font-bold text-slate-500 uppercase">Already Synced</div>
            </div>
            <div class="bg-amber-50 border border-amber-200 rounded-2xl p-3">
                <div class="text-2xl font-black text-amber-700">{$skippedNoPhone}</div>
                <div class="text-[11px] font-bold text-amber-600 uppercase">Skipped (No Phone)</div>
            </div>
            <div class="bg-rose-50 border border-rose-200 rounded-2xl p-3">
                <div class="text-2xl font-black text-rose-700">{$skippedConflict}</div>
                <div class="text-[11px] font-bold text-rose-600 uppercase">Conflict / Skipped</div>
            </div>
        </div>
        <div class="bg-slate-50 border border-slate-200 rounded-2xl p-4 space-y-1">{$errHtml}</div>
        <div class="flex gap-3">
            <a href="/farmers" class="flex-1 py-2.5 px-4 text-center rounded-xl bg-[#002e79] text-white text-xs font-bold">Open Farmers Master</a>
            <a href="/login" class="flex-1 py-2.5 px-4 text-center rounded-xl bg-emerald-600 text-white text-xs font-bold">Open Login Page</a>
        </div>
    </div>
</body>
</html>
HTML;
        return response($html);
    } catch (\Throwable $e) {
        return response()->json([
            'status' => 'error',
            'message' => $e->getMessage(),
        ], 500);
    }
})->name('sync-farmer-users');

// Dedicated 1-Click Database Migration Route
Route::match(['get', 'post'], '/migrate', function (\Illuminate\Http\Request $request) {
    ini_set('max_execution_time', '300');
    ini_set('memory_limit', '512M');

    $logs = [];
    $status = 'success';
    $errorMessage = null;
    $artisanOutput = '';
    $autoRun = $request->query('run', '1') !== '0'; // Runs automatically on visit by default
    $fresh = $request->query('fresh', false) || $request->query('wipe', false);

    $dbConnected = false;
    $dbName = config('database.connections.mysql.database');
    $tables = [];

    try {
        \Illuminate\Support\Facades\DB::connection()->getPdo();
        $dbConnected = true;
        $logs[] = "✅ Database connection established with: " . $dbName;
    } catch (\Throwable $e) {
        $dbConnected = false;
        $status = 'error';
        $errorMessage = $e->getMessage();
        $logs[] = "❌ Database Connection Failed: " . $e->getMessage();
    }

    if ($dbConnected && $autoRun) {
        try {
            // Step 1: Execute Artisan Migrations
            if ($fresh) {
                \Illuminate\Support\Facades\Artisan::call('migrate:fresh', ['--force' => true]);
                $artisanOutput = trim(\Illuminate\Support\Facades\Artisan::output());
                $logs[] = "🔄 Fresh Migration executed (tables wiped & recreated):\n" . ($artisanOutput ?: 'Done.');
            } else {
                \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
                $artisanOutput = trim(\Illuminate\Support\Facades\Artisan::output());
                $logs[] = "🚀 Artisan migrate executed:\n" . ($artisanOutput ?: 'Nothing to migrate. All migrations are already up to date.');
            }

            // Step 2: Defensive verification for Mobile Dairy Emergency Funds table
            if (!\Illuminate\Support\Facades\Schema::hasTable('farmer_emergency_funds')) {
                \Illuminate\Support\Facades\Schema::create('farmer_emergency_funds', function (\Illuminate\Database\Schema\Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('farmer_id');
                    $table->string('reference_no', 50)->unique();
                    $table->decimal('amount', 12, 2);
                    $table->decimal('recovered_amount', 12, 2)->default(0.00);
                    $table->decimal('balance', 12, 2)->default(0.00);
                    $table->date('request_date');
                    $table->string('reason');
                    $table->string('approved_by')->nullable();
                    $table->string('disbursement_method', 30)->default('Cash');
                    $table->boolean('allow_settlement_recovery')->default(false);
                    $table->string('status', 30)->default('disbursed');
                    $table->text('notes')->nullable();
                    $table->timestamps();
                    $table->softDeletes();
                    $table->foreign('farmer_id')->references('id')->on('farmers')->onDelete('cascade');
                });
                $logs[] = "✅ Created `farmer_emergency_funds` table for Smart Dairy suite.";
            }

            // Step 2.1: Defensive verification for Farmer Pricing Type & Rate Chart Assignment
            if (!\Illuminate\Support\Facades\Schema::hasColumn('farmers', 'pricing_type')) {
                \Illuminate\Support\Facades\Schema::table('farmers', function (\Illuminate\Database\Schema\Blueprint $table) {
                    $table->string('pricing_type', 30)->default('rate_chart')->after('rate_chart_id');
                });
                $logs[] = "✅ Added `pricing_type` column to `farmers` table.";
            } else {
                $logs[] = "ℹ️ Verified `pricing_type` on `farmers` table exists.";
            }

            // Step 2.2: Defensive verification for Milk Collections Pricing Type & Rate Chart reference
            if (!\Illuminate\Support\Facades\Schema::hasColumn('milk_collections', 'pricing_type')) {
                \Illuminate\Support\Facades\Schema::table('milk_collections', function (\Illuminate\Database\Schema\Blueprint $table) {
                    $table->string('pricing_type', 30)->nullable()->after('applied_rate');
                });
                $logs[] = "✅ Added `pricing_type` column to `milk_collections` table.";
            }
            if (!\Illuminate\Support\Facades\Schema::hasColumn('milk_collections', 'rate_chart_id')) {
                \Illuminate\Support\Facades\Schema::table('milk_collections', function (\Illuminate\Database\Schema\Blueprint $table) {
                    $table->foreignId('rate_chart_id')->nullable()->after('pricing_type')->constrained('rate_charts')->nullOnDelete();
                });
                $logs[] = "✅ Added `rate_chart_id` foreign key to `milk_collections` table.";
            } else {
                $logs[] = "ℹ️ Verified `pricing_type` and `rate_chart_id` on `milk_collections` exist.";
            }

            // Step 3: Clear all application, route, view and config caches
            \Illuminate\Support\Facades\Artisan::call('optimize:clear');
            $logs[] = "🧹 Application cache cleared successfully.";

            $status = 'success';
        } catch (\Throwable $e) {
            $status = 'error';
            $errorMessage = $e->getMessage();
            $logs[] = "❌ Migration Error: " . $e->getMessage();
        }

        // Also ensure Notifications Inbox schema is upgraded
        try {
            $notifSetup = \App\Models\Notification::ensureNotificationTable();
            if (!empty($notifSetup['logs'])) {
                $logs = array_merge($logs, $notifSetup['logs']);
            }
        } catch (\Throwable $e) {
            // ignore
        }

        // Also ensure Staff tables dairy_id & users.permissions schema is upgraded
        try {
            $staffSetup = \App\Models\StaffAttendance::ensureStaffTables();
            if (!empty($staffSetup['logs'])) {
                $logs = array_merge($logs, $staffSetup['logs']);
            }
        } catch (\Throwable $e) {
            // ignore
        }

        // Also ensure Subscription Plans table & default plans exist
        try {
            $planSetup = \App\Models\SubscriptionPlan::ensurePlansTableAndSeed();
            if (!empty($planSetup['logs'])) {
                $logs = array_merge($logs, $planSetup['logs']);
            }
        } catch (\Throwable $e) {
            // ignore
        }

        // Also ensure SystemSetting per-dairy isolation (dairy_id + composite unique index)
        try {
            $settingsSetup = \App\Models\SystemSetting::ensureScopedSettingsSchema();
            if (!empty($settingsSetup['logs'])) {
                $logs = array_merge($logs, $settingsSetup['logs']);
            }
        } catch (\Throwable $e) {
            // ignore
        }

        // Also ensure products.code is scoped per dairy_id
        try {
            $productSetup = \App\Models\Product::ensureScopedCodeSchema();
            if (!empty($productSetup['logs'])) {
                $logs = array_merge($logs, $productSetup['logs']);
            }
        } catch (\Throwable $e) {
            // ignore
        }
    }

    if ($dbConnected) {
        try {
            $rawTables = \Illuminate\Support\Facades\DB::select('SHOW TABLES');
            foreach ($rawTables as $t) {
                $tObj = (array) $t;
                $tables[] = reset($tObj);
            }
        } catch (\Throwable $e) {
            // ignore
        }
    }

    $tablesCount = count($tables);

    if ($request->wantsJson() || $request->query('json')) {
        return response()->json([
            'status' => $status,
            'message' => $status === 'success' ? 'Database migrations completed successfully!' : 'Migration encountered an error.',
            'error' => $errorMessage,
            'database' => $dbName,
            'total_tables' => $tablesCount,
            'tables' => $tables,
            'logs' => $logs,
            'artisan_output' => $artisanOutput,
        ], $status === 'success' ? 200 : 500, [], JSON_PRETTY_PRINT);
    }

    return view('migrate', compact('status', 'logs', 'tablesCount', 'tables', 'dbConnected', 'dbName', 'errorMessage', 'artisanOutput', 'autoRun', 'fresh'));
})->name('migrate');

Route::get('/run-migrate', function () {
    return redirect()->route('migrate');
});
Route::get('/artisan-migrate', function () {
    return redirect()->route('migrate');
});
Route::get('/db-migrate', function () {
    return redirect()->route('migrate');
});

// Dedicated 1-Click Route to Add All Dispatch Columns directly to MySQL Database
Route::get('/migrate-dispatch', function () {
    $results = [];
    $errors = [];

    // Columns schema definitions
    $columnsToAdd = [
        'from_date' => "ALTER TABLE `milk_dispatches` ADD COLUMN `from_date` date NULL AFTER `dispatch_number`",
        'from_shift' => "ALTER TABLE `milk_dispatches` ADD COLUMN `from_shift` varchar(20) NOT NULL DEFAULT 'Morning' AFTER `from_date`",
        'to_date' => "ALTER TABLE `milk_dispatches` ADD COLUMN `to_date` date NULL AFTER `from_shift`",
        'to_shift' => "ALTER TABLE `milk_dispatches` ADD COLUMN `to_shift` varchar(20) NOT NULL DEFAULT 'Morning' AFTER `to_date`",
        'challan_date' => "ALTER TABLE `milk_dispatches` ADD COLUMN `challan_date` date NULL AFTER `to_shift`",
        'challan_number' => "ALTER TABLE `milk_dispatches` ADD COLUMN `challan_number` varchar(50) NULL AFTER `challan_date`",
        'dispatch_type' => "ALTER TABLE `milk_dispatches` ADD COLUMN `dispatch_type` varchar(30) NOT NULL DEFAULT 'Can' AFTER `challan_number`",
        'drop_location' => "ALTER TABLE `milk_dispatches` ADD COLUMN `drop_location` varchar(191) NULL AFTER `dispatch_type`",
        'milk_type' => "ALTER TABLE `milk_dispatches` ADD COLUMN `milk_type` varchar(30) NOT NULL DEFAULT 'Cow' AFTER `drop_location`",
        'purchase_qty' => "ALTER TABLE `milk_dispatches` ADD COLUMN `purchase_qty` decimal(10,2) NOT NULL DEFAULT '0.00' AFTER `milk_type`",
        'milk_quality' => "ALTER TABLE `milk_dispatches` ADD COLUMN `milk_quality` varchar(30) NOT NULL DEFAULT 'Good' AFTER `purchase_qty`",
        'quantity_ltr' => "ALTER TABLE `milk_dispatches` ADD COLUMN `quantity_ltr` decimal(10,2) NOT NULL DEFAULT '0.00' AFTER `milk_quality`",
        'prev_balance' => "ALTER TABLE `milk_dispatches` ADD COLUMN `prev_balance` decimal(10,2) NOT NULL DEFAULT '0.00' AFTER `quantity_ltr`",
        'balance' => "ALTER TABLE `milk_dispatches` ADD COLUMN `balance` decimal(10,2) NOT NULL DEFAULT '0.00' AFTER `prev_balance`",
        'loss' => "ALTER TABLE `milk_dispatches` ADD COLUMN `loss` decimal(10,2) NOT NULL DEFAULT '0.00' AFTER `balance`",
        'clr' => "ALTER TABLE `milk_dispatches` ADD COLUMN `clr` decimal(6,2) NULL AFTER `snf`",
        'can_number' => "ALTER TABLE `milk_dispatches` ADD COLUMN `can_number` varchar(50) NULL AFTER `clr`",
        'acidity' => "ALTER TABLE `milk_dispatches` ADD COLUMN `acidity` decimal(5,2) NULL AFTER `can_number`",
        'amount' => "ALTER TABLE `milk_dispatches` ADD COLUMN `amount` decimal(12,2) NOT NULL DEFAULT '0.00' AFTER `acidity`",
        'route_name' => "ALTER TABLE `milk_dispatches` ADD COLUMN `route_name` varchar(191) NULL AFTER `amount`",
        'vehicle_in_time' => "ALTER TABLE `milk_dispatches` ADD COLUMN `vehicle_in_time` varchar(20) NULL AFTER `route_name`",
        'vehicle_out_time' => "ALTER TABLE `milk_dispatches` ADD COLUMN `vehicle_out_time` varchar(20) NULL AFTER `vehicle_in_time`",
        'seal_number' => "ALTER TABLE `milk_dispatches` ADD COLUMN `seal_number` varchar(50) NULL AFTER `vehicle_out_time`",
        'chamber_number' => "ALTER TABLE `milk_dispatches` ADD COLUMN `chamber_number` varchar(50) NULL AFTER `seal_number`",
        'headload_kms' => "ALTER TABLE `milk_dispatches` ADD COLUMN `headload_kms` decimal(8,2) NOT NULL DEFAULT '0.00' AFTER `chamber_number`",
        'difference' => "ALTER TABLE `milk_dispatches` ADD COLUMN `difference` decimal(10,2) NOT NULL DEFAULT '0.00' AFTER `headload_kms`",
    ];

    try {
        // Ensure table exists
        if (!\Illuminate\Support\Facades\Schema::hasTable('milk_dispatches')) {
            \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
            $results[] = "Created base table 'milk_dispatches' via artisan migrate.";
        }

        // Fix status column to varchar(50) so 'completed' or any status works without enum truncation error
        try {
            \Illuminate\Support\Facades\DB::statement("ALTER TABLE `milk_dispatches` MODIFY COLUMN `status` varchar(50) NOT NULL DEFAULT 'completed'");
            \Illuminate\Support\Facades\DB::statement("UPDATE `milk_dispatches` SET `status` = 'completed' WHERE `status` IS NULL OR `status` = 'delivered' OR `status` = 'prepared'");
            $results[] = "✅ Modified column `status` to varchar(50) and normalized existing records to 'completed'";
        } catch (\Throwable $ex) {
            $results[] = "Notice on status alter: " . $ex->getMessage();
        }

        // Check each column and add if missing
        foreach ($columnsToAdd as $colName => $sql) {
            if (!\Illuminate\Support\Facades\Schema::hasColumn('milk_dispatches', $colName)) {
                \Illuminate\Support\Facades\DB::statement($sql);
                $results[] = "✅ Added column: `{$colName}`";
            } else {
                $results[] = "ℹ️ Column `{$colName}` already exists.";
            }
        }

        // Run artisan migration as well
        \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
        $artisanOut = trim(\Illuminate\Support\Facades\Artisan::output());
        if ($artisanOut) {
            $results[] = "🚀 Artisan output: " . $artisanOut;
        }

        // Clear view & route cache
        \Illuminate\Support\Facades\Artisan::call('optimize:clear');
        $results[] = "🧹 Cache cleared successfully.";

        $currentCols = \Illuminate\Support\Facades\Schema::getColumnListing('milk_dispatches');

        return response()->json([
            'status' => 'success',
            'message' => 'All dispatch parameters added to MySQL milk_dispatches table successfully!',
            'actions_performed' => $results,
            'total_columns' => count($currentCols),
            'columns_in_table' => $currentCols,
        ], 200, [], JSON_PRETTY_PRINT);

    } catch (\Throwable $e) {
        return response()->json([
            'status' => 'error',
            'message' => $e->getMessage(),
            'partial_actions' => $results,
        ], 500, [], JSON_PRETTY_PRINT);
    }
});

// Dedicated 1-Click Route to Migrate & Create Load / Unload Tables on Live Server
Route::get('/migrate-load-unload', function () {
    $results = [];
    try {
        // 1. Create product_loads table if not exists
        if (!\Illuminate\Support\Facades\Schema::hasTable('product_loads')) {
            \Illuminate\Support\Facades\Schema::create('product_loads', function (\Illuminate\Database\Schema\Blueprint $table) {
                $table->id();
                $table->string('load_type', 30)->default('counter_sale');
                $table->date('date');
                $table->unsignedBigInteger('delivery_person_id')->nullable();
                $table->string('delivery_person_name')->nullable();
                $table->string('delivery_person_phone', 20)->nullable();
                $table->string('shift', 20)->default('Morning');
                $table->text('remark')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
            $results[] = "✅ Created table: `product_loads`";
        } else {
            $results[] = "ℹ️ Table `product_loads` already exists.";
        }

        // 2. Create product_load_items table if not exists
        if (!\Illuminate\Support\Facades\Schema::hasTable('product_load_items')) {
            \Illuminate\Support\Facades\Schema::create('product_load_items', function (\Illuminate\Database\Schema\Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('product_load_id');
                $table->unsignedBigInteger('product_id')->nullable();
                $table->string('product_name');
                $table->decimal('quantity', 10, 2)->default(0.00);
                $table->timestamps();

                $table->foreign('product_load_id')->references('id')->on('product_loads')->onDelete('cascade');
            });
            $results[] = "✅ Created table: `product_load_items`";
        } else {
            $results[] = "ℹ️ Table `product_load_items` already exists.";
        }

        // 3. Try to run standard artisan migrate safely
        try {
            \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
            $artOut = trim(\Illuminate\Support\Facades\Artisan::output());
            if ($artOut) {
                $results[] = "🚀 Artisan migrate: " . $artOut;
            }
        } catch (\Throwable $migEx) {
            $results[] = "Notice on artisan migrate: " . $migEx->getMessage();
        }

        // 4. Clear cache
        \Illuminate\Support\Facades\Artisan::call('optimize:clear');
        $results[] = "🧹 Cache cleared successfully.";

        return response()->json([
            'status' => 'success',
            'message' => 'Load / Unload tables (product_loads, product_load_items) created successfully in MySQL!',
            'actions_performed' => $results,
            'tables' => [
                'product_loads' => \Illuminate\Support\Facades\Schema::hasTable('product_loads'),
                'product_load_items' => \Illuminate\Support\Facades\Schema::hasTable('product_load_items'),
            ]
        ], 200, [], JSON_PRETTY_PRINT);

    } catch (\Throwable $e) {
        return response()->json([
            'status' => 'error',
            'message' => $e->getMessage(),
            'partial_actions' => $results
        ], 500, [], JSON_PRETTY_PRINT);
    }
});

// Dedicated 1-Click Route to Ensure Drivers & Vehicle Columns on Live Server
Route::get('/migrate-drivers', function () {
    $results = [];
    try {
        if (!\Illuminate\Support\Facades\Schema::hasTable('drivers')) {
            \Illuminate\Support\Facades\Schema::create('drivers', function (\Illuminate\Database\Schema\Blueprint $table) {
                $table->id();
                $table->string('driver_code')->unique();
                $table->string('name');
                $table->string('phone')->nullable();
                $table->string('license_number')->nullable();
                $table->string('aadhaar_card_no')->nullable();
                $table->string('pan_card_no')->nullable();
                $table->string('account_holder')->nullable();
                $table->string('account_number')->nullable();
                $table->string('bank_name')->nullable();
                $table->string('ifsc_code')->nullable();
                $table->string('bank_branch')->nullable();
                $table->string('status')->default('active');
                $table->text('address')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
            $results[] = "✅ Created table: `drivers`";
        } else {
            $results[] = "ℹ️ Table `drivers` already exists.";
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('vehicles')) {
            if (!\Illuminate\Support\Facades\Schema::hasColumn('vehicles', 'driver_id')) {
                \Illuminate\Support\Facades\DB::statement("ALTER TABLE `vehicles` ADD COLUMN `driver_id` BIGINT UNSIGNED NULL AFTER `vehicle_type`");
                $results[] = "✅ Added column `driver_id` to `vehicles` table.";
            } else {
                $results[] = "ℹ️ Column `driver_id` already exists in `vehicles`.";
            }
        }

        if (!\Illuminate\Support\Facades\Schema::hasTable('vehicle_advances')) {
            \Illuminate\Support\Facades\Schema::create('vehicle_advances', function (\Illuminate\Database\Schema\Blueprint $table) {
                $table->id();
                $table->string('voucher_no')->unique();
                $table->unsignedBigInteger('vehicle_id');
                $table->unsignedBigInteger('driver_id')->nullable();
                $table->date('advance_date');
                $table->decimal('amount', 10, 2);
                $table->decimal('interest_rate', 5, 2)->default(0.00);
                $table->decimal('paid_amount', 10, 2)->default(0.00);
                $table->decimal('balance_amount', 10, 2)->default(0.00);
                $table->text('remarks')->nullable();
                $table->string('status')->default('active');
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
            $results[] = "✅ Created table: `vehicle_advances`";
        } else {
            $results[] = "ℹ️ Table `vehicle_advances` already exists.";
        }

        if (!\Illuminate\Support\Facades\Schema::hasTable('vehicle_advance_repayments')) {
            \Illuminate\Support\Facades\Schema::create('vehicle_advance_repayments', function (\Illuminate\Database\Schema\Blueprint $table) {
                $table->id();
                $table->string('receipt_no')->unique();
                $table->unsignedBigInteger('vehicle_advance_id');
                $table->date('repayment_date');
                $table->decimal('amount', 10, 2);
                $table->string('payment_mode')->default('Cash');
                $table->text('remarks')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
            $results[] = "✅ Created table: `vehicle_advance_repayments`";
        } else {
            $results[] = "ℹ️ Table `vehicle_advance_repayments` already exists.";
        }

        \Illuminate\Support\Facades\Artisan::call('optimize:clear');
        $results[] = "🧹 Cache cleared successfully.";

        return response()->json([
            'status' => 'success',
            'message' => 'Driver & Vehicle Advance tables and columns configured successfully!',
            'actions_performed' => $results,
            'driver_count' => \App\Models\Driver::count(),
            'vehicle_has_driver_id' => \Illuminate\Support\Facades\Schema::hasColumn('vehicles', 'driver_id'),
        ], 200, [], JSON_PRETTY_PRINT);
    } catch (\Throwable $e) {
        return response()->json([
            'status' => 'error',
            'message' => $e->getMessage(),
            'partial_actions' => $results
        ], 500, [], JSON_PRETTY_PRINT);
    }
});

// Dedicated 1-Click Route to Ensure Category and Product Image Columns on Live Server
Route::get('/migrate-images', function () {
    $results = [];
    try {
        if (\Illuminate\Support\Facades\Schema::hasTable('categories')) {
            if (!\Illuminate\Support\Facades\Schema::hasColumn('categories', 'image')) {
                \Illuminate\Support\Facades\DB::statement("ALTER TABLE `categories` ADD COLUMN `image` varchar(255) NULL AFTER `description`");
                $results[] = "✅ Added column `image` to `categories` table.";
            } else {
                $results[] = "ℹ️ Column `image` already exists in `categories`.";
            }
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('products')) {
            if (!\Illuminate\Support\Facades\Schema::hasColumn('products', 'image')) {
                \Illuminate\Support\Facades\DB::statement("ALTER TABLE `products` ADD COLUMN `image` varchar(255) NULL AFTER `in_stock`");
                $results[] = "✅ Added column `image` to `products` table.";
            } else {
                $results[] = "ℹ️ Column `image` already exists in `products`.";
            }
        }

        // Create upload folders if missing
        $catUploads = public_path('uploads/categories');
        if (!file_exists($catUploads)) {
            @mkdir($catUploads, 0755, true);
            $results[] = "📁 Created directory: public/uploads/categories";
        }
        $prodUploads = public_path('uploads/products');
        if (!file_exists($prodUploads)) {
            @mkdir($prodUploads, 0755, true);
            $results[] = "📁 Created directory: public/uploads/products";
        }

        \Illuminate\Support\Facades\Artisan::call('optimize:clear');
        $results[] = "🧹 Cache cleared successfully.";

        return response()->json([
            'status' => 'success',
            'message' => 'Category and Product image columns and directories configured successfully!',
            'actions_performed' => $results,
            'category_has_image' => \Illuminate\Support\Facades\Schema::hasColumn('categories', 'image'),
            'product_has_image' => \Illuminate\Support\Facades\Schema::hasColumn('products', 'image'),
        ], 200, [], JSON_PRETTY_PRINT);
    } catch (\Throwable $e) {
        return response()->json([
            'status' => 'error',
            'message' => $e->getMessage(),
            'partial_actions' => $results
        ], 500, [], JSON_PRETTY_PRINT);
    }
});

Route::get('/clear-cache', function () {
    try {
        if (\Illuminate\Support\Facades\Schema::hasTable('vehicles') && !\Illuminate\Support\Facades\Schema::hasColumn('vehicles', 'driver_id')) {
            \Illuminate\Support\Facades\DB::statement("ALTER TABLE `vehicles` ADD COLUMN `driver_id` BIGINT UNSIGNED NULL AFTER `vehicle_type`");
        }
        if (\Illuminate\Support\Facades\Schema::hasTable('categories') && !\Illuminate\Support\Facades\Schema::hasColumn('categories', 'image')) {
            \Illuminate\Support\Facades\DB::statement("ALTER TABLE `categories` ADD COLUMN `image` varchar(255) NULL AFTER `description`");
        }
        if (\Illuminate\Support\Facades\Schema::hasTable('products') && !\Illuminate\Support\Facades\Schema::hasColumn('products', 'image')) {
            \Illuminate\Support\Facades\DB::statement("ALTER TABLE `products` ADD COLUMN `image` varchar(255) NULL AFTER `in_stock`");
        }
    } catch (\Throwable $e) {}
    try {
        \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
    } catch (\Throwable $e) {}
    \Illuminate\Support\Facades\Artisan::call('optimize:clear');
    \Illuminate\Support\Facades\Artisan::call('view:clear');
    \Illuminate\Support\Facades\Artisan::call('route:clear');
    \Illuminate\Support\Facades\Artisan::call('config:clear');
    if (function_exists('opcache_reset')) {
        @opcache_reset();
    }
    return redirect()->route('products.index')->with('success', 'Database updated, caches & OPcache cleared successfully!');
});


// Authenticated Application Routes
Route::middleware(['auth', 'sub.permission'])->group(function () {
    // Dashboard & Profile
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('profile', [AuthController::class, 'profile'])->name('profile');
    Route::post('profile', [AuthController::class, 'updateProfile'])->name('profile.update');
    Route::post('theme/toggle', function (\Illuminate\Http\Request $request) {
        if (!\App\Models\User::hasThemeColumn()) {
            \App\Models\User::ensureThemeSchema();
        }
        $user = auth()->user();
        $mode = strtolower(trim((string) $request->input('theme_mode', '')));
        if (!in_array($mode, ['light', 'dark'], true)) {
            $mode = $user->resolvedThemeMode() === 'dark' ? 'light' : 'dark';
        }
        $user->theme_mode = $mode;
        $user->save();

        if ($user->isDairyAdmin() && \Illuminate\Support\Facades\Schema::hasColumn('dairies', 'theme_mode')) {
            if (!$user->isSuperAdmin() || session()->has('active_dairy_id')) {
                $activeDairy = \App\Models\Dairy::current();
                if ($activeDairy) {
                    $activeDairy->theme_mode = $mode;
                    $activeDairy->save();
                }
            }
        }

        return response()->json([
            'status' => 'success',
            'theme_mode' => $mode,
        ]);
    })->name('theme.toggle');

    // Farmers Master & Passbook
    Route::prefix('farmers')->name('farmers.')->group(function () {
        Route::get('/', [FarmerController::class, 'index'])->name('index');
        Route::get('/create', [FarmerController::class, 'create'])->name('create');
        Route::get('/next-code', [FarmerController::class, 'nextCodeJson'])->name('next-code');
        Route::post('/', [FarmerController::class, 'store'])->name('store');
        Route::get('/sample-template', [FarmerController::class, 'sampleTemplate'])->name('sample-template');
        Route::get('/export-excel', [FarmerController::class, 'exportExcel'])->name('export-excel');
        Route::post('/sync-logins', [FarmerController::class, 'syncLogins'])->name('sync-logins');
        Route::post('/bulk-import', [FarmerController::class, 'bulkImport'])->name('bulk-import');
        Route::get('/{farmer}', [FarmerController::class, 'show'])->name('show');
        Route::get('/{farmer}/passbook-statement', [FarmerController::class, 'printPassbookStatement'])->name('passbook.statement');
        Route::get('/{farmer}/edit', [FarmerController::class, 'edit'])->name('edit');
        Route::put('/{farmer}', [FarmerController::class, 'update'])->name('update');
        Route::delete('/{farmer}', [FarmerController::class, 'destroy'])->name('destroy');
        Route::post('/{farmer}/advance', [FarmerController::class, 'storeAdvance'])->name('advance.store');
        Route::post('/{farmer}/installment', [FarmerController::class, 'updateInstallment'])->name('update-installment');
        Route::post('/{farmer}/provision-login', [FarmerController::class, 'provisionLogin'])->name('provision-login');
        Route::get('/{farmer}/mobile-dairy', [MobileDairyController::class, 'show'])->name('mobile-dairy');
    });

    // Mobile Dairy Management Suite (8-in-1 Dedicated Software)
    Route::prefix('mobile-dairy')->name('mobile-dairy.')->group(function () {
        Route::get('/', [MobileDairyController::class, 'index'])->name('index');
        Route::get('/farmer/{farmer}', [MobileDairyController::class, 'show'])->name('farmer');
        Route::post('/calc-rate', [MobileDairyController::class, 'calculateRate'])->name('calc-rate');
        Route::post('/milk-entry/{farmer}', [MobileDairyController::class, 'storeMilkEntry'])->name('milk-entry.store');
        Route::put('/milk-entry/{collection}', [MobileDairyController::class, 'updateMilkEntry'])->name('milk-entry.update');
        Route::post('/loans/{farmer}', [MobileDairyController::class, 'storeLoan'])->name('loans.store');
        Route::post('/loans/{loan}/repayment', [MobileDairyController::class, 'storeLoanRepayment'])->name('loans.repayment');
        Route::post('/deductions/{farmer}', [MobileDairyController::class, 'storeDeduction'])->name('deductions.store');
        Route::post('/products/{farmer}', [MobileDairyController::class, 'storeProductSale'])->name('products.store');
        Route::post('/emergency/{farmer}', [MobileDairyController::class, 'storeEmergencyFund'])->name('emergency.store');
        Route::post('/emergency/{emergencyFund}/recovery', [MobileDairyController::class, 'recordEmergencyRecovery'])->name('emergency.recovery');
        Route::post('/invoices/{farmer}', [MobileDairyController::class, 'generateInvoice'])->name('invoices.store');
        Route::post('/invoices/{invoice}/mark-paid', [MobileDairyController::class, 'markInvoicePaid'])->name('invoices.mark-paid');
        Route::get('/invoices/{invoice}/print', [MobileDairyController::class, 'printSlip'])->name('invoices.print');
    });

    // Farmer Advances & Loan Management (Matching Reference Media)
    Route::prefix('advances')->name('advances.')->group(function () {
        Route::get('/', [FarmerAdvanceController::class, 'index'])->name('index');
        Route::post('/', [FarmerAdvanceController::class, 'store'])->name('store');
        Route::put('/{advance}', [FarmerAdvanceController::class, 'update'])->name('update');
        Route::delete('/{advance}', [FarmerAdvanceController::class, 'destroy'])->name('destroy');
        Route::post('/receive', [FarmerAdvanceController::class, 'receive'])->name('receive');
        Route::get('/ledger/{farmer}', [FarmerAdvanceController::class, 'ledger'])->name('ledger');
        Route::get('/ledger/{farmer}/print', [FarmerAdvanceController::class, 'printLedger'])->name('ledger.print');
        Route::get('/print', [FarmerAdvanceController::class, 'printList'])->name('print');
        Route::post('/import', [FarmerAdvanceController::class, 'import'])->name('import');
        Route::get('/sample-template', [FarmerAdvanceController::class, 'sampleTemplate'])->name('sample-template');
    });
    Route::get('/advance-mgmt', function() {
        return redirect()->route('advances.index');
    });

    // Farmer Deductions (Matching Reference Media)
    Route::prefix('deductions')->name('deductions.')->group(function () {
        Route::get('/', [FarmerDeductionController::class, 'index'])->name('index');
        Route::post('/', [FarmerDeductionController::class, 'store'])->name('store');
        Route::put('/{deduction}', [FarmerDeductionController::class, 'update'])->name('update');
        Route::delete('/{deduction}', [FarmerDeductionController::class, 'destroy'])->name('destroy');
        Route::get('/farmer/{farmer}', [FarmerDeductionController::class, 'farmerDeductions'])->name('farmer');
        Route::post('/import', [FarmerDeductionController::class, 'import'])->name('import');
        Route::get('/sample-template', [FarmerDeductionController::class, 'sampleTemplate'])->name('sample-template');
    });

    // Deduction Categories Master
    Route::resource('deduction-categories', DeductionCategoryController::class);

    // Farmer Invoices (Matching Reference Media)
    Route::prefix('farmer-invoices')->name('farmer-invoices.')->group(function () {
        Route::get('/', [FarmerInvoiceController::class, 'index'])->name('index');
        Route::post('/generate', [FarmerInvoiceController::class, 'generate'])->name('generate');
        Route::get('/preview/{invoice}', [FarmerInvoiceController::class, 'previewData'])->name('preview');
        Route::post('/verify-save/{invoice}', [FarmerInvoiceController::class, 'verifyAndSave'])->name('verify-save');
        Route::post('/bulk-approve', [FarmerInvoiceController::class, 'bulkApprove'])->name('bulk-approve');
        Route::get('/print/{invoice}', [FarmerInvoiceController::class, 'print'])->name('print');
        Route::get('/bank-payment-print', [FarmerInvoiceController::class, 'bankPaymentPrint'])->name('bank-payment-print');
        Route::get('/export-excel', [FarmerInvoiceController::class, 'exportExcel'])->name('export-excel');
        Route::post('/bulk-delete', [FarmerInvoiceController::class, 'bulkDelete'])->name('bulk-delete');
        Route::get('/{invoice}', [FarmerInvoiceController::class, 'show'])->name('show');
        Route::post('/{invoice}/add-milk-entry', [FarmerInvoiceController::class, 'addMilkEntry'])->name('add-milk-entry');
        Route::post('/{invoice}/sync-collections', [FarmerInvoiceController::class, 'syncCollections'])->name('sync-collections');
        Route::delete('/{invoice}', [FarmerInvoiceController::class, 'destroy'])->name('destroy');
    });
    Route::get('/invoice', function() {
        return redirect()->route('farmer-invoices.index');
    });

    // Farmer Deduction Wallets
    Route::prefix('wallets')->name('wallets.')->group(function () {
        Route::get('/', [\App\Http\Controllers\FarmerWalletController::class, 'index'])->name('index');
        Route::get('/{farmer}', [\App\Http\Controllers\FarmerWalletController::class, 'show'])->name('show');
        Route::post('/{farmer}/deductions', [\App\Http\Controllers\FarmerWalletController::class, 'addDeduction'])->name('add-deduction');
        Route::post('/{farmer}/adjust', [\App\Http\Controllers\FarmerWalletController::class, 'adjust'])->name('adjust');
        Route::post('/{farmer}/recalculate', [\App\Http\Controllers\FarmerWalletController::class, 'recalculate'])->name('recalculate');
    });

    // Milk Sales & Commercial Buyers (Matching media_1791389566806.png)
    Route::prefix('milk-sales')->name('milk-sales.')->group(function () {
        Route::get('/', [MilkSaleController::class, 'index'])->name('index');
        Route::post('/', [MilkSaleController::class, 'store'])->name('store');
        Route::put('/{milkSale}', [MilkSaleController::class, 'update'])->name('update');
        Route::delete('/{milkSale}', [MilkSaleController::class, 'destroy'])->name('destroy');
        Route::get('/{milkSale}/slip', [MilkSaleController::class, 'slip'])->name('slip');
        Route::get('/buyer-rates/{buyer}', [MilkSaleController::class, 'getBuyerRates'])->name('buyer-rates');
        Route::get('/calculate-rate', [MilkSaleController::class, 'calculateRateApi'])->name('calculate-rate');

        // Customer Bill (Milk Sale Invoices - Matching Image 1)
        Route::get('/invoices', [MilkSaleController::class, 'invoices'])->name('invoices');

        // Milk Sale Rate Chart (Matching Image 2)
        Route::get('/rate-chart', [MilkSaleController::class, 'rateChart'])->name('rate-chart');
        Route::post('/rate-chart/set-default', [MilkSaleController::class, 'setDefaultRateChart'])->name('rate-chart.set-default');
    });
    Route::get('/milk_sale', function () {
        return redirect()->route('milk-sales.index');
    });
    // Buyer Invoices (Customer Bills - Matching Farmer Invoices Workflow)
    Route::prefix('buyer-invoices')->name('buyer-invoices.')->group(function () {
        Route::get('/', [\App\Http\Controllers\BuyerInvoiceController::class, 'index'])->name('index');
        Route::post('/generate', [\App\Http\Controllers\BuyerInvoiceController::class, 'generate'])->name('generate');
        Route::get('/preview/{invoice}', [\App\Http\Controllers\BuyerInvoiceController::class, 'previewData'])->name('preview');
        Route::post('/verify-save/{invoice}', [\App\Http\Controllers\BuyerInvoiceController::class, 'verifyAndSave'])->name('verify-save');
        Route::post('/bulk-approve', [\App\Http\Controllers\BuyerInvoiceController::class, 'bulkApprove'])->name('bulk-approve');
        Route::post('/bulk-delete', [\App\Http\Controllers\BuyerInvoiceController::class, 'bulkDelete'])->name('bulk-delete');
        Route::delete('/{invoice}', [\App\Http\Controllers\BuyerInvoiceController::class, 'destroy'])->name('destroy');
        Route::get('/print/{invoice}', [\App\Http\Controllers\BuyerInvoiceController::class, 'print'])->name('print');
    });

    Route::get('/customer-bill', function () {
        return redirect()->route('buyer-invoices.index');
    });
    Route::get('/milk-sale-ratechart', function () {
        return redirect()->route('milk-sales.rate-chart');
    });

    // Buyers (Commercial Customers & Khata - Matching media_1791389622008.png & media_1791389718502.png)
    Route::prefix('buyers')->name('buyers.')->group(function () {
        Route::get('/', [BuyerController::class, 'index'])->name('index');
        Route::post('/', [BuyerController::class, 'store'])->name('store');
        Route::put('/{buyer}', [BuyerController::class, 'update'])->name('update');
        Route::post('/{buyer}/toggle-status', [BuyerController::class, 'toggleStatus'])->name('toggle-status');
        Route::delete('/{buyer}', [BuyerController::class, 'destroy'])->name('destroy');
        Route::get('/khata', [BuyerController::class, 'khata'])->name('khata');
        Route::post('/payments', [BuyerController::class, 'storePayment'])->name('payments.store');
        Route::get('/{buyer}/bill', [BuyerController::class, 'bill'])->name('bill');
    });
    Route::get('/buyer_khata', function () {
        return redirect()->route('buyers.khata');
    });

    // Drivers Management (Matching media_1791389924187.png)
    Route::prefix('drivers')->name('drivers.')->group(function () {
        Route::get('/', [DriverController::class, 'index'])->name('index');
        Route::post('/', [DriverController::class, 'store'])->name('store');
        Route::put('/{driver}', [DriverController::class, 'update'])->name('update');
        Route::delete('/{driver}', [DriverController::class, 'destroy'])->name('destroy');
    });
    Route::get('/add_driver', function () {
        return redirect()->route('drivers.index');
    });

    // Vehicles Management (Matching media_1791389598973.png)
    Route::prefix('vehicles')->name('vehicles.')->group(function () {
        Route::get('/', [VehicleController::class, 'index'])->name('index');
        Route::post('/', [VehicleController::class, 'store'])->name('store');
        Route::put('/{vehicle}', [VehicleController::class, 'update'])->name('update');
        Route::delete('/{vehicle}', [VehicleController::class, 'destroy'])->name('destroy');

        // Vehicle Advances (Matching media_1791389941427.png)
        Route::prefix('advances')->name('advances.')->group(function () {
            Route::get('/', [VehicleAdvanceController::class, 'index'])->name('index');
            Route::post('/', [VehicleAdvanceController::class, 'store'])->name('store');
            Route::put('/{advance}', [VehicleAdvanceController::class, 'update'])->name('update');
            Route::delete('/{advance}', [VehicleAdvanceController::class, 'destroy'])->name('destroy');
            Route::post('/repayment', [VehicleAdvanceController::class, 'receiveRepayment'])->name('repayment');
            Route::get('/sample-csv', [VehicleAdvanceController::class, 'sampleCsv'])->name('sample-csv');
            Route::post('/import-csv', [VehicleAdvanceController::class, 'importCsv'])->name('import-csv');
            Route::get('/print', [VehicleAdvanceController::class, 'print'])->name('print');
        });
    });
    Route::get('/add_vehicle', function () {
        return redirect()->route('vehicles.index');
    });
    Route::get('/vehicle_advance', function () {
        return redirect()->route('vehicles.advances.index');
    });

    // Milk Procurement & Collection
    Route::prefix('collections')->name('collections.')->group(function () {
        Route::get('/', [MilkCollectionController::class, 'index'])->name('index');
        Route::get('/history', [MilkCollectionController::class, 'history'])->name('history');
        Route::post('/history/round-off', [MilkCollectionController::class, 'bulkRoundOff'])->name('history.round-off');
        Route::get('/create', [MilkCollectionController::class, 'create'])->name('create');
        Route::get('/check-duplicate', [MilkCollectionController::class, 'checkDuplicate'])->name('check-duplicate');
        Route::post('/', [MilkCollectionController::class, 'store'])->name('store');
        Route::put('/{collection}', [MilkCollectionController::class, 'update'])->name('update');
        Route::delete('/{collection}', [MilkCollectionController::class, 'destroy'])->name('destroy');
        Route::post('/calc-rate', [MilkCollectionController::class, 'calculateRate'])->name('calc-rate');
        Route::get('/slip/{collection}', [MilkCollectionController::class, 'slip'])->name('slip');
    });

    // Rate Charts & Rate Correction
    Route::post('rates/apply-correction', [RateChartController::class, 'applyCorrection'])->name('rates.apply-correction');
    Route::get('rates/sample-template', [RateChartController::class, 'sampleTemplate'])->name('rates.sample-template');
    Route::post('rates/import', [RateChartController::class, 'import'])->name('rates.import');
    Route::post('rates/{rate}/assign', [RateChartController::class, 'assign'])->name('rates.assign');
    Route::post('rates/{rate}/set-default', [RateChartController::class, 'setDefault'])->name('rates.set-default');
    Route::get('rates/{rate}/assigned-farmers', [RateChartController::class, 'getAssignedFarmers'])->name('rates.assigned-farmers');
    Route::post('rates/{rate}/unassign/{farmer}', [RateChartController::class, 'unassignFarmer'])->name('rates.unassign-farmer');
    Route::get('rates/{rate}/assigned-buyers', [RateChartController::class, 'getAssignedBuyers'])->name('rates.assigned-buyers');
    Route::post('rates/{rate}/unassign-buyer/{buyer}', [RateChartController::class, 'unassignBuyer'])->name('rates.unassign-buyer');
    Route::resource('rates', RateChartController::class)->except(['show']);

    // Farmer Settlements
    Route::prefix('settlements')->name('settlements.')->group(function () {
        Route::get('/', [FarmerSettlementController::class, 'index'])->name('index');
        Route::get('/bulk', [FarmerSettlementController::class, 'bulk'])->name('bulk');
        Route::get('/create', [FarmerSettlementController::class, 'create'])->name('create');
        Route::post('/', [FarmerSettlementController::class, 'store'])->name('store');
        Route::post('/settle-invoices', [FarmerSettlementController::class, 'settleInvoices'])->name('settle-invoices');
        Route::delete('/{settlement}', [FarmerSettlementController::class, 'destroy'])->name('destroy');
        Route::get('/{settlement}', [FarmerSettlementController::class, 'show'])->name('show');
    });

    // Customers
    Route::prefix('customers')->name('customers.')->group(function () {
        Route::get('/', [CustomerController::class, 'index'])->name('index');
        Route::get('/create', [CustomerController::class, 'create'])->name('create');
        Route::post('/', [CustomerController::class, 'store'])->name('store');
        Route::get('/groups/manage', [CustomerGroupController::class, 'index'])->name('groups.index');
        Route::post('/groups/manage', [CustomerGroupController::class, 'store'])->name('groups.store');
        Route::delete('/groups/manage/{group}', [CustomerGroupController::class, 'destroy'])->name('groups.destroy');
        Route::get('/{customer}', [CustomerController::class, 'show'])->name('show');
        Route::get('/{customer}/edit', [CustomerController::class, 'edit'])->name('edit');
        Route::put('/{customer}', [CustomerController::class, 'update'])->name('update');
        Route::delete('/{customer}/special-rates/{specialRate}', [CustomerController::class, 'deleteSpecialRate'])->name('special-rates.destroy');
    });

    // Subscriptions
    Route::prefix('subscriptions')->name('subscriptions.')->group(function () {
        Route::get('/', [SubscriptionController::class, 'index'])->name('index');
        Route::get('/create', [SubscriptionController::class, 'create'])->name('create');
        Route::post('/', [SubscriptionController::class, 'store'])->name('store');
        Route::post('/{subscription}/toggle-pause', [SubscriptionController::class, 'togglePause'])->name('toggle-pause');
        Route::delete('/{subscription}', [SubscriptionController::class, 'destroy'])->name('destroy');
    });

    // Customer Vacations (Leave) Management
    Route::prefix('vacations')->name('vacations.')->group(function () {
        Route::get('/', [\App\Http\Controllers\CustomerVacationController::class, 'index'])->name('index');
        Route::post('/', [\App\Http\Controllers\CustomerVacationController::class, 'store'])->name('store');
        Route::delete('/{vacation}', [\App\Http\Controllers\CustomerVacationController::class, 'destroy'])->name('destroy');
        Route::post('/cancel-range', [\App\Http\Controllers\CustomerVacationController::class, 'cancelRange'])->name('cancel-range');
    });

    // Delivery shortcut
    Route::get('/delivery', function () {
        return redirect()->route('delivery.board');
    });

    // Delivery & Route Operations
    Route::prefix('delivery')->name('delivery.')->group(function () {
        Route::get('/routes', [DeliveryController::class, 'routes'])->name('routes');
        Route::post('/routes', [DeliveryController::class, 'storeRoute'])->name('routes.store');
        Route::post('/boys/ajax', [DeliveryController::class, 'storeDeliveryBoyAjax'])->name('boys.ajax');
        Route::get('/board', [DeliveryController::class, 'board'])->name('board');
        Route::post('/generate-schedule', [DeliveryController::class, 'generateSchedule'])->name('generate-schedule');
        Route::get('/boy-app', [DeliveryController::class, 'boyApp'])->name('boy-app');
        Route::post('/update-status/{delivery}', [DeliveryController::class, 'updateDeliveryStatus'])->name('update-status');

        // Simple Dairy style live delivery operations
        Route::post('/items/{delivery}/update', [DeliveryController::class, 'updateItem'])->name('items.update');
        Route::post('/items/add', [DeliveryController::class, 'addItem'])->name('items.add');
        Route::delete('/items/{delivery}', [DeliveryController::class, 'deleteItem'])->name('items.destroy');
        Route::post('/quick-deliver/{delivery}', [DeliveryController::class, 'quickDeliver'])->name('quick-deliver');
        Route::post('/deliver-customer/{customer}', [DeliveryController::class, 'deliverCustomer'])->name('deliver-customer');
        Route::post('/undo-deliver/{customer}', [DeliveryController::class, 'undoDeliver'])->name('undo-deliver');
        Route::post('/bulk-deliver', [DeliveryController::class, 'bulkDeliver'])->name('bulk-deliver');
        Route::post('/receive-cash', [DeliveryController::class, 'receiveCash'])->name('receive-cash');
        Route::post('/skip-customer/{customer}', [DeliveryController::class, 'skipCustomer'])->name('skip-customer');
    });

    // Products Catalogue & Stock
    Route::prefix('products')->name('products.')->group(function () {
        Route::get('/', [ProductController::class, 'index'])->name('index');
        Route::get('/create', [ProductController::class, 'create'])->name('create');
        Route::post('/', [ProductController::class, 'store'])->name('store');
        
        // Category Management
        Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
        Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');
        Route::get('/categories/ajax', [CategoryController::class, 'listAjax'])->name('categories.ajax.get');
        Route::post('/categories/ajax', [CategoryController::class, 'storeAjax'])->name('categories.ajax');

        Route::get('/{product}/edit', [ProductController::class, 'edit'])->name('edit');
        Route::put('/{product}', [ProductController::class, 'update'])->name('update');
        Route::post('/{product}/toggle-stock', [ProductController::class, 'toggleStock'])->name('toggle-stock');
        Route::post('/{product}/quick-stock', [ProductController::class, 'quickStockAdd'])->name('quick-stock');
        Route::delete('/{product}', [ProductController::class, 'destroy'])->name('destroy');
    });

    // Buy Products (Purchases & Stock Inward)
    Route::resource('purchases', PurchaseController::class);
    Route::get('purchases/{purchase}/print', [PurchaseController::class, 'printSlip'])->name('purchases.print');
    Route::post('purchases/dealers/quick-create', [PurchaseController::class, 'quickCreateDealer'])->name('purchases.dealers.quick-create');

    // Product Dealers & Dealer Payments (Matching Reference media)
    Route::prefix('dealers')->name('dealers.')->group(function () {
        Route::get('/', [DealerController::class, 'index'])->name('index');
        Route::post('/', [DealerController::class, 'store'])->name('store');
        Route::get('/print', [DealerController::class, 'printList'])->name('print');
        Route::get('/{dealer}/print', [DealerController::class, 'printSlip'])->name('slip.print');
        Route::put('/{dealer}', [DealerController::class, 'update'])->name('update');
        Route::delete('/{dealer}', [DealerController::class, 'destroy'])->name('destroy');
    });
    Route::get('/food_dealer', function() {
        return redirect()->route('dealers.index');
    });

    Route::prefix('dealer-payments')->name('dealer-payments.')->group(function () {
        Route::get('/', [DealerPaymentController::class, 'index'])->name('index');
        Route::post('/', [DealerPaymentController::class, 'store'])->name('store');
        Route::get('/dues/{dealer}', [DealerPaymentController::class, 'getDues'])->name('dues');
        Route::get('/transactions/{dealer}', [DealerPaymentController::class, 'transactions'])->name('transactions');
        Route::get('/{dealerPayment}/print', [DealerPaymentController::class, 'printSlip'])->name('print');
    });
    Route::get('/food_dealer_payment', function() {
        return redirect()->route('dealer-payments.index');
    });

    // Sales Products (Product Sales to Farmers)
    Route::resource('product-sales', ProductSaleController::class);
    Route::get('product-sales/{product_sale}/print', [ProductSaleController::class, 'printSlip'])->name('product-sales.print');
    Route::post('product-sales/{product_sale}/mark-paid', [ProductSaleController::class, 'markPaid'])->name('product-sales.mark-paid');
    Route::get('system/migrate-product-sales', [ProductSaleController::class, 'runMigration'])->name('system.migrate-product-sales');

    // Inventory Ledger & Bottle Management
    Route::prefix('inventory')->name('inventory.')->group(function () {
        Route::get('/', [InventoryController::class, 'index'])->name('index');
        Route::put('/stock/{product}', [InventoryController::class, 'updateStock'])->name('stock.update');
        Route::get('/stock/{product}/details', [InventoryController::class, 'stockDetails'])->name('stock.details');
        Route::get('/stock/print', [InventoryController::class, 'printStock'])->name('stock.print');
        Route::post('/transaction', [InventoryController::class, 'storeTransaction'])->name('transaction');
        Route::get('/bottles', [InventoryController::class, 'bottles'])->name('bottles');
        Route::post('/bottles', [InventoryController::class, 'updateBottles'])->name('bottles.update');
    });

    // POS & Counter Billing
    Route::prefix('pos')->name('pos.')->group(function () {
        Route::get('/', [PosController::class, 'index'])->name('index');
        Route::get('/hub', [PosController::class, 'hub'])->name('hub');
        Route::get('/terminal', [PosController::class, 'terminal'])->name('terminal');
        Route::get('/reports', [PosController::class, 'reports'])->name('reports');
        Route::post('/', [PosController::class, 'store'])->name('store');
        Route::delete('/orders/{order}', [PosController::class, 'destroy'])->name('orders.destroy');
        Route::get('/receipt/{order}', [PosController::class, 'receipt'])->name('receipt');
        Route::get('/history', [PosController::class, 'history'])->name('history');
        Route::get('/cashbook', [PosController::class, 'cashbook'])->name('cashbook');
        Route::post('/cashbook', [PosController::class, 'updateCashbook'])->name('cashbook.update');
    });

    // Invoices & Billing
    Route::prefix('invoices')->name('invoices.')->group(function () {
        Route::get('/', [InvoiceController::class, 'index'])->name('index');
        Route::get('/create', [InvoiceController::class, 'create'])->name('create');
        Route::post('/generate', [InvoiceController::class, 'generate'])->name('generate');
        Route::get('/{invoice}', [InvoiceController::class, 'show'])->name('show');
    });

    // Customer Payments
    Route::prefix('payments')->name('payments.')->group(function () {
        Route::get('/', [PaymentController::class, 'index'])->name('index');
        Route::post('/', [PaymentController::class, 'store'])->name('store');
    });

    // Expenses & Profit/Loss
    Route::prefix('expenses')->name('expenses.')->group(function () {
        Route::get('/', [ExpenseController::class, 'index'])->name('index');
        Route::post('/', [ExpenseController::class, 'store'])->name('store');
        Route::post('/categories/ajax', [ExpenseController::class, 'storeCategoryAjax'])->name('categories.ajax');
        Route::get('/profit-loss', [ExpenseController::class, 'profitLoss'])->name('profit-loss');
    });

    // Reports & Analytics (Comprehensive Mobile Dairy Parity)
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [ReportController::class, 'index'])->name('index');
        
        // 1. Collection Reports
        Route::prefix('collections')->name('collections.')->group(function () {
            Route::get('/date-wise', [ReportController::class, 'collectionsDateWise'])->name('date-wise');
            Route::get('/farmer-wise', [ReportController::class, 'collectionsFarmerWise'])->name('farmer-wise');
            Route::get('/farmer-summary', [ReportController::class, 'collectionsFarmerSummary'])->name('farmer-summary');
            Route::get('/center-summary', [ReportController::class, 'collectionsCenterSummary'])->name('center-summary');
            Route::get('/window', [ReportController::class, 'collectionsWindow'])->name('window');
        });

        // 2. Bill Reports
        Route::prefix('bills')->name('bills.')->group(function () {
            Route::get('/date-wise', [ReportController::class, 'billsDateWise'])->name('date-wise');
            Route::get('/farmer-wise', [ReportController::class, 'billsFarmerWise'])->name('farmer-wise');
            Route::get('/farmer-bills', [ReportController::class, 'billsFarmerBills'])->name('farmer-bills');
            Route::get('/payment-register', [ReportController::class, 'billsPaymentRegister'])->name('payment-register');
            Route::get('/bank-file', [ReportController::class, 'billsBankFile'])->name('bank-file');
        });

        // 3. Cattle Feed Sale Reports
        Route::prefix('cattle-feed/sales')->name('cattle-feed.sales.')->group(function () {
            Route::get('/date-wise', [ReportController::class, 'feedSalesDateWise'])->name('date-wise');
            Route::get('/farmer-wise', [ReportController::class, 'feedSalesFarmerWise'])->name('farmer-wise');
            Route::get('/summary', [ReportController::class, 'feedSalesSummary'])->name('summary');
            Route::get('/register', [ReportController::class, 'feedSalesRegister'])->name('register');
        });

        // 4. Cattle Feed Purchase Reports
        Route::prefix('cattle-feed/purchases')->name('cattle-feed.purchases.')->group(function () {
            Route::get('/stock-summary', [ReportController::class, 'feedStockSummary'])->name('stock-summary');
            Route::get('/stock-purchase', [ReportController::class, 'feedStockPurchase'])->name('stock-purchase');
            Route::get('/dealer-summary', [ReportController::class, 'feedDealerSummary'])->name('dealer-summary');
            Route::get('/profit-loss', [ReportController::class, 'feedProfitLoss'])->name('profit-loss');
        });

        // 5. Milk Sale Reports
        Route::prefix('milk-sales')->name('milk-sales.')->group(function () {
            Route::get('/date-wise', [ReportController::class, 'milkSalesDateWise'])->name('date-wise');
            Route::get('/customer-wise', [ReportController::class, 'milkSalesCustomerWise'])->name('customer-wise');
            Route::get('/sale-bill-customer-wise', [ReportController::class, 'milkSalesSaleBillCustomerWise'])->name('sale-bill-customer-wise');
            Route::get('/customer-khata', [ReportController::class, 'milkSalesCustomerKhata'])->name('customer-khata');
        });

        // 6. Advance Reports
        Route::prefix('advances')->name('advances.')->group(function () {
            Route::get('/farmer-wise', [ReportController::class, 'advancesFarmerWise'])->name('farmer-wise');
            Route::get('/farmer-advance-wise', [ReportController::class, 'advancesFarmerAdvanceWise'])->name('farmer-advance-wise');
            Route::get('/loan-report', [ReportController::class, 'advancesLoanReport'])->name('loan-report');
            Route::get('/center-loan-summary', [ReportController::class, 'advancesCenterLoanSummary'])->name('center-loan-summary');
            Route::get('/farmer-loan-summary', [ReportController::class, 'advancesFarmerLoanSummary'])->name('farmer-loan-summary');
        });

        // 7. Master Reports
        Route::prefix('masters')->name('masters.')->group(function () {
            Route::get('/farmer-list', [ReportController::class, 'masterFarmerList'])->name('farmer-list');
            Route::get('/milk-sale-farmer-list', [ReportController::class, 'masterMilkSaleFarmerList'])->name('milk-sale-farmer-list');
            Route::get('/food-dealer-list', [ReportController::class, 'masterFoodDealerList'])->name('food-dealer-list');
        });

        // 8. Other Reports
        Route::prefix('others')->name('others.')->group(function () {
            Route::get('/passbook', [ReportController::class, 'otherPassbook'])->name('passbook');
            Route::get('/milk-sale-purchase', [ReportController::class, 'otherMilkSalePurchase'])->name('milk-sale-purchase');
            Route::get('/milk-profit-loss', [ReportController::class, 'otherMilkProfitLoss'])->name('milk-profit-loss');
            Route::get('/dairy-expense', [ReportController::class, 'otherDairyExpense'])->name('dairy-expense');
            Route::get('/incentive-calculator', [ReportController::class, 'otherIncentiveCalculator'])->name('incentive-calculator');
        });

        // Legacy shortcuts
        Route::get('/collections', [ReportController::class, 'collectionsDateWise'])->name('collections');
        Route::get('/deliveries', [ReportController::class, 'collectionsDateWise'])->name('deliveries');
        Route::get('/sales', [ReportController::class, 'milkSalesDateWise'])->name('sales');
        Route::get('/dues', [ReportController::class, 'advancesFarmerWise'])->name('dues');
    });

    // Users & Roles & Permission Matrix
    Route::prefix('users')->name('users.')->group(function () {
        Route::get('/', [UserController::class, 'index'])->name('index');
        Route::get('/create', [UserController::class, 'create'])->name('create');
        Route::post('/', [UserController::class, 'store'])->name('store');
        Route::get('/matrix', [UserController::class, 'matrix'])->name('matrix');
    });

    // Settings & Center Information
    Route::prefix('settings')->name('settings.')->group(function () {
        Route::get('/', [SettingController::class, 'index'])->name('index');
        Route::post('/', [SettingController::class, 'update'])->name('update');
        Route::post('/test-notification', [SettingController::class, 'testNotification'])->name('test-notification');
        
        // Center Information (Mobile Dairy UI parity)
        Route::get('/center-information', [SettingController::class, 'centerInformation'])->name('center-information');
        Route::post('/center-information/save', [SettingController::class, 'saveCenterSetting'])->name('center-information.save');
        Route::post('/center-information/upload-logo', [SettingController::class, 'uploadCenterLogo'])->name('center-information.upload-logo');
        Route::post('/center-information/add-user', [SettingController::class, 'addCenterUser'])->name('center-information.add-user');
    });
    Route::get('/admin/center-information', function () {
        return redirect()->route('settings.center-information');
    });

    // Support Tickets
    Route::prefix('support')->name('support.')->group(function () {
        Route::get('/', [SupportTicketController::class, 'index'])->name('index');
        Route::get('/create', [SupportTicketController::class, 'create'])->name('create');
        Route::post('/', [SupportTicketController::class, 'store'])->name('store');
        Route::get('/{support}', [SupportTicketController::class, 'show'])->name('show');
        Route::post('/{support}/reply', [SupportTicketController::class, 'reply'])->name('reply');
    });

    // Milk Dispatched (Outward Delivery)
    Route::prefix('dispatch')->name('dispatch.')->group(function () {
        Route::get('/', [MilkDispatchController::class, 'index'])->name('index');
        Route::get('/create', [MilkDispatchController::class, 'create'])->name('create');
        Route::post('/', [MilkDispatchController::class, 'store'])->name('store');
        Route::get('/{dispatch}/edit', [MilkDispatchController::class, 'edit'])->name('edit');
        Route::put('/{dispatch}', [MilkDispatchController::class, 'update'])->name('update');
        Route::delete('/{dispatch}', [MilkDispatchController::class, 'destroy'])->name('destroy');
    });

    // Load / Unload (Counter Sale & Delivery Sale)
    Route::prefix('load-unload')->name('load-unload.')->group(function () {
        Route::get('/', [LoadUnloadController::class, 'index'])->name('index');
        Route::get('/counter-sale', [LoadUnloadController::class, 'counterSale'])->name('counter-sale');
        Route::get('/delivery-sale', [LoadUnloadController::class, 'deliverySale'])->name('delivery-sale');
        Route::post('/', [LoadUnloadController::class, 'store'])->name('store');
        Route::get('/{load}', [LoadUnloadController::class, 'show'])->name('show');
        Route::delete('/{load}', [LoadUnloadController::class, 'destroy'])->name('destroy');
    });
    Route::get('/counter-sale', function () {
        return redirect()->route('load-unload.counter-sale');
    });
    Route::get('/delivery-sale', function () {
        return redirect()->route('load-unload.delivery-sale');
    });

    // Product Pre-orders & Bookings
    Route::prefix('bookings')->name('bookings.')->group(function () {
        Route::get('/', [ProductBookingController::class, 'index'])->name('index');
        Route::post('/', [ProductBookingController::class, 'store'])->name('store');
        Route::patch('/{booking}/status', [ProductBookingController::class, 'updateStatus'])->name('status');
    });

    // SMS & Notifications
    Route::prefix('sms')->name('sms.')->group(function () {
        Route::get('/', [SmsController::class, 'index'])->name('index');
        Route::post('/send', [SmsController::class, 'send'])->name('send');
    });

    // Staff Management
    Route::prefix('staff')->name('staff.')->group(function () {
        Route::get('/', [StaffController::class, 'index'])->name('index');
        Route::post('/', [StaffController::class, 'store'])->name('store');
        Route::get('/attendance', [StaffController::class, 'attendance'])->name('attendance');
        Route::post('/attendance', [StaffController::class, 'saveAttendance'])->name('attendance.save');
        Route::get('/advances', [StaffController::class, 'advances'])->name('advances');
        Route::post('/advances', [StaffController::class, 'storeAdvance'])->name('advances.store');
        Route::get('/salaries', [StaffController::class, 'salaries'])->name('salaries');
        Route::post('/salaries/generate', [StaffController::class, 'generateSalary'])->name('salaries.generate');
        Route::put('/{user}', [StaffController::class, 'update'])->whereNumber('user')->name('update');
        Route::post('/{user}/permissions', [StaffController::class, 'updatePermissions'])->whereNumber('user')->name('permissions.update');
        Route::delete('/{user}', [StaffController::class, 'destroy'])->whereNumber('user')->name('destroy');
    });

    // Website CMS (Super Admin)
    Route::prefix('admin/website')->name('admin.website.')->group(function () {
        Route::get('/banners', [WebsiteController::class, 'banners'])->name('banners');
        Route::post('/banners', [WebsiteController::class, 'storeBanner'])->name('banners.store');
        Route::post('/banners/{banner}/toggle', [WebsiteController::class, 'toggleBanner'])->name('banners.toggle');
        Route::post('/settings', [WebsiteController::class, 'updateSettings'])->name('settings');
    });

    // Dairy Branches & Branch Requests Routes (Main Dairy Only)
    Route::prefix('branches')->name('branches.')->group(function () {
        Route::get('/', [\App\Http\Controllers\DairyBranchController::class, 'index'])->name('index');
        Route::post('/request', [\App\Http\Controllers\DairyBranchController::class, 'storeRequest'])->name('request.store');
        Route::get('/{branch}/impersonate', [\App\Http\Controllers\DairyBranchController::class, 'impersonateBranch'])->name('impersonate');
        Route::get('/exit/stop-impersonate', [\App\Http\Controllers\DairyBranchController::class, 'stopBranchImpersonate'])->name('stop-impersonate');
    });

    // Super Admin Multi-Dairy Management & 1-Click Impersonation Routes
    Route::prefix('superadmin/dairies')->name('superadmin.dairies.')->group(function () {
        Route::get('/', [\App\Http\Controllers\SuperAdmin\DairyController::class, 'index'])->name('index');
        Route::post('/', [\App\Http\Controllers\SuperAdmin\DairyController::class, 'store'])->name('store');
        Route::put('/{dairy}', [\App\Http\Controllers\SuperAdmin\DairyController::class, 'update'])->name('update');
        Route::delete('/{dairy}', [\App\Http\Controllers\SuperAdmin\DairyController::class, 'destroy'])->name('destroy');
        Route::get('/{dairy}/impersonate', [\App\Http\Controllers\SuperAdmin\DairyController::class, 'impersonate'])->name('impersonate');
        Route::get('/exit/stop-impersonate', [\App\Http\Controllers\SuperAdmin\DairyController::class, 'stopImpersonate'])->name('stop-impersonate');
    });

    // Super Admin Branch Management, Requests Approval & Direct Branch Login Routes
    Route::prefix('superadmin/branches')->name('superadmin.branches.')->group(function () {
        Route::get('/', [\App\Http\Controllers\SuperAdmin\BranchController::class, 'index'])->name('index');
        Route::post('/', [\App\Http\Controllers\SuperAdmin\BranchController::class, 'store'])->name('store');
        Route::put('/{branch}', [\App\Http\Controllers\SuperAdmin\BranchController::class, 'update'])->name('update');
        Route::delete('/{branch}', [\App\Http\Controllers\SuperAdmin\BranchController::class, 'destroy'])->name('destroy');
        Route::get('/{branch}/impersonate', [\App\Http\Controllers\SuperAdmin\BranchController::class, 'impersonate'])->name('impersonate');
    });
    Route::post('superadmin/branch-requests/{branchRequest}/approve', [\App\Http\Controllers\SuperAdmin\BranchController::class, 'approveRequest'])->name('superadmin.branch-requests.approve');
    Route::post('superadmin/branch-requests/{branchRequest}/reject', [\App\Http\Controllers\SuperAdmin\BranchController::class, 'rejectRequest'])->name('superadmin.branch-requests.reject');

    // Super Admin All Users (CRUD) Routes
    Route::prefix('superadmin/users')->name('superadmin.users.')->group(function () {
        Route::get('/', [\App\Http\Controllers\SuperAdmin\UserController::class, 'index'])->name('index');
        Route::post('/', [\App\Http\Controllers\SuperAdmin\UserController::class, 'store'])->name('store');
        Route::put('/{user}', [\App\Http\Controllers\SuperAdmin\UserController::class, 'update'])->name('update');
        Route::delete('/{user}', [\App\Http\Controllers\SuperAdmin\UserController::class, 'destroy'])->name('destroy');
    });

    // Super Admin Modular Subscriptions Management Routes
    Route::prefix('superadmin/subscriptions')->name('superadmin.subscriptions.')->group(function () {
        Route::get('/', [\App\Http\Controllers\SuperAdmin\SubscriptionController::class, 'index'])->name('index');
        Route::post('/assign/{dairy}', [\App\Http\Controllers\SuperAdmin\SubscriptionController::class, 'assign'])->name('assign');
        Route::post('/module-price/{module}', [\App\Http\Controllers\SuperAdmin\SubscriptionController::class, 'updateModulePrice'])->name('update-module-price');
    });

    // Super Admin Subscription Plans (CRUD for /register & Packages)
    Route::prefix('superadmin/plans')->name('superadmin.plans.')->group(function () {
        Route::get('/', [\App\Http\Controllers\SuperAdmin\PlanController::class, 'index'])->name('index');
        Route::post('/', [\App\Http\Controllers\SuperAdmin\PlanController::class, 'store'])->name('store');
        Route::put('/{plan}', [\App\Http\Controllers\SuperAdmin\PlanController::class, 'update'])->name('update');
        Route::delete('/{plan}', [\App\Http\Controllers\SuperAdmin\PlanController::class, 'destroy'])->name('destroy');
    });

    // Super Admin All Payments & Revenue Routes
    Route::prefix('superadmin/payments')->name('superadmin.payments.')->group(function () {
        Route::get('/', [\App\Http\Controllers\SuperAdmin\PaymentController::class, 'index'])->name('index');
        Route::post('/', [\App\Http\Controllers\SuperAdmin\PaymentController::class, 'store'])->name('store');
        Route::delete('/{payment}', [\App\Http\Controllers\SuperAdmin\PaymentController::class, 'destroy'])->name('destroy');
    });

    // Super Admin SMTP Mail Diagnostic & Live Test Page
    Route::get('superadmin/test-mail', function (\Illuminate\Http\Request $request) {
        if (!auth()->user()->isSuperAdmin()) {
            abort(403, 'Super Admin only');
        }
        $to = trim((string) $request->query('to', ''));
        $diag = [
            'config_cached' => app()->configurationIsCached() ? 'YES (Run /clear-cache!)' : 'No (Live .env active)',
            'mail_mailer' => config('mail.default'),
            'smtp_host' => config('mail.mailers.smtp.host'),
            'smtp_port' => config('mail.mailers.smtp.port'),
            'smtp_encryption' => config('mail.mailers.smtp.encryption'),
            'smtp_username' => config('mail.mailers.smtp.username'),
            'smtp_password_length' => strlen((string) config('mail.mailers.smtp.password')),
            'from_address' => config('mail.from.address'),
            'from_name' => config('mail.from.name'),
        ];

        $sendResult = null;
        $smtpTranscript = '';
        if ($to !== '') {
            $activeMailer = config('mail.default') === 'failover' ? 'smtp' : config('mail.default');
            if (in_array($activeMailer, ['log', 'array', null, ''], true)) {
                $sendResult = ['status' => 'warning', 'message' => "MAIL_MAILER is currently '{$activeMailer}', so emails are NOT leaving the server. Set MAIL_MAILER=smtp in .env and visit /clear-cache."];
            } else {
                try {
                    $sent = \Illuminate\Support\Facades\Mail::mailer($activeMailer)->raw(
                        "SmartDairyWala Live SMTP Test Email sent at " . now()->toDateTimeString() . "\nHost: " . config('mail.mailers.smtp.host'),
                        function ($msg) use ($to) {
                            $msg->to($to)->subject('Live SMTP Test | SmartDairyWala');
                        }
                    );
                    $ack = '';
                    if ($sent) {
                        $rawDebug = (string) $sent->getSymfonySentMessage()->getDebug();
                        // Remove base64 auth lines before displaying transcript
                        $lines = array_filter(explode("\n", $rawDebug), function ($line) {
                            return !preg_match('/^[>]\s*[A-Za-z0-9+\/=]{8,}$/', trim($line));
                        });
                        $smtpTranscript = trim(implode("\n", $lines));
                        if (preg_match_all('/^<\s*(250\s+[^\r\n]+)/m', $rawDebug, $m) && !empty($m[1])) {
                            $ack = trim((string) end($m[1]));
                        }
                    }
                    $sendResult = ['status' => 'success', 'message' => "Email accepted by " . config('mail.mailers.smtp.host') . ":" . config('mail.mailers.smtp.port') . " for {$to}. Ack: " . ($ack ?: '250 OK')];
                } catch (\Throwable $e) {
                    $sendResult = ['status' => 'error', 'message' => $e->getMessage()];
                }
            }
        }

        if ($request->wantsJson() || $request->query('json')) {
            return response()->json([
                'config' => $diag,
                'send_test' => $sendResult,
                'transcript' => $smtpTranscript,
            ], 200, [], JSON_PRETTY_PRINT);
        }

        $rowsHtml = '';
        foreach ($diag as $k => $v) {
            $rowsHtml .= '<tr class="border-b border-slate-100"><td class="py-2 px-3 font-mono font-bold text-slate-600">' . htmlspecialchars($k) . '</td><td class="py-2 px-3 font-mono text-slate-900">' . htmlspecialchars((string) $v) . '</td></tr>';
        }
        $statusBanner = '';
        if ($sendResult) {
            $cls = match($sendResult['status']) {
                'success' => 'bg-emerald-50 border-emerald-200 text-emerald-900',
                'warning' => 'bg-amber-50 border-amber-200 text-amber-900',
                default => 'bg-rose-50 border-rose-200 text-rose-900',
            };
            $statusBanner = '<div class="p-4 rounded-2xl border text-xs font-bold ' . $cls . '">' . htmlspecialchars($sendResult['message']) . '</div>';
        }
        $transcriptHtml = $smtpTranscript !== ''
            ? '<div class="bg-slate-900 text-emerald-300 p-4 rounded-2xl text-[11px] font-mono whitespace-pre-wrap overflow-x-auto max-h-64">' . htmlspecialchars($smtpTranscript) . '</div>'
            : '';
        $safeTo = htmlspecialchars($to ?: 'tbirla120@gmail.com');

        return response(<<<HTML
<!DOCTYPE html>
<html lang="hi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SMTP Mail Diagnostics | SmartDairyWala</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen py-8 px-4 flex items-center justify-center">
    <div class="max-w-2xl w-full bg-white rounded-3xl p-6 sm:p-8 border border-slate-200 shadow-xl space-y-5">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-xl font-extrabold text-slate-900">SMTP Mail Live Diagnostics</h1>
                <p class="text-xs text-slate-500">Verify live server mail settings & test real inbox delivery.</p>
            </div>
            <a href="/clear-cache" class="px-3 py-1.5 rounded-xl bg-amber-100 text-amber-900 text-xs font-bold border border-amber-200">Clear Cache</a>
        </div>
        {$statusBanner}
        {$transcriptHtml}
        <form method="GET" action="/superadmin/test-mail" class="flex gap-2">
            <input type="email" name="to" value="{$safeTo}" required placeholder="Enter email to test..." class="flex-1 px-3 py-2 text-xs border border-slate-200 rounded-xl">
            <button type="submit" class="px-4 py-2 rounded-xl bg-[#002e79] text-white text-xs font-bold">Send Test Email Now</button>
        </form>
        <div class="border border-slate-200 rounded-2xl overflow-hidden text-xs">
            <table class="w-full text-left">{$rowsHtml}</table>
        </div>
        <div class="flex gap-3 text-xs font-bold">
            <a href="/forgot-password" class="text-[#002e79] hover:underline">&larr; Test Forgot Password</a>
            <a href="/dashboard" class="text-slate-600 hover:underline ml-auto">Dashboard &rarr;</a>
        </div>
    </div>
</body>
</html>
HTML);
    })->name('superadmin.test-mail');

    // Dairy Owner Self-Service Subscription Page
    Route::get('my-subscription', [\App\Http\Controllers\Dairy\SubscriptionController::class, 'index'])->name('dairy.subscription.index');
    Route::post('my-subscription/subscribe', [\App\Http\Controllers\Dairy\SubscriptionController::class, 'subscribe'])->name('dairy.subscription.subscribe');

    // Dairy Notifications Inbox
    Route::prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/', [\App\Http\Controllers\NotificationController::class, 'index'])->name('index');
        Route::post('/mark-all-read', [\App\Http\Controllers\NotificationController::class, 'markAllRead'])->name('mark-all-read');
        Route::post('/{id}/read', [\App\Http\Controllers\NotificationController::class, 'markRead'])->name('read');
        Route::post('/{id}/unread', [\App\Http\Controllers\NotificationController::class, 'markUnread'])->name('unread');
        Route::post('/{id}/archive', [\App\Http\Controllers\NotificationController::class, 'archive'])->name('archive');
        Route::post('/{id}/unarchive', [\App\Http\Controllers\NotificationController::class, 'unarchive'])->name('unarchive');
    });

    // Audit Logs
    Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit.index');
});
