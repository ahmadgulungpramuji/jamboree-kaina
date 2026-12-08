<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureRegistrant
{
    /**
     * Handle an incoming request, ensuring only registrant accounts can enter the registrant portal.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('web')->user();

        if (! $user instanceof User || ! $user->isRegistrant()) {
            abort(403, 'Akses ditolak. Silakan masuk melalui Portal Pendaftar terlebih dahulu.');
        }

        Auth::shouldUse('web');

        return $next($request);
    }
}
