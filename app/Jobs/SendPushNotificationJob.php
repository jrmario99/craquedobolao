<?php

namespace App\Jobs;

use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

class SendPushNotificationJob implements ShouldQueue
{
    use Queueable;

    public int    $tries = 3;

    public function __construct(
        public readonly int    $userId,
        public readonly string $title,
        public readonly string $body,
        public readonly array  $data = []
    )
    {
        // Fila definida aqui: tipar $queue na classe conflita com o trait Queueable (erro fatal).
        $this->onQueue('notifications');
    }

    public function handle(): void
    {
        $user = User::find($this->userId);

        if (! $user || ! $user->push_subscription) {
            return;
        }

        $subscriptionData = is_string($user->push_subscription)
            ? json_decode($user->push_subscription, true)
            : $user->push_subscription;

        if (empty($subscriptionData['endpoint'])) {
            return;
        }

        $vapidPublicKey  = config('services.vapid.public_key');
        $vapidPrivateKey = config('services.vapid.private_key');

        if (! $vapidPublicKey || ! $vapidPrivateKey) {
            Log::warning('SendPushNotificationJob: VAPID keys não configuradas. Execute php artisan vapid:generate');
            return;
        }

        $webPush = new WebPush([
            'VAPID' => [
                'subject'    => config('services.vapid.subject'),
                'publicKey'  => $vapidPublicKey,
                'privateKey' => $vapidPrivateKey,
            ],
        ]);

        $subscription = Subscription::create($subscriptionData);

        $payload = json_encode([
            'title' => $this->title,
            'body'  => $this->body,
            'icon'  => '/icons/icon-192x192.png',
            'badge' => '/icons/badge-72x72.png',
            'url'   => $this->data['url'] ?? '/dashboard',
        ]);

        $report = $webPush->sendOneNotification($subscription, $payload);

        if (! $report->isSuccess()) {
            Log::warning("SendPushNotificationJob: falha ao enviar push para user {$this->userId} — " . $report->getReason());

            if ($report->isSubscriptionExpired()) {
                $user->update(['push_subscription' => null]);
            }
        }
    }
}
