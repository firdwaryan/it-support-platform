<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePermission
{
    /**
     * Pastikan pengguna yang login memiliki hak akses yang diminta.
     */
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();

        if (! $user || ! $user->hasPermission($permission)) {
            abort(403, 'Anda tidak memiliki hak akses untuk membuka halaman atau menjalankan tindakan ini.');
        }

        return $next($request);
    }
}
