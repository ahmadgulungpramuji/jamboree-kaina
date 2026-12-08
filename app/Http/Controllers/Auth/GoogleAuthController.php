<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\RedirectPathGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use Laravel\Socialite\Two\InvalidStateException;

class GoogleAuthController extends Controller
{
    /**
     * Redirect the user to Google's OAuth consent screen.
     */
    public function redirect(): RedirectResponse
    {
        /** @var GoogleProvider $driver */
        $driver = Socialite::driver('google');

        return $driver->redirect();
    }

    /**
     * Handle the callback from Google after user consent.
     */
    public function callback(Request $request): RedirectResponse
    {
        try {
            /** @var GoogleProvider $driver */
            $driver = Socialite::driver('google');
            $googleUser = $driver->user();
        } catch (InvalidStateException $e) {
            Log::warning('Google OAuth: invalid state', ['exception' => $e->getMessage()]);

            return redirect()->route('login')
                ->withErrors(['google' => 'Sesi login Google tidak valid. Silakan coba lagi.']);
        }

        $user = $this->findOrCreateRegistrant($googleUser);

        if (! $user instanceof User) {
            return redirect()->route('login')
                ->withErrors(['google' => 'Akun ini tidak memiliki akses ke Portal Pendaftar.']);
        }

        Auth::login($user, remember: true);

        return redirect()->to(
            RedirectPathGuard::pullPortalIntendedUrl($request, route('portal.dashboard'))
        );
    }

    /**
     * Find existing registrant or create a new one from Google profile.
     * Returns null if the matched account is not allowed in the registrant portal.
     */
    private function findOrCreateRegistrant(SocialiteUser $googleUser): ?User
    {
        // 1. Try to find by google_id (returning user)
        $user = User::where('google_id', $googleUser->getId())->first();

        if ($user) {
            if (! $user->isRegistrant()) {
                return null;
            }

            $this->updateAvatarIfChanged($user, $googleUser);

            return $user;
        }

        // 2. Try to find by email (link existing registrant account)
        $user = User::where('email', $googleUser->getEmail())->first();

        if ($user) {
            if (! $user->isRegistrant()) {
                return null;
            }

            $user->update([
                'google_id' => $googleUser->getId(),
                'avatar_url' => $googleUser->getAvatar(),
            ]);

            return $user;
        }

        // 3. Create new user (Google-only, no password)
        $user = User::create([
            'name' => $googleUser->getName(),
            'email' => $googleUser->getEmail(),
            'google_id' => $googleUser->getId(),
            'avatar_url' => $googleUser->getAvatar(),
            'email_verified_at' => now(),
        ]);

        $user->assignRole(UserRole::REGISTRANT->value);

        return $user;
    }

    /**
     * Update avatar URL if it has changed.
     */
    private function updateAvatarIfChanged(User $user, SocialiteUser $googleUser): void
    {
        if ($user->avatar_url !== $googleUser->getAvatar()) {
            $user->update(['avatar_url' => $googleUser->getAvatar()]);
        }
    }
}
