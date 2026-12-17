<?php
namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthenticatedSessionController extends Controller
{
    public function create() { return view('auth.login'); }

    public function store(Request $request)
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        if (!Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages(['username' => 'Username atau password tidak sesuai.']);
        }

        $request->session()->regenerate();
        $user = $request->user();
        if ($user->role === 'super_admin') {
            return redirect()->route('super-admin.dashboard');
        }
        $onboardingPending = (bool) $user->onboarding_required
            || ($user->profile_completed_at !== null && empty($user->profile_photo_path));
        if ($user->role === 'petugas' && $onboardingPending) {
            if (! $user->profile_completed_at) return redirect()->route('petugas.onboarding.profile');
            if ($user->must_change_password) return redirect()->route('petugas.onboarding.password');
            return redirect()->route('petugas.onboarding.photo');
        }
        return redirect()->intended($user->role === 'admin' ? route('admin.dashboard') : route('petugas.dashboard'));
    }

    public function destroy(Request $request)
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
