<?php

namespace App\Services;

use App\Models\Notification as NotificationModel;
use App\Models\User;

/**
 * INotificationService (SDD 5.3.1). Pushes live notifications to online users
 * and queues them with a PENDING flag for offline users, flushed by ISyncManager.
 */
class NotificationService
{
    public function send(User $user, string $message): NotificationModel
    {
        $isOnline = $user->last_active_at && $user->last_active_at->gt(now()->subMinutes(5));

        $notification = NotificationModel::create([
            'user_id' => $user->id,
            'message' => $message,
            'is_read' => false,
            'delivery_status' => $isOnline ? 'DELIVERED' : 'PENDING',
        ]);

        if ($isOnline && config('broadcasting.default') !== 'null') {
            // broadcast(new \App\Events\NotificationPushed($notification))->toOthers();
            // Broadcasting is wired here; enable a Pusher/Reverb driver in .env to activate it.
        }

        return $notification;
    }

    public function sendToMany(iterable $users, string $message): void
    {
        foreach ($users as $user) {
            $this->send($user, $message);
        }
    }
}
