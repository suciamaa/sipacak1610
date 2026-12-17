<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePetugasOnboarding
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || $user->role !== 'petugas') {
            return $next($request);
        }
        // Akun yang sudah melewati biodata tetapi belum memiliki foto profil
        // tetap wajib menyelesaikan tahap 3, termasuk akun yang terlanjur
        // memiliki onboarding_required=false dari alur versi sebelumnya.
        $onboardingPending = (bool) $user->onboarding_required
            || ($user->profile_completed_at !== null && empty($user->profile_photo_path));

        if (! $onboardingPending) {
            return $request->routeIs('petugas.onboarding.*')
                ? redirect()->route('petugas.dashboard')
                : $next($request);
        }

        $profileRoute = in_array($request->route()?->getName(), [
            'petugas.onboarding.profile',
            'petugas.onboarding.profile.update',
        ], true);
        $passwordRoute = in_array($request->route()?->getName(), [
            'petugas.onboarding.password',
            'petugas.onboarding.password.update',
        ], true);
        $photoRoute = in_array($request->route()?->getName(), [
            'petugas.onboarding.photo',
            'petugas.onboarding.photo.update',
        ], true);
        $logoutRoute = $request->routeIs('logout');

        if ($logoutRoute) {
            return $next($request);
        }
        if (! $user->profile_completed_at) {
            return $profileRoute ? $next($request) : redirect()->route('petugas.onboarding.profile');
        }
        if ($user->must_change_password) {
            return $passwordRoute ? $next($request) : redirect()->route('petugas.onboarding.password');
        }
        if (! $user->profile_photo_path) {
            return $photoRoute ? $next($request) : redirect()->route('petugas.onboarding.photo');
        }
        if ($profileRoute || $passwordRoute || $photoRoute) {
            return redirect()->route('petugas.dashboard');
        }

        return $next($request);
    }
}
