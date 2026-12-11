<?php

namespace App\Http\Controllers;

use App\Support\AuditLogger;
use App\Support\ToolkitRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function show(Request $request, ToolkitRegistry $registry): View
    {
        $user = $request->user()?->loadMissing(['role', 'department', 'location']);

        return view('settings.index', [
            'appName' => $registry->appName(),
            'userName' => $registry->userName(),
            'currentUser' => $user,
            'profile' => $registry->companyProfile(),
            'itam' => $registry->itamStatus(),
        ]);
    }

    public function updatePassword(Request $request, AuditLogger $audit): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.required' => 'Password saat ini wajib diisi.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        $user = $request->user();

        if (! $user || ! Hash::check($validated['current_password'], $user->password)) {
            return back()->withErrors([
                'current_password' => 'Password saat ini tidak sesuai.',
            ]);
        }

        $user->update([
            'password' => $validated['password'],
        ]);

        $audit->record(
            action: 'updated',
            entityType: 'user',
            entityId: $user->id,
            entityLabel: '@'.$user->username,
            summary: "{$user->name} memperbarui password akunnya.",
        );

        return redirect()
            ->route('settings')
            ->with('status', 'Password berhasil diperbarui.');
    }
}
