<?php

namespace App\Livewire\Camaba;

use App\Support\NotificationDestination;
use Illuminate\Notifications\DatabaseNotification;
use Livewire\Component;

/**
 * Header notification bell: unread badge plus the newest notifications.
 * Every lookup goes through the authenticated user's own notification
 * relation, so another applicant's notification can never be read,
 * marked, or opened here.
 */
class NotificationBell extends Component
{
    public ?string $errorMessage = null;

    public function markAsRead(string $id): void
    {
        $this->findOwnNotification($id)?->markAsRead();
    }

    public function markAllAsRead(): void
    {
        auth()->user()?->notifications()->whereNull('read_at')->update(['read_at' => now()]);
    }

    public function open(string $id): void
    {
        $notification = $this->findOwnNotification($id);

        if (! $notification) {
            return;
        }

        $notification->markAsRead();

        $this->redirect(
            NotificationDestination::resolve($notification->data['url'] ?? null),
            navigate: true,
        );
    }

    private function findOwnNotification(string $id): ?DatabaseNotification
    {
        $notification = auth()->user()?->notifications()->whereKey($id)->first();

        if (! $notification) {
            $this->errorMessage = 'Notifikasi tidak ditemukan.';
        }

        return $notification;
    }

    public function render()
    {
        $user = auth()->user();

        return view('livewire.camaba.notification-bell', [
            'notifications' => $user
                ? $user->notifications()->latest()->limit(8)->get()
                : collect(),
            'unreadCount' => $user?->unreadNotifications()->count() ?? 0,
        ]);
    }
}
