<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AppVersionService
{
    public const DEFAULT_PLAYSTORE_URL = 'https://play.google.com/store/apps/details?id=com.app.apnifactory';
    public const DEFAULT_TITLE = 'New Update Available!';
    public const DEFAULT_MESSAGE = 'We have released a newer, faster version of Apni Factory with bug fixes and new improvements. Update now from Google Play Store.';

    /**
     * Reads Play Store app update configuration safely from profiles table.
     */
    public static function getConfig(): array
    {
        $enabledRaw = self::getAttr('app_update_popup_enabled', '0');
        $forceRaw = self::getAttr('app_force_update', '0');
        $latestCode = max(0, (int) self::getAttr('app_latest_version_code', '2031'));
        $latestName = trim(self::getAttr('app_latest_version_name', '14.0.11')) ?: '14.0.11';
        $title = trim(self::getAttr('app_update_title', self::DEFAULT_TITLE)) ?: self::DEFAULT_TITLE;
        $message = trim(self::getAttr('app_update_message', self::DEFAULT_MESSAGE)) ?: self::DEFAULT_MESSAGE;
        $playStoreUrl = trim(self::getAttr('app_playstore_url', self::DEFAULT_PLAYSTORE_URL)) ?: self::DEFAULT_PLAYSTORE_URL;

        return [
            'update_enabled'      => in_array(strtolower($enabledRaw), ['1', 'true', 'yes', 'on'], true),
            'force_update'        => in_array(strtolower($forceRaw), ['1', 'true', 'yes', 'on'], true),
            'latest_version_code' => $latestCode,
            'latest_version_name' => $latestName,
            'title'               => $title,
            'message'             => $message,
            'play_store_url'      => $playStoreUrl,
        ];
    }

    /**
     * Persists Play Store app update configuration cleanly into profiles (viewon = App).
     */
    public static function saveConfig(array $input): array
    {
        $enabled = !empty($input['update_enabled']) ? '1' : '0';
        $force = !empty($input['force_update']) ? '1' : '0';
        $latestCode = (string) max(1, (int) ($input['latest_version_code'] ?? 20));
        $latestName = trim((string) ($input['latest_version_name'] ?? '14.0.0')) ?: '14.0.0';
        $title = trim((string) ($input['title'] ?? self::DEFAULT_TITLE)) ?: self::DEFAULT_TITLE;
        $message = trim((string) ($input['message'] ?? self::DEFAULT_MESSAGE)) ?: self::DEFAULT_MESSAGE;
        $playStoreUrl = trim((string) ($input['play_store_url'] ?? self::DEFAULT_PLAYSTORE_URL)) ?: self::DEFAULT_PLAYSTORE_URL;

        self::setAttr('app_update_popup_enabled', $enabled);
        self::setAttr('app_force_update', $force);
        self::setAttr('app_latest_version_code', $latestCode);
        self::setAttr('app_latest_version_name', $latestName);
        self::setAttr('app_update_title', $title);
        self::setAttr('app_update_message', $message);
        self::setAttr('app_playstore_url', $playStoreUrl);

        return self::getConfig();
    }

    private static function getAttr(string $attribute, string $default = ''): string
    {
        try {
            if (!Schema::hasTable('profiles')) {
                return $default;
            }
            $val = DB::table('profiles')->where('attribute', $attribute)->value('value');
            return $val !== null ? (string) $val : $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }

    private static function setAttr(string $attribute, string $value): void
    {
        if (!Schema::hasTable('profiles')) {
            return;
        }
        $exists = DB::table('profiles')->where('attribute', $attribute)->exists();
        if ($exists) {
            DB::table('profiles')->where('attribute', $attribute)->update([
                'value'      => $value,
                'viewon'     => 'App',
                'updated_at' => now(),
            ]);
        } else {
            DB::table('profiles')->insert([
                'attribute'  => $attribute,
                'value'      => $value,
                'viewon'     => 'App',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
