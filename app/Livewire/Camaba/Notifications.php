<?php

namespace App\Livewire\Camaba;

use App\Support\NotificationDestination;
use Illuminate\Notifications\DatabaseNotification;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Full notification history for the signed-in applicant, paginated.
 * Ownership is enforced by querying only the authenticated user's own
 * notification relation — IDs belonging to anyone else simply do not
 * resolve.
 */
#[Layout('layouts.camaba', ['title' => 'Notifikasi'])]
class Notifications extends Component
{
    use WithPagination;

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
        return view('livewire.camaba.notifications', [
            'notifications' => auth()->user()
                ? auth()->user()->notifications()->latest()->paginate(10)
                : collect(),
            'unreadCount' => auth()->user()?->unreadNotifications()->count() ?? 0,
        ]);
    }
}
