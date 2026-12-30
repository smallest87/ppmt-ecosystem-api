<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Throwable;

class ActivityLogger
{
    private const REDACTED_KEYS = [
        'password',
        'remember_token',
        'api_token',
        'nik',
        'kk_number',
        'ktp_path',
        'kk_path',
        'marriage_certificate_path',
        'surat_nikah',
    ];

    public static function record(
        string $domain,
        string $action,
        string $summary,
        ?Model $subject = null,
        ?User $actor = null,
        ?string $roleSnapshot = null,
        ?string $kavlingCode = null,
        ?array $before = null,
        ?array $after = null,
    ): ?ActivityLog {
        try {
            $request = request();
            $user = $actor ?? Auth::user();

            $actorName = $user?->name
                ?? $user?->display_name
                ?? $user?->username
                ?? null;

            return ActivityLog::create([
                'actor_user_id' => $user?->id,
                'actor_name_snapshot' => $actorName ? mb_substr((string) $actorName, 0, 150) : null,
                'actor_role_snapshot' => $roleSnapshot,
                'kavling_code' => $kavlingCode,
                'domain' => $domain,
                'action' => $action,
                'subject_type' => $subject?->getMorphClass(),
                'subject_id' => $subject?->getKey(),
                'summary' => mb_substr($summary, 0, 255),
                'before_json' => $before !== null ? self::sanitize($before) : null,
                'after_json' => $after !== null ? self::sanitize($after) : null,
                'ip_address' => $request?->ip(),
                'created_at' => now(),
            ]);
        } catch (Throwable $e) {
            Log::warning('ActivityLogger gagal mencatat aktivitas.', [
                'domain' => $domain,
                'action' => $action,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    private static function sanitize(array $payload): array
    {
        $clean = [];

        foreach ($payload as $key => $value) {
            $lowerKey = strtolower((string) $key);

            if (in_array($lowerKey, self::REDACTED_KEYS, true)) {
                $clean[$key] = '[REDACTED]';
                continue;
            }

            if (is_array($value)) {
                $clean[$key] = self::sanitize($value);
                continue;
            }

            $clean[$key] = $value;
        }

        return $clean;
    }
}