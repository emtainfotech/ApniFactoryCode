<?php

namespace App\Filament\Pages\Auth;

use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Facades\Filament;
use Filament\Http\Livewire\Auth\Login as BaseFilamentLogin;
use Filament\Http\Responses\Auth\Contracts\LoginResponse;
use Illuminate\Validation\ValidationException;

class Login extends BaseFilamentLogin
{
    public function mount(): void
    {
        if (Filament::auth()->check()) {
            $user = Filament::auth()->user();
            if ($user && method_exists($user, 'isAdmin') && $user->isAdmin()) {
                redirect()->intended(Filament::getUrl());
                return;
            }

            if ($user && method_exists($user, 'isFieldAgent') && $user->isFieldAgent() && !$user->isSellerOwner()) {
                redirect()->route('agent.dashboard');
                return;
            }

            redirect('/seller/dashboard');
            return;
        }

        $this->form->fill();
    }

    public function authenticate(): ?LoginResponse
    {
        try {
            $this->rateLimit(5);
        } catch (TooManyRequestsException $exception) {
            throw ValidationException::withMessages([
                'email' => __('filament::login.messages.throttled', [
                    'seconds' => $exception->secondsUntilAvailable,
                    'minutes' => ceil($exception->secondsUntilAvailable / 60),
                ]),
            ]);
        }

        $data = $this->form->getState();

        if (! Filament::auth()->attempt([
            'email'    => trim(strtolower((string) $data['email'])),
            'password' => $data['password'],
        ], $data['remember'])) {
            throw ValidationException::withMessages([
                'email' => __('filament::login.messages.failed'),
            ]);
        }

        $user = Filament::auth()->user();
        if (! $user || ! method_exists($user, 'canAccessFilament') || ! $user->canAccessFilament()) {
            Filament::auth()->logout();
            session()->invalidate();
            session()->regenerateToken();

            throw ValidationException::withMessages([
                'email' => 'Seller and staff accounts cannot sign in to the Admin Panel. Please log in via the Seller Portal (/login).',
            ]);
        }

        session()->regenerate();

        return app(LoginResponse::class);
    }
}
