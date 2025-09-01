<?php
// Notification Service
namespace App\Services;

use App\Models\User;
use App\Models\Notification;
use Illuminate\Support\Facades\Http;

class NotificationService
{
    /**
     * Send notification through multiple channels
     */
    public function send(User $user, string $type, string $title, string $message, array $data = []): void
    {
        // Create notification record
        $notification = Notification::create([
            'user_id' => $user->id,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'data' => $data,
            'channel' => 'push',
            'status' => 'pending'
        ]);

        // Send push notification
        $this->sendPushNotification($user, $notification);

        // Send email for critical notifications
        if (in_array($type, ['booking_accepted', 'booking_cancelled', 'payment_confirmed'])) {
            $this->sendEmailNotification($user, $notification);
        }
    }

    private function sendPushNotification(User $user, Notification $notification): void
    {
        $deviceTokens = $user->deviceTokens()->active()->pluck('token');
        
        if ($deviceTokens->isEmpty()) {
            return;
        }

        $payload = [
            'registration_ids' => $deviceTokens->toArray(),
            'notification' => [
                'title' => $notification->title,
                'body' => $notification->message,
                'sound' => 'default',
                'badge' => $user->notifications()->unread()->count()
            ],
            'data' => array_merge($notification->data, [
                'notification_id' => $notification->id,
                'type' => $notification->type
            ])
        ];

        try {
            $response = Http::withHeaders([
                'Authorization' => 'key=' . config('services.firebase.server_key'),
                'Content-Type' => 'application/json'
            ])->post('https://fcm.googleapis.com/fcm/send', $payload);

            if ($response->successful()) {
                $notification->markAsSent();
            } else {
                $notification->update(['status' => 'failed']);
            }

        } catch (\Exception $e) {
            \Log::error('Push notification failed: ' . $e->getMessage());
            $notification->update(['status' => 'failed']);
        }
    }

    private function sendEmailNotification(User $user, Notification $notification): void
    {
        // Queue email job
        \App\Jobs\SendEmailNotification::dispatch($user, $notification);
    }
}