<?php

declare(strict_types=1);

namespace App\Http\Responses;

use App\Support\RedirectPathGuard;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Fortify;
use Symfony\Component\HttpFoundation\Response;

class PortalLoginResponse implements LoginResponseContract
{
    /**
     * Create an HTTP response that represents the object.
     *
     * @param  Request  $request
     */
    public function toResponse($request): Response
    {
        if ($request->wantsJson()) {
            return response()->json(['two_factor' => false]);
        }

        return redirect()->to(
            RedirectPathGuard::pullPortalIntendedUrl($request, Fortify::redirects('login'))
        );
    }
}
