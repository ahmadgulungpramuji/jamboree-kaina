<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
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
    public function callback(): RedirectResponse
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

        $user = $this->findOrCreateUser($googleUser);

        Auth::login($user, remember: true);

        return redirect()->intended(route('portal.dashboard'));
    }

    /**
     * Find existing user or create a new one from Google profile.
     */
    private function findOrCreateUser(SocialiteUser $googleUser): User
    {
        // 1. Try to find by google_id (returning user)
        $user = User::where('google_id', $googleUser->getId())->first();

        if ($user) {
            $this->updateAvatarIfChanged($user, $googleUser);

            return $user;
        }

        // 2. Try to find by email (link existing account)
        $user = User::where('email', $googleUser->getEmail())->first();

        if ($user) {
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
