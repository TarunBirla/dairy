<?php

namespace App\Observers;

use App\Models\Farmer;
use App\Models\MilkCollection;
use App\Models\Notification;
use App\Models\User;
use App\Services\FirebaseFcmService;
use Illuminate\Support\Facades\Log;

class MilkCollectionNotificationObserver
{
    public function created(MilkCollection $collection): void
    {
        try {
            $farmer = Farmer::withoutGlobalScope('dairy_scope')
                ->with('user')
                ->find($collection->farmer_id);

            if (!$farmer || !$farmer->user) {
                return;
            }

            $user = $farmer->user;
            $shiftLabel = $collection->shift ? ucfirst($collection->shift) : 'Daily';
            $qty = number_format((float) ($collection->quantity_liters ?? 0), 2);
            $fat = number_format((float) ($collection->fat ?? 0), 1);
            $net = number_format((float) ($collection->net_amount ?? 0), 2);

            $title = 'Milk Collection Recorded';
            $body = "{$shiftLabel} Shift | {$qty} L | Fat: {$fat}% | Amt: Rs. {$net}";

            $data = [
                'type' => 'collection_created',
                'collection_id' => (string) $collection->id,
                'receipt_number' => (string) ($collection->receipt_number ?? ''),
                'farmer_id' => (string) $farmer->id,
                'shift' => (string) ($collection->shift ?? ''),
                'collection_date' => $collection->collection_date
                    ? $collection->collection_date->format('Y-m-d')
                    : '',
            ];

            // Record in-app notification for the farmer's notifications inbox.
            $this->storeInAppNotification($collection, $farmer, $user, $title, $body);

            // Send push notification after HTTP response if farmer has an FCM token.
            if (!empty($user->fcm_token)) {
                $userId = $user->id;
                $sendTask = function () use ($userId, $title, $body, $data) {
                    $freshUser = User::find($userId);
                    if ($freshUser && !empty($freshUser->fcm_token)) {
                        app(FirebaseFcmService::class)->sendToUser($freshUser, $title, $body, $data);
                    }
                };

                if (app()->runningInConsole()) {
                    $sendTask();
                } else {
                    dispatch($sendTask)->afterResponse();
                }
            }
        } catch (\Throwable $e) {
            Log::error('MilkCollectionNotificationObserver error: ' . $e->getMessage(), [
                'collection_id' => $collection->id ?? null,
            ]);
        }
    }

    protected function storeInAppNotification(
        MilkCollection $collection,
        Farmer $farmer,
        User $user,
        string $title,
        string $body
    ): void {
        try {
            $payload = [
                'dairy_id' => $collection->dairy_id ?? $farmer->dairy_id ?? $user->dairy_id ?? 1,
                'user_id' => $user->id,
                'title' => $title,
                'message' => $body,
                'channel' => 'push',
                'type' => 'success',
                'status' => 'sent',
                'is_read' => false,
                'is_archived' => false,
            ];

            if (Notification::hasInboxColumns()) {
                $payload['module'] = 'procurement';
                $payload['action_type'] = 'created';
                $payload['model_type'] = MilkCollection::class;
                $payload['model_id'] = $collection->id;
                $payload['ref_code'] = $collection->receipt_number;
            }

            Notification::create($payload);
        } catch (\Throwable $e) {
            Log::warning('Failed to store farmer in-app collection notification: ' . $e->getMessage());
        }
    }
}
