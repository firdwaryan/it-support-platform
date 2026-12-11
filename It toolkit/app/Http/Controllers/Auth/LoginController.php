<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\AuditLogger;
use App\Support\ToolkitRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function show(ToolkitRegistry $registry): View
    {
        return view('auth.login', [
            'appName' => $registry->appName(),
            'profile' => $registry->companyProfile(),
        ]);
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:60'],
            'password' => ['required', 'string'],
        ], [
            'username.required' => 'Username wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $username = strtolower(trim($credentials['username']));
        $remember = $request->boolean('remember');

        $user = User::query()
            ->whereNull('deleted_at')
            ->whereRaw('LOWER(username) = ?', [$username])
            ->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return back()
                ->withErrors(['username' => 'Username atau password tidak sesuai.'])
                ->onlyInput('username');
        }

        if (! $user->is_active) {
            return back()
                ->withErrors(['username' => 'Akun Anda sedang dinonaktifkan. Hubungi Administrator.'])
                ->onlyInput('username');
        }

        Auth::login($user, $remember);
        $request->session()->regenerate();

        $user->forceFill(['last_login_at' => now()])->save();

        $audit->record(
            action: 'login',
            entityType: 'auth',
            entityId: $user->id,
            entityLabel: '@'.$user->username,
            summary: "{$user->name} (@{$user->username}) berhasil masuk ke aplikasi.",
        );

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request, AuditLogger $audit): RedirectResponse
    {
        $user = $request->user();

        if ($user) {
            $audit->record(
                action: 'logout',
                entityType: 'auth',
                entityId: $user->id,
                entityLabel: '@'.$user->username,
                summary: "{$user->name} (@{$user->username}) keluar dari aplikasi.",
            );
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('status', 'Anda telah keluar dari aplikasi.');
    }
}
