<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class EnforceSubModulePermissions
{
    /**
     * Enforce dairy subscription scope and staff sub-module View/Create/Edit/Delete permissions.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = auth()->user();
        if (!$user) {
            return $next($request);
        }

        $routeName = $request->route()?->getName();
        if (!$routeName) {
            return $next($request);
        }

        // Exempt platform, dashboard, profile, notification, subscription, and migration routes
        if (
            Str::startsWith($routeName, ['superadmin.', 'dairy.subscription.', 'notifications.', 'admin.website.'])
            || in_array($routeName, ['dashboard', 'profile', 'profile.update', 'theme.toggle', 'logout', 'login.demo'], true)
        ) {
            return $next($request);
        }

        // Super Admin not impersonating a dairy is restricted to platform pages anyway
        if ($user->isSuperAdmin() && !session()->has('active_dairy_id')) {
            return $next($request);
        }

        $context = $user->resolveRoutePermissionContext($routeName);
        if (!$context) {
            return $next($request);
        }

        // 1. Verify parent module is included in the dairy's active subscription
        if (!$user->isDairySubscribedTo($context['module'])) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['error' => 'Module not subscribed for this dairy.'], 403);
            }
            abort(403, 'यह मॉड्यूल आपकी डेयरी के सक्रिय सब्सक्रिप्शन प्लान में शामिल नहीं है।');
        }

        // 2. Dairy Admin & Super Admin (impersonating) have full CRUD on all subscribed modules
        if ($user->isDairyAdmin()) {
            return $next($request);
        }

        // 3. Determine required granular action (view, create, edit, delete) for staff user
        $requiredAction = $this->determineAction($request, $routeName);

        if (!$user->hasSubPermission($context['sub_module'], $requiredAction)) {
            $actionLabel = match ($requiredAction) {
                'view' => 'देखने (View)',
                'create' => 'नया जोड़ने (Create)',
                'edit' => 'बदलाव करने (Edit)',
                'delete' => 'डिलीट करने (Delete)',
                default => $requiredAction,
            };

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'error' => "आपको '{$context['label']}' में {$actionLabel} की अनुमति नहीं है।",
                ], 403);
            }

            abort(403, "अनुमति अस्वीकृत: आपको '{$context['label']}' में {$actionLabel} का अधिकार नहीं दिया गया है।");
        }

        return $next($request);
    }

    protected function determineAction(Request $request, string $routeName): string
    {
        $method = strtoupper($request->method());

        // Read-only AJAX helper endpoints (rate calculation, duplicate check, AJAX lookup)
        $readOnlyPostOrGetRoutes = [
            'collections.calc-rate',
            'collections.check-duplicate',
            'mobile-dairy.calc-rate',
            'milk-sales.calculate-rate',
            'milk-sales.buyer-rates',
            'rates.assigned-farmers',
            'dealer-payments.dues',
            'inventory.stock.details',
            'products.categories.ajax.get',
        ];
        if (in_array($routeName, $readOnlyPostOrGetRoutes, true)) {
            return 'view';
        }

        if ($method === 'DELETE' || Str::contains($routeName, ['.destroy', '.bulk-delete'])) {
            return 'delete';
        }

        if (
            in_array($method, ['PUT', 'PATCH'], true)
            || Str::contains($routeName, [
                '.edit', '.update', '.toggle', '.adjust', '.verify-save',
                '.mark-paid', '.bulk-approve', '.set-default', '.assign',
                '.unassign', '.recalculate', '.update-status', '.deliver',
                '.skip-customer', '.undo-deliver', '.receive', '.repayment',
            ])
        ) {
            return 'edit';
        }

        if ($method === 'POST' || Str::contains($routeName, ['.create', '.store', '.generate', '.import', '.add-'])) {
            return 'create';
        }

        return 'view';
    }
}
