<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveWargaPpmt
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $this->deny(
                $request,
                'Akses ditolak. Silakan masuk terlebih dahulu.',
                'UNAUTHENTICATED_WARGA_PPMT',
                '/'
            );
        }

        $user->loadMissing('profile');

        // Izinkan pengurus/admin aktif mengakses endpoint tata kelola buku induk
        // meskipun akunnya belum/tidak lagi terikat ke keanggotaan kavling.
        $isGovernanceRoute = $request->is('api/v1/governance/*');
        if ($isGovernanceRoute && method_exists($user, 'hasAdminAccess') && $user->hasAdminAccess()) {
            return $next($request);
        }

        if (! $user->profile?->is_verified) {
            return $this->deny(
                $request,
                'Akses ditolak. Akun Anda belum terverifikasi sebagai Warga PPMT.',
                'UNVERIFIED_WARGA_PPMT',
                '/dashboard'
            );
        }

        $today = now()->toDateString();

        $hasActiveMembership = $user->unitMemberships()
            ->where('is_approved', true)
            ->where(function ($query) use ($today) {
                $query->whereNull('valid_until')
                    ->orWhereDate('valid_until', '>=', $today);
            })
            ->exists();

        if (! $hasActiveMembership) {
            return $this->deny(
                $request,
                'Keanggotaan unit atau masa sewa Anda telah berakhir.',
                'MEMBERSHIP_EXPIRED',
                '/dashboard'
            );
        }

        return $next($request);
    }

    private function deny(Request $request, string $message, string $code, string $redirectTo): Response
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'message' => $message,
                'code' => $code,
            ], 403);
        }

        return redirect($redirectTo)->with('status_error', $message);
    }
}