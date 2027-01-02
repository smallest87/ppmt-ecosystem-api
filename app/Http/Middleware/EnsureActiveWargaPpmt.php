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
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => 'Akses ditolak. Silakan masuk terlebih dahulu.',
                    'code' => 'UNAUTHENTICATED_WARGA_PPMT',
                ], 401);
            }

            return redirect()->route('home')
                ->with('status_error', 'Akses ditolak. Silakan masuk terlebih dahulu.');
        }

        $user->loadMissing('profile');

        // Izinkan pengurus/admin aktif mengakses endpoint tata kelola buku induk
        // dan halaman transparansi keuangan warga meskipun belum/tidak terikat kavling.
        $isExemptAdminRoute = $request->is('api/v1/governance/*') || $request->is('keuangan*');
        if ($isExemptAdminRoute && method_exists($user, 'hasAdminAccess') && $user->hasAdminAccess()) {
            return $next($request);
        }

        if (! $user->profile?->is_verified) {
            return $this->deny(
                $request,
                'Akses ditolak. Akun Anda belum terverifikasi sebagai Warga PPMT.',
                'UNVERIFIED_WARGA_PPMT',
                route('dashboard')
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
                route('dashboard')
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