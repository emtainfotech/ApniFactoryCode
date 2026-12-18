<?php

namespace App\Filament\Pages;

use App\Models\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

class AdminNotifications extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-inbox';

    protected static string $view = 'filament.pages.admin-notifications';

    protected static ?string $navigationLabel = 'Admin Notifications';

    protected static ?string $title = 'Admin Notification Inbox';

    protected static ?int $navigationSort = 11;

    public string $filter = 'all';

    public static function getNavigationBadge(): ?string
    {
        try {
            $adminId = Auth::id();
            $count = Notification::where('type', 'admin')
                ->where('msgread', 0)
                ->when($adminId, function ($q) use ($adminId) {
                    $q->where(function ($s) use ($adminId) {
                        $s->where('user_id', $adminId)->orWhereNull('user_id');
                    });
                })
                ->count();

            return $count > 0 ? "New : {$count}" : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public function setFilter(string $value): void
    {
        $this->filter = in_array($value, ['all', 'unread'], true) ? $value : 'all';
    }

    public function markAsRead(int $id): void
    {
        $adminId = Auth::id();
        Notification::where('id', $id)
            ->where('type', 'admin')
            ->when($adminId, function ($q) use ($adminId) {
                $q->where(function ($s) use ($adminId) {
                    $s->where('user_id', $adminId)->orWhereNull('user_id');
                });
            })
            ->update(['msgread' => 1, 'updated_at' => now()]);
    }

    public function markAllAsRead(): void
    {
        $adminId = Auth::id();
        Notification::where('type', 'admin')
            ->where('msgread', 0)
            ->when($adminId, function ($q) use ($adminId) {
                $q->where(function ($s) use ($adminId) {
                    $s->where('user_id', $adminId)->orWhereNull('user_id');
                });
            })
            ->update(['msgread' => 1, 'updated_at' => now()]);
    }

    public function getViewData(): array
    {
        $adminId = Auth::id();

        $baseQuery = Notification::where('type', 'admin')
            ->when($adminId, function ($q) use ($adminId) {
                $q->where(function ($s) use ($adminId) {
                    $s->where('user_id', $adminId)->orWhereNull('user_id');
                });
            });

        $unreadCount = (clone $baseQuery)->where('msgread', 0)->count();
        $totalCount = (clone $baseQuery)->count();

        $notifications = (clone $baseQuery)
            ->when($this->filter === 'unread', fn ($q) => $q->where('msgread', 0))
            ->orderBy('id', 'desc')
            ->limit(60)
            ->get();

        return [
            'notifications' => $notifications,
            'unreadCount'   => $unreadCount,
            'totalCount'    => $totalCount,
        ];
    }
}
