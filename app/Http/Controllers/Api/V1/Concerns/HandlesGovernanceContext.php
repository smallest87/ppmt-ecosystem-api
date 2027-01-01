<?php

namespace App\Http\Controllers\Api\V1\Concerns;

use App\Models\User;
use App\Models\UserGovernanceRole;
use Carbon\CarbonImmutable;

trait HandlesGovernanceContext
{
    protected function normalizeOccupantValue(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_bool($value)) {
            return $value ? 1 : 0;
        }

        if (is_int($value) || (is_string($value) && is_numeric($value))) {
            $intVal = (int) $value;
            if ($intVal === 1) {
                return 1;
            }
            if ($intVal === 0) {
                return 0;
            }
        }

        return null;
    }

    protected function extractBirthDateRaw(mixed $birthDate): ?string
    {
        if ($birthDate === null || $birthDate === '') {
            return null;
        }

        if (is_object($birthDate) && method_exists($birthDate, 'toDateString')) {
            return (string) $birthDate->toDateString();
        }

        return (string) $birthDate;
    }

    protected function formatBirthDate(mixed $birthDate): ?string
    {
        $raw = $this->extractBirthDateRaw($birthDate);
        if (! $raw) {
            return null;
        }

        try {
            return CarbonImmutable::parse($raw)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    protected function calculateAgeYears(mixed $birthDate): ?int
    {
        $formatted = $this->formatBirthDate($birthDate);
        if (! $formatted) {
            return null;
        }

        try {
            $dob = CarbonImmutable::createFromFormat('Y-m-d', $formatted)->startOfDay();
            $today = CarbonImmutable::now()->startOfDay();
            if ($dob->gt($today)) {
                return null;
            }

            return (int) $dob->diffInYears($today);
        } catch (\Throwable) {
            return null;
        }
    }

    protected function ageGroupKey(?int $ageYears): string
    {
        if ($ageYears === null) {
            return 'unknown';
        }
        if ($ageYears < 5) {
            return 'balita_0_4';
        }
        if ($ageYears < 12) {
            return 'anak_5_11';
        }
        if ($ageYears < 18) {
            return 'remaja_12_17';
        }
        if ($ageYears < 60) {
            return 'dewasa_18_59';
        }

        return 'lansia_60_plus';
    }

    /**
     * Interval umur 5-tahunan untuk piramida penduduk standar demografi.
     */
    protected function pyramid5YearKey(?int $ageYears): string
    {
        if ($ageYears === null) {
            return 'unknown';
        }
        if ($ageYears >= 75) {
            return '75_plus';
        }

        $lower = (int) (floor($ageYears / 5) * 5);
        $upper = $lower + 4;

        return $lower . '_' . $upper;
    }

    /**
     * Bucket kelompok umur kesehatan (mengembalikan daftar key karena batita 0-2 masuk balita 0-4).
     *
     * @return array<int, string>
     */
    protected function healthGroupKeys(?int $ageYears): array
    {
        if ($ageYears === null) {
            return ['unknown'];
        }
        if ($ageYears < 3) {
            return ['batita_0_2', 'balita_0_4'];
        }
        if ($ageYears < 5) {
            return ['balita_0_4'];
        }
        if ($ageYears < 12) {
            return ['anak_5_11'];
        }
        if ($ageYears < 18) {
            return ['remaja_12_17'];
        }
        if ($ageYears < 60) {
            return ['dewasa_18_59'];
        }

        return ['lansia_60_plus'];
    }

    /**
     * Kategori generasi standar BPS (Sensus Penduduk 2020) berdasarkan tahun lahir.
     */
    protected function bpsGenerationKey(mixed $birthDate): string
    {
        $formatted = $this->formatBirthDate($birthDate);
        if (! $formatted) {
            return 'unknown';
        }

        $year = (int) substr($formatted, 0, 4);

        if ($year <= 1945) {
            return 'pre_boomer';
        }
        if ($year <= 1964) {
            return 'baby_boomer';
        }
        if ($year <= 1980) {
            return 'gen_x';
        }
        if ($year <= 1996) {
            return 'milenial';
        }
        if ($year <= 2012) {
            return 'gen_z';
        }

        return 'post_gen_z';
    }

    protected function roleSnapshot(User $user): ?string
    {
        if (method_exists($user, 'governanceRoles')) {
            $codes = $user->governanceRoles()
                ->where(function ($q) {
                    $q->whereNull('is_active')->orWhere('is_active', true);
                })
                ->pluck('role_code')
                ->filter()
                ->unique()
                ->values()
                ->all();

            if (! empty($codes)) {
                $labels = array_map(function (string $code): string {
                    if (class_exists(UserGovernanceRole::class) && method_exists(UserGovernanceRole::class, 'labelFor')) {
                        return (string) (UserGovernanceRole::labelFor($code) ?: $code);
                    }

                    return $code;
                }, $codes);

                return mb_substr(implode(', ', array_unique($labels)), 0, 100);
            }
        }

        if (method_exists($user, 'isSystemAdmin') && $user->isSystemAdmin()) {
            return 'Admin Sistem';
        }
        if (method_exists($user, 'isKetuaPaguyuban') && $user->isKetuaPaguyuban()) {
            return 'Ketua RT';
        }
        if (method_exists($user, 'isSekretarisPaguyuban') && $user->isSekretarisPaguyuban()) {
            return 'Sekretaris';
        }

        return 'Warga';
    }

    protected function isImpersonationToken($token): bool
    {
        if (! $token) {
            return false;
        }

        return str_starts_with((string) $token->name, 'impersonated-by:')
            || in_array('impersonated', $token->abilities ?? [], true);
    }
}