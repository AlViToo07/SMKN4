<?php

namespace App\Support;

class SessionStatus
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public static function all(): array
    {
        return config('simpj.session_statuses', []);
    }

    /**
     * @return array<int, string>
     */
    public static function keys(): array
    {
        return array_keys(self::all());
    }

    /**
     * @return array<string, string>
     */
    public static function labels(): array
    {
        $out = [];
        foreach (self::all() as $key => $cfg) {
            $out[$key] = (string) ($cfg['label'] ?? $key);
        }

        return $out;
    }

    public static function label(?string $status): string
    {
        if ($status === null || $status === '') {
            return 'Belum Dicatat';
        }

        return (string) (self::all()[$status]['label'] ?? $status);
    }

    public static function isValid(?string $status): bool
    {
        return $status !== null && array_key_exists($status, self::all());
    }

    public static function requiresReason(?string $status): bool
    {
        return (bool) (self::all()[$status]['requires_reason'] ?? false);
    }

    public static function requiresTopicAndActivity(?string $status): bool
    {
        return (bool) (self::all()[$status]['requires_topic_and_activity'] ?? false);
    }

    public static function requiresSessionLink(?string $status): bool
    {
        return (bool) (self::all()[$status]['requires_session_link'] ?? false);
    }

    public static function countsAsTarget(?string $status): bool
    {
        return (bool) (self::all()[$status]['counts_as_target'] ?? true);
    }

    public static function countsAsTeaching(?string $status): bool
    {
        return (bool) (self::all()[$status]['counts_as_teaching'] ?? false);
    }

    public static function requiresTeachingOrActiveTeacher(?string $status): bool
    {
        return self::countsAsTeaching($status) || self::requiresSessionLink($status);
    }

    /**
     * @return array{label:string, icon:string, badge_class:string}
     */
    public static function uiMeta(?string $status): array
    {
        $cfg = $status !== null ? (self::all()[$status] ?? null) : null;

        return [
            'label' => $cfg['label'] ?? ($status ? (string) $status : 'Belum Dicatat'),
            'icon' => $cfg['icon'] ?? 'info',
            'badge_class' => $cfg['badge_class'] ?? 'bg-surface border-[1.5px] border-n-300 text-n-700',
        ];
    }

    /**
     * Aturan ringkas untuk konsumsi JavaScript form (create/edit).
     *
     * @return array<string, array{requires_reason:bool, requires_topic_and_activity:bool, requires_session_link:bool}>
     */
    public static function clientRules(): array
    {
        $rules = [];
        foreach (self::all() as $key => $cfg) {
            $rules[$key] = [
                'requires_reason' => (bool) ($cfg['requires_reason'] ?? false),
                'requires_topic_and_activity' => (bool) ($cfg['requires_topic_and_activity'] ?? false),
                'requires_session_link' => (bool) ($cfg['requires_session_link'] ?? false),
            ];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public static function absenceReasons(): array
    {
        return config('simpj.absence_reasons', []);
    }
}
