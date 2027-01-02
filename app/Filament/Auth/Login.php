<?php

namespace App\Filament\Auth;

use App\Modules\Identity\Support\AccountLoginLimit;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Form;
use Filament\Support\Components\Attributes\Exposed;
use Filament\Support\Components\Attributes\Unexposed;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Validation\ValidationException;

/** Filament's login page, with a limit per account, a two-step login that is easier to correct and no "Remember me". */
class Login extends BaseLogin
{
    /**
     * A wrong code is cleared. Otherwise it stays in the boxes, and every digit typed over it would send
     * another wrong code, until the limit for guesses is reached.
     */
    #[Exposed]
    public function authenticate(): ?LoginResponse
    {
        $email = (string) ($this->data['email'] ?? '');

        // The two-step code has its own limit per account, and needs the right password first.
        if (! $this->isSubmittingMultiFactorChallenge() && $seconds = AccountLoginLimit::secondsToWait($email, request()->ip())) {
            $this->getRateLimitedNotification(new TooManyRequestsException(self::class, 'authenticate', request()->ip(), $seconds))?->send();

            return null;
        }

        try {
            $response = parent::authenticate();
            if ($response !== null) {
                AccountLoginLimit::succeeded($email, request()->ip());
            }

            return $response;
        } catch (ValidationException $exception) {
            if (filled($this->data['multiFactor']['app']['code'] ?? null)) {
                $this->data['multiFactor']['app']['code'] = null;
            }

            throw $exception;
        }
    }

    /** "Remember me" would sign an idle device straight back in, so it is never offered or read. */
    protected function getRememberFormComponent(): Component
    {
        return parent::getRememberFormComponent()->hidden();
    }

    /** @param array<string, mixed> $credentials */
    protected function fireFailedEvent(Guard $guard, ?Authenticatable $user, array $credentials): void
    {
        AccountLoginLimit::failed((string) ($credentials['email'] ?? ''));

        parent::fireFailedEvent($guard, $user, $credentials);
    }

    /**
     * The browser would refuse a recovery code while the code boxes are empty. The rules are checked here
     * on the server either way.
     */
    #[Unexposed]
    public function getMultiFactorChallengeFormContentComponent(): Component
    {
        /** @var Form $form */
        $form = parent::getMultiFactorChallengeFormContentComponent();

        return $form->extraAttributes(['novalidate' => true]);
    }
}
