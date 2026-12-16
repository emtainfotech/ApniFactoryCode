<?php

namespace App\Filament\Pages;

use App\Services\AppVersionService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class AppUpdateSettings extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-refresh';
    protected static ?string $slug = 'app-update-settings';
    protected static string $view = 'filament.pages.app-update-settings';
    protected static ?string $navigationGroup = 'System Settings';
    protected static ?string $navigationLabel = 'App Update Popup';
    protected static ?string $title = 'Play Store App Update & Version Control';
    protected static ?int $navigationSort = 98;

    public bool $updateEnabled = false;
    public bool $forceUpdate = false;
    public string $latestVersionCode = '20';
    public string $latestVersionName = '14.0.0';
    public string $updateTitle = AppVersionService::DEFAULT_TITLE;
    public string $updateMessage = AppVersionService::DEFAULT_MESSAGE;
    public string $playStoreUrl = AppVersionService::DEFAULT_PLAYSTORE_URL;

    public function mount(): void
    {
        $cfg = AppVersionService::getConfig();
        $this->updateEnabled = !empty($cfg['update_enabled']);
        $this->forceUpdate = !empty($cfg['force_update']);
        $this->latestVersionCode = (string) ($cfg['latest_version_code'] ?? 20);
        $this->latestVersionName = (string) ($cfg['latest_version_name'] ?? '14.0.0');
        $this->updateTitle = (string) ($cfg['title'] ?? AppVersionService::DEFAULT_TITLE);
        $this->updateMessage = (string) ($cfg['message'] ?? AppVersionService::DEFAULT_MESSAGE);
        $this->playStoreUrl = (string) ($cfg['play_store_url'] ?? AppVersionService::DEFAULT_PLAYSTORE_URL);
    }

    public function saveAppUpdateSettings(): void
    {
        $code = max(1, (int) $this->latestVersionCode);
        $saved = AppVersionService::saveConfig([
            'update_enabled'      => $this->updateEnabled,
            'force_update'        => $this->forceUpdate,
            'latest_version_code' => $code,
            'latest_version_name' => $this->latestVersionName,
            'title'               => $this->updateTitle,
            'message'             => $this->updateMessage,
            'play_store_url'      => $this->playStoreUrl,
        ]);

        $this->latestVersionCode = (string) $saved['latest_version_code'];
        $this->latestVersionName = (string) $saved['latest_version_name'];
        $this->updateTitle = (string) $saved['title'];
        $this->updateMessage = (string) $saved['message'];
        $this->playStoreUrl = (string) $saved['play_store_url'];

        Notification::make()
            ->title($this->updateEnabled ? 'App Update Popup Enabled!' : 'App Update Popup Disabled!')
            ->body("Target Play Store build: v{$this->latestVersionName} (Code {$this->latestVersionCode}).")
            ->success()
            ->send();
    }
}
