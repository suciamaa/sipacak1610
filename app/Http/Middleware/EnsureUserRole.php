<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->guest(route('login'));
        }

        if (in_array($user->role, $roles, true)) {
            return $next($request);
        }

        // Jangan tampilkan 403 ketika pengguna membuka URL milik role lain.
        // Arahkan kembali ke dashboard sesuai role akun tanpa memberi akses silang.
        $dashboard = match ($user->role) {
            'super_admin' => 'super-admin.dashboard',
            'admin' => 'admin.dashboard',
            'petugas' => 'petugas.dashboard',
            default => null,
        };

        if ($dashboard !== null && $request->route()?->getName() !== $dashboard) {
            return redirect()->route($dashboard);
        }

        abort(403, 'Akun Anda tidak memiliki hak akses ke halaman ini.');
    }
}
