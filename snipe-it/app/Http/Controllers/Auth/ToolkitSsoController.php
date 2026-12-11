<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class ToolkitSsoController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $secret = (string) env('ITAM_SSO_SECRET', '');
        $token = (string) $request->query('token', '');

        if ($secret === '' || ! str_contains($token, '.')) {
            return redirect()->route('login')->with('error', 'SSO dari IT Support Toolkit belum dikonfigurasi.');
        }

        [$encoded, $signature] = explode('.', $token, 2);
        $expected = hash_hmac('sha256', $encoded, $secret);

        if (! hash_equals($expected, $signature)) {
            return redirect()->route('login')->with('error', 'Token SSO tidak valid.');
        }

        $padded = str_pad(strtr($encoded, '-_', '+/'), strlen($encoded) % 4 === 0 ? strlen($encoded) : strlen($encoded) + 4 - (strlen($encoded) % 4), '=');
        $payload = json_decode((string) base64_decode($padded, true), true);

        if (! is_array($payload) || empty($payload['uid']) || empty($payload['exp']) || empty($payload['nonce'])) {
            return redirect()->route('login')->with('error', 'Payload SSO tidak lengkap.');
        }

        if ((int) $payload['exp'] < time()) {
            return redirect()->route('login')->with('error', 'Token SSO sudah kedaluwarsa. Silakan klik ulang dari IT Support Toolkit.');
        }

        if (! Cache::add('toolkit_sso_nonce:'.$payload['nonce'], true, 120)) {
            return redirect()->route('login')->with('error', 'Token SSO sudah digunakan.');
        }

        $user = User::query()
            ->where('id', (int) $payload['uid'])
            ->where('activated', 1)
            ->whereNull('deleted_at')
            ->first();

        if (! $user) {
            return redirect()->route('login')->with('error', 'Akun pengguna tidak aktif atau tidak ditemukan di ITAM.');
        }

        Auth::login($user);
        $request->session()->regenerate();

        $next = $payload['next'] ?? null;
        if (is_string($next) && str_starts_with($next, '/') && ! str_starts_with($next, '//')) {
            return redirect($next);
        }

        return redirect()->intended('/');
    }
}
