<?php

namespace App\Observers;

use App\Models\Dairy;
use App\Models\Notification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class DairyActivityObserver
{
    /**
     * Prevent infinite recursion during notification creation
     */
    protected static bool $isLogging = false;

    /**
     * Model to Inbox Section & Label map
     */
    public static function trackedModels(): array
    {
        return [
            // Procurement & Farmers
            \App\Models\Farmer::class => ['section' => 'procurement', 'label' => 'Farmer'],
            \App\Models\MilkCollection::class => ['section' => 'procurement', 'label' => 'Milk Collection'],
            \App\Models\RateChart::class => ['section' => 'procurement', 'label' => 'Rate Chart'],
            \App\Models\RateCorrection::class => ['section' => 'procurement', 'label' => 'Rate Correction'],
            \App\Models\FarmerAdvance::class => ['section' => 'procurement', 'label' => 'Farmer Advance'],
            \App\Models\FarmerAdvanceRepayment::class => ['section' => 'procurement', 'label' => 'Advance Repayment'],
            \App\Models\FarmerLoan::class => ['section' => 'procurement', 'label' => 'Farmer Loan'],
            \App\Models\FarmerDeduction::class => ['section' => 'procurement', 'label' => 'Farmer Deduction'],
            \App\Models\DeductionCategory::class => ['section' => 'procurement', 'label' => 'Deduction Category'],
            \App\Models\FarmerSettlement::class => ['section' => 'procurement', 'label' => 'Farmer Settlement'],
            \App\Models\FarmerInvoice::class => ['section' => 'procurement', 'label' => 'Farmer Invoice'],
            \App\Models\FarmerWallet::class => ['section' => 'procurement', 'label' => 'Farmer Wallet'],
            \App\Models\FarmerEmergencyFund::class => ['section' => 'procurement', 'label' => 'Emergency Fund'],
            \App\Models\CollectionCenter::class => ['section' => 'procurement', 'label' => 'Collection Center'],

            // POS & Wholesale Milk Sales
            \App\Models\PosOrder::class => ['section' => 'pos_sales', 'label' => 'POS Counter Order'],
            \App\Models\CounterCashbook::class => ['section' => 'pos_sales', 'label' => 'Counter Cashbook'],
            \App\Models\Invoice::class => ['section' => 'pos_sales', 'label' => 'Customer Invoice'],
            \App\Models\Payment::class => ['section' => 'pos_sales', 'label' => 'Payment Receipt'],
            \App\Models\MilkSale::class => ['section' => 'pos_sales', 'label' => 'Wholesale Milk Sale'],
            \App\Models\Buyer::class => ['section' => 'pos_sales', 'label' => 'Wholesale Buyer'],
            \App\Models\BuyerInvoice::class => ['section' => 'pos_sales', 'label' => 'Buyer Invoice'],
            \App\Models\BuyerPayment::class => ['section' => 'pos_sales', 'label' => 'Buyer Payment'],
            \App\Models\PosCounter::class => ['section' => 'pos_sales', 'label' => 'POS Counter'],

            // Customers
            \App\Models\Customer::class => ['section' => 'customers', 'label' => 'Customer'],
            \App\Models\CustomerGroup::class => ['section' => 'customers', 'label' => 'Customer Group'],
            \App\Models\CustomerSpecialRate::class => ['section' => 'customers', 'label' => 'Special Rate'],
            \App\Models\CustomerVacation::class => ['section' => 'customers', 'label' => 'Customer Vacation'],
            \App\Models\Subscription::class => ['section' => 'customers', 'label' => 'Milk Subscription'],
            \App\Models\ProductBooking::class => ['section' => 'customers', 'label' => 'Product Booking'],

            // Products & Inventory
            \App\Models\Product::class => ['section' => 'products', 'label' => 'Product'],
            \App\Models\Category::class => ['section' => 'products', 'label' => 'Product Category'],
            \App\Models\Dealer::class => ['section' => 'products', 'label' => 'Product Dealer'],
            \App\Models\DealerPayment::class => ['section' => 'products', 'label' => 'Dealer Payment'],
            \App\Models\ProductPurchase::class => ['section' => 'products', 'label' => 'Product Purchase'],
            \App\Models\ProductSale::class => ['section' => 'products', 'label' => 'Product Sale'],
            \App\Models\InventoryTransaction::class => ['section' => 'products', 'label' => 'Stock Adjustment'],
            \App\Models\StockTransfer::class => ['section' => 'products', 'label' => 'Stock Transfer'],
            \App\Models\BottleTracking::class => ['section' => 'products', 'label' => 'Bottle Tracking'],

            // Delivery & Fleet
            \App\Models\DailyDelivery::class => ['section' => 'delivery', 'label' => 'Daily Delivery'],
            \App\Models\DeliveryRoute::class => ['section' => 'delivery', 'label' => 'Delivery Route'],
            \App\Models\Vehicle::class => ['section' => 'delivery', 'label' => 'Vehicle'],
            \App\Models\Driver::class => ['section' => 'delivery', 'label' => 'Driver'],
            \App\Models\MilkDispatch::class => ['section' => 'delivery', 'label' => 'Milk Dispatch'],
            \App\Models\ProductLoad::class => ['section' => 'delivery', 'label' => 'Route Load/Unload'],
            \App\Models\VehicleAdvance::class => ['section' => 'delivery', 'label' => 'Vehicle Advance'],
            \App\Models\VehicleAdvanceRepayment::class => ['section' => 'delivery', 'label' => 'Vehicle Repayment'],

            // Finance & Expenses
            \App\Models\Expense::class => ['section' => 'finance', 'label' => 'Expense'],
            \App\Models\ExpenseCategory::class => ['section' => 'finance', 'label' => 'Expense Category'],
            \App\Models\DairySubscription::class => ['section' => 'finance', 'label' => 'Plan Subscription'],
            \App\Models\SubscriptionPayment::class => ['section' => 'finance', 'label' => 'Subscription Payment'],

            // Staff & HR
            \App\Models\User::class => ['section' => 'staff', 'label' => 'User / Staff'],
            \App\Models\StaffAttendance::class => ['section' => 'staff', 'label' => 'Staff Attendance'],
            \App\Models\StaffAdvance::class => ['section' => 'staff', 'label' => 'Staff Advance'],
            \App\Models\StaffSalary::class => ['section' => 'staff', 'label' => 'Staff Salary'],

            // Settings & System
            \App\Models\Branch::class => ['section' => 'settings', 'label' => 'Dairy Branch'],
            \App\Models\SystemSetting::class => ['section' => 'settings', 'label' => 'Dairy Setting'],
            \App\Models\SupportTicket::class => ['section' => 'settings', 'label' => 'Support Ticket'],
        ];
    }

    public function created(Model $model): void
    {
        $this->record($model, 'created');
    }

    public function updated(Model $model): void
    {
        // Ignore updates where only timestamps or auth tokens changed
        $changes = array_diff(array_keys($model->getChanges()), ['updated_at', 'created_at', 'remember_token']);
        if (empty($changes)) {
            return;
        }
        $this->record($model, 'updated', $changes);
    }

    public function deleted(Model $model): void
    {
        $this->record($model, 'deleted');
    }

    protected function record(Model $model, string $action, array $changedFields = []): void
    {
        if (self::$isLogging || app()->runningInConsole()) {
            return;
        }

        // Skip if not running with upgraded notifications table yet
        if (!Notification::hasInboxColumns()) {
            return;
        }

        try {
            self::$isLogging = true;

            $class = get_class($model);
            $meta = self::trackedModels()[$class] ?? [
                'section' => 'settings',
                'label' => Str::headline(class_basename($class)),
            ];

            $section = $meta['section'];
            $entityLabel = $meta['label'];

            $dairyId = $model->dairy_id
                ?? session('active_dairy_id')
                ?? (auth()->check() ? auth()->user()->dairy_id : null)
                ?? 1;

            $actor = auth()->check() ? auth()->user() : null;
            $actorName = $actor ? $actor->name : 'System';
            $actorId = $actor ? $actor->id : null;

            $identifier = $this->resolveIdentifier($model);
            $summary = $this->resolveSummary($model, $changedFields, $action);

            $verbTitle = match ($action) {
                'created' => 'Added',
                'updated' => 'Updated',
                'deleted' => 'Deleted',
                default => ucfirst($action),
            };

            $typeColor = match ($action) {
                'created' => 'success',
                'updated' => 'info',
                'deleted' => 'alert',
                default => 'info',
            };

            $title = $identifier
                ? "{$entityLabel} {$verbTitle}: {$identifier}"
                : "{$entityLabel} {$verbTitle}";

            $actionVerbHi = match ($action) {
                'created' => 'added',
                'updated' => 'updated',
                'deleted' => 'deleted',
                default => $action,
            };

            $message = trim(sprintf(
                '%s %s by %s.%s',
                $entityLabel . ($identifier ? " ({$identifier})" : ''),
                $actionVerbHi,
                $actorName,
                $summary ? " {$summary}" : ''
            ));

            $notification = Notification::create([
                'dairy_id' => $dairyId,
                'user_id' => $actorId,
                'title' => Str::limit($title, 240),
                'message' => Str::limit($message, 1000),
                'channel' => 'web',
                'type' => $typeColor,
                'module' => $section,
                'action_type' => $action,
                'model_type' => class_basename($class),
                'model_id' => $model->getKey(),
                'actor_name' => $actorName,
                'actor_id' => $actorId,
                'status' => 'unread',
                'is_read' => false,
                'is_archived' => false,
                'is_critical' => $action === 'deleted',
            ]);

            if ($notification && empty($notification->ref_code)) {
                $notification->ref_code = 'NTF-' . str_pad((string)$notification->id, 5, '0', STR_PAD_LEFT);
                $notification->saveQuietly();
            }
        } catch (\Throwable $e) {
            // Never break dairy operations because of activity notification logging
        } finally {
            self::$isLogging = false;
        }
    }

    protected function resolveIdentifier(Model $model): string
    {
        foreach (['name', 'title', 'invoice_number', 'order_number', 'receipt_number', 'payment_number', 'settlement_number', 'ticket_number', 'code', 'vehicle_number', 'key'] as $field) {
            $val = $model->getAttribute($field);
            if (!empty($val) && is_scalar($val)) {
                return (string) $val;
            }
        }
        return $model->getKey() ? ('#' . $model->getKey()) : '';
    }

    protected function resolveSummary(Model $model, array $changedFields, string $action): string
    {
        $parts = [];

        if ($model->getAttribute('quantity_liters') !== null) {
            $parts[] = 'Qty: ' . $model->getAttribute('quantity_liters') . ' L';
        } elseif ($model->getAttribute('quantity') !== null) {
            $parts[] = 'Qty: ' . $model->getAttribute('quantity');
        }

        foreach (['total_amount', 'net_amount', 'amount', 'price', 'balance'] as $moneyField) {
            $val = $model->getAttribute($moneyField);
            if ($val !== null && is_numeric($val) && (float)$val != 0) {
                $parts[] = '₹' . number_format((float)$val, 2);
                break;
            }
        }

        if ($action === 'updated' && !empty($changedFields)) {
            $cleanFields = array_slice(array_map(fn ($f) => str_replace('_', ' ', $f), $changedFields), 0, 4);
            $parts[] = 'Changed: ' . implode(', ', $cleanFields);
        }

        return implode(' • ', $parts);
    }
}
